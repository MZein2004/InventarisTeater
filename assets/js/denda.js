(function () {
    'use strict';

    function escapeCsvCell(val) {
        let s = String(val || '').replace(/\r?\n/g, ' ').replace(/\s+/g, ' ').trim();
        if (/^[=+\-@\t\r]/.test(s)) s = "'" + s;
        return '"' + s.replace(/"/g, '""') + '"';
    }

    function downloadCsv(lines, filename) {
        const blob = new Blob(['\uFEFF' + lines.join('\r\n')], {
            type: 'text/csv;charset=utf-8;'
        });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        URL.revokeObjectURL(url);
    }

    function setDropdownState(menu, isOpen) {
        if (!menu) return;
        menu.classList.toggle('is-open', isOpen);
        const btn = menu.previousElementSibling;
        if (btn && btn.classList.contains('rp-inv-dots-btn')) {
            btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        }
    }

    function closeAllDropdowns(scope) {
        const root = scope || document;
        root.querySelectorAll('.rp-inv-dropdown.is-open').forEach((menu) => {
            setDropdownState(menu, false);
        });
    }
    const adminTable = document.getElementById('tabelDenda');
    if (adminTable) {
        const filterStatusSelect = document.getElementById('filterStatusDenda');

        function closeAllAdminModals() {
            closeAllDropdowns();
            document.querySelectorAll('.rp-modal-backdrop.is-open').forEach((el) => {
                el.classList.remove('is-open');
                el.setAttribute('aria-hidden', 'true');
            });
        }

        function openAdminModal(id) {
            closeAllAdminModals();
            const modal = document.getElementById(id);
            if (!modal) return null;
            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');
            return modal;
        }

        function exportAdminCsv() {
            const rows = Array.from(adminTable.querySelectorAll('tr')).filter((row) => {
                return !row.querySelector('td[colspan]');
            });
            if (rows.length <= 1) {
                alert('Tidak ada data denda untuk diekspor.');
                return;
            }
            const lines = rows
                .map((row) => Array.from(row.querySelectorAll('th, td'))
                    .slice(0, 6)
                    .map((col) => escapeCsvCell(col.innerText))
                    .join(','))
                .filter(Boolean);
            downloadCsv(lines, 'daftar-denda-ruang-peran.csv');
        }

        if (filterStatusSelect) {
            filterStatusSelect.addEventListener('change', () => {
                const form = filterStatusSelect.closest('form');
                if (form) form.submit();
            });
        }

        document.addEventListener('click', (e) => {
            const openTambahBtn = e.target.closest('.js-denda-open-tambah');
            if (openTambahBtn) {
                const modal = openAdminModal('modalTambahDenda');
                const form = modal ? modal.querySelector('form') : null;
                if (form) form.reset();
                return;
            }

            const openBayarBtn = e.target.closest('.js-denda-open-bayar');
            if (openBayarBtn) {
                openAdminModal('modalCatatPembayaran');
                const select = document.getElementById('pilihIdDendaLunas');
                const idDenda = openBayarBtn.dataset.idDenda || '';
                if (select && idDenda) select.value = idDenda;
                return;
            }

            if (e.target.closest('.js-denda-export')) {
                exportAdminCsv();
                return;
            }

            const tabBtn = e.target.closest('.js-denda-tab');
            if (tabBtn) {
                const form = tabBtn.closest('form');
                if (filterStatusSelect) filterStatusSelect.value = tabBtn.dataset.status || '';
                if (form) form.submit();
                return;
            }

            const dotsBtn = e.target.closest('.js-denda-menu-toggle');
            if (dotsBtn) {
                e.stopPropagation();
                const menu = dotsBtn.nextElementSibling;
                const willOpen = menu ? !menu.classList.contains('is-open') : false;
                closeAllDropdowns();
                if (menu && willOpen) setDropdownState(menu, true);
                return;
            }

            const detailBtn = e.target.closest('.js-denda-detail-admin');
            if (detailBtn) {
                const d = detailBtn.dataset;
                const sub = document.getElementById('detailDendaSub');
                const nominal = document.getElementById('detailDendaNominal');
                const status = document.getElementById('detailDendaStatus');
                const barang = document.getElementById('detailDendaBarang');
                const trx = document.getElementById('detailDendaTransaksi');
                const ket = document.getElementById('detailDendaKeterangan');
                if (sub) sub.textContent = (d.id || '') + ' • ' + (d.penyewa || '-');
                if (nominal) nominal.textContent = d.nominal || '-';
                if (status) status.textContent = d.status || '-';
                if (barang) barang.textContent = d.barang || '-';
                if (trx) trx.textContent = d.transaksi || '-';
                if (ket) ket.textContent = d.keterangan || '-';
                openAdminModal('modalDetailDenda');
                return;
            }

            if (e.target.closest('.js-denda-modal-close') || e.target.classList.contains('rp-modal-backdrop')) {
                closeAllAdminModals();
                return;
            }

            if (!e.target.closest('.rp-inv-act-cell')) {
                closeAllDropdowns();
            }
        });

        document.addEventListener('submit', (e) => {
            const form = e.target.closest('.js-denda-confirm-form');
            if (!form) return;
            const pesan = form.dataset.confirm || 'Lanjutkan tindakan ini?';
            if (!confirm(pesan)) e.preventDefault();
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeAllAdminModals();
        });

        return;
    }
    const userTable = document.getElementById('rpDendaTable');
    if (!userTable) return;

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
            summaryEl.textContent = total === 0
                ? 'Menampilkan 0 hasil'
                : `Menampilkan ${startIdx + 1}–${endIdx} dari ${total} hasil`;
        }

        closeAllDropdowns(userTable);
        renderPagination(totalPages);
    }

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

    if (selectEl) {
        selectEl.addEventListener('change', () => {
            if (selectEl.value) window.location.href = selectEl.value;
        });
    }

    if (searchEl) {
        searchEl.addEventListener('input', () => {
            currentPage = 1;
            renderTable();
        });
    }

    userTable.querySelectorAll('.rp-inv-dots-btn').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            const menu = btn.nextElementSibling;
            if (!menu) return;
            const willOpen = !menu.classList.contains('is-open');
            closeAllDropdowns(userTable);
            if (willOpen) setDropdownState(menu, true);
        });
    });

    userTable.querySelectorAll('.js-denda-detail').forEach((btn) => {
        btn.addEventListener('click', () => {
            closeAllDropdowns(userTable);
            openDetailModal(btn.closest('tr'));
        });
    });

    userTable.querySelectorAll('.js-denda-copy').forEach((btn) => {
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
                    closeAllDropdowns(userTable);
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
        if (!e.target.closest('.rp-inv-act-cell')) closeAllDropdowns(userTable);
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeAllDropdowns(userTable);
            closeDetailModal();
        }
    });

    if (exportBtn) {
        exportBtn.addEventListener('click', () => {
            if (filteredRows.length === 0) {
                alert('Tidak ada data denda untuk diekspor.');
                return;
            }
            const lines = [
                ['ID Denda', 'Nama Barang', 'Keterangan/Alasan', 'Jumlah Biaya', 'Status'].map(escapeCsvCell).join(',')
            ];
            filteredRows.forEach((row) => {
                lines.push([
                    row.dataset.id,
                    row.dataset.barang,
                    row.dataset.keterangan,
                    row.dataset.biaya,
                    row.dataset.statusLabel
                ].map(escapeCsvCell).join(','));
            });
            downloadCsv(lines, 'denda-saya.csv');
        });
    }

    renderTable();
})();