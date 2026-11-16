<?php
// Membatasi pembuatan akun awal ke terminal agar kata sandi tidak dikirim lewat web.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Skrip ini hanya dapat dijalankan melalui PHP CLI.\n");
}

// Memastikan kata sandi tidak diketik langsung ke terminal yang menampilkan masukan.
if (function_exists('stream_isatty') && stream_isatty(STDIN)) {
    fwrite(STDERR, "Gunakan prompt kata sandi tersamarkan dan teruskan masukan ke skrip ini.\n");
    exit(1);
}

require __DIR__ . '/../config/conn.php';

// Akun awal hanya boleh dibuat ketika tabel pengguna masih kosong.
$result = $conn->query('SELECT COUNT(*) AS total FROM users');
$row = $result->fetch_assoc();
if ((int) $row['total'] !== 0) {
    fwrite(STDERR, "Akun pengguna sudah ada. Gunakan fitur pengaturan kata sandi.\n");
    exit(1);
}

fwrite(STDOUT, "Membaca username dan kata sandi dari dua baris masukan standar.\n");
$username = trim((string) fgets(STDIN));
$password = trim(rtrim((string) fgets(STDIN), "\r\n"));
$passwordLength = preg_match_all('/./us', $password);

if (
    $username === ''
    || $passwordLength === false
    || $passwordLength < 12
    || preg_match('/[\r\n\0]/', $password)
) {
    fwrite(STDERR, "Username wajib diisi dan kata sandi minimal 12 karakter.\n");
    exit(1);
}

// Menyimpan hash yang sesuai dengan password_verify, bukan kata sandi asli.
$passwordHash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $conn->prepare(
    "INSERT INTO users (username, password, nama) VALUES (?, ?, ?)"
);
$name = $username;
$stmt->bind_param('sss', $username, $passwordHash, $name);
$stmt->execute();
$stmt->close();
$conn->close();

unset($password, $passwordHash);
fwrite(STDOUT, "Akun awal berhasil dibuat. Masuk lalu lengkapi profil dan ganti kata sandi jika diperlukan.\n");
