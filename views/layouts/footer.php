<!-- views/layouts/footer.php -->
<?php
$baseUrl        = $baseUrl ?? rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
?>
</main>

<footer id="contact">
    <div>
        <strong>StageWear</strong>
        <p>Penyewaan kostum dan properti teater berkualitas untuk setiap pertunjukan Anda.</p>
    </div>
    <div>
        <h4>Quick Links</h4>
        <ul>
            <li><a href="<?= $baseUrl ?>/index.php?page=home">Home</a></li>
            <li><a href="<?= $baseUrl ?>/index.php?page=katalog">Catalog</a></li>
            <li><a href="<?= $baseUrl ?>/index.php?page=keranjang">Keranjang</a></li>
        </ul>
    </div>
    <div>
        <h4>Contact Us</h4>
        <p>WhatsApp: 0812-3456-7890</p>
        <p>Email: admin@stagewear.local</p>
    </div>
    <p>&copy; <?= date('Y') ?> StageWear - Sistem Inventaris Kostum &amp; Properti Teater</p>
</footer>
</body>

</html>