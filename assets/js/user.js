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
// ============================================================
// Delegasi event — pengganti onclick/onchange inline di user/index.php
// ============================================================
document.addEventListener('click', (event) => {
    if (event.target.closest('[data-rp-modal-tambah-user]')) {
        bukaModalTambahUser();
        return;
    }
    if (event.target.closest('[data-rp-ekspor-pengguna]')) {
        eksporPenggunaCSV();
        return;
    }
    const tabBtn = event.target.closest('[data-rp-tab-role]');
    if (tabBtn) {
        pilihTabRoleUser(tabBtn, tabBtn.dataset.rpTabRole);
        return;
    }
    const toggleBtn = event.target.closest('[data-rp-toggle-menu]');
    if (toggleBtn) {
        toggleUserActionMenu(toggleBtn);
        return;
    }
    const detailBtn = event.target.closest('[data-rp-modal-detail-user]');
    if (detailBtn) {
        bukaModalDetailUser(detailBtn);
        return;
    }
    const editBtn = event.target.closest('[data-rp-modal-edit-user]');
    if (editBtn) {
        bukaModalEditUser(editBtn);
        return;
    }
    if (event.target.closest('[data-rp-modal-close-user]')) {
        tutupSemuaModalUser();
    }
});

document.addEventListener('change', (event) => {
    if (event.target.matches('[data-rp-auto-submit]')) {
        const form = event.target.closest('form');
        if (form) form.submit();
    }
});
