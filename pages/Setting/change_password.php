<?php
// Memastikan halaman perubahan kata sandi hanya digunakan oleh pengguna yang masuk.
require_once __DIR__ . '/../../config/session_boot.php';
require '../../config/conn.php';
require_once '../../config/access_control.php';
app_require_permission($conn, 'settings', 'update');

$user_id = $_SESSION['user_id'] ?? $_SESSION['id'] ?? null;

// Mengembalikan pengguna tanpa sesi ke halaman login.
if (!$user_id) {
    header("Location: ../Menu/login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../Menu/setting.php");
    exit;
}

if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
    http_response_code(400);
    exit('Token keamanan tidak valid.');
}

// Menampilkan pemberitahuan hasil dan mengarahkan pengguna setelah memilih tombol.
function alert($type, $title, $text, $redirect = null)
{
    echo "
    <!DOCTYPE html>
    <html lang='id'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0, viewport-fit=cover'>
        <title>Change Password</title>
        <script src='../../assets/vendor/sweetalert2/sweetalert2.all.min.js'></script>
        <script src='../../assets/js/Opsional/sound.js?v=2'></script>
    </head>
    <body>
    <script>
        if ('$type' === 'success' && window.playAppSound) {
            window.playAppSound('save');
        }

        Swal.fire({
            icon: '$type',
            title: '$title',
            text: '$text',
            confirmButtonColor: '#065f46' // Menggunakan hijau Bantani agar tetap selaras.
        }).then(() => {
            " . ($redirect ? "window.location='$redirect';" : "window.history.back();") . "
        });
    </script>
    </body>
    </html>
    ";
    exit;
}

// Memproses formulir POST dengan tetap memakai pemeriksaan dan penyimpanan kata sandi lama.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $oldPassword = $_POST['oldPassword'] ?? '';
    $newPassword = $_POST['newPassword'] ?? '';
    $confirmPassword = $_POST['confirmPassword'] ?? '';
    $submittedToken = $_POST['csrf_token'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';

    if (
        !is_string($oldPassword) ||
        !is_string($newPassword) ||
        !is_string($confirmPassword)
    ) {
        alert("error", "Permintaan tidak valid", "Data password tidak valid.");
    }

    // Memastikan ketiga kolom terisi dan kata sandi baru cocok dengan konfirmasi.
    if ($oldPassword === '' || $newPassword === '' || $confirmPassword === '') {
        alert("warning", "Oops", "Semua field wajib diisi");
    }

    if (!$sessionToken || !is_string($submittedToken) || !hash_equals($sessionToken, $submittedToken)) {
        alert("error", "Permintaan tidak valid", "Silakan muat ulang halaman dan coba kembali.");
    }

    if ($newPassword !== $confirmPassword) {
        alert("error", "Gagal", "Konfirmasi password tidak sama");
    }

    // Membandingkan kata sandi saat ini sebelum memperbarui data pengguna.
    try {
        $stmt = $conn->prepare("SELECT password FROM users WHERE id=? LIMIT 1");
    } catch (mysqli_sql_exception $exception) {
        error_log("Failed to prepare password lookup: " . $exception->getMessage());
        alert("error", "Error", "Tidak dapat memeriksa akun saat ini.");
    }

    if (!$stmt) {
        error_log("Failed to prepare password lookup: " . $conn->error);
        alert("error", "Error", "Tidak dapat memeriksa akun saat ini.");
    }
    try {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $stmt->store_result();
    } catch (mysqli_sql_exception $exception) {
        $stmt->close();
        error_log("Failed to read current password: " . $exception->getMessage());
        alert("error", "Error", "Tidak dapat memeriksa password saat ini.");
    }

    // Menghentikan proses jika akun yang diminta tidak ditemukan.
    if ($stmt->num_rows !== 1) {
        $stmt->close();
        alert("error", "Error", "User tidak ditemukan");
    }

    $stmt->bind_result($hashedPassword);
    $stmt->fetch();
    $stmt->close();

    // Memastikan kata sandi lama cocok dengan hash yang tersimpan.
    if (!password_verify($oldPassword, $hashedPassword)) {
        alert("error", "Gagal", "Password lama salah");
    }

    // Mencegah pengguna memakai kembali kata sandi yang sedang digunakan.
    if (password_verify($newPassword, $hashedPassword)) {
        alert("warning", "Oops", "Password baru tidak boleh sama dengan password lama");
    }

    // Menyimpan kata sandi baru dalam bentuk hash dan mengakhiri sesi lama.
    $newHashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
    try {
        $stmt = $conn->prepare("UPDATE users SET password=? WHERE id=?");
    } catch (mysqli_sql_exception $exception) {
        error_log("Failed to prepare password update: " . $exception->getMessage());
        alert("error", "Error", "Tidak dapat memperbarui password.");
    }

    if (!$stmt) {
        error_log("Failed to prepare password update: " . $conn->error);
        alert("error", "Error", "Tidak dapat memperbarui password.");
    }

    // Mengakhiri sesi setelah pembaruan berhasil; selain itu tampilkan kegagalan.
    try {
        $stmt->bind_param("si", $newHashedPassword, $user_id);
        $updated = $stmt->execute() && $stmt->affected_rows > 0;
    } catch (mysqli_sql_exception $exception) {
        $stmt->close();
        error_log("Failed to update password: " . $exception->getMessage());
        alert("error", "Error", "Gagal memperbarui password.");
    }

    if ($updated) {
        $stmt->close();

        session_unset();
        session_destroy();

        alert(
            "success",
            "Berhasil!",
            "Password berhasil diubah. Silakan login kembali.",
            "../Menu/login.php"
        );
    } else {
        $stmt->close();
        alert("error", "Error", "Gagal update password");
    }
}
