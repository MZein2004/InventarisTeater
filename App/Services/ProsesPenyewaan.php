<?php

declare(strict_types=1);

namespace App\Services;

use App\Entities\BarangInventaris;
use App\Entities\TransaksiPenyewaan;
use DateTimeImmutable;

class ProsesPenyewaan
{
    private BarangInventaris $barang;
    private TransaksiPenyewaan $transaksi;

    public function __construct()
    {
        $this->barang    = new BarangInventaris();
        $this->transaksi = new TransaksiPenyewaan();
    }

    public function prosesPengajuan(string $idPengguna, array $input): array
    {
        $idBarang = trim((string)($input['id_barang'] ?? ''));
        $jumlah   = (int)($input['jml_disewa'] ?? 0);
        return $this->prosesPengajuanKeranjang($idPengguna, [$idBarang => $jumlah], $input);
    }

    /**
     * Memvalidasi seluruh isi keranjang sebelum menyimpan 1 transaksi multi-barang.
     * @param array<string, int> $keranjang
     */
    public function prosesPengajuanKeranjang(string $idPengguna, array $keranjang, array $input): array
    {
        $idPengguna = trim($idPengguna);
        if ($idPengguna === '') {
            return ['success' => false, 'message' => 'Data penyewa tidak valid. Silakan login ulang.'];
        }

        $tglSewaRaw    = trim((string)($input['tgl_rencana_sewa'] ?? ''));
        $tglKembaliRaw = trim((string)($input['tgl_rencana_kembali'] ?? ''));

        $metodeDiizinkan = [
            'Transfer Bank',
            'Transfer Bank BCA',
            'Transfer Bank BRI',
            'E-Wallet (OVO, DANA, GoPay)',
            'QRIS',
            'Tunai di Tempat',
        ];

        $metode = trim((string)($input['metode_pembayaran'] ?? 'Transfer Bank'));
        if (!in_array($metode, $metodeDiizinkan, true)) {
            $metode = 'Transfer Bank';
        }

        if ($tglSewaRaw === '' || $tglKembaliRaw === '') {
            return ['success' => false, 'message' => 'Tanggal mulai sewa dan tanggal kembali wajib diisi.'];
        }

        $dtSewa    = DateTimeImmutable::createFromFormat('Y-m-d', $tglSewaRaw);
        $dtKembali = DateTimeImmutable::createFromFormat('Y-m-d', $tglKembaliRaw);
        $validSewa    = $dtSewa && $dtSewa->format('Y-m-d') === $tglSewaRaw;
        $validKembali = $dtKembali && $dtKembali->format('Y-m-d') === $tglKembaliRaw;

        if (!$validSewa || !$validKembali) {
            return ['success' => false, 'message' => 'Format tanggal sewa atau kembali tidak valid (gunakan YYYY-MM-DD).'];
        }

        if ($dtKembali < $dtSewa) {
            return ['success' => false, 'message' => 'Tanggal kembali tidak boleh mendahului tanggal mulai sewa.'];
        }

        if (empty($keranjang)) {
            return ['success' => false, 'message' => 'Keranjang penyewaan masih kosong.'];
        }

        $qtyPerBarang = [];
        foreach ($keranjang as $idBarang => $jumlah) {
            $idNorm = trim((string)$idBarang);
            $qty    = (int)$jumlah;
            if ($idNorm === '' || $qty < 1) {
                return ['success' => false, 'message' => 'Jumlah unit penyewaan tidak valid.'];
            }
            $qtyPerBarang[$idNorm] = ($qtyPerBarang[$idNorm] ?? 0) + $qty;
        }

        $itemsValid = [];
        foreach ($qtyPerBarang as $idBarang => $jumlah) {
            $row     = $this->barang->findRowById($idBarang);
            $entitas = $this->barang->findById($idBarang);
            if (!$row || !$entitas) {
                return ['success' => false, 'message' => "Barang {$idBarang} tidak ditemukan."];
            }

            $kondisi = strtolower(trim((string)($row['kondisi'] ?? '')));
            if ($kondisi === 'dalam perbaikan' || $kondisi === 'rusak') {
                $nama = (string)($row['nama_barang'] ?? $idBarang);
                return ['success' => false, 'message' => "Barang {$nama} sedang tidak dapat disewakan ({$row['kondisi']})."];
            }

            if (!$entitas->cekKetersediaan($jumlah)) {
                $nama = (string)($row['nama_barang'] ?? $idBarang);
                return ['success' => false, 'message' => "Stok tersedia untuk {$nama} tidak mencukupi."];
            }

            $itemsValid[$idBarang] = $jumlah;
        }

        $idTransaksi = $this->transaksi->buatTransaksiKeranjangDenganId(
            $idPengguna,
            $itemsValid,
            $dtSewa->format('Y-m-d'),
            $dtKembali->format('Y-m-d'),
            $metode
        );

        return $idTransaksi !== null
            ? ['success' => true, 'message' => 'Permohonan penyewaan berhasil diajukan.', 'id_penyewaan' => $idTransaksi]
            : ['success' => false, 'message' => 'Gagal menyimpan permohonan penyewaan.'];
    }
}
