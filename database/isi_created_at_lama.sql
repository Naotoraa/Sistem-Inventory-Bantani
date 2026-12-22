-- =====================================================================
-- Mengisi created_at baris pengeluaran lama
-- =====================================================================
-- Kolom created_at ditambahkan belakangan, jadi baris yang sudah ada
-- lebih dulu tidak punya nilainya. Akibatnya di log Aktivitas Terkini
-- baris-baris lama itu tampil salah: ada yang kosong, ada yang seragam
-- menunjukkan jam saat migrasi dijalankan, seolah semuanya baru diinput
-- hari itu juga.
--
-- Skrip ini mengisinya dari tanggal transaksi masing-masing baris.
-- Jamnya diisi 00:00 WIB, karena jam input yang sebenarnya memang tidak
-- pernah terekam dan tidak pantas dikarang.
--
-- Hanya baris lama yang disentuh. Baris yang dibuat lewat aplikasi sudah
-- punya created_at yang benar dan tidak diubah.
--
-- Aman dijalankan ulang: setelah dijalankan sekali, tidak ada lagi baris
-- yang memenuhi syaratnya.
--
-- Cara menjalankan:
--   mysql -u root -p inventory < database/isi_created_at_lama.sql
-- atau tempel ke tab SQL phpMyAdmin.
-- =====================================================================

-- ---------------------------------------------------------------------
-- Pengaturan
-- ---------------------------------------------------------------------
-- Pada sebagian basis data, migrasi mengisi baris lama dengan jam saat
-- migrasi itu berjalan, bukan membiarkannya kosong. Nilainya seragam dan
-- terlihat di kolom "Tanggal & Waktu" pada dashboard, misalnya semua
-- baris tertulis "22 Des 2026, 22:50".
--
-- Isi variabel di bawah dengan jam tersebut dalam UTC supaya baris-baris
-- itu ikut diperbaiki. Perhatikan: dashboard menampilkannya dalam WIB,
-- jadi kurangi 7 jam. Contoh, "22 Des 2026, 22:50" WIB ditulis
-- '2026-12-22 15:50:00'.
--
-- Biarkan NULL kalau baris lama di basis data Anda memang kosong.

SET @jam_migrasi = NULL;

-- ---------------------------------------------------------------------
-- Sebelum: berapa baris yang akan terpengaruh
-- ---------------------------------------------------------------------

SELECT 'operasional' AS tabel, COUNT(*) AS akan_diisi FROM operasional
  WHERE created_at IS NULL OR (@jam_migrasi IS NOT NULL AND created_at = @jam_migrasi)
UNION ALL SELECT 'service', COUNT(*) FROM service
  WHERE created_at IS NULL OR (@jam_migrasi IS NOT NULL AND created_at = @jam_migrasi)
UNION ALL SELECT 'cicilan', COUNT(*) FROM cicilan
  WHERE created_at IS NULL OR (@jam_migrasi IS NOT NULL AND created_at = @jam_migrasi)
UNION ALL SELECT 'utilitas', COUNT(*) FROM utilitas
  WHERE created_at IS NULL OR (@jam_migrasi IS NOT NULL AND created_at = @jam_migrasi);

-- ---------------------------------------------------------------------
-- Pengisian
-- ---------------------------------------------------------------------
-- CONVERT_TZ dipakai supaya nilai yang tersimpan, setelah dibaca aplikasi
-- dan dikonversi kembali ke WIB, menunjuk tanggal yang benar. Offset
-- angka dipakai, bukan nama zona, karena tabel zona waktu MySQL sering
-- tidak terpasang di hosting bersama.

UPDATE operasional
   SET created_at = CONVERT_TZ(TIMESTAMP(`tanggal`, '00:00:00'), '+07:00', '+00:00')
 WHERE `tanggal` IS NOT NULL
   AND (created_at IS NULL OR (@jam_migrasi IS NOT NULL AND created_at = @jam_migrasi));

UPDATE service
   SET created_at = CONVERT_TZ(TIMESTAMP(`tanggal_service`, '00:00:00'), '+07:00', '+00:00')
 WHERE `tanggal_service` IS NOT NULL
   AND (created_at IS NULL OR (@jam_migrasi IS NOT NULL AND created_at = @jam_migrasi));

UPDATE cicilan
   SET created_at = CONVERT_TZ(TIMESTAMP(`tanggal_cicilan`, '00:00:00'), '+07:00', '+00:00')
 WHERE `tanggal_cicilan` IS NOT NULL
   AND (created_at IS NULL OR (@jam_migrasi IS NOT NULL AND created_at = @jam_migrasi));

UPDATE utilitas
   SET created_at = CONVERT_TZ(TIMESTAMP(`tanggal`, '00:00:00'), '+07:00', '+00:00')
 WHERE `tanggal` IS NOT NULL
   AND (created_at IS NULL OR (@jam_migrasi IS NOT NULL AND created_at = @jam_migrasi));

-- ---------------------------------------------------------------------
-- Menyeragamkan definisi kolom
-- ---------------------------------------------------------------------
-- Sebagian basis data memakai definisi lama TIMESTAMP NULL DEFAULT NULL,
-- sisanya sudah NOT NULL DEFAULT CURRENT_TIMESTAMP. Setelah pengisian di
-- atas tidak ada lagi nilai kosong, jadi keduanya bisa disamakan. Dengan
-- NOT NULL, baris baru selalu punya waktu meski kodenya lupa mengisinya.

ALTER TABLE operasional MODIFY `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE service     MODIFY `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE cicilan     MODIFY `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE utilitas    MODIFY `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;

-- ---------------------------------------------------------------------
-- Sesudah: memastikan tidak ada yang tertinggal
-- ---------------------------------------------------------------------

SELECT 'operasional' AS tabel, COUNT(*) AS masih_kosong FROM operasional WHERE created_at IS NULL
UNION ALL SELECT 'service',  COUNT(*) FROM service  WHERE created_at IS NULL
UNION ALL SELECT 'cicilan',  COUNT(*) FROM cicilan  WHERE created_at IS NULL
UNION ALL SELECT 'utilitas', COUNT(*) FROM utilitas WHERE created_at IS NULL;
