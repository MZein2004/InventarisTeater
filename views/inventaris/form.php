
<?php



$barang       = isset($barang) && is_array($barang) ? $barang : null;
$isEdit       = $barang !== null;
$pageTitle    = ($isEdit ? 'Edit Barang' : 'Tambah Barang') . ' - Ruang Peran';
$activeMenu   = 'inventaris';
$kategoris    = $kategoris ?? [];
$daftarVarian = $daftarVarian ?? [];

if (empty($daftarVarian)) {
    $daftarVarian = [[
        'id_varian'        => '',
        'ukuran'           => 'All Size',
        'jumlah_stok'      => $isEdit ? (int)($barang['jumlah_stok'] ?? 1) : 1,
        'jumlah_tersedia'  => $isEdit ? (int)($barang['jumlah_tersedia'] ?? 1) : 1,
        'jumlah_perbaikan' => $isEdit ? (int)($barang['jumlah_perbaikan'] ?? 0) : 0,
    ]];
}

require __DIR__ . '/../layouts/admin_header.php';
?>

<div class="rp-admin-form-wrap">
    <div class="rp-inv-page-head rp-u-margin-bottom-18px">
        <div>
            <div class="rp-inv-eyebrow">MANAJEMEN INVENTARIS</div>
            <h1 class="rp-inv-heading"><?= $isEdit ? 'Edit Data Barang' : 'Tambah Koleksi Baru' ?></h1>
            <p class="rp-inv-sub">Lengkapi rincian kostum atau properti teater beserta pembagian stok per ukuran.</p>
        </div>

        <a href="<?= $baseUrl ?>/index.php?page=inventaris" class="rp-btn-outline">
            &larr; Kembali ke Inventaris
        </a>
    </div>

    <form action="<?= $baseUrl ?>/index.php?action=<?= $isEdit ? 'inventaris-update' : 'inventaris-store' ?>"
        method="post" enctype="multipart/form-data" class="rp-form-section" id="formInventaris">
        <?php if ($isEdit): ?>
            <input type="hidden" name="id_barang" value="<?= htmlspecialchars((string)($barang['id_barang'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        <?php endif; ?>

        <div class="rp-form-grid-2">
            <div class="rp-input-group">
                <label for="nama_barang">Nama Barang *</label>
                <input type="text" id="nama_barang" name="nama_barang" class="rp-input"
                    placeholder="Contoh: Kostum Pendekar Nusantara"
                    value="<?= htmlspecialchars((string)($barang['nama_barang'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
            </div>

            <div class="rp-input-group">
                <label for="id_kategori">Kategori *</label>
                <select id="id_kategori" name="id_kategori" class="rp-input" required onchange="toggleSpecKategori()">
                    <option value="">-- Pilih Kategori --</option>
                    <?php foreach ($kategoris as $kat): ?>
                        <option value="<?= htmlspecialchars((string)$kat['id_kategori'], ENT_QUOTES, 'UTF-8') ?>"
                            <?= ($barang['id_kategori'] ?? '') === $kat['id_kategori'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars((string)$kat['nama_kategori'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="rp-form-grid-2">
            <div class="rp-input-group">
                <label for="harga_sewa">Tarif Sewa per Hari (Rp) *</label>
                <input type="number" id="harga_sewa" name="harga_sewa" class="rp-input" min="0" step="1000"
                    value="<?= isset($barang['harga_sewa']) ? (int)$barang['harga_sewa'] : '' ?>"
                    placeholder="Contoh: 50000" required>
            </div>

            <div class="rp-input-group">
                <label for="kondisi">Kondisi Umum Barang *</label>
                <select id="kondisi" name="kondisi" class="rp-input" required>
                    <?php $kondisiSaatIni = (string)($barang['kondisi'] ?? 'Baik'); ?>
                    <option value="Baik" <?= $kondisiSaatIni === 'Baik' ? 'selected' : '' ?>>Baik (Siap Sewa)</option>
                    <option value="Dalam Perbaikan" <?= $kondisiSaatIni === 'Dalam Perbaikan' ? 'selected' : '' ?>>Dalam Perbaikan</option>
                    <option value="Rusak" <?= $kondisiSaatIni === 'Rusak' ? 'selected' : '' ?>>Rusak</option>
                </select>
                <small class="rp-u-display-block rp-u-color-var-rp-muted rp-u-font-size-11-5px rp-u-margin-top-4px">
                    Unit yang rusak/diservis dicatat pada kolom <strong>Perawatan</strong> per ukuran di bawah.
                </small>
            </div>
        </div>

        <?php if (!$isEdit): ?>
            <div class="rp-input-group">
                <label for="foto">Foto Barang (JPG, PNG, WEBP &bull; Maks. 2 MB)</label>
                <input type="file" id="foto" name="foto" class="rp-input"
                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
            </div>
        <?php endif; ?>


        <div class="rp-spec-box rp-u-margin-bottom-18px rp-u-padding-16px rp-u-border-1px-solid-var-rp-border rp-u-border-radius-12px rp-u-background-faf8f5">
            <div class="rp-u-display-flex rp-u-justify-content-space-between rp-u-align-items-center rp-u-flex-wrap-wrap rp-u-gap-8px rp-u-margin-bottom-12px">
                <div>
                    <p class="rp-spec-title rp-u-margin-0">Varian Ukuran &amp; Stok *</p>
                    <small class="rp-u-color-var-rp-muted rp-u-font-size-12px">
                        Barang tanpa ukuran (properti panggung) cukup gunakan 1 baris <strong>All Size</strong>.
                        Total stok: <strong id="totalStokVarianTeks">0</strong> unit &middot;
                        Perawatan: <strong id="totalPerbaikanVarianTeks">0</strong> unit.
                    </small>
                </div>
                <div class="rp-u-display-flex rp-u-gap-8px rp-u-flex-wrap-wrap">
                    <button type="button" class="rp-btn-outline rp-u-padding-6px-12px rp-u-font-size-12px" onclick="isiPresetUkuranKostum()">
                        Preset S / M / L / XL
                    </button>
                    <button type="button" class="rp-btn-outline rp-u-padding-6px-12px rp-u-font-size-12px" onclick="tambahBarisVarian()">
                        + Tambah Ukuran
                    </button>
                </div>
            </div>

            <div class="rp-table-wrap">
                <table class="rp-u-width-100 rp-u-border-collapse-collapse">
                    <thead>
                        <tr class="rp-u-text-align-left rp-u-font-size-12px rp-u-color-var-rp-muted">
                            <th class="rp-u-padding-6px-6px-8px-0">Ukuran *</th>
                            <th class="rp-u-padding-6px-6px-8px rp-u-width-130px">Stok Total *</th>
                            <th class="rp-u-padding-6px-6px-8px rp-u-width-130px">Perawatan</th>
                            <th class="rp-u-padding-6px-0-8px-6px rp-u-width-72px rp-u-text-align-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tbodyVarian">
                        <?php foreach ($daftarVarian as $idx => $v): ?>
                            <tr class="rp-varian-row">
                                <td class="rp-u-padding-4px-6px-4px-0">
                                    <input type="hidden" name="varian[<?= $idx ?>][id_varian]" value="<?= htmlspecialchars((string)($v['id_varian'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="text" name="varian[<?= $idx ?>][ukuran]" class="rp-input rp-varian-ukuran" maxlength="20"
                                        placeholder="S / M / L / XL / All Size"
                                        value="<?= htmlspecialchars((string)($v['ukuran'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
                                </td>
                                <td class="rp-u-padding-4px-6px">
                                    <input type="number" name="varian[<?= $idx ?>][jumlah_stok]" class="rp-input rp-varian-stok" min="0"
                                        value="<?= (int)($v['jumlah_stok'] ?? 0) ?>" required oninput="hitungTotalVarian()">
                                </td>
                                <td class="rp-u-padding-4px-6px">
                                    <input type="number" name="varian[<?= $idx ?>][jumlah_perbaikan]" class="rp-input rp-varian-perbaikan" min="0"
                                        value="<?= (int)($v['jumlah_perbaikan'] ?? 0) ?>" oninput="hitungTotalVarian()">
                                </td>
                                <td class="rp-u-padding-4px-0-4px-6px rp-u-text-align-right">
                                    <button type="button" class="rp-btn-outline rp-u-padding-6px-10px rp-u-font-size-12px"
                                        onclick="hapusBarisVarian(this)" title="Hapus ukuran">&times;</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>


        <div id="specKostum" class="rp-spec-box rp-u-display-none rp-u-margin-bottom-16px">
            <p class="rp-spec-title">Spesifikasi Kostum (Opsional)</p>
            <div class="rp-form-grid-3">
                <div class="rp-input-group rp-u-margin-bottom-0">
                    <label for="ukuran">Catatan Ukuran</label>
                    <input type="text" id="ukuran" name="ukuran" class="rp-input" placeholder="Opsional, mis. Fit M-L"
                        value="<?= htmlspecialchars((string)($barang['ukuran'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="rp-input-group rp-u-margin-bottom-0">
                    <label for="warna">Warna Dominan</label>
                    <input type="text" id="warna" name="warna" class="rp-input" placeholder="Contoh: Merah Marun & Emas"
                        value="<?= htmlspecialchars((string)($barang['warna'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="rp-input-group rp-u-margin-bottom-0">
                    <label for="jenis_bahan">Jenis Bahan</label>
                    <input type="text" id="jenis_bahan" name="jenis_bahan" class="rp-input" placeholder="Contoh: Beludru, Songket"
                        value="<?= htmlspecialchars((string)($barang['jenis_bahan'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>
            </div>
        </div>


        <div id="specProperti" class="rp-spec-box rp-u-display-none rp-u-margin-bottom-16px">
            <p class="rp-spec-title">Spesifikasi Properti Panggung (Opsional)</p>
            <div class="rp-form-grid-3">
                <div class="rp-input-group rp-u-margin-bottom-0">
                    <label for="dimensi">Dimensi</label>
                    <input type="text" id="dimensi" name="dimensi" class="rp-input" placeholder="Contoh: 120 x 60 cm"
                        value="<?= htmlspecialchars((string)($barang['dimensi'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="rp-input-group rp-u-margin-bottom-0">
                    <label for="berat">Berat (kg)</label>
                    <input type="number" id="berat" name="berat" class="rp-input" min="0" step="0.1" placeholder="0.0"
                        value="<?= htmlspecialchars((string)($barang['berat'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="rp-input-group rp-u-margin-bottom-0">
                    <label for="kategori_set">Kategori Set</label>
                    <input type="text" id="kategori_set" name="kategori_set" class="rp-input" placeholder="Contoh: Latar Kerajaan"
                        value="<?= htmlspecialchars((string)($barang['kategori_set'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>
            </div>
        </div>

        <div class="rp-input-group">
            <label for="deskripsi">Deskripsi &amp; Kelengkapan Barang *</label>
            <textarea id="deskripsi" name="deskripsi" class="rp-input" rows="4"
                placeholder="Tuliskan deskripsi detail, warna, atau kelengkapan properti/kostum..."
                required><?= htmlspecialchars((string)($barang['deskripsi'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
        </div>

        <div class="rp-form-footer-actions">
            <a href="<?= $baseUrl ?>/index.php?page=inventaris" class="rp-btn-outline">Batal</a>
            <button type="submit" class="rp-btn-primary rp-btn-pill-crimson">
                <?= $isEdit ? 'Simpan Perubahan' : 'Simpan Barang' ?>
            </button>
        </div>
    </form>
</div>

<script src="<?= $baseUrl ?>/assets/js/inventaris.js" defer></script>
<script>
    let rpVarianIndex = <?= count($daftarVarian) ?>;

    function tambahBarisVarian(ukuran = '', stok = 0, perbaikan = 0) {
        const tbody = document.getElementById('tbodyVarian');
        if (!tbody) return;
        const idx = rpVarianIndex++;
        const tr = document.createElement('tr');
        tr.className = 'rp-varian-row';
        tr.innerHTML = `
        <td class="rp-u-padding-4px-6px-4px-0">
            <input type="hidden" name="varian[${idx}][id_varian]" value="">
            <input type="text" name="varian[${idx}][ukuran]" class="rp-input rp-varian-ukuran" maxlength="20"
                placeholder="S / M / L / XL / All Size" value="${ukuran.replace(/"/g, '&quot;')}" required>
        </td>
        <td class="rp-u-padding-4px-6px">
            <input type="number" name="varian[${idx}][jumlah_stok]" class="rp-input rp-varian-stok" min="0"
                value="${stok}" required oninput="hitungTotalVarian()">
        </td>
        <td class="rp-u-padding-4px-6px">
            <input type="number" name="varian[${idx}][jumlah_perbaikan]" class="rp-input rp-varian-perbaikan" min="0"
                value="${perbaikan}" oninput="hitungTotalVarian()">
        </td>
        <td class="rp-u-padding-4px-0-4px-6px rp-u-text-align-right">
            <button type="button" class="rp-btn-outline rp-u-padding-6px-10px rp-u-font-size-12px"
                onclick="hapusBarisVarian(this)" title="Hapus ukuran">&times;</button>
        </td>
    `;
        tbody.appendChild(tr);
        hitungTotalVarian();
    }

    function hapusBarisVarian(btn) {
        const tbody = document.getElementById('tbodyVarian');
        if (!tbody || tbody.querySelectorAll('.rp-varian-row').length <= 1) {
            alert('Minimal harus ada 1 varian ukuran.');
            return;
        }
        btn.closest('tr')?.remove();
        hitungTotalVarian();
    }

    function isiPresetUkuranKostum() {
        const tbody = document.getElementById('tbodyVarian');
        if (!tbody) return;
        const preset = ['S', 'M', 'L', 'XL'];
        const existing = Array.from(tbody.querySelectorAll('.rp-varian-ukuran'))
            .map(el => el.value.trim().toLowerCase());

        if (existing.length === 1 && existing[0] === 'all size') {
            const firstInput = tbody.querySelector('.rp-varian-ukuran');
            if (firstInput) firstInput.value = 'S';
            existing[0] = 's';
        }
        preset.forEach(uk => {
            if (!existing.includes(uk.toLowerCase())) {
                tambahBarisVarian(uk, 0, 0);
            }
        });
        hitungTotalVarian();
    }

    function hitungTotalVarian() {
        let totalStok = 0;
        let totalPerbaikan = 0;
        document.querySelectorAll('.rp-varian-stok').forEach(el => {
            totalStok += Math.max(0, parseInt(el.value || '0', 10));
        });
        document.querySelectorAll('.rp-varian-perbaikan').forEach(el => {
            totalPerbaikan += Math.max(0, parseInt(el.value || '0', 10));
        });
        const elStok = document.getElementById('totalStokVarianTeks');
        const elPerb = document.getElementById('totalPerbaikanVarianTeks');
        if (elStok) elStok.textContent = totalStok;
        if (elPerb) elPerb.textContent = totalPerbaikan;
    }

    document.addEventListener('DOMContentLoaded', hitungTotalVarian);
</script>

<?php require __DIR__ . '/../layouts/admin_footer.php'; ?>