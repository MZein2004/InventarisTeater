<?php
$pageTitle   = 'Pengembalian - Ruang Peran';
$activeMenu  = 'pengembalian';
$activeLoans = $activeLoans ?? [];
$returnQueue = $returnQueue ?? [];
$csrfToken   = (string)($csrfToken ?? ($_SESSION['csrf_token'] ?? ''));
$errorMsg    = trim((string)($_GET['error'] ?? ''));
$successMsg  = isset($_GET['success']) ? 'Pengembalian dan hasil pemeriksaan kondisi barang berhasil dicatat.' : '';

$filterQ      = trim((string)($_GET['q'] ?? ''));
$filterStatus = trim((string)($_GET['status'] ?? ''));
$hasFilter    = ($filterQ !== '' || $filterStatus !== '');

$hariIni    = date('Y-m-d');
$tujuhHari  = date('Y-m-d', strtotime('+7 days'));
$bulanIniYm = date('Y-m');

$namaBulanId = [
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
$labelHariIni = (int)date('d') . ' ' . ($namaBulanId[date('m')] ?? date('F')) . ' ' . date('Y');

$formatTanggalId = static function (?string $tgl) use ($namaBulanId): string {
    if (!$tgl || trim($tgl) === '') return '-';
    $ts = strtotime($tgl);
    if ($ts === false) return $tgl;
    $blnSingkat = substr($namaBulanId[date('m', $ts)] ?? date('M', $ts), 0, 3);
    return date('d', $ts) . ' ' . $blnSingkat . ' ' . date('Y', $ts);
};

$badgePengiriman = static function (string $status): string {
    return match ($status) {
        'Diterima'   => 'rp-badge-success',
        'Dikirim'    => 'rp-badge-warning',
        'Diproses'   => 'rp-badge-info',
        'Dibatalkan' => 'rp-badge-danger',
        default      => 'rp-badge-pending',
    };
};


$activeById = [];
foreach ($activeLoans as $al) {
    $aid = (string)($al['id_penyewaan'] ?? '');
    if ($aid !== '') {
        $activeById[$aid] = $al;
    }
}

$statSelesaiBulanIni = 0;
$statJatuhTempoHari  = 0;
$statTerlambat       = 0;
$statJatuhTempo7Hari = 0;

$enrichedQueue = [];

foreach ($returnQueue as $row) {
    $idTrxRow   = (string)($row['id_penyewaan'] ?? '');
    $fallbackAl = $activeById[$idTrxRow] ?? [];
    $stSewa     = (string)($row['status_penyewaan'] ?? '');
    $tenggat    = (string)($row['tgl_rencana_kembali'] ?? '');
    $tglAktual  = (string)($row['tgl_pengembalian_aktual'] ?? '');
    $catatanRaw = trim((string)($row['catatan_kondisi'] ?? ''));


    if ($stSewa === 'Selesai') {
        $statusAntrean = 'Dikembalikan';
        if (str_starts_with($tglAktual, $bulanIniYm) || ($tglAktual === '' && str_starts_with($tenggat, $bulanIniYm))) {
            $statSelesaiBulanIni++;
        }
    } elseif ($tenggat !== '' && $tenggat < $hariIni) {
        $statusAntrean = 'Terlambat';
        $statTerlambat++;
    } elseif ($tenggat === $hariIni) {
        $statusAntrean = 'Jatuh tempo';
        $statJatuhTempoHari++;
        $statJatuhTempo7Hari++;
    } else {
        $statusAntrean = 'Terjadwal';
        if ($tenggat !== '' && $tenggat >= $hariIni && $tenggat <= $tujuhHari) {
            $statJatuhTempo7Hari++;
        }
    }


    $kondisiKembali = 'Belum diperiksa';
    if ($stSewa === 'Selesai') {
        if (preg_match('/^\[([^\]]+)\]/', $catatanRaw, $m)) {
            $kondisiKembali = trim($m[1]);
        } else {
            $kondisiKembali = 'Baik';
        }
    }

    $metodeAmbil = (string)($row['metode_pengambilan'] ?? $fallbackAl['metode_pengambilan'] ?? 'Ambil Sendiri');
    $isDikirim   = $metodeAmbil === 'Dikirim';

    $row['_status_antrean']     = $statusAntrean;
    $row['_kondisi_kembali']    = $kondisiKembali;
    $row['_metode_pengambilan'] = $metodeAmbil;
    $row['_status_pengiriman']  = (string)($row['status_pengiriman'] ?? $fallbackAl['status_pengiriman'] ?? ($isDikirim ? 'Menunggu' : ''));
    $row['_kurir']              = (string)($row['kurir'] ?? $fallbackAl['kurir'] ?? '');
    $row['_no_resi']            = (string)($row['no_resi'] ?? $fallbackAl['no_resi'] ?? '');
    $enrichedQueue[]            = $row;
}

$filteredQueue = array_values(array_filter($enrichedQueue, function (array $row) use ($filterQ, $filterStatus): bool {
    $stAntrean = (string)($row['_status_antrean'] ?? '');

    if ($filterStatus !== '') {
        $normFilter = strtolower(str_replace('_', ' ', $filterStatus));
        if (strtolower($stAntrean) !== $normFilter) {
            return false;
        }
    }

    if ($filterQ !== '') {
        $cocokId     = stripos((string)($row['id_penyewaan'] ?? ''), $filterQ) !== false;
        $cocokNama   = stripos((string)($row['nama_penyewa'] ?? ''), $filterQ) !== false;
        $cocokBarang = stripos((string)($row['nama_barang'] ?? ''), $filterQ) !== false;
        $cocokResi   = stripos((string)($row['_no_resi'] ?? ''), $filterQ) !== false;
        if (!$cocokId && !$cocokNama && !$cocokBarang && !$cocokResi) {
            return false;
        }
    }

    return true;
}));

$jumlahTampil = count($filteredQueue);

$detailItemsByLoan = [];
foreach ($returnQueue as $r) {
    if (($r['status_penyewaan'] ?? '') === 'Selesai') {
        continue;
    }
    $lid = (string)($r['id_penyewaan'] ?? '');
    $raw = trim((string)($r['detail_items_raw'] ?? ''));
    if ($lid === '' || $raw === '') {
        continue;
    }
    $parsed = [];
    foreach (explode('||', $raw) as $part) {
        $seg = explode('::', $part);
        if (count($seg) < 4) {
            continue;
        }
        $vid   = trim($seg[0]);
        $bid   = trim($seg[1]);
        $label = trim($seg[2]);
        $qty   = max(1, (int)$seg[3]);
        $key   = ($vid !== '') ? $vid : $bid;
        if (isset($parsed[$key])) {
            $parsed[$key]['jml_disewa'] += $qty;
        } else {
            $parsed[$key] = [
                'item_key'    => $key,
                'id_varian'   => $vid,
                'id_barang'   => $bid,
                'nama_barang' => $label,
                'jml_disewa'  => $qty,
            ];
        }
    }
    if (!empty($parsed)) {
        $detailItemsByLoan[$lid] = array_values($parsed);
    }
}

require __DIR__ . '/../layouts/admin_header.php';
?>


<div class="rp-inv-page-head">
    <div>
        <div class="rp-inv-eyebrow">OPERASIONAL TEATER</div>
        <h1 class="rp-inv-heading">Pengembalian</h1>
        <p class="rp-inv-sub">Catat penerimaan barang dan periksa kondisinya saat kembali.</p>
    </div>

    <button type="button" class="rp-btn-primary rp-btn-pill-crimson rp-u-display-inline-flex rp-u-align-items-center rp-u-gap-8px" onclick="bukaModalCatatPengembalian('')">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M3 12a9 9 0 1 0 3-6.7L3 8" />
            <path d="M3 3v5h5" />
        </svg>
        Catat pengembalian
    </button>
</div>

<?php if ($errorMsg !== ''): ?>
    <div class="rp-alert rp-alert-error">
        <?= htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

<?php if ($successMsg !== ''): ?>
    <div class="rp-alert rp-alert-success">
        <?= htmlspecialchars($successMsg, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>


<section class="rp-sewa-stats-4" aria-label="Ringkasan Data Pengembalian">
    <article class="rp-inv-stat-card is-featured">
        <div class="rp-inv-stat-top">
            <span>Selesai bulan ini</span>
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                <path d="M3 12a9 9 0 1 0 3-6.7L3 8" />
                <path d="M3 3v5h5" />
            </svg>
        </div>
        <strong class="rp-inv-stat-num"><?= number_format($statSelesaiBulanIni, 0, ',', '.') ?></strong>
        <span class="rp-inv-stat-hint">Barang sudah diterima</span>
    </article>

    <article class="rp-inv-stat-card">
        <div class="rp-inv-stat-top">
            <span>Jatuh tempo hari ini</span>
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                <polyline points="20 6 9 17 4 12" />
            </svg>
        </div>
        <strong class="rp-inv-stat-num"><?= number_format($statJatuhTempoHari, 0, ',', '.') ?></strong>
        <span class="rp-inv-stat-hint"><?= htmlspecialchars($labelHariIni, ENT_QUOTES, 'UTF-8') ?></span>
    </article>

    <article class="rp-inv-stat-card">
        <div class="rp-inv-stat-top">
            <span>Terlambat</span>
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <path d="M18 20V10M12 20V4M6 20v-6" />
            </svg>
        </div>
        <strong class="rp-inv-stat-num"><?= number_format($statTerlambat, 0, ',', '.') ?></strong>
        <span class="rp-inv-stat-hint">Belum diterima</span>
    </article>

    <article class="rp-inv-stat-card">
        <div class="rp-inv-stat-top">
            <span>Jatuh tempo 7 hari</span>
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <circle cx="12" cy="12" r="9" />
                <polyline points="12 7 12 12 15 14" />
            </svg>
        </div>
        <strong class="rp-inv-stat-num"><?= number_format($statJatuhTempo7Hari, 0, ',', '.') ?></strong>
        <span class="rp-inv-stat-hint">Termasuk hari ini</span>
    </article>
</section>


<section class="rp-inv-panel">
    <div class="rp-inv-panel-head">
        <div>
            <h2 class="rp-inv-panel-title">Antrean pengembalian</h2>
            <p class="rp-inv-panel-sub">Pantau tenggat, status pengiriman, dan hasil pemeriksaan kondisi barang.</p>
        </div>

        <button type="button" class="rp-inv-export-btn" onclick="eksporPengembalianCSV()">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                <polyline points="7 10 12 15 17 10" />
                <line x1="12" y1="15" x2="12" y2="3" />
            </svg>
            Ekspor
        </button>
    </div>


    <form method="get" action="<?= $baseUrl ?>/index.php" class="rp-inv-toolbar">
        <input type="hidden" name="page" value="pengembalian">

        <div class="rp-inv-status-tabs" role="tablist">
            <button type="button"
                class="rp-inv-tab <?= $filterStatus === '' ? 'is-active' : '' ?>"
                onclick="pilihTabStatusKmb(this, '')">
                Semua
            </button>
            <button type="button"
                class="rp-inv-tab <?= strtolower($filterStatus) === 'jatuh_tempo' ? 'is-active' : '' ?>"
                onclick="pilihTabStatusKmb(this, 'jatuh_tempo')">
                Jatuh tempo
            </button>
            <button type="button"
                class="rp-inv-tab <?= strtolower($filterStatus) === 'terlambat' ? 'is-active' : '' ?>"
                onclick="pilihTabStatusKmb(this, 'terlambat')">
                Terlambat
            </button>
            <button type="button"
                class="rp-inv-tab <?= strtolower($filterStatus) === 'dikembalikan' ? 'is-active' : '' ?>"
                onclick="pilihTabStatusKmb(this, 'dikembalikan')">
                Dikembalikan
            </button>
        </div>

        <div class="rp-inv-search-filters">
            <div class="rp-inv-search-wrap">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8" />
                    <line x1="21" y1="21" x2="16.65" y2="16.65" />
                </svg>
                <label for="searchKembali" class="rp-sr-only">Cari ID transaksi, penyewa, atau resi</label>
                <input type="search" id="searchKembali" name="q" class="rp-inv-search-input"
                    value="<?= htmlspecialchars($filterQ, ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Cari ID, penyewa, atau resi">
            </div>

            <label for="filterStatusKembali" class="rp-sr-only">Semua status</label>
            <select id="filterStatusKembali" name="status" class="rp-inv-cat-select" onchange="this.form.submit()">
                <option value="" <?= $filterStatus === '' ? 'selected' : '' ?>>Semua status</option>
                <option value="terlambat" <?= strtolower($filterStatus) === 'terlambat' ? 'selected' : '' ?>>Terlambat</option>
                <option value="jatuh_tempo" <?= strtolower($filterStatus) === 'jatuh_tempo' ? 'selected' : '' ?>>Jatuh tempo</option>
                <option value="terjadwal" <?= strtolower($filterStatus) === 'terjadwal' ? 'selected' : '' ?>>Terjadwal</option>
                <option value="dikembalikan" <?= strtolower($filterStatus) === 'dikembalikan' ? 'selected' : '' ?>>Dikembalikan</option>
            </select>

            <?php if ($hasFilter): ?>
                <a href="<?= $baseUrl ?>/index.php?page=pengembalian" class="rp-inv-reset-link">Reset</a>
            <?php endif; ?>
        </div>
    </form>


    <div class="rp-table-wrap">
        <table class="rp-inv-table" id="tabelPengembalian">
            <thead>
                <tr>
                    <th>ID transaksi</th>
                    <th>Penyewa</th>
                    <th>Barang utama</th>
                    <th>Pengiriman</th>
                    <th>Tenggat</th>
                    <th>Kondisi kembali</th>
                    <th>Status</th>
                    <th class="rp-u-width-48px rp-u-text-align-right"></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($filteredQueue)): ?>
                    <tr>
                        <td colspan="8" class="rp-table-empty">
                            <p class="rp-u-font-weight-700 rp-u-margin-0-0-6px">Data antrean pengembalian tidak ditemukan.</p>
                            <p class="rp-u-font-size-13px rp-u-color-var-rp-muted rp-u-margin-0-0-14px">
                                <?= $hasFilter ? 'Tidak ada transaksi yang cocok dengan filter pencarian saat ini.' : 'Belum ada transaksi penyewaan aktif maupun selesai.' ?>
                            </p>
                            <?php if ($hasFilter): ?>
                                <a href="<?= $baseUrl ?>/index.php?page=pengembalian" class="rp-btn-outline">Tampilkan Semua Antrean</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($filteredQueue as $row): ?>
                        <?php
                        $idTrx          = (string)($row['id_penyewaan'] ?? '');
                        $namaPenyewa    = (string)($row['nama_penyewa'] ?? '-');
                        $rawBarang      = (string)($row['nama_barang'] ?? '-');
                        $barisBarang    = array_values(array_filter(array_map('trim', explode("\n", $rawBarang))));
                        $barangUtama    = preg_replace('/\s*\(\d+x\)$/', '', $barisBarang[0] ?? '-');
                        $sisaItem       = count($barisBarang) - 1;

                        $tglTenggatRaw  = (string)($row['tgl_rencana_kembali'] ?? '');
                        $tglTenggat     = $formatTanggalId($tglTenggatRaw);
                        $tglAktualRaw   = (string)($row['tgl_pengembalian_aktual'] ?? '');
                        $tglAktualLabel = $tglAktualRaw !== '' ? $formatTanggalId($tglAktualRaw) : 'Belum diterima';

                        $statusAntrean  = (string)($row['_status_antrean'] ?? 'Terjadwal');
                        $kondisiKembali = (string)($row['_kondisi_kembali'] ?? 'Belum diperiksa');
                        $catatanFull    = (string)($row['catatan_kondisi'] ?? 'Belum ada catatan pemeriksaan.');
                        $isSelesai      = (($row['status_penyewaan'] ?? '') === 'Selesai');

                        $metodeAmbil    = (string)($row['_metode_pengambilan'] ?? 'Ambil Sendiri');
                        $isDikirim      = $metodeAmbil === 'Dikirim';
                        $statusKirim    = (string)($row['_status_pengiriman'] ?? '');
                        $kurir          = (string)($row['_kurir'] ?? '');
                        $noResi         = (string)($row['_no_resi'] ?? '');
                        $namaPenerima   = (string)($row['nama_penerima'] ?? '');
                        $telpPenerima   = (string)($row['no_telp_penerima'] ?? '');
                        $alamatKirim    = (string)($row['alamat_pengiriman'] ?? '');
                        $catatanKirim   = (string)($row['catatan_pengiriman'] ?? '');
                        $tglKirim       = $formatTanggalId((string)($row['tgl_kirim'] ?? ''));
                        $tglDiterima    = $formatTanggalId((string)($row['tgl_diterima'] ?? ''));
                        ?>
                        <tr>
                            <td class="rp-inv-td-code">
                                <?= htmlspecialchars($idTrx, ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                                <strong class="rp-u-color-var-rp-text">
                                    <?= htmlspecialchars($namaPenyewa, ENT_QUOTES, 'UTF-8') ?>
                                </strong>
                            </td>
                            <td>
                                <span><?= htmlspecialchars((string)$barangUtama, ENT_QUOTES, 'UTF-8') ?></span>
                                <?php if ($sisaItem > 0): ?>
                                    <span class="rp-u-display-block rp-u-font-size-11-5px rp-u-color-var-rp-muted">
                                        +<?= $sisaItem ?> barang lainnya
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($isDikirim): ?>
                                    <div class="rp-u-display-flex rp-u-flex-direction-column rp-u-align-items-flex-start rp-u-gap-3px">
                                        <span class="rp-badge <?= $badgePengiriman($statusKirim) ?>">
                                            Dikirim &bull; <?= htmlspecialchars($statusKirim, ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                        <?php if ($kurir !== '' || $noResi !== ''): ?>
                                            <span class="rp-u-font-size-11-5px rp-u-color-var-rp-muted">
                                                <?= htmlspecialchars(trim($kurir . ($noResi !== '' ? ' / ' . $noResi : '')), ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <span class="rp-badge rp-badge-muted">Ambil Sendiri</span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($tglTenggat, ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?php if ($kondisiKembali === 'Belum diperiksa'): ?>
                                    <span class="rp-u-color-var-rp-muted">Belum diperiksa</span>
                                <?php elseif (stripos($kondisiKembali, 'Rusak') !== false || strcasecmp($kondisiKembali, 'Hilang') === 0): ?>
                                    <span class="rp-u-color-9e1b1e rp-u-font-weight-600"><?= htmlspecialchars($kondisiKembali, ENT_QUOTES, 'UTF-8') ?></span>
                                <?php else: ?>
                                    <span><?= htmlspecialchars($kondisiKembali, ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($statusAntrean === 'Terlambat'): ?>
                                    <span class="rp-badge rp-badge-danger">Terlambat</span>
                                <?php elseif ($statusAntrean === 'Jatuh tempo'): ?>
                                    <span class="rp-badge rp-badge-pending">Jatuh tempo</span>
                                <?php elseif ($statusAntrean === 'Dikembalikan'): ?>
                                    <span class="rp-badge rp-badge-success">Dikembalikan</span>
                                <?php else: ?>
                                    <span class="rp-badge rp-badge-muted">Terjadwal</span>
                                <?php endif; ?>
                            </td>
                            <td class="rp-inv-act-cell">
                                <button type="button" class="rp-inv-dots-btn" aria-label="Menu aksi pengembalian" onclick="toggleKmbActionMenu(this)">
                                    &bull;&bull;&bull;
                                </button>

                                <div class="rp-inv-dropdown rp-u-min-width-190px">
                                    <?php if (!$isSelesai): ?>
                                        <button type="button" class="rp-inv-drop-btn is-success"
                                            onclick="bukaModalCatatPengembalian('<?= htmlspecialchars($idTrx, ENT_QUOTES, 'UTF-8') ?>')">
                                            Catat Pengembalian
                                        </button>
                                    <?php endif; ?>

                                    <button type="button" class="rp-inv-drop-btn"
                                        data-id="<?= htmlspecialchars($idTrx, ENT_QUOTES, 'UTF-8') ?>"
                                        data-penyewa="<?= htmlspecialchars($namaPenyewa, ENT_QUOTES, 'UTF-8') ?>"
                                        data-barang="<?= htmlspecialchars($rawBarang, ENT_QUOTES, 'UTF-8') ?>"
                                        data-tenggat="<?= htmlspecialchars($tglTenggat, ENT_QUOTES, 'UTF-8') ?>"
                                        data-aktual="<?= htmlspecialchars($tglAktualLabel, ENT_QUOTES, 'UTF-8') ?>"
                                        data-kondisi="<?= htmlspecialchars($kondisiKembali, ENT_QUOTES, 'UTF-8') ?>"
                                        data-catatan="<?= htmlspecialchars($catatanFull, ENT_QUOTES, 'UTF-8') ?>"
                                        data-metodeambil="<?= htmlspecialchars($metodeAmbil, ENT_QUOTES, 'UTF-8') ?>"
                                        data-statuskirim="<?= htmlspecialchars($statusKirim, ENT_QUOTES, 'UTF-8') ?>"
                                        data-penerima="<?= htmlspecialchars($namaPenerima, ENT_QUOTES, 'UTF-8') ?>"
                                        data-telppenerima="<?= htmlspecialchars($telpPenerima, ENT_QUOTES, 'UTF-8') ?>"
                                        data-alamat="<?= htmlspecialchars($alamatKirim, ENT_QUOTES, 'UTF-8') ?>"
                                        data-kurir="<?= htmlspecialchars($kurir, ENT_QUOTES, 'UTF-8') ?>"
                                        data-resi="<?= htmlspecialchars($noResi, ENT_QUOTES, 'UTF-8') ?>"
                                        data-tglkirim="<?= htmlspecialchars($tglKirim, ENT_QUOTES, 'UTF-8') ?>"
                                        data-tglditerima="<?= htmlspecialchars($tglDiterima, ENT_QUOTES, 'UTF-8') ?>"
                                        data-catatankirim="<?= htmlspecialchars($catatanKirim, ENT_QUOTES, 'UTF-8') ?>"
                                        onclick="bukaModalDetailPengembalian(this)">
                                        Detail Pemeriksaan
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>


    <div class="rp-inv-panel-foot">
        <span>Menampilkan <?= $jumlahTampil > 0 ? '1–' . $jumlahTampil : '0' ?> dari <?= $jumlahTampil ?> hasil</span>
        <div class="rp-inv-pagination">
            <span class="rp-inv-page-num">&lsaquo;</span>
            <span class="rp-inv-page-num is-active">1</span>
            <span class="rp-inv-page-num">&rsaquo;</span>
        </div>
    </div>
</section>


<div class="rp-modal-backdrop" id="modalCatatPengembalian" aria-hidden="true">
    <div class="rp-modal-card rp-u-max-width-520px" role="dialog" aria-modal="true" aria-labelledby="judulModalCatatKmb">
        <div class="rp-modal-head">
            <div>
                <h3 id="judulModalCatatKmb">Catat pengembalian barang</h3>
                <p>Periksa kondisi fisik barang dan hitung otomatis denda keterlambatan jika ada.</p>
            </div>
            <button type="button" class="rp-modal-close" onclick="tutupSemuaModalKmb()" aria-label="Tutup">&times;</button>
        </div>

        <form action="<?= $baseUrl ?>/index.php?action=pengembalian-store" method="post" class="rp-modal-form" id="formPengembalian">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

            <div class="rp-modal-field">
                <label for="id_penyewaan">Pilih penyewaan aktif *</label>
                <select id="id_penyewaan" name="id_penyewaan" class="rp-input" required onchange="hitungPreviewKeterlambatan(); renderRincianKondisiBarang();">
                    <option value="" data-tenggat="">-- Pilih Penyewaan Aktif --</option>
                    <?php foreach ($activeLoans as $item): ?>
                        <?php
                        $itemAmbil   = (string)($item['metode_pengambilan'] ?? 'Ambil Sendiri');
                        $itemStKirim = (string)($item['status_pengiriman'] ?? ($itemAmbil === 'Dikirim' ? 'Menunggu' : ''));
                        $itemStSewa  = (string)($item['status_penyewaan'] ?? '');
                        $itemKurir   = (string)($item['kurir'] ?? '');
                        $itemResi    = (string)($item['no_resi'] ?? '');
                        $labelAmbil  = $itemAmbil === 'Dikirim' ? "Dikirim • {$itemStKirim}" : 'Ambil Sendiri';
                        ?>
                        <option value="<?= htmlspecialchars((string)$item['id_penyewaan'], ENT_QUOTES, 'UTF-8') ?>"
                            data-tenggat="<?= htmlspecialchars((string)$item['tgl_rencana_kembali'], ENT_QUOTES, 'UTF-8') ?>"
                            data-pengambilan="<?= htmlspecialchars($itemAmbil, ENT_QUOTES, 'UTF-8') ?>"
                            data-statuskirim="<?= htmlspecialchars($itemStKirim, ENT_QUOTES, 'UTF-8') ?>"
                            data-statussewa="<?= htmlspecialchars($itemStSewa, ENT_QUOTES, 'UTF-8') ?>"
                            data-kurir="<?= htmlspecialchars($itemKurir, ENT_QUOTES, 'UTF-8') ?>"
                            data-resi="<?= htmlspecialchars($itemResi, ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($item['id_penyewaan'] . ' - ' . $item['nama_penyewa'] . ' - ' . $item['nama_barang'] . ' [' . $labelAmbil . '] (Tenggat: ' . $item['tgl_rencana_kembali'] . ')', ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div id="previewPengirimanBox" class="rp-u-display-none rp-u-padding-10px-12px rp-u-border-radius-10px rp-u-font-size-12-5px rp-u-font-weight-600">
                -
            </div>

            <div class="rp-u-display-grid rp-u-grid-template-columns-1fr-1fr rp-u-gap-12px">
                <div class="rp-modal-field">
                    <label for="tgl_kembali">Tanggal kembali *</label>
                    <input type="date" id="tgl_kembali" name="tgl_kembali" class="rp-input"
                        value="<?= date('Y-m-d') ?>" required onchange="hitungPreviewKeterlambatan()">
                </div>

                <div class="rp-modal-field">
                    <label for="kondisi_barang">Kondisi barang *</label>
                    <select id="kondisi_barang" name="kondisi_barang" class="rp-input" required onchange="renderRincianKondisiBarang()">
                        <option value="Baik">Baik</option>
                        <option value="Rusak Ringan">Rusak Ringan</option>
                        <option value="Rusak Berat">Rusak Berat</option>
                        <option value="Hilang">Hilang</option>
                    </select>
                </div>
            </div>

            <div id="previewTelatBox" class="rp-u-display-none rp-u-padding-10px-12px rp-u-border-radius-10px rp-u-background-fef2f2 rp-u-border-1px-solid-fecaca rp-u-color-991b1b rp-u-font-size-12-5px rp-u-font-weight-600">
                -
            </div>

            <div id="rincianKondisiBox" class="rp-u-display-none rp-u-padding-12px rp-u-border-radius-10px rp-u-background-f8f6f2 rp-u-border-1px-solid-var-rp-border">
                <div id="rincianKondisiJudul" class="rp-u-font-size-12-5px rp-u-font-weight-700 rp-u-margin-bottom-4px">
                    Jumlah unit bermasalah per barang
                </div>
                <p class="rp-u-font-size-11-5px rp-u-color-var-rp-muted rp-u-margin-0-0-10px">
                    Isi hanya unit yang rusak atau hilang. Sisa unit otomatis kembali ke stok tersedia.
                </p>
                <div id="rincianKondisiList" class="rp-u-display-flex rp-u-flex-direction-column rp-u-gap-8px"></div>
            </div>

            <div class="rp-modal-field">
                <label for="catatan_kondisi">Catatan pemeriksaan *</label>
                <textarea id="catatan_kondisi" name="catatan_kondisi" class="rp-input" rows="2"
                    placeholder="Barang dikembalikan dalam kondisi baik." required>Barang dikembalikan dalam kondisi baik.</textarea>
            </div>

            <div class="rp-u-display-grid rp-u-grid-template-columns-1fr-1fr rp-u-gap-12px">
                <div class="rp-modal-field">
                    <label for="jml_biaya">Denda kerusakan / tambahan (Rp)</label>
                    <input type="number" id="jml_biaya" name="jml_biaya" class="rp-input" min="0" step="1000" value="0">
                </div>
                <div class="rp-modal-field">
                    <label for="alasan">Alasan denda (opsional)</label>
                    <input type="text" id="alasan" name="alasan" class="rp-input" placeholder="Keterlambatan / kerusakan">
                </div>
            </div>

            <div class="rp-modal-actions">
                <button type="button" class="rp-btn-outline" onclick="tutupSemuaModalKmb()">Batal</button>
                <button type="submit" class="rp-btn-primary rp-btn-pill-crimson">Simpan pengembalian</button>
            </div>
        </form>
    </div>
</div>


<div class="rp-modal-backdrop" id="modalDetailPengembalian" aria-hidden="true">
    <div class="rp-modal-card" role="dialog" aria-modal="true" aria-labelledby="judulModalDetailKmb">
        <div class="rp-modal-head">
            <div>
                <h3 id="judulModalDetailKmb">Rincian pengembalian</h3>
                <p id="detailKmbSub">-</p>
            </div>
            <button type="button" class="rp-modal-close" onclick="tutupSemuaModalKmb()" aria-label="Tutup">&times;</button>
        </div>

        <div class="rp-modal-form rp-u-font-size-13-5px">
            <div>
                <span class="rp-u-display-block rp-u-font-size-12px rp-u-color-var-rp-muted">Daftar barang disewa</span>
                <pre id="detailKmbBarang" class="rp-u-margin-4px-0-0 rp-u-font-family-inherit rp-u-white-space-pre-wrap rp-u-background-f8f6f2 rp-u-padding-10px-12px rp-u-border-radius-10px rp-u-border-1px-solid-var-rp-border">-</pre>
            </div>

            <div class="rp-u-display-grid rp-u-grid-template-columns-1fr-1fr rp-u-gap-12px">
                <div>
                    <span class="rp-u-display-block rp-u-font-size-12px rp-u-color-var-rp-muted">Tenggat pengembalian</span>
                    <strong id="detailKmbTenggat">-</strong>
                </div>
                <div>
                    <span class="rp-u-display-block rp-u-font-size-12px rp-u-color-var-rp-muted">Tanggal diterima</span>
                    <strong id="detailKmbAktual">-</strong>
                </div>
            </div>

            <div>
                <span class="rp-u-display-block rp-u-font-size-12px rp-u-color-var-rp-muted">Metode pengambilan</span>
                <strong id="detailKmbMetodeAmbil">-</strong>
            </div>

            <div id="detailKmbPengirimanWrap" class="rp-u-display-none rp-u-padding-top-12px rp-u-border-top-1px-solid-var-rp-border">
                <div class="rp-u-display-grid rp-u-grid-template-columns-1fr-1fr rp-u-gap-12px rp-u-margin-bottom-10px">
                    <div>
                        <span class="rp-u-display-block rp-u-font-size-12px rp-u-color-var-rp-muted">Status pengiriman</span>
                        <strong id="detailKmbStatusKirim">-</strong>
                    </div>
                    <div>
                        <span class="rp-u-display-block rp-u-font-size-12px rp-u-color-var-rp-muted">Kurir / No. resi</span>
                        <span id="detailKmbKurirResi">-</span>
                    </div>
                </div>

                <div class="rp-u-margin-bottom-10px">
                    <span class="rp-u-display-block rp-u-font-size-12px rp-u-color-var-rp-muted">Penerima</span>
                    <span id="detailKmbPenerima">-</span>
                </div>

                <div class="rp-u-margin-bottom-10px">
                    <span class="rp-u-display-block rp-u-font-size-12px rp-u-color-var-rp-muted">Alamat pengiriman</span>
                    <span id="detailKmbAlamat">-</span>
                </div>

                <div class="rp-u-display-grid rp-u-grid-template-columns-1fr-1fr rp-u-gap-12px rp-u-margin-bottom-10px">
                    <div>
                        <span class="rp-u-display-block rp-u-font-size-12px rp-u-color-var-rp-muted">Tanggal kirim</span>
                        <span id="detailKmbTglKirim">-</span>
                    </div>
                    <div>
                        <span class="rp-u-display-block rp-u-font-size-12px rp-u-color-var-rp-muted">Tanggal diterima penyewa</span>
                        <span id="detailKmbTglDiterima">-</span>
                    </div>
                </div>

                <div>
                    <span class="rp-u-display-block rp-u-font-size-12px rp-u-color-var-rp-muted">Catatan pengiriman</span>
                    <span id="detailKmbCatatanKirim">-</span>
                </div>
            </div>

            <div class="rp-u-padding-top-12px rp-u-border-top-1px-solid-var-rp-border">
                <span class="rp-u-display-block rp-u-font-size-12px rp-u-color-var-rp-muted">Hasil pemeriksaan kondisi</span>
                <strong id="detailKmbKondisi">-</strong>
                <p id="detailKmbCatatan" class="rp-u-margin-4px-0-0 rp-u-color-var-rp-muted rp-u-font-size-13px">-</p>
            </div>

            <div class="rp-modal-actions">
                <button type="button" class="rp-btn-primary rp-btn-pill-crimson" onclick="tutupSemuaModalKmb()">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
    window.DETAIL_ITEMS_SEWA = <?= json_encode((object)$detailItemsByLoan, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
</script>
<script src="<?= $baseUrl ?>/assets/js/pengembalian.js" defer></script>

<?php require __DIR__ . '/../layouts/admin_footer.php'; ?>