<?php

declare(strict_types=1);

require_once __DIR__ . '/../App/autoload.php';

use App\Entities\BarangInventaris;
use App\Middleware\SecurityMiddleware;

SecurityMiddleware::boot();
header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metode permintaan tidak didukung.']);
    exit;
}

if (empty($_SESSION['id_pengguna'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Login diperlukan.']);
    exit;
}

try {
    $keyword = $_GET['search'] ?? '';
    $kat     = $_GET['kategori'] ?? '';
    if (!is_string($keyword) || !is_string($kat)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Parameter pencarian tidak valid.']);
        exit;
    }

    $model   = new BarangInventaris();
    $keyword = trim($keyword);
    $kat     = trim($kat);
    $data    = $model->getAllFiltered($keyword, $kat);

    echo json_encode([
        'success' => true,
        'data'    => $data,
    ], JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
} catch (\Throwable $e) {
    error_log('[api/barang] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan server.']);
}
