<?php
// Memuat konfigurasi aplikasi dan data dashboard dari pengolah backend yang ada.
require_once '../../settings.php';
?>
<?php
include '../../config/logic/logic_dashboard.php';

// Menetapkan nilai awal agar tampilan dan grafik tetap memiliki data yang aman.
$log             = $log ?? [];
$total_stok      = $total_stok ?? 0;
$qty_masuk       = $qty_masuk ?? 0;
$qty_keluar      = $qty_keluar ?? 0;
$qty_migrasi     = $qty_migrasi ?? 0;
$qty_eror        = $qty_eror ?? 0;
$exp_operasional = $exp_operasional ?? 0;
$exp_service     = $exp_service ?? 0;
$exp_cicilan     = $exp_cicilan ?? 0;
$exp_utilitas    = $exp_utilitas ?? 0;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Bantani - Dashboard</title>
    <link rel="icon" href="../../assets/img/Bantani 1.png" type="image/x-icon">

    <link rel="stylesheet" href="../../assets/css/style.css?v=11">
    <link rel="stylesheet" href="../../assets/css/dark_mode.css?v=26">
    <link rel="stylesheet" href="../../assets/css/Menu/dashboard.css?v=25">
    <link rel="stylesheet" href="../../assets/css/Partials/navbar.css?v=10">
    <link rel="stylesheet" href="../../assets/css/Partials/sidebar.css?v=9">
    <link rel="stylesheet" href="../../assets/css/Partials/footer.css?v=7">
    <link rel="stylesheet" href="../../assets/css/Opsional/diagram.css">
    <link rel="stylesheet" href="../../assets/css/Opsional/pagination.css?v=2">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <link
        href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700&family=Playfair+Display:wght@700&family=Lobster&display=swap"
        rel="stylesheet">

</head>

