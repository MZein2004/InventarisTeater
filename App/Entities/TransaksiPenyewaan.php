<?php

declare(strict_types=1);

namespace App\Entities;

use App\Algorithms\AlgoritmaDAA;
use App\Config\Database;
use DateTime;
use Exception;

class TransaksiPenyewaan
{
    public function buatTransaksi(
        string $idPengguna,
        string $idBarang,
        int $jumlah,
        string $tglSewa,
        string $tglKembali,
        string $metodePembayaran = 'Transfer Bank',
        string $metodePengambilan = 'Ambil Sendiri',
        array $dataPengiriman = [],
        ?string $idVarian = null
    ): bool {
        $vid = trim((string)($idVarian ?? ''));
        if ($vid === '') {
            $variants = (new VarianBarang())->getByBarang($idBarang);
            if (count($variants) !== 1) {
                return false;
            }
            $vid = (string)$variants[0]['id_varian'];
        }

        return $this->buatTransaksiKeranjang(
            $idPengguna,
            [$vid => $jumlah],
            $tglSewa,
            $tglKembali,
            $metodePembayaran,
            $metodePengambilan,
            $dataPengiriman
        );
    }





    public function buatTransaksiKeranjang(
        string $idPengguna,
        array $itemsKeranjang,
        string $tglSewa,
        string $tglKembali,
        string $metodePembayaran = 'Transfer Bank',
        string $metodePengambilan = 'Ambil Sendiri',
        array $dataPengiriman = []
    ): bool {
        return $this->buatTransaksiKeranjangDenganId(
            $idPengguna,
            $itemsKeranjang,
            $tglSewa,
            $tglKembali,
            $metodePembayaran,
            $metodePengambilan,
            $dataPengiriman
        ) !== null;
    }




