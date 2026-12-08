<!-- views/layouts/header.php -->
<?php
$baseUrl        = $baseUrl ?? rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
$pageTitle      = $pageTitle ?? 'Ruang Peran - Sewa Kostum & Properti Teater';
$activeMenu     = $activeMenu ?? '';

$isLoggedIn     = isset($_SESSION['id_pengguna']);
$role           = $isLoggedIn ? ($_SESSION['role'] ?? 'peminjam') : 'guest';
$namaUser       = $isLoggedIn ? ($_SESSION['nama'] ?? 'Pengguna') : 'Pengunjung';
$totalKeranjang = array_sum($_SESSION['keranjang'] ?? []);
?>
<?php if ($role !== 'admin'): ?>
    <?php
    $cssPath = __DIR__ . '/../../assets/css/ruang-peran.css';
    $cssVer  = file_exists($cssPath) ? filemtime($cssPath) : time();
    ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/ruang-peran.css?v=<?= $cssVer ?>">
<?php endif; ?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>

    <?php if ($role !== 'admin'): ?>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/ruang-peran.css">
    <?php endif; ?>
</head>

<body class="<?= $role !== 'admin' ? 'rp-public-body' : '' ?>">

    <?php if ($role === 'admin'): ?>
        <aside>
            <a href="<?= $baseUrl ?>/index.php"><strong>Ruang Peran Admin</strong></a>
            <p>Admin: <strong><?= htmlspecialchars($namaUser, ENT_QUOTES, 'UTF-8') ?></strong></p>
            <nav aria-label="Navigasi Admin">
                <ul>
                    <li><a href="<?= $baseUrl ?>/index.php?page=dashboard">Dashboard</a></li>
                    <li><a href="<?= $baseUrl ?>/index.php?page=inventaris">Inventaris</a></li>
                    <li><a href="<?= $baseUrl ?>/index.php?page=kategori">Kategori</a></li>
                    <li><a href="<?= $baseUrl ?>/index.php?page=peminjaman">Peminjaman</a></li>
                    <li><a href="<?= $baseUrl ?>/index.php?page=pengembalian">Pengembalian</a></li>
                    <li><a href="<?= $baseUrl ?>/index.php?page=denda">Data Denda</a></li>
                    <li><a href="<?= $baseUrl ?>/index.php?page=pengguna">Pengguna</a></li>
                    <li><a href="<?= $baseUrl ?>/index.php?page=laporan">Laporan</a></li>
                    <li><a href="<?= $baseUrl ?>/index.php?action=logout">Logout</a></li>
                </ul>
            </nav>
        </aside>
        <main>
        <?php else: ?>
            <header class="rp-navbar">
                <div class="rp-navbar-inner">
                    <!-- Logo Brand -->
                    <a href="<?= $baseUrl ?>/index.php?page=home" class="rp-brand">
                        <span class="rp-brand-badge" aria-hidden="true">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M12 2L4 5v6.09c0 5.05 3.41 9.76 8 10.91 4.59-1.15 8-5.86 8-10.91V5l-8-3z" />
                            </svg>
                        </span>
                        <span>Ruang Peran</span>
                    </a>

                    <!-- Menu Navigasi Tengah -->
                    <ul class="rp-nav-links">
                        <li>
                            <a href="<?= $baseUrl ?>/index.php?page=home" class="<?= $activeMenu === 'home' ? 'active' : '' ?>">
                                Beranda
                            </a>
                        </li>
                        <li>
                            <a href="<?= $baseUrl ?>/index.php?page=katalog" class="<?= $activeMenu === 'katalog' ? 'active' : '' ?>">
                                Kategori
                            </a>
                        </li>
                        <li>
                            <a href="<?= $baseUrl ?>/index.php?page=home#about">Tentang</a>
                        </li>
                        <li>
                            <a href="<?= $baseUrl ?>/index.php?page=home#how-it-works">FAQ</a>
                        </li>
                    </ul>

                    <!-- Aksi Kanan: Cari, Keranjang, Masuk / Akun -->
                    <div class="rp-nav-actions">
                        <a href="<?= $baseUrl ?>/index.php?page=katalog" class="rp-icon-btn" title="Cari Kostum">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="11" cy="11" r="8"></circle>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                            </svg>
                        </a>

                        <a href="<?= $baseUrl ?>/index.php?page=keranjang" class="rp-icon-btn" title="Keranjang Sewa">
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="9" cy="21" r="1"></circle>
                                <circle cx="20" cy="21" r="1"></circle>
                                <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                            </svg>
                            <span class="rp-cart-badge"><?= (int)$totalKeranjang ?></span>
                        </a>

                        <?php if ($isLoggedIn): ?>
                            <div class="rp-user-menu">
                                <a href="<?= $baseUrl ?>/index.php?page=peminjaman-saya">Pesanan Saya</a>
                                <a href="<?= $baseUrl ?>/index.php?page=profil"><?= htmlspecialchars($namaUser, ENT_QUOTES, 'UTF-8') ?></a>
                                <a href="<?= $baseUrl ?>/index.php?action=logout" class="rp-nav-logout">Logout</a>
                            </div>
                        <?php else: ?>
                            <a href="<?= $baseUrl ?>/index.php?page=login" class="rp-nav-login-btn">Masuk</a>
                        <?php endif; ?>
                    </div>
                </div>
            </header>
            <main class="rp-main-content">
            <?php endif; ?>