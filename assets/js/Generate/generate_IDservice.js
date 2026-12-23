const generateButton = document.getElementById("generateIDBtn");
const nameInput = document.getElementById("nama_barang");
const dateInput = document.getElementById("tanggal_service");
const serviceIdInput = document.getElementById("id_service");
let lastGeneratedFrom = "";

function generateServiceId(showNotice, force = false) {
  const nama = nameInput.value.trim();
  const tanggal = dateInput.value;

  if (!nama || !tanggal) {
    serviceIdInput.value = "";
    lastGeneratedFrom = "";
    if (showNotice) {
      Swal.fire({
        icon: "warning",
        title: "Oops!",
        text: "Isi tanggal & nama terlebih dahulu.",
      });
    }
    return;
  }

  const signature = `${nama}|${tanggal}`;
  if (!force && signature === lastGeneratedFrom && serviceIdInput.value) {
    return;
  }

  const [, , day] = tanggal.split("-");
  const namaSingkat = nama.replace(/\s+/g, "").substring(0, 2).toUpperCase();
  const angkaAcak = Math.floor(10 + Math.random() * 90);
  const hurufAcak = String.fromCharCode(65 + Math.floor(Math.random() * 26));
  const id = `SV-${namaSingkat}${day}${angkaAcak}${hurufAcak}`;
  serviceIdInput.value = id;
  lastGeneratedFrom = signature;

  if (showNotice) {
    Swal.fire({
      icon: "success",
      title: "ID berhasil dibuat!",
      text: id,
      showConfirmButton: false,
      timer: 2000,
    });
  }
}

if (generateButton && nameInput && dateInput && serviceIdInput && !generateButton.disabled) {
  nameInput.addEventListener("input", () => generateServiceId(false));
  dateInput.addEventListener("input", () => generateServiceId(false));
  dateInput.addEventListener("change", () => generateServiceId(false));
  generateButton.addEventListener("click", () => generateServiceId(true, true));
  generateServiceId(false);
}
// formatRupiah kini ada di assets/js/uang.js, dipakai bersama halaman
// Expenses lain supaya aturan desimalnya satu dan sama.