    public function buatTransaksiKeranjangDenganId(
        string $idPengguna,
        array $itemsKeranjang,
        string $tglSewa,
        string $tglKembali,
        string $metodePembayaran = 'Transfer Bank',
        string $metodePengambilan = 'Ambil Sendiri',
        array $dataPengiriman = []
    ): ?string {
        if (empty($itemsKeranjang)) {
            return null;
        }

        $dtSewa    = \DateTimeImmutable::createFromFormat('Y-m-d', $tglSewa);
        $dtKembali = \DateTimeImmutable::createFromFormat('Y-m-d', $tglKembali);
        if (
            !$dtSewa || $dtSewa->format('Y-m-d') !== $tglSewa ||
            !$dtKembali || $dtKembali->format('Y-m-d') !== $tglKembali ||
            $dtKembali < $dtSewa
        ) {
            return null;
        }

        $lamaHari = max(1, (int)$dtSewa->diff($dtKembali)->days);
        $metode   = trim($metodePembayaran) !== '' ? trim($metodePembayaran) : 'Transfer Bank';
        $ambil    = ($metodePengambilan === 'Dikirim') ? 'Dikirim' : 'Ambil Sendiri';
        $ongkir   = 0.0;

        if ($ambil === 'Dikirim') {
            if (stripos($metode, 'Tunai') !== false || trim((string)($dataPengiriman['alamat_pengiriman'] ?? '')) === '') {
                return null;
            }
            $ongkirRaw = $dataPengiriman['biaya_pengiriman'] ?? 0.0;
            if (!is_numeric($ongkirRaw) || !is_finite((float)$ongkirRaw) || (float)$ongkirRaw < 0) {
                return null;
            }
            $ongkir = (float)$ongkirRaw;
            $dataPengiriman['biaya_pengiriman'] = $ongkir;
        }

        $pdo = Database::getConnection();
        try {
            $pdo->beginTransaction();
            $idTransaksi  = Database::generateId('penyewaan', 'id_penyewaan', 'SWA');
            $varianEntity = new VarianBarang();
            $detailList   = [];
            $totalBiaya   = 0.0;

            foreach ($itemsKeranjang as $idVarian => $jumlah) {
                $qty = (int)$jumlah;
                if ($qty < 1) {
                    throw new Exception("Jumlah sewa untuk varian {$idVarian} tidak valid.");
                }
                $row = $varianEntity->findById((string)$idVarian);
                if (!$row) {
                    throw new Exception("Varian barang {$idVarian} tidak ditemukan.");
                }
                $hargaSatuan = (float)($row['harga_sewa'] ?? 0);
                if ($hargaSatuan < 0) {
                    throw new Exception("Harga sewa varian {$idVarian} tidak valid.");
                }
                $subtotal    = $hargaSatuan * $qty * $lamaHari;
                $totalBiaya += $subtotal;

                $detailList[] = [
                    'id_barang' => (string)$row['id_barang'],
                    'id_varian' => (string)$row['id_varian'],
                    'jumlah'    => $qty,
                    'subtotal'  => $subtotal,
                ];
            }

            $totalBiaya += $ongkir;

            $okHeader = Database::exec(
                "INSERT INTO penyewaan (
                    id_penyewaan, id_pengguna, tgl_pengajuan, tgl_rencana_sewa, tgl_rencana_kembali,
                    status_penyewaan, total_biaya, status_pembayaran, metode_pembayaran, metode_pengambilan
                 ) VALUES (
                    :id, :uid, :ajukan, :sewa, :kembali,
                    'Menunggu', :total, 'Belum dibayar', :metode, :ambil
                 )",
                [
                    ':id'      => $idTransaksi,
                    ':uid'     => $idPengguna,
                    ':ajukan'  => date('Y-m-d'),
                    ':sewa'    => $tglSewa,
                    ':kembali' => $tglKembali,
                    ':total'   => $totalBiaya,
                    ':metode'  => $metode,
                    ':ambil'   => $ambil,
                ]
            );
            if (!$okHeader) {
                throw new Exception('Gagal menyimpan transaksi penyewaan.');
            }

            $detailEntity = new DetailPenyewaan();
            foreach ($detailList as $dtl) {
                if (!$detailEntity->simpanDetail(
                    $idTransaksi,
                    $dtl['id_barang'],
                    $dtl['jumlah'],
                    $dtl['subtotal'],
                    $dtl['id_varian']
                )) {
                    throw new Exception('Gagal menyimpan detail barang penyewaan.');
                }
            }

            if ($ambil === 'Dikirim') {
                if (!(new Pengiriman())->buatUntukTransaksi($idTransaksi, $dataPengiriman)) {
                    throw new Exception('Gagal menyimpan data pengiriman.');
                }
            }

            $pdo->commit();
            AlgoritmaDAA::clearMemo();
            return $idTransaksi;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[buatTransaksiKeranjang] ' . $e->getMessage());
            return null;
        }
    }

    public function verifikasiPembayaran(string $idTransaksi, string $keputusan): bool
    {
        if ($keputusan === 'Lunas') {
            $affected = Database::execAffected(
                "UPDATE penyewaan
                 SET status_pembayaran = 'Lunas'
                 WHERE id_penyewaan = :id
                   AND status_penyewaan <> 'Ditolak'
                   AND status_pembayaran IN ('Belum dibayar', 'Menunggu verifikasi')",
                [':id' => $idTransaksi]
            );
        } elseif ($keputusan === 'Tolak') {
            $affected = Database::execAffected(
                "UPDATE penyewaan
                 SET status_pembayaran = 'Belum dibayar'
                 WHERE id_penyewaan = :id
                   AND status_pembayaran = 'Menunggu verifikasi'",
                [':id' => $idTransaksi]
            );
        } else {
            return false;
        }

        if ($affected > 0) {
            AlgoritmaDAA::clearMemo();
            return true;
        }
        return false;
    }


    public function updateStatus(string $idTransaksi, string $statusBaru): bool
    {
        if (!in_array($statusBaru, ['Disetujui', 'Disewa', 'Ditolak'], true)) {
            return false;
        }

        $pdo = Database::getConnection();
        try {
            $pdo->beginTransaction();

            $trx = Database::fetchOne(
                "SELECT status_penyewaan, status_pembayaran, metode_pembayaran, metode_pengambilan
             FROM penyewaan WHERE id_penyewaan = :id FOR UPDATE",
                [':id' => $idTransaksi]
            );
            if (!$trx) {
                throw new Exception('Transaksi penyewaan tidak ditemukan.');
            }

            $statusSaatIni = (string)$trx['status_penyewaan'];
            $transisiValid = match ($statusBaru) {
                'Disetujui', 'Ditolak' => $statusSaatIni === 'Menunggu',
                'Disewa' => $statusSaatIni === 'Disetujui'
                    && (string)($trx['metode_pengambilan'] ?? 'Ambil Sendiri') !== 'Dikirim',
                default => false,
            };
            if (!$transisiValid) {
                throw new Exception('Transisi status penyewaan tidak diizinkan.');
            }

            if ($statusBaru === 'Disetujui') {
                $daftarItem = Database::fetchAll(
                    "SELECT dp.id_barang, dp.id_varian, SUM(CAST(dp.jml_disewa AS UNSIGNED)) AS jml_disewa
                     FROM detail_penyewaan dp
                     WHERE dp.id_penyewaan = :id
                     GROUP BY dp.id_barang, dp.id_varian
                     ORDER BY dp.id_barang ASC, dp.id_varian ASC",
                    [':id' => $idTransaksi]
                );
                if (empty($daftarItem)) {
                    throw new Exception('Detail barang penyewaan tidak ditemukan.');
                }

                $barangPerluSinkron = [];
                foreach ($daftarItem as $dtl) {
                    $qty = (int)$dtl['jml_disewa'];
                    $bid = (string)$dtl['id_barang'];
                    $vid = trim((string)($dtl['id_varian'] ?? ''));

                    if ($qty < 1) {
                        throw new Exception('Jumlah unit penyewaan tidak valid.');
                    }

                    if ($vid !== '') {
                        $locked = Database::fetchOne(
                            "SELECT jumlah_tersedia FROM varian_barang WHERE id_varian = :vid FOR UPDATE",
                            [':vid' => $vid]
                        );
                        if (!$locked || (int)$locked['jumlah_tersedia'] < $qty) {
                            throw new Exception('Stok varian salah satu barang tidak mencukupi.');
                        }

                        $affected = Database::execAffected(
                            "UPDATE varian_barang
                             SET jumlah_tersedia = jumlah_tersedia - :jml
                             WHERE id_varian = :vid AND jumlah_tersedia >= :jml_cek",
                            [
                                ':jml'     => $qty,
                                ':vid'     => $vid,
                                ':jml_cek' => $qty,
                            ]
                        );
                        if ($affected !== 1) {
                            throw new Exception('Stok varian salah satu barang tidak mencukupi.');
                        }
                        $barangPerluSinkron[$bid] = true;
                    } else {

                        $locked = Database::fetchOne(
                            "SELECT jumlah_tersedia FROM unit_barang WHERE id_barang = :bid FOR UPDATE",
                            [':bid' => $bid]
                        );
                        if (!$locked || (int)$locked['jumlah_tersedia'] < $qty) {
                            throw new Exception('Stok salah satu barang tidak mencukupi.');
                        }
                        $affected = Database::execAffected(
                            "UPDATE unit_barang
                             SET jumlah_tersedia = jumlah_tersedia - :jml
                             WHERE id_barang = :bid AND jumlah_tersedia >= :jml_cek",
                            [
                                ':jml'     => $qty,
                                ':bid'     => $bid,
                                ':jml_cek' => $qty,
                            ]
                        );
                        if ($affected !== 1) {
                            throw new Exception('Stok salah satu barang tidak mencukupi.');
                        }
                    }
                }

                $varianEntity = new VarianBarang();
                foreach (array_keys($barangPerluSinkron) as $bidSinkron) {
                    $varianEntity->sinkronRingkasanBarang((string)$bidSinkron);
                }
            }

            $ok = Database::exec(
                "UPDATE penyewaan SET status_penyewaan = :st WHERE id_penyewaan = :id",
                [':st' => $statusBaru, ':id' => $idTransaksi]
            );
            if (!$ok) {
                throw new Exception('Gagal memperbarui status penyewaan.');
            }

            if ($statusBaru === 'Ditolak') {
                Database::exec(
                    "UPDATE pengiriman SET status_pengiriman = 'Dibatalkan' WHERE id_penyewaan = :id",
                    [':id' => $idTransaksi]
                );
            }

            $pdo->commit();
            AlgoritmaDAA::clearMemo();
            return true;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[updateStatus] ' . $e->getMessage());
            return false;
        }
    }

    public function hitungKeterlambatan(string $tglRencana, string $tglAktual): int
    {
        $r = (new DateTime($tglRencana))->setTime(0, 0, 0);
        $a = (new DateTime($tglAktual))->setTime(0, 0, 0);
        return ($a <= $r) ? 0 : (int)$r->diff($a)->days;
    }
    public function findHeaderById(string $idPenyewaan): ?array
    {
        return Database::fetchOne(
            "SELECT * FROM penyewaan WHERE id_penyewaan = :id LIMIT 1",
            [':id' => $idPenyewaan]
        );
    }

    public function findHeaderWithPenyewa(string $idPenyewaan): ?array
    {
        return Database::fetchOne(
            "SELECT p.id_penyewaan, p.id_pengguna, pg.nama AS nama_penyewa
             FROM penyewaan p
             JOIN pengguna pg ON p.id_pengguna = pg.id_pengguna
             WHERE p.id_penyewaan = :id
             LIMIT 1",
            [':id' => $idPenyewaan]
        );
    }

    public function findByIdForUser(string $idPenyewaan, string $idPengguna): ?array
    {
        return Database::fetchOne(
            "SELECT p.*,
                    krm.id_pengiriman, krm.nama_penerima, krm.no_telp_penerima,
                    krm.alamat_pengiriman, krm.kurir, krm.no_resi,
                    COALESCE(krm.biaya_pengiriman, 0) AS biaya_pengiriman,
                    krm.status_pengiriman, krm.tgl_kirim, krm.tgl_diterima, krm.catatan_pengiriman
             FROM penyewaan p
             LEFT JOIN pengiriman krm ON p.id_penyewaan = krm.id_penyewaan
             WHERE p.id_penyewaan = :id AND p.id_pengguna = :uid
             LIMIT 1",
            [':id' => $idPenyewaan, ':uid' => $idPengguna]
        );
    }

    public function getAll(?string $idPengguna = null, string $status = ''): array
    {
        $where  = ['1=1'];
        $params = [];
        if ($idPengguna !== null) {
            $where[]        = 'id_pengguna = :uid';
            $params[':uid'] = $idPengguna;
        }
        if ($status !== '') {
            $where[]       = 'status_penyewaan = :st';
            $params[':st'] = $status;
        }

        $subPenyewaan = "SELECT * FROM penyewaan WHERE " . implode(' AND ', $where);

        return Database::fetchAll(
            "SELECT p.id_penyewaan, p.id_pengguna, p.tgl_pengajuan, p.tgl_rencana_sewa, p.tgl_rencana_kembali,
                    p.status_penyewaan, p.total_biaya, p.status_pembayaran, p.metode_pembayaran,
                    p.metode_pengambilan,
                    krm.id_pengiriman, krm.nama_penerima, krm.no_telp_penerima, krm.alamat_pengiriman,
                    krm.kurir, krm.no_resi, COALESCE(krm.biaya_pengiriman, 0) AS biaya_pengiriman,
                    krm.status_pengiriman, krm.tgl_kirim, krm.tgl_diterima, krm.catatan_pengiriman,
                    pg.nama AS nama_penyewa,
                    COALESCE(GROUP_CONCAT(CONCAT(COALESCE(u.nama_barang, dp.id_barang), CASE WHEN v.ukuran IS NOT NULL THEN CONCAT(' - ', v.ukuran) ELSE '' END, ' (', dp.jml_disewa, 'x - Rp ', FORMAT(dp.subtotal, 0), ')') SEPARATOR '\n'), '-') AS nama_barang,
                    COALESCE(SUM(CAST(dp.jml_disewa AS UNSIGNED)), 0) AS jml_disewa
             FROM ({$subPenyewaan}) p
             JOIN pengguna pg ON p.id_pengguna = pg.id_pengguna
             LEFT JOIN pengiriman krm ON p.id_penyewaan = krm.id_penyewaan
             LEFT JOIN detail_penyewaan dp ON p.id_penyewaan = dp.id_penyewaan
             LEFT JOIN unit_barang u ON dp.id_barang = u.id_barang
             LEFT JOIN varian_barang v ON dp.id_varian = v.id_varian
             GROUP BY p.id_penyewaan, p.tgl_pengajuan, p.tgl_rencana_sewa, p.tgl_rencana_kembali,
                      p.status_penyewaan, p.total_biaya, p.status_pembayaran, p.metode_pembayaran,
                      p.metode_pengambilan,
                      krm.id_pengiriman, krm.nama_penerima, krm.no_telp_penerima, krm.alamat_pengiriman,
                      krm.kurir, krm.no_resi, krm.biaya_pengiriman,
                      krm.status_pengiriman, krm.tgl_kirim, krm.tgl_diterima, krm.catatan_pengiriman,
                      pg.nama
             ORDER BY p.id_penyewaan DESC",
            $params
        );
    }

    public function getTerbaru(int $limit = 6): array
    {
        $limit = max(1, min(20, $limit));
        return Database::fetchAll(
            "SELECT p.id_penyewaan, p.id_pengguna, p.tgl_pengajuan, p.tgl_rencana_sewa, p.tgl_rencana_kembali,
                    p.status_penyewaan, p.status_pembayaran, p.metode_pengambilan, p.total_biaya,
                    krm.status_pengiriman,
                    pg.nama AS nama_penyewa,
                    COALESCE(GROUP_CONCAT(CONCAT(COALESCE(u.nama_barang, dp.id_barang), CASE WHEN v.ukuran IS NOT NULL THEN CONCAT(' - ', v.ukuran) ELSE '' END, ' (', dp.jml_disewa, 'x)') SEPARATOR ', '), '-') AS nama_barang
             FROM (SELECT * FROM penyewaan ORDER BY tgl_pengajuan DESC, id_penyewaan DESC LIMIT {$limit}) p
             JOIN pengguna pg ON p.id_pengguna = pg.id_pengguna
             LEFT JOIN pengiriman krm ON p.id_penyewaan = krm.id_penyewaan
             LEFT JOIN detail_penyewaan dp ON p.id_penyewaan = dp.id_penyewaan
             LEFT JOIN unit_barang u ON dp.id_barang = u.id_barang
             LEFT JOIN varian_barang v ON dp.id_varian = v.id_varian
             GROUP BY p.id_penyewaan, p.id_pengguna, p.tgl_pengajuan, p.tgl_rencana_sewa, p.tgl_rencana_kembali,
                      p.status_penyewaan, p.status_pembayaran, p.metode_pengambilan, p.total_biaya,
                      krm.status_pengiriman, pg.nama
             ORDER BY p.tgl_pengajuan DESC, p.id_penyewaan DESC"
        );
    }

    public function getTrenBulanan(int $jumlahBulan = 6): array
    {
        return AlgoritmaDAA::memoize("tren_bulanan_{$jumlahBulan}", function () use ($jumlahBulan) {
            $namaBulan = [
                '01' => 'Jan',
                '02' => 'Feb',
                '03' => 'Mar',
                '04' => 'Apr',
                '05' => 'Mei',
                '06' => 'Jun',
                '07' => 'Jul',
                '08' => 'Agu',
                '09' => 'Sep',
                '10' => 'Okt',
                '11' => 'Nov',
                '12' => 'Des',
            ];

            $bulanMundur = max(1, $jumlahBulan - 1);
            $rows = Database::fetchAll(
                "SELECT DATE_FORMAT(tgl_rencana_sewa, '%Y-%m') AS ym,
                        COUNT(*) AS jumlah,
                        COALESCE(SUM(total_biaya), 0) AS pendapatan
                 FROM penyewaan
                 WHERE status_penyewaan != 'Ditolak'
                   AND tgl_rencana_sewa >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL {$bulanMundur} MONTH), '%Y-%m-01')
                 GROUP BY ym
                 ORDER BY ym ASC"
            );

            $map = [];
            foreach ($rows as $r) {
                $map[$r['ym']] = [
                    'jumlah'     => (int)$r['jumlah'],
                    'pendapatan' => (float)$r['pendapatan'],
                ];
            }

            $hasil = [];
            for ($i = $jumlahBulan - 1; $i >= 0; $i--) {
                $ts    = strtotime("first day of -{$i} months");
                $ym    = date('Y-m', $ts);
                $mm    = date('m', $ts);
                $hasil[] = [
                    'ym'         => $ym,
                    'label'      => $namaBulan[$mm] ?? date('M', $ts),
                    'jumlah'     => $map[$ym]['jumlah'] ?? 0,
                    'pendapatan' => $map[$ym]['pendapatan'] ?? 0.0,
                ];
            }
            return $hasil;
        });
    }

    public function getStatistikPenyewa(string $idPengguna): array
    {
        $row = Database::fetchOne(
            "SELECT SUM(status_penyewaan IN ('Disetujui', 'Disewa')) AS aktif,
                    SUM(status_penyewaan = 'Menunggu') AS menunggu,
                    COUNT(*) AS riwayat
             FROM penyewaan WHERE id_pengguna = :id",
            [':id' => $idPengguna]
        );
        return [
            'aktif'    => (int)($row['aktif'] ?? 0),
            'menunggu' => (int)($row['menunggu'] ?? 0),
            'riwayat'  => (int)($row['riwayat'] ?? 0),
        ];
    }

    public function getRingkasan(): array
    {
        $row = Database::fetchOne(
            "SELECT COUNT(*) AS total,
                    SUM(status_penyewaan = 'Disetujui') AS disetujui,
                    SUM(status_penyewaan = 'Disewa') AS disewa,
                    SUM(status_penyewaan = 'Menunggu') AS menunggu
             FROM penyewaan"
        );
        return [
            'total'      => (int)($row['total'] ?? 0),
            'disetujui'  => (int)($row['disetujui'] ?? 0),
            'disewa'     => (int)($row['disewa'] ?? 0),
            'menunggu'   => (int)($row['menunggu'] ?? 0),
        ];
    }

    public function getPenyewaanAktif(): array
    {
        return Database::fetchAll(
            "SELECT p.id_penyewaan, p.id_pengguna, p.tgl_rencana_kembali, p.status_penyewaan, p.metode_pengambilan,
                    krm.kurir, krm.no_resi, krm.status_pengiriman,
                    pg.nama AS nama_penyewa,
                    COALESCE(GROUP_CONCAT(CONCAT(COALESCE(u.nama_barang, dp.id_barang), CASE WHEN v.ukuran IS NOT NULL THEN CONCAT(' - ', v.ukuran) ELSE '' END, ' (', dp.jml_disewa, ')') SEPARATOR ', '), '-') AS nama_barang,
                    COALESCE(SUM(CAST(dp.jml_disewa AS UNSIGNED)), 0) AS jml_disewa
             FROM (SELECT * FROM penyewaan WHERE status_penyewaan IN ('Disetujui', 'Disewa')) p
             JOIN pengguna pg ON p.id_pengguna = pg.id_pengguna
             LEFT JOIN pengiriman krm ON p.id_penyewaan = krm.id_penyewaan
             LEFT JOIN detail_penyewaan dp ON p.id_penyewaan = dp.id_penyewaan
             LEFT JOIN unit_barang u ON dp.id_barang = u.id_barang
             LEFT JOIN varian_barang v ON dp.id_varian = v.id_varian
             GROUP BY p.id_penyewaan,
              p.id_pengguna, p.tgl_pengajuan, p.tgl_rencana_sewa, p.tgl_rencana_kembali, p.status_penyewaan, p.metode_pengambilan,
                      krm.kurir, krm.no_resi, krm.status_pengiriman, pg.nama
             ORDER BY p.tgl_rencana_kembali ASC"
        );
    }

    public function getLaporanBulanan(string $periodeYm = ''): array
    {
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periodeYm)) {
            $periodeYm = date('Y-m');
        }

        $namaBulanLengkap = [
            '01' => 'Januari',
            '02' => 'Februari',
            '03' => 'Maret',
            '04' => 'April',
            '05' => 'Mei',
            '06' => 'Juni',
            '07' => 'Juli',
            '08' => 'Agustus',
            '09' => 'September',
            '10' => 'Oktober',
            '11' => 'November',
            '12' => 'Desember',
        ];

        $formatPeriodeLabel = static function (string $ym) use ($namaBulanLengkap): string {
            [$tahun, $bulan] = explode('-', $ym);
            return ($namaBulanLengkap[$bulan] ?? $bulan) . ' ' . $tahun;
        };


        $periodeSet = [$periodeYm => true, date('Y-m') => true];
        for ($i = 1; $i <= 5; $i++) {
            $periodeSet[date('Y-m', strtotime("-{$i} months"))] = true;
        }
        $dbMonths = Database::fetchAll(
            "SELECT DISTINCT DATE_FORMAT(COALESCE(tgl_rencana_sewa, tgl_pengajuan), '%Y-%m') AS ym
             FROM penyewaan
             WHERE COALESCE(tgl_rencana_sewa, tgl_pengajuan) IS NOT NULL"
        );
        foreach ($dbMonths as $m) {
            if (!empty($m['ym'])) {
                $periodeSet[(string)$m['ym']] = true;
            }
        }
        $daftarPeriode = array_keys($periodeSet);
        rsort($daftarPeriode);


        $rowSewaBaru = Database::fetchOne(
            "SELECT COUNT(*) AS total
             FROM penyewaan
             WHERE status_penyewaan != 'Ditolak'
               AND DATE_FORMAT(COALESCE(tgl_rencana_sewa, tgl_pengajuan), '%Y-%m') = :ym",
            [':ym' => $periodeYm]
        );
        $penyewaanBaru = (int)($rowSewaBaru['total'] ?? 0);


        $rowKmbSelesai = Database::fetchOne(
            "SELECT COUNT(*) AS total
             FROM penyewaan p
             LEFT JOIN (
                 SELECT id_penyewaan, MAX(tgl_pengembalian_aktual) AS tgl_kmb
                 FROM pengembalian
                 GROUP BY id_penyewaan
             ) k ON p.id_penyewaan = k.id_penyewaan
             WHERE p.status_penyewaan = 'Selesai'
               AND DATE_FORMAT(COALESCE(k.tgl_kmb, p.tgl_rencana_kembali), '%Y-%m') = :ym",
            [':ym' => $periodeYm]
        );
        $pengembalianSelesai = (int)($rowKmbSelesai['total'] ?? 0);


        $rowDenda = Database::fetchOne(
            "SELECT COALESCE(SUM(d.jml_biaya), 0) AS total
             FROM denda d
             LEFT JOIN penyewaan p ON d.alasan LIKE CONCAT('%[', p.id_penyewaan, ' |%')
             LEFT JOIN (
                 SELECT id_penyewaan, MAX(tgl_pengembalian_aktual) AS tgl_kmb
                 FROM pengembalian
                 GROUP BY id_penyewaan
             ) k ON p.id_penyewaan = k.id_penyewaan
             WHERE d.status_pembayaran = 'Dibayar'
               AND (
                   p.id_penyewaan IS NULL
                   OR DATE_FORMAT(COALESCE(k.tgl_kmb, p.tgl_rencana_kembali, p.tgl_rencana_sewa), '%Y-%m') = :ym
               )",
            [':ym' => $periodeYm]
        );
        $dendaTertagih = (float)($rowDenda['total'] ?? 0);


        $rowUnit = Database::fetchOne(
            "SELECT COALESCE(SUM(jumlah_stok), 0) AS total_unit,
                    COALESCE(SUM(jumlah_tersedia), 0) AS unit_tersedia
             FROM unit_barang"
        );
        $totalUnit         = (int)($rowUnit['total_unit'] ?? 0);
        $unitTersedia      = (int)($rowUnit['unit_tersedia'] ?? 0);
        $persenTersedia    = $totalUnit > 0 ? round(($unitTersedia / $totalUnit) * 100, 1) : 0.0;


        $baseTs     = strtotime($periodeYm . '-01');
        $targetYms  = [];
        for ($i = 3; $i >= 0; $i--) {
            $targetYms[] = date('Y-m', strtotime("-{$i} months", $baseTs));
        }
        $minYm = $targetYms[0];
        $maxYm = $targetYms[3];

        $trenSewaRows = Database::fetchAll(
            "SELECT DATE_FORMAT(COALESCE(tgl_rencana_sewa, tgl_pengajuan), '%Y-%m') AS ym,
                    COUNT(*) AS total
             FROM penyewaan
             WHERE status_penyewaan != 'Ditolak'
               AND DATE_FORMAT(COALESCE(tgl_rencana_sewa, tgl_pengajuan), '%Y-%m') BETWEEN :minYm AND :maxYm
             GROUP BY ym",
            [':minYm' => $minYm, ':maxYm' => $maxYm]
        );
        $mapSewaTren = [];
        foreach ($trenSewaRows as $r) {
            $mapSewaTren[$r['ym']] = (int)$r['total'];
        }

        $trenKmbRows = Database::fetchAll(
            "SELECT DATE_FORMAT(COALESCE(k.tgl_kmb, p.tgl_rencana_kembali), '%Y-%m') AS ym,
                    COUNT(*) AS total
             FROM penyewaan p
             LEFT JOIN (
                 SELECT id_penyewaan, MAX(tgl_pengembalian_aktual) AS tgl_kmb
                 FROM pengembalian
                 GROUP BY id_penyewaan
             ) k ON p.id_penyewaan = k.id_penyewaan
             WHERE p.status_penyewaan = 'Selesai'
               AND DATE_FORMAT(COALESCE(k.tgl_kmb, p.tgl_rencana_kembali), '%Y-%m') BETWEEN :minYm AND :maxYm
             GROUP BY ym",
            [':minYm' => $minYm, ':maxYm' => $maxYm]
        );
        $mapKmbTren = [];
        foreach ($trenKmbRows as $r) {
            $mapKmbTren[$r['ym']] = (int)$r['total'];
        }

        $trenBulanan = [];
        foreach ($targetYms as $ym) {
            $mm = substr($ym, 5, 2);
            $trenBulanan[] = [
                'ym'           => $ym,
                'bulan'        => $namaBulanLengkap[$mm] ?? $mm,
                'penyewaan'    => $mapSewaTren[$ym] ?? 0,
                'pengembalian' => $mapKmbTren[$ym] ?? 0,
                'is_selected'  => ($ym === $periodeYm),
            ];
        }


        $kategoriRows = Database::fetchAll(
            "SELECT id_kategori, nama_kategori FROM kategori ORDER BY id_kategori ASC"
        );

        $sewaKatRows = Database::fetchAll(
            "SELECT b.id_kategori, COUNT(DISTINCT p.id_penyewaan) AS total
             FROM penyewaan p
             JOIN detail_penyewaan dp ON p.id_penyewaan = dp.id_penyewaan
             JOIN barang_inventaris b ON dp.id_barang = b.id_barang
             WHERE p.status_penyewaan != 'Ditolak'
               AND DATE_FORMAT(COALESCE(p.tgl_rencana_sewa, p.tgl_pengajuan), '%Y-%m') = :ym
             GROUP BY b.id_kategori",
            [':ym' => $periodeYm]
        );
        $mapSewaKat = [];
        foreach ($sewaKatRows as $r) {
            $mapSewaKat[$r['id_kategori']] = (int)$r['total'];
        }

        $kmbKatRows = Database::fetchAll(
            "SELECT b.id_kategori, COUNT(DISTINCT p.id_penyewaan) AS total
             FROM penyewaan p
             JOIN detail_penyewaan dp ON p.id_penyewaan = dp.id_penyewaan
             JOIN barang_inventaris b ON dp.id_barang = b.id_barang
             LEFT JOIN (
                 SELECT id_penyewaan, MAX(tgl_pengembalian_aktual) AS tgl_kmb
                 FROM pengembalian
                 GROUP BY id_penyewaan
             ) k ON p.id_penyewaan = k.id_penyewaan
             WHERE p.status_penyewaan = 'Selesai'
               AND DATE_FORMAT(COALESCE(k.tgl_kmb, p.tgl_rencana_kembali), '%Y-%m') = :ym
             GROUP BY b.id_kategori",
            [':ym' => $periodeYm]
        );
        $mapKmbKat = [];
        foreach ($kmbKatRows as $r) {
            $mapKmbKat[$r['id_kategori']] = (int)$r['total'];
        }

        $dendaKatRows = Database::fetchAll(
            "SELECT b.id_kategori, COALESCE(SUM(d.jml_biaya), 0) AS total
             FROM denda d
             JOIN barang_inventaris b ON d.id_barang = b.id_barang
             LEFT JOIN penyewaan p ON d.alasan LIKE CONCAT('%[', p.id_penyewaan, ' |%')
             LEFT JOIN (
                 SELECT id_penyewaan, MAX(tgl_pengembalian_aktual) AS tgl_kmb
                 FROM pengembalian
                 GROUP BY id_penyewaan
             ) k ON p.id_penyewaan = k.id_penyewaan
             WHERE d.status_pembayaran = 'Dibayar'
               AND (
                   p.id_penyewaan IS NULL
                   OR DATE_FORMAT(COALESCE(k.tgl_kmb, p.tgl_rencana_kembali, p.tgl_rencana_sewa), '%Y-%m') = :ym
               )
             GROUP BY b.id_kategori",
            [':ym' => $periodeYm]
        );
        $mapDendaKat = [];
        foreach ($dendaKatRows as $r) {
            $mapDendaKat[$r['id_kategori']] = (float)$r['total'];
        }

        $rekapKategori = [];
        foreach ($kategoriRows as $kat) {
            $kid      = (string)$kat['id_kategori'];
            $jmlSewa  = $mapSewaKat[$kid] ?? 0;
            $jmlKmb   = $mapKmbKat[$kid] ?? 0;
            $jmlDenda = $mapDendaKat[$kid] ?? 0.0;
            $adaData  = ($jmlSewa > 0 || $jmlKmb > 0 || $jmlDenda > 0);

            $rekapKategori[] = [
                'id_kategori'    => $kid,
                'nama_kategori'  => (string)$kat['nama_kategori'],
                'penyewaan_baru' => $jmlSewa,
                'pengembalian'   => $jmlKmb,
                'denda_dibayar'  => $jmlDenda,
                'status'         => $adaData ? 'Tercatat' : 'Belum ada',
            ];
        }

        return [
            'periode_ym'           => $periodeYm,
            'periode_label'        => $formatPeriodeLabel($periodeYm),
            'daftar_periode'       => array_map(fn(string $ym): array => [
                'ym'    => $ym,
                'label' => $formatPeriodeLabel($ym),
            ], $daftarPeriode),
            'penyewaan_baru'       => $penyewaanBaru,
            'pengembalian_selesai' => $pengembalianSelesai,
            'denda_tertagih'       => $dendaTertagih,
            'total_unit'           => $totalUnit,
            'unit_tersedia'        => $unitTersedia,
            'persen_tersedia'      => $persenTersedia,
            'tren_bulanan'         => $trenBulanan,
            'rekap_kategori'       => $rekapKategori,
        ];
    }

    public function getRingkasanOperasional(): array
    {
        return AlgoritmaDAA::memoize('ringkasan_operasional_admin', function () {
            $row = Database::fetchOne(
                "SELECT
                    COALESCE(SUM(p.status_penyewaan = 'Menunggu'), 0) AS menunggu_persetujuan,
                    COALESCE(SUM(p.status_penyewaan NOT IN ('Menunggu', 'Ditolak') AND p.status_pembayaran IN ('Belum dibayar', 'Menunggu verifikasi')), 0) AS menunggu_bayar,
                    COALESCE(SUM(p.status_penyewaan IN ('Disetujui', 'Disewa')), 0) AS transaksi_aktif,
                    COALESCE(SUM(p.status_penyewaan = 'Disetujui' AND p.metode_pengambilan = 'Dikirim' AND COALESCE(krm.status_pengiriman, 'Menunggu') IN ('Menunggu', 'Diproses')), 0) AS siap_dikirim,
                    COALESCE(SUM(CASE WHEN p.status_pembayaran = 'Lunas' THEN p.total_biaya ELSE 0 END), 0) AS pendapatan_lunas
                 FROM penyewaan p
                 LEFT JOIN pengiriman krm ON p.id_penyewaan = krm.id_penyewaan"
            );
            return [
                'menunggu_persetujuan' => (int)($row['menunggu_persetujuan'] ?? 0),
                'menunggu_bayar'       => (int)($row['menunggu_bayar'] ?? 0),
                'transaksi_aktif'      => (int)($row['transaksi_aktif'] ?? 0),
                'siap_dikirim'         => (int)($row['siap_dikirim'] ?? 0),
                'pendapatan_lunas'     => (float)($row['pendapatan_lunas'] ?? 0),
            ];
        });
    }

    public function getPerluTindakan(int $limit = 6): array
    {
        $limit = max(1, min(20, $limit));
        return Database::fetchAll(
            "SELECT p.id_penyewaan, p.tgl_pengajuan, p.tgl_rencana_sewa, p.tgl_rencana_kembali,
                    p.status_penyewaan, p.status_pembayaran, p.metode_pembayaran, p.metode_pengambilan,
                    p.total_biaya, krm.status_pengiriman,
                    pg.nama AS nama_penyewa,
                    COALESCE(GROUP_CONCAT(CONCAT(COALESCE(u.nama_barang, dp.id_barang), CASE WHEN v.ukuran IS NOT NULL THEN CONCAT(' - ', v.ukuran) ELSE '' END, ' (', dp.jml_disewa, 'x)') SEPARATOR ', '), '-') AS nama_barang
             FROM (
                 SELECT id_penyewaan, id_pengguna, tgl_pengajuan, tgl_rencana_sewa, tgl_rencana_kembali,
                        status_penyewaan, status_pembayaran, metode_pembayaran, metode_pengambilan, total_biaya
                 FROM penyewaan
                 WHERE status_penyewaan = 'Menunggu'
                    OR (status_penyewaan <> 'Ditolak' AND status_pembayaran IN ('Belum dibayar', 'Menunggu verifikasi'))
                 ORDER BY tgl_pengajuan ASC, id_penyewaan ASC
                 LIMIT {$limit}
             ) p
             JOIN pengguna pg ON p.id_pengguna = pg.id_pengguna
             LEFT JOIN pengiriman krm ON p.id_penyewaan = krm.id_penyewaan
             LEFT JOIN detail_penyewaan dp ON p.id_penyewaan = dp.id_penyewaan
             LEFT JOIN unit_barang u ON dp.id_barang = u.id_barang
             LEFT JOIN varian_barang v ON dp.id_varian = v.id_varian
             GROUP BY p.id_penyewaan, p.tgl_pengajuan, p.tgl_rencana_sewa, p.tgl_rencana_kembali,
                      p.status_penyewaan, p.status_pembayaran, p.metode_pembayaran, p.metode_pengambilan,
                      p.total_biaya, krm.status_pengiriman, pg.nama
             ORDER BY p.tgl_pengajuan ASC, p.id_penyewaan ASC"
        );
    }
}
