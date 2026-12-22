<?php
$pageTitle     = 'Katalog Kostum & Properti - Ruang Peran';
$activeMenu    = 'katalog';
$daftarBarang  = $daftarBarang ?? [];
$daftarKategori = $daftarKategori ?? [];
$kategoriAktif = $kategoriAktif ?? '';
$keyword       = $keyword ?? '';

require __DIR__ . '/../layouts/header.php';
?>

<section class="rp-cat-hero rp-cat-hero-curtain rp-cat-hero--catalog">
    <div class="rp-cat-hero-inner">
        <p class="rp-cat-eyebrow">KATALOG KOLEKSI</p>
        <h1 class="rp-cat-title">Kostum &amp; Peralatan Teater</h1>
        <p class="rp-cat-subtitle">Temukan kostum, aksesori, dan properti panggung yang siap disewa untuk pertunjukanmu.</p>
    </div>
</section>

<div class="rp-container">
    <div class="rp-toolbar">
        <div class="rp-pills" id="rpFilterPills">
            <a href="<?= $baseUrl ?>/index.php?page=katalog"
                data-filter="semua"
                class="rp-pill <?= $kategoriAktif === '' ? 'active' : '' ?>">Semua</a>
            <?php foreach ($daftarKategori as $kat): ?>
                <?php $idKat = (string)$kat['id_kategori']; ?>
                <a href="<?= $baseUrl ?>/index.php?page=katalog&kategori=<?= urlencode($idKat) ?>"
                    data-filter="<?= htmlspecialchars($idKat, ENT_QUOTES, 'UTF-8') ?>"
                    class="rp-pill <?= $kategoriAktif === $idKat ? 'active' : '' ?>">
                    <?= htmlspecialchars($kat['nama_kategori'], ENT_QUOTES, 'UTF-8') ?>
                </a>
            <?php endforeach; ?>
        </div>

        <form method="get" action="<?= $baseUrl ?>/index.php" class="rp-search-form">
            <input type="hidden" name="page" value="katalog">
            <?php if ($kategoriAktif !== ''): ?>
                <input type="hidden" name="kategori" value="<?= htmlspecialchars($kategoriAktif, ENT_QUOTES, 'UTF-8') ?>">
            <?php endif; ?>
            <input type="search" id="rpCariKatalog" name="q"
                value="<?= htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8') ?>"
                placeholder="Cari kostum atau properti...">
            <button type="submit" aria-label="Cari">⌕</button>
        </form>
    </div>

    <div class="rp-product-grid" id="rpKatalogGrid">
        <?php foreach ($daftarBarang as $brg): ?>
            <?php
            $stok    = (int)($brg['jumlah_tersedia'] ?? $brg['jumlah_stok'] ?? 0);
            $nama    = (string)($brg['nama_barang'] ?? $brg['deskripsi']);
            $idKat   = (string)($brg['id_kategori'] ?? '');
            $fotoSrc = $baseUrl . '/assets/uploads/' . htmlspecialchars($brg['foto'] ?: 'default.png', ENT_QUOTES, 'UTF-8');
            ?>
            <article class="rp-card rp-card-hover rp-katalog-item"
                data-kategori="<?= htmlspecialchars($idKat, ENT_QUOTES, 'UTF-8') ?>"
                data-nama="<?= htmlspecialchars(strtolower($nama), ENT_QUOTES, 'UTF-8') ?>">
                <a href="<?= $baseUrl ?>/index.php?page=inventaris-detail&id=<?= urlencode($brg['id_barang']) ?>" class="rp-card-img-wrap">
                    <img src="<?= $fotoSrc ?>" alt="<?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8') ?>" onerror="this.style.visibility='hidden'">
                </a>
                <div class="rp-card-body">
                    <a href="<?= $baseUrl ?>/index.php?page=inventaris-detail&id=<?= urlencode($brg['id_barang']) ?>" class="rp-card-title">
                        <?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8') ?>
                    </a>
                    <p class="rp-card-price">
                        Rp <?= number_format((float)$brg['harga_sewa'], 0, ',', '.') ?> <span>/ hari</span>
                    </p>
                    <div class="rp-card-meta-row rp-u-margin-bottom-12px">
                        <span class="rp-dot-status <?= $stok > 0 ? 'ready' : 'empty' ?>">
                            <i></i> <?= $stok > 0 ? "Stok: {$stok}" : 'Stok Habis' ?>
                        </span>
                    </div>
                    <a href="<?= $baseUrl ?>/index.php?page=inventaris-detail&id=<?= urlencode($brg['id_barang']) ?>" class="rp-btn-primary rp-u-padding-10px-14px rp-u-font-size-13px">
                        Lihat Detail &amp; Sewa
                    </a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <div id="rpKatalogKosong" class="rp-form-section rp-katalog-empty-state <?= empty($daftarBarang) ? '' : 'rp-js-hidden' ?>">
        <p class="rp-u-font-weight-700 rp-u-margin-0-0-6px">Produk tidak ditemukan.</p>
        <p class="rp-u-color-var-rp-muted rp-u-font-size-13px rp-u-margin-0">Coba ubah kata kunci pencarian atau pilih kategori lain.</p>
    </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>