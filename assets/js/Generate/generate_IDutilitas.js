const generateButton = document.getElementById("generateIdUtilitasBtn");
const paymentInput = document.getElementById("pembayaran");
const dateInput = document.getElementById("tanggal");
const utilityIdInput = document.getElementById("id_utilitas");
let lastGeneratedFrom = "";

function generateUtilityId(showNotice, force = false) {
  const pembayaran = paymentInput.value;
  const tanggal = dateInput.value;

  if (!pembayaran || !tanggal) {
    utilityIdInput.value = "";
    lastGeneratedFrom = "";
    if (showNotice) {
      Swal.fire({
        icon: "warning",
        title: "Oops...",
        text: "Harap isi field Pembayaran dan Tanggal terlebih dahulu!",
      });
    }
    return;
  }

  const signature = `${pembayaran}|${tanggal}`;
  if (!force && signature === lastGeneratedFrom && utilityIdInput.value) {
    return;
  }

  const [year, month, day] = tanggal.split("-");
  const prefix = pembayaran.substring(0, 3).toUpperCase();
  const formattedDate = `${day}${month}${year.slice(-2)}`;
  const letters = "ABCDEFGHIJKLMNOPQRSTUVWXYZ";
  const randomSuffix =
    letters[Math.floor(Math.random() * 26)] +
    letters[Math.floor(Math.random() * 26)];
  const idUtilitas = `${prefix}-${formattedDate}-${randomSuffix}`;
  utilityIdInput.value = idUtilitas;
  lastGeneratedFrom = signature;

  if (showNotice) {
    Swal.fire({
      icon: "success",
      title: "ID berhasil dibuat!",
      text: "ID Utilitas: " + idUtilitas,
      timer: 2000,
      showConfirmButton: false,
    });
  }
}

if (generateButton && paymentInput && dateInput && utilityIdInput && !generateButton.disabled) {
  paymentInput.addEventListener("change", () => generateUtilityId(false));
  dateInput.addEventListener("input", () => generateUtilityId(false));
  dateInput.addEventListener("change", () => generateUtilityId(false));
  generateButton.addEventListener("click", () => generateUtilityId(true, true));
  generateUtilityId(false);
}
