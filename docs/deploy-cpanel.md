# Panduan Deploy ke cPanel

Dokumen ini ditujukan untuk pemegang akses cPanel `inventory.bantani.net.id`.
Seluruh langkahnya dikerjakan dari antarmuka cPanel, tidak perlu SSH.

Perkiraan waktu: 15 menit.

- **Repositori:** <https://github.com/Naotoraa/Sistem-Inventory-Bantani>
  (publik, jadi tidak perlu kredensial apa pun untuk menariknya)
- **Branch yang dipakai:** `main`

---

## Latar belakang singkat

Aplikasinya sudah pernah terpasang di subdomain itu, tetapi versinya
tertinggal jauh. Deploy lewat cPanel selama ini selalu melaporkan sukses
padahal tidak menyalin apa pun, karena repositorinya **belum punya berkas
`.cpanel.yml`**. Tanpa berkas itu, tombol *Deploy HEAD Commit* tidak punya
perintah untuk dijalankan, dan cPanel tetap menganggapnya berhasil.

Berkas itu sekarang sudah ada di repositori, jadi deploy berikutnya akan
benar-benar menyalin berkas.

---

## Langkah 1 — Catat document root subdomain

cPanel → **Domains**. Cari `inventory.bantani.net.id`, lihat kolom
**Document Root**, lalu catat nilainya.

Berkas `.cpanel.yml` saat ini menyalin ke:

```
$HOME/inventory.bantani.net.id
```

**Kalau document root yang tertulis berbeda**, hentikan di sini dan kabari
pengirim dokumen ini dengan path persisnya. Satu baris di `.cpanel.yml`
perlu disesuaikan lebih dulu, kalau tidak berkasnya akan tersalin ke folder
yang salah.

## Langkah 2 — Siapkan repositori

cPanel → **Git™ Version Control**.

### Bila daftarnya sudah memuat repositori proyek ini

Klik **Manage**, lalu periksa **Repository Path**.

> Path itu **tidak boleh sama** dengan document root pada Langkah 1.
> Tugas `.cpanel.yml` adalah menyalin dari folder repositori ke document
> root; kalau keduanya satu folder, deploy akan berhenti sendiri dengan
> pesan galat. Bila ternyata sama, hapus repositori itu dari daftar (ini
> tidak menghapus berkas web yang sedang jalan), lalu buat ulang mengikuti
> petunjuk di bawah.

### Bila belum ada

Klik **Create**, lalu isi:

| Kolom | Nilai |
|---|---|
| Clone a Repository | aktifkan |
| Clone URL | `https://github.com/Naotoraa/Sistem-Inventory-Bantani.git` |
| Repository Path | `repositories/bantani` |
| Repository Name | `Bantani Inventory` |

Klik **Create**. cPanel akan mengunduh repositorinya.

## Langkah 3 — Tarik commit terbaru dan pilih branch

Masih di Git Version Control → **Manage** → tab **Pull or Deploy**.

1. Pastikan **Checked-Out Branch** adalah `main`. Bila bukan, ganti dulu.
2. Klik **Update from Remote**.

Commit terbaru yang seharusnya muncul diawali `d9fc4f3` atau yang lebih
baru.

## Langkah 4 — Deploy

Di halaman yang sama, klik **Deploy HEAD Commit**.

Buka tab **Deployment History** untuk melihat hasilnya. Bila gagal, salin
pesan galat yang tampil di situ dan kirimkan — pesan itulah yang dibutuhkan
untuk memperbaikinya.

## Langkah 5 — Jalankan migrasi basis data

**Langkah ini tidak boleh dilewat.** Versi baru memakai beberapa kolom yang
belum ada di basis data lama. Tanpa migrasi, setiap halaman akan menampilkan
galat *Unknown column*.

1. cPanel → **phpMyAdmin**.
2. Pilih basis data aplikasi di panel kiri.
3. Buka tab **SQL**.
4. Tempel seluruh isi berkas `database/migrasi_lengkap.sql` dari
   repositori, lalu klik **Go**.

Skrip itu hanya menambah kolom, indeks dan satu event terjadwal. Tidak ada
perintah hapus di dalamnya, tidak ada data yang hilang, dan aman dijalankan
berulang kali.

Hasil yang benar diakhiri baris `Migrasi selesai.`

### Menghidupkan penjadwal event

Fitur Trash membersihkan dirinya sendiri setelah 30 hari lewat MySQL EVENT.
Event itu hanya berjalan bila penjadwalnya hidup. Periksa di tab SQL:

```sql
SHOW VARIABLES LIKE 'event_scheduler';
```

