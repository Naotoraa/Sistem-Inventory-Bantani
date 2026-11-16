const generateButton = document.getElementById("generateSKUBtn");
const nameInput = document.querySelector("input[name='nama']");
const dateInput = document.querySelector("input[name='tanggal']");
const skuInput = document.getElementById("sku");
let lastGeneratedFrom = "";

function generateOperationalSku(showNotice, force = false) {
  const nama = nameInput.value.trim();
  const tanggal = dateInput.value;

  if (!nama || !tanggal) {
    skuInput.value = "";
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
  if (!force && signature === lastGeneratedFrom && skuInput.value) {
    return;
  }

  const [, bulan, hari] = tanggal.split("-");
  const hurufNama = nama.replace(/\s+/g, "").substring(0, 1).toUpperCase();
  const letters = "ABCDEFGHIJKLMNOPQRSTUVWXYZ";
  const rand1 = letters.charAt(Math.floor(Math.random() * letters.length));
  const rand2 = letters.charAt(Math.floor(Math.random() * letters.length));
  const sku = `OP-${hurufNama}${hari}${bulan}${rand1}${rand2}`;
  skuInput.value = sku;
  lastGeneratedFrom = signature;

  if (showNotice) {
    Swal.fire({
      icon: "success",
      title: "SKU berhasil dibuat!",
      text: sku,
      showConfirmButton: false,
      timer: 2000,
    });
  }
}

if (generateButton && nameInput && dateInput && skuInput && !generateButton.disabled) {
  nameInput.addEventListener("input", () => generateOperationalSku(false));
  dateInput.addEventListener("input", () => generateOperationalSku(false));
  dateInput.addEventListener("change", () => generateOperationalSku(false));
  generateButton.addEventListener("click", () => generateOperationalSku(true, true));
  generateOperationalSku(false);
}

function formatRupiah(input) {
  let angka = input.value.replace(/\D/g, "");
  input.value = angka.replace(/\B(?=(\d{3})+(?!\d))/g, ".");
}

function hitungJumlah() {
  let qty =
    parseInt(document.getElementById("qty").value.replace(/\D/g, "")) || 0;
  let harga =
    parseInt(document.getElementById("harga").value.replace(/\D/g, "")) || 0;
  let jumlah = qty * harga;
  document.getElementById("jumlah").value = jumlah
    .toString()
    .replace(/\B(?=(\d{3})+(?!\d))/g, ".");
}
