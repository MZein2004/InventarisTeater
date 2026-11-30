<!-- views/peminjaman/keranjang.php -->
<?php
$pageTitle    = 'Keranjang Sewa & Checkout';
$activeMenu   = 'keranjang';
$cartItems    = $cartItems ?? [];
$userProfile  = $userProfile ?? null;
$errorMessage = $errorMessage ?? '';
$infoMessage  = $infoMessage ?? '';

require __DIR__ . '/../layouts/header.php';
?>

<section>
    <h1>Keranjang Sewa</h1>
    <p>Periksa kembali kostum dan properti yang Anda pilih.</p>

    <?php if ($errorMessage !== ''): ?>
        <p><strong>Error:</strong> <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <?php if ($infoMessage !== ''): ?>
        <p><strong>Info:</strong> <?= htmlspecialchars($infoMessage, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <?php if (empty($cartItems)): ?>
        <p>Keranjang sewa Anda masih kosong.</p>
        <a href="<?= $baseUrl ?>/index.php?page=katalog">Lanjut Belanja</a>
    <?php else: ?>
        <!-- Bagian 1: Tabel Keranjang Sewa -->
        <form method="post" action="<?= $baseUrl ?>/index.php?action=keranjang-update">
            <table border="1" cellpadding="6" cellspacing="0">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Ukuran</th>
                        <th>Harga / Hari</th>
                        <th>Jumlah</th>
                        <th>Subtotal / Hari</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $subtotalHarian = 0; ?>
                    <?php foreach ($cartItems as $item): ?>
                        <?php
                        $harga = (float)($item['harga_sewa'] ?? 0);
                        $qty   = (int)$item['qty_keranjang'];
                        $sub   = $harga * $qty;
                        $subtotalHarian += $sub;
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($item['nama_barang'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($item['ukuran_keranjang'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                            <td>Rp <?= number_format($harga, 0, ',', '.') ?></td>
                            <td>
                                <input type="number"
                                    name="qty[<?= htmlspecialchars($item['id_barang'], ENT_QUOTES, 'UTF-8') ?>]"
                                    value="<?= $qty ?>"
                                    min="1"
                                    max="<?= (int)$item['jumlah_tersedia'] ?>">
                            </td>
                            <td><strong>Rp <?= number_format($sub, 0, ',', '.') ?></strong></td>
                            <td>
                                <a href="<?= $baseUrl ?>/index.php?action=keranjang-hapus&id_barang=<?= urlencode($item['id_barang']) ?>">Hapus</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <p>
                <a href="<?= $baseUrl ?>/index.php?page=katalog">&larr; Lanjut Belanja</a>
                <button type="submit">Perbarui Jumlah</button>
            </p>
        </form>

        <hr>

        <!-- Bagian 2: Checkout (Informasi Penyewa & Ringkasan Pesanan) -->
        <h2>Checkout</h2>
        <?php if (!isset($_SESSION['id_pengguna'])): ?>
            <p>Total tarif harian: <strong>Rp <?= number_format($subtotalHarian, 0, ',', '.') ?> / hari</strong>.</p>
            <p>Silakan masuk atau daftar akun untuk melengkapi informasi penyewa dan mengajukan peminjaman.</p>
            <a href="<?= $baseUrl ?>/index.php?page=login&redirect=keranjang">Masuk untuk Checkout</a>
            <a href="<?= $baseUrl ?>/index.php?page=register">Daftar Akun Baru</a>
        <?php else: ?>
            <form method="post" action="<?= $baseUrl ?>/index.php?action=keranjang-checkout">
                <fieldset>
                    <legend><strong>Informasi Penyewa</strong></legend>
                    <div>
                        <label>Nama Lengkap</label><br>
                        <input type="text" value="<?= htmlspecialchars($userProfile['nama'] ?? ($_SESSION['nama'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" readonly>
                    </div>
                    <div>
                        <label>Email</label><br>
                        <input type="email" value="<?= htmlspecialchars($userProfile['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" readonly>
                    </div>
                    <div>
                        <label>No. WhatsApp / Telepon</label><br>
                        <input type="text" value="<?= htmlspecialchars($userProfile['no_telp'] ?? '-', ENT_QUOTES, 'UTF-8') ?>" readonly>
                    </div>
                </fieldset>

                <fieldset>
                    <legend><strong>Periode Sewa &amp; Pembayaran</strong></legend>
                    <div>
                        <label for="tgl_rencana_pinjam">Tanggal Rencana Pinjam</label><br>
                        <input type="date" id="tgl_rencana_pinjam" name="tgl_rencana_pinjam" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div>
                        <label for="tgl_rencana_kembali">Tanggal Rencana Kembali</label><br>
                        <input type="date" id="tgl_rencana_kembali" name="tgl_rencana_kembali" required>
                    </div>
                    <div>
                        <label for="metode_pembayaran">Metode Pembayaran Transfer</label><br>
                        <select id="metode_pembayaran" name="metode_pembayaran" required>
                            <option value="Transfer Bank BCA">Transfer Bank BCA (1234567890 a.n. Bendahara Teater)</option>
                            <option value="Transfer Bank BRI">Transfer Bank BRI (0987654321 a.n. Bendahara Teater)</option>
                            <option value="E-Wallet DANA / GoPay">E-Wallet DANA / GoPay (081234567890)</option>
                            <option value="QRIS">QRIS</option>
                        </select>
                    </div>
                </fieldset>

                <fieldset>
                    <legend><strong>Ringkasan Pesanan</strong></legend>
                    <ul>
                        <?php foreach ($cartItems as $item): ?>
                            <li>
                                <?= htmlspecialchars($item['nama_barang'], ENT_QUOTES, 'UTF-8') ?>
                                (<?= (int)$item['qty_keranjang'] ?>x) —
                                Rp <?= number_format((float)$item['harga_sewa'] * (int)$item['qty_keranjang'], 0, ',', '.') ?> / hari
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <p>Subtotal per Hari: <strong>Rp <?= number_format($subtotalHarian, 0, ',', '.') ?></strong></p>
                    <p>Durasi Sewa: <strong id="teksDurasi">1</strong> hari</p>
                    <p>Total Tagihan: <strong id="teksTotal">Rp <?= number_format($subtotalHarian, 0, ',', '.') ?></strong></p>
                </fieldset>

                <button type="submit">Ajukan Peminjaman &amp; Lanjut ke Pembayaran</button>
            </form>

            <script>
                (function() {
                    const harian = <?= json_encode($subtotalHarian) ?>;
                    const tglP = document.getElementById('tgl_rencana_pinjam');
                    const tglK = document.getElementById('tgl_rencana_kembali');

                    function hitung() {
                        if (!tglP.value || !tglK.value) return;
                        const diff = Math.round((new Date(tglK.value) - new Date(tglP.value)) / 86400000);
                        const hari = Math.max(1, isNaN(diff) ? 1 : diff);
                        document.getElementById('teksDurasi').textContent = hari;
                        document.getElementById('teksTotal').textContent = 'Rp ' + (harian * hari).toLocaleString('id-ID');
                    }
                    tglP.addEventListener('change', hitung);
                    tglK.addEventListener('change', hitung);
                })();
            </script>
        <?php endif; ?>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../layouts/footer.php'; ?>