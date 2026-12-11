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
    })();
</script>
</body>

</html>