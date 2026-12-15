<!-- views/user/form.php -->
<?php
/** @var string $baseUrl */
/** @var array|null $user */

$isEdit     = isset($user) && is_array($user);
$pageTitle  = ($isEdit ? 'Edit Pengguna' : 'Tambah Pengguna') . ' - Ruang Peran';
$activeMenu = 'pengguna';

require __DIR__ . '/../layouts/admin_header.php';
?>

<div class="rp-admin-form-wrap">
    <div class="rp-inv-page-head" style="margin-bottom: 18px;">
        <div>
            <div class="rp-inv-eyebrow">ADMINISTRASI PENGGUNA</div>
            <h1 class="rp-inv-heading"><?= $isEdit ? 'Edit Data Pengguna' : 'Tambah Pengguna Baru' ?></h1>
            <p class="rp-inv-sub">Kelola informasi profil, kontak, dan peran akses akun sistem.</p>
        </div>

        <a href="<?= $baseUrl ?>/index.php?page=pengguna" class="rp-btn-outline">
            &larr; Kembali ke Pengguna
        </a>
    </div>

    <form action="<?= $baseUrl ?>/index.php?action=<?= $isEdit ? 'user-update' : 'user-store' ?>"
        method="post" class="rp-form-section">
        <?php if ($isEdit): ?>
            <input type="hidden" name="id_pengguna" value="<?= htmlspecialchars((string)$user['id_pengguna'], ENT_QUOTES, 'UTF-8') ?>">
        <?php endif; ?>

        <div class="rp-form-grid-2">
            <div class="rp-input-group">
                <label for="nama">Nama Lengkap *</label>
                <input type="text" id="nama" name="nama" class="rp-input"
                    value="<?= htmlspecialchars((string)($user['nama'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
            </div>

            <div class="rp-input-group">
                <label for="email">Alamat Email *</label>
                <input type="email" id="email" name="email" class="rp-input"
                    value="<?= htmlspecialchars((string)($user['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
            </div>
        </div>

        <div class="rp-form-grid-2">
            <div class="rp-input-group">
                <label for="no_telp">No. Telepon *</label>
                <input type="tel" id="no_telp" name="no_telp" class="rp-input"
                    value="<?= htmlspecialchars((string)($user['no_telp'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
            </div>

            <div class="rp-input-group">
                <label for="no_id">No. Identitas (NIM / NIK) *</label>
                <input type="text" id="no_id" name="no_id" class="rp-input"
                    value="<?= htmlspecialchars((string)($user['no_id'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
            </div>
        </div>

        <div class="rp-form-grid-2">
            <div class="rp-input-group">
                <label for="role">Peran Akun *</label>
                <select id="role" name="role" class="rp-input" required>
                    <option value="penyewa" <?= ($user['role'] ?? '') === 'penyewa' ? 'selected' : '' ?>>Penyewa</option>
                    <option value="admin" <?= ($user['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Administrator</option>
                </select>
            </div>

            <div class="rp-input-group">
                <label for="password">Password <?= $isEdit ? '(Kosongkan jika tidak diubah)' : '*' ?></label>
                <input type="password" id="password" name="password" class="rp-input" minlength="6" <?= $isEdit ? '' : 'required' ?>>
            </div>
        </div>

        <div class="rp-form-footer-actions">
            <a href="<?= $baseUrl ?>/index.php?page=pengguna" class="rp-btn-outline">Batal</a>
            <button type="submit" class="rp-btn-primary rp-btn-pill-crimson">
                <?= $isEdit ? 'Simpan Perubahan' : 'Simpan Pengguna' ?>
            </button>
        </div>
    </form>
</div>

<?php require __DIR__ . '/../layouts/admin_footer.php'; ?>