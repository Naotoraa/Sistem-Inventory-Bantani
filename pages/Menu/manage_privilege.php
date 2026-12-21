<?php
require_once __DIR__ . '/../../config/session_boot.php';
require_once '../../settings.php';
require_once '../../config/conn.php';
require_once '../../config/access_control.php';
app_require_admin($conn);

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$modules = [
    'dashboard' => 'Dashboard',
    'inventory' => 'Inventaris dan Transaksi',
    'expenses' => 'Biaya',
    'settings' => 'Pengaturan',
    'trash' => 'Trash',
];
$permissionFields = [
    'can_view' => 'Lihat',
    'can_create' => 'Tambah',
    'can_update' => 'Edit',
    'can_delete' => 'Hapus',
    'can_restore' => 'Pulihkan',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? null;
    if (!is_string($submittedToken) || !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
        http_response_code(400);
        exit('Token keamanan tidak valid.');
    }

    $action = $_POST['action'] ?? '';
    if ($action === 'save_permissions') {
        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare(
                "UPDATE role_permissions
                 SET can_view = ?, can_create = ?, can_update = ?, can_delete = ?, can_restore = ?
                 WHERE role = 'warehouse_staff' AND module = ?"
            );
            foreach ($modules as $module => $label) {
                $values = [];
                foreach (array_keys($permissionFields) as $field) {
                    $values[] = isset($_POST['permissions'][$module][$field]) ? 1 : 0;
                }
                $stmt->bind_param('iiiiis', $values[0], $values[1], $values[2], $values[3], $values[4], $module);
                $stmt->execute();
            }
            $stmt->close();
            $conn->commit();
            header('Location: manage_privilege.php?status=permissions_updated');
            exit;
        } catch (Throwable $exception) {
            $conn->rollback();
            error_log('Failed to update warehouse staff permissions: ' . $exception->getMessage());
            http_response_code(500);
            exit('Hak akses gagal disimpan.');
        }
    }

    if ($action === 'assign_role') {
        $targetId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
        $targetRole = $_POST['role'] ?? '';
        if (!$targetId || !in_array($targetRole, ['admin', 'warehouse_staff'], true)) {
            header('Location: manage_privilege.php?status=invalid');
            exit;
        }

        $currentRoleStmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
        $currentRoleStmt->bind_param('i', $targetId);
        $currentRoleStmt->execute();
        $currentRoleStmt->bind_result($existingRole);
        $userExists = $currentRoleStmt->fetch();
        $currentRoleStmt->close();

        if (!$userExists) {
            header('Location: manage_privilege.php?status=not_found');
            exit;
        }

        if ($existingRole === 'admin' && $targetRole !== 'admin') {
            $adminCount = (int) $conn->query("SELECT COUNT(*) AS count FROM users WHERE role = 'admin'")->fetch_assoc()['count'];
            if ($adminCount <= 1) {
                header('Location: manage_privilege.php?status=last_admin');
                exit;
            }
        }

        $updateRole = $conn->prepare("UPDATE users SET role = ? WHERE id = ?");
        $updateRole->bind_param('si', $targetRole, $targetId);
        $updateRole->execute();
        $updateRole->close();

        if ((int) ($_SESSION['user_id'] ?? 0) === $targetId) {
            $_SESSION['role'] = $targetRole;
        }

        header('Location: manage_privilege.php?status=role_updated');
        exit;
    }

    header('Location: manage_privilege.php?status=invalid');
    exit;
}

$permissions = [];
$permissionResult = $conn->query("SELECT module, can_view, can_create, can_update, can_delete, can_restore FROM role_permissions WHERE role = 'warehouse_staff'");
while ($row = $permissionResult->fetch_assoc()) {
    $permissions[$row['module']] = $row;
}

