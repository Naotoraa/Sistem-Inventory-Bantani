<?php
/**
 * Contoh konfigurasi pengiriman email (SMTP) untuk fitur lupa kata sandi.
 *
 * Salin berkas ini menjadi config/mail_config.php lalu isi nilainya:
 *
 *   cp config/mail_config.example.php config/mail_config.php
 *
 * config/mail_config.php sengaja diabaikan Git supaya kata sandi SMTP tidak
 * pernah ikut ter-commit. Di server, nilai-nilai di bawah sebaiknya diisi
 * lewat variabel lingkungan saja dan nilai cadangannya dibiarkan kosong.
 *
 * Untuk Gmail, 'password' diisi App Password 16 karakter, bukan kata sandi
 * akun. App Password dibuat di https://myaccount.google.com/apppasswords dan
 * hanya tersedia bila verifikasi dua langkah sudah aktif.
 */
return [
    'host'       => getenv('SMTP_HOST') ?: 'smtp.gmail.com',
    'port'       => (int) (getenv('SMTP_PORT') ?: 587),
    'encryption' => strtolower((string) (getenv('SMTP_ENCRYPTION') ?: 'tls')), // 'tls', 'ssl', atau 'none'
    'username'   => getenv('SMTP_USER') ?: '',
    'password'   => getenv('SMTP_PASS') ?: '',
    'from_email' => getenv('SMTP_FROM_EMAIL') ?: '',
    'from_name'  => getenv('SMTP_FROM_NAME') ?: 'Bantani Inventory',
];
