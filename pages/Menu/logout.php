<?php
require_once __DIR__ . '/../../config/session_boot.php';
session_unset();
session_destroy();

// Cookie sesi dihapus dengan atribut yang sama seperti saat diterbitkan.
// Tanpa path, httponly, dan samesite yang cocok, sebagian peramban
// memperlakukannya sebagai cookie lain dan yang lama justru tertinggal.
$parameterCookie = session_get_cookie_params();
setcookie(session_name(), '', [
    'expires' => time() - 3600,
    'path' => $parameterCookie['path'] ?: '/',
    'domain' => $parameterCookie['domain'] ?? '',
    'httponly' => true,
    'samesite' => $parameterCookie['samesite'] ?: 'Lax',
    'secure' => (bool) ($parameterCookie['secure'] ?? false),
]);

// Cookie pengingat sengaja dibiarkan: isinya hanya username, dan gunanya
// memang supaya kolomnya sudah terisi saat pengguna ingin masuk lagi.

header("Location: login.php?logout=1");
exit();
