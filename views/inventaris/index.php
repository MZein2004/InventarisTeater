<?php
$pageTitle    = 'Inventaris - Ruang Peran';
$activeMenu   = 'inventaris';
$items        = $items ?? [];
$kategoris    = $kategoris ?? [];
$errorMessage = trim((string)($_GET['error'] ?? $errorMessage ?? ''));

$filterQ        = trim((string)($_GET['q'] ?? ''));
$filterKategori = trim((string)($_GET['kategori'] ?? ''));
$filterStatus   = trim((string)($_GET['status'] ?? ''));
$hasFilter      = ($filterQ !== '' || $filterKategori !== '' || $filterStatus !== '');

$totalJenis     = count($items);
$totalUnit      = 0;
$totalUnitReady = 0;
$totalDisewa    = 0;

foreach ($items as $row) {
    $stokRow        = (int)($row['jumlah_stok'] ?? 0);
    $readyRow       = (int)($row['jumlah_tersedia'] ?? 0);
    $disewaRow      = (int)($row['jumlah_disewa'] ?? 0);

    $totalUnit      += ($stokRow > 0) ? $stokRow : ($readyRow + $disewaRow);
    $totalUnitReady += $readyRow;
    $totalDisewa    += $disewaRow;
}

require __DIR__ . '/../layouts/admin_header.php';
?>

<!-- Header Konten Inventaris -->
<div class="rp-inv-page-head">
    <div>
        <div class="rp-inv-eyebrow">OPERASIONAL TEATER</div>
        <h1 class="rp-inv-heading">Inventaris</h1>
        <p class="rp-inv-sub">Kelola koleksi kostum, properti, dan peralatan panggung.</p>
    </div>

    <a href="<?= $baseUrl ?>/index.php?page=inventaris-create" class="rp-btn-primary rp-btn-pill-crimson">
        + Tambah barang
    </a>
</div>

<?php if ($errorMessage !== ''): ?>
    <div class="rp-alert rp-alert-error">
        <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

<!-- 3 Kartu Ringkasan Sesuai Desain -->
<section class="rp-inv-stats-3" aria-label="Ringkasan Data Inventaris">
    <article class="rp-inv-stat-card is-featured">
        <div class="rp-inv-stat-top">
            <span>Total unit</span>
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <path d="M21 8l-9-5-9 5v8l9 5 9-5V8z" />
                <path d="M3.3 7.3L12 12l8.7-4.7M12 22V12" />
            </svg>
        </div>
        <strong class="rp-inv-stat-num"><?= number_format($totalUnit, 0, ',', '.') ?></strong>
        <span class="rp-inv-stat-hint"><?= $totalJenis ?> jenis barang tercatat</span>
    </article>

    <article class="rp-inv-stat-card">
        <div class="rp-inv-stat-top">
            <span>Unit tersedia</span>
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                <polyline points="20 6 9 17 4 12" />
            </svg>
        </div>
        <strong class="rp-inv-stat-num"><?= number_format($totalUnitReady, 0, ',', '.') ?></strong>
        <span class="rp-inv-stat-hint">Siap disewa</span>
    </article>

    <article class="rp-inv-stat-card">
        <div class="rp-inv-stat-top">
            <span>Unit disewa</span>
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <path d="M18 20V10M12 20V4M6 20v-6" />
            </svg>
        </div>
        <strong class="rp-inv-stat-num"><?= number_format($totalDisewa, 0, ',', '.') ?></strong>
        <span class="rp-inv-stat-hint">Sedang digunakan</span>
    </article>
</section>

