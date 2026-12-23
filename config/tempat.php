<?php

/**
 * Pilihan tempat untuk Biaya Operasional dan Biaya Services.
 *
 * Nilainya dijaga di satu tempat supaya form input, pemeriksaan di logika
 * simpan, penyaring tabel, dan templat impor Excel tidak pernah berbeda
 * isi pilihannya.
 *
 * Disimpan sebagai VARCHAR, bukan ENUM, supaya menambah pilihan baru di
 * kemudian hari cukup mengubah berkas ini tanpa perlu ALTER TABLE.
 */

/** Daftar tempat yang boleh dipilih, urut seperti yang tampil di form. */
const APP_TEMPAT_PILIHAN = ['Gudang', 'Kantor'];

/**
 * Mengembalikan nilai tempat yang sah, atau null bila kiriman tidak
 * termasuk pilihan yang ada.
 *
 * Dipakai di logika simpan supaya kiriman yang diubah dari luar formulir
 * tidak bisa menuliskan nilai sembarangan ke kolom ini.
 */
function app_tempat_sah(?string $nilai): ?string
{
    $nilai = trim((string) $nilai);

    foreach (APP_TEMPAT_PILIHAN as $pilihan) {
        // Dicocokkan tanpa membedakan huruf besar-kecil supaya data dari
        // Excel yang ditulis "gudang" atau "KANTOR" tetap diterima, lalu
        // dikembalikan dalam ejaan baku.
        if (strcasecmp($nilai, $pilihan) === 0) {
            return $pilihan;
        }
    }

    return null;
}
