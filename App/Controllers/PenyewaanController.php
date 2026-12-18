<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Entities\Admin;
use App\Entities\BarangInventaris;
use App\Entities\DetailPenyewaan;
use App\Entities\Penyewa;
use App\Entities\TransaksiPenyewaan;
use App\Middleware\AuthMiddleware;
use App\Entities\Denda;
use App\Config\Database;

class PenyewaanController extends BaseController
{
    public function index(): void
    {
        AuthMiddleware::check();
        $isAdmin = ($_SESSION['role'] ?? '') === 'admin';
        $status  = trim($_GET['status'] ?? '');
        $trx     = new TransaksiPenyewaan();

        if ($isAdmin) {
            $inventaris = new BarangInventaris();
            $this->render('penyewaan/index', [
                'loans'        => $trx->getAll(null, ''),
                'activeStatus' => $status,
                'penyewaList'  => (new Admin())->getAllPengguna(),
                'barangList'   => $inventaris->getAllFiltered('', '', '', null, null, true),
            ]);
            return;
        }

        $this->render('penyewaan/index', [
            'loans'        => $trx->getAll((string)$_SESSION['id_pengguna'], $status),
            'activeStatus' => $status,
        ]);
    }
    public function create(): void
    {
        $idBarang = trim($_GET['id_barang'] ?? '');
        if (!isset($_SESSION['id_pengguna'])) {
            $_SESSION['redirect_after_login'] = 'page=penyewaan-create&id_barang=' . urlencode($idBarang);
            $this->redirect('page=login&auth_required=1');
        }

        $barang = (new BarangInventaris())->findRowById($idBarang);
        if (!$barang || (int)$barang['jumlah_tersedia'] < 1) {
            $this->redirect('page=katalog&error=' . urlencode('Barang tidak tersedia atau stok habis.'));
        }
        $this->render('penyewaan/create', ['barang' => $barang]);
    }

    public function store(): void
    {
        $this->requirePost();
        if (!isset($_SESSION['id_pengguna'])) {
            $_SESSION['redirect_after_login'] = 'page=katalog';
            $this->redirect('page=login&auth_required=1');
        }

        $hasil = (new Penyewa((string)$_SESSION['id_pengguna']))->ajukanSewa($_POST);
        if (!$hasil['success']) {
            $this->redirect('page=katalog&error=' . urlencode((string)$hasil['message']));
        }

        $this->redirect('page=penyewaan-saya');
    }

    public function adminStore(): void
    {
        AuthMiddleware::check(true);
        $this->requirePost();

        $idPenyewa = trim((string)($_POST['id_pengguna'] ?? ''));
        if ($idPenyewa === '') {
            $this->redirect('page=penyewaan&error=' . urlencode('Pilih akun penyewa terlebih dahulu.'));
        }

        $hasil = (new Penyewa($idPenyewa))->ajukanSewa($_POST);
        if (!$hasil['success']) {
            $this->redirect('page=penyewaan&error=' . urlencode($hasil['message']));
        }

        $this->redirect('page=penyewaan&success=1');
    }

    public function verifikasi(): void
    {
        AuthMiddleware::check(true);
        $this->requirePost();
        (new Admin())->verifikasiPenyewaan(trim($_POST['id_penyewaan'] ?? ''), trim($_POST['aksi'] ?? ''));
        $tujuan = (($_POST['redirect_back'] ?? '') === 'dashboard') ? 'page=dashboard' : 'page=penyewaan';
        $this->redirect($tujuan);
    }
    /** FR-09: Konfirmasi penyerahan fisik barang (Disetujui -> Disewa) */
    public function serahkan(): void
    {
        AuthMiddleware::check(true);
        $this->requirePost();
        (new TransaksiPenyewaan())->updateStatus(trim($_POST['id_penyewaan'] ?? ''), 'Disewa');
        $this->redirect('page=penyewaan');
    }

    /** FR-10: Halaman Antrean & Pencatatan Pengembalian Barang */
    public function pengembalian(): void
    {
        AuthMiddleware::check(true);
        $this->render('pengembalian/create', [
            'activeLoans' => (new TransaksiPenyewaan())->getPenyewaanAktif(),
            'returnQueue' => (new DetailPenyewaan())->getAntreanPengembalian(),
        ]);
    }

    /** FR-10, FR-12, FR-14: Proses Simpan Pengembalian & Kondisi Barang */
    public function pengembalianStore(): void
    {
        AuthMiddleware::check(true);
        $this->requirePost();
        $ok = (new DetailPenyewaan())->catatKondisiPengembalian($_POST, (string)($_SESSION['id_pengguna'] ?? ''));
        $this->redirect($ok
            ? 'page=pengembalian&success=1'
            : 'page=pengembalian&error=' . urlencode('Gagal mencatat pengembalian barang. Pastikan transaksi masih aktif.'));
    }

