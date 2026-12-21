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

    // Ambil satuan unik
    $satuan = trim($row['satuan']);
    if ($satuan !== '' && !isset($satuanSet[$satuan])) {
        $satuanSet[$satuan] = true;
        $satuanList[] = $satuan;
    }
}
//Search Action
$cari = $_GET['cari'] ?? '';
$bulan = $_GET['bulan'] ?? '';
$conditions = [];
$conditions[] = "er.deleted_at IS NULL";
$conditions[] = "b.deleted_at IS NULL";

if (!empty($cari)) {
    $cari = $conn->real_escape_string($cari);
    $conditions[] = "(er.id_barang LIKE '%$cari%' 
                      OR b.nama_barang LIKE '%$cari%' 
                      OR er.kategori LIKE '%$cari%')";
}

if (!empty($bulan)) {
    $conditions[] = "DATE_FORMAT(tanggal, '%Y-%m') = '$bulan'";
}
$whereClause = '';
if (!empty($conditions)) {
    $whereClause = 'WHERE ' . implode(' AND ', $conditions);
}
$sql = "
    SELECT er.id, er.id_barang, b.nama_barang, er.kategori, er.qty, er.tanggal, er.keterangan
    FROM barang_eror er
    JOIN barang b ON er.id_barang = b.id_barang
    $whereClause
    ORDER BY er.id DESC
";
$result = $conn->query($sql);

// Save Action
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['action'])) {
    app_require_permission($conn, 'inventory', $_POST['action'] === 'update' ? 'update' : 'create');
    include '../../config/conn.php'; // koneksi

    // Fungsi stok sekarang
    function getStokSaatIni($conn, $id_barang)
    {
        $masuk   = (int) (mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(qty) AS total FROM barang_masuk WHERE id_barang = '$id_barang' AND deleted_at IS NULL"))['total'] ?? 0);
        $keluar  = (int) (mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(qty) AS total FROM barang_keluar WHERE id_barang = '$id_barang' AND deleted_at IS NULL"))['total'] ?? 0);
        $migrasi = (int) (mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(qty) AS total FROM barang_migrasi WHERE id_barang = '$id_barang' AND deleted_at IS NULL"))['total'] ?? 0);
        $eror    = (int) (mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(qty) AS total FROM barang_eror WHERE id_barang = '$id_barang' AND deleted_at IS NULL"))['total'] ?? 0);

        return $masuk - $keluar + $migrasi - $eror;
    }

    // ================= UPDATE =================
    if ($_POST['action'] == 'update') {
        $id = (int) ($_POST['id'] ?? 0);
        $tanggal = $conn->real_escape_string($_POST['date'] ?? '');
        $qty = (int) ($_POST['qty'] ?? 0);

        $lookup = $conn->prepare("SELECT id_barang, qty FROM barang_eror WHERE id = ? AND deleted_at IS NULL");
        $lookup->bind_param("i", $id);
        $lookup->execute();
        $lookup->bind_result($id_barang, $qty_lama);
        if (!$lookup->fetch()) {
            $lookup->close();
            header('Location: ' . app_filter_url("../../pages/Inventory/barang_eror.php", ['status' => 'error']));
            exit;
        }
        $lookup->close();

        $stok_sekarang = getStokSaatIni($conn, $id_barang) + (int) $qty_lama;

        if ($qty > $stok_sekarang) {
            header('Location: ' . app_filter_url("../../pages/Inventory/barang_eror.php", ['error' => 'overstock', 'stok' => $stok_sekarang]));
            exit;
        }

        $sql = "UPDATE barang_eror SET qty = ?, tanggal = ? WHERE id = ? AND deleted_at IS NULL";
        $stmt = $conn->prepare($sql);

        if ($stmt) {
            $stmt->bind_param("isi", $qty, $tanggal, $id);
            if ($stmt->execute()) {
                echo "<script>window.location.href='" . app_filter_url("../../pages/Inventory/barang_eror.php", ['status' => 'updated']) . "';</script>";
            } else {
                echo "<script>alert('Gagal Update: " . addslashes($stmt->error) . "');</script>";
            }
            $stmt->close();
        }
        $conn->close();
    }

    // ================= INSERT =================
    elseif ($_POST['action'] == 'insert') {
        $id_barang  = $conn->real_escape_string($_POST['id_barang'] ?? '');
        $kategori   = $conn->real_escape_string($_POST['category'] ?? '');
        $tanggal    = $conn->real_escape_string($_POST['date'] ?? '');
        $keterangan = $conn->real_escape_string($_POST['keterangan'] ?? '');
        $qty        = (int) ($_POST['qty'] ?? 0);

        $stok_sekarang = max(0, getStokSaatIni($conn, $id_barang));

        if ($qty > $stok_sekarang) {
            header('Location: ' . app_filter_url("../../pages/Inventory/barang_eror.php", ['error' => 'overstock', 'stok' => $stok_sekarang]));
            exit;
        }

        $nama_barang = '';
        $satuan = '';
        $nameStmt = $conn->prepare("SELECT nama_barang, satuan FROM barang WHERE id_barang = ? LIMIT 1");
        $nameStmt->bind_param("s", $id_barang);
        $nameStmt->execute();
        $nameStmt->bind_result($nama_barang, $satuan);
        $nameStmt->fetch();
        $nameStmt->close();

        $created_by = $_SESSION['username'] ?? null;
        $sql = "INSERT INTO barang_eror (id_barang, nama_barang, kategori, qty, satuan, tanggal, keterangan, created_by) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);

        if ($stmt) {
            $stmt->bind_param("sssissss", $id_barang, $nama_barang, $kategori, $qty, $satuan, $tanggal, $keterangan, $created_by);
            if ($stmt->execute()) {
                echo "<script>window.location.href='" . app_filter_url("../../pages/Inventory/barang_eror.php", ['status' => 'inserted']) . "';</script>";
            } else {
                echo "<script>alert('Gagal menyimpan data: " . addslashes($stmt->error) . "'); window.history.back();</script>";
            }
            $stmt->close();
        }
        $conn->close();
    }
}

//Delete Action
if (isset($_GET['hapus_data'])) {
    $id = $_GET['hapus_data'];

    app_require_permission($conn, 'inventory', 'delete');
    // Nama penghapusnya ikut dicatat supaya Trash bisa menampilkan
    // riwayat siapa yang membuang data ini.
    $deleted_by = $_SESSION['username'] ?? null;
    $sql = "UPDATE barang_eror SET deleted_at = CURRENT_TIMESTAMP(6), deleted_by = ? WHERE id = ? AND deleted_at IS NULL";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $deleted_by, $id);

    if ($stmt->execute() && $stmt->affected_rows > 0) {
        echo "<script>window.location.href='" . app_filter_url("barang_eror.php", ['status' => 'deleted']) . "';</script>";
    } else {
        echo "<script>window.location.href='" . app_filter_url("barang_eror.php", ['status' => 'error']) . "';</script>";
    }

    $stmt->close();
    $conn->close();
    exit;
}

//Update Action
if (isset($_GET['update_row'])) {
    $id = $conn->real_escape_string($_GET['update_row']);

    app_require_permission($conn, 'inventory', 'update');
    $data_update = $conn->query("SELECT * FROM barang_eror WHERE id = '$id' AND deleted_at IS NULL LIMIT 1");

    if (!$data_update || $data_update->num_rows < 1) {
        echo "<script>alert('Data sudah dihapus atau tidak ada'); location.href='../../pages/Inventory/barang_eror.php'</script>";
        exit();
    }

    $data_update = $data_update->fetch_assoc();
}
