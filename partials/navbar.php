<?php
// Memulai sesi dan mengambil profil pengguna untuk ditampilkan di bilah atas.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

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

            <div class="profile-wrapper">
                <button type="button" class="profile-pentagon" id="profile-menu-toggle"
                    aria-label="Open profile menu" aria-controls="profile-dropdown" aria-expanded="false">
                    <img src="../../assets/img/user.png" alt="" />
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
<script src="../../assets/js/Menu/navigation.js" defer></script>
<script src="../../assets/js/Opsional/sound.js?v=2" defer></script>