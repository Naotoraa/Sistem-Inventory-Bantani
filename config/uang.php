<?php

/**
 * Pembantu nilai uang untuk modul Expenses.
 *
 * Semua nilai uang disimpan sebagai DECIMAL(15,2) di basis data dan
 * diperlakukan sebagai string di PHP, tidak pernah sebagai float. Float
 * biner tidak bisa menyimpan 0,1 secara tepat, sehingga 20.000,10
 * dikalikan 3 bisa menghasilkan 60.000,299999999 dan dibulatkan salah.
 * Perhitungannya karena itu dilakukan dalam satuan sen memakai bilangan
 * bulat, lalu dikembalikan ke bentuk desimal di akhir.
 *
 * Bilangan bulat 64-bit PHP menampung sampai sekitar 92 triliun rupiah
 * dalam satuan sen, jauh di atas kebutuhan aplikasi ini.
 */

/** Jumlah angka di belakang koma yang dipakai seluruh modul Expenses. */
const APP_UANG_DESIMAL = 2;

/**
 * Mengubah masukan pengguna menjadi string desimal yang siap disimpan.
 *
 * Menerima bentuk yang biasa diketik di Indonesia maupun yang datang dari
 * Excel:
 *
 *   "1.500.000,50"  -> "1500000.50"   titik ribuan, koma desimal
 *   "Rp 1.500.000"  -> "1500000.00"   awalan mata uang dan spasi diabaikan
 *   "1500000.50"    -> "1500000.50"   titik desimal gaya Inggris
 *   "1500000"       -> "1500000.00"
 *   "20,5"          -> "20.50"
 *
 * Mengembalikan null bila masukannya bukan angka yang sah, supaya
 * pemanggilnya bisa menolak baris itu alih-alih diam-diam menyimpan nol.
 *
 * @return string|null String desimal dengan dua angka di belakang koma.
 */
function app_uang_parse(?string $mentah): ?string
{
    if ($mentah === null) {
        return null;
    }

    $teks = trim($mentah);
    if ($teks === '') {
        return null;
    }

    // Buang awalan mata uang, spasi, dan spasi tak-putus dari Excel.
    $teks = preg_replace('/(?i)\brp\b\.?/u', '', $teks);
    $teks = str_replace(["\xC2\xA0", ' ', "\t"], '', $teks);
    if ($teks === '') {
        return null;
    }

    $negatif = false;
    if (str_starts_with($teks, '-')) {
        $negatif = true;
        $teks = substr($teks, 1);
    } elseif (str_starts_with($teks, '+')) {
        $teks = substr($teks, 1);
    }

    // Menentukan mana pemisah desimal. Kalau keduanya muncul, yang paling
    // kanan yang desimal: "1.500,50" dan "1,500.50" sama-sama terbaca benar.
    $posKoma = strrpos($teks, ',');
    $posTitik = strrpos($teks, '.');

    if ($posKoma !== false && $posTitik !== false) {
        $pemisah = $posKoma > $posTitik ? ',' : '.';
    } elseif ($posKoma !== false) {
        // Koma tunggal. "1,500" lebih mungkin ribuan gaya Inggris daripada
        // 1,5 rupiah, tapi di aplikasi ini angkanya diketik orang Indonesia,
        // jadi koma selalu dianggap desimal. Yang mengetik ribuan memakai
        // titik, sesuai contoh di tiap kolom isian.
        $pemisah = ',';
    } elseif ($posTitik !== false) {
        // Titik tunggal: ribuan bila di belakangnya tepat tiga angka,
        // selain itu desimal. "20.000" ribuan, "20.5" desimal.
        $sesudah = strlen($teks) - $posTitik - 1;
        $pemisah = $sesudah === 3 ? '' : '.';
    } else {
        $pemisah = '';
    }

    if ($pemisah === '') {
        $bulat = preg_replace('/\D/', '', $teks);
        $pecahan = '';
    } else {
        $bagian = explode($pemisah, $teks);
        $pecahan = preg_replace('/\D/', '', (string) array_pop($bagian));
        $bulat = preg_replace('/\D/', '', implode('', $bagian));
    }

    if ($bulat === '' && $pecahan === '') {
        return null;
    }
    if ($bulat === '') {
        $bulat = '0';
    }

    // Pembulatan ke dua angka di belakang koma, tetap sebagai teks supaya
    // tidak pernah melewati float.
    $pecahan = substr($pecahan . '000', 0, APP_UANG_DESIMAL + 1);
    $sen = (int) substr($pecahan, 0, APP_UANG_DESIMAL);
    if ((int) $pecahan[APP_UANG_DESIMAL] >= 5) {
        $sen++;
    }
    if ($sen >= 100) {
        $sen -= 100;
        $bulat = (string) ((int) $bulat + 1);
    }

    $hasil = ltrim($bulat, '0');
    if ($hasil === '') {
        $hasil = '0';
    }
    $hasil .= '.' . str_pad((string) $sen, APP_UANG_DESIMAL, '0', STR_PAD_LEFT);

    if ($negatif && $hasil !== '0.00') {
        $hasil = '-' . $hasil;
    }

    return $hasil;
}

