<?php

/**
 * Alamat dasar aplikasi, dipakai untuk menyusun tautan absolut seperti menu
 * profil di navbar dan tautan reset kata sandi di email.
 *
 * Nilainya dihitung sendiri dari permintaan yang sedang berjalan, supaya
 * berkas ini tidak perlu disunting tiap kali aplikasinya dipasang di tempat
 * lain. Di localhost hasilnya http://localhost/Gudang, di subdomain hasilnya
 * https://inventory.bantani.net.id, tanpa mengubah apa pun.
 *
 * Kalau perhitungannya tidak cocok dengan tata letak server Anda, timpa saja
 * lewat variabel lingkungan APP_BASE_URL.
 */
$link = getenv('APP_BASE_URL') ?: '';

if ($link === '' && isset($_SERVER['HTTP_HOST'])) {
    // Di belakang proxy atau load balancer, HTTPS sering tidak terisi dan
    // yang menandai sambungan aman justru header X-Forwarded-Proto.
    $aman = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https'
        || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;

    // Host datang dari permintaan, jadi bentuknya dibatasi: hanya nama host
    // dan nomor port yang wajar, supaya tidak bisa disisipi apa pun.
    $host = (string) $_SERVER['HTTP_HOST'];
    if (!preg_match('/^[A-Za-z0-9.-]+(:\d{1,5})?$/', $host)) {
        $host = 'localhost';
    }

    // Subfolder tempat aplikasi dipasang, dihitung dari letak berkas ini
    // terhadap document root. Kosong kalau aplikasinya ada di akar domain.
    $akarBerkas = str_replace('\\', '/', __DIR__);
    $akarDokumen = str_replace('\\', '/', rtrim((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), '/'));
    $subfolder = ($akarDokumen !== '' && str_starts_with($akarBerkas, $akarDokumen))
        ? substr($akarBerkas, strlen($akarDokumen))
        : '';

    $link = ($aman ? 'https' : 'http') . '://' . $host . rtrim($subfolder, '/');
}

// Cadangan terakhir, misalnya saat berkas ini dimuat dari baris perintah.
if ($link === '') {
    $link = 'http://localhost/Gudang';
}

define("BASE_URL", $link);


/**
 * Menyusun tanggal jadi bentuk ringkas berbahasa Indonesia, misalnya
 * "19 Des 2026" atau "19 Des 2026, 18:10" kalau jamnya bermakna.
 *
 * date() milik PHP selalu memberi nama bulan Inggris dan strftime() sudah
 * usang sejak PHP 8.1, jadi pemetaannya ditulis di sini. Nilai yang tidak
 * terbaca dikembalikan apa adanya, bukan diganti tanggal hari ini.
 */
function app_tanggal_ringkas($value, $denganJam = false)
{
    $teks = trim((string) $value);
    if ($teks === '') {
        return '';
    }

    $waktu = strtotime($teks);
    if ($waktu === false) {
        return $teks;
    }

    $bulan = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    $hasil = date('j', $waktu) . ' ' . $bulan[(int) date('n', $waktu)] . ' ' . date('Y', $waktu);

    return $denganJam ? $hasil . ', ' . date('H:i', $waktu) : $hasil;
}
