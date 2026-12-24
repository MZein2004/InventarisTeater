    function toggleSpecKategori() {
        const kat = document.getElementById('id_kategori')?.value || '';
        const boxKostum = document.getElementById('specKostum');
        const boxProperti = document.getElementById('specProperti');
        if (boxKostum) boxKostum.style.display = (kat === 'KAT00001') ? 'block' : 'none';
        if (boxProperti) boxProperti.style.display = (kat === 'KAT00002') ? 'block' : 'none';
    }
document.addEventListener('DOMContentLoaded', toggleSpecKategori);
    
 function toggleInvActionMenu(btn) {
        const menu = btn.nextElementSibling;
        const isOpen = menu.classList.contains('is-open');
        document.querySelectorAll('.rp-inv-dropdown.is-open').forEach(el => el.classList.remove('is-open'));
        if (!isOpen) menu.classList.add('is-open');
    }

    function pilihTabStatusInv(btn, status) {
        const form = btn.closest('form');
        const input = document.getElementById('filterStatusInv');
        if (input) input.value = status;
        if (form) form.submit();
    }

    document.addEventListener('click', function(e) {
        if (!e.target.closest('.rp-inv-act-cell')) {
            document.querySelectorAll('.rp-inv-dropdown.is-open').forEach(el => el.classList.remove('is-open'));
        }
    });

    function eksporInventarisCSV() {
        const rows = document.querySelectorAll('#tabelInventaris tr');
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
        link.download = 'daftar-inventaris-ruang-peran.csv';
        link.click();
}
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
    // ============================================================
// Varian Form (dipindahkan dari inline <script> form.php)
// ============================================================
let rpVarianIndex = (typeof window.RP_VARIAN_COUNT === 'number') ? window.RP_VARIAN_COUNT : 0;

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
                value="${stok}" required>
        </td>
        <td class="rp-u-padding-4px-6px">
            <input type="number" name="varian[${idx}][jumlah_perbaikan]" class="rp-input rp-varian-perbaikan" min="0"
                value="${perbaikan}">
        </td>
        <td class="rp-u-padding-4px-0-4px-6px rp-u-text-align-right">
            <button type="button" class="rp-btn-outline rp-u-padding-6px-10px rp-u-font-size-12px"
                data-rp-hapus-varian title="Hapus ukuran">&times;</button>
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

// Delegasi event — form.php (pengganti onchange/onclick/oninput inline)
document.addEventListener('change', (event) => {
    if (event.target.matches('[data-rp-spec-kategori]')) {
        toggleSpecKategori();
    }
});

document.addEventListener('click', (event) => {
    if (event.target.closest('[data-rp-preset-ukuran]')) {
        isiPresetUkuranKostum();
        return;
    }
    if (event.target.closest('[data-rp-tambah-varian]')) {
        tambahBarisVarian();
        return;
    }
    const hapusBtn = event.target.closest('[data-rp-hapus-varian]');
    if (hapusBtn) {
        hapusBarisVarian(hapusBtn);
    }
});

document.addEventListener('input', (event) => {
    if (event.target.matches('.rp-varian-stok, .rp-varian-perbaikan')) {
        hitungTotalVarian();
    }
});

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', hitungTotalVarian);
} else {
    hitungTotalVarian();
}
// Delegasi event terpadu — index.php & kategori.php (pengganti onclick/onsubmit inline)
document.addEventListener('click', (event) => {
    // index.php: tombol ekspor CSV
    if (event.target.closest('[data-rp-ekspor-inventaris]')) {
        eksporInventarisCSV();
        return;
    }
    // index.php: tab filter status
    const tabBtn = event.target.closest('[data-rp-tab-status]');
    if (tabBtn) {
        pilihTabStatusInv(tabBtn, tabBtn.dataset.rpTabStatus);
        return;
    }
    // kategori.php: tombol tambah kategori (header + empty state)
    if (event.target.closest('[data-rp-modal-tambah-kategori]')) {
        bukaModalTambahKategori();
        return;
    }
    // kategori.php: tombol ekspor CSV
    if (event.target.closest('[data-rp-ekspor-kategori]')) {
        eksporKategoriCSV();
        return;
    }
    // index.php & kategori.php: tombol tiga titik (deteksi halaman via tabel)
    const toggleBtn = event.target.closest('[data-rp-toggle-menu]');
    if (toggleBtn) {
        if (document.getElementById('tabelKategori')) {
            toggleKatActionMenu(toggleBtn);
        } else {
            toggleInvActionMenu(toggleBtn);
        }
        return;
    }
    // kategori.php: tombol edit di dropdown
    const editBtn = event.target.closest('[data-rp-modal-edit-kategori]');
    if (editBtn) {
        bukaModalEditKategori(editBtn);
        return;
    }
    // kategori.php: tombol tutup modal
    if (event.target.closest('[data-rp-modal-close-kategori]')) {
        tutupSemuaModalKategori();
    }
});
// Delegasi auto-submit — pengganti onchange="this.form.submit()" di inventaris/index.php & kategori.php
document.addEventListener('change', (event) => {
    if (event.target.matches('[data-rp-auto-submit]')) {
        const form = event.target.closest('form');
        if (form) form.submit();
    }
});