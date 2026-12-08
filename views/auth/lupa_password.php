<?php
$baseUrl = $baseUrl ?? '/PeminjamanKostumdanPropertiTeater';
$errorMessage = $errorMessage ?? '';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - Sistem Inventaris Kostum & Properti Teater</title>
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/style.css">
</head>

<body class="auth-body">
    <main class="auth-container">
        <div class="auth-card card">
            <div class="auth-header">
                <div class="brand-icon" aria-hidden="true">🎭</div>
                <h1>Lupa Password</h1>
                <p>Masukkan email akun Anda untuk mengatur ulang password</p>
            </div>

            <?php if ($errorMessage !== ''): ?>
                <div class="alert alert-danger" role="alert">
                    <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= $baseUrl ?>/index.php?action=cek-email-reset" class="auth-form">
                <div class="form-group">
                    <label for="email">Email Akun</label>
                    <input type="email" id="email" name="email" class="form-control" placeholder="nama@email.com" required autofocus>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Lanjutkan</button>
            </form>

            <p class="auth-footer">
                Ingat password Anda? <a href="<?= $baseUrl ?>/index.php?page=login">Kembali ke Login</a>
            </p>
        </div>
    </main>
</body>

</html>