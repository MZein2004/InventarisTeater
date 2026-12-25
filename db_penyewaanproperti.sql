-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 24, 2026 at 01:47 PM
-- Server version: 8.0.30
-- PHP Version: 8.3.37

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_penyewaanproperti`
--

-- --------------------------------------------------------

--
-- Table structure for table `barang_inventaris`
--

CREATE TABLE `barang_inventaris` (
  `id_barang` varchar(8) NOT NULL,
  `id_kategori` varchar(8) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `deskripsi` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `jumlah_stok` int NOT NULL,
  `harga_sewa` decimal(12,2) NOT NULL,
  `kondisi` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `foto` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `barang_inventaris`
--

INSERT INTO `barang_inventaris` (`id_barang`, `id_kategori`, `deskripsi`, `jumlah_stok`, `harga_sewa`, `kondisi`, `foto`) VALUES
('BRG00001', 'KAT00003', 'Baju Pangeran', 7, 50000.00, 'Baik', ''),
('BRG00002', 'KAT00001', '[Ukuran: Tersedia ukuran S, M, L, dan XL (potongan reguler) | Warna: Hitam, Cokelat, & Emas | Bahan: Tenun Ikat, Aksesori Logam/Kuningan, & Bulu] Setelan lengkap Pakaian Adat Suku Tanimbar (Maluku Tenggara) dengan ciri khas motif tenun ikat tradisional yang kuat dan detail ornamen khas Maluku. Cocok untuk pementasan teater berlatar budaya Indonesia Timur, tari tradisional, maupun acara seremonial.\r\n\r\nKelengkapan dalam 1 set sewa:\r\n\r\nKain tenun ikat bawahan (cawat/sarung tenun)\r\n\r\nAtasan / rompi motif etnik (jika termasuk)\r\n\r\nHiasan kepala (sapei/mahkota bulu atau ikat kepala khas Tanimbar)\r\n\r\nAksesori pelengkap (kalung manik-manik/koin, gelang tangan, atau selempang tenun)\r\n\r\nCatatan: Mohon jaga aksesori agar tidak hilang dan hindari mencuci kostum secara mandiri sebelum dikembalikan.', 20, 65000.00, 'Baik', 'b34e2962e4262c00799bdada259a4a8c.png'),
('BRG00003', 'KAT00003', 'Setelan lengkap kostum bangsawan / perwira kavaleri klasik (gaya Hussar Eropa) berwarna biru tua dengan aksen lis dan tali kepang emas yang tegas. Dilengkapi dengan jubah bahu berlapis kain satin merah dan sepatu bot tinggi, sangat cocok untuk peran pangeran, komandan militer klasik, atau bangsawan dalam pementasan teater.\r\n\r\nKelengkapan dalam 1 set sewa:\r\n\r\nJaket/atasan militer kerah tinggi biru tua dengan detail tali kepang (frogging) emas\r\n\r\nCelana panjang senada berwarna biru tua dengan lis samping emas\r\n\r\nJubah bahu (pelisse/cape) biru tua dengan bagian dalam merah menyala\r\n\r\nSabuk tali kepang (sash) merah-emas berumbai\r\n\r\nTopi shako biru tua beraksen emas dengan pom-pom putih dan tali rumbai di samping\r\n\r\nSepasang sepatu bot tinggi hitam (Hessian boots) dengan hiasan lis dan rumbai emas\r\n\r\nCatatan: Harap jaga detail rumbai emas, pom-pom topi, dan kulit sepatu bot agar tidak tergores atau lepas. Hindari mencuci kostum secara mandiri sebelum dikembalikan.', 16, 90000.00, 'Baik', '4608123229f0068b4f17b56c6981933b.png'),
('BRG00004', 'KAT00003', 'Gaun panjang bergaya bangsawan klasik/dongeng berwarna biru muda keabu-abuan dengan motif sulur/brokat halus, dipadukan aksen renda putih di bagian depan serta potongan puff sleeve pendek. Cocok untuk pementasan teater drama kerajaan, musikal, maupun pemotretan bertema.\r\n\r\nKelengkapan dalam 1 set sewa:\r\n\r\n1 pcs gaun terusan biru muda bermotif dengan panel renda putih di bagian tengah\r\n\r\nAksen drapery/lipatan pinggul warna putih senada (menempel/terintegrasi sesuai unit)\r\n\r\nDetail trim/renda di garis leher persegi\r\n\r\nCatatan: Hindari mencuci kain brokat dan renda secara mandiri; jika memakai petticoat/crinoline terpisah (jika tidak termasuk paket), pastikan dicatat saat serah terima.', 3, 80000.00, 'Baik', 'fbcbf59805cf40e103661ac9d5d2d812.png');

-- --------------------------------------------------------

--
-- Table structure for table `denda`
--

CREATE TABLE `denda` (
  `id_denda` varchar(8) NOT NULL,
  `id_barang` varchar(8) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `alasan` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `jml_biaya` decimal(12,2) NOT NULL,
  `status_pembayaran` enum('Dibayar','Belum dibayar','Menunggu verifikasi') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `denda`
--

INSERT INTO `denda` (`id_denda`, `id_barang`, `alasan`, `jml_biaya`, `status_pembayaran`) VALUES
('DND00001', 'BRG00001', 'Kerusakan pada beberapa bagian kostum [SWA00001 | ala - USR00001]', 70000.00, 'Dibayar'),
('DND00002', 'BRG00001', 'terlambat dan ada kerusakan di beberapa bagian kostum [SWA00001 | ala - USR00001]', 20000.00, 'Dibayar'),
('DND00003', 'BRG00001', 'kerusakan pada jahitan dan ada sobek kecil. [SWA00002 | ala - USR00001]', 25000.00, 'Dibayar');

-- --------------------------------------------------------

--
-- Table structure for table `detail_penyewaan`
--

CREATE TABLE `detail_penyewaan` (
  `id_detail` varchar(8) NOT NULL,
  `id_penyewaan` varchar(8) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `id_barang` varchar(8) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `id_varian` varchar(8) DEFAULT NULL,
  `jml_disewa` int UNSIGNED NOT NULL,
  `subtotal` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `detail_penyewaan`
--

INSERT INTO `detail_penyewaan` (`id_detail`, `id_penyewaan`, `id_barang`, `id_varian`, `jml_disewa`, `subtotal`) VALUES
('DTL00001', 'SWA00001', 'BRG00001', NULL, 1, 150000.00),
('DTL00002', 'SWA00002', 'BRG00001', NULL, 1, 100000.00),
('DTL00003', 'SWA00003', 'BRG00001', 'VRN00002', 1, 350000.00),
('DTL00004', 'SWA00004', 'BRG00001', 'VRN00001', 2, 300000.00),
('DTL00005', 'SWA00005', 'BRG00001', 'VRN00002', 1, 150000.00);

-- --------------------------------------------------------

--
-- Table structure for table `kategori`
--

CREATE TABLE `kategori` (
  `id_kategori` varchar(8) NOT NULL,
  `nama_kategori` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `deskripsi` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `status` enum('Aktif','Diarsipkan') NOT NULL DEFAULT 'Aktif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `kategori`
--

INSERT INTO `kategori` (`id_kategori`, `nama_kategori`, `deskripsi`, `status`) VALUES
('KAT00001', 'Pakaian Tradisional', 'Pakaian tradisional', 'Aktif'),
('KAT00003', 'Kostum Bangsawan', 'Kostum', 'Aktif'),
('KAT00004', 'Pakaian Modern', 'Perlengkapan Modern', 'Aktif');

-- --------------------------------------------------------

--
-- Table structure for table `pengembalian`
--

CREATE TABLE `pengembalian` (
  `id_pengembalian` varchar(8) NOT NULL,
  `id_penyewaan` varchar(8) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `id_pengguna` varchar(8) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `tgl_pengembalian_aktual` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `catatan_kondisi` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `pengembalian`
--

INSERT INTO `pengembalian` (`id_pengembalian`, `id_penyewaan`, `id_pengguna`, `tgl_pengembalian_aktual`, `catatan_kondisi`) VALUES
('KMB00001', 'SWA00001', 'USR00001', '2026-12-17 19:21:16', '[Rusak Berat] Barang dikembalikan dalam kondisi rusak. (Petugas: ADM00001)'),
('KMB00002', 'SWA00002', 'USR00001', '2026-12-17 21:14:54', '[Rusak Ringan] Barang dikembalikan dalam kondisi sobek sedikit. (Petugas: ADM00001)'),
('KMB00003', 'SWA00003', 'USR00002', '2026-12-24 01:55:22', '[Baik] Barang dikembalikan dalam kondisi baik. (Petugas: ADM00001)'),
('KMB00004', 'SWA00004', 'USR00002', '2026-12-24 01:59:52', '[Baik] Barang dikembalikan dalam kondisi baik. (Petugas: ADM00001)');

-- --------------------------------------------------------

--
-- Table structure for table `pengguna`
--

CREATE TABLE `pengguna` (
  `id_pengguna` varchar(8) NOT NULL,
  `nama` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `email` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `no_telp` varchar(20) NOT NULL,
  `alamat` text,
  `no_id` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `role` enum('admin','penyewa') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `pengguna`
--

INSERT INTO `pengguna` (`id_pengguna`, `nama`, `email`, `password`, `no_telp`, `alamat`, `no_id`, `role`) VALUES
('ADM00001', 'Admin', 'admin123@mail.com', '$2y$10$K.nIK3FXHVKbEKXoI2cgc.jN6o7hnUDIjpYGzVj8d4oK8M0ncos4O', '0873788171738', NULL, '3051277883947', 'admin'),
('USR00001', 'ala', 'ala123@mail.com', '$2y$10$cNKz7ZYKD8JWV1lUba9Roukow3la/wbgvsSiieh3uIe5fhIhfHFjO', '0842141247214', NULL, '321898940894', 'penyewa'),
('USR00002', 'sadim', 'sadim123@mail.com', '$2y$10$/3PuuMZQatI3JRZt52/JYepf2m7jWf9LwVF4YoY9WFV9HBBIrp2o.', '082131232134', 'jalan Lintang Jaya', '3217878184189194', 'penyewa');

-- --------------------------------------------------------

--
-- Table structure for table `pengiriman`
--

CREATE TABLE `pengiriman` (
  `id_pengiriman` varchar(8) NOT NULL,
  `id_penyewaan` varchar(8) NOT NULL,
  `nama_penerima` varchar(100) DEFAULT NULL,
  `no_telp_penerima` varchar(25) DEFAULT NULL,
  `alamat_pengiriman` text NOT NULL,
  `kurir` varchar(50) DEFAULT NULL,
  `no_resi` varchar(100) DEFAULT NULL,
  `biaya_pengiriman` decimal(12,2) NOT NULL DEFAULT '0.00',
  `status_pengiriman` enum('Menunggu','Diproses','Dikirim','Diterima','Dibatalkan') NOT NULL DEFAULT 'Menunggu',
  `tgl_kirim` datetime DEFAULT NULL,
  `tgl_diterima` datetime DEFAULT NULL,
  `catatan_pengiriman` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `pengiriman`
--

INSERT INTO `pengiriman` (`id_pengiriman`, `id_penyewaan`, `nama_penerima`, `no_telp_penerima`, `alamat_pengiriman`, `kurir`, `no_resi`, `biaya_pengiriman`, `status_pengiriman`, `tgl_kirim`, `tgl_diterima`, `catatan_pengiriman`) VALUES
('KRM00001', 'SWA00003', 'sadim', '082131232134', 'jalan Lintang Jaya', 'jne', NULL, 0.00, 'Diterima', '2026-12-24 15:14:14', '2026-12-24 15:43:32', NULL),
('KRM00002', 'SWA00004', 'sadim', '082131232134', 'jalan Lintang Jaya', 'JNT', 'df1321sasd1241212ss', 10000.00, 'Diterima', '2026-12-24 15:59:19', '2026-12-24 15:59:34', NULL),
('KRM00003', 'SWA00005', 'sadim', '082131232134', 'jalan Lintang Jaya', 'LionO', '12rff12312sssada', 5000.00, 'Diterima', '2026-12-24 16:46:05', '2026-12-24 16:46:10', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `penyewaan`
--

CREATE TABLE `penyewaan` (
  `id_penyewaan` varchar(8) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `id_pengguna` varchar(8) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `tgl_pengajuan` date NOT NULL,
  `tgl_rencana_sewa` date NOT NULL,
  `tgl_rencana_kembali` date NOT NULL,
  `status_penyewaan` enum('Menunggu','Disetujui','Disewa','Selesai','Ditolak') NOT NULL DEFAULT 'Menunggu',
  `total_biaya` decimal(12,2) NOT NULL,
  `status_pembayaran` enum('Belum dibayar','Menunggu verifikasi','Lunas') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT 'Belum dibayar',
  `metode_pembayaran` varchar(50) NOT NULL,
  `metode_pengambilan` enum('Ambil Sendiri','Dikirim') NOT NULL DEFAULT 'Ambil Sendiri'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `penyewaan`
--

INSERT INTO `penyewaan` (`id_penyewaan`, `id_pengguna`, `tgl_pengajuan`, `tgl_rencana_sewa`, `tgl_rencana_kembali`, `status_penyewaan`, `total_biaya`, `status_pembayaran`, `metode_pembayaran`, `metode_pengambilan`) VALUES
('SWA00001', 'USR00001', '2026-12-17', '2026-12-17', '2026-12-20', 'Selesai', 150000.00, 'Lunas', 'Transfer Bank', 'Ambil Sendiri'),
('SWA00002', 'USR00001', '2026-12-18', '2026-12-18', '2026-12-20', 'Selesai', 100000.00, 'Lunas', 'QRIS', 'Ambil Sendiri'),
('SWA00003', 'USR00002', '2026-12-24', '2026-12-24', '2026-12-31', 'Selesai', 350000.00, 'Lunas', 'Transfer Bank', 'Dikirim'),
('SWA00004', 'USR00002', '2026-12-24', '2026-12-24', '2026-12-27', 'Selesai', 310000.00, 'Lunas', 'E-Wallet (OVO, DANA, GoPay)', 'Dikirim'),
('SWA00005', 'USR00002', '2026-12-24', '2026-12-24', '2026-12-27', 'Disewa', 155000.00, 'Lunas', 'E-Wallet (OVO, DANA, GoPay)', 'Dikirim');

-- --------------------------------------------------------

--
-- Table structure for table `unit_barang`
--

CREATE TABLE `unit_barang` (
  `id_unit` varchar(8) NOT NULL,
  `id_barang` varchar(8) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `id_kategori` varchar(8) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `nama_barang` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `deskripsi` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `jumlah_stok` int NOT NULL,
  `jumlah_tersedia` int NOT NULL,
  `jumlah_perbaikan` int NOT NULL DEFAULT '0',
  `harga_sewa` decimal(12,2) NOT NULL,
  `kondisi` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `foto` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `unit_barang`
--

INSERT INTO `unit_barang` (`id_unit`, `id_barang`, `id_kategori`, `nama_barang`, `deskripsi`, `jumlah_stok`, `jumlah_tersedia`, `jumlah_perbaikan`, `harga_sewa`, `kondisi`, `foto`) VALUES
('UNT00001', 'BRG00001', 'KAT00003', 'Baju Pangeran', 'Baju Pangeran', 7, 6, 0, 50000.00, 'Baik', ''),
('UNT00002', 'BRG00002', 'KAT00001', 'Pakaian Adat Suku Tanimbar', '[Ukuran: Tersedia ukuran S, M, L, dan XL (potongan reguler) | Warna: Hitam, Cokelat, & Emas | Bahan: Tenun Ikat, Aksesori Logam/Kuningan, & Bulu] Setelan lengkap Pakaian Adat Suku Tanimbar (Maluku Tenggara) dengan ciri khas motif tenun ikat tradisional yang kuat dan detail ornamen khas Maluku. Cocok untuk pementasan teater berlatar budaya Indonesia Timur, tari tradisional, maupun acara seremonial.\r\n\r\nKelengkapan dalam 1 set sewa:\r\n\r\nKain tenun ikat bawahan (cawat/sarung tenun)\r\n\r\nAtasan / rompi motif etnik (jika termasuk)\r\n\r\nHiasan kepala (sapei/mahkota bulu atau ikat kepala khas Tanimbar)\r\n\r\nAksesori pelengkap (kalung manik-manik/koin, gelang tangan, atau selempang tenun)\r\n\r\nCatatan: Mohon jaga aksesori agar tidak hilang dan hindari mencuci kostum secara mandiri sebelum dikembalikan.', 20, 20, 0, 65000.00, 'Baik', 'b34e2962e4262c00799bdada259a4a8c.png'),
('UNT00003', 'BRG00003', 'KAT00003', 'Seragam Perwira Militer Klasik Eropa', 'Setelan lengkap kostum bangsawan / perwira kavaleri klasik (gaya Hussar Eropa) berwarna biru tua dengan aksen lis dan tali kepang emas yang tegas. Dilengkapi dengan jubah bahu berlapis kain satin merah dan sepatu bot tinggi, sangat cocok untuk peran pangeran, komandan militer klasik, atau bangsawan dalam pementasan teater.\r\n\r\nKelengkapan dalam 1 set sewa:\r\n\r\nJaket/atasan militer kerah tinggi biru tua dengan detail tali kepang (frogging) emas\r\n\r\nCelana panjang senada berwarna biru tua dengan lis samping emas\r\n\r\nJubah bahu (pelisse/cape) biru tua dengan bagian dalam merah menyala\r\n\r\nSabuk tali kepang (sash) merah-emas berumbai\r\n\r\nTopi shako biru tua beraksen emas dengan pom-pom putih dan tali rumbai di samping\r\n\r\nSepasang sepatu bot tinggi hitam (Hessian boots) dengan hiasan lis dan rumbai emas\r\n\r\nCatatan: Harap jaga detail rumbai emas, pom-pom topi, dan kulit sepatu bot agar tidak tergores atau lepas. Hindari mencuci kostum secara mandiri sebelum dikembalikan.', 16, 16, 0, 90000.00, 'Baik', '4608123229f0068b4f17b56c6981933b.png'),
('UNT00004', 'BRG00004', 'KAT00003', 'Gaun Bangsawan Biru Muda (Gaya Victoria / Putri)', 'Gaun panjang bergaya bangsawan klasik/dongeng berwarna biru muda keabu-abuan dengan motif sulur/brokat halus, dipadukan aksen renda putih di bagian depan serta potongan puff sleeve pendek. Cocok untuk pementasan teater drama kerajaan, musikal, maupun pemotretan bertema.\r\n\r\nKelengkapan dalam 1 set sewa:\r\n\r\n1 pcs gaun terusan biru muda bermotif dengan panel renda putih di bagian tengah\r\n\r\nAksen drapery/lipatan pinggul warna putih senada (menempel/terintegrasi sesuai unit)\r\n\r\nDetail trim/renda di garis leher persegi\r\n\r\nCatatan: Hindari mencuci kain brokat dan renda secara mandiri; jika memakai petticoat/crinoline terpisah (jika tidak termasuk paket), pastikan dicatat saat serah terima.', 3, 3, 0, 80000.00, 'Baik', 'fbcbf59805cf40e103661ac9d5d2d812.png');

-- --------------------------------------------------------

--
-- Table structure for table `varian_barang`
--

CREATE TABLE `varian_barang` (
  `id_varian` varchar(8) NOT NULL,
  `id_barang` varchar(8) NOT NULL,
  `ukuran` varchar(20) NOT NULL,
  `jumlah_stok` int NOT NULL DEFAULT '0',
  `jumlah_tersedia` int NOT NULL DEFAULT '0',
  `jumlah_perbaikan` int NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `varian_barang`
--

INSERT INTO `varian_barang` (`id_varian`, `id_barang`, `ukuran`, `jumlah_stok`, `jumlah_tersedia`, `jumlah_perbaikan`) VALUES
('VRN00001', 'BRG00001', 'S', 2, 2, 0),
('VRN00002', 'BRG00001', 'M', 2, 1, 0),
('VRN00003', 'BRG00001', 'L', 1, 1, 0),
('VRN00004', 'BRG00001', 'XL', 2, 2, 0),
('VRN00005', 'BRG00002', 'S', 5, 5, 0),
('VRN00006', 'BRG00002', 'M', 5, 5, 0),
('VRN00007', 'BRG00002', 'L', 5, 5, 0),
('VRN00008', 'BRG00002', 'XL', 5, 5, 0),
('VRN00009', 'BRG00003', 'S', 4, 4, 0),
('VRN00010', 'BRG00003', 'M', 4, 4, 0),
('VRN00011', 'BRG00003', 'L', 4, 4, 0),
('VRN00012', 'BRG00003', 'XL', 4, 4, 0),
('VRN00013', 'BRG00004', 'S', 3, 3, 0);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `barang_inventaris`
--
ALTER TABLE `barang_inventaris`
  ADD PRIMARY KEY (`id_barang`),
  ADD KEY `idx_barang_kategori` (`id_kategori`);

--
-- Indexes for table `denda`
--
ALTER TABLE `denda`
  ADD PRIMARY KEY (`id_denda`),
  ADD KEY `id_barang` (`id_barang`);

--
-- Indexes for table `detail_penyewaan`
--
ALTER TABLE `detail_penyewaan`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `idx_detail_penyewaan` (`id_penyewaan`),
  ADD KEY `id_barang` (`id_barang`),
  ADD KEY `idx_detail_penyewaan_varian` (`id_varian`);

--
-- Indexes for table `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`id_kategori`);

