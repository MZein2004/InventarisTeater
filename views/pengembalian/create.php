<?php
$pageTitle   = 'Pengembalian - Ruang Peran';
$activeMenu  = 'pengembalian';
$activeLoans = $activeLoans ?? [];
$returnQueue = $returnQueue ?? [];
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

$statSelesaiBulanIni = 0;
$statJatuhTempoHari  = 0;
$statTerlambat       = 0;
$statJatuhTempo7Hari = 0;

$enrichedQueue = [];

foreach ($returnQueue as $row) {
    $stSewa     = (string)($row['status_penyewaan'] ?? '');
    $tenggat    = (string)($row['tgl_rencana_kembali'] ?? '');
    $tglAktual  = (string)($row['tgl_pengembalian_aktual'] ?? '');
    $catatanRaw = trim((string)($row['catatan_kondisi'] ?? ''));

    // Tentukan status antrean pengembalian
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

    // Ekstrak label kondisi dari format "[Kondisi] Catatan..."
    $kondisiKembali = 'Belum diperiksa';
    if ($stSewa === 'Selesai') {
        if (preg_match('/^\[([^\]]+)\]/', $catatanRaw, $m)) {
            $kondisiKembali = trim($m[1]);
        } else {
            $kondisiKembali = 'Baik';
        }
    }

    $row['_status_antrean']  = $statusAntrean;
    $row['_kondisi_kembali'] = $kondisiKembali;
    $enrichedQueue[]         = $row;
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
        if (!$cocokId && !$cocokNama && !$cocokBarang) {
            return false;
        }
    }

    return true;
}));

$jumlahTampil = count($filteredQueue);

require __DIR__ . '/../layouts/admin_header.php';
?>

<!-- Header Konten Pengembalian -->
<div class="rp-inv-page-head">
    <div>
        <div class="rp-inv-eyebrow">OPERASIONAL TEATER</div>
        <h1 class="rp-inv-heading">Pengembalian</h1>
        <p class="rp-inv-sub">Catat penerimaan barang dan periksa kondisinya saat kembali.</p>
    </div>

    <button type="button" class="rp-btn-primary rp-btn-pill-crimson" style="display:inline-flex; align-items:center; gap:8px;" onclick="bukaModalCatatPengembalian('')">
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

<!-- 4 Kartu Ringkasan Sesuai Desain -->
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

