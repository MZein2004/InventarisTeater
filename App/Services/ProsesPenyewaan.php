<?php

declare(strict_types=1);

namespace App\Services;

use App\Entities\BarangInventaris;
use App\Entities\TransaksiPenyewaan;
use DateTimeImmutable;

class ProsesPenyewaan
{
    /**
     * Ubah nilai ini (mis. 25000.0) bila ingin menerapkan ongkir flat otomatis.
     * Nilai 0.0 berarti ongkir dikonfirmasi manual oleh admin (atau ditanggung di luar web).
     */
    public const ONGKIR_FLAT = 0.0;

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

        $metodePengambilan = trim((string)($input['metode_pengambilan'] ?? 'Ambil Sendiri'));
        if ($metodePengambilan === '') {
            $metodePengambilan = 'Ambil Sendiri';
        }
        if (!in_array($metodePengambilan, ['Ambil Sendiri', 'Dikirim'], true)) {
            return ['success' => false, 'message' => 'Metode pengambilan tidak valid.'];
        }

        $dataPengiriman = [];
        if ($metodePengambilan === 'Dikirim') {
            if (stripos($metode, 'Tunai') !== false) {
                return ['success' => false, 'message' => 'Pembayaran Tunai di Tempat hanya tersedia untuk metode Ambil Sendiri.'];
            }

            $alamat = trim((string)($input['alamat_pengiriman'] ?? ''));
            if (mb_strlen($alamat) < 10) {
                return ['success' => false, 'message' => 'Alamat pengiriman lengkap wajib diisi (minimal 10 karakter).'];
            }
            if (mb_strlen($alamat) > 500) {
                return ['success' => false, 'message' => 'Alamat pengiriman maksimal 500 karakter.'];
            }

            $namaPenerima = trim((string)($input['nama_penerima'] ?? ''));
            $telpPenerima = trim((string)($input['no_telp_penerima'] ?? ''));
            $kurir        = trim((string)($input['kurir'] ?? ''));
            $catatan      = trim((string)($input['catatan_pengiriman'] ?? ''));

            if ($telpPenerima !== '' && !preg_match('/^[0-9+\-\s()]{8,25}$/', $telpPenerima)) {
                return ['success' => false, 'message' => 'Format nomor telepon penerima tidak valid.'];
            }

            $dataPengiriman = [
                'nama_penerima'      => $namaPenerima !== '' ? mb_substr($namaPenerima, 0, 100) : null,
                'no_telp_penerima'   => $telpPenerima !== '' ? mb_substr($telpPenerima, 0, 25) : null,
                'alamat_pengiriman'  => $alamat,
                'kurir'              => $kurir !== '' ? mb_substr($kurir, 0, 50) : null,
                'biaya_pengiriman'   => self::ONGKIR_FLAT,
                'catatan_pengiriman' => $catatan !== '' ? mb_substr($catatan, 0, 255) : null,
            ];
        }

        if ($tglSewaRaw === '' || $tglKembaliRaw === '') {
            return ['success' => false, 'message' => 'Tanggal mulai sewa dan tanggal kembali wajib diisi.'];
        }

        $dtSewa       = DateTimeImmutable::createFromFormat('Y-m-d', $tglSewaRaw);
        $dtKembali    = DateTimeImmutable::createFromFormat('Y-m-d', $tglKembaliRaw);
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
            $metode,
            $metodePengambilan,
            $dataPengiriman
        );

        return $idTransaksi !== null
            ? ['success' => true, 'message' => 'Permohonan penyewaan berhasil diajukan.', 'id_penyewaan' => $idTransaksi]
            : ['success' => false, 'message' => 'Gagal menyimpan permohonan penyewaan.'];
    }
}
