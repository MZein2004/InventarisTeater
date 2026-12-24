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

2. Jalankan Apache dan MySQL, lalu buat database bernama `db_penyewaanproperti`.
3. Siapkan skema tabel aplikasi pada database tersebut.
4. Buka `http://localhost/InventarisTeater/` di browser.

> **Catatan database:** aplikasi saat ini tidak menyertakan dump SQL atau berkas migrasi di repositori. Database beserta skemanya perlu disiapkan terpisah sebelum aplikasi dapat digunakan.

### Konfigurasi koneksi database

Koneksi dibaca dari environment variable. Nilai bawaan untuk lingkungan lokal adalah:

| Variabel | Nilai bawaan |
| --- | --- |
| `APP_ENV` | `sesuaikan dengan lokal anda` |
| `DB_HOST` | `host_anda` |
| `DB_NAME` | `nama_db` |
| `DB_USER` | `username_anda` |
| `DB_PASSWORD` | `password_anda` |

Jika kredensial lokal berbeda, atur `DB_HOST`, `DB_NAME`, `DB_USER`, dan `DB_PASSWORD` pada environment proses PHP/Apache. Untuk `APP_ENV=production`, aplikasi mewajibkan `DB_USER` dan `DB_PASSWORD` diisi.

## Catatan

README ini menjelaskan konfigurasi dan fitur berdasarkan kode yang tersedia. Untuk kontribusi, sertakan langkah reproduksi dan perubahan yang dilakukan pada deskripsi pull request.
