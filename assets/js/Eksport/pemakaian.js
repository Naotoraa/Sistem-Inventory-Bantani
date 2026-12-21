/* Export PDF Pemakaian Barang.
 *
 * Isinya hanya pengumpulan baris dari tabel yang sedang tampil; seluruh
 * tata letak Aurora Letterhead ada di assets/js/Eksport/laporan_template.js
 * supaya semua laporan seragam dan tidak ada gaya yang diulang di sini.
 */
document.addEventListener("DOMContentLoaded", function () {
  const tombol = document.querySelector("#pemakaian");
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

    // Baris dengan ID barang sama digabung supaya laporannya satu baris
    // per barang, seperti perilaku sebelumnya.
    const gabungan = {};
    const urutan = [];
    let totalJumlah = 0;
    dataRows.forEach((tr) => {
      const sel = tr.querySelectorAll("td");
      if (sel.length >= 6) {
        const id = sel[1].innerText.trim();
        const jumlah = parseInt(sel[4].innerText.replace(/[^0-9]/g, ""), 10) || 0;
        totalJumlah += jumlah;
        if (gabungan[id]) {
          gabungan[id].jumlah += jumlah;
        } else {
          gabungan[id] = {
            nama: sel[2].innerText.trim(),
            jumlah: jumlah,
            satuan: sel[5].innerText.trim(),
          };
          urutan.push(id);
        }
      }
    });

    const baris = urutan.map((id, i) => [
      String(i + 1),
      id,
      gabungan[id].nama,
      gabungan[id].jumlah.toLocaleString("id-ID"),
      gabungan[id].satuan,
    ]);

    if (!bantaniAdaData(baris)) return;

    bantaniCetakLaporan({
      judul: "LAPORAN PEMAKAIAN BARANG (BARANG KELUAR)",
      berkas: "Laporan Pemakaian",
      periode: periode.teks,
      berkasPeriode: periode.berkas,
      kolom: [
        { label: "No", lebar: 40 },
        { label: "ID Barang", lebar: 110 },
        { label: "Nama Barang", rata: "left" },
        { label: "Jumlah", lebar: 90 },
        { label: "Satuan", lebar: 80 },
      ],
      baris: baris,
      total: { span: 3, nilai: totalJumlah.toLocaleString("id-ID") },
    });
  });
});
