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
use App\Entities\Pengiriman;
use App\Entities\VarianBarang;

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
            $barangList = $inventaris->getAllFiltered('', '', '', null, null, true);

            $this->render('penyewaan/index', [
                'loans'        => $trx->getAll(null, ''),
                'activeStatus' => $status,
                'penyewaList'  => (new Admin())->getAllPengguna(),
                'barangList'   => $barangList,
                'varianMap'    => (new VarianBarang())->getByBarangIds(array_column($barangList, 'id_barang')),
                'ongkirFlat'   => \App\Services\ProsesPenyewaan::ONGKIR_FLAT,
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
        $idVarian = trim((string)($_GET['id_varian'] ?? ''));
        $idBarang = trim((string)($_GET['id_barang'] ?? ''));

        if (!isset($_SESSION['id_pengguna'])) {
            $target = $idVarian !== ''
                ? 'page=penyewaan-create&id_varian=' . urlencode($idVarian)
                : 'page=penyewaan-create&id_barang=' . urlencode($idBarang);
            $_SESSION['redirect_after_login'] = $target;
            $this->redirect('page=login&auth_required=1');
        }

        $varianEntity = new VarianBarang();
        if ($idVarian !== '') {
            $varian = $varianEntity->findById($idVarian);
            if ($varian) {
                $idBarang = (string)$varian['id_barang'];
            }
        }

        $barang = (new BarangInventaris())->findRowById($idBarang);
        if (!$barang || (int)$barang['jumlah_tersedia'] < 1) {
            $this->redirect('page=katalog&error=' . urlencode('Barang tidak tersedia atau stok habis.'));
        }

        $daftarVarian = $varianEntity->getByBarang($idBarang);
        if ($idVarian === '') {
            foreach ($daftarVarian as $v) {
                if ((int)$v['jumlah_tersedia'] > 0) {
                    $idVarian = (string)$v['id_varian'];
                    break;
                }
            }
        }

        $userProfile = Database::fetchOne(
            "SELECT nama, email, no_telp, alamat FROM pengguna WHERE id_pengguna = :id",
            [':id' => $_SESSION['id_pengguna']]
        );

        $this->render('penyewaan/create', [
            'barang'           => $barang,
            'daftarVarian'     => $daftarVarian,
            'selectedVarianId' => $idVarian,
            'userProfile'      => $userProfile,
            'ongkirFlat'       => \App\Services\ProsesPenyewaan::ONGKIR_FLAT,
            'errorMessage'     => $_GET['error'] ?? '',
        ]);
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
            $idBarang = trim((string)($_POST['id_barang'] ?? ''));
            $idVarian = trim((string)($_POST['id_varian'] ?? ''));
            if ($idVarian !== '') {
                $tujuan = 'page=penyewaan-create&id_varian=' . urlencode($idVarian) . '&error=' . urlencode((string)$hasil['message']);
            } elseif ($idBarang !== '') {
                $tujuan = 'page=penyewaan-create&id_barang=' . urlencode($idBarang) . '&error=' . urlencode((string)$hasil['message']);
            } else {
                $tujuan = 'page=katalog&error=' . urlencode((string)$hasil['message']);
            }
            $this->redirect($tujuan);
        }

        if (
            (($_POST['simpan_alamat_profil'] ?? '') === '1')
            && (trim((string)($_POST['metode_pengambilan'] ?? '')) === 'Dikirim')
        ) {
            $alamatInput = trim((string)($_POST['alamat_pengiriman'] ?? ''));
            if ($alamatInput !== '') {
                (new \App\Entities\Pengguna())->updateAlamat((string)$_SESSION['id_pengguna'], $alamatInput);
            }
        }

        $idPenyewaan = (string)($hasil['id_penyewaan'] ?? '');
        if ($idPenyewaan !== '') {
            $this->redirect("page=pembayaran&id={$idPenyewaan}");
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

        $ok     = (new Admin())->verifikasiPenyewaan(trim($_POST['id_penyewaan'] ?? ''), trim($_POST['aksi'] ?? ''));
        $tujuan = (($_POST['redirect_back'] ?? '') === 'dashboard') ? 'page=dashboard' : 'page=penyewaan';
        $tujuan .= $ok
            ? '&success=verifikasi'
            : '&error=' . urlencode('Gagal memverifikasi transaksi. Pastikan status masih Menunggu dan stok mencukupi.');
        $this->redirect($tujuan);
    }
    public function serahkan(): void
    {
        AuthMiddleware::check(true);
        $this->requirePost();

        $id     = trim((string)($_POST['id_penyewaan'] ?? ''));
        $trx    = new TransaksiPenyewaan();
        $header = $trx->findHeaderById($id);

        if (!$header) {
            $this->redirect('page=penyewaan&error=' . urlencode('Transaksi penyewaan tidak ditemukan.'));
        }
        if (($header['metode_pengambilan'] ?? 'Ambil Sendiri') === 'Dikirim') {
            $this->redirect('page=penyewaan&error=' . urlencode('Transaksi bermetode Dikirim harus diproses lewat menu Update Pengiriman.'));
        }
        if (!$trx->updateStatus($id, 'Disewa')) {
            $this->redirect('page=penyewaan&error=' . urlencode('Gagal menyerahkan barang. Pastikan status transaksi Disetujui.'));
        }

        $this->redirect('page=penyewaan&success=serahkan');
    }

    public function updatePengiriman(): void
    {
        AuthMiddleware::check(true);
        $this->requirePost();

        $idPenyewaan = trim((string)($_POST['id_penyewaan'] ?? ''));
        if ($idPenyewaan === '') {
            $this->redirect('page=penyewaan&error=' . urlencode('ID penyewaan tidak valid.'));
        }

        $hasil = (new Pengiriman())->updatePengiriman($idPenyewaan, $_POST);
        if (!$hasil['success']) {
            $this->redirect('page=penyewaan&error=' . urlencode($hasil['message']));
        }

        $this->redirect('page=penyewaan&success=pengiriman');
    }

    public function pengembalian(): void
    {
        AuthMiddleware::check(true);
        $this->render('pengembalian/create', [
            'activeLoans' => (new TransaksiPenyewaan())->getPenyewaanAktif(),
            'returnQueue' => (new DetailPenyewaan())->getAntreanPengembalian(),
        ]);
    }


    public function pengembalianStore(): void
    {
        AuthMiddleware::check(true);
        $this->requirePost();
        $ok = (new DetailPenyewaan())->catatKondisiPengembalian($_POST, (string)($_SESSION['id_pengguna'] ?? ''));
        $this->redirect($ok
            ? 'page=pengembalian&success=1'
            : 'page=pengembalian&error=' . urlencode('Gagal mencatat pengembalian barang. Pastikan transaksi masih aktif.'));
    }


    public function laporan(): void
    {
        AuthMiddleware::check(true);
        $periode = trim((string)($_GET['periode'] ?? ''));
        $this->render('laporan/index', [
            'laporan' => (new TransaksiPenyewaan())->getLaporanBulanan($periode),
        ]);
    }


    public function denda(): void
    {
        AuthMiddleware::check();
        $isAdmin = ($_SESSION['role'] ?? '') === 'admin';
        $status  = trim($_GET['status'] ?? '');
        $denda   = new Denda();

        if ($isAdmin) {
            $this->render('denda/index', [
                'fines'         => $denda->getAll('', null),
                'activeStatus'  => $status,
                'ringkasan'     => $denda->getRingkasan(),
                'items'         => (new BarangInventaris())->getAllSortedById(),
                'recentRentals' => (new TransaksiPenyewaan())->getAll(null, ''),
            ]);
            return;
        }

        $this->render('denda/index', [
            'fines'        => $denda->getAll($status, (string)$_SESSION['id_pengguna']),
            'activeStatus' => $status,
            'items'        => [],
        ]);
    }


    public function dendaStore(): void
    {
        AuthMiddleware::check(true);
        $this->requirePost();

        $idBarang    = trim((string)($_POST['id_barang'] ?? ''));
        $idPenyewaan = trim((string)($_POST['id_penyewaan'] ?? ''));
        $alasan      = trim((string)($_POST['alasan'] ?? ''));
        $biaya       = (float)($_POST['jml_biaya'] ?? 0);

        if ($idBarang === '' || $alasan === '' || !is_finite($biaya) || $biaya <= 0) {
            $this->redirect('page=denda&error=' . urlencode('Barang, alasan denda, dan nominal valid wajib diisi.'));
        }

        if ($idPenyewaan !== '') {
            $trx = (new TransaksiPenyewaan())->findHeaderWithPenyewa($idPenyewaan);
            if (!$trx) {
                $this->redirect('page=denda&error=' . urlencode('Transaksi penyewaan yang dipilih tidak ditemukan.'));
            }
            $namaAman = trim(str_replace(['[', ']', '|'], ' ', (string)($trx['nama_penyewa'] ?? '')));
            $alasan  .= ' [' . $trx['id_penyewaan'] . ' | ' . $namaAman . ' - ' . $trx['id_pengguna'] . ']';
        }

        $ok = (new Denda())->simpanDenda($idBarang, $alasan, $biaya);
        $this->redirect($ok
            ? 'page=denda&success=created'
            : 'page=denda&error=' . urlencode('Gagal menyimpan tagihan denda baru.'));
    }



    public function keranjang(): void
    {
        $keranjang    = $_SESSION['keranjang'] ?? [];
        $varianEntity = new VarianBarang();
        $cartItems    = [];

        foreach ($keranjang as $idVarian => $qty) {
            $row = $varianEntity->findById((string)$idVarian);
            if ($row && (int)$row['jumlah_tersedia'] > 0) {
                $row['qty_keranjang']    = min((int)$qty, (int)$row['jumlah_tersedia']);
                $row['ukuran_keranjang'] = (string)$row['ukuran'];
                $cartItems[]             = $row;
            } else {
                unset($_SESSION['keranjang'][$idVarian]);
            }
        }
        unset($_SESSION['keranjang_ukuran']);

        $userProfile = null;
        if (isset($_SESSION['id_pengguna'])) {
            $userProfile = Database::fetchOne(
                "SELECT nama, email, no_telp, alamat FROM pengguna WHERE id_pengguna = :id",
                [':id' => $_SESSION['id_pengguna']]
            );
        }

        $this->render('penyewaan/keranjang', [
            'cartItems'    => $cartItems,
            'userProfile'  => $userProfile,
            'errorMessage' => $_GET['error'] ?? '',
            'ongkirFlat'   => \App\Services\ProsesPenyewaan::ONGKIR_FLAT,
            'infoMessage'  => isset($_GET['added']) ? 'Barang berhasil ditambahkan ke keranjang.' : '',
        ]);
    }


    public function keranjangTambah(): void
    {
        $this->requirePost();

        $idVarian     = trim((string)($_POST['id_varian'] ?? ''));
        $idBarang     = trim((string)($_POST['id_barang'] ?? ''));
        $jumlah       = max(1, (int)($_POST['jml_disewa'] ?? 1));
        $varianEntity = new VarianBarang();

        if ($idVarian === '' && $idBarang !== '') {
            $daftarVarian = $varianEntity->getByBarang($idBarang);
            if (count($daftarVarian) === 1) {
                $idVarian = (string)$daftarVarian[0]['id_varian'];
            } else {
                $this->redirect('page=inventaris-detail&id=' . urlencode($idBarang) . '&pilih_ukuran=1');
            }
        }

        $varian = $varianEntity->findById($idVarian);
        if ($varian && (int)$varian['jumlah_tersedia'] > 0) {
            $idBarang = (string)$varian['id_barang'];
            $saatIni  = (int)($_SESSION['keranjang'][$idVarian] ?? 0);
            $_SESSION['keranjang'][$idVarian] = min((int)$varian['jumlah_tersedia'], $saatIni + $jumlah);
        }

        $asal = trim((string)($_POST['redirect_to'] ?? 'katalog'));
        if ($asal === 'keranjang') {
            $this->redirect('page=keranjang');
        } elseif ($asal === 'detail') {
            $this->redirect('page=inventaris-detail&id=' . urlencode($idBarang) . '&added=1');
        }
        $this->redirect('page=katalog&added=1');
    }

    public function keranjangUpdate(): void
    {
        $this->requirePost();

        $quantities = $_POST['qty'] ?? [];
        if (!is_array($quantities)) {
            $this->redirect('page=keranjang');
        }

        $varianEntity = new VarianBarang();
        foreach ($quantities as $idVarian => $qty) {
            $idVarian = trim((string)$idVarian);
            $qty      = (int)$qty;
            if ($qty <= 0) {
                unset($_SESSION['keranjang'][$idVarian]);
                continue;
            }
            $varian = $varianEntity->findById($idVarian);
            if ($varian && (int)$varian['jumlah_tersedia'] > 0) {
                $_SESSION['keranjang'][$idVarian] = min((int)$varian['jumlah_tersedia'], $qty);
            } else {
                unset($_SESSION['keranjang'][$idVarian]);
            }
        }
        $this->redirect('page=keranjang');
    }

    public function keranjangHapus(): void
    {
        $this->requirePost();

        $idVarian = trim((string)($_POST['id_varian'] ?? ''));
        unset($_SESSION['keranjang'][$idVarian]);
        $this->redirect('page=keranjang');
    }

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

        if (
            (($_POST['simpan_alamat_profil'] ?? '') === '1')
            && (trim((string)($_POST['metode_pengambilan'] ?? '')) === 'Dikirim')
        ) {
            $alamatInput = trim((string)($_POST['alamat_pengiriman'] ?? ''));
            if ($alamatInput !== '') {
                (new \App\Entities\Pengguna())->updateAlamat((string)$_SESSION['id_pengguna'], $alamatInput);
            }
        }

        unset($_SESSION['keranjang'], $_SESSION['keranjang_ukuran']);

        $idPenyewaan = (string)($hasil['id_penyewaan'] ?? '');
        if ($idPenyewaan !== '') {
            $this->redirect("page=pembayaran&id={$idPenyewaan}");
        }
        $this->redirect('page=penyewaan-saya');
    }

    public function verifikasiBayar(): void
    {
        AuthMiddleware::check(true);
        $this->requirePost();

        $idPjm = trim((string)($_POST['id_penyewaan'] ?? ''));
        $aksi  = trim((string)($_POST['aksi'] ?? 'Lunas'));
        $ok    = (new TransaksiPenyewaan())->verifikasiPembayaran($idPjm, $aksi);

        $tujuan = (($_POST['redirect_back'] ?? '') === 'dashboard') ? 'page=dashboard' : 'page=penyewaan';
        $tujuan .= $ok
            ? '&success=bayar'
            : '&error=' . urlencode('Gagal memperbarui status pembayaran.');
        $this->redirect($tujuan);
    }


    public function dendaLunasi(): void
    {
        AuthMiddleware::check(true);
        $this->requirePost();

        $idDenda = trim((string)($_POST['id_denda'] ?? ''));
        $aksi    = trim((string)($_POST['aksi'] ?? 'Dibayar'));

        if ($idDenda === '' || !in_array($aksi, ['Dibayar', 'Tolak'], true)) {
            $this->redirect('page=denda&error=' . urlencode('Permintaan pelunasan denda tidak valid.'));
        }

        $ok = (new Denda())->verifikasiDenda($idDenda, $aksi);
        $this->redirect($ok
            ? ($aksi === 'Tolak' ? 'page=denda&success=tolak' : 'page=denda&success=lunas')
            : 'page=denda&error=' . urlencode('Gagal memperbarui status denda. Pastikan status valid.'));
    }
    public function showPembayaran(): void
    {
        AuthMiddleware::check();

        $idPenyewaan = trim((string)($_GET['id'] ?? ''));
        $idPengguna  = (string)($_SESSION['id_pengguna'] ?? '');

        $transaksi = (new TransaksiPenyewaan())->findByIdForUser($idPenyewaan, $idPengguna);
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
