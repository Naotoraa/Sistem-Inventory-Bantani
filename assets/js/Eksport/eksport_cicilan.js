/* Export PDF Cicilan.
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
    let totalSen = 0;
    dataRows.forEach((tr) => {
      const sel = tr.querySelectorAll("td");
      if (sel.length >= 8) {
        // Dibaca lewat uangKeSen supaya koma desimalnya ikut terhitung.
        const totalBarisSen = uangKeSen(sel[6].innerText);
        totalSen += totalBarisSen;
        baris.push([
          sel[0].innerText.trim(),
          sel[1].innerText.trim(),
          sel[2].innerText.trim(),
          sel[3].innerText.trim(),
          sel[4].innerText.trim(),
          sel[5].innerText.trim(),
          "Rp. " + senKeTampil(totalBarisSen),
          sel[7].innerText.trim(),
        ]);
      }
    });

    if (!bantaniAdaData(baris)) return;

    bantaniCetakLaporan({
      judul: "LAPORAN CICILAN",
      berkas: "Laporan Cicilan",
      periode: periode.teks,
      berkasPeriode: periode.berkas,
      kolom: [
        { label: "No", lebar: 30 },
        { label: "No Cicilan", lebar: 84 },
        { label: "Nama Barang", rata: "left" },
        { label: "Tanggal", lebar: 80 },
        { label: "Pokok", lebar: 84 },
        { label: "Bunga", lebar: 80 },
        { label: "Total", lebar: 104 },
        { label: "Keterangan", lebar: 120, rata: "left" },
      ],
      baris: baris,
      total: { span: 6, nilai: "Rp. " + senKeTampil(totalSen) },
    });
  });
});
