<?php
$baseUrl     = $baseUrl ?? rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
$pageTitle   = $pageTitle ?? 'Ruang Peran - Sewa Kostum & Properti Teater';
$activeMenu  = $activeMenu ?? '';
$isLoggedIn  = isset($_SESSION['id_pengguna']);
$userRole    = $_SESSION['role'] ?? '';
$userName    = $_SESSION['nama'] ?? 'Pengguna';

$cartCount = 0;
if (!empty($_SESSION['keranjang']) && is_array($_SESSION['keranjang'])) {
    foreach ($_SESSION['keranjang'] as $itemCart) {
        $cartCount += is_array($itemCart)
            ? max(0, (int)($itemCart['qty'] ?? 1))
            : max(0, (int)$itemCart);
    }
}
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
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/ruang-peran.css?v=<?= filemtime(__DIR__ . '/../../assets/css/ruang-peran.css') ?>">
</head>

<body class="rp-public-body">

    <header class="rp-navbar rp-navbar-glass">
        <div class="rp-navbar-inner">
            <a href="<?= $baseUrl ?>/index.php?page=home" class="rp-brand">
                <img src="<?= $baseUrl ?>/assets/images/logo-ruang-peran.png"
                    alt="Ruang Peran"
                    class="rp-brand-img"
                    onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-flex';">
                <span class="rp-brand-fallback rp-u-display-none">
                    <span class="rp-brand-badge">🎭</span> Ruang Peran
                </span>
            </a>

            <nav aria-label="Navigasi Utama">
                <ul class="rp-nav-links" id="rpMenuUtama">
                    <?php if ($userRole === 'admin'): ?>
                        <li><a href="<?= $baseUrl ?>/index.php?page=dashboard" class="<?= $activeMenu === 'dashboard' ? 'active' : '' ?>">Dashboard</a></li>
                        <li><a href="<?= $baseUrl ?>/index.php?page=inventaris" class="<?= $activeMenu === 'inventaris' ? 'active' : '' ?>">Inventaris</a></li>
                        <li><a href="<?= $baseUrl ?>/index.php?page=penyewaan" class="<?= $activeMenu === 'penyewaan' ? 'active' : '' ?>">Penyewaan</a></li>
                        <li><a href="<?= $baseUrl ?>/index.php?page=pengembalian" class="<?= $activeMenu === 'pengembalian' ? 'active' : '' ?>">Pengembalian</a></li>
                        <li><a href="<?= $baseUrl ?>/index.php?page=denda" class="<?= $activeMenu === 'denda' ? 'active' : '' ?>">Denda</a></li>
                        <li><a href="<?= $baseUrl ?>/index.php?page=laporan" class="<?= $activeMenu === 'laporan' ? 'active' : '' ?>">Laporan</a></li>
                        <li><a href="<?= $baseUrl ?>/index.php?page=pengguna" class="<?= $activeMenu === 'pengguna' ? 'active' : '' ?>">Pengguna</a></li>
                    <?php else: ?>
                        <li><a href="<?= $baseUrl ?>/index.php?page=home" class="<?= $activeMenu === 'home' ? 'active' : '' ?>">Beranda</a></li>
                        <li><a href="<?= $baseUrl ?>/index.php?page=katalog" class="<?= $activeMenu === 'katalog' ? 'active' : '' ?>">Katalog</a></li>
                        <?php if ($isLoggedIn): ?>
                            <li><a href="<?= $baseUrl ?>/index.php?page=penyewaan-saya" class="<?= $activeMenu === 'penyewaan-saya' ? 'active' : '' ?>">Pesanan Saya</a></li>
                        <?php endif; ?>
                        <li><a href="<?= $baseUrl ?>/index.php?page=home#tentang">Tentang</a></li>
                        <li><a href="<?= $baseUrl ?>/index.php?page=home#cara-kerja">Cara Sewa</a></li>
                        <li><a href="#rpFooter">Kontak</a></li>
                    <?php endif; ?>
                </ul>
            </nav>

            <div class="rp-nav-actions">
                <?php if ($userRole !== 'admin'): ?>
                    <a href="<?= $baseUrl ?>/index.php?page=keranjang" class="rp-icon-btn" aria-label="Keranjang Penyewaan" title="Keranjang">
                        <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                            <path d="M3 4h2.5l2.2 11h10.6l2-8H6.5" />
                            <circle cx="9.5" cy="19.5" r="1.4" />
                            <circle cx="17" cy="19.5" r="1.4" />
                        </svg>
                        <?php if ($cartCount > 0): ?>
                            <span class="rp-cart-badge"><?= $cartCount ?></span>
                        <?php endif; ?>
                    </a>
                <?php endif; ?>

                <?php if ($isLoggedIn): ?>
                    <div class="rp-user-menu">
                        <a href="<?= $baseUrl ?>/index.php?page=<?= $userRole === 'admin' ? 'dashboard' : 'profil' ?>"
                            title="<?= $userRole === 'admin' ? 'Ke Dashboard' : 'Profil Saya' ?>">
                            <?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>
                        </a>
                        <form method="post" action="<?= $baseUrl ?>/index.php?action=logout" class="rp-u-margin-0">
                            <button type="submit" class="rp-nav-logout">Keluar</button>
                        </form>
                    </div>
                <?php else: ?>
                    <a href="<?= $baseUrl ?>/index.php?page=login" class="rp-nav-login-btn">Masuk</a>
                <?php endif; ?>

                <button type="button" class="rp-icon-btn rp-hamburger" id="rpTombolMenu" aria-label="Buka menu" aria-expanded="false">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M4 7h16M4 12h16M4 17h16" />
                    </svg>
                </button>
            </div>
        </div>
    </header>

    <main class="rp-main-content">