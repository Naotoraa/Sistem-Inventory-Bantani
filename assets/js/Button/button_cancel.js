document.addEventListener("DOMContentLoaded", function () {
  document.addEventListener("click", function (event) {
    if (!(event.target instanceof Element)) {
      return;
    }

    const button = event.target.closest(".cancel-btn");
    if (!button) {
      return;
    }

    event.preventDefault();
    if (!window.Swal) {
      if (window.confirm("Data yang sudah diisi tidak akan disimpan. Lanjutkan?")) {
        finishCancel(button);
      }
      return;
    }

    Swal.fire({
      title: "Yakin ingin membatalkan?",
      text: "Data yang sudah diisi tidak akan disimpan.",
      icon: "warning",
      showCancelButton: true,
      confirmButtonText: "Ya, batalkan",
      cancelButtonText: "Kembali",
      confirmButtonColor: "#d33",
      cancelButtonColor: "#3085d6",
    }).then((result) => {
      if (result.isConfirmed) {
        finishCancel(button);
      }
    });
  });
});

function finishCancel(button) {
  if (button.dataset.action === "reset") {
    const form = button.closest("form");
    if (form) {
      form.reset();
      form.querySelectorAll("select").forEach((select) => {
        if (select.tomselect) {
          select.tomselect.clear(true);
        }
        select.dispatchEvent(new Event("change", { bubbles: true }));
      });
    }
    return;
  }

  const redirectUrl = button.getAttribute("data-redirect");
  if (redirectUrl) {
    window.location.href = redirectUrl;
  }
}
