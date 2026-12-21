/* Satu sumber keterangan periode untuk semua tombol export.
 *
 * Sebelumnya tiap skrip export mencari elemen dengan id "bulan" yang sudah
 * tidak ada lagi di halaman mana pun, sehingga pencariannya selalu kosong dan
 * tombolnya selalu menolak dengan pesan "Periode belum dipilih". Di sini
 * nilainya dibaca dari toolbar filter yang sedang dipakai, dan halaman yang
 * memang tidak punya penyaring periode cukup memberi keterangan apa adanya.
 */
window.bantaniPeriodeLaporan = function () {
  const toolbar = document.querySelector(".bantani-toolbar");
  const nilai = (nama) => {
    const el = toolbar ? toolbar.querySelector('[name="' + nama + '"]') : null;
    return el && el.value ? el.value.trim() : "";
  };

  // Halaman yang tidak lagi punya kontrol bulan tetap bisa punya periode
  // bawaan di sisi PHP; nilainya dititipkan lewat atribut pada toolbar supaya
  // keterangan di laporan tidak berbeda dengan data yang tercetak.
  const bulan = nilai("bulan") || (toolbar ? toolbar.dataset.periodeBawaan || "" : "");
  const dari = nilai("tgl_dari");
  const sampai = nilai("tgl_sampai");

  const namaBulan = [
    "Januari", "Februari", "Maret", "April", "Mei", "Juni",
    "Juli", "Agustus", "September", "Oktober", "November", "Desember",
  ];

  // Rentang tanggal menang atas bulan, sama seperti aturan di sisi PHP.
  let teks = "Semua Periode";
  if (dari || sampai) {
    teks = (dari || "...") + " s/d " + (sampai || "...");
  } else if (bulan) {
    const [tahun, bln] = bulan.split("-");
    teks = namaBulan[parseInt(bln, 10) - 1] + " " + tahun;
  }

  return {
    bulan: bulan,
    dari: dari,
    sampai: sampai,
    teks: teks,
    berkas: teks.replace(/\s*\/\s*/g, "-").replace(/\s+/g, "_"),
  };
};
