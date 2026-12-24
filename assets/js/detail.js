function gantiFotoUtama(btn, src) {
        const mainImg = document.getElementById('rpMainProductImg');
        if (mainImg) {
            mainImg.src = src;
            mainImg.style.display = 'block';
        }
        document.querySelectorAll('.rp-thumb-btn').forEach(el => el.classList.remove('active'));
        btn.classList.add('active');
    }

    function ubahQty(delta) {
        const input = document.getElementById('inputQtyDetail');
        if (!input) return;
        const min = parseInt(input.min || '1', 10);
        const max = parseInt(input.max || '1', 10);
        const val = parseInt(input.value || '1', 10) + delta;
        input.value = Math.min(max, Math.max(min, val));
    }

   function pilihVarianDetail(radio) {
        if (!radio) return;
        const stok   = Math.max(1, parseInt(radio.dataset.stok || '1', 10));
        const ukuran = radio.dataset.ukuran || '';
        const input  = document.getElementById('inputQtyDetail');
        if (input) {
            input.max = stok;
            const current = parseInt(input.value || '1', 10);
            if (current > stok) input.value = stok;
            if (current < 1) input.value = 1;
        }
        const badge = document.getElementById('rpStockBadge');
        if (badge) {
            badge.textContent = '\u25CF Tersedia (' + stok + ' unit untuk ukuran ' + ukuran + ')';
        }
    }

    function bukaTab(btn, panelId) {
        document.querySelectorAll('.rp-tab-btn').forEach(el => el.classList.remove('active'));
        document.querySelectorAll('.rp-tab-panel').forEach(el => el.classList.remove('active'));
        btn.classList.add('active');
        const panel = document.getElementById(panelId);
        if (panel) panel.classList.add('active');
    }

    // Simpan pilihan durasi ke sessionStorage agar otomatis terisi di halaman Checkout
    (function() {
        const selectDurasi = document.getElementById('pilihanDurasi');
        const formSewa = document.getElementById('formDetailSewa');
        if (selectDurasi && formSewa) {
            formSewa.addEventListener('submit', function() {
                sessionStorage.setItem('rp_durasi_pilihan', selectDurasi.value);
            });
        }
        const radioAktif = document.querySelector('input[name="id_varian"]:checked');
        if (radioAktif) {
            pilihVarianDetail(radioAktif);
        }
})();
    // Delegasi event — pengganti onclick/onchange inline di detail.php
document.addEventListener('click', (event) => {
    const gantiBtn = event.target.closest('[data-rp-ganti-foto]');
    if (gantiBtn) {
        gantiFotoUtama(gantiBtn, gantiBtn.dataset.rpGantiFoto);
        return;
    }
    const qtyBtn = event.target.closest('[data-rp-ubah-qty]');
    if (qtyBtn) {
        ubahQty(parseInt(qtyBtn.dataset.rpUbahQty, 10));
        return;
    }
    const tabBtn = event.target.closest('[data-rp-tab]');
    if (tabBtn) {
        bukaTab(tabBtn, tabBtn.dataset.rpTab);
    }
});

document.addEventListener('change', (event) => {
    if (event.target.matches('input[data-rp-pilih-varian]')) {
        pilihVarianDetail(event.target);
    }
});