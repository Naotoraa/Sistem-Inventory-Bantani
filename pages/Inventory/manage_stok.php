<?php require_once '../../settings.php'; ?>
<?php
include '../../config/logic/logic_manage.php';
require '../../config/update_modal.php';
/** @var mysqli_result $result */
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Bantani - Manage Stok</title>
    <link rel="icon" href="../../assets/img/Bantani 1.png" type="image/x-icon">

    <link rel="stylesheet" href="../../assets/css/style.css?v=12">
    <link rel="stylesheet" href="../../assets/css/dark_mode.css?v=27">
    <link rel="stylesheet" href="../../assets/css/Menu/manage_stok.css?v=4">
    <link rel="stylesheet" href="../../assets/css/Partials/navbar.css?v=10">
    <link rel="stylesheet" href="../../assets/css/Partials/sidebar.css?v=9">
    <link rel="stylesheet" href="../../assets/css/Partials/footer.css?v=7">
    <link rel="stylesheet" href="../../assets/css/Opsional/pagination.css?v=2">
    <link rel="stylesheet" href="../../assets/css/Opsional/modal.css?v=3">
    <link rel="stylesheet" href="../../assets/css/Operations/live-search.css?v=2">

    <link href="../../assets/vendor/fontawesome/css/all.min.css" rel="stylesheet">
    <link href="../../assets/vendor/tom-select/tom-select.bootstrap5.min.css" rel="stylesheet">
    <link href="../../assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">

    <script src="../../assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="../../assets/css/operations-ui.css?v=8">
    <style>
    .modal-estetik .modal-dialog {
        max-width: 840px;
    }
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
        position: relative;
    }
    .modal-estetik .v2-header-icon {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.15);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #FFFFFF;
        font-size: 1.1rem;
        flex-shrink: 0;
    }
    .modal-estetik .v2-title {
        font-size: 18px !important;
        font-weight: 700 !important;
        color: #FFFFFF !important;
        line-height: 1.2;
    }
    .modal-estetik .v2-cat-pill {
        background: rgba(255, 255, 255, 0.14);
        border: 1px solid rgba(255, 255, 255, 0.25);
        color: #FFFFFF;
        font-size: 12px;
        font-weight: 600;
        padding: 5px 12px;
        border-radius: 999px;
    }
    .modal-estetik .modal-body {
        display: block !important;
        padding: 20px 22px !important;
    }
    .modal-estetik .v2-top-grid {
        display: grid;
        grid-template-columns: 240px 1fr;
        gap: 20px;
        align-items: start;
        margin-bottom: 18px;
    }
    .modal-estetik .v2-photo-box {
        width: 100%;
        height: 150px;
        border-radius: 12px;
        border: 1px solid #E5E7EB;
        background: #F8FAFC;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 10px;
    }
    .modal-estetik .v2-photo-box img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .modal-estetik .v2-section-title {
        font-size: 15px;
        font-weight: 700;
        color: #1F2937;
        margin-bottom: 10px;
    }
    .modal-estetik .v2-field-label {
        font-size: 12px;
        font-weight: 600;
        color: #6B7280;
        margin-bottom: 4px;
    }
    .modal-estetik .v2-field-box {
        display: flex;
        align-items: center;
        background: #F9FAFB;
        border: 1px solid #E5E7EB;
        border-radius: 10px;
        padding: 6px 10px;
        margin-bottom: 10px;
        transition: border-color 0.2s ease;
    }
    .modal-estetik .v2-field-box:hover {
        border-color: #A7F3D0;
    }
    .modal-estetik .v2-field-box input {
        border: none;
        background: transparent;
        font-size: 13px;
        font-weight: 600;
        color: #1F2937;
        width: 100%;
        outline: none;
    }
    .modal-estetik .v2-stock-grid {
        display: grid;
        grid-template-columns: repeat(6, 1fr);
        gap: 10px;
        margin-bottom: 16px;
    }
    .modal-estetik .v2-stat-card {
        border-radius: 12px;
        padding: 10px 12px;
        border: 1px solid transparent;
        transition: transform 0.2s ease;
    }
    .modal-estetik .v2-stat-card:hover {
        transform: translateY(-2px);
    }
    .modal-estetik .v2-stat-lbl {
        font-size: 12px;
        font-weight: 600;
        margin-top: 4px;
    }
    .modal-estetik .v2-stat-val {
        font-size: 22px;
        font-weight: 700;
        line-height: 1.2;
    }
    .modal-estetik .v2-stat-slate { background: #F8FAFC; border-color: #E2E8F0; color: #334155; }
    .modal-estetik .v2-stat-emerald { background: #ECFDF5; border-color: #A7F3D0; color: #059669; }
    .modal-estetik .v2-stat-blue { background: #EFF6FF; border-color: #BFDBFE; color: #0284C7; }
    .modal-estetik .v2-stat-amber { background: #FFFBEB; border-color: #FDE68A; color: #D97706; }
    .modal-estetik .v2-stat-rose { background: #FFF1F2; border-color: #FECDD3; color: #E11D48; }
    .modal-estetik .v2-stat-akhir {
        background: linear-gradient(135deg, #064E3B, #059669);
        border-color: #065F46;
        color: #FFFFFF;
    }
    .modal-estetik .v2-danger-zone {
        background: #FFF1F2;
        border: 1px solid #FECDD3;
        border-radius: 12px;
        padding: 12px 16px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
    }
    @media (max-width: 768px) {
        .modal-estetik .v2-top-grid { grid-template-columns: 1fr; }
        .modal-estetik .v2-stock-grid { grid-template-columns: repeat(3, 1fr); }
    }
    @media (max-width: 480px) {
        .modal-estetik .v2-stock-grid { grid-template-columns: repeat(2, 1fr); }
    }
    </style>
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
            'trail' => ['Bantani Inventory', 'Inventory', 'Stock', 'Manage Stok'],
            'title' => 'Manage Stok',
            'strong' => 'Kelola',
            'lede' => 'pergerakan stok gudang beserta riwayat masuk dan keluarnya.',
        ];
        include __DIR__ . '/../../partials/page_header.php';
        ?>
        <section class="table-section card operation-card">
            <?php
            $filterConfig = [
                'action' => 'manage_stok.php',
                'search_value' => $cari,
                'search_placeholder' => 'Cari barang...',
                // Tiap baris membawa modal detailnya sendiri, dan modal itu berada
                // di luar tabel. Tanpa penunjuk ini pencarian langsung hanya
                // menukar isi tabel, sehingga modalnya tertinggal milik daftar
                // lama dan tombol ID tidak membuka apa-apa sebelum halaman
                // dimuat ulang.
                'live_modals' => '.modal.modal-estetik',
                // Pilihan bulan dihapus karena rentang tanggal sudah mengatur
                // periodenya sendiri; dua kontrol periode membuat perhitungan
                // terbaca ganda. Tanpa rentang, datanya tetap bulan berjalan.
                'period_fallback' => $bulan,
                'date_range' => true,
                'tgl_dari' => $tglDari,
                'tgl_sampai' => $tglSampai,
                'categories' => $categoryOptions,
                'category_value' => $selectedCategory,
                // Status stok bukan penyaring periode, jadi tempatnya di baris
                // toolbar, terpisah dari popover tanggal.
                'inline_filters' => [
                    [
                        'name' => 'status',
                        'label' => 'Status Stok',
                        'value' => $stockStatus,
                        'icon' => 'fa-cubes',
                        'placeholder' => 'Filter Stok',
                        'options' => [
                            '' => 'Semua Stok',
                            'available' => 'Stok Tersedia',
                            'low' => 'Stok Rendah',
                            'out' => 'Stok Habis',
                        ],
                    ],
                ],
            ];
            include __DIR__ . '/../../partials/filter_toolbar.php';
            ?>

            <p id="search-status" data-search-status role="status" aria-live="polite">
                <?= htmlspecialchars($searchStatusMessage, ENT_QUOTES, 'UTF-8') ?>
            </p>

            <h2 class="table-heading">Data Stok Barang</h2>

            <table class="operation-table-wide">
                <thead id="tabel-barang">
                    <tr>
                        <th style="text-align: center;">No</th>
                        <th style="text-align: center;">ID Barang</th>
                        <th style="text-align: center;">Nama Barang</th>
                        <th style="text-align: center;">Kategori</th>
                        <th style="text-align: center;">Stok Awal</th>
                        <th style="text-align: center;">Barang Masuk</th>
                        <th style="text-align: center;">Barang Keluar</th>
                        <th style="text-align: center;">Barang Migrasi</th>
                        <th style="text-align: center;">Barang Eror</th>
                        <th style="text-align: center;">Stok Akhir</th>
                        <th style="text-align: center;">Satuan</th>
                    </tr>
                </thead>
                <tbody id="tabel-data">
                    <?php
                    $no = (($searchPage['page'] - 1) * $searchPage['page_size']) + 1;
                    if (mysqli_num_rows($result) === 0): ?>
                        <tr>
                            <td colspan="11" style="text-align:center;">
                                Data tidak ditemukan.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <?php $modalId = 'modal-' . substr(hash('sha256', (string) $row['id_barang']), 0, 16); ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td>
                                    <button type="button" class="link-nama link-barang-id" data-bs-toggle="modal"
                                        data-bs-target="#<?= $modalId ?>"
                                        aria-label="Lihat detail stok <?= htmlspecialchars($row['id_barang'], ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars($row['id_barang'], ENT_QUOTES, 'UTF-8') ?>
                                    </button>
                                </td>

                                <td><?= htmlspecialchars($row['nama_barang'], ENT_QUOTES, 'UTF-8') ?></td>

                                <td><?= htmlspecialchars($row['kategori'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= (int) $row['stok_awal'] ?></td>
                                <td><?= (int) $row['barang_masuk'] ?></td>
                                <td><?= (int) $row['barang_keluar'] ?></td>
                                <td><?= (int) $row['barang_migrasi'] ?></td>
                                <td><?= (int) $row['barang_eror'] ?></td>
                                <td><?= (int) $row['stok_akhir'] ?></td>
                                <td><?= htmlspecialchars($row['satuan'], ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>

                            <div class="modal fade modal-estetik" id="<?= $modalId ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content">
                                        <div class="modal-header v2-header">
                                            <div class="d-flex align-items-center gap-3">
                                                <span class="v2-header-icon"><i class="fas fa-box"></i></span>
                                                <div>
                                                    <h4 class="modal-title v2-title mb-0" title="<?= htmlspecialchars($row['nama_barang'], ENT_QUOTES, 'UTF-8') ?>">
                                                        <?= htmlspecialchars($row['nama_barang'], ENT_QUOTES, 'UTF-8') ?>
                                                    </h4>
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
                                            $fotoBarang = !empty($row['foto']) ? basename((string) $row['foto']) : '';
                                            $fotoUrl = ($fotoBarang !== '' && is_file(__DIR__ . '/uploads/' . $fotoBarang))
                                                ? 'uploads/' . rawurlencode($fotoBarang)
                                                : '';
                                            $fileInputId = 'foto_input_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', (string) $row['id_barang']);
                                            ?>
                                            <div class="v2-top-grid">
                                                <div>
                                                    <div class="v2-photo-box">
                                                        <?php if ($fotoUrl !== ''): ?>
                                                            <img src="<?= htmlspecialchars($fotoUrl, ENT_QUOTES, 'UTF-8') ?>"
                                                                alt="Foto <?= htmlspecialchars($row['nama_barang'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                                                        <?php else: ?>
                                                            <div class="text-muted small text-center px-2">
                                                                <i class="fas fa-image fa-2x mb-1 d-block opacity-50"></i>Belum ada foto
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                    <?php if (app_user_can($conn, 'inventory', 'update')): ?>
                                                        <form action="manage_stok.php" method="POST" enctype="multipart/form-data" class="d-flex gap-2"
                                                            onsubmit="const f=this.querySelector('input[type=file]'); if(!f.files.length){ f.click(); return false; }">
                                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                                            <input type="hidden" name="action_upload_foto" value="1">
                                                            <input type="hidden" name="kembali" value="<?= htmlspecialchars($filterAktif, ENT_QUOTES, 'UTF-8') ?>">
                                                            <input type="hidden" name="id_barang_foto" value="<?= htmlspecialchars($row['id_barang'], ENT_QUOTES, 'UTF-8') ?>">
                                                            <input type="file" id="<?= $fileInputId ?>" name="foto" accept="image/*" class="d-none"
                                                                onchange="if(this.files[0]){ const box=this.closest('.v2-top-grid').querySelector('.v2-photo-box'); const r=new FileReader(); r.onload=e=>{ box.innerHTML='<img src=\''+e.target.result+'\' alt=\'Preview\'>'; }; r.readAsDataURL(this.files[0]); this.nextElementSibling.innerHTML='<i class=\'fas fa-check me-1\'></i> Siap'; }">
                                                            <label for="<?= $fileInputId ?>" class="btn btn-outline-secondary flex-fill mb-0 text-nowrap py-2" style="font-size: 13px; cursor: pointer; position: relative; z-index: 2;">
                                                                <i class="fas fa-image me-1"></i> Ganti Foto
                                                            </label>
                                                            <button type="submit" class="btn text-white flex-fill fw-semibold text-nowrap py-2" style="background: #059669; font-size: 13px; position: relative; z-index: 2;">
                                                                <i class="fas fa-upload me-1"></i> Simpan
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                </div>

                                                <div>
                                                    <div class="v2-section-title">Informasi Barang</div>
                                                    <div class="v2-field-label">Nama Barang</div>
                                                    <div class="v2-field-box">
                                                        <input type="text" id="nama_barang_<?= $row['id_barang'] ?>" value="<?= htmlspecialchars($row['nama_barang'], ENT_QUOTES, 'UTF-8') ?>" readonly>
                                                        <button type="button" class="btn btn-sm text-success p-1"
                                                            onclick="editData('<?= $row['id_barang'] ?>', 'nama_barang', '<?= htmlspecialchars($row['nama_barang'], ENT_QUOTES) ?>')">
                                                            <i class="fas fa-pen fa-xs"></i>
                                                        </button>
                                                    </div>

                                                    <div class="v2-field-label">Satuan</div>
                                                    <div class="v2-field-box mb-0">
                                                        <input type="text" id="satuan_<?= $row['id_barang'] ?>" value="<?= htmlspecialchars($row['satuan'], ENT_QUOTES, 'UTF-8') ?>" readonly>
                                                        <button type="button" class="btn btn-sm text-success p-1"
                                                            onclick="editData('<?= $row['id_barang'] ?>', 'satuan', '<?= htmlspecialchars($row['satuan'], ENT_QUOTES) ?>')">
                                                            <i class="fas fa-pen fa-xs"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="v2-section-title"><i class="fas fa-layer-group text-success me-2"></i>Laporan Stok</div>
                                            <div class="v2-stock-grid">
                                                <div class="v2-stat-card v2-stat-slate">
                                                    <i class="fas fa-cube fa-sm"></i>
                                                    <div class="v2-stat-lbl">Awal</div>
                                                    <div class="v2-stat-val"><?= (int) $row['stok_awal'] ?></div>
                                                </div>
                                                <div class="v2-stat-card v2-stat-emerald">
                                                    <i class="fas fa-arrow-down fa-sm"></i>
                                                    <div class="v2-stat-lbl">Masuk</div>
                                                    <div class="v2-stat-val">+<?= (int) $row['barang_masuk'] ?></div>
                                                </div>
                                                <div class="v2-stat-card v2-stat-blue">
                                                    <i class="fas fa-exchange-alt fa-sm"></i>
                                                    <div class="v2-stat-lbl">Migrasi</div>
                                                    <div class="v2-stat-val"><?= (int) $row['barang_migrasi'] ?></div>
                                                </div>
                                                <div class="v2-stat-card v2-stat-amber">
                                                    <i class="fas fa-arrow-up fa-sm"></i>
                                                    <div class="v2-stat-lbl">Keluar</div>
                                                    <div class="v2-stat-val">-<?= (int) $row['barang_keluar'] ?></div>
                                                </div>
                                                <div class="v2-stat-card v2-stat-rose">
                                                    <i class="fas fa-exclamation-circle fa-sm"></i>
                                                    <div class="v2-stat-lbl">Error</div>
                                                    <div class="v2-stat-val"><?= (int) $row['barang_eror'] ?></div>
                                                </div>
                                                <div class="v2-stat-card v2-stat-akhir">
                                                    <i class="fas fa-boxes fa-sm"></i>
                                                    <div class="v2-stat-lbl text-white-50">Akhir</div>
                                                    <div class="v2-stat-val"><?= (int) $row['stok_akhir'] ?></div>
                                                </div>
                                            </div>

                                            <?php if (app_user_can($conn, 'inventory', 'delete')): ?>
                                                <div class="v2-danger-zone">
                                                    <div>
                                                        <div class="fw-bold text-danger" style="font-size: 13.5px;">
                                                            <i class="fas fa-exclamation-triangle me-1"></i> Zona Bahaya
                                                        </div>
                                                        <div class="text-muted" style="font-size: 12px;">Pindahkan barang dan seluruh riwayat stoknya ke Trash.</div>
                                                    </div>
                                                    <form action="manage_stok.php" method="POST" id="form-hapus-<?= $row['id_barang'] ?>">
                                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                                        <input type="hidden" name="action_delete" value="1">
                                                        <input type="hidden" name="kembali" value="<?= htmlspecialchars($filterAktif, ENT_QUOTES, 'UTF-8') ?>">
                                                        <input type="hidden" name="id_barang_hapus" value="<?= $row['id_barang'] ?>">
                                                        <button type="button"
                                                            onclick="konfirmasiHapus('<?= $row['id_barang'] ?>', '<?= htmlspecialchars($row['nama_barang'], ENT_QUOTES) ?>')"
                                                            class="btn btn-sm btn-outline-danger fw-semibold px-3">
                                                            Hapus
                                                        </button>
                                                    </form>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>

            <div class="table-bottom-container">
                <div class="under_table">
                    <button type="button" class="pdf">
                        <i class="fas fa-file-pdf"></i> Export to PDF
                    </button>
                    <?php $importModuleKey = 'barang'; include __DIR__ . '/../../partials/excel_import_widget.php'; ?>
                </div>
                <div class="pagination" id="pagination-barang">
                    <?= app_search_pagination_html($searchPage['page'], $searchPage['total_pages']) ?>
                </div>
            </div>
        </section>

        <section class="barang">
            <div class="tambah-stok card operation-form-card form-split">
                <aside class="form-split__aside">
                    <span class="form-split__icon"><i class="fas fa-plus" aria-hidden="true"></i></span>
                    <h2 class="form-split__title">Input Stok Baru</h2>
                    <p class="form-split__lede">Menu untuk menambah stok barang baru.</p>
                </aside>
                <div class="form-split__main">
                <form class="form-tambah-stok" method="POST" action="manage_stok.php" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="id_barang">ID Barang</label>
                            <div class="input-wrapper" style="display: flex; gap: 8px; align-items: center;">
                                <i class="fas fa-barcode icon"></i>
                                <input type="text" id="id_barang" name="id_barang" required readonly>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="nama_barang">Nama Barang</label>
                            <div class="input-wrapper">
                                <i class="fas fa-box icon"></i>
                                <input type="text" id="nama_barang" name="nama_barang" placeholder="Contoh: ZTE A77FRT"
                                    required>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="kategori">Kategori</label>
                        <div class="input-wrapper">
                            <i class="fas fa-tags icon"></i>
                            <select id="kategori" name="kategori" placeholder="Pilih kategori..." required>
                                <option value="">-- Pilih Kategori --</option>
                                <option value="Modem">Modem</option>
                                <option value="Router">Router</option>
                                <option value="Access Point">Access Point</option>
                                <option value="Switch Hub">Switch Hub</option>
                                <option value="Repeater">Repeater</option>
                                <option value="Firewall Appliance">Firewall Appliance</option>
                                <option value="Mikrotik">Mikrotik</option>
                                <option value="Bridge Wireless">Bridge Wireless</option>
                                <option value="ONT / OLT">ONT / OLT</option>

                                <option value="Kabel LAN">Kabel LAN</option>
                                <option value="Kabel UTP">Kabel UTP</option>
                                <option value="Kabel STP">Kabel STP</option>
                                <option value="Kabel Fiber Optik">Kabel Fiber Optik</option>
                                <option value="Kabel Power">Kabel Power</option>
                                <option value="Konektor RJ45">Konektor RJ45</option>
                                <option value="Konektor SC/LC">Konektor SC/LC</option>
                                <option value="Pigtail Fiber">Pigtail Fiber</option>
                                <option value="Patch Cord">Patch Cord</option>

                                <option value="POE Adapter">POE Adapter</option>
                                <option value="Power Supply">Power Supply</option>
                                <option value="UPS">UPS</option>
                                <option value="Inverter">Inverter</option>
                                <option value="Baterai Cadangan">Baterai Cadangan</option>
                                <option value="Box Outdoor / Indoor">Box Outdoor / Indoor</option>
                                <option value="Tiang / Pole / Bracket">Tiang / Pole / Bracket</option>
                                <option value="Antena Outdoor">Antena Outdoor</option>
                                <option value="Grounding Set">Grounding Set</option>
                                <option value="Perangkat Tower">Perangkat Tower</option>

                                <option value="Tang Crimping">Tang Crimping</option>
                                <option value="Obeng Set">Obeng Set</option>
                                <option value="Cable Tester">Cable Tester</option>
                                <option value="Fiber Splicing Tools">Fiber Splicing Tools</option>
                                <option value="Ladder / Tangga">Ladder / Tangga</option>
                                <option value="Alat Ukur Signal">Alat Ukur Signal</option>
                                <option value="Senter Kepala / Alat Safety">Senter Kepala / Alat Safety</option>

                                <option value="Server">Server</option>
                                <option value="Client Device (CPE)">Client Device (CPE)</option>
                                <option value="Mini PC / NUC">Mini PC / NUC</option>
                                <option value="NAS / Storage">NAS / Storage</option>
                                <option value="Monitoring Device">Monitoring Device</option>
                                <option value="Controller Unifi">Controller Unifi</option>

                                <option value="Fan / Cooling System">Fan / Cooling System</option>
                                <option value="Penanda Kabel / Label">Penanda Kabel / Label</option>
                                <option value="Sambungan / Joint">Sambungan / Joint</option>
                                <option value="Ties / Isolasi Kabel">Ties / Isolasi Kabel</option>
                                <option value="Adaptor Converter">Adaptor Converter</option>
                                <option value="Stiker / Material Branding">Stiker / Material Branding</option>

                                <option value="Peralatan Kantor">Peralatan Kantor</option>
                                <option value="Peralatan Lapangan">Peralatan Lapangan</option>
                                <option value="Barang Lainnya">Barang Lainnya</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="satuan">Satuan</label>
                        <div class="input-wrapper">
                            <i class="fas fa-weight-hanging icon"></i>
                            <select id="satuan" name="satuan" required>
                                <option value="">-- Pilih Satuan --</option>
                                <option value="unit">Unit</option>
                                <option value="pcs">Pcs</option>
                                <option value="roll">Roll</option>
                                <option value="meter">Meter</option>
                                <option value="set">Set</option>
                                <option value="box">Box</option>
                                <option value="rim">Rim</option>
                                <option value="pack">Pack</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="foto">Upload Foto Barang</label>
                            <div class="input-wrapper">
                                <label for="foto" class="custom-file-upload" id="customUploadLabel">
                                    <i class="fas fa-upload"></i> <span id="fileLabelText">Pilih Foto</span>
                                </label>
                                <input type="file" id="foto" name="foto" accept="image/*" required hidden>
                            </div>
                        </div>
                        <div class="form-actions">
                            <button type="button" id="btn-form" class="cancel-btn"
                                data-action="reset">Batal</button>
                            <button type="submit" id="btn-form" class="save-btn"
                                data-redirect="manage_stok.php">Simpan</button>
                        </div>
                    </div>
                </form>
                </div>
            </div>
        </section>
    </div>

    <form id="form-update" action="manage_stok.php" method="POST" style="display:none;">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="action_update" value="1">
        <input type="hidden" name="kembali" value="<?= htmlspecialchars($filterAktif, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="update_id" id="update_id">
        <input type="hidden" name="update_field" id="update_field">
        <input type="hidden" name="update_value" id="update_value">
    </form>

    <footer class="footer-container py-20 px-4 text-white">
        <div id="footer-placeholder">
            <?php include __DIR__ . '/../../partials/footer.html'; ?>
        </div>
    </footer>

    <script src="../../assets/js/Button/button_cancel.js?v=2"></script>
    <script src="../../assets/js/Button/button_save.js?v=4"></script>
    <script src="../../assets/js/Opsional/foto_option.js"></script>
    <script src="../../assets/js/Opsional/live_search.js?v=6"></script>
    <script src="../../assets/js/Opsional/modal.js"></script>
    <script src="../../assets/js/Generate/generate_IDbarang.js?v=3"></script>
    <script src="../../assets/js/Eksport/eksport_manage.js?v=5"></script>
    <script src="../../assets/js/global_theme.js"></script>
    <script src="../../assets/js/Setting/change_theme.js?v=2"></script>

    <script src="../../assets/vendor/sweetalert2/sweetalert2.all.min.js"></script>
    <script src="../../assets/vendor/jspdf/jspdf.umd.min.js"></script>
    <script src="../../assets/vendor/jspdf/jspdf.plugin.autotable.min.js"></script>
    <script src="../../assets/vendor/tom-select/tom-select.complete.min.js"></script>

    <script>
        new TomSelect("#kategori", {
            create: false,
            sortField: {
                field: "text",
                direction: "asc"
            },
            placeholder: "Pilih kategori..."
        });

        new TomSelect("#satuan", {
            create: false,
            sortField: {
                field: "text",
                direction: "asc"
            },
            placeholder: "Pilih satuan..."
        });

        const namaInput = document.getElementById("nama_barang");
        const kategoriSelect = document.getElementById("kategori");

        function updateIDBarangIfReady() {
            const namaBarang = namaInput.value.trim();
            const kategori = kategoriSelect.value;
            if (namaBarang && kategori) {
                generateIDBarang();
            }
        }

        namaInput.addEventListener("input", updateIDBarangIfReady);
        kategoriSelect.addEventListener("change", updateIDBarangIfReady);
    </script>

    <script>
        // FUNGSI KONFIRMASI HAPUS
        function konfirmasiHapus(id, nama) {
            Swal.fire({
                title: 'Yakin mau hapus?',
                html: `Data <b>${nama}</b> beserta riwayat stoknya akan dipindahkan ke Trash dan dapat dipulihkan.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#94a3b8',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('form-hapus-' + id).submit();
                }
            });
        }

        // FUNGSI EDIT ESTETIK (SUPER CLEAN & SIMETRIS + FIX WARNA)
        function editData(id, field, currentValue) {
            let fieldLabel = field === 'nama_barang' ? 'Nama Barang' : 'Satuan';
            let inputType = field === 'satuan' ? 'select' : 'text';

            // Pilihan satuan untuk select dropdown SweetAlert
            let inputOptions = field === 'satuan' ? {
                'unit': 'Unit',
                'pcs': 'Pcs',
                'roll': 'Roll',
                'meter': 'Meter',
                'set': 'Set',
                'box': 'Box',
                'rim': 'Rim',
                'pack': 'Pack'
            } : null;

            Swal.fire({
                title: `Ubah ${fieldLabel}`,
                text: `Sesuaikan ${fieldLabel.toLowerCase()} barang ini dengan data yang baru.`,
                input: inputType,
                inputOptions: inputOptions,
                inputValue: currentValue,
                background: '#ffffff', // Paksa background modal putih
                color: '#1e293b', // Paksa teks modal warna gelap
                showCancelButton: true,
                confirmButtonColor: '#065f46', // Hijau andalan Bantani
                cancelButtonColor: '#94a3b8', // Abu-abu soft
                confirmButtonText: 'Simpan',
                cancelButtonText: 'Batal',
                reverseButtons: true, // Posisi tombol Simpan di kanan, Batal di kiri
                customClass: {
                    popup: 'rounded-4 shadow-lg'
                },
                didOpen: () => {
                    // Tangkap elemen input (baik text maupun dropdown select)
                    const inputEl = Swal.getInput();
                    if (inputEl) {
                        // Paksa background input abu-abu super terang & teks gelap pekat
                        inputEl.style.color = '#1e293b';
                        inputEl.style.backgroundColor = '#f8fafc';
                        inputEl.style.border = '1px solid #cbd5e1';
                        inputEl.style.borderRadius = '8px';
                        inputEl.style.padding = '12px';
                        inputEl.style.fontWeight = '600';

                        // Kalau ini dropdown (select), paksa juga opsi di dalamnya biar teksnya nggak putih
                        if (inputType === 'select') {
                            let options = inputEl.querySelectorAll('option');
                            options.forEach(opt => {
                                opt.style.color = '#1e293b';
                                opt.style.backgroundColor = '#ffffff';
                            });
                        }

                        // Tambahin animasi transisi & efek glow hijau pas diklik (focus)
                        inputEl.style.transition = 'all 0.3s ease';
                        inputEl.addEventListener('focus', () => {
                            inputEl.style.borderColor = '#065f46';
                            inputEl.style.boxShadow = '0 0 0 0.25rem rgba(6, 95, 70, 0.25)';
                            inputEl.style.outline = 'none';
                        });
                        inputEl.addEventListener('blur', () => {
                            inputEl.style.borderColor = '#cbd5e1';
                            inputEl.style.boxShadow = 'none';
                        });
                    }
                },
                inputValidator: (value) => {
                    if (!value || value.trim() === '') {
                        return `${fieldLabel} nggak boleh kosong ya!`;
                    }
                }
            }).then((result) => {
                if (result.isConfirmed && result.value !== currentValue) {
                    document.getElementById('update_id').value = id;
                    document.getElementById('update_field').value = field;
                    document.getElementById('update_value').value = result.value;
                    document.getElementById('form-update').submit();
                }
            });
        }

        // ================= HACK BIAR SWEETALERT BISA DIKETIK DI DALAM MODAL =================
        document.addEventListener('focusin', function(e) {
            if (e.target.closest('.swal2-container')) {
                e.stopImmediatePropagation();
            }
        });
    </script>

</body>

</html>