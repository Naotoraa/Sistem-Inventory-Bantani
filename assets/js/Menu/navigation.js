// Mengaktifkan perilaku navigasi setelah seluruh elemen halaman tersedia.
document.addEventListener("DOMContentLoaded", () => {
  const sidebar = document.getElementById("sidebar");
  const sidebarToggle = document.getElementById("sidebar-toggle");
  const sidebarBackdrop = document.getElementById("sidebar-backdrop");
  const profileWrapper = document.querySelector(".profile-wrapper");
  const profileToggle = document.getElementById("profile-menu-toggle");
  const profileDropdown = document.getElementById("profile-dropdown");

  // Halaman tertentu tidak memiliki menu samping; hentikan inisialisasi dengan aman.
  if (!sidebar || !sidebarToggle || !sidebarBackdrop) {
    return;
  }

  const mobileViewport = window.matchMedia("(max-width: 991.98px)");

  // Mengatur status laci menu dan mengembalikan fokus saat laci ditutup.
  const setSidebarOpen = (isOpen, returnFocus = false) => {
    document.body.classList.toggle("sidebar-open", isOpen);
    sidebarToggle.setAttribute("aria-expanded", String(isOpen));
    sidebarToggle.setAttribute(
      "aria-label",
      isOpen ? "Close navigation menu" : "Open navigation menu",
    );
    sidebarBackdrop.setAttribute("aria-hidden", String(!isOpen));

    if (isOpen) {
      sidebar.querySelector(".nav-link")?.focus();
    } else if (returnFocus) {
      sidebarToggle.focus();
    }
  };

  // Menyamakan status visual, aksesibilitas, dan fokus tautan pada submenu.
  const setSubmenuOpen = (navItem, isOpen) => {
    const trigger = navItem.querySelector(".nav-link[aria-controls]");
    const submenu = trigger
      ? document.getElementById(trigger.getAttribute("aria-controls"))
      : null;

    if (!trigger || !submenu) {
      return;
    }

    navItem.classList.toggle("is-open", isOpen);
    trigger.setAttribute("aria-expanded", String(isOpen));
    submenu.setAttribute("aria-hidden", String(!isOpen));
    submenu.querySelectorAll("a").forEach((link) => {
      link.tabIndex = isOpen ? 0 : -1;
    });
  };

  // Menutup seluruh submenu sebelum memasang pengendali buka dan tutup.
  sidebar.querySelectorAll(".nav-item").forEach((navItem) => {
    const trigger = navItem.querySelector(".nav-link[aria-controls]");
    if (!trigger) {
      return;
    }

    setSubmenuOpen(navItem, false);

    // Membuka atau menutup submenu saat pemicu diklik.
    trigger.addEventListener("click", (event) => {
      event.preventDefault();
      setSubmenuOpen(navItem, !navItem.classList.contains("is-open"));
    });

    // Menyediakan kendali submenu melalui tombol Enter dan Spasi.
    trigger.addEventListener("keydown", (event) => {
      if (event.key === "Enter" || event.key === " ") {
        event.preventDefault();
        trigger.click();
      }
    });
  });

  // Menandai tautan yang sesuai dengan halaman saat ini dan membuka induknya.
  const currentPath = window.location.pathname.replace(/\/+$/, "");
  sidebar.querySelectorAll("a[href]").forEach((link) => {
    const targetPath = new URL(link.href, window.location.href).pathname.replace(
      /\/+$/,
      "",
    );

    if (targetPath !== currentPath) {
      return;
    }

    link.classList.add("active");
    link.setAttribute("aria-current", "page");

    const parentItem = link.closest(".nav-item");
    if (parentItem) {
      setSubmenuOpen(parentItem, true);
      parentItem.querySelector(".nav-link")?.classList.add("active");
    }
  });

  // Membuka atau menutup laci saat tombol menu perangkat seluler ditekan.
  sidebarToggle.addEventListener("click", () => {
    setSidebarOpen(!document.body.classList.contains("sidebar-open"));
  });

  // Menutup laci ketika area gelap di belakang menu ditekan.
  sidebarBackdrop.addEventListener("click", () => {
    setSidebarOpen(false);
  });

  // Menutup laci setelah pengguna memilih tautan pada layar kecil.
  sidebar.addEventListener("click", (event) => {
    const link =
      event.target instanceof Element ? event.target.closest("a[href]") : null;
    if (link && mobileViewport.matches) {
      setSidebarOpen(false);
    }
  });

  // Mengatur visibilitas menu profil dan akses papan ketik ke isinya.
  const setProfileOpen = (isOpen) => {
    if (!profileWrapper || !profileToggle || !profileDropdown) {
      return;
    }

    profileWrapper.classList.toggle("is-open", isOpen);
    profileToggle.setAttribute("aria-expanded", String(isOpen));
    profileToggle.setAttribute(
      "aria-label",
      isOpen ? "Close profile menu" : "Open profile menu",
    );
    profileDropdown.setAttribute("aria-hidden", String(!isOpen));
    profileDropdown.querySelectorAll("a, button").forEach((item) => {
      item.tabIndex = isOpen ? 0 : -1;
    });
  };

  if (profileWrapper && profileToggle && profileDropdown) {
    setProfileOpen(false);

    // Mengubah menu profil melalui tombol, lalu menutupnya saat klik di luar.
    profileToggle.addEventListener("click", () => {
      setProfileOpen(!profileWrapper.classList.contains("is-open"));
    });

    document.addEventListener("click", (event) => {
      if (!profileWrapper.contains(event.target)) {
        setProfileOpen(false);
      }
    });
  }

    // Menutup menu terbuka dan mengembalikan fokus saat tombol Escape ditekan.
  document.addEventListener("keydown", (event) => {
    if (event.key !== "Escape") {
      return;
    }

    if (document.body.classList.contains("sidebar-open")) {
      setSidebarOpen(false, true);
    }

    if (profileWrapper?.classList.contains("is-open")) {
      setProfileOpen(false);
      profileToggle?.focus();
    }
  });
});
