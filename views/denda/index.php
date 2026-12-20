<?php
$isAdmin       = ($_SESSION['role'] ?? '') === 'admin';
$fines         = $fines ?? [];
$ringkasan     = $ringkasan ?? ['total_belum' => 0, 'total_lunas' => 0, 'kasus_aktif' => 0];
$activeStatus  = $activeStatus ?? '';
$items         = $items ?? [];
$recentRentals = $recentRentals ?? [];

if ($isAdmin):
    $pageTitle  = 'Denda - Ruang Peran';
    $activeMenu = 'denda';

    $filterQ      = trim((string)($_GET['q'] ?? ''));
    $filterStatus = trim((string)($_GET['status'] ?? $activeStatus));
    $hasFilter    = ($filterQ !== '' || $filterStatus !== '');

    $totalTertagih  = 0.0;
    $totalBelum     = 0.0;
    $tagihanLunas   = 0;
    $tagihanTerbuka = 0;


    $enrichedFines = [];
    $unpaidFines   = [];

    foreach ($fines as $fine) {
        $st     = trim((string)($fine['status_pembayaran'] ?? 'Belum dibayar'));
        $biaya  = (float)($fine['jml_biaya'] ?? 0);
        $rawAls = trim((string)($fine['alasan'] ?? '-'));

        // Ekstrak alasan bersih, ID transaksi, dan nama penyewa dari format:
        // "Alasan [SWA00001 | Nama Penyewa - USR00001]"
        $alasanBersih = $rawAls;
        $idTransaksi  = '-';
        $namaPenyewa  = '-';

        if (preg_match('/^(.*?)\s*\[([^|\]]+)\|\s*([^-\]]+?)(?:\s*-\s*([^\]]+))?\]$/', $rawAls, $m)) {
            $alasanBersih = trim($m[1]) !== '' ? trim($m[1]) : '-';
            $idTransaksi  = trim($m[2]);
            $namaPenyewa  = trim($m[3]);
        } elseif (preg_match('/^(.*?)\s*-\s*([A-Za-z\s.]+)$/', $rawAls, $m2)) {
            $alasanBersih = trim($m2[1]);
            $namaPenyewa  = trim($m2[2]);
        }

        if ($st === 'Dibayar') {
            $totalTertagih += $biaya;
            $tagihanLunas++;
        } else {
            $totalBelum += $biaya;
            $tagihanTerbuka++;
        }

        $fine['_alasan_bersih'] = $alasanBersih;
        $fine['_id_transaksi']  = $idTransaksi;
        $fine['_nama_penyewa']  = $namaPenyewa;
        $enrichedFines[]        = $fine;

        if ($st !== 'Dibayar') {
            $unpaidFines[] = $fine;
        }
    }

    $filteredFines = array_values(array_filter($enrichedFines, function (array $fine) use ($filterQ, $filterStatus): bool {
        $st = trim((string)($fine['status_pembayaran'] ?? 'Belum dibayar'));

        if ($filterStatus !== '') {
            if (strcasecmp($filterStatus, 'Lunas') === 0 || strcasecmp($filterStatus, 'Dibayar') === 0) {
                if ($st !== 'Dibayar') return false;
            } elseif (strcasecmp($st, $filterStatus) !== 0) {
                return false;
            }
        }

        if ($filterQ !== '') {
            $cocokId      = stripos((string)($fine['id_denda'] ?? ''), $filterQ) !== false;
            $cocokPenyewa = stripos((string)($fine['_nama_penyewa'] ?? ''), $filterQ) !== false;
            $cocokTrx     = stripos((string)($fine['_id_transaksi'] ?? ''), $filterQ) !== false;
            $cocokAlasan  = stripos((string)($fine['alasan'] ?? ''), $filterQ) !== false;
            $cocokBarang  = stripos((string)($fine['nama_barang'] ?? ''), $filterQ) !== false;
            if (!$cocokId && !$cocokPenyewa && !$cocokTrx && !$cocokAlasan && !$cocokBarang) {
                return false;
            }
        }

        return true;
    }));

    $jumlahTampil = count($filteredFines);

    require __DIR__ . '/../layouts/admin_header.php';
