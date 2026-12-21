<?php
require_once __DIR__ . '/../session_boot.php';

if (!isset($_SESSION['username'])) {
    header("Location: ../Menu/login.php?expired=1");
    exit();
}

require '../../config/conn.php';
require_once __DIR__ . '/../access_control.php';
app_require_permission($conn, 'inventory', 'view');

// INSERT 
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['action'])) {
    app_require_permission($conn, 'inventory', $_POST['action'] === 'update' ? 'update' : 'create');
    $id_barang  = $conn->real_escape_string($_POST['id_barang'] ?? '');
    $kategori   = $conn->real_escape_string($_POST['category'] ?? '');
    $qty        = (int) ($_POST['qty'] ?? 0);
    $tanggal    = $conn->real_escape_string($_POST['date'] ?? '');

    if ($_POST['action'] == 'update') {
        $id = (int) ($_POST['id'] ?? 0);

        $sql = "UPDATE barang_masuk SET qty = ?, tanggal_masuk = ? WHERE id = ? AND deleted_at IS NULL";
        $stmt = $conn->prepare($sql);

        if ($stmt) {
            $stmt->bind_param("isi", $qty, $tanggal, $id);
            if ($stmt->execute()) {
                echo "<script>window.location.href='" . app_filter_url("../../pages/Inventory/barang_masuk.php", ['status' => 'updated']) . "';</script>";
            } else {
                echo "<script>alert('Gagal Update: " . addslashes($stmt->error) . "'); window.history.back();</script>";
            }
            $stmt->close();
        } else {
            echo "<script>window.location.href='" . app_filter_url("../../pages/Inventory/barang_masuk.php", ['status' => 'error']) . "';</script>";
        }
    } elseif ($_POST['action'] == 'insert') {

        $created_by = $_SESSION['username'] ?? null;
        $sql = "INSERT INTO barang_masuk (id_barang, kategori, qty, tanggal_masuk, created_by) VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);

        if ($stmt) {
            $stmt->bind_param("ssiss", $id_barang, $kategori, $qty, $tanggal, $created_by);
            if ($stmt->execute()) {
                echo "<script>window.location.href='" . app_filter_url("../../pages/Inventory/barang_masuk.php", ['status' => 'inserted']) . "';</script>";
            } else {
                echo "<script>alert('Gagal menyimpan data: " . addslashes($stmt->error) . "'); window.history.back();</script>";
            }
            $stmt->close();
        } else {
            echo "<script>window.location.href='" . app_filter_url("../../pages/Inventory/barang_masuk.php", ['status' => 'error']) . "';</script>";
        }
    }
    $conn->close();
    exit();
}

// DELETE ACTION 
if (isset($_GET['hapus_data'])) {
    $id = $_GET['hapus_data'];
    app_require_permission($conn, 'inventory', 'delete');
    // Nama penghapusnya ikut dicatat supaya Trash bisa menampilkan
    // riwayat siapa yang membuang data ini.
    $deleted_by = $_SESSION['username'] ?? null;
    $sql = "UPDATE barang_masuk SET deleted_at = CURRENT_TIMESTAMP(6), deleted_by = ? WHERE id = ? AND deleted_at IS NULL";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $deleted_by, $id);

    if ($stmt->execute() && $stmt->affected_rows > 0) {
        echo "<script>window.location.href='" . app_filter_url("barang_masuk.php", ['status' => 'deleted']) . "';</script>";
    } else {
        echo "<script>window.location.href='" . app_filter_url("barang_masuk.php", ['status' => 'error']) . "';</script>";
    }
    $stmt->close();
    $conn->close();
    exit();
}

// UPDATE
$data_update = null;
if (isset($_GET['update_row'])) {
    app_require_permission($conn, 'inventory', 'update');
    $id = $conn->real_escape_string($_GET['update_row']);
    $query_update = $conn->query("
        SELECT bm.id, bm.id_barang, b.nama_barang, bm.kategori, bm.qty, b.satuan, bm.tanggal_masuk 
        FROM barang_masuk bm
        JOIN barang b ON bm.id_barang = b.id_barang
        WHERE bm.id = '$id' AND bm.deleted_at IS NULL AND b.deleted_at IS NULL LIMIT 1
    ");

    if ($query_update->num_rows < 1) {
        echo " location.href='../../pages/Inventory/barang_masuk.php'</script>";
        exit();
    }
    $data_update = $query_update->fetch_assoc();
}

$barangList = [];
$satuanSet = [];
$satuanList = [];

$result = $conn->query("SELECT * FROM barang WHERE deleted_at IS NULL");
while ($row = $result->fetch_assoc()) {
    $barangList[] = $row;
    $satuan = trim($row['satuan']);
    if ($satuan !== '' && !isset($satuanSet[$satuan])) {
        $satuanSet[$satuan] = true;
        $satuanList[] = $satuan;
    }
}

$cari = $_GET['cari'] ?? '';
$bulan = $_GET['bulan'] ?? '';
$conditions = [];
$conditions[] = "bm.deleted_at IS NULL";
$conditions[] = "b.deleted_at IS NULL";

if (!empty($cari)) {
    $cari = $conn->real_escape_string($cari);
    $conditions[] = "(bm.id_barang LIKE '%$cari%' 
                     OR b.nama_barang LIKE '%$cari%' 
                     OR b.kategori LIKE '%$cari%')";
}

if (!empty($bulan)) {
    $conditions[] = "DATE_FORMAT(bm.tanggal_masuk, '%Y-%m') = '" . $conn->real_escape_string($bulan) . "'";
}

$whereClause = '';
if (!empty($conditions)) {
    $whereClause = 'WHERE ' . implode(' AND ', $conditions);
}

$sql = "SELECT bm.id, bm.id_barang, b.nama_barang, bm.kategori, bm.qty, b.satuan, bm.tanggal_masuk
        FROM barang_masuk bm 
        JOIN barang b ON bm.id_barang = b.id_barang 
        $whereClause 
        ORDER BY bm.id DESC";

$result = $conn->query($sql);