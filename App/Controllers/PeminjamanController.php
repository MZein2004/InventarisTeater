<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Entities\Admin;
use App\Entities\BarangInventaris;
use App\Entities\DetailPeminjaman;
use App\Entities\Peminjam;
use App\Entities\TransaksiPeminjaman;
use App\Middleware\AuthMiddleware;
use App\Entities\Denda;

class PeminjamanController extends BaseController
{
    public function index(): void
    {
        AuthMiddleware::check();
        $isAdmin = ($_SESSION['role'] ?? '') === 'admin';
        $status  = trim($_GET['status'] ?? '');
        $this->render('peminjaman/index', [
            'loans'        => (new TransaksiPeminjaman())->getAll($isAdmin ? null : (string)$_SESSION['id_pengguna'], $status),
            'activeStatus' => $status,
        ]);
    }

    public function create(): void
    {
        $idBarang = trim($_GET['id_barang'] ?? '');
        if (!isset($_SESSION['id_pengguna'])) {
            $_SESSION['redirect_after_login'] = 'page=peminjaman-create&id_barang=' . urlencode($idBarang);
            $this->redirect('page=login&auth_required=1');
        }

        $barang = (new BarangInventaris())->findRowById($idBarang);
        if (!$barang || (int)$barang['jumlah_tersedia'] < 1) exit('Barang tidak tersedia.');
        $this->render('peminjaman/create', ['barang' => $barang]);
    }

    public function store(): void
    {
        $this->requirePost();
        if (!isset($_SESSION['id_pengguna'])) {
            $_SESSION['redirect_after_login'] = 'page=katalog';
            $this->redirect('page=login&auth_required=1');
        }

        $hasil = (new Peminjam((string)$_SESSION['id_pengguna']))->ajukanPinjaman($_POST);
        if (!$hasil['success']) exit(htmlspecialchars($hasil['message'], ENT_QUOTES, 'UTF-8'));
        $this->redirect('page=peminjaman-saya');
    }

    public function verifikasi(): void
    {
        AuthMiddleware::check(true);
        $this->requirePost();
        (new Admin())->verifikasiPeminjaman(trim($_POST['id_peminjaman'] ?? ''), trim($_POST['aksi'] ?? ''));
        $this->redirect('page=peminjaman');
    }

    /** FR-09: Konfirmasi penyerahan fisik barang (Disetujui -> Dipinjam) */
    public function serahkan(): void
    {
        AuthMiddleware::check(true);
        $this->requirePost();
        (new TransaksiPeminjaman())->updateStatus(trim($_POST['id_peminjaman'] ?? ''), 'Dipinjam');
        $this->redirect('page=peminjaman');
    }

    /** FR-10: Form Pengembalian Barang */
    public function pengembalian(): void
    {
        AuthMiddleware::check(true);
        $this->render('pengembalian/create', ['activeLoans' => (new TransaksiPeminjaman())->getPeminjamanAktif()]);
    }

    /** FR-10, FR-12, FR-14: Proses Simpan Pengembalian & Kondisi Barang */
    public function pengembalianStore(): void
    {
        AuthMiddleware::check(true);
        $this->requirePost();
        (new DetailPeminjaman())->catatKondisiPengembalian($_POST, (string)($_SESSION['id_pengguna'] ?? ''));
        $this->redirect('page=pengembalian');
    }

    /** FR-13: Laporan Inventaris & Peminjaman */
    public function laporan(): void
    {
        AuthMiddleware::check(true);
        $this->render('laporan/index', [
            'reports' => (new TransaksiPeminjaman())->getLaporan(trim($_GET['mulai'] ?? ''), trim($_GET['selesai'] ?? '')),
        ]);
    }

    /** Halaman Daftar Denda (Admin melihat semua & pelunasan; Peminjam melihat denda miliknya) */
    public function denda(): void
    {
        AuthMiddleware::check();
        $isAdmin = ($_SESSION['role'] ?? '') === 'admin';
        $status  = trim($_GET['status'] ?? '');
        $denda   = new Denda();

        $this->render('denda/index', [
            'fines'        => $denda->getAll($status, $isAdmin ? null : (string)$_SESSION['id_pengguna']),
            'ringkasan'    => $denda->getRingkasan(),
            'activeStatus' => $status,
            'items'        => $isAdmin ? (new BarangInventaris())->getAllSortedById() : [],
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

    /** Halaman Keranjang Peminjaman Multi-Barang */
    public function keranjang(): void
    {
        $keranjang  = $_SESSION['keranjang'] ?? [];
        $ukuranMap  = $_SESSION['keranjang_ukuran'] ?? [];
        $inventaris = new BarangInventaris();
        $cartItems  = [];

        foreach ($keranjang as $idBarang => $qty) {
            $row = $inventaris->findRowById((string)$idBarang);
            if ($row) {
                $row['qty_keranjang']    = min((int)$qty, max(1, (int)$row['jumlah_tersedia']));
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

        $this->render('peminjaman/keranjang', [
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
        $jumlah   = max(1, (int)($_POST['jml_dipinjam'] ?? 1));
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
    public function keranjangUpdate(): void
    {
        $this->requirePost();

        $quantities = $_POST['qty'] ?? [];
        $inventaris = new BarangInventaris();

        foreach ($quantities as $idBarang => $qty) {
            $idBarang = trim((string)$idBarang);
            $qty      = (int)$qty;
            if ($qty <= 0) {
                unset($_SESSION['keranjang'][$idBarang]);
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
        $hasil     = (new Peminjam((string)$_SESSION['id_pengguna']))->ajukanPinjamanKeranjang($keranjang, $_POST);

        if (!$hasil['success']) {
            $this->redirect('page=keranjang&error=' . urlencode($hasil['message']));
        }

        unset($_SESSION['keranjang']);
        $this->redirect('page=peminjaman-saya');
    }
    /** Penyewa mengunggah bukti transfer sewa */
    public function uploadBukti(): void
    {
        AuthMiddleware::check();
        $this->requirePost();

        $idPjm  = trim((string)($_POST['id_peminjaman'] ?? ''));
        $metode = trim((string)($_POST['metode_pembayaran'] ?? 'Transfer Bank'));
        (new TransaksiPeminjaman())->uploadBuktiPembayaran($idPjm, (string)$_SESSION['id_pengguna'], $metode, $_FILES['bukti_pembayaran'] ?? null);

        $this->redirect('page=peminjaman-saya');
    }

    /** Admin memverifikasi bukti pembayaran sewa ('Lunas' atau 'Tolak') */
    public function verifikasiBayar(): void
    {
        AuthMiddleware::check(true);
        $this->requirePost();

        $idPjm = trim((string)($_POST['id_peminjaman'] ?? ''));
        $aksi  = trim((string)($_POST['aksi'] ?? 'Lunas'));
        (new TransaksiPeminjaman())->verifikasiPembayaran($idPjm, $aksi);

        $this->redirect('page=peminjaman');
    }

    /** Penyewa mengunggah bukti transfer denda */
    public function dendaUploadBukti(): void
    {
        AuthMiddleware::check();
        $this->requirePost();

        $idDenda = trim((string)($_POST['id_denda'] ?? ''));
        (new Denda())->uploadBuktiDenda($idDenda, $_FILES['bukti_pembayaran'] ?? null);

        $this->redirect('page=denda');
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
}
