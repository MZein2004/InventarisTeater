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
    })();