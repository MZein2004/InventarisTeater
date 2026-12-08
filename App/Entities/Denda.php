<?php

declare(strict_types=1);

namespace App\Entities;

use App\Algorithms\AlgoritmaDAA;
use App\Config\Database;

class Denda
{
    public function hitungDenda(int $hariTerlambat, float $tarifPerHari = 10000.0, float $biayaTambahan = 0.0): float
    {
        return ($hariTerlambat * $tarifPerHari) + $biayaTambahan;
    }

    public function simpanDenda(string $idBarang, string $alasan, float $jumlahBiaya): bool
    {
        if ($idBarang === '' || $jumlahBiaya <= 0) {
            return false;
        }

        $ok = Database::exec(
            "INSERT INTO denda (id_denda, id_barang, alasan, jml_biaya, status_pembayaran, bukti_pembayaran)
             VALUES (:did, :bid, :als, :bya, 'Belum dibayar', NULL)",
            [
                ':did' => Database::generateId('denda', 'id_denda', 'DND'),
                ':bid' => $idBarang,
                ':als' => trim($alasan),
                ':bya' => $jumlahBiaya,
            ]
        );
        if ($ok) {
            AlgoritmaDAA::clearMemo();
        }
        return $ok;
    }

    public function uploadBuktiDenda(string $idDenda, ?array $file): bool
    {
        if ($idDenda === '' || !$file || empty($file['name']) || ($file['error'] ?? 1) !== UPLOAD_ERR_OK) {
            return false;
        }

        if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
            return false;
        }

        $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
        $allowedMimes = [
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'webp' => 'image/webp',
            'pdf'  => 'application/pdf',
        ];
        if (!isset($allowedMimes[$ext])) {
            return false;
        }

        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime  = $finfo ? (string)finfo_file($finfo, (string)$file['tmp_name']) : '';
            if ($finfo) {
                finfo_close($finfo);
            }
            if (!in_array($mime, $allowedMimes, true)) {
                return false;
            }
        }

        $dir = __DIR__ . '/../../assets/uploads/bukti/';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $namaFile = uniqid('fine_', true) . '.' . $ext;
        if (!move_uploaded_file((string)$file['tmp_name'], $dir . $namaFile)) {
            return false;
        }

        $ok = Database::exec(
            "UPDATE denda SET bukti_pembayaran = :bukti, status_pembayaran = 'Menunggu verifikasi' WHERE id_denda = :id",
            [':bukti' => $namaFile, ':id' => $idDenda]
        );
        if ($ok) {
            AlgoritmaDAA::clearMemo();
        }
        return $ok;
    }

    public function verifikasiDenda(string $idDenda, string $keputusan): bool
    {
        if ($keputusan === 'Dibayar') {
            $ok = Database::exec("UPDATE denda SET status_pembayaran = 'Dibayar' WHERE id_denda = :id", [':id' => $idDenda]);
        } elseif ($keputusan === 'Tolak') {
            $ok = Database::exec("UPDATE denda SET status_pembayaran = 'Belum dibayar', bukti_pembayaran = NULL WHERE id_denda = :id", [':id' => $idDenda]);
        } else {
            return false;
        }

        if ($ok) {
            AlgoritmaDAA::clearMemo();
        }
        return $ok;
    }

    public function lunasiDenda(string $idDenda): bool
    {
        return $this->verifikasiDenda($idDenda, 'Dibayar');
    }

    public function getAll(string $status = '', ?string $idPengguna = null): array
    {
        $where  = ['1=1'];
        $params = [];

        if ($status !== '') {
            $where[]       = 'd.status_pembayaran = :st';
            $params[':st'] = $status;
        }
        if ($idPengguna !== null) {
            $where[]        = 'd.alasan LIKE :uid';
            $params[':uid'] = '%' . $idPengguna . '%';
        }

        return Database::fetchAll(
            "SELECT d.id_denda, d.id_barang, d.alasan, d.jml_biaya, d.status_pembayaran, d.bukti_pembayaran,
                    COALESCE(u.nama_barang, d.id_barang) AS nama_barang
             FROM denda d
             LEFT JOIN unit_barang u ON d.id_barang = u.id_barang
             WHERE " . implode(' AND ', $where) . "
             ORDER BY d.id_denda DESC",
            $params
        );
    }

    public function getRingkasan(): array
    {
        return AlgoritmaDAA::memoize('ringkasan_denda', function () {
            $row = Database::fetchOne(
                "SELECT
                    COALESCE(SUM(CASE WHEN status_pembayaran IN ('Belum dibayar', 'Menunggu verifikasi') THEN jml_biaya ELSE 0 END), 0) AS total_belum,
                    COALESCE(SUM(CASE WHEN status_pembayaran = 'Dibayar' THEN jml_biaya ELSE 0 END), 0) AS total_lunas,
                    SUM(status_pembayaran IN ('Belum dibayar', 'Menunggu verifikasi')) AS kasus_aktif
                 FROM denda"
            );
            return [
                'total_belum' => (float)($row['total_belum'] ?? 0),
                'total_lunas' => (float)($row['total_lunas'] ?? 0),
                'kasus_aktif' => (int)($row['kasus_aktif'] ?? 0),
            ];
        });
    }
}
