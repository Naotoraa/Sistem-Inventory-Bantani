document.addEventListener("DOMContentLoaded", function () {
  document.addEventListener("click", function (event) {
    if (!(event.target instanceof Element)) {
      return;
    }

    const button = event.target.closest(".delete-btn");
    if (!button) {
      return;
    }

    event.preventDefault();
    const targetUrl = button.getAttribute("data-link");
    if (!targetUrl) {
      return;
    }

    const proceed = function (confirmed) {
      if (confirmed) {
        window.location.href =
          typeof appGabungTautanAksi === "function"
            ? appGabungTautanAksi(targetUrl)
            : targetUrl;
      }
    };

    if (window.Swal) {
      Swal.fire({
        title: "Yakin ingin menghapus?",
        text: "Data yang dihapus tidak bisa dikembalikan.",
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#d33",
        cancelButtonColor: "#647168",
        confirmButtonText: "Ya, hapus",
        cancelButtonText: "Batal",
      }).then((result) => proceed(result.isConfirmed));
    } else {
      proceed(window.confirm("Data yang dihapus tidak bisa dikembalikan. Lanjutkan?"));
    }
  });
});
