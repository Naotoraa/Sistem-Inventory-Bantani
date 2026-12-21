<?php
require_once '../../settings.php';
require_once '../../config/search.php';
require '../../config/logic/logic_cicilan.php';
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
    <title>Inventory Bantani - Cicilan</title>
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
            'trail' => ['Bantani Inventory', 'Operations', 'Expenses', 'Cicilan'],
            'title' => 'Cicilan',
            'strong' => 'Pantau',
            'lede' => 'angsuran kendaraan dan aset beserta jadwal pembayarannya.',
        ];
        include __DIR__ . '/../../partials/page_header.php';
        ?>
        <section class="card operation-card">
            <?php
            $filterConfig = [
                'action' => 'cicilan.php',
                'search_value' => $searchKeyword,
                'search_placeholder' => 'Cari nama barang...',
                // Pilihan bulan dihapus supaya periodenya hanya diatur oleh
                // rentang tanggal dan tidak terbaca ganda.
                'date_range' => true,
                'tgl_dari' => $tglDari,
                'tgl_sampai' => $tglSampai,
            ];
            include __DIR__ . '/../../partials/filter_toolbar.php';
            ?>
            <h2 class="table-heading">Data Biaya Cicilan</h2>

            <table id="Table">
                <thead id="tabel-expenses">
                    <tr>
                        <th style="text-align: center;">No</th>
                        <th style="text-align: center;">No Cicilan</th>
                        <th style="text-align: center;">Nama Barang</th>
                        <th style="text-align: center;">Tanggal</th>
                        <th style="text-align: center;">Pokok</th>
                        <th style="text-align: center;">Bunga</th>
                        <th style="text-align: center;">Total</th>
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
                        $conditions[] = "(LOWER(CAST(id_cicilan AS CHAR)) LIKE LOWER(?) OR LOWER(no_cicilan) LIKE LOWER(?) OR LOWER(nama_barang) LIKE LOWER(?) OR LOWER(keterangan) LIKE LOWER(?))";
                        $pattern = '%' . $searchKeyword . '%';
                        $queryTypes .= 'ssss';
                        array_push($queryValues, $pattern, $pattern, $pattern, $pattern);
                    }
                    // Rentang tanggal eksplisit menang atas pilihan bulan.
                    $periodRange = app_search_period_range($selectedMonth, $tglDari, $tglSampai);
                    if ($periodRange !== null) {
                        if ($periodRange[0] !== null) {
                            $conditions[] = "tanggal_cicilan >= ?";
                            $queryTypes .= 's';
                            $queryValues[] = $periodRange[0];
                        }
                        if ($periodRange[1] !== null) {
                            $conditions[] = "tanggal_cicilan < ?";
                            $queryTypes .= 's';
                            $queryValues[] = $periodRange[1];
                        }
                    }

                    $baseSql = "SELECT * FROM cicilan WHERE " . implode(' AND ', $conditions);
                    $searchPage = app_search_paginate(
                        $conn,
                        $baseSql,
                        'ORDER BY tanggal_cicilan DESC, id_cicilan DESC',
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
                    if ($result && $result->num_rows > 0):
                        foreach ($result as $row): ?>
                            <tr>
                                <!-- Nomor urut (hanya untuk tampilan) -->
                                <td style="text-align: center;"><?= $no++ ?></td>

                                <!-- Plat nomor / No Cicilan -->
                                <td style="text-align: center;"><?= htmlspecialchars($row['no_cicilan']) ?></td>

                                <td><?= htmlspecialchars($row['nama_barang']) ?></td>
                                <td><?= htmlspecialchars($row['tanggal_cicilan']) ?></td>
                                <td>Rp <?= number_format($row['pokok_cicilan'], 0, ',', '.') ?></td>
                                <td>Rp <?= number_format($row['bunga_cicilan'], 0, ',', '.') ?></td>
                                <td>Rp <?= number_format($row['total_cicilan'], 0, ',', '.') ?></td>
                                <td><?= htmlspecialchars($row['keterangan']) ?></td>
                                <td style="text-align: center;">
                                    <?php if (app_user_can($conn, 'expenses', 'delete')): ?>
                                    <button class="delete-btn" data-link="?hapus_data=<?= $row['id_cicilan'] ?>">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                    <?php endif; ?>

                                    <button class="edit-btn" data-link="?update_row=<?= $row['id_cicilan'] ?>#form_edit_insert">
                                        <i class="fas fa-edit"></i>
                                    </button>

                                </td>
                            </tr>
                        <?php endforeach;
                    else: ?>
                        <tr>
                            <td colspan="9" style="text-align: center;">Tidak ada data.</td>
                        </tr>
                    <?php endif; ?>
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
                    <?php $importModuleKey = 'cicilan'; include __DIR__ . '/../../partials/excel_import_widget.php'; ?>
                </div>
                <div class="pagination" id="pagination-barang">
                    <?= app_search_pagination_html($searchPage['page'], $searchPage['total_pages']) ?>
                </div>
            </div>
        </section>

        <section class="form-container card operation-form-card form-split">
            <aside class="form-split__aside">
                <span class="form-split__icon"><i class="fas fa-credit-card" aria-hidden="true"></i></span>
                <h2 class="table-title form-split__title" id="table-title-form">
                <?= isset($data_update) ? 'Update' : 'Input'; ?> Biaya Cicilan
                </h2>
            </aside>
            <div class="form-split__main">
            <?php
            if (!isset($data_update)) {
                $no_cicilan = 'CIC-' . substr(time(), -4) . chr(rand(65, 90));
            }
            ?>
            <form action="cicilan.php" method="POST">
                <!-- Penyaring yang sedang aktif ikut dikirim supaya halaman kembali ke
                     tampilan yang sama setelah data disimpan, bukan ke daftar penuh. -->
                <input type="hidden" name="kembali" value="<?= htmlspecialchars(http_build_query(app_filter_params()), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="action" value="<?= isset($data_update) ? 'update' : 'insert' ?>">
                <input type="hidden" name="id_cicilan" value="<?= $data_update['id_cicilan'] ?? '' ?>">
                <input type="hidden" name="no_cicilan" value="<?= $data_update['no_cicilan'] ?? $no_cicilan ?>">

                <div class="form-group-card">
                    <label>No Cicilan</label>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-hashtag"></i>
                        <input type="text" name="no_cicilan" required placeholder="Contoh: A 3892 GH"
                            value="<?= $data_update['no_cicilan'] ?? '' ?>" <?= isset($data_update) ? 'readonly' : '' ?>
                            class="<?= isset($data_update) ? 'readonly-input' : '' ?>" style="flex: 1;">
                    </div>
                </div>

                <div class="form-group-card">
                    <label>Nama Barang</label>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-box-open"></i>
                        <input type="text" name="nama_barang" required placeholder="Contoh: Mobil Carry, Motor Revo"
                            value="<?= $data_update['nama_barang'] ?? '' ?>" style="flex: 1;">
                    </div>
                </div>

                <div class="form-group-card">
                    <label>Tanggal Cicilan</label>
                    <div style="display: flex; align-items: center; gap: 10px; cursor: pointer;"
                        onclick="this.querySelector('input').showPicker()">
                        <i class="fas fa-calendar-alt" style="margin-top: 4px;"></i>
                        <input type="date" name="tanggal_cicilan" required
                            value="<?= $data_update['tanggal_cicilan'] ?? '' ?>" style="flex: 1;">
                    </div>
                </div>

                <div class="form-group-card">
                    <label>Pokok Cicilan (Rp)</label>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-coins"></i>
                        <input type="text" name="pokok_cicilan" id="pokok" required placeholder="Contoh: 2.220.000"
                            oninput="formatRupiah(this); hitungTotal()"
                            value="<?= isset($data_update) ? number_format($data_update['pokok_cicilan'], 0, ',', '.') : '' ?>"
                            style="flex: 1;">
                    </div>
                </div>

                <div class="form-group-card">
                    <label>Bunga Cicilan (Rp)</label>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-hand-holding-usd"></i>
                        <input type="text" name="bunga_cicilan" id="bunga" required placeholder="Contoh: 22.500"
                            oninput="formatRupiah(this); hitungTotal()"
                            value="<?= isset($data_update) ? number_format($data_update['bunga_cicilan'], 0, ',', '.') : '' ?>"
                            style="flex: 1;">
                    </div>
                </div>

                <div class="form-group-card">
                    <label>Total Cicilan (Rp)</label>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-calculator"></i>
                        <input type="text" name="total_cicilan" id="total" readonly
                            value="<?= isset($data_update) ? number_format($data_update['total_cicilan'], 0, ',', '.') : '' ?>"
                            style="flex: 1;">
                    </div>
                </div>

                <div class="form-group-card">
                    <label>Keterangan</label>
                    <div style="display: flex; align-items: flex-start; gap: 10px;">
                        <i class="fas fa-info-circle" style="margin-top: -13px;"></i>
                        <textarea name="keterangan" placeholder="Contoh: Cicilan bulan ke-4 atau leasing ABC"
                            style="flex: 1;"><?= $data_update['keterangan'] ?? '' ?></textarea>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="button" class="cancel-btn" data-redirect="cicilan.php">
                        <i class="fas fa-times"></i> Cancel</button>
                    <button type="submit" class="save-btn"><i class="fas fa-save"></i> Save</button>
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

    <script>
        function formatRupiah(input) {
            let angka = input.value.replace(/\D/g, '');
            input.value = angka.replace(/\B(?=(\d{3})+(?!\d))/g, ".");
        }

        function getNumberFromRupiah(rp) {
            return parseInt(rp.replace(/\./g, '')) || 0;
        }

        function hitungTotal() {
            const pokok = getNumberFromRupiah(document.getElementById('pokok').value);
            const bunga = getNumberFromRupiah(document.getElementById('bunga').value);
            const total = pokok + bunga;
            document.getElementById('total').value = total.toLocaleString('id-ID');
        }
    </script>

    <!-- Bundel Bootstrap dipakai modal Import Excel. Tanpa ini tombolnya
         tidak membuka apa-apa, sementara CSS-nya sudah dimuat di atas. -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/Button/button.js?v=4"></script>
    <script src="../../assets/js/Button/button_cancel.js?v=2"></script>
    <script src="../../assets/js/Button/button_delete.js?v=3"></script>
    <script src="../../assets/js/Button/button_save.js?v=4"></script>
    <script src="../../assets/js/Opsional/live_search.js?v=6"></script>
    <script src="../../assets/js/Eksport/eksport_cicilan.js?v=5"></script>
    <script src="../../assets/js/global_theme.js"></script>
    <script src="../../assets/js/Setting/change_theme.js?v=2"></script>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>

</body>

</html>