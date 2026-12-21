// Tautan aksi hanya membawa parameternya sendiri, misalnya "?update_row=12".
// Parameter penyaring yang sedang aktif disalin ikut supaya tabelnya tidak
// balik ke daftar penuh begitu tombolnya ditekan.
function appGabungTautanAksi(link) {
  if (typeof link !== "string" || link.charAt(0) !== "?") {
    return link;
  }

  const sekarang = new URL(window.location.href);
  const tujuan = new URL(link, window.location.href);
  const gabungan = new URLSearchParams(sekarang.search);

  ["update_row", "hapus_data", "status", "notif", "error", "stok", "tgl"].forEach(
    function (kunci) {
      gabungan.delete(kunci);
    },
  );
  tujuan.searchParams.forEach(function (nilai, kunci) {
    gabungan.set(kunci, nilai);
  });

  const query = gabungan.toString();
  return `${tujuan.pathname}${query ? "?" + query : ""}${tujuan.hash}`;
}

document.addEventListener("click", function (event) {
  if (!(event.target instanceof Element)) {
    return;
  }

  const button = event.target.closest("button[data-link]");
  if (!button || button.classList.contains("delete-btn")) {
    return;
  }

  const link = button.getAttribute("data-link");
  if (!link) {
    return;
  }

  event.preventDefault();
  window.location.href = appGabungTautanAksi(link);
});
