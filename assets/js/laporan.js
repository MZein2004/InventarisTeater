  function unduhLaporanCSV() {
        const {
            periode,
            periodeYm,
            penyewaanBaru,
            pengembalianSelesai,
            dendaTertagih,
            tingkatKetersediaan
        } = window.laporanCsvData;
        const lines = [
            ['"LAPORAN OPERASIONAL RUANG PERAN"'],
            ['"Periode"', '"' + periode + '"'],
            [],
            ['"RINGKASAN KINERJA"', '"NILAI"'],
            ['"Penyewaan baru"', '"' + penyewaanBaru + '"'],
            ['"Pengembalian selesai"', '"' + pengembalianSelesai + '"'],
            ['"Denda tertagih"', '"' + dendaTertagih + '"'],
            ['"Tingkat ketersediaan"', '"' + tingkatKetersediaan + '"'],
            [],
            ['"REKAP PER KATEGORI"']
        ];

        const rows = document.querySelectorAll('#tabelLaporanKategori tr');
        rows.forEach(row => {
            const cols = Array.from(row.querySelectorAll('th, td')).map(col =>
                '"' + col.innerText.trim().replace(/\s+/g, ' ').replace(/"/g, '""') + '"'
            );
            if (cols.length) lines.push(cols);
        });

        const csvContent = lines.map(r => r.join(',')).join('\n');
        const blob = new Blob([csvContent], {
            type: 'text/csv;charset=utf-8;'
        });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = 'laporan-ruang-peran-' + periodeYm + '.csv';
        link.click();
}
    // Delegasi event — pengganti onclick/onchange inline di laporan/index.php
document.addEventListener('click', (event) => {
    if (event.target.closest('[data-rp-unduh-laporan]')) {
        unduhLaporanCSV();
    }
});

document.addEventListener('change', (event) => {
    if (event.target.matches('[data-rp-auto-submit]')) {
        const form = event.target.closest('form');
        if (form) form.submit();
    }
});