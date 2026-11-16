<?php require_once '../../settings.php'; ?>
<?php
include '../../config/conn.php';
require_once '../../config/search.php';
include '../../config/logic/logic_services.php';
require '../../config/clear_cache.php';
$searchKeyword = app_search_text($_GET['cari'] ?? '');
$selectedMonth = app_search_text($_GET['bulan'] ?? '', 7);
if ($selectedMonth !== '' && app_search_month_range($selectedMonth) === null) {
    $selectedMonth = '';
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Bantani - Service </title>
    <link rel="icon" href="../../assets/img/Bantani 1.png" type="image/x-icon">

    <link rel="stylesheet" href="../../assets/css/style.css?v=3">
    <link rel="stylesheet" href="../../assets/css/dark_mode.css?v=5">
    <link rel="stylesheet" href="../../assets/css/Menu/expenses.css">
    <link rel="stylesheet" href="../../assets/css/Partials/navbar.css?v=4">
    <link rel="stylesheet" href="../../assets/css/Partials/sidebar.css?v=4">
    <link rel="stylesheet" href="../../assets/css/Partials/footer.css?v=4">
    <link rel="stylesheet" href="../../assets/css/Opsional/pagination.css">
    <link rel="stylesheet" href="../../assets/css/Operations/live-search.css?v=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/operations-ui.css?v=4">
</head>

<body class="flex flex-col min-h-screen operations-page">

    <script src="../../assets/js/init_theme.js"></script>

    <div id="navbar-container"></div>
    <div id="sidebar-placeholder"></div>


    <div class="content">
        <h2 class="table-title">Pencatatan Biaya Service</h2>
        <h4 class="sub-title">Menu Untuk Manajemen & Form data Biaya Service</h4>
        <section class="card operation-card">
            <form method="get" class="search" action="services.php" data-live-search
                data-search-results="#tabel-data" data-search-pagination="#pagination-barang"
                data-search-status-selector="#search-status">
                <div class="search-wrapper">
                    <div class="search-container">
                        <i class="fas fa-search"></i>
                        <input type="text" class="search-bar" name="cari"
                            value="<?= htmlspecialchars($searchKeyword, ENT_QUOTES, 'UTF-8') ?>"
                            placeholder="Cari barang...">
                        <img src="../../assets/img/Bantani 1.png" alt="Logo Bantani">
                    </div>

                    <div class="month-input-wrapper" onclick="document.getElementById('bulan').showPicker()">
                        <span class="month-filter-placeholder" <?= $selectedMonth !== '' ? 'hidden' : '' ?>>Periode Bulan</span>
                        <input type="month" id="bulan" name="bulan"
                            value="<?= htmlspecialchars($selectedMonth, ENT_QUOTES, 'UTF-8') ?>" placeholder="Periode Bulan"
                            aria-label="Periode Bulan" title="Periode Bulan"
                            onchange="this.form.requestSubmit()" class="tanggal-bar">
                    </div>
                </div>
            </form>

            <table id="Table">
                <thead id="tabel-expenses">
                    <tr>
                        <th style="text-align: center;">No</th>
                        <th style="text-align: center;">ID Service</th>
                        <th style="text-align: center;">Nama Barang</th>
                        <th style="text-align: center;">Keterangan</th>
                        <th style="text-align: center;">Tanggal Service</th>
                        <th style="text-align: center;">Biaya</th>
                        <th style="text-align: center;">Aksi</th>
                    </tr>
                </thead>
                <tbody id="tabel-data">
                    <?php
                    $conditions = ["deleted_at IS NULL"];
                    $queryTypes = '';
                    $queryValues = [];
                    if ($searchKeyword !== '') {
                        $conditions[] = "(LOWER(id_service) LIKE LOWER(?) OR LOWER(nama_barang) LIKE LOWER(?) OR LOWER(keterangan) LIKE LOWER(?))";
                        $pattern = '%' . $searchKeyword . '%';
                        $queryTypes .= 'sss';
                        array_push($queryValues, $pattern, $pattern, $pattern);
                    }
                    $monthRange = app_search_month_range($selectedMonth);
                    if ($monthRange !== null) {
                        $conditions[] = "tanggal_service >= ? AND tanggal_service < ?";
                        $queryTypes .= 'ss';
                        array_push($queryValues, $monthRange[0], $monthRange[1]);
                    }

                    $baseSql = "SELECT * FROM service WHERE " . implode(' AND ', $conditions);
                    $searchPage = app_search_paginate(
                        $conn,
                        $baseSql,
                        'ORDER BY id_service DESC',
                        $queryTypes,
                        $queryValues,
                        app_search_page_number($_GET['page'] ?? 1)
                    );
                    $result = $searchPage['result'];
                    $searchStatusMessage = app_search_result_message(
                        $searchPage['total'],
                        $searchKeyword !== '' || $selectedMonth !== ''
                    );

                    if ($result->num_rows > 0) {
                        $no = (($searchPage['page'] - 1) * $searchPage['page_size']) + 1;
                        foreach ($result as $row): ?>
                            <tr>
                                <td style="text-align: center;"><?= $no++; ?></td>
                                <td><?= htmlspecialchars($row['id_service']) ?></td>
                                <td><?= htmlspecialchars($row['nama_barang']) ?></td>
                                <td><?= htmlspecialchars($row['keterangan']) ?></td>
                                <td><?= htmlspecialchars($row['tanggal_service']) ?></td>
                                <td>Rp <?= number_format($row['biaya_service'], 0, ',', '.') ?></td>
                                <td style="text-align: center;">
                                    <?php if (app_user_can($conn, 'expenses', 'delete')): ?>
                                    <button type="button" data-link="?hapus_data=<?= $row['id_service'] ?>" class="delete-btn">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                    <?php endif; ?>

                                    <button type="button" data-link="?update_row=<?= $row['id_service'] ?>#form_edit_insert"
                                        class="edit-btn">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                </td>
                            </tr>
                    <?php endforeach;
                    } else {
                        echo "<tr><td colspan='7' style='text-align: center;'>Tidak ada data.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
            <p id="search-status" data-search-status role="status" aria-live="polite">
                <?= htmlspecialchars($searchStatusMessage, ENT_QUOTES, 'UTF-8') ?>
            </p>

            <div class="table-bottom-container">
                <div class="under_table">
                    <button type="button" class="pdf">
                        <i class="fas fa-file-pdf"></i> Export to PDF
                    </button>
                </div>
                <div class="pagination" id="pagination-barang">
                    <?= app_search_pagination_html($searchPage['page'], $searchPage['total_pages']) ?>
                </div>
            </div>
        </section>

        <section class="form-container card operation-form-card" id="form_edit_insert">
            <h2 class="table-title" id="table-title-form">
                Form <?= isset($data_update) ? 'Update' : 'Input'; ?> Biaya Service
            </h2>
            <?php
            if (!isset($data_update)) {
                $random = rand(10, 99);
                $timestamp = time();
                $newID = 'SV' . substr($timestamp, -3) . $random;
            }
            ?>

            <form action="services.php" method="POST">
                <input type="hidden" name="action" value="<?= isset($data_update) ? 'update' : 'insert' ?>">
                <input type="hidden" name="id" value="<?= isset($data_update) ? $data_update['id_service'] : '0' ?>">

                <div class="form-group-card">
                    <label for="id_service">ID Service</label>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-barcode"></i>
                        <input type="text" name="id_service" id="id_service" required readonly
                            value="<?= isset($data_update) ? $data_update['id_service'] : '' ?>"
                            placeholder="Terisi otomatis setelah tanggal & nama" style="flex: 1;">
                        <button type="button" id="generateIDBtn" class="generateBtn"
                            style="padding: 10px 10px; border-radius: 6px; cursor: pointer;"
                            <?= isset($data_update) ? 'disabled' : '' ?>>
                            Generate Ulang
                        </button>
                    </div>
                </div>

                <div class="form-group-card" onclick="document.getElementById('tanggal_service').showPicker?.()"
                    style="cursor: pointer;">
                    <label for="tanggal_service">Tanggal Service</label>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-calendar-alt" style="pointer-events: none;"></i>
                        <input type="date" name="tanggal_service"
                            value="<?= isset($data_update) ? $data_update['tanggal_service'] : ''; ?>"
                            id="tanggal_service" required style="flex: 1; pointer-events: auto;">
                    </div>
                </div>

                <div class="form-group-card">
                    <label for="nama_barang">Nama Barang</label>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-box"></i>
                        <input type="text" name="nama_barang" id="nama_barang"
                            value="<?= isset($data_update) ? $data_update['nama_barang'] : ''; ?>"
                            placeholder="Contoh: Motor, Printer" required style="flex: 1;">
                    </div>
                </div>

                <div class="form-group-card">
                    <label for="keterangan">Keterangan</label>
                    <i class="fas fa-file-alt"></i>
                    <textarea name="keterangan" id="keterangan" rows="3" required
                        placeholder="Contoh: Ganti oli, bersihkan AC, instal ulang, dll"><?= isset($data_update) ? $data_update['keterangan'] : ''; ?></textarea>
                </div>

                <div class="form-group-card">
                    <label for="biaya_service">Biaya Service (Rp)</label>
                    <i class="fas fa-money-bill-wave"></i>
                    <input type="text" name="biaya_service" id="biaya_service" required placeholder="Contoh: 250.000"
                        oninput="formatRupiah(this)"
                        value="<?= isset($data_update) ? number_format($data_update['biaya_service'], 0, ',', '.') : ''; ?>">
                </div>

                <div class="form-actions">
                    <button type="button" class="cancel-btn" data-redirect="services.php">
                        <i class="fas fa-times"></i> Cancel
                    </button>

                    <button type="submit" class="save-btn">
                        <i class="fas fa-save"></i> Save
                    </button>
                </div>
            </form>
        </section>
    </div>

    <div id="navbar-container">
        <?php include __DIR__ . '/../../partials/navbar.php'; ?>
    </div>

    <div id="sidebar-placeholder">
        <?php include __DIR__ . '/../../partials/sidebar.php'; ?>
    </div>

    <footer class="footer-container py-20 px-4 text-white">
        <div id="footer-placeholder">
            <?php include __DIR__ . '/../../partials/footer.html'; ?>
        </div>
    </footer>

    <script src="../../assets/js/Button/button.js?v=3"></script>
    <script src="../../assets/js/Button/button_cancel.js?v=2"></script>
    <script src="../../assets/js/Button/button_delete.js?v=2"></script>
    <script src="../../assets/js/Button/button_save.js?v=2"></script>
    <script src="../../assets/js/Opsional/live_search.js?v=4"></script>
    <script src="../../assets/js/Eksport/eksport_services.js"></script>
    <script src="../../assets/js/Generate/generate_IDservice.js?v=2"></script>
    <script src="../../assets/js/global_theme.js"></script>
    <script src="../../assets/js/Setting/change_theme.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>

</body>

</html>