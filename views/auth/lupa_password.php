<?php
$baseUrl = $baseUrl ?? rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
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
    <main class="rp-auth-main">
        <div class="rp-auth-card card">
            <div class="rp-auth-header">
                <div class="rp-brand-icon" aria-hidden="true">🎭</div>
                <h1>Lupa Password</h1>
                <p>Masukkan email akun Anda dan nomor identitas untuk mengatur ulang password</p>
            </div>

            <?php if ($errorMessage !== ''): ?>
                <div class="alert alert-danger" role="alert">
                    <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= $baseUrl ?>/index.php?action=cek-email-reset" class="rp-auth-form">
                <div class="rp-input-group">
                    <label for="email">Email Akun</label>
                    <input type="email" id="email" name="email" class="rp-auth-input" placeholder="nama@email.com" required autofocus>
                </div>
                <div class="rp-input-group">
                    <label for="no_id">Nomor Identitas</label>
                    <input type="text" id="no_id" name="no_id" class="rp-auth-input" placeholder="Masukkan NIM / NIK / Nomor Identitas" required>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Lanjutkan</button>
            </form>

            <p class="rp-auth-footer">
                Ingat password Anda? <a href="<?= $baseUrl ?>/index.php?page=login">Kembali ke Login</a>
            </p>
        </div>
    </main>
</body>

</html>