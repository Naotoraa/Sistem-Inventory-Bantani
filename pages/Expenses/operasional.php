<?php require_once '../../settings.php'; ?>
<?php
include '../../config/conn.php';
require_once '../../config/search.php';
include '../../config/logic/logic_operasional.php';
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
    <title>Inventory Bantani - Operasional</title>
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
    <link href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css" rel="stylesheet">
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
        <h2 class="table-title">Pencatatan Biaya Operasional</h2>
        <h4 class="sub-title">Menu Untuk Manajemen Biaya Operasional</h4>

        <section class="card operation-card">
        <form method="get" class="search" action="operasional.php" data-live-search
            data-search-results="#tabel-data" data-search-pagination="#pagination-barang"
            data-search-status-selector="#search-status">
            <div class="search-wrapper">
                <div class="search-container">
                    <i class="fas fa-search"></i>
                    <input type="text" class="search-bar" name="cari"
                        value="<?= htmlspecialchars($searchKeyword, ENT_QUOTES, 'UTF-8') ?>" placeholder="Cari nama...">
                    <img src="../../assets/img/Bantani 1.png" alt="Logo Bantani">
                </div>

                <div class="month-input-wrapper" onclick="document.getElementById('bulan').showPicker()">
                    <span class="month-filter-placeholder" <?= $selectedMonth !== '' ? 'hidden' : '' ?>>Periode Bulan</span>
                    <input type="month" id="bulan" name="bulan" value="<?= htmlspecialchars($selectedMonth, ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="Periode Bulan" aria-label="Periode Bulan" title="Periode Bulan"
                        onchange="this.form.requestSubmit()" class="tanggal-bar">
                </div>
            </div>
        </form>

        <table id="Table">
            <thead id="tabel-expenses">
                <tr>
                    <th style="text-align: center;">No</th>
                    <th style="text-align: center;">SKU</th>
                    <th style="text-align: center;">Tanggal</th>
                    <th style="text-align: center;">Nama</th>
                    <th style="text-align: center;">QTY</th>
                    <th style="text-align: center;">Satuan</th>
                    <th style="text-align: center;">Harga</th>
                    <th style="text-align: center;">Jumlah</th>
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
                    $conditions[] = "(LOWER(sku) LIKE LOWER(?) OR LOWER(nama) LIKE LOWER(?) OR LOWER(keterangan) LIKE LOWER(?))";
                    $pattern = '%' . $searchKeyword . '%';
                    $queryTypes .= 'sss';
                    array_push($queryValues, $pattern, $pattern, $pattern);
                }
                $monthRange = app_search_month_range($selectedMonth);
                if ($monthRange !== null) {
                    $conditions[] = "tanggal >= ? AND tanggal < ?";
                    $queryTypes .= 'ss';
                    array_push($queryValues, $monthRange[0], $monthRange[1]);
                }

                $baseSql = "SELECT * FROM operasional WHERE " . implode(' AND ', $conditions);
                $searchPage = app_search_paginate(
                    $conn,
                    $baseSql,
                    'ORDER BY tanggal DESC, sku DESC',
                    $queryTypes,
                    $queryValues,
                    app_search_page_number($_GET['page'] ?? 1)
                );
                $result = $searchPage['result'];
                $searchStatusMessage = app_search_result_message(
                    $searchPage['total'],
                    $searchKeyword !== '' || $selectedMonth !== ''
                );
                $no = (($searchPage['page'] - 1) * $searchPage['page_size']) + 1;
                if ($result->num_rows > 0) {
                    foreach ($result as $row) {
                        $sku = htmlspecialchars($row['sku'], ENT_QUOTES, 'UTF-8');
                        $deleteUrl = htmlspecialchars('?hapus_data=' . rawurlencode($row['sku']), ENT_QUOTES, 'UTF-8');
                        $editUrl = htmlspecialchars('?update_row=' . rawurlencode($row['sku']) . '#form_edit_insert', ENT_QUOTES, 'UTF-8');
                        $deleteAction = app_user_can($conn, 'expenses', 'delete')
                            ? "<button type='button' class='delete-btn' data-link='{$deleteUrl}'><i class='fas fa-trash'></i></button>"
                            : '';
                        echo '<tr>
                            <td>' . $no . '</td>
                            <td>' . $sku . '</td>
                            <td>' . htmlspecialchars($row['tanggal'], ENT_QUOTES, 'UTF-8') . '</td>
                            <td>' . htmlspecialchars($row['nama'], ENT_QUOTES, 'UTF-8') . '</td>
                            <td>' . (int) $row['qty'] . '</td>
                            <td>' . htmlspecialchars($row['satuan'], ENT_QUOTES, 'UTF-8') . '</td>
                            <td>Rp ' . number_format((float) $row['harga'], 0, ',', '.') . '</td>
                            <td>Rp ' . number_format((float) $row['jumlah'], 0, ',', '.') . '</td>
                            <td>' . htmlspecialchars($row['keterangan'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
                            <td>' . $deleteAction . '<button type="button" class="edit-btn" data-link="' . $editUrl . '"><i class="fas fa-edit"></i></button></td>
                        </tr>';
                        $no++;
                    }
                } else {
                    echo "<tr><td colspan='10'>Tidak ada data.</td></tr>";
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
                Form <?= isset($data_update) ? 'Update' : 'Input' ?> Biaya Operasional</h2>
            <?php
            if (!isset($data_update)) {
                $sku = 'OP' . substr(time(), -4) . rand(10, 99);
            }
            ?>
            <form action="operasional.php" method="POST">
                <input type="hidden" name="action" value="<?= isset($data_update) ? 'update' : 'insert' ?>">
                <input type="hidden" name="id" value="<?= $data_update['sku'] ?? '' ?>">

                <div class="form-group-card">
                    <label for="sku">SKU</label>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-cubes"></i>
                        <input type="text" name="sku" id="sku" required readonly
                            value="<?= isset($data_update) ? $data_update['sku'] : '' ?>"
                            placeholder="Terisi otomatis setelah tanggal & nama" style="flex: 1;">

                        <button type="button" id="generateSKUBtn" class="generateBtn"
                            style="padding: 8px 12px; border-radius: 6px; cursor: pointer;"
                            <?= isset($data_update) ? 'disabled' : '' ?>>
                            Generate Ulang
                        </button>
                    </div>
                </div>

                <div class="form-group-card" onclick="document.getElementById('tanggal').showPicker?.()"
                    style="cursor: pointer;">
                    <label>Tanggal</label>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-calendar-alt" style="pointer-events: none;"></i>
                        <input type="date" name="tanggal" id="tanggal" required
                            value="<?= $data_update['tanggal'] ?? '' ?>" style="flex: 1; pointer-events: auto;">
                    </div>
                </div>

                <div class="form-group-card">
                    <label>Nama</label>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-box"></i>
                        <input type="text" name="nama" required placeholder="Contoh: Tinta Printer, Kertas A4, dll"
                            value="<?= $data_update['nama'] ?? '' ?>" style="flex: 1;">
                    </div>
                </div>

                <div class="form-group-card">
                    <label for="satuan">Satuan</label>
                    <div class="input-wrapper unit-input-wrapper">
                        <select id="satuan" name="satuan" required>
                            <option value="" disabled selected hidden>-- Pilih Satuan --</option>
                            <?php
                            $satuanList = [
                                "Unit",
                                "Pcs",
                                "Set",
                                "Roll",
                                "Meter",
                                "Core",
                                "Port",
                                "Slot",
                                "Reel",
                                "Box",
                                "Pack",
                                "Pair",
                                "Panel",
                                "Tower",
                                "Channel",
                                "Device",
                                "Outlet",
                                "Link",
                                "Line",
                                "Drop",
                                "Spool"
                            ];
                            $selectedSatuan = $data_update['satuan'] ?? '';
                            foreach ($satuanList as $satuan) {
                                $selected = ($selectedSatuan === $satuan) ? 'selected' : '';
                                echo "<option value=\"$satuan\" $selected>$satuan</option>";
                            }
                            ?>
                        </select>
                    </div>
                </div>

                <div class="form-group-card">
                    <label>QTY</label>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-sort-numeric-up-alt"></i>
                        <input type="number" name="qty" id="qty" required placeholder="Contoh: 11"
                            value="<?= $data_update['qty'] ?? '' ?>" oninput="hitungJumlah()" style="flex: 1;">
                    </div>
                </div>

                <div class="form-group-card">
                    <label>Harga (Rp)</label>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-money-bill-wave"></i>
                        <input type="text" name="harga" id="harga" required placeholder="Contoh: 20.000"
                            value="<?= isset($data_update) ? number_format($data_update['harga'], 0, ',', '.') : '' ?>"
                            oninput="formatRupiah(this); hitungJumlah();" style="flex: 1;">
                    </div>
                </div>

                <div class="form-group-card">
                    <label>Jumlah (Rp)</label>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-calculator"></i>
                        <input type="text" name="jumlah" id="jumlah" readonly
                            value="<?= isset($data_update) ? number_format($data_update['jumlah'], 0, ',', '.') : '' ?>"
                            style="flex: 1;">
                    </div>
                </div>
                <div class="form-group-card">
                    <label for="keterangan">Keterangan</label>
                    <div class="description-input-row">
                        <i class="fas fa-info-circle" aria-hidden="true"></i>
                        <textarea name="keterangan" id="keterangan" rows="3"
                            placeholder="Masukkan keterangan tambahan jika perlu..."><?= $data_update['keterangan'] ?? '' ?></textarea>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="button" class="cancel-btn" data-redirect="operasional.php">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                    <button type="submit" class="save-btn">
                        <i class="fas fa-save"></i> Simpan
                    </button>
                </div>
            </form>
        </section>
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
    <script src="../../assets/js/Eksport/eksport_operasional.js"></script>
    <script src="../../assets/js/Generate/generate_SKUoperasional.js?v=2"></script>
    <script src="../../assets/js/global_theme.js"></script>
    <script src="../../assets/js/Setting/change_theme.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/tom-select/dist/js/tom-select.complete.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.25/jspdf.plugin.autotable.min.js"></script>
    <script>
        const satuanSelect = new TomSelect("#satuan", {
            create: false,
            sortField: {
                field: "text",
                direction: "asc"
            },
            placeholder: "-- Pilih Satuan --",
            onInitialize: function() {
                const wrapper = this.wrapper;
                wrapper.classList.add('ts-icon-left'); // ← Tambahkan class ke wrapper

                const control = wrapper.querySelector('.ts-control');

                // Buat ikon
                const icon = document.createElement('i');
                icon.className = 'fas fa-balance-scale ts-icon'; // ← Gunakan class 'ts-icon'

                // Masukkan ikon ke dalam ts-control
                control.insertAdjacentElement('afterbegin', icon);
            }
        });
    </script>

</body>

</html>