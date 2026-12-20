<?php

/**
 * Definisi skema modul untuk fitur Download Template & Import Excel/CSV
 * mencakup seluruh modul Inventory (Item) dan Expenses.
 */
function app_excel_import_schemas(): array
{
    return [
        'barang' => [
            'label' => 'Manage Stok (Data Barang)',
            'group' => 'Inventory / Item',
            'permission_module' => 'inventory',
            'table' => 'barang',
            'key_column' => 'id_barang',
            'supports_upsert' => true,
            'columns' => [
                'id_barang' => ['label' => 'ID Barang', 'required' => true, 'type' => 'string', 'desc' => 'Kode unik barang (maks 50 karakter)'],
                'nama_barang' => ['label' => 'Nama Barang', 'required' => true, 'type' => 'string', 'desc' => 'Nama barang (maks 150 karakter)'],
                'kategori' => ['label' => 'Kategori', 'required' => true, 'type' => 'string', 'desc' => 'Kategori barang (maks 100 karakter)'],
                'satuan' => ['label' => 'Satuan', 'required' => true, 'type' => 'string', 'desc' => 'Contoh: Pcs, Unit, Box, Meter'],
            ],
            'examples' => [
                ['BRG-001', 'Router TP-Link Archer C6', 'Networking', 'Unit'],
                ['BRG-002', 'Kabel UTP Cat6 Belden', 'Kabel', 'Meter'],
            ],
        ],
        'barang_masuk' => [
            'label' => 'Barang Masuk',
            'group' => 'Inventory / Item',
            'permission_module' => 'inventory',
            'table' => 'barang_masuk',
            'key_column' => null,
            'supports_upsert' => false,
            'columns' => [
                'id_barang' => ['label' => 'ID Barang', 'required' => true, 'type' => 'string', 'desc' => 'Harus sudah terdaftar di tabel barang'],
                'qty' => ['label' => 'Qty', 'required' => true, 'type' => 'int', 'desc' => 'Jumlah barang masuk (> 0)'],
                'tanggal_masuk' => ['label' => 'Tanggal Masuk', 'required' => true, 'type' => 'date', 'desc' => 'Format YYYY-MM-DD (contoh: 2026-12-09)'],
                'kategori' => ['label' => 'Kategori', 'required' => false, 'type' => 'string', 'desc' => 'Opsional, otomatis diisi dari data barang jika kosong'],
            ],
            'examples' => [
                ['BRG-001', 10, '2026-12-09', ''],
            ],
        ],
        'barang_keluar' => [
            'label' => 'Barang Keluar',
            'group' => 'Inventory / Item',
            'permission_module' => 'inventory',
            'table' => 'barang_keluar',
            'key_column' => null,
            'supports_upsert' => false,
            'columns' => [
                'id_barang' => ['label' => 'ID Barang', 'required' => true, 'type' => 'string', 'desc' => 'Harus sudah terdaftar di tabel barang'],
                'qty' => ['label' => 'Qty', 'required' => true, 'type' => 'int', 'desc' => 'Jumlah barang keluar (> 0)'],
                'tanggal_keluar' => ['label' => 'Tanggal Keluar', 'required' => true, 'type' => 'date', 'desc' => 'Format YYYY-MM-DD (contoh: 2026-12-09)'],
                'kategori' => ['label' => 'Kategori', 'required' => false, 'type' => 'string', 'desc' => 'Opsional, otomatis diisi dari data barang jika kosong'],
            ],
            'examples' => [
                ['BRG-001', 2, '2026-12-09', ''],
            ],
        ],
        'barang_migrasi' => [
            'label' => 'Barang Migrasi',
            'group' => 'Inventory / Item',
            'permission_module' => 'inventory',
            'table' => 'barang_migrasi',
            'key_column' => null,
            'supports_upsert' => false,
            'columns' => [
                'id_barang' => ['label' => 'ID Barang', 'required' => true, 'type' => 'string', 'desc' => 'Harus sudah terdaftar di tabel barang'],
                'qty' => ['label' => 'Qty', 'required' => true, 'type' => 'int', 'desc' => 'Jumlah barang migrasi (> 0)'],
                'tanggal' => ['label' => 'Tanggal', 'required' => true, 'type' => 'date', 'desc' => 'Format YYYY-MM-DD (contoh: 2026-12-09)'],
                'kategori' => ['label' => 'Kategori', 'required' => false, 'type' => 'string', 'desc' => 'Opsional, otomatis diisi dari data barang jika kosong'],
                'keterangan' => ['label' => 'Keterangan', 'required' => false, 'type' => 'string', 'desc' => 'Catatan perpindahan barang (opsional)'],
            ],
            'examples' => [
                ['BRG-001', 1, '2026-12-09', '', 'Migrasi dari gudang cabang'],
            ],
        ],
        'barang_eror' => [
            'label' => 'Barang Error',
            'group' => 'Inventory / Item',
            'permission_module' => 'inventory',
            'table' => 'barang_eror',
            'key_column' => null,
            'supports_upsert' => false,
            'columns' => [
                'id_barang' => ['label' => 'ID Barang', 'required' => true, 'type' => 'string', 'desc' => 'Harus sudah terdaftar di tabel barang'],
                'qty' => ['label' => 'Qty', 'required' => true, 'type' => 'int', 'desc' => 'Jumlah barang rusak/error (> 0)'],
                'tanggal' => ['label' => 'Tanggal', 'required' => true, 'type' => 'date', 'desc' => 'Format YYYY-MM-DD (contoh: 2026-12-09)'],
                'kategori' => ['label' => 'Kategori', 'required' => false, 'type' => 'string', 'desc' => 'Opsional, otomatis diisi dari data barang jika kosong'],
                'keterangan' => ['label' => 'Keterangan', 'required' => false, 'type' => 'string', 'desc' => 'Keterangan kerusakan (opsional)'],
            ],
            'examples' => [
                ['BRG-001', 1, '2026-12-09', '', 'Port LAN mati'],
            ],
        ],
        'operasional' => [
            'label' => 'Biaya Operasional',
            'group' => 'Expenses',
            'permission_module' => 'expenses',
            'table' => 'operasional',
            'key_column' => 'sku',
            'supports_upsert' => true,
            'columns' => [
                'sku' => ['label' => 'SKU', 'required' => true, 'type' => 'string', 'desc' => 'Kode unik operasional (maks 30 karakter)'],
                'tanggal' => ['label' => 'Tanggal', 'required' => true, 'type' => 'date', 'desc' => 'Format YYYY-MM-DD (contoh: 2026-12-09)'],
                'nama' => ['label' => 'Nama Pengeluaran', 'required' => true, 'type' => 'string', 'desc' => 'Nama item/kebutuhan operasional'],
                'qty' => ['label' => 'Qty', 'required' => true, 'type' => 'int', 'desc' => 'Jumlah (>= 0)'],
                'satuan' => ['label' => 'Satuan', 'required' => false, 'type' => 'string', 'desc' => 'Contoh: Pcs, Rim, Liter'],
                'harga' => ['label' => 'Harga Satuan', 'required' => true, 'type' => 'int', 'desc' => 'Angka bulat tanpa Rp (contoh: 50000)'],
                'jumlah' => ['label' => 'Jumlah Total', 'required' => false, 'type' => 'int', 'desc' => 'Opsional, otomatis qty * harga jika kosong'],
                'keterangan' => ['label' => 'Keterangan', 'required' => false, 'type' => 'string', 'desc' => 'Catatan tambahan (opsional)'],
            ],
            'examples' => [
                ['OPR-001', '2026-12-09', 'Kertas A4 80gsm', 5, 'Rim', 55000, 275000, 'Kebutuhan admin'],
            ],
        ],
        'service' => [
            'label' => 'Biaya Services',
            'group' => 'Expenses',
            'permission_module' => 'expenses',
            'table' => 'service',
            'key_column' => 'id_service',
            'supports_upsert' => true,
            'columns' => [
                'id_service' => ['label' => 'ID Service', 'required' => true, 'type' => 'string', 'desc' => 'Kode unik service (maks 30 karakter)'],
                'tanggal_service' => ['label' => 'Tanggal Service', 'required' => true, 'type' => 'date', 'desc' => 'Format YYYY-MM-DD (contoh: 2026-12-09)'],
                'nama_barang' => ['label' => 'Nama Barang', 'required' => true, 'type' => 'string', 'desc' => 'Nama barang/perangkat yang diservis'],
                'biaya_service' => ['label' => 'Biaya Service', 'required' => true, 'type' => 'int', 'desc' => 'Angka bulat tanpa Rp (contoh: 150000)'],
                'keterangan' => ['label' => 'Keterangan', 'required' => false, 'type' => 'string', 'desc' => 'Detail perbaikan (opsional)'],
            ],
            'examples' => [
                ['SRV-001', '2026-12-09', 'Printer Epson L3110', 150000, 'Ganti roller penarik kertas'],
            ],
        ],
        'cicilan' => [
            'label' => 'Biaya Cicilan',
            'group' => 'Expenses',
            'permission_module' => 'expenses',
            'table' => 'cicilan',
            'key_column' => 'no_cicilan',
            'supports_upsert' => true,
            'columns' => [
                'no_cicilan' => ['label' => 'No Cicilan', 'required' => true, 'type' => 'string', 'desc' => 'Nomor unik cicilan (maks 20 karakter)'],
                'nama_barang' => ['label' => 'Nama Barang', 'required' => true, 'type' => 'string', 'desc' => 'Nama barang/aset yang dicicil'],
                'tanggal_cicilan' => ['label' => 'Tanggal Cicilan', 'required' => true, 'type' => 'date', 'desc' => 'Format YYYY-MM-DD (contoh: 2026-12-09)'],
                'pokok_cicilan' => ['label' => 'Pokok Cicilan', 'required' => true, 'type' => 'int', 'desc' => 'Angka bulat tanpa Rp (contoh: 1000000)'],
                'bunga_cicilan' => ['label' => 'Bunga Cicilan', 'required' => false, 'type' => 'int', 'desc' => 'Angka bulat (default 0 jika kosong)'],
                'total_cicilan' => ['label' => 'Total Cicilan', 'required' => false, 'type' => 'int', 'desc' => 'Opsional, otomatis pokok + bunga jika kosong'],
                'keterangan' => ['label' => 'Keterangan', 'required' => false, 'type' => 'string', 'desc' => 'Catatan cicilan (opsional)'],
            ],
            'examples' => [
                ['CCL-001', 'Mobil Operasional', '2026-12-09', 2500000, 150000, 2650000, 'Angsuran ke-1'],
            ],
        ],
        'utilitas' => [
            'label' => 'Biaya Utilitas',
            'group' => 'Expenses',
            'permission_module' => 'expenses',
            'table' => 'utilitas',
            'key_column' => 'id_utilitas',
            'supports_upsert' => true,
            'columns' => [
                'id_utilitas' => ['label' => 'ID Utilitas', 'required' => true, 'type' => 'string', 'desc' => 'Kode unik utilitas (maks 30 karakter)'],
                'pembayaran' => ['label' => 'Pembayaran', 'required' => true, 'type' => 'string', 'desc' => 'Contoh: Listrik PLN, Internet Biznet, Air PDAM'],
                'tanggal' => ['label' => 'Tanggal', 'required' => true, 'type' => 'date', 'desc' => 'Format YYYY-MM-DD (contoh: 2026-12-09)'],
                'biaya' => ['label' => 'Biaya', 'required' => true, 'type' => 'int', 'desc' => 'Angka bulat tanpa Rp (contoh: 450000)'],
                'keterangan' => ['label' => 'Keterangan', 'required' => false, 'type' => 'string', 'desc' => 'Catatan pembayaran (opsional)'],
            ],
            'examples' => [
                ['UTL-001', 'Listrik PLN Gudang', '2026-12-09', 450000, 'Tagihan bulan Desember'],
            ],
        ],
    ];
}
