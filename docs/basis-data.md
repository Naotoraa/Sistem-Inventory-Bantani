# Basis Data

Dokumen ini menjelaskan skema yang dipakai Bantani Inventory: isi tiap tabel,
arti kolom yang tidak jelas dengan sendirinya, dan cara kerja Trash.

Skema resminya ada di [`database/inventory_setup.sql`](../database/inventory_setup.sql).
Untuk menaikkan basis data yang sudah berisi data, lihat [migrasi.md](migrasi.md).

> Dump `db/inventory.sql` adalah dump lama dari September 2025. Isinya tidak
> lengkap — tabel `users` dan `utilitas` tidak ada di sana — dan **tidak boleh**
> dipakai sebagai skema pemasangan baru.

## Daftar tabel

| Tabel | Isi |
|---|---|
| `users` | Akun pengguna beserta perannya. |
| `role_permissions` | Hak akses per peran dan per modul. |
| `password_resets` | Token sekali pakai untuk fitur lupa kata sandi. |
| `barang` | Induk data barang. |
| `barang_masuk` | Penerimaan barang. |
| `barang_keluar` | Pengeluaran barang. |
| `barang_migrasi` | Perpindahan barang antar lokasi. |
| `barang_eror` | Barang rusak atau bermasalah. |
| `operasional` | Biaya operasional. |
| `service` | Biaya servis. |
| `cicilan` | Cicilan. |
| `utilitas` | Biaya utilitas (listrik, air, internet). |

Stok tidak disimpan sebagai angka di satu kolom. Stok dihitung saat
dibutuhkan dari selisih `barang_masuk`, `barang_keluar`, `barang_migrasi` dan
`barang_eror`, sehingga tidak ada nilai yang bisa melenceng dari riwayatnya.

## Kolom yang berlaku di banyak tabel

Empat kolom di bawah ini punya arti yang sama di mana pun ia muncul.

### `created_by` — siapa yang menginput

Ada di delapan tabel transaksi. Isinya **username**, bukan `users.id`.
Alasannya: baris riwayat harus tetap terbaca walaupun akun yang menginputnya
kemudian dihapus. Kolomnya `NULL` untuk baris yang dibuat sebelum fitur ini
ada, karena informasinya memang tidak pernah direkam.

Ditampilkan sebagai kolom **"Diinput Oleh"** di Aktivitas Terkini pada
dashboard.

### `created_at` — kapan barisnya dibuat

Perlu dibedakan dari kolom tanggal transaksi:

- `tanggal_masuk`, `tanggal_keluar`, `tanggal` bertipe `DATE`. Diisi pengguna,
  dan **tidak menyimpan jam**.
- `created_at` bertipe `TIMESTAMP`. Diisi otomatis oleh MySQL, dan merekam
  waktu input sebenarnya.

Keduanya dibutuhkan. Tanpa `created_at`, log Aktivitas Terkini untuk keempat
tabel pengeluaran selalu menampilkan jam 00:00, karena tabel-tabel itu hanya
punya kolom `DATE`.

MySQL menyimpan `TIMESTAMP` dalam UTC. Aplikasi menampilkannya dengan
`CONVERT_TZ(kolom, '+00:00', '+07:00')` agar sesuai WIB. Lihat
[`config/logic/logic_dashboard.php`](../config/logic/logic_dashboard.php).

### `deleted_at` — penanda penghapusan lunak

Bertipe `DATETIME(6)`, yakni dengan presisi mikrodetik. Presisi itu bukan
hiasan: satu aksi hapus massal menulis nilai `deleted_at` yang sama persis ke
semua baris yang terkena, sehingga kelompoknya bisa dikenali dan dipulihkan
bersama-sama dari halaman Trash.

`NULL` berarti baris masih aktif. Hampir semua kueri daftar menyaring
`deleted_at IS NULL`, dan halaman Trash menyaring kebalikannya. Karena itu
setiap tabel punya indeks pada kolom ini.

### `deleted_by` — siapa yang menghapus

Sama seperti `created_by`: berisi username, ditampilkan di halaman Trash
sebagai kolom **"Dihapus oleh"**.

## Nilai uang di modul Expenses

Semua kolom uang di `operasional`, `service`, `cicilan` dan `utilitas`
bertipe `DECIMAL(15,2)`:

| Tabel | Kolom |
| --- | --- |
| `operasional` | `harga`, `jumlah` |
| `service` | `biaya_service` |
| `cicilan` | `pokok_cicilan`, `bunga_cicilan`, `total_cicilan` |
| `utilitas` | `biaya` |

`DECIMAL` dipilih, bukan `FLOAT` atau `DOUBLE`, karena bilangan pecahan biner
tidak bisa menyimpan 0,1 secara tepat. Di JavaScript, `0.1 * 3` menghasilkan
`0.30000000000000004`. Untuk uang, selisih sekecil itu pun tidak bisa
diterima.

Di sisi aplikasi, nilainya diperlakukan sebagai **string**, tidak pernah
sebagai angka pecahan. Semua penjumlahan dan perkalian dilakukan dalam
satuan sen memakai bilangan bulat, lalu dikembalikan ke bentuk desimal.
Pembantunya ada di `config/uang.php` untuk PHP dan `assets/js/uang.js` untuk
peramban, dan keduanya sengaja berperilaku sama persis.

### Cara menuliskannya di layar

`app_uang_tampil()` dan kembarannya `senKeTampil()` menulis desimal **hanya
kalau memang ada isinya**. Nilai bulat tampil sebagai `55.000`, bukan
`55.000,00`; yang berdesimal tetap lengkap, seperti `20.000,50`.

