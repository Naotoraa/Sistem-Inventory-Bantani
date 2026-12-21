document.addEventListener("DOMContentLoaded", function () {
  const params = new URLSearchParams(window.location.search);
  // Halaman yang memakai "status" sebagai penyaring (Manage Stok, Info Stok)
  // mengirim pesan lewat "notif" supaya keduanya tidak saling menimpa.
  const status = params.get("notif") || params.get("status");
  const successMessages = {
    inserted: {
      icon: "success",
      title: "Tersimpan",
      text: "Data berhasil disimpan.",
    },
    updated: {
      icon: "success",
      title: "Berhasil",
      text: "Data berhasil diperbarui.",
    },
    deleted: {
      icon: "success",
      title: "Terhapus",
      text: "Data berhasil dihapus.",
    },
  };
  const errorMessages = {
    error: "Terjadi kesalahan saat menyimpan data.",
    error_delete: "Data gagal dihapus.",
    error_update: "Data gagal diperbarui.",
    error_upload: "Foto gagal diunggah.",
    field_required: "Lengkapi semua field yang wajib diisi.",
    id_not_found: "Data tidak ditemukan.",
    id_terlalu_panjang: "ID Barang maksimal 10 karakter.",
    error_idservice_kosong: "Silakan isi atau buat ID service terlebih dahulu.",
  };

  if (status && (successMessages[status] || errorMessages[status])) {
    const succeeded = Boolean(successMessages[status]);
    if (succeeded && window.playAppSound) {
      window.playAppSound(status === "deleted" ? "delete" : "save");
    }

    const message = succeeded
      ? successMessages[status]
      : {
          icon: "error",
          title: "Gagal",
          text: errorMessages[status],
        };

    if (window.Swal) {
      Swal.fire({
        ...message,
        confirmButtonColor: "#065f46",
        ...(succeeded ? { timer: 2200, showConfirmButton: false } : {}),
      });
    } else {
      window.alert(message.text);
    }

    const url = new URL(window.location.href);
    url.searchParams.delete("notif");
    if (!params.get("notif")) {
      url.searchParams.delete("status");
    }
    window.history.replaceState(
      {},
      document.title,
      `${url.pathname}${url.search}${url.hash}`,
    );
  }
});
