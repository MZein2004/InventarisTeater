<?php
// app/Entities/Properti.php
declare(strict_types=1);

namespace App\Entities;

class Properti extends BarangInventaris
{
    private string $dimensi = '';
    private float $berat = 0.0;
    private string $kategori_set = '';

    public function fill(array $data): void
    {
        parent::fill($data);
        $this->dimensi      = trim((string)($data['dimensi'] ?? ''));
        $this->berat        = max(0.0, (float)($data['berat'] ?? 0.0));
        $this->kategori_set = trim((string)($data['kategori_set'] ?? ''));
    }

    public function getDimensi(): string
    {
        return $this->dimensi;
    }

    public function getBerat(): float
    {
        return $this->berat;
    }

    public function getKategoriSet(): string
    {
        return $this->kategori_set;
    }

    public function buildDeskripsiLengkap(): string
    {
        $spec = array_values(array_filter([
            $this->dimensi !== '' ? "Dimensi: {$this->dimensi}" : '',
            $this->berat > 0.0 ? "Berat: {$this->berat} kg" : '',
            $this->kategori_set !== '' ? "Set: {$this->kategori_set}" : '',
        ]));

        $prefix = $spec !== [] ? '[' . implode(' | ', $spec) . '] ' : '';
        return $prefix . (string)($this->deskripsi ?? '');
    }
}
