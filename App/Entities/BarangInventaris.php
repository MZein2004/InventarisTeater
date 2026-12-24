<?php

declare(strict_types=1);

namespace App\Entities;

use App\Algorithms\AlgoritmaDAA;
use App\Config\Database;
use App\Services\FileUploadValidator;
use RuntimeException;
use Throwable;

class BarangInventaris
{
    protected string $id_barang = '';
    protected string $id_kategori = '';
    protected string $nama_barang = '';
    protected string $deskripsi = '';
    protected int $jumlah_stok = 0;
    protected int $jumlah_tersedia = 0;
    protected ?int $jumlah_perbaikan = null;
    protected float $harga_sewa = 0.0;
    protected string $kondisi = 'Baik';
    protected string $lastError = '';
    protected array $varian = [];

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
        if (array_key_exists('jumlah_perbaikan', $data) && $data['jumlah_perbaikan'] !== '') {
            $this->jumlah_perbaikan = max(0, (int)$data['jumlah_perbaikan']);
        }
        if (isset($data['varian']) && is_array($data['varian'])) {
            $this->varian = $data['varian'];
        }
        $this->harga_sewa      = max(0.0, (float)($data['harga_sewa'] ?? $this->harga_sewa));
        $this->kondisi         = trim((string)($data['kondisi'] ?? $this->kondisi));
    }

    public function getLastError(): string
    {
        return $this->lastError;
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
                $foto = (new FileUploadValidator(2))
                    ->validateAndStoreImage($file, $dir);
            } catch (Throwable $e) {
                $this->lastError = $e->getMessage();
                return false;
            }
        }

        $pdo = Database::getConnection();
        try {
            $pdo->beginTransaction();
            $idBrg         = Database::generateId('barang_inventaris', 'id_barang', 'BRG');
            $idUnt         = Database::generateId('unit_barang', 'id_unit', 'UNT');
            $desc          = $this->buildDeskripsiLengkap();
            $perbaikanAwal = max(0, min($this->jumlah_stok, $this->jumlah_perbaikan ?? 0));
            $tersediaAwal  = max(0, min($this->jumlah_stok - $perbaikanAwal, $this->jumlah_tersedia));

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
                "INSERT INTO unit_barang (id_unit, id_barang, id_kategori, nama_barang, deskripsi, jumlah_stok, jumlah_tersedia, jumlah_perbaikan, harga_sewa, kondisi, foto)
                 VALUES (:uid, :bid, :kat, :nama, :desc, :stok, :tersedia, :perbaikan, :harga, :kondisi, :foto)",
                [
                    ':uid'       => $idUnt,
                    ':bid'       => $idBrg,
                    ':kat'       => $this->id_kategori,
                    ':nama'      => $this->nama_barang,
                    ':desc'      => $desc,
                    ':stok'      => $this->jumlah_stok,
                    ':tersedia'  => $tersediaAwal,
                    ':perbaikan' => $perbaikanAwal,
                    ':harga'     => $this->harga_sewa,
                    ':kondisi'   => $this->kondisi,
                    ':foto'      => $foto,
                ]
            );

            $daftarVarian = !empty($this->varian) ? $this->varian : [[
                'ukuran'           => VarianBarang::UKURAN_STANDAR,
                'jumlah_stok'      => $this->jumlah_stok,
                'jumlah_perbaikan' => $perbaikanAwal,
            ]];

            (new VarianBarang())->simpanBanyakUntukBarang($idBrg, $daftarVarian);

            $pdo->commit();
            AlgoritmaDAA::clearMemo();
            return true;
        } catch (Throwable $e) {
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
        if ($this->id_barang === '') {
            $this->lastError = 'ID barang tidak valid.';
            return false;
        }

        $pdo = Database::getConnection();
        try {
            $pdo->beginTransaction();
            $desc = $this->buildDeskripsiLengkap();

            Database::exec(
                "UPDATE barang_inventaris
                 SET id_kategori = :kat, deskripsi = :desc, harga_sewa = :harga
                 WHERE id_barang = :id",
                [
                    ':kat'   => $this->id_kategori,
                    ':desc'  => $desc,
                    ':harga' => $this->harga_sewa,
                    ':id'    => $this->id_barang,
                ]
            );

            Database::exec(
                "UPDATE unit_barang
                 SET id_kategori = :kat, nama_barang = :nama, deskripsi = :desc, harga_sewa = :harga
                 WHERE id_barang = :id",
                [
                    ':kat'   => $this->id_kategori,
                    ':nama'  => $this->nama_barang,
                    ':desc'  => $desc,
                    ':harga' => $this->harga_sewa,
                    ':id'    => $this->id_barang,
                ]
            );

            $varianEntity = new VarianBarang();
            if (!empty($this->varian)) {
                $varianEntity->simpanBanyakUntukBarang($this->id_barang, $this->varian);
            } else {
                $existingVarian = $varianEntity->getByBarang($this->id_barang);
                if (!empty($existingVarian)) {
                    $varianEntity->sinkronRingkasanBarang($this->id_barang);
                } else {
                    $perbaikanAwal = max(0, min($this->jumlah_stok, $this->jumlah_perbaikan ?? 0));
                    $varianEntity->simpanBanyakUntukBarang($this->id_barang, [[
                        'ukuran'           => VarianBarang::UKURAN_STANDAR,
                        'jumlah_stok'      => $this->jumlah_stok,
                        'jumlah_perbaikan' => $perbaikanAwal,
                    ]]);
                }
            }

            $pdo->commit();
            AlgoritmaDAA::clearMemo();
            return true;
        } catch (Throwable $e) {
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
                "SELECT jumlah_stok, jumlah_tersedia,
                        COALESCE(jumlah_perbaikan, 0) AS jumlah_perbaikan, kondisi
                 FROM unit_barang
                 WHERE id_barang = :id
                 FOR UPDATE",
                [':id' => $idBarang]
            );
            if (!$unit) {
                $pdo->rollBack();
                return false;
            }

            $stok          = (int)$unit['jumlah_stok'];
            $tersediaLama  = (int)$unit['jumlah_tersedia'];
            $perbaikanLama = (int)$unit['jumlah_perbaikan'];
            $statusRusak   = in_array($unit['kondisi'], ['Dalam Perbaikan', 'Rusak'], true);

            if ($perbaikanLama <= 0 && !$statusRusak) {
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

            if ($perbaikanLama > 0) {
                $pulih         = min($perbaikanLama, max(1, $jumlahPulih));
                $perbaikanBaru = $perbaikanLama - $pulih;
                $batasAtas     = max(0, $stok - $sedangDisewa - $perbaikanBaru);
                $tersediaBaru  = min($batasAtas, $tersediaLama + $pulih);
                $kondisiBaru   = ($stok > 0 && $perbaikanBaru >= $stok) ? 'Dalam Perbaikan' : 'Baik';
            } else {
                $perbaikanBaru = 0;
                $batasAtas     = max(0, $stok - $sedangDisewa);
                $tersediaBaru  = min($batasAtas, $tersediaLama + max(1, $jumlahPulih));
                $kondisiBaru   = 'Baik';
            }

            Database::exec(
                "UPDATE unit_barang
                 SET jumlah_tersedia = :tersedia,
                     jumlah_perbaikan = :perbaikan,
                     kondisi = :kondisi
                 WHERE id_barang = :id",
                [
                    ':tersedia'  => $tersediaBaru,
                    ':perbaikan' => $perbaikanBaru,
                    ':kondisi'   => $kondisiBaru,
                    ':id'        => $idBarang,
                ]
            );
            Database::exec(
                "UPDATE barang_inventaris SET kondisi = :kondisi WHERE id_barang = :id",
                [':kondisi' => $kondisiBaru, ':id' => $idBarang]
            );

            $pdo->commit();
            AlgoritmaDAA::clearMemo();
            return true;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $this->lastError = $e->getMessage();
            return false;
        }
    }

    public function hapus(string $idBarang): void
    {
        $cek = Database::fetchOne(
            'SELECT COUNT(*) AS total FROM detail_penyewaan WHERE id_barang = :id',
            [':id' => $idBarang]
        );
        if ((int)($cek['total'] ?? 0) > 0) {
            throw new RuntimeException(
                'Barang tidak dapat dihapus karena masih memiliki riwayat atau transaksi penyewaan terkait.'
            );
        }

        $cekDenda = Database::fetchOne(
            'SELECT COUNT(*) AS total FROM denda WHERE id_barang = :id',
            [':id' => $idBarang]
        );
        if ((int)($cekDenda['total'] ?? 0) > 0) {
            throw new RuntimeException(
                'Barang tidak dapat dihapus karena masih memiliki riwayat catatan denda terkait.'
            );
        }

        $rowFoto = Database::fetchOne(
            'SELECT foto FROM barang_inventaris WHERE id_barang = :id',
            [':id' => $idBarang]
        );
        if (!$rowFoto) {
            throw new RuntimeException('Data barang tidak ditemukan.');
        }

        $pdo = Database::getConnection();
        try {
            $pdo->beginTransaction();
            Database::exec('DELETE FROM varian_barang WHERE id_barang = :id', [':id' => $idBarang]);
            Database::exec('DELETE FROM unit_barang WHERE id_barang = :id', [':id' => $idBarang]);
            Database::exec('DELETE FROM barang_inventaris WHERE id_barang = :id', [':id' => $idBarang]);
            $pdo->commit();
            AlgoritmaDAA::clearMemo();

            $namaFoto = basename((string)($rowFoto['foto'] ?? ''));
            $pathFoto = __DIR__ . '/../../assets/uploads/' . $namaFoto;
            if ($namaFoto !== '' && is_file($pathFoto)) {
                @unlink($pathFoto);
            }
        } catch (Throwable $e) {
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
                        COALESCE(u.jumlah_perbaikan, 0) AS jumlah_perbaikan,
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

            $stok                = (int)($row['jumlah_stok'] ?? 0);
            $tersedia            = (int)($row['jumlah_tersedia'] ?? 0);
            $disewa              = (int)($row['jumlah_disewa'] ?? 0);
            $perbaikan           = (int)($row['jumlah_perbaikan'] ?? 0);
            $harga               = (float)($row['harga_sewa'] ?? 0);
            $kondisiRusak        = in_array(strtolower(trim((string)($row['kondisi'] ?? ''))), ['dalam perbaikan', 'rusak'], true);
            $dalamPerbaikanSemua = ($stok > 0 && $perbaikan >= $stok) || ($perbaikan === 0 && $kondisiRusak);
            $adaPerawatan        = ($perbaikan > 0) || $dalamPerbaikanSemua;

            if ($status === 'perbaikan' && !$adaPerawatan) {
                return false;
            }
            if ($status === 'disewa' && $disewa <= 0) {
                return false;
            }
            if ($status === 'tersedia' && ($dalamPerbaikanSemua || $tersedia <= 0)) {
                return false;
            }

            if ($hanyaTersedia && ($dalamPerbaikanSemua || $tersedia <= 0)) {
                return false;
            }
            if ($minHarga !== null && $harga < $minHarga) {
                return false;
            }
            if ($maxHarga !== null && $harga > $maxHarga) {
                return false;
            }

            if ($keyword !== '') {
                $cocokNama = mb_stripos((string)$row['nama_barang'], $keyword) !== false;
                $cocokDesc = mb_stripos((string)$row['deskripsi'], $keyword) !== false;
                $cocokKode = strcasecmp((string)$row['id_barang'], $keyword) === 0;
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

        $daftarTersedia = [];
        $tidakTersedia  = [];

        foreach ($semua as $row) {
            $stok        = (int)($row['jumlah_stok'] ?? 0);
            $jmlTersedia = (int)($row['jumlah_tersedia'] ?? 0);
            $perbaikan   = (int)($row['jumlah_perbaikan'] ?? 0);
            $kondisi     = strtolower(trim((string)($row['kondisi'] ?? '')));
            $semuaRusak  = ($stok > 0 && $perbaikan >= $stok)
                || ($perbaikan === 0 && in_array($kondisi, ['dalam perbaikan', 'rusak'], true));
            $siap        = ($jmlTersedia > 0 && !$semuaRusak);

            if ($siap) {
                $daftarTersedia[] = $row;
            } else {
                $tidakTersedia[] = $row;
            }
        }

        $urutan      = array_merge($daftarTersedia, $tidakTersedia);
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

        foreach ($sisa as $row) {
            $hasil[] = $row;
            if (count($hasil) >= $limit) {
                break;
            }
        }

        return $hasil;
    }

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
            $stok = Database::fetchOne(
                "SELECT COALESCE(SUM(jumlah_stok), 0) AS t,
                        COALESCE(SUM(jumlah_tersedia), 0) AS s,
                        COALESCE(SUM(jumlah_perbaikan), 0) AS p
                 FROM unit_barang"
            );
            $disewaRow = Database::fetchOne(
                "SELECT COALESCE(SUM(CAST(dp.jml_disewa AS UNSIGNED)), 0) AS d
                 FROM detail_penyewaan dp
                 JOIN penyewaan p ON dp.id_penyewaan = p.id_penyewaan
                 WHERE p.status_penyewaan IN ('Disetujui', 'Disewa')"
            );
            $jenis     = Database::fetchOne("SELECT COUNT(*) AS j FROM barang_inventaris");
            $perhatian = Database::fetchOne(
                "SELECT COUNT(*) AS c
                 FROM unit_barang
                 WHERE jumlah_perbaikan > 0 OR kondisi IN ('Dalam Perbaikan', 'Rusak')"
            );
            $total     = (int)($stok['t'] ?? 0);
            $tersedia  = (int)($stok['s'] ?? 0);
            $perbaikan = (int)($stok['p'] ?? 0);

            return [
                'total'        => $total,
                'jenis_barang' => (int)($jenis['j'] ?? 0),
                'tersedia'     => $tersedia,
                'disewa'       => (int)($disewaRow['d'] ?? 0),
                'perbaikan'    => $perbaikan,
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
                    COALESCE(u.jumlah_perbaikan, 0) AS jumlah_perbaikan,
                    b.jumlah_stok, b.kondisi, b.foto
             FROM barang_inventaris b
             LEFT JOIN unit_barang u ON b.id_barang = u.id_barang
             LEFT JOIN kategori k ON b.id_kategori = k.id_kategori
             WHERE COALESCE(u.jumlah_perbaikan, 0) > 0
                OR b.kondisi IN ('Dalam Perbaikan', 'Rusak')
                OR COALESCE(u.jumlah_tersedia, b.jumlah_stok) <= 1
             ORDER BY (COALESCE(u.jumlah_perbaikan, 0) > 0 OR b.kondisi IN ('Dalam Perbaikan', 'Rusak')) DESC,
                      COALESCE(u.jumlah_tersedia, b.jumlah_stok) ASC
             LIMIT {$limit}"
        );
    }
}
