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
window.renderRincianKondisiBarang = function () {
    const selSewa    = document.getElementById('id_penyewaan');
    const selKondisi = document.getElementById('kondisi_barang');
    const box        = document.getElementById('rincianKondisiBox');
    const list       = document.getElementById('rincianKondisiList');
    const judul      = document.getElementById('rincianKondisiJudul');
    if (!selSewa || !selKondisi || !box || !list || !judul) return;

    const kondisi    = selKondisi.value;
    const idSewa     = selSewa.value;
    const items      = (window.DETAIL_ITEMS_SEWA && window.DETAIL_ITEMS_SEWA[idSewa]) || [];
    const perluInput = kondisi !== 'Baik' && idSewa !== '' && items.length > 0;

    list.innerHTML = '';
    if (!perluInput) {
        box.style.display = 'none';
        return;
    }

    const labelTipe = kondisi === 'Hilang' ? 'hilang' : 'rusak';
    judul.textContent = 'Jumlah unit ' + labelTipe + ' per barang';

    items.forEach(function (item) {
        const itemKey = item.item_key || item.id_varian || item.id_barang;
        const row = document.createElement('div');
        row.style.cssText = 'display:flex; align-items:center; justify-content:space-between; gap:10px;';

        const label = document.createElement('label');
        label.htmlFor = 'jml_masalah_' + itemKey;
        label.style.cssText = 'font-size:12.5px; color:var(--rp-text); flex:1;';
        label.textContent = item.nama_barang + ' (disewa: ' + item.jml_disewa + ' unit)';

        const input = document.createElement('input');
        input.type = 'number';
        input.id = 'jml_masalah_' + itemKey;
        input.name = 'jumlah_bermasalah[' + itemKey + ']';
        input.className = 'rp-input';
        input.style.width = '76px';
        input.min = '0';
        input.max = String(item.jml_disewa);
        input.value = items.length === 1 ? '1' : '0';
        input.dataset.jmlBermasalah = '1';

        row.appendChild(label);
        row.appendChild(input);
        list.appendChild(row);
    });

    box.style.display = 'block';
};

document.addEventListener('DOMContentLoaded', function () {
    if (typeof window.bukaModalCatatPengembalian === 'function') {
        const origBuka = window.bukaModalCatatPengembalian;
        window.bukaModalCatatPengembalian = function (id) {
            origBuka(id);
            window.renderRincianKondisiBarang();
        };
    }

    const form = document.getElementById('formPengembalian');
    if (form) {
        form.addEventListener('submit', function (e) {
            const selKondisi = document.getElementById('kondisi_barang');
            if (!selKondisi || selKondisi.value === 'Baik') return;

            const inputs = form.querySelectorAll('input[data-jml-bermasalah="1"]');
            if (inputs.length === 0) return;

            let total = 0;
            inputs.forEach(function (inp) {
                total += Math.max(0, parseInt(inp.value || '0', 10));
            });
            if (total === 0) {
                e.preventDefault();
                alert('Isi minimal 1 unit yang ' + (selKondisi.value === 'Hilang' ? 'hilang.' : 'rusak.'));
            }
        });
    }

    window.renderRincianKondisiBarang();
});
// ============================================================
// Delegasi event — pengganti onclick/onchange inline di pengembalian/create.php
// ============================================================
document.addEventListener('click', (event) => {
    // Header + dropdown: buka modal catat pengembalian
    const catatBtn = event.target.closest('[data-rp-modal-catat-kmb]');
    if (catatBtn) {
        window.bukaModalCatatPengembalian(catatBtn.dataset.rpModalCatatKmb || '');
        return;
    }
    // Tombol ekspor CSV
    if (event.target.closest('[data-rp-ekspor-pengembalian]')) {
        window.eksporPengembalianCSV();
        return;
    }
    // Tab status filter
    const tabBtn = event.target.closest('[data-rp-tab-status-kmb]');
    if (tabBtn) {
        window.pilihTabStatusKmb(tabBtn, tabBtn.dataset.rpTabStatusKmb);
        return;
    }
    // Tombol tiga titik
    const toggleBtn = event.target.closest('[data-rp-toggle-menu]');
    if (toggleBtn) {
        window.toggleKmbActionMenu(toggleBtn);
        return;
    }
    // Dropdown detail pemeriksaan
    const detailBtn = event.target.closest('[data-rp-modal-detail-kmb]');
    if (detailBtn) {
        window.bukaModalDetailPengembalian(detailBtn);
        return;
    }
    // Tutup modal (close ×, Batal, Tutup)
    if (event.target.closest('[data-rp-modal-close-kmb]')) {
        window.tutupSemuaModalKmb();
    }
});

document.addEventListener('change', (event) => {
    // Select penyewaan → preview keterlambatan + rincian kondisi
    if (event.target.matches('[data-rp-select-penyewaan]')) {
        window.hitungPreviewKeterlambatan();
        window.renderRincianKondisiBarang();
        return;
    }
    // Date input tgl_kembali → preview keterlambatan
    if (event.target.matches('[data-rp-tgl-kembali]')) {
        window.hitungPreviewKeterlambatan();
        return;
    }
    // Select kondisi barang → rincian kondisi
    if (event.target.matches('[data-rp-kondisi-barang]')) {
        window.renderRincianKondisiBarang();
        return;
    }
    // Auto-submit form (select status filter)
    if (event.target.matches('[data-rp-auto-submit]')) {
        const form = event.target.closest('form');
        if (form) form.submit();
    }
});