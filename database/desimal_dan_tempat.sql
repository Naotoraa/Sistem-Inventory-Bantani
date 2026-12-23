-- =====================================================================
-- Nilai uang desimal dan kolom Tempat untuk modul Expenses
-- =====================================================================
-- Dua perubahan:
--
-- 1. Nilai uang di Biaya Operasional, Cicilan dan Utilitas masih disimpan
--    sebagai bilangan bulat, sehingga angka di belakang koma terpotong
--    diam-diam. Semuanya dinaikkan ke DECIMAL(15,2), sama seperti
--    service.biaya_service yang memang sudah desimal sejak awal.
--
--    DECIMAL dipilih, bukan FLOAT atau DOUBLE, karena float biner tidak
--    bisa menyimpan 0,1 secara tepat. Untuk uang, selisih sekecil apa pun
--    tidak bisa diterima.
--
-- 2. Biaya Operasional dan Biaya Services mendapat kolom `tempat`, diisi
--    "Gudang" atau "Kantor" lewat form input.
--
-- Aman dijalankan ulang, dan tidak ada data yang hilang: menaikkan
-- bilangan bulat ke DECIMAL(15,2) hanya menambahkan ",00" di belakangnya.
--
-- Cara menjalankan:
--   mysql -u root -p inventory < database/desimal_dan_tempat.sql
-- atau tempel ke tab SQL phpMyAdmin.
-- =====================================================================

DELIMITER $$

-- Menambah kolom hanya bila belum ada. MySQL tidak punya
-- ADD COLUMN IF NOT EXISTS, jadi keberadaannya ditanyakan dulu ke
-- information_schema.
DROP PROCEDURE IF EXISTS bantani_tambah_kolom $$
CREATE PROCEDURE bantani_tambah_kolom(
    IN nama_tabel VARCHAR(64),
    IN nama_kolom VARCHAR(64),
    IN definisi   TEXT
)
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME   = nama_tabel
           AND COLUMN_NAME  = nama_kolom
    ) THEN
        SET @perintah = CONCAT('ALTER TABLE `', nama_tabel, '` ADD COLUMN `', nama_kolom, '` ', definisi);
        PREPARE p FROM @perintah; EXECUTE p; DEALLOCATE PREPARE p;
    END IF;
END $$

-- Mengubah tipe kolom hanya bila tipenya memang belum sesuai, supaya
-- skrip ini tidak menulis ulang tabel setiap kali dijalankan.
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

-- ---------------------------------------------------------------------
-- 1. Nilai uang menjadi DECIMAL(15,2)
-- ---------------------------------------------------------------------
-- Lima belas angka cukup untuk 9.999.999.999.999,99 rupiah.

CALL bantani_ubah_tipe('operasional', 'harga',         'decimal(15,2)', 'DECIMAL(15,2) NOT NULL DEFAULT 0.00');
CALL bantani_ubah_tipe('operasional', 'jumlah',        'decimal(15,2)', 'DECIMAL(15,2) NOT NULL DEFAULT 0.00');
CALL bantani_ubah_tipe('cicilan',     'pokok_cicilan', 'decimal(15,2)', 'DECIMAL(15,2) NOT NULL DEFAULT 0.00');
CALL bantani_ubah_tipe('cicilan',     'bunga_cicilan', 'decimal(15,2)', 'DECIMAL(15,2) NOT NULL DEFAULT 0.00');
CALL bantani_ubah_tipe('cicilan',     'total_cicilan', 'decimal(15,2)', 'DECIMAL(15,2) NOT NULL DEFAULT 0.00');
CALL bantani_ubah_tipe('utilitas',    'biaya',         'decimal(15,2)', 'DECIMAL(15,2) NOT NULL DEFAULT 0.00');

-- service.biaya_service sudah decimal(15,2). Panggilan ini tidak
-- mengubah apa pun, dan ada supaya basis data yang terlanjur memakai
-- bilangan bulat ikut diseragamkan.
CALL bantani_ubah_tipe('service',     'biaya_service', 'decimal(15,2)', 'DECIMAL(15,2) NULL DEFAULT NULL');

-- ---------------------------------------------------------------------
-- 2. Kolom Tempat
-- ---------------------------------------------------------------------
-- Dibiarkan boleh kosong, karena baris yang sudah ada memang tidak punya
-- keterangan tempat dan menebaknya hanya akan mengarang data. Di tabel,
-- baris lama tampil bergaris. Form input mewajibkan pilihannya untuk
-- data baru.

CALL bantani_tambah_kolom('operasional', 'tempat', 'VARCHAR(10) NULL DEFAULT NULL AFTER `satuan`');
CALL bantani_tambah_kolom('service',     'tempat', 'VARCHAR(10) NULL DEFAULT NULL AFTER `nama_barang`');

-- ---------------------------------------------------------------------
-- Pembersihan
-- ---------------------------------------------------------------------

DROP PROCEDURE IF EXISTS bantani_tambah_kolom;
DROP PROCEDURE IF EXISTS bantani_ubah_tipe;

-- ---------------------------------------------------------------------
-- Pemeriksaan hasil
-- ---------------------------------------------------------------------

SELECT TABLE_NAME AS tabel, COLUMN_NAME AS kolom, COLUMN_TYPE AS tipe, IS_NULLABLE AS boleh_kosong
  FROM information_schema.COLUMNS
 WHERE TABLE_SCHEMA = DATABASE()
   AND (
        (TABLE_NAME = 'operasional' AND COLUMN_NAME IN ('harga', 'jumlah', 'tempat'))
     OR (TABLE_NAME = 'cicilan'     AND COLUMN_NAME IN ('pokok_cicilan', 'bunga_cicilan', 'total_cicilan'))
     OR (TABLE_NAME = 'utilitas'    AND COLUMN_NAME = 'biaya')
     OR (TABLE_NAME = 'service'     AND COLUMN_NAME IN ('biaya_service', 'tempat'))
   )
 ORDER BY TABLE_NAME, COLUMN_NAME;
