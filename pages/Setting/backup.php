<?php

date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/../../config/session_boot.php';
// Memakai konfigurasi bersama agar backup tersambung ke layanan database Podman yang sama.
require_once '../../config/conn.php';
require_once '../../config/access_control.php';
app_require_admin($conn);
$koneksi = $conn;

if (isset($_POST['backup'])) {

    $sql_script = "";
    $sql_script .= "-- Skrip Backup Database Sistem Inventory Bantani\n";
    $sql_script .= "-- Waktu Backup: " . date('Y-m-d H:i:s') . "\n\n";
    $sql_script .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

    $tables = array();
    $result = mysqli_query($koneksi, "SHOW TABLES");
    while ($row = mysqli_fetch_row($result)) {
        $tables[] = $row[0];
    }

    foreach ($tables as $table) {
        $sql_script .= "DROP TABLE IF EXISTS `$table`;\n";
        $result_create = mysqli_query($koneksi, "SHOW CREATE TABLE `$table`");
        $row_create = mysqli_fetch_row($result_create);
        $sql_script .= $row_create[1] . ";\n\n";
        $result_data = mysqli_query($koneksi, "SELECT * FROM `$table`");
        $column_count = mysqli_num_fields($result_data);

        for ($i = 0; $i < $column_count; $i++) {
            while ($row_data = mysqli_fetch_row($result_data)) {
                $sql_script .= "INSERT INTO `$table` VALUES(";
                for ($j = 0; $j < $column_count; $j++) {
                    $row_data[$j] = $row_data[$j] ? addslashes($row_data[$j]) : NULL;
                    $row_data[$j] = str_replace("\n", "\\n", $row_data[$j]);

                    if (isset($row_data[$j])) {
                        $sql_script .= '"' . $row_data[$j] . '"';
                    } else {
                        $sql_script .= '""';
                    }
                    if ($j < ($column_count - 1)) {
                        $sql_script .= ',';
                    }
                }
                $sql_script .= ");\n";
            }
        }
        $sql_script .= "\n";
    }
    $sql_script .= "SET FOREIGN_KEY_CHECKS=1;\n";

    $backup_file_name = $dbname . '_backup_' . date('Y-m-d_H-i-s') . '.sql';

    header('Content-Type: application/octet-stream');
    header("Content-Transfer-Encoding: Binary");
    header("Content-disposition: attachment; filename=\"" . $backup_file_name . "\"");
    echo $sql_script;
    exit;
} else {

    header("Location: ../Setting/");
    exit;
}
