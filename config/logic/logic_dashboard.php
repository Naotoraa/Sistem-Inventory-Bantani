<?php
require_once __DIR__ . '/../session_boot.php';

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

if (!isset($_SESSION['username'])) {
  header("Location: login.php?expired=1");
  exit();
}
require '../../config/conn.php';
require_once __DIR__ . '/../access_control.php';
app_require_permission($conn, 'dashboard', 'view');

//Barang
$qty_masuk   = $conn->query("SELECT SUM(qty) AS qty_masuk FROM barang_masuk WHERE deleted_at IS NULL")->fetch_assoc()['qty_masuk'] ?? 0;
$qty_keluar  = $conn->query("SELECT SUM(qty) AS qty_keluar FROM barang_keluar WHERE deleted_at IS NULL")->fetch_assoc()['qty_keluar'] ?? 0;
$qty_migrasi = $conn->query("SELECT SUM(qty) AS qty_migrasi FROM barang_migrasi WHERE deleted_at IS NULL")->fetch_assoc()['qty_migrasi'] ?? 0;
$qty_eror = $conn->query("SELECT SUM(qty) AS qty_eror FROM barang_eror WHERE deleted_at IS NULL")->fetch_assoc()['qty_eror'] ?? 0;
$total_stok = $qty_masuk  - $qty_keluar + $qty_migrasi - $qty_eror;

//Expenses
$exp_operasional = $conn->query("SELECT SUM(jumlah) AS total FROM operasional WHERE deleted_at IS NULL")->fetch_assoc()['total'] ?? 0;
$exp_service     = $conn->query("SELECT SUM(biaya_service) AS total FROM service WHERE deleted_at IS NULL")->fetch_assoc()['total'] ?? 0;
$exp_cicilan     = $conn->query("SELECT SUM(total_cicilan) AS total FROM cicilan WHERE deleted_at IS NULL")->fetch_assoc()['total'] ?? 0;
$exp_utilitas    = $conn->query("SELECT SUM(biaya) AS total FROM utilitas WHERE deleted_at IS NULL")->fetch_assoc()['total'] ?? 0;
// Waktu pada log ditampilkan dalam WIB.
$log = [];

