<?php
date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/../../config/session_boot.php';
// Memakai konfigurasi bersama agar ekspor mengikuti host database di lingkungan.
require_once '../../config/conn.php';
require_once '../../config/access_control.php';
app_require_admin($conn);
$koneksi = $conn;

if (isset($_POST['backup_excel'])) {
    // Mengekspor tabel transaksi persediaan yang tersedia pada aplikasi.
    $tabel_list = ['barang', 'barang_masuk', 'barang_keluar', 'barang_migrasi', 'barang_eror'];

    $filename = "backup_full_data_" . date('Y-m-d_H-i-s') . ".xls";

    header("Content-Type: application/vnd.ms-excel; charset=utf-8");
    header("Content-Disposition: attachment; filename=\"$filename\"");

    foreach ($tabel_list as $tabel) {
        $cek = mysqli_query($koneksi, "SHOW TABLES LIKE '$tabel'");
        if (mysqli_num_rows($cek) > 0) {

            echo "--- DATA TABEL: " . strtoupper($tabel) . " ---\r\n";

            $query = mysqli_query($koneksi, "SELECT * FROM `$tabel`");
            $flag = false;

            while ($row = mysqli_fetch_assoc($query)) {
                if (!$flag) {
                    echo implode("\t", array_keys($row)) . "\r\n";
                    $flag = true;
                }
                $cleaned_row = array_map(function ($str) {
                    $str = preg_replace("/\t/", "\\t", $str);
                    $str = preg_replace("/\r?\n/", "\\n", $str);
                    return $str;
                }, array_values($row));
                echo implode("\t", $cleaned_row) . "\r\n";
            }
            echo "\r\n\r\n";
        }
    }
    exit;
} else {
    header("Location: ../Setting/");
    exit;
}
