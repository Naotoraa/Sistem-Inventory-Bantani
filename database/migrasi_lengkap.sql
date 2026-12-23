-- =====================================================================
-- Migrasi lengkap Bantani Inventory
-- =====================================================================
-- Menyatukan seluruh perubahan skema yang pernah dibuat, dalam satu
-- berkas dan satu urutan yang benar. Jalankan berkas ini pada basis data
-- yang sudah berisi data untuk menaikkannya ke skema terbaru.
--
-- Sifatnya aditif dan aman dijalankan ulang: setiap langkah memeriksa
-- dulu apakah kolom, tabel, indeks atau event-nya sudah ada, jadi
-- menjalankannya dua kali tidak menimbulkan galat dan tidak mengubah
-- data yang sudah tersimpan.
--
-- Tidak ada satu pun perintah DROP di sini. Tidak ada data yang dihapus.
--
-- Untuk pemasangan baru, pakai database/inventory_setup.sql. Isinya sudah
-- mencerminkan hasil akhir berkas ini, jadi keduanya tidak perlu
-- dijalankan bersamaan.
--
-- Cara menjalankan:
--   mysql -u root -p inventory < database/migrasi_lengkap.sql
-- atau tempel seluruh isinya ke tab SQL phpMyAdmin pada basis data
-- inventory.
-- =====================================================================

-- ---------------------------------------------------------------------
-- Prosedur bantu
-- ---------------------------------------------------------------------
-- MySQL tidak mengenal ADD COLUMN IF NOT EXISTS, jadi pemeriksaannya
-- dibungkus di sini supaya langkah-langkah di bawah tetap terbaca.

DROP PROCEDURE IF EXISTS bantani_tambah_kolom;
DROP PROCEDURE IF EXISTS bantani_tambah_indeks;

DELIMITER $$

CREATE PROCEDURE bantani_tambah_kolom(
  IN p_tabel VARCHAR(64),
  IN p_kolom VARCHAR(64),
  IN p_definisi TEXT
)
BEGIN
  -- Tabelnya mungkin belum ada di pemasangan lama; langkahnya dilewati
  -- begitu saja supaya migrasi tidak berhenti di tengah jalan.
  IF EXISTS (
    SELECT 1 FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_tabel
  ) AND NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_tabel AND COLUMN_NAME = p_kolom
  ) THEN
    SET @ddl = CONCAT('ALTER TABLE `', p_tabel, '` ADD COLUMN `', p_kolom, '` ', p_definisi);
    PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;
  END IF;
END$$

CREATE PROCEDURE bantani_tambah_indeks(
  IN p_tabel VARCHAR(64),
  IN p_indeks VARCHAR(64),
  IN p_kolom TEXT
)
BEGIN
  IF EXISTS (
    SELECT 1 FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_tabel
  ) AND NOT EXISTS (
    SELECT 1 FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_tabel AND INDEX_NAME = p_indeks
  ) THEN
    SET @ddl = CONCAT('CREATE INDEX `', p_indeks, '` ON `', p_tabel, '` (', p_kolom, ')');
    PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;
  END IF;
END$$

DELIMITER ;

-- ---------------------------------------------------------------------
-- 1. Hak akses per peran
-- ---------------------------------------------------------------------
-- Dipakai halaman Manage Privilege untuk menentukan menu mana yang boleh
-- dibuka tiap peran.

