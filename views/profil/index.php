<?php
$pageTitle  = 'Profil Saya - Ruang Peran';
$activeMenu = 'profil';
$profil     = $profil ?? [
    'nama'    => '',
    'email'   => '',
    'no_telp' => '',
    'no_id'   => '',
];

require __DIR__ . '/../layouts/header.php';
?>

<div class="rp-container" style="padding-top: 28px;">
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

        <form action="<?= $baseUrl ?>/index.php?action=profil-update" method="post" class="rp-form-section" id="formProfil">
            <div class="rp-form-grid-2">
                <div class="rp-input-group">
                    <label for="profil_nama">Nama Lengkap *</label>
                    <input type="text" id="profil_nama" name="nama" class="rp-input"
                        value="<?= htmlspecialchars((string)($profil['nama'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
                </div>

                <div class="rp-input-group">
                    <label for="profil_noid">Nomor Identitas (NIM / NIK)</label>
                    <input type="text" id="profil_noid" name="no_id" class="rp-input"
                        style="background-color:#F3ECE5; color:var(--rp-muted); cursor:not-allowed;"
                        value="<?= htmlspecialchars((string)($profil['no_id'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" readonly>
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

<?php require __DIR__ . '/../layouts/footer.php'; ?>