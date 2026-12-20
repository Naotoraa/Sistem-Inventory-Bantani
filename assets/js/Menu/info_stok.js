// Memuat potongan halaman yang didaftarkan oleh konfigurasi informasi stok.
const partialsToLoad = window.partials;

if (Array.isArray(partialsToLoad)) {
  partialsToLoad.forEach((part) => {
    // Mengambil isi potongan dan melaporkan kegagalan jaringan secara jelas.
    fetch(part.file)
      .then((res) => {
        if (!res.ok) {
          throw new Error(`Unable to load ${part.file}: ${res.status}`);
        }

        return res.text();
      })
      .then((html) => {
        // Memasukkan isi hanya jika wadah tujuan tersedia pada halaman.
        const placeholder = document.getElementById(part.id);
        if (!placeholder) {
          return;
        }

        placeholder.innerHTML = html;

        if (part.id === "sidebar-placeholder") {
          // Menyiapkan interaksi submenu setelah menu samping dimuat.
          activateSubmenuHover();
        }
      })
      .catch((error) => {
        console.error(error);
      });
  });
}

// Menampilkan submenu saat penunjuk masuk dan menyembunyikannya saat keluar.
function activateSubmenuHover() {
  const navItem = document.querySelector(".nav-item");
  const submenu = document.querySelector(".submenu");

  if (navItem && submenu) {
    // Membuka submenu ketika penunjuk berada pada item navigasi.
    navItem.addEventListener("mouseenter", () => {
      submenu.style.display = "flex";
    });

    // Menutup submenu ketika penunjuk meninggalkan item navigasi.
    navItem.addEventListener("mouseleave", () => {
      submenu.style.display = "none";
    });
  }
}
