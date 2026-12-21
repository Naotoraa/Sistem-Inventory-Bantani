<?php
require_once __DIR__ . '/../../config/session_boot.php';

if (!isset($_SESSION['username'])) {
    header("Location: login.php?expired=1");
    exit();
}

require_once '../../config/conn.php';
require_once '../../config/access_control.php';
require_once '../../config/excel_import_schema.php';
require_once '../../config/excel_xlsx_helper.php';

$schemas = app_excel_import_schemas();
$moduleKey = trim((string) ($_GET['module'] ?? ''));

if ($moduleKey === '' || !isset($schemas[$moduleKey])) {
    http_response_code(400);
    exit('Modul template tidak ditemukan.');
}

$schema = $schemas[$moduleKey];
app_require_permission($conn, $schema['permission_module'], 'create');

app_excel_output_template($moduleKey, $schema, $conn);
