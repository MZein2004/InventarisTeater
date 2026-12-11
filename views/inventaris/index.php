<?php
$pageTitle    = 'Data Inventaris - Ruang Peran';
$activeMenu   = 'inventaris';
$items        = $items ?? [];
$kategoris    = $kategoris ?? [];
$errorMessage = $errorMessage ?? '';

$filterQ        = trim((string)($_GET['q'] ?? ''));
$filterKategori = trim((string)($_GET['kategori'] ?? ''));
$filterStatus   = trim((string)($_GET['status'] ?? ''));
$hasFilter      = ($filterQ !== '' || $filterKategori !== '' || $filterStatus !== '');

$totalJenis     = count($items);
$totalUnitReady = 0;
$totalDipinjam  = 0;
$totalPerbaikan = 0;

foreach ($items as $row) {
    $totalUnitReady += (int)($row['jumlah_tersedia'] ?? 0);
    $totalDipinjam  += (int)($row['jumlah_dipinjam'] ?? 0);
    if (strcasecmp((string)($row['kondisi'] ?? ''), 'Dalam Perbaikan') === 0) {
        $totalPerbaikan++;
    }
}

require __DIR__ . '/../layouts/header.php';
?>

<section class="rp-admin-hero">
    <div class="rp-admin-hero-inner">
        <div>
            <p class="rp-cat-eyebrow">MANAJEMEN KOLEKSI</p>
            <h1 class="rp-admin-title">Data Inventaris</h1>
            <p class="rp-admin-subtitle">Kelola stok kostum, aksesori, dan properti panggung teater secara terpadu.</p>
        </div>

        <div class="rp-admin-hero-actions">
            <a href="<?= $baseUrl ?>/index.php?page=katalog" class="rp-btn-hero-ghost">Lihat Katalog Publik</a>
            <a href="<?= $baseUrl ?>/index.php?page=kategori" class="rp-btn-hero-ghost">Kelola Kategori</a>
            <a href="<?= $baseUrl ?>/index.php?page=inventaris-create" class="rp-btn-hero-light">+ Tambah Barang</a>
        </div>
    </div>
</section>

