document.addEventListener("DOMContentLoaded", () => {
    const formLogin = document.querySelector("#formLogin");
    if (formLogin) {
        formLogin.addEventListener("submit", (event) => {
            const email = document.querySelector("#email").value.trim();
            const password = document.querySelector("#password").value;
            if (!email.includes("@") || password.length === 0) {
                event.preventDefault();
                alert("Masukkan email dan password yang valid.");
            }
        });
    }

    const formPeminjaman = document.querySelector("#formPeminjaman");
    if (formPeminjaman) {
        formPeminjaman.addEventListener("submit", (event) => {
            const tglPinjam = document.querySelector("#tgl_rencana_pinjam").value;
            const tglKembali = document.querySelector("#tgl_rencana_kembali").value;
            if (tglPinjam && tglKembali && tglKembali < tglPinjam) {
                event.preventDefault();
                alert("Tanggal kembali tidak boleh lebih awal dari tanggal pinjam.");
            }
        });
    }
});

async function fetchBarangJson(keyword = "", kategori = "") {
    const basePath = window.location.pathname.split("/").slice(0, 2).join("/");
    const url = `${basePath}/api/barang.php?search=${encodeURIComponent(keyword)}&kategori=${encodeURIComponent(kategori)}`;
    const response = await fetch(url);
    if (!response.ok) {
        throw new Error(`HTTP ${response.status}`);
    }
    return await response.json();
}
document.addEventListener('DOMContentLoaded', () => {
    // 1. Menu Hamburger Mobile
    const tombolMenu = document.getElementById('rpTombolMenu');
    const menuUtama  = document.getElementById('rpMenuUtama');
    if (tombolMenu && menuUtama) {
        tombolMenu.addEventListener('click', () => {
            const terbuka = menuUtama.classList.toggle('buka');
            tombolMenu.setAttribute('aria-expanded', String(terbuka));
        });
    }

    // 2. Pencarian Instan Katalog (Live Filter)
    const inputCari = document.getElementById('rpCariKatalog');
    const items     = document.querySelectorAll('.rp-katalog-item');
    const boxKosong = document.getElementById('rpKatalogKosong');

    if (inputCari && items.length > 0) {
        inputCari.addEventListener('input', () => {
            const kataKunci = inputCari.value.toLowerCase().trim();
            let tampil = 0;

            items.forEach(card => {
                const nama = card.dataset.nama || '';
                const cocok = nama.includes(kataKunci);
                card.style.display = cocok ? '' : 'none';
                if (cocok) tampil++;
            });

            if (boxKosong) {
                boxKosong.style.display = tampil === 0 ? 'block' : 'none';
            }
        });
    }
});

// 3. Toggle Show/Hide Password (memperbaiki bug type="konfirmasi_password" dari ruang-peran)
function rpTogglePassword(inputId, btn) {
    const input = document.getElementById(inputId);
    if (!input) return;

    if (input.type === 'password') {
        input.type = 'text';
        if (btn) btn.textContent = '🙈';
    } else {
        input.type = 'password';
        if (btn) btn.textContent = '👁';
    }
}