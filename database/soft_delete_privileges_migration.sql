-- Additive, rerunnable migration for soft-delete and role-based permissions.
-- Run against the application's selected database before using Trash/Manage Privilege.

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'role') = 0,
  'ALTER TABLE `users` ADD COLUMN `role` VARCHAR(32) NOT NULL DEFAULT ''admin''',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'barang' AND column_name = 'deleted_at') = 0,
  'ALTER TABLE `barang` ADD COLUMN `deleted_at` DATETIME(6) NULL DEFAULT NULL',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'barang_masuk' AND column_name = 'deleted_at') = 0,
  'ALTER TABLE `barang_masuk` ADD COLUMN `deleted_at` DATETIME(6) NULL DEFAULT NULL',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'barang_keluar' AND column_name = 'deleted_at') = 0,
  'ALTER TABLE `barang_keluar` ADD COLUMN `deleted_at` DATETIME(6) NULL DEFAULT NULL',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'barang_migrasi' AND column_name = 'deleted_at') = 0,
  'ALTER TABLE `barang_migrasi` ADD COLUMN `deleted_at` DATETIME(6) NULL DEFAULT NULL',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'barang_eror' AND column_name = 'deleted_at') = 0,
  'ALTER TABLE `barang_eror` ADD COLUMN `deleted_at` DATETIME(6) NULL DEFAULT NULL',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'operasional' AND column_name = 'deleted_at') = 0,
  'ALTER TABLE `operasional` ADD COLUMN `deleted_at` DATETIME(6) NULL DEFAULT NULL',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'service' AND column_name = 'deleted_at') = 0,
  'ALTER TABLE `service` ADD COLUMN `deleted_at` DATETIME(6) NULL DEFAULT NULL',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'cicilan' AND column_name = 'deleted_at') = 0,
  'ALTER TABLE `cicilan` ADD COLUMN `deleted_at` DATETIME(6) NULL DEFAULT NULL',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'utilitas' AND column_name = 'deleted_at') = 0,
  'ALTER TABLE `utilitas` ADD COLUMN `deleted_at` DATETIME(6) NULL DEFAULT NULL',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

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

UPDATE `users` SET `role` = 'admin' WHERE `role` IS NULL OR `role` = '';

INSERT IGNORE INTO `role_permissions`
  (`role`, `module`, `can_view`, `can_create`, `can_update`, `can_delete`, `can_restore`)
VALUES
  ('warehouse_staff', 'dashboard', 1, 0, 0, 0, 0),
  ('warehouse_staff', 'inventory', 1, 1, 1, 0, 0),
  ('warehouse_staff', 'expenses', 1, 1, 1, 0, 0),
  ('warehouse_staff', 'settings', 0, 0, 0, 0, 0),
  ('warehouse_staff', 'trash', 0, 0, 0, 0, 0);