    /** FR-13: Laporan Inventaris & Penyewaan */
    public function laporan(): void
    {
        AuthMiddleware::check(true);
        $periode = trim((string)($_GET['periode'] ?? ''));
        $this->render('laporan/index', [
            'laporan' => (new TransaksiPenyewaan())->getLaporanBulanan($periode),
        ]);
    }

    /** Halaman Daftar Denda (Admin melihat semua & pelunasan; Penyewa melihat denda miliknya) */
    /** Halaman Daftar Denda (Admin melihat semua & pelunasan; Penyewa melihat denda miliknya) */
    public function denda(): void
    {
        AuthMiddleware::check();
        $isAdmin = ($_SESSION['role'] ?? '') === 'admin';
        $status  = trim($_GET['status'] ?? '');
        $denda   = new Denda();

        if ($isAdmin) {
            $this->render('denda/index', [
                'fines'         => $denda->getAll('', null),
                'ringkasan'     => $denda->getRingkasan(),
                'activeStatus'  => $status,
                'items'         => (new BarangInventaris())->getAllSortedById(),
                'recentRentals' => (new TransaksiPenyewaan())->getAll(null, ''),
            ]);
            return;
        }

        $this->render('denda/index', [
            'fines'        => $denda->getAll($status, (string)$_SESSION['id_pengguna']),
            'ringkasan'    => ['total_belum' => 0, 'total_lunas' => 0, 'kasus_aktif' => 0],
            'activeStatus' => $status,
            'items'        => [],
        ]);
    }

    /** Admin mencatat denda manual (misal kerusakan/kehilangan barang) */
    public function dendaStore(): void
    {
        AuthMiddleware::check(true);
        $this->requirePost();

        $idBarang = trim($_POST['id_barang'] ?? '');
        $alasan   = trim($_POST['alasan'] ?? '');
        $biaya    = (float)($_POST['jml_biaya'] ?? 0);

        if ($idBarang !== '' && $alasan !== '' && $biaya > 0) {
            (new Denda())->simpanDenda($idBarang, $alasan, $biaya);
        }
        $this->redirect('page=denda');
    }

    /** Halaman Keranjang penyewaan Multi-Barang */
    public function keranjang(): void
    {
        $keranjang  = $_SESSION['keranjang'] ?? [];
        $ukuranMap  = $_SESSION['keranjang_ukuran'] ?? [];
        $inventaris = new BarangInventaris();
        $cartItems  = [];

        foreach ($keranjang as $idBarang => $qty) {
            $row = $inventaris->findRowById((string)$idBarang);
            if ($row && (int)$row['jumlah_tersedia'] > 0) {
                $row['qty_keranjang']    = min((int)$qty, (int)$row['jumlah_tersedia']);
                $row['ukuran_keranjang'] = $ukuranMap[$idBarang] ?? '-';
                $cartItems[] = $row;
            } else {
                unset($_SESSION['keranjang'][$idBarang], $_SESSION['keranjang_ukuran'][$idBarang]);
            }
        }

        $userProfile = null;
        if (isset($_SESSION['id_pengguna'])) {
            $userProfile = \App\Config\Database::fetchOne(
                "SELECT nama, email, no_telp FROM pengguna WHERE id_pengguna = :id",
                [':id' => $_SESSION['id_pengguna']]
            );
        }

        $this->render('penyewaan/keranjang', [
            'cartItems'    => $cartItems,
            'userProfile'  => $userProfile,
            'errorMessage' => $_GET['error'] ?? '',
            'infoMessage'  => isset($_GET['added']) ? 'Barang berhasil ditambahkan ke keranjang.' : '',
        ]);
    }

    /** Menambahkan barang ke $_SESSION['keranjang'] tanpa wajib login */
    public function keranjangTambah(): void
    {
        $this->requirePost();

        $idBarang = trim((string)($_POST['id_barang'] ?? ''));
        $jumlah   = max(1, (int)($_POST['jml_disewa'] ?? 1));
        $ukuran   = trim((string)($_POST['ukuran'] ?? ''));
        $barang   = (new BarangInventaris())->findRowById($idBarang);

        if ($barang && (int)$barang['jumlah_tersedia'] > 0) {
            $saatIni = (int)($_SESSION['keranjang'][$idBarang] ?? 0);
            $_SESSION['keranjang'][$idBarang] = min((int)$barang['jumlah_tersedia'], $saatIni + $jumlah);
            if ($ukuran !== '') {
                $_SESSION['keranjang_ukuran'][$idBarang] = $ukuran;
            }
        }

        $asal = trim((string)($_POST['redirect_to'] ?? 'katalog'));
        if ($asal === 'keranjang') {
            $this->redirect('page=keranjang');
        } elseif ($asal === 'detail') {
            $this->redirect('page=inventaris-detail&id=' . urlencode($idBarang) . '&added=1');
        }
        $this->redirect('page=katalog&added=1');
    }

