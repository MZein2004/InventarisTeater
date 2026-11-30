<?php
$baseUrl = $baseUrl ?? '/PeminjamanKostumdanPropertiTeater';
$emailTarget  = $emailTarget ?? '';
$errorMessage = $errorMessage ?? '';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Password Baru - Sistem Inventaris Kostum & Properti Teater</title>
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/style.css">
</head>

<body class="auth-body">
    <main class="auth-container">
        <div class="auth-card card">
            <div class="auth-header">
                <a href="<?= $baseUrl ?>/index.php?page=katalog" style="text-decoration: none; color: inherit;" title="Kembali ke Katalog Barang">
                    <div class="brand-icon" aria-hidden="true">🎭</div>
                    <h1>Buat Password Baru</h1>
                    <p>Password lama untuk akun <strong><?= htmlspecialchars($emailTarget, ENT_QUOTES, 'UTF-8') ?></strong> telah dihapus. Silakan isi password baru Anda.</p>
                </a>
            </div>

            <?php if ($errorMessage !== ''): ?>
                <div class="alert alert-danger" role="alert">
                    <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= $baseUrl ?>/index.php?action=reset-password" class="auth-form">
                <div class="form-group">
                    <label for="password_baru">Password Baru (minimal 6 karakter)</label>
                    <input type="password" id="password_baru" name="password_baru" class="form-control" minlength="6" placeholder="Masukkan password baru" required autofocus>
                </div>

                <div class="form-group">
                    <label for="konfirmasi_password">Konfirmasi Password Baru</label>
                    <input type="password" id="konfirmasi_password" name="konfirmasi_password" class="form-control" minlength="6" placeholder="Ulangi password baru" required>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Simpan Password Baru</button>
            </form>
        </div>
    </main>
</body>

</html>