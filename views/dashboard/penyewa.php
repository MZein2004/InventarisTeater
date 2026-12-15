<?php
$pageTitle  = 'Dashboard Penyewa - Ruang Peran';
$activeMenu = 'dashboard';
$namaUser   = (string)($_SESSION['nama'] ?? 'Sobat Panggung');
$userStats  = $userStats ?? ['aktif' => 0, 'menunggu' => 0, 'riwayat' => 0];

require __DIR__ . '/../layouts/header.php';
?>

<section class="rp-hero" style="min-height: 300px; background-image: linear-gradient(90deg, rgba(20,5,4,0.90) 0%, rgba(20,5,4,0.68) 60%, rgba(20,5,4,0.28) 100%), url('<?= $baseUrl ?>/assets/images/hero-teater.png');">
    <div class="rp-hero-inner" style="padding: 44px 24px;">
        <div class="rp-hero-content">
            <span class="rp-hero-eyebrow">AREA PENYEWA</span>
            <h1 style="font-size: clamp(28px, 3.6vw, 42px);">Selamat Datang, <?= htmlspecialchars($namaUser, ENT_QUOTES, 'UTF-8') ?></h1>
            <p>Pantau pengajuan penyewaan kostum dan properti teater Anda, unggah bukti pembayaran, serta kelola riwayat transaksi.</p>
            <div style="display:flex; flex-wrap:wrap; gap:12px;">
                <a href="<?= $baseUrl ?>/index.php?page=katalog" class="rp-hero-cta" style="padding:12px 24px; font-size:14px;">
                    Jelajahi Katalog <span>&rarr;</span>
                </a>
                <a href="<?= $baseUrl ?>/index.php?page=penyewaan-saya" class="rp-btn-outline" style="border-radius:999px; background:rgba(255,255,255,0.12); color:#FFFFFF; border-color:rgba(255,255,255,0.35);">
                    Riwayat Penyewaan
                </a>
            </div>
        </div>
    </div>
</section>

<div class="rp-container" style="padding-top: 32px;">
    <section class="rp-inv-stats-3" aria-label="Statistik Penyewaan Saya">
        <article class="rp-inv-stat-card is-featured">
            <div class="rp-inv-stat-top">
                <span>Penyewaan aktif</span>
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                    <polyline points="20 6 9 17 4 12" />
                </svg>
            </div>
            <strong class="rp-inv-stat-num"><?= (int)$userStats['aktif'] ?></strong>
            <span class="rp-inv-stat-hint">Sedang disewa / disetujui</span>
        </article>

        <article class="rp-inv-stat-card">
            <div class="rp-inv-stat-top">
                <span>Menunggu persetujuan</span>
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <circle cx="12" cy="12" r="9" />
                    <polyline points="12 7 12 12 15 14" />
                </svg>
            </div>
            <strong class="rp-inv-stat-num"><?= (int)$userStats['menunggu'] ?></strong>
            <span class="rp-inv-stat-hint">Dalam peninjauan admin</span>
        </article>

        <article class="rp-inv-stat-card">
            <div class="rp-inv-stat-top">
                <span>Total riwayat transaksi</span>
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2" />
                    <rect x="9" y="3" width="6" height="4" rx="1" />
                </svg>
            </div>
            <strong class="rp-inv-stat-num"><?= (int)$userStats['riwayat'] ?></strong>
            <span class="rp-inv-stat-hint">Seluruh pengajuan tercatat</span>
        </article>
    </section>

    <section class="rp-form-section" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px;">
        <div>
            <h2 class="rp-section-heading" style="margin-bottom:4px;">Akses Cepat Akun</h2>
            <p style="margin:0; font-size:13.5px; color:var(--rp-muted);">Kelola transaksi penyewaan, cek tagihan denda, atau perbarui data kontak Anda.</p>
        </div>

        <div style="display:flex; flex-wrap:wrap; gap:10px;">
            <a href="<?= $baseUrl ?>/index.php?page=penyewaan-saya" class="rp-btn-outline">Penyewaan Saya</a>
            <a href="<?= $baseUrl ?>/index.php?page=denda" class="rp-btn-outline">Tagihan Denda</a>
            <a href="<?= $baseUrl ?>/index.php?page=profil" class="rp-btn-outline">Profil Akun</a>
        </div>
    </section>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>