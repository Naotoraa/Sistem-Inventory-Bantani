/* Export PDF Biaya Service.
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
      dataRows = await bantaniAmbilSemuaBaris("#Table tbody tr");
    } finally {
      tombol.disabled = false;
    }

    const baris = [];
    let totalSen = 0;
    dataRows.forEach((tr) => {
      const sel = tr.querySelectorAll("td");
      if (sel.length >= 7) {
        // Dibaca lewat uangKeSen supaya koma desimalnya ikut terhitung.
        // parseInt setelah membuang non-angka membaca "150.000,25" sebagai
        // 15000025, yaitu seratus kali lipat dari yang benar.
        const biayaSen = uangKeSen(sel[6].textContent);
        totalSen += biayaSen;
        baris.push([
          sel[0].textContent.trim(),
          sel[1].textContent.trim(),
          sel[2].textContent.trim(),
          sel[3].textContent.trim(),
          sel[4].textContent.trim(),
          sel[5].textContent.trim(),
          "Rp. " + senKeTampil(biayaSen),
        ]);
      }
    });

    if (!bantaniAdaData(baris)) return;

    bantaniCetakLaporan({
      judul: "LAPORAN BIAYA SERVICE",
      berkas: "Laporan Biaya Service",
      periode: periode.teks,
      berkasPeriode: periode.berkas,
      kolom: [
        { label: "No", lebar: 34 },
        { label: "ID Service", lebar: 96 },
        { label: "Nama Barang", rata: "left" },
        { label: "Tempat", lebar: 60 },
        { label: "Keterangan", lebar: 160, rata: "left" },
        { label: "Tanggal", lebar: 90 },
        { label: "Biaya", lebar: 108 },
      ],
      baris: baris,
      total: { span: 6, nilai: "Rp. " + senKeTampil(totalSen) },
    });
  });
});
