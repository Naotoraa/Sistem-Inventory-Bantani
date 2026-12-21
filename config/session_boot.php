<?php

/**
 * Pemuat sesi bersama.
 *
 * Sebelumnya tiap halaman memanggil session_start() langsung dengan setelan
 * bawaan PHP di server ini: session.cookie_httponly kosong, cookie_samesite
 * kosong, dan use_strict_mode mati. Akibatnya cookie sesi bisa dibaca
 * JavaScript, ikut terkirim pada permintaan lintas situs, dan PHP mau menerima
 * id sesi karangan dari luar. Ketiganya ditutup di sini, lalu seluruh halaman
 * diarahkan memakai berkas ini supaya setelannya seragam.
 *
 * Harus di-require sebelum keluaran apa pun, persis seperti session_start().
 */

if (session_status() === PHP_SESSION_NONE) {
    // PHP hanya menerima id sesi yang memang pernah ia terbitkan, sehingga
    // penyerang tidak bisa menitipkan id buatannya lebih dulu.
    @ini_set('session.use_strict_mode', '1');

    $viaHttps = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        // Lax menahan pengiriman cookie dari situs lain, tetapi tetap
        // meloloskan navigasi biasa sehingga tautan ke aplikasi tidak rusak.
        'samesite' => 'Lax',
        // Secure hanya ketika benar-benar lewat HTTPS; memaksanya di server
        // lokal yang masih HTTP justru membuat sesi tidak pernah tersimpan.
        'secure' => $viaHttps,
    ]);

    session_start();
}
