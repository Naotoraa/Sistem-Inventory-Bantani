<div class="modal fade stock-row-modal" id="tableStockInfoModal" tabindex="-1"
    aria-labelledby="tableStockInfoModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <span class="stock-modal-eyebrow">DETAIL BARANG</span>
                    <h2 class="modal-title" id="tableStockInfoModalTitle">Informasi Stok</h2>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="stock-modal-id">
                    <span>ID Barang</span>
                    <strong data-stock-value="id"></strong>
                </div>
                <dl class="stock-modal-details">
                    <div data-stock-field="name" hidden>
                        <dt>Nama Barang</dt>
                        <dd data-stock-value="name"></dd>
                    </div>
                    <div data-stock-field="category" hidden>
                        <dt>Kategori</dt>
                        <dd data-stock-value="category"></dd>
                    </div>
                    <div data-stock-field="unit" hidden>
                        <dt>Satuan</dt>
                        <dd data-stock-value="unit"></dd>
                    </div>
                    <div data-stock-field="summary" hidden>
                        <dt>Aktivitas / Ringkasan</dt>
                        <dd data-stock-value="summary"></dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>
</div>
