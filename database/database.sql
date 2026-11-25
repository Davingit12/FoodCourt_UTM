-- ============================================================
-- SISTEM INFORMASI TERPADU PENGELOLAAN FOOD COURT
-- UNIVERSITAS TRUNODJOYO MADURA (UTM)
-- Database DDL & Seed Data (MySQL 8.0 / MariaDB)
-- Sesuai Bab 3.4 Perancangan Database Proposal Capstone Project
-- ============================================================

CREATE DATABASE IF NOT EXISTS `foodcourt_utm` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `foodcourt_utm`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `laporan`;
DROP TABLE IF EXISTS `pembayaran_sewa`;
DROP TABLE IF EXISTS `tagihan_sewa`;
DROP TABLE IF EXISTS `struk`;
DROP TABLE IF EXISTS `detail_transaksi`;
DROP TABLE IF EXISTS `transaksi`;
DROP TABLE IF EXISTS `konsumen`;
DROP TABLE IF EXISTS `produk`;
DROP TABLE IF EXISTS `kategori`;
DROP TABLE IF EXISTS `tenant`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Tabel USERS
CREATE TABLE `users` (
  `id_user` INT AUTO_INCREMENT PRIMARY KEY,
  `nama` VARCHAR(100) NOT NULL,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'tenant') NOT NULL,
  `status` ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
  `email` VARCHAR(100) NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Tabel TENANT
