/**
 * Mengisi modal detail transaksi dari atribut data pemicunya.
 *
 * Jenis transaksi datang dari data-stock-type, bukan ditebak dari halaman atau
 * ditanam per tabel; peta di bawah ini yang menerjemahkannya jadi ikon, warna,
 * dan deskripsi. Halaman yang belum mengirim atribut itu tetap jalan dan
 * memakai tampilan bawaan.
 */
(() => {
  const modal = document.getElementById("tableStockInfoModal");
  if (!modal) {
    return;
  }

  const content = modal.querySelector(".detail-modal");
  if (!content) {
    return;
  }

  // Kunci peta sengaja berupa slug, supaya "Barang Error" dan "Barang Eror"
  // (keduanya dipakai di basis kode ini) bermuara ke entri yang sama.
  const TYPES = {
    "barang-masuk": {
      key: "masuk",
      icon: "fa-arrow-down",
      title: "Detail Barang Masuk",
      lede: "Barang ditambahkan ke stok inventaris.",
      amountLabel: "Jumlah Masuk",
    },
    "barang-keluar": {
      key: "keluar",
      icon: "fa-arrow-up",
      title: "Detail Barang Keluar",
      lede: "Barang dikeluarkan dari stok inventaris.",
      amountLabel: "Jumlah Keluar",
    },
    "barang-migrasi": {
      key: "migrasi",
      icon: "fa-right-left",
      title: "Detail Barang Migrasi",
      lede: "Barang dipindahkan ke lokasi lain.",
      amountLabel: "Jumlah Dipindah",
    },
    "barang-eror": {
      key: "eror",
      icon: "fa-screwdriver-wrench",
      title: "Detail Barang Eror",
      lede: "Barang bermasalah dan dicatat terpisah.",
      amountLabel: "Jumlah Eror",
    },
    operasional: {
      key: "biaya",
      icon: "fa-receipt",
      title: "Detail Biaya Operasional",
      lede: "Pengeluaran operasional tercatat.",
      amountLabel: "Nilai Transaksi",
    },
    service: {
      key: "biaya",
      icon: "fa-screwdriver-wrench",
      title: "Detail Biaya Service",
      lede: "Pengeluaran perbaikan dan perawatan.",
      amountLabel: "Nilai Transaksi",
    },
    cicilan: {
      key: "biaya",
      icon: "fa-credit-card",
      title: "Detail Biaya Cicilan",
      lede: "Angsuran yang jatuh tempo tercatat.",
      amountLabel: "Nilai Transaksi",
    },
    utilitas: {
      key: "biaya",
      icon: "fa-bolt",
      title: "Detail Biaya Utilitas",
      lede: "Pengeluaran utilitas tercatat.",
      amountLabel: "Nilai Transaksi",
    },
  };

  const FALLBACK = {
    key: "default",
    icon: "fa-box",
    title: "Detail Transaksi",
    lede: "",
    amountLabel: "Jumlah",
  };

  const slugify = (value) =>
    String(value || "")
      .toLowerCase()
      .normalize("NFD")
      .replace(/[\u0300-\u036f]/g, "")
      .replace(/[^a-z0-9]+/g, "-")
      .replace(/^-|-$/g, "");

  const resolveType = (raw) => {
    const slug = slugify(raw);
    if (!slug) {
      return FALLBACK;
    }
    // "barang-error" dinormalkan ke ejaan yang dipakai peta.
    return TYPES[slug.replace("barang-error", "barang-eror")] || FALLBACK;
  };

  const setField = (name, visible) => {
    const field = modal.querySelector(`[data-stock-field="${name}"]`);
    if (field) {
      field.hidden = !visible;
    }
  };

  const setValue = (name, value) => {
    const output = modal.querySelector(`[data-stock-value="${name}"]`);
    if (output) {
      output.textContent = value || "";
    }
  };

  modal.addEventListener("show.bs.modal", (event) => {
    const trigger = event.relatedTarget;
    if (!(trigger instanceof HTMLElement)) {
      return;
    }

    const data = trigger.dataset;
    const type = resolveType(data.stockType);

    content.dataset.stockType = type.key;
    setValue("title", type.title);
    setValue("lede", type.lede);
    setValue("amountLabel", data.stockAmountLabel || type.amountLabel);

    const iconEl = modal.querySelector('[data-stock-value="icon"]');
    if (iconEl) {
      iconEl.className = `fas ${type.icon}`;
    }

    // Baris detail: tampil hanya kalau pemicunya memang mengirim nilainya.
    const rows = {
      id: data.stockId,
      name: data.stockName,
      category: data.stockCategory,
      unit: data.stockUnit,
      summary: data.stockSummary,
    };

    Object.entries(rows).forEach(([name, value]) => {
      setValue(name, value);
      setField(name, Boolean(value));
    });

    const amount = data.stockAmount;
    const date = data.stockDate;
    setValue("amount", amount);
    setValue("date", date);
    setField("amount", Boolean(amount));
    setField("date", Boolean(date));
    // Panel ringkasan kosong akan tampil sebagai kotak hampa, jadi disembunyikan.
    setField("panel", Boolean(amount || date));
  });
})();
