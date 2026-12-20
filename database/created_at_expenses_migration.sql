-- Migrasi aditif dan bisa dijalankan ulang: mencatat kapan baris pengeluaran
-- diinput.
--
-- Keempat tabel ini hanya punya kolom DATE untuk tanggal transaksi, yang diisi
-- pengguna dan tidak menyimpan jam. Akibatnya log Aktivitas Terkini selalu
-- menampilkan 00:00. Kolom di bawah merekam waktu input sebenarnya, terpisah
-- dari tanggal transaksi yang tetap jadi milik pengguna.
--
-- Baris yang sudah ada dibiarkan NULL, bukan diisi tanggal transaksinya,
-- karena jam aslinya memang tidak pernah direkam dan menebaknya akan
-- menampilkan waktu yang tidak pernah terjadi.

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'operasional' AND column_name = 'created_at') = 0,
  'ALTER TABLE `operasional` ADD COLUMN `created_at` TIMESTAMP NULL DEFAULT NULL',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'service' AND column_name = 'created_at') = 0,
  'ALTER TABLE `service` ADD COLUMN `created_at` TIMESTAMP NULL DEFAULT NULL',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'cicilan' AND column_name = 'created_at') = 0,
  'ALTER TABLE `cicilan` ADD COLUMN `created_at` TIMESTAMP NULL DEFAULT NULL',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'utilitas' AND column_name = 'created_at') = 0,
  'ALTER TABLE `utilitas` ADD COLUMN `created_at` TIMESTAMP NULL DEFAULT NULL',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;
