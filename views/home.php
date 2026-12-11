<?php
$pageTitle  = 'Beranda - Ruang Peran';
$activeMenu = 'home';

require __DIR__ . '/layouts/header.php';
?>

<!-- 1. HERO BANNER -->
<section class="rp-hero" style="background-image: linear-gradient(90deg, rgba(20,5,4,0.88) 0%, rgba(20,5,4,0.62) 55%, rgba(20,5,4,0.20) 100%), url('<?= $baseUrl ?>/assets/images/hero-teater.png');">
    <div class="rp-hero-inner">
        <div class="rp-hero-content">
            <span class="rp-hero-eyebrow">KOLEKSI PANGGUNG &amp; TEATER</span>
            <h1>Sewa Kostum &amp;<br>Peralatan Teater<br><em>dengan Mudah</em></h1>
            <p>Dukung kreativitas panggungmu dengan koleksi kostum dan properti teater terawat, cek stok real-time, dan ajukan penyewaan secara praktis.</p>
            <a href="<?= $baseUrl ?>/index.php?page=katalog" class="rp-hero-cta">
                Mulai Sewa Sekarang <span>&rarr;</span>
            </a>
        </div>
    </div>
</section>

<!-- 2. KATEGORI UNGGULAN (5 KARTU) -->
<section class="rp-home-section">
    <div class="rp-home-wrap">
        <div class="rp-section-head">
            <h2>Kategori Unggulan</h2>
            <a href="<?= $baseUrl ?>/index.php?page=katalog" class="rp-link-more">Lihat Semua &rarr;</a>
        </div>

        <div class="rp-kat-grid">
            <a href="<?= $baseUrl ?>/index.php?page=katalog&q=Tradisional" class="rp-kat-card">
                <img src="<?= $baseUrl ?>/assets/images/kat-tradisional.png" alt="Kostum Tradisional">
                <span>Kostum<br>Tradisional</span>
            </a>
            <a href="<?= $baseUrl ?>/index.php?page=katalog&q=Modern" class="rp-kat-card">
                <img src="<?= $baseUrl ?>/assets/images/kat-modern.png" alt="Kostum Modern">
                <span>Kostum<br>Modern</span>
            </a>
            <a href="<?= $baseUrl ?>/index.php?page=katalog&q=Properti" class="rp-kat-card">
                <img src="<?= $baseUrl ?>/assets/images/kat-properti.png" alt="Properti Panggung">
                <span>Properti<br>Panggung</span>
            </a>
            <a href="<?= $baseUrl ?>/index.php?page=katalog&q=Aksesori" class="rp-kat-card">
                <img src="<?= $baseUrl ?>/assets/images/kat-aksesori.png" alt="Aksesori Teater">
                <span>Aksesori<br>Teater</span>
            </a>
            <a href="<?= $baseUrl ?>/index.php?page=katalog&q=Peralatan" class="rp-kat-card">
                <img src="<?= $baseUrl ?>/assets/images/kat-peralatan.png" alt="Peralatan Teater">
                <span>Peralatan<br>Teater</span>
            </a>
        </div>
    </div>
</section>

