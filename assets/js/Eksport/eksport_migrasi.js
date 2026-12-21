/* Export PDF Laporan Barang Migrasi.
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
      dataRows = await bantaniAmbilSemuaBaris("table tbody tr");
    } finally {
      tombol.disabled = false;
    }

    const baris = [];
    dataRows.forEach((tr) => {
      const sel = tr.querySelectorAll("td");
      if (sel.length >= 8) {
        baris.push([
          sel[0].innerText.trim(),
          sel[1].innerText.trim(),
          sel[2].innerText.trim(),
          sel[3].innerText.trim(),
          sel[4].innerText.trim(),
          sel[5].innerText.trim(),
          sel[6].innerText.trim(),
          sel[7].innerText.trim(),
        ]);
      }
    });

    if (!bantaniAdaData(baris)) return;

    bantaniCetakLaporan({
      judul: "LAPORAN BARANG MIGRASI",
      berkas: "Laporan Barang Migrasi",
      periode: periode.teks,
      berkasPeriode: periode.berkas,
      kolom: [
        { label: "No", lebar: 34 },
        { label: "ID Barang", lebar: 88 },
        { label: "Nama Barang", rata: "left" },
        { label: "Kategori", lebar: 100 },
        { label: "QTY", lebar: 44 },
        { label: "Satuan", lebar: 52 },
        { label: "Keterangan", lebar: 130, rata: "left" },
        { label: "Tanggal", lebar: 84 },
      ],
      baris: baris,
      total: null,
    });
  });
});