    /** Mengubah jumlah item di dalam keranjang */
    /** Mengubah jumlah item di dalam keranjang */
    public function keranjangUpdate(): void
    {
        $this->requirePost();

        $quantities = $_POST['qty'] ?? [];
        if (!is_array($quantities)) {
            $this->redirect('page=keranjang');
        }

        $inventaris = new BarangInventaris();

        foreach ($quantities as $idBarang => $qty) {
            $idBarang = trim((string)$idBarang);
            $qty      = (int)$qty;
            if ($qty <= 0) {
                unset($_SESSION['keranjang'][$idBarang], $_SESSION['keranjang_ukuran'][$idBarang]);
                continue;
            }
            $barang = $inventaris->findRowById($idBarang);
            if ($barang && (int)$barang['jumlah_tersedia'] > 0) {
                $_SESSION['keranjang'][$idBarang] = min((int)$barang['jumlah_tersedia'], $qty);
            }
        }
        $this->redirect('page=keranjang');
    }

    /** Menghapus 1 item dari keranjang */
    public function keranjangHapus(): void
    {
        $idBarang = trim((string)($_GET['id_barang'] ?? ''));
        unset($_SESSION['keranjang'][$idBarang], $_SESSION['keranjang_ukuran'][$idBarang]);
        $this->redirect('page=keranjang');
    }

    /** Checkout keranjang: wajib login saat pengajuan dikirim */
    public function keranjangCheckout(): void
    {
        $this->requirePost();

        if (!isset($_SESSION['id_pengguna'])) {
            $_SESSION['redirect_after_login'] = 'page=keranjang';
            $this->redirect('page=login&auth_required=1');
        }

        $keranjang = $_SESSION['keranjang'] ?? [];
        $hasil     = (new Penyewa((string)$_SESSION['id_pengguna']))->ajukanSewaKeranjang($keranjang, $_POST);

        if (!$hasil['success']) {
            $this->redirect('page=keranjang&error=' . urlencode($hasil['message']));
        }

        unset($_SESSION['keranjang'], $_SESSION['keranjang_ukuran']);

        $idpenyewaan = (string)($hasil['id_penyewaan'] ?? $hasil['id'] ?? '');
        if ($idpenyewaan === '') {
            $terbaru = Database::fetchOne(
                "SELECT id_penyewaan FROM penyewaan WHERE id_pengguna = :uid ORDER BY id_penyewaan DESC LIMIT 1",
                [':uid' => (string)($_SESSION['id_pengguna'] ?? '')]
            );
            $idpenyewaan = (string)($terbaru['id_penyewaan'] ?? '');
        }

        if ($idpenyewaan !== '') {
            $this->redirect("page=pembayaran&id={$idpenyewaan}");
        }
        $this->redirect('page=penyewaan-saya');
    }


    /** Admin memverifikasi bukti pembayaran sewa ('Lunas' atau 'Tolak') */
    public function verifikasiBayar(): void
    {
        AuthMiddleware::check(true);
        $this->requirePost();

        $idPjm = trim((string)($_POST['id_penyewaan'] ?? ''));
        $aksi  = trim((string)($_POST['aksi'] ?? 'Lunas'));
        (new TransaksiPenyewaan())->verifikasiPembayaran($idPjm, $aksi);

        $tujuan = (($_POST['redirect_back'] ?? '') === 'dashboard') ? 'page=dashboard' : 'page=penyewaan';
        $this->redirect($tujuan);
    }

    /** Admin memverifikasi bukti pembayaran denda ('Dibayar' atau 'Tolak') */
    public function dendaLunasi(): void
    {
        AuthMiddleware::check(true);
        $this->requirePost();

        $idDenda = trim((string)($_POST['id_denda'] ?? ''));
        $aksi    = trim((string)($_POST['aksi'] ?? 'Dibayar'));
        if ($idDenda !== '') {
            (new Denda())->verifikasiDenda($idDenda, $aksi);
        }
        $this->redirect('page=denda');
    }
    public function showPembayaran(): void
    {
        AuthMiddleware::check();

        $idPenyewaan = trim((string)($_GET['id'] ?? ''));
        $idPengguna  = (string)($_SESSION['id_pengguna'] ?? '');

        $transaksi = Database::fetchOne(
            "SELECT * FROM penyewaan WHERE id_penyewaan = :id AND id_pengguna = :uid LIMIT 1",
            [':id' => $idPenyewaan, ':uid' => $idPengguna]
        );

        if (!$transaksi) {
            $this->redirect('page=dashboard');
        }

        $this->render('penyewaan/pembayaran', [
            'transaksi'    => $transaksi,
            'errorMessage' => trim((string)($_GET['error'] ?? '')),
            'infoMessage'  => '',
        ]);
    }
}
