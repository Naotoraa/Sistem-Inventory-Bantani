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

//Search Action
$cari = $_GET['cari'] ?? '';
$bulan = $_GET['bulan'] ?? '';
$minggu = $_GET['minggu'] ?? '';
$conditions = [];
$conditions[] = "bk.deleted_at IS NULL";
$conditions[] = "b.deleted_at IS NULL";

// Filter pencarian
if (!empty($cari)) {
    $cari = $conn->real_escape_string($cari);
    $conditions[] = "(bk.id_barang LIKE '%$cari%' 
                     OR b.nama_barang LIKE '%$cari%' 
                     OR bk.kategori LIKE '%$cari%')";
}

// Filter bulan dan minggu
if (!empty($bulan)) {
    [$tahun, $bulanNum] = explode('-', $bulan);
    $bulanNum = str_pad($bulanNum, 2, '0', STR_PAD_LEFT); // pastikan dua digit

    // Default: seluruh bulan
    $start = "$tahun-$bulanNum-01";
    $end = date("Y-m-t", strtotime($start)); // akhir bulan

    if (!empty($minggu)) {
        switch ((int) $minggu) {
            case 1:
                $start = "$tahun-$bulanNum-01";
                $end = "$tahun-$bulanNum-07";
                break;
            case 2:
                $start = "$tahun-$bulanNum-08";
                $end = "$tahun-$bulanNum-14";
                break;
            case 3:
                $start = "$tahun-$bulanNum-15";
                $end = "$tahun-$bulanNum-21";
                break;
            case 4:
                $start = "$tahun-$bulanNum-22";
                $end = date("Y-m-t", strtotime("$tahun-$bulanNum-01"));
                break;
        }
    }

    $conditions[] = "tanggal_keluar BETWEEN '$start' AND '$end'";
}

$whereClause = '';
if (!empty($conditions)) {
    $whereClause = 'WHERE ' . implode(' AND ', $conditions);
}

// Mengambil satu kategori per barang dan tanggal agar agregasi sesuai
// ONLY_FULL_GROUP_BY. Dipakai MIN() dan bukan ANY_VALUE(): hasilnya sama
// karena satu barang pada satu tanggal hanya punya satu kategori, tetapi
// ANY_VALUE() tidak dikenal MariaDB di bawah 10.5 dan membuat halaman ini
// mati dengan fatal error di hosting.
$sql = "
    SELECT 
        bk.id_barang,
        b.nama_barang,
        MIN(bk.kategori) AS kategori,
        SUM(bk.qty) as total_qty,
        b.satuan,
        bk.tanggal_keluar
    FROM barang_keluar bk
    JOIN barang b ON bk.id_barang = b.id_barang
    $whereClause
    GROUP BY bk.id_barang, b.nama_barang, b.satuan, bk.tanggal_keluar
    ORDER BY bk.tanggal_keluar DESC
";
$result = $conn->query($sql);

