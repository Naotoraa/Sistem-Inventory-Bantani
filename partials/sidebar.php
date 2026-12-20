<?php
require_once __DIR__ . '/../config/access_control.php';
$canViewSettings = isset($conn) && $conn instanceof mysqli && app_user_can($conn, 'settings', 'view');
$canManagePrivilege = isset($conn) && $conn instanceof mysqli && app_current_role($conn) === 'admin';
$canViewTrash = isset($conn) && $conn instanceof mysqli && app_user_can($conn, 'trash', 'view');
?>
<!-- Menu samping menyediakan tautan ke dashboard dan kelompok modul aplikasi. -->
<div class="sidebar" id="sidebar">
    <!-- Tautan menuju ringkasan utama aplikasi. -->
    <p class="sidebar-section-label">OVERVIEW</p>

    <a href="<?= $link ?>/pages/Menu/dashboard.php" class="nav-link" id="dashboard">
        <i class="fa-solid fa-house"></i>
        <span>Dashboard</span>
    </a>

    <!-- Tautan stok dan daftar informasinya yang sudah tersedia. -->
    <p class="sidebar-section-label">INVENTORY</p>
    <!-- Tautan untuk pencatatan barang masuk, keluar, migrasi, dan rusak. -->
    <div class="nav-item">
        <a class="nav-link" id="stok" role="button" tabindex="0" aria-expanded="false" aria-controls="submenu-stock">
            <i class="fa-solid fa-industry"></i>
            <span>Stock</span>
            <i class="fa-solid fa-chevron-down nav-chevron" aria-hidden="true"></i>
        </a>
        <div class="submenu" id="submenu-stock" aria-hidden="true">
            <a href="<?= $link ?>/pages/Inventory/manage_stok.php" class="submenu-item">
                <i class="fas fa-box icon orange"></i> Manage Stok
            </a>
            <a href="<?= $link ?>/pages/Inventory/info_stok.php" class="submenu-item">
                <i class="fas fa-clipboard-list"></i> Informasi Stok
            </a>
        </div>
    </div>

    <div class="nav-item">
        <a class="nav-link" id="manajemen-barang" role="button" tabindex="0" aria-expanded="false" aria-controls="submenu-items">
            <i class="fa-solid fa-box"></i>
            <span>Item</span>
            <i class="fa-solid fa-chevron-down nav-chevron" aria-hidden="true"></i>
        </a>
        <div class="submenu" id="submenu-items" aria-hidden="true">
            <a href="<?= $link ?>/pages/Inventory/barang_masuk.php" class="submenu-item">
                <i class="fa-solid fa-circle-arrow-down"></i> Barang Masuk
            </a>
            <a href="<?= $link ?>/pages/Inventory/barang_keluar.php" class="submenu-item">
                <i class="fa-solid fa-circle-arrow-up"></i> Barang Keluar
            </a>
            <a href="<?= $link ?>/pages/Inventory/barang_migrasi.php" class="submenu-item">
                <i class="fa-solid fa-arrow-right-arrow-left"></i> Barang Migrasi
            </a>
            <a href="<?= $link ?>/pages/Inventory/barang_eror.php" class="submenu-item">
                <i class="fas fa-tools icon purple"></i> Barang Error
            </a>
        </div>
    </div>

    <!-- Tautan menuju pencatatan biaya operasional dan layanan. -->
    <p class="sidebar-section-label">OPERATIONS</p>
    <div class="nav-item">
        <a class="nav-link" id="expenses" role="button" tabindex="0" aria-expanded="false" aria-controls="submenu-expenses">
            <i class="fa-solid fa-money-bill-wave"></i>
            <span>Expenses</span>
            <i class="fa-solid fa-chevron-down nav-chevron" aria-hidden="true"></i>
        </a>
        <div class="submenu" id="submenu-expenses" aria-hidden="true">
            <a href="<?= $link ?>/pages/Expenses/operasional.php" class="submenu-item">
                <i class="fa-solid fa-toolbox"></i> Operasional
            </a>
            <a href="<?= $link ?>/pages/Expenses/services.php" class="submenu-item">
                <i class="fa-solid fa-hammer"></i> Services
            </a>
            <a href="<?= $link ?>/pages/Expenses/cicilan.php" class="submenu-item">
                <i class="fa-solid fa-money-check-dollar"></i> Cicilan
            </a>
            <a href="<?= $link ?>/pages/Expenses/utilitas.php" class="submenu-item">
                <i class="fa-solid fa-plug"></i> Utilitas
            </a>
        </div>
    </div>

    <!-- Tautan ke pengaturan akun dan preferensi. -->
    <p class="sidebar-section-label sidebar-section-label-settings">PREFERENCES</p>
    <?php if ($canViewSettings): ?>
    <a href="<?= $link ?>/pages/Menu/setting.php" class="nav-link" id="setting">
        <i class="fa-solid fa-cog"></i>
        <span>Setting</span>
    </a>
    <?php endif; ?>

    <?php if ($canManagePrivilege): ?>
    <a href="<?= $link ?>/pages/Menu/create_account.php" class="nav-link" id="create-account">
        <i class="fa-solid fa-user-plus"></i>
        <span>Buat Akun</span>
    </a>
    <a href="<?= $link ?>/pages/Menu/manage_privilege.php" class="nav-link" id="manage-privilege">
        <i class="fa-solid fa-user-shield"></i>
        <span>Manage Privilege</span>
    </a>
    <?php endif; ?>

    <?php if ($canViewTrash): ?>
    <div class="sidebar-divider">
        <a href="<?= $link ?>/pages/Menu/trash.php" class="nav-link nav-trash" id="trash">
            <i class="fa-solid fa-trash-can"></i>
            <span>Trash</span>
        </a>
    </div>
    <?php endif; ?>

</div>
<!-- Lapisan ini menutup laci menu saat pengguna mengetuk area di luarnya. -->
<button type="button" class="sidebar-backdrop" id="sidebar-backdrop" aria-label="Close navigation"
    aria-hidden="true" tabindex="-1"></button>