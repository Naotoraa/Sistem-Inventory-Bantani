<?php
require_once __DIR__ . '/../session_boot.php';

if (!isset($_SESSION['username'])) {
    header("Location: ../Menu/login.php?expired=1");
    exit();
}

require '../../config/conn.php';
require_once __DIR__ . '/../uang.php';
require_once __DIR__ . '/../access_control.php';
app_require_permission($conn, 'expenses', 'view');

$status = 'error';

// ========== HANDLE INSERT / UPDATE ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action        = $_POST['action'] ?? '';
    app_require_permission($conn, 'expenses', $action === 'update' ? 'update' : 'create');
    $id_utilitas   = $_POST['id_utilitas'] ?? '';

    // Ambil data dari form
    $pembayaran = $_POST['pembayaran'] ?? '';
    $tanggal    = $_POST['tanggal'] ?? '';
    // Biaya diterima dalam format Indonesia, misalnya 450.000,25. Nilainya
    // tetap berupa string sampai masuk basis data, karena DECIMAL menerima
    // teks apa adanya sementara float bisa menggeser angka terakhirnya.
    $biaya      = app_uang_parse($_POST['biaya'] ?? '');
    if ($biaya === null) {
        header('Location: ' . app_filter_url("../../pages/Expenses/utilitas.php", ['status' => $status]));
        exit();
    }
    $keterangan = $_POST['keterangan'] ?? '';

    if ($action === 'insert') {
        $stmt_check = $conn->prepare("SELECT id_utilitas FROM utilitas WHERE id_utilitas = ?");
        $stmt_check->bind_param("s", $id_utilitas);
        $stmt_check->execute();
        $stmt_check->store_result();

        if ($stmt_check->num_rows === 0) {
            $stmt = $conn->prepare("
                INSERT INTO utilitas 
                (id_utilitas, pembayaran, tanggal, biaya, keterangan, created_by, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, NOW())
            ");
            $created_by = $_SESSION['username'] ?? null;
            $stmt->bind_param("ssssss", $id_utilitas, $pembayaran, $tanggal, $biaya, $keterangan, $created_by);

            if ($stmt->execute()) {
                $status = 'inserted';
            }
            $stmt->close();
        }
        $stmt_check->close();
    } elseif ($action === 'update') {

        // Cek dulu ID ada atau nggak
        $stmt_check = $conn->prepare("SELECT id_utilitas FROM utilitas WHERE id_utilitas = ? AND deleted_at IS NULL");
        $stmt_check->bind_param("s", $id_utilitas);
        $stmt_check->execute();
        $stmt_check->store_result();

        if ($stmt_check->num_rows > 0) {
            $stmt = $conn->prepare("
                UPDATE utilitas 
                SET pembayaran=?, tanggal=?, biaya=?, keterangan=? 
                WHERE id_utilitas=? AND deleted_at IS NULL
            ");
            $stmt->bind_param("sssss", $pembayaran, $tanggal, $biaya, $keterangan, $id_utilitas);

            if ($stmt->execute()) {
                $status = 'updated';
            }
            $stmt->close();
        } else {
            $status = 'id_not_found';
        }

        $stmt_check->close();
    }

    header('Location: ' . app_filter_url("../../pages/Expenses/utilitas.php", ['status' => $status]));
    exit();
}

// ========== HANDLE DELETE ==========
if (isset($_GET['hapus_data'])) {
    app_require_permission($conn, 'expenses', 'delete');
    $id_utilitas = $_GET['hapus_data'];

    // Nama penghapusnya ikut dicatat supaya Trash bisa menampilkan
    // riwayat siapa yang membuang data ini.
    $deleted_by = $_SESSION['username'] ?? null;
    $stmt = $conn->prepare("UPDATE utilitas SET deleted_at = CURRENT_TIMESTAMP(6), deleted_by = ? WHERE id_utilitas = ? AND deleted_at IS NULL");
    $stmt->bind_param("ss", $deleted_by, $id_utilitas);
    $deleted = $stmt->execute() && $stmt->affected_rows > 0;
    $stmt->close();

    header('Location: ' . app_filter_url("../../pages/Expenses/utilitas.php", ['status' => ($deleted ? "deleted" : "error")]));
    exit();
}

// ========== HANDLE PREVIEW UPDATE ==========
$data_update = null;

if (isset($_GET['update_row'])) {
    app_require_permission($conn, 'expenses', 'update');
    $id_utilitas = $_GET['update_row'];

    $stmt = $conn->prepare("SELECT * FROM utilitas WHERE id_utilitas = ? AND deleted_at IS NULL");
    $stmt->bind_param("s", $id_utilitas);
    $stmt->execute();

    $result = $stmt->get_result();
    $data_update = $result->fetch_assoc();

    $stmt->close();
}
