/* Export PDF Biaya Operasional.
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
    let totalSen = 0;
    dataRows.forEach((tr) => {
      const sel = tr.querySelectorAll("td");
      if (sel.length >= 10) {
        // Dijumlahkan dalam satuan sen lewat uangKeSen, bukan parseInt
        // setelah membuang semua non-angka. Cara lama membaca "20.000,50"
        // sebagai 2000050, yaitu seratus kali lipat dari yang benar.
        totalSen += uangKeSen(sel[8].innerText);
        baris.push([
          sel[0].innerText.trim(),
          sel[1].innerText.trim(),
          sel[2].innerText.trim(),
          sel[3].innerText.trim(),
          sel[4].innerText.trim(),
          sel[5].innerText.trim(),
          sel[6].innerText.trim(),
          sel[7].innerText.trim(),
          sel[8].innerText.trim(),
          sel[9].innerText.trim(),
        ]);
      }
    });

    if (!bantaniAdaData(baris)) return;

    bantaniCetakLaporan({
      judul: "LAPORAN BIAYA OPERASIONAL",
      berkas: "Laporan Operasional",
      periode: periode.teks,
      berkasPeriode: periode.berkas,
      kolom: [
        { label: "No", lebar: 30 },
        { label: "SKU", lebar: 80 },
        { label: "Tanggal", lebar: 76 },
        { label: "Nama", rata: "left" },
        { label: "QTY", lebar: 40 },
        { label: "Satuan", lebar: 50 },
        { label: "Tempat", lebar: 56 },
        { label: "Harga", lebar: 80 },
        { label: "Jumlah", lebar: 104 },
        { label: "Keterangan", lebar: 100, rata: "left" },
      ],
      baris: baris,
      total: { span: 8, nilai: "Rp. " + senKeTampil(totalSen) },
    });
  });
});
