<?php
// Memulai sesi dan mengambil profil pengguna untuk ditampilkan di bilah atas.
require_once __DIR__ . '/../config/session_boot.php';

require '../../config/conn.php';

$user = null;

if (isset($_SESSION['user_id']) || isset($_SESSION['id'])) {
    $user_id = $_SESSION['user_id'] ?? $_SESSION['id'];
    $q = mysqli_query($conn, "SELECT nama,email,foto FROM users WHERE id='$user_id' LIMIT 1");
    $user = mysqli_fetch_assoc($q);
}

$foto = !empty($user['foto']) ? $user['foto'] : "default.png";
$fotoPath = __DIR__ . '/../pages/uploads/profile/' . basename($foto);
$fotoUrl = is_file($fotoPath)
    ? '../../pages/uploads/profile/' . rawurlencode(basename($foto))
    : '../../assets/img/user.png';
?>
<!-- Bilah navigasi utama memuat tombol menu, pengaturan tema, dan menu profil. -->
<header class="navbar navbar-expand-lg fixed-top">
    <!-- Gelombang emerald di sisi kanan digambar dengan SVG ringan. -->
    <svg class="navbar-crest" viewBox="0 0 600 100" preserveAspectRatio="none" aria-hidden="true" focusable="false">
        <path class="crest-champagne" d="M0,100 C150,97 185,10 345,1 C435,-4 520,0 600,0 L600,100 Z"></path>
        <path class="crest-gold" d="M48,100 C190,96 225,22 375,9 C455,2 530,0 600,0 L600,100 Z"></path>
        <path class="crest-light" d="M104,100 C240,96 278,38 404,20 C478,10 548,4 600,2 L600,100 Z"></path>
        <path class="crest-mid" d="M168,100 C298,96 336,52 448,33 C512,22 566,12 600,8 L600,100 Z"></path>
        <path class="crest-dark" d="M248,100 C364,96 398,64 502,45 C546,37 578,25 600,19 L600,100 Z"></path>
        <path class="crest-ribbon" d="M66,100 C202,95 238,24 386,11 C462,4 532,0 600,0"></path>
    </svg>
    <div class="container-fluid d-flex justify-content-between align-items-center">

        <div class="navbar-brand-group">
            <button type="button" class="sidebar-toggle" id="sidebar-toggle"
                aria-label="Open navigation menu" aria-controls="sidebar" aria-expanded="false">
                <i class="fa-solid fa-bars" aria-hidden="true"></i>
            </button>
            <a class="navbar-brand d-flex align-items-center" href="https://bantani.net.id/">
            <img src="../../assets/img/Bantani 1.png" alt="Logo" width="35" height="35" class="me-2">
            <span>BANTANI INVENTORY</span>
            </a>
        </div>

        <div class="navbar-icons d-flex align-items-center">

            <div class="theme-switch-wrapper me-4">
                <label class="theme-switch" for="btSwitchNav">
                    <input type="checkbox" id="btSwitchNav" class="theme-toggle-checkbox"
                        aria-label="Aktifkan tema gelap">
                    <div class="slider round">
                        <i class="fas fa-sun sun-icon" aria-hidden="true"></i>
                        <i class="fas fa-moon moon-icon" aria-hidden="true"></i>
                    </div>
                </label>
                <span class="theme-label-text" style="display: none;">Tidak aktif</span>
            </div>

            <span class="navbar-divider" aria-hidden="true"></span>

            <div class="profile-wrapper">
                <button type="button" class="profile-pentagon" id="profile-menu-toggle"
                    aria-label="Open profile menu" aria-controls="profile-dropdown" aria-expanded="false">
                    <span class="profile-avatar">
                        <!-- Foto penggunanya sempat ditulis mati ke user.png di sini,
                             sehingga tombol profil selalu menampilkan siluet bawaan
                             walau fotonya sudah diunggah. Sumbernya kini sama dengan
                             yang dipakai di dalam menu profil. -->
                        <img src="<?= htmlspecialchars($fotoUrl, ENT_QUOTES, 'UTF-8') ?>"
                            onerror="this.onerror=null;this.src='../../assets/img/user.png';" alt="" />
                    </span>
                    <i class="fa-solid fa-chevron-down profile-chevron" aria-hidden="true"></i>
                </button>

                <div class="profile-dropdown" id="profile-dropdown" aria-hidden="true">
                    <div class="profile-info">
                        <img src="<?= htmlspecialchars($fotoUrl, ENT_QUOTES, 'UTF-8') ?>"
                            onerror="this.onerror=null;this.src='../../assets/img/user.png';" alt="">

                        <div>
                            <strong><?= htmlspecialchars($user['nama'] ?? 'Admin'); ?></strong>
                            <small><?= htmlspecialchars($user['email'] ?? 'admin@bantani.net.id'); ?></small>
                        </div>
                    </div>

                    <div class="profile-actions">
                        <a href="<?= BASE_URL; ?>/pages/Menu/setting.php">
                            <i class="fas fa-user"></i> Profile
                        </a>
                        <a href="<?= BASE_URL; ?>/pages/Menu/logout.php">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </div>
                </div>
            </div>
        </div>

    </div>
</header>
<!-- Skrip ini menghubungkan tombol menu dan profil dengan kendali papan ketik. -->
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/Opsional/filter_toolbar.css?v=15">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/Partials/page_header.css?v=4">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/Partials/table_emerald.css?v=13">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/Partials/detail_modal.css?v=3">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/Partials/form_emerald.css?v=3">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/Partials/form_split.css?v=26">
<script src="../../assets/js/Menu/navigation.js" defer></script>
<script src="../../assets/js/Opsional/sound.js?v=2" defer></script>
<script src="<?= BASE_URL ?>/assets/js/bantani_toast.js?v=3"></script>
<script src="<?= BASE_URL ?>/assets/js/Eksport/periode_laporan.js?v=2"></script>
<script src="<?= BASE_URL ?>/assets/js/Eksport/laporan_template.js?v=5"></script>