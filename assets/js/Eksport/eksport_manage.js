/* Export PDF Stok Barang.
 *
 * Isinya hanya pengumpulan baris dari tabel yang sedang tampil; seluruh
 * tata letak Aurora Letterhead ada di assets/js/Eksport/laporan_template.js
 * supaya semua laporan seragam dan tidak ada gaya yang diulang di sini.
 */
document.addEventListener("DOMContentLoaded", function () {
  const tombol = document.querySelector(".pdf");
  if (!tombol) return;

  tombol.addEventListener("click", async function () {
    const periode = bantaniPeriodeLaporan();
    // Seluruh hasil penyaringan diambil, bukan hanya halaman yang
    // sedang tampil, supaya laporannya utuh.
    tombol.disabled = true;
    let dataRows;
    try {
      dataRows = await bantaniAmbilSemuaBaris("#tabel-data tr");
    } finally {
      tombol.disabled = false;
    }

    const baris = [];
    dataRows.forEach((tr) => {
      const sel = Array.from(tr.querySelectorAll("td"));
      if (sel.length >= 11) {
        baris.push(sel.map((td) => td.innerText.trim()));
      }
    });

    if (!bantaniAdaData(baris)) return;

    bantaniCetakLaporan({
      judul: "LAPORAN STOK BARANG",
      berkas: "Laporan Stok Barang",
      periode: periode.teks,
      berkasPeriode: periode.berkas,
      kolom: [
        { label: "No", lebar: 30 },
        { label: "ID Barang", lebar: 78 },
        { label: "Nama Barang", rata: "left" },
        { label: "Kategori", lebar: 92 },
        { label: "Stok Awal", lebar: 54 },
        { label: "Barang Masuk", lebar: 58 },
        { label: "Barang Keluar", lebar: 60 },
        { label: "Barang Migrasi", lebar: 62 },
        { label: "Barang Eror", lebar: 56 },
        { label: "Stok Akhir", lebar: 56 },
        { label: "Satuan", lebar: 50 },
      ],
      baris: baris,
      total: null,
    });
  });
});
