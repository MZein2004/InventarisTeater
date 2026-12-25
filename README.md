# Sistem Informasi Inventaris dan Penyewaan Teater

Aplikasi web untuk mengelola inventaris kostum dan properti teater, serta proses penyewaan, pembayaran, pengiriman, pengembalian, dan denda.

## Fitur

- Katalog barang dan detail inventaris, termasuk pengelolaan barang serta kategori.
- Keranjang dan checkout penyewaan.
- Pengelolaan transaksi penyewaan, verifikasi pembayaran, dan status pengiriman.
- Pencatatan pengembalian barang dan pengelolaan denda.
- Autentikasi, pendaftaran, reset kata sandi, profil, dan pengelolaan pengguna.
- Dashboard dan laporan penyewaan.

## Teknologi

- PHP 8 atau lebih baru
- MySQL atau MariaDB melalui PDO MySQL
- Apache dengan `mod_rewrite` untuk aturan routing `.htaccess`
- HTML, CSS, dan JavaScript untuk antarmuka

## Struktur Proyek

```text
App/          Logika aplikasi: konfigurasi, controller, middleware, layanan, dan entitas
api/          Endpoint API
assets/       CSS, JavaScript, gambar, dan unggahan
storage/      Log aplikasi
views/        Template halaman
index.php     Front controller dan pemetaan halaman/aksi
.htaccess     Aturan routing dan akses Apache
```

## Menjalankan Secara Lokal

### Prasyarat

- PHP 8+ dengan ekstensi `pdo_mysql`
- Apache dengan `mod_rewrite` aktif
- MySQL atau MariaDB

### Langkah

1. Clone repositori ke document root Apache, misalnya `htdocs` di XAMPP atau `www` jika menggunakan Laragon:

   ```bash
   git clone https://github.com/MZein2004/InventarisTeater.git
   ```

2. Jalankan Apache dan MySQL, lalu buat database kosong pada server MySQL/MariaDB lokal.
3. Import file `db_penyewaanproperti.sql` dari repositori ke database tersebut melalui phpMyAdmin atau klien MySQL. Dump ini berisi struktur tabel dan data contoh aplikasi. Tinjau dan ganti atau hapus data contoh sebelum deployment publik.
4. Atur environment variable koneksi database untuk lingkungan lokal (lihat bagian berikut).
5. Buka `http://localhost/InventarisTeater/` di browser.

> **Catatan kompatibilitas:** dump SQL menggunakan collation MySQL 8. Pada MariaDB atau MySQL versi lama, collation tersebut mungkin perlu disesuaikan sebelum import.

### Konfigurasi koneksi database lokal

Aplikasi membaca konfigurasi dari environment variable PHP/Apache. Atur nilainya sesuai instalasi MySQL lokal Anda. README dan repository tidak mencantumkan nilai kredensial yang sebenarnya.

| Variabel | Keterangan untuk penggunaan lokal |
| --- | --- |
| `APP_ENV` | Mode aplikasi; gunakan mode development saat menjalankan secara lokal. |
| `DB_HOST` | Host tempat server MySQL lokal berjalan. |
| `DB_NAME` | Nama database lokal yang sudah dibuat dan diimpor dari dump SQL. |
| `DB_USER` | Username akun MySQL lokal Anda. |
| `DB_PASSWORD` | Password untuk akun MySQL lokal tersebut. |

Jika nantinya aplikasi dipasang di server production, gunakan konfigurasi database dan kredensial yang dibuat khusus untuk server tersebut. Jangan unggah kredensial ke repository; atur melalui environment variable pada lingkungan tempat aplikasi berjalan. Pada mode production, `DB_USER` dan `DB_PASSWORD` wajib diisi.

## Catatan

README ini menjelaskan konfigurasi dan fitur berdasarkan kode yang tersedia. Untuk kontribusi, sertakan langkah reproduksi dan perubahan yang dilakukan pada deskripsi pull request.
