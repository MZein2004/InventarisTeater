<?php
$pageTitle       = 'Ringkasan operasional';
$pageSubtitle    = 'Pusat kendali inventaris kostum, verifikasi penyewaan, pembayaran, dan pengembalian Ruang Peran.';
$activeMenu      = 'dashboard';
$stats           = $stats ?? ['total' => 0, 'jenis_barang' => 0, 'tersedia' => 0, 'disewa' => 0, 'perhatian' => 0];
$opsSummary      = $opsSummary ?? ['menunggu_persetujuan' => 0, 'menunggu_bayar' => 0, 'transaksi_aktif' => 0, 'pendapatan_lunas' => 0];
$actionQueue     = $actionQueue ?? [];
$recentRentals   = $recentRentals ?? [];
$monthlyTrend    = $monthlyTrend ?? [];
$categoryStats   = $categoryStats ?? [];
$activeRentals   = $activeRentals ?? [];
$inventoryAlerts = $inventoryAlerts ?? [];
$fineSummary     = $fineSummary ?? ['total_belum' => 0, 'total_lunas' => 0, 'kasus_aktif' => 0];

$maxBulanan = 1;
foreach ($monthlyTrend as $m) {
    if ((int)$m['jumlah'] > $maxBulanan) {
        $maxBulanan = (int)$m['jumlah'];
    }
}

$totalSemuaUnit = max(1, (int)$stats['total']);

require __DIR__ . '/../layouts/admin_header.php';
?>

<!-- 1. BANNER OPERASIONAL RUANG PERAN -->
<section class="rp-admin-banner" aria-label="Status Operasional Hari Ini">
    <div class="rp-admin-banner-copy">
        <span class="rp-admin-banner-eyebrow">OPERASIONAL INVENTARIS &amp; PEMENTASAN</span>
        <h2>Halo, <?= htmlspecialchars((string)($_SESSION['nama'] ?? 'Admin'), ENT_QUOTES, 'UTF-8') ?></h2>
        <p>
            Saat ini terdapat <strong><?= (int)$opsSummary['menunggu_persetujuan'] ?> permohonan sewa baru</strong>,
            <strong><?= (int)$opsSummary['menunggu_bayar'] ?> bukti pembayaran</strong> menunggu verifikasi, dan
            <strong><?= (int)$opsSummary['transaksi_aktif'] ?> transaksi aktif</strong> berjalan.
        </p>
        <div class="rp-admin-banner-actions">
            <a href="<?= $baseUrl ?>/index.php?page=penyewaan" class="rp-admin-banner-btn-primary">
                Verifikasi Penyewaan &rarr;
            </a>
            <a href="<?= $baseUrl ?>/index.php?page=pengembalian" class="rp-admin-banner-btn-ghost">
                Catat Pengembalian
            </a>
            <a href="<?= $baseUrl ?>/index.php?page=laporan" class="rp-admin-banner-btn-ghost">
                Laporan Inventaris
            </a>
        </div>
    </div>

    <div class="rp-admin-banner-revenue">
        <span>Total Pendapatan Sewa (Lunas)</span>
        <strong>Rp <?= number_format((float)$opsSummary['pendapatan_lunas'], 0, ',', '.') ?></strong>
        <small><?= (int)$stats['jenis_barang'] ?> koleksi terdaftar &bull; <?= (int)$stats['total'] ?> total unit fisik</small>
    </div>
</section>