<!-- 3. KOLEKSI UNGGULAN (DINAMIS DARI DATABASE) -->
<section class="rp-home-section rp-bg-cream-alt">
    <div class="rp-home-wrap">
        <div class="rp-section-head">
            <h2>Koleksi Pilihan</h2>
            <a href="<?= $baseUrl ?>/index.php?page=katalog" class="rp-link-more">Semua Koleksi &rarr;</a>
        </div>

        <?php if (!empty($featuredItems)): ?>
            <div class="rp-product-grid">
                <?php foreach ($featuredItems as $brg): ?>
                    <?php
                    $stokTersedia = (int)($brg['jumlah_tersedia'] ?? $brg['jumlah_stok'] ?? 0);
                    $fotoSrc      = $baseUrl . '/assets/uploads/' . htmlspecialchars($brg['foto'] ?: 'default.png', ENT_QUOTES, 'UTF-8');
                    ?>
                    <article class="rp-card rp-card-hover">
                        <a href="<?= $baseUrl ?>/index.php?page=detail&id=<?= urlencode($brg['id_barang']) ?>" class="rp-card-img-wrap">
                            <img src="<?= $fotoSrc ?>" alt="<?= htmlspecialchars($brg['nama_barang'] ?? $brg['deskripsi'], ENT_QUOTES, 'UTF-8') ?>" onerror="this.style.visibility='hidden'">
                        </a>
                        <div class="rp-card-body">
                            <a href="<?= $baseUrl ?>/index.php?page=detail&id=<?= urlencode($brg['id_barang']) ?>" class="rp-card-title">
                                <?= htmlspecialchars($brg['nama_barang'] ?? $brg['deskripsi'], ENT_QUOTES, 'UTF-8') ?>
                            </a>
                            <p class="rp-card-price">
                                Rp <?= number_format((float)$brg['harga_sewa'], 0, ',', '.') ?> <span>/ hari</span>
                            </p>
                            <div class="rp-card-meta-row">
                                <span class="rp-dot-status <?= $stokTersedia > 0 ? 'ready' : 'empty' ?>">
                                    <i></i> <?= $stokTersedia > 0 ? "Tersedia ({$stokTersedia})" : 'Habis' ?>
                                </span>
                                <a href="<?= $baseUrl ?>/index.php?page=detail&id=<?= urlencode($brg['id_barang']) ?>" class="rp-card-detail-link">Detail &rarr;</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p style="color:var(--rp-muted);">Koleksi katalog sedang disiapkan. <a href="<?= $baseUrl ?>/index.php?page=katalog">Buka halaman katalog &rarr;</a></p>
        <?php endif; ?>
    </div>
</section>

<!-- 4. TENTANG LAYANAN KAMI -->
<section id="tentang" class="rp-about-banner" style="background-image: linear-gradient(90deg, rgba(29,11,9,0.88) 0%, rgba(29,11,9,0.68) 55%, rgba(29,11,9,0.22) 100%), url('<?= $baseUrl ?>/assets/images/banner-tentang.png');">
    <div class="rp-home-wrap">
        <div class="rp-about-content">
            <h2>Tentang Layanan Kami</h2>
            <h3>Lebih dari Sekadar Kostum —<br>Kunci Keberhasilan Penampilanmu.</h3>
            <p>Ruang Peran membantu kelompok teater, mahasiswa, dan kreator panggung mengelola pendataan serta penyewaan kostum dan properti secara transparan dan terjadwal.</p>
            <a href="<?= $baseUrl ?>/index.php?page=katalog" class="rp-hero-cta" style="padding: 12px 24px; font-size: 14px;">
                Jelajahi Katalog <span>&rarr;</span>
            </a>
        </div>
    </div>
</section>

<!-- 5. BAGAIMANA CARA KERJANYA -->
<section id="cara-kerja" class="rp-home-section rp-bg-cream-alt">
    <div class="rp-home-wrap">
        <div class="rp-section-head">
            <h2>Bagaimana Cara Kerjanya?</h2>
            <a href="<?= $baseUrl ?>/index.php?page=keranjang" class="rp-link-more">Mulai Pengajuan &rarr;</a>
        </div>

        <div class="rp-steps-grid">
            <div class="rp-step-item">
                <span class="rp-step-num">1</span>
                <div>
                    <h3>Jelajahi</h3>
                    <p>Temukan kostum atau properti yang sesuai dengan kebutuhan karakter panggung.</p>
                </div>
            </div>
            <div class="rp-step-item">
                <span class="rp-step-num">2</span>
                <div>
                    <h3>Pilih</h3>
                    <p>Tentukan ukuran, jumlah unit, serta tanggal rencana penyewaan dan pengembalian.</p>
                </div>
            </div>
            <div class="rp-step-item">
                <span class="rp-step-num">3</span>
                <div>
                    <h3>Ajukan &amp; Bayar</h3>
                    <p>Kirim pengajuan sewa melalui keranjang dan unggah bukti pembayaran untuk verifikasi admin.</p>
                </div>
            </div>
            <div class="rp-step-item">
                <span class="rp-step-num">4</span>
                <div>
                    <h3>Tampil &amp; Kembalikan</h3>
                    <p>Gunakan perlengkapan di panggung dan kembalikan tepat waktu dalam kondisi baik.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/layouts/footer.php'; ?>