--
-- Indexes for table `pengembalian`
--
ALTER TABLE `pengembalian`
  ADD PRIMARY KEY (`id_pengembalian`),
  ADD KEY `idx_pengembalian_penyewaan` (`id_penyewaan`),
  ADD KEY `id_pengguna` (`id_pengguna`);

--
-- Indexes for table `pengguna`
--
ALTER TABLE `pengguna`
  ADD PRIMARY KEY (`id_pengguna`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `no_id` (`no_id`);

--
-- Indexes for table `pengiriman`
--
ALTER TABLE `pengiriman`
  ADD PRIMARY KEY (`id_pengiriman`),
  ADD UNIQUE KEY `uk_pengiriman_penyewaan` (`id_penyewaan`);

--
-- Indexes for table `penyewaan`
--
ALTER TABLE `penyewaan`
  ADD PRIMARY KEY (`id_penyewaan`),
  ADD KEY `id_pengguna` (`id_pengguna`);

--
-- Indexes for table `unit_barang`
--
ALTER TABLE `unit_barang`
  ADD PRIMARY KEY (`id_unit`),
  ADD UNIQUE KEY `uniq_unit_barang` (`id_barang`),
  ADD KEY `id_kategori` (`id_kategori`);

--
-- Indexes for table `varian_barang`
--
ALTER TABLE `varian_barang`
  ADD PRIMARY KEY (`id_varian`),
  ADD UNIQUE KEY `uq_varian_barang_ukuran` (`id_barang`,`ukuran`),
  ADD KEY `idx_varian_barang_id_barang` (`id_barang`);

--
-- Constraints for dumped tables
--

--
-- Constraints for table `barang_inventaris`
--
ALTER TABLE `barang_inventaris`
  ADD CONSTRAINT `fk_barang_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`);

