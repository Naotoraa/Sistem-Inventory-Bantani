-- Memperbaiki skema dump inventory lama tanpa menghapus tabel atau baris yang ada.
CREATE DATABASE IF NOT EXISTS `inventory`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE `inventory`;

-- Menambahkan tabel akun yang dipakai oleh login utama aplikasi.
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `nama` VARCHAR(150) NOT NULL DEFAULT '',
  `email` VARCHAR(254) NOT NULL DEFAULT '',
  `telp` VARCHAR(40) NOT NULL DEFAULT '',
  `foto` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Menambahkan tabel utilitas yang dipakai modul biaya dan dashboard.
CREATE TABLE IF NOT EXISTS `utilitas` (
  `id_utilitas` VARCHAR(30) NOT NULL,
  `pembayaran` VARCHAR(150) NOT NULL,
  `tanggal` DATE NOT NULL,
  `biaya` BIGINT NOT NULL DEFAULT 0,
  `keterangan` TEXT DEFAULT NULL,
  PRIMARY KEY (`id_utilitas`),
  KEY `idx_utilitas_tanggal` (`tanggal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Menjadikan ID numerik sebagai kunci utama sesuai kueri ubah/hapus cicilan.
ALTER TABLE `cicilan`
  DROP PRIMARY KEY,
  ADD COLUMN `id_cicilan` INT UNSIGNED NOT NULL AUTO_INCREMENT FIRST,
  ADD PRIMARY KEY (`id_cicilan`),
  ADD UNIQUE KEY `uq_cicilan_no_cicilan` (`no_cicilan`);

-- Kolom nama dan satuan transaksi diambil melalui JOIN ke tabel barang.
-- Nilai NULL mengizinkan INSERT lama yang tidak mengirim kedua kolom tersebut.
ALTER TABLE `barang_keluar`
  MODIFY COLUMN `nama_barang` VARCHAR(100) NULL,
  MODIFY COLUMN `satuan` VARCHAR(20) NULL;

ALTER TABLE `barang_migrasi`
  MODIFY COLUMN `nama_barang` VARCHAR(100) NULL,
  MODIFY COLUMN `satuan` VARCHAR(20) NULL;

ALTER TABLE `barang_eror`
  MODIFY COLUMN `nama_barang` VARCHAR(100) NULL,
  MODIFY COLUMN `satuan` VARCHAR(20) NULL;