?>

    <!-- Header Konten Denda -->
    <div class="rp-inv-page-head">
        <div>
            <div class="rp-inv-eyebrow">OPERASIONAL TEATER</div>
            <h1 class="rp-inv-heading">Denda</h1>
            <p class="rp-inv-sub">Pantau tagihan, pembayaran, dan riwayat denda penyewaan.</p>
        </div>

        <div class="rp-flex-wrap-gap">
            <button type="button" class="rp-btn-outline rp-btn-pill" onclick="bukaModalTambahDenda()">
                + Tambah denda
            </button>

            <button type="button" class="rp-btn-primary rp-btn-pill-crimson rp-btn-icon-gap" onclick="bukaModalCatatPembayaran('')">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <polyline points="20 6 9 17 4 12" />
                </svg>
                Catat pembayaran
            </button>
        </div>
    </div>

    <!-- 4 Kartu Ringkasan Sesuai Desain -->
    <section class="rp-sewa-stats-4" aria-label="Ringkasan Data Denda">
        <article class="rp-inv-stat-card is-featured">
            <div class="rp-inv-stat-top">
                <span>Denda tertagih</span>
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <circle cx="12" cy="12" r="9" />
                    <path d="M12 8v4M12 16h.01" />
                </svg>
            </div>
            <strong class="rp-inv-stat-num">Rp<?= number_format($totalTertagih, 0, ',', '.') ?></strong>
            <span class="rp-inv-stat-hint">Dari <?= number_format($tagihanLunas, 0, ',', '.') ?> tagihan lunas</span>
        </article>

        <article class="rp-inv-stat-card">
            <div class="rp-inv-stat-top">
                <span>Belum dibayar</span>
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                    <polyline points="20 6 9 17 4 12" />
                </svg>
            </div>
            <strong class="rp-inv-stat-num">Rp<?= number_format($totalBelum, 0, ',', '.') ?></strong>
            <span class="rp-inv-stat-hint">Dari <?= number_format($tagihanTerbuka, 0, ',', '.') ?> tagihan terbuka</span>
        </article>

        <article class="rp-inv-stat-card">
            <div class="rp-inv-stat-top">
                <span>Tagihan lunas</span>
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path d="M18 20V10M12 20V4M6 20v-6" />
                </svg>
            </div>
            <strong class="rp-inv-stat-num"><?= number_format($tagihanLunas, 0, ',', '.') ?></strong>
            <span class="rp-inv-stat-hint">Pembayaran tercatat</span>
        </article>

        <article class="rp-inv-stat-card">
            <div class="rp-inv-stat-top">
                <span>Tagihan terbuka</span>
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <circle cx="12" cy="12" r="9" />
                    <polyline points="12 7 12 12 15 14" />
                </svg>
            </div>
            <strong class="rp-inv-stat-num"><?= number_format($tagihanTerbuka, 0, ',', '.') ?></strong>
            <span class="rp-inv-stat-hint">Belum dibayar</span>
        </article>
    </section>

    <!-- Panel Utama Daftar Denda -->
    <section class="rp-inv-panel">
        <div class="rp-inv-panel-head">
            <div>
                <h2 class="rp-inv-panel-title">Daftar denda</h2>
                <p class="rp-inv-panel-sub">Tinjau nominal tagihan dan status pembayaran tiap transaksi.</p>
            </div>

            <button type="button" class="rp-inv-export-btn" onclick="eksporDendaCSV()">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                    <polyline points="7 10 12 15 17 10" />
                    <line x1="12" y1="15" x2="12" y2="3" />
                </svg>
                Ekspor
            </button>
        </div>

        <!-- Toolbar Tab Status, Pencarian & Filter Status -->
        <form method="get" action="<?= $baseUrl ?>/index.php" class="rp-inv-toolbar">
            <input type="hidden" name="page" value="denda">

            <div class="rp-inv-status-tabs" role="tablist">
                <button type="button"
                    class="rp-inv-tab <?= $filterStatus === '' ? 'is-active' : '' ?>"
                    onclick="pilihTabStatusDenda(this, '')">
                    Semua denda
                </button>
                <button type="button"
                    class="rp-inv-tab <?= strcasecmp($filterStatus, 'Belum dibayar') === 0 ? 'is-active' : '' ?>"
                    onclick="pilihTabStatusDenda(this, 'Belum dibayar')">
                    Belum dibayar
                </button>
                <button type="button"
                    class="rp-inv-tab <?= (strcasecmp($filterStatus, 'Dibayar') === 0 || strcasecmp($filterStatus, 'Lunas') === 0) ? 'is-active' : '' ?>"
                    onclick="pilihTabStatusDenda(this, 'Dibayar')">
                    Lunas
                </button>
            </div>

            <div class="rp-inv-search-filters">
                <div class="rp-inv-search-wrap">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8" />
                        <line x1="21" y1="21" x2="16.65" y2="16.65" />
                    </svg>
                    <label for="searchDenda" class="rp-sr-only">Cari ID denda atau penyewa</label>
                    <input type="search" id="searchDenda" name="q" class="rp-inv-search-input"
                        value="<?= htmlspecialchars($filterQ, ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="Cari ID denda atau penyewa">
                </div>

                <label for="filterStatusDenda" class="rp-sr-only">Semua status</label>
                <select id="filterStatusDenda" name="status" class="rp-inv-cat-select" onchange="this.form.submit()">
                    <option value="" <?= $filterStatus === '' ? 'selected' : '' ?>>Semua status</option>
                    <option value="Belum dibayar" <?= strcasecmp($filterStatus, 'Belum dibayar') === 0 ? 'selected' : '' ?>>Belum dibayar</option>
                    <option value="Menunggu verifikasi" <?= strcasecmp($filterStatus, 'Menunggu verifikasi') === 0 ? 'selected' : '' ?>>Menunggu verifikasi</option>
                    <option value="Dibayar" <?= (strcasecmp($filterStatus, 'Dibayar') === 0 || strcasecmp($filterStatus, 'Lunas') === 0) ? 'selected' : '' ?>>Lunas</option>
                </select>

                <?php if ($hasFilter): ?>
                    <a href="<?= $baseUrl ?>/index.php?page=denda" class="rp-inv-reset-link">Reset</a>
                <?php endif; ?>
            </div>
        </form>

        <!-- Tabel Denda -->
        <div class="rp-table-wrap">
            <table class="rp-inv-table" id="tabelDenda">
                <thead>
                    <tr>
                        <th>ID denda</th>
                        <th>Penyewa</th>
                        <th>Alasan</th>
                        <th>Transaksi</th>
                        <th>Nominal</th>
                        <th>Status</th>
                        <th class="rp-th-actions"></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($filteredFines)): ?>
                        <tr>
                            <td colspan="7" class="rp-table-empty">
                                <p class="rp-table-empty-title">Data denda tidak ditemukan.</p>
                                <p class="rp-table-empty-sub <?= $hasFilter ? '' : 'is-flush' ?>">
                                    <?= $hasFilter ? 'Tidak ada tagihan denda yang cocok dengan filter pencarian saat ini.' : 'Belum ada catatan denda keterlambatan atau kerusakan barang.' ?>
                                </p>
                                <?php if ($hasFilter): ?>
                                    <a href="<?= $baseUrl ?>/index.php?page=denda" class="rp-btn-outline">Tampilkan Semua Denda</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($filteredFines as $fine): ?>
                            <?php
                            $idDenda      = (string)($fine['id_denda'] ?? '');
                            $namaPenyewa  = (string)($fine['_nama_penyewa'] ?? '-');
                            $alasanBersih = (string)($fine['_alasan_bersih'] ?? '-');
                            $idTransaksi  = (string)($fine['_id_transaksi'] ?? '-');
                            $namaBarang   = (string)($fine['nama_barang'] ?? '-');
                            $alasanFull   = (string)($fine['alasan'] ?? '-');
                            $nominalNum   = (float)($fine['jml_biaya'] ?? 0);
                            $nominalText  = 'Rp' . number_format($nominalNum, 0, ',', '.');
                            $st           = trim((string)($fine['status_pembayaran'] ?? 'Belum dibayar'));
                            ?>
                            <tr>
                                <td class="rp-inv-td-code">
                                    <?= htmlspecialchars($idDenda, ENT_QUOTES, 'UTF-8') ?>
                                </td>
                                <td>
                                    <strong class="rp-text-strong">
                                        <?= htmlspecialchars($namaPenyewa, ENT_QUOTES, 'UTF-8') ?>
                                    </strong>
                                </td>
                                <td>
                                    <?= htmlspecialchars($alasanBersih, ENT_QUOTES, 'UTF-8') ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($idTransaksi, ENT_QUOTES, 'UTF-8') ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($nominalText, ENT_QUOTES, 'UTF-8') ?>
                                </td>
                                <td>
                                    <?php if ($st === 'Dibayar'): ?>
                                        <span class="rp-badge rp-badge-success">Lunas</span>
                                    <?php elseif ($st === 'Menunggu verifikasi'): ?>
                                        <span class="rp-badge rp-badge-pending">Menunggu verifikasi</span>
                                    <?php else: ?>
                                        <span class="rp-badge rp-badge-danger">Belum dibayar</span>
                                    <?php endif; ?>
                                </td>
                                <td class="rp-inv-act-cell">
                                    <button type="button" class="rp-inv-dots-btn" aria-label="Menu aksi denda" onclick="toggleDendaActionMenu(this)">
                                        &bull;&bull;&bull;
                                    </button>

                                    <div class="rp-inv-dropdown rp-inv-dropdown-wide">
                                        <button type="button" class="rp-inv-drop-btn"
                                            data-id="<?= htmlspecialchars($idDenda, ENT_QUOTES, 'UTF-8') ?>"
                                            data-penyewa="<?= htmlspecialchars($namaPenyewa, ENT_QUOTES, 'UTF-8') ?>"
                                            data-barang="<?= htmlspecialchars($namaBarang, ENT_QUOTES, 'UTF-8') ?>"
                                            data-transaksi="<?= htmlspecialchars($idTransaksi, ENT_QUOTES, 'UTF-8') ?>"
                                            data-nominal="<?= htmlspecialchars($nominalText, ENT_QUOTES, 'UTF-8') ?>"
                                            data-status="<?= htmlspecialchars($st === 'Dibayar' ? 'Lunas' : $st, ENT_QUOTES, 'UTF-8') ?>"
                                            data-keterangan="<?= htmlspecialchars($alasanFull, ENT_QUOTES, 'UTF-8') ?>"
                                            onclick="bukaModalDetailDenda(this)">
                                            Detail Tagihan
                                        </button>

                                        <?php if ($st !== 'Dibayar'): ?>
                                            <form method="post" action="<?= $baseUrl ?>/index.php?action=denda-lunasi"
                                                onsubmit="return confirm('Tandai tagihan <?= htmlspecialchars(addslashes($idDenda), ENT_QUOTES, 'UTF-8') ?> sebagai lunas?');">
                                                <input type="hidden" name="id_denda" value="<?= htmlspecialchars($idDenda, ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="aksi" value="Dibayar">
                                                <button type="submit" class="rp-inv-drop-btn is-success">Tandai Lunas</button>
                                            </form>

                                            <?php if ($st === 'Menunggu verifikasi'): ?>
                                                <form method="post" action="<?= $baseUrl ?>/index.php?action=denda-lunasi"
                                                    onsubmit="return confirm('Tolak bukti verifikasi pembayaran denda <?= htmlspecialchars(addslashes($idDenda), ENT_QUOTES, 'UTF-8') ?>?');">
                                                    <input type="hidden" name="id_denda" value="<?= htmlspecialchars($idDenda, ENT_QUOTES, 'UTF-8') ?>">
                                                    <input type="hidden" name="aksi" value="Tolak">
                                                    <button type="submit" class="rp-inv-drop-btn is-danger">Tolak Verifikasi</button>
                                                </form>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Footer Tabel -->
        <div class="rp-inv-panel-foot">
            <span>Menampilkan <?= $jumlahTampil > 0 ? '1–' . $jumlahTampil : '0' ?> dari <?= $jumlahTampil ?> hasil</span>
            <div class="rp-inv-pagination">
                <span class="rp-inv-page-num">&lsaquo;</span>
                <span class="rp-inv-page-num is-active">1</span>
                <span class="rp-inv-page-num">&rsaquo;</span>
            </div>
        </div>
    </section>

    <!-- MODAL CATAT PEMBAYARAN DENDA -->
    <div class="rp-modal-backdrop" id="modalCatatPembayaran" aria-hidden="true">
        <div class="rp-modal-card" role="dialog" aria-modal="true" aria-labelledby="judulModalBayarDenda">
            <div class="rp-modal-head">
                <div>
                    <h3 id="judulModalBayarDenda">Catat pembayaran denda</h3>
                    <p>Konfirmasi pelunasan tagihan denda penyewaan yang masih terbuka.</p>
                </div>
                <button type="button" class="rp-modal-close" onclick="tutupSemuaModalDenda()" aria-label="Tutup">&times;</button>
            </div>

            <form method="post" action="<?= $baseUrl ?>/index.php?action=denda-lunasi" class="rp-modal-form">
                <input type="hidden" name="aksi" value="Dibayar">

                <div class="rp-modal-field">
                    <label for="pilihIdDendaLunas">Pilih tagihan denda terbuka *</label>
                    <select id="pilihIdDendaLunas" name="id_denda" class="rp-input" required>
                        <option value="">-- Pilih Tagihan Belum dibayar --</option>
                        <?php foreach ($unpaidFines as $uf): ?>
                            <option value="<?= htmlspecialchars((string)$uf['id_denda'], ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars(
                                    $uf['id_denda'] . ' - ' . ($uf['_nama_penyewa'] ?? '-') . ' (' . ($uf['_alasan_bersih'] ?? '-') . ' • Rp' . number_format((float)$uf['jml_biaya'], 0, ',', '.') . ')',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <?php if (empty($unpaidFines)): ?>
                    <p class="rp-modal-note">
                        Seluruh tagihan denda saat ini sudah berstatus lunas.
                    </p>
                <?php endif; ?>

                <div class="rp-modal-actions">
                    <button type="button" class="rp-btn-outline" onclick="tutupSemuaModalDenda()">Batal</button>
                    <button type="submit" class="rp-btn-primary rp-btn-pill-crimson" <?= empty($unpaidFines) ? 'disabled' : '' ?>>
                        Konfirmasi lunas
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL TAMBAH DENDA MANUAL -->
    <div class="rp-modal-backdrop" id="modalTambahDenda" aria-hidden="true">
        <div class="rp-modal-card rp-modal-card-md" role="dialog" aria-modal="true" aria-labelledby="judulModalTambahDenda">
            <div class="rp-modal-head">
                <div>
                    <h3 id="judulModalTambahDenda">Catat tagihan denda baru</h3>
                    <p>Tambahkan tagihan denda manual untuk keterlambatan atau kerusakan barang.</p>
                </div>
                <button type="button" class="rp-modal-close" onclick="tutupSemuaModalDenda()" aria-label="Tutup">&times;</button>
            </div>

            <form method="post" action="<?= $baseUrl ?>/index.php?action=denda-store" class="rp-modal-form" onsubmit="gabungkanInfoTransaksiDenda()">
                <div class="rp-modal-field">
                    <label for="dendaIdBarang">Barang terkait *</label>
                    <select id="dendaIdBarang" name="id_barang" class="rp-input" required>
                        <option value="">-- Pilih Barang Inventaris --</option>
                        <?php foreach ($items as $item): ?>
                            <option value="<?= htmlspecialchars((string)$item['id_barang'], ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars((string)$item['nama_barang'] . ' (' . ($item['id_barang'] ?? '') . ')', ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="rp-modal-field">
                    <label for="dendaRefTransaksi">Tautkan transaksi penyewaan (opsional)</label>
                    <select id="dendaRefTransaksi" class="rp-input">
                        <option value="">-- Tanpa tautan transaksi --</option>
                        <?php foreach ($recentRentals as $rt): ?>
                            <option value="<?= htmlspecialchars((string)$rt['id_penyewaan'], ENT_QUOTES, 'UTF-8') ?>"
                                data-penyewa="<?= htmlspecialchars((string)$rt['nama_penyewa'], ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($rt['id_penyewaan'] . ' - ' . $rt['nama_penyewa'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="rp-modal-field">
                    <label for="dendaAlasanInput">Alasan &amp; keterangan denda *</label>
                    <input type="text" id="dendaAlasanInput" name="alasan" class="rp-input"
                        placeholder="Contoh: Kerusakan ringan pada jahitan kostum" required>
                </div>

                <div class="rp-modal-field">
                    <label for="dendaNominal">Nominal denda (Rp) *</label>
                    <input type="number" id="dendaNominal" name="jml_biaya" class="rp-input" min="1000" step="500" placeholder="50000" required>
                </div>

                <div class="rp-modal-actions">
                    <button type="button" class="rp-btn-outline" onclick="tutupSemuaModalDenda()">Batal</button>
                    <button type="submit" class="rp-btn-primary rp-btn-pill-crimson">Simpan denda</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL DETAIL TAGIHAN DENDA -->
    <div class="rp-modal-backdrop" id="modalDetailDenda" aria-hidden="true">
        <div class="rp-modal-card" role="dialog" aria-modal="true" aria-labelledby="judulModalDetailDenda">
            <div class="rp-modal-head">
                <div>
                    <h3 id="judulModalDetailDenda">Rincian tagihan denda</h3>
                    <p id="detailDendaSub">-</p>
                </div>
                <button type="button" class="rp-modal-close" onclick="tutupSemuaModalDenda()" aria-label="Tutup">&times;</button>
            </div>

            <div class="rp-modal-form rp-modal-detail-body">
                <div class="rp-grid-2">
                    <div>
                        <span class="rp-detail-label">Nominal tagihan</span>
                        <strong id="detailDendaNominal" class="rp-detail-value-lg">-</strong>
                    </div>
                    <div>
                        <span class="rp-detail-label">Status pembayaran</span>
                        <strong id="detailDendaStatus">-</strong>
                    </div>
                </div>

                <div class="rp-grid-2">
                    <div>
                        <span class="rp-detail-label">Barang terkait</span>
                        <span id="detailDendaBarang">-</span>
                    </div>
                    <div>
                        <span class="rp-detail-label">ID transaksi</span>
                        <span id="detailDendaTransaksi">-</span>
                    </div>
                </div>

                <div>
                    <span class="rp-detail-label">Keterangan lengkap</span>
                    <p id="detailDendaKeterangan" class="rp-detail-box">-</p>
                </div>

                <div id="detailDendaRefWrap" class="rp-hidden">
                    <span class="rp-detail-label">Kode referensi</span>
                    <strong id="detailDendaRef">-</strong>
                </div>

                <div class="rp-modal-actions">
                    <button type="button" class="rp-btn-primary rp-btn-pill-crimson" onclick="tutupSemuaModalDenda()">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function toggleDendaActionMenu(btn) {
            const menu = btn.nextElementSibling;
            const isOpen = menu.classList.contains('is-open');
            document.querySelectorAll('.rp-inv-dropdown.is-open').forEach(el => el.classList.remove('is-open'));
            if (!isOpen) menu.classList.add('is-open');
        }

        function pilihTabStatusDenda(btn, status) {
            const form = btn.closest('form');
            const select = document.getElementById('filterStatusDenda');
            if (select) select.value = status;
            if (form) form.submit();
        }

        function bukaModalCatatPembayaran(idDenda) {
            tutupSemuaModalDenda();
            const select = document.getElementById('pilihIdDendaLunas');
            if (select && idDenda) {
                select.value = idDenda;
            }
            const modal = document.getElementById('modalCatatPembayaran');
            if (modal) modal.classList.add('is-open');
        }

        function bukaModalTambahDenda() {
            tutupSemuaModalDenda();
            const modal = document.getElementById('modalTambahDenda');
            if (modal) modal.classList.add('is-open');
        }

        function bukaModalDetailDenda(btn) {
            tutupSemuaModalDenda();
            document.getElementById('detailDendaSub').textContent = (btn.dataset.id || '') + ' • ' + (btn.dataset.penyewa || '-');
            document.getElementById('detailDendaNominal').textContent = btn.dataset.nominal || '-';
            document.getElementById('detailDendaStatus').textContent = btn.dataset.status || '-';
            document.getElementById('detailDendaBarang').textContent = btn.dataset.barang || '-';
            document.getElementById('detailDendaTransaksi').textContent = btn.dataset.transaksi || '-';
            document.getElementById('detailDendaKeterangan').textContent = btn.dataset.keterangan || '-';

            const refWrap = document.getElementById('detailDendaRefWrap');
            const refVal = document.getElementById('detailDendaRef');
            if (btn.dataset.bukti) {
                refVal.textContent = btn.dataset.bukti;
                refWrap.classList.remove('rp-hidden');
            } else {
                refWrap.classList.add('rp-hidden');
            }

            const modal = document.getElementById('modalDetailDenda');
            if (modal) modal.classList.add('is-open');
        }

        function tutupSemuaModalDenda() {
            document.querySelectorAll('.rp-inv-dropdown.is-open').forEach(el => el.classList.remove('is-open'));
            document.querySelectorAll('.rp-modal-backdrop.is-open').forEach(el => el.classList.remove('is-open'));
        }

        function gabungkanInfoTransaksiDenda() {
            const refSelect = document.getElementById('dendaRefTransaksi');
            const alasanInput = document.getElementById('dendaAlasanInput');
            if (!refSelect || !alasanInput) return;

            const idTrx = refSelect.value;
            const opt = refSelect.options[refSelect.selectedIndex];
            const penyewa = opt ? (opt.dataset.penyewa || '') : '';
            const teks = alasanInput.value.trim();

            if (idTrx && penyewa && !teks.includes('[')) {
                alasanInput.value = teks + ' [' + idTrx + ' | ' + penyewa + ']';
            }
        }

        document.addEventListener('click', function(e) {
            if (!e.target.closest('.rp-inv-act-cell')) {
                document.querySelectorAll('.rp-inv-dropdown.is-open').forEach(el => el.classList.remove('is-open'));
            }
            if (e.target.classList.contains('rp-modal-backdrop')) {
                tutupSemuaModalDenda();
            }
        });

        function eksporDendaCSV() {
            const rows = document.querySelectorAll('#tabelDenda tr');
            const csv = [];
            rows.forEach(row => {
                const cols = Array.from(row.querySelectorAll('th, td')).slice(0, 6).map(col =>
                    '"' + col.innerText.trim().replace(/\s+/g, ' ').replace(/"/g, '""') + '"'
                );
                if (cols.length) csv.push(cols.join(','));
            });
            const blob = new Blob([csv.join('\n')], {
                type: 'text/csv;charset=utf-8;'
            });
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = 'daftar-denda-ruang-peran.csv';
            link.click();
        }
    </script>

<?php
    require __DIR__ . '/../layouts/admin_footer.php';
else:
    require __DIR__ . '/../layouts/header.php';

    $pageTitle  = 'Denda Saya - Ruang Peran';
    $activeMenu = 'denda';

    $isSemua      = ($activeStatus === '');
    $isBelum      = (strcasecmp($activeStatus, 'Belum dibayar') === 0);
    $isVerifikasi = (strcasecmp($activeStatus, 'Menunggu verifikasi') === 0);
    $isLunas      = (strcasecmp($activeStatus, 'Dibayar') === 0 || strcasecmp($activeStatus, 'Lunas') === 0);

    $urlSemua      = $baseUrl . '/index.php?page=denda';
    $urlBelum      = $baseUrl . '/index.php?page=denda&status=' . urlencode('Belum dibayar');
    $urlVerifikasi = $baseUrl . '/index.php?page=denda&status=' . urlencode('Menunggu verifikasi');
    $urlLunas      = $baseUrl . '/index.php?page=denda&status=' . urlencode('Dibayar');
?>

    <div class="rp-container rp-user-page">
        <div class="rp-user-head rp-user-head--split">
            <div>
                <h1 class="rp-user-title">Denda Saya</h1>
                <p class="rp-user-sub">Daftar rincian denda keterlambatan/kerusakan dan status pelunasan tagihan Anda.</p>
            </div>
            <button type="button" class="rp-inv-export-btn" id="rpDendaExportBtn">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 3v12" />
                    <path d="m7 10 5 5 5-5" />
                    <path d="M5 21h14" />
                </svg>
                <span>Ekspor</span>
            </button>
        </div>

        <div class="rp-inv-toolbar rp-denda-toolbar">
            <nav class="rp-inv-status-tabs" aria-label="Filter status denda">
                <a href="<?= htmlspecialchars($urlSemua, ENT_QUOTES, 'UTF-8') ?>"
                    class="rp-inv-tab <?= $isSemua ? 'is-active' : '' ?>"
                    <?= $isSemua ? 'aria-current="page"' : '' ?>>Semua</a>
                <a href="<?= htmlspecialchars($urlBelum, ENT_QUOTES, 'UTF-8') ?>"
                    class="rp-inv-tab <?= $isBelum ? 'is-active' : '' ?>"
                    <?= $isBelum ? 'aria-current="page"' : '' ?>>Belum Dibayar</a>
                <a href="<?= htmlspecialchars($urlVerifikasi, ENT_QUOTES, 'UTF-8') ?>"
                    class="rp-inv-tab <?= $isVerifikasi ? 'is-active' : '' ?>"
                    <?= $isVerifikasi ? 'aria-current="page"' : '' ?>>Menunggu Verifikasi</a>
                <a href="<?= htmlspecialchars($urlLunas, ENT_QUOTES, 'UTF-8') ?>"
                    class="rp-inv-tab <?= $isLunas ? 'is-active' : '' ?>"
                    <?= $isLunas ? 'aria-current="page"' : '' ?>>Lunas</a>
            </nav>

            <div class="rp-inv-search-filters">
                <div class="rp-inv-search-wrap">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="7" />
                        <path d="m20 20-3.5-3.5" />
                    </svg>
                    <label for="rpDendaSearchInput" class="rp-sr-only">Cari ID denda, barang, atau alasan</label>
                    <input
                        type="search"
                        id="rpDendaSearchInput"
                        class="rp-inv-search-input"
                        placeholder="Cari ID denda, barang, atau alasan">
                </div>

                <div class="rp-denda-select-wrap">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                        <path d="M4 6h16" />
                        <path d="M7 12h10" />
                        <path d="M10 18h4" />
                    </svg>
                    <label for="rpDendaStatusSelect" class="rp-sr-only">Pilih status denda</label>
                    <select id="rpDendaStatusSelect" class="rp-inv-cat-select">
                        <option value="<?= htmlspecialchars($urlSemua, ENT_QUOTES, 'UTF-8') ?>" <?= $isSemua ? 'selected' : '' ?>>Semua status</option>
                        <option value="<?= htmlspecialchars($urlBelum, ENT_QUOTES, 'UTF-8') ?>" <?= $isBelum ? 'selected' : '' ?>>Belum dibayar</option>
                        <option value="<?= htmlspecialchars($urlVerifikasi, ENT_QUOTES, 'UTF-8') ?>" <?= $isVerifikasi ? 'selected' : '' ?>>Menunggu verifikasi</option>
                        <option value="<?= htmlspecialchars($urlLunas, ENT_QUOTES, 'UTF-8') ?>" <?= $isLunas ? 'selected' : '' ?>>Lunas</option>
                    </select>
                </div>
            </div>
        </div>

        <section class="rp-denda-table-card" aria-label="Daftar denda penyewa">
            <div class="rp-table-wrap">
                <table class="rp-inv-table" id="rpDendaTable">
                    <thead>
                        <tr>
                            <th>ID denda</th>
                            <th>Nama Barang</th>
                            <th>Keterangan/ Alasan</th>
                            <th>Jumlah Biaya</th>
                            <th>Status</th>
                            <th class="rp-th-actions" aria-label="Aksi"></th>
                        </tr>
                    </thead>
                    <tbody id="rpDendaTbody">
                        <?php if (empty($fines)): ?>
                            <tr class="rp-denda-empty-row" data-static-empty="1">
                                <td colspan="6" class="rp-table-empty">
                                    <p class="rp-table-empty-title">Tidak ada data denda.</p>
                                    <p class="rp-table-empty-sub is-flush">
                                        Anda tidak memiliki catatan tagihan denda pada filter ini.
                                    </p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($fines as $fine): ?>
                                <?php
                                $idDenda       = (string)($fine['id_denda'] ?? '-');
                                $namaBarang    = (string)($fine['nama_barang'] ?? '-');
                                $alasan        = (string)($fine['alasan'] ?? '-');
                                $jmlBiaya      = (float)($fine['jml_biaya'] ?? 0);
                                $biayaText     = 'Rp ' . number_format($jmlBiaya, 0, ',', '.');
                                $st            = trim((string)($fine['status_pembayaran'] ?? 'Belum dibayar'));
                                $statusDisplay = $st === 'Dibayar' ? 'Lunas' : $st;

                                $badgeDendaClass = match ($st) {
                                    'Dibayar'             => 'rp-badge-success',
                                    'Menunggu verifikasi' => 'rp-badge-pending',
                                    default               => 'rp-badge-danger',
                                };
                                ?>
                                <tr
                                    class="rp-denda-row"
                                    data-id="<?= htmlspecialchars($idDenda, ENT_QUOTES, 'UTF-8') ?>"
                                    data-barang="<?= htmlspecialchars($namaBarang, ENT_QUOTES, 'UTF-8') ?>"
                                    data-keterangan="<?= htmlspecialchars($alasan, ENT_QUOTES, 'UTF-8') ?>"
                                    data-biaya="<?= htmlspecialchars($biayaText, ENT_QUOTES, 'UTF-8') ?>"
                                    data-status-label="<?= htmlspecialchars($statusDisplay, ENT_QUOTES, 'UTF-8') ?>">
                                    <td class="rp-denda-id"><?= htmlspecialchars($idDenda, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="rp-denda-item"><?= htmlspecialchars($namaBarang, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="rp-denda-desc"><?= nl2br(htmlspecialchars($alasan, ENT_QUOTES, 'UTF-8')) ?></td>
                                    <td class="rp-denda-amount"><?= htmlspecialchars($biayaText, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <span class="rp-badge <?= $badgeDendaClass ?>">
                                            <?= htmlspecialchars($statusDisplay, ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td class="rp-inv-act-cell">
                                        <button type="button" class="rp-inv-dots-btn" aria-label="Aksi untuk <?= htmlspecialchars($idDenda, ENT_QUOTES, 'UTF-8') ?>" aria-expanded="false">&bull;&bull;&bull;</button>
                                        <div class="rp-inv-dropdown" role="menu">
                                            <button type="button" class="rp-inv-drop-btn js-denda-detail" role="menuitem">Lihat detail</button>
                                            <button type="button" class="rp-inv-drop-btn js-denda-copy" role="menuitem">Salin ID denda</button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="rp-denda-empty-row rp-hidden" id="rpDendaNoMatch">
                                <td colspan="6" class="rp-table-empty">
                                    <p class="rp-table-empty-title">Data tidak ditemukan.</p>
                                    <p class="rp-table-empty-sub is-flush">Coba ubah kata kunci pencarian Anda.</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <div class="rp-inv-panel-foot rp-denda-foot">
            <span id="rpDendaSummary">Menampilkan 0 hasil</span>
            <div class="rp-inv-pagination" id="rpDendaPagination" aria-label="Navigasi halaman tabel denda"></div>
        </div>
    </div>

    <!-- Modal Detail Denda -->
    <div class="rp-modal-backdrop" id="rpDendaDetailModal" aria-hidden="true">
        <div class="rp-modal-card rp-modal-card-md" role="dialog" aria-modal="true" aria-labelledby="rpDendaModalTitle">
            <div class="rp-modal-head">
                <div>
                    <h3 id="rpDendaModalTitle">Detail Denda</h3>
                    <p id="rpDendaModalId">-</p>
                </div>
                <button type="button" class="rp-modal-close" id="rpDendaModalClose" aria-label="Tutup">&times;</button>
            </div>
            <div class="rp-modal-detail-body rp-modal-form">
                <div>
                    <span class="rp-detail-label">Nama Barang</span>
                    <strong class="rp-detail-value-lg" id="rpDendaModalBarang">-</strong>
                </div>
                <div class="rp-grid-2">
                    <div>
                        <span class="rp-detail-label">Jumlah Biaya</span>
                        <strong id="rpDendaModalBiaya">-</strong>
                    </div>
                    <div>
                        <span class="rp-detail-label">Status</span>
                        <strong id="rpDendaModalStatus">-</strong>
                    </div>
                </div>
                <div>
                    <span class="rp-detail-label">Keterangan / Alasan</span>
                    <div class="rp-detail-box" id="rpDendaModalKet">-</div>
                </div>
                <div class="rp-modal-actions">
                    <button type="button" class="rp-btn-outline" id="rpDendaModalOk">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function() {
            const PER_PAGE = 7;
            const rows = Array.from(document.querySelectorAll('#rpDendaTbody .rp-denda-row'));
            const selectEl = document.getElementById('rpDendaStatusSelect');
            const searchEl = document.getElementById('rpDendaSearchInput');
            const noMatchRow = document.getElementById('rpDendaNoMatch');
            const summaryEl = document.getElementById('rpDendaSummary');
            const paginationEl = document.getElementById('rpDendaPagination');
            const exportBtn = document.getElementById('rpDendaExportBtn');

            const modal = document.getElementById('rpDendaDetailModal');
            const modalClose = document.getElementById('rpDendaModalClose');
            const modalOk = document.getElementById('rpDendaModalOk');
            const modalId = document.getElementById('rpDendaModalId');
            const modalBarang = document.getElementById('rpDendaModalBarang');
            const modalBiaya = document.getElementById('rpDendaModalBiaya');
            const modalStatus = document.getElementById('rpDendaModalStatus');
            const modalKet = document.getElementById('rpDendaModalKet');

            let currentPage = 1;
            let filteredRows = rows.slice();

            function closeAllDropdowns() {
                document.querySelectorAll('#rpDendaTable .rp-inv-dropdown.is-open').forEach((menu) => {
                    menu.classList.remove('is-open');
                    const btn = menu.previousElementSibling;
                    if (btn) btn.setAttribute('aria-expanded', 'false');
                });
            }

            function createPageButton(label, disabled, active, onClick, ariaLabel) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'rp-denda-page-btn' + (active ? ' is-active' : '');
                btn.textContent = label;
                btn.disabled = disabled;
                if (ariaLabel) btn.setAttribute('aria-label', ariaLabel);
                btn.addEventListener('click', onClick);
                return btn;
            }

            function renderPagination(totalPages) {
                if (!paginationEl) return;
                paginationEl.innerHTML = '';

                const safeTotalPages = Math.max(1, totalPages);

                paginationEl.appendChild(
                    createPageButton('‹', currentPage <= 1 || filteredRows.length === 0, false, () => {
                        if (currentPage > 1) {
                            currentPage--;
                            renderTable();
                        }
                    }, 'Halaman sebelumnya')
                );

                for (let p = 1; p <= safeTotalPages; p++) {
                    paginationEl.appendChild(
                        createPageButton(String(p), false, p === currentPage, () => {
                            currentPage = p;
                            renderTable();
                        }, 'Halaman ' + p)
                    );
                }

                paginationEl.appendChild(
                    createPageButton('›', currentPage >= safeTotalPages || filteredRows.length === 0, false, () => {
                        if (currentPage < safeTotalPages) {
                            currentPage++;
                            renderTable();
                        }
                    }, 'Halaman berikutnya')
                );
            }

            function renderTable() {
                const keyword = (searchEl ? searchEl.value : '').trim().toLowerCase();

                filteredRows = rows.filter((row) => {
                    if (keyword === '') return true;
                    const haystack = [
                        row.dataset.id,
                        row.dataset.barang,
                        row.dataset.keterangan,
                        row.dataset.biaya,
                        row.dataset.statusLabel
                    ].join(' ').toLowerCase();
                    return haystack.includes(keyword);
                });

                const total = filteredRows.length;
                const totalPages = Math.max(1, Math.ceil(total / PER_PAGE));
                if (currentPage > totalPages) currentPage = totalPages;

                const startIdx = (currentPage - 1) * PER_PAGE;
                const endIdx = Math.min(startIdx + PER_PAGE, total);

                rows.forEach((row) => row.classList.add('rp-hidden'));
                filteredRows.slice(startIdx, endIdx).forEach((row) => row.classList.remove('rp-hidden'));

                if (noMatchRow) {
                    noMatchRow.classList.toggle('rp-hidden', total > 0);
                }

                if (summaryEl) {
                    summaryEl.textContent = total === 0 ?
                        'Menampilkan 0 hasil' :
                        `Menampilkan ${startIdx + 1}–${endIdx} dari ${total} hasil`;
                }

                closeAllDropdowns();
                renderPagination(totalPages);
            }

            if (selectEl) {
                selectEl.addEventListener('change', () => {
                    if (selectEl.value) {
                        window.location.href = selectEl.value;
                    }
                });
            }

            if (searchEl) {
                searchEl.addEventListener('input', () => {
                    currentPage = 1;
                    renderTable();
                });
            }

            document.querySelectorAll('#rpDendaTable .rp-inv-dots-btn').forEach((btn) => {
                btn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const menu = btn.nextElementSibling;
                    if (!menu) return;
                    const willOpen = !menu.classList.contains('is-open');
                    closeAllDropdowns();
                    if (willOpen) {
                        menu.classList.add('is-open');
                        btn.setAttribute('aria-expanded', 'true');
                    }
                });
            });

            function openDetailModal(row) {
                if (!modal || !row) return;
                if (modalId) modalId.textContent = row.dataset.id || '-';
                if (modalBarang) modalBarang.textContent = row.dataset.barang || '-';
                if (modalBiaya) modalBiaya.textContent = row.dataset.biaya || '-';
                if (modalStatus) modalStatus.textContent = row.dataset.statusLabel || '-';
                if (modalKet) modalKet.textContent = row.dataset.keterangan || '-';
                modal.classList.add('is-open');
                modal.setAttribute('aria-hidden', 'false');
            }

            function closeDetailModal() {
                if (!modal) return;
                modal.classList.remove('is-open');
                modal.setAttribute('aria-hidden', 'true');
            }

            document.querySelectorAll('#rpDendaTable .js-denda-detail').forEach((btn) => {
                btn.addEventListener('click', () => {
                    closeAllDropdowns();
                    openDetailModal(btn.closest('tr'));
                });
            });

            document.querySelectorAll('#rpDendaTable .js-denda-copy').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    const row = btn.closest('tr');
                    const idText = row ? (row.dataset.id || '') : '';
                    try {
                        if (navigator.clipboard && window.isSecureContext) {
                            await navigator.clipboard.writeText(idText);
                        } else {
                            const area = document.createElement('textarea');
                            area.value = idText;
                            area.setAttribute('readonly', '');
                            area.style.position = 'fixed';
                            area.style.opacity = '0';
                            document.body.appendChild(area);
                            area.select();
                            document.execCommand('copy');
                            document.body.removeChild(area);
                        }
                        const oldText = btn.textContent;
                        btn.textContent = 'Tersalin!';
                        setTimeout(() => {
                            btn.textContent = oldText;
                            closeAllDropdowns();
                        }, 900);
                    } catch (err) {
                        alert('Salin manual ID denda: ' + idText);
                    }
                });
            });

            if (modalClose) modalClose.addEventListener('click', closeDetailModal);
            if (modalOk) modalOk.addEventListener('click', closeDetailModal);
            if (modal) {
                modal.addEventListener('click', (e) => {
                    if (e.target === modal) closeDetailModal();
                });
            }

            document.addEventListener('click', (e) => {
                if (!e.target.closest('.rp-inv-act-cell')) closeAllDropdowns();
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    closeAllDropdowns();
                    closeDetailModal();
                }
            });

            if (exportBtn) {
                exportBtn.addEventListener('click', () => {
                    if (filteredRows.length === 0) {
                        alert('Tidak ada data denda untuk diekspor.');
                        return;
                    }
                    const escCsv = (val) => {
                        let s = String(val || '').replace(/\r?\n/g, ' ');
                        if (/^[=+\-@\t]/.test(s)) s = "'" + s;
                        return '"' + s.replace(/"/g, '""') + '"';
                    };
                    const lines = [
                        ['ID Denda', 'Nama Barang', 'Keterangan/Alasan', 'Jumlah Biaya', 'Status'].map(escCsv).join(',')
                    ];
                    filteredRows.forEach((row) => {
                        lines.push([
                            row.dataset.id,
                            row.dataset.barang,
                            row.dataset.keterangan,
                            row.dataset.biaya,
                            row.dataset.statusLabel
                        ].map(escCsv).join(','));
                    });
                    const blob = new Blob(['\uFEFF' + lines.join('\r\n')], {
                        type: 'text/csv;charset=utf-8;'
                    });
                    const url = URL.createObjectURL(blob);
                    const link = document.createElement('a');
                    link.href = url;
                    link.download = 'denda-saya.csv';
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                    URL.revokeObjectURL(url);
                });
            }

            renderTable();
        })();
    </script>

<?php
    require __DIR__ . '/../layouts/footer.php';
endif;
