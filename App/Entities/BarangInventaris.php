<?php

declare(strict_types=1);

namespace App\Entities;

use App\Algorithms\AlgoritmaDAA;
use App\Config\Database;
use Exception;

class BarangInventaris
{
    protected string $id_barang = '';
    protected string $id_kategori = '';
    protected string $nama_barang = '';
    protected string $deskripsi = '';
    protected int $jumlah_stok = 0;
    protected int $jumlah_tersedia = 0;
    protected float $harga_sewa = 0.0;
    protected string $kondisi = 'Baik';
    protected string $lastError = '';

    public function __construct(array $data = [])
    {
        if (!empty($data)) {
            $this->fill($data);
        }
    }

    public function fill(array $data): void
    {
        $this->id_barang       = trim((string)($data['id_barang'] ?? $this->id_barang));
        $this->id_kategori     = trim((string)($data['id_kategori'] ?? $this->id_kategori));
        $this->nama_barang     = trim((string)($data['nama_barang'] ?? $this->nama_barang));
        $this->deskripsi       = trim((string)($data['deskripsi'] ?? $this->deskripsi));
        $this->jumlah_stok     = max(0, (int)($data['jumlah_stok'] ?? $this->jumlah_stok));
        $tersediaRaw           = (isset($data['jumlah_tersedia']) && $data['jumlah_tersedia'] !== '')
            ? (int)$data['jumlah_tersedia']
            : $this->jumlah_stok;
        $this->jumlah_tersedia = max(0, min($this->jumlah_stok, $tersediaRaw));
        $this->harga_sewa      = max(0.0, (float)($data['harga_sewa'] ?? $this->harga_sewa));
        $this->kondisi         = trim((string)($data['kondisi'] ?? $this->kondisi));
    }

    public function getLastError(): string
    {
        return $this->lastError;
    }

    public function cekKetersediaan(int $jumlahDiminta = 1): bool
    {
        return $this->jumlah_tersedia >= $jumlahDiminta && $jumlahDiminta > 0;
    }

    public function buildDeskripsiLengkap(): string
    {
        return $this->deskripsi;
    }


    public function simpanBaru(?array $file = null): bool
    {
        $foto = '';
        $dir  = __DIR__ . '/../../assets/uploads/';
        if ($file && !empty($file['name'])) {
            try {
                $foto = (new \App\Services\FileUploadValidator(2))
                    ->validateAndStoreImage($file, $dir);
            } catch (\Throwable $e) {
                $this->lastError = $e->getMessage();
                return false;
            }
        }

        $pdo = Database::getConnection();
        try {
            $pdo->beginTransaction();
            $idBrg = Database::generateId('barang_inventaris', 'id_barang', 'BRG');
            $idUnt = Database::generateId('unit_barang', 'id_unit', 'UNT');
            $desc  = $this->buildDeskripsiLengkap();

            Database::exec(
                "INSERT INTO barang_inventaris (id_barang, id_kategori, deskripsi, jumlah_stok, harga_sewa, kondisi, foto)
                 VALUES (:id, :kat, :desc, :stok, :harga, :kondisi, :foto)",
                [
                    ':id'      => $idBrg,
                    ':kat'     => $this->id_kategori,
                    ':desc'    => $desc,
                    ':stok'    => $this->jumlah_stok,
                    ':harga'   => $this->harga_sewa,
                    ':kondisi' => $this->kondisi,
                    ':foto'    => $foto,
                ]
            );

            Database::exec(
                "INSERT INTO unit_barang (id_unit, id_barang, id_kategori, nama_barang, deskripsi, jumlah_stok, jumlah_tersedia, harga_sewa, kondisi, foto)
                 VALUES (:uid, :bid, :kat, :nama, :desc, :stok, :tersedia, :harga, :kondisi, :foto)",
                [
                    ':uid'      => $idUnt,
                    ':bid'      => $idBrg,
                    ':kat'      => $this->id_kategori,
                    ':nama'     => $this->nama_barang,
                    ':desc'     => $desc,
                    ':stok'     => $this->jumlah_stok,
                    ':tersedia' => $this->jumlah_stok,
                    ':harga'    => $this->harga_sewa,
                    ':kondisi'  => $this->kondisi,
                    ':foto'     => $foto,
                ]
            );

            $pdo->commit();
            AlgoritmaDAA::clearMemo();
            return true;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($foto !== '' && is_file($dir . $foto)) {
                @unlink($dir . $foto);
            }
            $this->lastError = $e->getMessage();
            return false;
        }
    }

