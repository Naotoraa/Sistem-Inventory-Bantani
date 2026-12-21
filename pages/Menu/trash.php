<?php
require_once __DIR__ . '/../../config/session_boot.php';
require_once '../../settings.php';
require_once '../../config/conn.php';
require_once '../../config/access_control.php';
require_once '../../config/search.php';
app_require_permission($conn, 'trash', 'view');

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Isi Trash dihapus permanen oleh event MySQL `bersihkan_trash_30_hari`
// setelah melewati batas ini. Angkanya dipakai ulang untuk hitungan mundur
// yang ditampilkan di tabel, jadi keduanya tidak bisa berbeda.
const APP_TRASH_RETENTION_DAYS = 30;

$trashSources = [
    'barang' => [
        'label' => 'Barang',
        'key' => 'id_barang',
        'summary' => "CONCAT(id_barang, ' - ', nama_barang, ' (', kategori, ')')",
    ],
    'barang_masuk' => [
        'label' => 'Barang Masuk',
        'key' => 'id',
        'summary' => "CONCAT(id_barang, ' - Qty ', qty, ', ', tanggal_masuk)",
        'linked' => true,
    ],
    'barang_keluar' => [
        'label' => 'Barang Keluar',
        'key' => 'id',
        'summary' => "CONCAT(id_barang, ' - Qty ', qty, ', ', tanggal_keluar)",
        'linked' => true,
    ],
    'barang_migrasi' => [
        'label' => 'Barang Migrasi',
        'key' => 'id',
        'summary' => "CONCAT(id_barang, ' - Qty ', qty, ', ', tanggal)",
        'linked' => true,
    ],
    'barang_eror' => [
        'label' => 'Barang Error',
        'key' => 'id',
        'summary' => "CONCAT(id_barang, ' - Qty ', qty, ', ', tanggal)",
        'linked' => true,
    ],
    'operasional' => [
        'label' => 'Operasional',
        'key' => 'sku',
        'summary' => "CONCAT(sku, ' - ', nama, ', ', tanggal)",
    ],
    'service' => [
        'label' => 'Service',
        'key' => 'id_service',
        'summary' => "CONCAT(id_service, ' - ', COALESCE(nama_barang, ''), ', ', tanggal_service)",
    ],
    'cicilan' => [
        'label' => 'Cicilan',
        'key' => 'id_cicilan',
        'summary' => "CONCAT(no_cicilan, ' - ', nama_barang, ', ', tanggal_cicilan)",
    ],
    'utilitas' => [
        'label' => 'Utilitas',
        'key' => 'id_utilitas',
        'summary' => "CONCAT(id_utilitas, ' - ', pembayaran, ', ', tanggal)",
    ],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'restore') {
    app_require_permission($conn, 'trash', 'restore');
    $submittedToken = $_POST['csrf_token'] ?? null;
    if (!is_string($submittedToken) || !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
        http_response_code(400);
        exit('Token keamanan tidak valid.');
    }

    $table = $_POST['entity'] ?? '';
    $recordKey = trim((string) ($_POST['record_key'] ?? ''));
    if (!isset($trashSources[$table]) || $recordKey === '') {
        header('Location: trash.php?status=invalid');
        exit;
    }

    $keyColumn = $trashSources[$table]['key'];
    $conn->begin_transaction();
    try {
        $select = $conn->prepare("SELECT deleted_at FROM `$table` WHERE `$keyColumn` = ? AND deleted_at IS NOT NULL");
        $select->bind_param('s', $recordKey);
        $select->execute();
        $select->bind_result($deletedAt);
        $recordFound = $select->fetch();
        $select->close();
        if (!$recordFound) {
            throw new RuntimeException('Trash record was not found.');
        }

        if ($table === 'barang') {
            foreach (['barang_masuk', 'barang_keluar', 'barang_migrasi', 'barang_eror'] as $linkedTable) {
                $restoreLinked = $conn->prepare("UPDATE `$linkedTable` SET deleted_at = NULL, deleted_by = NULL WHERE id_barang = ? AND deleted_at = ?");
                $restoreLinked->bind_param('ss', $recordKey, $deletedAt);
                $restoreLinked->execute();
                $restoreLinked->close();
            }
        } elseif (!empty($trashSources[$table]['linked'])) {
            $parent = $conn->prepare("SELECT deleted_at FROM barang WHERE id_barang = ?");
            $parent->bind_param('s', $recordKey);
            $parent->execute();
            $parent->bind_result($parentDeletedAt);
            $parentExists = $parent->fetch();
            $parent->close();
            if ($parentExists && $parentDeletedAt !== null) {
                throw new RuntimeException('Restore the parent stock item first.');
            }
        }

        // deleted_by ikut dikosongkan: setelah dipulihkan, datanya bukan lagi
        // data terhapus, jadi catatan penghapusnya tidak boleh tertinggal.
        $restore = $conn->prepare("UPDATE `$table` SET deleted_at = NULL, deleted_by = NULL WHERE `$keyColumn` = ? AND deleted_at IS NOT NULL");
        $restore->bind_param('s', $recordKey);
        $restore->execute();
        if ($restore->affected_rows !== 1) {
            $restore->close();
            throw new RuntimeException('Trash record could not be restored.');
        }
        $restore->close();

        $conn->commit();
        header('Location: trash.php?status=restored');
        exit;
    } catch (Throwable $exception) {
        $conn->rollback();
        error_log('Failed to restore trash record: ' . $exception->getMessage());
        header('Location: trash.php?status=restore_error');
        exit;
    }
}