<!-- Panel Utama Antrean Pengembalian -->
<section class="rp-inv-panel">
    <div class="rp-inv-panel-head">
        <div>
            <h2 class="rp-inv-panel-title">Antrean pengembalian</h2>
            <p class="rp-inv-panel-sub">Pantau tenggat dan hasil pemeriksaan kondisi barang.</p>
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

    <!-- Toolbar Tab Status, Pencarian & Filter Status -->
    <form method="get" action="<?= $baseUrl ?>/index.php" class="rp-inv-toolbar">
        <input type="hidden" name="page" value="pengembalian">

        <div class="rp-inv-status-tabs" role="tablist">
            <button type="submit" name="status" value=""
                class="rp-inv-tab <?= $filterStatus === '' ? 'is-active' : '' ?>">
                Semua
            </button>
            <button type="submit" name="status" value="jatuh_tempo"
                class="rp-inv-tab <?= strtolower($filterStatus) === 'jatuh_tempo' ? 'is-active' : '' ?>">
                Jatuh tempo
            </button>
            <button type="submit" name="status" value="terlambat"
                class="rp-inv-tab <?= strtolower($filterStatus) === 'terlambat' ? 'is-active' : '' ?>">
                Terlambat
            </button>
            <button type="submit" name="status" value="dikembalikan"
                class="rp-inv-tab <?= strtolower($filterStatus) === 'dikembalikan' ? 'is-active' : '' ?>">
                Dikembalikan
            </button>
        </div>

        <div class="rp-inv-search-filters">
            <div class="rp-inv-search-wrap">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8" />
                    <line x1="21" y1="21" x2="16.65" y2="16.65" />
                </svg>
                <label for="searchKembali" class="rp-sr-only">Cari ID transaksi atau penyewa</label>
                <input type="search" id="searchKembali" name="q" class="rp-inv-search-input"
                    value="<?= htmlspecialchars($filterQ, ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Cari ID transaksi atau penyewa">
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

    <!-- Tabel Antrean Pengembalian -->
    <div class="rp-table-wrap">
        <table class="rp-inv-table" id="tabelPengembalian">
            <thead>
                <tr>
                    <th>ID transaksi</th>
                    <th>Penyewa</th>
                    <th>Barang utama</th>
                    <th>Tenggat</th>
                    <th>Kondisi kembali</th>
                    <th>Status</th>
                    <th style="width:48px; text-align:right;"></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($filteredQueue)): ?>
                    <tr>
                        <td colspan="7" class="rp-table-empty">
                            <p style="font-weight:700; margin:0 0 6px;">Data antrean pengembalian tidak ditemukan.</p>
                            <p style="font-size:13px; color:var(--rp-muted); margin:0 0 14px;">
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
                        ?>
                        <tr>
                            <td class="rp-inv-td-code">
                                <?= htmlspecialchars($idTrx, ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                                <strong style="color:var(--rp-text);">
                                    <?= htmlspecialchars($namaPenyewa, ENT_QUOTES, 'UTF-8') ?>
                                </strong>
                            </td>
                            <td>
                                <span><?= htmlspecialchars((string)$barangUtama, ENT_QUOTES, 'UTF-8') ?></span>
                                <?php if ($sisaItem > 0): ?>
                                    <span style="display:block; font-size:11.5px; color:var(--rp-muted);">
                                        +<?= $sisaItem ?> barang lainnya
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($tglTenggat, ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?php if ($kondisiKembali === 'Belum diperiksa'): ?>
                                    <span style="color:var(--rp-muted);">Belum diperiksa</span>
                                <?php elseif (stripos($kondisiKembali, 'Rusak') !== false || strcasecmp($kondisiKembali, 'Hilang') === 0): ?>
                                    <span style="color:#9E1B1E; font-weight:600;"><?= htmlspecialchars($kondisiKembali, ENT_QUOTES, 'UTF-8') ?></span>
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

                                <div class="rp-inv-dropdown" style="min-width:190px;">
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

    <!-- Footer Tabel -->
    <div class="rp-inv-panel-foot">
        <span>Menampilkan <?= $jumlahTampil > 0 ? '1–' . $jumlahTampil : '0' ?> dari <?= $jumlahTampil ?> hasil</span>
        <div class="rp-inv-pagination">
            <span class="rp-inv-page-num">&lsaquo;</span>
            <span class="rp-inv-page-num is-active">1</span>
            <span class="rp-inv-page-num">&rsaquo;</span>
        </div>
    </div>
</section>

<!-- MODAL CATAT PENGEMBALIAN BARANG -->
<div class="rp-modal-backdrop" id="modalCatatPengembalian" aria-hidden="true">
    <div class="rp-modal-card" style="max-width:520px;" role="dialog" aria-modal="true" aria-labelledby="judulModalCatatKmb">
        <div class="rp-modal-head">
            <div>
                <h3 id="judulModalCatatKmb">Catat pengembalian barang</h3>
                <p>Periksa kondisi fisik barang dan hitung otomatis denda keterlambatan jika ada.</p>
            </div>
            <button type="button" class="rp-modal-close" onclick="tutupSemuaModalKmb()" aria-label="Tutup">&times;</button>
        </div>

        <form action="<?= $baseUrl ?>/index.php?action=pengembalian-store" method="post" class="rp-modal-form" id="formPengembalian">
            <div class="rp-modal-field">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                <label for="id_penyewaan">Pilih penyewaan aktif *</label>
                <select id="id_penyewaan" name="id_penyewaan" class="rp-input" required onchange="hitungPreviewKeterlambatan()">
                    <option value="" data-tenggat="">-- Pilih Penyewaan Aktif --</option>
                    <?php foreach ($activeLoans as $item): ?>
                        <option value="<?= htmlspecialchars((string)$item['id_penyewaan'], ENT_QUOTES, 'UTF-8') ?>"
                            data-tenggat="<?= htmlspecialchars((string)$item['tgl_rencana_kembali'], ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($item['id_penyewaan'] . ' - ' . $item['nama_penyewa'] . ' - ' . $item['nama_barang'] . ' (Tenggat: ' . $item['tgl_rencana_kembali'] . ')', ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                <div class="rp-modal-field">
                    <label for="tgl_kembali">Tanggal kembali *</label>
                    <input type="date" id="tgl_kembali" name="tgl_kembali" class="rp-input"
                        value="<?= date('Y-m-d') ?>" required onchange="hitungPreviewKeterlambatan()">
                </div>

                <div class="rp-modal-field">
                    <label for="kondisi_barang">Kondisi barang *</label>
                    <select id="kondisi_barang" name="kondisi_barang" class="rp-input" required>
                        <option value="Baik">Baik</option>
                        <option value="Rusak Ringan">Rusak Ringan</option>
                        <option value="Rusak Berat">Rusak Berat</option>
                        <option value="Hilang">Hilang</option>
                    </select>
                </div>
            </div>

            <div id="previewTelatBox" style="display:none; padding:10px 12px; border-radius:10px; background:#FEF2F2; border:1px solid #FECACA; color:#991B1B; font-size:12.5px; font-weight:600;">
                -
            </div>

            <div class="rp-modal-field">
                <label for="catatan_kondisi">Catatan pemeriksaan *</label>
                <textarea id="catatan_kondisi" name="catatan_kondisi" class="rp-input" rows="2"
                    placeholder="Barang dikembalikan dalam kondisi baik." required>Barang dikembalikan dalam kondisi baik.</textarea>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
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

<!-- MODAL DETAIL PEMERIKSAAN PENGEMBALIAN -->
<div class="rp-modal-backdrop" id="modalDetailPengembalian" aria-hidden="true">
    <div class="rp-modal-card" role="dialog" aria-modal="true" aria-labelledby="judulModalDetailKmb">
        <div class="rp-modal-head">
            <div>
                <h3 id="judulModalDetailKmb">Rincian pengembalian</h3>
                <p id="detailKmbSub">-</p>
            </div>
            <button type="button" class="rp-modal-close" onclick="tutupSemuaModalKmb()" aria-label="Tutup">&times;</button>
        </div>

        <div class="rp-modal-form" style="font-size:13.5px;">
            <div>
                <span style="display:block; font-size:12px; color:var(--rp-muted);">Daftar barang disewa</span>
                <pre id="detailKmbBarang" style="margin:4px 0 0; font-family:inherit; white-space:pre-wrap; background:#F8F6F2; padding:10px 12px; border-radius:10px; border:1px solid var(--rp-border);">-</pre>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                <div>
                    <span style="display:block; font-size:12px; color:var(--rp-muted);">Tenggat pengembalian</span>
                    <strong id="detailKmbTenggat">-</strong>
                </div>
                <div>
                    <span style="display:block; font-size:12px; color:var(--rp-muted);">Tanggal diterima</span>
                    <strong id="detailKmbAktual">-</strong>
                </div>
            </div>

            <div>
                <span style="display:block; font-size:12px; color:var(--rp-muted);">Hasil pemeriksaan kondisi</span>
                <strong id="detailKmbKondisi">-</strong>
                <p id="detailKmbCatatan" style="margin:4px 0 0; color:var(--rp-muted); font-size:13px;">-</p>
            </div>

            <div class="rp-modal-actions">
                <button type="button" class="rp-btn-primary rp-btn-pill-crimson" onclick="tutupSemuaModalKmb()">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
    function toggleKmbActionMenu(btn) {
        const menu = btn.nextElementSibling;
        const isOpen = menu.classList.contains('is-open');
        document.querySelectorAll('.rp-inv-dropdown.is-open').forEach(el => el.classList.remove('is-open'));
        if (!isOpen) menu.classList.add('is-open');
    }

    function bukaModalCatatPengembalian(idPenyewaan) {
        tutupSemuaModalKmb();
        const select = document.getElementById('id_penyewaan');
        if (select) {
            select.value = idPenyewaan || '';
        }
        hitungPreviewKeterlambatan();
        const modal = document.getElementById('modalCatatPengembalian');
        if (modal) modal.classList.add('is-open');
    }

    function bukaModalDetailPengembalian(btn) {
        tutupSemuaModalKmb();
        document.getElementById('detailKmbSub').textContent = (btn.dataset.id || '') + ' • ' + (btn.dataset.penyewa || '');
        document.getElementById('detailKmbBarang').textContent = btn.dataset.barang || '-';
        document.getElementById('detailKmbTenggat').textContent = btn.dataset.tenggat || '-';
        document.getElementById('detailKmbAktual').textContent = btn.dataset.aktual || '-';
        document.getElementById('detailKmbKondisi').textContent = btn.dataset.kondisi || '-';
        document.getElementById('detailKmbCatatan').textContent = btn.dataset.catatan || '-';
        const modal = document.getElementById('modalDetailPengembalian');
        if (modal) modal.classList.add('is-open');
    }

    function tutupSemuaModalKmb() {
        document.querySelectorAll('.rp-inv-dropdown.is-open').forEach(el => el.classList.remove('is-open'));
        document.querySelectorAll('.rp-modal-backdrop.is-open').forEach(el => el.classList.remove('is-open'));
    }

    function hitungPreviewKeterlambatan() {
        const select = document.getElementById('id_penyewaan');
        const tglInput = document.getElementById('tgl_kembali');
        const box = document.getElementById('previewTelatBox');
        if (!select || !tglInput || !box) return;

        const opt = select.options[select.selectedIndex];
        const tenggat = opt ? (opt.dataset.tenggat || '') : '';
        const kembali = tglInput.value || '';

        const p1 = tenggat.split('-').map(Number);
        const p2 = kembali.split('-').map(Number);
        if (p1.length !== 3 || p2.length !== 3 || p1.some(Number.isNaN) || p2.some(Number.isNaN)) {
            box.style.display = 'none';
            return;
        }

        const utc1 = Date.UTC(p1[0], p1[1] - 1, p1[2]);
        const utc2 = Date.UTC(p2[0], p2[1] - 1, p2[2]);
        const diffDays = Math.round((utc2 - utc1) / 86400000);

        if (diffDays > 0) {
            const dendaTelat = diffDays * 10000;
            box.textContent = 'Terlambat ' + diffDays + ' hari dari tenggat (' + tenggat + '). Denda keterlambatan otomatis: Rp ' + dendaTelat.toLocaleString('id-ID') + '.';
            box.style.display = 'block';
        } else {
            box.style.display = 'none';
        }
    }

    document.addEventListener('click', function(e) {
        if (!e.target.closest('.rp-inv-act-cell')) {
            document.querySelectorAll('.rp-inv-dropdown.is-open').forEach(el => el.classList.remove('is-open'));
        }
        if (e.target.classList.contains('rp-modal-backdrop')) {
            tutupSemuaModalKmb();
        }
    });

    function eksporPengembalianCSV() {
        const rows = document.querySelectorAll('#tabelPengembalian tr');
        const csv = [];
        rows.forEach(row => {
            const cols = Array.from(row.querySelectorAll('th, td')).slice(0, 6).map(col =>
                '"' + col.innerText.trim().replace(/\s+/g, ' ').replace(/"/g, '""') + '"'
            );
            if (cols.length) csv.push(cols.join(','));
        });
        const blob = new Blob([csv.join('\n')], {
            type: 'text/csv;charset=utf-8;'
        });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = 'antrean-pengembalian-ruang-peran.csv';
        link.click();
    }
</script>

<?php require __DIR__ . '/../layouts/admin_footer.php'; ?>