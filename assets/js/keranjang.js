(function () {
        const mulai = document.getElementById('tgl_rencana_sewa');
        const kembali = document.getElementById('tgl_rencana_kembali');
        if (!mulai || !kembali) return;

        function sinkronTanggal() {
            if (mulai.value) {
                kembali.min = mulai.value;
            }
            if (mulai.value && kembali.value && kembali.value < mulai.value) {
                kembali.setCustomValidity('Tanggal kembali tidak boleh sebelum tanggal mulai sewa.');
            } else {
                kembali.setCustomValidity('');
            }
        }

        mulai.addEventListener('change', sinkronTanggal);
        kembali.addEventListener('change', sinkronTanggal);
        sinkronTanggal();
})();
    
(function () {
    const stepKeranjang = document.getElementById('stepKeranjang');
    const stepCheckout = document.getElementById('stepCheckout');
    const teksTotalKeranjang = document.getElementById('teksTotalKeranjang');
    const teksTotalCheckout = document.getElementById('teksTotalCheckout');
    const tglSewa = document.getElementById('tgl_rencana_sewa');
    const tglKembali = document.getElementById('tgl_rencana_kembali');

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

    // Terapkan pilihan durasi dari halaman Detail Produk bila ada
    const durasiDetail = sessionStorage.getItem('rp_durasi_pilihan');
    if (durasiDetail) {
        document.querySelectorAll('.rp-cart-durasi').forEach(sel => {
            if ([...sel.options].some(o => o.value === durasiDetail)) {
                sel.value = durasiDetail;
            }
        });
        sessionStorage.removeItem('rp_durasi_pilihan');
    }

    function hitungKeranjang() {
        let total = 0;
        document.querySelectorAll('.rp-cart-row').forEach(row => {
            const tarif = parseFloat(row.dataset.tarif || '0');
            const select = row.querySelector('.rp-cart-durasi');
            const hari = parseInt(select ? select.value : '3', 10) || 3;
            const sub = tarif * hari;
            total += sub;

            const elSub = row.querySelector('.rp-cart-row-sub');
            if (elSub) elSub.textContent = 'Rp ' + sub.toLocaleString('id-ID');
        });

        if (teksTotalKeranjang) {
            teksTotalKeranjang.textContent = 'Rp ' + total.toLocaleString('id-ID');
        }
    }

    function hitungCheckout() {
        if (!tglSewa || !tglKembali || !tglSewa.value) return;

        const minKembali = tambahHariIso(tglSewa.value, 1);
        if (minKembali) {
            tglKembali.min = minKembali;
            if (!tglKembali.value || parseUtcMs(tglKembali.value) <= parseUtcMs(tglSewa.value)) {
                tglKembali.value = minKembali;
            }
        }

        const selisih = Math.round((parseUtcMs(tglKembali.value) - parseUtcMs(tglSewa.value)) / 86400000);
        const hari = Math.max(1, Number.isFinite(selisih) ? selisih : 1);

        let total = 0;
        document.querySelectorAll('.rp-summary-item').forEach(item => {
            const harian = parseFloat(item.dataset.harian || '0');
            const sub = harian * hari;
            total += sub;

            const elHari = item.querySelector('.rp-item-hari');
            const elSub = item.querySelector('.rp-item-subtotal');
            if (elHari) elHari.textContent = hari;
            if (elSub) elSub.textContent = 'Rp ' + sub.toLocaleString('id-ID');
        });

        if (teksTotalCheckout) {
            teksTotalCheckout.textContent = 'Rp ' + total.toLocaleString('id-ID');
        }
    }

    window.bukaLangkahCheckout = function () {
        let maksHari = 0;
        document.querySelectorAll('.rp-cart-durasi').forEach(sel => {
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

    document.querySelectorAll('.rp-cart-durasi').forEach(sel => {
        sel.addEventListener('change', hitungKeranjang);
    });

    if (tglSewa) tglSewa.addEventListener('change', hitungCheckout);
    if (tglKembali) tglKembali.addEventListener('change', hitungCheckout);

    hitungKeranjang();
    hitungCheckout();
})();