$search = app_search_text($_GET['cari'] ?? '');
// Penyaring modul: isinya mengikuti daftar sumber di atas, jadi tidak ada
// pilihan yang tidak punya tabelnya.
$moduleOptions = ['' => 'Semua Modul'];
foreach ($trashSources as $table => $source) {
    $moduleOptions[$table] = $source['label'];
}
$selectedModule = app_search_text($_GET['modul'] ?? '', 30);
if (!isset($trashSources[$selectedModule])) {
    $selectedModule = '';
}

$unionQueries = [];
$queryTypes = '';
$queryValues = [];
foreach ($trashSources as $table => $source) {
    if ($selectedModule !== '' && $selectedModule !== $table) {
        continue;
    }
    $tableName = $conn->real_escape_string($table);
    $label = $conn->real_escape_string($source['label']);
    $keyColumn = $conn->real_escape_string($source['key']);
    $sql = "SELECT '{$tableName}' AS entity, '{$label}' AS label,
                   CAST(`{$keyColumn}` AS CHAR) AS record_key, deleted_at, deleted_by,
                   DATEDIFF(DATE(deleted_at) + INTERVAL " . APP_TRASH_RETENTION_DAYS . " DAY, CURDATE()) AS sisa_hari,
                   {$source['summary']} AS summary
            FROM `{$tableName}` WHERE deleted_at IS NOT NULL";
    if (!empty($source['linked'])) {
        $sql .= " AND NOT EXISTS (
                    SELECT 1 FROM barang parent
                    WHERE parent.id_barang = `{$tableName}`.id_barang
                      AND parent.deleted_at = `{$tableName}`.deleted_at
                  )";
    }
    if ($search !== '') {
        // Nama penghapus ikut dicari supaya riwayatnya bisa disaring per orang.
        $sql .= " AND (LOWER({$source['summary']}) LIKE LOWER(?) OR LOWER(COALESCE(deleted_by, '')) LIKE LOWER(?))";
        $queryTypes .= 'ss';
        $queryValues[] = '%' . $search . '%';
        $queryValues[] = '%' . $search . '%';
    }
    $unionQueries[] = $sql;
}

$searchPage = app_search_paginate(
    $conn,
    implode(' UNION ALL ', $unionQueries),
    'ORDER BY deleted_at DESC, entity ASC, record_key ASC',
    $queryTypes,
    $queryValues,
    app_search_page_number($_GET['page'] ?? 1)
);
$trashRows = $searchPage['result'];
$searchStatusMessage = app_search_result_message($searchPage['total'], $search !== '' || $selectedModule !== '');

