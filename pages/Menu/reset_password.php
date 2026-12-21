<?php
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

require_once __DIR__ . '/../../config/session_boot.php';
require_once '../../settings.php';
require_once '../../config/conn.php';
require_once '../../config/password_reset_helper.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

app_ensure_password_resets_table($conn);

$token = trim((string) ($_POST['token'] ?? $_GET['token'] ?? ''));
$error = null;
$success = null;
$isValidToken = false;
$resetRecord = null;

if ($token !== '' && ctype_xdigit($token)) {
    $tokenHash = hash('sha256', $token);
    $stmt = $conn->prepare(
        "SELECT id, user_id, email FROM password_resets
         WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()
         LIMIT 1"
    );
    $stmt->bind_param('s', $tokenHash);
    $stmt->execute();
    $resetRecord = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($resetRecord) {
        $isValidToken = true;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? null;
    if (!is_string($submittedToken) || !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
        die("Permintaan tidak sah (CSRF token tidak valid)");
    }

    if (!$isValidToken || !$resetRecord) {
        $error = 'Tautan reset kata sandi tidak valid atau sudah kedaluwarsa.';
    } else {
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        if (strlen($newPassword) < 8) {
            $error = 'Kata sandi baru minimal 8 karakter.';
        } elseif (preg_match('/[\r\n\0]/', $newPassword)) {
            $error = 'Kata sandi mengandung karakter yang tidak diizinkan.';
        } elseif ($newPassword !== $confirmPassword) {
            $error = 'Konfirmasi kata sandi tidak cocok.';
        } else {
            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $userId = (int) $resetRecord['user_id'];
            $resetId = (int) $resetRecord['id'];

            $conn->begin_transaction();
            try {
                $updateUser = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $updateUser->bind_param('si', $newHash, $userId);
                $updateUser->execute();
                $updateUser->close();

                $markUsed = $conn->prepare("UPDATE password_resets SET used_at = NOW() WHERE id = ?");
                $markUsed->bind_param('i', $resetId);
                $markUsed->execute();
                $markUsed->close();

                $conn->commit();
                $success = 'Kata sandi berhasil diperbarui. Silakan login dengan kata sandi baru Anda.';
                $isValidToken = false;
            } catch (Throwable $exception) {
                $conn->rollback();
                error_log('Password reset update failed: ' . $exception->getMessage());
                $error = 'Terjadi kesalahan saat menyimpan kata sandi baru.';
            }
        }
    }
} elseif (!$isValidToken) {
    $error = 'Tautan reset kata sandi tidak valid atau sudah kedaluwarsa.';
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Reset Kata Sandi - Inventory Bantani</title>
    <link rel="icon" href="../../assets/img/Bantani 1.png" type="image/x-icon">
    <link rel="stylesheet" href="../../assets/css/Menu/login_style.css?v=7">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
</head>

<body>
    <div class="Login_form_container">
        <div class="Login_form">
            <img src="../../assets/img/Bantani 1.png" class="Logo" alt="">
            <h2>Reset Kata Sandi</h2>
            <h4>Buat kata sandi baru untuk akun Anda</h4>

            <?php if ($error !== null): ?>
            <div class="floating-alert error-alert">
                <i class="fa fa-exclamation-circle"></i> <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
            <?php endif; ?>

            <?php if ($success !== null): ?>
            <div class="floating-alert success-alert">
                <i class="fa fa-check-circle"></i> <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
            </div>
            <?php endif; ?>

            <?php if ($isValidToken): ?>
            <form class="form" method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">

                <div class="Input_grup" style="position: relative;">
                    <i class="fa fa-lock"></i>
                    <input type="password" id="password" name="new_password" placeholder="Kata sandi baru (min. 8 karakter)"
                        class="Input_text" minlength="8" autocomplete="new-password" required>
                    <i class="fa fa-eye-slash toggle-password" onclick="togglePasswordVisibility()"></i>
                </div>

                <div class="Input_grup" style="position: relative;">
                    <i class="fa fa-lock"></i>
                    <input type="password" id="confirm_password" name="confirm_password" placeholder="Konfirmasi kata sandi baru"
                        class="Input_text" minlength="8" autocomplete="new-password" required>
                </div>

                <div class="Button_grup">
                    <button type="submit">Simpan Kata Sandi</button>
                </div>

                <div class="Footer">
                    <p><a href="login.php" style="text-decoration: underline;">Kembali ke halaman Login</a></p>
                </div>
            </form>
            <?php else: ?>
            <div class="Footer" style="margin-top: 20px;">
                <?php if ($success !== null): ?>
                    <p><a href="login.php" style="text-decoration: underline;">Lanjut ke halaman Login</a></p>
                <?php else: ?>
                    <p>
                        <a href="forgot_password.php" style="text-decoration: underline;">Minta tautan reset baru</a>
                        &nbsp;|&nbsp;
                        <a href="login.php" style="text-decoration: underline;">Kembali ke Login</a>
                    </p>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="../../assets/js/Menu/login.js"></script>
</body>

</html>
