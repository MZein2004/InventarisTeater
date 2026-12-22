<?php
$isAdmin      = ($_SESSION['role'] ?? '') === 'admin';
$activeStatus = $activeStatus ?? '';
$loans        = $loans ?? [];
$penyewaList  = $penyewaList ?? [];
$barangList   = $barangList ?? [];
$varianMap    = $varianMap ?? [];
$ongkirFlat   = max(0, (float)($ongkirFlat ?? 0));
$csrfToken    = (string)($csrfToken ?? ($_SESSION['csrf_token'] ?? ''));
$csrfField    = '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') . '">';
$errorMsg     = trim((string)($_GET['error'] ?? ''));
$successKey   = trim((string)($_GET['success'] ?? ''));
$successMsg   = match ($successKey) {
    ''           => '',
    'pengiriman' => 'Data pengiriman berhasil diperbarui.',
    'serahkan'   => 'Barang berhasil diserahkan ke penyewa.',
    'verifikasi' => 'Status pengajuan penyewaan berhasil diperbarui.',
    'bayar'      => 'Status pembayaran berhasil diperbarui.',
    default      => 'Transaksi penyewaan baru berhasil ditambahkan.',
};

$badgePengiriman = static function (string $status): string {
    return match ($status) {
        'Diterima'   => 'rp-badge-success',
        'Dikirim'    => 'rp-badge-warning',
        'Diproses'   => 'rp-badge-info',
        'Dibatalkan' => 'rp-badge-danger',
        default      => 'rp-badge-pending',
    };
};

if ($isAdmin):
    $pageTitle  = 'Penyewaan - Ruang Peran';
    $activeMenu = 'penyewaan';

    $filterQ      = trim((string)($_GET['q'] ?? ''));
    $filterStatus = trim((string)($_GET['status'] ?? $activeStatus));
    $hasFilter    = ($filterQ !== '' || $filterStatus !== '');

    $hariIni    = date('Y-m-d');
    $bulanIniYm = date('Y-m');
    $namaBulanId = [
        '01' => 'Januari',
        '02' => 'Februari',
        '03' => 'Maret',
        '04' => 'April',
        '05' => 'Mei',
        '06' => 'Juni',
        '07' => 'Juli',
        '08' => 'Agustus',
        '09' => 'September',
        '10' => 'Oktober',
        '11' => 'November',
        '12' => 'Desember',
    ];
    $labelBulanIni = ($namaBulanId[date('m')] ?? date('F')) . ' ' . date('Y');

    $formatTanggalId = static function (?string $tgl) use ($namaBulanId): string {
        if (!$tgl || trim($tgl) === '') return '-';
        $ts = strtotime($tgl);
        if ($ts === false) return $tgl;
        $blnSingkat = substr($namaBulanId[date('m', $ts)] ?? date('M', $ts), 0, 3);
        return date('d', $ts) . ' ' . $blnSingkat . ' ' . date('Y', $ts);
    };

    $statBulanIni  = 0;
    $statAktif     = 0;
    $statMenunggu  = 0;
    $statTerlambat = 0;

    foreach ($loans as $row) {
        $st         = (string)($row['status_penyewaan'] ?? '');
        $tglAjukan  = (string)($row['tgl_pengajuan'] ?? '');
        $tglSewa    = (string)($row['tgl_rencana_sewa'] ?? '');
        $tglTenggat = (string)($row['tgl_rencana_kembali'] ?? '');

        if (str_starts_with($tglAjukan, $bulanIniYm) || str_starts_with($tglSewa, $bulanIniYm)) {
            $statBulanIni++;
        }
        if (in_array($st, ['Disetujui', 'Disewa'], true)) {
            $statAktif++;
            if ($tglTenggat !== '' && $tglTenggat < $hariIni) {
                $statTerlambat++;
            }
        }
        if ($st === 'Menunggu') {
            $statMenunggu++;
        }
    }

    $filteredLoans = array_values(array_filter($loans, function (array $row) use ($filterQ, $filterStatus, $hariIni): bool {
        $st          = (string)($row['status_penyewaan'] ?? '');
        $tglTenggat  = (string)($row['tgl_rencana_kembali'] ?? '');
        $isTerlambat = in_array($st, ['Disetujui', 'Disewa'], true) && $tglTenggat !== '' && $tglTenggat < $hariIni;

        if ($filterStatus !== '') {
            if ($filterStatus === 'Terlambat') {
                if (!$isTerlambat) return false;
            } elseif (strcasecmp($st, $filterStatus) !== 0) {
                return false;
            }
        }

        if ($filterQ !== '') {
            $cocokId     = stripos((string)($row['id_penyewaan'] ?? ''), $filterQ) !== false;
            $cocokNama   = stripos((string)($row['nama_penyewa'] ?? ''), $filterQ) !== false;
            $cocokBarang = stripos((string)($row['nama_barang'] ?? ''), $filterQ) !== false;
            $cocokResi   = stripos((string)($row['no_resi'] ?? ''), $filterQ) !== false;
            if (!$cocokId && !$cocokNama && !$cocokBarang && !$cocokResi) {
                return false;
            }
        }
        return true;
    }));

    $jumlahTampil = count($filteredLoans);

    require __DIR__ . '/../layouts/admin_header.php';
