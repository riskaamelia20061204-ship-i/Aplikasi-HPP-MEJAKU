-- ============================================================
-- Database Schema: HPP MEJAKU (Harga Pokok Produksi Meja)
-- Engine: MySQL 5.7+ / 8.0+ / MariaDB 10.3+
-- Charset: utf8mb4
-- ============================================================

CREATE DATABASE IF NOT EXISTS `hpp_mejaku`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `hpp_mejaku`;

-- Tabel Pengguna
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_lengkap` VARCHAR(120) NOT NULL,
  `username` VARCHAR(60) NOT NULL,
  `email` VARCHAR(120) DEFAULT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'user') NOT NULL DEFAULT 'user',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel Data Produk
CREATE TABLE IF NOT EXISTS `produk` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_produk` VARCHAR(150) NOT NULL,
  `jenis_ukuran` VARCHAR(120) NOT NULL,
  `jumlah_diproduksi` INT UNSIGNED NOT NULL DEFAULT 1,
  `tanggal_produksi` DATE NOT NULL,
  `keterangan` VARCHAR(255) DEFAULT NULL,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_produk_tanggal` (`tanggal_produksi`),
  KEY `idx_produk_user` (`user_id`),
  CONSTRAINT `fk_produk_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel Data Bahan Baku
CREATE TABLE IF NOT EXISTS `bahan_baku` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `produk_id` INT UNSIGNED NOT NULL,
  `nama_bahan` VARCHAR(120) NOT NULL,
  `satuan` VARCHAR(40) NOT NULL,
  `harga_beli` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `jumlah_digunakan` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_biaya` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_bb_produk` (`produk_id`),
  CONSTRAINT `fk_bb_produk` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel Data Bahan Pendukung
CREATE TABLE IF NOT EXISTS `bahan_pendukung` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `produk_id` INT UNSIGNED NOT NULL,
  `nama_bahan` VARCHAR(120) NOT NULL,
  `satuan` VARCHAR(40) NOT NULL,
  `harga_beli` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `jumlah_digunakan` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_biaya` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_bp_produk` (`produk_id`),
  CONSTRAINT `fk_bp_produk` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel Data Tenaga Kerja (BTKL / Non-BTKL)
CREATE TABLE IF NOT EXISTS `tenaga_kerja` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `produk_id` INT UNSIGNED NOT NULL,
  `jenis_tenaga_kerja` ENUM('BTKL', 'Non-BTKL') NOT NULL DEFAULT 'BTKL',
  `jumlah_pekerja` INT UNSIGNED NOT NULL DEFAULT 0,
  `upah` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `total_biaya` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `keterangan` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tk_produk` (`produk_id`),
  CONSTRAINT `fk_tk_produk` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel Biaya Overhead Pabrik (BOP)
CREATE TABLE IF NOT EXISTS `bop` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `produk_id` INT UNSIGNED NOT NULL,
  `biaya_listrik` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `biaya_mesin_potong` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `biaya_mesin_ketam` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `biaya_peralatan_lain` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `biaya_penyusutan_mesin` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `total_bop` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `keterangan` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_bop_produk` (`produk_id`),
  CONSTRAINT `fk_bop_produk` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel Data Penjualan
CREATE TABLE IF NOT EXISTS `penjualan` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `produk_id` INT UNSIGNED NOT NULL,
  `jumlah_terjual` INT UNSIGNED NOT NULL DEFAULT 1,
  `harga_jual` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `total_pendapatan` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `tanggal_penjualan` DATE NOT NULL,
  `keterangan` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_jual_produk` (`produk_id`),
  KEY `idx_jual_tanggal` (`tanggal_penjualan`),
  CONSTRAINT `fk_jual_produk` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