<!-- 2. 5 KARTU METRIK UTAMA -->
<section class="rp-admin-kpi-grid-5" aria-label="Ringkasan Statistik">
    <article class="rp-admin-kpi-card">
        <div class="rp-admin-kpi-icon is-burgundy" aria-hidden="true">
            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                <path d="M21 8l-9-5-9 5v8l9 5 9-5V8z" />
                <path d="M3.3 7.3L12 12l8.7-4.7M12 22V12" />
            </svg>
        </div>
        <div class="rp-admin-kpi-info">
            <span class="rp-admin-kpi-label">Total Unit</span>
            <strong class="rp-admin-kpi-value"><?= (int)$stats['total'] ?></strong>
            <span class="rp-admin-kpi-hint"><?= (int)$stats['jenis_barang'] ?> item katalog</span>
        </div>
    </article>

    <article class="rp-admin-kpi-card">
        <div class="rp-admin-kpi-icon is-green" aria-hidden="true">
            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M20 6L9 17l-5-5" />
            </svg>
        </div>
        <div class="rp-admin-kpi-info">
            <span class="rp-admin-kpi-label">Siap Disewa</span>
            <strong class="rp-admin-kpi-value"><?= (int)$stats['tersedia'] ?></strong>
            <span class="rp-admin-kpi-hint">Unit tersedia di rak</span>
        </div>
    </article>

    <article class="rp-admin-kpi-card">
        <div class="rp-admin-kpi-icon is-amber" aria-hidden="true">
            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                <rect x="3" y="4" width="18" height="18" rx="2" />
                <path d="M16 2v4M8 2v4M3 10h18" />
            </svg>
        </div>
        <div class="rp-admin-kpi-info">
            <span class="rp-admin-kpi-label">Sedang Disewa</span>
            <strong class="rp-admin-kpi-value"><?= (int)$stats['disewa'] ?></strong>
            <span class="rp-admin-kpi-hint"><?= (int)$opsSummary['transaksi_aktif'] ?> transaksi aktif</span>
        </div>
    </article>

    <article class="rp-admin-kpi-card">
        <div class="rp-admin-kpi-icon is-blue" aria-hidden="true">
            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                <circle cx="12" cy="12" r="9" />
                <path d="M12 7v5l3 3" />
            </svg>
        </div>
        <div class="rp-admin-kpi-info">
            <span class="rp-admin-kpi-label">Perlu Verifikasi</span>
            <strong class="rp-admin-kpi-value"><?= (int)$opsSummary['menunggu_persetujuan'] + (int)$opsSummary['menunggu_bayar'] ?></strong>
            <span class="rp-admin-kpi-hint"><?= (int)$opsSummary['menunggu_persetujuan'] ?> sewa &bull; <?= (int)$opsSummary['menunggu_bayar'] ?> bayar</span>
        </div>
    </article>

    <article class="rp-admin-kpi-card">
        <div class="rp-admin-kpi-icon is-red" aria-hidden="true">
            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" />
                <line x1="12" y1="9" x2="12" y2="13" />
                <line x1="12" y1="17" x2="12.01" y2="17" />
            </svg>
        </div>
        <div class="rp-admin-kpi-info">
            <span class="rp-admin-kpi-label">Perhatian &amp; Denda</span>
            <strong class="rp-admin-kpi-value"><?= (int)$stats['perhatian'] + (int)$fineSummary['kasus_aktif'] ?></strong>
            <span class="rp-admin-kpi-hint"><?= (int)$stats['perhatian'] ?> rusak &bull; <?= (int)$fineSummary['kasus_aktif'] ?> denda</span>
        </div>
    </article>
</section>

