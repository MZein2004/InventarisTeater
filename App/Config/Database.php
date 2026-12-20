<?php

declare(strict_types=1);

namespace App\Config;

use InvalidArgumentException;
use PDO;
use PDOException;

class Database
{
    private static ?PDO $pdo = null;

    // Whitelist tabel dan kolom yang diizinkan untuk generateId()
    private const ALLOWED_ID_TARGETS = [
        'pengguna'          => ['id_pengguna'],
        'kategori'          => ['id_kategori'],
        'barang_inventaris' => ['id_barang'],
        'unit_barang'       => ['id_unit'],
        'penyewaan'         => ['id_penyewaan'],
        'detail_penyewaan'  => ['id_detail'],
        'pengiriman'        => ['id_pengiriman'],
        'pengembalian'      => ['id_pengembalian'],
        'denda'             => ['id_denda'],
    ];

    public static function getConnection(): PDO
    {
        if (self::$pdo === null) {
            try {
                self::$pdo = new PDO(
                    'mysql:host=localhost;dbname=db_penyewaanproperti;charset=utf8mb4',
                    'root',
                    '',
                    [
                        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES   => false,
                    ]
                );
            } catch (PDOException $e) {
                error_log('[DB Connection Error] ' . $e->getMessage());
                http_response_code(500);
                exit('Koneksi database gagal.');
            }
        }
        return self::$pdo;
    }

    public static function fetchAll(string $sql, array $params = []): array
    {
        $stmt = self::getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = self::getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch() ?: null;
    }

    public static function exec(string $sql, array $params = []): bool
    {
        return self::getConnection()->prepare($sql)->execute($params);
    }

    public static function execAffected(string $sql, array $params = []): int
    {
        $stmt = self::getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    public static function generateId(string $table, string $column, string $prefix): string
    {
        $tableNorm  = strtolower(trim($table));
        $columnNorm = strtolower(trim($column));

        if (
            !preg_match('/^[a-zA-Z0-9_]+$/', $tableNorm) ||
            !preg_match('/^[a-zA-Z0-9_]+$/', $columnNorm) ||
            !isset(self::ALLOWED_ID_TARGETS[$tableNorm]) ||
            !in_array($columnNorm, self::ALLOWED_ID_TARGETS[$tableNorm], true)
        ) {
            throw new InvalidArgumentException('Target tabel atau kolom ID tidak valid.');
        }

        $row  = self::fetchOne(
            "SELECT MAX(`$columnNorm`) AS max_id FROM `$tableNorm` WHERE `$columnNorm` LIKE :p",
            [':p' => $prefix . '%']
        );
        $next = ($row && !empty($row['max_id'])) ? ((int)substr((string)$row['max_id'], strlen($prefix)) + 1) : 1;
        return $prefix . str_pad((string)$next, 8 - strlen($prefix), '0', STR_PAD_LEFT);
    }
}
