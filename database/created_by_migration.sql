-- Additive, rerunnable migration: records which user entered each row.
-- Menyimpan username (bukan id) supaya baris tetap terbaca meski akun dihapus.
-- Baris yang sudah ada tetap NULL karena informasi itu tidak pernah direkam.

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'barang_masuk' AND column_name = 'created_by') = 0,
  'ALTER TABLE `barang_masuk` ADD COLUMN `created_by` VARCHAR(50) NULL DEFAULT NULL',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'barang_keluar' AND column_name = 'created_by') = 0,
  'ALTER TABLE `barang_keluar` ADD COLUMN `created_by` VARCHAR(50) NULL DEFAULT NULL',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'barang_migrasi' AND column_name = 'created_by') = 0,
  'ALTER TABLE `barang_migrasi` ADD COLUMN `created_by` VARCHAR(50) NULL DEFAULT NULL',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'barang_eror' AND column_name = 'created_by') = 0,
  'ALTER TABLE `barang_eror` ADD COLUMN `created_by` VARCHAR(50) NULL DEFAULT NULL',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'operasional' AND column_name = 'created_by') = 0,
  'ALTER TABLE `operasional` ADD COLUMN `created_by` VARCHAR(50) NULL DEFAULT NULL',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'service' AND column_name = 'created_by') = 0,
  'ALTER TABLE `service` ADD COLUMN `created_by` VARCHAR(50) NULL DEFAULT NULL',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'cicilan' AND column_name = 'created_by') = 0,
  'ALTER TABLE `cicilan` ADD COLUMN `created_by` VARCHAR(50) NULL DEFAULT NULL',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'utilitas' AND column_name = 'created_by') = 0,
  'ALTER TABLE `utilitas` ADD COLUMN `created_by` VARCHAR(50) NULL DEFAULT NULL',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