<!-- 3. ANTREAN TINDAKAN CEPAT ADMIN -->
<?php if (!empty($actionQueue)): ?>
    <section class="rp-admin-card" style="margin-bottom: 20px;" aria-label="Antrean Verifikasi Cepat">
        <div class="rp-admin-card-head">
            <div>
                <h2 class="rp-admin-card-title">Perlu Tindakan Segera</h2>
                <p class="rp-admin-card-sub">Setujui permohonan sewa baru atau konfirmasi bukti pembayaran penyewa secara langsung</p>
            </div>
            <a href="<?= $baseUrl ?>/index.php?page=penyewaan&status=Menunggu" class="rp-admin-link">Buka antrean lengkap &rarr;</a>
        </div>

        <div class="rp-admin-table-wrap">
            <table class="rp-admin-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Penyewa</th>
                        <th>Item Disewa</th>
                        <th>Jadwal Sewa</th>
                        <th>Total &amp; Pembayaran</th>
                        <th>Status</th>
                        <th style="text-align:right;">Tindakan Cepat</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($actionQueue as $item): ?>
                        <?php
                        $stSewa  = (string)$item['status_penyewaan'];
                        $stBayar = (string)$item['status_pembayaran'];
                        $bukti   = (string)($item['bukti_pembayaran'] ?? '');
                        ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($item['id_penyewaan'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                            <td><?= htmlspecialchars($item['nama_penyewa'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($item['nama_barang'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?= htmlspecialchars($item['tgl_rencana_sewa'], ENT_QUOTES, 'UTF-8') ?>
                                <span style="color:var(--rp-muted);">s.d.</span>
                                <?= htmlspecialchars($item['tgl_rencana_kembali'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                                <strong>Rp <?= number_format((float)$item['total_biaya'], 0, ',', '.') ?></strong><br>
                                <span class="rp-admin-badge <?= $stBayar === 'Lunas' ? 'is-success' : ($stBayar === 'Menunggu Verifikasi' ? 'is-warning' : 'is-neutral') ?>">
                                    <?= htmlspecialchars($stBayar, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <?php if ($bukti !== ''): ?>
                                    <a href="<?= $baseUrl ?>/assets/uploads/bukti/<?= urlencode($bukti) ?>" target="_blank" class="rp-admin-link" style="font-size:11px; margin-left:6px;">Bukti</a>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="rp-admin-badge <?= $stSewa === 'Menunggu' ? 'is-neutral' : 'is-info' ?>">
                                    <?= htmlspecialchars($stSewa, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td style="text-align:right;">
                                <div class="rp-admin-inline-actions">
                                    <?php if ($stSewa === 'Menunggu'): ?>
                                        <form method="post" action="<?= $baseUrl ?>/index.php?action=penyewaan-verifikasi">
                                            <input type="hidden" name="redirect_back" value="dashboard">
                                            <input type="hidden" name="id_penyewaan" value="<?= htmlspecialchars($item['id_penyewaan'], ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="aksi" value="Disetujui">
                                            <button type="submit" class="rp-admin-btn-sm is-approve">Setujui</button>
                                        </form>
                                        <form method="post" action="<?= $baseUrl ?>/index.php?action=penyewaan-verifikasi">
                                            <input type="hidden" name="redirect_back" value="dashboard">
                                            <input type="hidden" name="id_penyewaan" value="<?= htmlspecialchars($item['id_penyewaan'], ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="aksi" value="Ditolak">
                                            <button type="submit" class="rp-admin-btn-sm is-reject" onclick="return confirm('Tolak permohonan penyewaan ini?')">Tolak</button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if ($stBayar === 'Menunggu Verifikasi'): ?>
                                        <form method="post" action="<?= $baseUrl ?>/index.php?action=penyewaan-verifikasi-bayar">
                                            <input type="hidden" name="redirect_back" value="dashboard">
                                            <input type="hidden" name="id_penyewaan" value="<?= htmlspecialchars($item['id_penyewaan'], ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="aksi" value="Lunas">
                                            <button type="submit" class="rp-admin-btn-sm is-approve">Konfirmasi Lunas</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<!-- 4. GRAFIK TREN 6 BULAN & KOMPOSISI KATEGORI INVENTARIS -->
<section class="rp-admin-main-grid">
    <article class="rp-admin-card">
        <div class="rp-admin-card-head">
            <div>
                <h2 class="rp-admin-card-title">Tren Penyewaan (6 Bulan Terakhir)</h2>
                <p class="rp-admin-card-sub">Volume transaksi sewa non-ditolak beserta estimasi nilai transaksi</p>
            </div>
            <a href="<?= $baseUrl ?>/index.php?page=laporan" class="rp-admin-link">Lihat laporan &rarr;</a>
        </div>

        <div class="rp-admin-chart-wrap" role="img" aria-label="Grafik tren penyewaan 6 bulan terakhir">
            <?php foreach ($monthlyTrend as $bln): ?>
                <?php
                $jml           = (int)$bln['jumlah'];
                $persen        = $jml > 0 ? max(16, (int)round(($jml / $maxBulanan) * 100)) : 8;
                $pendapatanFmt = 'Rp ' . number_format((float)$bln['pendapatan'], 0, ',', '.');
                ?>
                <div class="rp-admin-bar-col" title="<?= htmlspecialchars($bln['label'] . ': ' . $jml . ' penyewaan (' . $pendapatanFmt . ')', ENT_QUOTES, 'UTF-8') ?>">
                    <span class="rp-admin-bar-count"><?= $jml ?></span>
                    <div class="rp-admin-bar-track">
                        <div class="rp-admin-bar-fill <?= $jml > 0 ? 'has-data' : '' ?>" style="height: <?= $persen ?>%;"></div>
                    </div>
                    <span class="rp-admin-bar-label"><?= htmlspecialchars($bln['label'], ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </article>

    <article class="rp-admin-card">
        <div class="rp-admin-card-head">
            <div>
                <h2 class="rp-admin-card-title">Komposisi Koleksi Kategori</h2>
                <p class="rp-admin-card-sub">Ketersediaan unit per kategori kostum &amp; properti teater</p>
            </div>
            <a href="<?= $baseUrl ?>/index.php?page=kategori" class="rp-admin-link">Kelola kategori &rarr;</a>
        </div>

        <?php if (empty($categoryStats)): ?>
            <p class="rp-admin-empty">Belum ada data kategori inventaris.</p>
        <?php else: ?>
            <div class="rp-admin-cat-list">
                <?php foreach ($categoryStats as $kat): ?>
                    <?php
                    $unitKat     = (int)$kat['total_unit'];
                    $tersediaKat = (int)$kat['unit_tersedia'];
                    $lebarPersen = $unitKat > 0 ? min(100, (int)round(($unitKat / $totalSemuaUnit) * 100)) : 0;
                    ?>
                    <div class="rp-admin-cat-item">
                        <div class="rp-admin-cat-row">
                            <strong><?= htmlspecialchars($kat['nama_kategori'], ENT_QUOTES, 'UTF-8') ?></strong>
                            <span><?= $tersediaKat ?> / <?= $unitKat ?> unit tersedia</span>
                        </div>
                        <div class="rp-admin-progress-track">
                            <div class="rp-admin-progress-fill" style="width: <?= $lebarPersen ?>%;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </article>
</section>

<!-- 5. TABEL TRANSAKSI PENYEWAAN TERBARU -->
<section class="rp-admin-card" style="margin-bottom: 20px;">
    <div class="rp-admin-card-head">
        <div>
            <h2 class="rp-admin-card-title">Riwayat Penyewaan Terbaru</h2>
            <p class="rp-admin-card-sub">Daftar pengajuan penyewaan terakhir beserta status pembayaran dan serah terima</p>
        </div>
        <a href="<?= $baseUrl ?>/index.php?page=penyewaan" class="rp-admin-link">Lihat semua transaksi &rarr;</a>
    </div>

    <?php if (empty($recentRentals)): ?>
        <p class="rp-admin-empty">Belum ada data transaksi penyewaan.</p>
    <?php else: ?>
        <div class="rp-admin-table-wrap">
            <table class="rp-admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Penyewa</th>
                        <th>Rincian Kostum / Properti</th>
                        <th>Jadwal Sewa</th>
                        <th>Total Biaya</th>
                        <th>Pembayaran</th>
                        <th>Status Sewa</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentRentals as $sewa): ?>
                        <?php
                        $stSewa  = (string)($sewa['status_penyewaan'] ?? 'Menunggu');
                        $stBayar = (string)($sewa['status_pembayaran'] ?? 'Belum dibayar');
                        $badgeSewa = match ($stSewa) {
                            'Disetujui' => 'is-info',
                            'Disewa'    => 'is-warning',
                            'Selesai'   => 'is-success',
                            'Ditolak'   => 'is-danger',
                            default     => 'is-neutral',
                        };
                        $badgeBayar = match ($stBayar) {
                            'Lunas'               => 'is-success',
                            'Menunggu Verifikasi' => 'is-warning',
                            default               => 'is-neutral',
                        };
                        ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($sewa['id_penyewaan'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                            <td><?= htmlspecialchars($sewa['nama_penyewa'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($sewa['nama_barang'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?= htmlspecialchars($sewa['tgl_rencana_sewa'], ENT_QUOTES, 'UTF-8') ?>
                                <span style="color:var(--rp-muted);">s.d.</span>
                                <?= htmlspecialchars($sewa['tgl_rencana_kembali'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td><strong>Rp <?= number_format((float)($sewa['total_biaya'] ?? 0), 0, ',', '.') ?></strong></td>
                            <td><span class="rp-admin-badge <?= $badgeBayar ?>"><?= htmlspecialchars($stBayar, ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td><span class="rp-admin-badge <?= $badgeSewa ?>"><?= htmlspecialchars($stSewa, ENT_QUOTES, 'UTF-8') ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<!-- 6. MONITORING BAWAH: JADWAL PENGEMBALIAN & KESEHATAN INVENTARIS / DENDA -->
<section class="rp-admin-bottom-grid">
    <article class="rp-admin-card">
        <div class="rp-admin-card-head">
            <div>
                <h2 class="rp-admin-card-title">Jadwal Pengembalian Terdekat</h2>
                <p class="rp-admin-card-sub">Transaksi aktif yang mendekati atau melewati tanggal kembali</p>
            </div>
            <a href="<?= $baseUrl ?>/index.php?page=pengembalian" class="rp-admin-link">Proses kembali &rarr;</a>
        </div>

        <?php if (empty($activeRentals)): ?>
            <p class="rp-admin-empty">Tidak ada penyewaan aktif saat ini.</p>
        <?php else: ?>
            <ul class="rp-admin-activity-list">
                <?php foreach ($activeRentals as $aktif): ?>
                    <?php $lewatTempo = strtotime((string)$aktif['tgl_rencana_kembali']) < strtotime(date('Y-m-d')); ?>
                    <li class="rp-admin-activity-item">
                        <div class="rp-admin-activity-detail">
                            <strong class="rp-admin-activity-title">
                                <?= htmlspecialchars($aktif['nama_penyewa'], ENT_QUOTES, 'UTF-8') ?>
                            </strong>
                            <span class="rp-admin-activity-meta">
                                <?= htmlspecialchars($aktif['nama_barang'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>
                        <span class="rp-admin-badge <?= $lewatTempo ? 'is-danger' : 'is-warning' ?>">
                            <?= $lewatTempo ? 'Terlambat: ' : 'Kembali: ' ?><?= htmlspecialchars($aktif['tgl_rencana_kembali'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </article>

    <article class="rp-admin-card">
        <div class="rp-admin-card-head">
            <div>
                <h2 class="rp-admin-card-title">Stok Kritis, Perawatan &amp; Denda</h2>
                <p class="rp-admin-card-sub">Barang perlu restock/perbaikan serta ringkasan tagihan denda</p>
            </div>
            <a href="<?= $baseUrl ?>/index.php?page=denda" class="rp-admin-link">Kelola denda &rarr;</a>
        </div>

        <div class="rp-admin-fine-boxes" style="margin-bottom: 14px;">
            <div class="rp-admin-fine-box">
                <span>Kasus Denda Aktif</span>
                <strong><?= (int)$fineSummary['kasus_aktif'] ?> Kasus</strong>
            </div>
            <div class="rp-admin-fine-box">
                <span>Denda Belum Lunas</span>
                <strong style="color: var(--rp-danger);">Rp <?= number_format((float)$fineSummary['total_belum'], 0, ',', '.') ?></strong>
            </div>
            <div class="rp-admin-fine-box">
                <span>Denda Lunas</span>
                <strong style="color: var(--rp-success);">Rp <?= number_format((float)$fineSummary['total_lunas'], 0, ',', '.') ?></strong>
            </div>
        </div>

        <?php if (empty($inventoryAlerts)): ?>
            <p class="rp-admin-empty">Seluruh stok inventaris dalam kondisi aman dan tersedia.</p>
        <?php else: ?>
            <ul class="rp-admin-activity-list">
                <?php foreach ($inventoryAlerts as $alt): ?>
                    <?php $isPerbaikan = in_array((string)$alt['kondisi'], ['Dalam Perbaikan', 'Rusak'], true); ?>
                    <li class="rp-admin-activity-item">
                        <div class="rp-admin-activity-detail">
                            <strong class="rp-admin-activity-title">
                                <?= htmlspecialchars($alt['nama_barang'], ENT_QUOTES, 'UTF-8') ?>
                            </strong>
                            <span class="rp-admin-activity-meta">
                                <?= htmlspecialchars($alt['nama_kategori'], ENT_QUOTES, 'UTF-8') ?> &bull;
                                Tersedia <?= (int)$alt['jumlah_tersedia'] ?> / <?= (int)$alt['jumlah_stok'] ?> unit
                            </span>
                        </div>
                        <span class="rp-admin-badge <?= $isPerbaikan ? 'is-danger' : 'is-warning' ?>">
                            <?= $isPerbaikan ? htmlspecialchars($alt['kondisi'], ENT_QUOTES, 'UTF-8') : 'Stok Menipis' ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </article>
</section>

<?php require __DIR__ . '/../layouts/admin_footer.php'; ?>