-- Riwayat penghapus dan pembersihan Trash otomatis 30 hari.
--
-- Dijalankan sekali pada basis data yang sudah berisi data. Untuk pemasangan
-- baru, isi berkas ini sudah tercermin di inventory_setup.sql.

-- 1. Kolom penghapus, sejajar dengan created_by yang sudah ada.
ALTER TABLE barang          ADD COLUMN deleted_by VARCHAR(50) NULL AFTER deleted_at;
ALTER TABLE barang_masuk    ADD COLUMN deleted_by VARCHAR(50) NULL AFTER deleted_at;
ALTER TABLE barang_keluar   ADD COLUMN deleted_by VARCHAR(50) NULL AFTER deleted_at;
ALTER TABLE barang_migrasi  ADD COLUMN deleted_by VARCHAR(50) NULL AFTER deleted_at;
ALTER TABLE barang_eror     ADD COLUMN deleted_by VARCHAR(50) NULL AFTER deleted_at;
ALTER TABLE operasional     ADD COLUMN deleted_by VARCHAR(50) NULL AFTER deleted_at;
ALTER TABLE service         ADD COLUMN deleted_by VARCHAR(50) NULL AFTER deleted_at;
ALTER TABLE cicilan         ADD COLUMN deleted_by VARCHAR(50) NULL AFTER deleted_at;
ALTER TABLE utilitas        ADD COLUMN deleted_by VARCHAR(50) NULL AFTER deleted_at;

-- 2. Pembersihan otomatis: baris yang sudah lebih dari 30 hari berada di Trash
--    dihapus permanen. Tabel anak dibereskan lebih dulu supaya riwayat barang
--    tidak sempat tertinggal tanpa induknya.
DROP EVENT IF EXISTS bersihkan_trash_30_hari;
DELIMITER $$
CREATE EVENT bersihkan_trash_30_hari
ON SCHEDULE EVERY 1 DAY
STARTS (CURRENT_DATE + INTERVAL 1 DAY + INTERVAL 2 HOUR)
ON COMPLETION PRESERVE
COMMENT 'Hapus permanen isi Trash yang lebih tua dari 30 hari'
DO BEGIN
    DELETE FROM barang_masuk   WHERE deleted_at IS NOT NULL AND deleted_at < NOW() - INTERVAL 30 DAY;
    DELETE FROM barang_keluar  WHERE deleted_at IS NOT NULL AND deleted_at < NOW() - INTERVAL 30 DAY;
    DELETE FROM barang_migrasi WHERE deleted_at IS NOT NULL AND deleted_at < NOW() - INTERVAL 30 DAY;
    DELETE FROM barang_eror    WHERE deleted_at IS NOT NULL AND deleted_at < NOW() - INTERVAL 30 DAY;
    DELETE FROM barang         WHERE deleted_at IS NOT NULL AND deleted_at < NOW() - INTERVAL 30 DAY;
    DELETE FROM operasional    WHERE deleted_at IS NOT NULL AND deleted_at < NOW() - INTERVAL 30 DAY;
    DELETE FROM service        WHERE deleted_at IS NOT NULL AND deleted_at < NOW() - INTERVAL 30 DAY;
    DELETE FROM cicilan        WHERE deleted_at IS NOT NULL AND deleted_at < NOW() - INTERVAL 30 DAY;
    DELETE FROM utilitas       WHERE deleted_at IS NOT NULL AND deleted_at < NOW() - INTERVAL 30 DAY;
END$$
DELIMITER ;
