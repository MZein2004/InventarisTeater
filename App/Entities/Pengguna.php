<?php

declare(strict_types=1);

namespace App\Entities;

use App\Config\Database;
use App\Contracts\AutentikasiInterface;

class Pengguna implements AutentikasiInterface
{
    protected string $id_pengguna = '';
    protected string $nama_lengkap = '';
    protected string $email = '';
    protected string $no_telp = '';
    protected string $no_id = '';
    protected string $role = 'penyewa';
    protected string $alamat = '';

    public function login(string $email, string $password): ?array
    {
        $emailNorm = strtolower(trim($email));
        $user = Database::fetchOne(
            'SELECT * FROM pengguna WHERE LOWER(email) = :email LIMIT 1',
            [':email' => $emailNorm]
        );
        if (!$user || empty($user['password']) || !password_verify($password, (string)$user['password'])) {
            return null;
        }

        $this->id_pengguna  = (string)$user['id_pengguna'];
        $this->nama_lengkap = (string)$user['nama'];
        $this->email        = (string)$user['email'];
        $this->no_telp      = (string)($user['no_telp'] ?? '');
        $this->no_id        = (string)($user['no_id'] ?? '');
        $this->role         = (string)($user['role'] ?? 'penyewa');
        $this->alamat       = (string)($user['alamat'] ?? '');

        unset($user['password']);
        return $user;
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                (bool)$params['secure'],
                (bool)$params['httponly']
            );
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    public function updateProfil(string $idPengguna, array $data): bool
    {
        $emailNorm = strtolower(trim((string)($data['email'] ?? '')));
        $duplikat  = Database::fetchOne(
            'SELECT id_pengguna FROM pengguna WHERE LOWER(email) = :email AND id_pengguna <> :id LIMIT 1',
            [':email' => $emailNorm, ':id' => $idPengguna]
        );
        if ($duplikat) {
            return false;
        }

        if (array_key_exists('alamat', $data)) {
            $alamat = mb_substr(trim((string)$data['alamat']), 0, 500);
            return Database::exec(
                'UPDATE pengguna SET nama = :nama, email = :email, no_telp = :telp, alamat = :alamat WHERE id_pengguna = :id',
                [
                    ':nama'   => trim((string)$data['nama']),
                    ':email'  => $emailNorm,
                    ':telp'   => trim((string)($data['no_telp'] ?? '')),
                    ':alamat' => $alamat !== '' ? $alamat : null,
                    ':id'     => $idPengguna,
                ]
            );
        }

        return Database::exec(
            'UPDATE pengguna SET nama = :nama, email = :email, no_telp = :telp WHERE id_pengguna = :id',
            [
                ':nama'  => trim((string)$data['nama']),
                ':email' => $emailNorm,
                ':telp'  => trim((string)($data['no_telp'] ?? '')),
                ':id'    => $idPengguna,
            ]
        );
    }

    public function updateAlamat(string $idPengguna, string $alamat): bool
    {
        $alamatBersih = mb_substr(trim($alamat), 0, 500);
        if ($alamatBersih === '' || mb_strlen($alamatBersih) < 10) {
            return false;
        }

        return Database::exec(
            'UPDATE pengguna SET alamat = :alamat WHERE id_pengguna = :id',
            [
                ':alamat' => $alamatBersih,
                ':id'     => trim($idPengguna),
            ]
        );
    }

    public function findById(string $id): ?array
    {
        return Database::fetchOne(
            'SELECT id_pengguna, nama, email, no_telp, no_id, alamat, role
             FROM pengguna
             WHERE id_pengguna = :id
             LIMIT 1',
            [':id' => $id]
        );
    }

    public function findByNoId(string $noId): ?array
    {
        return Database::fetchOne(
            'SELECT id_pengguna, nama, email, no_telp, no_id, alamat, role
             FROM pengguna
             WHERE no_id = :no_id
             LIMIT 1',
            [':no_id' => trim($noId)]
        );
    }

    public function findByEmail(string $email): ?array
    {
        return Database::fetchOne(
            "SELECT id_pengguna, nama, email, no_telp, no_id, alamat, role FROM pengguna WHERE LOWER(email) = :email LIMIT 1",
            [':email' => strtolower(trim($email))]
        );
    }






    public function findByEmailAndNoId(string $email, string $noId): ?array
    {
        return Database::fetchOne(
            'SELECT id_pengguna, nama, email, no_telp, no_id, alamat, role
             FROM pengguna
             WHERE LOWER(email) = :email AND no_id = :no_id
             LIMIT 1',
            [
                ':email' => strtolower(trim($email)),
                ':no_id' => trim($noId),
            ]
        );
    }

    public function validate(array $data, bool $requirePass = false): array
    {
        $err = [];
        if (trim($data['nama'] ?? '') === '') $err[] = 'Nama wajib diisi.';
        if (!filter_var(trim($data['email'] ?? ''), FILTER_VALIDATE_EMAIL)) $err[] = 'Format email tidak valid.';
        if ($requirePass && strlen($data['password'] ?? '') < 6) $err[] = 'Password minimal 6 karakter.';
        if (array_key_exists('alamat', $data) && mb_strlen(trim((string)$data['alamat'])) > 500) {
            $err[] = 'Alamat maksimal 500 karakter.';
        }
        return $err;
    }







    public function simpanPasswordBaru(string $idPengguna, string $passwordBaru): bool
    {
        $hash = password_hash($passwordBaru, PASSWORD_DEFAULT);

        return Database::exec(
            'UPDATE pengguna
             SET password = :password
             WHERE id_pengguna = :id_pengguna',
            [
                ':password'    => $hash,
                ':id_pengguna' => $idPengguna,
            ]
        );
    }
}
