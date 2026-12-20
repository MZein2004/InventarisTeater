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