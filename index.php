<?php

declare(strict_types=1);

require_once __DIR__ . '/App/autoload.php';

\App\Middleware\ErrorHandler::register(isProduction: true);
\App\Middleware\SecurityMiddleware::boot();

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\InventarisController;
use App\Controllers\PenyewaanController;
use App\Controllers\UserController;

$action = trim($_GET['action'] ?? '');
$page   = trim($_GET['page'] ?? '');

try {
    if ($action !== '') {
        match ($action) {
            'login'                 => (new AuthController())->login(),
            'register'              => (new AuthController())->register(),
            'logout'                => (new AuthController())->logout(),
            'inventaris-store'      => (new InventarisController())->store(),
            'inventaris-update'     => (new InventarisController())->update(),
            'inventaris-delete'     => (new InventarisController())->delete(),
            'inventaris-perbaikan'  => (new InventarisController())->selesaiPerbaikan(),
            'kategori-store'        => (new InventarisController())->kategoriStore(),
            'kategori-update'       => (new InventarisController())->kategoriUpdate(),
            'kategori-delete'       => (new InventarisController())->kategoriDelete(),
            'penyewaan-store'       => (new PenyewaanController())->store(),
            'penyewaan-admin-store' => (new PenyewaanController())->adminStore(),
            'penyewaan-verifikasi'  => (new PenyewaanController())->verifikasi(),
            'penyewaan-serahkan'   => (new PenyewaanController())->serahkan(),
            'pengembalian-store'    => (new PenyewaanController())->pengembalianStore(),
            'user-store'            => (new UserController())->store(),
            'user-update'           => (new UserController())->update(),
            'user-delete'           => (new UserController())->delete(),
            'profil-update'         => (new UserController())->updateProfil(),
            'denda-store'           => (new PenyewaanController())->dendaStore(),
            'denda-lunasi'          => (new PenyewaanController())->dendaLunasi(),
            'keranjang-tambah'      => (new PenyewaanController())->keranjangTambah(),
            'keranjang-update'      => (new PenyewaanController())->keranjangUpdate(),
            'keranjang-hapus'       => (new PenyewaanController())->keranjangHapus(),
            'keranjang-checkout'    => (new PenyewaanController())->keranjangCheckout(),
            'cek-email-reset'       => (new AuthController())->cekEmailReset(),
            'reset-password'        => (new AuthController())->prosesResetPassword(),
            'update-pengiriman' => (new PenyewaanController())->updatePengiriman(),
            'penyewaan-verifikasi-bayar' => (new PenyewaanController())->verifikasiBayar(),
            default                 => (new DashboardController())->index(),
        };
        exit;
    }

    // 2. Routing Halaman (GET)
    if ($page === '') {
        $page = (($_SESSION['role'] ?? '') === 'admin') ? 'dashboard' : 'home';
    }

    match ($page) {
        'home'              => (new InventarisController())->home(),
        'login'             => (new AuthController())->showLogin(),
        'register'          => (new AuthController())->showRegister(),
        'dashboard'         => (new DashboardController())->index(),
        'inventaris'        => (new InventarisController())->index(),
        'inventaris-detail',
        'detail'            => (new InventarisController())->detail(),
        'inventaris-create' => (new InventarisController())->create(),
        'inventaris-edit'   => (new InventarisController())->edit(),
        'kategori'          => (new InventarisController())->kategori(),
        'katalog'           => (new InventarisController())->katalog(),
        'keranjang'         => (new PenyewaanController())->keranjang(),
        'penyewaan',
        'penyewaan-saya'    => (new PenyewaanController())->index(),
        'penyewaan-create'  => (new PenyewaanController())->create(),
        'pengembalian'      => (new PenyewaanController())->pengembalian(),
        'denda'             => (new PenyewaanController())->denda(),
        'laporan'           => (new PenyewaanController())->laporan(),
        'pengguna'          => (new UserController())->index(),
        'user-create'       => (new UserController())->create(),
        'user-edit'         => (new UserController())->edit(),
        'profil'            => (new UserController())->profil(),
        'lupa-password'     => (new AuthController())->showLupaPassword(),
        'reset-password'    => (new AuthController())->showResetPassword(),
        'pembayaran'        => (new PenyewaanController())->showPembayaran(),
        default             => (($_SESSION['role'] ?? '') === 'admin')
            ? (new DashboardController())->index()
            : (new InventarisController())->home(),
    };
} catch (\Error $e) {
    if (str_contains($e->getMessage(), 'not found')) {
        error_log('[Autoload Error] ' . $e->getMessage() . ' | Base path: ' . __DIR__ . '/App/');
        http_response_code(500);
        exit('Terjadi kesalahan sistem. Silakan coba beberapa saat lagi.');
    }
    throw $e;
}
