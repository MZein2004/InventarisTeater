<?php

declare(strict_types=1);

namespace App\Entities;

use App\Algorithms\AlgoritmaDAA;
use App\Config\Database;
use Exception;

class DetailPenyewaan
{
    public function simpanDetail(
        string $idTransaksi,
        string $idBarang,
        int $jumlah,
        float $subtotal = 0.0,
        ?string $idVarian = null
    ): bool {
        $vid = ($idVarian !== null && trim($idVarian) !== '') ? trim($idVarian) : null;

        return Database::exec(
            "INSERT INTO detail_penyewaan (id_detail, id_penyewaan, id_barang, id_varian, jml_disewa, subtotal)
             VALUES (:dtl, :swa, :brg, :vrn, :jml, :sub)",
            [
                ':dtl' => Database::generateId('detail_penyewaan', 'id_detail', 'DTL'),
                ':swa' => $idTransaksi,
                ':brg' => $idBarang,
                ':vrn' => $vid,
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
                    COALESCE(
                        GROUP_CONCAT(
                            CONCAT(
                                COALESCE(u.nama_barang, dp.id_barang),
                                CASE WHEN v.ukuran IS NOT NULL THEN CONCAT(' - ', v.ukuran) ELSE '' END,
                                ' (', dp.jml_disewa, 'x)'
                            )
                            ORDER BY dp.id_detail ASC
                            SEPARATOR '\n'
                        ),
                        '-'
                    ) AS nama_barang,
                    COALESCE(SUM(CAST(dp.jml_disewa AS UNSIGNED)), 0) AS total_unit,
                    COALESCE(
                        GROUP_CONCAT(
                            CONCAT(
                                COALESCE(dp.id_varian, ''), '::',
                                dp.id_barang, '::',
                                REPLACE(REPLACE(
                                    CONCAT(
                                        COALESCE(u.nama_barang, dp.id_barang),
                                        CASE WHEN v.ukuran IS NOT NULL THEN CONCAT(' - ', v.ukuran) ELSE '' END
                                    ),
                                    '||', ' '
                                ), '::', ' '), '::',
                                dp.jml_disewa
                            )
                            ORDER BY dp.id_detail ASC
                            SEPARATOR '||'
                        ),
                        ''
                    ) AS detail_items_raw
             FROM penyewaan p
             JOIN pengguna pg ON p.id_pengguna = pg.id_pengguna
             LEFT JOIN pengiriman krm ON p.id_penyewaan = krm.id_penyewaan
             LEFT JOIN detail_penyewaan dp ON p.id_penyewaan = dp.id_penyewaan
             LEFT JOIN unit_barang u ON dp.id_barang = u.id_barang
             LEFT JOIN varian_barang v ON dp.id_varian = v.id_varian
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

        if (!in_array($kondisi, ['Baik', 'Rusak Ringan', 'Rusak Berat', 'Hilang'], true)) {
            return false;
        }

        $dtKmb = \DateTimeImmutable::createFromFormat('Y-m-d', $tglKmb);
        if (!$dtKmb || $dtKmb->format('Y-m-d') !== $tglKmb) {
            return false;
        }

        $tglAktualDb = ($tglKmb !== date('Y-m-d'))
            ? ($tglKmb . ' ' . date('H:i:s'))
            : date('Y-m-d H:i:s');

        $isHilang     = (strcasecmp($kondisi, 'Hilang') === 0);
        $isRusak      = !$isHilang && (stripos($kondisi, 'Rusak') !== false || strcasecmp($kondisi, 'Dalam Perbaikan') === 0);
        $hasBreakdown = isset($data['jumlah_bermasalah']) && is_array($data['jumlah_bermasalah']);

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
                "SELECT dp.id_barang, dp.id_varian, v.ukuran,
                        COALESCE(u.nama_barang, dp.id_barang) AS nama_barang,
                        SUM(CAST(dp.jml_disewa AS UNSIGNED)) AS jml_disewa
                 FROM detail_penyewaan dp
                 LEFT JOIN varian_barang v ON dp.id_varian = v.id_varian
                 LEFT JOIN unit_barang u ON dp.id_barang = u.id_barang
                 WHERE dp.id_penyewaan = :id
                 GROUP BY dp.id_barang, dp.id_varian, v.ukuran, u.nama_barang
                 ORDER BY MIN(dp.id_detail) ASC",
                [':id' => $idSewa]
            );
            if (!$sewa || empty($items)) {
                throw new Exception('Penyewaan aktif tidak ditemukan.');
            }

            $totalBermasalah   = 0;
            $idBarangDenda     = '';
            $rincianTeks       = [];
            $barangPerluSinkron = [];
            $varianEntity      = new VarianBarang();

            foreach ($items as $item) {
                $jml      = max(0, (int)$item['jml_disewa']);
                $bid      = (string)$item['id_barang'];
                $vid      = trim((string)($item['id_varian'] ?? ''));
                $ukuran   = trim((string)($item['ukuran'] ?? ''));
                $keyInput = ($vid !== '') ? $vid : $bid;
                if ($jml === 0) {
                    continue;
                }

                if ($isHilang || $isRusak) {
                    $jmlBermasalah = $hasBreakdown
                        ? max(0, min($jml, (int)($data['jumlah_bermasalah'][$keyInput] ?? 0)))
                        : $jml;
                    $jmlBaik = $jml - $jmlBermasalah;
                } else {
                    $jmlBermasalah = 0;
                    $jmlBaik       = $jml;
                }

                $totalBermasalah += $jmlBermasalah;
                if ($idBarangDenda === '' && $jmlBermasalah > 0) {
                    $idBarangDenda = $bid;
                }

                if ($vid !== '') {

                    $varian = Database::fetchOne(
                        "SELECT jumlah_stok, jumlah_tersedia, jumlah_perbaikan
                         FROM varian_barang
                         WHERE id_varian = :vid
                         FOR UPDATE",
                        [':vid' => $vid]
                    );
                    if (!$varian) {
                        throw new Exception("Data varian barang {$vid} tidak ditemukan.");
                    }

                    $disewaLainRow = Database::fetchOne(
                        "SELECT COALESCE(SUM(CAST(dp.jml_disewa AS UNSIGNED)), 0) AS total
                         FROM detail_penyewaan dp
                         JOIN penyewaan p ON dp.id_penyewaan = p.id_penyewaan
                         WHERE dp.id_varian = :vid
                           AND p.status_penyewaan IN ('Disetujui', 'Disewa')
                           AND p.id_penyewaan <> :sid",
                        [':vid' => $vid, ':sid' => $idSewa]
                    );
                    $sedangDisewaLain = (int)($disewaLainRow['total'] ?? 0);

                    $stokLama      = (int)$varian['jumlah_stok'];
                    $tersediaLama  = (int)$varian['jumlah_tersedia'];
                    $perbaikanLama = (int)$varian['jumlah_perbaikan'];

                    if ($isHilang) {
                        $stokBaru      = max(0, $stokLama - $jmlBermasalah);
                        $perbaikanBaru = min(max(0, $stokBaru - $sedangDisewaLain), $perbaikanLama);
                    } elseif ($isRusak) {
                        $stokBaru      = $stokLama;
                        $perbaikanBaru = min(max(0, $stokBaru - $sedangDisewaLain), $perbaikanLama + $jmlBermasalah);
                    } else {
                        $stokBaru      = $stokLama;
                        $perbaikanBaru = min(max(0, $stokBaru - $sedangDisewaLain), $perbaikanLama);
                    }

                    $tersediaBaru = max(0, min(max(0, $stokBaru - $sedangDisewaLain - $perbaikanBaru), $tersediaLama + $jmlBaik));

                    Database::exec(
                        "UPDATE varian_barang
                         SET jumlah_stok = :stok,
                             jumlah_tersedia = :tersedia,
                             jumlah_perbaikan = :perbaikan
                         WHERE id_varian = :vid",
                        [
                            ':stok'      => $stokBaru,
                            ':tersedia'  => $tersediaBaru,
                            ':perbaikan' => $perbaikanBaru,
                            ':vid'       => $vid,
                        ]
                    );

                    $barangPerluSinkron[$bid] = true;
                } else {

                    $unit = Database::fetchOne(
                        "SELECT jumlah_stok, jumlah_tersedia, COALESCE(jumlah_perbaikan, 0) AS jumlah_perbaikan
                         FROM unit_barang
                         WHERE id_barang = :bid
                         FOR UPDATE",
                        [':bid' => $bid]
                    );
                    if (!$unit) {
                        throw new Exception("Data unit barang {$bid} tidak ditemukan.");
                    }

                    $disewaLainRow = Database::fetchOne(
                        "SELECT COALESCE(SUM(CAST(dp.jml_disewa AS UNSIGNED)), 0) AS total
                         FROM detail_penyewaan dp
                         JOIN penyewaan p ON dp.id_penyewaan = p.id_penyewaan
                         WHERE dp.id_barang = :bid
                           AND p.status_penyewaan IN ('Disetujui', 'Disewa')
                           AND p.id_penyewaan <> :sid",
                        [':bid' => $bid, ':sid' => $idSewa]
                    );
                    $sedangDisewaLain = (int)($disewaLainRow['total'] ?? 0);

                    $stokLama      = (int)$unit['jumlah_stok'];
                    $tersediaLama  = (int)$unit['jumlah_tersedia'];
                    $perbaikanLama = (int)$unit['jumlah_perbaikan'];

                    if ($isHilang) {
                        $stokBaru      = max(0, $stokLama - $jmlBermasalah);
                        $perbaikanBaru = min(max(0, $stokBaru - $sedangDisewaLain), $perbaikanLama);
                    } elseif ($isRusak) {
                        $stokBaru      = $stokLama;
                        $perbaikanBaru = min(max(0, $stokBaru - $sedangDisewaLain), $perbaikanLama + $jmlBermasalah);
                    } else {
                        $stokBaru      = $stokLama;
                        $perbaikanBaru = min(max(0, $stokBaru - $sedangDisewaLain), $perbaikanLama);
                    }

                    $tersediaBaru = max(0, min(max(0, $stokBaru - $sedangDisewaLain - $perbaikanBaru), $tersediaLama + $jmlBaik));
                    $kondisiBaru  = ($stokBaru > 0 && $perbaikanBaru >= $stokBaru) ? 'Dalam Perbaikan' : 'Baik';

                    Database::exec(
                        "UPDATE unit_barang
                         SET jumlah_stok = :stok, jumlah_tersedia = :tersedia,
                             jumlah_perbaikan = :perbaikan, kondisi = :kondisi
                         WHERE id_barang = :bid",
                        [
                            ':stok'      => $stokBaru,
                            ':tersedia'  => $tersediaBaru,
                            ':perbaikan' => $perbaikanBaru,
                            ':kondisi'   => $kondisiBaru,
                            ':bid'       => $bid,
                        ]
                    );
                    Database::exec(
                        "UPDATE barang_inventaris SET jumlah_stok = :stok, kondisi = :kondisi WHERE id_barang = :bid",
                        [':stok' => $stokBaru, ':kondisi' => $kondisiBaru, ':bid' => $bid]
                    );
                }

                if ($isHilang || $isRusak) {
                    $labelMasalah = $isHilang ? 'hilang' : 'rusak';
                    $bagian       = [];
                    if ($jmlBaik > 0) {
                        $bagian[] = "{$jmlBaik} baik";
                    }
                    if ($jmlBermasalah > 0) {
                        $bagian[] = "{$jmlBermasalah} {$labelMasalah}";
                    }
                    $labelItem     = $ukuran !== '' ? "{$bid} ({$ukuran})" : $bid;
                    $rincianTeks[] = "{$labelItem}: " . implode(', ', $bagian);
                }
            }

            if (($isHilang || $isRusak) && $hasBreakdown && $totalBermasalah === 0) {
                throw new Exception('Minimal 1 unit harus ditandai rusak atau hilang.');
            }

            foreach (array_keys($barangPerluSinkron) as $bidSinkron) {
                $varianEntity->sinkronRingkasanBarang((string)$bidSinkron);
            }

            $infoRincian = !empty($rincianTeks) ? ' (Rincian: ' . implode('; ', $rincianTeks) . ')' : '';
            $auditAdmin  = $idAdmin !== '' ? " (Petugas: {$idAdmin})" : '';

            Database::exec(
                "INSERT INTO pengembalian (id_pengembalian, id_penyewaan, id_pengguna, tgl_pengembalian_aktual, catatan_kondisi)
                 VALUES (:kid, :sid, :uid, :tgl, :cat)",
                [
                    ':kid' => Database::generateId('pengembalian', 'id_pengembalian', 'KMB'),
                    ':sid' => $idSewa,
                    ':uid' => $sewa['id_pengguna'],
                    ':tgl' => $tglAktualDb,
                    ':cat' => "[{$kondisi}] {$catatan}{$infoRincian}{$auditAdmin}",
                ]
            );

            Database::exec("UPDATE penyewaan SET status_penyewaan = 'Selesai' WHERE id_penyewaan = :id", [':id' => $idSewa]);

            $telat = (new TransaksiPenyewaan())->hitungKeterlambatan($sewa['tgl_rencana_kembali'], $tglKmb);
            $denda = new Denda();
            $total = $denda->hitungDenda($telat, 10000.0, $manual);
            if ($total > 0) {
                $dasarKet    = $alasan !== '' ? $alasan : ($telat > 0 ? "Terlambat {$telat} hari" : "Barang {$kondisi}");
                $ket         = "{$dasarKet} [{$idSewa} | {$sewa['nama_penyewa']} - {$sewa['id_pengguna']}]";
                $targetDenda = $idBarangDenda !== '' ? $idBarangDenda : (string)$items[0]['id_barang'];
                $denda->simpanDenda($targetDenda, $ket, $total);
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
