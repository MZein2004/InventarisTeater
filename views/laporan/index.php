<?php
$pageTitle  = 'Laporan - Ruang Peran';
$activeMenu = 'laporan';
$laporan    = $laporan ?? [];

$periodeYm           = (string)($laporan['periode_ym'] ?? date('Y-m'));
$periodeLabel        = (string)($laporan['periode_label'] ?? date('F Y'));
$daftarPeriode       = $laporan['daftar_periode'] ?? [];
$penyewaanBaru       = (int)($laporan['penyewaan_baru'] ?? 0);
$pengembalianSelesai = (int)($laporan['pengembalian_selesai'] ?? 0);
$dendaTertagih       = (float)($laporan['denda_tertagih'] ?? 0);
$totalUnit           = (int)($laporan['total_unit'] ?? 0);
$unitTersedia        = (int)($laporan['unit_tersedia'] ?? 0);
$persenTersedia      = (float)($laporan['persen_tersedia'] ?? 0);
$trenBulanan         = $laporan['tren_bulanan'] ?? [];
$rekapKategori       = $laporan['rekap_kategori'] ?? [];

$filterKategori = trim((string)($_GET['kategori'] ?? ''));

// Hitung nilai maksimum untuk skala proporsional grafik batang horizontal
$maxTren = 1;
foreach ($trenBulanan as $tb) {
    $maxTren = max($maxTren, (int)($tb['penyewaan'] ?? 0), (int)($tb['pengembalian'] ?? 0));
}

$filteredRekap = array_values(array_filter($rekapKategori, function (array $row) use ($filterKategori): bool {
    if ($filterKategori !== '' && (string)($row['id_kategori'] ?? '') !== $filterKategori) {
        return false;
    }
    return true;
}));

$jumlahTampil = count($filteredRekap);

require __DIR__ . '/../layouts/admin_header.php';
?>

