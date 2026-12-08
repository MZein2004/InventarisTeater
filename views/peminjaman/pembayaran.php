<!-- views/peminjaman/pembayaran.php -->
<?php
$pageTitle    = 'Instruksi Pembayaran - Ruang Peran';
$activeMenu   = 'peminjaman';
$transaksi    = $transaksi ?? [];
$errorMessage = $errorMessage ?? '';
$infoMessage  = $infoMessage ?? '';

require __DIR__ . '/../layouts/header.php';

$idPeminjaman = (string)($transaksi['id_peminjaman'] ?? '');
$metode       = (string)($transaksi['metode_pembayaran'] ?? 'QRIS');
$totalBayar   = (float)($transaksi['total_biaya'] ?? 0);
$statusBayar  = (string)($transaksi['status_pembayaran'] ?? 'Belum dibayar');
?>

<div class="rp-container">
    <?php if ($errorMessage !== ''): ?>
        <div class="rp-alert rp-alert-error" style="margin-top:20px;">
            <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if ($infoMessage !== ''): ?>
        <div class="rp-alert rp-alert-success" style="margin-top:20px;">
            <?= htmlspecialchars($infoMessage, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <section class="rp-form-section" style="max-width:520px; margin:28px auto;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
            <h2 class="rp-section-heading" style="margin:0;">Instruksi Pembayaran</h2>
            <span style="font-size:12px; font-weight:700; padding:4px 10px; border-radius:999px; background:#FDF7F7; color:var(--rp-primary); border:1px solid var(--rp-border);">
                <?= htmlspecialchars($idPeminjaman, ENT_QUOTES, 'UTF-8') ?>
            </span>
        </div>

        <div style="background:var(--rp-bg); border:1px solid var(--rp-border); border-radius:10px; padding:16px; text-align:center; margin-bottom:18px;">
            <p style="font-size:12px; color:var(--rp-muted); margin:0 0 4px;">Total yang Harus Dibayar</p>
            <p style="font-size:24px; font-weight:800; color:var(--rp-primary); margin:0;">
                Rp <?= number_format($totalBayar, 0, ',', '.') ?>
            </p>
            <p style="font-size:12px; color:var(--rp-muted); margin:6px 0 0;">
                Metode: <strong><?= htmlspecialchars($metode, ENT_QUOTES, 'UTF-8') ?></strong>
            </p>
        </div>

        <?php if ($metode === 'QRIS'): ?>
            <div style="text-align:center; padding:16px; border:1px dashed var(--rp-border); border-radius:10px; margin-bottom:18px;">
                <p style="font-size:13px; font-weight:700; letter-spacing:1px; margin:0 0 4px;">QRIS SIMULASI — RUANG PERAN</p>
                <p style="font-size:11px; color:var(--rp-muted); margin:0 0 12px;">NMID: ID102026000012345 (Mode Demo)</p>

                <svg width="170" height="170" viewBox="0 0 21 21" shape-rendering="crispEdges"
                    style="background:#FFFFFF; padding:10px; border:1px solid var(--rp-border); border-radius:8px;">
                    <path fill="#241916" d="M0,0h7v7h-7z M1,1v5h5v-5z M2,2h3v3h-3z
                        M14,0h7v7h-7z M15,1v5h5v-5z M16,2h3v3h-3z
                        M0,14h7v7h-7z M1,15v5h5v-5z M2,16h3v3h-3z
                        M9,1h1v2h-1z M11,2h2v1h-2z M8,4h2v2h-2z M11,5h2v2h-2z
                        M1,9h2v2h-2z M4,8h2v1h-2z M5,10h3v2h-3z M9,8h3v3h-3z
                        M13,9h2v2h-2z M16,8h4v1h-4z M17,10h3v2h-3z
                        M9,13h2v3h-2z M12,13h3v1h-3z M14,15h2v2h-2z M17,14h3v3h-3z
                        M9,17h3v3h-3z M13,18h2v2h-2z M16,18h4v2h-4z" />
                </svg>

                <p style="font-size:12px; color:var(--rp-muted); margin:10px 0 0;">
                    Pindai kode di atas (simulasi), lalu unggah bukti bayar di bawah ini.
                </p>
            </div>

        <?php elseif ($metode === 'Transfer Bank'): ?>
            <div style="padding:14px 16px; border:1px solid var(--rp-border); border-radius:10px; margin-bottom:18px;">
                <p style="font-size:12px; color:var(--rp-muted); margin:0 0 4px;">Bank BCA — Virtual Account Simulasi</p>
                <div style="display:flex; justify-content:space-between; align-items:center; gap:10px;">
                    <strong id="noTujuanBayar" style="font-size:18px; letter-spacing:1px;">8830 1122 3344</strong>
                    <button type="button" class="rp-btn-outline" onclick="salinTujuanBayar()">Salin</button>
                </div>
                <p style="font-size:12px; color:var(--rp-muted); margin:6px 0 0;">a.n. Ruang Peran Kostum Teater</p>
            </div>

        <?php else: ?>
            <div style="padding:14px 16px; border:1px solid var(--rp-border); border-radius:10px; margin-bottom:18px;">
                <p style="font-size:12px; color:var(--rp-muted); margin:0 0 4px;">Nomor Tujuan E-Wallet (OVO / DANA / GoPay)</p>
                <div style="display:flex; justify-content:space-between; align-items:center; gap:10px;">
                    <strong id="noTujuanBayar" style="font-size:18px; letter-spacing:1px;">0812-3456-7890</strong>
                    <button type="button" class="rp-btn-outline" onclick="salinTujuanBayar()">Salin</button>
                </div>
                <p style="font-size:12px; color:var(--rp-muted); margin:6px 0 0;">a.n. Ruang Peran Kostum Teater</p>
            </div>
        <?php endif; ?>

        <?php if ($statusBayar === 'Belum dibayar'): ?>
            <form method="post" action="<?= $baseUrl ?>/index.php?action=upload-bukti" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="id_peminjaman" value="<?= htmlspecialchars($idPeminjaman, ENT_QUOTES, 'UTF-8') ?>">

                <div class="rp-input-group">
                    <label for="bukti_pembayaran">Unggah Bukti Pembayaran (JPG/PNG) *</label>
                    <input type="file" id="bukti_pembayaran" name="bukti_pembayaran" class="rp-input" accept="image/*" required>
                </div>

                <button type="submit" class="rp-btn-primary">Kirim Bukti Pembayaran &rarr;</button>
            </form>
        <?php else: ?>
            <div class="rp-alert rp-alert-success">
                Status pembayaran saat ini: <strong><?= htmlspecialchars($statusBayar, ENT_QUOTES, 'UTF-8') ?></strong>.
            </div>
            <a href="<?= $baseUrl ?>/index.php?page=dashboard" class="rp-btn-outline" style="width:100%;">
                &larr; Kembali ke Dashboard
            </a>
        <?php endif; ?>
    </section>
</div>

<script>
    function salinTujuanBayar() {
        const teks = document.getElementById('noTujuanBayar')?.textContent.replace(/\s+/g, '') || '';
        if (teks && navigator.clipboard) {
            navigator.clipboard.writeText(teks);
            alert('Nomor tujuan pembayaran berhasil disalin: ' + teks);
        }
    }
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>