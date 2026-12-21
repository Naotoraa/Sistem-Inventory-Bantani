function generateIDBarang() {
  const nama = document.getElementById("nama_barang").value.trim();
  const kategori = document.getElementById("kategori").value.trim();

  if (!nama || !kategori) {
    Swal.fire({
      icon: "warning",
      title: "Oops!",
      text: "Isi dulu Nama Barang dan Kategori!",
    });
    return;
  }

  const hurufNama =
    nama
      .match(/[A-Za-z]/g)
      ?.slice(0, 2)
      .join("")
      .toUpperCase() || "XX";
  // Kolom barang.id_barang di basis data hanya menampung 10 karakter,
  // sedangkan susunan di bawah memakan 2 huruf + angka + 1 + 3 huruf
  // kategori + 1 + 2 digit waktu. Karena itu bagian angka nama dibatasi
  // satu digit saja supaya panjangnya tidak pernah melewati 10 dan
  // digit pembeda di ujung tidak terpotong seperti sebelumnya.
  const angkaNama = nama.match(/\d+/g)?.join("").slice(0, 1) || "0";
  const cleanKategori = kategori
    .replace(/[^A-Za-z]/g, "")
    .substring(0, 3)
    .toUpperCase();
  const kodeUnik = Date.now().toString().slice(-2);

  // Pengaman terakhir: apa pun bentuk masukannya, ID tidak boleh lebih
  // panjang daripada kolomnya.
  const id = `${hurufNama}${angkaNama}-${cleanKategori}-${kodeUnik}`.slice(0, 10);
  document.getElementById("id_barang").value = id;

  // Swal.fire({
  //   icon: "success",
  //   title: "Berhasil!",
  //   text: "ID Barang berhasil digenerate.",
  //   timer: 1500,
  //   showConfirmButton: false,
  // });
}
