<?php
// app/Controllers/BaseController.php
declare(strict_types=1);

namespace App\Controllers;

abstract class BaseController
{
    protected string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    }

    abstract public function index(): void;

    protected function render(string $view, array $data = []): void
    {
        $data['baseUrl']   = $this->baseUrl;
        $data['csrfToken'] = $data['csrfToken'] ?? (string)($_SESSION['csrf_token'] ?? '');

        $public = [
            'home',
            'inventaris/katalog',
            'inventaris/detail',
            'auth/login',
            'auth/register',
            'auth/lupa_password',
            'auth/reset_password',
        ];

        if (
            ($_SESSION['role'] ?? '') === 'admin'
            && !array_key_exists('pendingCount', $data)
            && !in_array($view, $public, true)
        ) {
            $ops = (new \App\Entities\TransaksiPenyewaan())->getRingkasanOperasional();
            $data['pendingCount'] = (int)($ops['menunggu_persetujuan'] ?? 0)
                + (int)($ops['menunggu_bayar'] ?? 0);
        }

        extract($data, EXTR_SKIP);
        $file = __DIR__ . '/../../views/' . $view . '.php';
        if (!file_exists($file)) {
            error_log('[View Missing] ' . $file);
            http_response_code(500);
            exit('View tidak ditemukan.');
        }
        require $file;
    }

    protected function redirect(string $query): void
    {
        $cleanQuery = ltrim($query, '?');
        header("Location: {$this->baseUrl}/index.php?{$cleanQuery}");
        exit;
    }

    protected function requirePost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            exit('Metode permintaan tidak diizinkan.');
        }

        $sessionToken = (string)($_SESSION['csrf_token'] ?? '');
        $postToken    = (string)($_POST['csrf_token'] ?? '');

        if ($sessionToken === '' || !hash_equals($sessionToken, $postToken)) {
            http_response_code(403);
            exit('Permintaan ditolak karena token keamanan tidak valid atau sesi telah kedaluwarsa. Silakan muat ulang halaman.');
        }
    }
}
