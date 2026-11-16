(() => {
  const modal = document.getElementById("tableStockInfoModal");
  if (!modal) {
    return;
  }

  modal.addEventListener("show.bs.modal", (event) => {
    const trigger = event.relatedTarget;
    if (!(trigger instanceof HTMLElement)) {
      return;
    }

    const details = {
      id: trigger.dataset.stockId,
      name: trigger.dataset.stockName,
      category: trigger.dataset.stockCategory,
      unit: trigger.dataset.stockUnit,
      summary: trigger.dataset.stockSummary,
    };

    Object.entries(details).forEach(([key, value]) => {
      const field = modal.querySelector(`[data-stock-field="${key}"]`);
      const output = modal.querySelector(`[data-stock-value="${key}"]`);
      if (field) {
        field.hidden = !value;
      }
      if (output) {
        output.textContent = value || "";
      }
    });

    const idOutput = modal.querySelector('[data-stock-value="id"]');
    if (idOutput) {
      idOutput.textContent = details.id || "";
    }
  });
})();
