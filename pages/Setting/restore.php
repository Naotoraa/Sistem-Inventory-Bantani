<?php
require_once __DIR__ . '/../../config/session_boot.php';
// Memakai koneksi bersama agar pemulihan database memakai pengaturan Podman yang sama.
require_once '../../config/conn.php';
require_once '../../config/access_control.php';
app_require_admin($conn);

if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
    http_response_code(400);
    exit('Token keamanan tidak valid.');
}

if (!isset($_POST['restore'])) {
    header("Location: ../Menu/setting.php");
    exit;
}

if (
    !isset($_FILES['file_sql']) ||
    $_FILES['file_sql']['error'] !== UPLOAD_ERR_OK ||
    strtolower(pathinfo($_FILES['file_sql']['name'], PATHINFO_EXTENSION)) !== 'sql'
) {
    header("Location: ../Menu/setting.php?status=restore_invalid");
    exit;
}

$sql_query = file_get_contents($_FILES['file_sql']['tmp_name']);
if ($sql_query === false || trim($sql_query) === '') {
    header("Location: ../Menu/setting.php?status=restore_invalid");
    exit;
}

$restored = false;

try {
    if (mysqli_multi_query($conn, $sql_query)) {
        $restored = true;

        do {
            if ($result = mysqli_store_result($conn)) {
                mysqli_free_result($result);
            }

            if (mysqli_more_results($conn) && !mysqli_next_result($conn)) {
                $restored = false;
                break;
            }
        } while (mysqli_more_results($conn));
    }
} catch (mysqli_sql_exception $exception) {
    error_log("Database restore failed: " . $exception->getMessage());
}

if (!$restored && mysqli_errno($conn)) {
    error_log("Database restore failed: " . mysqli_error($conn));
}

header("Location: ../Menu/setting.php?status=" . ($restored ? "restored" : "restore_error"));
exit;
