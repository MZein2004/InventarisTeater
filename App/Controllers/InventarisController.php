<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Algorithms\AlgoritmaDAA;
use App\Entities\Admin;
use App\Entities\BarangInventaris;
use App\Entities\Kostum;
use App\Entities\Properti;
use App\Middleware\AuthMiddleware;
use App\Entities\VarianBarang;

class InventarisController extends BaseController
{
    private BarangInventaris $inventaris;
    private VarianBarang $varian;

    private const CLASS_MAP = [
        'KAT00001' => Kostum::class,
        'KAT00002' => Properti::class,
    ];

    public function __construct()
    {
        parent::__construct();
        $this->inventaris = new BarangInventaris();
        $this->varian     = new VarianBarang();
    }

    private function buatEntitasBarang(array $data): BarangInventaris
    {
        $class = self::CLASS_MAP[trim($data['id_kategori'] ?? '')] ?? BarangInventaris::class;
        return new $class($data);
    }

    public function index(): void
    {
        AuthMiddleware::check(true);
        $q        = is_string($_GET['q'] ?? null)        ? trim($_GET['q'])        : '';
        $kategori = is_string($_GET['kategori'] ?? null) ? trim($_GET['kategori']) : '';
        $status   = is_string($_GET['status'] ?? null)   ? trim($_GET['status'])   : '';
        $items    = $this->inventaris->getAllFiltered($q, $kategori, $status);
        $varianMap = $this->varian->getByBarangIds(array_column($items, 'id_barang'));
        foreach ($items as &$row) {
            $row['varian_list'] = $varianMap[(string)$row['id_barang']] ?? [];
        }
        unset($row);

        $this->render('inventaris/index', [
            'items'     => $items,
            'kategoris' => $this->inventaris->getAllKategori(),
        ]);
    }

    public function home(): void
    {
        $this->render('home', [
            'kategoris'     => $this->inventaris->getAllKategori(true),
            'featuredItems' => $this->inventaris->getFeatured(4),
        ]);
    }

    public function katalog(): void
    {
        $q        = is_string($_GET['q'] ?? null)        ? trim($_GET['q'])        : '';
        $kategori = is_string($_GET['kategori'] ?? null) ? trim($_GET['kategori']) : '';
        $minHarga      = isset($_GET['min_harga']) && $_GET['min_harga'] !== '' ? (float)$_GET['min_harga'] : null;
        $maxHarga      = isset($_GET['max_harga']) && $_GET['max_harga'] !== '' ? (float)$_GET['max_harga'] : null;
        $hanyaTersedia = isset($_GET['tersedia']) && $_GET['tersedia'] === '1';
        $sortBy   = is_string($_GET['sort'] ?? null)     ? trim($_GET['sort'])     : '';

        $items = $this->inventaris->getAllFiltered($q, $kategori, '', $minHarga, $maxHarga, $hanyaTersedia, $sortBy);
        $saran = empty($items) ? AlgoritmaDAA::saranTerdekat($q, $this->inventaris->getAllSortedById()) : null;

        $this->render('inventaris/katalog', [
            'daftarBarang'   => $items,
            'daftarKategori' => $this->inventaris->getAllKategori(true),
            'kategoriAktif'  => $kategori,
            'keyword'        => $q,
            'saranPencarian' => $saran,
        ]);
    }

    public function detail(): void
    {
        $id     = trim($_GET['id'] ?? '');
        $barang = $this->inventaris->findRowById($id);
        if (!$barang) {
            http_response_code(404);
            exit('Data barang tidak ditemukan.');
        }
        $this->render('inventaris/detail', [
            'barang'       => $barang,
            'daftarVarian' => $this->varian->getByBarang($id),
        ]);
    }

    public function create(): void
    {
        AuthMiddleware::check(true);
        $this->render('inventaris/form', [
            'kategoris'    => $this->inventaris->getAllKategori(),
            'barang'       => null,
            'daftarVarian' => [],
        ]);
    }

