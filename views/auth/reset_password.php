<?php
$baseUrl = $baseUrl ?? rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
$emailTarget  = $emailTarget ?? '';
$errorMessage = $errorMessage ?? '';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Sistem Inventaris Kostum & Properti Teater</title>
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/style.css">
</head>

<body class="auth-body">
    <main class="rp-auth-main">
        <div class="rp-auth-card card">
            <div class="rp-auth-header">
                <div class="rp-brand-icon" aria-hidden="true">🎭</div>
                <h1>Atur Ulang Password</h1>
                <p>
                    Buat password baru untuk akun
                    <?php if ($emailTarget !== ''): ?>
                        <strong><?= htmlspecialchars($emailTarget, ENT_QUOTES, 'UTF-8') ?></strong>
                    <?php else: ?>
                        Anda
                    <?php endif; ?>
                    (sesi berlaku 10 menit).
                </p>
            </div>

            <?php if ($errorMessage !== ''): ?>
                <div class="alert alert-danger" role="alert">
                    <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= $baseUrl ?>/index.php?action=proses-reset-password" class="rp-auth-form">
                <div class="rp-input-group">
                    <label for="password_baru">Password Baru</label>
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
                </div>

                <div class="rp-input-group">
                    <label for="konfirmasi_password">Konfirmasi Password Baru</label>
                    <input
                        type="password"
                        id="konfirmasi_password"
                        name="konfirmasi_password"
                        class="rp-auth-input"
                        placeholder="Ulangi password baru"
                        minlength="6"
                        autocomplete="new-password"
                        required>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Simpan Password Baru</button>
            </form>

            <p class="rp-auth-footer">
                Batal mengubah password? <a href="<?= $baseUrl ?>/index.php?page=login">Kembali ke Login</a>
            </p>
        </div>
    </main>
</body>

</html>