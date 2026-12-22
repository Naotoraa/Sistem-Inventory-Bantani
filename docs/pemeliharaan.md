# Pemeliharaan

## Backup

Menu **Setting → Manajemen Database** menyediakan unduhan dalam tiga format:

| Format | Isi | Kegunaan |
|---|---|---|
| SQL | Skema dan seluruh data | Cadangan penuh, bisa dipulihkan |
| CSV | Data saja | Diolah di aplikasi lain |
| Excel | Data saja | Dibaca manusia |

Backup SQL ditulis sendiri oleh aplikasi, bukan oleh `mysqldump`. Rutinnya ada
di [`pages/Setting/backup.php`](../pages/Setting/backup.php) dan menangani:
nilai `NULL` ditulis sebagai kata kunci `NULL` dan bukan string kosong, kolom
angka tidak dikutip, BLOB ditulis sebagai heksadesimal `0x…`, dan pelolosan
karakter memakai `mysqli_real_escape_string`.

Hasilnya diuji bolak-balik dengan nilai yang menyulitkan — kutip satu dan
dua, garis miring terbalik, baris baru, tab, titik koma, penanda komentar
SQL, emoji dan BLOB biner — lalu dipulihkan ke basis data uji: isinya
identik.

### Memulihkan backup

**Fitur Restore sengaja ditiadakan.** Memulihkan basis data dari berkas `.sql`
lewat peramban terlalu berisiko: DDL di MySQL melakukan commit otomatis, jadi
pemulihan yang gagal di tengah jalan tidak bisa dibatalkan dan meninggalkan
basis data dalam keadaan setengah jadi.

Pulihkan lewat phpMyAdmin atau klien MySQL, yang memberi kendali dan pesan
galat jauh lebih jelas:

```powershell
mysql -u root -p inventory < inventory_backup_2026-12-21.sql
```

Selalu buat cadangan keadaan sekarang sebelum memulihkan.

## Cache aset

Berkas CSS dan JS dimuat dengan akhiran `?v=N`, dan angkanya dinaikkan
manual. Setelah menyunting sebuah berkas CSS atau JS, naikkan angkanya di
semua halaman yang memuatnya. Kalau terlewat, pengguna akan tetap memakai
versi lama dari cache peramban dan mengira perubahannya tidak jalan.

Memeriksa berkas mana memakai versi berapa:

```powershell
Select-String -Path pages\*\*.php,partials\*.php -Pattern '\?v=\d+' | Select-Object -ExpandProperty Line | Sort-Object -Unique
```

## Foto

Foto barang disimpan di `pages/Inventory/uploads/`, foto profil di
`pages/uploads/profile/` dan `pages/Setting/uploads/`. Ketiganya diabaikan
Git.

Foto unggahan pernah diperkecil massal ke sisi terpanjang 600 px (300 px untuk
foto profil), dari 5,46 MB menjadi 1,89 MB, tanpa mengganti nama berkas.
Kalau suatu saat perlu diulang, buat cadangan foldernya lebih dulu.

Perlu diketahui: **46 dari 66 rujukan `barang.foto` menunjuk ke berkas yang
tidak ada**, seluruhnya foto WhatsApp dari Juli sampai November 2025. Ini
bukan akibat pengecilan tadi — berkasnya memang tidak pernah ada di folder
unggahan. Aplikasi menampilkan logo Bantani sebagai gantinya lewat atribut
`onerror`, jadi tampilannya tidak rusak.

## Kredensial

[`config/mail_config.php`](../config/mail_config.example.php) memuat kata
sandi aplikasi Gmail untuk fitur lupa kata sandi. Berkas itu **diabaikan
Git** dan tidak pernah ikut ter-commit. Jangan menghapusnya dari
`.gitignore`.

Pada pemasangan baru, salin contohnya:

```powershell
Copy-Item config\mail_config.example.php config\mail_config.php
```

Di server, isi nilainya lewat variabel lingkungan `SMTP_HOST`, `SMTP_PORT`,
`SMTP_ENCRYPTION`, `SMTP_USER`, `SMTP_PASS`, `SMTP_FROM_EMAIL` dan
`SMTP_FROM_NAME`, dan biarkan nilai cadangan di berkasnya kosong.

Pengaturan basis data juga dibaca dari variabel lingkungan `DB_HOST`,
`DB_USER`, `DB_PASS`, `DB_NAME` dan `DB_PORT`, dengan cadangan
`localhost`/`root` untuk XAMPP lokal.

## Yang masih perlu dibereskan

Hal-hal berikut diketahui tetapi belum dikerjakan.

- **Delapan formulir sunting di modul Items dan Expenses belum memakai token
  CSRF.** Formulir backup sudah.
- **Highcharts memakai lisensi komersial** untuk penggunaan non-pribadi.
  Pastikan lisensinya sesuai sebelum aplikasi ini dipakai secara komersial.
- **`db/inventory.sql` dan `database/*.sql` disajikan lewat web.** Keduanya
  dump skema yang bisa diunduh siapa saja yang menebak alamatnya. Sebaiknya
  dipindahkan ke luar document root, atau diblokir lewat konfigurasi server.
- **`pages/Inventory/test.php`** tampaknya sisa percobaan dan belum ditinjau.
- **`pages/Inventory/camera_scan.php`** hanya bisa dicapai lewat tombol yang
  sedang dikomentari di kode.
- **`assets/js/Opsional/modal.js`** masih menyimpan `editData` yang tidak
  terpakai.
- **Sekitar 33 berkas foto yatim** (kira-kira 2,87 MB) di folder unggahan,
  tidak dirujuk baris mana pun di basis data.
- **Belum ada tes otomatis.**
