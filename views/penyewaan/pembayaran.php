<!-- views/penyewaan/pembayaran.php -->
<?php
$pageTitle    = 'Instruksi Pembayaran - Ruang Peran';
$activeMenu   = 'penyewaan-saya';
$transaksi    = $transaksi ?? [];
$errorMessage = $errorMessage ?? '';
$infoMessage  = $infoMessage ?? '';

require __DIR__ . '/../layouts/header.php';

$idPenyewaan = (string)($transaksi['id_penyewaan'] ?? '');
$metode      = trim((string)($transaksi['metode_pembayaran'] ?? 'QRIS'));
$totalBayar  = (float)($transaksi['total_biaya'] ?? 0);
$statusBayar = (string)($transaksi['status_pembayaran'] ?? 'Belum dibayar');

$isQris     = strcasecmp($metode, 'QRIS') === 0;
$isTunai    = stripos($metode, 'Tunai') !== false;
$isTransfer = stripos($metode, 'Transfer') !== false;
$isBri      = stripos($metode, 'BRI') !== false;

$statusAlertClass = match ($statusBayar) {
    'Lunas'               => 'rp-alert-success',
    'Menunggu Verifikasi' => 'rp-alert-warning',
    default               => 'rp-alert-error',
};
?>

<div class="rp-container">
    <?php if ($errorMessage !== ''): ?>
        <div class="rp-alert rp-alert-error rp-pay-alert-top">
            <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if ($infoMessage !== ''): ?>
        <div class="rp-alert rp-alert-success rp-pay-alert-top">
            <?= htmlspecialchars($infoMessage, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <section class="rp-form-section rp-pay-card">
        <?php if ($idPenyewaan === ''): ?>
            <div class="rp-pay-empty">
                <h2 class="rp-section-heading">Data transaksi tidak ditemukan</h2>
                <p class="rp-pay-muted">Silakan kembali ke halaman Penyewaan Saya untuk memilih transaksi yang aktif.</p>
                <a href="<?= $baseUrl ?>/index.php?page=penyewaan-saya" class="rp-btn-primary">Lihat Penyewaan Saya</a>
            </div>
        <?php else: ?>
            <div class="rp-pay-head">
                <h2 class="rp-section-heading rp-pay-title">Instruksi Pembayaran</h2>
                <span class="rp-pay-code"><?= htmlspecialchars($idPenyewaan, ENT_QUOTES, 'UTF-8') ?></span>
            </div>

            <div class="rp-pay-total-box">
                <p class="rp-pay-label">Total yang Harus Dibayar</p>
                <p class="rp-pay-amount">Rp <?= number_format($totalBayar, 0, ',', '.') ?></p>
                <p class="rp-pay-meta">
                    Metode: <strong><?= htmlspecialchars($metode, ENT_QUOTES, 'UTF-8') ?></strong>
                </p>
            </div>

            <?php if ($isQris): ?>
                <div class="rp-pay-qris-box">
                    <p class="rp-pay-qris-title">QRIS SIMULASI &mdash; RUANG PERAN</p>
                    <p class="rp-pay-muted">NMID: ID102026000012345 (Mode Demo)</p>

                    <svg width="170" height="170" viewBox="0 0 21 21" shape-rendering="crispEdges" class="rp-pay-qr-svg" aria-label="Kode QRIS simulasi">
                        <path fill="#241916" d="M0,0h7v7h-7z M1,1v5h5v-5z M2,2h3v3h-3z
                            M14,0h7v7h-7z M15,1v5h5v-5z M16,2h3v3h-3z
                            M0,14h7v7h-7z M1,15v5h5v-5z M2,16h3v3h-3z
                            M9,1h1v2h-1z M11,2h2v1h-2z M8,4h2v2h-2z M11,5h2v2h-2z
                            M1,9h2v2h-2z M4,8h2v1h-2z M5,10h3v2h-3z M9,8h3v3h-3z
                            M13,9h2v2h-2z M16,8h4v1h-4z M17,10h3v2h-3z
                            M9,13h2v3h-2z M12,13h3v1h-3z M14,15h2v2h-2z M17,14h3v3h-3z
                            M9,17h3v3h-3z M13,18h2v2h-2z M16,18h4v2h-4z" />
                    </svg>

                    <p class="rp-pay-muted">
                        Pindai kode QRIS di atas sesuai nominal tagihan. Tidak perlu unggah bukti; admin akan memverifikasi setelah notifikasi diterima.
                    </p>
                </div>

            <?php elseif ($isTunai): ?>
                <div class="rp-pay-dest-box">
                    <p class="rp-pay-label">Pembayaran Tunai di Tempat</p>
                    <p class="rp-pay-muted">
                        Silakan lakukan pembayaran langsung ke pengelola Ruang Peran saat pengambilan barang dan sebutkan ID transaksi <strong><?= htmlspecialchars($idPenyewaan, ENT_QUOTES, 'UTF-8') ?></strong>.
                    </p>
                </div>

            <?php elseif ($isTransfer): ?>
                <div class="rp-pay-dest-box">
                    <p class="rp-pay-label"><?= $isBri ? 'Bank BRI' : 'Bank BCA' ?> &mdash; Rekening Resmi</p>
                    <div class="rp-pay-copy-row">
                        <strong id="noTujuanBayar" class="rp-pay-account"><?= $isBri ? '0987654321' : '1234567890' ?></strong>
                        <button type="button" class="rp-btn-outline" onclick="salinTujuanBayar()">Salin</button>
                    </div>
                    <p class="rp-pay-muted">a.n. Bendahara Teater. Tidak perlu unggah bukti; admin memverifikasi otomatis dari notifikasi transfer.</p>
                </div>

            <?php else: ?>
                <div class="rp-pay-dest-box">
                    <p class="rp-pay-label">E-Wallet Resmi (DANA / GoPay / ShopeePay / OVO)</p>
                    <div class="rp-pay-copy-row">
                        <strong id="noTujuanBayar" class="rp-pay-account">081234567890</strong>
                        <button type="button" class="rp-btn-outline" onclick="salinTujuanBayar()">Salin</button>
                    </div>
                    <p class="rp-pay-muted">a.n. Bendahara Teater. Tidak perlu unggah bukti; admin memverifikasi otomatis dari notifikasi transfer.</p>
                </div>
            <?php endif; ?>

            <div class="rp-alert <?= $statusAlertClass ?> rp-pay-status-box">
                Status pembayaran saat ini: <strong><?= htmlspecialchars($statusBayar, ENT_QUOTES, 'UTF-8') ?></strong>.
            </div>

            <div class="rp-pay-actions">
                <a href="<?= $baseUrl ?>/index.php?page=penyewaan-saya" class="rp-btn-primary rp-pay-btn">
                    Lihat Penyewaan Saya
                </a>
                <a href="<?= $baseUrl ?>/index.php?page=dashboard" class="rp-btn-outline rp-pay-btn">
                    &larr; Kembali ke Dashboard
                </a>
            </div>
        <?php endif; ?>
    </section>
</div>

<script>
    async function salinTujuanBayar() {
        const teks = (document.getElementById('noTujuanBayar')?.textContent || '').replace(/\s+/g, '');
        if (!teks) return;

        try {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(teks);
            } else {
                const area = document.createElement('textarea');
                area.value = teks;
                area.setAttribute('readonly', '');
                area.style.position = 'fixed';
                area.style.opacity = '0';
                document.body.appendChild(area);
                area.select();
                document.execCommand('copy');
                document.body.removeChild(area);
            }
            alert('Nomor tujuan pembayaran berhasil disalin: ' + teks);
        } catch (err) {
            alert('Gagal menyalin otomatis. Silakan salin manual: ' + teks);
        }
    }
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>