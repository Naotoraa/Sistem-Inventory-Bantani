<?php
require_once __DIR__ . '/../../config/session_boot.php';

if (!isset($_SESSION['username'])) {
    header("Location: login.php?expired=1");
    exit();
}

require_once '../../settings.php';
require_once '../../config/conn.php';
require_once '../../config/access_control.php';
require_once '../../config/excel_import_schema.php';
require_once '../../config/excel_xlsx_helper.php';
require_once '../../config/logic/logic_import_excel.php';

$allSchemas = app_excel_import_schemas();
$allowedSchemas = [];
foreach ($allSchemas as $key => $schema) {
    if (app_user_can($conn, $schema['permission_module'], 'create')) {
        $allowedSchemas[$key] = $schema;
    }
}

if (empty($allowedSchemas)) {
    http_response_code(403);
    exit('Anda tidak memiliki izin untuk mengimpor data.');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$selectedModule = (string) ($_POST['module'] ?? $_GET['module'] ?? array_key_first($allowedSchemas));
if (!isset($allowedSchemas[$selectedModule])) {
    $selectedModule = (string) array_key_first($allowedSchemas);
}

$duplicateMode = (string) ($_POST['duplicate_mode'] ?? 'skip');
if (!in_array($duplicateMode, ['skip', 'update'], true)) {
    $duplicateMode = 'skip';
}

$importResult = null;
$formError = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? null;
    if (!is_string($submittedToken) || !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
        http_response_code(400);
        exit('Token keamanan tidak valid.');
    }

    $targetSchema = $allowedSchemas[$selectedModule];
    app_require_permission($conn, $targetSchema['permission_module'], 'create');

    if (!isset($_FILES['excel_file']) || $_FILES['excel_file']['error'] !== UPLOAD_ERR_OK) {
        $formError = 'Silakan pilih file Excel (.xlsx) atau CSV (.csv) yang valid.';
    } else {
        $fileName = (string) $_FILES['excel_file']['name'];
        $tmpPath = (string) $_FILES['excel_file']['tmp_name'];
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        $parseError = null;
        $rows = app_excel_parse_file($tmpPath, $ext, $parseError);
        if ($rows === null) {
            $formError = $parseError ?? 'Gagal membaca isi file.';
        } else {
            $importResult = app_import_execute($conn, $selectedModule, $targetSchema, $rows, $duplicateMode);
        }
    }
}

