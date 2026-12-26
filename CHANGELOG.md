# Catatan Perubahan

Semua perubahan penting pada Bantani Inventory dicatat di berkas ini.

Formatnya mengikuti [Keep a Changelog](https://keepachangelog.com/id/1.1.0/).
Repositori ini belum memakai tag rilis, jadi tiap bagian ditandai dengan
tanggal dan commit terakhir yang tercakup di dalamnya.

Jenis perubahan yang dipakai: **Ditambahkan** untuk fitur baru,
**Diubah** untuk perubahan pada yang sudah ada, **Dihapus** untuk yang
ditiadakan, **Diperbaiki** untuk perbaikan bug, dan **Keamanan** untuk hal
yang berkaitan dengan pengamanan.

---

## [Belum dirilis]

### Ditambahkan

- Nilai uang di modul Expenses kini menerima angka di belakang koma. Kolom
  `harga` dan `jumlah` pada Biaya Operasional, ketiga kolom pada Cicilan, dan
  `biaya` pada Utilitas dinaikkan dari bilangan bulat ke `DECIMAL(15,2)`,
  menyusul `biaya_service` yang memang sudah desimal sejak awal.
- Biaya Operasional dan Biaya Services mendapat kolom **Tempat**, berisi
  Gudang atau Kantor, yang muncul di form input, tabel, laporan PDF, dan
  templat impor Excel.
- `config/uang.php` dan `assets/js/uang.js` sebagai satu-satunya tempat aturan
  nilai uang, dan `config/tempat.php` untuk daftar pilihan tempat.
- `database/desimal_dan_tempat.sql` untuk menaikkan basis data yang sudah
  berjalan. Isinya juga sudah tercakup di `migrasi_lengkap.sql`.

### Diubah

- Nilai uang yang bulat kini ditampilkan tanpa angka di belakang koma:
  `55.000`, bukan `55.000,00`. Desimal hanya muncul kalau memang ada isinya,
  seperti `20.000,50`. Berlaku di tabel, isian form, dashboard, dan laporan
  PDF sekaligus, karena ketiganya memakai `app_uang_tampil()` di PHP dan
  `senKeTampil()` di JavaScript. Nilai yang tersimpan tidak berubah: yang
  berubah hanya cara menuliskannya.
- Perhitungan uang tidak lagi memakai bilangan pecahan. Semua penjumlahan dan
  perkalian dilakukan dalam satuan sen memakai bilangan bulat, karena pecahan
  biner tidak bisa menyimpan 0,1 secara tepat: `0.1 * 3` menghasilkan
  `0.30000000000000004`.
- Jumlah Total pada Biaya Operasional dan Total pada Cicilan sekarang selalu
  dihitung ulang di server, tidak lagi diambil dari kiriman formulir maupun
  dari berkas impor. Isian keduanya `readonly` dan diisi JavaScript, jadi
  nilainya bisa tertinggal atau diubah dari luar halaman.
- Nilai uang diikat ke kueri sebagai string, bukan `double`, supaya angka
  terakhirnya tidak bergeser.
- Nilai uang ditampilkan dengan dua angka di belakang koma di seluruh modul
  Expenses dan di Aktivitas Terkini pada dashboard.

### Dihapus

- Tiga salinan `formatRupiah` yang saling berbeda di
  `generate_SKUoperasional.js`, `generate_IDservice.js` dan skrip sebaris
  `cicilan.php`. Ketiganya membuang koma, sehingga desimal tidak pernah bisa
  terketik.

### Diperbaiki

- Ikon pada form Biaya Services tidak lagi melenceng dari kotaknya. Ikon di
  medan Tempat, Keterangan dan Biaya Service masih memakai pola lama, yaitu
  ikon diposisikan absolut pada jarak tetap 75px dari atas kartu. Jarak
  sebenarnya ke tengah kotak isian sekitar 58px, jadi ikonnya jatuh di bawah
  kotak. Ketiganya kini memakai pembungkus flex yang sama dengan medan lain,
  sehingga posisinya mengikuti tinggi kotak, bukan angka tetap.

- Medan Tempat pada form Biaya Operasional kini punya ikon penanda lokasi,
  menyamai form Biaya Services. Sebelumnya medan itu sama sekali tidak
  punya ikon karena menyalin pola medan Satuan.

- Dua tombol di kolom Aksi tidak lagi bertumpuk ke bawah. Setelah kolom
  Tempat ditambahkan, tabel jadi lebih lebar dan sel Aksi menyempit sampai
  48px, padahal kedua tombolnya butuh sekitar 100px, sehingga tombol kedua
  terdorong ke baris berikutnya. Sel yang berisi tombol Aksi kini
  `white-space: nowrap`, jadi lebar minimumnya ikut memperhitungkan
  keduanya. Berlaku untuk semua tabel, termasuk Barang Masuk, Barang
  Keluar, Barang Migrasi dan Barang Error.

- Total pada laporan PDF Expenses salah seratus kali lipat untuk nilai
  berdesimal. Angkanya dibaca dengan `parseInt` setelah membuang semua
  non-angka, sehingga "20.000,50" terbaca sebagai 2000050.
- `database/inventory_setup.sql` kini membuat kolom uang sebagai
  `DECIMAL(15,2)` dan menyertakan kolom `tempat`, supaya pemasangan baru sama
  dengan basis data yang sudah dimigrasi.

### Diperbaiki

- Halaman Barang Keluar tidak lagi mati di hosting. Kuerinya memakai
  `ANY_VALUE()`, yang tidak dikenal MariaDB di bawah 10.5, dan kini diganti
  `MIN()` yang hasilnya sama.
- Berkas gaya dan skrip di navbar tidak lagi gagal dimuat di luar localhost.
  Sepuluh jalurnya dipatok mati ke `/Gudang/`, yaitu subfolder tempat aplikasi
  dipasang di komputer pengembang, sehingga semuanya 404 ketika dipasang di akar
  subdomain. Sekarang memakai jalur relatif, yang benar di mana pun.
- Skrip duplikat `bantani_toast.js` di `partials/footer.html` dihapus. Navbar
  sudah memuatnya, dan karena berkas `.html` tidak bisa memakai PHP, jalurnya
  yang salah tidak mungkin diperbaiki di tempat.

### Ditambahkan

- `database/isi_created_at_lama.sql` untuk mengisi `created_at` baris
  pengeluaran lama dari tanggal transaksinya, dan menyeragamkan definisi
  kolomnya menjadi `NOT NULL DEFAULT CURRENT_TIMESTAMP`. Lihat
  `docs/migrasi.md`.


Perubahan yang sudah ada di direktori kerja tetapi belum di-commit.

### Diubah

- **Seluruh pustaka pihak ketiga kini disimpan lokal.** Bootstrap 5.3.3,
  Font Awesome 6, SweetAlert2, jsPDF beserta AutoTable, Tom Select,
  Highcharts, html5-qrcode, qrcode dan JsBarcode dipindahkan dari CDN ke
  `assets/vendor/`. Aplikasi tidak lagi memerlukan koneksi internet untuk
  tampil utuh, dan tampilannya tidak ikut rusak kalau CDN sedang bermasalah.
  Sebanyak 21 halaman disapu; sisa tautan CDN: nol.
- **Aktivitas Terkini di dashboard dibatasi 100 baris.** Sebelumnya seluruh
  riwayat diambil dan diurutkan di PHP. Sekarang kedelapan kueri digabung
  dengan `UNION ALL` dan dibatasi di sisi database. Ukuran HTML dashboard
  turun dari 663 KB menjadi 132 KB, jumlah elemen DOM dari 7.300 menjadi
  1.573, dan `domComplete` dari 495 ms menjadi 165 ms. Isi tabelnya tetap
  sama persis dengan hasil pengurutan yang lama.
- **Foto diperkecil tanpa mengganti nama berkas.** 42 foto unggahan
  diperkecil ke sisi terpanjang 600 px (300 px untuk foto profil), dari
  5,46 MB menjadi 1,89 MB. Logo `Bantani 1.png` 1000x1000 menjadi 256x256,
  dan `user.png` menjadi 160x142 dengan rasio dipertahankan.
- Ukuran repositori turun dari 667 MB / 8.194 berkas menjadi sekitar
  6,3 MB / 236 berkas.

### Ditambahkan

- **`database/migrasi_lengkap.sql`**, satu skrip migrasi yang menyatukan
  seluruh perubahan skema yang pernah dibuat. Sifatnya aditif dan aman
  dijalankan berulang kali, serta tidak memuat satu pun perintah `DROP`
  terhadap tabel atau data.
- **`database/inventory_setup.sql` dilengkapi.** Skrip pemasangan baru
  sebelumnya kehilangan kolom `created_by` pada delapan tabel,
  `created_at` pada empat tabel pengeluaran, `nama_barang` dan `satuan`
  pada empat tabel mutasi, serta `users.created_at`. Pemasangan baru dari
  skrip lama akan gagal dengan galat *Unknown column*.
- **`config/mail_config.example.php`** sebagai contoh konfigurasi SMTP.
- Dokumentasi teknis di `docs/`, dan berkas catatan perubahan ini.

### Dihapus

- **Fitur Restore database.** Memulihkan basis data dari berkas `.sql`
  lewat peramban terlalu berisiko: DDL di MySQL melakukan commit otomatis,
  jadi pemulihan yang gagal di tengah jalan tidak bisa dibatalkan. Backup
  tetap ada. Pemulihan sebaiknya dikerjakan lewat phpMyAdmin atau klien
  MySQL, yang memberi kendali dan pesan galat yang jauh lebih jelas.
- **Folder `vendor/`** (660 MB, sekitar 7.900 berkas) beserta keempat
  dependensi Composer yang dideklarasikan: dompdf,
  picqer/php-barcode-generator, bacon/bacon-qr-code dan chillerlan/php-qrcode.
  Tidak satu pun dirujuk kode aplikasi; pencarian `vendor`, `autoload`,
  `Dompdf`, `Picqer`, `BaconQrCode` dan `chillerlan` di luar folder itu
  tidak menghasilkan apa-apa. `composer.json` dan `composer.lock`
  sengaja dipertahankan supaya `vendor/` bisa dibangun ulang bila
  sewaktu-waktu diperlukan.
- `hash_password.php`, yang mencetak hash dari kata sandi kosong dan bisa
  diakses langsung dari peramban.
- Folder `tests/` yang hanya berisi dua berkas, salah satunya kosong;
  `assets/404/` yang tidak pernah dirujuk karena tidak ada `.htaccess`;
  `Blackbox.txt`; serta sebelas berkas CSS, JS dan gambar yang sudah tidak
  dipakai di mana pun.
- jQuery 3.6.0 dan salinan kedua Bootstrap 5.3.0 di halaman Manage Stok.
  jQuery tidak dipanggil satu kali pun di seluruh proyek, dan Bootstrap
  termuat dua kali, 227 KB masing-masing.

### Diperbaiki

- **Tombol tutup dan label kategori pada kepala modal** menempel ke judul
  dan menyisakan ruang kosong lebar di sebelah kanan. Bootstrap 5.3 tidak
  lagi memberi `justify-content: space-between` pada `.modal-header`, dan
  pada modal impor Excel aturan tombol tindakan di `style.css` memasang
  `margin: 0` yang mematikan `margin-left: auto` milik tombol tutup.
- Judul modal yang panjang terpotong separuh di layar sempit; sekarang
  dipenggal rapi dengan elipsis, dan label kategorinya disembunyikan di
  bawah 576 px supaya nama barang tetap terbaca.
- Bunyi pemindai barcode tidak lagi diambil dari `actions.google.com`,
  melainkan dari berkas lokal.

### Keamanan

- `config/mail_config.php` dimasukkan ke `.gitignore`. Berkas itu memuat
  kata sandi aplikasi Gmail. Pemeriksaan riwayat Git memastikan berkas dan
  kata sandinya belum pernah ikut ter-commit.
- Folder unggahan `pages/Setting/uploads/` ikut diabaikan Git, sejajar
  dengan dua folder unggahan lain yang sudah lebih dulu diabaikan.

---

## 2026-12-21 — sampai commit `bc4d90c`

### Ditambahkan

- **Trash dengan pembersihan otomatis 30 hari.** Baris yang dihapus masuk
  ke Trash dan dihapus permanen setelah 30 hari oleh MySQL EVENT
  `bersihkan_trash_30_hari`. Kolom `deleted_by` ditambahkan pada sembilan
  tabel, dan tabelnya menampilkan "Dihapus oleh" serta "Hangus dalam".
- **"Ingat saya" pada halaman login**, dengan pengetatan keamanan sesi:
  biaya bcrypt dinaikkan ke 12 dan hash lama ditingkatkan otomatis saat
  pemiliknya login, `session_regenerate_id(true)` dipanggil setelah login
  berhasil, dan hash boneka dipakai untuk username yang tidak ada supaya
  waktu jawabannya tidak membocorkan akun mana yang terdaftar (diukur:
  190 ms berbanding 190 ms).
- **Impor Excel untuk menu Expenses**, lengkap dengan notifikasi berhasil
  atau gagal beserta nomor barisnya.
- **Kolom `created_by`** pada delapan tabel, ditampilkan sebagai "Diinput
  Oleh" di log Aktivitas Terkini, bersama kolom "Jumlah / Nilai" dan
  "Kategori".
- Penyaring kategori dan status stok sebagai tombol, serta rentang tanggal
  bebas pada penyaring periode.

### Diubah

- **Tampilan diseragamkan dengan tema Emerald**: gaya tabel global
  (`table_emerald.css`), gaya formulir global (`form_emerald.css`),
  tata letak formulir Emerald Horizon Split (`form_split.css`, sembilan
  formulir), modal detail Emerald, kartu KPI Emerald Flow, dan grafik
  Highcharts bergradien.
- **Ekspor PDF memakai templat Aurora Letterhead** (A4 lanskap, jsPDF,
  font Sora tertanam) dan kini mengekspor seluruh data hasil penyaringan,
  bukan satu halaman saja.
- Penyaring dipertahankan saat menyunting data, sehingga daftar tidak
  melompat kembali ke halaman pertama.

### Diperbaiki

- **Backup database rusak di PHP 8.4.** `str_replace()` dipanggil dengan
  subjek `null`, dan ratusan baris peringatan *Deprecated* yang tercetak
  membuat `header()` gagal sehingga isi SQL tertulis ke halaman alih-alih
  terunduh. Rutin dump ditulis ulang: nilai `NULL` kini ditulis sebagai
  kata kunci `NULL` (sebelumnya diam-diam berubah menjadi string kosong),
  kolom angka tidak dikutip, BLOB ditulis sebagai heksadesimal, dan
  pelolosan karakter memakai `mysqli_real_escape_string`. Diuji
  bolak-balik: 84.045 bita, nol peringatan, dan selisih jumlah baris nol
  setelah dipulihkan ke basis data uji.
- **Galat *Data too long for column 'id_barang'*** saat impor; ID barang
  yang dibuat aplikasi dipendekkan menjadi 10 karakter.
- **Templat impor Excel diminta diperbaiki oleh Excel** saat dibuka.
  Penyebabnya tipe konten pada `.rels` dan gaya "Normal" yang belum
  dideklarasikan di `styles.xml`.
- **Jam pengeluaran selalu tampil 00:00** di Aktivitas Terkini. Keempat
  tabel pengeluaran hanya menyimpan tanggal, jadi kolom `created_at`
  ditambahkan untuk merekam waktu input sebenarnya, lalu ditampilkan
  dengan `CONVERT_TZ(..., '+00:00', '+07:00')` agar sesuai WIB.
- Foto profil tidak muncul di navbar, penyaring kategori memaksa muat
  ulang halaman sebelum data bisa disunting, dan sejumlah anomali warna
  pada mode gelap.

---

## 2026-07-29 — sampai commit `bdd24ce`

### Diperbaiki

- Perbaikan grafik dashboard dan beberapa bug lain.

---

## 2026-06-08 dan sebelumnya

Rangkuman singkat; pesan commit pada periode ini sebagian besar belum
deskriptif, sehingga perubahannya tidak dapat dirinci dengan tepat.

### Ditambahkan

- Menu Utilitas, peringatan stok barang melebihi batas, dan pembaruan
  halaman pengaturan profil.

### Diubah

- Pembaruan logika pengelolaan barang, sesi barang masuk dan keluar,
  paginasi, serta modal.
