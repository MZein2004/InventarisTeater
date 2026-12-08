<!-- views/layouts/footer.php -->
<?php
$baseUrl = $baseUrl ?? rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
$role    = isset($_SESSION['id_pengguna']) ? ($_SESSION['role'] ?? 'peminjam') : 'guest';
?>
</main>

<?php if ($role !== 'admin'): ?>
    <footer class="rp-footer" id="contact">
        <div class="rp-footer-inner">
            <!-- Brand Kiri -->
            <a href="<?= $baseUrl ?>/index.php?page=home" class="rp-footer-brand">
                <span class="rp-footer-brand-badge" aria-hidden="true">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12 2L4 5v6.09c0 5.05 3.41 9.76 8 10.91 4.59-1.15 8-5.86 8-10.91V5l-8-3z" />
                    </svg>
                </span>
                <span>Ruang Peran</span>
            </a>

            <!-- Link Tengah -->
            <ul class="rp-footer-links">
                <li><a href="<?= $baseUrl ?>/index.php?page=home">Beranda</a></li>
                <li><a href="<?= $baseUrl ?>/index.php?page=katalog">Kategori</a></li>
                <li><a href="<?= $baseUrl ?>/index.php?page=home#how-it-works">FAQ</a></li>
                <li><a href="<?= $baseUrl ?>/index.php?page=home#contact">Kontak</a></li>
            </ul>

            <!-- Ikon Sosial Media Kanan -->
            <div class="rp-footer-socials" aria-label="Media Sosial Ruang Peran">
                <a href="#contact" title="Instagram">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect>
                        <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path>
                        <line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line>
                    </svg>
                </a>
                <a href="#contact" title="YouTube">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M22.54 6.42a2.78 2.78 0 0 0-1.94-2C18.88 4 12 4 12 4s-6.88 0-8.6.46a2.78 2.78 0 0 0-1.94 2A29 29 0 0 0 1 11.75a29 29 0 0 0 .46 5.33A2.78 2.78 0 0 0 3.4 19c1.72.46 8.6.46 8.6.46s6.88 0 8.6-.46a2.78 2.78 0 0 0 1.94-2 29 29 0 0 0 .46-5.25 29 29 0 0 0-.46-5.33z"></path>
                        <polygon points="9.75 15.02 15.5 11.75 9.75 8.48 9.75 15.02"></polygon>
                    </svg>
                </a>
                <a href="#contact" title="TikTok">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M9 12a4 4 0 1 0 4 4V4a5 5 0 0 0 5 5"></path>
                    </svg>
                </a>
            </div>
        </div>
    </footer>
<?php endif; ?>

</body>

</html>