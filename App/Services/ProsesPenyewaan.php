<?php

declare(strict_types=1);

namespace App\Services;

use App\Entities\BarangInventaris;
use App\Entities\TransaksiPenyewaan;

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
        $tglSewa    = trim((string)($input['tgl_rencana_sewa'] ?? ''));
        $tglKembali = trim((string)($input['tgl_rencana_kembali'] ?? ''));
        $metode     = trim((string)($input['metode_pembayaran'] ?? 'Transfer Bank'));

        if ($tglSewa === '' || $tglKembali === '') {
            return ['success' => false, 'message' => 'Tanggal mulai sewa dan tanggal kembali wajib diisi.'];
        }
        if (strtotime($tglKembali) < strtotime($tglSewa)) {
            return ['success' => false, 'message' => 'Tanggal kembali tidak boleh mendahului tanggal mulai sewa.'];
        }
        if (empty($keranjang)) {
            return ['success' => false, 'message' => 'Keranjang penyewaan masih kosong.'];
        }

        $itemsValid = [];
        foreach ($keranjang as $idBarang => $jumlah) {
            $idBarang = trim((string)$idBarang);
            $jumlah   = (int)$jumlah;
            if ($idBarang === '' || $jumlah < 1) {
                return ['success' => false, 'message' => 'Jumlah unit penyewaan tidak valid.'];
            }

            $entitas = $this->barang->findById($idBarang);
            if (!$entitas) {
                return ['success' => false, 'message' => "Barang {$idBarang} tidak ditemukan."];
            }
            if (!$entitas->cekKetersediaan($jumlah)) {
                $row  = $this->barang->findRowById($idBarang);
                $nama = $row['nama_barang'] ?? $idBarang;
                return ['success' => false, 'message' => "Stok tersedia untuk {$nama} tidak mencukupi."];
            }
            $itemsValid[$idBarang] = $jumlah;
        }

        $ok = $this->transaksi->buatTransaksiKeranjang($idPengguna, $itemsValid, $tglSewa, $tglKembali, $metode);
        return $ok
            ? ['success' => true, 'message' => 'Permohonan penyewaan berhasil diajukan.']
            : ['success' => false, 'message' => 'Gagal menyimpan permohonan penyewaan.'];
    }
}
