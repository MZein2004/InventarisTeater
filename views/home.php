<!-- views/home.php -->
<?php
$pageTitle     = 'StageWear - Bring Your Character to Life';
$activeMenu    = 'home';
$kategoris     = $kategoris ?? [];
$featuredItems = $featuredItems ?? [];

require __DIR__ . '/layouts/header.php';
?>

<section id="hero">
    <h1>Bring Your Character to Life</h1>
    <p>Sewa kostum dan properti teater premium untuk penampilan terbaik Anda.</p>
    <a href="<?= $baseUrl ?>/index.php?page=katalog">Explore Costumes</a>
    <a href="<?= $baseUrl ?>/index.php?page=katalog">Discover Our Collection</a>
</section>

<hr>

<section id="categories">
    <h2>Featured Categories</h2>
    <a href="<?= $baseUrl ?>/index.php?page=katalog">View All Categories</a>
    <ul>
        <?php foreach ($kategoris as $kat): ?>
            <li>
                <a href="<?= $baseUrl ?>/index.php?page=katalog&kategori=<?= urlencode($kat['id_kategori']) ?>">
                    <strong><?= htmlspecialchars($kat['nama_kategori'], ENT_QUOTES, 'UTF-8') ?></strong>
                    (<?= (int)$kat['jumlah_barang'] ?> item)
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</section>

<hr>

<section id="featured-collection">
    <h2>Featured Collection</h2>
    <a href="<?= $baseUrl ?>/index.php?page=katalog">View All</a>

    <?php if (empty($featuredItems)): ?>
        <p>Belum ada koleksi kostum yang tersedia.</p>
    <?php else: ?>
        <div>
            <?php foreach ($featuredItems as $item): ?>
                <article>
                    <a href="<?= $baseUrl ?>/index.php?page=inventaris-detail&id=<?= urlencode($item['id_barang']) ?>">
                        <img src="<?= $baseUrl ?>/assets/uploads/<?= htmlspecialchars($item['foto'] ?: 'default.png', ENT_QUOTES, 'UTF-8') ?>"
                            alt="<?= htmlspecialchars($item['nama_barang'], ENT_QUOTES, 'UTF-8') ?>" width="180">
                        <h3><?= htmlspecialchars($item['nama_barang'], ENT_QUOTES, 'UTF-8') ?></h3>
                    </a>
                    <p>Rp <?= number_format((float)($item['harga_sewa'] ?? 0), 0, ',', '.') ?> / hari</p>
                    <p>Tersedia (<?= (int)$item['jumlah_tersedia'] ?> unit)</p>
                    <a href="<?= $baseUrl ?>/index.php?page=inventaris-detail&id=<?= urlencode($item['id_barang']) ?>">Detail</a>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<hr>

<section id="about">
    <h2>About Our Service</h2>
    <h3>More than just costumes — it's the key to your performance.</h3>
    <p>StageWear hadir untuk mendukung setiap pertunjukan dengan kostum berkualitas tinggi, properti lengkap, dan layanan penyewaan yang mudah.</p>
</section>

<hr>

<section id="how-it-works">
    <h2>How It Works?</h2>
    <ol>
        <li><strong>1. Explore</strong> — Temukan kostum dan properti yang sesuai dengan karakter Anda.</li>
        <li><strong>2. Select</strong> — Pilih ukuran, jumlah unit, dan periode tanggal sewa.</li>
        <li><strong>3. Rent</strong> — Ajukan penyewaan dan unggah bukti pembayaran transfer.</li>
        <li><strong>4. Perform</strong> — Gunakan kostum untuk pertunjukan dan kembalikan sesuai jadwal.</li>
    </ol>
</section>

<hr>

<section id="cta-bottom">
    <h2>Find Your Perfect Costume Today</h2>
    <p>Siap untuk tampil di panggung dengan gaya terbaik?</p>
    <a href="<?= $baseUrl ?>/index.php?page=katalog">Explore Now</a>
</section>

<?php require __DIR__ . '/layouts/footer.php'; ?>