-- Create database if not exists
CREATE DATABASE IF NOT EXISTS `money_counter` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `money_counter`;

-- Create table for transactions
CREATE TABLE IF NOT EXISTS `transaksi_uang` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `no_transaksi` VARCHAR(20) NOT NULL UNIQUE,
  `nama_pengguna` VARCHAR(100) NOT NULL,
  `tanggal` DATE NOT NULL,
  `total_kertas` BIGINT NOT NULL DEFAULT 0,
  `total_koin` BIGINT NOT NULL DEFAULT 0,
  `total_item` INT NOT NULL DEFAULT 0,
  `grand_total` BIGINT NOT NULL DEFAULT 0,
  `detail` TEXT NOT NULL, -- JSON formatted details: {"100000": 10, "50000": 5, ...}
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_tanggal (`tanggal`),
  INDEX idx_no_transaksi (`no_transaksi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
