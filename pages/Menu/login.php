<?php
// Mencegah halaman login tersimpan di cache setelah sesi berubah.
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

require_once __DIR__ . '/../../config/session_boot.php';
// Menjalankan pemeriksaan login yang sudah digunakan aplikasi.
require_once '../../config/conn.php';
include '../../config/logic/logic_login.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport"
        content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta http-equiv="Cache-Control" content="no-store, no-cache, must-revalidate" />
    <meta http-equiv="Pragma" content="no-cache" />
    <meta http-equiv="Expires" content="0" />

    <title>Login Inventory Bantani</title>

    <link rel="icon" href="../../assets/img/Bantani 1.png" type="image/x-icon">
    <link rel="stylesheet" href="../../assets/css/Menu/login_style.css?v=8">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
</head>

<body>
    <!-- Formulir ini tetap mengirim kredensial ke pemroses login yang ada. -->
    <div class="Login_form_container">
        <!-- Panel branding; logo asli dipertahankan. -->
        <aside class="Login_brand">
            <img src="../../assets/img/Bantani 1.png" class="Logo" alt="Logo Bantani Inventory">
            <span class="Brand_name">BANTANI</span>
            <span class="Brand_sub">INVENTORY</span>
            <span class="Brand_dash" aria-hidden="true"></span>
        </aside>

        <div class="Login_form">
            <h2>Log In</h2>
            <h4>Harap login untuk melanjutkan</h4>

            <!-- Menampilkan hasil login tanpa mengubah proses autentikasi backend. -->
            <?php if (isset($error)): ?>
            <div class="floating-alert error-alert">
                <i class="fa fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>

            <?php if (isset($_GET['logout']) && $_SERVER['REQUEST_METHOD'] !== 'POST'): ?>
            <div class="floating-alert success-alert">
                <i class="fa fa-sign-out-alt"></i> Anda berhasil logout.
            </div>
            <?php endif; ?>

            <?php if (isset($loginSuccess) && $loginSuccess): ?>
            <div class="floating-alert success-alert" id="loginSuccessAlert">
                <i class="fa fa-check-circle"></i> Login berhasil, mengalihkan...
            </div>
            <script>
            // Mengalihkan pengguna ke dashboard setelah login berhasil.
            setTimeout(function() {
                window.location.href = "dashboard.php";
            }, 2000);
            </script>
            <?php endif; ?>

            <!-- Nama field dan metode POST dipertahankan untuk kompatibilitas backend. -->
            <form class="form" method="POST">
                <?php $usernameDiingat = app_username_diingat(); ?>
                <div class="Input_grup">
                    <i class="fa fa-user"></i>
                    <!-- autocomplete diisi sesuai perannya supaya pengelola kata
                         sandi peramban mau melengkapi kolomnya. Kata sandi tidak
                         pernah disimpan aplikasi ini. -->
                    <input type="text" name="username" placeholder="Masukan Username" class="Input_text"
                        autocomplete="username" required
                        value="<?= htmlspecialchars($usernameDiingat, ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div class="Input_grup" style="position: relative;">
                    <i class="fa fa-lock"></i>
                    <input type="password" id="password" name="password" placeholder="Masukan password"
                        class="Input_text" autocomplete="current-password" required
                        <?= $usernameDiingat !== '' ? 'autofocus' : '' ?>>
                    <i class="fa fa-eye-slash toggle-password" onclick="togglePasswordVisibility()"></i>
                </div>

                <div class="login-options-row">
                    <label class="remember-me">
                        <input type="checkbox" name="ingat_saya" value="1" <?= $ingatSaya ? 'checked' : '' ?>>
                        <span>Ingat saya</span>
                    </label>
                    <a href="forgot_password.php">Lupa kata sandi?</a>
                </div>

                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

                <div class="Button_grup" id="Login_button">
                    <button type="submit">Sign In</button>
                </div>

                <div class="Footer">
                    <p>Belum punya Akun? <a href="https://wa.me/+628995294242" target="_blank"
                           >Hubungi Atmin</a></p>
                </div>
            </form>
        </div>
    </div>

    <?php if (isset($_GET['expired'])): ?>
    <!-- Memberi tahu pengguna ketika sesi sebelumnya telah berakhir. -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
    Swal.fire({
        icon: 'warning',
        title: 'Sesi Berakhir',
        text: 'Sesi anda telah berakhir. Silakan login ulang.',
        confirmButtonColor: '#3085d6',
        confirmButtonText: 'OK'
    }).then(() => {

        if (window.history.replaceState) {
            const url = new URL(window.location);
            url.searchParams.delete('expired');
            window.history.replaceState({}, '', url);
        }
    });
    </script>
    <?php endif; ?>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../../assets/js/Menu/login.js"></script>
</body>

</html>