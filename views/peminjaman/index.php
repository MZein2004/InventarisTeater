<?php
$isAdmin      = ($_SESSION['role'] ?? 'admin') === 'admin';
$pageTitle    = $isAdmin ? 'Data Peminjaman' : 'Peminjaman Saya';
$pageSubtitle = $isAdmin ? 'Verifikasi permohonan, bukti pembayaran transfer, dan penyerahan barang.' : 'Daftar pengajuan, rincian tagihan, dan unggah bukti transfer Anda.';
$activeMenu   = $isAdmin ? 'peminjaman' : 'peminjaman-saya';
$activeStatus = $activeStatus ?? '';
$loans        = $loans ?? [];

require __DIR__ . '/../layouts/header.php';
?>

<section class="section-block">
    <?php if (!$isAdmin): ?>
        <div class="card" style="padding: 1rem; margin-bottom: 1rem;">
            <strong>Rekening & E-Wallet Resmi Pembayaran Sewa:</strong>
            <ul style="margin: 0.5rem 0 0 1.25rem;">
                <li><strong>BCA:</strong> 1234567890 a.n. Bendahara Teater</li>
                <li><strong>BRI:</strong> 0987654321 a.n. Bendahara Teater</li>
                <li><strong>DANA / GoPay / ShopeePay:</strong> 081234567890 a.n. Bendahara Teater</li>
            </ul>
        </div>
    <?php endif; ?>

    <nav class="status-tabs" aria-label="Filter Status Peminjaman">
        <a href="<?= $baseUrl ?>/index.php?page=<?= $activeMenu ?>&status=Menunggu" class="tab-pill <?= $activeStatus === 'Menunggu' ? 'is-active' : '' ?>">Menunggu</a>
        <a href="<?= $baseUrl ?>/index.php?page=<?= $activeMenu ?>&status=Disetujui" class="tab-pill <?= $activeStatus === 'Disetujui' ? 'is-active' : '' ?>">Disetujui</a>
        <a href="<?= $baseUrl ?>/index.php?page=<?= $activeMenu ?>&status=Dipinjam" class="tab-pill <?= $activeStatus === 'Dipinjam' ? 'is-active' : '' ?>">Dipinjam</a>
        <a href="<?= $baseUrl ?>/index.php?page=<?= $activeMenu ?>&status=Selesai" class="tab-pill <?= $activeStatus === 'Selesai' ? 'is-active' : '' ?>">Selesai</a>
        <a href="<?= $baseUrl ?>/index.php?page=<?= $activeMenu ?>&status=Ditolak" class="tab-pill <?= $activeStatus === 'Ditolak' ? 'is-active' : '' ?>">Ditolak</a>
        <a href="<?= $baseUrl ?>/index.php?page=<?= $activeMenu ?>" class="tab-pill <?= $activeStatus === '' ? 'is-active' : '' ?>">Semua</a>
    </nav>

    <div class="card table-card">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <?php if ($isAdmin): ?>
                            <th>Nama Peminjam</th>
                        <?php endif; ?>
                        <th>Rincian Barang & Subtotal</th>
                        <th>Jadwal Sewa</th>
                        <th>Total & Pembayaran</th>
                        <th>Status Pinjam</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1;
                    foreach ($loans as $row): ?>
                        <?php
                        $status      = $row['status_peminjaman'] ?? '';
                        $statusBayar = $row['status_pembayaran'] ?? 'Belum dibayar';
                        $bukti       = $row['bukti_pembayaran'] ?? '';
                        ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <?php if ($isAdmin): ?>
                                <td><?= htmlspecialchars($row['nama_peminjam'], ENT_QUOTES, 'UTF-8') ?></td>
                            <?php endif; ?>
                            <td><?= nl2br(htmlspecialchars($row['nama_barang'], ENT_QUOTES, 'UTF-8')) ?></td>
                            <td>
                                <?= htmlspecialchars($row['tgl_rencana_pinjam'], ENT_QUOTES, 'UTF-8') ?><br>
                                s.d. <?= htmlspecialchars($row['tgl_rencana_kembali'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                                <strong>Rp <?= number_format((float)($row['total_biaya'] ?? 0), 0, ',', '.') ?></strong><br>
                                <small><?= htmlspecialchars((string)($row['metode_pembayaran'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></small><br>
                                <span class="badge <?= $statusBayar === 'Lunas' ? 'badge-success' : ($statusBayar === 'Menunggu Verifikasi' ? 'badge-warning' : 'badge-danger') ?>">
                                    <?= htmlspecialchars($statusBayar, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <?php if ($bukti !== ''): ?>
                                    <br><a href="<?= $baseUrl ?>/assets/uploads/bukti/<?= urlencode($bukti) ?>" target="_blank" style="font-size: 0.85rem;">Lihat Bukti Transfer</a>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge badge-status"><?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?></span>
                            </td>
                            <td>
                                <div class="action-group" style="display: flex; flex-direction: column; gap: 0.4rem;">
                                    <?php if ($isAdmin): ?>
                                        <?php if ($status === 'Menunggu'): ?>
                                            <form method="post" action="<?= $baseUrl ?>/index.php?action=peminjaman-verifikasi" style="display:inline;">
                                                <input type="hidden" name="id_peminjaman" value="<?= htmlspecialchars($row['id_peminjaman'], ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="aksi" value="Disetujui">
                                                <button type="submit" class="btn-icon btn-icon-primary">Setujui</button>
                                            </form>
                                            <form method="post" action="<?= $baseUrl ?>/index.php?action=peminjaman-verifikasi" style="display:inline;">
                                                <input type="hidden" name="id_peminjaman" value="<?= htmlspecialchars($row['id_peminjaman'], ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="aksi" value="Ditolak">
                                                <button type="submit" class="btn-icon btn-icon-danger" onclick="return confirm('Tolak permohonan ini?')">Tolak</button>
                                            </form>
                                        <?php endif; ?>

                                        <?php if ($statusBayar === 'Menunggu Verifikasi'): ?>
                                            <form method="post" action="<?= $baseUrl ?>/index.php?action=peminjaman-verifikasi-bayar" style="display:inline;">
                                                <input type="hidden" name="id_peminjaman" value="<?= htmlspecialchars($row['id_peminjaman'], ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="aksi" value="Lunas">
                                                <button type="submit" class="btn-icon btn-icon-primary">Konfirmasi Lunas</button>
                                            </form>
                                            <form method="post" action="<?= $baseUrl ?>/index.php?action=peminjaman-verifikasi-bayar" style="display:inline;">
                                                <input type="hidden" name="id_peminjaman" value="<?= htmlspecialchars($row['id_peminjaman'], ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="aksi" value="Tolak">
                                                <button type="submit" class="btn-icon btn-icon-danger">Tolak Bukti</button>
                                            </form>
                                        <?php endif; ?>

                                        <?php if ($status === 'Disetujui'): ?>
                                            <form method="post" action="<?= $baseUrl ?>/index.php?action=peminjaman-serahkan" style="display:inline;">
                                                <input type="hidden" name="id_peminjaman" value="<?= htmlspecialchars($row['id_peminjaman'], ENT_QUOTES, 'UTF-8') ?>">
                                                <button type="submit" class="btn-icon btn-icon-primary">Serahkan Barang</button>
                                            </form>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <?php if ($status === 'Disetujui' && $statusBayar === 'Belum dibayar'): ?>
                                            <form method="post" action="<?= $baseUrl ?>/index.php?action=peminjaman-bukti" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 0.3rem;">
                                                <input type="hidden" name="id_peminjaman" value="<?= htmlspecialchars($row['id_peminjaman'], ENT_QUOTES, 'UTF-8') ?>">
                                                <select name="metode_pembayaran" class="form-control" style="font-size: 0.85rem;">
                                                    <option value="Transfer Bank BCA" <?= ($row['metode_pembayaran'] ?? '') === 'Transfer Bank BCA' ? 'selected' : '' ?>>Transfer BCA</option>
                                                    <option value="Transfer Bank BRI" <?= ($row['metode_pembayaran'] ?? '') === 'Transfer Bank BRI' ? 'selected' : '' ?>>Transfer BRI</option>
                                                    <option value="E-Wallet DANA / GoPay" <?= ($row['metode_pembayaran'] ?? '') === 'E-Wallet DANA / GoPay' ? 'selected' : '' ?>>DANA / GoPay</option>
                                                    <option value="QRIS" <?= ($row['metode_pembayaran'] ?? '') === 'QRIS' ? 'selected' : '' ?>>QRIS</option>
                                                </select>
                                                <input type="file" name="bukti_pembayaran" accept=".jpg,.jpeg,.png,.webp,.pdf" required style="font-size: 0.8rem;">
                                                <button type="submit" class="btn-icon btn-icon-primary">Kirim Bukti Bayar</button>
                                            </form>
                                        <?php elseif ($status === 'Menunggu'): ?>
                                            <small class="text-muted">Menunggu persetujuan stok</small>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<?php require __DIR__ . '/../layouts/footer.php'; ?>