--
-- Constraints for table `denda`
--
ALTER TABLE `denda`
  ADD CONSTRAINT `denda_ibfk_1` FOREIGN KEY (`id_barang`) REFERENCES `barang_inventaris` (`id_barang`);

--
-- Constraints for table `detail_penyewaan`
--
ALTER TABLE `detail_penyewaan`
  ADD CONSTRAINT `detail_penyewaan_ibfk_1` FOREIGN KEY (`id_penyewaan`) REFERENCES `penyewaan` (`id_penyewaan`),
  ADD CONSTRAINT `detail_penyewaan_ibfk_2` FOREIGN KEY (`id_barang`) REFERENCES `barang_inventaris` (`id_barang`),
  ADD CONSTRAINT `fk_detail_penyewaan_varian` FOREIGN KEY (`id_varian`) REFERENCES `varian_barang` (`id_varian`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `pengembalian`
--
ALTER TABLE `pengembalian`
  ADD CONSTRAINT `pengembalian_ibfk_1` FOREIGN KEY (`id_penyewaan`) REFERENCES `penyewaan` (`id_penyewaan`),
  ADD CONSTRAINT `pengembalian_ibfk_2` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`);

--
-- Constraints for table `pengiriman`
--
ALTER TABLE `pengiriman`
  ADD CONSTRAINT `fk_pengiriman_penyewaan` FOREIGN KEY (`id_penyewaan`) REFERENCES `penyewaan` (`id_penyewaan`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `penyewaan`
--
ALTER TABLE `penyewaan`
  ADD CONSTRAINT `penyewaan_ibfk_1` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`);

--
-- Constraints for table `unit_barang`
--
ALTER TABLE `unit_barang`
  ADD CONSTRAINT `unit_barang_ibfk_1` FOREIGN KEY (`id_barang`) REFERENCES `barang_inventaris` (`id_barang`),
  ADD CONSTRAINT `unit_barang_ibfk_2` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`);

--
-- Constraints for table `varian_barang`
--
ALTER TABLE `varian_barang`
  ADD CONSTRAINT `fk_varian_barang_induk` FOREIGN KEY (`id_barang`) REFERENCES `barang_inventaris` (`id_barang`) ON DELETE RESTRICT ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
