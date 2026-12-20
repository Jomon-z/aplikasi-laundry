-- Database Laundry
CREATE DATABASE IF NOT EXISTS `db_laudry`;
USE `db_laudry`;

-- 1. Tabel Users (Karyawan & Owner)
CREATE TABLE IF NOT EXISTS `users` (
  `id_user` INT AUTO_INCREMENT PRIMARY KEY,
  `nama` VARCHAR(100) NOT NULL,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('owner', 'karyawan') NOT NULL DEFAULT 'karyawan',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Akun default:
-- username: owner / password: owner123 (role: owner)
-- username: karyawan / password: karyawan123 (role: karyawan)
INSERT INTO `users` (`id_user`, `nama`, `username`, `password`, `role`) VALUES
(1, 'Pemilik Laundry', 'owner', '$2y$10$Ik2m5uKrlKUiqxLyHaUqberI96Iae.GOpcI5EtqAVZX0YmcQrE6fy', 'owner'),
(2, 'Staf Karyawan', 'karyawan', '$2y$10$Oa55J2USUEQnWyQbwWWCP.jDI1rOnvkQYMJhbg3HzuCb8tJ5SbmJ6', 'karyawan')
ON DUPLICATE KEY UPDATE `username` = VALUES(`username`);

-- 1b. Tabel Sesi Login Pengguna
CREATE TABLE IF NOT EXISTS `user_sessions` (
  `id_sesi` VARCHAR(128) NOT NULL,
  `id_user` INT NOT NULL,
  `login_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `last_activity` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ip_address` VARCHAR(45) NULL,
  `user_agent` VARCHAR(255) NULL,
  PRIMARY KEY (`id_sesi`),
  KEY `idx_sesi_user` (`id_user`),
  KEY `idx_sesi_activity` (`last_activity`),
  CONSTRAINT `fk_sesi_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Tabel Pelanggan
CREATE TABLE IF NOT EXISTS `pelanggan` (
  `id_pelanggan` VARCHAR(25) PRIMARY KEY,
  `nama_pelanggan` VARCHAR(100) NOT NULL,
  `no_hp` VARCHAR(20) NOT NULL,
  `alamat` TEXT NULL,
  `status_member` ENUM('Member', 'Non-Member') NOT NULL DEFAULT 'Non-Member',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Tabel Layanan
CREATE TABLE IF NOT EXISTS `layanan` (
  `id_layanan` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_layanan` VARCHAR(100) NOT NULL,
  `harga_per_kg` DECIMAL(12,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Data Layanan Standar Awal
INSERT INTO `layanan` (`id_layanan`, `nama_layanan`, `harga_per_kg`) VALUES
(1, 'Cuci Komplit', 7000.00),
(2, 'Cuci Kering', 5000.00),
(3, 'Setrika Saja', 4000.00)
ON DUPLICATE KEY UPDATE `nama_layanan` = VALUES(`nama_layanan`);

-- 4. Tabel Transaksi
CREATE TABLE IF NOT EXISTS `transaksi` (
  `id_transaksi` VARCHAR(30) PRIMARY KEY,
  `id_pelanggan` VARCHAR(25) NOT NULL,
  `id_layanan` INT NOT NULL,
  `id_user` INT NULL,
  `tanggal_masuk` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `berat_kg` DECIMAL(8,2) NOT NULL DEFAULT 0.00,
  `subtotal` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `diskon` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_harga` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `status_cucian` ENUM('Baru', 'Proses', 'Selesai', 'Diambil') NOT NULL DEFAULT 'Baru',
  `status_bayar` ENUM('Lunas', 'Belum Lunas') NOT NULL DEFAULT 'Belum Lunas',
  `catatan` TEXT NULL,
  CONSTRAINT `fk_transaksi_pelanggan` FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_transaksi_layanan` FOREIGN KEY (`id_layanan`) REFERENCES `layanan` (`id_layanan`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_transaksi_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
