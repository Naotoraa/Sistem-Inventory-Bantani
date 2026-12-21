<?php
// Memeriksa sesi akun dan memuat konfigurasi yang dipakai halaman pengaturan.
require_once __DIR__ . '/../../config/session_boot.php';

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

require_once '../../settings.php';
require '../../config/conn.php';
require_once '../../config/access_control.php';
app_require_permission($conn, 'settings', 'view');

$session_id = $_SESSION['user_id'] ?? $_SESSION['id'] ?? null;

if (!isset($_SESSION['username']) || !$session_id) {
    header("Location: login.php?expired=1");
    exit();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Hasil rinci proses restore dititipkan lewat sesi agar pesannya tidak perlu
// lewat alamat dan hanya tampil sekali.
$pesanRestore = (string) ($_SESSION['restore_pesan'] ?? '');
unset($_SESSION['restore_pesan']);

$user_id = intval($session_id);
// Mengambil data akun dan daftar barang yang dipakai oleh formulir pengaturan.
$query = mysqli_query($conn, "SELECT * FROM users WHERE id=$user_id");
$data  = mysqli_fetch_assoc($query);

if (!$data) {
    echo "Data akun tidak ditemukan.";
    exit;
}

$foto = !empty($data['foto']) ? basename($data['foto']) : "default.png";
$fotoPath = __DIR__ . '/../uploads/profile/' . $foto;
$fotoUrl = is_file($fotoPath)
    ? '../uploads/profile/' . rawurlencode($foto)
    : '../../assets/img/user.png';

$qBarang = mysqli_query($conn, "
SELECT id_barang, nama_barang 
FROM barang 
WHERE deleted_at IS NULL
ORDER BY nama_barang ASC
");

$barangList = [];
while ($row = mysqli_fetch_assoc($qBarang)) {
    $barangList[] = $row;
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Bantani - Setting</title>
    <link rel="icon" href="../../assets/img/Bantani 1.png" type="image/x-icon">

    <link rel="stylesheet" href="../../assets/css/style.css?v=11">
    <link rel="stylesheet" href="../../assets/css/dark_mode.css?v=27">
    <link rel="stylesheet" href="../../assets/css/Menu/setting.css?v=14">
    <link rel="stylesheet" href="../../assets/css/Partials/navbar.css?v=10">
    <link rel="stylesheet" href="../../assets/css/Partials/sidebar.css?v=9">
    <link rel="stylesheet" href="../../assets/css/Partials/footer.css?v=7">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
</head>

<body class="flex flex-col min-h-screen">
    <?php
    $currentRoleLabel = $data['role'] === 'admin' ? 'Administrator' : 'Warehouse Staff';
    ?>

    <script src="../../assets/js/init_theme.js"></script>

    <!-- Memuat navigasi bersama agar akses akun dan modul tetap konsisten. -->
    <div id="navbar-container">
        <?php include __DIR__ . '/../../partials/navbar.php'; ?>
    </div>

    <!-- Menampilkan menu samping bersama tanpa mengubah hak akses modul. -->
    <div id="sidebar-placeholder">
        <?php include __DIR__ . '/../../partials/sidebar.php'; ?>
    </div>

    <main class="content setting-container">
        <?php
        $pageHeader = [
            'trail' => ['Bantani Inventory', 'Preferences', 'Pengaturan'],
            'title' => 'Pengaturan',
            'strong' => 'Kelola',
            'lede' => 'profil, preferensi tampilan, keamanan akun, dan data persediaan.',
        ];
        include __DIR__ . '/../../partials/page_header.php';
        ?>

        <div class="setting-grid">
            <!-- Bilah profil: identitas akun dan pintasan Data Personal dalam satu baris. -->
            <section class="setting-profile-bar" id="personal-settings-panel" aria-labelledby="personal-settings-title">
                <div class="spb-identity">
                    <img class="profile-img" src="<?= htmlspecialchars($fotoUrl, ENT_QUOTES, 'UTF-8') ?>"
                        onerror="this.onerror=null;this.src='../../assets/img/user.png';" alt="Foto profil akun"
                        width="56" height="56">
                    <div class="spb-identity-copy">
                        <span class="spb-role"><?= htmlspecialchars($currentRoleLabel, ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="spb-name"><?= htmlspecialchars($data['nama'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                </div>

                <span class="spb-divider" aria-hidden="true"></span>

                <div class="spb-info">
                    <span class="setting-icon" aria-hidden="true"><i class="fas fa-address-card"></i></span>
                    <div class="setting-section-copy">
                        <h2 id="personal-settings-title">Data Personal</h2>
                        <p>Perbarui informasi profil dan foto akun administrator.</p>
                    </div>
                </div>

                <button type="button" class="btn btn-primary toggle-personal" aria-expanded="false"
                    aria-controls="personal-data-panel">
                    <i class="fas fa-up-right-from-square" aria-hidden="true"></i>
                    <span>Tampilkan Data</span>
                </button>
            </section>

<div class="personal-data" id="personal-data-panel" hidden>
                <form action="../Setting/profile.php" method="POST" enctype="multipart/form-data"
                    class="profile-form">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="id" value="<?= $data['id'] ?>">

                    <div class="profile-edit">
                        <img class="profile-edit-image"
                            src="<?= htmlspecialchars($fotoUrl, ENT_QUOTES, 'UTF-8') ?>"
                            onerror="this.onerror=null;this.src='../../assets/img/user.png';"
                            alt="Foto profil saat ini" width="88" height="88">
                        <div class="profile-upload">
                            <label for="profile-photo" class="form-label">Foto profil</label>
                            <input id="profile-photo" type="file" name="foto"
                                class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp">
                            <small>Gunakan gambar JPG, PNG, atau WEBP.</small>
                        </div>
                    </div>

                    <div class="profile-fields">
                        <div class="setting-field">
                            <label for="profile-name" class="form-label">Nama</label>
                            <input id="profile-name" type="text" name="nama" class="form-control"
                                autocomplete="name" value="<?= htmlspecialchars($data['nama'], ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div class="setting-field">
                            <label for="profile-email" class="form-label">Email</label>
                            <input id="profile-email" type="email" name="email" class="form-control"
                                autocomplete="email" value="<?= htmlspecialchars($data['email'], ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div class="setting-field">
                            <label for="profile-phone" class="form-label">Nomor Telepon</label>
                            <input id="profile-phone" type="tel" name="telp" class="form-control"
                                autocomplete="tel" value="<?= htmlspecialchars($data['telp'], ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div class="setting-field">
                            <label for="profile-role" class="form-label">Role</label>
                            <input id="profile-role" type="text" class="form-control"
                                value="<?= htmlspecialchars($data['role'], ENT_QUOTES, 'UTF-8') ?>" readonly>
                        </div>
                    </div>

                    <div class="setting-form-actions">
                        <button type="submit" name="update_profile" class="btn btn-primary">
                            <i class="fas fa-check" aria-hidden="true"></i> Simpan Profil
                        </button>
                    </div>
                </form>
            </div>

            <!-- Tampilan dan Keamanan Akun berdampingan. -->
            <div class="setting-duo">
                <section class="card-setting theme-setting" id="appearance-settings-panel"
                    aria-labelledby="theme-settings-title">
                    <div class="setting-section-heading">
                        <span class="setting-icon" aria-hidden="true"><i class="fas fa-circle-half-stroke"></i></span>
                        <div class="setting-section-copy">
                            <h2 id="theme-settings-title">Tampilan</h2>
                            <p>Pilih tema yang nyaman untuk digunakan.</p>
                        </div>
                    </div>
<div class="theme-control">
                    <div>
                        <strong>Tema gelap</strong>
                        <span>Ubah tampilan aplikasi pada perangkat ini.</span>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input theme-toggle-checkbox" type="checkbox" role="switch"
                            id="btSwitchSetting">
                        <label class="form-check-label theme-label-text" for="btSwitchSetting">
                            Tidak aktif
                        </label>
                    </div>
                </div>
                </section>

                <section class="card-setting password-setting" id="security-settings-panel"
                    aria-labelledby="password-settings-title">
                    <div class="setting-section-heading">
                        <span class="setting-icon" aria-hidden="true"><i class="fas fa-lock"></i></span>
                        <div class="setting-section-copy">
                            <h2 id="password-settings-title">Keamanan Akun</h2>
                            <p>Perbarui kata sandi untuk menjaga keamanan akun.</p>
                        </div>
                    </div>
                    <button type="button" class="btn btn-secondary password-toggle"
                        onclick="togglePasswordForm()" aria-expanded="false" aria-controls="passwordForm">
                        <i class="fas fa-key" aria-hidden="true"></i> Ganti Password
                    </button>

<form method="POST" action="../Setting/change_password.php" class="password-form">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                    <div id="passwordForm" hidden>
                        <div class="password-fields">
                            <div class="setting-field">
                                <label for="oldPassword" class="form-label">Password Lama</label>
                                <div class="input-group">
                                    <input type="password" name="oldPassword" id="oldPassword" class="form-control"
                                        autocomplete="current-password" required>
                                    <button type="button" class="input-group-text toggle-password"
                                        data-target="oldPassword" aria-label="Tampilkan password lama"
                                        data-show-label="Tampilkan password lama"
                                        data-hide-label="Sembunyikan password lama"
                                        aria-pressed="false">
                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="setting-field">
                                <label for="newPassword" class="form-label">Password Baru</label>
                                <div class="input-group">
                                    <input type="password" name="newPassword" id="newPassword" class="form-control"
                                        autocomplete="new-password" required>
                                    <button type="button" class="input-group-text toggle-password"
                                        data-target="newPassword" aria-label="Tampilkan password baru"
                                        data-show-label="Tampilkan password baru"
                                        data-hide-label="Sembunyikan password baru"
                                        aria-pressed="false">
                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="setting-field password-confirm-field">
                                <label for="confirmPassword" class="form-label">Konfirmasi Password</label>
                                <div class="input-group">
                                    <input type="password" name="confirmPassword" id="confirmPassword"
                                        class="form-control" autocomplete="new-password" required>
                                    <button type="button" class="input-group-text toggle-password"
                                        data-target="confirmPassword" aria-label="Tampilkan konfirmasi password"
                                        data-show-label="Tampilkan konfirmasi password"
                                        data-hide-label="Sembunyikan konfirmasi password"
                                        aria-pressed="false">
                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                    </button>
                                </div>
                                <div id="passwordMessage" class="password-message" role="status" aria-live="polite"></div>
                            </div>
                        </div>

                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                        <div class="setting-form-actions">
                            <button type="button" class="btn btn-secondary cancel-btn">
                                Batal
                            </button>
                            <button type="submit" id="saveBtn" class="btn btn-primary" disabled>
                                <i class="fas fa-floppy-disk" aria-hidden="true"></i> Simpan Password
                            </button>
                        </div>
                    </div>
                </form>
                </section>
            </div>

            <!-- Judul bagian dengan aksen garis emas. -->
            <div class="setting-section-title" id="database-settings-panel">
                <span class="setting-icon" aria-hidden="true"><i class="fas fa-database"></i></span>
                <div class="setting-section-copy">
                    <div class="sst-line">
                        <h2 id="database-settings-title">Manajemen Database</h2>
                        <span class="sst-rule" aria-hidden="true"></span>
                    </div>
                    <p>Ekspor cadangan atau pulihkan data persediaan dari berkas SQL.</p>
                </div>
            </div>

            <div class="setting-duo">
                <section class="card-setting database-action backup-action" aria-labelledby="backup-title">
                    <div class="database-action-heading">
                        <span class="database-action-icon" aria-hidden="true">
                            <i class="fas fa-download"></i>
                        </span>
                        <div>
                            <h3 id="backup-title">Backup Data</h3>
                            <p>Ekspor database dalam format yang dibutuhkan.</p>
                        </div>
                    </div>

<div class="dropdown backup-dropdown">
                        <button class="btn backup-trigger" type="button" id="btnBackupCustom"
                            aria-expanded="false" aria-controls="menuBackupCustom">
                            <i class="fas fa-database" aria-hidden="true"></i>
                            Backup Sekarang
                            <i class="fas fa-chevron-down" aria-hidden="true"></i>
                        </button>

                        <ul class="dropdown-menu backup-menu" id="menuBackupCustom"
                            aria-labelledby="btnBackupCustom" hidden>
                            <li>
                                <form action="../Setting/backup.php" method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                    <button type="submit" name="backup" class="dropdown-item">
                                        <i class="fas fa-file-code" aria-hidden="true"></i> Format SQL
                                    </button>
                                </form>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form action="../Setting/backup_csv.php" method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                    <button type="submit" name="backup_csv" class="dropdown-item">
                                        <i class="fas fa-file-csv" aria-hidden="true"></i> Format CSV
                                    </button>
                                </form>
                            </li>
                            <li>
                                <form action="../Setting/backup_excel.php" method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                    <button type="submit" name="backup_excel" class="dropdown-item">
                                        <i class="fas fa-file-excel" aria-hidden="true"></i> Format Excel (.xls)
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                </section>

                <section class="card-setting database-action restore-action" aria-labelledby="restore-title">
                    <div class="database-action-heading">
                        <span class="database-action-icon" aria-hidden="true">
                            <i class="fas fa-upload"></i>
                        </span>
                        <div>
                            <h3 id="restore-title">Restore Data</h3>
                            <p>Pilih berkas SQL tepercaya untuk memulihkan data.</p>
                        </div>
                    </div>
<form action="../Setting/restore.php" method="POST" enctype="multipart/form-data"
                        class="restore-form">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                        <label for="restore-file" class="form-label">Berkas SQL</label>
                        <input id="restore-file" type="file" name="file_sql" accept=".sql"
                            class="form-control" required>
                        <button type="submit" name="restore" class="btn restore-submit">
                            <i class="fas fa-rotate" aria-hidden="true"></i> Restore Sekarang
                        </button>
                    </form>
                </section>
            </div>
        </div>

        <script>
            // Menyiapkan menu format cadangan setelah elemen halaman tersedia.
            document.addEventListener("DOMContentLoaded", function() {
                const btn = document.getElementById("btnBackupCustom");
                const menu = document.getElementById("menuBackupCustom");

                if (!btn || !menu) {
                    return;
                }

                const setBackupMenuOpen = function(isOpen) {
                    menu.hidden = !isOpen;
                    btn.setAttribute("aria-expanded", String(isOpen));
                };

                // Membuka atau menutup daftar format pencadangan.
                btn.addEventListener("click", function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    setBackupMenuOpen(menu.hidden);
                });

                // Menutup daftar format saat pengguna mengeklik area di luarnya.
                document.addEventListener("click", function(e) {
                    if (!btn.contains(e.target) && !menu.contains(e.target)) {
                        setBackupMenuOpen(false);
                    }
                });

                document.addEventListener("keydown", function(e) {
                    if (e.key === "Escape" && !menu.hidden) {
                        setBackupMenuOpen(false);
                        btn.focus();
                    }
                });
            });
        </script>

    </main>

    <footer class="footer-container py-20 px-4 text-white">
        <div id="footer-placeholder">
            <?php include __DIR__ . '/../../partials/footer.html'; ?>
        </div>
    </footer>

    <script src="../../assets/js/Button/button.js?v=4"></script>
    <script src="../../assets/js/Opsional/pagination.js"></script>
    <script src="../../assets/js/Generate/generate_Item.js"></script>
    <script src="../../assets/js/Setting/change_password.js?v=2"></script>
    <script src="../../assets/js/Setting/change_theme.js?v=2"></script>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js">
    </script>

    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>

    <script>
        // Menampilkan pemberitahuan setelah profil berhasil diperbarui.
        document.addEventListener("DOMContentLoaded", function() {
            const urlParams = new URLSearchParams(window.location.search);

            // Menghapus penanda status dari alamat setelah pemberitahuan ditampilkan.
            const status = urlParams.get('status');

            // Pesan rinci dari pemroses restore, supaya kegagalannya bisa ditindaklanjuti.
            const pesanRestore = <?= json_encode($pesanRestore, JSON_UNESCAPED_UNICODE) ?>;

            if (status === 'updated' || status === 'restored') {
                if (window.playAppSound) {
                    window.playAppSound('save');
                }

                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: status === 'restored'
                        ? (pesanRestore
                            ? 'Backup database berhasil dipulihkan. ' + pesanRestore
                            : 'Backup database berhasil dipulihkan.')
                        : 'Data profil berhasil diperbarui.',
                    confirmButtonColor: '#047857' // Menggunakan hijau Bantani agar tetap selaras.
                });

            } else if (status === 'restore_error' || status === 'restore_invalid') {
                Swal.fire({
                    icon: 'error',
                    title: status === 'restore_invalid' ? 'Berkas tidak valid' : 'Pemulihan gagal',
                    text: pesanRestore
                        ? pesanRestore
                        : status === 'restore_invalid'
                        ? 'Pilih berkas SQL yang valid untuk dipulihkan.'
                        : 'Database tidak berhasil dipulihkan.',
                    confirmButtonColor: '#047857'
                });
            }

            if (status) {
                const cleanUrl = new URL(window.location.href);
                cleanUrl.searchParams.delete('status');
                window.history.replaceState({}, document.title,
                    `${cleanUrl.pathname}${cleanUrl.search}${cleanUrl.hash}`);
            }

            // Mengatur tampil-sembunyi data personal melalui tombol yang tersedia.
            const toggleBtn = document.querySelector(".toggle-personal");
            const box = document.querySelector(".personal-data");

            if (toggleBtn && box) {
                const toggleLabel = toggleBtn.querySelector("span");
                toggleBtn.addEventListener("click", function() {
                    box.hidden = !box.hidden;
                    toggleBtn.setAttribute("aria-expanded", String(!box.hidden));
                    if (toggleLabel) {
                        toggleLabel.textContent = box.hidden ? "Tampilkan Data" : "Sembunyikan Data";
                    }
                });
            }
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/tom-select/dist/js/tom-select.complete.min.js"></script>

</body>

</html>