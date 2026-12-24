<?php

declare(strict_types=1);

require_once __DIR__ . '/App/autoload.php';

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\InventarisController;
use App\Controllers\PenyewaanController;
use App\Controllers\UserController;
use App\Middleware\ErrorHandler;
use App\Middleware\SecurityMiddleware;

ErrorHandler::register(isProduction: true);
SecurityMiddleware::boot();

$rawAction = $_GET['action'] ?? '';
$rawPage   = $_GET['page'] ?? '';

if (!is_string($rawAction) || !is_string($rawPage)) {
    http_response_code(400);
    exit('Parameter permintaan tidak valid.');
}

$action = trim($rawAction);
$page   = trim($rawPage);

try {
    if ($action !== '') {
        $isKnownAction = true;

        match ($action) {
            'login'                      => (new AuthController())->login(),
            'register'                   => (new AuthController())->register(),
            'logout'                     => (new AuthController())->logout(),
            'inventaris-store'           => (new InventarisController())->store(),
            'inventaris-update'          => (new InventarisController())->update(),
            'inventaris-delete'          => (new InventarisController())->delete(),
            'inventaris-perbaikan'       => (new InventarisController())->selesaiPerbaikan(),
            'kategori-store'             => (new InventarisController())->kategoriStore(),
            'kategori-update'            => (new InventarisController())->kategoriUpdate(),
            'kategori-delete'            => (new InventarisController())->kategoriDelete(),
            'penyewaan-store'            => (new PenyewaanController())->store(),
            'penyewaan-admin-store'      => (new PenyewaanController())->adminStore(),
            'penyewaan-verifikasi'       => (new PenyewaanController())->verifikasi(),
            'penyewaan-verifikasi-bayar' => (new PenyewaanController())->verifikasiBayar(),
            'penyewaan-serahkan'         => (new PenyewaanController())->serahkan(),
            'pengembalian-store'         => (new PenyewaanController())->pengembalianStore(),
            'update-pengiriman'          => (new PenyewaanController())->updatePengiriman(),
            'user-store'                 => (new UserController())->store(),
            'user-update'                => (new UserController())->update(),
            'user-delete'                => (new UserController())->delete(),
            'profil-update'              => (new UserController())->updateProfil(),
            'denda-store'                => (new PenyewaanController())->dendaStore(),
            'denda-lunasi'               => (new PenyewaanController())->dendaLunasi(),
            'keranjang-tambah'           => (new PenyewaanController())->keranjangTambah(),
            'keranjang-update'           => (new PenyewaanController())->keranjangUpdate(),
            'keranjang-hapus'            => (new PenyewaanController())->keranjangHapus(),
            'keranjang-checkout'         => (new PenyewaanController())->keranjangCheckout(),
            'cek-email-reset'            => (new AuthController())->cekEmailReset(),
            'reset-password'             => (new AuthController())->prosesResetPassword(),
            default                      => $isKnownAction = false,
        };

        if (!$isKnownAction) {
            http_response_code(404);
            echo 'Aksi tidak ditemukan.';
        }

        exit;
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
    if (preg_match('/^(Class|Interface|Trait|Enum)\s+.+\s+not found$/i', $e->getMessage()) === 1) {
        error_log('[Autoload Error] ' . $e->getMessage() . ' | Base path: ' . __DIR__ . '/App/');
        http_response_code(500);
        exit('Terjadi kesalahan sistem. Silakan coba beberapa saat lagi.');
    }
    throw $e;
}