/**
 * Mengubah string desimal menjadi bilangan bulat satuan sen.
 *
 * Inilah bentuk yang dipakai untuk berhitung, karena penjumlahan dan
 * perkalian bilangan bulat selalu tepat.
 */
function app_uang_ke_sen(?string $desimal): int
{
    $nilai = app_uang_parse($desimal ?? '');
    if ($nilai === null) {
        return 0;
    }

    $negatif = str_starts_with($nilai, '-');
    if ($negatif) {
        $nilai = substr($nilai, 1);
    }

    [$bulat, $pecahan] = explode('.', $nilai);
    $sen = (int) $bulat * 100 + (int) $pecahan;

    return $negatif ? -$sen : $sen;
}

/** Mengembalikan satuan sen ke string desimal siap simpan. */
function app_uang_dari_sen(int $sen): string
{
    $negatif = $sen < 0;
    $sen = abs($sen);

    return ($negatif ? '-' : '')
        . intdiv($sen, 100)
        . '.'
        . str_pad((string) ($sen % 100), APP_UANG_DESIMAL, '0', STR_PAD_LEFT);
}

/**
 * Mengalikan nilai uang dengan kuantitas bilangan bulat, tanpa kehilangan
 * ketelitian. Dipakai menghitung Jumlah Total pada Biaya Operasional.
 */
function app_uang_kali(?string $harga, int $qty): string
{
    return app_uang_dari_sen(app_uang_ke_sen($harga) * $qty);
}

/**
 * Menjumlahkan beberapa nilai uang secara tepat. Dipakai menghitung Total
 * Cicilan dari pokok dan bunganya.
 */
function app_uang_jumlah(?string ...$nilai): string
{
    $sen = 0;
    foreach ($nilai as $n) {
        $sen += app_uang_ke_sen($n);
    }

    return app_uang_dari_sen($sen);
}

/**
 * Menampilkan nilai uang dalam format Indonesia: titik ribuan, koma
 * desimal, dua angka di belakang koma.
 *
 *   "1500000.50" -> "1.500.000,50"
 */
function app_uang_tampil($nilai): string
{
    $sen = app_uang_ke_sen(is_string($nilai) ? $nilai : (string) $nilai);
    $negatif = $sen < 0;
    $sen = abs($sen);

    $teks = number_format(intdiv($sen, 100), 0, ',', '.');

    // Desimal hanya ditampilkan kalau memang ada isinya. Nilai bulat seperti
    // 55.000 ditulis apa adanya, bukan 55.000,00, supaya tabel tidak ramai.
    // Hasilnya tetap bisa dibaca ulang oleh app_uang_parse: titik yang diikuti
    // tepat tiga angka selalu dibaca sebagai pemisah ribuan.
    $pecahan = $sen % 100;
    if ($pecahan !== 0) {
        $teks .= ',' . str_pad((string) $pecahan, APP_UANG_DESIMAL, '0', STR_PAD_LEFT);
    }

    return ($negatif ? '-' : '') . $teks;
}
