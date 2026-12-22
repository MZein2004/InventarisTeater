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
$ongkirFlat  = max(0, (float)($ongkirFlat ?? 0));
$csrfToken   = (string)($csrfToken ?? ($_SESSION['csrf_token'] ?? ''));
$userProfile = $userProfile ?? null;

require __DIR__ . '/../layouts/header.php';

$stokTersediaBarang = max(0, (int)($barang['jumlah_tersedia'] ?? 0));
$hargaSatuan  = (float)($barang['harga_sewa'] ?? 0);
$errorMsg     = trim((string)($_GET['error'] ?? ''));
$fotoFile     = !empty($barang['foto']) ? basename((string)$barang['foto']) : 'default.png';
$fotoSrc      = htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') . '/assets/uploads/' . rawurlencode($fotoFile);

$namaDefault      = (string)($userProfile['nama'] ?? ($_SESSION['nama'] ?? ''));
$telpDefault      = (string)($userProfile['no_telp'] ?? '');
$alamatDefault    = trim((string)($userProfile['alamat'] ?? ''));
$daftarVarian     = $daftarVarian ?? [];
$selectedVarianId = (string)($selectedVarianId ?? '');
$varianAktif      = null;
foreach ($daftarVarian as $v) {
    if ((string)$v['id_varian'] === $selectedVarianId) {
        $varianAktif = $v;
        break;
    }
}
if ($varianAktif === null) {
    foreach ($daftarVarian as $v) {
        if ((int)($v['jumlah_tersedia'] ?? 0) > 0) {
            $varianAktif = $v;
            $selectedVarianId = (string)$v['id_varian'];
            break;
        }
    }
}
$stokTersedia = $varianAktif !== null ? max(0, (int)$varianAktif['jumlah_tersedia']) : max(0, (int)($barang['jumlah_tersedia'] ?? 0));
$stokHabis    = $stokTersedia === 0;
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

    <div class="rp-checkout-header rp-u-padding-top-0">
        <h1 class="rp-checkout-title">Ajukan Penyewaan Langsung</h1>
        <p class="rp-u-color-var-rp-muted rp-u-margin-0 rp-u-font-size-14px">Tentukan jumlah unit, jadwal sewa, metode pengambilan, dan keperluan pementasan Anda.</p>
    </div>

    <div class="rp-checkout-layout">
        <form action="<?= $baseUrl ?>/index.php?action=penyewaan-store" method="post" class="rp-form-section" id="formpenyewaan">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="id_barang" value="<?= htmlspecialchars((string)$barang['id_barang'], ENT_QUOTES, 'UTF-8') ?>">

            <h2 class="rp-section-heading">Rincian Jadwal &amp; Keperluan</h2>

            <?php if (!empty($daftarVarian)): ?>
                <div class="rp-input-group">
                    <label for="id_varian_create">Pilih Ukuran / Varian *</label>
                    <select id="id_varian_create" name="id_varian" class="rp-input" required onchange="gantiVarianCreate(this)">
                        <?php foreach ($daftarVarian as $v): ?>
                            <?php $stokV = (int)($v['jumlah_tersedia'] ?? 0); ?>
                            <option value="<?= htmlspecialchars((string)$v['id_varian'], ENT_QUOTES, 'UTF-8') ?>"
                                data-stok="<?= $stokV ?>"
                                <?= ((string)$v['id_varian'] === $selectedVarianId) ? 'selected' : '' ?>
                                <?= $stokV <= 0 ? 'disabled' : '' ?>>
                                <?= htmlspecialchars((string)$v['ukuran'], ENT_QUOTES, 'UTF-8') ?> (Tersedia: <?= $stokV ?> unit)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div class="rp-input-group">
                <label for="jml_disewa">Jumlah Unit yang Disewa *</label>
                <input type="number" id="jml_disewa" name="jml_disewa" class="rp-input"
                    min="<?= $stokHabis ? 0 : 1 ?>" max="<?= $stokTersedia ?>" value="<?= $stokHabis ? 0 : 1 ?>" <?= $stokHabis ? 'disabled' : 'required' ?>>
            </div>

            <div class="rp-date-grid rp-u-margin-bottom-16px">
                <div class="rp-input-group rp-u-margin-bottom-0">
                    <label for="tgl_rencana_sewa">Tanggal Mulai Sewa *</label>
                    <input type="date" id="tgl_rencana_sewa" name="tgl_rencana_sewa" class="rp-input" value="<?= date('Y-m-d') ?>" min="<?= date('Y-m-d') ?>" <?= $stokHabis ? 'disabled' : 'required' ?>>
                </div>

                <div class="rp-input-group rp-u-margin-bottom-0">
                    <label for="tgl_rencana_kembali">Tanggal Kembali *</label>
                    <input type="date" id="tgl_rencana_kembali" name="tgl_rencana_kembali" class="rp-input" value="<?= date('Y-m-d', strtotime('+3 days')) ?>" min="<?= date('Y-m-d') ?>" <?= $stokHabis ? 'disabled' : 'required' ?>>
                </div>
            </div>

            <div class="rp-input-group">
                <label for="keperluan">Keperluan Pementasan *</label>
                <textarea id="keperluan" name="keperluan" class="rp-input" rows="3" placeholder="Contoh: Latihan dan pementasan drama kampus." <?= $stokHabis ? 'disabled' : 'required' ?>></textarea>
            </div>

            <hr class="rp-summary-divider rp-u-margin-20px-0">

            <h2 class="rp-section-heading">Metode Pengambilan</h2>

            <div class="rp-payment-list rp-u-margin-bottom-16px">
                <label class="rp-payment-option">
                    <input type="radio" name="metode_pengambilan" value="Ambil Sendiri" checked <?= $stokHabis ? 'disabled' : 'required' ?>>
                    <span>Ambil Sendiri di Ruang Peran (Gratis)</span>
                </label>

                <label class="rp-payment-option">
                    <input type="radio" name="metode_pengambilan" value="Dikirim" <?= $stokHabis ? 'disabled' : '' ?>>
                    <span>Dikirim via Kurir / Ekspedisi (+ Rp <?= number_format($ongkirFlat, 0, ',', '.') ?>)</span>
                </label>
            </div>

            <div id="wrapAlamatCreate" class="rp-u-display-none rp-u-margin-bottom-20px rp-u-padding-top-14px rp-u-border-top-1px-solid-var-rp-border-e6ddd8">
                <div class="rp-date-grid rp-u-margin-bottom-14px">
                    <div class="rp-input-group rp-u-margin-bottom-0">
                        <label for="create_nama_penerima">Nama Penerima</label>
                        <input type="text" id="create_nama_penerima" name="nama_penerima" class="rp-input"
                            maxlength="100" placeholder="Nama penerima paket"
                            value="<?= htmlspecialchars($namaDefault, ENT_QUOTES, 'UTF-8') ?>" disabled>
                    </div>

                    <div class="rp-input-group rp-u-margin-bottom-0">
                        <label for="create_telp_penerima">No. Telepon Penerima</label>
                        <input type="text" id="create_telp_penerima" name="no_telp_penerima" class="rp-input"
                            maxlength="25" placeholder="Contoh: 081234567890"
                            value="<?= htmlspecialchars($telpDefault, ENT_QUOTES, 'UTF-8') ?>" disabled>
                    </div>
                </div>

                <div class="rp-input-group">
                    <label for="create_alamat_pengiriman">Alamat Pengiriman Lengkap *</label>
                    <textarea id="create_alamat_pengiriman" name="alamat_pengiriman" class="rp-input"
                        rows="3" maxlength="500"
                        placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan, kecamatan, kota, dan patokan."
                        disabled><?= htmlspecialchars($alamatDefault, ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>

                <div class="rp-input-group rp-u-margin-bottom-14px">
                    <label class="rp-u-display-flex rp-u-align-items-center rp-u-gap-8px rp-u-font-weight-500 rp-u-cursor-pointer rp-u-font-size-13-5px">
                        <input type="checkbox" id="create_simpan_alamat_profil" name="simpan_alamat_profil" value="1"
                            <?= $alamatDefault === '' ? 'checked' : '' ?>>
                        <span>Simpan alamat ini sebagai alamat utama di profil saya</span>
                    </label>
                    <small class="rp-u-display-block rp-u-color-var-rp-muted rp-u-font-size-12px rp-u-margin-top-4px">
                        <?php if ($alamatDefault !== ''): ?>
                            Terisi otomatis dari profil Anda.
                            <a href="<?= $baseUrl ?>/index.php?page=profil" class="rp-u-color-var-rp-crimson-6b1d1d rp-u-text-decoration-underline">Ubah alamat di Profil</a>
                        <?php else: ?>
                            Alamat yang disimpan akan otomatis terisi pada penyewaan berikutnya.
                        <?php endif; ?>
                    </small>
                </div>

                <div class="rp-input-group rp-u-margin-bottom-0">
                    <label for="create_catatan_pengiriman">Catatan untuk Kurir (Opsional)</label>
                    <input type="text" id="create_catatan_pengiriman" name="catatan_pengiriman" class="rp-input"
                        maxlength="255" placeholder="Contoh: Hubungi sebelum diantar" disabled>
                </div>
            </div>

            <div class="rp-form-footer-actions">
                <a href="<?= $baseUrl ?>/index.php?page=katalog" class="rp-btn-outline">Batal</a>
                <button type="submit" class="rp-btn-primary rp-btn-pill-crimson" <?= $stokHabis ? 'disabled' : '' ?>>Ajukan Penyewaan &rarr;</button>
            </div>
        </form>

        <aside class="rp-summary-card"
            id="ringkasanCreateCard"
            data-harga="<?= htmlspecialchars((string)$hargaSatuan, ENT_QUOTES, 'UTF-8') ?>"
            data-stok="<?= $stokTersedia ?>"
            data-ongkir="<?= htmlspecialchars((string)$ongkirFlat, ENT_QUOTES, 'UTF-8') ?>">
            <h2 class="rp-section-heading">Ringkasan Item</h2>

            <div class="rp-summary-item">
                <img src="<?= $fotoSrc ?>"
                    alt="<?= htmlspecialchars((string)$barang['nama_barang'], ENT_QUOTES, 'UTF-8') ?>"
                    class="rp-summary-thumb"
                    onerror="this.style.visibility='hidden'">
                <div class="rp-summary-info">
                    <p class="rp-summary-name"><?= htmlspecialchars((string)$barang['nama_barang'], ENT_QUOTES, 'UTF-8') ?></p>
                    <p class="rp-summary-meta">Kategori: <?= htmlspecialchars((string)($barang['nama_kategori'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></p>
                    <p class="rp-summary-meta">Stok tersedia: <span id="createStokTeks"><?= $stokTersedia ?></span> unit</p>
                    <p class="rp-summary-price">Rp <?= number_format($hargaSatuan, 0, ',', '.') ?> / hari</p>
                </div>
            </div>

            <hr class="rp-summary-divider">

            <div class="rp-u-display-flex rp-u-justify-content-space-between rp-u-font-size-14px rp-u-color-var-rp-muted rp-u-margin-bottom-8px">
                <span>Estimasi Sewa (<span id="createDurasiTeks">3</span> hari &times; <span id="createQtyTeks"><?= $stokHabis ? 0 : 1 ?></span> unit)</span>
                <span id="createSubtotalTeks">Rp <?= number_format($stokHabis ? 0 : $hargaSatuan * 3, 0, ',', '.') ?></span>
            </div>

            <div id="rowOngkirCreate" class="rp-u-display-none rp-u-justify-content-space-between rp-u-font-size-14px rp-u-color-var-rp-muted rp-u-margin-bottom-10px">
                <span>Biaya Pengiriman</span>
                <span>Rp <?= number_format($ongkirFlat, 0, ',', '.') ?></span>
            </div>

            <div class="rp-summary-total-row">
                <span class="rp-summary-total-label">Estimasi Total</span>
                <span class="rp-summary-total-val" id="createTotalTeks">
                    Rp <?= number_format($stokHabis ? 0 : $hargaSatuan * 3, 0, ',', '.') ?>
                </span>
            </div>
        </aside>
    </div>
</div>

<script src="<?= $baseUrl ?>/assets/js/penyewaan.js" defer></script>


<?php require __DIR__ . '/../layouts/footer.php'; ?>