<!-- Header Konten Laporan -->
<div class="rp-inv-page-head">
    <div>
        <div class="rp-inv-eyebrow">ADMINISTRASI</div>
        <h1 class="rp-inv-heading">Laporan</h1>
        <p class="rp-inv-sub">Tinjau kinerja penyewaan dan rekap transaksi per periode.</p>
    </div>

    <div class="rp-lap-header-actions">
        <form method="get" action="<?= $baseUrl ?>/index.php" class="rp-lap-period-pill">
            <input type="hidden" name="page" value="laporan">
            <?php if ($filterKategori !== ''): ?>
                <input type="hidden" name="kategori" value="<?= htmlspecialchars($filterKategori, ENT_QUOTES, 'UTF-8') ?>">
            <?php endif; ?>

            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                <rect x="3" y="4" width="18" height="18" rx="2" />
                <line x1="16" y1="2" x2="16" y2="6" />
                <line x1="8" y1="2" x2="8" y2="6" />
                <line x1="3" y1="10" x2="21" y2="10" />
            </svg>

            <label for="pilihPeriodeLaporan" class="rp-sr-only">Pilih periode laporan</label>
            <select id="pilihPeriodeLaporan" name="periode" onchange="this.form.submit()">
                <?php foreach ($daftarPeriode as $p): ?>
                    <option value="<?= htmlspecialchars((string)$p['ym'], ENT_QUOTES, 'UTF-8') ?>"
                        <?= $p['ym'] === $periodeYm ? 'selected' : '' ?>>
                        <?= htmlspecialchars((string)$p['label'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>

        <button type="button" class="rp-btn-primary rp-btn-pill-crimson" style="display:inline-flex; align-items:center; gap:8px;" onclick="unduhLaporanCSV()">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                <polyline points="7 10 12 15 17 10" />
                <line x1="12" y1="15" x2="12" y2="3" />
            </svg>
            Unduh laporan
        </button>
    </div>
</div>

<!-- 4 Kartu Ringkasan Kinerja -->
<section class="rp-sewa-stats-4" aria-label="Ringkasan Kinerja Penyewaan">
    <article class="rp-inv-stat-card is-featured">
        <div class="rp-inv-stat-top">
            <span>Penyewaan baru</span>
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <path d="M18 20V10M12 20V4M6 20v-6" />
            </svg>
        </div>
        <strong class="rp-inv-stat-num"><?= number_format($penyewaanBaru, 0, ',', '.') ?></strong>
        <span class="rp-inv-stat-hint"><?= htmlspecialchars($periodeLabel, ENT_QUOTES, 'UTF-8') ?></span>
    </article>

    <article class="rp-inv-stat-card">
        <div class="rp-inv-stat-top">
            <span>Pengembalian selesai</span>
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                <polyline points="20 6 9 17 4 12" />
            </svg>
        </div>
        <strong class="rp-inv-stat-num"><?= number_format($pengembalianSelesai, 0, ',', '.') ?></strong>
        <span class="rp-inv-stat-hint"><?= htmlspecialchars($periodeLabel, ENT_QUOTES, 'UTF-8') ?></span>
    </article>

    <article class="rp-inv-stat-card">
        <div class="rp-inv-stat-top">
            <span>Denda tertagih</span>
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <path d="M18 20V10M12 20V4M6 20v-6" />
            </svg>
        </div>
        <strong class="rp-inv-stat-num">Rp<?= number_format($dendaTertagih, 0, ',', '.') ?></strong>
        <span class="rp-inv-stat-hint"><?= htmlspecialchars($periodeLabel, ENT_QUOTES, 'UTF-8') ?></span>
    </article>

    <article class="rp-inv-stat-card">
        <div class="rp-inv-stat-top">
            <span>Tingkat ketersediaan</span>
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <circle cx="12" cy="12" r="9" />
                <polyline points="12 7 12 12 15 14" />
            </svg>
        </div>
        <strong class="rp-inv-stat-num"><?= number_format($persenTersedia, 1, ',', '.') ?>%</strong>
        <span class="rp-inv-stat-hint"><?= number_format($unitTersedia, 0, ',', '.') ?> dari <?= number_format($totalUnit, 0, ',', '.') ?> unit</span>
    </article>
</section>

<!-- Panel Grafik: Tren Penyewaan 4 Bulan Terakhir -->
<section class="rp-inv-panel" style="margin-bottom:22px;">
    <div class="rp-inv-panel-head">
        <div>
            <h2 class="rp-inv-panel-title">Tren penyewaan</h2>
            <p class="rp-inv-panel-sub">Jumlah transaksi selama empat bulan terakhir</p>
        </div>

        <div class="rp-lap-legend" aria-label="Legenda Grafik">
            <span class="rp-lap-legend-item">
                <i class="rp-lap-dot is-primary"></i>
                Penyewaan baru
            </span>
            <span class="rp-lap-legend-item">
                <i class="rp-lap-dot is-secondary"></i>
                Pengembalian selesai
            </span>
        </div>
    </div>

    <div class="rp-lap-chart-list">
        <?php if (empty($trenBulanan)): ?>
            <div class="rp-lap-empty-chart">
                Belum ada data tren transaksi untuk periode yang dipilih.
            </div>
        <?php else: ?>
            <?php foreach ($trenBulanan as $tb): ?>
                <?php
                $valSewa   = (int)($tb['penyewaan'] ?? 0);
                $valKmb    = (int)($tb['pengembalian'] ?? 0);
                $pctSewa   = $valSewa > 0 ? max(2, round(($valSewa / $maxTren) * 100, 1)) : 0;
                $pctKmb    = $valKmb > 0 ? max(2, round(($valKmb / $maxTren) * 100, 1)) : 0;
                $isCurrent = !empty($tb['is_selected']);
                ?>
                <div class="rp-lap-chart-row">
                    <span class="rp-lap-chart-month <?= $isCurrent ? 'is-current' : '' ?>">
                        <?= htmlspecialchars((string)$tb['bulan'], ENT_QUOTES, 'UTF-8') ?>
                    </span>

                    <div class="rp-lap-chart-bars">
                        <div class="rp-lap-bar-line">
                            <div class="rp-lap-bar-track">
                                <div class="rp-lap-bar-fill is-primary" style="width: <?= $pctSewa ?>%;"></div>
                            </div>
                            <span class="rp-lap-bar-val"><?= $valSewa ?></span>
                        </div>

                        <div class="rp-lap-bar-line">
                            <div class="rp-lap-bar-track">
                                <div class="rp-lap-bar-fill is-secondary" style="width: <?= $pctKmb ?>%;"></div>
                            </div>
                            <span class="rp-lap-bar-val is-muted"><?= $valKmb ?></span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<!-- Panel Tabel: Rekap Per Kategori -->
<section class="rp-inv-panel">
    <div class="rp-inv-panel-head" style="margin-bottom:14px;">
        <div>
            <h2 class="rp-inv-panel-title">Rekap per kategori</h2>
            <p class="rp-inv-panel-sub">Ringkasan transaksi berdasarkan kategori barang utama.</p>
        </div>
    </div>

    <div class="rp-inv-toolbar">
        <span class="rp-lap-period-badge">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="4" width="18" height="18" rx="2" />
                <line x1="16" y1="2" x2="16" y2="6" />
                <line x1="8" y1="2" x2="8" y2="6" />
                <line x1="3" y1="10" x2="21" y2="10" />
            </svg>
            <?= htmlspecialchars($periodeLabel, ENT_QUOTES, 'UTF-8') ?>
        </span>

        <form method="get" action="<?= $baseUrl ?>/index.php" class="rp-inv-search-filters">
            <input type="hidden" name="page" value="laporan">
            <input type="hidden" name="periode" value="<?= htmlspecialchars($periodeYm, ENT_QUOTES, 'UTF-8') ?>">

            <label for="filterKatLaporan" class="rp-sr-only">Semua kategori</label>
            <select id="filterKatLaporan" name="kategori" class="rp-inv-cat-select" onchange="this.form.submit()">
                <option value="" <?= $filterKategori === '' ? 'selected' : '' ?>>Semua kategori</option>
                <?php foreach ($rekapKategori as $kat): ?>
                    <option value="<?= htmlspecialchars((string)$kat['id_kategori'], ENT_QUOTES, 'UTF-8') ?>"
                        <?= $filterKategori === (string)$kat['id_kategori'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars((string)$kat['nama_kategori'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <div class="rp-table-wrap">
        <table class="rp-inv-table" id="tabelLaporanKategori">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Kategori</th>
                    <th>Penyewaan baru</th>
                    <th>Pengembalian</th>
                    <th>Denda dibayar</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($filteredRekap)): ?>
                    <tr>
                        <td colspan="6" class="rp-table-empty">
                            <p style="font-weight:700; margin:0 0 6px;">Belum ada data kategori.</p>
                            <p style="font-size:13px; color:var(--rp-muted); margin:0;">
                                Tambahkan kategori barang inventaris terlebih dahulu untuk melihat rekapitulasi.
                            </p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($filteredRekap as $row): ?>
                        <?php
                        $kodeKat   = (string)($row['id_kategori'] ?? '-');
                        $namaKat   = (string)($row['nama_kategori'] ?? '-');
                        $jmlSewa   = (int)($row['penyewaan_baru'] ?? 0);
                        $jmlKmb    = (int)($row['pengembalian'] ?? 0);
                        $dendaBayar = (float)($row['denda_dibayar'] ?? 0);
                        $statusRec = (string)($row['status'] ?? 'Tercatat');
                        ?>
                        <tr>
                            <td class="rp-inv-td-code">
                                <?= htmlspecialchars($kodeKat, ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                                <strong style="color:var(--rp-text);">
                                    <?= htmlspecialchars($namaKat, ENT_QUOTES, 'UTF-8') ?>
                                </strong>
                            </td>
                            <td><?= number_format($jmlSewa, 0, ',', '.') ?></td>
                            <td><?= number_format($jmlKmb, 0, ',', '.') ?></td>
                            <td>Rp<?= number_format($dendaBayar, 0, ',', '.') ?></td>
                            <td>
                                <?php if ($statusRec === 'Tercatat'): ?>
                                    <span class="rp-badge rp-badge-success">Tercatat</span>
                                <?php else: ?>
                                    <span class="rp-badge rp-badge-muted">Belum ada</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="rp-inv-panel-foot">
        <span>Menampilkan <?= $jumlahTampil > 0 ? '1–' . $jumlahTampil : '0' ?> dari <?= $jumlahTampil ?> hasil</span>
    </div>
</section>

<script>
    function unduhLaporanCSV() {
        const periode = <?= json_encode($periodeLabel) ?>;
        const periodeYm = <?= json_encode($periodeYm) ?>;
        const lines = [
            ['"LAPORAN OPERASIONAL RUANG PERAN"'],
            ['"Periode"', '"' + periode + '"'],
            [],
            ['"RINGKASAN KINERJA"', '"NILAI"'],
            ['"Penyewaan baru"', '"<?= $penyewaanBaru ?>"'],
            ['"Pengembalian selesai"', '"<?= $pengembalianSelesai ?>"'],
            ['"Denda tertagih"', '"Rp<?= number_format($dendaTertagih, 0, ',', '.') ?>"'],
            ['"Tingkat ketersediaan"', '"<?= number_format($persenTersedia, 1, ',', '.') ?>% (<?= $unitTersedia ?> dari <?= $totalUnit ?> unit)"'],
            [],
            ['"REKAP PER KATEGORI"']
        ];

        const rows = document.querySelectorAll('#tabelLaporanKategori tr');
        rows.forEach(row => {
            const cols = Array.from(row.querySelectorAll('th, td')).map(col =>
                '"' + col.innerText.trim().replace(/\s+/g, ' ').replace(/"/g, '""') + '"'
            );
            if (cols.length) lines.push(cols);
        });

        const csvContent = lines.map(r => r.join(',')).join('\n');
        const blob = new Blob([csvContent], {
            type: 'text/csv;charset=utf-8;'
        });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = 'laporan-ruang-peran-' + periodeYm + '.csv';
        link.click();
    }
</script>

<?php require __DIR__ . '/../layouts/admin_footer.php'; ?>