<div class="rp-container">
    <?php if ($errorMessage !== ''): ?>
        <div class="rp-alert rp-alert-error">
            <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <!-- Ringkasan Cepat Inventaris -->
    <section class="rp-admin-stats" aria-label="Ringkasan Data Inventaris">
        <article class="rp-stat-box">
            <span class="rp-stat-box-label">Total Item Terdaftar</span>
            <strong class="rp-stat-box-val"><?= $totalJenis ?> <span>jenis</span></strong>
        </article>
        <article class="rp-stat-box">
            <span class="rp-stat-box-label">Unit Siap Sewa</span>
            <strong class="rp-stat-box-val is-success"><?= $totalUnitReady ?> <span>unit</span></strong>
        </article>
        <article class="rp-stat-box">
            <span class="rp-stat-box-label">Sedang Dipinjam</span>
            <strong class="rp-stat-box-val is-warning"><?= $totalDipinjam ?> <span>unit</span></strong>
        </article>
        <article class="rp-stat-box">
            <span class="rp-stat-box-label">Perlu / Dalam Perbaikan</span>
            <strong class="rp-stat-box-val is-danger"><?= $totalPerbaikan ?> <span>jenis</span></strong>
        </article>
    </section>

    <!-- Panel Filter & Tabel -->
    <section class="rp-admin-card">
        <form method="get" action="<?= $baseUrl ?>/index.php" class="rp-admin-toolbar">
            <input type="hidden" name="page" value="inventaris">

            <div class="rp-admin-search">
                <label for="searchBarang" class="rp-sr-only">Cari nama atau kode barang</label>
                <input type="search" id="searchBarang" name="q" class="rp-input"
                    value="<?= htmlspecialchars($filterQ, ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Cari nama barang, deskripsi, atau kode (BRG...)...">
            </div>

            <div class="rp-admin-filters">
                <label for="filterKategori" class="rp-sr-only">Filter Kategori</label>
                <select id="filterKategori" name="kategori" class="rp-select">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($kategoris as $kat): ?>
                        <option value="<?= htmlspecialchars((string)$kat['id_kategori'], ENT_QUOTES, 'UTF-8') ?>"
                            <?= ($filterKategori === (string)$kat['id_kategori']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars((string)$kat['nama_kategori'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="filterStatus" class="rp-sr-only">Filter Status</label>
                <select id="filterStatus" name="status" class="rp-select">
                    <option value="">Semua Status</option>
                    <option value="tersedia" <?= ($filterStatus === 'tersedia') ? 'selected' : '' ?>>Tersedia</option>
                    <option value="dipinjam" <?= ($filterStatus === 'dipinjam') ? 'selected' : '' ?>>Dipinjam</option>
                    <option value="perbaikan" <?= ($filterStatus === 'perbaikan') ? 'selected' : '' ?>>Dalam Perbaikan</option>
                </select>

                <button type="submit" class="rp-btn-primary rp-btn-auto">Terapkan</button>

                <?php if ($hasFilter): ?>
                    <a href="<?= $baseUrl ?>/index.php?page=inventaris" class="rp-btn-outline">Reset</a>
                <?php endif; ?>
            </div>
        </form>

        <div class="rp-table-wrap">
            <table class="rp-admin-table">
                <thead>
                    <tr>
                        <th style="width:48px;">No</th>
                        <th>Barang Inventaris</th>
                        <th>Kategori</th>
                        <th>Ketersediaan</th>
                        <th>Tarif / Hari</th>
                        <th>Status</th>
                        <th style="text-align:right;">Aksi</th>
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
                                    <a href="<?= $baseUrl ?>/index.php?page=inventaris-create" class="rp-btn-primary rp-btn-auto">+ Tambah Barang Pertama</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1;
                        foreach ($items as $item): ?>
                            <?php
                            $tersedia       = (int)($item['jumlah_tersedia'] ?? 0);
                            $stokTotal      = (int)($item['jumlah_stok'] ?? 0);
                            $dipinjam       = (int)($item['jumlah_dipinjam'] ?? 0);
                            $dalamPerbaikan = (strcasecmp((string)($item['kondisi'] ?? ''), 'Dalam Perbaikan') === 0);
                            $fotoSrc        = $baseUrl . '/assets/uploads/' . htmlspecialchars($item['foto'] ?: 'default.png', ENT_QUOTES, 'UTF-8');
                            ?>
                            <tr>
                                <td class="rp-td-muted"><?= $no++ ?></td>
                                <td>
                                    <div class="rp-inv-item-cell">
                                        <div class="rp-inv-thumb">
                                            <img src="<?= $fotoSrc ?>"
                                                alt="<?= htmlspecialchars((string)$item['nama_barang'], ENT_QUOTES, 'UTF-8') ?>"
                                                onerror="this.style.display='none'">
                                        </div>
                                        <div>
                                            <a href="<?= $baseUrl ?>/index.php?page=inventaris-detail&id=<?= urlencode((string)$item['id_barang']) ?>" class="rp-inv-name">
                                                <?= htmlspecialchars((string)$item['nama_barang'], ENT_QUOTES, 'UTF-8') ?>
                                            </a>
                                            <span class="rp-inv-code"><?= htmlspecialchars((string)$item['id_barang'], ENT_QUOTES, 'UTF-8') ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="rp-cat-chip">
                                        <?= htmlspecialchars((string)$item['nama_kategori'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td>
                                    <strong><?= $tersedia ?></strong>
                                    <span class="rp-td-muted">/ <?= $stokTotal ?> unit</span>
                                </td>
                                <td class="rp-td-price">
                                    Rp <?= number_format((float)($item['harga_sewa'] ?? 0), 0, ',', '.') ?>
                                </td>
                                <td>
                                    <?php if ($dalamPerbaikan): ?>
                                        <span class="rp-badge rp-badge-danger">Dalam Perbaikan</span>
                                    <?php elseif ($dipinjam > 0): ?>
                                        <span class="rp-badge rp-badge-warning">Dipinjam (<?= $dipinjam ?>)</span>
                                    <?php elseif ($tersedia > 0): ?>
                                        <span class="rp-badge rp-badge-success">Tersedia</span>
                                    <?php else: ?>
                                        <span class="rp-badge rp-badge-danger">Stok Habis</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="rp-act-group">
                                        <a href="<?= $baseUrl ?>/index.php?page=inventaris-detail&id=<?= urlencode((string)$item['id_barang']) ?>"
                                            class="rp-act-btn rp-act-neutral" title="Lihat Detail">Detail</a>
                                        <a href="<?= $baseUrl ?>/index.php?page=inventaris-edit&id=<?= urlencode((string)$item['id_barang']) ?>"
                                            class="rp-act-btn rp-act-primary" title="Edit Barang">Edit</a>

                                        <form method="post" action="<?= $baseUrl ?>/index.php?action=inventaris-delete"
                                            style="display:inline;"
                                            onsubmit="return confirm('Hapus barang <?= htmlspecialchars(addslashes((string)$item['nama_barang']), ENT_QUOTES, 'UTF-8') ?> dari inventaris?')">
                                            <input type="hidden" name="id_barang" value="<?= htmlspecialchars((string)$item['id_barang'], ENT_QUOTES, 'UTF-8') ?>">
                                            <button type="submit" class="rp-act-btn rp-act-danger" title="Hapus Barang">Hapus</button>
                                        </form>

                                        <?php if ($dalamPerbaikan): ?>
                                            <form method="post" action="<?= $baseUrl ?>/index.php?action=inventaris-perbaikan" class="rp-repair-form">
                                                <input type="hidden" name="id_barang" value="<?= htmlspecialchars((string)$item['id_barang'], ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="number" name="jumlah_pulih" value="1" min="1" max="<?= max(1, $stokTotal) ?>"
                                                    class="rp-repair-qty" title="Jumlah unit selesai diperbaiki" aria-label="Jumlah unit pulih">
                                                <button type="submit" class="rp-act-btn rp-act-success">Pulihkan</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>