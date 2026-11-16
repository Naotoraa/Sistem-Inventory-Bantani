<?php

require '../../config/conn.php';
require_once __DIR__ . '/../access_control.php';
require_once __DIR__ . '/../search.php';
app_require_permission($conn, 'inventory', 'view');

$cari = app_search_text($_GET['cari'] ?? '');
$requestedId = app_search_text($_GET['id_barang'] ?? '', 50);
$currentPage = app_search_page_number($_GET['page'] ?? 1);
$monthRange = app_search_month_range(date('Y-m'));
$stockQuery = app_inventory_stock_query($monthRange);
$baseSql = $stockQuery['sql'];
$queryTypes = $stockQuery['types'];
$queryValues = $stockQuery['values'];

if ($requestedId !== '') {
    $baseSql .= ' AND b.id_barang = ?';
    $queryTypes .= 's';
    $queryValues[] = $requestedId;
}

if ($cari !== '') {
    $baseSql .= ' AND (LOWER(b.id_barang) LIKE LOWER(?) OR LOWER(b.nama_barang) LIKE LOWER(?) OR LOWER(b.kategori) LIKE LOWER(?))';
    $searchPattern = '%' . $cari . '%';
    $queryTypes .= 'sss';
    array_push($queryValues, $searchPattern, $searchPattern, $searchPattern);
}

$stockStatus = app_search_text($_GET['status'] ?? '', 20);
if (!in_array($stockStatus, ['available', 'low', 'out'], true)) {
    $stockStatus = '';
}

$baseSql = 'SELECT stock_rows.* FROM (' . $baseSql . ') AS stock_rows';
if ($stockStatus === 'available') {
    $baseSql .= ' WHERE stock_rows.stok_akhir > ?';
    $queryTypes .= 'i';
    $queryValues[] = APP_LOW_STOCK_THRESHOLD;
} elseif ($stockStatus === 'low') {
    $baseSql .= ' WHERE stock_rows.stok_akhir > 0 AND stock_rows.stok_akhir <= ?';
    $queryTypes .= 'i';
    $queryValues[] = APP_LOW_STOCK_THRESHOLD;
} elseif ($stockStatus === 'out') {
    $baseSql .= ' WHERE stock_rows.stok_akhir <= 0';
}

$searchPage = app_search_paginate($conn, $baseSql, 'ORDER BY stock_rows.id_barang ASC', $queryTypes, $queryValues, $currentPage);
$result = $searchPage['result'];
$searchStatusMessage = app_search_result_message(
    $searchPage['total'],
    $cari !== '' || $stockStatus !== '' || $requestedId !== ''
);
