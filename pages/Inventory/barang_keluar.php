<?php
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

require_once '../../settings.php';
require_once '../../config/search.php';
include '../../config/logic/logic_keluar.php';
$barangList = [];
$queryBarang = mysqli_query($conn, "SELECT * FROM barang WHERE deleted_at IS NULL ORDER BY nama_barang ASC");
if ($queryBarang) {
    while ($row = mysqli_fetch_assoc($queryBarang)) {
        $barangList[] = $row;
    }
}
$categoryOptions = [];
$categoryResult = $conn->query("SELECT DISTINCT kategori FROM barang_keluar WHERE deleted_at IS NULL AND kategori IS NOT NULL AND TRIM(kategori) <> '' ORDER BY kategori");
if ($categoryResult) {
    while ($row = $categoryResult->fetch_assoc()) {
        $categoryOptions[] = $row['kategori'];
    }
}
$selectedCategory = app_search_text($_GET['kategori'] ?? '', 150);
$searchKeyword = app_search_text($_GET['cari'] ?? '');
$selectedMonth = app_search_text($_GET['bulan'] ?? '', 7);
if ($selectedMonth !== '' && app_search_month_range($selectedMonth) === null) {
    $selectedMonth = '';
}
$selectedWeek = app_search_text($_GET['minggu'] ?? '', 1);
if (!in_array($selectedWeek, ['1', '2', '3', '4'], true)) {
    $selectedWeek = '';
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Bantani - Barang Keluar</title>
    <link rel="icon" href="../../assets/img/Bantani 1.png" type="image/x-icon">

    <link rel="stylesheet" href="../../assets/css/style.css?v=3">
    <link rel="stylesheet" href="../../assets/css/dark_mode.css?v=5">
    <link rel="stylesheet" href="../../assets/css/Menu/manajemen_barang.css?v=2">
    <link rel="stylesheet" href="../../assets/css/Partials/navbar.css?v=4">
    <link rel="stylesheet" href="../../assets/css/Partials/sidebar.css?v=4">
    <link rel="stylesheet" href="../../assets/css/Partials/footer.css?v=4">
    <link rel="stylesheet" href="../../assets/css/Opsional/pagination.css">
    <link rel="stylesheet" href="../../assets/css/Operations/live-search.css?v=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/operations-ui.css?v=4">

</head>

<body class="flex flex-col min-h-screen operations-page">

    <script src="../../assets/js/init_theme.js"></script>

    <div id="navbar-container">
        <?php include __DIR__ . '/../../partials/navbar.php'; ?>
    </div>

    <div id="sidebar-placeholder">
        <?php include __DIR__ . '/../../partials/sidebar.php'; ?>
    </div>

    <div class="content">
        <section id="dashboard" class="card operation-card">
            <h2 class="table-title">Barang Keluar</h2>
            <h4 class="sub-title">Menu Untuk Mengatur Barang Keluar</h4>
            <form method="get" action="barang_keluar.php" id="filterForm" data-live-search
                data-search-results="#tabel-data" data-search-pagination="#pagination-barang"
                data-search-status-selector="#search-status">
                <div class="search-container">
                    <i class="fas fa-search"></i>
                    <input type="text" class="search-bar" name="cari"
                        value="<?= htmlspecialchars($searchKeyword, ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="Cari barang...">
                    <img src="../../assets/img/Bantani 1.png" alt="Logo Bantani">
                </div>

                <div class="filter-bar">
                    <div class="month-input-wrapper" onclick="document.getElementById('bulan').showPicker()">
                        <span class="month-filter-placeholder" <?= $selectedMonth !== '' ? 'hidden' : '' ?>>Periode Bulan</span>
                        <input type="month" name="bulan" id="bulan" class="tanggal-bar"
                            value="<?= htmlspecialchars($selectedMonth, ENT_QUOTES, 'UTF-8') ?>" placeholder="Periode Bulan"
                            aria-label="Periode Bulan" title="Periode Bulan"
                            onchange="document.getElementById('filterForm').requestSubmit()">
                    </div>
                    <div class=" input-icon-wrapper">
                        <select id="minggu" class="input-with-icon" name="minggu"
                            onchange="document.getElementById('filterForm').requestSubmit()">
                            <option value="">-- Pilih Minggu --</option>
                            <option value="1" <?= $selectedWeek === '1' ? 'selected' : '' ?>>Minggu 1 (1–7)
                            </option>
                            <option value="2" <?= $selectedWeek === '2' ? 'selected' : '' ?>>Minggu 2 (8–14)
                            </option>
                            <option value="3" <?= $selectedWeek === '3' ? 'selected' : '' ?>>Minggu 3 (15–21)
                            </option>
                            <option value="4" <?= $selectedWeek === '4' ? 'selected' : '' ?>>Minggu 4
                                (22–akhir)
                            </option>
                        </select>
                        <i class="fas fa-calendar-week calendar-icon"></i>
                    </div>
                    <select class="category-filter" name="kategori" aria-label="Filter kategori"
                        onchange="document.getElementById('filterForm').requestSubmit()">
                        <option value="">Semua Kategori</option>
                        <?php foreach ($categoryOptions as $categoryOption): ?>
                            <option value="<?= htmlspecialchars($categoryOption, ENT_QUOTES, 'UTF-8') ?>"
                                <?= $selectedCategory === $categoryOption ? 'selected' : '' ?>>
                                <?= htmlspecialchars($categoryOption, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>

            <table id="myTable">
                <thead id="tabel-barang">
                    <tr>
                        <th style="text-align: center;">No</th>
                        <th style="text-align: center;">ID Barang</th>
                        <th style="text-align: center;">Nama Barang</th>
                        <th style="text-align: center;">Kategori</th>
                        <th style="text-align: center;">QTY</th>
                        <th style="text-align: center;">Satuan</th>
                        <th style="text-align: center;">Tanggal Keluar</th>
                        <th style="text-align: center;">Aksi</th>
                    </tr>
                </thead>
                <tbody id="tabel-data">
                    <?php
                    $conditions = ["bk.deleted_at IS NULL", "b.deleted_at IS NULL"];
                    $queryTypes = '';
                    $queryValues = [];

                    if ($searchKeyword !== '') {
                        $conditions[] = "(LOWER(bk.id_barang) LIKE LOWER(?) OR LOWER(b.nama_barang) LIKE LOWER(?) OR LOWER(bk.kategori) LIKE LOWER(?))";
                        $pattern = '%' . $searchKeyword . '%';
                        $queryTypes .= 'sss';
                        array_push($queryValues, $pattern, $pattern, $pattern);
                    }

                    if ($selectedCategory !== '') {
                        $conditions[] = "bk.kategori = ?";
                        $queryTypes .= 's';
                        $queryValues[] = $selectedCategory;
                    }

                    $monthRange = app_search_month_range($selectedMonth);
                    if ($monthRange !== null) {
                        $weekStart = DateTimeImmutable::createFromFormat('!Y-m-d', $monthRange[0]);
                        if ($selectedWeek !== '') {
                            $weekStart = $weekStart->modify('+' . (((int) $selectedWeek - 1) * 7) . ' days');
                            $weekEnd = $selectedWeek === '4'
                                ? $monthRange[1]
                                : $weekStart->modify('+7 days')->format('Y-m-d');
                        } else {
                            $weekEnd = $monthRange[1];
                        }
                        $conditions[] = "bk.tanggal_keluar >= ? AND bk.tanggal_keluar < ?";
                        $queryTypes .= 'ss';
                        array_push($queryValues, $weekStart->format('Y-m-d'), $weekEnd);
                    }

                    $baseSql = "SELECT bk.id_barang, b.nama_barang, ANY_VALUE(bk.kategori) AS kategori,
                                SUM(bk.qty) AS total_qty, b.satuan, bk.tanggal_keluar
                                FROM barang_keluar bk
                                JOIN barang b ON bk.id_barang = b.id_barang
                                WHERE " . implode(' AND ', $conditions) . "
                                GROUP BY bk.id_barang, b.nama_barang, b.satuan, bk.tanggal_keluar";
                    $searchPage = app_search_paginate(
                        $conn,
                        $baseSql,
                        'ORDER BY bk.tanggal_keluar DESC',
                        $queryTypes,
                        $queryValues,
                        app_search_page_number($_GET['page'] ?? 1)
                    );
                    $result = $searchPage['result'];
                    $searchStatusMessage = app_search_result_message(
                        $searchPage['total'],
                        $searchKeyword !== '' || $selectedMonth !== '' || $selectedWeek !== '' || $selectedCategory !== ''
                    );

                    if ($result->num_rows > 0) {
                        $no = (($searchPage['page'] - 1) * $searchPage['page_size']) + 1;
                        foreach ($result as $row):
                    ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td>
                                    <button type="button" class="item-id-link" data-bs-toggle="modal"
                                        data-bs-target="#tableStockInfoModal"
                                        data-stock-id="<?= htmlspecialchars($row['id_barang'], ENT_QUOTES, 'UTF-8') ?>"
                                        data-stock-name="<?= htmlspecialchars($row['nama_barang'], ENT_QUOTES, 'UTF-8') ?>"
                                        data-stock-category="<?= htmlspecialchars($row['kategori'], ENT_QUOTES, 'UTF-8') ?>"
                                        data-stock-unit="<?= htmlspecialchars($row['satuan'], ENT_QUOTES, 'UTF-8') ?>"
                                        data-stock-summary="<?= htmlspecialchars('Barang Keluar - QTY ' . $row['total_qty'] . ' ' . $row['satuan'] . ' - ' . $row['tanggal_keluar'], ENT_QUOTES, 'UTF-8') ?>"
                                        aria-label="Lihat informasi stok <?= htmlspecialchars($row['id_barang'], ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars($row['id_barang'], ENT_QUOTES, 'UTF-8') ?>
                                    </button>
                                </td>
                                <td><?= htmlspecialchars($row['nama_barang'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($row['kategori']) ?></td>
                                <td><?= htmlspecialchars($row['total_qty']) ?></td>
                                <td><?= htmlspecialchars($row['satuan']) ?></td>
                                <td><?= htmlspecialchars($row['tanggal_keluar']) ?></td>
                                <td>
                                    <?php if (app_user_can($conn, 'inventory', 'delete')): ?>
                                    <button data-link="?hapus_data=<?= $row['id_barang'] ?>&tgl=<?= $row['tanggal_keluar'] ?>"
                                        class="delete-btn">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                    <?php endif; ?>
                                    <button
                                        data-link="?update_row=<?= $row['id_barang'] ?>&tgl=<?= $row['tanggal_keluar'] ?>#form_edit_insert"
                                        class="edit-btn">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                </td>
                            </tr>
                    <?php endforeach;
                    } else {
                        echo "<tr><td colspan='8'>Tidak ada data.</td></tr>";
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
                    <button type="button" class="pdf" id="pemakaian">
                        <i class="fas fa-chart-bar"></i> Export Pemakaian
                    </button>
                    <!--<button onclick="window.location.href='camera_scan.php'" class="scan-btn">
                        <i class="fas fa-camera"></i> Scan
                    </button>-->
                </div>
                <div class="pagination" id="pagination-barang">
                    <?= app_search_pagination_html($searchPage['page'], $searchPage['total_pages']) ?>
                </div>
            </div>
        </section>

        <section class="form-container card operation-form-card" id="form_edit_insert">
            <h2 class="table-title" id="table-title-form">Form <?= isset($data_update) ? 'Update' : 'Input'; ?> Barang
                Keluar</h2>
            <form action="barang_keluar.php" method="POST">

                <input type="hidden" name="action" value="<?= isset($data_update) ? 'update' : 'insert' ?>">

                <?php if (isset($data_update)): ?>
                    <input type="hidden" name="id_barang_old" value="<?= htmlspecialchars($data_update['id_barang']) ?>">
                    <input type="hidden" name="tanggal_old" value="<?= htmlspecialchars($data_update['tanggal_keluar']) ?>">
                <?php endif; ?>

                <div class="form-group-card">
                    <label for="id_barang">ID Barang</label>
                    <i class="fas fa-barcode"></i>
                    <select name="id_barang" id="id_barang" class="form-select" required
                        <?= isset($data_update) ? 'data-current-id="' . htmlspecialchars(trim($data_update['id_barang'])) . '" disabled' : '' ?>>
                        <option value="" disabled <?= !isset($data_update) ? 'selected' : '' ?>>-- Pilih ID Barang --
                        </option>
                        <?php foreach ($barangList as $barang): ?>
                            <option value="<?= htmlspecialchars(trim($barang['id_barang'])) ?>"
                                <?= isset($data_update) && trim($data_update['id_barang']) === trim($barang['id_barang']) ? 'selected' : '' ?>
                                data-nama="<?= htmlspecialchars(trim($barang['nama_barang'] ?? '')) ?>"
                                data-category="<?= htmlspecialchars(trim($barang['kategori'] ?? '')) ?>"
                                data-satuan="<?= htmlspecialchars(trim($barang['satuan'] ?? '')) ?>">
                                <?= htmlspecialchars(trim($barang['id_barang'])) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($data_update)): ?>
                        <input type="hidden" name="id_barang" value="<?= htmlspecialchars(trim($data_update['id_barang']), ENT_QUOTES, 'UTF-8') ?>">
                    <?php endif; ?>
                </div>

                <div class="form-group-card">
                    <label for="name">Nama Barang</label>
                    <i class="fas fa-box"></i>
                    <select name="name" id="name" class="form-select" required
                        <?= isset($data_update) ? 'data-current-name="' . htmlspecialchars(trim($data_update['nama_barang'])) . '" disabled' : '' ?>>
                        <option value="" disabled <?= !isset($data_update) ? 'selected' : '' ?>>-- Pilih Nama Barang --
                        </option>
                        <?php foreach ($barangList as $barang): ?>
                            <option value="<?= htmlspecialchars(trim($barang['nama_barang'])) ?>"
                                <?= isset($data_update) && trim($data_update['nama_barang']) === trim($barang['nama_barang']) ? 'selected' : '' ?>
                                data-id="<?= htmlspecialchars(trim($barang['id_barang'])) ?>"
                                data-category="<?= htmlspecialchars(trim($barang['kategori'] ?? '')) ?>"
                                data-satuan="<?= htmlspecialchars(trim($barang['satuan'] ?? '')) ?>">
                                <?= htmlspecialchars(trim($barang['nama_barang'])) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($data_update)): ?>
                        <input type="hidden" name="name" value="<?= htmlspecialchars(trim($data_update['nama_barang']), ENT_QUOTES, 'UTF-8') ?>">
                    <?php endif; ?>
                </div>

                <div class="form-group-card">
                    <label for="category">Kategori</label>
                    <i class="fas fa-tag"></i>
                    <input type="text" name="category" id="category" class="form-control" readonly
                        value="<?= isset($data_update) ? htmlspecialchars($data_update['kategori']) : ''; ?>"
                        placeholder="Otomatis terisi...">
                </div>

                <div class="form-group-card">
                    <label for="qty">QTY</label>
                    <i class="fas fa-sort-numeric-up"></i>
                    <input type="number" name="qty" id="qty" class="form-control" required min="1"
                        value="<?= isset($data_update['qty']) ? htmlspecialchars($data_update['qty']) : ''; ?>"
                        placeholder="Masukkan Jumlah">
                </div>

                <div class="form-group-card">
                    <label for="satuan">Satuan</label>
                    <i class="fas fa-weight-hanging"></i>
                    <input type="text" name="satuan" id="satuan" class="form-control" readonly
                        value="<?= isset($data_update['satuan']) ? ucfirst($data_update['satuan']) : '' ?>"
                        placeholder="Otomatis terisi...">
                </div>

                <div class="form-group-card" id="tanggal_keluar" onclick="document.getElementById('date').showPicker()">
                    <label for="date">Tanggal Keluar</label>
                    <i class="fas fa-calendar-alt"></i>
                    <input type="date" name="date" id="date" class="form-control" required
                        value="<?= isset($data_update) ? $data_update['tanggal_keluar'] : ''; ?>">
                </div>

                <div class="form-actions">
                    <button type="button" class="cancel-btn" data-redirect="barang_keluar.php">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                    <button type="submit" class="save-btn">
                        <i class="fas fa-save"></i> Save
                    </button>
                </div>
            </form>
        </section>
    </div>

    <div id="reader" style="width:350px;"></div>

    <div id="result"></div>

    <?php include __DIR__ . '/../../partials/stock_info_modal.php'; ?>

    <footer class="footer-container py-20 px-4 text-white">
        <div id="footer-placeholder">
            <?php include __DIR__ . '/../../partials/footer.html'; ?>
        </div>
    </footer>

    <?php if (!empty($start) && !empty($end)): ?>
        <p style="color: gray; margin-top: -10px; margin-left:30px;">
            Menampilkan data: <strong><?= date('d M', strtotime($start)) ?> s/d
                <?= date('d M Y', strtotime($end)) ?></strong>
        </p>
    <?php endif; ?>


    <?php if (isset($_GET['error']) && $_GET['error'] === 'overstock'): ?>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <script>
            Swal.fire({
                icon: 'error',
                title: 'Qty Melebihi Stok!',
                text: 'Qty keluar tidak boleh melebihi stok. Stok saat ini = <?= htmlspecialchars($_GET['stok']) ?>',
            }).then(() => {
                history.back();
            });
        </script>
    <?php endif; ?>

    <script>
        function showMingguSelect() {
            const minggu = document.getElementById("minggu");
            if (minggu) {
                minggu.style.display = "inline-block";
            }
        }

        document.addEventListener("DOMContentLoaded", function() {
            const bulan = document.getElementById("bulan");
            const minggu = document.getElementById("minggu");
            if (bulan && minggu && bulan.value) {
                minggu.style.display = "inline-block";
            }
        });
    </script>

    <script>
        const beep = document.getElementById("beep");
        if (beep) {
            beep.play();
        }

        let scanner = document.getElementById("scanner");

        if (scanner) {
            document.addEventListener("keydown", function() {
                scanner.focus();
            });

            scanner.addEventListener("keypress", function(e) {

                if (e.key === "Enter") {

                    e.preventDefault();

                    let kode = scanner.value;

                    fetch("scan_keluar.php", {
                        method: "POST",
                        headers: {
                            "Content-Type": "application/x-www-form-urlencoded"
                        },
                        body: "barcode=" + kode
                    })
                        .then(res => res.text())
                        .then(data => {

                            const result = document.getElementById("result");
                            if (result) {
                                result.innerHTML = data;
                            }

                            scanner.value = "";
                            scanner.focus();

                        });

                }

            });
        }
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/Inventory/table_stock_info_modal.js?v=1"></script>
    <script src="../../assets/js/Button/button.js?v=3"></script>
    <script src="../../assets/js/Button/button_cancel.js?v=2"></script>
    <script src="../../assets/js/Button/button_delete.js?v=2"></script>
    <script src="../../assets/js/Button/button_save.js?v=2"></script>
    <script src="../../assets/js/Opsional/live_search.js?v=4"></script>
    <script src="../../assets/js/Opsional/tom_select.js"></script>
    <script src="../../assets/js/Generate/generate_Item.js"></script>
    <script src="../../assets/js/Eksport/eksport_keluar.js"></script>
    <script src="../../assets/js/Eksport/pemakaian.js"></script>
    <script src="../../assets/js/global_theme.js"></script>
    <script src="../../assets/js/Setting/change_theme.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>
    <script src="https://unpkg.com/html5-qrcode"></script>

</body>

</html>