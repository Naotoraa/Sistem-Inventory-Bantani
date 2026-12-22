# Arsitektur

Bantani Inventory adalah aplikasi PHP yang dirender di server. Tidak ada
framework, tidak ada langkah build, dan tidak ada paket yang perlu dipasang.
Satu halaman adalah satu berkas PHP.

## Alur satu permintaan

```
index.php
   └── pages/Menu/login.php
          └── config/session_boot.php     menyiapkan sesi yang aman
          └── config/logic/logic_login.php  memeriksa kredensial
                 └── pages/Menu/dashboard.php
                        ├── config/auth.php            memastikan sudah login
                        ├── config/access_control.php  memeriksa hak akses modul
                        ├── config/logic/logic_*.php   mengambil data
                        ├── partials/navbar.php, sidebar.php, page_header.php
                        └── partials/footer.html
```

Tiap halaman modul mengikuti pola yang sama: sertakan `auth.php`, sertakan
berkas logikanya, lalu render.

## Pembagian berkas

| Folder | Isi |
|---|---|
| `pages/` | Halaman yang dibuka pengguna, satu berkas per halaman. |
| `config/` | Koneksi, sesi, autentikasi, hak akses, pembantu impor dan email. |
| `config/logic/` | Kueri dan pemrosesan formulir, satu berkas per modul. |
| `partials/` | Potongan tampilan yang dipakai berulang. |
| `assets/css/`, `assets/js/` | Gaya dan skrip aplikasi. |
| `assets/vendor/` | Pustaka pihak ketiga, disimpan lokal. |
| `database/` | Skrip pemasangan dan migrasi. |

Pemisahan `pages/` dan `config/logic/` tidak sepenuhnya konsisten: sebagian
halaman masih memuat kueri langsung di berkas halamannya.

## Sesi dan autentikasi

[`config/session_boot.php`](../config/session_boot.php) dipanggil sebelum
sesi dimulai dan memasang atribut cookie yang aman (`HttpOnly`, `SameSite`,
dan `Secure` bila diakses lewat HTTPS).

[`config/logic/logic_login.php`](../config/logic/logic_login.php) menangani
login, dengan beberapa hal yang patut diketahui:

- **Biaya bcrypt 12.** PHP 8.4 menaikkan biaya bawaan dari 10 ke 12. Hash lama
  yang masih bercost 10 ditingkatkan otomatis saat pemiliknya berhasil login.
- **`session_regenerate_id(true)`** dipanggil setelah login berhasil, untuk
  mencegah pembajakan sesi melalui id yang sudah diketahui penyerang.
- **Hash boneka.** Username yang tidak terdaftar tetap diverifikasi terhadap
  hash palsu, supaya waktu jawaban server tidak membocorkan akun mana yang
  ada. Selisih waktunya diukur: 190 ms berbanding 190 ms.
- **"Ingat saya"** hanya menyimpan username di cookie `bantani_ingat` selama
  30 hari, semata agar formulirnya terisi otomatis. Cookie ini **bukan** token
  login: tidak ada yang bisa masuk tanpa kata sandi karenanya. Isinya tetap
  divalidasi ketat saat dibaca, karena datang dari luar.

Hak akses per modul ditegakkan
[`config/access_control.php`](../config/access_control.php) berdasarkan tabel
`role_permissions`. Peran `admin` memegang seluruh hak akses.

## Penyaringan dan pencarian

[`config/search.php`](../config/search.php) menyediakan `app_filter_params()`
dan `app_filter_url()`, yang menjaga penyaring aktif tetap melekat saat
pengguna berpindah halaman atau menyunting satu baris. Tanpa itu, daftar akan
melompat kembali ke halaman pertama tiap kali sesuatu disunting.

Di sisi peramban, `appGabungTautanAksi()` di
[`assets/js/Button/button.js`](../assets/js/Button/button.js) dan
`replaceKembali()` di
[`assets/js/Opsional/live_search.js`](../assets/js/Opsional/live_search.js)
mengerjakan hal yang sama untuk tautan yang dibuat secara dinamis.

Toolbar penyaringnya ada di
[`partials/filter_toolbar.php`](../partials/filter_toolbar.php).

## Impor Excel

[`config/excel_import_schema.php`](../config/excel_import_schema.php)
mendefinisikan kolom yang diterima tiap modul.
[`config/excel_xlsx_helper.php`](../config/excel_xlsx_helper.php) membaca dan
menulis `.xlsx` **tanpa pustaka apa pun**, langsung pada XML di dalamnya.

Dua hal yang pernah membuat Excel menolak membuka templat yang dihasilkan,
dan kini sudah ditangani di berkas itu:

- tipe konten pada `.rels` harus tepat;
- gaya bernama `"Normal"` harus dideklarasikan di `styles.xml`.

Antarmukanya ada di
[`partials/excel_import_widget.php`](../partials/excel_import_widget.php) dan
dipakai modul Items maupun Expenses.

## Ekspor

Ekspor PDF dan Excel dikerjakan **di peramban**, bukan di server.

- [`assets/js/Eksport/laporan_template.js`](../assets/js/Eksport/laporan_template.js)
  berisi templat Aurora Letterhead: A4 lanskap, jsPDF, dengan font Sora yang
  ditanam di dalamnya.
- `bantaniAmbilSemuaBaris` mengumpulkan seluruh baris hasil penyaringan dari
  semua halaman, bukan hanya halaman yang sedang tampil.
- [`assets/js/Eksport/periode_laporan.js`](../assets/js/Eksport/periode_laporan.js)
  menyusun keterangan periode di kepala laporan.

## Aset frontend

Seluruh pustaka pihak ketiga ada di `assets/vendor/` dan dimuat dari sana.
Tidak ada CDN.

**Cache-busting dilakukan manual.** Berkas CSS dan JS dimuat dengan akhiran
`?v=N`. Setiap kali isinya diubah, angka itu harus dinaikkan di semua halaman
yang memuatnya, kalau tidak pengguna akan tetap memakai versi lama dari
cache peramban:

```powershell
# contoh: menaikkan style.css dari v=12 ke v=13 di seluruh halaman
(Get-ChildItem -Recurse -Include *.php pages,partials) | ForEach-Object { (Get-Content $_ -Raw) -replace 'style\.css\?v=12','style.css?v=13' | Set-Content $_ -Encoding utf8 }
```

Tema terang dan gelap diatur
[`assets/js/init_theme.js`](../assets/js/init_theme.js) dan
[`assets/js/global_theme.js`](../assets/js/global_theme.js), dengan pilihan
pengguna disimpan di `localStorage`.

## Catatan tentang versi PHP

Aplikasi diuji pada **PHP 8.4**. Dua perilakunya patut diingat saat menyunting
kode di sini:

- Memberikan `null` ke parameter string sebuah fungsi bawaan menghasilkan
  peringatan *Deprecated*. Peringatan itu **tercetak ke keluaran**, yang akan
  menggagalkan `header()` dan merusak unduhan berkas. Inilah yang dulu
  membuat fitur backup rusak.
- `mysqli` melempar eksepsi secara bawaan, karena `config/conn.php` tidak
  memanggil `mysqli_report()`.
