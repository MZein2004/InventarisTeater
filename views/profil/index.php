<?php
$isAdmin    = ($_SESSION['role'] ?? '') === 'admin';
$pageTitle  = 'Profil Saya - Ruang Peran';
$activeMenu = 'profil';
$profil     = $profil ?? [
    'nama'    => '',
    'email'   => '',
    'no_telp' => '',
    'no_id'   => '',
];
$errorMsg   = trim((string)($_GET['error'] ?? ''));
$successRaw = trim((string)($_GET['success'] ?? ''));
$successMsg = ($successRaw !== '' && $successRaw !== '0') ? 'Profil Anda berhasil diperbarui.' : '';

if (!isset($baseUrl)) {
    $baseUrl = defined('BASE_URL')
        ? rtrim((string)BASE_URL, '/')
        : rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
}

require __DIR__ . ($isAdmin ? '/../layouts/admin_header.php' : '/../layouts/header.php');
?>

<?php if (!$isAdmin): ?><div class="rp-container" style="padding-top: 28px;"><?php endif; ?>
    <div class="rp-admin-form-wrap">
        <div class="rp-inv-page-head" style="margin-bottom: 18px;">
            <div>
                <div class="rp-inv-eyebrow">PENGATURAN AKUN</div>
                <h1 class="rp-inv-heading">Profil Saya</h1>
                <p class="rp-inv-sub">Perbarui nama lengkap, alamat email, dan nomor WhatsApp aktif Anda.</p>
            </div>

            <a href="<?= $baseUrl ?>/index.php?page=dashboard" class="rp-btn-outline">
                &larr; Kembali ke Dashboard
            </a>
        </div>

        <?php if ($errorMsg !== ''): ?>
            <div class="rp-alert rp-alert-error">
                <?= htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <?php if ($successMsg !== ''): ?>
            <div class="rp-alert rp-alert-success">
                <?= htmlspecialchars($successMsg, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form action="<?= $baseUrl ?>/index.php?action=profil-update" method="post" class="rp-form-section" id="formProfil">
            <div class="rp-form-grid-2">
                <div class="rp-input-group">
                    <label for="profil_nama">Nama Lengkap *</label>
                    <input type="text" id="profil_nama" name="nama" class="rp-input"
                        value="<?= htmlspecialchars((string)($profil['nama'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
                </div>

                <div class="rp-input-group">
                    <label for="profil_noid">Nomor Identitas (NIM / NIK)</label>
                    <input type="text" id="profil_noid" class="rp-input"
                        style="background-color:#F3ECE5; color:var(--rp-muted); cursor:not-allowed;"
                        value="<?= htmlspecialchars((string)($profil['no_id'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" disabled>
                </div>
            </div>

            <div class="rp-form-grid-2">
                <div class="rp-input-group">
                    <label for="profil_email">Alamat Email *</label>
                    <input type="email" id="profil_email" name="email" class="rp-input"
                        value="<?= htmlspecialchars((string)($profil['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
                </div>

                <div class="rp-input-group">
                    <label for="profil_telp">No. Telepon / WhatsApp *</label>
                    <input type="tel" id="profil_telp" name="no_telp" class="rp-input"
                        value="<?= htmlspecialchars((string)($profil['no_telp'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
            </div>

            <div class="rp-form-footer-actions">
                <a href="<?= $baseUrl ?>/index.php?page=dashboard" class="rp-btn-outline">Batal</a>
                <button type="submit" class="rp-btn-primary rp-btn-pill-crimson">Simpan Perubahan</button>
            </div>
        </form>
    </div>
    </div>

    <?php if (!$isAdmin): ?></div><?php endif; ?>

    <?php require __DIR__ . ($isAdmin ? '/../layouts/admin_footer.php' : '/../layouts/footer.php'); ?>