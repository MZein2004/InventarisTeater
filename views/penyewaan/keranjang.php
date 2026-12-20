<?php
$pageTitle    = 'Keranjang & Checkout Penyewaan - Ruang Peran';
$activeMenu   = 'keranjang';
$cartItems    = $cartItems ?? [];
$userProfile  = $userProfile ?? null;
$errorMessage = $errorMessage ?? '';
$infoMessage  = $infoMessage ?? '';
$ongkirFlat   = max(0, (float)($ongkirFlat ?? 0));
$csrfToken    = (string)($csrfToken ?? ($_SESSION['csrf_token'] ?? ''));
$isLoggedIn   = isset($_SESSION['id_pengguna']);
$isCheckout   = $isLoggedIn && ((($_GET['step'] ?? '') === 'checkout') || ($errorMessage !== ''));

$namaDefault = (string)($userProfile['nama'] ?? ($_SESSION['nama'] ?? ''));
$telpDefault = (string)($userProfile['no_telp'] ?? '');

require __DIR__ . '/../layouts/header.php';
?>

<div class="rp-container">
    <?php if ($errorMessage !== ''): ?>
        <div class="rp-alert rp-alert-error" style="margin-top:20px;">
            <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if ($infoMessage !== ''): ?>
        <div class="rp-alert rp-alert-success" style="margin-top:20px;">
            <?= htmlspecialchars($infoMessage, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if (empty($cartItems)): ?>
        <div class="rp-form-section" style="text-align:center; padding:52px 24px; margin-top:28px;">
            <p style="font-size:17px; font-weight:700; margin:0 0 8px;">Keranjang penyewaan Anda masih kosong.</p>
            <p style="color:var(--rp-muted); font-size:14px; margin:0 0 22px;">
                Silakan pilih kostum atau peralatan teater dari katalog terlebih dahulu.
            </p>
            <a href="<?= $baseUrl ?>/index.php?page=katalog" class="rp-btn-primary" style="width:auto;">
                &larr; Jelajahi Katalog
            </a>
        </div>
    <?php else: ?>

        <!-- ========================================================= -->
        <!-- BAGIAN 1: KERANJANG PENYEWAAN                             -->
        <!-- ========================================================= -->
        <div id="stepKeranjang" style="<?= $isCheckout ? 'display:none;' : '' ?>">
            <div class="rp-cart-top">
                <h1 class="rp-cart-heading">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="9" cy="21" r="1"></circle>
                        <circle cx="20" cy="21" r="1"></circle>
                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                    </svg>
                    <span>Keranjang Penyewaan</span>
                </h1>
                <a href="<?= $baseUrl ?>/index.php?page=katalog" class="rp-link-accent">Lanjut Belanja &rarr;</a>
            </div>

            <div class="rp-form-section">
                <table class="rp-cart-table">
                    <thead>
                        <tr>
                            <th style="width:42%;">Produk</th>
                            <th style="width:18%;">Durasi</th>
                            <th style="width:17%;">Harga</th>
                            <th style="width:17%;">Subtotal</th>
                            <th style="width:6%; text-align:right;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $totalAwalKeranjang = 0; ?>
                        <?php foreach ($cartItems as $item): ?>
                            <?php
                            $idBarang   = (string)$item['id_barang'];
                            $hargaItem  = (float)($item['harga_sewa'] ?? 0);
                            $qtyItem    = (int)$item['qty_keranjang'];
                            $tarifBaris = $hargaItem * $qtyItem;
                            $subAwal    = $tarifBaris * 3;
                            $totalAwalKeranjang += $subAwal;
                            $fotoFile   = !empty($item['foto']) ? basename((string)$item['foto']) : 'default.png';
                            $thumbSrc   = htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') . '/assets/uploads/' . rawurlencode($fotoFile);
                            ?>
                            <tr class="rp-cart-row" data-id="<?= htmlspecialchars($idBarang, ENT_QUOTES, 'UTF-8') ?>" data-tarif="<?= $tarifBaris ?>">
                                <td>
                                    <div class="rp-cart-prod-cell">
                                        <img src="<?= $thumbSrc ?>"
                                            alt="<?= htmlspecialchars($item['nama_barang'], ENT_QUOTES, 'UTF-8') ?>"
                                            class="rp-summary-thumb"
                                            onerror="this.style.visibility='hidden'">
                                        <div>
                                            <p class="rp-summary-name">
                                                <?= htmlspecialchars($item['nama_barang'], ENT_QUOTES, 'UTF-8') ?>
                                                <?= $qtyItem > 1 ? '(' . $qtyItem . 'x)' : '' ?>
                                            </p>
                                            <p class="rp-summary-meta" style="margin:0;">
                                                Ukuran: <?= htmlspecialchars($item['ukuran_keranjang'] ?? 'M', ENT_QUOTES, 'UTF-8') ?>
                                            </p>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <select class="rp-select rp-cart-durasi" style="min-width:110px;" aria-label="Durasi sewa">
                                        <option value="1">1 Hari</option>
                                        <option value="2">2 Hari</option>
                                        <option value="3" selected>3 Hari</option>
                                        <option value="5">5 Hari</option>
                                        <option value="7">7 Hari</option>
                                    </select>
                                </td>

                                <td style="font-size:14px;">
                                    Rp <?= number_format($hargaItem, 0, ',', '.') ?>
                                </td>

                                <td class="rp-cart-row-sub" style="font-size:14px; font-weight:700;">
                                    Rp <?= number_format($subAwal, 0, ',', '.') ?>
                                </td>

                                <td style="text-align:right;">
                                    <form method="post" action="<?= $baseUrl ?>/index.php?action=keranjang-hapus&id_barang=<?= urlencode($idBarang) ?>" style="display:inline; margin:0;">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="id_barang" value="<?= htmlspecialchars($idBarang, ENT_QUOTES, 'UTF-8') ?>">
                                        <button type="submit"
                                            class="rp-cart-trash"
                                            title="Hapus dari keranjang"
                                            aria-label="Hapus item"
                                            style="background:none; border:none; cursor:pointer; padding:0;">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <polyline points="3 6 5 6 21 6"></polyline>
                                                <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path>
                                                <path d="M10 11v6"></path>
                                                <path d="M14 11v6"></path>
                                                <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"></path>
                                            </svg>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div class="rp-cart-footer">
                    <div class="rp-cart-total-bar">
                        <span class="rp-summary-total-label">Total</span>
                        <span class="rp-summary-total-val" id="teksTotalKeranjang">
                            Rp <?= number_format($totalAwalKeranjang, 0, ',', '.') ?>
                        </span>
                    </div>

                    <div class="rp-cart-actions">
                        <a href="<?= $baseUrl ?>/index.php?page=katalog" class="rp-btn-outline">
                            &larr; Lanjut Belanja
                        </a>

                        <?php if (isset($_SESSION['id_pengguna'])): ?>
                            <button type="button" class="rp-btn-primary" onclick="bukaLangkahCheckout()">
                                Checkout &rarr;
                            </button>
                        <?php else: ?>
                            <a href="<?= $baseUrl ?>/index.php?page=login&redirect=keranjang" class="rp-btn-primary">
                                Checkout &rarr;
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================================= -->
        <!-- BAGIAN 2: CHECKOUT (INFORMASI PENYEWA & RINGKASAN)        -->
        <!-- ========================================================= -->
        <div id="stepCheckout" style="<?= $isCheckout ? '' : 'display:none;' ?>">
            <div class="rp-checkout-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
                <div>
                    <h1 class="rp-checkout-title">Checkout Penyewaan</h1>
                    <p style="color:var(--rp-muted); margin:0; font-size:14px;">
                        Lengkapi informasi penyewa, metode pengambilan, dan pembayaran untuk mengonfirmasi pesanan.
                    </p>
                </div>
                <button type="button" class="rp-btn-outline" onclick="kembaliKeKeranjang()">
                    &larr; Ubah Keranjang
                </button>
            </div>

            <form method="post" action="<?= $baseUrl ?>/index.php?action=keranjang-checkout" class="rp-checkout-layout" id="formCheckoutKeranjang">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                <!-- KOLOM KIRI: Informasi Penyewa, Pengambilan & Pembayaran -->
                <div>
                    <section class="rp-form-section">
                        <h2 class="rp-section-heading">Informasi Penyewa</h2>

                        <div class="rp-input-group">
                            <label for="checkoutNama">Nama Lengkap *</label>
                            <input type="text" id="checkoutNama" class="rp-input"
                                placeholder="Masukkan nama lengkap"
                                value="<?= htmlspecialchars($namaDefault, ENT_QUOTES, 'UTF-8') ?>"
                                <?= isset($_SESSION['id_pengguna']) ? 'readonly' : 'required' ?>>
                        </div>

                        <div class="rp-input-group">
                            <label for="checkoutEmail">Email *</label>
                            <input type="email" id="checkoutEmail" class="rp-input"
                                placeholder="Masukkan email"
                                value="<?= htmlspecialchars($userProfile['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                <?= isset($_SESSION['id_pengguna']) ? 'readonly' : 'required' ?>>
                        </div>

                        <div class="rp-input-group">
                            <label for="checkoutTelp">No. Telepon *</label>
                            <input type="text" id="checkoutTelp" class="rp-input"
                                placeholder="Masukkan nomor WhatsApp"
                                value="<?= htmlspecialchars($telpDefault, ENT_QUOTES, 'UTF-8') ?>"
                                <?= isset($_SESSION['id_pengguna']) ? 'readonly' : 'required' ?>>
                        </div>

                        <div class="rp-date-grid">
                            <div class="rp-input-group" style="margin-bottom:0;">
                                <label for="tgl_rencana_sewa">Tanggal Mulai Sewa *</label>
                                <input type="date" id="tgl_rencana_sewa" name="tgl_rencana_sewa"
                                    class="rp-input" value="<?= date('Y-m-d') ?>" min="<?= date('Y-m-d') ?>" required>
                            </div>

                            <div class="rp-input-group" style="margin-bottom:0;">
                                <label for="tgl_rencana_kembali">Tanggal Kembali *</label>
                                <input type="date" id="tgl_rencana_kembali" name="tgl_rencana_kembali"
                                    class="rp-input" value="<?= date('Y-m-d', strtotime('+3 days')) ?>" min="<?= date('Y-m-d') ?>" required>
                            </div>
                        </div>
                    </section>

                    <section class="rp-form-section">
                        <h2 class="rp-section-heading">Metode Pengambilan</h2>

                        <div class="rp-payment-list">
                            <label class="rp-payment-option">
                                <input type="radio" name="metode_pengambilan" value="Ambil Sendiri" checked required>
                                <span>Ambil Sendiri di Ruang Peran (Gratis)</span>
                            </label>

                            <label class="rp-payment-option">
                                <input type="radio" name="metode_pengambilan" value="Dikirim">
                                <span>Dikirim via Kurir / Ekspedisi (+ Rp <?= number_format($ongkirFlat, 0, ',', '.') ?>)</span>
                            </label>
                        </div>

                        <div id="wrapAlamatKeranjang" style="display:none; margin-top:16px; padding-top:16px; border-top:1px solid var(--rp-border, #e6ddd8);">
                            <div class="rp-date-grid" style="margin-bottom:14px;">
                                <div class="rp-input-group" style="margin-bottom:0;">
                                    <label for="nama_penerima">Nama Penerima</label>
                                    <input type="text" id="nama_penerima" name="nama_penerima" class="rp-input"
                                        maxlength="100" placeholder="Nama penerima paket"
                                        value="<?= htmlspecialchars($namaDefault, ENT_QUOTES, 'UTF-8') ?>" disabled>
                                </div>

                                <div class="rp-input-group" style="margin-bottom:0;">
                                    <label for="no_telp_penerima">No. Telepon Penerima</label>
                                    <input type="text" id="no_telp_penerima" name="no_telp_penerima" class="rp-input"
                                        maxlength="25" placeholder="Contoh: 081234567890"
                                        value="<?= htmlspecialchars($telpDefault, ENT_QUOTES, 'UTF-8') ?>" disabled>
                                </div>
                            </div>

                            <div class="rp-input-group">
                                <label for="alamat_pengiriman">Alamat Pengiriman Lengkap *</label>
                                <textarea id="alamat_pengiriman" name="alamat_pengiriman" class="rp-input"
                                    rows="3" maxlength="500"
                                    placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan, kecamatan, kota, dan patokan."
                                    disabled></textarea>
                            </div>

                            <div class="rp-input-group" style="margin-bottom:0;">
                                <label for="catatan_pengiriman">Catatan untuk Kurir (Opsional)</label>
                                <input type="text" id="catatan_pengiriman" name="catatan_pengiriman" class="rp-input"
                                    maxlength="255" placeholder="Contoh: Titip di pos satpam / jam antar sore" disabled>
                            </div>
                        </div>
                    </section>

                    <section class="rp-form-section">
                        <h2 class="rp-section-heading">Metode Pembayaran</h2>

                        <div class="rp-payment-list">
                            <label class="rp-payment-option">
                                <input type="radio" name="metode_pembayaran" value="Transfer Bank" checked required>
                                <span>Transfer Bank</span>
                            </label>

                            <label class="rp-payment-option">
                                <input type="radio" name="metode_pembayaran" value="E-Wallet (OVO, DANA, GoPay)">
                                <span>E-Wallet (OVO, DANA, GoPay)</span>
                            </label>

                            <label class="rp-payment-option">
                                <input type="radio" name="metode_pembayaran" value="QRIS">
                                <span>QRIS</span>
                            </label>
                        </div>
                    </section>
                </div>

                <!-- KOLOM KANAN: Ringkasan Pesanan -->
                <aside class="rp-summary-card" data-ongkir-flat="<?= htmlspecialchars((string)$ongkirFlat, ENT_QUOTES, 'UTF-8') ?>">
                    <h2 class="rp-section-heading">Ringkasan Pesanan</h2>

                    <div class="rp-summary-list">
                        <?php $totalHarianCheckout = 0; ?>
                        <?php foreach ($cartItems as $item): ?>
                            <?php
                            $hargaItem = (float)($item['harga_sewa'] ?? 0);
                            $qtyItem   = (int)$item['qty_keranjang'];
                            $subHarian = $hargaItem * $qtyItem;
                            $totalHarianCheckout += $subHarian;
                            $fotoFile  = !empty($item['foto']) ? basename((string)$item['foto']) : 'default.png';
                            $thumbSrc  = htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') . '/assets/uploads/' . rawurlencode($fotoFile);
                            ?>
                            <div class="rp-summary-item" data-harian="<?= $subHarian ?>">
                                <img src="<?= $thumbSrc ?>"
                                    alt="<?= htmlspecialchars($item['nama_barang'], ENT_QUOTES, 'UTF-8') ?>"
                                    class="rp-summary-thumb"
                                    onerror="this.style.visibility='hidden'">

                                <div class="rp-summary-info">
                                    <p class="rp-summary-name">
                                        <?= htmlspecialchars($item['nama_barang'], ENT_QUOTES, 'UTF-8') ?>
                                        <?= $qtyItem > 1 ? '(' . $qtyItem . 'x)' : '' ?>
                                    </p>
                                    <p class="rp-summary-meta">
                                        <span class="rp-item-hari">3</span> Hari
                                    </p>
                                    <p class="rp-summary-price rp-item-subtotal">
                                        Rp <?= number_format($subHarian * 3, 0, ',', '.') ?>
                                    </p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <hr class="rp-summary-divider">

                    <div style="display:flex; justify-content:space-between; font-size:14px; color:var(--rp-muted); margin-bottom:8px;">
                        <span>Subtotal Sewa</span>
                        <span id="teksSubtotalCheckout">Rp <?= number_format($totalHarianCheckout * 3, 0, ',', '.') ?></span>
                    </div>

                    <div id="rowOngkirCheckout" style="display:none; justify-content:space-between; font-size:14px; color:var(--rp-muted); margin-bottom:10px;">
                        <span>Biaya Pengiriman</span>
                        <span id="teksOngkirCheckout">Rp <?= number_format($ongkirFlat, 0, ',', '.') ?></span>
                    </div>

                    <div class="rp-summary-total-row">
                        <span class="rp-summary-total-label">Total</span>
                        <span class="rp-summary-total-val" id="teksTotalCheckout">
                            Rp <?= number_format($totalHarianCheckout * 3, 0, ',', '.') ?>
                        </span>
                    </div>

                    <?php if (isset($_SESSION['id_pengguna'])): ?>
                        <button type="submit" class="rp-btn-primary">Konfirmasi Pesanan &rarr;</button>
                    <?php else: ?>
                        <a href="<?= $baseUrl ?>/index.php?page=login&redirect=keranjang" class="rp-btn-primary">
                            Masuk untuk Konfirmasi Pesanan &rarr;
                        </a>
                    <?php endif; ?>
                </aside>
            </form>
        </div>

    <?php endif; ?>
</div>

<script src="<?= $baseUrl ?>/assets/js/keranjang.js"></script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>