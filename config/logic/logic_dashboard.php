<?php
session_start();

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
$log = [];

$queries = [
  ["SELECT bm.created_at AS waktu, 'Barang Masuk' AS aktivitas, bm.id_barang AS kode_ref,
            b.nama_barang AS stock_name, bm.kategori AS stock_category, b.satuan AS stock_unit,
            CONCAT(b.nama_barang, ' (', bm.qty, ' ', b.satuan, ')') AS detail 
      FROM barang_masuk bm
      JOIN barang b ON bm.id_barang = b.id_barang
      WHERE bm.deleted_at IS NULL AND b.deleted_at IS NULL"],

  ["SELECT bk.created_at AS waktu, 'Barang Keluar' AS aktivitas, bk.id_barang AS kode_ref,
            b.nama_barang AS stock_name, bk.kategori AS stock_category, b.satuan AS stock_unit,
            CONCAT(b.nama_barang, ' (', bk.qty, ' ', b.satuan, ')') AS detail 
      FROM barang_keluar bk
      JOIN barang b ON bk.id_barang = b.id_barang
      WHERE bk.deleted_at IS NULL AND b.deleted_at IS NULL"],

  ["SELECT mg.created_at AS waktu, 'Barang Migrasi' AS aktivitas, mg.id_barang AS kode_ref,
            b.nama_barang AS stock_name, mg.kategori AS stock_category, b.satuan AS stock_unit,
            CONCAT(b.nama_barang, ' → ', mg.keterangan, ' (', mg.qty, ' ', b.satuan, ')') AS detail 
      FROM barang_migrasi mg
      JOIN barang b ON mg.id_barang = b.id_barang
      WHERE mg.deleted_at IS NULL AND b.deleted_at IS NULL"],

  ["SELECT er.created_at AS waktu, 'Barang Error' AS aktivitas, er.id_barang AS kode_ref,
            b.nama_barang AS stock_name, er.kategori AS stock_category, b.satuan AS stock_unit,
            CONCAT(b.nama_barang, ' - ', er.keterangan, ' (', er.qty, ' ', b.satuan, ')') AS detail 
      FROM barang_eror er
      JOIN barang b ON er.id_barang = b.id_barang
      WHERE er.deleted_at IS NULL AND b.deleted_at IS NULL"],

  ["SELECT tanggal AS waktu, 'Operasional' AS aktivitas, sku AS kode_ref, 
            CONCAT(nama, ' - ', keterangan) AS detail 
      FROM operasional WHERE deleted_at IS NULL"],

  ["SELECT tanggal_service AS waktu, 'Service' AS aktivitas, id_service AS kode_ref, 
            CONCAT(nama_barang, ' - ', keterangan) AS detail 
      FROM service WHERE deleted_at IS NULL"],

  ["SELECT tanggal_cicilan AS waktu, 'Cicilan' AS aktivitas, no_cicilan AS kode_ref, 
            CONCAT(nama_barang, ' - ', keterangan) AS detail 
      FROM cicilan WHERE deleted_at IS NULL"],

  ["SELECT tanggal AS waktu, 'Utilitas' AS aktivitas, id_utilitas AS kode_ref, 
            CONCAT(pembayaran, ' - ', keterangan) AS detail 
      FROM utilitas WHERE deleted_at IS NULL"],
];

foreach ($queries as [$sql]) {
  $res = $conn->query($sql);
  while ($row = $res->fetch_assoc()) {
    $log[] = $row;
  }
}

usort($log, function ($a, $b) {
  return strtotime($b['waktu']) <=> strtotime($a['waktu']);
});
