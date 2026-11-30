<!-- views/inventaris/detail.php -->
<?php
$barang     = $barang ?? [];
$pageTitle  = $barang['nama_barang'] ?? 'Detail Barang';
$activeMenu = 'katalog';
$tersedia   = (int)($barang['jumlah_tersedia'] ?? 0);

require __DIR__ . '/../layouts/header.php';
?>

<section>
    <nav aria-label="Breadcrumb">
        <a href="<?= $baseUrl ?>/index.php?page=home">Home</a> &gt;
        <a href="<?= $baseUrl ?>/index.php?page=katalog">Catalog</a> &gt;
        <span><?= htmlspecialchars($barang['nama_barang'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
    </nav>

    <?php if (isset($_GET['added'])): ?>
        <p>
            <strong>Barang berhasil masuk ke keranjang.</strong>
            <a href="<?= $baseUrl ?>/index.php?page=keranjang">Lihat Keranjang</a>
        </p>
    <?php endif; ?>

    <div>
        <img src="<?= $baseUrl ?>/assets/uploads/<?= htmlspecialchars($barang['foto'] ?: 'default.png', ENT_QUOTES, 'UTF-8') ?>"
            alt="<?= htmlspecialchars($barang['nama_barang'] ?? '', ENT_QUOTES, 'UTF-8') ?>" width="280">
    </div>

    <div>
        <h1><?= htmlspecialchars($barang['nama_barang'] ?? '', ENT_QUOTES, 'UTF-8') ?></h1>
        <p><?= htmlspecialchars($barang['nama_kategori'] ?? '-', ENT_QUOTES, 'UTF-8') ?></p>
        <p><strong>Rp <?= number_format((float)($barang['harga_sewa'] ?? 0), 0, ',', '.') ?></strong> / hari</p>
        <p><?= $tersedia > 0 ? "Tersedia ({$tersedia} dari " . (int)$barang['jumlah_stok'] . " unit)" : 'Stok Habis' ?></p>
        <p><?= nl2br(htmlspecialchars($barang['deskripsi'] ?? '', ENT_QUOTES, 'UTF-8')) ?></p>

        <?php if ($tersedia > 0): ?>
            <form method="post" action="<?= $baseUrl ?>/index.php?action=keranjang-tambah">
                <input type="hidden" name="id_barang" value="<?= htmlspecialchars($barang['id_barang'], ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="redirect_to" value="detail">

                <div>
                    <label>Ukuran Tersedia:</label><br>
                    <?php foreach (['S', 'M', 'L', 'XL'] as $uk): ?>
                        <label>
                            <input type="radio" name="ukuran" value="<?= $uk ?>" <?= $uk === 'M' ? 'checked' : '' ?>>
                            <?= $uk ?>
                        </label>
                    <?php endforeach; ?>
                </div>

                <div>
                    <label for="jml_dipinjam">Jumlah Unit:</label>
                    <input type="number" id="jml_dipinjam" name="jml_dipinjam" value="1" min="1" max="<?= $tersedia ?>" required>
                </div>

                <button type="submit">+ Tambah ke Keranjang</button>
            </form>
        <?php else: ?>
            <button type="button" disabled>Stok Habis</button>
        <?php endif; ?>

        <details open>
            <summary><strong>Detail Kostum / Properti</strong></summary>
            <p>Kode Barang: <?= htmlspecialchars($barang['id_barang'] ?? '-', ENT_QUOTES, 'UTF-8') ?></p>
            <p>Kondisi: <?= htmlspecialchars($barang['kondisi'] ?? 'Baik', ENT_QUOTES, 'UTF-8') ?></p>
        </details>

        <details>
            <summary><strong>Ketentuan Penyewaan</strong></summary>
            <ul>
                <li>Pembayaran sewa dilakukan via transfer Bank / E-Wallet setelah admin menyetujui ketersediaan stok.</li>
                <li>Keterlambatan pengembalian dikenakan denda Rp 10.000 / hari.</li>
            </ul>
        </details>
    </div>
</section>

<?php require __DIR__ . '/../layouts/footer.php'; ?>