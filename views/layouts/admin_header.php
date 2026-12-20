<?php
$baseUrl      = $baseUrl ?? rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
$pageTitle    = $pageTitle ?? 'Ringkasan operasional - Ruang Peran';
$pageSubtitle = $pageSubtitle ?? '';
$activeMenu   = $activeMenu ?? 'dashboard';
$pendingCount = (int)($pendingCount ?? 0);
$adminName    = (string)($_SESSION['nama'] ?? 'Administrator');

$menuLabels = [
    'dashboard'    => 'Ringkasan',
    'inventaris'   => 'Inventaris',
    'kategori'     => 'Kategori',
    'penyewaan'    => 'Penyewaan',
    'pengembalian' => 'Pengembalian',
    'denda'        => 'Denda',
    'pengguna'     => 'Pengguna',
    'laporan'      => 'Laporan',
];
$breadcrumbCurrent = $menuLabels[$activeMenu] ?? ucfirst($activeMenu);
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
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/ruang-peran.css">
</head>

<body class="rp-admin-body">
    <div class="rp-admin-shell">
        <!-- Overlay Mobile -->
        <div class="rp-admin-backdrop" id="rpAdminBackdrop"></div>

        <!-- SIDEBAR ADMIN -->
        <aside class="rp-admin-sidebar" id="rpAdminSidebar" aria-label="Navigasi Panel Admin">
            <div class="rp-admin-brand">
                <a href="<?= $baseUrl ?>/index.php?page=dashboard" class="rp-admin-brand-link rp-brand-lockup">
                    <span class="rp-brand-wordmark">Ruang<span>Peran</span></span>
                    <span class="rp-brand-tagline">Hidupkan Peran! Wujudkan Cerita!</span>
                </a>
                <button type="button" class="rp-admin-close-btn" id="rpAdminCloseBtn" aria-label="Tutup menu">&times;</button>
            </div>

            <nav class="rp-admin-nav">
                <span class="rp-admin-nav-section">UTAMA</span>
                <a href="<?= $baseUrl ?>/index.php?page=dashboard"
                    class="rp-admin-nav-item <?= $activeMenu === 'dashboard' ? 'is-active' : '' ?>">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                        <rect x="3" y="3" width="7" height="7" rx="1.5" />
                        <rect x="14" y="3" width="7" height="7" rx="1.5" />
                        <rect x="3" y="14" width="7" height="7" rx="1.5" />
                        <rect x="14" y="14" width="7" height="7" rx="1.5" />
                    </svg>
                    <span>Ringkasan</span>
                </a>

                <span class="rp-admin-nav-section">OPERASIONAL</span>
                <a href="<?= $baseUrl ?>/index.php?page=inventaris"
                    class="rp-admin-nav-item <?= $activeMenu === 'inventaris' ? 'is-active' : '' ?>">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                        <path d="M21 8l-9-5-9 5v8l9 5 9-5V8z" />
                        <path d="M3.3 7.3L12 12l8.7-4.7M12 22V12" />
                    </svg>
                    <span>Inventaris</span>
                </a>

                <a href="<?= $baseUrl ?>/index.php?page=kategori"
                    class="rp-admin-nav-item <?= $activeMenu === 'kategori' ? 'is-active' : '' ?>">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                        <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z" />
                        <line x1="7" y1="7" x2="7.01" y2="7" />
                    </svg>
                    <span>Kategori</span>
                </a>

                <a href="<?= $baseUrl ?>/index.php?page=penyewaan"
                    class="rp-admin-nav-item <?= $activeMenu === 'penyewaan' ? 'is-active' : '' ?>">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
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
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                        <path d="M3 12a9 9 0 1 0 3-6.7L3 8" />
                        <path d="M3 3v5h5" />
                    </svg>
                    <span>Pengembalian</span>
                </a>

                <a href="<?= $baseUrl ?>/index.php?page=denda"
                    class="rp-admin-nav-item <?= $activeMenu === 'denda' ? 'is-active' : '' ?>">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                        <circle cx="12" cy="12" r="9" />
                        <path d="M12 8v4M12 16h.01" />
                    </svg>
                    <span>Denda</span>
                </a>

                <span class="rp-admin-nav-section">ADMINISTRASI</span>
                <a href="<?= $baseUrl ?>/index.php?page=pengguna"
                    class="rp-admin-nav-item <?= $activeMenu === 'pengguna' ? 'is-active' : '' ?>">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                        <circle cx="9" cy="7" r="4" />
                        <path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
                    </svg>
                    <span>Pengguna</span>
                </a>

                <a href="<?= $baseUrl ?>/index.php?page=laporan"
                    class="rp-admin-nav-item <?= $activeMenu === 'laporan' ? 'is-active' : '' ?>">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                        <path d="M18 20V10M12 20V4M6 20v-6" />
                    </svg>
                    <span>Laporan</span>
                </a>
            </nav>

            <!-- Footer Sidebar -->
            <div class="rp-admin-side-bottom">
                <a href="<?= $baseUrl ?>/index.php?page=home" class="rp-admin-side-help">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3" />
                        <line x1="12" y1="17" x2="12.01" y2="17" />
                    </svg>
                    <span>Lihat Beranda Publik</span>
                </a>
                <div class="rp-admin-side-status">
                    <i class="rp-online-dot"></i>
                    <span>Ruang kerja admin</span>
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

                    <nav class="rp-admin-crumb" aria-label="Breadcrumb">
                        <span>Konsol admin</span>
                        <span class="rp-crumb-sep">/</span>
                        <strong><?= htmlspecialchars($breadcrumbCurrent, ENT_QUOTES, 'UTF-8') ?></strong>
                    </nav>
                </div>

                <div class="rp-admin-topbar-actions">
                    <a href="<?= $baseUrl ?>/index.php?page=penyewaan" class="rp-topbar-bell" title="Notifikasi Penyewaan">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9" />
                            <path d="M13.73 21a2 2 0 0 1-3.46 0" />
                        </svg>
                        <?php if ($pendingCount > 0): ?>
                            <span class="rp-bell-dot"></span>
                        <?php endif; ?>
                    </a>

                    <div class="rp-topbar-user-wrap">
                        <button type="button" class="rp-topbar-user-btn">
                            <span class="rp-topbar-user-icon">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                                    <circle cx="12" cy="7" r="4" />
                                </svg>
                            </span>
                            <span><?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></span>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="6 9 12 15 18 9" />
                            </svg>
                        </button>

                        <div class="rp-inv-dropdown rp-topbar-dropdown" id="rpTopUserMenu">
                            <a href="<?= $baseUrl ?>/index.php?page=profil">Profil Saya</a>
                            <a href="<?= $baseUrl ?>/index.php?page=home">Katalog Publik</a>
                            <form method="post" action="<?= $baseUrl ?>/index.php?action=logout" style="margin:0;">
                                <button type="submit" class="rp-inv-drop-btn is-danger rp-drop-danger">Keluar</button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <main class="rp-admin-content">