<footer class="rp-admin-bottom-bar">
    <strong>RUANG PERAN / OPERASIONAL TEATER</strong>
    <span>Sistem Inventaris Teater &bull; <?= date('d F Y') ?></span>
</footer>
</main>
</div>
</div>

<script>
    (function() {
        // 1. Sidebar & tombol burger (4 elemen asli tetap lengkap)
        const sidebar = document.getElementById('rpAdminSidebar');
        const backdrop = document.getElementById('rpAdminBackdrop');
        const openBtn = document.getElementById('rpAdminOpenBtn');
        const closeBtn = document.getElementById('rpAdminCloseBtn');

        function toggleSidebar(buka) {
            if (sidebar) sidebar.classList.toggle('is-open', buka);
            if (backdrop) backdrop.classList.toggle('is-open', buka);
        }

        if (openBtn) openBtn.addEventListener('click', () => toggleSidebar(true));
        if (closeBtn) closeBtn.addEventListener('click', () => toggleSidebar(false));
        if (backdrop) backdrop.addEventListener('click', () => toggleSidebar(false));

        // 2. Dropdown profil Admin (otomatis cari di dalam pembungkus tanpa hardcode ID)
        const userWrap = document.querySelector('.rp-topbar-user-wrap');
        const userBtn = userWrap ? userWrap.querySelector('.rp-topbar-user-btn') : null;
        const topMenu = userWrap ? userWrap.querySelector('.rp-topbar-dropdown') : null;

        if (userBtn && topMenu) {
            userBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                topMenu.classList.toggle('is-open');
            });
        }

        // 3. Tutup dropdown saat klik di luar area profil
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.rp-topbar-user-wrap') && topMenu) {
                topMenu.classList.remove('is-open');
            }
        });
    })();
</script>
</body>

</html>