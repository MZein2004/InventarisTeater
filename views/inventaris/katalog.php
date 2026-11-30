<!-- views/inventaris/katalog.php -->
<?php
$pageTitle       = 'Explore Our Collection';
$activeMenu      = 'katalog';
$items           = $items ?? [];
$kategoris       = $kategoris ?? [];
$saranPencarian  = $saranPencarian ?? null;
$jumlahKeranjang = array_sum($_SESSION['keranjang'] ?? []);

require __DIR__ . '/../layouts/header.php';
?>

<section>
    <h1>Explore Our Collection</h1>
    <p>Temukan kostum dan properti terbaik untuk pertunjukan Anda.</p>

    <?php if (isset($_GET['added'])): ?>
        <p>
            <strong>Barang ditambahkan ke keranjang (Total: <?= (int)$jumlahKeranjang ?> unit).</strong>
            <a href="<?= $baseUrl ?>/index.php?page=keranjang">Lihat Keranjang</a>
        </p>
    <?php endif; ?>

    <!-- Panel Filter (Kiri pada mockup) -->
    <aside>
        <h2>Filter</h2>
        <form method="get" action="<?= $baseUrl ?>/index.php">
            <input type="hidden" name="page" value="katalog">

            <div>
                <label for="searchKatalog">Cari Kostum</label><br>
                <input type="search" id="searchKatalog" name="q"
                    value="<?= htmlspecialchars($_GET['q'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Search costume...">
            </div>

            <div>
                <label for="katalogKategori">Categories</label><br>
                <select id="katalogKategori" name="kategori">
                    <option value="">All Categories</option>
                    <?php foreach ($kategoris as $kat): ?>
                        <option value="<?= htmlspecialchars($kat['id_kategori'], ENT_QUOTES, 'UTF-8') ?>"
                            <?= (($_GET['kategori'] ?? '') === $kat['id_kategori']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($kat['nama_kategori'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label>Price Range (Rp / hari)</label><br>
                <input type="number" name="min_harga" min="0" step="5000" placeholder="Min Harga"
                    value="<?= htmlspecialchars($_GET['min_harga'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <input type="number" name="max_harga" min="0" step="5000" placeholder="Max Harga"
                    value="<?= htmlspecialchars($_GET['max_harga'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div>
                <label>
                    <input type="checkbox" name="tersedia" value="1"
                        <?= (($_GET['tersedia'] ?? '') === '1') ? 'checked' : '' ?>>
                    Hanya yang Tersedia
                </label>
            </div>

            <div>
                <label for="sortKatalog">Sort by</label><br>
                <select id="sortKatalog" name="sort">
                    <option value="">Default (ID)</option>
                    <option value="terbaru" <?= (($_GET['sort'] ?? '') === 'terbaru') ? 'selected' : '' ?>>Terbaru</option>
                    <option value="harga_asc" <?= (($_GET['sort'] ?? '') === 'harga_asc') ? 'selected' : '' ?>>Harga: Terendah ke Tertinggi</option>
                    <option value="harga_desc" <?= (($_GET['sort'] ?? '') === 'harga_desc') ? 'selected' : '' ?>>Harga: Tertinggi ke Terendah</option>
                </select>
            </div>

            <button type="submit">Terapkan Filter</button>
            <a href="<?= $baseUrl ?>/index.php?page=katalog">Reset</a>
        </form>
    </aside>

    <hr>

    <!-- Daftar Produk (Kanan pada mockup) -->
    <div>
        <?php if (empty($items)): ?>
            <?php if (!empty($saranPencarian)): ?>
                <p>
                    Mungkin maksud Anda:
                    <a href="<?= $baseUrl ?>/index.php?page=katalog&q=<?= urlencode($saranPencarian) ?>">
                        <strong><?= htmlspecialchars($saranPencarian, ENT_QUOTES, 'UTF-8') ?></strong>
                    </a>?
                </p>
            <?php endif; ?>
            <p>Belum ada barang yang ditemukan.</p>
        <?php else: ?>
            <?php foreach ($items as $item): ?>
                <?php $tersedia = (int)($item['jumlah_tersedia'] ?? 0); ?>
                <article>
                    <a href="<?= $baseUrl ?>/index.php?page=inventaris-detail&id=<?= urlencode($item['id_barang']) ?>">
                        <img src="<?= $baseUrl ?>/assets/uploads/<?= htmlspecialchars($item['foto'] ?: 'default.png', ENT_QUOTES, 'UTF-8') ?>"
                            alt="<?= htmlspecialchars($item['nama_barang'], ENT_QUOTES, 'UTF-8') ?>" width="180">
                        <h3><?= htmlspecialchars($item['nama_barang'], ENT_QUOTES, 'UTF-8') ?></h3>
                    </a>
                    <p><?= htmlspecialchars($item['nama_kategori'], ENT_QUOTES, 'UTF-8') ?></p>
                    <p><strong>Rp <?= number_format((float)($item['harga_sewa'] ?? 0), 0, ',', '.') ?></strong> / hari</p>
                    <p><?= $tersedia > 0 ? "Tersedia ({$tersedia} unit)" : 'Stok Habis' ?></p>

                    <?php if ($tersedia > 0): ?>
                        <form method="post" action="<?= $baseUrl ?>/index.php?action=keranjang-tambah">
                            <input type="hidden" name="id_barang" value="<?= htmlspecialchars($item['id_barang'], ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="redirect_to" value="katalog">
                            <input type="number" name="jml_dipinjam" value="1" min="1" max="<?= $tersedia ?>">
                            <button type="submit">+ Keranjang</button>
                        </form>
                    <?php endif; ?>
                    <a href="<?= $baseUrl ?>/index.php?page=inventaris-detail&id=<?= urlencode($item['id_barang']) ?>">Detail</a>
                </article>
                <hr>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/../layouts/footer.php'; ?>