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