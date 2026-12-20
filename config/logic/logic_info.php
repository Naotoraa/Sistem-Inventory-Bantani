<?php

require '../../config/conn.php';
require_once __DIR__ . '/../access_control.php';
require_once __DIR__ . '/../search.php';
app_require_permission($conn, 'inventory', 'view');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=UTF-8');
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Token keamanan tidak valid.']);
        exit;
    }

    if (!app_user_can($conn, 'inventory', 'update')) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Anda tidak memiliki izin mengubah data barang.']);
        exit;
    }

    if (isset($_POST['action_info_update'])) {
        $id = trim((string) ($_POST['id_barang'] ?? ''));
        $field = trim((string) ($_POST['field'] ?? ''));
        $value = trim((string) ($_POST['value'] ?? ''));

        if (!in_array($field, ['nama_barang', 'satuan'], true) || $id === '' || $value === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Data tidak valid.']);
            exit;
        }

        $stmt = $conn->prepare("UPDATE barang SET {$field} = ? WHERE id_barang = ? AND deleted_at IS NULL");
        $stmt->bind_param('ss', $value, $id);
        $ok = $stmt->execute();
        $stmt->close();

        echo json_encode(['success' => $ok, 'field' => $field, 'value' => $value]);
        exit;
    }

    if (isset($_POST['action_info_upload_foto'])) {
        $idFoto = trim((string) ($_POST['id_barang_foto'] ?? ''));
        if ($idFoto !== '' && isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo((string) $_FILES['foto']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif'];
            if (in_array($ext, $allowed, true)) {
                $uploadDir = __DIR__ . '/../../pages/Inventory/uploads/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0775, true);
                }
                $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9_.-]/', '_', basename((string) $_FILES['foto']['name']));
                if (move_uploaded_file($_FILES['foto']['tmp_name'], $uploadDir . $fileName)) {
                    $fotoPath = 'uploads/' . $fileName;
                    $stmt = $conn->prepare("UPDATE barang SET foto = ? WHERE id_barang = ? AND deleted_at IS NULL");
                    $stmt->bind_param('ss', $fotoPath, $idFoto);
                    $stmt->execute();
                    $stmt->close();
                    echo json_encode(['success' => true, 'foto' => $fotoPath]);
                    exit;
                }
            }
        }
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Gagal mengunggah foto.']);
        exit;
    }
}

$cari = app_search_text($_GET['cari'] ?? '');
$requestedId = app_search_text($_GET['id_barang'] ?? '', 50);
$currentPage = app_search_page_number($_GET['page'] ?? 1);
// Penyaring periode sudah tidak ada di halaman ini, jadi stoknya dihitung
// lintas seluruh waktu. Dengan batas terbuka, kolom stok akhir berisi posisi
// sebenarnya hari ini, bukan posisi pada akhir bulan berjalan saja.
$monthRange = ['1000-01-01', '9999-12-31'];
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

$searchPage = app_search_paginate($conn, $baseSql, 'ORDER BY stock_rows.id_barang ASC', $queryTypes, $queryValues, $currentPage, 40);
$result = $searchPage['result'];
$searchStatusMessage = app_search_result_message(
    $searchPage['total'],
    $cari !== '' || $stockStatus !== '' || $requestedId !== ''
);