$groupedSchemas = [];
foreach ($allowedSchemas as $key => $schema) {
    $groupedSchemas[$schema['group']][$key] = $schema;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Bantani - Import Excel</title>
    <link rel="icon" href="../../assets/img/Bantani 1.png" type="image/x-icon">
    <link rel="stylesheet" href="../../assets/css/style.css?v=11">
    <link rel="stylesheet" href="../../assets/css/dark_mode.css?v=27">
    <link rel="stylesheet" href="../../assets/css/Menu/setting.css?v=14">
    <link rel="stylesheet" href="../../assets/css/Partials/navbar.css?v=10">
    <link rel="stylesheet" href="../../assets/css/Partials/sidebar.css?v=9">
    <link rel="stylesheet" href="../../assets/css/Partials/footer.css?v=7">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
</head>

<body class="flex flex-col min-h-screen">
    <script src="../../assets/js/init_theme.js"></script>
    <div id="navbar-container"><?php include __DIR__ . '/../../partials/navbar.php'; ?></div>
    <div id="sidebar-placeholder"><?php include __DIR__ . '/../../partials/sidebar.php'; ?></div>

    <main class="content setting-container privilege-container">
        <?php
        $pageHeader = [
            'trail' => ['Bantani Inventory', 'Manajemen Data', 'Import Data Excel'],
            'title' => 'Import Data Excel',
            'strong' => 'Unggah',
            'lede' => 'data massal ke Inventory dan Expenses lewat template Excel.',
        ];
        include __DIR__ . '/../../partials/page_header.php';
        ?>

        <?php if ($formError !== null): ?>
            <div class="alert alert-danger" role="alert">
                <i class="fa-solid fa-circle-exclamation me-2"></i><?= htmlspecialchars($formError, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <?php if ($importResult !== null): ?>
            <div class="alert <?= empty($importResult['errors']) ? 'alert-success' : 'alert-warning' ?>" role="status">
                <strong>Hasil Import (<?= htmlspecialchars($allowedSchemas[$selectedModule]['label'], ENT_QUOTES, 'UTF-8') ?>):</strong>
                Total baris diproses: <strong><?= (int) $importResult['total'] ?></strong> |
                Ditambahkan: <strong><?= (int) $importResult['inserted'] ?></strong> |
                Diperbarui: <strong><?= (int) $importResult['updated'] ?></strong> |
                Dilewati: <strong><?= (int) $importResult['skipped'] ?></strong>.
                <?php if (!empty($importResult['errors'])): ?>
                    <ul class="mt-2 mb-0 ps-3">
                        <?php foreach (array_slice($importResult['errors'], 0, 15) as $err): ?>
                            <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
                        <?php endforeach; ?>
                        <?php if (count($importResult['errors']) > 15): ?>
                            <li><em>...dan <?= count($importResult['errors']) - 15 ?> catatan lainnya.</em></li>
                        <?php endif; ?>
                    </ul>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <section class="card-setting privilege-card">
            <div class="setting-section-heading">
                <span class="setting-icon" aria-hidden="true"><i class="fas fa-file-excel"></i></span>
                <div class="setting-section-copy">
                    <h2>1. Download Template Excel</h2>
                    <p>Setiap template sudah berisi header kolom yang sesuai tabel database, contoh pengisian, dan sheet Panduan.</p>
                </div>
            </div>

            <div class="row g-3">
                <?php foreach ($groupedSchemas as $groupName => $items): ?>
                    <div class="col-md-6">
                        <div class="p-3 border rounded h-100">
                            <h3 class="h6 fw-bold mb-3"><?= htmlspecialchars($groupName, ENT_QUOTES, 'UTF-8') ?></h3>
                            <div class="d-grid gap-2">
                                <?php foreach ($items as $key => $item): ?>
                                    <a href="download_template.php?module=<?= urlencode($key) ?>"
                                        class="btn btn-outline-success btn-sm text-start d-flex justify-content-between align-items-center">
                                        <span><i class="fa-solid fa-download me-2"></i><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <small class="text-muted">.xlsx</small>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="card-setting privilege-card">
            <div class="setting-section-heading">
                <span class="setting-icon" aria-hidden="true"><i class="fas fa-upload"></i></span>
                <div class="setting-section-copy">
                    <h2>2. Upload &amp; Import Data</h2>
                    <p>Pilih modul tujuan dan unggah file `.xlsx` atau `.csv` yang sudah diisi sesuai template.</p>
                </div>
            </div>

            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="import-module" class="form-label">Modul Tujuan</label>
                        <select id="import-module" name="module" class="form-select" required>
                            <?php foreach ($groupedSchemas as $groupName => $items): ?>
                                <optgroup label="<?= htmlspecialchars($groupName, ENT_QUOTES, 'UTF-8') ?>">
                                    <?php foreach ($items as $key => $item): ?>
                                        <option value="<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>" <?= $selectedModule === $key ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="duplicate-mode" class="form-label">Jika ID / SKU Sudah Ada</label>
                        <select id="duplicate-mode" name="duplicate_mode" class="form-select">
                            <option value="skip" <?= $duplicateMode === 'skip' ? 'selected' : '' ?>>Lewati baris yang sudah ada</option>
                            <option value="update" <?= $duplicateMode === 'update' ? 'selected' : '' ?>>Perbarui data yang sudah ada</option>
                        </select>
                    </div>

                    <div class="col-12">
                        <label for="excel-file" class="form-label">File Excel / CSV (.xlsx atau .csv)</label>
                        <input id="excel-file" type="file" name="excel_file" class="form-control" accept=".xlsx,.csv" required>
                    </div>
                </div>

                <div class="mt-3 p-3 bg-light border rounded" id="schema-preview-box">
                    <div class="small fw-semibold mb-2">Kolom pada template modul terpilih:</div>
                    <div class="d-flex flex-wrap gap-2" id="schema-columns-list"></div>
                </div>

                <div class="setting-actions mt-4">
                    <button type="submit" class="btn btn-success">
                        <i class="fa-solid fa-file-import me-1"></i> Mulai Import Data
                    </button>
                </div>
            </form>
        </section>
    </main>

    <footer class="footer-container py-20 px-4 text-white">
        <div id="footer-placeholder"><?php include __DIR__ . '/../../partials/footer.html'; ?></div>
    </footer>
    <script src="../../assets/js/global_theme.js"></script>
    <script src="../../assets/js/Setting/change_theme.js?v=2"></script>
    <script>
    (function() {
        const schemaColumns = <?= json_encode(array_map(function ($schema) {
            $cols = [];
            foreach ($schema['columns'] as $colKey => $meta) {
                $cols[] = ['name' => $colKey, 'required' => $meta['required']];
            }
            return $cols;
        }, $allowedSchemas), JSON_UNESCAPED_UNICODE) ?>;

        const selectEl = document.getElementById('import-module');
        const listEl = document.getElementById('schema-columns-list');

        function renderColumns() {
            const cols = schemaColumns[selectEl.value] || [];
            listEl.innerHTML = cols.map(c =>
                `<span class="badge ${c.required ? 'text-bg-success' : 'text-bg-secondary'}">${c.name}${c.required ? ' *' : ''}</span>`
            ).join('');
        }

        selectEl.addEventListener('change', renderColumns);
        renderColumns();
    })();
    </script>
</body>

</html>
