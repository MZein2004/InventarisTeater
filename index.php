<?php

declare(strict_types=1);

// 1. HTTP Security Headers (Anti-Clickjacking & Anti-MIME Sniffing)
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

// 2. Pengamanan Cookie Sesi sebelum session_start()
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// 3. Pembuatan Token Anti-CSRF per Sesi
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// 4. Suntikkan input csrf_token secara otomatis ke setiap form POST
ob_start(function (string $buffer): string {
    if (empty($_SESSION['csrf_token'])) {
        return $buffer;
    }
    $token = htmlspecialchars((string)$_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8');
    $input = '<input type="hidden" name="csrf_token" value="' . $token . '">';
    return (string)preg_replace(
        '/(<form\b[^>]*\bmethod=["\']?post["\']?[^>]*>)/i',
        '$1' . "\n" . $input,
        $buffer
    );
});

// ... lanjutkan dengan autoloader dan blok routing $page / $action Anda yang sudah ada ...


require_once __DIR__ . '/app/autoload.php';

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\InventarisController;
use App\Controllers\PeminjamanController;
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
            'peminjaman-store'      => (new PeminjamanController())->store(),
            'peminjaman-verifikasi' => (new PeminjamanController())->verifikasi(),
            'peminjaman-serahkan'   => (new PeminjamanController())->serahkan(),
            'pengembalian-store'    => (new PeminjamanController())->pengembalianStore(),
            'user-store'            => (new UserController())->store(),
            'user-update'           => (new UserController())->update(),
            'user-delete'           => (new UserController())->delete(),
            'profil-update'         => (new UserController())->updateProfil(),
            default                 => (new DashboardController())->index(),
            'denda-store'           => (new PeminjamanController())->dendaStore(),
            'denda-lunasi'          => (new PeminjamanController())->dendaLunasi(),
            'keranjang-tambah'      => (new PeminjamanController())->keranjangTambah(),
            'keranjang-update'      => (new PeminjamanController())->keranjangUpdate(),
            'keranjang-hapus'       => (new PeminjamanController())->keranjangHapus(),
            'keranjang-checkout'    => (new PeminjamanController())->keranjangCheckout(),
            'cek-email-reset'       => (new AuthController())->cekEmailReset(),
            'reset-password'        => (new AuthController())->prosesResetPassword(),
            'peminjaman-bukti'      => (new PeminjamanController())->uploadBukti(),
            'peminjaman-verifikasi-bayar' => (new PeminjamanController())->verifikasiBayar(),
            'denda-bukti'           => (new PeminjamanController())->dendaUploadBukti(),
            'upload-bukti'          => (new PeminjamanController())->uploadBukti(),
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
        'inventaris-detail' => (new InventarisController())->detail(),
        'inventaris-create' => (new InventarisController())->create(),
        'inventaris-edit'   => (new InventarisController())->edit(),
        'kategori'          => (new InventarisController())->kategori(),
        'katalog'           => (new InventarisController())->katalog(),
        'keranjang'         => (new PeminjamanController())->keranjang(),
        'peminjaman',
        'peminjaman-saya'   => (new PeminjamanController())->index(),
        'peminjaman-create' => (new PeminjamanController())->create(),
        'pengembalian'      => (new PeminjamanController())->pengembalian(),
        'laporan'           => (new PeminjamanController())->laporan(),
        'pengguna'          => (new UserController())->index(),
        'user-create'       => (new UserController())->create(),
        'user-edit'         => (new UserController())->edit(),
        'profil'            => (new UserController())->profil(),
        default             => (($_SESSION['role'] ?? '') === 'admin')
            ? (new DashboardController())->index()
            : (new InventarisController())->home(),
        'lupa-password'     => (new AuthController())->showLupaPassword(),
        'reset-password'    => (new AuthController())->showResetPassword(),
        'pembayaran'        => (new PeminjamanController())->showPembayaran(),
    };
} catch (\Error $e) {
    if (str_contains($e->getMessage(), 'not found')) {
        http_response_code(500);
        echo "<h3>File Class Backend Belum Ditemukan</h3>";
        echo "<p>Detail: <strong>" . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . "</strong></p>";
        echo "<p>Path yang dicari: <code>" . htmlspecialchars(__DIR__ . '/app/', ENT_QUOTES, 'UTF-8') . "</code></p>";
        exit;
    }
    throw $e;
}