    public function update(): bool
    {
        $pdo = Database::getConnection();
        try {
            $pdo->beginTransaction();
            $desc = $this->buildDeskripsiLengkap();

            Database::exec(
                "UPDATE barang_inventaris
                 SET id_kategori = :kat, deskripsi = :desc, jumlah_stok = :stok, harga_sewa = :harga, kondisi = :kondisi
                 WHERE id_barang = :id",
                [
                    ':kat'     => $this->id_kategori,
                    ':desc'    => $desc,
                    ':stok'    => $this->jumlah_stok,
                    ':harga'   => $this->harga_sewa,
                    ':kondisi' => $this->kondisi,
                    ':id'      => $this->id_barang,
                ]
            );

            Database::exec(
                "UPDATE unit_barang
                 SET id_kategori = :kat, nama_barang = :nama, deskripsi = :desc, jumlah_stok = :stok, jumlah_tersedia = :tersedia, harga_sewa = :harga, kondisi = :kondisi
                 WHERE id_barang = :id",
                [
                    ':kat'      => $this->id_kategori,
                    ':nama'     => $this->nama_barang,
                    ':desc'     => $desc,
                    ':stok'     => $this->jumlah_stok,
                    ':tersedia' => $this->jumlah_tersedia,
                    ':harga'    => $this->harga_sewa,
                    ':kondisi'  => $this->kondisi,
                    ':id'       => $this->id_barang,
                ]
            );

            $pdo->commit();
            AlgoritmaDAA::clearMemo();
            return true;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $this->lastError = $e->getMessage();
            return false;
        }
    }

    public function selesaiPerbaikan(string $idBarang, int $jumlahPulih = 1): bool
    {
        $pdo = Database::getConnection();
        try {
            $pdo->beginTransaction();

            $unit = Database::fetchOne(
                "SELECT jumlah_stok, jumlah_tersedia, kondisi
                 FROM unit_barang
                 WHERE id_barang = :id
                 FOR UPDATE",
                [':id' => $idBarang]
            );
            if (!$unit || !in_array($unit['kondisi'], ['Dalam Perbaikan', 'Rusak'], true)) {
                $pdo->rollBack();
                return false;
            }

            $sedangDisewaRow = Database::fetchOne(
                "SELECT COALESCE(SUM(CAST(dp.jml_disewa AS UNSIGNED)), 0) AS total
                 FROM detail_penyewaan dp
                 JOIN penyewaan p ON dp.id_penyewaan = p.id_penyewaan
                 WHERE dp.id_barang = :id AND p.status_penyewaan IN ('Disetujui', 'Disewa')",
                [':id' => $idBarang]
            );
            $sedangDisewa = (int)($sedangDisewaRow['total'] ?? 0);
            $batasAtas    = max(0, (int)$unit['jumlah_stok'] - $sedangDisewa);
            $tersediaBaru = min($batasAtas, (int)$unit['jumlah_tersedia'] + max(1, $jumlahPulih));

            Database::exec(
                "UPDATE unit_barang SET jumlah_tersedia = :tersedia, kondisi = 'Baik' WHERE id_barang = :id",
                [':tersedia' => $tersediaBaru, ':id' => $idBarang]
            );
            Database::exec(
                "UPDATE barang_inventaris SET kondisi = 'Baik' WHERE id_barang = :id",
                [':id' => $idBarang]
            );

            $pdo->commit();
            AlgoritmaDAA::clearMemo();
            return true;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $this->lastError = $e->getMessage();
            return false;
        }
    }

