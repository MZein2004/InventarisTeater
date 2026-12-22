<?php
$barang       = $barang ?? [];
$daftarVarian = $daftarVarian ?? [];
$pageTitle    = ($barang['nama_barang'] ?? 'Detail Produk') . ' - Ruang Peran';
$activeMenu   = 'katalog';
$varianDefault = [];
foreach ($daftarVarian as $v) {
    if ((int)($v['jumlah_tersedia'] ?? 0) > 0) {
        $varianDefault = $v;
        break;
    }
}
$adaVarianTersedia = isset($varianDefault['id_varian']);
$maxQtyAwal        = (int)($varianDefault['jumlah_tersedia'] ?? 0);

require __DIR__ . '/../layouts/header.php';

$fotoUtama  = $baseUrl . '/assets/uploads/' . htmlspecialchars($barang['foto'] ?: 'default.png', ENT_QUOTES, 'UTF-8');
$daftarFoto = [$fotoUtama, $fotoUtama, $fotoUtama];
?>

<div class="rp-container">

    <nav class="rp-breadcrumb" aria-label="Breadcrumb">
        <a href="<?= $baseUrl ?>/index.php?page=home">Beranda</a> &rsaquo;
        <a href="<?= $baseUrl ?>/index.php?page=katalog&kategori=<?= urlencode($barang['id_kategori'] ?? '') ?>">
            <?= htmlspecialchars($barang['nama_kategori'] ?? 'Kategori', ENT_QUOTES, 'UTF-8') ?>
        </a> &rsaquo;
        <span><?= htmlspecialchars($barang['nama_barang'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
    </nav>

    <?php if (isset($_GET['pilih_ukuran'])): ?>
        <div class="rp-alert rp-alert-error">
            Silakan pilih ukuran yang tersedia terlebih dahulu sebelum menambahkan ke keranjang.
        </div>
    <?php endif; ?>


    <section class="rp-detail-layout">

        <div class="rp-gallery">
            <div class="rp-thumb-list">
                <?php foreach ($daftarFoto as $idx => $src): ?>
                    <button type="button"
                        class="rp-thumb-btn <?= $idx === 0 ? 'active' : '' ?>"
                        onclick="gantiFotoUtama(this, '<?= $src ?>')">
                        <img src="<?= $src ?>"
                            alt="Tampilan <?= $idx + 1 ?>"
                            onerror="this.style.display='none'">
                    </button>
                <?php endforeach; ?>
            </div>

            <div class="rp-main-photo">
                <img id="rpMainProductImg"
                    src="<?= $fotoUtama ?>"
                    alt="<?= htmlspecialchars($barang['nama_barang'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    onerror="this.style.display='none'">
            </div>
        </div>


        <div>
            <h1 class="rp-detail-title"><?= htmlspecialchars($barang['nama_barang'] ?? '', ENT_QUOTES, 'UTF-8') ?></h1>

            <p class="rp-detail-price">
                Rp <?= number_format((float)($barang['harga_sewa'] ?? 0), 0, ',', '.') ?> <span>/ hari</span>
            </p>

            <?php if ($adaVarianTersedia): ?>
                <p class="rp-stock-badge in-stock" id="rpStockBadge">
                    &#9679; Tersedia (<?= $maxQtyAwal ?> unit untuk ukuran <?= htmlspecialchars((string)($varianDefault['ukuran'] ?? ''), ENT_QUOTES, 'UTF-8') ?>)
                </p>
            <?php else: ?>
                <p class="rp-stock-badge out-stock" id="rpStockBadge">&#9679; Stok Habis</p>
            <?php endif; ?>

            <p class="rp-detail-short-desc">
                <?= nl2br(htmlspecialchars($barang['deskripsi'] ?? 'Kostum dan properti berkualitas tinggi untuk kebutuhan pementasan panggung Anda.', ENT_QUOTES, 'UTF-8')) ?>
            </p>

            <?php if ($adaVarianTersedia): ?>
                <form method="post" action="<?= $baseUrl ?>/index.php?action=keranjang-tambah" id="formDetailSewa">
                    <input type="hidden" name="id_barang" value="<?= htmlspecialchars((string)($barang['id_barang'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="redirect_to" value="detail">

                    <div class="rp-field-group">
                        <span class="rp-field-label">Ukuran</span>
                        <div class="rp-size-options">
                            <?php foreach ($daftarVarian as $v): ?>
                                <?php
                                $stokV = (int)($v['jumlah_tersedia'] ?? 0);
                                $isHabis = $stokV <= 0;
                                $isChecked = isset($varianDefault['id_varian'])
                                    && (string)($v['id_varian'] ?? '') === (string)$varianDefault['id_varian'];
                                ?>
                                <label class="rp-size-option <?= $isHabis ? 'is-unavailable' : '' ?>">
                                    <input type="radio"
                                        name="id_varian"
                                        value="<?= htmlspecialchars((string)($v['id_varian'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                        data-stok="<?= $stokV ?>"
                                        data-ukuran="<?= htmlspecialchars((string)($v['ukuran'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                        <?= $isHabis ? 'disabled' : '' ?>
                                        <?= $isChecked ? 'checked' : '' ?>
                                        onchange="pilihVarianDetail(this)">
                                    <span><?= htmlspecialchars((string)($v['ukuran'] ?? ''), ENT_QUOTES, 'UTF-8') ?> (<?= $stokV ?>)</span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="rp-field-group">
                        <label class="rp-field-label" for="pilihanDurasi">Durasi Sewa</label>
                        <select id="pilihanDurasi" class="rp-select">
                            <option value="1">1 Hari</option>
                            <option value="2">2 Hari</option>
                            <option value="3" selected>3 Hari</option>
                            <option value="5">5 Hari</option>
                            <option value="7">7 Hari</option>
                        </select>
                    </div>

                    <div class="rp-action-row">
                        <div class="rp-qty-stepper">
                            <button type="button" onclick="ubahQty(-1)">&minus;</button>
                            <input type="number" id="inputQtyDetail" name="jml_disewa" value="1" min="1" max="<?= $maxQtyAwal ?>" readonly>
                            <button type="button" onclick="ubahQty(1)">+</button>
                        </div>

                        <button type="submit" class="rp-btn-primary">
                            &#128722; Tambah ke Keranjang
                        </button>
                    </div>
                </form>
            <?php else: ?>
                <button type="button" class="rp-btn-disabled" disabled>Stok Tidak Tersedia</button>
            <?php endif; ?>
        </div>
    </section>


    <section>
        <div class="rp-tabs-header">
            <button type="button" class="rp-tab-btn active" onclick="bukaTab(this, 'tabDeskripsi')">Deskripsi</button>
            <button type="button" class="rp-tab-btn" onclick="bukaTab(this, 'tabKetentuan')">Ketentuan Sewa</button>
        </div>

        <div id="tabDeskripsi" class="rp-tab-panel active">
            <p><?= nl2br(htmlspecialchars($barang['deskripsi'] ?? 'Tidak ada deskripsi tambahan.', ENT_QUOTES, 'UTF-8')) ?></p>
            <p>
                <strong>Kondisi:</strong> <?= htmlspecialchars($barang['kondisi'] ?? 'Baik', ENT_QUOTES, 'UTF-8') ?>
            </p>
        </div>

        <div id="tabKetentuan" class="rp-tab-panel">
            <ul class="rp-u-padding-left-18px rp-u-margin-0">
                <li>Pembayaran dilakukan melalui Transfer Bank, E-Wallet, atau QRIS setelah ketersediaan dikonfirmasi oleh Admin.</li>
                <li>Kostum dan properti wajib dikembalikan dalam kondisi bersih dan utuh sesuai jadwal pengembalian.</li>
                <li>Keterlambatan pengembalian atau kerusakan barang akan dikenakan denda sesuai ketentuan yang berlaku.</li>
            </ul>
        </div>
    </section>
</div>

<script src="<?= $baseUrl ?>/assets/js/detail.js?v=<?= filemtime(__DIR__ . '/../../assets/js/detail.js') ?>" defer></script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>