<body class="flex flex-col min-h-screen">

    <script src="../../assets/js/init_theme.js"></script>

    <!-- Memuat bilah navigasi bersama tanpa mengubah rute atau sesi pengguna. -->
    <div id="navbar-container">
        <?php include __DIR__ . '/../../partials/navbar.php'; ?>
    </div>

    <!-- Memuat menu samping bersama untuk akses ke seluruh modul. -->
    <div id="sidebar-placeholder">
        <?php include __DIR__ . '/../../partials/sidebar.php'; ?>
    </div>

    <main class="dashboard-main">
        <?php
        $pageHeader = [
            'trail' => ['Bantani Inventory', 'Overview', 'Dashboard'],
            'title' => 'Dashboard',
            'strong' => 'Pantau',
            'lede' => 'ringkasan stok, biaya, dan aktivitas terkini dalam satu halaman.',
        ];
        include __DIR__ . '/../../partials/page_header.php';
        ?>

        <section class="content">
        <!-- Kartu ringkasan memakai nilai stok yang sudah disediakan backend. -->
        <div class="card-container mb-2">
            <a href="../../pages/Inventory/manage_stok.php" style="text-decoration: none; color: inherit;">
                <div class="card">
                    <div class="card-header">
                        <h3 class="orange"><?= number_format($total_stok) ?></h3>
                        <p>Total Stok</p>
                    </div>
                    <i class="fas fa-box icon orange"></i>
                </div>
            </a>

            <a href="../../pages/Inventory/barang_masuk.php" style="text-decoration: none; color: inherit;">
                <div class="card">
                    <div class="card-header">
                        <h3 class="green"><?php echo $qty_masuk; ?></h3>
                        <p>Barang Masuk</p>
                    </div>
                    <i class="fas fa-arrow-down icon green"></i>
                </div>
            </a>

            <a href="../../pages/Inventory/barang_keluar.php" style="text-decoration: none; color: inherit;">
                <div class="card">
                    <div class="card-header">
                        <h3 class="red"><?php echo $qty_keluar; ?></h3>
                        <p>Barang Keluar</p>
                    </div>
                    <i class="fas fa-arrow-up icon red"></i>
                </div>
            </a>

            <a href="../../pages/Inventory/barang_migrasi.php" style="text-decoration: none; color: inherit;">
                <div class="card">
                    <div class="card-header">
                        <h3 class="blue"><?php echo $qty_migrasi; ?></h3>
                        <p>Barang Migrasi</p>
                    </div>
                    <i class="fas fa-exchange-alt icon blue"></i>
                </div>
            </a>

            <a href="../../pages/Inventory/barang_eror.php" style="text-decoration: none; color: inherit;">
                <div class="card">
                    <div class="card-header">
                        <h3 class="purple"><?php echo $qty_eror; ?></h3>
                        <p>Barang Eror</p>
                    </div>
                    <i class="fas fa-tools icon purple"></i>
                </div>
            </a>
        </div>
        <!-- Grafik membaca nilai PHP yang diteruskan pada bagian skrip halaman. -->
        <div class="grafik-container">
            <div class="grafik-card">
                <h5 class="judul-grafik">Pengelolaan Barang</h5>
                <div id="bar-chart"></div>
            </div>
            <div class="grafik-card grafik-card--expenses">
                <h5 class="judul-grafik">Expenses</h5>
                <div id="donut-chart"></div>
            </div>
        </div>
    </section>

        <!-- Tabel aktivitas tetap memakai log dan tautan modul yang sudah ada. -->
        <section class="table_aktifitas">
            <h2 class="judul table-heading">Aktivitas Terkini</h2>

            <div class="activity-table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal &amp; Waktu</th>
                            <th>Kode Ref</th>
                            <th>Nama Aktivitas</th>
                            <th>Deskripsi</th>
                            <th>Kategori</th>
                            <th>Jumlah / Nilai</th>
                            <th>Diinput Oleh</th>
                        </tr>
                    </thead>
                    <tbody id="tabel-data">
                <?php
                // Memetakan setiap jenis aktivitas ke halaman modul terkait.
                $no = 1;
                foreach ($log as $row) {
                    $aktivitas = $row['aktivitas'];
                    $url_aktivitas = '#';
                    $badge_class = '';
                    $kode_ref = $row['kode_ref'] ?? '-';

                    switch ($aktivitas) {
                        case 'Barang Masuk':
                            $url_aktivitas = '../Inventory/barang_masuk.php';
                            $badge_class = 'badge-masuk';
                            break;
                        case 'Barang Keluar':
                            $url_aktivitas = '../Inventory/barang_keluar.php';
                            $badge_class = 'badge-keluar';
                            break;
                        case 'Barang Migrasi':
                            $url_aktivitas = '../Inventory/barang_migrasi.php';
                            $badge_class = 'badge-migrasi';
                            break;
                        case 'Barang Error':
                            $url_aktivitas = '../Inventory/barang_eror.php';
                            $badge_class = 'badge-error';
                            break;
                        case 'Operasional':
                            $url_aktivitas = '../Expenses/operasional.php';
                            $badge_class = 'badge-expense';
                            break;
                        case 'Service':
                            $url_aktivitas = '../Expenses/services.php';
                            $badge_class = 'badge-expense';
                            break;
                        case 'Cicilan':
                            $url_aktivitas = '../Expenses/cicilan.php';
                            $badge_class = 'badge-expense';
                            break;
                        case 'Utilitas':
                            $url_aktivitas = '../Expenses/utilitas.php';
                            $badge_class = 'badge-expense';
                            break;
                    }

                    $safeKodeRef = htmlspecialchars((string) $kode_ref, ENT_QUOTES, 'UTF-8');

                    // Baris yang dibuat sebelum kolom pencatat ada tidak punya
                    // informasi ini, jadi ditandai strip, bukan ditebak.
                    // Baris barang memakai kategori asli dari tabelnya. Keempat
                    // tabel pengeluaran tidak menyimpan kategori, tapi jenis
                    // biayanya sudah tersirat dari aktivitasnya sendiri, jadi
                    // itu yang dipakai alih-alih dibiarkan kosong.
                    $labelBiaya = [
                        'Operasional' => 'Biaya Operasional',
                        'Service' => 'Biaya Service',
                        'Cicilan' => 'Biaya Cicilan',
                        'Utilitas' => 'Biaya Utilitas',
                    ];
                    $kategori = trim((string) ($row['stock_category'] ?? ''));
                    if ($kategori === '') {
                        $kategori = $labelBiaya[$aktivitas] ?? '';
                    }
                    $kategoriMarkup = $kategori === ''
                        ? '<span class="activity-user-empty">&mdash;</span>'
                        : htmlspecialchars($kategori, ENT_QUOTES, 'UTF-8');

                    // Stok ditampilkan dengan satuannya, pengeluaran sebagai rupiah.
                    // Jenisnya ikut dari kueri agar halaman tidak perlu menebak
                    // dari nama aktivitas.
                    $nilai = $row['nilai'] ?? null;
                    if ($nilai === null || $nilai === '') {
                        $nilaiMarkup = '<span class="activity-user-empty">&mdash;</span>';
                    } elseif (($row['nilai_tipe'] ?? '') === 'rupiah') {
                        $nilaiMarkup = 'Rp ' . number_format((float) $nilai, 0, ',', '.');
                    } else {
                        $nilaiSatuan = trim((string) ($row['nilai_satuan'] ?? ''));
                        $nilaiMarkup = number_format((float) $nilai, 0, ',', '.')
                            . ($nilaiSatuan === '' ? '' : ' ' . htmlspecialchars($nilaiSatuan, ENT_QUOTES, 'UTF-8'));
                    }

                    // Semua jenis aktivitas membuka modal yang sama; jenisnya
                    // dikirim apa adanya lewat data-stock-type, jadi penambahan
                    // modul baru tidak perlu menyentuh berkas ini.
                    $nilaiTeks = $nilai === null || $nilai === ''
                        ? ''
                        : strip_tags($nilaiMarkup);
                    $referenceMarkup = $safeKodeRef;
                    if ($safeKodeRef !== '') {
                        $referenceMarkup = '<button type="button" class="item-id-link" data-bs-toggle="modal"'
                            . ' data-bs-target="#tableStockInfoModal"'
                            . ' data-stock-type="' . htmlspecialchars($aktivitas, ENT_QUOTES, 'UTF-8') . '"'
                            . ' data-stock-id="' . $safeKodeRef . '"'
                            . ' data-stock-name="' . htmlspecialchars((string) ($row['stock_name'] ?? ''), ENT_QUOTES, 'UTF-8') . '"'
                            . ' data-stock-category="' . htmlspecialchars($kategori, ENT_QUOTES, 'UTF-8') . '"'
                            . ' data-stock-unit="' . htmlspecialchars((string) ($row['stock_unit'] ?? ''), ENT_QUOTES, 'UTF-8') . '"'
                            . ' data-stock-summary="' . htmlspecialchars((string) ($row['detail'] ?? ''), ENT_QUOTES, 'UTF-8') . '"'
                            . ' data-stock-amount="' . htmlspecialchars($nilaiTeks, ENT_QUOTES, 'UTF-8') . '"'
                            . ' data-stock-date="' . htmlspecialchars(app_tanggal_ringkas($row['waktu'], true), ENT_QUOTES, 'UTF-8') . '"'
                            . ' aria-label="Lihat detail ' . $safeKodeRef . '">'
                            . $safeKodeRef . '</button>';
                    }

                    $pengguna = trim((string) ($row['pengguna'] ?? ''));
                    $penggunaMarkup = $pengguna === ''
                        ? '<span class="activity-user-empty">&mdash;</span>'
                        : htmlspecialchars($pengguna, ENT_QUOTES, 'UTF-8');

                    echo "<tr>
                            <td class='activity-number'>$no</td>
                            <td class='activity-date'>" . htmlspecialchars(app_tanggal_ringkas($row['waktu'], true), ENT_QUOTES, 'UTF-8') . "</td>
                            <td class='activity-reference'>{$referenceMarkup}</td>
                            <td><a href='" . htmlspecialchars($url_aktivitas, ENT_QUOTES, 'UTF-8') . "' class='badge-aktivitas " . htmlspecialchars($badge_class, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($aktivitas, ENT_QUOTES, 'UTF-8') . "</a></td>
                            <td class='activity-detail'>" . htmlspecialchars((string) ($row['detail_ringkas'] ?? $row['detail'] ?? ''), ENT_QUOTES, 'UTF-8') . "</td>
                            <td class='activity-category'>{$kategoriMarkup}</td>
                            <td class='activity-amount'>{$nilaiMarkup}</td>
                            <td class='activity-user'>{$penggunaMarkup}</td>
                          </tr>";
                    $no++;
                }
                ?>
                    </tbody>
                </table>
            </div>
            <div class="pagination" id="pagination-barang"></div>
        </section>
    </main>


    <?php include __DIR__ . '/../../partials/stock_info_modal.php'; ?>

    <footer class="footer-container py-20 px-4 text-white">
        <div id="footer-placeholder">
            <?php include __DIR__ . '/../../partials/footer.html'; ?>
        </div>
    </footer>

    <script src="https://code.highcharts.com/highcharts.js"></script>
    <script src="https://code.highcharts.com/highcharts-3d.js"></script>
    <script src="https://code.highcharts.com/modules/cylinder.js"></script>
    <script src="https://code.highcharts.com/modules/variable-pie.js"></script>

    <script>
        // Meneruskan hasil perhitungan dashboard PHP ke grafik tanpa mengubah rumus stok.
        const dataMasuk = <?= (float)($qty_masuk ?: 0) ?>;
        const dataKeluar = <?= (float)($qty_keluar ?: 0) ?>;
        const dataMigrasi = <?= (float)($qty_migrasi ?: 0) ?>;
        const dataError = <?= (float)($qty_eror ?: 0) ?>;
        const dataTotalStok = <?= (float)($total_stok ?: 0) ?>;

        const expOps = <?= (float)($exp_operasional ?: 0) ?>;
        const expSvc = <?= (float)($exp_service ?: 0) ?>;
        const expCic = <?= (float)($exp_cicilan ?: 0) ?>;
        const expUtl = <?= (float)($exp_utilitas ?: 0) ?>;
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/Inventory/table_stock_info_modal.js?v=2"></script>
    <script src="../../assets/js/global_theme.js"></script>
    <script src="../../assets/js/Menu/dashboard.js"></script>
    <script src="../../assets/js/Opsional/pagination.js"></script>
    <script src="../../assets/js/Opsional/grafik.js?v=10"></script>
    <script src="../../assets/js/Setting/change_theme.js?v=2"></script>
</body>

</html>