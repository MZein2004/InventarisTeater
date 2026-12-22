<?php

declare(strict_types=1);

namespace App\Entities;

use App\Algorithms\AlgoritmaDAA;
use App\Config\Database;
use DomainException;

class VarianBarang
{
    public const UKURAN_STANDAR = 'All Size';

    public function getByBarang(string $idBarang): array
    {
        return Database::fetchAll(
            "SELECT id_varian, id_barang, ukuran, jumlah_stok, jumlah_tersedia, jumlah_perbaikan
             FROM varian_barang
             WHERE id_barang = :bid
             ORDER BY
                 CASE
                     WHEN FIELD(UPPER(ukuran), 'XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL', 'ALL SIZE', 'STANDARD') = 0
                         THEN 999
                     ELSE FIELD(UPPER(ukuran), 'XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL', 'ALL SIZE', 'STANDARD')
                 END ASC,
                 ukuran ASC",
            [':bid' => $idBarang]
        );
    }

    





    public function getByBarangIds(array $ids): array
    {
        $cleanIds = array_values(array_unique(array_filter(array_map(
            static fn($v): string => trim((string)$v),
            $ids
        ))));
        if (empty($cleanIds)) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($cleanIds), '?'));
        $rows = Database::fetchAll(
            "SELECT id_varian, id_barang, ukuran, jumlah_stok, jumlah_tersedia, jumlah_perbaikan
             FROM varian_barang
             WHERE id_barang IN ({$placeholders})
             ORDER BY id_barang ASC,
                 CASE
                     WHEN FIELD(UPPER(ukuran), 'XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL', 'ALL SIZE', 'STANDARD') = 0
                         THEN 999
                     ELSE FIELD(UPPER(ukuran), 'XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL', 'ALL SIZE', 'STANDARD')
                 END ASC,
                 ukuran ASC",
            $cleanIds
        );

        $grouped = [];
        foreach ($rows as $row) {
            $grouped[(string)$row['id_barang']][] = $row;
        }
        return $grouped;
    }

    public function findById(string $idVarian): ?array
    {
        if (trim($idVarian) === '') {
            return null;
        }

        return Database::fetchOne(
            "SELECT v.id_varian, v.id_barang, v.ukuran,
                    v.jumlah_stok, v.jumlah_tersedia, v.jumlah_perbaikan,
                    COALESCE(u.nama_barang, b.id_barang) AS nama_barang,
                    b.id_kategori, b.deskripsi, b.harga_sewa, b.kondisi, b.foto,
                    COALESCE(k.nama_kategori, '-') AS nama_kategori
             FROM varian_barang v
             JOIN barang_inventaris b ON v.id_barang = b.id_barang
             LEFT JOIN unit_barang u ON b.id_barang = u.id_barang
             LEFT JOIN kategori k ON b.id_kategori = k.id_kategori
             WHERE v.id_varian = :vid
             LIMIT 1",
            [':vid' => $idVarian]
        );
    }

    







    public function simpanBanyakUntukBarang(string $idBarang, array $daftarVarian): void
    {
        if (empty($daftarVarian)) {
            throw new DomainException('Minimal harus ada 1 varian ukuran untuk setiap barang.');
        }

        
        $cleanList    = [];
        $ukuranDipakai = [];
        foreach ($daftarVarian as $v) {
            $ukuran = trim((string)($v['ukuran'] ?? ''));
            if ($ukuran === '') {
                continue;
            }
            $ukuran = mb_substr($ukuran, 0, 20);
            $kunci  = mb_strtolower($ukuran, 'UTF-8');
            if (isset($ukuranDipakai[$kunci])) {
                throw new DomainException("Ukuran '{$ukuran}' ditulis lebih dari sekali.");
            }
            $ukuranDipakai[$kunci] = true;

            $cleanList[] = [
                'id_varian'        => trim((string)($v['id_varian'] ?? '')),
                'ukuran'           => $ukuran,
                'jumlah_stok'      => max(0, (int)($v['jumlah_stok'] ?? 0)),
                'jumlah_tersedia'  => array_key_exists('jumlah_tersedia', $v) && $v['jumlah_tersedia'] !== '' && $v['jumlah_tersedia'] !== null
                    ? max(0, (int)$v['jumlah_tersedia'])
                    : null,
                'jumlah_perbaikan' => array_key_exists('jumlah_perbaikan', $v) && $v['jumlah_perbaikan'] !== '' && $v['jumlah_perbaikan'] !== null
                    ? max(0, (int)$v['jumlah_perbaikan'])
                    : null,
            ];
        }

        if (empty($cleanList)) {
            throw new DomainException('Minimal isi 1 varian ukuran yang valid.');
        }

        $existingRows = Database::fetchAll(
            "SELECT id_varian, ukuran, jumlah_stok, jumlah_tersedia, jumlah_perbaikan
             FROM varian_barang
             WHERE id_barang = :bid
             FOR UPDATE",
            [':bid' => $idBarang]
        );

        $byId     = [];
        $byUkuran = [];
        foreach ($existingRows as $er) {
            $byId[(string)$er['id_varian']] = $er;
            $byUkuran[mb_strtolower((string)$er['ukuran'], 'UTF-8')] = $er;
        }

        
        $lastRow = Database::fetchOne(
            "SELECT id_varian
             FROM varian_barang
             ORDER BY CAST(SUBSTRING(id_varian, 4) AS UNSIGNED) DESC
             LIMIT 1
             FOR UPDATE"
        );
        $nextNum = $lastRow ? ((int)substr((string)$lastRow['id_varian'], 3) + 1) : 1;

        $idDipertahankan = [];

        foreach ($cleanList as $item) {
            $ukuranKey = mb_strtolower($item['ukuran'], 'UTF-8');
            $existing  = null;

            if ($item['id_varian'] !== '' && isset($byId[$item['id_varian']])) {
                $existing = $byId[$item['id_varian']];
            } elseif (isset($byUkuran[$ukuranKey])) {
                $existing = $byUkuran[$ukuranKey];
            }

            if ($existing !== null) {
                $vid = (string)$existing['id_varian'];

                $sedangDisewaRow = Database::fetchOne(
                    "SELECT COALESCE(SUM(CAST(dp.jml_disewa AS UNSIGNED)), 0) AS total
                     FROM detail_penyewaan dp
                     JOIN penyewaan p ON dp.id_penyewaan = p.id_penyewaan
                     WHERE dp.id_varian = :vid AND p.status_penyewaan IN ('Disetujui', 'Disewa')",
                    [':vid' => $vid]
                );
                $sedangDisewa = (int)($sedangDisewaRow['total'] ?? 0);

                if ($item['jumlah_stok'] < $sedangDisewa) {
                    throw new DomainException(
                        "Stok ukuran '{$item['ukuran']}' tidak boleh kurang dari {$sedangDisewa} unit yang sedang disewa."
                    );
                }

                $perbaikanBaru = $item['jumlah_perbaikan'] ?? (int)$existing['jumlah_perbaikan'];
                $perbaikanBaru = max(0, min(max(0, $item['jumlah_stok'] - $sedangDisewa), $perbaikanBaru));
                $batasTersedia = max(0, $item['jumlah_stok'] - $sedangDisewa - $perbaikanBaru);
                $tersediaBaru  = $item['jumlah_tersedia'] !== null
                    ? max(0, min($batasTersedia, $item['jumlah_tersedia']))
                    : $batasTersedia;

                Database::exec(
                    "UPDATE varian_barang
                     SET ukuran = :ukuran,
                         jumlah_stok = :stok,
                         jumlah_tersedia = :tersedia,
                         jumlah_perbaikan = :perbaikan
                     WHERE id_varian = :vid",
                    [
                        ':ukuran'    => $item['ukuran'],
                        ':stok'      => $item['jumlah_stok'],
                        ':tersedia'  => $tersediaBaru,
                        ':perbaikan' => $perbaikanBaru,
                        ':vid'       => $vid,
                    ]
                );

                $idDipertahankan[] = $vid;
            } else {
                if ($nextNum > 99999) {
                    throw new DomainException('Batas maksimum ID varian (VRN99999) tercapai.');
                }
                $newId         = 'VRN' . str_pad((string)$nextNum++, 5, '0', STR_PAD_LEFT);
                $perbaikanAwal = max(0, min($item['jumlah_stok'], $item['jumlah_perbaikan'] ?? 0));
                $batasTersedia = max(0, $item['jumlah_stok'] - $perbaikanAwal);
                $tersediaAwal  = $item['jumlah_tersedia'] !== null
                    ? max(0, min($batasTersedia, $item['jumlah_tersedia']))
                    : $batasTersedia;

                Database::exec(
                    "INSERT INTO varian_barang (id_varian, id_barang, ukuran, jumlah_stok, jumlah_tersedia, jumlah_perbaikan)
                     VALUES (:vid, :bid, :ukuran, :stok, :tersedia, :perbaikan)",
                    [
                        ':vid'       => $newId,
                        ':bid'       => $idBarang,
                        ':ukuran'    => $item['ukuran'],
                        ':stok'      => $item['jumlah_stok'],
                        ':tersedia'  => $tersediaAwal,
                        ':perbaikan' => $perbaikanAwal,
                    ]
                );

                $idDipertahankan[] = $newId;
            }
        }

        
        foreach ($existingRows as $er) {
            $vidLama = (string)$er['id_varian'];
            if (in_array($vidLama, $idDipertahankan, true)) {
                continue;
            }

            $dipakai = Database::fetchOne(
                "SELECT COUNT(*) AS total FROM detail_penyewaan WHERE id_varian = :vid",
                [':vid' => $vidLama]
            );
            if ((int)($dipakai['total'] ?? 0) > 0) {
                throw new DomainException(
                    "Ukuran '{$er['ukuran']}' tidak dapat dihapus karena masih memiliki riwayat penyewaan."
                );
            }

            Database::exec(
                "DELETE FROM varian_barang WHERE id_varian = :vid",
                [':vid' => $vidLama]
            );
        }

        $this->sinkronRingkasanBarang($idBarang);
    }

    



    public function sinkronRingkasanBarang(string $idBarang): void
    {
        $agg = Database::fetchOne(
            "SELECT COALESCE(SUM(jumlah_stok), 0) AS total_stok,
                    COALESCE(SUM(jumlah_tersedia), 0) AS total_tersedia,
                    COALESCE(SUM(jumlah_perbaikan), 0) AS total_perbaikan
             FROM varian_barang
             WHERE id_barang = :bid",
            [':bid' => $idBarang]
        );

        $totalStok      = (int)($agg['total_stok'] ?? 0);
        $totalTersedia  = (int)($agg['total_tersedia'] ?? 0);
        $totalPerbaikan = (int)($agg['total_perbaikan'] ?? 0);
        $kondisiRingkas = ($totalStok > 0 && $totalPerbaikan >= $totalStok) ? 'Dalam Perbaikan' : 'Baik';

        Database::exec(
            "UPDATE unit_barang
             SET jumlah_stok = :stok,
                 jumlah_tersedia = :tersedia,
                 jumlah_perbaikan = :perbaikan,
                 kondisi = :kondisi
             WHERE id_barang = :bid",
            [
                ':stok'      => $totalStok,
                ':tersedia'  => $totalTersedia,
                ':perbaikan' => $totalPerbaikan,
                ':kondisi'   => $kondisiRingkas,
                ':bid'       => $idBarang,
            ]
        );

        Database::exec(
            "UPDATE barang_inventaris
             SET jumlah_stok = :stok,
                 kondisi = :kondisi
             WHERE id_barang = :bid",
            [
                ':stok'    => $totalStok,
                ':kondisi' => $kondisiRingkas,
                ':bid'     => $idBarang,
            ]
        );
    }

    public function selesaiPerbaikanVarian(string $idVarian, int $jumlahPulih = 1): bool
    {
        $pdo = Database::getConnection();
        try {
            $pdo->beginTransaction();

            $varian = Database::fetchOne(
                "SELECT id_varian, id_barang, jumlah_stok, jumlah_tersedia, jumlah_perbaikan
                 FROM varian_barang
                 WHERE id_varian = :vid
                 FOR UPDATE",
                [':vid' => $idVarian]
            );
            if (!$varian || (int)$varian['jumlah_perbaikan'] <= 0) {
                $pdo->rollBack();
                return false;
            }

            $sedangDisewaRow = Database::fetchOne(
                "SELECT COALESCE(SUM(CAST(dp.jml_disewa AS UNSIGNED)), 0) AS total
                 FROM detail_penyewaan dp
                 JOIN penyewaan p ON dp.id_penyewaan = p.id_penyewaan
                 WHERE dp.id_varian = :vid AND p.status_penyewaan IN ('Disetujui', 'Disewa')",
                [':vid' => $idVarian]
            );
            $sedangDisewa  = (int)($sedangDisewaRow['total'] ?? 0);
            $stok          = (int)$varian['jumlah_stok'];
            $perbaikanLama = (int)$varian['jumlah_perbaikan'];
            $tersediaLama  = (int)$varian['jumlah_tersedia'];

            $pulih         = min($perbaikanLama, max(1, $jumlahPulih));
            $perbaikanBaru = $perbaikanLama - $pulih;
            $batasTersedia = max(0, $stok - $sedangDisewa - $perbaikanBaru);
            $tersediaBaru  = min($batasTersedia, $tersediaLama + $pulih);

            Database::exec(
                "UPDATE varian_barang
                 SET jumlah_tersedia = :tersedia,
                     jumlah_perbaikan = :perbaikan
                 WHERE id_varian = :vid",
                [
                    ':tersedia'  => $tersediaBaru,
                    ':perbaikan' => $perbaikanBaru,
                    ':vid'       => $idVarian,
                ]
            );

            $this->sinkronRingkasanBarang((string)$varian['id_barang']);

            $pdo->commit();
            AlgoritmaDAA::clearMemo();
            return true;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[selesaiPerbaikanVarian] ' . $e->getMessage());
            return false;
        }
    }
}