$queries = [
  ["SELECT CONVERT_TZ(bm.created_at, '+00:00', '+07:00') AS waktu, 'Barang Masuk' AS aktivitas, bm.id_barang AS kode_ref,
            COALESCE(u.nama, u.username, bm.created_by) AS pengguna,
            b.nama_barang AS stock_name, bm.kategori AS stock_category, b.satuan AS stock_unit,
            CONCAT(b.nama_barang, ' (', bm.qty, ' ', b.satuan, ')') AS detail,
            b.nama_barang AS detail_ringkas,
            bm.qty AS nilai, 'qty' AS nilai_tipe, b.satuan AS nilai_satuan 
      FROM barang_masuk bm
      JOIN barang b ON bm.id_barang = b.id_barang
      LEFT JOIN users u ON u.username = bm.created_by
      WHERE bm.deleted_at IS NULL AND b.deleted_at IS NULL"],

  ["SELECT CONVERT_TZ(bk.created_at, '+00:00', '+07:00') AS waktu, 'Barang Keluar' AS aktivitas, bk.id_barang AS kode_ref,
            COALESCE(u.nama, u.username, bk.created_by) AS pengguna,
            b.nama_barang AS stock_name, bk.kategori AS stock_category, b.satuan AS stock_unit,
            CONCAT(b.nama_barang, ' (', bk.qty, ' ', b.satuan, ')') AS detail,
            b.nama_barang AS detail_ringkas,
            bk.qty AS nilai, 'qty' AS nilai_tipe, b.satuan AS nilai_satuan 
      FROM barang_keluar bk
      JOIN barang b ON bk.id_barang = b.id_barang
      LEFT JOIN users u ON u.username = bk.created_by
      WHERE bk.deleted_at IS NULL AND b.deleted_at IS NULL"],

  ["SELECT CONVERT_TZ(mg.created_at, '+00:00', '+07:00') AS waktu, 'Barang Migrasi' AS aktivitas, mg.id_barang AS kode_ref,
            COALESCE(u.nama, u.username, mg.created_by) AS pengguna,
            b.nama_barang AS stock_name, mg.kategori AS stock_category, b.satuan AS stock_unit,
            CONCAT(b.nama_barang, ' → ', mg.keterangan, ' (', mg.qty, ' ', b.satuan, ')') AS detail,
            CONCAT(b.nama_barang, ' → ', mg.keterangan) AS detail_ringkas,
            mg.qty AS nilai, 'qty' AS nilai_tipe, b.satuan AS nilai_satuan 
      FROM barang_migrasi mg
      JOIN barang b ON mg.id_barang = b.id_barang
      LEFT JOIN users u ON u.username = mg.created_by
      WHERE mg.deleted_at IS NULL AND b.deleted_at IS NULL"],

  ["SELECT CONVERT_TZ(er.created_at, '+00:00', '+07:00') AS waktu, 'Barang Error' AS aktivitas, er.id_barang AS kode_ref,
            COALESCE(u.nama, u.username, er.created_by) AS pengguna,
            b.nama_barang AS stock_name, er.kategori AS stock_category, b.satuan AS stock_unit,
            CONCAT(b.nama_barang, ' - ', er.keterangan, ' (', er.qty, ' ', b.satuan, ')') AS detail,
            CONCAT(b.nama_barang, ' - ', er.keterangan) AS detail_ringkas,
            er.qty AS nilai, 'qty' AS nilai_tipe, b.satuan AS nilai_satuan 
      FROM barang_eror er
      JOIN barang b ON er.id_barang = b.id_barang
      LEFT JOIN users u ON u.username = er.created_by
      WHERE er.deleted_at IS NULL AND b.deleted_at IS NULL"],

  ["SELECT COALESCE(CONVERT_TZ(op.created_at, '+00:00', '+07:00'), op.tanggal) AS waktu, 'Operasional' AS aktivitas, op.sku AS kode_ref, 
            COALESCE(u.nama, u.username, op.created_by) AS pengguna,
            NULL AS stock_name, NULL AS stock_category, NULL AS stock_unit,
            CONCAT(op.nama, ' - ', op.keterangan) AS detail,
            CONCAT(op.nama, ' - ', op.keterangan) AS detail_ringkas,
            op.jumlah AS nilai, 'rupiah' AS nilai_tipe, NULL AS nilai_satuan 
      FROM operasional op
      LEFT JOIN users u ON u.username = op.created_by
      WHERE op.deleted_at IS NULL"],

  ["SELECT COALESCE(CONVERT_TZ(sv.created_at, '+00:00', '+07:00'), sv.tanggal_service) AS waktu, 'Service' AS aktivitas, sv.id_service AS kode_ref, 
            COALESCE(u.nama, u.username, sv.created_by) AS pengguna,
            NULL AS stock_name, NULL AS stock_category, NULL AS stock_unit,
            CONCAT(sv.nama_barang, ' - ', sv.keterangan) AS detail,
            CONCAT(sv.nama_barang, ' - ', sv.keterangan) AS detail_ringkas,
            sv.biaya_service AS nilai, 'rupiah' AS nilai_tipe, NULL AS nilai_satuan 
      FROM service sv
      LEFT JOIN users u ON u.username = sv.created_by
      WHERE sv.deleted_at IS NULL"],

  ["SELECT COALESCE(CONVERT_TZ(ci.created_at, '+00:00', '+07:00'), ci.tanggal_cicilan) AS waktu, 'Cicilan' AS aktivitas, ci.no_cicilan AS kode_ref, 
            COALESCE(u.nama, u.username, ci.created_by) AS pengguna,
            NULL AS stock_name, NULL AS stock_category, NULL AS stock_unit,
            CONCAT(ci.nama_barang, ' - ', ci.keterangan) AS detail,
            CONCAT(ci.nama_barang, ' - ', ci.keterangan) AS detail_ringkas,
            ci.total_cicilan AS nilai, 'rupiah' AS nilai_tipe, NULL AS nilai_satuan 
      FROM cicilan ci
      LEFT JOIN users u ON u.username = ci.created_by
      WHERE ci.deleted_at IS NULL"],

  ["SELECT COALESCE(CONVERT_TZ(ut.created_at, '+00:00', '+07:00'), ut.tanggal) AS waktu, 'Utilitas' AS aktivitas, ut.id_utilitas AS kode_ref, 
            COALESCE(u.nama, u.username, ut.created_by) AS pengguna,
            NULL AS stock_name, NULL AS stock_category, NULL AS stock_unit,
            CONCAT(ut.pembayaran, ' - ', ut.keterangan) AS detail,
            CONCAT(ut.pembayaran, ' - ', ut.keterangan) AS detail_ringkas,
            ut.biaya AS nilai, 'rupiah' AS nilai_tipe, NULL AS nilai_satuan 
      FROM utilitas ut
      LEFT JOIN users u ON u.username = ut.created_by
      WHERE ut.deleted_at IS NULL"],
];

// Banyak baris aktivitas terbaru yang diambil. Tabelnya menampilkan sepuluh
// baris per halaman, jadi angka ini setara sepuluh halaman riwayat terakhir.
// Riwayat selengkapnya ada di halaman modulnya masing-masing.
const DASHBOARD_BATAS_AKTIVITAS = 100;

$gabungan = implode("
UNION ALL
", array_column($queries, 0));
$res = $conn->query(
  "SELECT * FROM (" . $gabungan . ") AS aktivitas_terkini
   ORDER BY waktu DESC, aktivitas ASC, kode_ref ASC
   LIMIT " . DASHBOARD_BATAS_AKTIVITAS
);
while ($row = $res->fetch_assoc()) {
  $log[] = $row;
}
