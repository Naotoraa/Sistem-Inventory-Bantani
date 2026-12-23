<?php
require_once __DIR__ . '/../session_boot.php';

if (!isset($_SESSION['username'])) {
    header("Location: ../Menu/login.php?expired=1");
    exit();
}

require '../../config/conn.php';
require_once __DIR__ . '/../uang.php';
require_once __DIR__ . '/../tempat.php';
require_once __DIR__ . '/../access_control.php';
app_require_permission($conn, 'expenses', 'view');

$status = 'error';

// ========== HANDLE INSERT / UPDATE ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    app_require_permission($conn, 'expenses', $action === 'update' ? 'update' : 'create');
    $id_service = $_POST['id_service'] ?? '';

    // Validasi khusus untuk update (id_service wajib ada)
    if ($action === 'update' && empty($id_service)) {
        header('Location: ' . app_filter_url("../../pages/Expenses/services.php", ['status' => $status]));
        exit();
    }

    // Ambil data inputan
    $tanggal_service = $_POST['tanggal_service'] ?? '';
    $nama_barang     = $_POST['nama_barang'] ?? '';
    $keterangan      = $_POST['keterangan'] ?? '';
    $tempat          = app_tempat_sah($_POST['tempat'] ?? null);

    // Biaya diterima dalam format Indonesia, misalnya 250.000,75. Nilainya
    // tetap berupa string sampai masuk basis data: DECIMAL menerima teks
    // apa adanya, sementara float bisa menggeser angka terakhirnya.
    $biaya_service   = app_uang_parse($_POST['biaya_service'] ?? '');
    if ($biaya_service === null) {
        header('Location: ' . app_filter_url("../../pages/Expenses/services.php", ['status' => $status]));
        exit();
    }

    // Validasi ID service wajib
    if (empty($id_service)) {
        header('Location: ' . app_filter_url("../../pages/Expenses/services.php", ['status' => 'error_idservice_kosong']));
        exit();
    }

    if ($action === 'insert') {
        // Cek apakah id_service sudah ada
        $stmt_check = $conn->prepare("SELECT id_service FROM service WHERE id_service = ?");
        $stmt_check->bind_param("s", $id_service);
        $stmt_check->execute();
        $stmt_check->store_result();

        if ($stmt_check->num_rows === 0) {
            $created_by = $_SESSION['username'] ?? null;
            $stmt = $conn->prepare("INSERT INTO service (id_service, tanggal_service, nama_barang, tempat, keterangan, biaya_service, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
            $stmt->bind_param("sssssss", $id_service, $tanggal_service, $nama_barang, $tempat, $keterangan, $biaya_service, $created_by);
            if ($stmt->execute()) {
                $status = 'inserted';
            }
            $stmt->close();
        }
        $stmt_check->close();
    } elseif ($action === 'update') {
        // Cek apakah id_service ada di DB
        $stmt_check = $conn->prepare("SELECT id_service FROM service WHERE id_service = ? AND deleted_at IS NULL");
        $stmt_check->bind_param("s", $id_service);
        $stmt_check->execute();
        $stmt_check->store_result();

        if ($stmt_check->num_rows > 0) {
            $stmt = $conn->prepare("UPDATE service SET tanggal_service=?, nama_barang=?, tempat=?, keterangan=?, biaya_service=? WHERE id_service=? AND deleted_at IS NULL");
            $stmt->bind_param("ssssss", $tanggal_service, $nama_barang, $tempat, $keterangan, $biaya_service, $id_service);
            if ($stmt->execute()) {
                $status = 'updated';
            }
            $stmt->close();
        }
        $stmt_check->close();
    }

    header('Location: ' . app_filter_url("../../pages/Expenses/services.php", ['status' => $status]));
    exit();
}

// ========== HANDLE DELETE ==========
if (isset($_GET['hapus_data'])) {
    app_require_permission($conn, 'expenses', 'delete');
    $id_service = $_GET['hapus_data'];
    // Nama penghapusnya ikut dicatat supaya Trash bisa menampilkan
    // riwayat siapa yang membuang data ini.
    $deleted_by = $_SESSION['username'] ?? null;
    $stmt = $conn->prepare("UPDATE service SET deleted_at = CURRENT_TIMESTAMP(6), deleted_by = ? WHERE id_service = ? AND deleted_at IS NULL");
    $stmt->bind_param("ss", $deleted_by, $id_service);
    $deleted = $stmt->execute() && $stmt->affected_rows > 0;
    $stmt->close();
    header('Location: ' . app_filter_url("../../pages/Expenses/services.php", ['status' => ($deleted ? "deleted" : "error")]));
    exit();
}

// ========== HANDLE PREVIEW UPDATE ==========
$data_update = null;
if (isset($_GET['update_row'])) {
    app_require_permission($conn, 'expenses', 'update');
    $id_service = $_GET['update_row'];
    $stmt = $conn->prepare("SELECT * FROM service WHERE id_service = ? AND deleted_at IS NULL");
    $stmt->bind_param("s", $id_service);
    $stmt->execute();
    $result = $stmt->get_result();
    $data_update = $result->fetch_assoc();
    $stmt->close();
}