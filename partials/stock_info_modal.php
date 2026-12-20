<?php
/**
 * Modal detail transaksi yang dipakai bersama oleh tabel Barang Masuk, Keluar,
 * Migrasi, Eror, dan log aktivitas dashboard.
 *
 * Jenis transaksi tidak ditanam di sini: pemicunya mengirim data-stock-type,
 * lalu assets/js/Inventory/table_stock_info_modal.js memetakan jenis itu ke
 * ikon, warna, dan deskripsi. Jadi halaman baru cukup mengirim atribut yang
 * sama tanpa menyentuh berkas ini.
 */
?>
<div class="modal fade stock-row-modal" id="tableStockInfoModal" tabindex="-1"
    aria-labelledby="tableStockInfoModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content detail-modal" data-stock-type="default">
            <div class="detail-modal__header">
                <span class="detail-modal__icon" aria-hidden="true">
                    <i class="fas fa-box" data-stock-value="icon"></i>
                </span>
                <div class="detail-modal__heading">
                    <h2 class="detail-modal__title" id="tableStockInfoModalTitle"
                        data-stock-value="title">Detail Transaksi</h2>
                    <p class="detail-modal__lede" data-stock-value="lede"></p>
                </div>
                <button type="button" class="detail-modal__close" data-bs-dismiss="modal"
                    aria-label="Tutup"><i class="fas fa-times" aria-hidden="true"></i></button>
            </div>

            <div class="detail-modal__body">
                <dl class="detail-modal__list">
                    <div class="detail-modal__row" data-stock-field="id" hidden>
                        <dt>ID Barang</dt>
                        <dd data-stock-value="id"></dd>
                    </div>
                    <div class="detail-modal__row" data-stock-field="name" hidden>
                        <dt>Nama Barang</dt>
                        <dd data-stock-value="name"></dd>
                    </div>
                    <div class="detail-modal__row" data-stock-field="category" hidden>
                        <dt>Kategori</dt>
                        <dd data-stock-value="category"></dd>
                    </div>
                    <div class="detail-modal__row" data-stock-field="unit" hidden>
                        <dt>Satuan</dt>
                        <dd data-stock-value="unit"></dd>
                    </div>
                    <div class="detail-modal__row" data-stock-field="summary" hidden>
                        <dt>Keterangan</dt>
                        <dd data-stock-value="summary"></dd>
                    </div>
                </dl>

                <div class="detail-modal__summary" data-stock-field="panel" hidden>
                    <div class="detail-modal__metric" data-stock-field="amount" hidden>
                        <span class="detail-modal__metric-label" data-stock-value="amountLabel">Jumlah</span>
                        <strong class="detail-modal__metric-value" data-stock-value="amount"></strong>
                    </div>
                    <div class="detail-modal__metric" data-stock-field="date" hidden>
                        <span class="detail-modal__metric-label">Tanggal Transaksi</span>
                        <strong class="detail-modal__metric-value" data-stock-value="date"></strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
