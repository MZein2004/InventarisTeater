<?php

declare(strict_types=1);

namespace App\Middleware;

class AuthMiddleware
{
    public static function check(bool $adminOnly = false): void
    {
        $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');

        if (!isset($_SESSION['id_pengguna'])) {
            header("Location: {$base}/index.php?page=login");
            exit;
        }

        $sekarang = time();
        $role     = (string)($_SESSION['role'] ?? 'peminjam');
        $maxIdle  = ($role === 'admin') ? 900 : 1800; // 15 menit (Admin), 30 menit (Peminjam)

        if (isset($_SESSION['last_activity']) && ($sekarang - (int)$_SESSION['last_activity']) > $maxIdle) {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $p = session_get_cookie_params();
                setcookie(session_name(), '', [
                    'expires'  => $sekarang - 42000,
                    'path'     => $p['path'],
                    'domain'   => $p['domain'],
                    'secure'   => (bool)$p['secure'],
                    'httponly' => (bool)$p['httponly'],
                    'samesite' => $p['samesite'] ?: 'Lax',
                ]);
            }
            session_destroy();

            header("Location: {$base}/index.php?page=login&timeout=1");
            exit;
        }

        $_SESSION['last_activity'] = $sekarang;

        if ($adminOnly && $role !== 'admin') {
            http_response_code(403);
            exit('Akses ditolak. Halaman ini khusus Admin.');
        }
    }
}
