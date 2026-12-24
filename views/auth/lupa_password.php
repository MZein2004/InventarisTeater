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
    <title>Lupa Password - Ruang Peran</title>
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
            <a href="<?= $baseUrl ?>/index.php?page=login" class="rp-btn-outline rp-u-border-radius-999px">Kembali ke Login</a>
        </div>
    </header>

    <main class="rp-auth-main">
        <aside class="rp-auth-poster">
            <img src="<?= $baseUrl ?>/assets/images/poster-lupa-password.png" alt="Verifikasi Akun Ruang Peran">
        </aside>

        <section class="rp-auth-box">
            <h1>Lupa Password</h1>
            <p class="rp-auth-sub">Masukkan email akun dan nomor identitas (NIM / NIK) Anda untuk mengatur ulang password.</p>

            <?php if ($errorMessage !== ''): ?>
                <div class="rp-alert rp-alert-error" role="alert">
                    <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= $baseUrl ?>/index.php?action=cek-email-reset">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <div class="rp-input-group">
                    <label for="email">Email Akun *</label>
                    <input type="email" id="email" name="email" class="rp-auth-input" placeholder="nama@email.com" required autofocus>
                </div>

                <div class="rp-input-group">
                    <label for="no_id">Nomor Identitas (NIM / NIK) *</label>
                    <input type="text" id="no_id" name="no_id" class="rp-auth-input" placeholder="Masukkan nomor identitas terdaftar" required>
                </div>

                <button type="submit" class="rp-btn-primary rp-u-border-radius-16px rp-u-height-52px rp-u-margin-top-8px">
                    Verifikasi &amp; Lanjutkan &rarr;
                </button>
            </form>

            <div class="rp-auth-links-row rp-u-text-align-center rp-u-margin-top-18px rp-u-margin-bottom-0">
                <a href="<?= $baseUrl ?>/index.php?page=login">Ingat password Anda? <strong>Masuk di sini</strong></a>
            </div>
        </section>
    </main>

</body>

</html>