    (function() {
        const stepKeranjang = document.getElementById('stepKeranjang');
        const stepCheckout = document.getElementById('stepCheckout');
        const teksTotalKeranjang = document.getElementById('teksTotalKeranjang');
        const teksTotalCheckout = document.getElementById('teksTotalCheckout');
        const tglPinjam = document.getElementById('tgl_rencana_pinjam');
        const tglKembali = document.getElementById('tgl_rencana_kembali');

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
            if (!tglPinjam || !tglKembali || !tglPinjam.value || !tglKembali.value) return;
            const selisih = Math.round((new Date(tglKembali.value) - new Date(tglPinjam.value)) / 86400000);
            const hari = Math.max(1, isNaN(selisih) ? 1 : selisih);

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

        window.bukaLangkahCheckout = function() {
            // Sinkronkan tanggal kembali berdasarkan durasi terbesar yang dipilih di keranjang
            let maksHari = 3;
            document.querySelectorAll('.rp-cart-durasi').forEach(sel => {
                const val = parseInt(sel.value || '3', 10);
                if (val > maksHari) maksHari = val;
            });

            if (tglPinjam && tglKembali && tglPinjam.value) {
                const mulai = new Date(tglPinjam.value);
                mulai.setDate(mulai.getDate() + maksHari);
                tglKembali.value = mulai.toISOString().split('T')[0];
            }

            hitungCheckout();
            if (stepKeranjang) stepKeranjang.style.display = 'none';
            if (stepCheckout) stepCheckout.style.display = 'block';
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        };

        window.kembaliKeKeranjang = function() {
            if (stepCheckout) stepCheckout.style.display = 'none';
            if (stepKeranjang) stepKeranjang.style.display = 'block';
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        };

        document.querySelectorAll('.rp-cart-durasi').forEach(sel => {
            sel.addEventListener('change', hitungKeranjang);
        });

        if (tglPinjam) tglPinjam.addEventListener('change', hitungCheckout);
        if (tglKembali) tglKembali.addEventListener('change', hitungCheckout);

        hitungKeranjang();
        hitungCheckout();
    })();