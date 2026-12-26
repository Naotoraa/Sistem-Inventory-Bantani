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
$tglDari = app_search_text($_GET['tgl_dari'] ?? '', 10);
$tglSampai = app_search_text($_GET['tgl_sampai'] ?? '', 10);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Bantani - Operasional</title>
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
    <link href="../../assets/vendor/tom-select/tom-select.min.css" rel="stylesheet">
    <link href="../../assets/vendor/fontawesome/css/all.min.css" rel="stylesheet">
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
            'trail' => ['Bantani Inventory', 'Operations', 'Expenses', 'Operasional'],
            'title' => 'Biaya Operasional',
            'strong' => 'Catat',
            'lede' => 'pengeluaran operasional harian beserta rincian dan buktinya.',
        ];
        include __DIR__ . '/../../partials/page_header.php';
        ?>

        <section class="card operation-card">
            <?php
            $filterConfig = [
                'action' => 'operasional.php',
                'search_value' => $searchKeyword,
                'search_placeholder' => 'Cari nama...',
                // Pilihan bulan dihapus supaya periodenya hanya diatur oleh
                // rentang tanggal dan tidak terbaca ganda.
                'date_range' => true,
                'tgl_dari' => $tglDari,
                'tgl_sampai' => $tglSampai,
            ];
            include __DIR__ . '/../../partials/filter_toolbar.php';
            ?>

        <h2 class="table-heading">Data Biaya Operasional</h2>

        <table id="Table">
            <thead id="tabel-expenses">
                <tr>
                    <th style="text-align: center;">No</th>
                    <th style="text-align: center;">SKU</th>
                    <th style="text-align: center;">Tanggal</th>
                    <th style="text-align: center;">Nama</th>
                    <th style="text-align: center;">QTY</th>
                    <th style="text-align: center;">Satuan</th>
                    <th style="text-align: center;">Tempat</th>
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
                    $searchKeyword !== '' || $periodRange !== null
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
                            <td>' . (($row['tempat'] ?? '') !== '' ? htmlspecialchars($row['tempat'], ENT_QUOTES, 'UTF-8') : '&mdash;') . '</td>
                            <td>Rp ' . app_uang_tampil($row['harga']) . '</td>
                            <td>Rp ' . app_uang_tampil($row['jumlah']) . '</td>
                            <td>' . htmlspecialchars($row['keterangan'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>
                            <td>' . $deleteAction . '<button type="button" class="edit-btn" data-link="' . $editUrl . '"><i class="fas fa-edit"></i></button></td>
                        </tr>';
                        $no++;
                    }
                } else {
                    echo "<tr><td colspan='11'>Tidak ada data.</td></tr>";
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
                <?php $importModuleKey = 'operasional'; include __DIR__ . '/../../partials/excel_import_widget.php'; ?>
            </div>
            <div class="pagination" id="pagination-barang">
                <?= app_search_pagination_html($searchPage['page'], $searchPage['total_pages']) ?>
            </div>
        </div>
        </section>

        <section class="form-container card operation-form-card form-split" id="form_edit_insert">
            <aside class="form-split__aside">
                <span class="form-split__icon"><i class="fas fa-receipt" aria-hidden="true"></i></span>
                <h2 class="table-title form-split__title" id="table-title-form">
                <?= isset($data_update) ? 'Update' : 'Input' ?> Biaya Operasional</h2>
            </aside>
            <div class="form-split__main">
            <?php
            if (!isset($data_update)) {
                $sku = 'OP' . substr(time(), -4) . rand(10, 99);
            }
            ?>
            <form action="operasional.php" method="POST">
                <!-- Penyaring yang sedang aktif ikut dikirim supaya halaman kembali ke
                     tampilan yang sama setelah data disimpan, bukan ke daftar penuh. -->
                <input type="hidden" name="kembali" value="<?= htmlspecialchars(http_build_query(app_filter_params()), ENT_QUOTES, 'UTF-8') ?>">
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
                    <label for="tempat">Tempat</label>
                    <div class="input-wrapper unit-input-wrapper"
                        style="display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-map-marker-alt"></i>
                        <select id="tempat" name="tempat" required style="flex: 1;">
                            <option value="">Pilih tempat</option>
                            <?php
                            // Baris lama belum punya tempat, jadi nilainya bisa
                            // kosong dan pilihan awalnya dibiarkan tidak terpilih.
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
                        <input type="text" name="harga" id="harga" required placeholder="Contoh: 20.000,50"
                            inputmode="decimal"
                            value="<?= isset($data_update) ? app_uang_tampil($data_update['harga']) : '' ?>"
                            oninput="formatRupiah(this); hitungJumlah();" style="flex: 1;">
                    </div>
                </div>

                <div class="form-group-card">
                    <label>Jumlah (Rp)</label>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-calculator"></i>
                        <input type="text" name="jumlah" id="jumlah" readonly
                            value="<?= isset($data_update) ? app_uang_tampil($data_update['jumlah']) : '' ?>"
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
    <script src="../../assets/js/uang.js?v=1"></script>
    <script src="../../assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/Button/button.js?v=4"></script>
    <script src="../../assets/js/Button/button_cancel.js?v=2"></script>
    <script src="../../assets/js/Button/button_delete.js?v=3"></script>
    <script src="../../assets/js/Button/button_save.js?v=4"></script>
    <script src="../../assets/js/Opsional/live_search.js?v=6"></script>
    <script src="../../assets/js/Eksport/eksport_operasional.js?v=5"></script>
    <script src="../../assets/js/Generate/generate_SKUoperasional.js?v=2"></script>
    <script src="../../assets/js/global_theme.js"></script>
    <script src="../../assets/js/Setting/change_theme.js?v=2"></script>

    <script src="../../assets/vendor/sweetalert2/sweetalert2.all.min.js"></script>
    <script src="../../assets/vendor/tom-select/tom-select.complete.min.js"></script>
    <script src="../../assets/vendor/jspdf/jspdf.umd.min.js"></script>
    <script src="../../assets/vendor/jspdf/jspdf.plugin.autotable.min.js"></script>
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