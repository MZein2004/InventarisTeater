<?php
$baseUrl = $baseUrl ?? rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
$emailTarget  = $emailTarget ?? '';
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
    <title>Atur Ulang Password - Ruang Peran</title>
    <link rel="icon" type="image/png" href="<?= $baseUrl ?>/assets/images/favicon-ruang-peran.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/ruang-peran.css">
</head>

<body class="rp-auth-body">

    <header class="rp-navbar rp-navbar-glass">
        <div class="rp-navbar-inner">
            <a href="<?= $baseUrl ?>/index.php?page=home" class="rp-brand">
                <img src="<?= $baseUrl ?>/assets/images/logo-ruang-peran.png" alt="Ruang Peran" class="rp-brand-img">
            </a>
            <a href="<?= $baseUrl ?>/index.php?page=login" class="rp-btn-outline rp-u-border-radius-999px">Batal</a>
        </div>
    </header>

    <main class="rp-auth-main">
        <aside class="rp-auth-poster">
            <img src="<?= $baseUrl ?>/assets/images/poster-reset-password.png" alt="Atur Ulang Password Ruang Peran">
        </aside>

        <section class="rp-auth-box">
            <h1>Atur Ulang Password</h1>
            <p class="rp-auth-sub">
                Buat password baru untuk akun
                <?php if ($emailTarget !== ''): ?>
                    <strong><?= htmlspecialchars($emailTarget, ENT_QUOTES, 'UTF-8') ?></strong>
                <?php else: ?>
                    Anda
                <?php endif; ?>
                (sesi berlaku 10 menit).
            </p>

            <?php if ($errorMessage !== ''): ?>
                <div class="rp-alert rp-alert-error" role="alert">
                    <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= $baseUrl ?>/index.php?action=reset-password">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <div class="rp-input-group">
                    <label for="password_baru">Password Baru *</label>
                    <div class="rp-pass-wrap">
                        <input
                            type="password"
                            id="password_baru"
                            name="password_baru"
                            class="rp-auth-input"
                            placeholder="Minimal 6 karakter"
                            minlength="6"
                            autocomplete="new-password"
                            required
                            autofocus>
                        <button type="button" class="rp-pass-toggle" onclick="rpTogglePassword('password_baru', this)" aria-label="Tampilkan password">👁</button>
                    </div>
                </div>

                <div class="rp-input-group">
                    <label for="konfirmasi_password">Konfirmasi Password Baru *</label>
                    <div class="rp-pass-wrap">
                        <input
                            type="password"
                            id="konfirmasi_password"
                            name="konfirmasi_password"
                            class="rp-auth-input"
                            placeholder="Ulangi password baru"
                            minlength="6"
                            autocomplete="new-password"
                            required>
                        <button type="button" class="rp-pass-toggle" onclick="rpTogglePassword('konfirmasi_password', this)" aria-label="Tampilkan password">👁</button>
                    </div>
                </div>

                <button type="submit" class="rp-btn-primary rp-u-border-radius-16px rp-u-height-52px rp-u-margin-top-8px">
                    Simpan Password Baru
                </button>
            </form>

            <div class="rp-auth-links-row rp-u-text-align-center rp-u-margin-top-18px rp-u-margin-bottom-0">
                <a href="<?= $baseUrl ?>/index.php?page=login">Batal mengubah password? <strong>Kembali ke Login</strong></a>
            </div>
        </section>
    </main>

    <script src="<?= $baseUrl ?>/assets/js/main.js"></script>
</body>

</html>