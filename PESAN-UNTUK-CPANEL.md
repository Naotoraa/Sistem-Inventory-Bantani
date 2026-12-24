# Permintaan tindakan di cPanel — inventory.bantani.net.id

Halo, ada lima hal yang perlu dijalankan di cPanel. Urutannya penting, jadi
mohon dikerjakan dari atas ke bawah. Setiap langkah ada cara memastikannya
berhasil, dan kalau ada yang gagal mohon berhenti di situ lalu kabari saya
beserta pesan galatnya.

Repositori: `https://github.com/Naotoraa/Sistem-Inventory-Bantani`
Cabang: `main`
Document root: `/home/u3243493/public_html/inventory.bantani.net.id`
Basis data: `u3243493_inventory`

---

## Langkah 1 — Simpan `.htaccess` yang sekarang ada

**Kerjakan ini lebih dulu.** Tanpa langkah ini, Langkah 2 akan gagal dengan
pesan:

```
error: The following untracked working tree files would be overwritten by
merge: .htaccess
```

Di document root ada berkas `.htaccess` yang bukan berasal dari repositori.
Git menolak menimpanya, dan itu memang benar. Berkas itu **jangan dihapus**,
cukup diganti nama.

**Lewat Terminal cPanel:**

```
cd /home/u3243493/public_html/inventory.bantani.net.id
mv .htaccess .htaccess.sebelum-git
```

**Atau lewat File Manager:** masuk ke folder di atas, aktifkan
*Settings → Show Hidden Files (dotfiles)*, klik kanan `.htaccess`, pilih
**Rename**, ubah menjadi `.htaccess.sebelum-git`.

**Mohon kirimkan isi berkas `.htaccess.sebelum-git` itu ke saya.** Biasanya
pendek, beberapa baris saja. Isinya saya butuhkan karena cPanel kadang
menaruh baris pemilih versi PHP di situ, dan kalau baris itu hilang,
situsnya bisa berhenti bekerja. Kalau ada, akan saya gabungkan supaya tidak
ada yang hilang.

---

## Langkah 2 — Tarik dan pasang versi terbaru

Di **Git Version Control**, pada repositori ini:

1. Klik **Update from Remote** — ini menarik commit terbaru dari GitHub.
2. Baru klik **Deploy HEAD Commit**.

Urutannya tidak boleh dibalik. Kalau langsung Deploy tanpa Update, yang
terpasang adalah commit lama yang sudah ada di sana, dan hasilnya akan
terlihat seolah deploy-nya tidak berpengaruh sama sekali.

### Memastikan berhasil

Buka alamat ini di peramban:

```
https://inventory.bantani.net.id/partials/footer.html
```

Kalau isinya **tidak** memuat tulisan `/Gudang/`, berarti versi terbarunya
sudah masuk. Kalau masih ada, Update from Remote-nya belum terjadi.

Lalu buka beberapa halaman ini dan pastikan tampilannya rapi, bukan tulisan
polos tanpa warna:

- `https://inventory.bantani.net.id/pages/Expenses/operasional.php`
- `https://inventory.bantani.net.id/pages/Inventory/manage_stok.php`
- `https://inventory.bantani.net.id/pages/Inventory/barang_keluar.php`

Halaman Barang Keluar sebelumnya mati dengan pesan `FUNCTION
u3243493_inventory.ANY_VALUE does not exist`. Setelah langkah ini seharusnya
sudah terbuka normal.

### Kalau situsnya justru rusak setelah ini

Kembalikan berkas Langkah 1:

```
cd /home/u3243493/public_html/inventory.bantani.net.id
mv .htaccess .htaccess.dari-git
mv .htaccess.sebelum-git .htaccess
```

Lalu kabari saya. Situsnya akan kembali seperti semula.

---

## Langkah 3 — Cadangkan basis data

**Jangan lewati langkah ini.** Dua langkah berikutnya mengubah isi basis
data, dan cadangan ini satu-satunya jalan kembali kalau ada yang meleset.

Lewat **phpMyAdmin**: pilih basis data `u3243493_inventory`, buka tab
**Export**, metode **Quick**, format **SQL**, lalu **Go**. Simpan berkasnya.

Atau lewat **Terminal**:

```
cd ~
mysqldump -u u3243493_USERNAME -p u3243493_inventory > cadangan_sebelum_desimal.sql
```

Ganti `u3243493_USERNAME` dengan nama pengguna basis datanya. Kata sandinya
akan diminta setelah Enter — **jangan tulis kata sandi di perintahnya**, dan
jangan kirimkan kata sandi itu ke saya; saya tidak membutuhkannya.

Mohon pastikan ukuran berkas cadangannya tidak nol sebelum lanjut.

---

## Langkah 4 — Jalankan migrasi nilai desimal dan kolom Tempat

Berkasnya sudah ikut terpasang di Langkah 2, ada di:

```
/home/u3243493/public_html/inventory.bantani.net.id/database/desimal_dan_tempat.sql
```

**Lewat phpMyAdmin:** pilih basis data `u3243493_inventory`, buka tab
**Import**, pilih berkas di atas lewat *Browse*, lalu **Go**. Kalau tombol
Browse tidak bisa menjangkau folder itu, unduh dulu berkasnya lewat File
Manager, baru diunggah di Import.

**Atau lewat Terminal:**

```
cd /home/u3243493/public_html/inventory.bantani.net.id
mysql -u u3243493_USERNAME -p u3243493_inventory < database/desimal_dan_tempat.sql
```

Skrip ini menaikkan kolom uang di menu Expenses supaya bisa menyimpan angka
di belakang koma, dan menambahkan kolom Tempat. Tidak ada data yang hilang:
angka yang sudah ada hanya bertambah `,00` di belakangnya. Aman juga kalau
tidak sengaja terjalankan dua kali.

### Memastikan berhasil

Di akhir, skripnya menampilkan tabel hasil. Yang benar terlihat seperti ini:

| tabel | kolom | tipe |
| --- | --- | --- |
| cicilan | bunga_cicilan | decimal(15,2) |
| cicilan | pokok_cicilan | decimal(15,2) |
| cicilan | total_cicilan | decimal(15,2) |
| operasional | harga | decimal(15,2) |
| operasional | jumlah | decimal(15,2) |
| operasional | tempat | varchar(10) |
| service | biaya_service | decimal(15,2) |
| service | tempat | varchar(10) |
| utilitas | biaya | decimal(15,2) |

Kalau masih ada yang tertulis `bigint` atau `int`, berarti ada yang belum
jalan — mohon kabari saya.

---

## Langkah 5 — Isi tanggal pada data lama

Ini memperbaiki tampilan yang keliru di **Aktivitas Terkini** pada dashboard,
di mana seluruh data pengeluaran lama tertulis diinput pada satu hari yang
sama, yaitu jam saat migrasi sebelumnya dijalankan.

Berkasnya:

```
/home/u3243493/public_html/inventory.bantani.net.id/database/isi_created_at_lama.sql
```

**Ada satu hal yang harus diisi dulu sebelum dijalankan.** Buka berkas itu di
File Manager (klik kanan → *Edit*), cari baris:

```sql
SET @jam_migrasi = NULL;
```

Isi dengan jam yang tertulis seragam di dashboard, **dikurangi 7 jam**.
Dashboard menampilkan Waktu Indonesia Barat, sedangkan basis data menyimpan
dalam UTC.

Contoh: kalau di dashboard semua baris tertulis `22 Des 2026, 22:50`, maka
barisnya menjadi:

```sql
SET @jam_migrasi = '2026-12-22 15:50:00';
```

Kalau ragu jamnya berapa, **biarkan `NULL` saja**. Skripnya tetap aman
dijalankan, hanya saja baris yang tercap jam migrasi tidak ikut diperbaiki,
dan kita bisa ulangi nanti.

Setelah disimpan, jalankan seperti Langkah 4 (Import di phpMyAdmin, atau
`mysql -u ... < database/isi_created_at_lama.sql` di Terminal).

### Memastikan berhasil

Di akhir skripnya menampilkan kolom `masih_kosong` untuk empat tabel.
Semuanya harus **0**.

Lalu buka dashboard dan lihat tabel Aktivitas Terkini — tanggal pengeluaran
lama seharusnya sudah tersebar sesuai tanggal transaksinya masing-masing,
tidak lagi seragam di satu hari.

