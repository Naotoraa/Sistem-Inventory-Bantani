<?php

date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/../../config/session_boot.php';
// Memakai konfigurasi bersama agar backup tersambung ke layanan database Podman yang sama.
require_once '../../config/conn.php';
require_once '../../config/access_control.php';
app_require_admin($conn);
$koneksi = $conn;

if (!isset($_POST['backup'])) {
    header('Location: ../Menu/setting.php');
    exit;
}

if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
    http_response_code(400);
    exit('Token keamanan tidak valid.');
}

/**
 * Mengubah satu nilai kolom menjadi literal SQL.
 *
 * Versi sebelumnya memakai `$nilai ? addslashes($nilai) : NULL`, sehingga nilai
 * yang bernilai palsu dalam PHP (NULL, string kosong, dan angka 0) sama-sama
 * berubah menjadi NULL lalu ditulis sebagai string kosong. Akibatnya kolom
 * tanggal dan angka terisi "" di berkas hasil backup dan ditolak MySQL ketika
 * dipulihkan. NULL juga diteruskan ke str_replace sehingga memicu peringatan
 * Deprecated yang ikut tercetak ke dalam berkas .sql.
 */
function app_backup_literal(?string $nilai, int $tipe, int $flags): string
{
    if ($nilai === null) {
        return 'NULL';
    }

    // Kolom biner ditulis heksadesimal supaya isinya tidak rusak.
    if (($flags & MYSQLI_BINARY_FLAG) && in_array($tipe, [
        MYSQLI_TYPE_TINY_BLOB,
        MYSQLI_TYPE_MEDIUM_BLOB,
        MYSQLI_TYPE_LONG_BLOB,
        MYSQLI_TYPE_BLOB,
    ], true)) {
        return $nilai === '' ? "''" : '0x' . bin2hex($nilai);
    }

    $angka = [
        MYSQLI_TYPE_TINY, MYSQLI_TYPE_SHORT, MYSQLI_TYPE_LONG, MYSQLI_TYPE_LONGLONG,
        MYSQLI_TYPE_INT24, MYSQLI_TYPE_FLOAT, MYSQLI_TYPE_DOUBLE, MYSQLI_TYPE_DECIMAL,
        MYSQLI_TYPE_NEWDECIMAL,
    ];
    if (in_array($tipe, $angka, true) && is_numeric($nilai)) {
        return $nilai;
    }

    global $koneksi;
    return "'" . $koneksi->real_escape_string($nilai) . "'";
}

$namaBerkas = $dbname . '_backup_' . date('Y-m-d_H-i-s') . '.sql';

// Backup tabel besar bisa memakan waktu, dan buffer apa pun yang sudah
// terbentuk harus dibuang agar tidak ikut masuk ke berkas unduhan.
@set_time_limit(0);
while (ob_get_level() > 0) {
    ob_end_clean();
}

header('Content-Type: application/sql; charset=utf-8');
header('Content-Transfer-Encoding: binary');
header('Content-Disposition: attachment; filename="' . $namaBerkas . '"');
header('Cache-Control: no-store');

echo "-- Skrip Backup Database Sistem Inventory Bantani\n";
echo '-- Basis data: ' . $dbname . "\n";
echo '-- Waktu Backup: ' . date('Y-m-d H:i:s') . " WIB\n\n";
echo "SET NAMES utf8mb4;\n";
echo "SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n";
echo "SET FOREIGN_KEY_CHECKS=0;\n\n";

// Tabel biasa dan view dipisah: view harus dibuat setelah semua tabel ada.
$tabel = [];
$view = [];
$daftar = mysqli_query($koneksi, 'SHOW FULL TABLES');
while ($baris = mysqli_fetch_row($daftar)) {
    if (strtoupper((string) $baris[1]) === 'VIEW') {
        $view[] = $baris[0];
    } else {
        $tabel[] = $baris[0];
    }
}

foreach ($tabel as $nama) {
    $aman = str_replace('`', '``', $nama);

    echo "DROP TABLE IF EXISTS `{$aman}`;\n";
    $skema = mysqli_fetch_row(mysqli_query($koneksi, "SHOW CREATE TABLE `{$aman}`"));
    echo $skema[1] . ";\n\n";

    $data = mysqli_query($koneksi, "SELECT * FROM `{$aman}`", MYSQLI_USE_RESULT);
    $kolom = mysqli_fetch_fields($data);
    $jumlahKolom = count($kolom);

    $daftarKolom = [];
    foreach ($kolom as $k) {
        $daftarKolom[] = '`' . str_replace('`', '``', $k->name) . '`';
    }
    $awalan = "INSERT INTO `{$aman}` (" . implode(', ', $daftarKolom) . ") VALUES\n";

    // Baris digabung per 100 agar berkasnya ringkas tetapi tetap mudah dibaca.
    $kumpulan = [];
    $adaData = false;
    while ($baris = mysqli_fetch_row($data)) {
        $nilai = [];
        for ($i = 0; $i < $jumlahKolom; $i++) {
            $nilai[] = app_backup_literal($baris[$i], $kolom[$i]->type, $kolom[$i]->flags);
        }
        $kumpulan[] = '(' . implode(',', $nilai) . ')';

        if (count($kumpulan) >= 100) {
            echo $awalan . implode(",\n", $kumpulan) . ";\n";
            $kumpulan = [];
            $adaData = true;
            flush();
        }
    }
    mysqli_free_result($data);

    if ($kumpulan !== []) {
        echo $awalan . implode(",\n", $kumpulan) . ";\n";
        $adaData = true;
    }
    if ($adaData) {
        echo "\n";
    }
}

foreach ($view as $nama) {
    $aman = str_replace('`', '``', $nama);
    echo "DROP VIEW IF EXISTS `{$aman}`;\n";
    $skema = mysqli_fetch_row(mysqli_query($koneksi, "SHOW CREATE VIEW `{$aman}`"));
    echo $skema[1] . ";\n\n";
}

echo "SET FOREIGN_KEY_CHECKS=1;\n";
exit;
