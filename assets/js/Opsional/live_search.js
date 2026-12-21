document.addEventListener("DOMContentLoaded", function () {
  const searchForms = document.querySelectorAll("form[data-live-search]");

  searchForms.forEach((form) => {
    const resultsSelector = form.dataset.searchResults;
    const paginationSelector = form.dataset.searchPagination;
    const statusSelector = form.dataset.searchStatusSelector;
    const modalsSelector = form.dataset.searchModals;
    const results = document.querySelector(resultsSelector);
    const pagination = document.querySelector(paginationSelector);
    const status = document.querySelector(statusSelector);

    if (!results || !pagination || !status) {
      console.error("Live search markup is incomplete.", form);
      return;
    }

    let debounceTimer;
    let activeController = null;
    let requestSequence = 0;
    let composing = false;
    let lastSuccessfulUrl = window.location.href;

    const setStatus = (message, state) => {
      status.textContent = message;
      status.classList.toggle("is-loading", state === "loading");
      status.classList.toggle("is-error", state === "error");
    };

    const createSearchUrl = (page) => {
      const action = form.getAttribute("action");
      const url = new URL(action || window.location.href, window.location.href);

      for (const [name, rawValue] of new FormData(form).entries()) {
        const value = typeof rawValue === "string" ? rawValue.trim() : rawValue.name;
        if (value === "") {
          url.searchParams.delete(name);
        } else {
          url.searchParams.set(name, value);
        }
      }

      url.searchParams.set("page", String(page));
      url.searchParams.delete("ajax");
      return url;
    };

    // Cip filter aktif digambar oleh PHP di dalam pembungkus toolbar. Karena
    // pencarian langsung hanya menukar isi tabel, cipnya ikut diperbarui di
    // sini supaya tidak tertinggal menampilkan filter yang sudah diganti.
    const replaceChips = (documentFragment) => {
      const wrap = form.closest(".bantani-toolbar-wrap");
      if (!wrap) {
        return;
      }

      const baru = documentFragment.querySelector(".bantani-toolbar-wrap .bantani-tb-chips");
      const lama = wrap.querySelector(".bantani-tb-chips");
      if (baru && lama) {
        lama.innerHTML = baru.innerHTML;
      } else if (baru) {
        wrap.appendChild(baru);
      } else if (lama) {
        lama.remove();
      }
    };

    // Form aksi di luar tabel menitipkan penyaring aktif lewat kolom "kembali".
    // Isinya diperbarui setiap kali hasil berganti, supaya setelah menyimpan
    // halaman pulang ke tampilan yang sedang dilihat, bukan ke daftar penuh.
    const replaceKembali = (url) => {
      const nilai = new URLSearchParams(url.search);
      nilai.delete("ajax");
      const query = nilai.toString();
      document.querySelectorAll('input[name="kembali"]').forEach((input) => {
        input.value = query;
      });
    };

    const replaceModals = (documentFragment) => {
      if (!modalsSelector) {
        return;
      }

      const newModals = Array.from(documentFragment.querySelectorAll(modalsSelector));
      newModals.forEach((modal) => modal.remove());
      document.querySelectorAll(modalsSelector).forEach((modal) => {
        const instance = window.bootstrap?.Modal.getInstance(modal);
        if (instance) {
          instance.hide();
          instance.dispose();
        }
        modal.remove();
      });

      newModals.forEach((modal) => {
        document.body.appendChild(modal);
      });
    };

    const loadResults = async (page) => {
      const url = createSearchUrl(page);
      if (url.href === lastSuccessfulUrl) {
        return;
      }

      if (activeController) {
        activeController.abort();
      }

      const controller = new AbortController();
      activeController = controller;
      const sequence = ++requestSequence;
      const busyRegion = form.closest(".operation-card, .content-container, section") || form;
      busyRegion.setAttribute("aria-busy", "true");
      setStatus("Memuat hasil pencarian...", "loading");

      try {
        const response = await fetch(url.href, {
          method: "GET",
          headers: {
            "X-Requested-With": "XMLHttpRequest",
            Accept: "text/html",
          },
          signal: controller.signal,
        });

        if (!response.ok) {
          throw new Error(`Search request failed with status ${response.status}.`);
        }

        const html = await response.text();
        const parsedDocument = new DOMParser().parseFromString(html, "text/html");
        const updatedResults = parsedDocument.querySelector(resultsSelector);
        const updatedPagination = parsedDocument.querySelector(paginationSelector);
        const updatedStatus = parsedDocument.querySelector(statusSelector);

        if (!updatedResults || !updatedPagination || !updatedStatus) {
          throw new Error("Search response did not contain the expected results.");
        }
        if (sequence !== requestSequence) {
          return;
        }

        replaceModals(parsedDocument);
        replaceChips(parsedDocument);
        replaceKembali(url);
        results.innerHTML = updatedResults.innerHTML;
        pagination.innerHTML = updatedPagination.innerHTML;
        setStatus(updatedStatus.textContent.trim(), "");
        window.history.replaceState(null, "", `${url.pathname}${url.search}${url.hash}`);
        lastSuccessfulUrl = url.href;
      } catch (error) {
        if (error.name !== "AbortError" && sequence === requestSequence) {
          console.error("Live search failed.", error);
          setStatus("Pencarian gagal dimuat. Silakan coba lagi.", "error");
        }
      } finally {
        if (sequence === requestSequence) {
          busyRegion.removeAttribute("aria-busy");
          activeController = null;
        }
      }
    };

    const scheduleSearch = () => {
      window.clearTimeout(debounceTimer);
      debounceTimer = window.setTimeout(() => loadResults(1), 350);
    };

    const searchInput = form.querySelector('input[name="cari"]');
    if (searchInput) {
      searchInput.addEventListener("compositionstart", () => {
        composing = true;
      });
      searchInput.addEventListener("compositionend", () => {
        composing = false;
        scheduleSearch();
      });
      searchInput.addEventListener("input", () => {
        if (!composing) {
          scheduleSearch();
        }
      });
    }

    form.addEventListener("submit", (event) => {
      event.preventDefault();
      window.clearTimeout(debounceTimer);
      loadResults(1);
    });

    pagination.addEventListener("click", (event) => {
      const link = event.target.closest("a[data-search-page]");
      if (!link) {
        return;
      }

      event.preventDefault();
      loadResults(Number(link.dataset.searchPage) || 1);
    });
  });
});
