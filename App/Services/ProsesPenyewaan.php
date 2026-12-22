<?php

declare(strict_types=1);

namespace App\Services;

use App\Entities\TransaksiPenyewaan;
use App\Entities\VarianBarang;
use DateTimeImmutable;

class ProsesPenyewaan
{
    public const ONGKIR_FLAT = 0.0;

    private VarianBarang $varian;
    private TransaksiPenyewaan $transaksi;

    public function __construct()
    {
        $this->varian    = new VarianBarang();
        $this->transaksi = new TransaksiPenyewaan();
    }

    public function prosesPengajuan(string $idPengguna, array $input): array
    {
        $idVarian = trim((string)($input['id_varian'] ?? ''));
        $idBarang = trim((string)($input['id_barang'] ?? ''));
        $jumlah   = (int)($input['jml_disewa'] ?? 0);

        if ($idVarian === '' && $idBarang !== '') {
            $variants = $this->varian->getByBarang($idBarang);
            if (count($variants) === 1) {
                $idVarian = (string)$variants[0]['id_varian'];
            } elseif (count($variants) > 1) {
                return ['success' => false, 'message' => 'Silakan pilih ukuran/varian barang terlebih dahulu.'];
            } else {
                return ['success' => false, 'message' => "Varian ukuran untuk barang {$idBarang} belum tersedia."];
            }
        }

        return $this->prosesPengajuanKeranjang($idPengguna, [$idVarian => $jumlah], $input);
    }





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

        $qtyPerVarian = [];
        foreach ($keranjang as $idVarian => $jumlah) {
            $idNorm = trim((string)$idVarian);
            $qty    = (int)$jumlah;
            if ($idNorm === '' || $qty < 1) {
                return ['success' => false, 'message' => 'Varian atau jumlah unit penyewaan tidak valid.'];
            }
            $qtyPerVarian[$idNorm] = ($qtyPerVarian[$idNorm] ?? 0) + $qty;
        }

        $itemsValid = [];
        foreach ($qtyPerVarian as $idVarian => $jumlah) {
            $varian = $this->varian->findById($idVarian);
            if (!$varian) {
                return ['success' => false, 'message' => "Varian barang {$idVarian} tidak ditemukan."];
            }

            $nama    = (string)($varian['nama_barang'] ?? $varian['id_barang']);
            $ukuran  = (string)($varian['ukuran'] ?? '');
            $kondisi = strtolower(trim((string)($varian['kondisi'] ?? '')));
            if ($kondisi === 'dalam perbaikan' || $kondisi === 'rusak') {
                return ['success' => false, 'message' => "Barang {$nama} sedang tidak dapat disewakan ({$varian['kondisi']})."];
            }

            $stokVarian = (int)($varian['jumlah_tersedia'] ?? 0);
            if ($stokVarian < $jumlah) {
                return ['success' => false, 'message' => "Stok tersedia untuk {$nama} (ukuran {$ukuran}) tidak mencukupi (tersisa {$stokVarian} unit)."];
            }

            $itemsValid[$idVarian] = $jumlah;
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
