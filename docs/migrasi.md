# Migrasi Basis Data

Dua skenario, dua berkas. Keduanya ada di folder `database/`.

| Keadaan | Berkas yang dijalankan |
|---|---|
| Pemasangan baru, basis data belum ada | [`inventory_setup.sql`](../database/inventory_setup.sql) |
| Sudah ada basis data berisi data | [`migrasi_lengkap.sql`](../database/migrasi_lengkap.sql) |

Keduanya tidak perlu dijalankan bersamaan: isi `inventory_setup.sql` sudah
mencerminkan hasil akhir `migrasi_lengkap.sql`.

## Pemasangan baru

`inventory_setup.sql` membuat basis data `inventory` beserta seluruh tabel,
indeks, hak akses bawaan dan event pembersih Trash.

**phpMyAdmin.** Buka tab *Import*, pilih berkasnya, jalankan. Berkas ini
sudah memuat `CREATE DATABASE` dan `USE`, jadi tidak perlu memilih basis data
lebih dulu.

**Baris perintah.**

```powershell
mysql -u root -p < database/inventory_setup.sql
```

**Container Podman.**

```powershell
podman exec -i nama-container-db mysql -u root -p"$env:MYSQL_ROOT_PASSWORD" < database/inventory_setup.sql
```

Setelah itu buat administrator pertama dengan
[`database/create_admin.php`](../database/create_admin.php).

## Menaikkan basis data yang sudah ada

`migrasi_lengkap.sql` menyatukan seluruh perubahan skema yang pernah dibuat,
dalam satu berkas dan satu urutan yang benar.

```powershell
mysql -u root -p inventory < database/migrasi_lengkap.sql
```

Atau tempel seluruh isinya ke tab *SQL* phpMyAdmin pada basis data
`inventory`.

### Apa yang dijaminnya

- **Aditif.** Tidak ada satu pun perintah `DROP` terhadap tabel, kolom atau
  data. Tidak ada data yang dihapus.
- **Aman dijalankan ulang.** Setiap langkah memeriksa dulu apakah kolom,
  tabel, indeks atau event-nya sudah ada.
- **Tidak berhenti di tengah jalan.** Langkah yang menyangkut tabel yang
  belum ada akan dilewati, bukan menggagalkan sisanya.

### Apa saja yang dikerjakan

| Bagian | Isi |
|---|---|
| 1 | Tabel `role_permissions`, kolom `users.role`, dan hak akses bawaan `warehouse_staff`. |
| 2 | Kolom `users.created_at`. |
| 3 | Tabel `password_resets` untuk fitur lupa kata sandi. |
| 4 | Kolom `nama_barang` dan `satuan` pada empat tabel mutasi. |
| 5 | Kolom `created_by` pada delapan tabel transaksi. |
| 6 | Kolom `created_at` pada empat tabel pengeluaran. |
| 7 | Kolom `deleted_at` pada sembilan tabel. |
| 8 | Kolom `deleted_by` pada sembilan tabel. |
| 9 | Indeks `deleted_at` pada sembilan tabel. |
| 10 | Event `bersihkan_trash_30_hari`. |

Dua prosedur bantu, `bantani_tambah_kolom` dan `bantani_tambah_indeks`,
dibuat di awal dan dihapus kembali di akhir. MySQL tidak mengenal
`ADD COLUMN IF NOT EXISTS`, jadi pemeriksaannya dibungkus di situ supaya
isi berkasnya tetap terbaca.

### Hasil pengujian

Berkas ini diuji pada tiga keadaan sebelum dimasukkan ke repositori.

**Pemasangan baru.** `inventory_setup.sql` lalu `migrasi_lengkap.sql` pada
basis data kosong: berhasil, dan kolomnya cocok seluruhnya dengan basis data
yang sedang dipakai aplikasi.

**Dijalankan berulang.** `migrasi_lengkap.sql` dijalankan tiga kali berturut
pada basis data yang sama: 61 perintah berhasil tiap kali, tanpa satu pun
galat.

**Salinan data sungguhan.** Basis data `inventory` yang sedang dipakai
disalin utuh berikut isinya (12 tabel), lalu migrasinya dijalankan di
salinan itu. Hasilnya:

- jumlah baris tidak berubah di kedua belas tabel;
- tidak ada kolom yang bertambah maupun hilang;
- kedua prosedur bantu terhapus bersih;
- **sembilan indeks `deleted_at` ditambahkan**, karena basis data yang
  berjalan memang belum memilikinya;
- event `bersihkan_trash_30_hari` dibuat ulang dengan jadwal yang sama,
  yaitu setiap hari pukul 02:00.

