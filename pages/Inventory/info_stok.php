<?php require_once '../../settings.php'; ?>
<?php
session_start();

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

    <link rel="stylesheet" href="../../assets/css/style.css?v=3">
    <link rel="stylesheet" href="../../assets/css/dark_mode.css?v=5">
    <link rel="stylesheet" href="../../assets/css/Menu/info_stok.css?v=2">
    <link rel="stylesheet" href="../../assets/css/Partials/navbar.css?v=4">
    <link rel="stylesheet" href="../../assets/css/Partials/sidebar.css?v=4">
    <link rel="stylesheet" href="../../assets/css/Partials/footer.css?v=4">
    <link rel="stylesheet" href="../../assets/css/Operations/live-search.css?v=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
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
        <h2 class="table-title">Info Stok</h2>
        <h4 class="sub-title">Menu Untuk melihat Info Stok</h4>

        <form method="GET" action="" class="search-form" data-live-search
            data-search-results=".info-stok-section" data-search-pagination="#pagination-stok"
            data-search-status-selector="#search-status" data-search-modals=".stock-info-modal">
            <div class="search-container">
                <i class="fas fa-search"></i>
                <input type="text" class="search-bar" name="cari"
                    value="<?= htmlspecialchars($cari, ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Cari barang...">
                <img src="../../assets/img/Bantani 1.png" alt="Logo Bantani">
            </div>
            <select class="category-filter" name="status" aria-label="Filter status stok"
            onchange="this.form.requestSubmit()">
            <option value="">Semua Stok</option>
            <option value="available" <?= $stockStatus === 'available' ? 'selected' : '' ?>>Tersedia</option>
            <option value="low" <?= $stockStatus === 'low' ? 'selected' : '' ?>>Stok Menipis</option>
            <option value="out" <?= $stockStatus === 'out' ? 'selected' : '' ?>>Habis</option>
            </select>
        </form>

        <p id="search-status" data-search-status role="status" aria-live="polite">
            <?= htmlspecialchars($searchStatusMessage, ENT_QUOTES, 'UTF-8') ?>
        </p>

        <section class="info-stok-section">
            <?php if ($result->num_rows === 0): ?>
            <p class="search-empty-state">Data tidak ditemukan.</p>
            <?php else: ?>
            <?php while ($row = mysqli_fetch_assoc($result)): ?>
            <?php $stockModalId = 'stock-info-' . substr(hash('sha256', (string) $row['id_barang']), 0, 16); ?>
                <div class="stok-card">
                    <div class="card-img-wrapper">
                    <button type="button" class="stock-image-trigger" data-bs-toggle="modal"
                        data-bs-target="#<?= $stockModalId ?>"
                        aria-label="Lihat informasi <?= htmlspecialchars($row['nama_barang'], ENT_QUOTES, 'UTF-8') ?>">
                        <img src="<?= htmlspecialchars($row['foto'] ?? '') ?>"
                            alt="<?= htmlspecialchars($row['nama_barang']) ?>"
                            onerror="this.onerror=null;this.src='../../assets/img/Bantani 1.png';">
                    </button>

                        <span class="category-badge"><?php echo htmlspecialchars($row['kategori']); ?></span>
                    </div>

                    <div class="stok-info">
                    <button type="button" class="stock-id-link" data-bs-toggle="modal"
                        data-bs-target="#<?= $stockModalId ?>"
                        aria-label="Lihat informasi stok <?= htmlspecialchars($row['id_barang'], ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars($row['id_barang'], ENT_QUOTES, 'UTF-8') ?>
                    </button>
                        <h3><?php echo htmlspecialchars($row['nama_barang']); ?></h3>

                        <div class="stok-footer">
                            <span class="stok-label">Tersedia:</span>
                            <span class="stok-quantity"><?php echo number_format($row['stok_akhir'] ?? 0); ?>
                                <?php echo htmlspecialchars($row['satuan'] ?? 'Unit'); ?></span>
                        </div>
                    </div>
                </div>

                <div class="modal fade stock-info-modal" id="<?= $stockModalId ?>" tabindex="-1"
                    aria-labelledby="<?= $stockModalId ?>-title" aria-hidden="true"
                    data-stock-id="<?= htmlspecialchars($row['id_barang'], ENT_QUOTES, 'UTF-8') ?>">
                    <div class="modal-dialog modal-dialog-centered modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h2 class="modal-title fs-5" id="<?= $stockModalId ?>-title">Informasi Stok</h2>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                            </div>
                            <div class="modal-body">
                                <div class="stock-detail-layout">
                                    <img class="stock-detail-image"
                                        src="<?= htmlspecialchars($row['foto'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                        alt="<?= htmlspecialchars($row['nama_barang'], ENT_QUOTES, 'UTF-8') ?>"
                                        onerror="this.onerror=null;this.src='../../assets/img/Bantani 1.png';">
                                    <dl class="stock-detail-list">
                                        <div><dt>ID Barang</dt><dd><?= htmlspecialchars($row['id_barang'], ENT_QUOTES, 'UTF-8') ?></dd></div>
                                        <div><dt>Nama Barang</dt><dd><?= htmlspecialchars($row['nama_barang'], ENT_QUOTES, 'UTF-8') ?></dd></div>
                                        <div><dt>Kategori</dt><dd><?= htmlspecialchars($row['kategori'], ENT_QUOTES, 'UTF-8') ?></dd></div>
                                        <div><dt>Stok Tersedia</dt><dd><?= number_format($row['stok_akhir'] ?? 0) ?> <?= htmlspecialchars($row['satuan'] ?? 'Unit', ENT_QUOTES, 'UTF-8') ?></dd></div>
                                    </dl>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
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
    <script src="../../assets/js/Opsional/live_search.js?v=4"></script>
    <script src="../../assets/js/global_theme.js"></script>
    <script src="../../assets/js/Setting/change_theme.js"></script>
</body>

</html>