<?php

declare(strict_types=1);

namespace App\Entities;

use App\Algorithms\AlgoritmaDAA;
use App\Config\Database;
use DateTime;
use Exception;

class TransaksiPeminjaman
{
    public function buatTransaksi(string $idPengguna, string $idBarang, int $jumlah, string $tglPinjam, string $tglKembali, string $metodePembayaran = 'Transfer Bank'): bool
    {
        return $this->buatTransaksiKeranjang($idPengguna, [$idBarang => $jumlah], $tglPinjam, $tglKembali, $metodePembayaran);
    }

    /**
     * Menghitung subtotal per item (harga_sewa * jumlah * lama_hari) dan total_biaya transaksi.
     * @param array<string, int> $itemsKeranjang
     */
    public function buatTransaksiKeranjang(string $idPengguna, array $itemsKeranjang, string $tglPinjam, string $tglKembali, string $metodePembayaran = 'Transfer Bank'): bool
    {
        if (empty($itemsKeranjang)) {
            return false;
        }

        $dtPinjam  = new DateTime($tglPinjam);
        $dtKembali = new DateTime($tglKembali);
        $lamaHari  = max(1, (int)$dtPinjam->diff($dtKembali)->days);
        $metode    = trim($metodePembayaran) !== '' ? trim($metodePembayaran) : 'Transfer Bank';

        $pdo = Database::getConnection();
        try {
            $pdo->beginTransaction();
            $idTransaksi = Database::generateId('peminjaman', 'id_peminjaman', 'PJM');
            $inventaris  = new BarangInventaris();
            $detailList  = [];
            $totalBiaya  = 0.0;

            foreach ($itemsKeranjang as $idBarang => $jumlah) {
                $row = $inventaris->findRowById((string)$idBarang);
                if (!$row) {
                    throw new Exception("Barang {$idBarang} tidak ditemukan.");
                }
                $hargaSatuan = (float)($row['harga_sewa'] ?? 0);
                $subtotal    = $hargaSatuan * (int)$jumlah * $lamaHari;
                $totalBiaya += $subtotal;

                $detailList[] = [
                    'id_barang' => (string)$idBarang,
                    'jumlah'    => (int)$jumlah,
                    'subtotal'  => $subtotal,
                ];
            }

            Database::exec(
                "INSERT INTO peminjaman (id_peminjaman, id_pengguna, tgl_pengajuan, tgl_rencana_pinjam, tgl_rencana_kembali, status_peminjaman, total_biaya, status_pembayaran, metode_pembayaran, bukti_pembayaran)
                 VALUES (:id, :uid, :ajukan, :pinjam, :kembali, 'Menunggu', :total, 'Belum dibayar', :metode, NULL)",
                [
                    ':id'      => $idTransaksi,
                    ':uid'     => $idPengguna,
                    ':ajukan'  => date('Y-m-d'),
                    ':pinjam'  => $tglPinjam,
                    ':kembali' => $tglKembali,
                    ':total'   => $totalBiaya,
                    ':metode'  => $metode,
                ]
            );

            $detailEntity = new DetailPeminjaman();
            foreach ($detailList as $dtl) {
                $detailEntity->simpanDetail($idTransaksi, $dtl['id_barang'], $dtl['jumlah'], $dtl['subtotal']);
            }

            $pdo->commit();
            AlgoritmaDAA::clearMemo();
            return true;
        } catch (Exception $e) {
            $pdo->rollBack();
            return false;
        }
    }

    /**
     * Penyewa mengunggah bukti transfer bank/e-wallet -> status menjadi 'Menunggu Verifikasi'.
     */
    public function uploadBuktiPembayaran(string $idTransaksi, string $idPengguna, string $metodePembayaran, ?array $file): bool
    {
        if (!$file || empty($file['name']) || ($file['error'] ?? 1) !== UPLOAD_ERR_OK) {
            return false;
        }

        $cek = Database::fetchOne(
            "SELECT id_peminjaman FROM peminjaman WHERE id_peminjaman = :id AND id_pengguna = :uid AND status_peminjaman IN ('Menunggu', 'Disetujui')",
            [':id' => $idTransaksi, ':uid' => $idPengguna]
        );
        if (!$cek) {
            return false;
        }

        if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
            return false;
        }