// ========== SAVE ACTION ==========
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['action'])) {
    app_require_permission($conn, 'inventory', $_POST['action'] === 'update' ? 'update' : 'create');

    // 🔍 FUNCTION HITUNG STOK (cukup 1x, ga usah diulang)
    function getStokSaatIni($conn, $id_barang)
    {
        $masuk = (int) mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(qty) AS total FROM barang_masuk WHERE id_barang = '$id_barang' AND deleted_at IS NULL"))['total'] ?? 0;
        $keluar = (int) mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(qty) AS total FROM barang_keluar WHERE id_barang = '$id_barang' AND deleted_at IS NULL"))['total'] ?? 0;
        $migrasi = (int) mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(qty) AS total FROM barang_migrasi WHERE id_barang = '$id_barang' AND deleted_at IS NULL"))['total'] ?? 0;
        $eror = (int) mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(qty) AS total FROM barang_eror WHERE id_barang = '$id_barang' AND deleted_at IS NULL"))['total'] ?? 0;

        return $masuk - $keluar + $migrasi - $eror;
    }

    // ✏️ UPDATE (EDIT DATA)
    if ($_POST['action'] == 'update') {

        $id_barang_old = $conn->real_escape_string(trim($_POST['id_barang_old'] ?? ''));
        $tanggal_old = $conn->real_escape_string($_POST['tanggal_old'] ?? '');
        $qty = (int) ($_POST['qty'] ?? 0);
        $tanggal_keluar = $conn->real_escape_string($_POST['date'] ?? '');

        if (empty($id_barang_old) || empty($tanggal_old) || empty($tanggal_keluar) || $qty <= 0) {
            echo "<script>alert('Gagal: Data tidak boleh kosong dan QTY harus lebih dari 0!'); window.history.back();</script>";
            exit;
        }

        $existing = $conn->prepare("
            SELECT MAX(kategori), SUM(qty)
            FROM barang_keluar
            WHERE id_barang = ? AND tanggal_keluar = ? AND deleted_at IS NULL
        ");
        $existing->bind_param("ss", $id_barang_old, $tanggal_old);
        $existing->execute();
        $existing->bind_result($kategori_lama, $qty_lama);
        $recordFound = $existing->fetch() && $qty_lama !== null;
        $existing->close();

        if (!$recordFound) {
            header('Location: ' . app_filter_url("../../pages/Inventory/barang_keluar.php", ['status' => 'error']));
            exit;
        }

        $stok = max(0, getStokSaatIni($conn, $id_barang_old) + (int) $qty_lama);

        if ($qty > $stok) {
            header('Location: ' . app_filter_url("../../pages/Inventory/barang_keluar.php", ['error' => 'overstock', 'stok' => $stok]));
            exit;
        }

        try {
            $conn->begin_transaction();
            $del = $conn->prepare("
                UPDATE barang_keluar SET deleted_at = CURRENT_TIMESTAMP(6)
                WHERE id_barang = ? AND tanggal_keluar = ? AND deleted_at IS NULL
            ");
            $del->bind_param("ss", $id_barang_old, $tanggal_old);
            $deleted = $del->execute() && $del->affected_rows > 0;
            $del->close();

            if (!$deleted) {
                $conn->rollback();
                header('Location: ' . app_filter_url("../../pages/Inventory/barang_keluar.php", ['status' => 'error']));
                exit;
            }

            $nama_barang = '';
            $satuan = '';
            $nameStmt = $conn->prepare("SELECT nama_barang, satuan FROM barang WHERE id_barang = ? LIMIT 1");
            $nameStmt->bind_param("s", $id_barang_old);
            $nameStmt->execute();
            $nameStmt->bind_result($nama_barang, $satuan);
            $nameStmt->fetch();
            $nameStmt->close();

            $insert = $conn->prepare("
                INSERT INTO barang_keluar (id_barang, nama_barang, kategori, qty, satuan, tanggal_keluar, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $created_by = $_SESSION['username'] ?? null;
            $insert->bind_param("sssisss", $id_barang_old, $nama_barang, $kategori_lama, $qty, $satuan, $tanggal_keluar, $created_by);
            $saved = $insert->execute();
            $insert->close();

            if (!$saved) {
                $conn->rollback();
                header('Location: ' . app_filter_url("../../pages/Inventory/barang_keluar.php", ['status' => 'error']));
                exit;
            }

            $conn->commit();
            header('Location: ' . app_filter_url("../../pages/Inventory/barang_keluar.php", ['status' => 'updated']));
        } catch (mysqli_sql_exception $exception) {
            $conn->rollback();
            error_log("Failed to update outgoing stock record: " . $exception->getMessage());
            header('Location: ' . app_filter_url("../../pages/Inventory/barang_keluar.php", ['status' => 'error']));
        }
        exit;
    } elseif ($_POST['action'] == 'insert') {

        $id_barang = $conn->real_escape_string($_POST['id_barang'] ?? '');
        $kategori = $conn->real_escape_string($_POST['category'] ?? '');
        $qty = (int) ($_POST['qty'] ?? 0);
        $tanggal_keluar = $conn->real_escape_string($_POST['date'] ?? '');

        // Cek darurat biar data aman
        if (empty($id_barang) || empty($tanggal_keluar) || $qty <= 0) {
            echo "<script>alert('Gagal: Data tidak boleh kosong dan QTY harus lebih dari 0!'); window.history.back();</script>";
            exit;
        }

        $stok = max(0, getStokSaatIni($conn, $id_barang));

        if ($qty > $stok) {
            header('Location: ' . app_filter_url("../../pages/Inventory/barang_keluar.php", ['error' => 'overstock', 'stok' => $stok]));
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

        $stmt = $conn->prepare("
            INSERT INTO barang_keluar (id_barang, nama_barang, kategori, qty, satuan, tanggal_keluar, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $created_by = $_SESSION['username'] ?? null;
        $stmt->bind_param("sssisss", $id_barang, $nama_barang, $kategori, $qty, $satuan, $tanggal_keluar, $created_by);

        if ($stmt->execute()) {
            echo "<script>window.location.href='" . app_filter_url("../../pages/Inventory/barang_keluar.php", ['status' => 'inserted']) . "';</script>";
        } else {
            echo "<script>alert('Gagal simpan: " . addslashes($stmt->error) . "'); window.history.back();</script>";
        }
        $stmt->close();
        exit;
    }
}

// ========== DELETE ACTION (versi grouping) ==========
if (isset($_GET['hapus_data']) && isset($_GET['tgl'])) {

    $id_barang = $conn->real_escape_string($_GET['hapus_data']);
    $tanggal = $conn->real_escape_string($_GET['tgl']);

    app_require_permission($conn, 'inventory', 'delete');
    // Nama penghapusnya ikut dicatat supaya Trash bisa menampilkan
    // riwayat siapa yang membuang data ini.
    $deleted_by = $_SESSION['username'] ?? null;
    $sql = "UPDATE barang_keluar SET deleted_at = CURRENT_TIMESTAMP(6), deleted_by = ? WHERE id_barang = ? AND tanggal_keluar = ? AND deleted_at IS NULL";
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        die("Prepare gagal: " . $conn->error);
    }

    $stmt->bind_param("sss", $deleted_by, $id_barang, $tanggal);

    if ($stmt->execute() && $stmt->affected_rows > 0) {
        echo "<script>window.location.href='" . app_filter_url("barang_keluar.php", ['status' => 'deleted']) . "';</script>";
    } else {
        echo "<script>window.location.href='" . app_filter_url("barang_keluar.php", ['status' => 'error']) . "';</script>";
    }
    $stmt->close();
    $conn->close();
    exit();
}

// ========== GET DATA UNTUK UPDATE (versi grouping) ==========
$data_update = null;
if (isset($_GET['update_row']) && isset($_GET['tgl'])) {
    app_require_permission($conn, 'inventory', 'update');

    $id_barang = $conn->real_escape_string($_GET['update_row']);
    $tanggal = $conn->real_escape_string($_GET['tgl']);
    $stmt = $conn->prepare("
        SELECT 
            bk.id_barang,
            b.nama_barang,
            bk.kategori,
            b.satuan,
            SUM(bk.qty) as qty,
            bk.tanggal_keluar
        FROM barang_keluar bk
        JOIN barang b ON bk.id_barang = b.id_barang
        WHERE bk.id_barang = ? AND bk.tanggal_keluar = ? AND bk.deleted_at IS NULL AND b.deleted_at IS NULL
        GROUP BY bk.id_barang, b.nama_barang, bk.kategori, b.satuan, bk.tanggal_keluar
        LIMIT 1
    ");

    if (!$stmt) {
        die("Prepare gagal: " . $conn->error);
    }

    $stmt->bind_param("ss", $id_barang, $tanggal);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows < 1) {
        echo "<script>alert('Data tidak ditemukan'); location.href='barang_keluar.php'</script>";
        exit();
    }

    $data_update = $result->fetch_assoc();
    $stmt->close();
}
