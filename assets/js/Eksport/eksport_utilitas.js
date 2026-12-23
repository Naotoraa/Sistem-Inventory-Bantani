/* Export PDF Biaya Utilitas.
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
      if (sel.length >= 6) {
        // Dibaca lewat uangKeSen supaya koma desimalnya ikut terhitung.
        totalSen += uangKeSen(sel[4].innerText);
        baris.push([
          sel[0].innerText.trim(),
          sel[1].innerText.trim(),
          sel[2].innerText.trim(),
          sel[3].innerText.trim(),
          sel[4].innerText.trim(),
          sel[5].innerText.trim(),
        ]);
      }
    });

    if (!bantaniAdaData(baris)) return;

    bantaniCetakLaporan({
      judul: "LAPORAN BIAYA UTILITAS",
      berkas: "Laporan Utilitas",
      periode: periode.teks,
      berkasPeriode: periode.berkas,
      kolom: [
        { label: "No", lebar: 34 },
        { label: "ID Utilitas", lebar: 100 },
        { label: "Pembayaran", rata: "left" },
        { label: "Tanggal", lebar: 90 },
        { label: "Biaya", lebar: 108 },
        { label: "Keterangan", lebar: 150, rata: "left" },
      ],
      baris: baris,
      total: { span: 4, nilai: "Rp. " + senKeTampil(totalSen) },
    });
  });
});
