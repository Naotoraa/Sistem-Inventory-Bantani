<?php
require_once __DIR__ . '/../session_boot.php';

if (!isset($_SESSION['username'])) {
    header("Location: ../Menu/login.php?expired=1");
    exit();
}

require '../../config/conn.php';
require_once __DIR__ . '/../access_control.php';
app_require_permission($conn, 'inventory', 'view');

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

// ========== FILTER / SEARCH ==========
$cari = $_GET['cari'] ?? '';
$bulan = $_GET['bulan'] ?? '';
$conditions = [];
$conditions[] = "mg.deleted_at IS NULL";
$conditions[] = "b.deleted_at IS NULL";
if (!empty($cari)) {
    $cari = $conn->real_escape_string($cari);
    $conditions[] = "(mg.id_barang LIKE '%$cari%' 
                     OR b.nama_barang LIKE '%$cari%' 
                     OR b.kategori LIKE '%$cari%')";
}

if (!empty($bulan)) {
    $conditions[] = "DATE_FORMAT(mg.tanggal, '%Y-%m') = '$bulan'";
}

$whereClause = '';
if (!empty($conditions)) {
    $whereClause = 'WHERE ' . implode(' AND ', $conditions);
}

$sql = "
    SELECT mg.id, mg.id_barang, b.nama_barang, mg.kategori, mg.qty, b.satuan, mg.keterangan, mg.tanggal
    FROM barang_migrasi mg
    JOIN barang b ON mg.id_barang = b.id_barang
    $whereClause
    ORDER BY mg.id DESC
";
$result = $conn->query($sql);


// ========== SAVE ACTION ==========
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['action'])) {
    app_require_permission($conn, 'inventory', $_POST['action'] === 'update' ? 'update' : 'create');
    include '../../config/conn.php';

    $id_barang  = $conn->real_escape_string($_POST['id_barang'] ?? '');
    $kategori   = $conn->real_escape_string($_POST['category'] ?? '');
    $qty        = (int) ($_POST['qty'] ?? 0);
    $tanggal    = $conn->real_escape_string($_POST['date'] ?? '');
    $keterangan = $conn->real_escape_string($_POST['keterangan'] ?? '');

    if ($_POST['action'] == 'update') {
        $id = (int) ($_POST['id'] ?? 0);

        $sql = "UPDATE barang_migrasi SET qty = ?, tanggal = ? WHERE id = ? AND deleted_at IS NULL";
        $stmt = $conn->prepare($sql);

        if ($stmt) {
            $stmt->bind_param("isi", $qty, $tanggal, $id);
            if ($stmt->execute()) {
                echo "<script>window.location.href='" . app_filter_url("../../pages/Inventory/barang_migrasi.php", ['status' => 'updated']) . "';</script>";
            } else {
                echo "<script>alert('Gagal Update: " . addslashes($stmt->error) . "');</script>";
            }
            $stmt->close();
        } else {
            echo "<script>window.location.href='" . app_filter_url("../../pages/Inventory/barang_migrasi.php", ['status' => 'error']) . "';</script>";
        }
    } elseif ($_POST['action'] == 'insert') {
        $nama_barang = '';
        $satuan = '';
        $nameStmt = $conn->prepare("SELECT nama_barang, satuan FROM barang WHERE id_barang = ? LIMIT 1");
        $nameStmt->bind_param("s", $id_barang);
        $nameStmt->execute();
        $nameStmt->bind_result($nama_barang, $satuan);
        $nameStmt->fetch();
        $nameStmt->close();

        // INSERT
        $created_by = $_SESSION['username'] ?? null;
        $sql = "INSERT INTO barang_migrasi (id_barang, nama_barang, kategori, qty, satuan, tanggal, keterangan, created_by) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);

        if ($stmt) {
            $stmt->bind_param("sssissss", $id_barang, $nama_barang, $kategori, $qty, $satuan, $tanggal, $keterangan, $created_by);
            if ($stmt->execute()) {
                echo "<script>window.location.href='" . app_filter_url("../../pages/Inventory/barang_migrasi.php", ['status' => 'inserted']) . "';</script>";
            } else {
                echo "<script>alert('Gagal menyimpan data: " . addslashes($stmt->error) . "'); window.history.back();</script>";
            }
            $stmt->close();
        } else {
            echo "<script>window.location.href='" . app_filter_url("../../pages/Inventory/barang_migrasi.php", ['status' => 'error']) . "';</script>";
        }
    }

    $conn->close();
    exit;
}

// ========== DELETE ==========
if (isset($_GET['hapus_data'])) {
    $id = $_GET['hapus_data'];

    app_require_permission($conn, 'inventory', 'delete');
    // Nama penghapusnya ikut dicatat supaya Trash bisa menampilkan
    // riwayat siapa yang membuang data ini.
    $deleted_by = $_SESSION['username'] ?? null;
    $sql = "UPDATE barang_migrasi SET deleted_at = CURRENT_TIMESTAMP(6), deleted_by = ? WHERE id = ? AND deleted_at IS NULL";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $deleted_by, $id);

    if ($stmt->execute() && $stmt->affected_rows > 0) {
        echo "<script>window.location.href='" . app_filter_url("barang_migrasi.php", ['status' => 'deleted']) . "';</script>";
    } else {
        echo "<script>window.location.href='" . app_filter_url("barang_migrasi.php", ['status' => 'error']) . "';</script>";
    }

    $stmt->close();
    $conn->close();
    exit;
}

// ========== LOAD DATA UNTUK UPDATE ==========
if (isset($_GET['update_row'])) {
    app_require_permission($conn, 'inventory', 'update');
    $id = $_GET['update_row'];

    $data_update = $conn->query("
    SELECT bm.id, bm.id_barang, b.nama_barang, bm.kategori, bm.qty, b.satuan, bm.tanggal, bm.keterangan
    FROM barang_migrasi bm
    JOIN barang b ON bm.id_barang = b.id_barang
    WHERE bm.id = '$id' AND bm.deleted_at IS NULL AND b.deleted_at IS NULL
    LIMIT 1
");

    if ($data_update->num_rows < 1) {
        echo "<script>alert('Data sudah dihapus atau tidak ada'); location.href='../../pages/Inventory/barang_migrasi.php'</script>";
        exit();
    }

    $data_update = $data_update->fetch_assoc();
}