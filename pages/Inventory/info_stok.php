<?php require_once '../../settings.php'; ?>
<?php
require_once __DIR__ . '/../../config/session_boot.php';

if (!isset($_SESSION['username'])) {
    header("Location: ../Menu/login.php?expired=1");
    exit();
}


require '../../config/conn.php';
include '../../config/logic/logic_info.php';

/** @var mysqli_result $result */ // <-- Tambah komentar ini
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Bantani - Info Stok</title>
    <link rel="icon" href="../../assets/img/Bantani 1.png" type="image/x-icon">

    <link rel="stylesheet" href="../../assets/css/style.css?v=12">
    <link rel="stylesheet" href="../../assets/css/dark_mode.css?v=27">
    <link rel="stylesheet" href="../../assets/css/Menu/info_stok.css?v=3">
    <link rel="stylesheet" href="../../assets/css/Partials/navbar.css?v=10">
    <link rel="stylesheet" href="../../assets/css/Partials/sidebar.css?v=9">
    <link rel="stylesheet" href="../../assets/css/Partials/footer.css?v=7">
    <link rel="stylesheet" href="../../assets/css/Operations/live-search.css?v=2">

    <link href="../../assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/vendor/fontawesome/css/all.min.css" rel="stylesheet">
</head>

<body class="flex flex-col min-h-screen">

    <script src="../../assets/js/init_theme.js"></script>

    <div id="navbar-container">
        <?php include __DIR__ . '/../../partials/navbar.php'; ?>
    </div>

    <div id="sidebar-placeholder">
        <?php include __DIR__ . '/../../partials/sidebar.php'; ?>
    </div>

    <div class="content-container">
        <?php
        $pageHeader = [
            'trail' => ['Bantani Inventory', 'Inventory', 'Stock', 'Info Stok'],
            'title' => 'Info Stok',
            'strong' => 'Telusuri',
            'lede' => 'posisi stok terkini setiap barang beserta rinciannya.',
        ];
        include __DIR__ . '/../../partials/page_header.php';
        ?>

        <?php
        $filterConfig = [
            'action' => 'info_stok.php',
            'search_value' => $cari,
            'search_placeholder' => 'Cari barang...',
            // Halaman ini menampilkan posisi stok terkini, bukan rekap per
            // periode, jadi pilihan bulan dan rentang tanggal tidak dipakai.
            'popover_label' => 'Filter Stok',
            'live_results' => '.info-stok-section',
            'live_pagination' => '#pagination-stok',
            'live_modals' => '.stock-info-modal',
            // Status stok bukan penyaring periode, jadi tampil langsung di
            // baris toolbar seperti di Manage Stok, bukan di dalam popover.
            'inline_filters' => [
                // Hanya stok yang hampir habis yang dipakai di sini; pilihan
                // tersedia dan habis dibuang karena tidak terpakai. Logika di
                // logic_info.php tetap mengenali keduanya bila dipanggil lewat URL.
                [
                    'name' => 'status',
                    'label' => 'Stok',
                    'value' => $stockStatus,
                    'icon' => 'fa-triangle-exclamation',
                    'placeholder' => 'Filter Stok',
                    'options' => [
                        '' => 'Semua Stok',
                        'low' => 'Stok Hampir Habis',
                    ],
                ],
            ],
        ];
        include __DIR__ . '/../../partials/filter_toolbar.php';
        ?>

        <p id="search-status" data-search-status role="status" aria-live="polite">
            <?= htmlspecialchars($searchStatusMessage, ENT_QUOTES, 'UTF-8') ?>
        </p>

        <section class="info-stok-section">
            <?php if ($result->num_rows === 0): ?>
            <p class="search-empty-state">Data tidak ditemukan.</p>
            <?php else: ?>
            <?php while ($row = mysqli_fetch_assoc($result)): ?>
            <?php
            $stockModalId = 'stock-info-' . substr(hash('sha256', (string) $row['id_barang']), 0, 16);
            $stokVal = (int) ($row['stok_akhir'] ?? 0);
            $badgeClass = $stokVal <= 0 ? 'badge-out' : ($stokVal <= APP_LOW_STOCK_THRESHOLD ? 'badge-low' : 'badge-normal');
            ?>
                <div class="stok-card" data-card-id="<?= htmlspecialchars($row['id_barang'], ENT_QUOTES, 'UTF-8') ?>">
                    <div class="card-img-wrapper">
                        <button type="button" class="stock-image-trigger" data-bs-toggle="modal"
                            data-bs-target="#<?= $stockModalId ?>"
                            aria-label="Lihat informasi <?= htmlspecialchars($row['nama_barang'], ENT_QUOTES, 'UTF-8') ?>">
                            <img src="<?= htmlspecialchars($row['foto'] ?? '') ?>"
                                alt="<?= htmlspecialchars($row['nama_barang']) ?>" loading="lazy"
                                onerror="this.onerror=null;this.src='../../assets/img/Bantani 1.png';">
                        </button>
                    </div>

                    <div class="stok-info">
                        <span class="category-badge"><?php echo htmlspecialchars($row['kategori']); ?></span>
                        <button type="button" class="stock-id-link" data-bs-toggle="modal"
                            data-bs-target="#<?= $stockModalId ?>"
                            aria-label="Lihat informasi stok <?= htmlspecialchars($row['id_barang'], ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($row['id_barang'], ENT_QUOTES, 'UTF-8') ?>
                        </button>
                        <h3><?php echo htmlspecialchars($row['nama_barang']); ?></h3>

                        <div class="stok-footer">
                            <span class="stok-label">Tersedia:</span>
                            <span class="stok-quantity <?= $badgeClass ?>"><?php echo number_format($stokVal); ?>
                                <?php echo htmlspecialchars($row['satuan'] ?? 'Unit'); ?></span>
                        </div>
                    </div>
                </div>

                <div class="modal fade stock-info-modal modal-estetik" id="<?= $stockModalId ?>" tabindex="-1"
                    aria-labelledby="<?= $stockModalId ?>-title" aria-hidden="true"
                    data-stock-id="<?= htmlspecialchars($row['id_barang'], ENT_QUOTES, 'UTF-8') ?>">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <div class="modal-header v2-header">
                                <div class="d-flex align-items-center gap-3">
                                    <span class="v2-header-icon"><i class="fas fa-box"></i></span>
                                    <div>
                                        <h2 class="modal-title v2-title mb-0" id="<?= $stockModalId ?>-title">
                                            <?= htmlspecialchars($row['nama_barang'], ENT_QUOTES, 'UTF-8') ?>
                                        </h2>
                                        <div class="text-white-50" style="font-size: 12px;">ID: <?= htmlspecialchars($row['id_barang'], ENT_QUOTES, 'UTF-8') ?></div>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="v2-cat-pill">
                                        <i class="fas fa-tag me-1"></i><?= htmlspecialchars($row['kategori'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <button type="button" class="btn-close btn-close-white shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                </div>
                            </div>
                            <div class="modal-body">
                                <?php
                                $fotoPath = htmlspecialchars($row['foto'] ?? '', ENT_QUOTES, 'UTF-8');
                                $fileInputId = 'info_foto_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', (string) $row['id_barang']);
                                ?>
                                <div class="v2-top-grid">
                                    <div>
                                        <div class="v2-photo-box">
                                            <img class="stock-detail-image"
                                                src="<?= $fotoPath ?>"
                                                alt="<?= htmlspecialchars($row['nama_barang'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy"
                                                onerror="this.onerror=null;this.src='../../assets/img/Bantani 1.png';">
                                        </div>
                                        <?php if (app_user_can($conn, 'inventory', 'update')): ?>
                                            <form class="info-foto-form d-flex gap-2" data-id="<?= htmlspecialchars($row['id_barang'], ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="action_info_upload_foto" value="1">
                                                <input type="hidden" name="id_barang_foto" value="<?= htmlspecialchars($row['id_barang'], ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="file" id="<?= $fileInputId ?>" name="foto" accept="image/*" class="d-none">
                                                <label for="<?= $fileInputId ?>" class="btn btn-outline-secondary flex-fill mb-0 text-nowrap py-2" style="font-size: 12.5px; cursor: pointer;">
                                                    <i class="fas fa-image me-1"></i> Ganti Foto
                                                </label>
                                                <button type="submit" class="btn text-white flex-fill fw-semibold text-nowrap py-2" style="background: #059669; font-size: 12.5px;">
                                                    <i class="fas fa-upload me-1"></i> Simpan
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>

                                    <div>
                                        <div class="v2-section-title">Informasi Barang</div>
                                        <div class="v2-field-label">Nama Barang</div>
                                        <div class="v2-field-box">
                                            <input type="text" class="info-field-nama" value="<?= htmlspecialchars($row['nama_barang'], ENT_QUOTES, 'UTF-8') ?>" readonly>
                                            <?php if (app_user_can($conn, 'inventory', 'update')): ?>
                                                <button type="button" class="btn btn-sm text-success p-1 info-edit-btn"
                                                    data-id="<?= htmlspecialchars($row['id_barang'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-field="nama_barang" title="Edit Nama Barang">
                                                    <i class="fas fa-pen fa-xs"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>

                                        <div class="v2-field-label">Satuan</div>
                                        <div class="v2-field-box mb-0">
                                            <?php
                                            $currentSatuan = (string) ($row['satuan'] ?? 'Unit');
                                            if (!isset($__satuanOptions)) {
                                                $__satuanOptions = [];
                                                $resSat = $conn->query("SELECT DISTINCT satuan FROM barang WHERE deleted_at IS NULL AND satuan IS NOT NULL AND TRIM(satuan) <> '' ORDER BY satuan ASC");
                                                if ($resSat) {
                                                    while ($sRow = $resSat->fetch_assoc()) {
                                                        $__satuanOptions[] = trim((string) $sRow['satuan']);
                                                    }
                                                }
                                            }
                                            $optsForRow = $__satuanOptions;
                                            if ($currentSatuan !== '' && !in_array($currentSatuan, $optsForRow, true)) {
                                                array_unshift($optsForRow, $currentSatuan);
                                            }
                                            ?>
                                            <select class="info-field-satuan form-select form-select-sm border-0 bg-transparent fw-semibold shadow-none p-0" disabled style="font-size: 13px; color: #1F2937;">
                                                <?php foreach ($optsForRow as $opt): ?>
                                                    <option value="<?= htmlspecialchars($opt, ENT_QUOTES, 'UTF-8') ?>" <?= $opt === $currentSatuan ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($opt, ENT_QUOTES, 'UTF-8') ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <?php if (app_user_can($conn, 'inventory', 'update')): ?>
                                                <button type="button" class="btn btn-sm text-success p-1 info-edit-btn"
                                                    data-id="<?= htmlspecialchars($row['id_barang'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-field="satuan" title="Edit Satuan">
                                                    <i class="fas fa-pen fa-xs"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="v2-avail-banner">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="v2-avail-icon"><i class="fas fa-layer-group"></i></span>
                                        <span class="v2-avail-label">Stok Tersedia</span>
                                    </div>
                                    <div class="v2-avail-val">
                                        <span class="v2-avail-qty"><?= number_format($stokVal) ?></span>
                                        <span class="v2-avail-unit"><?= htmlspecialchars($row['satuan'] ?? 'Unit', ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
            <?php endif; ?>
        </section>
        <div class="pagination" id="pagination-stok">
            <?= app_search_pagination_html($searchPage['page'], $searchPage['total_pages']) ?>
        </div>
    </div>

    <footer class="footer-container py-20 px-4 text-white">
        <div id="footer-placeholder">
            <?php include __DIR__ . '/../../partials/footer.html'; ?>
        </div>
    </footer>

    <script src="../../assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
    <style>
    .info-stok-section {
        display: grid !important;
        grid-template-columns: repeat(8, minmax(0, 1fr)) !important;
        gap: 14px !important;
        align-items: stretch !important;
    }
    @media (max-width: 1400px) {
        .info-stok-section { grid-template-columns: repeat(5, minmax(0, 1fr)) !important; }
    }
    @media (max-width: 992px) {
        .info-stok-section { grid-template-columns: repeat(3, minmax(0, 1fr)) !important; }
    }
    @media (max-width: 576px) {
        .info-stok-section { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; }
    }
    .info-stok-section .stok-card {
        position: relative;
        overflow: hidden;
        display: flex !important;
        flex-direction: column !important;
        height: 100% !important;
        background: linear-gradient(145deg, #064e3b 0%, #065f46 50%, #0b7a5c 100%) !important;
        border: 1px solid rgba(212, 163, 41, 0.42) !important;
        border-radius: 14px !important;
        box-shadow: 0 8px 20px rgba(6, 95, 70, 0.22) !important;
        padding: 0 !important;
        transition: transform 200ms ease, box-shadow 200ms ease !important;
    }
    .info-stok-section .stok-card::after {
        content: "";
        position: absolute;
        right: -28px;
        bottom: -28px;
        width: 110px;
        height: 110px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.06);
        pointer-events: none;
    }
    .info-stok-section .stok-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 26px rgba(5, 150, 105, 0.28) !important;
    }
    .info-stok-section .card-img-wrapper {
        padding: 8px 8px 0 8px !important;
        background: transparent !important;
        position: relative;
        z-index: 1;
    }
    .info-stok-section .stock-image-trigger {
        display: block;
        width: 100%;
        aspect-ratio: 4 / 3;
        border: none;
        padding: 0;
        border-radius: 10px;
        overflow: hidden;
        background: #FFFFFF;
    }
    .info-stok-section .stock-image-trigger img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 200ms ease;
    }
    .info-stok-section .stok-card:hover .stock-image-trigger img {
        transform: scale(1.04);
    }
    .info-stok-section .stok-info {
        display: flex !important;
        flex-direction: column !important;
        flex: 1 1 auto !important;
        padding: 10px 10px 11px 10px !important;
        position: relative;
        z-index: 1;
        text-align: left !important;
    }
    .info-stok-section .category-badge {
        position: static !important;
        display: block !important;
        background: transparent !important;
        color: rgba(255, 255, 255, 0.85) !important;
        font-size: 10px !important;
        font-weight: 700 !important;
        text-transform: uppercase !important;
        letter-spacing: 0.05em !important;
        padding: 0 !important;
        margin-bottom: 5px !important;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .info-stok-section .stock-id-link {
        align-self: flex-start;
        background: rgba(255, 255, 255, 0.08) !important;
        border: 1px solid rgba(255, 255, 255, 0.45) !important;
        color: #FFFFFF !important;
        border-radius: 999px !important;
        font-size: 10.5px !important;
        font-weight: 600 !important;
        padding: 2px 9px !important;
        margin-bottom: 7px !important;
        cursor: pointer;
    }
    .info-stok-section .stok-info h3 {
        color: #FFFFFF !important;
        font-size: 13px !important;
        font-weight: 600 !important;
        line-height: 1.3 !important;
        margin: 0 0 10px 0 !important;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        min-height: 34px;
    }
    .info-stok-section .stok-footer {
        margin-top: auto !important;
        padding-top: 8px !important;
        border-top: 1px solid rgba(255, 255, 255, 0.2) !important;
        display: flex !important;
        justify-content: space-between !important;
        align-items: center !important;
        gap: 6px;
    }
    .info-stok-section .stok-label {
        color: rgba(255, 255, 255, 0.85) !important;
        font-size: 11px !important;
        font-weight: 500 !important;
    }
    .info-stok-section .stok-quantity {
        font-size: 11px !important;
        font-weight: 700 !important;
        padding: 3px 8px !important;
        border-radius: 8px !important;
        white-space: nowrap;
    }
    .info-stok-section .stok-quantity.badge-normal { background: #ECFDF5 !important; color: #065F46 !important; }
    .info-stok-section .stok-quantity.badge-low { background: #FEF3C7 !important; color: #92400E !important; }
    .info-stok-section .stok-quantity.badge-out { background: #FFE4E6 !important; color: #9F1239 !important; }
    #pagination-stok {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 6px;
        margin-top: 20px;
        flex-wrap: wrap;
    }
    #pagination-stok a,
    #pagination-stok span {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 34px;
        height: 34px;
        padding: 0 10px;
        border-radius: 8px;
        border: 1px solid #E5E7EB;
        background: #FFFFFF;
        color: #1F2937;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    #pagination-stok a:hover {
        border-color: #059669;
        color: #059669;
        background: #ECFDF5;
    }
    #pagination-stok .active,
    #pagination-stok span.active {
        background: #059669;
        border-color: #059669;
        color: #FFFFFF;
    }
    @media (max-width: 768px) {
        .search {
            flex-direction: column;
            align-items: stretch !important;
        }
        .search .search-container {
            width: 100% !important;
            max-width: 100% !important;
        }
    }
    .modal-estetik .modal-dialog { max-width: 820px; }
    .modal-estetik .modal-content {
        background: #FFFFFF !important;
        border: 1px solid #E5E7EB !important;
        border-radius: 16px !important;
        overflow: hidden !important;
        box-shadow: 0 24px 48px rgba(6, 78, 59, 0.18) !important;
        color: #1F2937;
    }
    /* Label kategori dijaga satu baris. Blok judul yang mengalah: kedua
       pembungkusnya diberi min-width: 0 supaya benar-benar boleh menyempit,
       lalu judulnya dipenggal dengan elipsis alih-alih terpotong separuh.
       Nama lengkapnya tetap terbaca di kolom Nama Barang pada isi modal. */
    .modal-estetik .v2-header > :first-child,
    .modal-estetik .v2-header > :first-child > div { min-width: 0; }
    .modal-estetik .v2-title {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .modal-estetik .v2-cat-pill { white-space: nowrap; }

    /* Di layar sempit, pil kategori memakan ruang judul sampai namanya
       tinggal dua huruf. Kategorinya sudah terlihat di kartu dan baris tabel
       yang membuka modal ini, jadi di sana judulnya yang diutamakan. */
    @media (max-width: 575.98px) {
        .modal-estetik .v2-cat-pill { display: none; }
    }
    /* Bootstrap 5.3 tidak lagi memberi justify-content: space-between pada
       .modal-header; perataan ke kanan diandalkan pada margin-left: auto milik
       .btn-close. Di sini tombol tutup dibungkus bersama label kategori, jadi
       margin itu bekerja di dalam pembungkusnya saja dan kedua elemen menempel
       ke judul, menyisakan ruang kosong lebar di kanan. */
    .modal-estetik .v2-header {
        justify-content: space-between;
        gap: 16px;
        background: linear-gradient(135deg, #064E3B 0%, #065F46 65%, #059669 100%) !important;
        padding: 16px 22px !important;
        border-bottom: none !important;
    }
    .modal-estetik .v2-header-icon {
        width: 40px; height: 40px; border-radius: 10px;
        background: rgba(255, 255, 255, 0.15);
        display: inline-flex; align-items: center; justify-content: center;
        color: #FFFFFF; font-size: 1.1rem; flex-shrink: 0;
    }
    .modal-estetik .v2-title { font-size: 18px !important; font-weight: 700 !important; color: #FFFFFF !important; line-height: 1.2; }
    .modal-estetik .v2-cat-pill {
        background: rgba(255, 255, 255, 0.14);
        border: 1px solid rgba(255, 255, 255, 0.25);
        color: #FFFFFF; font-size: 12px; font-weight: 600;
        padding: 5px 12px; border-radius: 999px;
    }
    .modal-estetik .modal-body { display: block !important; padding: 20px 22px !important; }
    .modal-estetik .v2-top-grid {
        display: grid; grid-template-columns: 240px 1fr; gap: 20px; align-items: start; margin-bottom: 18px;
    }
    .modal-estetik .v2-photo-box {
        width: 100%; height: 150px; border-radius: 12px;
        border: 1px solid #E5E7EB; background: #F8FAFC;
        overflow: hidden; display: flex; align-items: center; justify-content: center; margin-bottom: 10px;
    }
    .modal-estetik .v2-photo-box img { width: 100%; height: 100%; object-fit: cover; }
    .modal-estetik .v2-section-title { font-size: 15px; font-weight: 700; color: #1F2937; margin-bottom: 10px; }
    .modal-estetik .v2-field-label { font-size: 12px; font-weight: 600; color: #6B7280; margin-bottom: 4px; }
    .modal-estetik .v2-field-box {
        display: flex; align-items: center; background: #F9FAFB;
        border: 1px solid #E5E7EB; border-radius: 10px; padding: 6px 10px; margin-bottom: 10px;
    }
    /* Keadaan sedang disunting dulu ditulis JS lewat atribut style, sehingga
       warnanya selalu terang dan menabrak tema gelap. Sekarang jadi kelas,
       supaya dark_mode.css bisa menimpanya. */
    .modal-estetik .v2-field-box.is-editing {
        background: #FFFFFF; border-color: #059669;
    }
    .modal-estetik .v2-field-box input {
        border: none; background: transparent; font-size: 13px; font-weight: 600; color: #1F2937; width: 100%; outline: none;
    }
    .modal-estetik .v2-avail-banner {
        background: linear-gradient(135deg, #064E3B 0%, #065F46 55%, #047857 100%);
        border-radius: 12px; padding: 14px 20px;
        display: flex; justify-content: space-between; align-items: center; color: #FFFFFF;
    }
    .modal-estetik .v2-avail-icon { font-size: 1.2rem; opacity: 0.9; }
    .modal-estetik .v2-avail-label { font-size: 14px; font-weight: 600; }
    .modal-estetik .v2-avail-qty { font-size: 24px; font-weight: 800; margin-right: 6px; }
    .modal-estetik .v2-avail-unit { font-size: 14px; font-weight: 500; opacity: 0.9; }
    @media (max-width: 768px) {
        .modal-estetik .v2-top-grid { grid-template-columns: 1fr; }
    }
    </style>
    <script>

    (function() {
        const csrfToken = <?= json_encode($_SESSION['csrf_token'] ?? '') ?>;

        function showInfoToast(msg, ok = true) {
            if (window.bantaniToast) {
                window.bantaniToast({
                    type: ok ? 'success' : 'error',
                    title: ok ? 'Berhasil' : 'Gagal',
                    message: msg,
                });
            }
        }

        document.querySelectorAll('.info-foto-form input[type="file"]').forEach(inp => {
            inp.addEventListener('change', function() {
                if (!this.files[0]) return;
                const box = this.closest('.v2-top-grid').querySelector('.v2-photo-box img');
                const reader = new FileReader();
                reader.onload = e => { if (box) box.src = e.target.result; };
                reader.readAsDataURL(this.files[0]);
            });
        });

        document.querySelectorAll('.info-foto-form').forEach(form => {
            form.addEventListener('submit', async function(e) {
                e.preventDefault();
                const fileInput = this.querySelector('input[type="file"]');
                if (!fileInput.files.length) {
                    fileInput.click();
                    return;
                }
                const btn = this.querySelector('button[type="submit"]');
                const orig = btn.innerHTML;
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>...';
                try {
                    const res = await fetch('info_stok.php', { method: 'POST', body: new FormData(this) });
                    const data = await res.json();
                    if (data.success && data.foto) {
                        const modal = this.closest('.modal');
                        const id = modal.dataset.stockId;
                        modal.querySelector('.v2-photo-box img').src = data.foto + '?t=' + Date.now();
                        const cardImg = document.querySelector(`.stok-card[data-card-id="${CSS.escape(id)}"] img`);
                        if (cardImg) cardImg.src = data.foto + '?t=' + Date.now();
                        showInfoToast('Foto barang berhasil diperbarui.', true);
                    } else {
                        showInfoToast(data.message || 'Gagal mengunggah foto.', false);
                    }
                } catch (err) {
                    showInfoToast('Terjadi kesalahan saat mengunggah foto.', false);
                } finally {
                    btn.disabled = false;
                    btn.innerHTML = orig;
                }
            });
        });

        document.querySelectorAll('.info-edit-btn').forEach(btn => {
            btn.addEventListener('click', async function() {
                const modal = this.closest('.modal');
                const id = this.dataset.id;
                const field = this.dataset.field;
                const box = this.closest('.v2-field-box');
                const input = box.querySelector('input, select');
                const isSelect = input.tagName === 'SELECT';
                const isLocked = isSelect ? input.disabled : input.hasAttribute('readonly');

                if (isLocked) {
                    input.dataset.orig = input.value;
                    if (isSelect) { input.disabled = false; } else { input.removeAttribute('readonly'); }
                    box.classList.add('is-editing');
                    this.innerHTML = '<i class="fas fa-check fa-xs"></i>';
                    input.focus();
                    if (!isSelect && input.select) input.select();
                    return;
                }

                const newVal = input.value.trim();
                const origVal = input.dataset.orig ?? '';
                if (isSelect) { input.disabled = true; } else { input.setAttribute('readonly', 'readonly'); }
                box.classList.remove('is-editing');
                this.innerHTML = '<i class="fas fa-pen fa-xs"></i>';

                if (newVal === '' || newVal === origVal) {
                    input.value = origVal;
                    return;
                }

                const fd = new FormData();
                fd.append('csrf_token', csrfToken);
                fd.append('action_info_update', '1');
                fd.append('id_barang', id);
                fd.append('field', field);
                fd.append('value', newVal);

                const res = await fetch('info_stok.php', { method: 'POST', body: fd });
                const data = await res.json();
                if (data.success) {
                    input.value = data.value;
                    const card = document.querySelector(`.stok-card[data-card-id="${CSS.escape(id)}"]`);
                    if (field === 'nama_barang') {
                        modal.querySelector('.v2-title').textContent = data.value;
                        if (card) card.querySelector('h3').textContent = data.value;
                    } else {
                        modal.querySelector('.v2-avail-unit').textContent = data.value;
                        if (card) {
                            const qtyEl = card.querySelector('.stok-quantity');
                            if (qtyEl) {
                                const num = (qtyEl.textContent.trim().split(/\s+/)[0]) || '0';
                                qtyEl.textContent = num + ' ' + data.value;
                            }
                        }
                    }
                    showInfoToast((field === 'nama_barang' ? 'Nama barang' : 'Satuan') + ' berhasil diperbarui.', true);
                } else {
                    input.value = origVal;
                    showInfoToast(data.message || 'Gagal memperbarui data.', false);
                }
            });
        });

        document.querySelectorAll('.info-field-nama, .info-field-satuan').forEach(inp => {
            inp.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' && !this.hasAttribute('readonly')) {
                    e.preventDefault();
                    this.closest('.v2-field-box').querySelector('.info-edit-btn').click();
                } else if (e.key === 'Escape' && !this.hasAttribute('readonly')) {
                    this.value = this.dataset.orig ?? this.value;
                    this.closest('.v2-field-box').querySelector('.info-edit-btn').click();
                }
            });
        });
    })();
    </script>
    <script src="../../assets/js/Menu/info_stok.js?v=2"></script>
    <script>
        const requestedStockId = <?= json_encode(
            $_GET['id_barang'] ?? '',
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        ) ?>;
        if (requestedStockId && window.bootstrap) {
            const requestedModal = Array.from(document.querySelectorAll('.stock-info-modal'))
                .find((modal) => modal.dataset.stockId === requestedStockId);
            if (requestedModal) {
                bootstrap.Modal.getOrCreateInstance(requestedModal).show();
            }
        }
    </script>
    <script src="../../assets/js/Opsional/live_search.js?v=6"></script>
    <script src="../../assets/js/global_theme.js"></script>
    <script src="../../assets/js/Setting/change_theme.js?v=2"></script>
</body>

</html>