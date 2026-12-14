<?php
$pageTitle  = 'Kategori - Ruang Peran';
$activeMenu = 'kategori';
$kategoris  = $kategoris ?? [];
$errorMsg   = $errorMsg ?? '';

$filterQ      = trim((string)($_GET['q'] ?? ''));
$filterStatus = trim((string)($_GET['status'] ?? ''));
$hasFilter    = ($filterQ !== '' || $filterStatus !== '');

$totalKategori = count($kategoris);
$totalAktif    = 0;

foreach ($kategoris as $row) {
    $st = trim((string)($row['status'] ?? 'Aktif'));
    if (strcasecmp($st, 'Diarsipkan') !== 0) {
        $totalAktif++;
    }
}

$filteredKategoris = array_values(array_filter($kategoris, function (array $kat) use ($filterQ, $filterStatus): bool {
    $st = trim((string)($kat['status'] ?? 'Aktif'));
    $isArsip = (strcasecmp($st, 'Diarsipkan') === 0);

    if ($filterStatus === 'aktif' && $isArsip) {
        return false;
    }
    if ($filterStatus === 'diarsipkan' && !$isArsip) {
        return false;
    }
    if ($filterQ !== '') {
        $cocokNama = stripos((string)($kat['nama_kategori'] ?? ''), $filterQ) !== false;
        $cocokDesc = stripos((string)($kat['deskripsi'] ?? ''), $filterQ) !== false;
        $cocokKode = stripos((string)($kat['id_kategori'] ?? ''), $filterQ) !== false;
        if (!$cocokNama && !$cocokDesc && !$cocokKode) {
            return false;
        }
    }
    return true;
}));

$jumlahTampil = count($filteredKategoris);

require __DIR__ . '/../layouts/admin_header.php';
?>

<!-- Header Konten Kategori -->
<div class="rp-inv-page-head">
    <div>
        <div class="rp-inv-eyebrow">OPERASIONAL TEATER</div>
        <h1 class="rp-inv-heading">Kategori</h1>
        <p class="rp-inv-sub">Atur pengelompokan barang agar koleksi lebih mudah ditemukan.</p>
    </div>

    <button type="button" class="rp-btn-primary rp-btn-pill-crimson" onclick="bukaModalTambahKategori()">
        + Tambah kategori
    </button>
</div>

<?php if ($errorMsg !== ''): ?>
    <div class="rp-alert rp-alert-error">
        <?= htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

<!-- 2 Kartu Ringkasan Sesuai Desain -->
<section class="rp-kat-stats-2" aria-label="Ringkasan Data Kategori">
    <article class="rp-inv-stat-card is-featured">
        <div class="rp-inv-stat-top">
            <span>Total kategori</span>
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z" />
                <line x1="7" y1="7" x2="7.01" y2="7" />
            </svg>
        </div>
        <strong class="rp-inv-stat-num"><?= number_format($totalKategori, 0, ',', '.') ?></strong>
        <span class="rp-inv-stat-hint">Termasuk kategori arsip</span>
    </article>

    <article class="rp-inv-stat-card">
        <div class="rp-inv-stat-top">
            <span>Kategori aktif</span>
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                <polyline points="20 6 9 17 4 12" />
            </svg>
        </div>
        <strong class="rp-inv-stat-num"><?= number_format($totalAktif, 0, ',', '.') ?></strong>
        <span class="rp-inv-stat-hint">Ditampilkan di inventaris</span>
    </article>
</section>