$users = $conn->query("SELECT id, username, nama, email, role FROM users ORDER BY nama, username");
$statusMessages = [
    'permissions_updated' => 'Hak akses Warehouse Staff berhasil disimpan.',
    'role_updated' => 'Role pengguna berhasil diperbarui.',
    'last_admin' => 'Minimal harus ada satu akun Administrator.',
    'not_found' => 'Pengguna tidak ditemukan.',
    'invalid' => 'Permintaan tidak valid.',
];
$status = $_GET['status'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Bantani - Manage Privilege</title>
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
                'trail' => ['Bantani Inventory', 'Preferences', 'Manage Privilege'],
                'title' => 'Manage Privilege',
                'strong' => 'Atur',
                'lede' => 'role pengguna dan akses tiap modul; Administrator selalu penuh.',
            ];
            include __DIR__ . '/../../partials/page_header.php';
            ?>
            <div>
                <a href="create_account.php" class="btn btn-success">
                    <i class="fa-solid fa-user-plus me-1"></i> Buat Akun Baru
                </a>
            </div>
        </div>

        <?php if (isset($statusMessages[$status])): ?>
            <div class="alert <?= $status === 'last_admin' || $status === 'invalid' ? 'alert-warning' : 'alert-success' ?>" role="status">
                <?= htmlspecialchars($statusMessages[$status], ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <section class="card-setting privilege-card">
            <div class="setting-section-heading">
                <span class="setting-icon" aria-hidden="true"><i class="fas fa-users-gear"></i></span>
                <div class="setting-section-copy">
                    <h2>Role Pengguna</h2>
                    <p>Administrator dapat mengelola akun dan kebijakan akses Warehouse Staff.</p>
                </div>
            </div>
            <h2 class="table-heading">Daftar Akun</h2>

            <div class="table-responsive">
                <table class="table privilege-table align-middle">
                    <thead>
                        <tr><th>Pengguna</th><th>Email</th><th>Role</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                    <?php while ($user = $users->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($user['nama'] ?: $user['username'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <small class="d-block text-muted">@<?= htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8') ?></small>
                            </td>
                            <td><?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <form method="post" class="privilege-role-form" id="role-form-<?= (int) $user['id'] ?>">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="action" value="assign_role">
                                    <input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                                    <select name="role" class="form-select" aria-label="Role <?= htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8') ?>">
                                        <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Administrator</option>
                                        <option value="warehouse_staff" <?= $user['role'] === 'warehouse_staff' ? 'selected' : '' ?>>Warehouse Staff</option>
                                    </select>
                                </form>
                            </td>
                            <td><button class="btn btn-success" type="submit" form="role-form-<?= (int) $user['id'] ?>">Simpan Role</button></td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card-setting privilege-card">
            <div class="setting-section-heading">
                <span class="setting-icon" aria-hidden="true"><i class="fas fa-shield-alt"></i></span>
                <div class="setting-section-copy">
                    <h2>Hak Akses Warehouse Staff</h2>
                    <p>Hak akses berlaku untuk semua akun dengan role Warehouse Staff.</p>
                </div>
            </div>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="action" value="save_permissions">
                <h2 class="table-heading">Hak Akses Warehouse Staff</h2>

                <div class="table-responsive">
                    <table class="table privilege-table privilege-permissions align-middle">
                        <thead>
                            <tr><th>Modul</th><?php foreach ($permissionFields as $label): ?><th><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></th><?php endforeach; ?></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($modules as $module => $label): ?>
                            <tr>
                                <th scope="row"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></th>
                                <?php foreach ($permissionFields as $field => $fieldLabel): ?>
                                    <td>
                                        <input class="form-check-input" type="checkbox"
                                            name="permissions[<?= htmlspecialchars($module, ENT_QUOTES, 'UTF-8') ?>][<?= $field ?>]"
                                            value="1" aria-label="<?= htmlspecialchars($fieldLabel . ' ' . $label, ENT_QUOTES, 'UTF-8') ?>"
                                            <?= !empty($permissions[$module][$field]) ? 'checked' : '' ?>>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="setting-actions">
                    <button class="btn btn-success" type="submit">Simpan Hak Akses</button>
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
