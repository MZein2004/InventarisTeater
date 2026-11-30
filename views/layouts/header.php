<!-- views/layouts/header.php -->
<?php
$baseUrl        = $baseUrl ?? rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
$pageTitle      = $pageTitle ?? 'StageWear - Penyewaan Kostum & Properti Teater';
$pageSubtitle   = $pageSubtitle ?? '';
$activeMenu     = $activeMenu ?? '';

$isLoggedIn     = isset($_SESSION['id_pengguna']);
$role           = $isLoggedIn ? ($_SESSION['role'] ?? 'peminjam') : 'guest';
$namaUser       = $isLoggedIn ? ($_SESSION['nama'] ?? 'Pengguna') : 'Pengunjung';
$totalKeranjang = array_sum($_SESSION['keranjang'] ?? []);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
</head>

<body>

    <?php if ($role === 'admin'): ?>
        <aside>
            <a href="<?= $baseUrl ?>/index.php"><strong>StageWear Admin</strong></a>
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
    <?php else: ?>
        <header>
            <div>
                <a href="<?= $baseUrl ?>/index.php?page=home"><strong>StageWear</strong></a>
            </div>

            <nav aria-label="Navigasi Publik">
                <ul>
                    <li><a href="<?= $baseUrl ?>/index.php?page=home">Home</a></li>
                    <li><a href="<?= $baseUrl ?>/index.php?page=katalog">Catalog</a></li>
                    <li><a href="<?= $baseUrl ?>/index.php?page=home#categories">Categories</a></li>
                    <li><a href="<?= $baseUrl ?>/index.php?page=home#about">About</a></li>
                    <li><a href="<?= $baseUrl ?>/index.php?page=home#contact">Contact</a></li>
                </ul>
            </nav>

            <div>
                <form method="get" action="<?= $baseUrl ?>/index.php">
                    <input type="hidden" name="page" value="katalog">
                    <input type="search" name="q" placeholder="Cari kostum...">
                    <button type="submit">Cari</button>
                </form>

                <a href="<?= $baseUrl ?>/index.php?page=keranjang">
                    Keranjang (<?= (int)$totalKeranjang ?>)
                </a>

                <?php if ($isLoggedIn): ?>
                    <span>Halo, <strong><?= htmlspecialchars($namaUser, ENT_QUOTES, 'UTF-8') ?></strong></span>
                    <a href="<?= $baseUrl ?>/index.php?page=dashboard">Dashboard</a>
                    <a href="<?= $baseUrl ?>/index.php?page=peminjaman-saya">Peminjaman Saya</a>
                    <a href="<?= $baseUrl ?>/index.php?page=denda">Denda</a>
                    <a href="<?= $baseUrl ?>/index.php?page=profil">Profil</a>
                    <a href="<?= $baseUrl ?>/index.php?action=logout">Logout</a>
                <?php else: ?>
                    <a href="<?= $baseUrl ?>/index.php?page=login">Masuk</a>
                    <a href="<?= $baseUrl ?>/index.php?page=register">Daftar</a>
                <?php endif; ?>
            </div>
        </header>
    <?php endif; ?>

    <main>