$statusMessages = [
    'restored' => ['success', 'Data berhasil dipulihkan.'],
    'restore_error' => ['warning', 'Data belum dapat dipulihkan. Coba pulihkan barang induk terlebih dahulu jika riwayat barang terkait.'],
    'invalid' => ['warning', 'Permintaan pemulihan tidak valid.'],
];
$status = $_GET['status'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Bantani - Trash</title>
    <link rel="icon" href="../../assets/img/Bantani 1.png" type="image/x-icon">
    <link rel="stylesheet" href="../../assets/css/style.css?v=11">
    <link rel="stylesheet" href="../../assets/css/dark_mode.css?v=27">
    <link rel="stylesheet" href="../../assets/css/Menu/setting.css?v=15">
    <link rel="stylesheet" href="../../assets/css/Partials/navbar.css?v=10">
    <link rel="stylesheet" href="../../assets/css/Partials/sidebar.css?v=9">
    <link rel="stylesheet" href="../../assets/css/Partials/footer.css?v=7">
    <link rel="stylesheet" href="../../assets/css/Opsional/pagination.css?v=2">
    <link rel="stylesheet" href="../../assets/css/Operations/live-search.css?v=2">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
</head>
<body class="flex flex-col min-h-screen">
    <script src="../../assets/js/init_theme.js"></script>
    <div id="navbar-container"><?php include __DIR__ . '/../../partials/navbar.php'; ?></div>
    <div id="sidebar-placeholder"><?php include __DIR__ . '/../../partials/sidebar.php'; ?></div>

    <main class="content setting-container trash-container">
        <?php
        $pageHeader = [
            'trail' => ['Bantani Inventory', 'Trash'],
            'title' => 'Trash',
            'strong' => 'Pulihkan',
            'lede' => 'data yang terhapus sebelum hangus; isi Trash dihapus permanen setelah ' . APP_TRASH_RETENTION_DAYS . ' hari.',
        ];
        include __DIR__ . '/../../partials/page_header.php';
        ?>

        <?php if (isset($statusMessages[$status])): ?>
            <div class="alert alert-<?= $statusMessages[$status][0] ?>" role="status">
                <?= htmlspecialchars($statusMessages[$status][1], ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <section class="card-setting privilege-card">
            <div class="setting-section-heading">
                <span class="setting-icon" aria-hidden="true"><i class="fa-solid fa-trash-can-arrow-up"></i></span>
                <div class="setting-section-copy">
                    <h2>Data Terhapus</h2>
                    <p id="search-status" data-search-status role="status" aria-live="polite">
                        <?= htmlspecialchars($searchStatusMessage, ENT_QUOTES, 'UTF-8') ?>
                    </p>
                </div>
            </div>

            <?php
            // Toolbar yang sama dengan halaman lain: satu gaya, satu perilaku.
            // Halaman ini tidak punya penyaring periode, jadi hanya kolom
            // pencarian dan penyaring modulnya yang tampil.
            $filterConfig = [
                'action' => 'trash.php',
                'search_value' => $search,
                'search_placeholder' => 'Cari data terhapus...',
                'live_results' => '#trash-results',
                'live_pagination' => '#trash-pagination',
                'live_status' => '#search-status',
                'inline_filters' => [
                    [
                        'name' => 'modul',
                        'label' => 'Modul',
                        'value' => $selectedModule,
                        'icon' => 'fa-layer-group',
                        'placeholder' => 'Semua Modul',
                        'options' => $moduleOptions,
                    ],
                ],
            ];
            include __DIR__ . '/../../partials/filter_toolbar.php';
            ?>

            <h2 class="table-heading">Data Terhapus</h2>

            <div class="table-responsive">
                <table class="table trash-table align-middle">
                    <thead><tr><th>Modul</th><th>Data</th><th>Dihapus pada</th><th>Dihapus oleh</th><th>Hangus dalam</th><th>Aksi</th></tr></thead>
                    <tbody id="trash-results">
                    <?php if ($trashRows->num_rows === 0): ?>
                        <tr><td colspan="6" class="text-center py-4">Trash kosong.</td></tr>
                    <?php else: ?>
                        <?php while ($row = $trashRows->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['label'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($row['summary'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($row['deleted_at'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <?php if (($row['deleted_by'] ?? '') !== ''): ?>
                                        <?= htmlspecialchars($row['deleted_by'], ENT_QUOTES, 'UTF-8') ?>
                                    <?php else: ?>
                                        <span class="text-muted">Tidak tercatat</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php $sisa = (int) $row['sisa_hari']; ?>
                                    <?php if ($sisa <= 0): ?>
                                        <span class="trash-expiry is-urgent">Hari ini</span>
                                    <?php else: ?>
                                        <span class="trash-expiry <?= $sisa <= 7 ? 'is-urgent' : '' ?>">
                                            <?= $sisa ?> hari
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (app_user_can($conn, 'trash', 'restore')): ?>
                                        <form method="post">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="action" value="restore">
                                            <input type="hidden" name="entity" value="<?= htmlspecialchars($row['entity'], ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="record_key" value="<?= htmlspecialchars($row['record_key'], ENT_QUOTES, 'UTF-8') ?>">
                                            <button type="submit" class="btn btn-success btn-sm">
                                                <i class="fa-solid fa-rotate-left me-1" aria-hidden="true"></i>Pulihkan
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted">Tidak diizinkan</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="pagination" id="trash-pagination">
                <?= app_search_pagination_html($searchPage['page'], $searchPage['total_pages']) ?>
            </div>
        </section>
    </main>

    <footer class="footer-container py-20 px-4 text-white">
        <div id="footer-placeholder"><?php include __DIR__ . '/../../partials/footer.html'; ?></div>
    </footer>
    <script src="../../assets/js/Opsional/live_search.js?v=6"></script>
    <script src="../../assets/js/global_theme.js"></script>
    <script src="../../assets/js/Setting/change_theme.js?v=2"></script>
</body>
</html>
