<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

$baseUrl        = $baseUrl ?? rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
$errorMessage   = $errorMessage ?? ($error ?? '');
$successMessage = $successMessage ?? '';
$infoMessage    = $infoMessage ?? '';
$redirectTarget = $redirect ?? ($_GET['redirect'] ?? ($_SESSION['redirect_after_login'] ?? ''));
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - Ruang Peran</title>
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
            <a href="<?= $baseUrl ?>/index.php?page=register" class="rp-btn-outline rp-u-border-radius-999px">Daftar</a>
        </div>
    </header>

    <main class="rp-auth-main">
        <aside class="rp-auth-poster">
            <img src="<?= $baseUrl ?>/assets/images/poster-ruang-peran.png" alt="Ruang Peran - Hidupkan peran wujudkan cerita!">
        </aside>

        <section class="rp-auth-box">
            <h1>Hallo, Sobat Panggung</h1>
            <p class="rp-auth-sub">Selamat datang kembali di panggung ceritamu</p>

            <?php if ($infoMessage !== ''): ?>
                <div class="rp-alert rp-alert-success"><?= htmlspecialchars($infoMessage, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <?php if ($successMessage !== ''): ?>
                <div class="rp-alert rp-alert-success"><?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <?php if ($errorMessage !== ''): ?>
                <div class="rp-alert rp-alert-error"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form action="<?= $baseUrl ?>/index.php?action=login" method="post" class="rp-auth-form">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirectTarget, ENT_QUOTES, 'UTF-8') ?>">

                <div class="rp-input-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" class="rp-auth-input" placeholder="nama@email.com" required>
                </div>

                <div class="rp-input-group">
                    <label for="password">Password</label>
                    <div class="rp-pass-wrap">
                        <input type="password" id="password" name="password" class="rp-auth-input" placeholder="Masukkan password" required>
                        <button type="button" class="rp-pass-toggle" data-rp-toggle-password="password" aria-label="Tampilkan password">👁</button>
                    </div>
                </div>

                <div class="rp-auth-links-row">
                    <a href="<?= $baseUrl ?>/index.php?page=lupa-password">Lupa Password?</a>
                </div>

                <div class="rp-auth-dual-btn">
                    <button type="submit" class="rp-btn-primary rp-u-border-radius-16px rp-u-height-52px">Masuk</button>
                    <a href="<?= $baseUrl ?>/index.php?page=register" class="rp-btn-outline rp-u-border-radius-16px rp-u-height-52px">Buat Akun</a>
                </div>
            </form>
        </section>
    </main>

    <?php if (($_GET['timeout'] ?? '') === '1'): ?>
        <div class="alert alert-warning" role="alert">
            Sesi Anda telah berakhir karena tidak ada aktivitas. Silakan login kembali.
        </div>
    <?php endif; ?>

    <script src="<?= $baseUrl ?>/assets/js/main.js"></script>
</body>

</html>