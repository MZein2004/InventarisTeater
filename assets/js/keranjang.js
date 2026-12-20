(function () {
    const stepKeranjang      = document.getElementById('stepKeranjang');
    const stepCheckout       = document.getElementById('stepCheckout');
    const teksTotalKeranjang = document.getElementById('teksTotalKeranjang');
    const teksTotalCheckout  = document.getElementById('teksTotalCheckout');
    const barisOngkir        = document.getElementById('barisOngkirCheckout');
    const teksOngkir         = document.getElementById('teksOngkirCheckout');
    const tglSewa            = document.getElementById('tgl_rencana_sewa');
    const tglKembali         = document.getElementById('tgl_rencana_kembali');
    const blokPengiriman     = document.getElementById('blokPengiriman');
    const inputAlamat        = document.getElementById('alamat_pengiriman');
    const inputTelp          = document.getElementById('no_telp_penerima');
    const metodeAmbilInputs  = document.querySelectorAll('[name="metode_pengambilan"]');
    const formPengajuan      = stepCheckout
        ? stepCheckout.querySelector('form')
        : document.querySelector('#formPenyewaan, #formpenyewaan');

    const isCheckoutPage = Boolean(stepCheckout);
    const formatRupiah   = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID');

    function parseUtcMs(dateStr) {
        if (!dateStr) return NaN;
        const [y, m, d] = dateStr.split('-').map(Number);
        if (!y || !m || !d) return NaN;
        return Date.UTC(y, m - 1, d);
    }

    function tambahHariIso(dateStr, jumlahHari) {
        const ms = parseUtcMs(dateStr);
        if (!Number.isFinite(ms)) return '';
        const hasil = new Date(ms + jumlahHari * 86400000);
        const y = hasil.getUTCFullYear();
        const m = String(hasil.getUTCMonth() + 1).padStart(2, '0');
        const d = String(hasil.getUTCDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }

    function getMetodePengambilan() {
        const checked = document.querySelector('input[name="metode_pengambilan"]:checked');
        if (checked) return checked.value;
        const select = document.querySelector('select[name="metode_pengambilan"]');
        return select ? select.value : 'Ambil Sendiri';
    }

    function getOngkirFlat() {
        const raw = (stepCheckout && stepCheckout.dataset.ongkir)
            || (formPengajuan && formPengajuan.dataset.ongkir)
            || '0';
        const val = parseFloat(raw);
        return Number.isFinite(val) && val > 0 ? val : 0;
    }

    function sinkronPembayaran(isDikirim) {
        // Mendukung input radio maupun select
        const radios = document.querySelectorAll('input[name="metode_pembayaran"]');
        if (radios.length > 0) {
            let perluPindah = false;
            radios.forEach((radio) => {
                const isTunai = /tunai/i.test(radio.value || '');
                if (!isTunai) return;

                radio.disabled = isDikirim;
                const wrapper = radio.closest('.rp-pay-option, .rp-radio-card, label');
                if (wrapper) {
                    wrapper.style.opacity = isDikirim ? '0.45' : '';
                    wrapper.style.pointerEvents = isDikirim ? 'none' : '';
                    wrapper.title = isDikirim ? 'Tunai di Tempat hanya tersedia untuk Ambil Sendiri' : '';
                }
                if (isDikirim && radio.checked) {
                    radio.checked = false;
                    perluPindah = true;
                }
            });

            if (perluPindah) {
                const pengganti = [...radios].find((r) => !r.disabled && r.value === 'Transfer Bank')
                    || [...radios].find((r) => !r.disabled);
                if (pengganti) pengganti.checked = true;
            }
        }

        const selectBayar = document.querySelector('select[name="metode_pembayaran"]');
        if (selectBayar) {
            [...selectBayar.options].forEach((opt) => {
                if (/tunai/i.test(opt.value || '')) {
                    opt.disabled = isDikirim;
                    opt.hidden = isDikirim;
                }
            });
            if (isDikirim && /tunai/i.test(selectBayar.value || '')) {
                const pengganti = [...selectBayar.options].find((o) => !o.disabled);
                if (pengganti) selectBayar.value = pengganti.value;
            }
        }
    }

    function sinkronPengambilan() {
        const isDikirim = getMetodePengambilan() === 'Dikirim';

        if (blokPengiriman) {
            blokPengiriman.style.display = isDikirim ? '' : 'none';
            blokPengiriman.querySelectorAll('input, textarea, select').forEach((el) => {
                el.disabled = !isDikirim;
            });
        }

        if (inputAlamat) {
            inputAlamat.required = isDikirim;
            inputAlamat.minLength = isDikirim ? 10 : 0;
            if (!isDikirim) inputAlamat.setCustomValidity('');
        }
        if (inputTelp && !isDikirim) {
            inputTelp.setCustomValidity('');
        }

        sinkronPembayaran(isDikirim);

        const ongkirAktif = isDikirim ? getOngkirFlat() : 0;
        if (barisOngkir) {
            barisOngkir.style.display = isDikirim ? '' : 'none';
        }
        if (teksOngkir) {
            teksOngkir.textContent = isDikirim
                ? (ongkirAktif > 0 ? formatRupiah(ongkirAktif) : 'Dikonfirmasi admin')
                : formatRupiah(0);
        }

        return ongkirAktif;
    }

    function sinkronTanggal() {
        if (!tglSewa || !tglKembali || !tglSewa.value) return;

        if (isCheckoutPage) {
            const minKembali = tambahHariIso(tglSewa.value, 1);
            if (minKembali) {
                tglKembali.min = minKembali;
                if (!tglKembali.value || parseUtcMs(tglKembali.value) <= parseUtcMs(tglSewa.value)) {
                    tglKembali.value = minKembali;
                }
            }
            tglKembali.setCustomValidity('');
        } else {
            tglKembali.min = tglSewa.value;
            if (tglKembali.value && tglKembali.value < tglSewa.value) {
                tglKembali.setCustomValidity('Tanggal kembali tidak boleh sebelum tanggal mulai sewa.');
            } else {
                tglKembali.setCustomValidity('');
            }
        }
    }

    // Terapkan pilihan durasi dari halaman Detail Produk bila ada
    const durasiDetail = sessionStorage.getItem('rp_durasi_pilihan');
    if (durasiDetail) {
        document.querySelectorAll('.rp-cart-durasi').forEach((sel) => {
            if ([...sel.options].some((o) => o.value === durasiDetail)) {
                sel.value = durasiDetail;
            }
        });
        sessionStorage.removeItem('rp_durasi_pilihan');
    }

    function hitungKeranjang() {
        let total = 0;
        document.querySelectorAll('.rp-cart-row').forEach((row) => {
            const tarif  = parseFloat(row.dataset.tarif || '0');
            const select = row.querySelector('.rp-cart-durasi');
            const hari   = parseInt(select ? select.value : '3', 10) || 3;
            const sub    = tarif * hari;
            total += sub;

            const elSub = row.querySelector('.rp-cart-row-sub');
            if (elSub) elSub.textContent = formatRupiah(sub);
        });

        if (teksTotalKeranjang) {
            teksTotalKeranjang.textContent = formatRupiah(total);
        }
    }

    function hitungCheckout() {
        sinkronTanggal();
        const ongkirAktif = sinkronPengambilan();

        const summaryItems = document.querySelectorAll('.rp-summary-item');
        if (!tglSewa || !tglKembali || !tglSewa.value || summaryItems.length === 0) {
            return;
        }

        const selisih = Math.round((parseUtcMs(tglKembali.value) - parseUtcMs(tglSewa.value)) / 86400000);
        const hari    = Math.max(1, Number.isFinite(selisih) ? selisih : 1);

        let totalBarang = 0;
        summaryItems.forEach((item) => {
            const harian = parseFloat(item.dataset.harian || '0');
            const sub    = harian * hari;
            totalBarang += sub;

            const elHari = item.querySelector('.rp-item-hari');
            const elSub  = item.querySelector('.rp-item-subtotal');
            if (elHari) elHari.textContent = hari;
            if (elSub) elSub.textContent = formatRupiah(sub);
        });

        if (teksTotalCheckout) {
            teksTotalCheckout.textContent = formatRupiah(totalBarang + ongkirAktif);
        }
    }

    window.bukaLangkahCheckout = function () {
        let maksHari = 0;
        document.querySelectorAll('.rp-cart-durasi').forEach((sel) => {
            const val = parseInt(sel.value || '0', 10);
            if (val > maksHari) maksHari = val;
        });
        if (maksHari < 1) maksHari = 3;

        if (tglSewa && tglKembali && tglSewa.value) {
            const hasilTgl = tambahHariIso(tglSewa.value, maksHari);
            if (hasilTgl) tglKembali.value = hasilTgl;
        }

        hitungCheckout();
        if (stepKeranjang) stepKeranjang.style.display = 'none';
        if (stepCheckout) stepCheckout.style.display = 'block';
        window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    window.kembaliKeKeranjang = function () {
        if (stepCheckout) stepCheckout.style.display = 'none';
        if (stepKeranjang) stepKeranjang.style.display = 'block';
        window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    document.querySelectorAll('.rp-cart-durasi').forEach((sel) => {
        sel.addEventListener('change', hitungKeranjang);
    });
    metodeAmbilInputs.forEach((el) => {
        el.addEventListener('change', hitungCheckout);
    });

    if (tglSewa) tglSewa.addEventListener('change', hitungCheckout);
    if (tglKembali) tglKembali.addEventListener('change', hitungCheckout);

    if (inputAlamat) {
        inputAlamat.addEventListener('input', () => inputAlamat.setCustomValidity(''));
    }
    if (inputTelp) {
        inputTelp.addEventListener('input', () => inputTelp.setCustomValidity(''));
    }

    if (formPengajuan) {
        formPengajuan.addEventListener('submit', (e) => {
            sinkronTanggal();
            if (getMetodePengambilan() !== 'Dikirim') return;

            if (inputAlamat && inputAlamat.value.trim().length < 10) {
                e.preventDefault();
                inputAlamat.setCustomValidity('Alamat pengiriman lengkap wajib diisi (minimal 10 karakter).');
                inputAlamat.reportValidity();
                return;
            }
            if (inputTelp && inputTelp.value.trim() !== '' && !/^[0-9+\-\s()]{8,25}$/.test(inputTelp.value.trim())) {
                e.preventDefault();
                inputTelp.setCustomValidity('Format nomor telepon penerima tidak valid.');
                inputTelp.reportValidity();
            }
        });
    }

    hitungKeranjang();
    hitungCheckout();
})();

 (function() {
        const summaryCard = document.querySelector('.rp-summary-card');
        if (!summaryCard) return;

        const ongkirFlat = Math.max(0, parseFloat(summaryCard.dataset.ongkirFlat || '0'));
        const wrapAlamat = document.getElementById('wrapAlamatKeranjang');
        const rowOngkir = document.getElementById('rowOngkirCheckout');
        const teksSub = document.getElementById('teksSubtotalCheckout');
        const teksOngkir = document.getElementById('teksOngkirCheckout');
        const teksTotal = document.getElementById('teksTotalCheckout');
        const tglSewa = document.getElementById('tgl_rencana_sewa');
        const tglKembali = document.getElementById('tgl_rencana_kembali');
        const alamatEl = document.getElementById('alamat_pengiriman');
        const radios = document.querySelectorAll('input[name="metode_pengambilan"]');

        function formatRupiah(nominal) {
            return 'Rp ' + Math.round(nominal).toLocaleString('id-ID');
        }

        function hitungHariSewa() {
            if (!tglSewa || !tglKembali || !tglSewa.value || !tglKembali.value) return 3;
            const start = new Date(tglSewa.value + 'T00:00:00');
            const end = new Date(tglKembali.value + 'T00:00:00');
            const diff = Math.round((end - start) / 86400000);
            return diff > 0 ? diff : 1;
        }

        function isDikirimDipilih() {
            const checked = document.querySelector('input[name="metode_pengambilan"]:checked');
            return checked ? checked.value === 'Dikirim' : false;
        }

        function sinkronkanPengirimanDanTotal() {
            const dikirim = isDikirimDipilih();
            const hari = hitungHariSewa();

            if (wrapAlamat) {
                wrapAlamat.style.display = dikirim ? 'block' : 'none';
                wrapAlamat.querySelectorAll('input, textarea').forEach(el => {
                    el.disabled = !dikirim;
                });
                if (alamatEl) {
                    alamatEl.required = dikirim;
                }
            }

            let subtotal = 0;
            document.querySelectorAll('.rp-summary-item[data-harian]').forEach(item => {
                const harian = parseFloat(item.dataset.harian || '0');
                const sub = harian * hari;
                subtotal += sub;
                const elHari = item.querySelector('.rp-item-hari');
                const elSub = item.querySelector('.rp-item-subtotal');
                if (elHari) elHari.textContent = String(hari);
                if (elSub) elSub.textContent = formatRupiah(sub);
            });

            const ongkir = dikirim ? ongkirFlat : 0;
            if (teksSub) teksSub.textContent = formatRupiah(subtotal);
            if (rowOngkir) rowOngkir.style.display = dikirim ? 'flex' : 'none';
            if (teksOngkir) teksOngkir.textContent = formatRupiah(ongkirFlat);
            if (teksTotal) teksTotal.textContent = formatRupiah(subtotal + ongkir);
        }

        radios.forEach(r => r.addEventListener('change', sinkronkanPengirimanDanTotal));
        if (tglSewa) tglSewa.addEventListener('change', () => setTimeout(sinkronkanPengirimanDanTotal, 0));
        if (tglKembali) tglKembali.addEventListener('change', () => setTimeout(sinkronkanPengirimanDanTotal, 0));
        document.querySelectorAll('.rp-cart-durasi').forEach(el => {
            el.addEventListener('change', () => setTimeout(sinkronkanPengirimanDanTotal, 0));
        });

        sinkronkanPengirimanDanTotal();
    })();