<!-- Panel Utama Daftar Kategori -->
<section class="rp-inv-panel">
    <div class="rp-inv-panel-head">
        <div>
            <h2 class="rp-inv-panel-title">Daftar kategori</h2>
            <p class="rp-inv-panel-sub">Lihat kelompok barang dan jumlah unit yang terkait.</p>
        </div>

        <button type="button" class="rp-inv-export-btn" onclick="eksporKategoriCSV()">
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
        <input type="hidden" name="page" value="kategori">

        <div class="rp-inv-status-tabs" role="tablist">
            <button type="submit" name="status" value=""
                class="rp-inv-tab <?= $filterStatus === '' ? 'is-active' : '' ?>">
                Semua kategori
            </button>
            <button type="submit" name="status" value="aktif"
                class="rp-inv-tab <?= $filterStatus === 'aktif' ? 'is-active' : '' ?>">
                Aktif
            </button>
            <button type="submit" name="status" value="diarsipkan"
                class="rp-inv-tab <?= $filterStatus === 'diarsipkan' ? 'is-active' : '' ?>">
                Diarsipkan
            </button>
        </div>

        <div class="rp-inv-search-filters">
            <div class="rp-inv-search-wrap">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8" />
                    <line x1="21" y1="21" x2="16.65" y2="16.65" />
                </svg>
                <label for="searchKategori" class="rp-sr-only">Cari nama kategori</label>
                <input type="search" id="searchKategori" name="q" class="rp-inv-search-input"
                    value="<?= htmlspecialchars($filterQ, ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Cari nama kategori">
            </div>

            <label for="filterStatusKat" class="rp-sr-only">Semua status</label>
            <select id="filterStatusKat" name="status" class="rp-inv-cat-select" onchange="this.form.submit()">
                <option value="" <?= $filterStatus === '' ? 'selected' : '' ?>>Semua status</option>
                <option value="aktif" <?= $filterStatus === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                <option value="diarsipkan" <?= $filterStatus === 'diarsipkan' ? 'selected' : '' ?>>Diarsipkan</option>
            </select>

            <?php if ($hasFilter): ?>
                <a href="<?= $baseUrl ?>/index.php?page=kategori" class="rp-inv-reset-link">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <!-- Tabel Kategori -->
    <div class="rp-table-wrap">
        <table class="rp-inv-table" id="tabelKategori">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama kategori</th>
                    <th>Deskripsi</th>
                    <th>Jenis barang</th>
                    <th>Total unit</th>
                    <th>Status</th>
                    <th style="width:48px; text-align:right;"></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($filteredKategoris)): ?>
                    <tr>
                        <td colspan="7" class="rp-table-empty">
                            <p style="font-weight:700; margin:0 0 6px;">Data kategori tidak ditemukan.</p>
                            <p style="font-size:13px; color:var(--rp-muted); margin:0 0 14px;">
                                <?= $hasFilter ? 'Tidak ada kategori yang cocok dengan filter pencarian saat ini.' : 'Belum ada kategori koleksi yang ditambahkan.' ?>
                            </p>
                            <?php if ($hasFilter): ?>
                                <a href="<?= $baseUrl ?>/index.php?page=kategori" class="rp-btn-outline">Tampilkan Semua Kategori</a>
                            <?php else: ?>
                                <button type="button" class="rp-btn-primary rp-btn-pill-crimson" onclick="bukaModalTambahKategori()">
                                    + Tambah Kategori Pertama
                                </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($filteredKategoris as $kat): ?>
                        <?php
                        $idKat     = (string)$kat['id_kategori'];
                        $namaKat   = (string)$kat['nama_kategori'];
                        $deskKat   = (string)($kat['deskripsi'] ?? '');
                        $jmlJenis  = (int)($kat['jumlah_barang'] ?? 0);
                        $totalUnit = (int)($kat['total_unit'] ?? 0);
                        $statusKat = trim((string)($kat['status'] ?? 'Aktif'));
                        $isArsip   = (strcasecmp($statusKat, 'Diarsipkan') === 0);
                        ?>
                        <tr>
                            <td class="rp-inv-td-code">
                                <?= htmlspecialchars($idKat, ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                                <strong style="color:var(--rp-text);">
                                    <?= htmlspecialchars($namaKat, ENT_QUOTES, 'UTF-8') ?>
                                </strong>
                            </td>
                            <td style="color:var(--rp-muted);">
                                <?= htmlspecialchars($deskKat !== '' ? $deskKat : '-', ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                                <?= number_format($jmlJenis, 0, ',', '.') ?>
                            </td>
                            <td>
                                <?= number_format($totalUnit, 0, ',', '.') ?>
                            </td>
                            <td>
                                <?php if ($isArsip): ?>
                                    <span class="rp-badge rp-badge-muted">Diarsipkan</span>
                                <?php else: ?>
                                    <span class="rp-badge rp-badge-success">Aktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="rp-inv-act-cell">
                                <button type="button" class="rp-inv-dots-btn" aria-label="Menu aksi kategori" onclick="toggleKatActionMenu(this)">
                                    &bull;&bull;&bull;
                                </button>

                                <div class="rp-inv-dropdown">
                                    <button type="button" class="rp-inv-drop-btn"
                                        data-id="<?= htmlspecialchars($idKat, ENT_QUOTES, 'UTF-8') ?>"
                                        data-nama="<?= htmlspecialchars($namaKat, ENT_QUOTES, 'UTF-8') ?>"
                                        data-deskripsi="<?= htmlspecialchars($deskKat, ENT_QUOTES, 'UTF-8') ?>"
                                        data-status="<?= $isArsip ? 'Diarsipkan' : 'Aktif' ?>"
                                        onclick="bukaModalEditKategori(this)">
                                        Edit
                                    </button>

                                    <form method="post" action="<?= $baseUrl ?>/index.php?action=kategori-update">
                                        <input type="hidden" name="id_kategori" value="<?= htmlspecialchars($idKat, ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="nama_kategori" value="<?= htmlspecialchars($namaKat, ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="deskripsi" value="<?= htmlspecialchars($deskKat, ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="status" value="<?= $isArsip ? 'Aktif' : 'Diarsipkan' ?>">
                                        <button type="submit" class="rp-inv-drop-btn">
                                            <?= $isArsip ? 'Aktifkan' : 'Arsipkan' ?>
                                        </button>
                                    </form>

                                    <form method="post" action="<?= $baseUrl ?>/index.php?action=kategori-delete"
                                        onsubmit="return confirm('Hapus kategori <?= htmlspecialchars(addslashes($namaKat), ENT_QUOTES, 'UTF-8') ?>?');">
                                        <input type="hidden" name="id_kategori" value="<?= htmlspecialchars($idKat, ENT_QUOTES, 'UTF-8') ?>">
                                        <button type="submit" class="rp-inv-drop-btn is-danger">Hapus</button>
                                    </form>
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

<!-- MODAL TAMBAH KATEGORI -->
<div class="rp-modal-backdrop" id="modalTambahKategori" aria-hidden="true">
    <div class="rp-modal-card" role="dialog" aria-modal="true" aria-labelledby="judulModalTambahKat">
        <div class="rp-modal-head">
            <div>
                <h3 id="judulModalTambahKat">Tambah kategori baru</h3>
                <p>Buat kelompok baru untuk mengklasifikasikan koleksi inventaris.</p>
            </div>
            <button type="button" class="rp-modal-close" onclick="tutupSemuaModalKategori()" aria-label="Tutup">&times;</button>
        </div>

        <form method="post" action="<?= $baseUrl ?>/index.php?action=kategori-store" class="rp-modal-form">
            <div class="rp-modal-field">
                <label for="tambahNamaKat">Nama kategori *</label>
                <input type="text" id="tambahNamaKat" name="nama_kategori" class="rp-input"
                    placeholder="Contoh: Rias panggung" required>
            </div>

            <div class="rp-modal-field">
                <label for="tambahDeskKat">Deskripsi singkat *</label>
                <input type="text" id="tambahDeskKat" name="deskripsi" class="rp-input"
                    placeholder="Contoh: Perlengkapan tata rias karakter" required>
            </div>

            <div class="rp-modal-actions">
                <button type="button" class="rp-btn-outline" onclick="tutupSemuaModalKategori()">Batal</button>
                <button type="submit" class="rp-btn-primary rp-btn-pill-crimson">Simpan kategori</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL EDIT KATEGORI -->
<div class="rp-modal-backdrop" id="modalEditKategori" aria-hidden="true">
    <div class="rp-modal-card" role="dialog" aria-modal="true" aria-labelledby="judulModalEditKat">
        <div class="rp-modal-head">
            <div>
                <h3 id="judulModalEditKat">Edit kategori</h3>
                <p>Perbarui informasi atau status tampilan kategori pada inventaris.</p>
            </div>
            <button type="button" class="rp-modal-close" onclick="tutupSemuaModalKategori()" aria-label="Tutup">&times;</button>
        </div>

        <form method="post" action="<?= $baseUrl ?>/index.php?action=kategori-update" class="rp-modal-form">
            <input type="hidden" name="id_kategori" id="editIdKat">

            <div class="rp-modal-field">
                <label for="editNamaKat">Nama kategori *</label>
                <input type="text" id="editNamaKat" name="nama_kategori" class="rp-input" required>
            </div>

            <div class="rp-modal-field">
                <label for="editDeskKat">Deskripsi singkat *</label>
                <input type="text" id="editDeskKat" name="deskripsi" class="rp-input" required>
            </div>

            <div class="rp-modal-field">
                <label for="editStatusKat">Status kategori</label>
                <select id="editStatusKat" name="status" class="rp-input">
                    <option value="Aktif">Aktif (Ditampilkan di inventaris)</option>
                    <option value="Diarsipkan">Diarsipkan</option>
                </select>
            </div>

            <div class="rp-modal-actions">
                <button type="button" class="rp-btn-outline" onclick="tutupSemuaModalKategori()">Batal</button>
                <button type="submit" class="rp-btn-primary rp-btn-pill-crimson">Simpan perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
    function toggleKatActionMenu(btn) {
        const menu = btn.nextElementSibling;
        const isOpen = menu.classList.contains('is-open');
        document.querySelectorAll('.rp-inv-dropdown.is-open').forEach(el => el.classList.remove('is-open'));
        if (!isOpen) menu.classList.add('is-open');
    }

    function bukaModalTambahKategori() {
        tutupSemuaModalKategori();
        const modal = document.getElementById('modalTambahKategori');
        if (modal) {
            modal.classList.add('is-open');
            const input = document.getElementById('tambahNamaKat');
            if (input) setTimeout(() => input.focus(), 50);
        }
    }

    function bukaModalEditKategori(btn) {
        tutupSemuaModalKategori();
        document.getElementById('editIdKat').value = btn.dataset.id || '';
        document.getElementById('editNamaKat').value = btn.dataset.nama || '';
        document.getElementById('editDeskKat').value = btn.dataset.deskripsi || '';
        document.getElementById('editStatusKat').value = btn.dataset.status || 'Aktif';
        const modal = document.getElementById('modalEditKategori');
        if (modal) modal.classList.add('is-open');
    }

    function tutupSemuaModalKategori() {
        document.querySelectorAll('.rp-inv-dropdown.is-open').forEach(el => el.classList.remove('is-open'));
        document.querySelectorAll('.rp-modal-backdrop.is-open').forEach(el => el.classList.remove('is-open'));
    }

    document.addEventListener('click', function(e) {
        if (!e.target.closest('.rp-inv-act-cell')) {
            document.querySelectorAll('.rp-inv-dropdown.is-open').forEach(el => el.classList.remove('is-open'));
        }
        if (e.target.classList.contains('rp-modal-backdrop')) {
            tutupSemuaModalKategori();
        }
    });

    function eksporKategoriCSV() {
        const rows = document.querySelectorAll('#tabelKategori tr');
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
        link.download = 'daftar-kategori-ruang-peran.csv';
        link.click();
    }
</script>

<?php require __DIR__ . '/../layouts/admin_footer.php'; ?>