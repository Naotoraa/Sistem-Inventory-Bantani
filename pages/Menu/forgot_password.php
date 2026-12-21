<?php
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

require_once __DIR__ . '/../../config/session_boot.php';
require_once '../../settings.php';
require_once '../../config/conn.php';
require_once '../../config/mailer.php';
require_once '../../config/password_reset_helper.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

app_ensure_password_resets_table($conn);

$error = null;
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? null;
    if (!is_string($submittedToken) || !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
        die("Permintaan tidak sah (CSRF token tidak valid)");
    }

    $email = trim((string) ($_POST['email'] ?? ''));

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Masukkan alamat email yang valid.';
    } else {
        $stmt = $conn->prepare("SELECT id, username, nama, email FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user) {
            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);
            $expiresAt = date('Y-m-d H:i:s', time() + 3600);
            $userId = (int) $user['id'];

            // Nonaktifkan token reset sebelumnya yang belum dipakai agar hanya token terbaru yang berlaku.
            $invalidateStmt = $conn->prepare("DELETE FROM password_resets WHERE user_id = ? AND used_at IS NULL");
            $invalidateStmt->bind_param('i', $userId);
            $invalidateStmt->execute();
            $invalidateStmt->close();

            $insertStmt = $conn->prepare(
                "INSERT INTO password_resets (user_id, email, token_hash, expires_at) VALUES (?, ?, ?, ?)"
            );
            $insertStmt->bind_param('isss', $userId, $user['email'], $tokenHash, $expiresAt);
            $insertStmt->execute();
            $insertStmt->close();

            $resetUrl = app_build_reset_url($token);
            $displayName = $user['nama'] ?: $user['username'];
            $safeName = htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8');
            $safeUrl = htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8');

            $emailBody = "
                <div style=\"font-family: Arial, sans-serif; color: #202a23; line-height: 1.6; max-width: 560px; margin: 0 auto;\">
                    <h2 style=\"color: #064e3b;\">Reset Kata Sandi - Inventory Bantani</h2>
                    <p>Halo <strong>{$safeName}</strong>,</p>
                    <p>Kami menerima permintaan untuk mereset kata sandi akun Anda. Klik tombol di bawah ini untuk membuat kata sandi baru:</p>
                    <p style=\"margin: 24px 0;\">
                        <a href=\"{$safeUrl}\" style=\"background: #065f46; color: #ffffff; padding: 12px 20px; text-decoration: none; border-radius: 8px; font-weight: bold; display: inline-block;\">
                            Reset Kata Sandi
                        </a>
                    </p>
                    <p>Atau salin tautan berikut ke browser Anda:</p>
                    <p style=\"word-break: break-all; color: #064e3b;\">{$safeUrl}</p>
                    <p style=\"font-size: 13px; color: #647168;\">Tautan ini berlaku selama 1 jam. Jika Anda tidak meminta reset kata sandi, abaikan email ini.</p>
                </div>
            ";

            $mailError = null;
            if (!app_send_mail($user['email'], $displayName, 'Reset Kata Sandi - Inventory Bantani', $emailBody, $mailError)) {
                error_log('Password reset email failed: ' . ($mailError ?? 'unknown error'));
                $error = 'Gagal mengirim email reset kata sandi. Periksa konfigurasi SMTP server.';
            } else {
                $success = 'Jika email terdaftar, tautan reset kata sandi telah dikirim ke email Anda.';
            }
        } else {
            // Tetap tampilkan pesan umum agar tidak membocorkan apakah email terdaftar atau tidak.
            $success = 'Jika email terdaftar, tautan reset kata sandi telah dikirim ke email Anda.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Lupa Kata Sandi - Inventory Bantani</title>
    <link rel="icon" href="../../assets/img/Bantani 1.png" type="image/x-icon">
    <link rel="stylesheet" href="../../assets/css/Menu/login_style.css?v=7">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
</head>

<body>
    <div class="Login_form_container">
        <div class="Login_form">
            <img src="../../assets/img/Bantani 1.png" class="Logo" alt="">
            <h2>Lupa Kata Sandi</h2>
            <h4>Masukkan email akun Anda untuk menerima tautan reset</h4>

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

            <form class="form" method="POST">
                <div class="Input_grup">
                    <i class="fa fa-envelope"></i>
                    <input type="email" name="email" placeholder="Masukkan Email Terdaftar" class="Input_text"
                        autocomplete="email" required>
                </div>

                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                <div class="Button_grup">
                    <button type="submit">Kirim Tautan Reset</button>
                </div>

                <div class="Footer">
                    <p><a href="login.php" style="text-decoration: underline;">Kembali ke halaman Login</a></p>
                </div>
            </form>
        </div>
    </div>
</body>

</html>