    // Di App/Entities/BarangInventaris.php -> hapus()
    public function hapus(string $idBarang): void
    {
        $cek = Database::fetchOne(
            'SELECT COUNT(*) AS total FROM detail_penyewaan WHERE id_barang = :id',
            [':id' => $idBarang]
        );
        if ((int)($cek['total'] ?? 0) > 0) {
            throw new \RuntimeException(
                'Barang tidak dapat dihapus karena masih memiliki riwayat atau transaksi penyewaan terkait.'
            );
        }

        $cekDenda = Database::fetchOne(
            'SELECT COUNT(*) AS total FROM denda WHERE id_barang = :id',
            [':id' => $idBarang]
        );
        if ((int)($cekDenda['total'] ?? 0) > 0) {
            throw new \RuntimeException(
                'Barang tidak dapat dihapus karena masih memiliki riwayat catatan denda terkait.'
            );
        }

        $rowFoto = Database::fetchOne(
            'SELECT foto FROM barang_inventaris WHERE id_barang = :id',
            [':id' => $idBarang]
        );

        $pdo = Database::getConnection();
        try {
            $pdo->beginTransaction();
            Database::exec('DELETE FROM unit_barang WHERE id_barang = :id', [':id' => $idBarang]);
            Database::exec('DELETE FROM barang_inventaris WHERE id_barang = :id', [':id' => $idBarang]);
            $pdo->commit();
            AlgoritmaDAA::clearMemo();

            $namaFoto = basename((string)($rowFoto['foto'] ?? ''));
            $pathFoto = __DIR__ . '/../../assets/uploads/' . $namaFoto;
            if ($namaFoto !== '' && is_file($pathFoto)) {
                @unlink($pathFoto);
            }
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function findRowById(string $idBarang): ?array
    {
        return AlgoritmaDAA::memoize("barang_{$idBarang}", function () use ($idBarang) {
            return AlgoritmaDAA::binarySearchById($this->getAllSortedById(), $idBarang, 'id_barang');
        });
    }

    public function findById(string $idBarang): ?self
    {
        $row = $this->findRowById($idBarang);
        if (!$row) {
            return null;
        }

        return match ($row['id_kategori']) {
            'KAT00001' => new Kostum($row),
            'KAT00002' => new Properti($row),
            default    => new self($row),
        };
    }

    public function getAllSortedById(): array
    {
        return AlgoritmaDAA::memoize('all_barang_sorted', function () {
            return Database::fetchAll(
                "SELECT b.id_barang, b.id_kategori, b.deskripsi, b.jumlah_stok, b.harga_sewa, b.kondisi, b.foto,
                        u.id_unit, COALESCE(u.nama_barang, b.id_barang) AS nama_barang,
                        COALESCE(u.jumlah_tersedia, b.jumlah_stok) AS jumlah_tersedia,
                        COALESCE(k.nama_kategori, '-') AS nama_kategori,
                        COALESCE(swa.sedang_disewa, 0) AS jumlah_disewa
                 FROM barang_inventaris b
                 LEFT JOIN unit_barang u ON b.id_barang = u.id_barang
                 LEFT JOIN kategori k ON b.id_kategori = k.id_kategori
                 LEFT JOIN (
                     SELECT dp.id_barang, SUM(CAST(dp.jml_disewa AS UNSIGNED)) AS sedang_disewa
                     FROM detail_penyewaan dp
                     JOIN penyewaan p ON dp.id_penyewaan = p.id_penyewaan
                     WHERE p.status_penyewaan IN ('Disetujui', 'Disewa')
                     GROUP BY dp.id_barang
                 ) swa ON b.id_barang = swa.id_barang
                 ORDER BY b.id_barang ASC"
            );
        });
    }

    public function getAllFiltered(
        string $keyword = '',
        string $kategori = '',
        string $status = '',
        ?float $minHarga = null,
        ?float $maxHarga = null,
        bool $hanyaTersedia = false,
        string $sortBy = ''
    ): array {
        $items = $this->getAllSortedById();
        $hasil = array_values(array_filter($items, function (array $row) use ($keyword, $kategori, $status, $minHarga, $maxHarga, $hanyaTersedia): bool {
            if ($kategori !== '' && $row['id_kategori'] !== $kategori) {
                return false;
            }

            $tersedia       = (int)($row['jumlah_tersedia'] ?? 0);
            $disewa         = (int)($row['jumlah_disewa'] ?? 0);
            $harga          = (float)($row['harga_sewa'] ?? 0);
            $dalamPerbaikan = (strcasecmp((string)($row['kondisi'] ?? ''), 'Dalam Perbaikan') === 0);

            if ($status === 'perbaikan' && !$dalamPerbaikan) return false;
            if ($status === 'disewa' && ($dalamPerbaikan || $disewa <= 0)) return false;
            if ($status === 'tersedia' && ($dalamPerbaikan || $disewa > 0 || $tersedia <= 0)) return false;

            if ($hanyaTersedia && ($dalamPerbaikan || $tersedia <= 0)) {
                return false;
            }
            if ($minHarga !== null && $harga < $minHarga) {
                return false;
            }
            if ($maxHarga !== null && $harga > $maxHarga) {
                return false;
            }

            if ($keyword !== '') {
                $cocokNama = stripos($row['nama_barang'], $keyword) !== false;
                $cocokDesc = stripos((string)$row['deskripsi'], $keyword) !== false;
                $cocokKode = strcasecmp($row['id_barang'], $keyword) === 0;
                if (!$cocokNama && !$cocokDesc && !$cocokKode) {
                    return false;
                }
            }
            return true;
        }));

        if ($sortBy === 'harga_asc') {
            usort($hasil, fn(array $a, array $b): int => (float)$a['harga_sewa'] <=> (float)$b['harga_sewa']);
        } elseif ($sortBy === 'harga_desc') {
            usort($hasil, fn(array $a, array $b): int => (float)$b['harga_sewa'] <=> (float)$a['harga_sewa']);
        } elseif ($sortBy === 'terbaru') {
            usort($hasil, fn(array $a, array $b): int => strcmp((string)$b['id_barang'], (string)$a['id_barang']));
        }

        return $hasil;
    }

    public function getFeatured(int $limit = 4): array
    {
        $limit = max(1, $limit);
        $semua = $this->getAllSortedById();
        if (empty($semua)) {
            return [];
        }

        $tersedia      = [];
        $tidakTersedia = [];

        foreach ($semua as $row) {
            $kondisi = strtolower(trim((string)($row['kondisi'] ?? '')));
            $siap    = (int)($row['jumlah_tersedia'] ?? 0) > 0
                && !in_array($kondisi, ['dalam perbaikan', 'rusak'], true);

            if ($siap) {
                $tersedia[] = $row;
            } else {
                $tidakTersedia[] = $row;
            }
        }

        $urutan = array_merge($tersedia, $tidakTersedia);

        // Prioritaskan 1 barang perwakilan dari tiap kategori berbeda
        $hasil       = [];
        $katTerpakai = [];
        $sisa        = [];

        foreach ($urutan as $row) {
            $idKat = (string)($row['id_kategori'] ?? '');
            if ($idKat !== '' && !isset($katTerpakai[$idKat])) {
                $katTerpakai[$idKat] = true;
                $hasil[]             = $row;
            } else {
                $sisa[] = $row;
            }

            if (count($hasil) >= $limit) {
                return $hasil;
            }
        }

        // Lengkapi slot tersisa dari barang lain bila kategori kurang dari $limit
        foreach ($sisa as $row) {
            $hasil[] = $row;
            if (count($hasil) >= $limit) {
                break;
            }
        }

        return $hasil;
    }

    /* ================= CRUD KATEGORI (FR-03) ================= */

    private function hasKategoriStatusColumn(): bool
    {
        return AlgoritmaDAA::memoize('kategori_has_status_col', function (): bool {
            $col = Database::fetchOne("SHOW COLUMNS FROM kategori LIKE 'status'");
            return $col !== null;
        });
    }

    public function getAllKategori(bool $hanyaAktif = false): array
    {
        $cacheKey = $hanyaAktif ? 'all_kategori_aktif' : 'all_kategori';

        return AlgoritmaDAA::memoize($cacheKey, function () use ($hanyaAktif) {
            $hasStatus    = $this->hasKategoriStatusColumn();
            $statusSelect = $hasStatus ? "COALESCE(k.status, 'Aktif') AS status" : "'Aktif' AS status";
            $whereSql     = ($hasStatus && $hanyaAktif)
                ? "WHERE COALESCE(k.status, 'Aktif') <> 'Diarsipkan'"
                : '';
            $groupBy      = $hasStatus
                ? "k.id_kategori, k.nama_kategori, k.deskripsi, k.status"
                : "k.id_kategori, k.nama_kategori, k.deskripsi";

            return Database::fetchAll(
                "SELECT k.id_kategori, k.nama_kategori, k.deskripsi, {$statusSelect},
                        COUNT(DISTINCT b.id_barang) AS jumlah_barang,
                        COALESCE(SUM(b.jumlah_stok), 0) AS total_unit
                 FROM kategori k
                 LEFT JOIN barang_inventaris b ON k.id_kategori = b.id_kategori
                 {$whereSql}
                 GROUP BY {$groupBy}
                 ORDER BY k.id_kategori ASC"
            );
        });
    }

    public function simpanKategori(string $namaKategori, string $deskripsi = ''): bool
    {
        $nama = trim($namaKategori);
        if ($nama === '') {
            return false;
        }

        $ok = Database::exec(
            "INSERT INTO kategori (id_kategori, nama_kategori, deskripsi) VALUES (:id, :nama, :desc)",
            [
                ':id'   => Database::generateId('kategori', 'id_kategori', 'KAT'),
                ':nama' => $nama,
                ':desc' => trim($deskripsi),
            ]
        );
        if ($ok) {
            AlgoritmaDAA::clearMemo();
        }
        return $ok;
    }

    public function updateKategori(string $idKategori, string $namaKategori, string $deskripsi = '', string $status = 'Aktif'): bool
    {
        $nama = trim($namaKategori);
        if ($idKategori === '' || $nama === '') {
            return false;
        }

        $statusValid = in_array($status, ['Aktif', 'Diarsipkan'], true) ? $status : 'Aktif';

        if ($this->hasKategoriStatusColumn()) {
            $ok = Database::exec(
                "UPDATE kategori SET nama_kategori = :nama, deskripsi = :desc, status = :status WHERE id_kategori = :id",
                [
                    ':nama'   => $nama,
                    ':desc'   => trim($deskripsi),
                    ':status' => $statusValid,
                    ':id'     => $idKategori,
                ]
            );
        } else {
            $ok = Database::exec(
                "UPDATE kategori SET nama_kategori = :nama, deskripsi = :desc WHERE id_kategori = :id",
                [
                    ':nama' => $nama,
                    ':desc' => trim($deskripsi),
                    ':id'   => $idKategori,
                ]
            );
        }

        if ($ok) {
            AlgoritmaDAA::clearMemo();
        }
        return $ok;
    }

    public function hapusKategori(string $idKategori): bool
    {
        if ($idKategori === '') {
            return false;
        }

        $cek = Database::fetchOne(
            'SELECT COUNT(*) AS total FROM barang_inventaris WHERE id_kategori = :id',
            [':id' => $idKategori]
        );

        if ((int)($cek['total'] ?? 0) > 0) {
            return false;
        }

        $ok = Database::exec('DELETE FROM kategori WHERE id_kategori = :id', [':id' => $idKategori]);
        if ($ok) {
            AlgoritmaDAA::clearMemo();
        }
        return $ok;
    }

    public function getStatistikDashboard(): array
    {
        return AlgoritmaDAA::memoize('stats_dashboard', function () {
            $stok      = Database::fetchOne("SELECT COALESCE(SUM(jumlah_stok), 0) AS t, COALESCE(SUM(jumlah_tersedia), 0) AS s FROM unit_barang");
            $jenis     = Database::fetchOne("SELECT COUNT(*) AS j FROM barang_inventaris");
            $perhatian = Database::fetchOne("SELECT COUNT(*) AS c FROM unit_barang WHERE kondisi IN ('Dalam Perbaikan', 'Rusak')");
            $total     = (int)($stok['t'] ?? 0);
            $tersedia  = (int)($stok['s'] ?? 0);
            return [
                'total'        => $total,
                'jenis_barang' => (int)($jenis['j'] ?? 0),
                'tersedia'     => $tersedia,
                'disewa'       => max(0, $total - $tersedia),
                'perhatian'    => (int)($perhatian['c'] ?? 0),
            ];
        });
    }

    public function getDistribusiKategori(): array
    {
        return AlgoritmaDAA::memoize('distribusi_kategori', function () {
            return Database::fetchAll(
                "SELECT k.id_kategori, k.nama_kategori,
                        COUNT(DISTINCT b.id_barang) AS jumlah_jenis,
                        COALESCE(SUM(u.jumlah_stok), 0) AS total_unit,
                        COALESCE(SUM(u.jumlah_tersedia), 0) AS unit_tersedia
                 FROM kategori k
                 LEFT JOIN barang_inventaris b ON k.id_kategori = b.id_kategori
                 LEFT JOIN unit_barang u ON b.id_barang = u.id_barang
                 GROUP BY k.id_kategori, k.nama_kategori
                 ORDER BY total_unit DESC, k.id_kategori ASC"
            );
        });
    }

    public function getStokKritisAtauPerbaikan(int $limit = 5): array
    {
        $limit = max(1, min(15, $limit));
        return Database::fetchAll(
            "SELECT b.id_barang, COALESCE(u.nama_barang, b.id_barang) AS nama_barang,
                    COALESCE(k.nama_kategori, '-') AS nama_kategori,
                    COALESCE(u.jumlah_tersedia, b.jumlah_stok) AS jumlah_tersedia,
                    b.jumlah_stok, b.kondisi, b.foto
             FROM barang_inventaris b
             LEFT JOIN unit_barang u ON b.id_barang = u.id_barang
             LEFT JOIN kategori k ON b.id_kategori = k.id_kategori
             WHERE b.kondisi IN ('Dalam Perbaikan', 'Rusak')
                OR COALESCE(u.jumlah_tersedia, b.jumlah_stok) <= 1
             ORDER BY (b.kondisi IN ('Dalam Perbaikan', 'Rusak')) DESC,
                      COALESCE(u.jumlah_tersedia, b.jumlah_stok) ASC
             LIMIT {$limit}"
        );
    }
}
