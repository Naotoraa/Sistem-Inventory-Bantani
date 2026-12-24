/**
 * Pembantu nilai uang untuk modul Expenses.
 *
 * Padanan sisi peramban dari config/uang.php, dan sengaja dibuat berperilaku
 * sama persis: format Indonesia dengan titik ribuan dan koma desimal, dua
 * angka di belakang koma, serta perhitungan dalam satuan sen memakai
 * bilangan bulat.
 *
 * Satuan sen dipakai karena bilangan pecahan biner tidak bisa menyimpan 0,1
 * secara tepat: 0.1 * 3 di JavaScript menghasilkan 0.30000000000000004.
 * Untuk uang, selisih sekecil itu pun tidak bisa diterima.
 *
 * Angka aman JavaScript mencapai sekitar 9 kuadriliun sen, yaitu 90 triliun
 * rupiah, jauh di atas kebutuhan aplikasi ini.
 *
 * Hasil di sini hanya untuk tampilan dan kenyamanan mengetik. Nilai yang
 * benar-benar disimpan selalu dihitung ulang di server, karena isian yang
 * readonly tetap bisa diubah dari luar halaman.
 */

/** Jumlah angka di belakang koma, disamakan dengan APP_UANG_DESIMAL di PHP. */
const UANG_DESIMAL = 2;

/**
 * Membaca teks berformat Indonesia menjadi bilangan bulat satuan sen.
 *
 *   "1.500.000,50" -> 150000050
 *   "Rp 20.000"    -> 2000000
 *   ""             -> 0
 */
function uangKeSen(teks) {
  if (teks === null || teks === undefined) return 0;

  let bersih = String(teks)
    .replace(/rp\.?/gi, "")
    .replace(/[\s\u00A0]/g, "");

  const negatif = bersih.startsWith("-");
  if (negatif) bersih = bersih.slice(1);

  // Titik selalu ribuan di sini, koma selalu desimal. Isian di halaman ini
  // memang hanya menerima bentuk itu, karena formatRupiah di bawah yang
  // mengatur apa yang boleh terketik.
  const bagian = bersih.split(",");
  const bulat = (bagian[0] || "").replace(/\D/g, "");
  const pecahan = (bagian[1] || "").replace(/\D/g, "");

  if (bulat === "" && pecahan === "") return 0;

  const sen =
    (parseInt(bulat || "0", 10) || 0) * 100 +
    (parseInt((pecahan + "00").slice(0, UANG_DESIMAL), 10) || 0);

  return negatif ? -sen : sen;
}

/**
 * Mengubah satuan sen menjadi teks berformat Indonesia lengkap dengan dua
 * angka di belakang koma.
 */
function senKeTampil(sen) {
  const negatif = sen < 0;
  sen = Math.abs(sen);

  const bulat = Math.floor(sen / 100)
    .toString()
    .replace(/\B(?=(\d{3})+(?!\d))/g, ".");
  // Kembaran dari app_uang_tampil() di config/uang.php: desimal hanya muncul
  // kalau memang ada isinya, jadi nilai bulat tampil sebagai 55.000 saja.
  const sisa = sen % 100;
  if (sisa === 0) {
    return (negatif ? "-" : "") + bulat;
  }

  const pecahan = String(sisa).padStart(UANG_DESIMAL, "0");

  return (negatif ? "-" : "") + bulat + "," + pecahan;
}

/**
 * Merapikan isian uang sembari diketik: titik ribuan dipasang otomatis, dan
 * koma desimal dibatasi satu dengan paling banyak dua angka di belakangnya.
 *
 * Koma di ujung sengaja dibiarkan, supaya orang yang baru mengetik
 * "20.000," tidak langsung kehilangan komanya sebelum sempat melanjutkan.
 */
function formatRupiah(input) {
  const nilaiAwal = input.value;

  // Hanya angka dan koma yang dipertahankan; titik dibuang karena akan
  // dipasang ulang sebagai pemisah ribuan.
  let bersih = nilaiAwal.replace(/[^\d,]/g, "");

  // Koma kedua dan seterusnya diabaikan.
  const potong = bersih.split(",");
  let bulat = potong.shift().replace(/\D/g, "");
  let pecahan = potong.join("").replace(/\D/g, "").slice(0, UANG_DESIMAL);

  const adaKoma = bersih.includes(",");

  bulat = bulat.replace(/^0+(?=\d)/, "");
  const bulatTampil = bulat.replace(/\B(?=(\d{3})+(?!\d))/g, ".");

  let hasil = bulatTampil;
  if (adaKoma) hasil += "," + pecahan;

  if (hasil !== nilaiAwal) {
    // Kursor dijaga tetap di ujung kanan. Isian ini selalu diketik dari
    // kanan ke kiri seperti kalkulator, jadi tidak perlu rumit.
    input.value = hasil;
  }
}

/**
 * Menghitung Jumlah Total pada Biaya Operasional: qty dikali harga satuan.
 * Perkaliannya dilakukan dalam satuan sen supaya tepat sampai angka
 * terakhir.
 */
function hitungJumlah() {
  const isianQty = document.getElementById("qty");
  const isianHarga = document.getElementById("harga");
  const isianJumlah = document.getElementById("jumlah");
  if (!isianQty || !isianHarga || !isianJumlah) return;

  const qty = parseInt(String(isianQty.value).replace(/\D/g, ""), 10) || 0;
  isianJumlah.value = senKeTampil(uangKeSen(isianHarga.value) * qty);
}

/**
 * Menghitung Total Cicilan: pokok ditambah bunga, juga dalam satuan sen.
 */
function hitungTotal() {
  const pokok = document.getElementById("pokok");
  const bunga = document.getElementById("bunga");
  const total = document.getElementById("total");
  if (!pokok || !bunga || !total) return;

  total.value = senKeTampil(uangKeSen(pokok.value) + uangKeSen(bunga.value));
}
