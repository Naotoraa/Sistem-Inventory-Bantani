<?php require_once '../../settings.php'; ?>
<?php
include '../../config/conn.php';
require_once '../../config/search.php';
include '../../config/logic/logic_utilitas.php';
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
    <title>Inventory Bantani - Utilitas</title>
    <link rel="icon" href="../../assets/img/Bantani 1.png" type="image/x-icon">

    <link rel="stylesheet" href="../../assets/css/style.css?v=11">
    <link rel="stylesheet" href="../../assets/css/dark_mode.css?v=27">
    <link rel="stylesheet" href="../../assets/css/Menu/expenses.css?v=4">
    <link rel="stylesheet" href="../../assets/css/Partials/navbar.css?v=10">
    <link rel="stylesheet" href="../../assets/css/Partials/sidebar.css?v=9">
    <link rel="stylesheet" href="../../assets/css/Partials/footer.css?v=7">
    <link rel="stylesheet" href="../../assets/css/Opsional/pagination.css?v=2">
    <link rel="stylesheet" href="../../assets/css/Operations/live-search.css?v=2">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/operations-ui.css?v=8">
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
        <?php
        $pageHeader = [
            'trail' => ['Bantani Inventory', 'Operations', 'Expenses', 'Utilitas'],
            'title' => 'Biaya Utilitas',
            'strong' => 'Catat',
            'lede' => 'tagihan listrik, air, dan utilitas lain setiap periodenya.',
        ];
        include __DIR__ . '/../../partials/page_header.php';
        ?>

        <section class="card operation-card">
        <!-- Search -->
            <?php
            $filterConfig = [
                'action' => 'utilitas.php',
                'search_value' => $searchKeyword,
                'search_placeholder' => 'Cari jenis pembayaran...',
                // Pilihan bulan dihapus supaya periodenya hanya diatur oleh
                // rentang tanggal dan tidak terbaca ganda.
                'date_range' => true,
                'tgl_dari' => $tglDari,
                'tgl_sampai' => $tglSampai,
            ];
            include __DIR__ . '/../../partials/filter_toolbar.php';
            ?>

        <!-- Tabel -->
        <h2 class="table-heading">Data Biaya Utilitas</h2>

        <table id="Table">
            <thead id="tabel-expenses">
                <tr>
                    <th style="text-align: center;">No</th>
                    <th style="text-align: center;">ID Utilitas</th>
                    <th style="text-align: center;">Pembayaran</th>
                    <th style="text-align: center;">Tanggal</th>
                    <th style="text-align: center;">Biaya</th>
                    <th style="text-align: center;">Keterangan</th>
                    <th style="text-align: center;">Aksi</th>
                </tr>
            </thead>
            <tbody id="tabel-data">
                <?php
                $conditions = ["deleted_at IS NULL"];
                $queryTypes = '';
                $queryValues = [];
                if ($searchKeyword !== '') {
                    $conditions[] = "(LOWER(id_utilitas) LIKE LOWER(?) OR LOWER(pembayaran) LIKE LOWER(?) OR LOWER(keterangan) LIKE LOWER(?))";
                    $pattern = '%' . $searchKeyword . '%';
                    $queryTypes .= 'sss';
                    array_push($queryValues, $pattern, $pattern, $pattern);
                }
                // Rentang tanggal eksplisit menang atas pilihan bulan.
                $periodRange = app_search_period_range($selectedMonth, $tglDari, $tglSampai);
                if ($periodRange !== null) {
                    if ($periodRange[0] !== null) {
                        $conditions[] = "tanggal >= ?";
                        $queryTypes .= 's';
                        $queryValues[] = $periodRange[0];
                    }
                    if ($periodRange[1] !== null) {
                        $conditions[] = "tanggal < ?";
                        $queryTypes .= 's';
                        $queryValues[] = $periodRange[1];
                    }
                }

                $baseSql = "SELECT * FROM utilitas WHERE " . implode(' AND ', $conditions);
                $searchPage = app_search_paginate(
                    $conn,
                    $baseSql,
                    'ORDER BY tanggal DESC, id_utilitas DESC',
                    $queryTypes,
                    $queryValues,
                    app_search_page_number($_GET['page'] ?? 1)
                );
                $result = $searchPage['result'];
                $searchStatusMessage = app_search_result_message(
                    $searchPage['total'],
                    $searchKeyword !== '' || $periodRange !== null
                );
                $no = (($searchPage['page'] - 1) * $searchPage['page_size']) + 1;
                if ($result->num_rows > 0) {
                    foreach ($result as $row) {
                        $recordId = htmlspecialchars($row['id_utilitas'], ENT_QUOTES, 'UTF-8');
                        $deleteUrl = htmlspecialchars('?hapus_data=' . rawurlencode($row['id_utilitas']), ENT_QUOTES, 'UTF-8');
                        $editUrl = htmlspecialchars('?update_row=' . rawurlencode($row['id_utilitas']) . '#form_edit_insert', ENT_QUOTES, 'UTF-8');
                        $deleteAction = app_user_can($conn, 'expenses', 'delete')
                            ? "<button type='button' class='delete-btn' data-link='{$deleteUrl}'><i class='fas fa-trash'></i></button>"
                            : '';
                        echo '<tr>
                        <td>' . $no . '</td>
                        <td>' . $recordId . '</td>
                        <td>' . htmlspecialchars($row['pembayaran'], ENT_QUOTES, 'UTF-8') . '</td>
                        <td>' . htmlspecialchars($row['tanggal'], ENT_QUOTES, 'UTF-8') . '</td>
                        <td>Rp ' . number_format((float) $row['biaya'], 0, ',', '.') . '</td>
                        <td>' . htmlspecialchars($row['keterangan'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
                        <td>' . $deleteAction . '<button type="button" class="edit-btn" data-link="' . $editUrl . '"><i class="fas fa-edit"></i></button></td>
                    </tr>';
                        $no++;
                    }
                } else {
                    echo "<tr><td colspan='7'>Tidak ada data.</td></tr>";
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
                <?php $importModuleKey = 'utilitas'; include __DIR__ . '/../../partials/excel_import_widget.php'; ?>
            </div>
            <div class="pagination" id="pagination-barang">
                <?= app_search_pagination_html($searchPage['page'], $searchPage['total_pages']) ?>
            </div>
        </div>
        </section>

        <!-- Form Input / Update -->
        <section class="form-container card operation-form-card form-split" id="form_edit_insert">
            <aside class="form-split__aside">
                <span class="form-split__icon"><i class="fas fa-bolt" aria-hidden="true"></i></span>
                <h2 class="table-title form-split__title" id="table-title-form">
                <?= isset($data_update) ? 'Update' : 'Input' ?> Biaya Utilitas
                </h2>
            </aside>
            <div class="form-split__main">
            <form action="utilitas.php" method="POST">
                <!-- Penyaring yang sedang aktif ikut dikirim supaya halaman kembali ke
                     tampilan yang sama setelah data disimpan, bukan ke daftar penuh. -->
                <input type="hidden" name="kembali" value="<?= htmlspecialchars(http_build_query(app_filter_params()), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="action" value="<?= isset($data_update) ? 'update' : 'insert' ?>">
                <input type="hidden" name="id_utilitas" value="<?= $data_update['id_utilitas'] ?? '' ?>">

                <div class="form-group-card">
                    <label for="id_utilitas">ID Utilitas</label>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-key"></i>
                        <input type="text" name="id_utilitas" id="id_utilitas" required readonly
                            value="<?= isset($data_update) ? $data_update['id_utilitas'] : '' ?>"
                            placeholder="Terisi otomatis setelah tanggal & pembayaran" style="flex: 1;">

                        <button type="button" id="generateIdUtilitasBtn" class="generateBtn"
                            style="padding: 8px 12px; border-radius: 6px; cursor: pointer;"
                            <?= isset($data_update) ? 'disabled' : '' ?>>
                            Generate Ulang
                        </button>
                    </div>
                </div>

                <div class="form-group-card">
                    <label for="pembayaran">Untuk Pembayaran</label>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-file-invoice"></i>
                        <select id="pembayaran" name="pembayaran" style="width:100%" required>
                            <option value="" disabled hidden <?= !isset($data_update) ? 'selected' : '' ?>>-- Pilih --
                            </option>
                            <option value="Token Listrik"
                                <?= (isset($data_update) && $data_update['pembayaran'] == 'Token Listrik') ? 'selected' : '' ?>>
                                Token Listrik</option>
                            <option value="Sewa Tempat"
                                <?= (isset($data_update) && $data_update['pembayaran'] == 'Sewa Tempat') ? 'selected' : '' ?>>
                                Sewa Tempat</option>
                        </select>
                    </div>
                </div>

                <div class="form-group-card" onclick="document.getElementById('tanggal').showPicker?.()"
                    style="cursor: pointer;">
                    <label>Tanggal</label>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-calendar-alt"></i>
                        <input type="date" name="tanggal" id="tanggal" required
                            value="<?= $data_update['tanggal'] ?? '' ?>" style="flex:1;">
                    </div>
                </div>

                <div class="form-group-card">
                    <label>Biaya (Rp)</label>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-money-bill-wave"></i>
                        <!-- Input tampilan (ada titik ribuan) -->
                        <input type="text" id="biaya_display" placeholder="Contoh: 500.000"
                            value="<?= isset($data_update) ? number_format($data_update['biaya'], 0, ',', '.') : '' ?>"
                            style="flex:1;">
                        <!-- Input hidden (angka polos untuk ke PHP) -->
                        <input type="hidden" name="biaya" id="biaya"
                            value="<?= isset($data_update) ? $data_update['biaya'] : '' ?>">
                    </div>
                </div>

                <div class="form-group-card">
                    <label for="keterangan">Keterangan</label>
                    <div style="display: flex; align-items: start; gap: 10px;">
                        <i class="fas fa-info-circle" style="margin-top:-27px;"></i>
                        <textarea name="keterangan" id="keterangan" rows="3"
                            placeholder="Masukkan keterangan tambahan jika perlu..."
                            style="flex:1; resize: vertical;"><?= $data_update['keterangan'] ?? '' ?></textarea>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="button" class="cancel-btn" data-redirect="utilitas.php">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                    <button type="submit" class="save-btn">
                        <i class="fas fa-save"></i> Simpan
                    </button>
                </div>
            </form>
            </div>
        </section>
    </div>

    <footer class="footer-container py-20 px-4 text-white">
        <div id="footer-placeholder">
            <?php include __DIR__ . '/../../partials/footer.html'; ?>
        </div>
    </footer>

    <!-- Bundel Bootstrap dipakai modal Import Excel. Tanpa ini tombolnya
         tidak membuka apa-apa, sementara CSS-nya sudah dimuat di atas. -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/Button/button.js?v=4"></script>
    <script src="../../assets/js/Button/button_cancel.js?v=2"></script>
    <script src="../../assets/js/Button/button_delete.js?v=3"></script>
    <script src="../../assets/js/Button/button_save.js?v=4"></script>
    <script src="../../assets/js/Opsional/live_search.js?v=6"></script>
    <script src="../../assets/js/Eksport/eksport_utilitas.js?v=5"></script>
    <script src="../../assets/js/Generate/generate_IDutilitas.js?v=2"></script>
    <script src="../../assets/js/global_theme.js"></script>
    <script src="../../assets/js/Setting/change_theme.js?v=2"></script>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/tom-select/dist/js/tom-select.complete.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.25/jspdf.plugin.autotable.min.js"></script>
    <script>
        document.getElementById('biaya_display').addEventListener('input', function() {
            let angka = this.value.replace(/[^0-9]/g, ""); // buang selain angka
            let formatted = angka.replace(/\B(?=(\d{3})+(?!\d))/g, "."); // kasih titik ribuan
            this.value = formatted;
            document.getElementById('biaya').value = angka;
        });
    </script>

</body>

</html>