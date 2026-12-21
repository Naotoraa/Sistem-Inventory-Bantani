<?php
date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/../../config/session_boot.php';
// Memakai konfigurasi bersama agar ekspor mengikuti host database di lingkungan.
require_once '../../config/conn.php';
require_once '../../config/access_control.php';
app_require_admin($conn);
$koneksi = $conn;

if (isset($_POST['backup_excel'])) {
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        http_response_code(400);
        exit('Token keamanan tidak valid.');
    }

    // Buffer apa pun yang sudah terbentuk dibuang agar tidak ikut ke berkas unduhan.
    @set_time_limit(0);
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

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
                // Kolom kosong bernilai NULL; tanpa penyesuaian ini preg_replace
                // menerima null dan memicu peringatan Deprecated yang ikut tercetak
                // ke dalam berkas hasil ekspor.
                $cleaned_row = array_map(static function ($str) {
                    $str = (string) ($str ?? '');
                    $str = str_replace(["\t", "\r\n", "\r", "\n"], ['\t', '\n', '\n', '\n'], $str);
                    return $str;
                }, array_values($row));
                echo implode("\t", $cleaned_row) . "\r\n";
            }
            echo "\r\n\r\n";
        }
    }
    exit;
} else {
    header("Location: ../Menu/setting.php");
    exit;
}