Dua hal terakhir itulah satu-satunya perubahan yang akan terjadi bila
berkas ini dijalankan pada basis data yang sedang berjalan sekarang.

## Mengisi created_at baris lama

`migrasi_lengkap.sql` hanya menambahkan kolomnya, tidak menebak isinya. Akibatnya
baris pengeluaran yang sudah ada lebih dulu tidak punya waktu input yang benar,
dan di log Aktivitas Terkini tampil salah. Bentuk salahnya berbeda-beda
tergantung migrasi mana yang pernah dijalankan:

- Bila kolomnya ditambahkan oleh `created_at_expenses_migration.sql`, nilainya
  kosong (`NULL`), sehingga barisnya tampil tanpa waktu.
- Bila ditambahkan oleh `migrasi_lengkap.sql`, semua baris lama terisi jam saat
  migrasi itu berjalan, sehingga tampak seolah seluruh data diinput pada hari
  yang sama.

`isi_created_at_lama.sql` merapikan keduanya dengan mengisi `created_at` dari
tanggal transaksi masing-masing baris. Jamnya diisi 00:00 WIB, karena jam input
yang sebenarnya memang tidak pernah terekam.

```bash
mysql -u root -p inventory < database/isi_created_at_lama.sql
```

Untuk kasus kedua, variabel `@jam_migrasi` di bagian atas berkas harus diisi
lebih dulu dengan jam migrasi tersebut dalam UTC. Jamnya terlihat di kolom
Tanggal & Waktu pada dashboard, dan karena ditampilkan dalam WIB, kurangi
7 jam saat menuliskannya.

Yang disentuh hanya baris yang memenuhi syarat itu. Data yang diinput lewat
aplikasi, termasuk hasil impor Excel, punya `created_at` yang benar dan tidak
diubah, meskipun tanggal transaksinya berbeda jauh dari tanggal inputnya. Sebuah
cicilan tertanggal 5 Desember memang wajar baru diinput 21 Desember.

Di bagian akhir, definisi kolomnya diseragamkan menjadi
`TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP` pada keempat tabel, supaya baris
baru selalu punya waktu meski kodenya lupa mengisinya.

Skrip ini aman dijalankan ulang: setelah sekali jalan, tidak ada lagi baris yang
memenuhi syaratnya.

## Nilai uang desimal dan kolom Tempat

`desimal_dan_tempat.sql` menaikkan kolom uang di Expenses dari bilangan bulat
ke `DECIMAL(15,2)`, dan menambahkan kolom `tempat` pada `operasional` serta
`service`. Isinya sudah tercakup di `migrasi_lengkap.sql`, jadi berkas ini
hanya perlu dijalankan sendiri bila migrasi lengkapnya sudah pernah jalan
lebih dulu:

```bash
mysql -u root -p inventory < database/desimal_dan_tempat.sql
```

Tidak ada data yang hilang: menaikkan bilangan bulat ke `DECIMAL(15,2)` hanya
menambahkan `,00` di belakangnya. Aman dijalankan ulang, karena tipe kolomnya
diperiksa dulu dan hanya diubah bila memang belum sesuai.

Alasan memilih `DECIMAL` dan cara nilainya diperlakukan di aplikasi ada di
`docs/basis-data.md`.

## Berkas migrasi lama

Berkas-berkas berikut masih ada untuk keperluan riwayat. Isinya sudah tercakup
seluruhnya di `migrasi_lengkap.sql`, jadi tidak perlu dijalankan satu per satu
lagi:

- `created_by_migration.sql`
- `created_at_expenses_migration.sql`
- `password_resets_migration.sql`
- `soft_delete_privileges_migration.sql`
- `trash_retention.sql`
- `repair_legacy_inventory.sql`

## Pemecahan masalah

**"Unknown column 'created_by'"** atau galat *Unknown column* lain. Basis
datanya tertinggal; jalankan `migrasi_lengkap.sql`.

**Trash tidak pernah kosong sendiri.** Event scheduler MySQL kemungkinan
mati. Lihat bagian Trash di [basis-data.md](basis-data.md).

**"Data too long for column 'id_barang'"**. Kolomnya `VARCHAR(10)` pada basis
data yang berjalan. ID yang dibuat aplikasi sudah dipendekkan agar muat, tetapi
ID yang diimpor dari berkas Excel tetap harus mengikuti batas itu.

**Event scheduler tidak bisa dihidupkan di shared hosting.** Hapus event-nya,
lalu panggil isinya dari cron harian. Isi perintahnya bisa disalin dari bagian
10 `migrasi_lengkap.sql`.
