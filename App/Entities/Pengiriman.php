<?php

declare(strict_types=1);

namespace App\Entities;

use App\Algorithms\AlgoritmaDAA;
use App\Config\Database;
use DomainException;

class Pengiriman
{
    public const STATUS_VALID = ['Menunggu', 'Diproses', 'Dikirim', 'Diterima', 'Dibatalkan'];

    private const ALLOWED_NEXT = [
        'Menunggu'   => ['Menunggu', 'Diproses', 'Dikirim', 'Dibatalkan'],
        'Diproses'   => ['Diproses', 'Dikirim', 'Dibatalkan'],
        'Dikirim'    => ['Dikirim', 'Diterima'],
        'Diterima'   => ['Diterima'],
        'Dibatalkan' => ['Dibatalkan'],
    ];

    /**
     * Dipanggil dari dalam transaksi aktif TransaksiPenyewaan::buatTransaksiKeranjangDenganId()
     * sehingga sengaja tidak membuka transaksi baru (menghindari nested transaction PDO).
     */
    public function buatUntukTransaksi(string $idTransaksi, array $data): bool
    {
        $alamat = trim((string)($data['alamat_pengiriman'] ?? ''));
        if ($idTransaksi === '' || $alamat === '') {
            return false;
        }

        $biayaRaw = $data['biaya_pengiriman'] ?? 0.0;
        if (!is_numeric($biayaRaw) || !is_finite((float)$biayaRaw) || (float)$biayaRaw < 0) {
            return false;
        }

        $namaPenerima = trim((string)($data['nama_penerima'] ?? ''));
        $telpPenerima = trim((string)($data['no_telp_penerima'] ?? ''));
        $kurir        = trim((string)($data['kurir'] ?? ''));
        $catatan      = trim((string)($data['catatan_pengiriman'] ?? ''));

        return Database::exec(
            "INSERT INTO pengiriman (
                id_pengiriman, id_penyewaan, nama_penerima, no_telp_penerima,
                alamat_pengiriman, kurir, no_resi, biaya_pengiriman,
                status_pengiriman, tgl_kirim, tgl_diterima, catatan_pengiriman
             ) VALUES (
                :id, :sid, :nama, :telp,
                :alamat, :kurir, NULL, :biaya,
                'Menunggu', NULL, NULL, :catatan
             )",
            [
                ':id'      => Database::generateId('pengiriman', 'id_pengiriman', 'KRM'),
                ':sid'     => $idTransaksi,
                ':nama'    => $namaPenerima !== '' ? mb_substr($namaPenerima, 0, 100) : null,
                ':telp'    => $telpPenerima !== '' ? mb_substr($telpPenerima, 0, 25) : null,
                ':alamat'  => mb_substr($alamat, 0, 500),
                ':kurir'   => $kurir !== '' ? mb_substr($kurir, 0, 50) : null,
                ':biaya'   => (float)$biayaRaw,
                ':catatan' => $catatan !== '' ? mb_substr($catatan, 0, 255) : null,
            ]
        );
    }

    public function findByPenyewaan(string $idPenyewaan): ?array
    {
        return Database::fetchOne(
            "SELECT * FROM pengiriman WHERE id_penyewaan = :id LIMIT 1",
            [':id' => $idPenyewaan]
        );
    }

    /**
     * Memperbarui data ekspedisi, resi, ongkir, dan status pengiriman.
     * Jika status berubah ke 'Dikirim' saat penyewaan masih 'Disetujui',
     * status penyewaan otomatis berpindah ke 'Disewa' dalam satu transaksi atomik.
     *
     * @return array{success: bool, message: string}
     */
    public function updatePengiriman(string $idPenyewaan, array $data): array
    {
        $pdo = Database::getConnection();
        try {
            $pdo->beginTransaction();

            // Kunci baris induk (penyewaan) terlebih dahulu agar urutan lock konsisten dan bebas deadlock
            $trx = Database::fetchOne(
                "SELECT id_penyewaan, status_penyewaan, status_pembayaran, metode_pengambilan
                 FROM penyewaan
                 WHERE id_penyewaan = :id
                 FOR UPDATE",
                [':id' => $idPenyewaan]
            );
            if (!$trx) {
                throw new DomainException('Transaksi penyewaan tidak ditemukan.');
            }
            if (($trx['metode_pengambilan'] ?? 'Ambil Sendiri') !== 'Dikirim') {
                throw new DomainException('Transaksi ini menggunakan metode Ambil Sendiri, bukan pengiriman.');
            }

            $krm = Database::fetchOne(
                "SELECT * FROM pengiriman WHERE id_penyewaan = :id FOR UPDATE",
                [':id' => $idPenyewaan]
            );
            if (!$krm) {
                throw new DomainException('Data pengiriman untuk transaksi ini tidak ditemukan.');
            }

            $statusLama = (string)$krm['status_pengiriman'];
            $statusBaru = trim((string)($data['status_pengiriman'] ?? $statusLama));
            if ($statusBaru === '') {
                $statusBaru = $statusLama;
            }
            if (!in_array($statusBaru, self::STATUS_VALID, true)) {
                throw new DomainException('Status pengiriman tidak valid.');
            }
            if (!in_array($statusBaru, self::ALLOWED_NEXT[$statusLama] ?? [], true)) {
                throw new DomainException("Perubahan status pengiriman dari {$statusLama} ke {$statusBaru} tidak diizinkan.");
            }

            $statusSewa = (string)$trx['status_penyewaan'];
            if (in_array($statusBaru, ['Diproses', 'Dikirim'], true) && !in_array($statusSewa, ['Disetujui', 'Disewa'], true)) {
                throw new DomainException('Pengiriman hanya dapat diproses atau dikirim setelah penyewaan berstatus Disetujui.');
            }
            if ($statusBaru === 'Diterima' && !in_array($statusSewa, ['Disewa', 'Selesai'], true)) {
                throw new DomainException('Status Diterima hanya berlaku untuk penyewaan yang sedang Disewa atau Selesai.');
            }
            if ($statusBaru === 'Dibatalkan' && !in_array($statusSewa, ['Menunggu', 'Ditolak'], true)) {
                throw new DomainException('Pengiriman tidak dapat dibatalkan setelah penyewaan disetujui atau dikirim.');
            }

            $kurir   = array_key_exists('kurir', $data) ? trim((string)$data['kurir']) : (string)($krm['kurir'] ?? '');
            $noResi  = array_key_exists('no_resi', $data) ? trim((string)$data['no_resi']) : (string)($krm['no_resi'] ?? '');
            $catatan = array_key_exists('catatan_pengiriman', $data) ? trim((string)$data['catatan_pengiriman']) : (string)($krm['catatan_pengiriman'] ?? '');

            if ($statusBaru === 'Dikirim' && $kurir === '') {
                throw new DomainException('Nama kurir atau jasa ekspedisi wajib diisi saat mengubah status menjadi Dikirim.');
            }

            $biayaLama = (float)($krm['biaya_pengiriman'] ?? 0);
            $biayaBaru = $biayaLama;
            if (array_key_exists('biaya_pengiriman', $data) && trim((string)$data['biaya_pengiriman']) !== '') {
                $rawBiaya = $data['biaya_pengiriman'];
                if (!is_numeric($rawBiaya) || !is_finite((float)$rawBiaya) || (float)$rawBiaya < 0) {
                    throw new DomainException('Biaya pengiriman harus berupa angka 0 atau lebih.');
                }
                $biayaBaru = (float)$rawBiaya;
            }

            // Sinkronkan total_biaya penyewaan bila ongkir berubah dan tagihan belum dibayar/diproses
            if (abs($biayaBaru - $biayaLama) > 0.009) {
                if (($trx['status_pembayaran'] ?? '') !== 'Belum dibayar') {
                    throw new DomainException('Biaya pengiriman tidak dapat diubah karena pembayaran sudah diproses atau lunas.');
                }
                if (in_array($statusLama, ['Diterima', 'Dibatalkan'], true)) {
                    throw new DomainException('Biaya pengiriman tidak dapat diubah pada pengiriman yang sudah selesai atau dibatalkan.');
                }

                $sumRow = Database::fetchOne(
                    "SELECT COALESCE(SUM(subtotal), 0) AS total_barang
                     FROM detail_penyewaan
                     WHERE id_penyewaan = :id",
                    [':id' => $idPenyewaan]
                );
                $totalBaru = (float)($sumRow['total_barang'] ?? 0) + $biayaBaru;

                Database::exec(
                    "UPDATE penyewaan SET total_biaya = :total WHERE id_penyewaan = :id",
                    [':total' => $totalBaru, ':id' => $idPenyewaan]
                );
            }

            $tglKirimSql  = ($statusBaru === 'Dikirim') ? ', tgl_kirim = COALESCE(tgl_kirim, NOW())' : '';
            $tglTerimaSql = ($statusBaru === 'Diterima') ? ', tgl_diterima = COALESCE(tgl_diterima, NOW())' : '';

            Database::exec(
                "UPDATE pengiriman
                 SET kurir = :kurir,
                     no_resi = :resi,
                     biaya_pengiriman = :biaya,
                     status_pengiriman = :status,
                     catatan_pengiriman = :catatan{$tglKirimSql}{$tglTerimaSql}
                 WHERE id_penyewaan = :id",
                [
                    ':kurir'   => $kurir !== '' ? mb_substr($kurir, 0, 50) : null,
                    ':resi'    => $noResi !== '' ? mb_substr($noResi, 0, 100) : null,
                    ':biaya'   => $biayaBaru,
                    ':status'  => $statusBaru,
                    ':catatan' => $catatan !== '' ? mb_substr($catatan, 0, 255) : null,
                    ':id'      => $idPenyewaan,
                ]
            );

            if ($statusBaru === 'Dikirim' && $statusSewa === 'Disetujui') {
                Database::exec(
                    "UPDATE penyewaan SET status_penyewaan = 'Disewa' WHERE id_penyewaan = :id",
                    [':id' => $idPenyewaan]
                );
            }

            $pdo->commit();
            AlgoritmaDAA::clearMemo();
            return ['success' => true, 'message' => 'Data pengiriman berhasil diperbarui.'];
        } catch (DomainException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return ['success' => false, 'message' => $e->getMessage()];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[updatePengiriman] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Terjadi kesalahan saat memperbarui data pengiriman.'];
        }
    }
}
