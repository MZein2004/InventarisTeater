<!-- views/inventaris/form.php -->
<?php
/** @var array<string, mixed>|null $barang */
/** @var array<int, array<string, mixed>> $kategoris */
$barang     = isset($barang) && is_array($barang) ? $barang : null;
$isEdit     = $barang !== null;
$pageTitle  = ($isEdit ? 'Edit Barang' : 'Tambah Barang') . ' - Ruang Peran';
$activeMenu = 'inventaris';
$kategoris  = $kategoris ?? [];

require __DIR__ . '/../layouts/header.php';
?>

<div class="rp-container">
    <nav class="rp-breadcrumb" aria-label="Breadcrumb">
        <a href="<?= $baseUrl ?>/index.php?page=dashboard">Dashboard</a> &rsaquo;
        <a href="<?= $baseUrl ?>/index.php?page=inventaris">Data Inventaris</a> &rsaquo;
        <span><?= $isEdit ? 'Edit Barang' : 'Tambah Barang' ?></span>
    </nav>

    <div class="rp-admin-form-wrap">
        <form action="<?= $baseUrl ?>/index.php?action=<?= $isEdit ? 'inventaris-update' : 'inventaris-store' ?>"
            method="post" enctype="multipart/form-data" class="rp-form-section">
            <?php if ($isEdit): ?>
                <input type="hidden" name="id_barang" value="<?= htmlspecialchars((string)($barang['id_barang'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <?php endif; ?>

            <div style="margin-bottom: 22px;">
                <h1 class="rp-checkout-title" style="font-size:26px;"><?= $isEdit ? 'Edit Data Barang' : 'Tambah Koleksi Baru' ?></h1>
                <p style="font-size:13px; color:var(--rp-muted); margin:0;">
                    Lengkapi rincian kostum atau properti teater yang akan ditampilkan pada katalog penyewaan.
                </p>
            </div>

            <div class="rp-form-grid-2">
                <div class="rp-input-group">
                    <label for="nama_barang">Nama Barang *</label>
                    <input type="text" id="nama_barang" name="nama_barang" class="rp-input"
                        placeholder="Contoh: Kostum Pendekar Nusantara"
                        value="<?= htmlspecialchars((string)($barang['nama_barang'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
                </div>

                <div class="rp-input-group">
                    <label for="id_kategori">Kategori *</label>
                    <select id="id_kategori" name="id_kategori" class="rp-input" required>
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
                    <input type="number" id="jumlah_stok" name="jumlah_stok" class="rp-input" min="0"
                        value="<?= (int)($barang['jumlah_stok'] ?? 1) ?>" required>
                </div>

                <div class="rp-input-group">
                    <label for="harga_sewa">Tarif Sewa per Hari (Rp) *</label>
                    <input type="number" id="harga_sewa" name="harga_sewa" class="rp-input" min="0" step="1000"
                        value="<?= (float)($barang['harga_sewa'] ?? 0) ?>" required>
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
            </div>

            <!-- Atribut Spesifik Kostum (KAT00001) -->
            <div id="specKostum" class="rp-spec-box" style="display:none;">
                <p class="rp-spec-title">Spesifikasi Kostum (Opsional)</p>
                <div class="rp-form-grid-3">
                    <div class="rp-input-group" style="margin-bottom:0;">
                        <label for="ukuran">Ukuran</label>
                        <input type="text" id="ukuran" name="ukuran" class="rp-input" placeholder="S / M / L / All Size">
                    </div>
                    <div class="rp-input-group" style="margin-bottom:0;">
                        <label for="warna">Warna Dominan</label>
                        <input type="text" id="warna" name="warna" class="rp-input" placeholder="Contoh: Merah Marun & Emas">
                    </div>
                    <div class="rp-input-group" style="margin-bottom:0;">
                        <label for="jenis_bahan">Jenis Bahan</label>
                        <input type="text" id="jenis_bahan" name="jenis_bahan" class="rp-input" placeholder="Contoh: Beludru, Songket">
                    </div>
                </div>
            </div>

            <!-- Atribut Spesifik Properti (KAT00002) -->
            <div id="specProperti" class="rp-spec-box" style="display:none;">
                <p class="rp-spec-title">Spesifikasi Properti Panggung (Opsional)</p>
                <div class="rp-form-grid-3">
                    <div class="rp-input-group" style="margin-bottom:0;">
                        <label for="dimensi">Dimensi</label>
                        <input type="text" id="dimensi" name="dimensi" class="rp-input" placeholder="Contoh: 120 x 60 cm">
                    </div>
                    <div class="rp-input-group" style="margin-bottom:0;">
                        <label for="berat">Berat (kg)</label>
                        <input type="number" id="berat" name="berat" class="rp-input" min="0" step="0.1" placeholder="0.0">
                    </div>
                    <div class="rp-input-group" style="margin-bottom:0;">
                        <label for="kategori_set">Kategori Set</label>
                        <input type="text" id="kategori_set" name="kategori_set" class="rp-input" placeholder="Contoh: Latar Kerajaan">
                    </div>
                </div>