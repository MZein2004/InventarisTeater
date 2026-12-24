 async function salinTujuanBayar() {
        const teks = (document.getElementById('noTujuanBayar')?.textContent || '').replace(/\s+/g, '');
        if (!teks) return;

        try {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(teks);
            } else {
                const area = document.createElement('textarea');
                area.value = teks;
                area.setAttribute('readonly', '');
                area.style.position = 'fixed';
                area.style.opacity = '0';
                document.body.appendChild(area);
                area.select();
                document.execCommand('copy');
                document.body.removeChild(area);
            }
            alert('Nomor tujuan pembayaran berhasil disalin: ' + teks);
        } catch (err) {
            alert('Gagal menyalin otomatis. Silakan salin manual: ' + teks);
        }
}
    // Delegasi event — pengganti onclick inline di pembayaran.php
document.addEventListener('click', (event) => {
    if (event.target.closest('[data-rp-salin-tujuan]')) {
        salinTujuanBayar();
    }
});