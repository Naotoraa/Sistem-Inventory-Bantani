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
$tglDari = app_search_text($_GET['tgl_dari'] ?? '', 10);
$tglSampai = app_search_text($_GET['tgl_sampai'] ?? '', 10);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Bantani - Service </title>
    <link rel="icon" href="../../assets/img/Bantani 1.png" type="image/x-icon">

    <link rel="stylesheet" href="../../assets/css/style.css?v=12">
    <link rel="stylesheet" href="../../assets/css/dark_mode.css?v=27">
    <link rel="stylesheet" href="../../assets/css/Menu/expenses.css?v=4">
    <link rel="stylesheet" href="../../assets/css/Partials/navbar.css?v=10">
    <link rel="stylesheet" href="../../assets/css/Partials/sidebar.css?v=9">
    <link rel="stylesheet" href="../../assets/css/Partials/footer.css?v=7">
    <link rel="stylesheet" href="../../assets/css/Opsional/pagination.css?v=2">
    <link rel="stylesheet" href="../../assets/css/Operations/live-search.css?v=2">

    <link href="../../assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/vendor/fontawesome/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/operations-ui.css?v=8">
</head>

<body class="flex flex-col min-h-screen operations-page">

    <script src="../../assets/js/init_theme.js"></script>

    <div id="navbar-container"></div>
    <div id="sidebar-placeholder"></div>


    <div class="content">
        <?php
        $pageHeader = [
            'trail' => ['Bantani Inventory', 'Operations', 'Expenses', 'Services'],
            'title' => 'Biaya Service',
            'strong' => 'Catat',
            'lede' => 'biaya perbaikan dan perawatan aset beserta riwayatnya.',
        ];
        include __DIR__ . '/../../partials/page_header.php';
        ?>
        <section class="card operation-card">
            <?php
            $filterConfig = [
                'action' => 'services.php',
                'search_value' => $searchKeyword,
                'search_placeholder' => 'Cari barang...',
                // Pilihan bulan dihapus supaya periodenya hanya diatur oleh
                // rentang tanggal dan tidak terbaca ganda.
                'date_range' => true,
                'tgl_dari' => $tglDari,
                'tgl_sampai' => $tglSampai,
            ];
            include __DIR__ . '/../../partials/filter_toolbar.php';
            ?>

            <h2 class="table-heading">Data Biaya Service</h2>

            <table id="Table">
                <thead id="tabel-expenses">
                    <tr>
                        <th style="text-align: center;">No</th>
                        <th style="text-align: center;">ID Service</th>
                        <th style="text-align: center;">Nama Barang</th>
                        <th style="text-align: center;">Tempat</th>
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
                    // Rentang tanggal eksplisit menang atas pilihan bulan.
                    $periodRange = app_search_period_range($selectedMonth, $tglDari, $tglSampai);
                    if ($periodRange !== null) {
                        if ($periodRange[0] !== null) {
                            $conditions[] = "tanggal_service >= ?";
                            $queryTypes .= 's';
                            $queryValues[] = $periodRange[0];
                        }
                        if ($periodRange[1] !== null) {
                            $conditions[] = "tanggal_service < ?";
                            $queryTypes .= 's';
                            $queryValues[] = $periodRange[1];
                        }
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
                        $searchKeyword !== '' || $periodRange !== null
                    );

                    if ($result->num_rows > 0) {
                        $no = (($searchPage['page'] - 1) * $searchPage['page_size']) + 1;
                        foreach ($result as $row): ?>
                            <tr>
                                <td style="text-align: center;"><?= $no++; ?></td>
                                <td><?= htmlspecialchars($row['id_service']) ?></td>
                                <td><?= htmlspecialchars($row['nama_barang']) ?></td>
                                <td><?= ($row['tempat'] ?? '') !== '' ? htmlspecialchars($row['tempat']) : '&mdash;' ?></td>
                                <td><?= htmlspecialchars($row['keterangan']) ?></td>
                                <td><?= htmlspecialchars($row['tanggal_service']) ?></td>
                                <td>Rp <?= app_uang_tampil($row['biaya_service']) ?></td>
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
                        echo "<tr><td colspan='8' style='text-align: center;'>Tidak ada data.</td></tr>";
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
                    <?php $importModuleKey = 'service'; include __DIR__ . '/../../partials/excel_import_widget.php'; ?>
                </div>
                <div class="pagination" id="pagination-barang">
                    <?= app_search_pagination_html($searchPage['page'], $searchPage['total_pages']) ?>
                </div>
            </div>
        </section>

        <section class="form-container card operation-form-card form-split" id="form_edit_insert">
            <aside class="form-split__aside">
                <span class="form-split__icon"><i class="fas fa-screwdriver-wrench" aria-hidden="true"></i></span>
                <h2 class="table-title form-split__title" id="table-title-form">
                <?= isset($data_update) ? 'Update' : 'Input'; ?> Biaya Service
                </h2>
            </aside>
            <div class="form-split__main">
            <?php
            if (!isset($data_update)) {
                $random = rand(10, 99);
                $timestamp = time();
                $newID = 'SV' . substr($timestamp, -3) . $random;
            }
            ?>

            <form action="services.php" method="POST">
                <!-- Penyaring yang sedang aktif ikut dikirim supaya halaman kembali ke
                     tampilan yang sama setelah data disimpan, bukan ke daftar penuh. -->
                <input type="hidden" name="kembali" value="<?= htmlspecialchars(http_build_query(app_filter_params()), ENT_QUOTES, 'UTF-8') ?>">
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
                    <label for="tempat">Tempat</label>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-map-marker-alt"></i>
                        <select id="tempat" name="tempat" required style="flex: 1;">
                        <option value="">Pilih tempat</option>
                        <?php
                        // Baris lama belum punya tempat, jadi nilainya bisa kosong
                        // dan pilihan awalnya dibiarkan tidak terpilih.
                        $tempatTerpilih = $data_update['tempat'] ?? '';
                        foreach (APP_TEMPAT_PILIHAN as $pilihanTempat) {
                            $dipilih = ($tempatTerpilih === $pilihanTempat) ? 'selected' : '';
                            echo "<option value=\"$pilihanTempat\" $dipilih>$pilihanTempat</option>";
                        }
                        ?>
                        </select>
                    </div>
                </div>

                <div class="form-group-card">
                    <label for="keterangan">Keterangan</label>
                    <div class="description-input-row">
                        <i class="fas fa-file-alt"></i>
                        <textarea name="keterangan" id="keterangan" rows="3" required
                            placeholder="Contoh: Ganti oli, bersihkan AC, instal ulang, dll"><?= isset($data_update) ? $data_update['keterangan'] : ''; ?></textarea>
                    </div>
                </div>

                <div class="form-group-card">
                    <label for="biaya_service">Biaya Service (Rp)</label>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-money-bill-wave"></i>
                        <input type="text" name="biaya_service" id="biaya_service" required
                            placeholder="Contoh: 250.000,75"
                            inputmode="decimal"
                            oninput="formatRupiah(this)"
                            style="flex: 1;"
                            value="<?= isset($data_update) ? app_uang_tampil($data_update['biaya_service']) : ''; ?>">
                    </div>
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
            </div>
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

    <!-- Bundel Bootstrap dipakai modal Import Excel. Tanpa ini tombolnya
         tidak membuka apa-apa, sementara CSS-nya sudah dimuat di atas. -->
    <script src="../../assets/js/uang.js?v=1"></script>
    <script src="../../assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/Button/button.js?v=4"></script>
    <script src="../../assets/js/Button/button_cancel.js?v=2"></script>
    <script src="../../assets/js/Button/button_delete.js?v=3"></script>
    <script src="../../assets/js/Button/button_save.js?v=4"></script>
    <script src="../../assets/js/Opsional/live_search.js?v=6"></script>
    <script src="../../assets/js/Eksport/eksport_services.js?v=5"></script>
    <script src="../../assets/js/Generate/generate_IDservice.js?v=2"></script>
    <script src="../../assets/js/global_theme.js"></script>
    <script src="../../assets/js/Setting/change_theme.js?v=2"></script>

    <script src="../../assets/vendor/sweetalert2/sweetalert2.all.min.js"></script>
    <script src="../../assets/vendor/jspdf/jspdf.umd.min.js"></script>
    <script src="../../assets/vendor/jspdf/jspdf.plugin.autotable.min.js"></script>

</body>

</html>