<!-- Panel Utama Daftar Inventaris -->
<section class="rp-inv-panel">
    <div class="rp-inv-panel-head">
        <div>
            <h2 class="rp-inv-panel-title">Daftar inventaris</h2>
            <p class="rp-inv-panel-sub">Periksa jumlah unit dan kondisi tiap barang.</p>
        </div>

        <button type="button" class="rp-inv-export-btn" onclick="eksporInventarisCSV()">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                <polyline points="7 10 12 15 17 10" />
                <line x1="12" y1="15" x2="12" y2="3" />
            </svg>
            Ekspor
        </button>
    </div>

    <!-- Toolbar Tab Status, Pencarian & Filter Kategori (Tetap memakai GET backend) -->
    <form method="get" action="<?= $baseUrl ?>/index.php" class="rp-inv-toolbar">
        <input type="hidden" name="page" value="inventaris">
        <input type="hidden" id="filterStatusInv" name="status" value="<?= htmlspecialchars($filterStatus, ENT_QUOTES, 'UTF-8') ?>">

        <div class="rp-inv-status-tabs" role="tablist">
            <button type="button"
                class="rp-inv-tab <?= $filterStatus === '' ? 'is-active' : '' ?>"
                onclick="pilihTabStatusInv(this, '')">
                Semua barang
            </button>
            <button type="button"
                class="rp-inv-tab <?= $filterStatus === 'tersedia' ? 'is-active' : '' ?>"
                onclick="pilihTabStatusInv(this, 'tersedia')">
                Tersedia
            </button>
            <button type="button"
                class="rp-inv-tab <?= $filterStatus === 'disewa' ? 'is-active' : '' ?>"
                onclick="pilihTabStatusInv(this, 'disewa')">
                Disewa
            </button>
            <button type="button"
                class="rp-inv-tab <?= $filterStatus === 'perbaikan' ? 'is-active' : '' ?>"
                onclick="pilihTabStatusInv(this, 'perbaikan')">
                Perawatan
            </button>
        </div>

        <div class="rp-inv-search-filters">
            <div class="rp-inv-search-wrap">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8" />
                    <line x1="21" y1="21" x2="16.65" y2="16.65" />
                </svg>
                <label for="searchBarang" class="rp-sr-only">Cari nama barang atau kode</label>
                <input type="search" id="searchBarang" name="q" class="rp-inv-search-input"
                    value="<?= htmlspecialchars($filterQ, ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Cari nama barang atau kode">
            </div>

            <label for="filterKategori" class="rp-sr-only">Semua kategori</label>
            <select id="filterKategori" name="kategori" class="rp-inv-cat-select" onchange="this.form.submit()">
                <option value="">Semua kategori</option>
                <?php foreach ($kategoris as $kat): ?>
                    <option value="<?= htmlspecialchars((string)$kat['id_kategori'], ENT_QUOTES, 'UTF-8') ?>"
                        <?= ($filterKategori === (string)$kat['id_kategori']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars((string)$kat['nama_kategori'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <?php if ($hasFilter): ?>
                <a href="<?= $baseUrl ?>/index.php?page=inventaris" class="rp-inv-reset-link">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <!-- Tabel Inventaris -->
    <div class="rp-table-wrap">
        <table class="rp-inv-table" id="tabelInventaris">
            <thead>
                <tr>
                    <th>Kode barang</th>
                    <th>Nama barang</th>
                    <th>Kategori</th>
                    <th>Stok tersedia</th>
                    <th>Kondisi</th>
                    <th>Status</th>
                    <th style="width:48px; text-align:right;"></th>
                </tr>
            </thead>
            <tbody id="tabelInventarisBody">
                <?php if (empty($items)): ?>
                    <tr>
                        <td colspan="7" class="rp-table-empty">
                            <p style="font-weight:700; margin:0 0 6px;">Data inventaris tidak ditemukan.</p>
                            <p style="font-size:13px; color:var(--rp-muted); margin:0 0 14px;">
                                <?= $hasFilter ? 'Tidak ada barang yang cocok dengan filter pencarian saat ini.' : 'Belum ada koleksi kostum atau properti yang ditambahkan.' ?>
                            </p>
                            <?php if ($hasFilter): ?>
                                <a href="<?= $baseUrl ?>/index.php?page=inventaris" class="rp-btn-outline">Tampilkan Semua Barang</a>
                            <?php else: ?>
                                <a href="<?= $baseUrl ?>/index.php?page=inventaris-create" class="rp-btn-primary rp-btn-pill-crimson">+ Tambah Barang Pertama</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($items as $item): ?>
                        <?php
                        $tersedia       = (int)($item['jumlah_tersedia'] ?? 0);
                        $stokTotal      = (int)($item['jumlah_stok'] ?? 0);
                        $disewa         = (int)($item['jumlah_disewa'] ?? 0);
                        $kondisiText    = trim((string)($item['kondisi'] ?? '')) !== '' ? (string)$item['kondisi'] : 'Baik';
                        $dalamPerbaikan = (strcasecmp($kondisiText, 'Dalam Perbaikan') === 0 || strcasecmp($kondisiText, 'Perlu servis') === 0);
                        ?>
                        <tr>
                            <td class="rp-inv-td-code">
                                <?= htmlspecialchars((string)$item['id_barang'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                                <a href="<?= $baseUrl ?>/index.php?page=inventaris-detail&id=<?= urlencode((string)$item['id_barang']) ?>" class="rp-inv-name">
                                    <?= htmlspecialchars((string)$item['nama_barang'], ENT_QUOTES, 'UTF-8') ?>
                                </a>
                            </td>
                            <td>
                                <?= htmlspecialchars((string)$item['nama_kategori'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                                <?= $tersedia ?> / <?= $stokTotal ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($kondisiText, ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                                <?php if ($dalamPerbaikan): ?>
                                    <span class="rp-badge rp-badge-warning">Perawatan</span>
                                <?php elseif ($disewa > 0 && $tersedia === 0): ?>
                                    <span class="rp-badge rp-badge-danger">Disewa</span>
                                <?php elseif ($disewa > 0 && $tersedia > 0): ?>
                                    <div class="rp-stack-xs">
                                        <span class="rp-badge rp-badge-success">Tersedia</span>
                                        <span class="rp-sub-note"><?= $disewa ?> unit disewa</span>
                                    </div>
                                <?php elseif ($tersedia > 0): ?>
                                    <span class="rp-badge rp-badge-success">Tersedia</span>
                                <?php else: ?>
                                    <span class="rp-badge rp-badge-danger">Stok Habis</span>
                                <?php endif; ?>
                            </td>
                            <td class="rp-inv-act-cell">
                                <button type="button" class="rp-inv-dots-btn" aria-label="Menu aksi" onclick="toggleInvActionMenu(this)">
                                    &bull;&bull;&bull;
                                </button>

                                <div class="rp-inv-dropdown">
                                    <a href="<?= $baseUrl ?>/index.php?page=inventaris-detail&id=<?= urlencode((string)$item['id_barang']) ?>">
                                        Detail
                                    </a>
                                    <a href="<?= $baseUrl ?>/index.php?page=inventaris-edit&id=<?= urlencode((string)$item['id_barang']) ?>">
                                        Edit
                                    </a>

                                    <?php if ($dalamPerbaikan): ?>
                                        <?php
                                        $sisaPerbaikan = $stokTotal - $tersedia - $disewa;
                                        $maxPulih      = $sisaPerbaikan > 0 ? $sisaPerbaikan : max(1, $stokTotal);
                                        ?>
                                        <form method="post" action="<?= $baseUrl ?>/index.php?action=inventaris-perbaikan" class="rp-inv-drop-form">
                                            <input type="hidden" name="id_barang" value="<?= htmlspecialchars((string)$item['id_barang'], ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="number" name="jumlah_pulih" value="1" min="1" max="<?= $maxPulih ?>"
                                                class="rp-repair-qty" title="Jumlah unit selesai diperbaiki" aria-label="Jumlah unit pulih">
                                            <button type="submit" class="rp-inv-drop-btn is-success">Pulihkan</button>
                                        </form>
                                    <?php endif; ?>

                                    <form method="post" action="<?= $baseUrl ?>/index.php?action=inventaris-delete"
                                        onsubmit="return confirm('Hapus barang <?= htmlspecialchars(addslashes((string)$item['nama_barang']), ENT_QUOTES, 'UTF-8') ?> dari inventaris?')">
                                        <input type="hidden" name="id_barang" value="<?= htmlspecialchars((string)$item['id_barang'], ENT_QUOTES, 'UTF-8') ?>">
                                        <button type="submit" class="rp-inv-drop-btn is-danger">Hapus</button>
                                    </form>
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
        <span>Menampilkan <?= $totalJenis > 0 ? '1–' . $totalJenis : '0' ?> dari <?= $totalJenis ?> hasil</span>
        <div class="rp-inv-pagination">
            <span class="rp-inv-page-num">&lsaquo;</span>
            <span class="rp-inv-page-num is-active">1</span>
            <span class="rp-inv-page-num">&rsaquo;</span>
        </div>
    </div>
</section>

<script>
    function toggleInvActionMenu(btn) {
        const menu = btn.nextElementSibling;
        const isOpen = menu.classList.contains('is-open');
        document.querySelectorAll('.rp-inv-dropdown.is-open').forEach(el => el.classList.remove('is-open'));
        if (!isOpen) menu.classList.add('is-open');
    }

    function pilihTabStatusInv(btn, status) {
        const form = btn.closest('form');
        const input = document.getElementById('filterStatusInv');
        if (input) input.value = status;
        if (form) form.submit();
    }

    document.addEventListener('click', function(e) {
        if (!e.target.closest('.rp-inv-act-cell')) {
            document.querySelectorAll('.rp-inv-dropdown.is-open').forEach(el => el.classList.remove('is-open'));
        }
    });

    function eksporInventarisCSV() {
        const rows = document.querySelectorAll('#tabelInventaris tr');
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
        link.download = 'daftar-inventaris-ruang-peran.csv';
        link.click();
    }
</script>

<?php require __DIR__ . '/../layouts/admin_footer.php'; ?>