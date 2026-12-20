<?php

declare(strict_types=1);

namespace App\Entities;

use App\Algorithms\AlgoritmaDAA;
use App\Config\Database;

class Denda
{
    public function hitungDenda(int $hariTerlambat, float $tarifPerHari = 10000.0, float $biayaTambahan = 0.0): float
    {
        return (max(0, $hariTerlambat) * max(0.0, $tarifPerHari)) + max(0.0, $biayaTambahan);
    }

    public function simpanDenda(string $idBarang, string $alasan, float $jumlahBiaya): bool
    {
        if ($idBarang === '' || !is_finite($jumlahBiaya) || $jumlahBiaya <= 0) {
            return false;
        }

        $ok = Database::exec(
            "INSERT INTO denda (id_denda, id_barang, alasan, jml_biaya, status_pembayaran, bukti_pembayaran)
         VALUES (:did, :bid, :als, :bya, 'Belum Dibayar', NULL)",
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

    /**
     * Pembayaran denda otomatis oleh penyewa tanpa unggah bukti fisik.
     * Status langsung berubah menjadi 'Menunggu verifikasi' untuk diputuskan Admin.
     */
    public function bayarDendaOtomatis(string $idDenda, ?string $idPengguna = null): bool
    {
        if ($idDenda === '') {
            return false;
        }

        $whereSql = "id_denda = :id AND status_pembayaran = 'Belum Dibayar'";
        $params   = [':id' => $idDenda];

        if ($idPengguna !== null && $idPengguna !== '') {
            $whereSql      .= ' AND alasan LIKE :uid';
            $params[':uid'] = '% - ' . $idPengguna . ']';
        }

        $cek = Database::fetchOne("SELECT id_denda FROM denda WHERE {$whereSql} LIMIT 1", $params);
        if (!$cek) {
            return false;
        }

        $kodeRef = 'FINE-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

        $ok = Database::exec(
            "UPDATE denda
         SET bukti_pembayaran = :ref, status_pembayaran = 'Menunggu Verifikasi'
         WHERE id_denda = :id AND status_pembayaran = 'Belum Dibayar'",
            [
                ':ref' => $kodeRef,
                ':id'  => $idDenda,
            ]
        );
        if ($ok) {
            AlgoritmaDAA::clearMemo();
        }
        return $ok;
    }

    public function verifikasiDenda(string $idDenda, string $keputusan): bool
    {
        if ($keputusan === 'Dibayar') {
            $affected = Database::execAffected(
                "UPDATE denda
                 SET status_pembayaran = 'Dibayar'
                 WHERE id_denda = :id AND status_pembayaran IN ('Belum Dibayar', 'Menunggu Verifikasi')",
                [':id' => $idDenda]
            );
        } elseif ($keputusan === 'Tolak') {
            $affected = Database::execAffected(
                "UPDATE denda
                 SET status_pembayaran = 'Belum Dibayar', bukti_pembayaran = NULL
                 WHERE id_denda = :id AND status_pembayaran = 'Menunggu Verifikasi'",
                [':id' => $idDenda]
            );
        } else {
            return false;
        }

        if ($affected > 0) {
            AlgoritmaDAA::clearMemo();
            return true;
        }
        return false;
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
        if ($idPengguna !== null && $idPengguna !== '') {
            $escapedUid     = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $idPengguna);
            $where[]        = "d.alasan LIKE :uid ESCAPE '\\\\'";
            $params[':uid'] = '% - ' . $escapedUid . ']';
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
                COALESCE(SUM(CASE WHEN status_pembayaran IN ('Belum Dibayar', 'Menunggu Verifikasi') THEN jml_biaya ELSE 0 END), 0) AS total_belum,
                COALESCE(SUM(CASE WHEN status_pembayaran = 'Dibayar' THEN jml_biaya ELSE 0 END), 0) AS total_lunas,
                COALESCE(SUM(status_pembayaran IN ('Belum Dibayar', 'Menunggu Verifikasi')), 0) AS kasus_aktif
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
