<!-- views/inventaris/katalog.php -->
<?php
$pageTitle       = 'Kostum & Peralatan Teater - Ruang Peran';
$activeMenu      = 'katalog';
$items           = $items ?? [];
$kategoris       = $kategoris ?? [];
$saranPencarian  = $saranPencarian ?? null;
$aktifKategori   = trim((string)($_GET['kategori'] ?? ''));
$keyword         = trim((string)($_GET['q'] ?? ''));

require __DIR__ . '/../layouts/header.php';
?>

<!-- Banner Header Warna Solid -->
<section class="rp-cat-hero">
    <div class="rp-cat-hero-inner">
        <p class="rp-cat-eyebrow">KATEGORI</p>
        <h1 class="rp-cat-title">Kostum &amp; Peralatan Teater</h1>
        <p class="rp-cat-subtitle">Temukan kostum dan properti yang kamu butuhkan.</p>
    </div>
</section>

<div class="rp-container">
    <?php if (isset($_GET['added'])): ?>
        <p style="background:#E6F4EC; color:#1F7A4C; padding:10px 14px; border-radius:8px; font-size:13px;">
            Barang berhasil ditambahkan ke keranjang.
            <a href="<?= $baseUrl ?>/index.php?page=keranjang" style="font-weight:700; color:#5C161E;">Lihat Keranjang &rarr;</a>
        </p>
    <?php endif; ?>

    <!-- Toolbar: Filter Pill Kategori (Kiri) & Pencarian (Kanan) -->
    <div class="rp-toolbar">
        <div class="rp-pills">
            <a href="<?= $baseUrl ?>/index.php?page=katalog<?= $keyword !== '' ? '&q=' . urlencode($keyword) : '' ?>"
                class="rp-pill <?= $aktifKategori === '' ? 'active' : '' ?>">
                Semua
            </a>
            <?php foreach ($kategoris as $kat): ?>
                <a href="<?= $baseUrl ?>/index.php?page=katalog&kategori=<?= urlencode($kat['id_kategori']) ?><?= $keyword !== '' ? '&q=' . urlencode($keyword) : '' ?>"
                    class="rp-pill <?= $aktifKategori === $kat['id_kategori'] ? 'active' : '' ?>">
                    <?= htmlspecialchars($kat['nama_kategori'], ENT_QUOTES, 'UTF-8') ?>
                </a>
            <?php endforeach; ?>
        </div>

        <form method="get" action="<?= $baseUrl ?>/index.php" class="rp-search-form">
            <input type="hidden" name="page" value="katalog">
            <?php if ($aktifKategori !== ''): ?>
                <input type="hidden" name="kategori" value="<?= htmlspecialchars($aktifKategori, ENT_QUOTES, 'UTF-8') ?>">
            <?php endif; ?>
            <input type="search" name="q" value="<?= htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8') ?>" placeholder="Cari produk...">
            <button type="submit" aria-label="Cari">&#128269;</button>
        </form>
    </div>

    <!-- Grid Kartu Produk 4 Kolom -->
    <?php if (empty($items)): ?>
        <div style="text-align:center; padding:48px 16px; background:#FFFFFF; border:1px solid #E6DCD3; border-radius:12px;">
            <?php if (!empty($saranPencarian)): ?>
                <p>Mungkin maksud Anda:
                    <a href="<?= $baseUrl ?>/index.php?page=katalog&q=<?= urlencode($saranPencarian) ?>" style="color:#5C161E; font-weight:700;">
                        <?= htmlspecialchars($saranPencarian, ENT_QUOTES, 'UTF-8') ?>
                    </a>?
                </p>
            <?php endif; ?>
            <p style="color:#75655E; margin:0;">Belum ada kostum atau peralatan yang sesuai.</p>
        </div>
    <?php else: ?>
        <div class="rp-product-grid">
            <?php foreach ($items as $item): ?>
                <?php
                $tersedia = (int)($item['jumlah_tersedia'] ?? 0);
                $fotoSrc  = $baseUrl . '/assets/uploads/' . htmlspecialchars($item['foto'] ?: 'default.png', ENT_QUOTES, 'UTF-8');
                ?>
                <article class="rp-card">
                    <a href="<?= $baseUrl ?>/index.php?page=inventaris-detail&id=<?= urlencode($item['id_barang']) ?>" class="rp-card-img-wrap">
                        <img src="<?= $fotoSrc ?>"
                            alt="<?= htmlspecialchars($item['nama_barang'], ENT_QUOTES, 'UTF-8') ?>"
                            onerror="this.style.display='none'">
                    </a>

                    <div class="rp-card-body">
                        <a href="<?= $baseUrl ?>/index.php?page=inventaris-detail&id=<?= urlencode($item['id_barang']) ?>" class="rp-card-title">
                            <?= htmlspecialchars($item['nama_barang'], ENT_QUOTES, 'UTF-8') ?>
                        </a>

                        <p class="rp-card-price">
                            Rp <?= number_format((float)($item['harga_sewa'] ?? 0), 0, ',', '.') ?> <span>/ hari</span>
                        </p>

                        <div style="margin-top:auto;">
                            <?php if ($tersedia > 0): ?>
                                <form method="post" action="<?= $baseUrl ?>/index.php?action=keranjang-tambah">
                                    <input type="hidden" name="id_barang" value="<?= htmlspecialchars($item['id_barang'], ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="jml_dipinjam" value="1">
                                    <input type="hidden" name="redirect_to" value="katalog">
                                    <button type="submit" class="rp-btn-primary">+ Keranjang</button>
                                </form>
                            <?php else: ?>
                                <button type="button" class="rp-btn-disabled" disabled>Stok Habis</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>