<?php
require_once __DIR__ . '/../../config/session_boot.php';
header('Content-Type: application/json; charset=UTF-8');

if (!isset($_SESSION['username'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Sesi login telah berakhir. Silakan login ulang.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metode permintaan tidak valid.']);
    exit();
}

require_once '../../config/conn.php';
require_once '../../config/access_control.php';
require_once '../../config/excel_import_schema.php';
require_once '../../config/excel_xlsx_helper.php';
require_once '../../config/logic/logic_import_excel.php';

$submittedToken = $_POST['csrf_token'] ?? null;
if (!is_string($submittedToken) || !hash_equals($_SESSION['csrf_token'] ?? '', $submittedToken)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Token keamanan tidak valid.']);
    exit();
}

$schemas = app_excel_import_schemas();
$moduleKey = trim((string) ($_POST['module'] ?? ''));
if ($moduleKey === '' || !isset($schemas[$moduleKey])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Modul import tidak ditemukan.']);
    exit();
}

$schema = $schemas[$moduleKey];
if (!app_user_can($conn, $schema['permission_module'], 'create')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Anda tidak memiliki izin untuk mengimpor data ke modul ini.']);
    exit();
}

$duplicateMode = (string) ($_POST['duplicate_mode'] ?? 'skip');
if (!in_array($duplicateMode, ['skip', 'update', 'preview'], true)) {
    $duplicateMode = 'skip';
}

if (!isset($_FILES['excel_file']) || $_FILES['excel_file']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Silakan pilih file Excel (.xlsx) atau CSV (.csv) yang valid.']);
    exit();
}

$fileName = (string) $_FILES['excel_file']['name'];
$tmpPath = (string) $_FILES['excel_file']['tmp_name'];
$ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

$parseError = null;
$rows = app_excel_parse_file($tmpPath, $ext, $parseError);
if ($rows === null) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $parseError ?? 'Gagal membaca isi file.']);
    exit();
}

$summary = app_import_execute($conn, $moduleKey, $schema, $rows, $duplicateMode);

echo json_encode([
    'success' => ($summary['inserted'] > 0 || $summary['updated'] > 0 || empty($summary['errors'])),
    'summary' => $summary,
]);
