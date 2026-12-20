<?php
$pageTitle    = 'Pengguna - Ruang Peran';
$activeMenu   = 'pengguna';
$users        = $users ?? [];
$currentUid   = (string)($_SESSION['id_pengguna'] ?? '');

$filterRole   = trim((string)($_GET['role'] ?? ''));
$filterStatus = trim((string)($_GET['status'] ?? ''));
$filterQ      = trim((string)($_GET['q'] ?? ''));
$hasFilter    = ($filterRole !== '' || $filterStatus !== '' || $filterQ !== '');

$errorMsg   = trim((string)($_GET['error'] ?? ''));
$successKey = trim((string)($_GET['success'] ?? ''));
$successMap = [
    'added'   => 'Akun pengguna baru berhasil ditambahkan.',
    'updated' => 'Data akun pengguna berhasil diperbarui.',
    'deleted' => 'Akun pengguna berhasil dihapus.',
];
$successMsg = $successMap[$successKey] ?? '';

$namaBulanId = [
    '01' => 'Jan',
    '02' => 'Feb',
    '03' => 'Mar',
    '04' => 'Apr',
    '05' => 'Mei',
    '06' => 'Jun',
    '07' => 'Jul',
    '08' => 'Agu',
    '09' => 'Sep',
    '10' => 'Okt',
    '11' => 'Nov',
    '12' => 'Des',
];

$formatTanggalId = static function (?string $tgl) use ($namaBulanId): string {
    if (!$tgl || trim($tgl) === '') return 'Belum ada aktivitas';
    $ts = strtotime($tgl);
    if ($ts === false) return $tgl;
    $bln = $namaBulanId[date('m', $ts)] ?? date('M', $ts);
    return date('d', $ts) . ' ' . $bln . ' ' . date('Y', $ts);
};

$totalPengguna  = count($users);
$akunAktif      = 0;
$totalPenyewa   = 0;
$timOperasional = 0;

foreach ($users as $u) {
    $role   = strtolower(trim((string)($u['role'] ?? 'penyewa')));
    $status = trim((string)($u['status_akun'] ?? 'Aktif'));

    if (strcasecmp($status, 'Aktif') === 0) {
        $akunAktif++;
    }
    if ($role === 'penyewa') {
        $totalPenyewa++;
    } elseif ($role === 'admin') {
        $timOperasional++;
    }
}

$filteredUsers = array_values(array_filter($users, function (array $u) use ($filterRole, $filterStatus, $filterQ): bool {
    $role   = strtolower(trim((string)($u['role'] ?? 'penyewa')));
    $status = trim((string)($u['status_akun'] ?? 'Aktif'));

    if ($filterRole !== '') {
        if ($filterRole === 'admin' && $role !== 'admin') {
            return false;
        }
        if ($filterRole === 'penyewa' && $role !== 'penyewa') {
            return false;
        }
    }

    if ($filterStatus !== '' && strcasecmp($status, $filterStatus) !== 0) {
        return false;
    }

    if ($filterQ !== '') {
        $cocokId    = stripos((string)($u['id_pengguna'] ?? ''), $filterQ) !== false;
        $cocokNama  = stripos((string)($u['nama'] ?? ''), $filterQ) !== false;
        $cocokEmail = stripos((string)($u['email'] ?? ''), $filterQ) !== false;
        $cocokNoId  = stripos((string)($u['no_id'] ?? ''), $filterQ) !== false;
        if (!$cocokId && !$cocokNama && !$cocokEmail && !$cocokNoId) {
            return false;
        }
    }

    return true;
}));

$jumlahTampil = count($filteredUsers);

require __DIR__ . '/../layouts/admin_header.php';
?>

<!-- Header Konten Pengguna -->
<div class="rp-inv-page-head">
    <div>
        <div class="rp-inv-eyebrow">ADMINISTRASI</div>
        <h1 class="rp-inv-heading">Pengguna</h1>
        <p class="rp-inv-sub">Kelola akun penyewa dan akses administrator.</p>
    </div>

    <button type="button" class="rp-btn-primary rp-btn-pill-crimson" onclick="bukaModalTambahUser()">
        + Tambah pengguna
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