CREATE TABLE `tenant` (
  `id_tenant` INT AUTO_INCREMENT PRIMARY KEY,
  `id_user` INT NOT NULL,
  `nama_tenant` VARCHAR(100) NOT NULL,
  `nama_pemilik` VARCHAR(100) NOT NULL,
  `no_hp` VARCHAR(20) NOT NULL,
  `lokasi_stand` VARCHAR(50) NOT NULL,
  `status` ENUM('Aktif', 'Menunggu', 'Nonaktif') DEFAULT 'Aktif',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_tenant_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Tabel KATEGORI
CREATE TABLE `kategori` (
  `id_kategori` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_kategori` VARCHAR(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Tabel PRODUK
CREATE TABLE `produk` (
  `id_produk` INT AUTO_INCREMENT PRIMARY KEY,
  `id_tenant` INT NOT NULL,
  `id_kategori` INT NOT NULL,
  `nama_produk` VARCHAR(100) NOT NULL,
  `harga` DECIMAL(12, 2) NOT NULL,
  `stok` INT DEFAULT 100,
  `foto` VARCHAR(255) NULL,
  `status_menu` ENUM('Tersedia', 'Habis') DEFAULT 'Tersedia',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_produk_tenant` FOREIGN KEY (`id_tenant`) REFERENCES `tenant` (`id_tenant`) ON DELETE CASCADE,
  CONSTRAINT `fk_produk_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Tabel KONSUMEN
CREATE TABLE `konsumen` (
  `id_konsumen` INT AUTO_INCREMENT PRIMARY KEY,
  `nama` VARCHAR(100) DEFAULT 'Umum',
  `no_hp` VARCHAR(20) NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Tabel TRANSAKSI
CREATE TABLE `transaksi` (
  `id_transaksi` INT AUTO_INCREMENT PRIMARY KEY,
  `id_tenant` INT NOT NULL,
  `id_konsumen` INT NULL,
  `no_order` VARCHAR(50) NOT NULL UNIQUE,
  `tanggal` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `total_bayar` DECIMAL(12, 2) NOT NULL,
  `metode_bayar` ENUM('Cash', 'QRIS') NOT NULL,
  `status_bayar` ENUM('Selesai', 'Pending', 'Batal') DEFAULT 'Selesai',
  `nominal_tunai` DECIMAL(12, 2) DEFAULT 0,
  `kembalian` DECIMAL(12, 2) DEFAULT 0,
  `ref_qris` VARCHAR(100) NULL,
  `catatan` TEXT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_trx_tenant` FOREIGN KEY (`id_tenant`) REFERENCES `tenant` (`id_tenant`) ON DELETE CASCADE,
  CONSTRAINT `fk_trx_konsumen` FOREIGN KEY (`id_konsumen`) REFERENCES `konsumen` (`id_konsumen`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. Tabel DETAIL_TRANSAKSI
CREATE TABLE `detail_transaksi` (
  `id_detail` INT AUTO_INCREMENT PRIMARY KEY,
  `id_transaksi` INT NOT NULL,
  `id_produk` INT NOT NULL,
  `jumlah` INT NOT NULL,
  `harga_satuan` DECIMAL(12, 2) NOT NULL,
  `subtotal` DECIMAL(12, 2) NOT NULL,
  CONSTRAINT `fk_detail_transaksi` FOREIGN KEY (`id_transaksi`) REFERENCES `transaksi` (`id_transaksi`) ON DELETE CASCADE,
  CONSTRAINT `fk_detail_produk` FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id_produk`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. Tabel STRUK
CREATE TABLE `struk` (
  `id_struk` INT AUTO_INCREMENT PRIMARY KEY,
  `id_transaksi` INT NOT NULL,
  `no_struk` VARCHAR(50) NOT NULL UNIQUE,
  `tgl_cetak` DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_struk_transaksi` FOREIGN KEY (`id_transaksi`) REFERENCES `transaksi` (`id_transaksi`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 9. Tabel TAGIHAN_SEWA
CREATE TABLE `tagihan_sewa` (
  `id_tagihan` INT AUTO_INCREMENT PRIMARY KEY,
  `id_tenant` INT NOT NULL,
  `id_admin` INT NULL,
  `periode` VARCHAR(50) NOT NULL,
  `jumlah_tagihan` DECIMAL(12, 2) NOT NULL,
  `jatuh_tempo` DATE NOT NULL,
  `status` ENUM('Belum Dibayar', 'Menunggu Verifikasi', 'Lunas', 'Ditolak') DEFAULT 'Belum Dibayar',
  `keterangan` TEXT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_tagihan_tenant` FOREIGN KEY (`id_tenant`) REFERENCES `tenant` (`id_tenant`) ON DELETE CASCADE,
  CONSTRAINT `fk_tagihan_admin` FOREIGN KEY (`id_admin`) REFERENCES `users` (`id_user`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 10. Tabel PEMBAYARAN_SEWA
CREATE TABLE `pembayaran_sewa` (
  `id_pembayaran` INT AUTO_INCREMENT PRIMARY KEY,
  `id_tagihan` INT NOT NULL,
  `id_verifikator` INT NULL,
  `tgl_bayar` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `jumlah_bayar` DECIMAL(12, 2) NOT NULL,
  `metode_bayar` VARCHAR(50) DEFAULT 'Transfer',
  `bukti_bayar` VARCHAR(255) NULL,
  `status_verifikasi` ENUM('Menunggu Verifikasi', 'Disetujui', 'Ditolak') DEFAULT 'Menunggu Verifikasi',
  `tgl_verifikasi` DATETIME NULL,
  `catatan` TEXT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_bayar_tagihan` FOREIGN KEY (`id_tagihan`) REFERENCES `tagihan_sewa` (`id_tagihan`) ON DELETE CASCADE,
  CONSTRAINT `fk_bayar_verifikator` FOREIGN KEY (`id_verifikator`) REFERENCES `users` (`id_user`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 11. Tabel LAPORAN
CREATE TABLE `laporan` (
  `id_laporan` INT AUTO_INCREMENT PRIMARY KEY,
  `id_user` INT NOT NULL,
  `id_tenant` INT NULL,
  `jenis_laporan` VARCHAR(50) NOT NULL,
  `periode_awal` DATE NOT NULL,
  `periode_akhir` DATE NOT NULL,
  `tgl_cetak` DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_laporan_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE,
  CONSTRAINT `fk_laporan_tenant` FOREIGN KEY (`id_tenant`) REFERENCES `tenant` (`id_tenant`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- DATA AWAL BERSIH (HANYA ADMIN & KATEGORI PRODUK)
-- Password default: admin / admin123
-- ============================================================

INSERT INTO `users` (`id_user`, `nama`, `username`, `password`, `role`, `status`, `email`) VALUES
(1, 'Admin Food Court UTM', 'admin', '$2y$10$dQzuJHMqfzE8s5w8Mi9TluoOcfZDff7h2uLN50x.fT/tZ5Rzg5MLi', 'admin', 'aktif', 'admin@utm.ac.id');

INSERT INTO `kategori` (`id_kategori`, `nama_kategori`) VALUES
(1, 'Makanan'),
(2, 'Minuman'),
(3, 'Camilan');
