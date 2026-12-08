<?php

declare(strict_types=1);

namespace App\Entities;

use App\Algorithms\AlgoritmaDAA;
use App\Config\Database;
use Exception;

class DetailPeminjaman
{
    public function simpanDetail(string $idTransaksi, string $idBarang, int $jumlah, float $subtotal = 0.0): bool
    {
        return Database::exec(
            "INSERT INTO detail_peminjaman (id_detail, id_peminjaman, id_barang, jml_dipinjam, subtotal)
             VALUES (:dtl, :pjm, :brg, :jml, :sub)",
            [
                ':dtl' => Database::generateId('detail_peminjaman', 'id_detail', 'DTL'),
                ':pjm' => $idTransaksi,
                ':brg' => $idBarang,
                ':jml' => (string)$jumlah,
                ':sub' => $subtotal,
            ]
        );
    }

    public function catatKondisiPengembalian(array $data, string $idAdmin = ''): bool
    {
        $idPjm   = trim($data['id_peminjaman'] ?? '');
        $kondisi = trim($data['kondisi_barang'] ?? 'Baik');
        $catatan = trim($data['catatan_kondisi'] ?? '');
        $tglKmb  = trim($data['tgl_kembali'] ?? date('Y-m-d'));
        $manual  = (float)($data['jml_biaya'] ?? 0);
        $alasan  = trim($data['alasan'] ?? '');

        $pdo = Database::getConnection();
        try {
            $pdo->beginTransaction();

            $pjm = Database::fetchOne(
                "SELECT p.id_pengguna, p.tgl_rencana_kembali, pg.nama AS nama_peminjam
                 FROM peminjaman p
                 JOIN pengguna pg ON p.id_pengguna = pg.id_pengguna
                 WHERE p.id_peminjaman = :id AND p.status_peminjaman IN ('Disetujui', 'Dipinjam')",
                [':id' => $idPjm]
            );
            $items = Database::fetchAll(
                "SELECT id_barang, jml_dipinjam FROM detail_peminjaman WHERE id_peminjaman = :id",
                [':id' => $idPjm]
            );
            if (!$pjm || empty($items)) {
                throw new Exception('Peminjaman aktif tidak ditemukan.');
            }

            $auditAdmin = $idAdmin !== '' ? " (Petugas: {$idAdmin})" : '';
            Database::exec(
                "INSERT INTO pengembalian (id_pengembalian, id_peminjaman, id_pengguna, tgl_pengembalian_aktual, catatan_kondisi)
                 VALUES (:kid, :pid, :uid, :tgl, :cat)",
                [
                    ':kid' => Database::generateId('pengembalian', 'id_pengembalian', 'KMB'),
                    ':pid' => $idPjm,
                    ':uid' => $pjm['id_pengguna'],
                    ':tgl' => date('Y-m-d H:i:s'),
                    ':cat' => "[{$kondisi}] {$catatan}{$auditAdmin}",
                ]
            );

            // Perbarui stok untuk seluruh item dalam transaksi ini
            foreach ($items as $item) {
                $jml = (int)$item['jml_dipinjam'];
                $bid = $item['id_barang'];

                if (strcasecmp($kondisi, 'Hilang') === 0) {
                    Database::exec(
                        "UPDATE unit_barang SET jumlah_stok = GREATEST(0, jumlah_stok - :jml) WHERE id_barang = :bid",
                        [':jml' => $jml, ':bid' => $bid]
                    );
                    Database::exec(
                        "UPDATE barang_inventaris SET jumlah_stok = GREATEST(0, jumlah_stok - :jml) WHERE id_barang = :bid",
                        [':jml' => $jml, ':bid' => $bid]
                    );
                } elseif (stripos($kondisi, 'Rusak') !== false || strcasecmp($kondisi, 'Dalam Perbaikan') === 0) {
                    Database::exec("UPDATE unit_barang SET kondisi = 'Dalam Perbaikan' WHERE id_barang = :bid", [':bid' => $bid]);
                    Database::exec("UPDATE barang_inventaris SET kondisi = 'Dalam Perbaikan' WHERE id_barang = :bid", [':bid' => $bid]);
                } else {
                    Database::exec(
                        "UPDATE unit_barang SET jumlah_tersedia = LEAST(jumlah_stok, jumlah_tersedia + :jml), kondisi = 'Baik' WHERE id_barang = :bid",
                        [':jml' => $jml, ':bid' => $bid]
                    );
                    Database::exec("UPDATE barang_inventaris SET kondisi = 'Baik' WHERE id_barang = :bid", [':bid' => $bid]);
                }
            }

            Database::exec("UPDATE peminjaman SET status_peminjaman = 'Selesai' WHERE id_peminjaman = :id", [':id' => $idPjm]);

            $telat = (new TransaksiPeminjaman())->hitungKeterlambatan($pjm['tgl_rencana_kembali'], $tglKmb);
            $denda = new Denda();
            $total = $denda->hitungDenda($telat, 10000.0, $manual);
            if ($total > 0) {
                $dasarKet = $alasan !== '' ? $alasan : ($telat > 0 ? "Terlambat {$telat} hari" : "Barang {$kondisi}");
                $ket      = "{$dasarKet} [{$idPjm} | {$pjm['nama_peminjam']} - {$pjm['id_pengguna']}]";
                $denda->simpanDenda($items[0]['id_barang'], $ket, $total);
            }

            $pdo->commit();
            AlgoritmaDAA::clearMemo();
            return true;
        } catch (Exception $e) {
            $pdo->rollBack();
            return false;
        }
    }
}
