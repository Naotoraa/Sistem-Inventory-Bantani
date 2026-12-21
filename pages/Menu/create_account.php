<?php
require_once __DIR__ . '/../../config/session_boot.php';
require_once '../../settings.php';
require_once '../../config/conn.php';
require_once '../../config/access_control.php';
app_require_admin($conn);

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$errors = [];
$successMessage = '';
$formData = [
    'username' => '',
    'nama' => '',
    'email' => '',
    'telp' => '',
    'role' => 'warehouse_staff',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? null;
    if (!is_string($submittedToken) || !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
        http_response_code(400);
        exit('Token keamanan tidak valid.');
    }

    $formData['username'] = trim((string) ($_POST['username'] ?? ''));
    $formData['nama'] = trim((string) ($_POST['nama'] ?? ''));
    $formData['email'] = trim((string) ($_POST['email'] ?? ''));
    $formData['telp'] = trim((string) ($_POST['telp'] ?? ''));
    $formData['role'] = (string) ($_POST['role'] ?? 'warehouse_staff');
    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if ($formData['username'] === '' || !preg_match('/^[a-zA-Z0-9_.-]{3,100}$/', $formData['username'])) {
        $errors[] = 'Username wajib diisi (3-100 karakter, hanya huruf, angka, titik, garis bawah, atau tanda hubung).';
    }

    if ($formData['nama'] === '' || mb_strlen($formData['nama']) > 150) {
        $errors[] = 'Nama lengkap wajib diisi (maksimal 150 karakter).';
    }

    if ($formData['email'] === '' || !filter_var($formData['email'], FILTER_VALIDATE_EMAIL) || strlen($formData['email']) > 254) {
        $errors[] = 'Alamat email tidak valid.';
    }

    if (mb_strlen($formData['telp']) > 40) {
        $errors[] = 'Nomor telepon maksimal 40 karakter.';
    }

    if (!in_array($formData['role'], ['admin', 'warehouse_staff'], true)) {
        $errors[] = 'Role yang dipilih tidak valid.';
    }

    if (strlen($password) < 8) {
        $errors[] = 'Kata sandi minimal 8 karakter.';
    } elseif (preg_match('/[\r\n\0]/', $password)) {
        $errors[] = 'Kata sandi mengandung karakter yang tidak diizinkan.';
    } elseif ($password !== $confirmPassword) {
        $errors[] = 'Konfirmasi kata sandi tidak cocok.';
    }

    if (empty($errors)) {
        $checkStmt = $conn->prepare("SELECT id, username, email FROM users WHERE username = ? OR email = ? LIMIT 1");
        $checkStmt->bind_param('ss', $formData['username'], $formData['email']);
        $checkStmt->execute();
        $existing = $checkStmt->get_result()->fetch_assoc();
        $checkStmt->close();

        if ($existing) {
            if (strcasecmp((string) $existing['username'], $formData['username']) === 0) {
                $errors[] = 'Username sudah digunakan oleh akun lain.';
            }
            if (strcasecmp((string) $existing['email'], $formData['email']) === 0) {
                $errors[] = 'Email sudah terdaftar pada akun lain.';
            }
        }
    }

    if (empty($errors)) {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $insertStmt = $conn->prepare(
            "INSERT INTO users (username, password, nama, email, telp, role) VALUES (?, ?, ?, ?, ?, ?)"
        );
        $insertStmt->bind_param(
            'ssssss',
            $formData['username'],
            $passwordHash,
            $formData['nama'],
            $formData['email'],
            $formData['telp'],
            $formData['role']
        );

        if ($insertStmt->execute()) {
            $roleLabel = $formData['role'] === 'admin' ? 'Administrator' : 'Warehouse Staff';
            $successMessage = "Akun \"{$formData['username']}\" ({$roleLabel}) berhasil dibuat.";
            $formData = [
                'username' => '',
                'nama' => '',
                'email' => '',
                'telp' => '',
                'role' => 'warehouse_staff',
            ];
        } else {
            $errors[] = 'Gagal menyimpan akun baru. Silakan coba lagi.';
        }
        $insertStmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Bantani - Buat Akun</title>
    <link rel="icon" href="../../assets/img/Bantani 1.png" type="image/x-icon">
    <link rel="stylesheet" href="../../assets/css/style.css?v=11">
    <link rel="stylesheet" href="../../assets/css/dark_mode.css?v=27">
    <link rel="stylesheet" href="../../assets/css/Menu/setting.css?v=14">
    <link rel="stylesheet" href="../../assets/css/Partials/navbar.css?v=10">
    <link rel="stylesheet" href="../../assets/css/Partials/sidebar.css?v=9">
    <link rel="stylesheet" href="../../assets/css/Partials/footer.css?v=7">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
</head>

<body class="flex flex-col min-h-screen">
    <script src="../../assets/js/init_theme.js"></script>
    <div id="navbar-container"><?php include __DIR__ . '/../../partials/navbar.php'; ?></div>
    <div id="sidebar-placeholder"><?php include __DIR__ . '/../../partials/sidebar.php'; ?></div>

    <main class="content setting-container privilege-container">
        <div class="page-header-row">
            <?php
            $pageHeader = [
                'trail' => ['Bantani Inventory', 'Preferences', 'Buat Akun'],
                'title' => 'Buat Akun',
                'strong' => 'Tambahkan',
                'lede' => 'akun baru untuk Administrator atau Warehouse Staff.',
            ];
            include __DIR__ . '/../../partials/page_header.php';
            ?>
            <div>
                <a href="manage_privilege.php" class="btn btn-outline-secondary">
                    <i class="fa-solid fa-user-shield me-1"></i> Kelola Role &amp; Akses
                </a>
            </div>
        </div>

        <?php if ($successMessage !== ''): ?>
            <div class="alert alert-success" role="status">
                <i class="fa-solid fa-circle-check me-2"></i><?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $err): ?>
                        <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <section class="card-setting privilege-card">
            <h2 class="panel-heading">
                <i class="fas fa-user-plus" aria-hidden="true"></i> Formulir Akun Baru
            </h2>

            <form method="post" autocomplete="off" class="account-form">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                <p class="form-note">
                    <i class="fas fa-envelope" aria-hidden="true"></i>
                    Pastikan email aktif diisi agar pengguna dapat menggunakan fitur lupa kata sandi.
                </p>

                <div class="form-section">
                    <span class="form-section__label">Identitas Akun</span>
                    <span class="form-section__rule" aria-hidden="true"></span>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="account-username" class="form-label">Username <span class="text-danger">*</span></label>
                        <span class="field-icon">
                            <i class="fas fa-user" aria-hidden="true"></i>
                            <input id="account-username" type="text" name="username" class="form-control"
                            value="<?= htmlspecialchars($formData['username'], ENT_QUOTES, 'UTF-8') ?>"
                                placeholder="Contoh: staff_gudang1" required>
                        </span>
                    </div>

                    <div class="col-md-6">
                        <label for="account-nama" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                        <span class="field-icon">
                            <i class="fas fa-user" aria-hidden="true"></i>
                            <input id="account-nama" type="text" name="nama" class="form-control"
                            value="<?= htmlspecialchars($formData['nama'], ENT_QUOTES, 'UTF-8') ?>"
                                placeholder="Contoh: Budi Santoso" required>
                        </span>
                    </div>

                    <div class="col-md-6">
                        <label for="account-email" class="form-label">Email <span class="text-danger">*</span></label>
                        <span class="field-icon">
                            <i class="fas fa-envelope" aria-hidden="true"></i>
                            <input id="account-email" type="email" name="email" class="form-control"
                            value="<?= htmlspecialchars($formData['email'], ENT_QUOTES, 'UTF-8') ?>"
                                placeholder="nama@domain.com" required>
                        </span>
                    </div>

                    <div class="col-md-6">
                        <label for="account-telp" class="form-label">No. Telepon</label>
                        <span class="field-icon">
                            <i class="fas fa-phone" aria-hidden="true"></i>
                            <input id="account-telp" type="text" name="telp" class="form-control"
                            value="<?= htmlspecialchars($formData['telp'], ENT_QUOTES, 'UTF-8') ?>"
                                placeholder="08xxxxxxxxxx">
                        </span>
                    </div>

                </div>

                <div class="form-section">
                    <span class="form-section__label">Keamanan &amp; Akses</span>
                    <span class="form-section__rule" aria-hidden="true"></span>
                </div>

                <div class="row g-3">
                    <div class="col-md-12">
                        <label for="account-role" class="form-label">Role Akun <span class="text-danger">*</span></label>
                        <span class="field-icon">
                            <i class="fas fa-layer-group" aria-hidden="true"></i>
                            <select id="account-role" name="role" class="form-select" required>
                            <option value="warehouse_staff" <?= $formData['role'] === 'warehouse_staff' ? 'selected' : '' ?>>
                                Warehouse Staff (warehouse_staff)
                            </option>
                            <option value="admin" <?= $formData['role'] === 'admin' ? 'selected' : '' ?>>
                                Administrator (admin)
                            </option>
                        </select>
                        </span>
                    </div>

                    <div class="col-md-6">
                        <label for="account-password" class="form-label">Kata Sandi <span class="text-danger">*</span></label>
                        <span class="field-icon">
                            <i class="fas fa-lock" aria-hidden="true"></i>
                            <input id="account-password" type="password" name="password" class="form-control"
                            minlength="8" placeholder="Minimal 8 karakter" required>
                        </span>
                    </div>

                    <div class="col-md-6">
                        <label for="account-confirm-password" class="form-label">Konfirmasi Kata Sandi <span class="text-danger">*</span></label>
                        <span class="field-icon">
                            <i class="fas fa-lock" aria-hidden="true"></i>
                            <input id="account-confirm-password" type="password" name="confirm_password" class="form-control"
                            minlength="8" placeholder="Ulangi kata sandi" required>
                        </span>
                    </div>
                </div>

                <div class="form-actions-bar">
                    <button type="submit" class="btn btn-emerald">
                        <i class="fa-solid fa-user-plus" aria-hidden="true"></i> Buat Akun
                    </button>
                </div>
            </form>
        </section>
    </main>

    <footer class="footer-container py-20 px-4 text-white">
        <div id="footer-placeholder"><?php include __DIR__ . '/../../partials/footer.html'; ?></div>
    </footer>
    <script src="../../assets/js/global_theme.js"></script>
    <script src="../../assets/js/Setting/change_theme.js?v=2"></script>
</body>

</html>
