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
    $action      = $_POST['action'] ?? '';
    app_require_permission($conn, 'expenses', $action === 'update' ? 'update' : 'create');
    $id_cicilan  = $_POST['id_cicilan'] ?? '';

    // Ambil data dari form
    $no_cicilan      = $_POST['no_cicilan'] ?? '';
    $nama_barang     = $_POST['nama_barang'] ?? '';
    $tanggal_cicilan = $_POST['tanggal_cicilan'] ?? '';
    // Pokok dan bunga diterima dalam format Indonesia, misalnya 2.220.000,50.
    $pokok_cicilan   = app_uang_parse($_POST['pokok_cicilan'] ?? '');
    $bunga_cicilan   = app_uang_parse($_POST['bunga_cicilan'] ?? '');
    if ($pokok_cicilan === null || $bunga_cicilan === null) {
        header('Location: ' . app_filter_url("../../pages/Expenses/cicilan.php", ['status' => $status]));
        exit();
    }

    // Total dihitung ulang di sini, tidak diambil dari kiriman formulir.
    // Isian totalnya readonly dan diisi JavaScript, jadi nilainya bisa
    // tertinggal atau diubah dari luar. Penjumlahannya memakai satuan sen
    // supaya hasilnya tepat sampai angka terakhir.
    $total_cicilan   = app_uang_jumlah($pokok_cicilan, $bunga_cicilan);
    $keterangan      = $_POST['keterangan'] ?? '';

    if ($action === 'insert') {
        $stmt_check = $conn->prepare("SELECT id_cicilan FROM cicilan WHERE no_cicilan = ?");
        $stmt_check->bind_param("s", $no_cicilan);
        $stmt_check->execute();
        $stmt_check->store_result();

        if ($stmt_check->num_rows === 0) {
            $stmt = $conn->prepare("
                INSERT INTO cicilan 
                (no_cicilan, nama_barang, tanggal_cicilan, pokok_cicilan, bunga_cicilan, total_cicilan, keterangan, created_by, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $created_by = $_SESSION['username'] ?? null;
            // Nilai uang diikat sebagai string, bukan double: DECIMAL menerima teks
            // apa adanya, sementara double bisa menggeser angka terakhir.
            $stmt->bind_param("ssssssss", $no_cicilan, $nama_barang, $tanggal_cicilan, $pokok_cicilan, $bunga_cicilan, $total_cicilan, $keterangan, $created_by);

            if ($stmt->execute()) {
                $status = 'inserted';
            }
            $stmt->close();
        }
        $stmt_check->close();
    } elseif ($action === 'update') {
        // Pastikan id_cicilan ada
        $stmt_check = $conn->prepare("SELECT id_cicilan FROM cicilan WHERE id_cicilan = ? AND deleted_at IS NULL");
        $stmt_check->bind_param("i", $id_cicilan);
        $stmt_check->execute();
        $stmt_check->store_result();

        if ($stmt_check->num_rows > 0) {
            $stmt = $conn->prepare("
                UPDATE cicilan 
                SET no_cicilan=?, nama_barang=?, tanggal_cicilan=?, pokok_cicilan=?, bunga_cicilan=?, total_cicilan=?, keterangan=? 
                WHERE id_cicilan=? AND deleted_at IS NULL
            ");
            $stmt->bind_param("sssssssi", $no_cicilan, $nama_barang, $tanggal_cicilan, $pokok_cicilan, $bunga_cicilan, $total_cicilan, $keterangan, $id_cicilan);

            if ($stmt->execute()) {
                $status = 'updated';
            }
            $stmt->close();
        } else {
            $status = 'id_not_found';
        }
        $stmt_check->close();
    }

    header('Location: ' . app_filter_url("../../pages/Expenses/cicilan.php", ['status' => $status]));
    exit();
}

// ========== HANDLE DELETE ==========
if (isset($_GET['hapus_data'])) {
    app_require_permission($conn, 'expenses', 'delete');
    $id_cicilan = $_GET['hapus_data'];
    // Nama penghapusnya ikut dicatat supaya Trash bisa menampilkan
    // riwayat siapa yang membuang data ini.
    $deleted_by = $_SESSION['username'] ?? null;
    $stmt = $conn->prepare("UPDATE cicilan SET deleted_at = CURRENT_TIMESTAMP(6), deleted_by = ? WHERE id_cicilan = ? AND deleted_at IS NULL");
    $stmt->bind_param("si", $deleted_by, $id_cicilan);
    $deleted = $stmt->execute() && $stmt->affected_rows > 0;
    $stmt->close();
    header('Location: ' . app_filter_url("../../pages/Expenses/cicilan.php", ['status' => ($deleted ? "deleted" : "error")]));
    exit();
}

// ========== HANDLE PREVIEW UPDATE ==========
$data_update = null;
if (isset($_GET['update_row'])) {
    app_require_permission($conn, 'expenses', 'update');
    $id_cicilan = $_GET['update_row'];
    $stmt = $conn->prepare("SELECT * FROM cicilan WHERE id_cicilan = ? AND deleted_at IS NULL");
    $stmt->bind_param("i", $id_cicilan);
    $stmt->execute();
    $result = $stmt->get_result();
    $data_update = $result->fetch_assoc();
    $stmt->close();
}