?>


    <div class="rp-inv-page-head">
        <div>
            <div class="rp-inv-eyebrow">OPERASIONAL TEATER</div>
            <h1 class="rp-inv-heading">Penyewaan</h1>
            <p class="rp-inv-sub">Tinjau permintaan, atur pengiriman, dan pantau barang yang sedang disewa.</p>
        </div>

        <button type="button" class="rp-btn-primary rp-btn-pill-crimson" onclick="bukaModalPenyewaanBaru()">
            + Penyewaan baru
        </button>
    </div>

    <?php if ($errorMsg !== ''): ?>
        <div class="rp-alert rp-alert-error">
            <?= htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if ($successMsg !== ''): ?>
        <div class="rp-alert rp-alert-success">
            <?= htmlspecialchars($successMsg, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>


    <section class="rp-sewa-stats-4" aria-label="Ringkasan Data Penyewaan">
        <article class="rp-inv-stat-card is-featured">
            <div class="rp-inv-stat-top">
                <span>Transaksi bulan ini</span>
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2" />
                    <rect x="9" y="3" width="6" height="4" rx="1" />
                    <path d="M9 12h6M9 16h4" />
                </svg>
            </div>
            <strong class="rp-inv-stat-num"><?= number_format($statBulanIni, 0, ',', '.') ?></strong>
            <span class="rp-inv-stat-hint"><?= htmlspecialchars($labelBulanIni, ENT_QUOTES, 'UTF-8') ?></span>
        </article>

        <article class="rp-inv-stat-card">
            <div class="rp-inv-stat-top">
                <span>Penyewaan aktif</span>
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                    <polyline points="20 6 9 17 4 12" />
                </svg>
            </div>
            <strong class="rp-inv-stat-num"><?= number_format($statAktif, 0, ',', '.') ?></strong>
            <span class="rp-inv-stat-hint">Termasuk yang terlambat</span>
        </article>

        <article class="rp-inv-stat-card">
            <div class="rp-inv-stat-top">
                <span>Menunggu persetujuan</span>
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path d="M18 20V10M12 20V4M6 20v-6" />
                </svg>
            </div>
            <strong class="rp-inv-stat-num"><?= number_format($statMenunggu, 0, ',', '.') ?></strong>
            <span class="rp-inv-stat-hint">Perlu ditinjau admin</span>
        </article>

        <article class="rp-inv-stat-card">
            <div class="rp-inv-stat-top">
                <span>Terlambat</span>
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <circle cx="12" cy="12" r="9" />
                    <polyline points="12 7 12 12 15 14" />
                </svg>
            </div>
            <strong class="rp-inv-stat-num"><?= number_format($statTerlambat, 0, ',', '.') ?></strong>
            <span class="rp-inv-stat-hint">Melewati tenggat</span>
        </article>
    </section>


    <section class="rp-inv-panel">
        <div class="rp-inv-panel-head">
            <div>
                <h2 class="rp-inv-panel-title">Daftar penyewaan</h2>
                <p class="rp-inv-panel-sub">Urutkan transaksi berdasarkan aktivitas terakhir.</p>
            </div>

            <button type="button" class="rp-inv-export-btn" onclick="eksporPenyewaanCSV()">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                    <polyline points="7 10 12 15 17 10" />
                    <line x1="12" y1="15" x2="12" y2="3" />
                </svg>
                Ekspor
            </button>
        </div>


        <form method="get" action="<?= $baseUrl ?>/index.php" class="rp-inv-toolbar">
            <input type="hidden" name="page" value="penyewaan">

            <div class="rp-inv-status-tabs" role="tablist">
                <button type="button"
                    class="rp-inv-tab <?= $filterStatus === '' ? 'is-active' : '' ?>"
                    onclick="pilihTabStatus(this, '')">
                    Semua transaksi
                </button>
                <button type="button"
                    class="rp-inv-tab <?= $filterStatus === 'Menunggu' ? 'is-active' : '' ?>"
                    onclick="pilihTabStatus(this, 'Menunggu')">
                    Menunggu
                </button>
                <button type="button"
                    class="rp-inv-tab <?= $filterStatus === 'Disewa' ? 'is-active' : '' ?>"
                    onclick="pilihTabStatus(this, 'Disewa')">
                    Disewa
                </button>
                <button type="button"
                    class="rp-inv-tab <?= $filterStatus === 'Selesai' ? 'is-active' : '' ?>"
                    onclick="pilihTabStatus(this, 'Selesai')">
                    Dikembalikan
                </button>
            </div>

            <div class="rp-inv-search-filters">
                <div class="rp-inv-search-wrap">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8" />
                        <line x1="21" y1="21" x2="16.65" y2="16.65" />
                    </svg>
                    <label for="searchSewa" class="rp-sr-only">Cari ID transaksi, penyewa, atau resi</label>
                    <input type="search" id="searchSewa" name="q" class="rp-inv-search-input"
                        value="<?= htmlspecialchars($filterQ, ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="Cari ID, penyewa, atau resi">
                </div>

                <label for="filterStatusSewa" class="rp-sr-only">Semua status</label>
                <select id="filterStatusSewa" name="status" class="rp-inv-cat-select" onchange="this.form.submit()">
                    <option value="" <?= $filterStatus === '' ? 'selected' : '' ?>>Semua status</option>
                    <option value="Menunggu" <?= $filterStatus === 'Menunggu' ? 'selected' : '' ?>>Menunggu</option>
                    <option value="Disetujui" <?= $filterStatus === 'Disetujui' ? 'selected' : '' ?>>Disetujui</option>
                    <option value="Disewa" <?= $filterStatus === 'Disewa' ? 'selected' : '' ?>>Disewa</option>
                    <option value="Terlambat" <?= $filterStatus === 'Terlambat' ? 'selected' : '' ?>>Terlambat</option>
                    <option value="Selesai" <?= $filterStatus === 'Selesai' ? 'selected' : '' ?>>Dikembalikan</option>
                    <option value="Ditolak" <?= $filterStatus === 'Ditolak' ? 'selected' : '' ?>>Ditolak</option>
                </select>

                <?php if ($hasFilter): ?>
                    <a href="<?= $baseUrl ?>/index.php?page=penyewaan" class="rp-inv-reset-link">Reset</a>
                <?php endif; ?>
            </div>
        </form>


        <div class="rp-table-wrap">
            <table class="rp-inv-table" id="tabelPenyewaan">
                <thead>
                    <tr>
                        <th>ID transaksi</th>
                        <th>Penyewa</th>
                        <th>Barang utama</th>
                        <th>Mulai</th>
                        <th>Tenggat</th>
                        <th>Pengiriman</th>
                        <th>Status</th>
                        <th class="rp-th-actions"></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($filteredLoans)): ?>
                        <tr>
                            <td colspan="8" class="rp-table-empty">
                                <p class="rp-table-empty-title">Data transaksi penyewaan tidak ditemukan.</p>
                                <p class="rp-table-empty-sub">
                                    <?= $hasFilter ? 'Tidak ada transaksi yang cocok dengan filter pencarian saat ini.' : 'Belum ada pengajuan penyewaan yang tercatat.' ?>
                                </p>
                                <?php if ($hasFilter): ?>
                                    <a href="<?= $baseUrl ?>/index.php?page=penyewaan" class="rp-btn-outline">Tampilkan Semua Transaksi</a>
                                <?php else: ?>
                                    <button type="button" class="rp-btn-primary rp-btn-pill-crimson" onclick="bukaModalPenyewaanBaru()">
                                        + Catat Penyewaan Pertama
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($filteredLoans as $row): ?>
                            <?php
                            $idTrx            = (string)($row['id_penyewaan'] ?? '');
                            $namaPenyewa      = (string)($row['nama_penyewa'] ?? '-');
                            $rawBarang        = (string)($row['nama_barang'] ?? '-');
                            $barisBarang      = array_values(array_filter(array_map('trim', explode("\n", $rawBarang))));
                            $barangUtama      = $barisBarang[0] ?? '-';
                            $barangUtamaClean = preg_replace('/\s*\(\d+x\s*-\s*Rp\s*[\d.,]+\)$/', '', $barangUtama);
                            $sisaItem         = count($barisBarang) - 1;

                            $tglMulai      = $formatTanggalId((string)($row['tgl_rencana_sewa'] ?? ''));
                            $tglTenggatRaw = (string)($row['tgl_rencana_kembali'] ?? '');
                            $tglTenggat    = $formatTanggalId($tglTenggatRaw);

                            $status      = (string)($row['status_penyewaan'] ?? '');
                            $statusBayar = (string)($row['status_pembayaran'] ?? 'Belum dibayar');
                            $metodeBayar = (string)($row['metode_pembayaran'] ?? '-');
                            $totalBiaya  = 'Rp ' . number_format((float)($row['total_biaya'] ?? 0), 0, ',', '.');
                            $isTerlambat = in_array($status, ['Disetujui', 'Disewa'], true) && $tglTenggatRaw !== '' && $tglTenggatRaw < $hariIni;

                            $metodeAmbil  = (string)($row['metode_pengambilan'] ?? 'Ambil Sendiri');
                            $isDikirim    = $metodeAmbil === 'Dikirim';
                            $statusKirim  = (string)($row['status_pengiriman'] ?? 'Menunggu');
                            $kurir        = (string)($row['kurir'] ?? '');
                            $noResi       = (string)($row['no_resi'] ?? '');
                            $biayaKirim   = (float)($row['biaya_pengiriman'] ?? $row['ongkir'] ?? 0);
                            $namaPenerima = (string)($row['nama_penerima'] ?? '');
                            $telpPenerima = (string)($row['no_telp_penerima'] ?? '');
                            $alamatKirim  = (string)($row['alamat_pengiriman'] ?? '');
                            $catatanKirim = (string)($row['catatan_pengiriman'] ?? '');
                            $tglKirim     = $formatTanggalId((string)($row['tgl_kirim'] ?? ''));
                            $tglDiterima  = $formatTanggalId((string)($row['tgl_diterima'] ?? ''));
                            ?>
                            <tr>
                                <td class="rp-inv-td-code">
                                    <?= htmlspecialchars($idTrx, ENT_QUOTES, 'UTF-8') ?>
                                </td>
                                <td>
                                    <strong class="rp-text-strong">
                                        <?= htmlspecialchars($namaPenyewa, ENT_QUOTES, 'UTF-8') ?>
                                    </strong>
                                </td>
                                <td>
                                    <span><?= htmlspecialchars((string)$barangUtamaClean, ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php if ($sisaItem > 0): ?>
                                        <span class="rp-sub-note">+<?= $sisaItem ?> barang lainnya</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($tglMulai, ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($tglTenggat, ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <?php if ($isDikirim): ?>
                                        <div class="rp-stack-xs">
                                            <span class="rp-badge <?= $badgePengiriman($statusKirim) ?>">
                                                Dikirim &bull; <?= htmlspecialchars($statusKirim, ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                            <?php if ($kurir !== '' || $noResi !== ''): ?>
                                                <span class="rp-sub-meta">
                                                    <?= htmlspecialchars(trim($kurir . ($noResi !== '' ? ' / ' . $noResi : '')), ENT_QUOTES, 'UTF-8') ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="rp-badge rp-badge-muted">Ambil Sendiri</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="rp-stack-xs">
                                        <?php if ($isTerlambat): ?>
                                            <span class="rp-badge rp-badge-danger">Terlambat</span>
                                        <?php elseif ($status === 'Disewa'): ?>
                                            <span class="rp-badge rp-badge-warning">Disewa</span>
                                        <?php elseif ($status === 'Selesai'): ?>
                                            <span class="rp-badge rp-badge-success">Dikembalikan</span>
                                        <?php elseif ($status === 'Menunggu'): ?>
                                            <span class="rp-badge rp-badge-pending">Menunggu</span>
                                        <?php elseif ($status === 'Disetujui'): ?>
                                            <span class="rp-badge rp-badge-info">Disetujui</span>
                                        <?php else: ?>
                                            <span class="rp-badge rp-badge-muted"><?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endif; ?>

                                        <?php if ($statusBayar === 'Menunggu verifikasi'): ?>
                                            <span class="rp-badge rp-badge-pending rp-badge-xs">Verifikasi Bayar</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="rp-inv-act-cell">
                                    <button type="button" class="rp-inv-dots-btn" aria-label="Menu aksi transaksi" onclick="toggleSewaActionMenu(this)">
                                        &bull;&bull;&bull;
                                    </button>

                                    <div class="rp-inv-dropdown rp-inv-dropdown-wide">
                                        <button type="button" class="rp-inv-drop-btn"
                                            data-id="<?= htmlspecialchars($idTrx, ENT_QUOTES, 'UTF-8') ?>"
                                            data-penyewa="<?= htmlspecialchars($namaPenyewa, ENT_QUOTES, 'UTF-8') ?>"
                                            data-barang="<?= htmlspecialchars($rawBarang, ENT_QUOTES, 'UTF-8') ?>"
                                            data-jadwal="<?= htmlspecialchars($tglMulai . ' s.d. ' . $tglTenggat, ENT_QUOTES, 'UTF-8') ?>"
                                            data-total="<?= htmlspecialchars($totalBiaya, ENT_QUOTES, 'UTF-8') ?>"
                                            data-metode="<?= htmlspecialchars($metodeBayar, ENT_QUOTES, 'UTF-8') ?>"
                                            data-statusbayar="<?= htmlspecialchars($statusBayar, ENT_QUOTES, 'UTF-8') ?>"
                                            data-metodeambil="<?= htmlspecialchars($metodeAmbil, ENT_QUOTES, 'UTF-8') ?>"
                                            data-statuskirim="<?= htmlspecialchars($statusKirim, ENT_QUOTES, 'UTF-8') ?>"
                                            data-penerima="<?= htmlspecialchars($namaPenerima, ENT_QUOTES, 'UTF-8') ?>"
                                            data-telppenerima="<?= htmlspecialchars($telpPenerima, ENT_QUOTES, 'UTF-8') ?>"
                                            data-alamat="<?= htmlspecialchars($alamatKirim, ENT_QUOTES, 'UTF-8') ?>"
                                            data-ongkir="<?= htmlspecialchars('Rp ' . number_format($biayaKirim, 0, ',', '.'), ENT_QUOTES, 'UTF-8') ?>"
                                            data-kurir="<?= htmlspecialchars($kurir, ENT_QUOTES, 'UTF-8') ?>"
                                            data-resi="<?= htmlspecialchars($noResi, ENT_QUOTES, 'UTF-8') ?>"
                                            data-tglkirim="<?= htmlspecialchars($tglKirim, ENT_QUOTES, 'UTF-8') ?>"
                                            data-tglditerima="<?= htmlspecialchars($tglDiterima, ENT_QUOTES, 'UTF-8') ?>"
                                            data-catatankirim="<?= htmlspecialchars($catatanKirim, ENT_QUOTES, 'UTF-8') ?>"
                                            onclick="bukaModalDetailSewa(this)">
                                            Detail &amp; Pembayaran
                                        </button>

                                        <?php if ($status === 'Menunggu'): ?>
                                            <form method="post" action="<?= $baseUrl ?>/index.php?action=penyewaan-verifikasi">
                                                <?= $csrfField ?>
                                                <input type="hidden" name="id_penyewaan" value="<?= htmlspecialchars($idTrx, ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="aksi" value="Disetujui">
                                                <button type="submit" class="rp-inv-drop-btn is-success">Setujui</button>
                                            </form>
                                            <form method="post" action="<?= $baseUrl ?>/index.php?action=penyewaan-verifikasi"
                                                onsubmit="return confirm('Tolak permohonan penyewaan ini?');">
                                                <?= $csrfField ?>
                                                <input type="hidden" name="id_penyewaan" value="<?= htmlspecialchars($idTrx, ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="aksi" value="Ditolak">
                                                <button type="submit" class="rp-inv-drop-btn is-danger">Tolak</button>
                                            </form>
                                        <?php endif; ?>

                                        <?php if (in_array($statusBayar, ['Belum dibayar', 'Menunggu verifikasi'], true) && $status !== 'Ditolak'): ?>
                                            <form method="post" action="<?= $baseUrl ?>/index.php?action=penyewaan-verifikasi-bayar">
                                                <?= $csrfField ?>
                                                <input type="hidden" name="id_penyewaan" value="<?= htmlspecialchars($idTrx, ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="aksi" value="Lunas">
                                                <button type="submit" class="rp-inv-drop-btn is-success">Konfirmasi Lunas</button>
                                            </form>
                                            <?php if ($statusBayar === 'Menunggu verifikasi'): ?>
                                                <form method="post" action="<?= $baseUrl ?>/index.php?action=penyewaan-verifikasi-bayar"
                                                    onsubmit="return confirm('Tolak status pembayaran untuk transaksi ini?');">
                                                    <?= $csrfField ?>
                                                    <input type="hidden" name="id_penyewaan" value="<?= htmlspecialchars($idTrx, ENT_QUOTES, 'UTF-8') ?>">
                                                    <input type="hidden" name="aksi" value="Tolak">
                                                    <button type="submit" class="rp-inv-drop-btn is-danger">Tolak Verifikasi</button>
                                                </form>
                                            <?php endif; ?>
                                        <?php endif; ?>

                                        <?php if ($isDikirim): ?>
                                            <button type="button" class="rp-inv-drop-btn"
                                                data-id="<?= htmlspecialchars($idTrx, ENT_QUOTES, 'UTF-8') ?>"
                                                data-statussewa="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>"
                                                data-statusbayar="<?= htmlspecialchars($statusBayar, ENT_QUOTES, 'UTF-8') ?>"
                                                data-statuskirim="<?= htmlspecialchars($statusKirim, ENT_QUOTES, 'UTF-8') ?>"
                                                data-kurir="<?= htmlspecialchars($kurir, ENT_QUOTES, 'UTF-8') ?>"
                                                data-resi="<?= htmlspecialchars($noResi, ENT_QUOTES, 'UTF-8') ?>"
                                                data-biaya="<?= htmlspecialchars((string)$biayaKirim, ENT_QUOTES, 'UTF-8') ?>"
                                                data-catatan="<?= htmlspecialchars($catatanKirim, ENT_QUOTES, 'UTF-8') ?>"
                                                onclick="bukaModalUpdatePengiriman(this)">
                                                Update Pengiriman
                                            </button>
                                        <?php elseif ($status === 'Disetujui'): ?>
                                            <form method="post" action="<?= $baseUrl ?>/index.php?action=penyewaan-serahkan">
                                                <?= $csrfField ?>
                                                <input type="hidden" name="id_penyewaan" value="<?= htmlspecialchars($idTrx, ENT_QUOTES, 'UTF-8') ?>">
                                                <button type="submit" class="rp-inv-drop-btn is-success">Serahkan Barang</button>
                                            </form>
                                        <?php endif; ?>

                                        <?php if (in_array($status, ['Disetujui', 'Disewa'], true)): ?>
                                            <a href="<?= $baseUrl ?>/index.php?page=pengembalian">Catat Pengembalian</a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>


        <div class="rp-inv-panel-foot">
            <span>Menampilkan <?= $jumlahTampil > 0 ? '1–' . $jumlahTampil : '0' ?> dari <?= $jumlahTampil ?> hasil</span>
            <div class="rp-inv-pagination">
                <span class="rp-inv-page-num">&lsaquo;</span>
                <span class="rp-inv-page-num is-active">1</span>
                <span class="rp-inv-page-num">&rsaquo;</span>
            </div>
        </div>
    </section>


    <div class="rp-modal-backdrop" id="modalDetailSewa" aria-hidden="true">
        <div class="rp-modal-card" role="dialog" aria-modal="true" aria-labelledby="judulModalDetailSewa">
            <div class="rp-modal-head">
                <div>
                    <h3 id="judulModalDetailSewa">Rincian transaksi penyewaan</h3>
                    <p id="detailSewaSub">-</p>
                </div>
                <button type="button" class="rp-modal-close" onclick="tutupSemuaModalSewa()" aria-label="Tutup">&times;</button>
            </div>

            <div class="rp-modal-form rp-modal-detail-body">
                <div>
                    <span class="rp-detail-label">Daftar barang &amp; subtotal</span>
                    <pre id="detailSewaBarang" class="rp-detail-box">-</pre>
                </div>

                <div class="rp-grid-2">
                    <div>
                        <span class="rp-detail-label">Total biaya sewa</span>
                        <strong id="detailSewaTotal" class="rp-detail-value-lg">-</strong>
                    </div>
                    <div>
                        <span class="rp-detail-label">Status pembayaran</span>
                        <strong id="detailSewaStatusBayar">-</strong>
                    </div>
                </div>

                <div class="rp-grid-2">
                    <div>
                        <span class="rp-detail-label">Metode pembayaran</span>
                        <span id="detailSewaMetode">-</span>
                    </div>
                    <div>
                        <span class="rp-detail-label">Metode pengambilan</span>
                        <strong id="detailSewaMetodeAmbil">-</strong>
                    </div>
                </div>

                <div id="detailSewaPengirimanWrap" class="rp-u-display-none rp-u-padding-top-12px rp-u-border-top-1px-solid-var-rp-border-e6ddd8">
                    <div class="rp-grid-2 rp-u-margin-bottom-10px">
                        <div>
                            <span class="rp-detail-label">Status pengiriman</span>
                            <strong id="detailSewaStatusKirim">-</strong>
                        </div>
                        <div>
                            <span class="rp-detail-label">Biaya pengiriman</span>
                            <strong id="detailSewaOngkir">-</strong>
                        </div>
                    </div>

                    <div class="rp-grid-2 rp-u-margin-bottom-10px">
                        <div>
                            <span class="rp-detail-label">Penerima</span>
                            <span id="detailSewaPenerima">-</span>
                        </div>
                        <div>
                            <span class="rp-detail-label">Kurir / No. resi</span>
                            <span id="detailSewaKurirResi">-</span>
                        </div>
                    </div>

                    <div class="rp-u-margin-bottom-10px">
                        <span class="rp-detail-label">Alamat pengiriman</span>
                        <span id="detailSewaAlamat">-</span>
                    </div>

                    <div class="rp-grid-2 rp-u-margin-bottom-10px">
                        <div>
                            <span class="rp-detail-label">Tanggal kirim</span>
                            <span id="detailSewaTglKirim">-</span>
                        </div>
                        <div>
                            <span class="rp-detail-label">Tanggal diterima</span>
                            <span id="detailSewaTglDiterima">-</span>
                        </div>
                    </div>

                    <div>
                        <span class="rp-detail-label">Catatan pengiriman</span>
                        <span id="detailSewaCatatanKirim">-</span>
                    </div>
                </div>

                <div class="rp-modal-actions">
                    <button type="button" class="rp-btn-primary rp-btn-pill-crimson" onclick="tutupSemuaModalSewa()">Tutup</button>
                </div>
            </div>
        </div>
    </div>


    <div class="rp-modal-backdrop" id="modalUpdatePengiriman" aria-hidden="true">
        <div class="rp-modal-card" role="dialog" aria-modal="true" aria-labelledby="judulModalUpdateKirim">
            <div class="rp-modal-head">
                <div>
                    <h3 id="judulModalUpdateKirim">Update pengiriman</h3>
                    <p id="krmInfoTransaksi">-</p>
                </div>
                <button type="button" class="rp-modal-close" onclick="tutupSemuaModalSewa()" aria-label="Tutup">&times;</button>
            </div>

            <form method="post" action="<?= $baseUrl ?>/index.php?action=update-pengiriman" class="rp-modal-form" id="formUpdatePengiriman">
                <?= $csrfField ?>
                <input type="hidden" name="id_penyewaan" id="krmIdPenyewaan" value="">

                <div class="rp-modal-field">
                    <label for="krmStatus">Status pengiriman *</label>
                    <select id="krmStatus" name="status_pengiriman" class="rp-input" required>
                        <option value="Menunggu">Menunggu</option>
                        <option value="Diproses">Diproses</option>
                        <option value="Dikirim">Dikirim</option>
                        <option value="Diterima">Diterima</option>
                        <option value="Dibatalkan">Dibatalkan</option>
                    </select>
                    <small id="krmStatusHint" class="rp-u-display-block rp-u-margin-top-4px rp-u-color-var-rp-muted rp-u-font-size-12px"></small>
                </div>

                <div class="rp-grid-2">
                    <div class="rp-modal-field">
                        <label for="krmKurir">Kurir / Ekspedisi <span id="krmKurirReqMark" class="rp-u-display-none">*</span></label>
                        <input type="text" id="krmKurir" name="kurir" class="rp-input" maxlength="50" placeholder="Contoh: JNE / Gosend / Lalamove">
                    </div>

                    <div class="rp-modal-field">
                        <label for="krmResi">No. Resi</label>
                        <input type="text" id="krmResi" name="no_resi" class="rp-input" maxlength="100" placeholder="Opsional jika kurir lokal">
                    </div>
                </div>

                <div class="rp-modal-field">
                    <label for="krmBiaya">Biaya pengiriman (Rp)</label>
                    <input type="number" id="krmBiaya" name="biaya_pengiriman" class="rp-input" min="0" step="100" value="0">
                    <small id="krmBiayaHint" class="rp-u-display-block rp-u-margin-top-4px rp-u-color-var-rp-muted rp-u-font-size-12px"></small>
                </div>

                <div class="rp-modal-field">
                    <label for="krmCatatan">Catatan pengiriman</label>
                    <textarea id="krmCatatan" name="catatan_pengiriman" class="rp-input" rows="2" maxlength="255" placeholder="Catatan opsional untuk internal atau penerima"></textarea>
                </div>

                <div class="rp-modal-actions">
                    <button type="button" class="rp-btn-outline" onclick="tutupSemuaModalSewa()">Batal</button>
                    <button type="submit" class="rp-btn-primary rp-btn-pill-crimson">Simpan pengiriman</button>
                </div>
            </form>
        </div>
    </div>


    <div class="rp-modal-backdrop" id="modalPenyewaanBaru" aria-hidden="true">
        <div class="rp-modal-card" role="dialog" aria-modal="true" aria-labelledby="judulModalSewaBaru">
            <div class="rp-modal-head">
                <div>
                    <h3 id="judulModalSewaBaru">Catat penyewaan baru</h3>
                    <p>Buat pengajuan penyewaan langsung atas nama pengguna terdaftar.</p>
                </div>
                <button type="button" class="rp-modal-close" onclick="tutupSemuaModalSewa()" aria-label="Tutup">&times;</button>
            </div>

            <form method="post" action="<?= $baseUrl ?>/index.php?action=penyewaan-admin-store" class="rp-modal-form">
                <?= $csrfField ?>

                <div class="rp-modal-field">
                    <label for="adminSewaPengguna">Penyewa *</label>
                    <select id="adminSewaPengguna" name="id_pengguna" class="rp-input" required>
                        <option value="">-- Pilih Penyewa --</option>
                        <?php foreach ($penyewaList as $usr): ?>
                            <?php if (($usr['role'] ?? '') === 'penyewa'): ?>
                                <option value="<?= htmlspecialchars((string)$usr['id_pengguna'], ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars((string)$usr['nama'] . ' (' . ($usr['id_pengguna'] ?? '') . ')', ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="rp-modal-field">
                    <label for="adminSewaBarang">Barang inventaris *</label>
                    <select id="adminSewaBarang" name="id_barang" class="rp-input" required onchange="muatVarianAdminSewa(this.value)">
                        <option value="">-- Pilih Barang Tersedia --</option>
                        <?php foreach ($barangList as $brg): ?>
                            <option value="<?= htmlspecialchars((string)$brg['id_barang'], ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars((string)$brg['nama_barang'] . ' (Tersedia: ' . ($brg['jumlah_tersedia'] ?? 0) . ')', ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="rp-modal-field">
                    <label for="adminSewaVarian">Ukuran / Varian *</label>
                    <select id="adminSewaVarian" name="id_varian" class="rp-input" required onchange="terapkanStokVarianAdminSewa(this)">
                        <option value="">-- Pilih Barang Terlebih Dahulu --</option>
                    </select>
                    <small id="adminSewaVarianHint" class="rp-u-display-block rp-u-margin-top-4px rp-u-color-var-rp-muted rp-u-font-size-12px"></small>
                </div>

                <div class="rp-grid-2">
                    <div class="rp-modal-field">
                        <label for="adminSewaJumlah">Jumlah unit *</label>
                        <input type="number" id="adminSewaJumlah" name="jml_disewa" class="rp-input" min="1" value="1" required>
                    </div>
                    <div class="rp-modal-field">
                        <label for="adminSewaMetode">Metode bayar</label>
                        <select id="adminSewaMetode" name="metode_pembayaran" class="rp-input">
                            <option value="Tunai di Tempat">Tunai di Tempat</option>
                            <option value="Transfer Bank BCA">Transfer Bank BCA</option>
                            <option value="Transfer Bank BRI">Transfer Bank BRI</option>
                            <option value="QRIS">QRIS</option>
                        </select>
                    </div>
                </div>

                <div class="rp-grid-2">
                    <div class="rp-modal-field">
                        <label for="adminSewaMulai">Tanggal mulai *</label>
                        <input type="date" id="adminSewaMulai" name="tgl_rencana_sewa" class="rp-input" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="rp-modal-field">
                        <label for="adminSewaTenggat">Tanggal tenggat *</label>
                        <input type="date" id="adminSewaTenggat" name="tgl_rencana_kembali" class="rp-input" value="<?= date('Y-m-d', strtotime('+3 days')) ?>" required>
                    </div>
                </div>

                <div class="rp-modal-field">
                    <label for="adminSewaPengambilan">Metode pengambilan</label>
                    <select id="adminSewaPengambilan" name="metode_pengambilan" class="rp-input" onchange="toggleAdminPengiriman(this.value)">
                        <option value="Ambil Sendiri" selected>Ambil Sendiri di Tempat (Gratis)</option>
                        <option value="Dikirim">Dikirim via Kurir (+ Rp <?= number_format($ongkirFlat, 0, ',', '.') ?>)</option>
                    </select>
                </div>

                <div id="wrapAdminPengiriman" class="rp-u-display-none rp-u-padding-top-10px rp-u-border-top-1px-solid-var-rp-border-e6ddd8">
                    <div class="rp-grid-2">
                        <div class="rp-modal-field">
                            <label for="adminNamaPenerima">Nama penerima</label>
                            <input type="text" id="adminNamaPenerima" name="nama_penerima" class="rp-input" maxlength="100" disabled>
                        </div>
                        <div class="rp-modal-field">
                            <label for="adminTelpPenerima">No. telp penerima</label>
                            <input type="text" id="adminTelpPenerima" name="no_telp_penerima" class="rp-input" maxlength="25" disabled>
                        </div>
                    </div>

                    <div class="rp-modal-field">
                        <label for="adminAlamatKirim">Alamat pengiriman *</label>
                        <textarea id="adminAlamatKirim" name="alamat_pengiriman" class="rp-input" rows="2" maxlength="500" disabled></textarea>
                    </div>

                    <div class="rp-modal-field">
                        <label for="adminCatatanKirim">Catatan pengiriman</label>
                        <input type="text" id="adminCatatanKirim" name="catatan_pengiriman" class="rp-input" maxlength="255" disabled>
                    </div>
                </div>

                <div class="rp-modal-actions">
                    <button type="button" class="rp-btn-outline" onclick="tutupSemuaModalSewa()">Batal</button>
                    <button type="submit" class="rp-btn-primary rp-btn-pill-crimson">Simpan transaksi</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        window.VARIAN_BY_BARANG = <?= json_encode((object)$varianMap, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    </script>
    <script src="<?= $baseUrl ?>/assets/js/penyewaan.js" defer></script>


<?php
    require __DIR__ . '/../layouts/admin_footer.php';
else:
    $pageTitle  = 'Penyewaan Saya - Ruang Peran';
    $activeMenu = 'penyewaan-saya';
    require __DIR__ . '/../layouts/header.php';
?>

    <div class="rp-container rp-user-page">
        <div class="rp-user-head">
            <div>
                <div class="rp-inv-eyebrow">RIWAYAT TRANSAKSI</div>
                <h1 class="rp-user-title">Penyewaan Saya</h1>
                <p class="rp-user-sub">Daftar pengajuan, rincian tagihan, status pembayaran, dan pelacakan pengiriman Anda.</p>
            </div>
            <a href="<?= $baseUrl ?>/index.php?page=katalog" class="rp-user-cta-btn">
                + Ajukan Sewa Baru
            </a>
        </div>

        <?php if ($errorMsg !== ''): ?>
            <div class="rp-alert rp-alert-error">
                <?= htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <?php if ($successMsg !== ''): ?>
            <div class="rp-alert rp-alert-success">
                <?= htmlspecialchars($successMsg, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <section class="rp-payment-info-box" aria-label="Rekening dan E-Wallet Resmi Pembayaran Sewa">
            <h2 class="rp-payment-info-title">Rekening &amp; E-Wallet Resmi Pembayaran Sewa:</h2>
            <p class="rp-payment-info-sub">Silakan lakukan transfer pembayaran sewa ke salah satu rekening atau dompet digital resmi di bawah ini:</p>

            <div class="rp-payment-cards">

                <article class="rp-payment-card">
                    <div class="rp-payment-card-head">
                        <span class="rp-payment-bank-badge is-bca" aria-hidden="true">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M3 10l9-6 9 6" />
                                <path d="M4 10h16M6 10v8M10 10v8M14 10v8M18 10v8M3 18h18" />
                            </svg>
                        </span>
                        <span class="rp-payment-bank-name">Bank Central Asia (BCA)</span>
                    </div>
                    <div class="rp-payment-card-row">
                        <strong class="rp-payment-account-num">1234567890</strong>
                        <button type="button" class="rp-btn-copy" onclick="salinNoRekening(this, '1234567890')">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <rect x="9" y="9" width="13" height="13" rx="2" />
                                <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1" />
                            </svg>
                            <span>Salin</span>
                        </button>
                    </div>
                    <p class="rp-payment-account-owner">a.n. Bendahara Teater</p>
                </article>


                <article class="rp-payment-card">
                    <div class="rp-payment-card-head">
                        <span class="rp-payment-bank-badge is-bri" aria-hidden="true">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="5" width="18" height="14" rx="2" />
                                <path d="M7 9h10M7 13h6M7 16h3" />
                            </svg>
                        </span>
                        <span class="rp-payment-bank-name">Bank Rakyat Indonesia (BRI)</span>
                    </div>
                    <div class="rp-payment-card-row">
                        <strong class="rp-payment-account-num">0987654321</strong>
                        <button type="button" class="rp-btn-copy" onclick="salinNoRekening(this, '0987654321')">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <rect x="9" y="9" width="13" height="13" rx="2" />
                                <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1" />
                            </svg>
                            <span>Salin</span>
                        </button>
                    </div>
                    <p class="rp-payment-account-owner">a.n. Bendahara Teater</p>
                </article>


                <article class="rp-payment-card">
                    <div class="rp-payment-card-head">
                        <span class="rp-ewallet-group" aria-hidden="true">
                            <span class="rp-ewallet-dot is-dana">D</span>
                            <span class="rp-ewallet-dot is-gopay">G</span>
                            <span class="rp-ewallet-dot is-shopee">S</span>
                        </span>
                        <span class="rp-payment-bank-name">E-Wallet (DANA / GoPay / ShopeePay)</span>
                    </div>
                    <div class="rp-payment-card-row">
                        <strong class="rp-payment-account-num">081234567890</strong>
                        <button type="button" class="rp-btn-copy" onclick="salinNoRekening(this, '081234567890')">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <rect x="9" y="9" width="13" height="13" rx="2" />
                                <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1" />
                            </svg>
                            <span>Salin</span>
                        </button>
                    </div>
                    <p class="rp-payment-account-owner">a.n. Bendahara Teater</p>
                </article>
            </div>
        </section>

        <nav class="rp-user-tabs" aria-label="Filter Status Penyewaan">
            <a href="<?= $baseUrl ?>/index.php?page=penyewaan-saya" class="rp-user-tab <?= $activeStatus === '' ? 'is-active' : '' ?>">Semua</a>
            <a href="<?= $baseUrl ?>/index.php?page=penyewaan-saya&status=Menunggu" class="rp-user-tab <?= $activeStatus === 'Menunggu' ? 'is-active' : '' ?>">Menunggu</a>
            <a href="<?= $baseUrl ?>/index.php?page=penyewaan-saya&status=Disetujui" class="rp-user-tab <?= $activeStatus === 'Disetujui' ? 'is-active' : '' ?>">Disetujui</a>
            <a href="<?= $baseUrl ?>/index.php?page=penyewaan-saya&status=Disewa" class="rp-user-tab <?= $activeStatus === 'Disewa' ? 'is-active' : '' ?>">Disewa</a>
            <a href="<?= $baseUrl ?>/index.php?page=penyewaan-saya&status=Selesai" class="rp-user-tab <?= $activeStatus === 'Selesai' ? 'is-active' : '' ?>">Selesai</a>
            <a href="<?= $baseUrl ?>/index.php?page=penyewaan-saya&status=Ditolak" class="rp-user-tab <?= $activeStatus === 'Ditolak' ? 'is-active' : '' ?>">Ditolak</a>
        </nav>

        <section class="rp-inv-panel rp-user-panel">
            <div class="rp-table-wrap">
                <table class="rp-inv-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Rincian Barang &amp; Subtotal</th>
                            <th>Jadwal Sewa</th>
                            <th>Pengiriman</th>
                            <th>Total &amp; Pembayaran</th>
                            <th>Status Sewa</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($loans)): ?>
                            <tr>
                                <td colspan="7" class="rp-table-empty">
                                    <p class="rp-table-empty-title">Belum ada data penyewaan.</p>
                                    <p class="rp-table-empty-sub">
                                        <?= $activeStatus !== '' ? 'Tidak ada transaksi dengan status "' . htmlspecialchars($activeStatus, ENT_QUOTES, 'UTF-8') . '".' : 'Anda belum memiliki riwayat pengajuan penyewaan.' ?>
                                    </p>
                                    <a href="<?= $baseUrl ?>/index.php?page=katalog" class="rp-user-empty-cta">Jelajahi Katalog</a>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php $no = 1; ?>
                            <?php foreach ($loans as $row): ?>
                                <?php
                                $status      = (string)($row['status_penyewaan'] ?? '');
                                $statusBayar = (string)($row['status_pembayaran'] ?? 'Belum dibayar');
                                $metodeAmbil = (string)($row['metode_pengambilan'] ?? 'Ambil Sendiri');
                                $isDikirim   = $metodeAmbil === 'Dikirim';
                                $statusKirim = (string)($row['status_pengiriman'] ?? 'Menunggu');
                                $kurir       = (string)($row['kurir'] ?? '');
                                $noResi      = (string)($row['no_resi'] ?? '');
                                $biayaKirim  = (float)($row['biaya_pengiriman'] ?? $row['ongkir'] ?? 0);
                                $tglKirim    = trim((string)($row['tgl_kirim'] ?? ''));
                                $tglDiterima = trim((string)($row['tgl_diterima'] ?? ''));

                                $badgeBayarClass = match ($statusBayar) {
                                    'Lunas'               => 'rp-badge-success',
                                    'Menunggu verifikasi' => 'rp-badge-pending',
                                    default               => 'rp-badge-danger',
                                };

                                $badgeSewaClass = match ($status) {
                                    'Selesai'   => 'rp-badge-success',
                                    'Disewa'    => 'rp-badge-warning',
                                    'Disetujui' => 'rp-badge-info',
                                    'Menunggu'  => 'rp-badge-pending',
                                    'Ditolak'   => 'rp-badge-danger',
                                    default     => 'rp-badge-muted',
                                };
                                ?>
                                <tr>
                                    <td class="rp-inv-td-code"><?= $no++ ?></td>
                                    <td><?= nl2br(htmlspecialchars((string)($row['nama_barang'] ?? '-'), ENT_QUOTES, 'UTF-8')) ?></td>
                                    <td>
                                        <?= htmlspecialchars((string)($row['tgl_rencana_sewa'] ?? '-'), ENT_QUOTES, 'UTF-8') ?><br>
                                        <span class="rp-sub-meta">s.d. <?= htmlspecialchars((string)($row['tgl_rencana_kembali'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </td>
                                    <td>
                                        <?php if ($isDikirim): ?>
                                            <div class="rp-stack-xs">
                                                <span class="rp-badge <?= $badgePengiriman($statusKirim) ?>">
                                                    Dikirim &bull; <?= htmlspecialchars($statusKirim, ENT_QUOTES, 'UTF-8') ?>
                                                </span>
                                                <?php if ($kurir !== ''): ?>
                                                    <span class="rp-sub-meta">Kurir: <?= htmlspecialchars($kurir, ENT_QUOTES, 'UTF-8') ?></span>
                                                <?php endif; ?>
                                                <?php if ($noResi !== ''): ?>
                                                    <span class="rp-sub-meta">Resi: <?= htmlspecialchars($noResi, ENT_QUOTES, 'UTF-8') ?></span>
                                                <?php endif; ?>
                                                <?php if ($tglDiterima !== ''): ?>
                                                    <span class="rp-sub-meta">Diterima: <?= htmlspecialchars(date('Y-m-d', strtotime($tglDiterima)), ENT_QUOTES, 'UTF-8') ?></span>
                                                <?php elseif ($tglKirim !== ''): ?>
                                                    <span class="rp-sub-meta">Dikirim: <?= htmlspecialchars(date('Y-m-d', strtotime($tglKirim)), ENT_QUOTES, 'UTF-8') ?></span>
                                                <?php endif; ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="rp-badge rp-badge-muted">Ambil Sendiri</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong>Rp <?= number_format((float)($row['total_biaya'] ?? 0), 0, ',', '.') ?></strong><br>
                                        <?php if ($isDikirim && $biayaKirim > 0): ?>
                                            <span class="rp-sub-meta-block">Termasuk ongkir Rp <?= number_format($biayaKirim, 0, ',', '.') ?></span>
                                        <?php endif; ?>
                                        <span class="rp-sub-meta-block">
                                            <?= htmlspecialchars((string)($row['metode_pembayaran'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                        <span class="rp-badge <?= $badgeBayarClass ?>">
                                            <?= htmlspecialchars($statusBayar, ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="rp-badge <?= $badgeSewaClass ?>">
                                            <?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if (in_array($status, ['Menunggu', 'Disetujui'], true) && $statusBayar === 'Belum dibayar'): ?>
                                            <a href="<?= $baseUrl ?>/index.php?page=pembayaran&id=<?= urlencode((string)$row['id_penyewaan']) ?>" class="rp-btn-sm-primary">
                                                Instruksi Pembayaran
                                            </a>
                                        <?php elseif ($status === 'Menunggu'): ?>
                                            <span class="rp-sub-meta">Menunggu verifikasi</span>
                                        <?php else: ?>
                                            <span class="rp-text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <script src="<?= $baseUrl ?>/assets/js/penyewaan.js" defer></script>

<?php
    require __DIR__ . '/../layouts/footer.php';
endif;
