<?php $baseUrl = $baseUrl ?? rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/'); ?>
</main>

<footer class="rp-footer-rich" id="rpFooter">
    <div class="rp-footer-grid">
        <div class="rp-footer-col-brand">
            <img src="<?= $baseUrl ?>/assets/images/poster-ruang-peran.png"
                alt="Ruang Peran"
                class="rp-footer-logo-img"
                onerror="this.style.display='none'">
            <p class="rp-footer-desc">
                Ruang Peran hadir untuk mendukung kreativitas panggung dan kebutuhan inventaris pertunjukan teater secara tertata.
            </p>
        </div>

        <div class="rp-footer-col">
            <h3>Navigasi</h3>
            <ul>
                <li><a href="<?= $baseUrl ?>/index.php?page=home">Beranda</a></li>
                <li><a href="<?= $baseUrl ?>/index.php?page=katalog">Katalog Koleksi</a></li>
                <li><a href="<?= $baseUrl ?>/index.php?page=home#tentang">Tentang Layanan</a></li>
                <li><a href="<?= $baseUrl ?>/index.php?page=home#cara-kerja">Cara Penyewaan</a></li>
            </ul>
        </div>

        <div class="rp-footer-col">
            <h3>Layanan</h3>
            <ul>
                <li><a href="<?= $baseUrl ?>/index.php?page=katalog&q=Kostum">Sewa Kostum Teater</a></li>
                <li><a href="<?= $baseUrl ?>/index.php?page=katalog&q=Properti">Properti Panggung</a></li>
                <li><a href="<?= $baseUrl ?>/index.php?page=katalog&q=Aksesori">Aksesori &amp; Perlengkapan</a></li>
                <li><a href="<?= $baseUrl ?>/index.php?page=keranjang">Pengajuan penyewaan</a></li>
            </ul>
        </div>

        <div class="rp-footer-col">
            <h3>Kontak</h3>
            <p>Email: <a href="mailto:ruangperan01@gmail.com">ruangperan01@gmail.com</a></p>
            <p>WhatsApp: <a href="https://wa.me/62873788171738?text=Halo%20Admin%20Ruang%20Peran%2C%20saya%20ingin%20bertanya%20mengenai%20penyewaan%20kostum%20teater." target="_blank" rel="noopener">+62 873-78817-1738</a></p>
        </div>
    </div>

    <div class="rp-footer-bottom">
        <p>&copy; <?= date('Y') ?> Ruang Peran — Sistem Inventaris &amp; Penyewaan Kostum/Properti Teater.</p>
    </div>
</footer>

<script src="<?= $baseUrl ?>/assets/js/progress.js" defer></script>
<script src="<?= $baseUrl ?>/assets/js/main.js"></script>
</body>

</html>