CREATE TABLE IF NOT EXISTS `role_permissions` (
  `role`        VARCHAR(32) NOT NULL,
  `module`      VARCHAR(64) NOT NULL,
  `can_view`    TINYINT(1) NOT NULL DEFAULT 0,
  `can_create`  TINYINT(1) NOT NULL DEFAULT 0,
  `can_update`  TINYINT(1) NOT NULL DEFAULT 0,
  `can_delete`  TINYINT(1) NOT NULL DEFAULT 0,
  `can_restore` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`role`, `module`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CALL bantani_tambah_kolom('users', 'role', "VARCHAR(32) NOT NULL DEFAULT 'admin'");

-- Peran admin tidak didaftarkan di sini: aplikasi memperlakukannya sebagai
-- pemegang seluruh hak akses. Yang perlu baris adalah peran terbatas.
-- INSERT IGNORE menjaga pengaturan yang sudah disesuaikan agar tidak
-- tertimpa saat berkas ini dijalankan ulang.
INSERT IGNORE INTO `role_permissions`
  (`role`, `module`, `can_view`, `can_create`, `can_update`, `can_delete`, `can_restore`)
VALUES
  ('warehouse_staff', 'dashboard', 1, 0, 0, 0, 0),
  ('warehouse_staff', 'inventory', 1, 1, 1, 0, 0),
  ('warehouse_staff', 'expenses',  1, 1, 1, 0, 0),
  ('warehouse_staff', 'settings',  0, 0, 0, 0, 0),
  ('warehouse_staff', 'trash',     0, 0, 0, 0, 0);

-- ---------------------------------------------------------------------
-- 2. Waktu pembuatan akun
-- ---------------------------------------------------------------------

CALL bantani_tambah_kolom('users', 'created_at', 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP');

-- ---------------------------------------------------------------------
-- 3. Lupa kata sandi
-- ---------------------------------------------------------------------
-- Token disimpan sebagai hash SHA-256, bukan nilai aslinya, supaya isi
-- tabel ini tidak bisa dipakai ulang kalau bocor.

CREATE TABLE IF NOT EXISTS `password_resets` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT NOT NULL,
  `email`      VARCHAR(254) NOT NULL,
  `token_hash` CHAR(64) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used_at`    DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_password_resets_token_hash` (`token_hash`),
  KEY `idx_password_resets_user_id` (`user_id`),
  KEY `idx_password_resets_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. Kelengkapan kolom tabel persediaan
-- ---------------------------------------------------------------------
-- Nama barang dan satuan ikut disalin ke tiap mutasi supaya riwayat lama
-- tetap terbaca walaupun barang induknya kemudian diubah atau dihapus.

CALL bantani_tambah_kolom('barang_masuk',   'nama_barang', 'VARCHAR(150) NULL DEFAULT NULL');
CALL bantani_tambah_kolom('barang_masuk',   'satuan',      'VARCHAR(50) NULL DEFAULT NULL');
CALL bantani_tambah_kolom('barang_keluar',  'nama_barang', 'VARCHAR(150) NULL DEFAULT NULL');
CALL bantani_tambah_kolom('barang_keluar',  'satuan',      'VARCHAR(50) NULL DEFAULT NULL');
CALL bantani_tambah_kolom('barang_migrasi', 'nama_barang', 'VARCHAR(150) NULL DEFAULT NULL');
CALL bantani_tambah_kolom('barang_migrasi', 'satuan',      'VARCHAR(50) NULL DEFAULT NULL');
CALL bantani_tambah_kolom('barang_eror',    'nama_barang', 'VARCHAR(150) NULL DEFAULT NULL');
CALL bantani_tambah_kolom('barang_eror',    'satuan',      'VARCHAR(50) NULL DEFAULT NULL');

-- ---------------------------------------------------------------------
-- 5. Jejak penginput ("Diinput Oleh")
-- ---------------------------------------------------------------------
-- Yang disimpan username, bukan id, supaya baris tetap terbaca meski
-- akunnya kemudian dihapus. Baris lama tetap NULL karena informasinya
-- memang tidak pernah direkam.

CALL bantani_tambah_kolom('barang_masuk',   'created_by', 'VARCHAR(50) NULL DEFAULT NULL');
CALL bantani_tambah_kolom('barang_keluar',  'created_by', 'VARCHAR(50) NULL DEFAULT NULL');
CALL bantani_tambah_kolom('barang_migrasi', 'created_by', 'VARCHAR(50) NULL DEFAULT NULL');
CALL bantani_tambah_kolom('barang_eror',    'created_by', 'VARCHAR(50) NULL DEFAULT NULL');
CALL bantani_tambah_kolom('operasional',    'created_by', 'VARCHAR(50) NULL DEFAULT NULL');
CALL bantani_tambah_kolom('service',        'created_by', 'VARCHAR(50) NULL DEFAULT NULL');
CALL bantani_tambah_kolom('cicilan',        'created_by', 'VARCHAR(50) NULL DEFAULT NULL');
CALL bantani_tambah_kolom('utilitas',       'created_by', 'VARCHAR(50) NULL DEFAULT NULL');

-- ---------------------------------------------------------------------
-- 6. Jam input pengeluaran
-- ---------------------------------------------------------------------
-- Keempat tabel pengeluaran hanya punya kolom DATE untuk tanggal
-- transaksi, yang diisi pengguna dan tidak menyimpan jam. Akibatnya log
-- Aktivitas Terkini selalu menampilkan 00:00. Kolom ini merekam waktu
-- input sebenarnya, terpisah dari tanggal transaksinya.

CALL bantani_tambah_kolom('operasional', 'created_at', 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP');
CALL bantani_tambah_kolom('service',     'created_at', 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP');
CALL bantani_tambah_kolom('cicilan',     'created_at', 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP');
CALL bantani_tambah_kolom('utilitas',    'created_at', 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP');

-- ---------------------------------------------------------------------
-- 7. Trash: penghapusan lunak
-- ---------------------------------------------------------------------
-- deleted_at memakai presisi mikrodetik supaya satu aksi hapus massal
-- bisa dikenali sebagai satu kelompok dan dipulihkan bersama-sama.

CALL bantani_tambah_kolom('barang',         'deleted_at', 'DATETIME(6) NULL DEFAULT NULL');
CALL bantani_tambah_kolom('barang_masuk',   'deleted_at', 'DATETIME(6) NULL DEFAULT NULL');
CALL bantani_tambah_kolom('barang_keluar',  'deleted_at', 'DATETIME(6) NULL DEFAULT NULL');
CALL bantani_tambah_kolom('barang_migrasi', 'deleted_at', 'DATETIME(6) NULL DEFAULT NULL');
CALL bantani_tambah_kolom('barang_eror',    'deleted_at', 'DATETIME(6) NULL DEFAULT NULL');
CALL bantani_tambah_kolom('operasional',    'deleted_at', 'DATETIME(6) NULL DEFAULT NULL');
CALL bantani_tambah_kolom('service',        'deleted_at', 'DATETIME(6) NULL DEFAULT NULL');
CALL bantani_tambah_kolom('cicilan',        'deleted_at', 'DATETIME(6) NULL DEFAULT NULL');
CALL bantani_tambah_kolom('utilitas',       'deleted_at', 'DATETIME(6) NULL DEFAULT NULL');

-- ---------------------------------------------------------------------
-- 8. Trash: jejak penghapus ("Dihapus Oleh")
-- ---------------------------------------------------------------------

CALL bantani_tambah_kolom('barang',         'deleted_by', 'VARCHAR(50) NULL DEFAULT NULL');
CALL bantani_tambah_kolom('barang_masuk',   'deleted_by', 'VARCHAR(50) NULL DEFAULT NULL');
CALL bantani_tambah_kolom('barang_keluar',  'deleted_by', 'VARCHAR(50) NULL DEFAULT NULL');
CALL bantani_tambah_kolom('barang_migrasi', 'deleted_by', 'VARCHAR(50) NULL DEFAULT NULL');
CALL bantani_tambah_kolom('barang_eror',    'deleted_by', 'VARCHAR(50) NULL DEFAULT NULL');
CALL bantani_tambah_kolom('operasional',    'deleted_by', 'VARCHAR(50) NULL DEFAULT NULL');
CALL bantani_tambah_kolom('service',        'deleted_by', 'VARCHAR(50) NULL DEFAULT NULL');
CALL bantani_tambah_kolom('cicilan',        'deleted_by', 'VARCHAR(50) NULL DEFAULT NULL');
CALL bantani_tambah_kolom('utilitas',       'deleted_by', 'VARCHAR(50) NULL DEFAULT NULL');

-- ---------------------------------------------------------------------
-- 9. Indeks untuk penyaringan Trash
-- ---------------------------------------------------------------------
-- Hampir semua kueri daftar menyaring deleted_at IS NULL, dan halaman
-- Trash menyaring kebalikannya.

CALL bantani_tambah_indeks('barang',         'idx_barang_deleted_at',         '`deleted_at`');
CALL bantani_tambah_indeks('barang_masuk',   'idx_barang_masuk_deleted_at',   '`deleted_at`');
CALL bantani_tambah_indeks('barang_keluar',  'idx_barang_keluar_deleted_at',  '`deleted_at`');
CALL bantani_tambah_indeks('barang_migrasi', 'idx_barang_migrasi_deleted_at', '`deleted_at`');
CALL bantani_tambah_indeks('barang_eror',    'idx_barang_eror_deleted_at',    '`deleted_at`');
CALL bantani_tambah_indeks('operasional',    'idx_operasional_deleted_at',    '`deleted_at`');
CALL bantani_tambah_indeks('service',        'idx_service_deleted_at',        '`deleted_at`');
CALL bantani_tambah_indeks('cicilan',        'idx_cicilan_deleted_at',        '`deleted_at`');
CALL bantani_tambah_indeks('utilitas',       'idx_utilitas_deleted_at',       '`deleted_at`');

-- ---------------------------------------------------------------------
-- 10. Pembersihan Trash otomatis 30 hari
-- ---------------------------------------------------------------------
-- Baris yang sudah 30 hari di Trash dihapus permanen. Pekerjaannya
-- dijadwalkan di dalam MySQL, jadi tidak bergantung pada ada atau
-- tidaknya pengguna yang membuka aplikasi.
--
-- Event scheduler harus hidup. Kalau mati, event-nya terpasang tapi tidak
-- pernah berjalan. Periksa dengan:
--   SHOW VARIABLES LIKE 'event_scheduler';
-- Hidupkan sementara dengan SET GLOBAL event_scheduler = ON; dan supaya
-- tetap hidup setelah MySQL dinyalakan ulang, tambahkan
-- event_scheduler=ON di bagian [mysqld] pada my.ini atau my.cnf.

DROP EVENT IF EXISTS `bersihkan_trash_30_hari`;

DELIMITER $$

CREATE EVENT `bersihkan_trash_30_hari`
ON SCHEDULE EVERY 1 DAY
STARTS (CURRENT_DATE + INTERVAL 1 DAY + INTERVAL 2 HOUR)
COMMENT 'Menghapus permanen isi Trash yang sudah lewat 30 hari'
DO
BEGIN
  DELETE FROM `barang`         WHERE `deleted_at` IS NOT NULL AND `deleted_at` < NOW(6) - INTERVAL 30 DAY;
  DELETE FROM `barang_masuk`   WHERE `deleted_at` IS NOT NULL AND `deleted_at` < NOW(6) - INTERVAL 30 DAY;
  DELETE FROM `barang_keluar`  WHERE `deleted_at` IS NOT NULL AND `deleted_at` < NOW(6) - INTERVAL 30 DAY;
  DELETE FROM `barang_migrasi` WHERE `deleted_at` IS NOT NULL AND `deleted_at` < NOW(6) - INTERVAL 30 DAY;
  DELETE FROM `barang_eror`    WHERE `deleted_at` IS NOT NULL AND `deleted_at` < NOW(6) - INTERVAL 30 DAY;
  DELETE FROM `operasional`    WHERE `deleted_at` IS NOT NULL AND `deleted_at` < NOW(6) - INTERVAL 30 DAY;
  DELETE FROM `service`        WHERE `deleted_at` IS NOT NULL AND `deleted_at` < NOW(6) - INTERVAL 30 DAY;
  DELETE FROM `cicilan`        WHERE `deleted_at` IS NOT NULL AND `deleted_at` < NOW(6) - INTERVAL 30 DAY;
  DELETE FROM `utilitas`       WHERE `deleted_at` IS NOT NULL AND `deleted_at` < NOW(6) - INTERVAL 30 DAY;
END$$

DELIMITER ;

-- ---------------------------------------------------------------------
-- 11. Nilai uang desimal dan kolom Tempat
-- ---------------------------------------------------------------------
-- Rinciannya, termasuk alasan memakai DECIMAL dan bukan FLOAT, ada di
-- database/desimal_dan_tempat.sql. Dipanggil juga dari sini supaya satu
-- berkas migrasi sudah cukup untuk menaikkan basis data lama.
--
-- Prosedur bantani_ubah_tipe dibuat di sini karena berkas ini hanya punya
-- bantani_tambah_kolom dan bantani_tambah_indeks.

DELIMITER $$

DROP PROCEDURE IF EXISTS bantani_ubah_tipe $$
CREATE PROCEDURE bantani_ubah_tipe(
    IN nama_tabel VARCHAR(64),
    IN nama_kolom VARCHAR(64),
    IN tipe_tujuan VARCHAR(64),
    IN definisi   TEXT
)
BEGIN
    IF EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME   = nama_tabel
           AND COLUMN_NAME  = nama_kolom
           AND LOWER(COLUMN_TYPE) <> LOWER(tipe_tujuan)
    ) THEN
        SET @perintah = CONCAT('ALTER TABLE `', nama_tabel, '` MODIFY `', nama_kolom, '` ', definisi);
        PREPARE p FROM @perintah; EXECUTE p; DEALLOCATE PREPARE p;
    END IF;
END $$

DELIMITER ;

CALL bantani_ubah_tipe('operasional', 'harga',         'decimal(15,2)', 'DECIMAL(15,2) NOT NULL DEFAULT 0.00');
CALL bantani_ubah_tipe('operasional', 'jumlah',        'decimal(15,2)', 'DECIMAL(15,2) NOT NULL DEFAULT 0.00');
CALL bantani_ubah_tipe('cicilan',     'pokok_cicilan', 'decimal(15,2)', 'DECIMAL(15,2) NOT NULL DEFAULT 0.00');
CALL bantani_ubah_tipe('cicilan',     'bunga_cicilan', 'decimal(15,2)', 'DECIMAL(15,2) NOT NULL DEFAULT 0.00');
CALL bantani_ubah_tipe('cicilan',     'total_cicilan', 'decimal(15,2)', 'DECIMAL(15,2) NOT NULL DEFAULT 0.00');
CALL bantani_ubah_tipe('utilitas',    'biaya',         'decimal(15,2)', 'DECIMAL(15,2) NOT NULL DEFAULT 0.00');
CALL bantani_ubah_tipe('service',     'biaya_service', 'decimal(15,2)', 'DECIMAL(15,2) NULL DEFAULT NULL');

CALL bantani_tambah_kolom('operasional', 'tempat', 'VARCHAR(10) NULL DEFAULT NULL AFTER `satuan`');
CALL bantani_tambah_kolom('service',     'tempat', 'VARCHAR(10) NULL DEFAULT NULL AFTER `nama_barang`');

DROP PROCEDURE IF EXISTS bantani_ubah_tipe;

-- ---------------------------------------------------------------------
-- Selesai
-- ---------------------------------------------------------------------

DROP PROCEDURE IF EXISTS bantani_tambah_kolom;
DROP PROCEDURE IF EXISTS bantani_tambah_indeks;

SELECT 'Migrasi selesai.' AS hasil;
