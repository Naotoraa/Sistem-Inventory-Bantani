<?php

/**
 * Pemroses login.
 *
 * Nama cookie pengingat sengaja hanya menyimpan username. Kata sandi tidak
 * pernah ikut disimpan di sisi peramban: pengisian kolom sandi diserahkan ke
 * pengelola kata sandi peramban lewat atribut autocomplete di formulirnya.
 */
const APP_COOKIE_INGAT = 'bantani_ingat';
const APP_COOKIE_INGAT_UMUR = 30 * 24 * 60 * 60;

/**
 * Biaya bcrypt yang berlaku sekarang. PHP 8.4 menaikkan biaya bawaannya dari
 * 10 ke 12, sehingga akun lama tertinggal di hash yang lebih murah dan lebih
 * mudah ditebak secara paksa. Angkanya dipatok di sini supaya hash lama bisa
 * dikenali dan ditingkatkan saat pemiliknya login.
 */
const APP_BIAYA_HASH = ['cost' => 12];

/** Memasang atau menghapus cookie pengingat username. */
function app_simpan_ingat(?string $username): void
{
    $viaHttps = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';

    $opsi = [
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => $viaHttps,
    ];

    if ($username === null || $username === '') {
        setcookie(APP_COOKIE_INGAT, '', ['expires' => time() - 3600] + $opsi);
        unset($_COOKIE[APP_COOKIE_INGAT]);
        return;
    }

    setcookie(APP_COOKIE_INGAT, $username, ['expires' => time() + APP_COOKIE_INGAT_UMUR] + $opsi);
    $_COOKIE[APP_COOKIE_INGAT] = $username;
}

/** Username yang diingat, sudah dibersihkan agar aman dicetak ke formulir. */
function app_username_diingat(): string
{
    $nilai = (string) ($_COOKIE[APP_COOKIE_INGAT] ?? '');
    // Isi cookie datang dari luar, jadi bentuknya dibatasi seperti kolom
    // username di basis data: maksimal 50 karakter dan tanpa karakter aneh.
    if ($nilai === '' || mb_strlen($nilai) > 50 || !preg_match('/^[\w.@-]+$/u', $nilai)) {
        return '';
    }

    return $nilai;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = null;
$loginSuccess = false;
$ingatSaya = app_username_diingat() !== '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (
        !isset($_POST['csrf_token'])
        || !is_string($_POST['csrf_token'])
        || !hash_equals((string) $_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Permintaan tidak sah (CSRF token tidak valid)");
    }

    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $ingatSaya = !empty($_POST['ingat_saya']);

    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $userData = $result->num_rows === 1 ? $result->fetch_assoc() : null;
    $stmt->close();

    // Hash semu dipakai ketika username tidak ada, supaya lama pemeriksaan
    // kira-kira sama dengan ketika username-nya ada. Tanpa itu, selisih waktu
    // jawabannya saja sudah membocorkan username mana yang terdaftar.
    // Biayanya disamakan dengan APP_BIAYA_HASH supaya lamanya setara dengan
    // memeriksa hash yang sungguhan.
    $hash = $userData['password'] ?? '$2y$12$Qn7lFzVrJ0dYyQ0Jh3uQxuJ8Yy0kQqKpQbR1sT2uV3wX4yZ5aB6cG';
    $cocok = password_verify($password, $hash);

    if ($userData !== null && $cocok) {
        // Id sesi diganti supaya id yang sempat beredar sebelum login tidak
        // lagi berlaku; ini menutup celah penitipan sesi.
        session_regenerate_id(true);

        $_SESSION['user_id'] = $userData['id'];
        $_SESSION['username'] = $userData['username'];
        $_SESSION['role'] = $userData['role'] ?? 'admin';
        // Token CSRF ikut diperbarui karena token lama sudah hidup di sesi
        // sebelum pengguna terautentikasi.
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        // Hash lama ditingkatkan diam-diam memakai kata sandi yang baru saja
        // terbukti benar; pengguna tidak perlu melakukan apa pun.
        if (password_needs_rehash($userData['password'], PASSWORD_BCRYPT, APP_BIAYA_HASH)) {
            $hashBaru = password_hash($password, PASSWORD_BCRYPT, APP_BIAYA_HASH);
            $perbarui = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $perbarui->bind_param('si', $hashBaru, $userData['id']);
            $perbarui->execute();
            $perbarui->close();
        }

        app_simpan_ingat($ingatSaya ? $userData['username'] : null);

        $loginSuccess = true;
    } else {
        // Satu pesan untuk kedua kegagalan. Membedakan "username tidak
        // ditemukan" dari "password salah" memberi tahu penebak bahwa
        // username-nya benar, tinggal sandinya yang perlu dicari.
        $error = "Username atau password salah.";
    }

    $conn->close();
}
