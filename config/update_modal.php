<?php
require 'conn.php';
require_once __DIR__ . '/access_control.php';
app_require_permission($conn, 'inventory', 'update');

if (isset($_POST['id_barang'], $_POST['field'], $_POST['value'])) {
    $id = $_POST['id_barang'];
    $field = $_POST['field'];
    $value = $_POST['value'];

    // keamanan: whitelist field yg boleh diupdate
    $allowed = ['nama_barang', 'satuan'];
    if (!in_array($field, $allowed)) {
        echo "field tidak valid";
        exit;
    }

    $stmt = $conn->prepare("UPDATE barang SET $field = ? WHERE id_barang = ? AND deleted_at IS NULL");
    $stmt->bind_param("ss", $value, $id);

    if ($stmt->execute()) {
        echo "ok";
    } else {
        echo "error";
    }
}