    public function store(): void
    {
        AuthMiddleware::check(true);
        $this->requirePost();

        $entitas  = $this->buatEntitasBarang($_POST);
        $berhasil = (new Admin())->tambahBarang($entitas, $_FILES['foto'] ?? null);
        if (!$berhasil) {
            exit('Gagal menyimpan barang: ' . htmlspecialchars($entitas->getLastError(), ENT_QUOTES, 'UTF-8'));
        }

        $this->redirect('page=inventaris');
    }

    public function edit(): void
    {
        AuthMiddleware::check(true);
        $id     = trim($_GET['id'] ?? '');
        $barang = $this->inventaris->findRowById($id);
        if (!$barang) {
            http_response_code(404);
            exit('Barang tidak ditemukan.');
        }
        $this->render('inventaris/form', [
            'kategoris'    => $this->inventaris->getAllKategori(),
            'barang'       => $barang,
            'daftarVarian' => $this->varian->getByBarang($id),
        ]);
    }
    public function update(): void
    {
        AuthMiddleware::check(true);
        $this->requirePost();

        $entitas = $this->buatEntitasBarang($_POST);
        if (!$entitas->update()) {
            exit('Gagal memperbarui barang: ' . htmlspecialchars($entitas->getLastError(), ENT_QUOTES, 'UTF-8'));
        }

        $this->redirect('page=inventaris');
    }

    public function delete(): void
    {
        AuthMiddleware::check(true);
        $this->requirePost();

        $id = trim((string)($_POST['id_barang'] ?? '')) !== '' ? trim((string)($_POST['id_barang'] ?? '')) : '';
        if ($id === '') {
            $this->redirect('page=inventaris&error=' . urlencode('ID barang tidak valid.'));
        }

        try {
            $this->inventaris->hapus($id);
            $this->redirect('page=inventaris');
        } catch (\RuntimeException $e) {
            $this->redirect('page=inventaris&error=' . urlencode($e->getMessage()));
        } catch (\Throwable $e) {
            error_log('[InventarisController::delete] ' . $e->getMessage());
            $this->redirect('page=inventaris&error=' . urlencode('Gagal menghapus barang. Silakan coba lagi.'));
        }
    }

    public function selesaiPerbaikan(): void
    {
        AuthMiddleware::check(true);
        $this->requirePost();
        $idVarian = trim((string)($_POST['id_varian'] ?? ''));
        $idBarang = trim((string)($_POST['id_barang'] ?? ''));
        $jml      = max(1, (int)($_POST['jumlah_pulih'] ?? 1));

        if ($idVarian !== '') {
            $this->varian->selesaiPerbaikanVarian($idVarian, $jml);
        } elseif ($idBarang !== '') {
            $this->inventaris->selesaiPerbaikan($idBarang, $jml);
        }
        $this->redirect('page=inventaris');
    }



    public function kategori(): void
    {
        AuthMiddleware::check(true);
        $this->render('inventaris/kategori', [
            'kategoris' => $this->inventaris->getAllKategori(),
            'errorMsg'  => isset($_GET['error']) ? 'Kategori tidak dapat dihapus karena masih digunakan oleh data barang.' : '',
        ]);
    }

    public function kategoriStore(): void
    {
        AuthMiddleware::check(true);
        $this->requirePost();
        $this->inventaris->simpanKategori(
            (string)($_POST['nama_kategori'] ?? ''),
            (string)($_POST['deskripsi'] ?? '')
        );
        $this->redirect('page=kategori');
    }

    public function kategoriUpdate(): void
    {
        AuthMiddleware::check(true);
        $this->requirePost();
        $this->inventaris->updateKategori(
            trim($_POST['id_kategori'] ?? ''),
            (string)($_POST['nama_kategori'] ?? ''),
            (string)($_POST['deskripsi'] ?? ''),
            (string)($_POST['status'] ?? 'Aktif')
        );
        $this->redirect('page=kategori');
    }

    public function kategoriDelete(): void
    {
        AuthMiddleware::check(true);
        $this->requirePost();

        $id = trim((string)($_POST['id_kategori'] ?? ''));
        $ok = $this->inventaris->hapusKategori($id);
        $this->redirect($ok ? 'page=kategori' : 'page=kategori&error=1');
    }
}
