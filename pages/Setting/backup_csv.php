<?php
date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/../../config/session_boot.php';
// Memakai konfigurasi bersama agar ekspor mengikuti host database di lingkungan.
require_once '../../config/conn.php';
require_once '../../config/access_control.php';
app_require_admin($conn);
$koneksi = $conn;

if (isset($_POST['backup_csv'])) {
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

    $filename = "backup_full_data_" . date('Y-m-d_H-i-s') . ".csv";

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $output = fopen('php://output', 'w');

    foreach ($tabel_list as $tabel) {
        // Cek apakah tabel ada di database
        $cek = mysqli_query($koneksi, "SHOW TABLES LIKE '$tabel'");
        if (mysqli_num_rows($cek) > 0) {

            // Bikin judul pemisah antar tabel
            fputcsv($output, ["--- DATA TABEL: " . strtoupper($tabel) . " ---"]);

            $query = mysqli_query($koneksi, "SELECT * FROM `$tabel`");
            $fields = mysqli_fetch_fields($query);

            // Header kolom
            $header = [];
            foreach ($fields as $field) {
                $header[] = strtoupper($field->name);
            }
            fputcsv($output, $header);

            // Isi data. NULL ditulis kosong supaya tidak memicu peringatan
            // Deprecated pada PHP 8.4 sekaligus terbaca rapi di Excel.
            while ($row = mysqli_fetch_assoc($query)) {
                fputcsv($output, array_map(static fn($nilai) => $nilai ?? '', $row));
            }

            // Baris kosong sebagai jarak ke tabel berikutnya
            fputcsv($output, []);
            fputcsv($output, []);
        }
    }
    fclose($output);
    exit;
} else {
    header("Location: ../Menu/setting.php");
    exit;
}
