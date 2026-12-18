# Sistem Informasi Manajemen Inventaris dan Penyewaan Kostum/Properti Teater

  Sistem Ini merupakan sebuah Aplikasi berbasis web Sistem Informasi Manajemen Inventaris dan Penyewaan Kostum/Properti Teater untuk mengelola pendataan aset, stok, transaksi sewa dan kembali, serta laporan secara terintegrasi dan efisien.
## Tujuan Proyek
- **Digitalisasi Pendataan Aset:** Menggantikan pencatatan manual sehingga data kostum dan properti teater lebih rapi, aman, dan mudah dicari.
- **Akurasi Ketersediaan Stok:** Memantau kondisi barang (tersedia, disewa, rusak, atau dalam perawatan) secara *real-time* untuk mencegah bentrok jadwal sewa.
- **Efisiensi Proses Penyewaan:** Mempercepat alur pemesanan, pencatatan transaksi, pengembalian barang, hingga perhitungan biaya dan denda keterlambatan.
- **Transparansi Pelaporan:** Menyediakan rekap data inventaris dan transaksi penyewaan guna memudahkan evaluasi serta pengambilan keputusan oleh pengelola teater.

## Fitur Utama
- **Manajemen Inventaris Kostum & Properti:** Tambah, ubah, hapus, dan cari data barang lengkap dengan kategori, jumlah stok, harga sewa, kondisi, dan foto.
- **Pengelolaan Data Penyewa:** Menyimpan informasi identitas dan riwayat transaksi penyewa atau peminjam.
- **Transaksi Penyewaan & Pengembalian:** Mencatat tanggal sewa, batas pengembalian, status pembayaran, serta verifikasi kondisi barang saat dikembalikan.
- **Pemantauan Status & Perhitungan Denda:** Memperbarui status ketersediaan stok secara otomatis dan menghitung denda jika terjadi keterlambatan atau kerusakan barang.
- **Autentikasi & Keamanan Pengguna:** Pembatasan hak akses berbasis login untuk menjaga keamanan data sistem.
- **Laporan & Rekapitulasi:** Menampilkan ringkasan stok aset, riwayat penyewaan, serta laporan transaksi berdasarkan periode tertentu.

## Menu Program
- **Dashboard:** Ringkasan informasi utama seperti total kostum/properti, barang yang sedang disewa, transaksi terbaru, dan status ketersediaan.
- **Data Inventaris / Barang:** Pengelolaan daftar kostum dan properti teater (kategori, stok, harga, dan kondisi barang).
- **Data Penyewa / Pelanggan:** Pengelolaan data pihak yang meminjam atau menyewa inventaris.
- **Transaksi Penyewaan:** Form pembuatan transaksi baru, daftar penyewaan aktif, dan rincian biaya.
- **Pengembalian:** Proses pencatatan barang kembali, pengecekan kondisi, dan perhitungan denda (jika ada).
- **Laporan:** Rekap data inventaris dan transaksi penyewaan yang dapat difilter berdasarkan periode.
- **Manajemen Pengguna / Pengaturan:** Pengelolaan akun pengelola sistem dan konfigurasi aplikasi.
- **Logout:** Keluar dari sesi aplikasi dengan aman.
  
## Struktur Folder
- `App/` — Logika utama aplikasi
- `api/` — Endpoint API sistem
- `assets/` — File aset statis (CSS, JS, gambar)
- `views/` — Tampilan antarmuka (UI)
- `index.php` — Titik masuk utama aplikasi
- `.htaccess` — Konfigurasi routing dan keamanan server Apache

## Cara Menjalankan di Lokal
1. Clone repositori ini ke folder web server (misalnya `htdocs` pada XAMPP atau `www` pada Laragon):
   ```bash
   git clone [https://github.com/MZein2004/InventarisTeater.git](https://github.com/MZein2004/InventarisTeater.git)
