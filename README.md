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

2. Jalankan Apache dan MySQL, lalu buat database kosong pada server MySQL/MariaDB.
3. Import file `db_penyewaanproperti.sql` dari repositori ke database tersebut melalui phpMyAdmin atau klien MySQL. Dump ini berisi struktur tabel dan data contoh aplikasi. Tinjau dan ganti atau hapus data contoh sebelum deployment publik.
4. Atur environment variable koneksi database sesuai konfigurasi server (lihat bagian berikut).
5. Buka `http://localhost/InventarisTeater/` di browser.

> **Catatan kompatibilitas:** dump SQL menggunakan collation MySQL 8. Pada MariaDB atau MySQL versi lama, collation tersebut mungkin perlu disesuaikan sebelum import.

### Konfigurasi koneksi database

Aplikasi membaca konfigurasi dari environment variable PHP/Apache. Atur nilainya sesuai lingkungan lokal atau hosting Anda; README dan repositori tidak menyimpan kredensial koneksi yang sebenarnya.

| Variabel | Keterangan |
| --- | --- |
| `APP_ENV` | Gunakan mode production pada server live. |
| `DB_HOST` | Host server database. |
| `DB_NAME` | Nama database yang sudah dibuat dan diimpor dari dump SQL. |
| `DB_USER` | Username database yang diberikan oleh penyedia hosting/server. |
| `DB_PASSWORD` | Password database yang diberikan oleh penyedia hosting/server. |

Pada lingkungan production, `DB_USER` dan `DB_PASSWORD` wajib diisi. Jangan unggah kredensial database ke repository; atur melalui konfigurasi environment di server/hosting.

## Catatan

README ini menjelaskan konfigurasi dan fitur berdasarkan kode yang tersedia. Untuk kontribusi, sertakan langkah reproduksi dan perubahan yang dilakukan pada deskripsi pull request.
