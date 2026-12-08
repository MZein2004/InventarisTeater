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
        $data['baseUrl'] = $this->baseUrl;
        extract($data, EXTR_SKIP);
        $file = __DIR__ . '/../../views/' . $view . '.php';
        if (!file_exists($file)) exit('View tidak ditemukan.');
        require $file;
    }

    protected function redirect(string $query): void
    {
        header("Location: {$this->baseUrl}/index.php?{$query}");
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