---

## Langkah 6 — Unggah foto pengguna

Ada 61 berkas foto yang tidak ikut masuk repositori, jadi harus diunggah
manual sekali ini saja. Folder unggahan sengaja dikecualikan dari Git karena
isinya data pengguna sedangkan repositorinya publik. Setelah terunggah,
deploy berikutnya tidak akan menghapusnya — proses deploy memang tidak
menyentuh folder unggahan.

Berkas `foto_untuk_hosting.zip` (sekitar 2 MB) dikirim terpisah.

**Nama folder di dalam zip sengaja dibuat datar, jadi tidak bisa langsung
diekstrak di tempat.** Isi tiap folder perlu dipindahkan ke tujuannya:

| Folder di dalam zip | Tujuan, dihitung dari document root | Jumlah |
| --- | --- | --- |
| `Inventory_uploads/` | `pages/Inventory/uploads/` | 54 berkas |
| `uploads_profile/` | `pages/uploads/profile/` | 5 berkas |
| `Setting_uploads/profile/` | `pages/Setting/uploads/profile/` | 2 berkas |

Yang dipindahkan **isi** foldernya, bukan foldernya. Ketiga folder tujuan
sudah ada dan mungkin sudah berisi; isinya jangan dihapus, cukup ditambahkan.

### Cara lewat File Manager

1. Unggah zip-nya ke document root, klik kanan → **Extract**.
2. Buka folder `Inventory_uploads`, pilih semua isinya (*Select All*), klik
   **Move**, lalu isi tujuannya:
   `/home/u3243493/public_html/inventory.bantani.net.id/pages/Inventory/uploads`
3. Ulangi untuk dua folder sisanya sesuai tabel di atas.
4. Hapus zip-nya dan ketiga folder kosong yang tersisa.

### Atau lewat Terminal, lebih singkat

```
cd /home/u3243493/public_html/inventory.bantani.net.id
unzip -o ~/foto_untuk_hosting.zip -d /tmp/foto_bantani
cp -R /tmp/foto_bantani/Inventory_uploads/.       pages/Inventory/uploads/
cp -R /tmp/foto_bantani/uploads_profile/.         pages/uploads/profile/
cp -R /tmp/foto_bantani/Setting_uploads/profile/. pages/Setting/uploads/profile/
rm -rf /tmp/foto_bantani
```

Sesuaikan `~/foto_untuk_hosting.zip` dengan tempat zip-nya diunggah. Titik di
ujung jalur sumber itu penting: artinya "isi folder ini", bukan foldernya.

### Setelah itu, pastikan izinnya

```
cd /home/u3243493/public_html/inventory.bantani.net.id
find pages/Inventory/uploads pages/uploads/profile pages/Setting/uploads -type d -exec chmod 755 {} \;
find pages/Inventory/uploads pages/uploads/profile pages/Setting/uploads -type f -exec chmod 644 {} \;
```

Mohon jangan mengubah nama berkasnya sama sekali, termasuk spasi dan huruf
besar-kecilnya. Nama itulah yang tercatat di basis data, dan server hosting
membedakan huruf besar-kecil sedangkan komputer Windows tidak.

### Memastikan berhasil

Jumlah berkasnya harus pas:

```
cd /home/u3243493/public_html/inventory.bantani.net.id
ls -1 pages/Inventory/uploads | wc -l          # harus 54 atau lebih
ls -1 pages/uploads/profile | wc -l            # harus 5 atau lebih
ls -1 pages/Setting/uploads/profile | wc -l    # harus 2 atau lebih
```

Lalu buka halaman Manage Stok dan Pengaturan. Foto barang dan foto profil
seharusnya sudah tampil, tidak lagi diganti logo.

---

## Ringkasan yang perlu dikabarkan balik

1. Isi berkas `.htaccess.sebelum-git` dari Langkah 1.
2. Apakah `footer.html` sudah tidak memuat `/Gudang/`.
3. Tabel hasil dari Langkah 4.
4. Angka `masih_kosong` dari Langkah 5.
5. Pesan galat mana pun yang muncul, disalin apa adanya.

Terima kasih banyak atas bantuannya.