Bila hasilnya `OFF`, pada hosting bersama biasanya pengguna tidak bisa
menghidupkannya sendiri; perlu diminta ke penyedia hosting. Selama mati,
aplikasinya tetap berjalan normal, hanya isi Trash tidak terhapus otomatis.

## Langkah 6 — Siapkan konfigurasi email

Berkas `config/mail_config.php` sengaja tidak disertakan di repositori
karena memuat kata sandi SMTP, jadi tidak ikut ter-deploy.

cPanel → **File Manager**, masuk ke document root → folder `config`:

1. Salin `mail_config.example.php` menjadi `mail_config.php`.
2. Sunting, isi `username` dan `password` dengan akun Gmail pengirim.
   Untuk Gmail, `password` diisi **App Password** 16 karakter, bukan kata
   sandi akun.

Tanpa berkas ini, hanya fitur lupa kata sandi yang tidak berfungsi. Bagian
lain aplikasi tetap normal.

## Langkah 6b — Unggah foto pengguna (sekali saja)

Foto barang dan foto profil tidak ikut ter-deploy lewat Git. Folder
unggahannya sengaja dikecualikan dari repositori karena isinya data
pengguna sedangkan repositorinya publik. Akibatnya, setelah deploy
pertama semua foto barang tampil sebagai logo Bantani.

Pengirim dokumen ini menyertakan berkas `foto_untuk_hosting.zip`.
Lewat **File Manager**:

1. Unggah zip itu, lalu ekstrak.
2. Pindahkan **isi** tiap foldernya, bukan foldernya:

   | Dari | Ke |
   |---|---|
   | `Inventory_uploads/` | `<document root>/pages/Inventory/uploads/` |
   | `uploads_profile/` | `<document root>/pages/uploads/profile/` |
   | `Setting_uploads/` | `<document root>/pages/Setting/uploads/` |

3. Pastikan izin folder `755` dan berkas `644`.
4. Hapus zip dan folder hasil ekstraknya.

Cukup sekali. Deploy berikutnya tidak akan menghapusnya, karena proses
deploy memang tidak menyentuh folder unggahan.

## Langkah 7 — Periksa hasilnya

Buka <https://inventory.bantani.net.id>. Tandanya berhasil:

- Halaman login punya kotak centang **"Ingat saya"** (versi lama tidak punya).
- Membuka <https://inventory.bantani.net.id/assets/vendor/bootstrap/bootstrap.min.css>
  memberi berkas CSS, bukan halaman 404.
- Membuka <https://inventory.bantani.net.id/vendor/autoload.php>
  memberi **404**, karena folder lama itu memang dihapus saat deploy.
- Masuk ke aplikasi, lalu buka Dashboard, Manage Stok dan Expenses. Tidak
  boleh ada pesan galat berwarna di bagian atas halaman.

---

## Yang dilakukan dan tidak dilakukan deploy ini

**Tidak disentuh sama sekali:**

- Folder unggahan: `pages/Inventory/uploads`, `pages/uploads/profile`,
  `pages/Setting/uploads`. Isinya foto pengguna dan tidak ada di
  repositori.
- `config/mail_config.php`. Folder `config` hanya ditimpa isinya, tidak
  dihapus lebih dulu.
- Basis data. Deploy hanya menyalin berkas.

**Dihapus dari server:**

- `vendor/` — paket Composer yang tidak pernah dipakai kode aplikasi,
  sekitar 660 MB.
- `hash_password.php` — mencetak hash kata sandi dan bisa diakses dari
  peramban.
- `tests/`, `Blackbox.txt`, `pages/Setting/restore.php`, dan folder `db/`.
- Isi `assets/` dihapus lebih dulu sebelum disalin ulang, supaya berkas
  lama yang tidak dipakai tidak tertinggal. Tidak ada data pengguna di sana.

---

## Bila terjadi masalah

**Deploy gagal dengan pesan soal `test` atau folder sama.** Repositori dan
document root berada di folder yang sama. Lihat Langkah 2.

**Deploy sukses tetapi tampilan tetap lama.** Muat ulang dengan
<kbd>Ctrl</kbd>+<kbd>F5</kbd>. Bila masih sama, periksa
**Document Root** pada Langkah 1 — berkasnya kemungkinan tersalin ke folder
yang bukan dibaca subdomain itu.

**Halaman kosong atau galat 500.** Buka cPanel → **Errors** untuk melihat
pesan aslinya. Penyebab paling umum adalah Langkah 5 yang terlewat.

**Galat *Unknown column*.** Langkah 5 belum dijalankan.

**Semua halaman mati dengan *Failed opening required settings.php*.**
Berkas `settings.php` tidak tersalin. Pastikan deploy pada Langkah 4
benar-benar berjalan, bukan sekadar melaporkan sukses.
