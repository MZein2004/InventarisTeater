<footer class="rp-admin-bottom-bar">
    <strong>RUANG PERAN / OPERASIONAL TEATER</strong>
    <span>Sistem Inventaris Teater &bull; <?= date('d F Y') ?></span>
</footer>
</main>
</div>
</div>

<script>
    (function() {
        const sidebar = document.getElementById('rpAdminSidebar');
        const backdrop = document.getElementById('rpAdminBackdrop');
        const openBtn = document.getElementById('rpAdminOpenBtn');
        const closeBtn = document.getElementById('rpAdminCloseBtn');

        function toggleSidebar(buka) {
            if (!sidebar || !backdrop) return;
            sidebar.classList.toggle('is-open', buka);
            backdrop.classList.toggle('is-open', buka);
        }

        if (openBtn) openBtn.addEventListener('click', () => toggleSidebar(true));
        if (closeBtn) closeBtn.addEventListener('click', () => toggleSidebar(false));
        if (backdrop) backdrop.addEventListener('click', () => toggleSidebar(false));

        document.addEventListener('click', function(e) {
            if (!e.target.closest('.rp-topbar-user-wrap')) {
                const topMenu = document.getElementById('rpTopUserMenu');
                if (topMenu) topMenu.classList.remove('is-open');
            }
        });
    })();
</script>
</body>

</html>