Ini aman untuk perjalanan bolak-balik. Teks yang tampil dipakai ulang di dua
tempat: sebagai isi kolom form saat mengedit, dan sebagai bahan hitungan
laporan PDF, yang membaca angka dari teks sel tabel. Keduanya membacanya
lewat `app_uang_parse()` atau `uangKeSen()`, dan di sana titik yang diikuti
tepat tiga angka selalu dibaca sebagai pemisah ribuan — jadi `55.000`
kembali menjadi 55000, bukan 55,000.

Ketika mengikat nilai uang ke kueri, tipenya selalu `s` (string), bukan `d`
(double). `DECIMAL` menerima teks apa adanya, sementara `double` bisa
menggeser angka terakhirnya.

Dua kolom hasil hitungan, `operasional.jumlah` dan `cicilan.total_cicilan`,
**selalu dihitung ulang di server** dan tidak pernah diambil dari kiriman
formulir maupun dari berkas impor. Isian keduanya `readonly` dan diisi
JavaScript, jadi nilainya bisa tertinggal atau diubah dari luar halaman.

## Kolom `tempat`

`operasional` dan `service` punya kolom `tempat` bertipe `VARCHAR(10)`,
berisi `Gudang` atau `Kantor`.

Boleh kosong, karena baris yang dibuat sebelum kolom ini ada memang tidak
punya keterangan tempat dan menebaknya hanya akan mengarang data. Di tabel,
baris seperti itu tampil bergaris. Form input mewajibkan pilihannya untuk
data baru.

Daftar pilihannya ada di `config/tempat.php`, dipakai bersama oleh form
input, pemeriksaan di logika simpan, dan templat impor Excel, supaya
ketiganya tidak pernah berbeda isi. Disimpan sebagai `VARCHAR` dan bukan
`ENUM` supaya menambah pilihan cukup mengubah satu berkas PHP tanpa perlu
`ALTER TABLE`.

Nilai yang datang dari impor dicocokkan tanpa membedakan huruf besar-kecil,
jadi `gudang` dan `KANTOR` di berkas Excel tetap diterima dan disimpan dalam
ejaan bakunya. Kiriman di luar daftar pilihan disimpan kosong, bukan
diteruskan apa adanya.

## Trash dan pembersihan 30 hari

Menghapus data di aplikasi tidak langsung menghapusnya dari basis data.
Barisnya hanya ditandai dengan `deleted_at` dan `deleted_by`, lalu muncul di
halaman Trash, tempat ia bisa dipulihkan.

Baris yang sudah lewat 30 hari di Trash dihapus permanen oleh MySQL EVENT
bernama `bersihkan_trash_30_hari`. Event ini berjalan sekali sehari pukul
02:00 dan membersihkan kesembilan tabel sekaligus. Pekerjaannya dijadwalkan di
dalam MySQL, jadi tidak bergantung pada ada atau tidaknya pengguna yang
membuka aplikasi.

Halaman Trash menampilkan kolom **"Hangus dalam"** yang menghitung sisa
harinya.

**Event scheduler harus hidup.** Kalau mati, event-nya terpasang tetapi tidak
pernah berjalan, dan Trash akan menumpuk tanpa pernah dibersihkan. Periksa
dengan:

```sql
SHOW VARIABLES LIKE 'event_scheduler';
```

Bila hasilnya `OFF`, hidupkan sementara dengan:

```sql
SET GLOBAL event_scheduler = ON;
```

Supaya tetap hidup setelah MySQL dinyalakan ulang, tambahkan baris
`event_scheduler=ON` di bagian `[mysqld]` pada `my.ini` (Windows/XAMPP) atau
`my.cnf` (Linux).

Memeriksa apakah event-nya terpasang:

```sql
SELECT EVENT_NAME, STATUS, LAST_EXECUTED
FROM information_schema.EVENTS
WHERE EVENT_SCHEMA = DATABASE();
```

## Hak akses

Tabel `role_permissions` memetakan peran ke modul, dengan lima kolom izin:
`can_view`, `can_create`, `can_update`, `can_delete` dan `can_restore`.

Peran `admin` **tidak didaftarkan** di tabel ini. Aplikasi memperlakukan admin
sebagai pemegang seluruh hak akses, jadi yang perlu baris hanyalah peran
terbatas seperti `warehouse_staff`. Pengaturannya bisa diubah lewat halaman
Manage Privilege.

Penegakan izinnya ada di
[`config/access_control.php`](../config/access_control.php).

## Lupa kata sandi

Tabel `password_resets` menyimpan **hash SHA-256** dari token, bukan token
aslinya, pada kolom `token_hash CHAR(64)`. Dengan begitu isi tabel ini tidak
bisa dipakai ulang andaikan bocor. Kolom `expires_at` membatasi masa berlaku
dan `used_at` menandai token yang sudah dipakai.

## Catatan lebar kolom

Beberapa kolom di `database/inventory_setup.sql` sengaja dibuat lebih lega
daripada basis data yang sedang berjalan — misalnya `nama_barang`
`VARCHAR(150)` berbanding `VARCHAR(100)`. Perbedaan ini tidak menimbulkan
masalah: pemasangan baru hanya mendapat ruang lebih longgar.

Satu hal yang perlu diingat: `barang.id_barang` pada basis data yang berjalan
adalah `VARCHAR(10)`. ID yang dibuat aplikasi dipendekkan agar muat, setelah
sebelumnya menimbulkan galat *Data too long for column 'id_barang'* saat
impor.
