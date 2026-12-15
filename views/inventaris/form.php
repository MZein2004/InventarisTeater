<!-- views/inventaris/form.php -->
<?php
/** @var array<string, mixed>|null $barang */
/** @var array<int, array<string, mixed>> $kategoris */
$barang     = isset($barang) && is_array($barang) ? $barang : null;
$isEdit     = $barang !== null;
$pageTitle  = ($isEdit ? 'Edit Barang' : 'Tambah Barang') . ' - Ruang Peran';
$activeMenu = 'inventaris';
$kategoris  = $kategoris ?? [];

require __DIR__ . '/../layouts/admin_header.php';
?>

<div class="rp-admin-form-wrap">
    <div class="rp-inv-page-head" style="margin-bottom: 18px;">
        <div>
            <div class="rp-inv-eyebrow">MANAJEMEN INVENTARIS</div>
            <h1 class="rp-inv-heading"><?= $isEdit ? 'Edit Data Barang' : 'Tambah Koleksi Baru' ?></h1>
            <p class="rp-inv-sub">Lengkapi rincian kostum atau properti teater yang akan ditampilkan pada katalog penyewaan.</p>
        </div>

        <a href="<?= $baseUrl ?>/index.php?page=inventaris" class="rp-btn-outline">
            &larr; Kembali ke Inventaris
        </a>
    </div>

    <form action="<?= $baseUrl ?>/index.php?action=<?= $isEdit ? 'inventaris-update' : 'inventaris-store' ?>"
        method="post" enctype="multipart/form-data" class="rp-form-section">
        <?php if ($isEdit): ?>
            <input type="hidden" name="id_barang" value="<?= htmlspecialchars((string)($barang['id_barang'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        <?php endif; ?>

        <div class="rp-form-grid-2">
            <div class="rp-input-group">
                <label for="nama_barang">Nama Barang *</label>
                <input type="text" id="nama_barang" name="nama_barang" class="rp-input"
                    placeholder="Contoh: Kostum Pendekar Nusantara"
                    value="<?= htmlspecialchars((string)($barang['nama_barang'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
            </div>

            <div class="rp-input-group">
                <label for="id_kategori">Kategori *</label>
                <select id="id_kategori" name="id_kategori" class="rp-input" required onchange="toggleSpecKategori()">
                    <option value="">-- Pilih Kategori --</option>
                    <?php foreach ($kategoris as $kat): ?>
                        <option value="<?= htmlspecialchars((string)$kat['id_kategori'], ENT_QUOTES, 'UTF-8') ?>"
                            <?= ($barang['id_kategori'] ?? '') === $kat['id_kategori'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars((string)$kat['nama_kategori'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="rp-form-grid-2">
            <div class="rp-input-group">
                <label for="jumlah_stok">Jumlah Stok Total *</label>
                <input type="number" id="jumlah_stok" name="jumlah_stok" class="rp-input" min="1"
                    value="<?= (int)($barang['jumlah_stok'] ?? 1) ?>" required>
            </div>

            <div class="rp-input-group">
                <label for="harga_sewa">Tarif Sewa per Hari (Rp) *</label>
                <input type="number" id="harga_sewa" name="harga_sewa" class="rp-input" min="0" step="1000"
                    value="<?= isset($barang['harga_sewa']) ? (int)$barang['harga_sewa'] : '' ?>"
                    placeholder="Contoh: 50000" required>
            </div>
        </div>

        <div class="rp-form-grid-2">
            <?php if ($isEdit): ?>
                <div class="rp-input-group">
                    <label for="jumlah_tersedia">Jumlah Unit Tersedia *</label>
                    <input type="number" id="jumlah_tersedia" name="jumlah_tersedia" class="rp-input" min="0"
                        value="<?= (int)($barang['jumlah_tersedia'] ?? 0) ?>" required>
                </div>
            <?php endif; ?>

            <div class="rp-input-group">
                <label for="kondisi">Kondisi Barang *</label>
                <select id="kondisi" name="kondisi" class="rp-input" required>
                    <?php $kondisiSaatIni = (string)($barang['kondisi'] ?? 'Baik'); ?>
                    <option value="Baik" <?= $kondisiSaatIni === 'Baik' ? 'selected' : '' ?>>Baik (Siap Sewa)</option>
                    <option value="Dalam Perbaikan" <?= $kondisiSaatIni === 'Dalam Perbaikan' ? 'selected' : '' ?>>Dalam Perbaikan</option>
                    <option value="Rusak" <?= $kondisiSaatIni === 'Rusak' ? 'selected' : '' ?>>Rusak</option>
                </select>
            </div>

            <?php if (!$isEdit): ?>
                <div class="rp-input-group">
                    <label for="foto">Foto Barang (JPG, PNG, WEBP &bull; Maks. 2 MB)</label>
                    <input type="file" id="foto" name="foto" class="rp-input"
                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                </div>
            <?php endif; ?>
        </div>

        <!-- Atribut Spesifik Kostum (KAT00001) -->
        <div id="specKostum" class="rp-spec-box" style="display:none; margin-bottom:16px;">
            <p class="rp-spec-title">Spesifikasi Kostum (Opsional)</p>
            <div class="rp-form-grid-3">
                <div class="rp-input-group" style="margin-bottom:0;">
                    <label for="ukuran">Ukuran</label>
                    <input type="text" id="ukuran" name="ukuran" class="rp-input" placeholder="S / M / L / All Size"
                        value="<?= htmlspecialchars((string)($barang['ukuran'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="rp-input-group" style="margin-bottom:0;">
                    <label for="warna">Warna Dominan</label>
                    <input type="text" id="warna" name="warna" class="rp-input" placeholder="Contoh: Merah Marun & Emas"
                        value="<?= htmlspecialchars((string)($barang['warna'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="rp-input-group" style="margin-bottom:0;">
                    <label for="jenis_bahan">Jenis Bahan</label>
                    <input type="text" id="jenis_bahan" name="jenis_bahan" class="rp-input" placeholder="Contoh: Beludru, Songket"
                        value="<?= htmlspecialchars((string)($barang['jenis_bahan'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>
            </div>
        </div>

        <!-- Atribut Spesifik Properti (KAT00002) -->
        <div id="specProperti" class="rp-spec-box" style="display:none; margin-bottom:16px;">
            <p class="rp-spec-title">Spesifikasi Properti Panggung (Opsional)</p>
            <div class="rp-form-grid-3">
                <div class="rp-input-group" style="margin-bottom:0;">
                    <label for="dimensi">Dimensi</label>
                    <input type="text" id="dimensi" name="dimensi" class="rp-input" placeholder="Contoh: 120 x 60 cm"
                        value="<?= htmlspecialchars((string)($barang['dimensi'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="rp-input-group" style="margin-bottom:0;">
                    <label for="berat">Berat (kg)</label>
                    <input type="number" id="berat" name="berat" class="rp-input" min="0" step="0.1" placeholder="0.0"
                        value="<?= htmlspecialchars((string)($barang['berat'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="rp-input-group" style="margin-bottom:0;">
                    <label for="kategori_set">Kategori Set</label>
                    <input type="text" id="kategori_set" name="kategori_set" class="rp-input" placeholder="Contoh: Latar Kerajaan"
                        value="<?= htmlspecialchars((string)($barang['kategori_set'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>
            </div>
        </div>

        <div class="rp-input-group">
            <label for="deskripsi">Deskripsi &amp; Kelengkapan Barang *</label>
            <textarea id="deskripsi" name="deskripsi" class="rp-input" rows="4"
                placeholder="Tuliskan deskripsi detail, ukuran, warna, atau kelengkapan properti/kostum..."
                required><?= htmlspecialchars((string)($barang['deskripsi'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
        </div>

        <div class="rp-form-footer-actions">
            <a href="<?= $baseUrl ?>/index.php?page=inventaris" class="rp-btn-outline">Batal</a>
            <button type="submit" class="rp-btn-primary rp-btn-pill-crimson">
                <?= $isEdit ? 'Simpan Perubahan' : 'Simpan Barang' ?>
            </button>
        </div>
    </form>
</div>

<script>
    function toggleSpecKategori() {
        const kat = document.getElementById('id_kategori')?.value || '';
        const boxKostum = document.getElementById('specKostum');
        const boxProperti = document.getElementById('specProperti');
        if (boxKostum) boxKostum.style.display = (kat === 'KAT00001') ? 'block' : 'none';
        if (boxProperti) boxProperti.style.display = (kat === 'KAT00002') ? 'block' : 'none';
    }
    document.addEventListener('DOMContentLoaded', toggleSpecKategori);
</script>

<?php require __DIR__ . '/../layouts/admin_footer.php'; ?>