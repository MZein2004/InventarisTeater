<?php
$baseUrl      = $baseUrl ?? rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
?>
<footer class="rp-admin-bottom-bar">
    <strong>RUANG PERAN / OPERASIONAL TEATER</strong>
    <span>Sistem Inventaris Teater &bull; <?= date('d F Y') ?></span>
</footer>
</main>
</div>
</div>

<script src="<?= $baseUrl ?>/assets/js/progress.js" defer></script>
<script src="<?= $baseUrl ?>/assets/js/footer.js" defer>

</script>
</body>

</html>