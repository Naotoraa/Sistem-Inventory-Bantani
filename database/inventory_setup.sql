-- Membuat database persediaan Bantani untuk instalasi baru.
CREATE DATABASE IF NOT EXISTS `inventory`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `inventory`;

-- Menyimpan akun untuk formulir login utama yang memakai password_verify.
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `nama` VARCHAR(150) NOT NULL DEFAULT '',
  `email` VARCHAR(254) NOT NULL DEFAULT '',
  `telp` VARCHAR(40) NOT NULL DEFAULT '',
  `foto` VARCHAR(255) DEFAULT NULL,
  `role` VARCHAR(32) NOT NULL DEFAULT 'admin',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Mengatur hak akses modul untuk role yang dapat dikelola administrator.
CREATE TABLE IF NOT EXISTS `role_permissions` (
  `role` VARCHAR(32) NOT NULL,
  `module` VARCHAR(64) NOT NULL,
  `can_view` TINYINT(1) NOT NULL DEFAULT 0,
  `can_create` TINYINT(1) NOT NULL DEFAULT 0,
  `can_update` TINYINT(1) NOT NULL DEFAULT 0,
  `can_delete` TINYINT(1) NOT NULL DEFAULT 0,
  `can_restore` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`role`, `module`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `role_permissions`
  (`role`, `module`, `can_view`, `can_create`, `can_update`, `can_delete`, `can_restore`)
VALUES
  ('warehouse_staff', 'dashboard', 1, 0, 0, 0, 0),
  ('warehouse_staff', 'inventory', 1, 1, 1, 0, 0),
  ('warehouse_staff', 'expenses', 1, 1, 1, 0, 0),
  ('warehouse_staff', 'settings', 0, 0, 0, 0, 0),
  ('warehouse_staff', 'trash', 0, 0, 0, 0, 0);

-- Mempertahankan tabel endpoint autentikasi lama tanpa membuat akun/kata sandi bawaan.
CREATE TABLE IF NOT EXISTS `login` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_login_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Menyimpan data barang yang dipakai oleh stok, transaksi, pemindai, dan barcode.
CREATE TABLE IF NOT EXISTS `barang` (
  `id_barang` VARCHAR(50) NOT NULL,
  `nama_barang` VARCHAR(150) NOT NULL,
  `kategori` VARCHAR(100) NOT NULL,
  `satuan` VARCHAR(50) NOT NULL,
  `foto` VARCHAR(255) DEFAULT NULL,
  `deleted_at` DATETIME(6) DEFAULT NULL,
  `deleted_by` VARCHAR(50) DEFAULT NULL,
  PRIMARY KEY (`id_barang`),
  KEY `idx_barang_nama` (`nama_barang`),
  KEY `idx_barang_kategori` (`kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Mencatat penerimaan barang untuk perhitungan stok dan riwayat dashboard.
CREATE TABLE IF NOT EXISTS `barang_masuk` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_barang` VARCHAR(50) NOT NULL,
  `kategori` VARCHAR(100) NOT NULL DEFAULT '',
  `nama_barang` VARCHAR(150) NOT NULL DEFAULT '',
  `satuan` VARCHAR(50) NOT NULL DEFAULT '',
  `qty` INT NOT NULL,
  `tanggal_masuk` DATE NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` VARCHAR(50) DEFAULT NULL,
  `deleted_at` DATETIME(6) DEFAULT NULL,
  `deleted_by` VARCHAR(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_barang_masuk_barang_tanggal` (`id_barang`, `tanggal_masuk`),
  CONSTRAINT `fk_barang_masuk_barang`
    FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Mencatat pengeluaran barang dari stok.
CREATE TABLE IF NOT EXISTS `barang_keluar` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_barang` VARCHAR(50) NOT NULL,
  `kategori` VARCHAR(100) NOT NULL DEFAULT '',
  `nama_barang` VARCHAR(150) NOT NULL DEFAULT '',
  `satuan` VARCHAR(50) NOT NULL DEFAULT '',
  `qty` INT NOT NULL,
  `tanggal_keluar` DATE NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` VARCHAR(50) DEFAULT NULL,
  `deleted_at` DATETIME(6) DEFAULT NULL,
  `deleted_by` VARCHAR(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_barang_keluar_barang_tanggal` (`id_barang`, `tanggal_keluar`),
  CONSTRAINT `fk_barang_keluar_barang`
    FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Mencatat perpindahan barang yang ditambahkan ke perhitungan stok saat ini.
CREATE TABLE IF NOT EXISTS `barang_migrasi` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_barang` VARCHAR(50) NOT NULL,
  `kategori` VARCHAR(100) NOT NULL DEFAULT '',
  `nama_barang` VARCHAR(150) NOT NULL DEFAULT '',
  `satuan` VARCHAR(50) NOT NULL DEFAULT '',
  `qty` INT NOT NULL,
  `tanggal` DATE NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` VARCHAR(50) DEFAULT NULL,
  `keterangan` TEXT DEFAULT NULL,
  `deleted_at` DATETIME(6) DEFAULT NULL,
  `deleted_by` VARCHAR(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_barang_migrasi_barang_tanggal` (`id_barang`, `tanggal`),
  CONSTRAINT `fk_barang_migrasi_barang`
    FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Mencatat barang rusak/error yang dikurangkan dari stok.
CREATE TABLE IF NOT EXISTS `barang_eror` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_barang` VARCHAR(50) NOT NULL,
  `kategori` VARCHAR(100) NOT NULL DEFAULT '',
  `nama_barang` VARCHAR(150) NOT NULL DEFAULT '',
  `satuan` VARCHAR(50) NOT NULL DEFAULT '',
  `qty` INT NOT NULL,
  `tanggal` DATE NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` VARCHAR(50) DEFAULT NULL,
  `keterangan` TEXT DEFAULT NULL,
  `deleted_at` DATETIME(6) DEFAULT NULL,
  `deleted_by` VARCHAR(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_barang_eror_barang_tanggal` (`id_barang`, `tanggal`),
  CONSTRAINT `fk_barang_eror_barang`
    FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Menyimpan biaya operasional dengan SKU yang dibuat oleh formulir.
CREATE TABLE IF NOT EXISTS `operasional` (
  `sku` VARCHAR(30) NOT NULL,
  `tanggal` DATE NOT NULL,
  `nama` VARCHAR(150) NOT NULL,
  `qty` INT NOT NULL DEFAULT 0,
  `satuan` VARCHAR(50) NOT NULL DEFAULT '',
  `tempat` VARCHAR(10) DEFAULT NULL,
  `harga` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `jumlah` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `keterangan` TEXT DEFAULT NULL,
  `deleted_at` DATETIME(6) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` VARCHAR(50) DEFAULT NULL,
  `deleted_by` VARCHAR(50) DEFAULT NULL,
  PRIMARY KEY (`sku`),
  KEY `idx_operasional_tanggal` (`tanggal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Menyimpan catatan layanan/perbaikan dan biaya yang ditampilkan pada dashboard.
CREATE TABLE IF NOT EXISTS `service` (
  `id_service` VARCHAR(30) NOT NULL,
  `tanggal_service` DATE NOT NULL,
  `nama_barang` VARCHAR(150) DEFAULT NULL,
  `keterangan` TEXT DEFAULT NULL,
  `tempat` VARCHAR(10) DEFAULT NULL,
  `biaya_service` DECIMAL(15,2) DEFAULT NULL,
  `deleted_at` DATETIME(6) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` VARCHAR(50) DEFAULT NULL,
  `deleted_by` VARCHAR(50) DEFAULT NULL,
  PRIMARY KEY (`id_service`),
  KEY `idx_service_tanggal` (`tanggal_service`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Menyimpan nomor cicilan dan ID numerik yang dipakai operasi ubah/hapus.
CREATE TABLE IF NOT EXISTS `cicilan` (
  `id_cicilan` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `no_cicilan` VARCHAR(20) NOT NULL,
  `nama_barang` VARCHAR(150) NOT NULL,
  `tanggal_cicilan` DATE NOT NULL,
  `pokok_cicilan` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `bunga_cicilan` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `total_cicilan` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `keterangan` TEXT DEFAULT NULL,
  `deleted_at` DATETIME(6) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` VARCHAR(50) DEFAULT NULL,
  `deleted_by` VARCHAR(50) DEFAULT NULL,
  PRIMARY KEY (`id_cicilan`),
  UNIQUE KEY `uq_cicilan_no_cicilan` (`no_cicilan`),
  KEY `idx_cicilan_tanggal` (`tanggal_cicilan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Menyimpan biaya utilitas yang dihitung dan ditampilkan pada dashboard.
CREATE TABLE IF NOT EXISTS `utilitas` (
  `id_utilitas` VARCHAR(30) NOT NULL,
  `pembayaran` VARCHAR(150) NOT NULL,
  `tanggal` DATE NOT NULL,
  `biaya` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `keterangan` TEXT DEFAULT NULL,
  `deleted_at` DATETIME(6) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` VARCHAR(50) DEFAULT NULL,
  `deleted_by` VARCHAR(50) DEFAULT NULL,
  PRIMARY KEY (`id_utilitas`),
  KEY `idx_utilitas_tanggal` (`tanggal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Menyediakan struktur snapshot bulanan yang ada pada dump lama.
CREATE TABLE IF NOT EXISTS `stok_bulanan` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_barang` VARCHAR(50) DEFAULT NULL,
  `bulan` TINYINT UNSIGNED DEFAULT NULL,
  `tahun` SMALLINT UNSIGNED DEFAULT NULL,
  `stok_awal` INT DEFAULT NULL,
  `barang_masuk` INT DEFAULT NULL,
  `barang_keluar` INT DEFAULT NULL,
  `barang_migrasi` INT DEFAULT NULL,
  `barang_eror` INT DEFAULT NULL,
  `stok_akhir` INT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_stok_bulanan_barang_periode` (`id_barang`, `tahun`, `bulan`),
  CONSTRAINT `fk_stok_bulanan_barang`
    FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Menyimpan token reset kata sandi untuk fitur lupa kata sandi melalui email.
CREATE TABLE IF NOT EXISTS `password_resets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `email` VARCHAR(254) NOT NULL,
  `token_hash` CHAR(64) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_password_resets_token_hash` (`token_hash`),
  KEY `idx_password_resets_user_id` (`user_id`),
  KEY `idx_password_resets_expires` (`expires_at`),
  CONSTRAINT `fk_password_resets_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Pembersihan Trash otomatis: baris yang sudah lebih dari 30 hari berada di
-- Trash dihapus permanen sekali sehari. Tabel anak dibereskan lebih dulu agar
-- riwayat barang tidak tertinggal tanpa induknya. Perlu event_scheduler aktif
-- (bawaan MySQL 8 sudah ON).
-- ---------------------------------------------------------------------------
DROP EVENT IF EXISTS `bersihkan_trash_30_hari`;
DELIMITER $$
CREATE EVENT `bersihkan_trash_30_hari`
ON SCHEDULE EVERY 1 DAY
STARTS (CURRENT_DATE + INTERVAL 1 DAY + INTERVAL 2 HOUR)
ON COMPLETION PRESERVE
COMMENT 'Hapus permanen isi Trash yang lebih tua dari 30 hari'
DO BEGIN
  DELETE FROM `barang_masuk`   WHERE deleted_at IS NOT NULL AND deleted_at < NOW() - INTERVAL 30 DAY;
  DELETE FROM `barang_keluar`  WHERE deleted_at IS NOT NULL AND deleted_at < NOW() - INTERVAL 30 DAY;
  DELETE FROM `barang_migrasi` WHERE deleted_at IS NOT NULL AND deleted_at < NOW() - INTERVAL 30 DAY;
  DELETE FROM `barang_eror`    WHERE deleted_at IS NOT NULL AND deleted_at < NOW() - INTERVAL 30 DAY;
  DELETE FROM `barang`         WHERE deleted_at IS NOT NULL AND deleted_at < NOW() - INTERVAL 30 DAY;
  DELETE FROM `operasional`    WHERE deleted_at IS NOT NULL AND deleted_at < NOW() - INTERVAL 30 DAY;
  DELETE FROM `service`        WHERE deleted_at IS NOT NULL AND deleted_at < NOW() - INTERVAL 30 DAY;
  DELETE FROM `cicilan`        WHERE deleted_at IS NOT NULL AND deleted_at < NOW() - INTERVAL 30 DAY;
  DELETE FROM `utilitas`       WHERE deleted_at IS NOT NULL AND deleted_at < NOW() - INTERVAL 30 DAY;
END$$
DELIMITER ;
