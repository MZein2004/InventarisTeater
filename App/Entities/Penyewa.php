<?php

declare(strict_types=1);

namespace App\Entities;

use App\Config\Database;
use App\Services\ProsesPenyewaan;

class Penyewa extends Pengguna
{
    protected string $role = 'penyewa';

    public function __construct(string $idPengguna = '')
    {
        $this->id_pengguna = $idPengguna;
    }

    public function registrasi(array $data): bool
    {
        return Database::exec(
            "INSERT INTO pengguna (id_pengguna, nama, email, password, no_telp, no_id, role)
         VALUES (:id, :nama, :email, :pass, :telp, :noid, 'penyewa')",
            [
                ':id'    => Database::generateId('pengguna', 'id_pengguna', 'USR'),
                ':nama'  => trim((string)($data['nama'] ?? '')),
                ':email' => strtolower(trim((string)($data['email'] ?? ''))),
                ':pass'  => password_hash((string)($data['password'] ?? ''), PASSWORD_DEFAULT),
                ':telp'  => trim((string)($data['no_telp'] ?? '')),
                ':noid'  => trim((string)($data['no_id'] ?? '')),
            ]
        );
    }

    public function ajukanSewa(array $dataPengajuan): array
    {
        if ($this->id_pengguna === '') {
            return ['success' => false, 'message' => 'Identitas penyewa tidak valid.'];
        }
        return (new ProsesPenyewaan())->prosesPengajuan($this->id_pengguna, $dataPengajuan);
    }

    public function ajukanSewaKeranjang(array $keranjang, array $data): array
    {
        if ($this->id_pengguna === '') {
            return ['success' => false, 'message' => 'Identitas penyewa tidak valid.'];
        }
        return (new ProsesPenyewaan())->prosesPengajuanKeranjang($this->id_pengguna, $keranjang, $data);
    }
}
