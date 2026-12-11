<?php
$baseUrl      = $baseUrl ?? rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
$pageTitle    = $pageTitle ?? 'Ringkasan operasional - Ruang Peran';
$pageSubtitle = $pageSubtitle ?? '';
$activeMenu   = $activeMenu ?? 'dashboard';
$pendingCount = (int)($pendingCount ?? 0);
$adminName    = (string)($_SESSION['nama'] ?? 'Admin Teater');
$adminInitial = strtoupper(mb_substr(trim($adminName), 0, 1)) ?: 'A';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" type="image/png" href="<?= $baseUrl ?>/assets/images/favicon-ruang-peran.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/ruang-peran.css">
</head>

<body class="rp-admin-body">
    <div class="rp-admin-shell">
        <!-- Overlay Mobile -->
        <div class="rp-admin-backdrop" id="rpAdminBackdrop"></div>

        <!-- SIDEBAR ADMIN -->
        <aside class="rp-admin-sidebar" id="rpAdminSidebar" aria-label="Navigasi Panel Admin">
            <div class="rp-admin-brand">
                <a href="<?= $baseUrl ?>/index.php?page=dashboard" class="rp-admin-brand-link">
                    <span class="rp-admin-monogram">RP</span>
                    <div>
                        <strong class="rp-admin-brand-title">Ruang Peran</strong>
                        <span class="rp-admin-brand-sub">ADMIN PANEL</span>
                    </div>
                </a>
                <button type="button" class="rp-admin-close-btn" id="rpAdminCloseBtn" aria-label="Tutup menu">&times;</button>
            </div>

            <nav class="rp-admin-nav">
                <a href="<?= $baseUrl ?>/index.php?page=dashboard"
                    class="rp-admin-nav-item <?= $activeMenu === 'dashboard' ? 'is-active' : '' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                        <rect x="3" y="3" width="7" height="7" rx="1.5" />
                        <rect x="14" y="3" width="7" height="7" rx="1.5" />
                        <rect x="3" y="14" width="7" height="7" rx="1.5" />
                        <rect x="14" y="14" width="7" height="7" rx="1.5" />
                    </svg>
                    <span>Ringkasan</span>
                </a>

                <a href="<?= $baseUrl ?>/index.php?page=inventaris"
                    class="rp-admin-nav-item <?= $activeMenu === 'inventaris' ? 'is-active' : '' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                        <path d="M21 8l-9-5-9 5v8l9 5 9-5V8z" />
                        <path d="M3.3 7.3L12 12l8.7-4.7M12 22V12" />
                    </svg>
                    <span>Inventaris</span>
                </a>

                <a href="<?= $baseUrl ?>/index.php?page=penyewaan"
                    class="rp-admin-nav-item <?= $activeMenu === 'penyewaan' ? 'is-active' : '' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                        <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2" />
                        <rect x="9" y="3" width="6" height="4" rx="1" />
                        <path d="M9 12h6M9 16h4" />
                    </svg>
                    <span>Penyewaan</span>
                    <?php if ($pendingCount > 0): ?>
                        <span class="rp-admin-nav-badge"><?= $pendingCount ?></span>
                    <?php endif; ?>
                </a>

                <a href="<?= $baseUrl ?>/index.php?page=pengembalian"
                    class="rp-admin-nav-item <?= $activeMenu === 'pengembalian' ? 'is-active' : '' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                        <path d="M3 12a9 9 0 1 0 3-6.7L3 8" />
                        <path d="M3 3v5h5" />
                    </svg>
                    <span>Pengembalian</span>
                </a>

                <a href="<?= $baseUrl ?>/index.php?page=denda"
                    class="rp-admin-nav-item <?= $activeMenu === 'denda' ? 'is-active' : '' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                        <circle cx="12" cy="12" r="9" />
                        <path d="M12 8v4M12 16h.01" />
                    </svg>
                    <span>Denda</span>
                </a>

                <a href="<?= $baseUrl ?>/index.php?page=pengguna"
                    class="rp-admin-nav-item <?= $activeMenu === 'pengguna' ? 'is-active' : '' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                        <circle cx="9" cy="7" r="4" />
                        <path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
                    </svg>
                    <span>Pengguna</span>
                </a>

                <a href="<?= $baseUrl ?>/index.php?page=laporan"
                    class="rp-admin-nav-item <?= $activeMenu === 'laporan' ? 'is-active' : '' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                        <path d="M18 20V10M12 20V4M6 20v-6" />
                    </svg>
                    <span>Laporan</span>
                </a>
            </nav>

            <!-- PANEL PROFIL ADMIN TERBUKA -->
            <div class="rp-admin-profile-box">
                <div class="rp-admin-profile-head">
                    <span class="rp-admin-avatar"><?= htmlspecialchars($adminInitial, ENT_QUOTES, 'UTF-8') ?></span>
                    <div class="rp-admin-profile-meta">
                        <strong><?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></strong>
                        <span>Administrator</span>
                    </div>
                </div>
                <div class="rp-admin-profile-actions">
                    <a href="<?= $baseUrl ?>/index.php?page=profil" class="rp-admin-profile-link">Profil Saya</a>
                    <a href="<?= $baseUrl ?>/index.php?page=home" class="rp-admin-profile-link">Katalog Publik</a>
                    <a href="<?= $baseUrl ?>/index.php?action=logout" class="rp-admin-profile-link is-danger">Keluar</a>
                </div>
            </div>
        </aside>

        <!-- AREA KONTEN UTAMA -->
        <div class="rp-admin-main">
            <header class="rp-admin-topbar">
                <div class="rp-admin-topbar-left">
                    <button type="button" class="rp-admin-burger" id="rpAdminOpenBtn" aria-label="Buka menu navigasi">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M4 7h16M4 12h16M4 17h16" />
                        </svg>
                    </button>
                    <div>
                        <h1 class="rp-admin-page-title"><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></h1>
                        <?php if ($pageSubtitle !== ''): ?>
                            <p class="rp-admin-page-sub"><?= htmlspecialchars($pageSubtitle, ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="rp-admin-topbar-actions">
                    <a href="<?= $baseUrl ?>/index.php?page=penyewaan" class="rp-btn-outline">
                        Kelola Penyewaan
                    </a>
                    <a href="<?= $baseUrl ?>/index.php?page=inventaris-create" class="rp-btn-primary" style="width:auto;">
                        + Tambah Barang
                    </a>
                </div>
            </header>

            <main class="rp-admin-content">