        $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
        $allowedMimes = [
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'webp' => 'image/webp',
            'pdf'  => 'application/pdf',
        ];
        if (!isset($allowedMimes[$ext])) {
            return false;
        }

        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime  = $finfo ? (string)finfo_file($finfo, (string)$file['tmp_name']) : '';
            if ($finfo) {
                finfo_close($finfo);
            }
            if (!in_array($mime, $allowedMimes, true)) {
                return false;
            }
        }

        $dir = __DIR__ . '/../../assets/uploads/bukti/';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $namaFile = uniqid('fine_', true) . '.' . $ext;
        if (!move_uploaded_file((string)$file['tmp_name'], $dir . $namaFile)) {
            return false;
        }

        $metode = trim($metodePembayaran) !== '' ? trim($metodePembayaran) : 'Transfer Bank';
        $ok = Database::exec(
            "UPDATE peminjaman
             SET metode_pembayaran = :metode, bukti_pembayaran = :bukti, status_pembayaran = 'Menunggu Verifikasi'
             WHERE id_peminjaman = :id",
            [
                ':metode' => $metode,
                ':bukti'  => $namaFile,
                ':id'     => $idTransaksi,
            ]
        );
        if ($ok) {
            AlgoritmaDAA::clearMemo();
        }
        return $ok;
    }

    /**
     * Admin memverifikasi bukti transfer ('Lunas' atau 'Tolak' -> kembali ke 'Belum dibayar').
     */
    public function verifikasiPembayaran(string $idTransaksi, string $keputusan): bool
    {
        if ($keputusan === 'Lunas') {
            $ok = Database::exec(
                "UPDATE peminjaman SET status_pembayaran = 'Lunas' WHERE id_peminjaman = :id",
                [':id' => $idTransaksi]
            );
        } elseif ($keputusan === 'Tolak') {
            $ok = Database::exec(
                "UPDATE peminjaman SET status_pembayaran = 'Belum dibayar', bukti_pembayaran = NULL WHERE id_peminjaman = :id",
                [':id' => $idTransaksi]
            );
        } else {
            return false;
        }

        if ($ok) {
            AlgoritmaDAA::clearMemo();
        }
        return $ok;
    }

    public function updateStatus(string $idTransaksi, string $statusBaru): bool
    {
        if (!in_array($statusBaru, ['Disetujui', 'Dipinjam', 'Ditolak', 'Selesai'], true)) {
            return false;
        }

        $pdo = Database::getConnection();
        try {
            $pdo->beginTransaction();

            if ($statusBaru === 'Disetujui') {
                $daftarItem = Database::fetchAll(
                    "SELECT dp.id_barang, dp.jml_dipinjam, u.jumlah_tersedia
                     FROM detail_peminjaman dp
                     JOIN unit_barang u ON dp.id_barang = u.id_barang
                     WHERE dp.id_peminjaman = :id",
                    [':id' => $idTransaksi]
                );
                if (empty($daftarItem)) {
                    throw new Exception('Detail barang peminjaman tidak ditemukan.');
                }
                foreach ($daftarItem as $dtl) {
                    if ((int)$dtl['jumlah_tersedia'] < (int)$dtl['jml_dipinjam']) {
                        throw new Exception('Stok salah satu barang tidak mencukupi.');
                    }
                }
                foreach ($daftarItem as $dtl) {
                    Database::exec(
                        "UPDATE unit_barang SET jumlah_tersedia = jumlah_tersedia - :jml WHERE id_barang = :bid",
                        [':jml' => (int)$dtl['jml_dipinjam'], ':bid' => $dtl['id_barang']]
                    );
                }
            }

            if ($statusBaru === 'Dipinjam') {
                $cek = Database::fetchOne("SELECT status_peminjaman FROM peminjaman WHERE id_peminjaman = :id", [':id' => $idTransaksi]);
                if (!$cek || $cek['status_peminjaman'] !== 'Disetujui') {
                    throw new Exception('Barang hanya dapat diserahkan jika permohonan berstatus Disetujui.');
                }
            }

            Database::exec(
                "UPDATE peminjaman SET status_peminjaman = :st WHERE id_peminjaman = :id",
                [':st' => $statusBaru, ':id' => $idTransaksi]
            );

            $pdo->commit();
            AlgoritmaDAA::clearMemo();
            return true;
        } catch (Exception $e) {
            $pdo->rollBack();
            return false;
        }
    }

    public function hitungKeterlambatan(string $tglRencana, string $tglAktual): int
    {
        $r = new DateTime($tglRencana);
        $a = new DateTime($tglAktual);
        return ($a <= $r) ? 0 : (int)$r->diff($a)->days;
    }

    public function getAll(?string $idPengguna = null, string $status = ''): array
    {
        $where  = ['1=1'];
        $params = [];
        if ($idPengguna !== null) {
            $where[] = 'id_pengguna = :uid';
            $params[':uid'] = $idPengguna;
        }
        if ($status !== '') {
            $where[] = 'status_peminjaman = :st';
            $params[':st'] = $status;
        }

        $subPeminjaman = "SELECT * FROM peminjaman WHERE " . implode(' AND ', $where);

        return Database::fetchAll(
            "SELECT p.id_peminjaman, p.tgl_pengajuan, p.tgl_rencana_pinjam, p.tgl_rencana_kembali,
                    p.status_peminjaman, p.total_biaya, p.status_pembayaran, p.metode_pembayaran, p.bukti_pembayaran,
                    pg.nama AS nama_peminjam,
                    COALESCE(GROUP_CONCAT(CONCAT(COALESCE(u.nama_barang, dp.id_barang), ' (', dp.jml_dipinjam, 'x - Rp ', FORMAT(dp.subtotal, 0), ')') SEPARATOR '\n'), '-') AS nama_barang,
                    COALESCE(SUM(CAST(dp.jml_dipinjam AS UNSIGNED)), 0) AS jml_dipinjam
             FROM ({$subPeminjaman}) p
             JOIN pengguna pg ON p.id_pengguna = pg.id_pengguna
             LEFT JOIN detail_peminjaman dp ON p.id_peminjaman = dp.id_peminjaman
             LEFT JOIN unit_barang u ON dp.id_barang = u.id_barang
             GROUP BY p.id_peminjaman, p.tgl_pengajuan, p.tgl_rencana_pinjam, p.tgl_rencana_kembali,
                      p.status_peminjaman, p.total_biaya, p.status_pembayaran, p.metode_pembayaran, p.bukti_pembayaran, pg.nama
             ORDER BY p.id_peminjaman DESC",
            $params
        );
    }

    public function getTerbaru(int $limit = 5): array
    {
        return Database::fetchAll(
            "SELECT p.id_peminjaman, p.tgl_rencana_pinjam, p.status_peminjaman, pg.nama AS nama_peminjam,
                    COALESCE(GROUP_CONCAT(CONCAT(COALESCE(u.nama_barang, dp.id_barang), ' (', dp.jml_dipinjam, ')') SEPARATOR ', '), '-') AS nama_barang
             FROM (SELECT * FROM peminjaman ORDER BY tgl_pengajuan DESC, id_peminjaman DESC LIMIT {$limit}) p
             JOIN pengguna pg ON p.id_pengguna = pg.id_pengguna
             LEFT JOIN detail_peminjaman dp ON p.id_peminjaman = dp.id_peminjaman
             LEFT JOIN unit_barang u ON dp.id_barang = u.id_barang
             GROUP BY p.id_peminjaman, p.tgl_rencana_pinjam, p.status_peminjaman, pg.nama
             ORDER BY p.tgl_pengajuan DESC, p.id_peminjaman DESC"
        );
    }

    public function getStatistikPeminjam(string $idPengguna): array
    {
        $row = Database::fetchOne(
            "SELECT SUM(status_peminjaman IN ('Disetujui', 'Dipinjam')) AS aktif,
                    SUM(status_peminjaman = 'Menunggu') AS menunggu,
                    COUNT(*) AS riwayat
             FROM peminjaman WHERE id_pengguna = :id",
            [':id' => $idPengguna]
        );
        return ['aktif' => (int)($row['aktif'] ?? 0), 'menunggu' => (int)($row['menunggu'] ?? 0), 'riwayat' => (int)($row['riwayat'] ?? 0)];
    }

    public function getPeminjamanAktif(): array
    {
        return Database::fetchAll(
            "SELECT p.id_peminjaman, p.tgl_rencana_kembali, p.status_peminjaman, pg.nama AS nama_peminjam,
                    COALESCE(GROUP_CONCAT(CONCAT(COALESCE(u.nama_barang, dp.id_barang), ' (', dp.jml_dipinjam, ')') SEPARATOR ', '), '-') AS nama_barang,
                    COALESCE(SUM(CAST(dp.jml_dipinjam AS UNSIGNED)), 0) AS jml_dipinjam
             FROM (SELECT * FROM peminjaman WHERE status_peminjaman IN ('Disetujui', 'Dipinjam')) p
             JOIN pengguna pg ON p.id_pengguna = pg.id_pengguna
             LEFT JOIN detail_peminjaman dp ON p.id_peminjaman = dp.id_peminjaman
             LEFT JOIN unit_barang u ON dp.id_barang = u.id_barang
             GROUP BY p.id_peminjaman, p.tgl_rencana_kembali, p.status_peminjaman, pg.nama
             ORDER BY p.tgl_rencana_kembali ASC"
        );
    }

    public function getLaporan(string $mulai = '', string $selesai = ''): array
    {
        $filter = ($mulai !== '' && $selesai !== '') ? ' AND p.tgl_rencana_pinjam BETWEEN :mulai AND :selesai' : '';
        $params = ($filter !== '') ? [':mulai' => $mulai, ':selesai' => $selesai] : [];

        return Database::fetchAll(
            "SELECT COALESCE(u.nama_barang, b.id_barang) AS nama_barang,
                    COALESCE(k.nama_kategori, '-') AS nama_kategori,
                    COUNT(p.id_peminjaman) AS total_peminjaman,
                    CASE
                        WHEN b.kondisi = 'Dalam Perbaikan' THEN 'Dalam Perbaikan'
                        WHEN COALESCE(u.jumlah_tersedia, b.jumlah_stok) > 0 THEN 'Aktif'
                        ELSE 'Kosong'
                    END AS status
             FROM barang_inventaris b
             LEFT JOIN unit_barang u ON b.id_barang = u.id_barang
             LEFT JOIN kategori k ON b.id_kategori = k.id_kategori
             LEFT JOIN detail_peminjaman dp ON b.id_barang = dp.id_barang
             LEFT JOIN peminjaman p ON dp.id_peminjaman = p.id_peminjaman {$filter}
             GROUP BY b.id_barang, u.nama_barang, k.nama_kategori, u.jumlah_tersedia, b.jumlah_stok, b.kondisi
             ORDER BY total_peminjaman DESC",
            $params
        );
    }
}
