  const ALLOWED_NEXT_KRM = {
            'Menunggu': ['Menunggu', 'Diproses', 'Dikirim', 'Dibatalkan'],
            'Diproses': ['Diproses', 'Dikirim', 'Dibatalkan'],
            'Dikirim': ['Dikirim', 'Diterima'],
            'Diterima': ['Diterima'],
            'Dibatalkan': ['Dibatalkan']
        };

        let activeKrmState = {
            statusLama: 'Menunggu',
            statusSewa: 'Menunggu'
        };

        function pilihTabStatus(btn, status) {
            const form = btn.closest('form');
            const select = document.getElementById('filterStatusSewa');
            if (select) select.value = status;
            if (form) form.submit();
        }

        function toggleSewaActionMenu(btn) {
            const menu = btn.nextElementSibling;
            const isOpen = menu.classList.contains('is-open');
            document.querySelectorAll('.rp-inv-dropdown.is-open').forEach(el => el.classList.remove('is-open'));
            if (!isOpen) menu.classList.add('is-open');
        }

        function toggleAdminPengiriman(val) {
            const wrap = document.getElementById('wrapAdminPengiriman');
            const alamat = document.getElementById('adminAlamatKirim');
            const isDikirim = val === 'Dikirim';
            if (!wrap) return;
            wrap.style.display = isDikirim ? 'block' : 'none';
            wrap.querySelectorAll('input, textarea').forEach(el => {
                el.disabled = !isDikirim;
            });
            if (alamat) alamat.required = isDikirim;
        }

        function bukaModalPenyewaanBaru() {
            tutupSemuaModalSewa();
            const selAmbil = document.getElementById('adminSewaPengambilan');
            if (selAmbil) toggleAdminPengiriman(selAmbil.value);
            const modal = document.getElementById('modalPenyewaanBaru');
            if (modal) modal.classList.add('is-open');
        }

        function bukaModalDetailSewa(btn) {
            tutupSemuaModalSewa();
            const d = btn.dataset;
            document.getElementById('detailSewaSub').textContent = (d.id || '') + ' • ' + (d.penyewa || '') + ' (' + (d.jadwal || '') + ')';
            document.getElementById('detailSewaBarang').textContent = d.barang || '-';
            document.getElementById('detailSewaTotal').textContent = d.total || '-';
            document.getElementById('detailSewaStatusBayar').textContent = d.statusbayar || '-';
            document.getElementById('detailSewaMetode').textContent = d.metode || '-';
            document.getElementById('detailSewaMetodeAmbil').textContent = d.metodeambil || 'Ambil Sendiri';

            const wrapKrm = document.getElementById('detailSewaPengirimanWrap');
            if (wrapKrm) {
                const isDikirim = d.metodeambil === 'Dikirim';
                wrapKrm.style.display = isDikirim ? 'block' : 'none';
                if (isDikirim) {
                    const penerimaText = [d.penerima, d.telppenerima].filter(Boolean).join(' • ') || '-';
                    const kurirResiText = [d.kurir, d.resi].filter(Boolean).join(' / ') || '-';
                    document.getElementById('detailSewaStatusKirim').textContent = d.statuskirim || '-';
                    document.getElementById('detailSewaOngkir').textContent = d.ongkir || 'Rp 0';
                    document.getElementById('detailSewaPenerima').textContent = penerimaText;
                    document.getElementById('detailSewaKurirResi').textContent = kurirResiText;
                    document.getElementById('detailSewaAlamat').textContent = d.alamat || '-';
                    document.getElementById('detailSewaTglKirim').textContent = d.tglkirim || '-';
                    document.getElementById('detailSewaTglDiterima').textContent = d.tglditerima || '-';
                    document.getElementById('detailSewaCatatanKirim').textContent = d.catatankirim || '-';
                }
            }

            const modal = document.getElementById('modalDetailSewa');
            if (modal) modal.classList.add('is-open');
        }

        function sinkronkanValidasiStatusKirim() {
            const selStatus = document.getElementById('krmStatus');
            const kurirEl = document.getElementById('krmKurir');
            const reqMark = document.getElementById('krmKurirReqMark');
            const hintEl = document.getElementById('krmStatusHint');
            if (!selStatus || !kurirEl) return;

            const chosen = selStatus.value;
            const perluKurir = chosen === 'Dikirim';
            kurirEl.required = perluKurir;
            if (reqMark) reqMark.style.display = perluKurir ? 'inline' : 'none';

            if (hintEl) {
                if (chosen === 'Dikirim' && activeKrmState.statusSewa === 'Disetujui') {
                    hintEl.textContent = 'Status penyewaan akan otomatis berubah menjadi Disewa saat disimpan.';
                } else if (activeKrmState.statusSewa === 'Menunggu') {
                    hintEl.textContent = 'Setujui penyewaan terlebih dahulu sebelum mengubah status ke Diproses atau Dikirim.';
                } else {
                    hintEl.textContent = '';
                }
            }
        }

        function bukaModalUpdatePengiriman(btn) {
            tutupSemuaModalSewa();
            const d = btn.dataset;
            const statusLama = d.statuskirim || 'Menunggu';
            const statusSewa = d.statussewa || 'Menunggu';
            const statusBayar = d.statusbayar || 'Belum dibayar';

            activeKrmState = {
                statusLama,
                statusSewa
            };

            document.getElementById('krmIdPenyewaan').value = d.id || '';
            document.getElementById('krmInfoTransaksi').textContent = (d.id || '') + ' • Sewa: ' + statusSewa + ' • Bayar: ' + statusBayar;
            document.getElementById('krmKurir').value = d.kurir || '';
            document.getElementById('krmResi').value = d.resi || '';
            document.getElementById('krmCatatan').value = d.catatan || '';

            const selStatus = document.getElementById('krmStatus');
            const allowedNext = ALLOWED_NEXT_KRM[statusLama] || [statusLama];
            Array.from(selStatus.options).forEach(opt => {
                const v = opt.value;
                let diizinkan = allowedNext.includes(v);

                if (v !== statusLama) {
                    if ((v === 'Diproses' || v === 'Dikirim') && !['Disetujui', 'Disewa'].includes(statusSewa)) {
                        diizinkan = false;
                    }
                    if (v === 'Diterima' && !['Disewa', 'Selesai'].includes(statusSewa)) {
                        diizinkan = false;
                    }
                    if (v === 'Dibatalkan' && !['Menunggu', 'Ditolak'].includes(statusSewa)) {
                        diizinkan = false;
                    }
                }
                opt.disabled = !diizinkan;
            });
            selStatus.value = statusLama;

            const biayaEl = document.getElementById('krmBiaya');
            const biayaHint = document.getElementById('krmBiayaHint');
            biayaEl.value = Math.round(parseFloat(d.biaya || '0'));

            const bisaUbahBiaya = (statusBayar === 'Belum dibayar') && !['Diterima', 'Dibatalkan'].includes(statusLama);
            biayaEl.disabled = !bisaUbahBiaya;
            if (biayaHint) {
                biayaHint.textContent = bisaUbahBiaya ?
                    'Perubahan ongkir otomatis memperbarui total tagihan penyewaan.' :
                    'Ongkir dikunci karena pembayaran sudah diproses/lunas atau pengiriman sudah selesai/dibatalkan.';
            }

            sinkronkanValidasiStatusKirim();

            const modal = document.getElementById('modalUpdatePengiriman');
            if (modal) modal.classList.add('is-open');
        }

        function tutupSemuaModalSewa() {
            document.querySelectorAll('.rp-inv-dropdown.is-open').forEach(el => el.classList.remove('is-open'));
            document.querySelectorAll('.rp-modal-backdrop.is-open').forEach(el => el.classList.remove('is-open'));
        }

        const selKrmStatusEl = document.getElementById('krmStatus');
        if (selKrmStatusEl) {
            selKrmStatusEl.addEventListener('change', sinkronkanValidasiStatusKirim);
        }

        document.addEventListener('click', function(e) {
            if (!e.target.closest('.rp-inv-act-cell')) {
                document.querySelectorAll('.rp-inv-dropdown.is-open').forEach(el => el.classList.remove('is-open'));
            }
            if (e.target.classList.contains('rp-modal-backdrop')) {
                tutupSemuaModalSewa();
            }
        });

        function eksporPenyewaanCSV() {
            const rows = document.querySelectorAll('#tabelPenyewaan tr');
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
            link.download = 'daftar-penyewaan-ruang-peran.csv';
            link.click();
}
              async function salinNoRekening(btn, nomor) {
            const label = btn.querySelector('span');
            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(nomor);
                } else {
                    const area = document.createElement('textarea');
                    area.value = nomor;
                    area.setAttribute('readonly', '');
                    area.style.position = 'fixed';
                    area.style.opacity = '0';
                    document.body.appendChild(area);
                    area.select();
                    document.execCommand('copy');
                    document.body.removeChild(area);
                }

                btn.classList.add('is-copied');
                if (label) label.textContent = 'Tersalin';
                setTimeout(() => {
                    btn.classList.remove('is-copied');
                    if (label) label.textContent = 'Salin';
                }, 1800);
            } catch (err) {
                alert('Gagal menyalin otomatis. Salin manual: ' + nomor);
            }
}
   (function() {
        const card = document.getElementById('ringkasanCreateCard');
        if (!card) return;

        const harga = parseFloat(card.dataset.harga || '0');
        const ongkirFlat = Math.max(0, parseFloat(card.dataset.ongkir || '0'));
       const stokHabis =  $stokHabis ? 'true' : 'false' ;

        const qtyInput = document.getElementById('jml_disewa');
        const tglMulai = document.getElementById('tgl_rencana_sewa');
        const tglKembali = document.getElementById('tgl_rencana_kembali');
        const wrapAlamat = document.getElementById('wrapAlamatCreate');
        const alamatEl = document.getElementById('create_alamat_pengiriman');
        const rowOngkir = document.getElementById('rowOngkirCreate');
        const elDurasi = document.getElementById('createDurasiTeks');
        const elQty = document.getElementById('createQtyTeks');
        const elSub = document.getElementById('createSubtotalTeks');
        const elTotal = document.getElementById('createTotalTeks');
        const radios = document.querySelectorAll('input[name="metode_pengambilan"]');

        function formatRupiah(nominal) {
            return 'Rp ' + Math.round(nominal).toLocaleString('id-ID');
        }

        function hitungHari() {
            if (!tglMulai || !tglKembali || !tglMulai.value || !tglKembali.value) return 3;
            const start = new Date(tglMulai.value + 'T00:00:00');
            const end = new Date(tglKembali.value + 'T00:00:00');
            const diff = Math.round((end - start) / 86400000);
            return diff > 0 ? diff : 1;
        }

        function updateRingkasan() {
            const checked = document.querySelector('input[name="metode_pengambilan"]:checked');
            const dikirim = !stokHabis && checked && checked.value === 'Dikirim';

            if (wrapAlamat) {
                wrapAlamat.style.display = dikirim ? 'block' : 'none';
                wrapAlamat.querySelectorAll('input, textarea').forEach(el => {
                    el.disabled = !dikirim;
                });
                if (alamatEl) alamatEl.required = dikirim;
            }

            const qty = stokHabis ? 0 : Math.max(1, parseInt(qtyInput?.value || '1', 10) || 1);
            const hari = hitungHari();
            const subtotal = harga * qty * hari;
            const ongkir = dikirim ? ongkirFlat : 0;

            if (elDurasi) elDurasi.textContent = String(hari);
            if (elQty) elQty.textContent = String(qty);
            if (elSub) elSub.textContent = formatRupiah(subtotal);
            if (rowOngkir) rowOngkir.style.display = dikirim ? 'flex' : 'none';
            if (elTotal) elTotal.textContent = formatRupiah(subtotal + ongkir);
        }

        radios.forEach(r => r.addEventListener('change', updateRingkasan));
        if (qtyInput) qtyInput.addEventListener('input', updateRingkasan);
        if (tglMulai) tglMulai.addEventListener('change', updateRingkasan);
        if (tglKembali) tglKembali.addEventListener('change', updateRingkasan);

        updateRingkasan();
    })();