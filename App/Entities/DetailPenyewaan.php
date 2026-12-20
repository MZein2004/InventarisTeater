<?php

declare(strict_types=1);

namespace App\Entities;

use App\Algorithms\AlgoritmaDAA;
use App\Config\Database;
use Exception;

class DetailPenyewaan
{
    public function simpanDetail(string $idTransaksi, string $idBarang, int $jumlah, float $subtotal = 0.0): bool
    {
        return Database::exec(
            "INSERT INTO detail_penyewaan (id_detail, id_penyewaan, id_barang, jml_disewa, subtotal)
             VALUES (:dtl, :swa, :brg, :jml, :sub)",
            [
                ':dtl' => Database::generateId('detail_penyewaan', 'id_detail', 'DTL'),
                ':swa' => $idTransaksi,
                ':brg' => $idBarang,
                ':jml' => $jumlah,
                ':sub' => $subtotal,
            ]
        );
    }

    public function getAntreanPengembalian(): array
    {
        return Database::fetchAll(
            "SELECT p.id_penyewaan, p.tgl_rencana_sewa, p.tgl_rencana_kembali, p.status_penyewaan,
                    p.metode_pengambilan,
                    krm.nama_penerima, krm.no_telp_penerima, krm.alamat_pengiriman,
                    krm.kurir, krm.no_resi, krm.status_pengiriman,
                    krm.tgl_kirim, krm.tgl_diterima, krm.catatan_pengiriman,
                    pg.nama AS nama_penyewa,
                    kmb.id_pengembalian, kmb.tgl_pengembalian_aktual, kmb.catatan_kondisi,
                    COALESCE(GROUP_CONCAT(CONCAT(COALESCE(u.nama_barang, dp.id_barang), ' (', dp.jml_disewa, 'x)') SEPARATOR '\n'), '-') AS nama_barang,
                    COALESCE(SUM(CAST(dp.jml_disewa AS UNSIGNED)), 0) AS total_unit
             FROM penyewaan p
             JOIN pengguna pg ON p.id_pengguna = pg.id_pengguna
             LEFT JOIN pengiriman krm ON p.id_penyewaan = krm.id_penyewaan
             LEFT JOIN detail_penyewaan dp ON p.id_penyewaan = dp.id_penyewaan
             LEFT JOIN unit_barang u ON dp.id_barang = u.id_barang
             LEFT JOIN (
                 SELECT k1.*
                 FROM pengembalian k1
                 INNER JOIN (
                     SELECT id_penyewaan, MAX(id_pengembalian) AS max_id
                     FROM pengembalian
                     GROUP BY id_penyewaan
                 ) k2 ON k1.id_pengembalian = k2.max_id
             ) kmb ON p.id_penyewaan = kmb.id_penyewaan
             WHERE p.status_penyewaan IN ('Disetujui', 'Disewa', 'Selesai')
             GROUP BY p.id_penyewaan, p.tgl_rencana_sewa, p.tgl_rencana_kembali, p.status_penyewaan,
                      p.metode_pengambilan,
                      krm.nama_penerima, krm.no_telp_penerima, krm.alamat_pengiriman,
                      krm.kurir, krm.no_resi, krm.status_pengiriman,
                      krm.tgl_kirim, krm.tgl_diterima, krm.catatan_pengiriman,
                      pg.nama, kmb.id_pengembalian, kmb.tgl_pengembalian_aktual, kmb.catatan_kondisi
             ORDER BY
                 CASE
                     WHEN p.status_penyewaan IN ('Disetujui', 'Disewa') AND p.tgl_rencana_kembali < CURDATE() THEN 1
                     WHEN p.status_penyewaan IN ('Disetujui', 'Disewa') AND p.tgl_rencana_kembali = CURDATE() THEN 2
                     WHEN p.status_penyewaan IN ('Disetujui', 'Disewa') THEN 3
                     ELSE 4
                 END ASC,
                 p.tgl_rencana_kembali ASC,
                 p.id_penyewaan DESC"
        );
    }

