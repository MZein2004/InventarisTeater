<?php
$pageTitle  = 'Ajukan Penyewaan - Ruang Peran';
$activeMenu = 'katalog';
$barang     = $barang ?? [
    'id_barang'       => '',
    'nama_barang'     => 'Item Teater',
    'nama_kategori'   => 'Koleksi',
    'jumlah_tersedia' => 1,
    'harga_sewa'      => 0,
    'foto'            => 'default.png',
];

require __DIR__ . '/../layouts/header.php';

$stokTersedia = max(0, (int)($barang['jumlah_tersedia'] ?? 0));
$stokHabis    = $stokTersedia === 0;
$errorMsg     = trim((string)($_GET['error'] ?? ''));
$fotoFile     = !empty($barang['foto']) ? basename((string)$barang['foto']) : 'default.png';
$fotoSrc      = htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') . '/assets/uploads/' . rawurlencode($fotoFile);
?>

<div class="rp-container">
    <nav class="rp-breadcrumb" aria-label="Breadcrumb">
        <a href="<?= $baseUrl ?>/index.php?page=katalog">&lsaquo; Kembali ke Katalog</a>
    </nav>

    <?php if ($errorMsg !== ''): ?>
        <div class="rp-alert rp-alert-error">
            <?= htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if ($stokHabis): ?>
        <div class="rp-alert rp-alert-error">
            Stok barang ini sedang habis dan belum dapat diajukan untuk penyewaan baru.
        </div>
    <?php endif; ?>

    <div class="rp-checkout-header" style="padding-top: 0;">
        <h1 class="rp-checkout-title">Ajukan Penyewaan Langsung</h1>
        <p style="color:var(--rp-muted); margin:0; font-size:14px;">Tentukan jumlah unit, tanggal rencana sewa, dan keperluan pementasan Anda.</p>
    </div>

    <div class="rp-checkout-layout">
        <form action="<?= $baseUrl ?>/index.php?action=penyewaan-store" method="post" class="rp-form-section" id="formpenyewaan">
            <input type="hidden" name="id_barang" value="<?= htmlspecialchars((string)$barang['id_barang'], ENT_QUOTES, 'UTF-8') ?>">

            <h2 class="rp-section-heading">Rincian Jadwal &amp; Keperluan</h2>

            <div class="rp-input-group">
                <label for="jml_disewa">Jumlah Unit yang Disewa *</label>
                <input type="number" id="jml_disewa" name="jml_disewa" class="rp-input"
                    min="<?= $stokHabis ? 0 : 1 ?>" max="<?= $stokTersedia ?>" value="<?= $stokHabis ? 0 : 1 ?>" <?= $stokHabis ? 'disabled' : 'required' ?>>
            </div>

            <div class="rp-date-grid" style="margin-bottom: 16px;">
                <div class="rp-input-group" style="margin-bottom:0;">
                    <label for="tgl_rencana_sewa">Tanggal Mulai Sewa *</label>
                    <input type="date" id="tgl_rencana_sewa" name="tgl_rencana_sewa" class="rp-input" value="<?= date('Y-m-d') ?>" min="<?= date('Y-m-d') ?>" <?= $stokHabis ? 'disabled' : 'required' ?>>
                </div>

                <div class="rp-input-group" style="margin-bottom:0;">
                    <label for="tgl_rencana_kembali">Tanggal Kembali *</label>
                    <input type="date" id="tgl_rencana_kembali" name="tgl_rencana_kembali" class="rp-input" value="<?= date('Y-m-d', strtotime('+3 days')) ?>" min="<?= date('Y-m-d') ?>" <?= $stokHabis ? 'disabled' : 'required' ?>>
                </div>
            </div>

            <div class="rp-input-group">
                <label for="keperluan">Keperluan Pementasan *</label>
                <textarea id="keperluan" name="keperluan" class="rp-input" rows="3" placeholder="Contoh: Latihan dan pementasan drama kampus." required></textarea>
            </div>

            <div class="rp-form-footer-actions">
                <a href="<?= $baseUrl ?>/index.php?page=katalog" class="rp-btn-outline">Batal</a>
                <button type="submit" class="rp-btn-primary rp-btn-pill-crimson" <?= $stokHabis ? 'disabled' : '' ?>>Ajukan Penyewaan &rarr;</button>
            </div>
        </form>

        <aside class="rp-summary-card">
            <h2 class="rp-section-heading">Ringkasan Item</h2>

            <div class="rp-summary-item">
                <img src="<?= $fotoSrc ?>"
                    alt="<?= htmlspecialchars((string)$barang['nama_barang'], ENT_QUOTES, 'UTF-8') ?>"
                    class="rp-summary-thumb"
                    onerror="this.style.visibility='hidden'">
                <div class="rp-summary-info">
                    <p class="rp-summary-name"><?= htmlspecialchars((string)$barang['nama_barang'], ENT_QUOTES, 'UTF-8') ?></p>
                    <p class="rp-summary-meta">Kategori: <?= htmlspecialchars((string)($barang['nama_kategori'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></p>
                    <p class="rp-summary-meta">Stok tersedia: <?= (int)$barang['jumlah_tersedia'] ?> unit</p>
                    <p class="rp-summary-price">Rp <?= number_format((float)($barang['harga_sewa'] ?? 0), 0, ',', '.') ?> / hari</p>
                </div>
            </div>
        </aside>
    </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>