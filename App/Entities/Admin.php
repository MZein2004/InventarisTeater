<?php
// app/Entities/Admin.php
declare(strict_types=1);

namespace App\Entities;

use App\Config\Database;

class Admin extends Pengguna
{
    protected string $role = 'admin';

    public function tambahBarang(BarangInventaris $barang, ?array $file = null): bool
    {
        return $barang->simpanBaru($file);
    }

    public function verifikasiPenyewaan(string $idTransaksi, string $keputusan): bool
    {
        return (new TransaksiPenyewaan())->updateStatus($idTransaksi, $keputusan);
    }

    public function getAllPengguna(): array
    {
        return Database::fetchAll(
            "SELECT u.id_pengguna, u.nama, u.email, u.no_telp, u.no_id, u.role,
                    CASE WHEN TRIM(COALESCE(u.password, '')) <> '' THEN 'Aktif' ELSE 'Nonaktif' END AS status_akun,
                    COUNT(p.id_penyewaan) AS total_transaksi,
                    MAX(p.tgl_pengajuan) AS aktivitas_terakhir
             FROM pengguna u
             LEFT JOIN penyewaan p ON u.id_pengguna = p.id_pengguna
             GROUP BY u.id_pengguna, u.nama, u.email, u.no_telp, u.no_id, u.role, u.password
             ORDER BY u.id_pengguna DESC"
        );
    }

    public function simpanPengguna(array $data): bool
    {
        $role = in_array($data['role'] ?? '', ['admin', 'penyewa'], true) ? $data['role'] : 'penyewa';
        $id   = Database::generateId('pengguna', 'id_pengguna', $role === 'admin' ? 'ADM' : 'USR');


        return Database::exec(
            "INSERT INTO pengguna (id_pengguna, nama, email, password, no_telp, no_id, role)
             VALUES (:id, :nama, :email, :pass, :telp, :noid, :role)",
            [
                ':id'   => $id,
                ':nama' => trim((string)($data['nama'] ?? '')),
                ':email' => strtolower(trim((string)($data['email'] ?? ''))),
                ':pass' => password_hash((string)($data['password'] ?? ''), PASSWORD_DEFAULT),
                ':telp' => trim((string)($data['no_telp'] ?? '')),
                ':noid' => trim((string)($data['no_id'] ?? '')),
                ':role' => $role,
            ]
        );
    }

    public function updatePengguna(string $id, array $data): bool
    {
        $role = in_array($data['role'] ?? '', ['admin', 'penyewa'], true) ? $data['role'] : 'penyewa';
        $params = [
            ':nama' => trim((string)($data['nama'] ?? '')),
            ':email' => strtolower(trim((string)($data['email'] ?? ''))),
            ':telp' => trim((string)($data['no_telp'] ?? '')),
            ':noid' => trim((string)($data['no_id'] ?? '')),
            ':role' => $role,
            ':id'   => $id,
        ];

        $passSql = '';
        if (!empty($data['password'])) {
            $passSql = ', password = :pass';
            $params[':pass'] = password_hash((string)($data['password'] ?? ''), PASSWORD_DEFAULT);
        }

        return Database::exec(
            "UPDATE pengguna SET nama = :nama, email = :email, no_telp = :telp, no_id = :noid, role = :role{$passSql} WHERE id_pengguna = :id",
            $params
        );
    }

    public function isDuplicateEmailOrNoId(string $email, string $noId, ?string $excludeUserId = null): ?string
    {
        $sqlEmail = 'SELECT id_pengguna FROM pengguna WHERE LOWER(email) = :email'
            . ($excludeUserId !== null ? ' AND id_pengguna != :exclude' : '') . ' LIMIT 1';
        $paramsEmail = [':email' => strtolower(trim((string)($email ?? '')))];
        if ($excludeUserId !== null) {
            $paramsEmail[':exclude'] = $excludeUserId;
        }
        if (Database::fetchOne($sqlEmail, $paramsEmail)) {
            return 'Alamat email sudah digunakan oleh akun lain.';
        }

        $sqlNoId = 'SELECT id_pengguna FROM pengguna WHERE no_id = :no_id'
            . ($excludeUserId !== null ? ' AND id_pengguna != :exclude' : '') . ' LIMIT 1';
        $paramsNoId = [':no_id' => trim((string)($noId ?? ''))];
        if ($excludeUserId !== null) {
            $paramsNoId[':exclude'] = $excludeUserId;
        }
        if (Database::fetchOne($sqlNoId, $paramsNoId)) {
            return 'Nomor identitas (NIM / NIK) sudah terdaftar pada akun lain.';
        }

        return null;
    }

    public function hapusPengguna(string $idPengguna): void
    {
        $cekSewa = Database::fetchOne(
            'SELECT COUNT(*) AS total FROM penyewaan WHERE id_pengguna = :id',
            [':id' => $idPengguna]
        );
        if ((int)($cekSewa['total'] ?? 0) > 0) {
            throw new \RuntimeException(
                'Pengguna tidak dapat dihapus karena masih memiliki riwayat transaksi penyewaan.'
            );
        }

        $cekKembali = Database::fetchOne(
            'SELECT COUNT(*) AS total FROM pengembalian WHERE id_pengguna = :id',
            [':id' => $idPengguna]
        );
        if ((int)($cekKembali['total'] ?? 0) > 0) {
            throw new \RuntimeException(
                'Pengguna tidak dapat dihapus karena masih tercatat pada riwayat pengembalian.'
            );
        }

        $ok = Database::exec('DELETE FROM pengguna WHERE id_pengguna = :id', [':id' => $idPengguna]);
        if (!$ok) {
            throw new \RuntimeException('Gagal menghapus akun pengguna.');
        }
    }
}
