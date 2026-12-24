<?php
$baseUrl = $baseUrl ?? rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
$errorMessage = $errorMessage ?? '';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - Ruang Peran</title>
    <link rel="icon" type="image/png" href="<?= $baseUrl ?>/assets/images/favicon-ruang-peran.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/ruang-peran.css?v=<?= filemtime(__DIR__ . '/../../assets/css/ruang-peran.css') ?>">
</head>

<body class="rp-auth-body">

    <header class="rp-navbar rp-navbar-glass">
        <div class="rp-navbar-inner">
            <a href="<?= $baseUrl ?>/index.php?page=home" class="rp-brand">
                <img src="<?= $baseUrl ?>/assets/images/logo-ruang-peran.png" alt="Ruang Peran" class="rp-brand-img">
            </a>
            <a href="<?= $baseUrl ?>/index.php?page=login" class="rp-nav-login-btn">Masuk</a>
        </div>
    </header>

    <main class="rp-auth-main">
        <aside class="rp-auth-poster">
            <img src="<?= $baseUrl ?>/assets/images/poster-ruang-peran.png" alt="Ruang Peran">
        </aside>

        <section class="rp-auth-box">
            <h1>Hallo, Sobat Panggung</h1>
            <p class="rp-auth-sub">Silakan lengkapi data di bawah ini untuk membuat akun penyewa</p>

            <?php if ($errorMessage !== ''): ?>
                <div class="rp-alert rp-alert-error"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
            <form action="<?= $baseUrl ?>/index.php?action=register" method="post" class="rp-auth-form">
                <div class="rp-input-group">
                    <label for="nama">Nama Lengkap *</label>
                    <input type="text" id="nama" name="nama" class="rp-auth-input" placeholder="Masukkan nama lengkap" required>
                </div>

                <div class="rp-input-group">
                    <label for="no_id">NIM / NIK / Nomor Identitas *</label>
                    <input type="text" id="no_id" name="no_id" class="rp-auth-input" placeholder="Contoh: 25416255201000" required>
                </div>

                <div class="rp-date-grid">
                    <div class="rp-input-group">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" class="rp-auth-input" placeholder="nama@email.com" required>
                    </div>
                    <div class="rp-input-group">
                        <label for="no_telp">No. WhatsApp *</label>
                        <input type="tel" id="no_telp" name="no_telp" class="rp-auth-input" placeholder="0812xxxxxxxx" required>
                    </div>
                </div>

                <div class="rp-date-grid">
                    <div class="rp-input-group">
                        <label for="password">Password (min. 6 karakter) *</label>
                        <div class="rp-pass-wrap">
                            <input type="password" id="password" name="password" class="rp-auth-input" minlength="6" placeholder="Password" required>
                            <button type="button" class="rp-pass-toggle" data-rp-toggle-password="password" aria-label="Tampilkan password">👁</button>
                        </div>
                    </div>
                    <div class="rp-input-group">
                        <label for="konfirmasi_password">Konfirmasi Password *</label>
                        <div class="rp-pass-wrap">
                            <input type="password" id="konfirmasi_password" name="konfirmasi_password" class="rp-auth-input" minlength="6" placeholder="Ulangi password" required>
                            <button type="button" class="rp-pass-toggle" data-rp-toggle-password="konfirmasi_password" aria-label="Tampilkan password">👁</button>
                        </div>
                    </div>
                </div>

                <button type="submit" class="rp-btn-primary rp-u-border-radius-16px rp-u-height-52px rp-u-margin-top-8px">Daftar Sekarang</button>
            </form>
        </section>
    </main>

    <script src="<?= $baseUrl ?>/assets/js/main.js"></script>
</body>

</html>