<?php

declare(strict_types=1);

namespace App\Services;

use App\Entities\BarangInventaris;
use App\Entities\TransaksiPeminjaman;

class ProsesPeminjaman
{
    private BarangInventaris $barang;
    private TransaksiPeminjaman $transaksi;

    public function __construct()
    {
        $this->barang    = new BarangInventaris();
        $this->transaksi = new TransaksiPeminjaman();
    }

    public function prosesPengajuan(string $idPengguna, array $input): array
    {
        $idBarang = trim((string)($input['id_barang'] ?? ''));
        $jumlah   = (int)($input['jml_dipinjam'] ?? 0);
        return $this->prosesPengajuanKeranjang($idPengguna, [$idBarang => $jumlah], $input);
    }

    /**
     * Memvalidasi seluruh isi keranjang sebelum menyimpan 1 transaksi multi-barang.
     * @param array<string, int> $keranjang
     */
    public function prosesPengajuanKeranjang(string $idPengguna, array $keranjang, array $input): array
    {
        $tglPinjam  = trim((string)($input['tgl_rencana_pinjam'] ?? ''));
        $tglKembali = trim((string)($input['tgl_rencana_kembali'] ?? ''));

        if ($tglPinjam === '' || $tglKembali === '') {
            return ['success' => false, 'message' => 'Tanggal rencana pinjam dan kembali wajib diisi.'];
        }
        if (strtotime($tglKembali) < strtotime($tglPinjam)) {
            return ['success' => false, 'message' => 'Tanggal kembali tidak boleh mendahului tanggal pinjam.'];
        }
        if (empty($keranjang)) {
            return ['success' => false, 'message' => 'Keranjang peminjaman masih kosong.'];
        }

        $itemsValid = [];
        foreach ($keranjang as $idBarang => $jumlah) {
            $idBarang = trim((string)$idBarang);
            $jumlah   = (int)$jumlah;
            if ($idBarang === '' || $jumlah < 1) {
                return ['success' => false, 'message' => 'Jumlah peminjaman tidak valid.'];
            }

            $entitas = $this->barang->findById($idBarang);
            if (!$entitas) {
                return ['success' => false, 'message' => "Barang {$idBarang} tidak ditemukan."];
            }
            if (!$entitas->cekKetersediaan($jumlah)) {
                $row = $this->barang->findRowById($idBarang);
                $nama = $row['nama_barang'] ?? $idBarang;
                return ['success' => false, 'message' => "Stok tersedia untuk {$nama} tidak mencukupi."];
            }
            $itemsValid[$idBarang] = $jumlah;
        }

        $ok = $this->transaksi->buatTransaksiKeranjang($idPengguna, $itemsValid, $tglPinjam, $tglKembali);
        return $ok
            ? ['success' => true, 'message' => 'Permohonan peminjaman berhasil diajukan.']
            : ['success' => false, 'message' => 'Gagal menyimpan permohonan peminjaman.'];
    }
}
