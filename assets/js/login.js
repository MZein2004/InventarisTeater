(function () {
    const alertError = document.querySelector('.rp-alert.rp-alert-error');
    const btnSubmit  = document.querySelector('.rp-auth-box form button[type="submit"]');
    if (!alertError) return;

    const match = alertError.textContent.match(/dalam\s+(\d+)\s+detik/i);
    if (!match) return;

    let sisa = parseInt(match[1], 10);
    if (btnSubmit) btnSubmit.disabled = true;

    const timer = setInterval(() => {
        sisa--;
        if (sisa > 0) {
            alertError.textContent = `Terlalu banyak percobaan login gagal. Silakan coba lagi dalam ${sisa} detik.`;
        } else {
            clearInterval(timer);
            alertError.className = 'rp-alert rp-alert-success';
            alertError.textContent = 'Waktu tunggu selesai. Silakan coba login kembali.';
            if (btnSubmit) btnSubmit.disabled = false;
        }
    }, 1000);
})();