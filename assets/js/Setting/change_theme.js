// ==========================================
// GLOBAL DARK MODE SYSTEM (Berlaku di semua halaman)
// ==========================================

// Ganti tema dalam satu langkah: matikan transisi dulu supaya warnanya
// berubah seketika, lalu paksa gambar ulang. Tanpa paksaan itu sebagian
// tabel (Item dan Expenses) tertinggal memakai warna tema sebelumnya.
function applyThemeClass(isDark) {
  const root = document.documentElement;
  root.classList.add("theme-switching");
  document.body.classList.toggle("dark-mode", isDark);
  forceRepaint();
  requestAnimationFrame(function () {
    requestAnimationFrame(function () {
      root.classList.remove("theme-switching");
    });
  });
}

function forceRepaint() {
  document.querySelectorAll("table").forEach(function (el) {
    const prev = el.style.display;
    el.style.display = "none";
    void el.offsetHeight;
    el.style.display = prev;
  });
  void document.body.offsetHeight;
}

// 1. Saat halaman dimuat
document.addEventListener("DOMContentLoaded", function () {
  const isDark = localStorage.getItem("theme") === "dark";

  // Terapin mode gelap kalau sebelumnya aktif
  if (isDark) {
    document.body.classList.add("dark-mode");
  }

  // Samakan posisi semua switch & label di halaman
  const allSwitches = document.querySelectorAll(".theme-toggle-checkbox");
  allSwitches.forEach((btn) => (btn.checked = isDark));

  const allLabels = document.querySelectorAll(".theme-label-text");
  allLabels.forEach(
    (label) => (label.textContent = isDark ? "Aktif" : "Tidak aktif"),
  );

  // Update grafik kalau fungsinya ada di halaman ini (contoh: Dashboard)
  if (typeof updateGrafikTheme === "function") {
    setTimeout(() => updateGrafikTheme(isDark), 100);
  }
});

// 2. Ngawasin setiap klik tombol switch di seluruh halaman
document.addEventListener("change", function (e) {
  if (e.target && e.target.classList.contains("theme-toggle-checkbox")) {
    const isDarkNow = e.target.checked;

    applyThemeClass(isDarkNow);
    localStorage.setItem("theme", isDarkNow ? "dark" : "light");

    // Sinkronisasi otomatis ke semua switch lain di halaman
    const allSwitches = document.querySelectorAll(".theme-toggle-checkbox");
    allSwitches.forEach((btn) => {
      if (btn !== e.target) {
        btn.checked = isDarkNow;
      }
    });

    const allLabels = document.querySelectorAll(".theme-label-text");
    allLabels.forEach(
      (label) => (label.textContent = isDarkNow ? "Aktif" : "Tidak aktif"),
    );

    // Update grafik kalau fungsinya ada
    if (typeof updateGrafikTheme === "function") {
      updateGrafikTheme(isDarkNow);
    }
  }
});