    public function catatKondisiPengembalian(array $data, string $idAdmin = ''): bool
    {
        $idSewa  = trim((string)($data['id_penyewaan'] ?? ''));
        $kondisi = trim((string)($data['kondisi_barang'] ?? 'Baik'));
        $catatan = trim((string)($data['catatan_kondisi'] ?? ''));
        $tglKmb  = trim((string)($data['tgl_kembali'] ?? date('Y-m-d')));
        $manual  = max(0.0, (float)($data['jml_biaya'] ?? 0));
        $alasan  = trim((string)($data['alasan'] ?? ''));

        $dtKmb = \DateTimeImmutable::createFromFormat('Y-m-d', $tglKmb);
        if (!$dtKmb || $dtKmb->format('Y-m-d') !== $tglKmb) {
            return false;
        }

        $tglAktualDb = ($tglKmb !== date('Y-m-d'))
            ? ($tglKmb . ' ' . date('H:i:s'))
            : date('Y-m-d H:i:s');

        $pdo = Database::getConnection();
        try {
            $pdo->beginTransaction();

            $sewa = Database::fetchOne(
                "SELECT p.id_pengguna, p.tgl_rencana_kembali, pg.nama AS nama_penyewa
                 FROM penyewaan p
                 JOIN pengguna pg ON p.id_pengguna = pg.id_pengguna
                 WHERE p.id_penyewaan = :id AND p.status_penyewaan IN ('Disetujui', 'Disewa')
                 FOR UPDATE",
                [':id' => $idSewa]
            );
            $items = Database::fetchAll(
                "SELECT id_barang, jml_disewa FROM detail_penyewaan WHERE id_penyewaan = :id",
                [':id' => $idSewa]
            );
            if (!$sewa || empty($items)) {
                throw new Exception('Penyewaan aktif tidak ditemukan.');
            }

            $auditAdmin = $idAdmin !== '' ? " (Petugas: {$idAdmin})" : '';
            Database::exec(
                "INSERT INTO pengembalian (id_pengembalian, id_penyewaan, id_pengguna, tgl_pengembalian_aktual, catatan_kondisi)
                 VALUES (:kid, :sid, :uid, :tgl, :cat)",
                [
                    ':kid' => Database::generateId('pengembalian', 'id_pengembalian', 'KMB'),
                    ':sid' => $idSewa,
                    ':uid' => $sewa['id_pengguna'],
                    ':tgl' => $tglAktualDb,
                    ':cat' => "[{$kondisi}] {$catatan}{$auditAdmin}",
                ]
            );

            foreach ($items as $item) {
                $jml = (int)$item['jml_disewa'];
                $bid = $item['id_barang'];

                if (strcasecmp($kondisi, 'Hilang') === 0) {
                    Database::exec(
                        "UPDATE unit_barang
                         SET jumlah_stok = GREATEST(0, jumlah_stok - :jml),
                             jumlah_tersedia = LEAST(jumlah_stok, jumlah_tersedia)
                         WHERE id_barang = :bid",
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

            Database::exec("UPDATE penyewaan SET status_penyewaan = 'Selesai' WHERE id_penyewaan = :id", [':id' => $idSewa]);

            $telat = (new TransaksiPenyewaan())->hitungKeterlambatan($sewa['tgl_rencana_kembali'], $tglKmb);
            $denda = new Denda();
            $total = $denda->hitungDenda($telat, 10000.0, $manual);
            if ($total > 0) {
                $dasarKet = $alasan !== '' ? $alasan : ($telat > 0 ? "Terlambat {$telat} hari" : "Barang {$kondisi}");
                $ket      = "{$dasarKet} [{$idSewa} | {$sewa['nama_penyewa']} - {$sewa['id_pengguna']}]";
                $denda->simpanDenda($items[0]['id_barang'], $ket, $total);
            }

            $pdo->commit();
            AlgoritmaDAA::clearMemo();
            return true;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[catatKondisiPengembalian] ' . $e->getMessage());
            return false;
        }
    }
}
