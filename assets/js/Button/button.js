document.addEventListener("click", function (event) {
  if (!(event.target instanceof Element)) {
    return;
  }

  const button = event.target.closest("button[data-link]");
  if (!button || button.classList.contains("delete-btn")) {
    return;
  }

  const link = button.getAttribute("data-link");
  if (!link) {
    return;
  }

  event.preventDefault();
  window.location.href = link;
});