<!-- 4 Kartu Ringkasan Sesuai Desain -->
<section class="rp-sewa-stats-4" aria-label="Ringkasan Data Pengguna">
    <article class="rp-inv-stat-card is-featured">
        <div class="rp-inv-stat-top">
            <span>Total pengguna</span>
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                <circle cx="9" cy="7" r="4" />
                <path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
            </svg>
        </div>
        <strong class="rp-inv-stat-num"><?= number_format($totalPengguna, 0, ',', '.') ?></strong>
        <span class="rp-inv-stat-hint">Seluruh akun terdaftar</span>
    </article>

    <article class="rp-inv-stat-card">
        <div class="rp-inv-stat-top">
            <span>Akun aktif</span>
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                <polyline points="20 6 9 17 4 12" />
            </svg>
        </div>
        <strong class="rp-inv-stat-num"><?= number_format($akunAktif, 0, ',', '.') ?></strong>
        <span class="rp-inv-stat-hint">Dapat mengakses sistem</span>
    </article>

    <article class="rp-inv-stat-card">
        <div class="rp-inv-stat-top">
            <span>Penyewa</span>
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <path d="M18 20V10M12 20V4M6 20v-6" />
            </svg>
        </div>
        <strong class="rp-inv-stat-num"><?= number_format($totalPenyewa, 0, ',', '.') ?></strong>
        <span class="rp-inv-stat-hint">Akun untuk penyewaan</span>
    </article>

    <article class="rp-inv-stat-card">
        <div class="rp-inv-stat-top">
            <span>Administrator</span>
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <circle cx="12" cy="12" r="9" />
                <polyline points="12 7 12 12 15 14" />
            </svg>
        </div>
        <strong class="rp-inv-stat-num"><?= number_format($timOperasional, 0, ',', '.') ?></strong>
        <span class="rp-inv-stat-hint">Akses panel admin</span>
    </article>
</section>

