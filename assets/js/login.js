
(function () {
    const alertDanger = document.querySelector('.alert-danger');
    const btnSubmit   = document.querySelector('#formLogin button[type="submit"]');
    if (!alertDanger) return;

    const match = alertDanger.textContent.match(/dalam\s+(\d+)\s+detik/i);
    if (!match) return;

    let sisa = parseInt(match[1], 10);
    if (btnSubmit) btnSubmit.disabled = true;

    const timer = setInterval(() => {
        sisa--;
        if (sisa > 0) {
            alertDanger.textContent = `Terlalu banyak percobaan login gagal. Silakan coba lagi dalam ${sisa} detik.`;
        } else {
            clearInterval(timer);
            alertDanger.className = 'alert alert-info';
            alertDanger.textContent = 'Waktu tunggu selesai. Silakan coba login kembali.';
            if (btnSubmit) btnSubmit.disabled = false;
        }
    }, 1000);
})();