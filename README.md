# Bantani Inventory Management System

Dokumentasi ini merangkum source aplikasi dan skema baru pada `database/inventory_setup.sql`. Dump `db/inventory.sql` adalah dump lama dan tidak menjadi skema instalasi baru karena beberapa tabel/kolomnya tidak cocok dengan kueri aplikasi.

## Daftar Isi

1. [Deskripsi aplikasi](#1-deskripsi-aplikasi)
2. [Teknologi dan dependensi](#2-teknologi-dan-dependensi)
3. [Struktur folder](#3-struktur-folder)
4. [Modul aplikasi](#4-modul-aplikasi)
5. [File PHP utama](#5-file-php-utama)
6. [File CSS dan JavaScript utama](#6-file-css-dan-javascript-utama)
7. [Navigasi, autentikasi, dan sesi](#7-navigasi-autentikasi-dan-sesi)
8. [Database dan skema aplikasi](#8-database-dan-skema-aplikasi)
9. [Instalasi menggunakan XAMPP dan konfigurasi Podman](#9-instalasi-menggunakan-xampp-dan-konfigurasi-podman)
10. [Menjalankan aplikasi dan membuat administrator awal](#10-menjalankan-aplikasi-dan-membuat-administrator-awal)
11. [Membuat database dan mengimpor skema](#11-membuat-database-dan-mengimpor-skema)
12. [Dependensi PHP](#12-dependensi-php)
13. [Pemecahan masalah](#13-pemecahan-masalah)
14. [Pengembangan yang aman](#14-pengembangan-yang-aman)
15. [Dokumentasi lanjutan](#15-dokumentasi-lanjutan)

## 1. Deskripsi aplikasi

Bantani Inventory adalah aplikasi web berbasis PHP untuk mencatat persediaan barang dan aktivitas operasional. Aplikasi menyediakan halaman ringkasan, pencatatan barang, beberapa modul biaya, serta pengaturan akun dan data.

Aplikasi menggunakan halaman PHP yang dirender di server. Tidak ditemukan konfigurasi proyek frontend berbasis npm atau proses bundling JavaScript. `index.php` mengarahkan pengguna ke halaman login.

## 2. Teknologi dan dependensi

| Teknologi | Penggunaan yang terlihat di source |
|---|---|
| PHP | Merender halaman, memproses formulir, autentikasi, dan endpoint aplikasi. |
| MySQL/MariaDB | Menyimpan akun, data barang, transaksi stok, dan biaya. Koneksi menggunakan ekstensi `mysqli`. |
| HTML dan CSS | Struktur halaman dan tampilan responsif. |
| JavaScript | Interaksi menu, formulir, grafik, pemindaian, pagination, ekspor, dan notifikasi. |
| XAMPP | Lingkungan lokal yang disarankan untuk Apache, PHP, MariaDB, dan phpMyAdmin. |
| Composer | Manifest `composer.json` dan lockfile dipertahankan, tetapi aplikasi tidak memakai satu pun paketnya. Lihat bagian 12. |

### Dependensi Composer yang dideklarasikan

`composer.json` mencantumkan `dompdf/dompdf`, `picqer/php-barcode-generator`,
`bacon/bacon-qr-code`, `chillerlan/php-qrcode` dan `phpunit/phpunit`.

**Tidak satu pun dipakai aplikasi.** Pencarian menyeluruh atas `vendor`,
`autoload`, `Dompdf`, `Picqer`, `BaconQrCode` dan `chillerlan` di luar folder
`vendor/` tidak menghasilkan apa pun. Karena itu folder `vendor/` dihapus dari
repositori. Manifest dan lockfile-nya sengaja dipertahankan supaya paket-paket
itu bisa dipasang kembali bila suatu saat memang diperlukan.

Pembuatan PDF, barcode dan QR seluruhnya dikerjakan di sisi peramban oleh
jsPDF, JsBarcode dan qrcode.js.

### Pustaka frontend (disimpan lokal)

Seluruh pustaka pihak ketiga ada di `assets/vendor/`. Aplikasi tidak memuat
apa pun dari CDN, jadi tampilannya tetap utuh tanpa koneksi internet dan tidak
ikut rusak ketika CDN sedang bermasalah.

| Pustaka | Versi | Dipakai untuk |
|---|---|---|
| Bootstrap | 5.3.3 | Komponen dan tata letak. |
| Font Awesome | 6.0.0-beta3 | Ikon. Webfont `fa-v4compatibility` ikut disertakan karena sebagian halaman masih memakai penamaan kelas gaya lama (`fa fa-user`). |
| SweetAlert2 | 11 | Dialog dan pemberitahuan. |
| Tom Select | 2.3.1 | Pilihan yang dapat dicari. |
| Highcharts | 11.4.9 | Grafik dashboard, beserta modul `highcharts-3d`, `variable-pie` dan `cylinder`. |
| jsPDF + AutoTable | 2.5 / 3.8 | Ekspor PDF di peramban. |
| html5-qrcode, qrcode.js, JsBarcode | - | Pemindaian dan pembuatan kode. |

Highcharts memakai lisensi komersial untuk penggunaan non-pribadi. Pastikan
lisensinya sesuai sebelum aplikasi ini dipakai secara komersial.

Satu-satunya alamat luar yang tersisa di seluruh halaman adalah dua tautan
`wa.me` dan satu tautan ke `bantani.net.id`, dan ketiganya sekadar tautan
navigasi.

## 3. Struktur folder

```text
.
├── assets/
│   ├── css/                 Gaya global, navigasi, dan gaya tiap modul
│   ├── img/                 Logo, gambar profil bawaan, dan aset gambar
│   ├── js/                  Skrip navigasi, formulir, ekspor, dan modul
│   └── sound/               Suara untuk notifikasi tindakan
├── config/
│   ├── logic/               Pemroses formulir dan kueri modul
│   ├── auth.php             Endpoint autentikasi berformat JSON
│   ├── conn.php             Koneksi MySQL/MariaDB
│   ├── clear_cache.php      Header untuk mencegah cache
│   └── update_modal.php     Pemroses perubahan nama barang atau satuan
├── db/
│   └── inventory.sql        Dump lama; bukan skema instalasi baru
├── database/
│   ├── inventory_setup.sql  Skema baru untuk database inventory
│   ├── repair_legacy_inventory.sql  Perbaikan dump inventory lama
│   └── create_admin.php            Inisialisasi akun awal lewat PHP CLI
├── pages/
│   ├── Expenses/            Halaman biaya operasional, layanan, cicilan, utilitas
│   ├── Inventory/           Halaman persediaan, transaksi, dan pemindai
│   │   └── uploads/         Unggahan gambar barang
│   ├── Menu/                Login, dashboard, pengaturan, logout
│   ├── Setting/             Profil, kata sandi, barcode, dan backup
│   └── uploads/profile/     Unggahan foto profil
├── partials/                Navbar, sidebar, dan footer bersama
├── vendor/                  Paket Composer yang tersedia di salinan ini
├── composer.json            Daftar dependensi Composer
├── composer.lock            Versi dependensi yang dikunci
├── index.php                Pengalihan ke halaman login
└── settings.php             URL dasar aplikasi untuk lingkungan lokal
```

`.gitignore` mengecualikan `settings.php` serta beberapa direktori unggahan. Pastikan konfigurasi lokal dan aset unggahan tersedia setelah menyalin atau mengambil source.

## 4. Modul aplikasi

### Autentikasi

- Login melalui `pages/Menu/login.php`.
- Logout melalui `pages/Menu/logout.php`.
- Login utama mengambil akun dari tabel `users` dan memeriksa hash kata sandi.
- `config/auth.php` adalah endpoint JSON terpisah yang menggunakan tabel `login`; endpoint ini bukan pemroses yang dipanggil langsung oleh formulir login utama.

### Dashboard

`pages/Menu/dashboard.php` menampilkan ringkasan jumlah transaksi stok, grafik stok, dan aktivitas terkini. Data diperoleh dari tabel transaksi serta tabel biaya melalui `config/logic/logic_dashboard.php`.

### Persediaan

- **Kelola stok**: data utama barang, pencarian, filter bulan, stok awal/akhir, serta tambah, ubah, dan hapus barang.
- **Informasi stok**: kartu barang dan jumlah stok berdasarkan transaksi sampai bulan berjalan.
- **Barang masuk**: pencatatan penerimaan barang dengan filter dan formulir tambah/ubah.
- **Barang keluar**: pencatatan pengeluaran barang.
- **Migrasi**: pencatatan perpindahan barang.
- **Barang error/rusak**: pencatatan barang yang rusak atau tidak dapat digunakan.
- **Pemindaian**: `camera_scan.php` memakai kamera dan mengirim hasil ke `scan.php`. Endpoint tersebut memeriksa ketersediaan lalu mencatat satu unit sebagai barang keluar. `test.php` hanya menguji pembacaan kode dan menampilkan hasilnya.
- **Cetak kode**: halaman cetak menghasilkan 40 label QR untuk barang yang dipilih. Nilai QR menggunakan awalan `BRG-`.

Perhitungan stok pada halaman kelola/informasi menggunakan transaksi barang masuk, keluar, migrasi, dan error. Dashboard juga menghitung ringkasan dari tabel transaksi tersebut; rumus yang digunakan berada di file logic dashboard, bukan di skema database.

### Biaya dan operasional

- **Operasional**: biaya berdasarkan barang/kegiatan, jumlah, harga, dan keterangan.
- **Service**: biaya layanan atau perbaikan.
- **Cicilan**: pencatatan nilai pokok, bunga, total, dan keterangan.
- **Utilitas**: pencatatan jenis pembayaran, tanggal, biaya, dan keterangan.

Halaman-halaman tersebut menyediakan pencarian, filter tanggal/bulan, tindakan data, dan skrip ekspor sesuai implementasi tiap halaman.

### Pengaturan

`pages/Menu/setting.php` memuat pengaturan profil, tema, perubahan kata sandi, dan pencadangan/pemulihan database. Proses terkait diarahkan ke endpoint di `pages/Setting/`. Pencetakan label QR disediakan terpisah melalui `pages/Setting/print_barcode.php`.

### Halaman pendukung

`pages/Menu/trash.php` masih tersedia sebagai halaman terpisah, tetapi tautan menu sampah di sidebar saat ini dinonaktifkan di markup.

## 5. File PHP utama

### File inti dan komponen bersama

| File | Fungsi |
|---|---|
| `index.php` | Mengarahkan permintaan awal ke `pages/Menu/login.php`. |
| `settings.php` | Menentukan `$link` dan konstanta `BASE_URL`; nilainya saat ini mengarah ke `http://localhost/Gudang`. |
| `config/conn.php` | Membuka koneksi `mysqli` memakai `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, dan `DB_PASSWORD`; menyediakan fallback XAMPP lokal. |
| `config/auth.php` | Endpoint JSON login yang menerima permintaan POST dengan `action`; memakai tabel `login`. |
| `config/update_modal.php` | Memperbarui nama barang atau satuan setelah memeriksa daftar kolom yang diizinkan. |
| `config/clear_cache.php` | Mengirim header agar halaman tidak disimpan di cache browser. |
| `partials/navbar.php` | Menampilkan bilah atas, pilihan tema, dan menu profil pengguna. |
| `partials/sidebar.php` | Menyediakan navigasi ke modul aplikasi. |
| `partials/footer.html` | Markup footer bersama. |
| `database/create_admin.php` | Membuat satu akun pengguna awal jika tabel `users` masih kosong; hanya berjalan melalui PHP CLI dan menyimpan hash kata sandi. |

### Halaman menu dan pengaturan

| File | Fungsi |
|---|---|
| `pages/Menu/login.php` | Formulir login dan pemberitahuan status login/sesi. |
| `pages/Menu/logout.php` | Menghapus data sesi dan mengarahkan pengguna ke login. |
| `pages/Menu/dashboard.php` | Ringkasan stok, grafik, dan aktivitas terkini. |
| `pages/Menu/setting.php` | Antarmuka pengaturan akun, tema, kata sandi, dan backup. |
| `pages/Menu/trash.php` | Halaman lama/pendukung yang saat ini tidak ditautkan dari sidebar. |
| `pages/Setting/profile.php` | Memperbarui data profil dan foto pada tabel `users`. |
| `pages/Setting/change_password.php` | Memeriksa kata sandi lama, menyimpan hash baru, lalu mengakhiri sesi. |
| `pages/Setting/backup.php` | Menghasilkan dump SQL dari tabel pada database aktif. |
| `pages/Setting/backup_csv.php` | Menghasilkan cadangan berformat CSV. |
| `pages/Setting/backup_excel.php` | Menghasilkan cadangan yang ditujukan untuk dibuka sebagai lembar kerja. |
| `pages/Setting/print_barcode.php` | Menampilkan 40 label QR untuk satu barang. |

### Halaman modul

| File | Pemroses atau endpoint terkait |
|---|---|
| `pages/Inventory/manage_stok.php` | `config/logic/logic_manage.php` dan `config/update_modal.php`; data barang dan tindakan kelola stok. |
| `pages/Inventory/info_stok.php` | `config/logic/logic_info.php`; informasi stok per barang. |
| `pages/Inventory/barang_masuk.php` | `config/logic/logic_masuk.php`; transaksi masuk. |
| `pages/Inventory/barang_keluar.php` | `config/logic/logic_keluar.php`; transaksi keluar. |
| `pages/Inventory/barang_migrasi.php` | `config/logic/logic_migrasi.php`; transaksi migrasi. |
| `pages/Inventory/barang_eror.php` | `config/logic/logic_eror.php`; transaksi barang error/rusak. |
| `pages/Inventory/camera_scan.php` | Antarmuka kamera pemindai; mengirim hasil ke `scan.php`. |
| `pages/Inventory/scan.php` | Endpoint JSON yang memeriksa stok dan mencatat barang keluar dari hasil scan. |
| `pages/Inventory/test.php` | Halaman uji pemindaian yang hanya menampilkan teks hasil baca. |
| `pages/Expenses/operasional.php` | `config/logic/logic_operasional.php`; daftar dan formulir biaya operasional. |
| `pages/Expenses/services.php` | `config/logic/logic_services.php`; daftar dan formulir biaya layanan. |
| `pages/Expenses/cicilan.php` | `config/logic/logic_cicilan.php`; daftar dan formulir cicilan. |
| `pages/Expenses/utilitas.php` | `config/logic/logic_utilitas.php`; daftar dan formulir utilitas. |

`config/logic/` juga berisi `logic_login.php`, `logic_dashboard.php`, dan `logic_change_password.php`. Halaman login utama memakai `logic_login.php`; formulir perubahan kata sandi pada pengaturan saat ini mengirim langsung ke `pages/Setting/change_password.php`. Periksa tujuan formulir sebelum memakai handler lama lainnya.

## 6. File CSS dan JavaScript utama

### CSS

- `assets/css/style.css`: variabel desain, tata letak bersama, tabel, formulir, tombol, modal, dan aturan responsif.
- `assets/css/dark_mode.css`: warna tema gelap untuk komponen lintas halaman.
- `assets/css/Partials/navbar.css` dan `sidebar.css`: bilah navigasi, menu samping, submenu, serta laci pada layar kecil.
- `assets/css/Menu/dashboard.css`: kartu ringkasan, grafik, dan tabel aktivitas.
- `assets/css/Menu/manage_stok.css`, `manajemen_barang.css`, dan `expenses.css`: gaya khusus modul persediaan dan biaya.
- `assets/css/Menu/info_stok.css`, `login_style.css`, dan `setting.css`: gaya halaman informasi stok, login, dan pengaturan.
- `assets/css/Opsional/`: gaya barcode, pemindai, diagram, modal, pagination, notifikasi, dan kontrol pencarian.
- `assets/css/Partials/footer.css`: tampilan footer bersama.

### JavaScript

- `assets/js/Menu/navigation.js`: buka/tutup laci, submenu, penanda rute aktif, menu profil, dan dukungan tombol Escape.
- `assets/js/Menu/dashboard.js` dan `assets/js/Opsional/grafik.js`: interaksi dashboard dan grafik Highcharts.
- `assets/js/Opsional/pagination.js` dan `tom_select.js`: pagination dan pilihan pencarian.
- `assets/js/Button/`: tindakan tombol umum, termasuk konfirmasi hapus/simpan/batal.
- `assets/js/Generate/`: pembuatan ID atau SKU yang dipakai formulir tertentu.
- `assets/js/Eksport/`: ekspor data dari tiap modul.
- `assets/js/Setting/`: perubahan tema, profil, dan kata sandi.
- `assets/js/global_theme.js` dan `init_theme.js`: pembacaan serta penerapan tema.
- `assets/js/Opsional/`: interaksi modal, suara, pemindaian foto/formulir, dan fitur pendukung lain.

Nama file skrip menunjukkan pengelompokan fungsi; tiap halaman hanya memuat sebagian skrip tersebut.

## 7. Navigasi, autentikasi, dan sesi

### Navigasi

Navbar dan sidebar disertakan melalui `partials/navbar.php` dan `partials/sidebar.php`. `assets/js/Menu/navigation.js` mengatur submenu, rute aktif, laci seluler, menu profil, dan atribut aksesibilitas seperti `aria-expanded`. Struktur dan ID elemen navbar/sidebar dipakai skrip tersebut, jadi pertahankan saat mengubah markup.

### Login utama

1. `pages/Menu/login.php` memulai sesi dan memuat `config/logic/logic_login.php`.
2. Handler membuat token CSRF sesi dan memeriksa token pada permintaan POST.
3. Handler mencari akun di tabel `users` menggunakan username dan memeriksa kata sandi dengan `password_verify`.
4. Jika berhasil, handler menyimpan `user_id` dan `username` di sesi.
5. Halaman modul memeriksa sesi; logout membersihkan sesi melalui `pages/Menu/logout.php`.

`config/auth.php` merupakan jalur autentikasi JSON yang terpisah dan mencari data di tabel `login`. Endpoint itu membandingkan nilai kata sandi yang diterima langsung dengan kolom `password`, sedangkan login halaman utama menggunakan `users` dan `password_verify`. Keduanya tidak boleh dianggap sebagai jalur yang sama; lihat catatan skema berikut.

## 8. Database dan skema aplikasi

Skema baru yang disiapkan berada di `database/inventory_setup.sql`. File ini membuat database `inventory` dan **13 tabel** sesuai kueri aplikasi, tanpa data barang/transaksi contoh atau akun bawaan. Seluruh tabel memakai InnoDB dan `utf8mb4`.

| Tabel | Kolom penting | Fungsi |
|---|---|---|
| `users` | `id`, `username`, `password`, `nama`, `email`, `telp`, `foto`, `role` | Login utama, sesi, navbar, profil, perubahan kata sandi, dan role pengguna. `password` menyimpan hash PHP. |
| `role_permissions` | `role`, `module`, `can_view`, `can_create`, `can_update`, `can_delete`, `can_restore` | Hak akses Warehouse Staff per modul; administrator selalu memiliki akses penuh. |
| `login` | `id`, `username`, `password` | Tabel untuk endpoint JSON lama `config/auth.php`; tidak digunakan formulir login utama dan tidak diisi oleh inisialisasi admin. |
| `barang` | `id_barang`, `nama_barang`, `kategori`, `satuan`, `foto`, `deleted_at` | Data barang yang dipakai stok, transaksi, pemindai, dan barcode; `deleted_at` menandai data di Trash. |
| `barang_masuk` | `id`, `id_barang`, `kategori`, `qty`, `tanggal_masuk`, `created_at`, `deleted_at` | Penerimaan barang dan ringkasan aktivitas. |
| `barang_keluar` | `id`, `id_barang`, `kategori`, `qty`, `tanggal_keluar`, `created_at`, `deleted_at` | Pengeluaran barang, termasuk transaksi pemindai. |
| `barang_migrasi` | `id`, `id_barang`, `kategori`, `qty`, `tanggal`, `created_at`, `keterangan`, `deleted_at` | Perpindahan barang; rumus stok aplikasi menambahkan jumlah migrasi. |
| `barang_eror` | `id`, `id_barang`, `kategori`, `qty`, `tanggal`, `created_at`, `keterangan`, `deleted_at` | Barang rusak/error; rumus stok mengurangkan jumlahnya. Ejaan tabel mengikuti source. |
| `operasional` | `sku`, `tanggal`, `nama`, `qty`, `satuan`, `harga`, `jumlah`, `keterangan`, `deleted_at` | Biaya operasional dan total yang dihitung pada dashboard. |
| `service` | `id_service`, `tanggal_service`, `nama_barang`, `keterangan`, `biaya_service`, `deleted_at` | Catatan layanan/perbaikan. |
| `cicilan` | `id_cicilan`, `no_cicilan`, `nama_barang`, `tanggal_cicilan`, `pokok_cicilan`, `bunga_cicilan`, `total_cicilan`, `keterangan`, `deleted_at` | Pembayaran cicilan. `id_cicilan` menjadi kunci numerik untuk edit/hapus; `no_cicilan` tetap nomor unik dari formulir. |
| `utilitas` | `id_utilitas`, `pembayaran`, `tanggal`, `biaya`, `keterangan`, `deleted_at` | Biaya utilitas yang dicatat dan dijumlahkan di dashboard. |
| `stok_bulanan` | `id`, `id_barang`, `bulan`, `tahun`, `stok_awal`, `barang_masuk`, `barang_keluar`, `barang_migrasi`, `barang_eror`, `stok_akhir`, `created_at` | Tabel snapshot dari dump terdahulu; halaman yang ditinjau menghitung stok langsung dari transaksi. |

Relasi transaksi ke `barang` menggunakan `id_barang`, sebagaimana JOIN dan rumus stok pada source. Aplikasi menggunakan soft delete untuk barang, transaksi, dan biaya; penghapusan barang mengarsipkan transaksi aktifnya dalam satu kelompok yang dapat dipulihkan dari Trash. Tidak ada penghapusan permanen melalui alur aplikasi. Foreign key tetap mengatur konsistensi jika data dihapus secara manual di luar aplikasi. `stok_bulanan.id_barang` boleh kosong dan menjadi `NULL` saat barang terkait dihapus secara fisik. Tabel biaya dan akun tidak diberi relasi yang tidak digunakan source.

Untuk database yang sudah ada, jalankan `database/soft_delete_privileges_migration.sql` pada database aplikasi yang sedang dipilih. Migrasi ini menambahkan `deleted_at` ke sembilan tabel data, kolom role ke `users`, tabel `role_permissions`, dan izin awal Warehouse Staff. Skrip dapat dijalankan ulang; jangan jalankan terhadap database yang tidak dipakai aplikasi.

Tidak ditemukan kueri aplikasi PHP terhadap tabel `akun`. Tabel `login` yang dipakai endpoint `config/auth.php` adalah endpoint terpisah dan membandingkan nilai `password` secara langsung; endpoint tersebut tidak membuat sesi aplikasi. Jangan menyamakan tabel itu dengan login utama yang memakai `users`, `password_verify`, dan sesi. Jangan tambahkan data ke tabel `login` kecuali integrasi lama memang masih digunakan dan perilakunya sudah ditinjau.

Skema baru menyelesaikan perbedaan yang ada pada dump lama: tabel `users` dan `utilitas` disediakan, ID numerik `id_cicilan` cocok dengan operasi edit/hapus, dan transaksi barang hanya memerlukan kolom yang benar-benar dipakai source. Kolom `nama_barang` serta `satuan` transaksi diambil melalui JOIN ke tabel `barang`, sehingga tidak perlu duplikasi data transaksi.

## 9. Instalasi menggunakan XAMPP dan konfigurasi Podman

### Podman

Tidak ditemukan file Compose/Containerfile aplikasi dalam proyek ini; nama container, jaringan, dan lokasi source di container bergantung pada konfigurasi Podman yang dipakai. `config/conn.php` kini membaca variabel lingkungan berikut. Terapkan nilainya pada **container PHP**:

| Variabel | Nilai |
|---|---|
| `DB_HOST` | Nama service/alias DNS container MySQL/MariaDB pada jaringan Podman bersama, bukan `localhost` bila PHP berada di container lain. |
| `DB_PORT` | Port internal server database, umumnya `3306`. |
| `DB_NAME` | `inventory`. |
| `DB_USER` | Pengguna database yang diberi hak atas `inventory`. |
| `DB_PASSWORD` | Kata sandi dari secret/environment deployment; jangan masukkan ke repositori. |

PHP dan database harus terhubung ke jaringan Podman yang sama. Dari container PHP, gunakan port internal database, bukan port yang diterbitkan ke komputer host. Jika PHP berjalan langsung di host Windows, gunakan `localhost` dan port host yang dipetakan. Atur variabel yang sama pada container PHP sebelum memulai ulangnya. Skrip backup dan restore kini memakai `config/conn.php` yang sama, sehingga tidak lagi memiliki kredensial `localhost/root` terpisah.

Contoh nilai (ganti dengan nama service serta kredensial milik deployment; jangan menaruh kata sandi sungguhan di file yang dikomit):

```text
DB_HOST=mysql
DB_PORT=3306
DB_NAME=inventory
DB_USER=bantani_app
DB_PASSWORD=<ambil-dari-secret-deployment>
```

Nilai `mysql` hanya contoh alias jaringan, bukan nama container yang dapat dipastikan dari source. Periksa container dan jaringan aktual dengan `podman ps`, `podman network ls`, dan `podman inspect`. Jangan memakai `localhost` dari PHP container untuk database di container lain. Nilai cadangan koneksi (`localhost`, `root`, tanpa kata sandi) hanya untuk XAMPP lokal dan tidak aman untuk deployment.

### XAMPP lokal

1. Pasang XAMPP dengan Apache, MariaDB, dan PHP. Composer lockfile proyek memerlukan PHP **8.2 atau lebih baru**; aktifkan ekstensi `mysqli`.
2. Salin proyek ke `C:\xampp\htdocs\Gudang`. `settings.php` yang dikecualikan Git menetapkan URL dasar `http://localhost/Gudang`; sesuaikan bila folder berbeda dan tinjau rute `/Gudang` yang ditulis langsung oleh pemindai.
3. Jalankan Apache dan MySQL/MariaDB dari XAMPP Control Panel.
4. Impor `database/inventory_setup.sql` melalui phpMyAdmin atau klien SQL, lalu siapkan akun awal sesuai bagian 10.
5. Pastikan direktori unggahan `pages/Inventory/uploads/` dan `pages/uploads/profile/` dapat ditulis oleh Apache.
6. Untuk XAMPP bawaan, koneksi memakai cadangan `localhost`, `root`, tanpa kata sandi, database `inventory`. Untuk nilai lain, tetapkan variabel `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, dan `DB_PASSWORD` di lingkungan PHP/Apache.

## 10. Menjalankan aplikasi dan membuat administrator awal

Setelah Apache aktif dan folder berada di `C:\xampp\htdocs\Gudang`, buka `http://localhost/Gudang/`. Untuk Podman, akses alamat/port HTTP yang diterbitkan container PHP/web. `index.php` mengarahkan pengguna ke login utama.

Buat administrator awal setelah skema diimpor dan koneksi dari PHP sudah terkonfigurasi:

1. Jalankan skrip **CLI** `database/create_admin.php` dari container PHP (atau PHP lokal). Skrip menolak akses web dan hanya membuat akun jika tabel `users` masih kosong.
2. Skrip meminta username dan kata sandi melalui input standar, membuat hash dengan `password_hash(..., PASSWORD_DEFAULT)`, lalu memasukkan nilai hash ke `users`. Kata sandi minimal 12 karakter; tidak ada kata sandi bawaan.
3. Di Windows PowerShell, gunakan prompt kata sandi tersamarkan dan teruskan masukan ke container. Isi nama container PHP dan lokasi skrip di container sesuai deployment:

   ```powershell
   $phpContainer = Read-Host "Nama container PHP"
   $scriptPath = Read-Host "Lokasi create_admin.php di container"
   $adminUsername = Read-Host "Username administrator"
   $securePassword = Read-Host "Kata sandi administrator (minimal 12 karakter)" -AsSecureString
   $passwordPointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($securePassword)
   try {
       $plainPassword = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($passwordPointer)
       "$adminUsername`n$plainPassword`n" | podman exec -i $phpContainer php $scriptPath
   }
   finally {
       if ($passwordPointer -ne [IntPtr]::Zero) {
           [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($passwordPointer)
       }
       if ($securePassword) {
           $securePassword.Dispose()
       }
       Remove-Variable plainPassword, securePassword -ErrorAction SilentlyContinue
   }
   ```

   Rahasiakan terminal dan jangan menyalin kata sandi ke command line, log, atau berkas. Pastikan container PHP sudah menerima `DB_*` dan dapat mengakses database.
   Untuk XAMPP lokal, gunakan prompt `Read-Host -AsSecureString` yang sama, lalu ganti baris pemanggilan container dengan `"$adminUsername`n$plainPassword`n" | & 'C:\xampp\php\php.exe' .\database\create_admin.php`.
4. Masuk menggunakan akun yang baru dibuat. Lengkapi profil pada Pengaturan. Halaman ganti kata sandi memeriksa kata sandi lama, lalu menyimpan hash baru; aturan aplikasi saat ini mensyaratkan minimal 8 karakter. Gunakan kata sandi kuat dan unik.

Role ditetapkan pada kolom `users.role`; akun awal diberi role `admin` secara default. Administrator dapat mengatur role dan izin Warehouse Staff melalui menu Manage Privilege. Skrip inisialisasi tidak menambah akun ke tabel legacy `login`.

## 11. Membuat database dan mengimpor skema

### Melalui phpMyAdmin

1. Buka `http://localhost/phpmyadmin/`.
2. Impor `database/inventory_setup.sql` dari menu **Impor**. Skrip membuat database `inventory`; tidak ada data transaksi atau barang contoh.
3. Pastikan terdapat 13 tabel sesuai daftar pada bagian 8.
4. Setelah koneksi PHP siap, buat akun awal menggunakan bagian 10.

Jika dump lama `inventory.sql` dari phpMyAdmin **sudah diimpor**, jangan impor `inventory_setup.sql` di atasnya. Jalankan `database/repair_legacy_inventory.sql` satu kali pada database `inventory` yang sama. Skrip tersebut menambahkan `users` dan `utilitas`, menyesuaikan `cicilan`, dan melonggarkan kolom transaksi yang tidak diisi oleh aplikasi; skrip tidak menghapus data lama. Setelah itu buat administrator awal.

Setelah memperbaiki database lama, jalankan `database/soft_delete_privileges_migration.sql` pada database tersebut sebelum menggunakan fitur Trash dan Manage Privilege. Untuk instalasi baru, skema `inventory_setup.sql` sudah menyertakan kolom dan tabel yang diperlukan.

### Melalui container database Podman

Salin berkas skema dari PowerShell ke container database, lalu jalankan klien interaktif di dalam container agar kata sandi tidak disimpan dalam berkas atau command line:

```powershell
$dbContainer = Read-Host "Nama container database"
podman cp .\database\inventory_setup.sql "${dbContainer}:/tmp/inventory_setup.sql"
podman exec -it $dbContainer sh
```

Di shell container:

```sh
mariadb -u root -p
```

Setelah prompt MariaDB muncul, impor berkas:

```sql
SOURCE /tmp/inventory_setup.sql;
```

Jika image menyediakan klien `mysql` alih-alih `mariadb`, gunakan nama klien tersebut. Akun database yang menjalankan skrip memerlukan hak membuat database dan tabel. Untuk penggunaan rutin, buat pengguna aplikasi dengan hak minimum pada database `inventory`, lalu atur `DB_USER`/`DB_PASSWORD` pada container PHP. Jangan memberikan hak administrator database kepada aplikasi web tanpa alasan.

Jika container sudah berisi dump lama, salin dan jalankan `database/repair_legacy_inventory.sql` sebagai gantinya. Jalankan skrip perbaikan itu hanya satu kali setelah dump lama diimpor; jangan jalankan setelah `inventory_setup.sql`, karena kolom `id_cicilan` sudah ada. Periksa nama database dan container sebelum impor.

Untuk memakai skrip perbaikan tersebut, ganti nama berkas pada perintah `podman cp` di atas menjadi `.\database\repair_legacy_inventory.sql` dan nama berkas tujuan di container menjadi `/tmp/repair_legacy_inventory.sql`, lalu jalankan `SOURCE /tmp/repair_legacy_inventory.sql;` di prompt MariaDB.

Pembuatan database belum diuji terhadap container aktual karena proyek tidak menyertakan definisi Podman dan koneksi Podman dari workspace ini tidak tersedia. Jangan menjalankan skrip impor pada database yang berisi data penting tanpa memastikan targetnya; `CREATE TABLE IF NOT EXISTS` tidak menghapus tabel yang sudah ada.

## 12. Dependensi PHP

Aplikasi ini berjalan dengan PHP polos. **Tidak ada langkah build dan tidak
ada paket yang perlu dipasang.** Cukup salin berkasnya ke document root,
siapkan basis datanya, dan aplikasi siap dipakai.

- Tidak ada `vendor/`. Keempat paket Composer yang dulu dideklarasikan tidak
  pernah dipanggil kode aplikasi, jadi foldernya dihapus. `composer.json` dan
  `composer.lock` dipertahankan supaya bisa dipasang ulang bila diperlukan;
  jalankan `composer install` hanya kalau Anda memang menambahkan kode yang
  membutuhkannya.
- Tidak ada `package.json`, jadi tidak perlu `npm install`.
- Ekstensi PHP yang dibutuhkan: `mysqli`, `mbstring`, `gd` (untuk memperkecil
  foto unggahan), `zip` dan `openssl`.
- PHP 8.1 atau lebih baru. Aplikasi ini diuji pada PHP 8.4, yang mysqli-nya
  melempar eksepsi secara bawaan.

## 13. Pemecahan masalah

| Gejala | Pemeriksaan |
|---|---|
| Halaman tidak ditemukan | Pastikan folder aplikasi bernama `Gudang` di bawah `htdocs`, lalu cocokkan `settings.php` dan URL dasar. |
| Koneksi gagal dari Podman | Pastikan container PHP dan database satu jaringan, `DB_HOST` memakai alias layanan database, port yang dipakai adalah port internal, dan kelima variabel `DB_*` tersedia di container PHP. `localhost` hanya tepat bila server database ada di container/proses yang sama. |
| Tabel tidak ditemukan | Pastikan skrip `database/inventory_setup.sql` diimpor ke database `inventory` dan aplikasi menggunakan `DB_NAME=inventory`. |
| Login utama gagal | Pastikan akun dibuat melalui `database/create_admin.php` dan `users.password` berisi hash PHP. Endpoint `config/auth.php` memakai tabel `login` yang terpisah dan tidak membuat sesi login halaman utama. |
| Tidak bisa membuat akun awal | Skrip hanya berjalan via CLI dan hanya saat tabel `users` kosong. Pastikan path script benar, koneksi database CLI memakai `DB_*` yang sama, dan input kata sandi minimal 12 karakter. |
| Simpan/ubah/hapus cicilan gagal | Pastikan `cicilan` memiliki `id_cicilan` numerik serta `no_cicilan` unik sebagaimana skema baru. |
| Gambar tidak dapat diunggah | Pastikan folder unggahan ada dan dapat ditulis oleh Apache. Profil menerima ekstensi JPG/JPEG/PNG/WEBP pada pemroses yang tersedia. |
| Pemindai tidak membuka kamera | Izinkan akses kamera di browser, periksa koneksi lokal dan pastikan rute `/Gudang/pages/Inventory/scan.php` cocok dengan lokasi aplikasi. |
| Ikon, grafik, atau dialog tidak muncul | Periksa koneksi internet dan permintaan CDN di tab jaringan browser; beberapa pustaka frontend dimuat dari luar. |
| Composer gagal memasang paket | Pastikan PHP CLI yang dipakai Composer adalah PHP XAMPP 8.2+, `mysqli` tersedia untuk aplikasi, serta `mbstring` dan `iconv` aktif untuk paket terkait. |
| Restore mengubah data secara tidak diharapkan | Proses restore menjalankan perintah SQL dari berkas yang diunggah. Buat dan simpan backup terpisah sebelum pemulihan; gunakan hanya berkas tepercaya. |

## 14. Pengembangan yang aman

- Pertahankan nama tabel/kolom, nama field form, ID elemen, rute, dan parameter GET/POST yang dipakai pemroses lama.
- Sebelum mengubah kueri atau struktur data, pastikan perubahan kompatibel dengan database yang benar-benar digunakan; jangan mengandalkan dump yang belum lengkap.
- Simpan salinan database sebelum penghapusan data atau restore. `logic_manage.php` menghapus transaksi terkait ketika barang dihapus.
- Koneksi utama dan skrip backup/restore memakai `config/conn.php`; pastikan variabel lingkungan yang sama tersedia pada proses PHP.
- Pertahankan nama ID/kelas yang dipakai JavaScript, seperti pemicu menu, modal, pagination, pemindai, dan ekspor.
- Letakkan gaya bersama di `assets/css/style.css` atau berkas komponen bersama; gaya khusus modul tetap di `assets/css/Menu/` atau `assets/css/Opsional/`.
- Pertahankan pemuatan skrip hanya pada halaman yang membutuhkannya dan uji kembali formulir, filter, pagination, ekspor, pemindaian, serta versi ponsel setelah perubahan.
- Jangan mengunggah kredensial lokal atau berkas database berisi data nyata ke repositori. `settings.php` memang dikecualikan oleh `.gitignore`; tetap tinjau perubahan sebelum dibagikan.
- Gunakan komentar Bahasa Indonesia untuk menjelaskan bagian utama, fungsi, pengendali peristiwa, konfigurasi, dan alur backend yang tidak langsung jelas.

## 15. Dokumentasi lanjutan

Dokumen yang lebih rinci ada di folder `docs/`:

| Dokumen | Isi |
|---|---|
| [docs/basis-data.md](docs/basis-data.md) | Skema lengkap tiap tabel, arti tiap kolom, cara kerja Trash dan penghapusan lunak, serta pembersihan otomatis 30 hari. |
| [docs/deploy-cpanel.md](docs/deploy-cpanel.md) | Langkah demi langkah memasang aplikasi ini ke hosting cPanel, untuk diserahkan ke pemegang akses. |
| [docs/migrasi.md](docs/migrasi.md) | Cara memasang basis data baru dan cara menaikkan basis data lama ke skema terbaru, beserta hasil pengujiannya. |
| [docs/arsitektur.md](docs/arsitektur.md) | Alur permintaan, penanganan sesi dan hak akses, penyaringan, impor dan ekspor, serta aset frontend. |
| [docs/pemeliharaan.md](docs/pemeliharaan.md) | Backup, cache aset, pengelolaan foto, dan hal-hal yang masih perlu dibereskan. |
| [CHANGELOG.md](CHANGELOG.md) | Catatan perubahan tiap rilis. |

Repositori ini belum memiliki tes otomatis. Folder `tests/` yang lama hanya
berisi satu berkas yang menguji penjumlahan sederhana dan satu berkas kosong,
jadi keduanya dihapus. Pertimbangkan menambahkan tes yang sungguh-sungguh
menguji autentikasi, transaksi stok dan integrasi basis data sebelum
mengandalkan perubahan besar pada ketiga bagian itu.
