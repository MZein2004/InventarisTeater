    function pilihTabStatusKmb(btn, status) {
        const form = btn.closest('form');
        const select = document.getElementById('filterStatusKembali');
        if (select) select.value = status;
        if (form) form.submit();
    }

    function toggleKmbActionMenu(btn) {
        const menu = btn.nextElementSibling;
        const isOpen = menu.classList.contains('is-open');
        document.querySelectorAll('.rp-inv-dropdown.is-open').forEach(el => el.classList.remove('is-open'));
        if (!isOpen) menu.classList.add('is-open');
    }

    function bukaModalCatatPengembalian(idPenyewaan) {
        tutupSemuaModalKmb();
        const select = document.getElementById('id_penyewaan');
        if (select) {
            select.value = idPenyewaan || '';
        }
        hitungPreviewKeterlambatan();
        const modal = document.getElementById('modalCatatPengembalian');
        if (modal) modal.classList.add('is-open');
    }

    function bukaModalDetailPengembalian(btn) {
        tutupSemuaModalKmb();
        const d = btn.dataset;
        document.getElementById('detailKmbSub').textContent = (d.id || '') + ' • ' + (d.penyewa || '');
        document.getElementById('detailKmbBarang').textContent = d.barang || '-';
        document.getElementById('detailKmbTenggat').textContent = d.tenggat || '-';
        document.getElementById('detailKmbAktual').textContent = d.aktual || '-';
        document.getElementById('detailKmbKondisi').textContent = d.kondisi || '-';
        document.getElementById('detailKmbCatatan').textContent = d.catatan || '-';
        document.getElementById('detailKmbMetodeAmbil').textContent = d.metodeambil || 'Ambil Sendiri';

        const wrapKrm = document.getElementById('detailKmbPengirimanWrap');
        if (wrapKrm) {
            const isDikirim = d.metodeambil === 'Dikirim';
            wrapKrm.style.display = isDikirim ? 'block' : 'none';
            if (isDikirim) {
                const kurirResiText = [d.kurir, d.resi].filter(Boolean).join(' / ') || '-';
                const penerimaText = [d.penerima, d.telppenerima].filter(Boolean).join(' • ') || '-';
                document.getElementById('detailKmbStatusKirim').textContent = d.statuskirim || '-';
                document.getElementById('detailKmbKurirResi').textContent = kurirResiText;
                document.getElementById('detailKmbPenerima').textContent = penerimaText;
                document.getElementById('detailKmbAlamat').textContent = d.alamat || '-';
                document.getElementById('detailKmbTglKirim').textContent = d.tglkirim || '-';
                document.getElementById('detailKmbTglDiterima').textContent = d.tglditerima || '-';
                document.getElementById('detailKmbCatatanKirim').textContent = d.catatankirim || '-';
            }
        }

        const modal = document.getElementById('modalDetailPengembalian');
        if (modal) modal.classList.add('is-open');
    }

    function tutupSemuaModalKmb() {
        document.querySelectorAll('.rp-inv-dropdown.is-open').forEach(el => el.classList.remove('is-open'));
        document.querySelectorAll('.rp-modal-backdrop.is-open').forEach(el => el.classList.remove('is-open'));
    }

    function hitungPreviewKeterlambatan() {
        const select = document.getElementById('id_penyewaan');
        const tglInput = document.getElementById('tgl_kembali');
        const box = document.getElementById('previewTelatBox');
        const boxKrm = document.getElementById('previewPengirimanBox');
        if (!select || !tglInput || !box) return;

        const opt = select.options[select.selectedIndex];

        if (boxKrm) {
            if (opt && opt.value && opt.dataset.pengambilan === 'Dikirim') {
                const statusKirim = opt.dataset.statuskirim || 'Menunggu';
                const statusSewa = opt.dataset.statussewa || '';
                const kurirResi = [opt.dataset.kurir || '', opt.dataset.resi || ''].filter(Boolean).join(' / ');
                let teks = 'Pengiriman: ' + statusKirim + (kurirResi ? ' (' + kurirResi + ')' : '');

                const belumTerkirim = (statusSewa === 'Disetujui') && statusKirim !== 'Dikirim' && statusKirim !== 'Diterima';
                if (belumTerkirim) {
                    teks += ' — Perhatian: status pengiriman belum Dikirim/Diterima. Pastikan barang memang sudah kembali.';
                    boxKrm.style.background = '#FFFBEB';
                    boxKrm.style.border = '1px solid #FCD34D';
                    boxKrm.style.color = '#92400E';
                } else {
                    boxKrm.style.background = '#F8F6F2';
                    boxKrm.style.border = '1px solid var(--rp-border)';
                    boxKrm.style.color = 'var(--rp-text)';
                }
                boxKrm.textContent = teks;
                boxKrm.style.display = 'block';
            } else {
                boxKrm.style.display = 'none';
            }
        }

        const tenggat = opt ? (opt.dataset.tenggat || '') : '';
        const kembali = tglInput.value || '';

        const p1 = tenggat.split('-').map(Number);
        const p2 = kembali.split('-').map(Number);
        if (p1.length !== 3 || p2.length !== 3 || p1.some(Number.isNaN) || p2.some(Number.isNaN)) {
            box.style.display = 'none';
            return;
        }

        const utc1 = Date.UTC(p1[0], p1[1] - 1, p1[2]);
        const utc2 = Date.UTC(p2[0], p2[1] - 1, p2[2]);
        const diffDays = Math.round((utc2 - utc1) / 86400000);

        if (diffDays > 0) {
            const dendaTelat = diffDays * 10000;
            box.textContent = 'Terlambat ' + diffDays + ' hari dari tenggat (' + tenggat + '). Denda keterlambatan otomatis: Rp ' + dendaTelat.toLocaleString('id-ID') + '.';
            box.style.display = 'block';
        } else {
            box.style.display = 'none';
        }
    }

    document.addEventListener('click', function(e) {
        if (!e.target.closest('.rp-inv-act-cell')) {
            document.querySelectorAll('.rp-inv-dropdown.is-open').forEach(el => el.classList.remove('is-open'));
        }
        if (e.target.classList.contains('rp-modal-backdrop')) {
            tutupSemuaModalKmb();
        }
    });

    function eksporPengembalianCSV() {
        const rows = document.querySelectorAll('#tabelPengembalian tr');
        const csv = [];
        rows.forEach(row => {
            const cols = Array.from(row.querySelectorAll('th, td')).slice(0, 7).map(col =>
                '"' + col.innerText.trim().replace(/\s+/g, ' ').replace(/"/g, '""') + '"'
            );
            if (cols.length) csv.push(cols.join(','));
        });
        const blob = new Blob([csv.join('\n')], {
            type: 'text/csv;charset=utf-8;'
        });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = 'antrean-pengembalian-ruang-peran.csv';
        link.click();
    }