<!-- Panel Utama Daftar Pengguna -->
<section class="rp-inv-panel">
    <div class="rp-inv-panel-head">
        <div>
            <h2 class="rp-inv-panel-title">Daftar pengguna</h2>
            <p class="rp-inv-panel-sub">Lihat peran, status, dan aktivitas terakhir setiap akun.</p>
        </div>

        <button type="button" class="rp-inv-export-btn" onclick="eksporPenggunaCSV()">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                <polyline points="7 10 12 15 17 10" />
                <line x1="12" y1="15" x2="12" y2="3" />
            </svg>
            Ekspor
        </button>
    </div>

    <!-- Toolbar Tab Peran, Pencarian & Filter Status -->
    <form method="get" action="<?= $baseUrl ?>/index.php" class="rp-inv-toolbar">
        <input type="hidden" name="page" value="pengguna">
        <input type="hidden" id="filterRoleUser" name="role" value="<?= htmlspecialchars($filterRole, ENT_QUOTES, 'UTF-8') ?>">

        <div class="rp-inv-status-tabs" role="tablist">
            <button type="button"
                class="rp-inv-tab <?= $filterRole === '' ? 'is-active' : '' ?>"
                onclick="pilihTabRoleUser(this, '')">
                Semua pengguna
            </button>
            <button type="button"
                class="rp-inv-tab <?= $filterRole === 'penyewa' ? 'is-active' : '' ?>"
                onclick="pilihTabRoleUser(this, 'penyewa')">
                Penyewa
            </button>
            <button type="button"
                class="rp-inv-tab <?= $filterRole === 'admin' ? 'is-active' : '' ?>"
                onclick="pilihTabRoleUser(this, 'admin')">
                Administrator
            </button>
        </div>

        <div class="rp-inv-search-filters">
            <div class="rp-inv-search-wrap">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8" />
                    <line x1="21" y1="21" x2="16.65" y2="16.65" />
                </svg>
                <label for="searchUser" class="rp-sr-only">Cari nama atau alamat email</label>
                <input type="search" id="searchUser" name="q" class="rp-inv-search-input"
                    value="<?= htmlspecialchars($filterQ, ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Cari nama atau alamat email">
            </div>

            <label for="filterStatusUser" class="rp-sr-only">Semua status</label>
            <select id="filterStatusUser" name="status" class="rp-inv-cat-select" onchange="this.form.submit()">
                <option value="" <?= $filterStatus === '' ? 'selected' : '' ?>>Semua status</option>
                <option value="Aktif" <?= strcasecmp($filterStatus, 'Aktif') === 0 ? 'selected' : '' ?>>Aktif</option>
                <option value="Nonaktif" <?= strcasecmp($filterStatus, 'Nonaktif') === 0 ? 'selected' : '' ?>>Nonaktif</option>
            </select>

            <?php if ($hasFilter): ?>
                <a href="<?= $baseUrl ?>/index.php?page=pengguna" class="rp-inv-reset-link">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <!-- Tabel Pengguna -->
    <div class="rp-table-wrap">
        <table class="rp-inv-table" id="tabelPengguna">
            <thead>
                <tr>
                    <th>ID akun</th>
                    <th>Nama</th>
                    <th>Alamat email</th>
                    <th>Peran</th>
                    <th>Aktivitas terakhir</th>
                    <th>Status</th>
                    <th style="width:48px; text-align:right;"></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($filteredUsers)): ?>
                    <tr>
                        <td colspan="7" class="rp-table-empty">
                            <p style="font-weight:700; margin:0 0 6px;">Data pengguna tidak ditemukan.</p>
                            <p style="font-size:13px; color:var(--rp-muted); margin:0 0 14px;">
                                <?= $hasFilter ? 'Tidak ada akun yang cocok dengan filter pencarian saat ini.' : 'Belum ada akun pengguna terdaftar.' ?>
                            </p>
                            <?php if ($hasFilter): ?>
                                <a href="<?= $baseUrl ?>/index.php?page=pengguna" class="rp-btn-outline">Tampilkan Semua Pengguna</a>
                            <?php else: ?>
                                <button type="button" class="rp-btn-primary rp-btn-pill-crimson" onclick="bukaModalTambahUser()">
                                    + Tambah Pengguna Pertama
                                </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($filteredUsers as $u): ?>
                        <?php
                        $idAkun      = (string)($u['id_pengguna'] ?? '');
                        $nama        = (string)($u['nama'] ?? '-');
                        $email       = (string)($u['email'] ?? '-');
                        $noTelp      = (string)($u['no_telp'] ?? '-');
                        $noId        = (string)($u['no_id'] ?? '-');
                        $roleRaw     = strtolower(trim((string)($u['role'] ?? 'penyewa')));
                        $peranLabel  = ($roleRaw === 'admin') ? 'Administrator' : 'Penyewa';
                        $statusAkun  = (string)($u['status_akun'] ?? 'Aktif');
                        $isAktif     = strcasecmp($statusAkun, 'Aktif') === 0;
                        $totalTrx    = (int)($u['total_transaksi'] ?? 0);
                        $aktivitas   = $formatTanggalId($u['aktivitas_terakhir'] ?? null);
                        $isSelf      = ($idAkun === $currentUid);
                        ?>
                        <tr>
                            <td class="rp-inv-td-code">
                                <?= htmlspecialchars($idAkun, ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                                <strong style="color:var(--rp-text);">
                                    <?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8') ?>
                                </strong>
                            </td>
                            <td><?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($peranLabel, ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?php if ($aktivitas === 'Belum ada aktivitas'): ?>
                                    <span style="color:var(--rp-muted);">Belum ada aktivitas</span>
                                <?php else: ?>
                                    <?= htmlspecialchars($aktivitas, ENT_QUOTES, 'UTF-8') ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($isAktif): ?>
                                    <span class="rp-badge rp-badge-success">Aktif</span>
                                <?php else: ?>
                                    <span class="rp-badge rp-badge-muted">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="rp-inv-act-cell">
                                <button type="button" class="rp-inv-dots-btn" aria-label="Menu aksi pengguna" onclick="toggleUserActionMenu(this)">
                                    &bull;&bull;&bull;
                                </button>

                                <div class="rp-inv-dropdown" style="min-width:175px;">
                                    <button type="button" class="rp-inv-drop-btn"
                                        data-id="<?= htmlspecialchars($idAkun, ENT_QUOTES, 'UTF-8') ?>"
                                        data-nama="<?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8') ?>"
                                        data-email="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                                        data-telp="<?= htmlspecialchars($noTelp, ENT_QUOTES, 'UTF-8') ?>"
                                        data-noid="<?= htmlspecialchars($noId, ENT_QUOTES, 'UTF-8') ?>"
                                        data-peran="<?= htmlspecialchars($peranLabel, ENT_QUOTES, 'UTF-8') ?>"
                                        data-status="<?= htmlspecialchars($statusAkun, ENT_QUOTES, 'UTF-8') ?>"
                                        data-transaksi="<?= $totalTrx ?>"
                                        data-aktivitas="<?= htmlspecialchars($aktivitas, ENT_QUOTES, 'UTF-8') ?>"
                                        onclick="bukaModalDetailUser(this)">
                                        Detail Akun
                                    </button>

                                    <button type="button" class="rp-inv-drop-btn"
                                        data-id="<?= htmlspecialchars($idAkun, ENT_QUOTES, 'UTF-8') ?>"
                                        data-nama="<?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8') ?>"
                                        data-email="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                                        data-telp="<?= htmlspecialchars($noTelp === '-' ? '' : $noTelp, ENT_QUOTES, 'UTF-8') ?>"
                                        data-noid="<?= htmlspecialchars($noId === '-' ? '' : $noId, ENT_QUOTES, 'UTF-8') ?>"
                                        data-role="<?= htmlspecialchars($roleRaw, ENT_QUOTES, 'UTF-8') ?>"
                                        onclick="bukaModalEditUser(this)">
                                        Edit Pengguna
                                    </button>

                                    <?php if (!$isSelf): ?>
                                        <form method="post" action="<?= $baseUrl ?>/index.php?action=user-delete"
                                            onsubmit="return confirm('Hapus akun pengguna <?= htmlspecialchars(addslashes($nama), ENT_QUOTES, 'UTF-8') ?>?');">
                                            <input type="hidden" name="id_pengguna" value="<?= htmlspecialchars($idAkun, ENT_QUOTES, 'UTF-8') ?>">
                                            <button type="submit" class="rp-inv-drop-btn is-danger">Hapus Pengguna</button>
                                        </form>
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

<!-- MODAL TAMBAH PENGGUNA -->
<div class="rp-modal-backdrop" id="modalTambahUser" aria-hidden="true">
    <div class="rp-modal-card" style="max-width:500px;" role="dialog" aria-modal="true" aria-labelledby="judulModalTambahUser">
        <div class="rp-modal-head">
            <div>
                <h3 id="judulModalTambahUser">Tambah pengguna baru</h3>
                <p>Daftarkan akun penyewa atau administrator operasional baru.</p>
            </div>
            <button type="button" class="rp-modal-close" onclick="tutupSemuaModalUser()" aria-label="Tutup">&times;</button>
        </div>

        <form method="post" action="<?= $baseUrl ?>/index.php?action=user-store" class="rp-modal-form">
            <div class="rp-modal-field">
                <label for="addUserNama">Nama lengkap *</label>
                <input type="text" id="addUserNama" name="nama" class="rp-input" placeholder="Contoh: Dina Maharani" required>
            </div>

            <div class="rp-modal-field">
                <label for="addUserEmail">Alamat email *</label>
                <input type="email" id="addUserEmail" name="email" class="rp-input" placeholder="nama@email.com" required>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                <div class="rp-modal-field">
                    <label for="addUserTelp">No. telepon *</label>
                    <input type="tel" id="addUserTelp" name="no_telp" class="rp-input" placeholder="08xxxxxxxxxx" required>
                </div>

                <div class="rp-modal-field">
                    <label for="addUserNoId">No. identitas (NIM / NIK) *</label>
                    <input type="text" id="addUserNoId" name="no_id" class="rp-input" placeholder="Nomor identitas" required>
                </div>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                <div class="rp-modal-field">
                    <label for="addUserRole">Peran akun *</label>
                    <select id="addUserRole" name="role" class="rp-input" required>
                        <option value="penyewa">Penyewa</option>
                        <option value="admin">Administrator</option>
                    </select>
                </div>

                <div class="rp-modal-field">
                    <label for="addUserPass">Password *</label>
                    <input type="password" id="addUserPass" name="password" class="rp-input" minlength="6" placeholder="Min. 6 karakter" required>
                </div>
            </div>

            <div class="rp-modal-actions">
                <button type="button" class="rp-btn-outline" onclick="tutupSemuaModalUser()">Batal</button>
                <button type="submit" class="rp-btn-primary rp-btn-pill-crimson">Simpan pengguna</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL EDIT PENGGUNA -->
<div class="rp-modal-backdrop" id="modalEditUser" aria-hidden="true">
    <div class="rp-modal-card" style="max-width:500px;" role="dialog" aria-modal="true" aria-labelledby="judulModalEditUser">
        <div class="rp-modal-head">
            <div>
                <h3 id="judulModalEditUser">Edit pengguna</h3>
                <p id="editUserSub">Perbarui profil, peran, atau atur ulang kata sandi akun.</p>
            </div>
            <button type="button" class="rp-modal-close" onclick="tutupSemuaModalUser()" aria-label="Tutup">&times;</button>
        </div>

        <form method="post" action="<?= $baseUrl ?>/index.php?action=user-update" class="rp-modal-form">
            <input type="hidden" name="id_pengguna" id="editUserId">

            <div class="rp-modal-field">
                <label for="editUserNama">Nama lengkap *</label>
                <input type="text" id="editUserNama" name="nama" class="rp-input" required>
            </div>

            <div class="rp-modal-field">
                <label for="editUserEmail">Alamat email *</label>
                <input type="email" id="editUserEmail" name="email" class="rp-input" required>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                <div class="rp-modal-field">
                    <label for="editUserTelp">No. telepon *</label>
                    <input type="tel" id="editUserTelp" name="no_telp" class="rp-input" required>
                </div>

                <div class="rp-modal-field">
                    <label for="editUserNoId">No. identitas (NIM / NIK) *</label>
                    <input type="text" id="editUserNoId" name="no_id" class="rp-input" required>
                </div>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                <div class="rp-modal-field">
                    <label for="editUserRole">Peran akun *</label>
                    <select id="editUserRole" name="role" class="rp-input" required>
                        <option value="penyewa">Penyewa</option>
                        <option value="admin">Administrator</option>
                    </select>
                </div>

                <div class="rp-modal-field">
                    <label for="editUserPass">Password baru (opsional)</label>
                    <input type="password" id="editUserPass" name="password" class="rp-input" minlength="6" placeholder="Kosongkan jika tetap">
                </div>
            </div>

            <div class="rp-modal-actions">
                <button type="button" class="rp-btn-outline" onclick="tutupSemuaModalUser()">Batal</button>
                <button type="submit" class="rp-btn-primary rp-btn-pill-crimson">Simpan perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL DETAIL AKUN PENGGUNA -->
<div class="rp-modal-backdrop" id="modalDetailUser" aria-hidden="true">
    <div class="rp-modal-card" role="dialog" aria-modal="true" aria-labelledby="judulModalDetailUser">
        <div class="rp-modal-head">
            <div>
                <h3 id="judulModalDetailUser">Detail akun pengguna</h3>
                <p id="detailUserSub">-</p>
            </div>
            <button type="button" class="rp-modal-close" onclick="tutupSemuaModalUser()" aria-label="Tutup">&times;</button>
        </div>

        <div class="rp-modal-form" style="font-size:13.5px;">
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                <div>
                    <span style="display:block; font-size:12px; color:var(--rp-muted);">Nama lengkap</span>
                    <strong id="detailUserNama">-</strong>
                </div>
                <div>
                    <span style="display:block; font-size:12px; color:var(--rp-muted);">Peran &amp; status</span>
                    <strong id="detailUserPeranStatus">-</strong>
                </div>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                <div>
                    <span style="display:block; font-size:12px; color:var(--rp-muted);">Alamat email</span>
                    <span id="detailUserEmail">-</span>
                </div>
                <div>
                    <span style="display:block; font-size:12px; color:var(--rp-muted);">No. telepon</span>
                    <span id="detailUserTelp">-</span>
                </div>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                <div>
                    <span style="display:block; font-size:12px; color:var(--rp-muted);">No. identitas (NIM / NIK)</span>
                    <strong id="detailUserNoId">-</strong>
                </div>
                <div>
                    <span style="display:block; font-size:12px; color:var(--rp-muted);">Riwayat penyewaan</span>
                    <strong id="detailUserTransaksi">-</strong>
                </div>
            </div>

            <div class="rp-modal-actions">
                <button type="button" class="rp-btn-primary rp-btn-pill-crimson" onclick="tutupSemuaModalUser()">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
    function toggleUserActionMenu(btn) {
        const menu = btn.nextElementSibling;
        const isOpen = menu.classList.contains('is-open');
        document.querySelectorAll('.rp-inv-dropdown.is-open').forEach(el => el.classList.remove('is-open'));
        if (!isOpen) menu.classList.add('is-open');
    }

    function pilihTabRoleUser(btn, role) {
        const form = btn.closest('form');
        const input = document.getElementById('filterRoleUser');
        if (input) input.value = role;
        if (form) form.submit();
    }

    function bukaModalTambahUser() {
        tutupSemuaModalUser();
        const modal = document.getElementById('modalTambahUser');
        if (modal) modal.classList.add('is-open');
    }

    function bukaModalEditUser(btn) {
        tutupSemuaModalUser();
        document.getElementById('editUserId').value = btn.dataset.id || '';
        document.getElementById('editUserSub').textContent = 'ID Akun: ' + (btn.dataset.id || '');
        document.getElementById('editUserNama').value = btn.dataset.nama || '';
        document.getElementById('editUserEmail').value = btn.dataset.email || '';
        document.getElementById('editUserTelp').value = btn.dataset.telp || '';
        document.getElementById('editUserNoId').value = btn.dataset.noid || '';
        document.getElementById('editUserRole').value = btn.dataset.role === 'admin' ? 'admin' : 'penyewa';
        document.getElementById('editUserPass').value = '';

        const modal = document.getElementById('modalEditUser');
        if (modal) modal.classList.add('is-open');
    }

    function bukaModalDetailUser(btn) {
        tutupSemuaModalUser();
        document.getElementById('detailUserSub').textContent = (btn.dataset.id || '') + ' • Aktivitas terakhir: ' + (btn.dataset.aktivitas || '-');
        document.getElementById('detailUserNama').textContent = btn.dataset.nama || '-';
        document.getElementById('detailUserPeranStatus').textContent = (btn.dataset.peran || '-') + ' (' + (btn.dataset.status || '-') + ')';
        document.getElementById('detailUserEmail').textContent = btn.dataset.email || '-';
        document.getElementById('detailUserTelp').textContent = btn.dataset.telp || '-';
        document.getElementById('detailUserNoId').textContent = btn.dataset.noid || '-';
        document.getElementById('detailUserTransaksi').textContent = (btn.dataset.transaksi || '0') + ' transaksi';

        const modal = document.getElementById('modalDetailUser');
        if (modal) modal.classList.add('is-open');
    }

    function tutupSemuaModalUser() {
        document.querySelectorAll('.rp-inv-dropdown.is-open').forEach(el => el.classList.remove('is-open'));
        document.querySelectorAll('.rp-modal-backdrop.is-open').forEach(el => el.classList.remove('is-open'));
    }

    document.addEventListener('click', function(e) {
        if (!e.target.closest('.rp-inv-act-cell')) {
            document.querySelectorAll('.rp-inv-dropdown.is-open').forEach(el => el.classList.remove('is-open'));
        }
        if (e.target.classList.contains('rp-modal-backdrop')) {
            tutupSemuaModalUser();
        }
    });

    function eksporPenggunaCSV() {
        const rows = document.querySelectorAll('#tabelPengguna tr');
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
        link.download = 'daftar-pengguna-ruang-peran.csv';
        link.click();
    }
</script>

<?php require __DIR__ . '/../layouts/admin_footer.php'; ?>