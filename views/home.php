<?php
$pageTitle  = 'Beranda - Ruang Peran';
$activeMenu = 'home';

require __DIR__ . '/layouts/header.php';

$kategoris = array_values($kategoris ?? []);

$gambarBawaan = [
    'kat-tradisional.png',
    'kat-modern.png',
    'kat-properti.png',
    'kat-aksesori.png',
    'kat-peralatan.png',
];

$petaGambar = [
    'tradisional' => 'kat-tradisional.png',
    'adat'        => 'kat-tradisional.png',
    'pakaian'     => 'kat-tradisional.png',
    'modern'      => 'kat-modern.png',
    'properti'    => 'kat-properti.png',
    'panggung'    => 'kat-properti.png',
    'aksesori'    => 'kat-aksesori.png',
    'topeng'      => 'kat-aksesori.png',
    'peralatan'   => 'kat-peralatan.png',
    'lampu'       => 'kat-peralatan.png',
];

$pilihGambarKategori = static function (string $namaKat, int $idx) use ($baseUrl, $gambarBawaan, $petaGambar): string {
    $namaLower = strtolower(trim($namaKat));
    foreach ($petaGambar as $kataKunci => $file) {
        if ($namaLower !== '' && str_contains($namaLower, $kataKunci)) {
            return $baseUrl . '/assets/images/' . $file;
        }
    }
    return $baseUrl . '/assets/images/' . $gambarBawaan[$idx % count($gambarBawaan)];
};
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

<!-- 2. KATEGORI UNGGULAN (DINAMIS DARI TABEL KATEGORI) -->
<section class="rp-home-section">
    <div class="rp-home-wrap">
        <div class="rp-section-head">
            <h2>Kategori Unggulan</h2>
            <a href="<?= $baseUrl ?>/index.php?page=katalog" class="rp-link-more">Lihat Semua &rarr;</a>
        </div>

        <?php if (!empty($kategoris)): ?>
            <div class="rp-kat-grid">
                <?php foreach ($kategoris as $idx => $kat): ?>
                    <?php
                    $idKat   = (string)$kat['id_kategori'];
                    $namaKat = (string)$kat['nama_kategori'];
                    $imgSrc  = $pilihGambarKategori($namaKat, $idx);
                    $linkKat = $baseUrl . '/index.php?page=katalog&kategori=' . urlencode($idKat);
                    ?>
                    <a href="<?= htmlspecialchars($linkKat, ENT_QUOTES, 'UTF-8') ?>" class="rp-kat-card">
                        <img src="<?= htmlspecialchars($imgSrc, ENT_QUOTES, 'UTF-8') ?>"
                            alt="<?= htmlspecialchars($namaKat, ENT_QUOTES, 'UTF-8') ?>">
                        <span><?= htmlspecialchars($namaKat, ENT_QUOTES, 'UTF-8') ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p style="color:var(--rp-muted);">Belum ada kategori aktif yang tersedia.</p>
        <?php endif; ?>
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
                    $stokTersedia   = (int)($brg['jumlah_tersedia'] ?? $brg['jumlah_stok'] ?? 0);
                    $kondisiBrg     = strtolower(trim((string)($brg['kondisi'] ?? '')));
                    $perluPerbaikan = in_array($kondisiBrg, ['dalam perbaikan', 'rusak'], true);
                    $siapSewa       = !$perluPerbaikan && $stokTersedia > 0;
                    $labelStatus    = $perluPerbaikan
                        ? (string)$brg['kondisi']
                        : ($stokTersedia > 0 ? "Tersedia ({$stokTersedia})" : 'Habis');
                    $detailUrl      = $baseUrl . '/index.php?page=inventaris-detail&id=' . urlencode((string)$brg['id_barang']);
                    $fotoSrc        = $baseUrl . '/assets/uploads/' . htmlspecialchars($brg['foto'] ?: 'default.png', ENT_QUOTES, 'UTF-8');
                    ?>
                    <article class="rp-card rp-card-hover">
                        <a href="<?= $detailUrl ?>" class="rp-card-img-wrap">
                            <img src="<?= $fotoSrc ?>" alt="<?= htmlspecialchars($brg['nama_barang'] ?? $brg['deskripsi'], ENT_QUOTES, 'UTF-8') ?>" onerror="this.style.visibility='hidden'">
                        </a>
                        <div class="rp-card-body">
                            <a href="<?= $detailUrl ?>" class="rp-card-title">
                                <?= htmlspecialchars($brg['nama_barang'] ?? $brg['deskripsi'], ENT_QUOTES, 'UTF-8') ?>
                            </a>
                            <p class="rp-card-price">
                                Rp <?= number_format((float)$brg['harga_sewa'], 0, ',', '.') ?> <span>/ hari</span>
                            </p>
                            <div class="rp-card-meta-row">
                                <span class="rp-dot-status <?= $siapSewa ? 'ready' : 'empty' ?>">
                                    <i></i> <?= htmlspecialchars($labelStatus, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <a href="<?= $detailUrl ?>" class="rp-card-detail-link">Detail &rarr;</a>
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
                    <p>Kirim pengajuan sewa melalui keranjang.</p>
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