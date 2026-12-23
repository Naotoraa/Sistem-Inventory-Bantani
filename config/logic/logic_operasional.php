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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    app_require_permission($conn, 'expenses', $action === 'update' ? 'update' : 'create');
    $sku = $_POST['sku'] ?? '';

    if (empty($sku)) {
        header('Location: ' . app_filter_url("../../pages/Expenses/operasional.php", ['status' => $status]));
        exit();
    }

    $tanggal = $_POST['tanggal'] ?? '';
    $nama = $_POST['nama'] ?? '';
    $qty = (int) ($_POST['qty'] ?? 0);
    $satuan = $_POST['satuan'] ?? '';
    $keterangan = $_POST['keterangan'] ?? '';

    // Tempat hanya boleh salah satu dari dua pilihan di form. Nilai lain
    // ditolak dan disimpan kosong, bukan diteruskan apa adanya.
    $tempat = app_tempat_sah($_POST['tempat'] ?? null);

    // Harga diterima dalam format Indonesia, misalnya 20.000,50.
    $harga = app_uang_parse($_POST['harga'] ?? '');
    if ($harga === null) {
        header('Location: ' . app_filter_url("../../pages/Expenses/operasional.php", ['status' => $status]));
        exit();
    }

    // Jumlah Total dihitung ulang di sini, tidak diambil dari kiriman
    // formulir. Isian itu readonly dan diisi JavaScript, jadi nilainya bisa
    // tertinggal atau diubah dari luar. Perkaliannya memakai satuan sen
    // supaya hasilnya tepat sampai angka terakhir.
    $jumlah = app_uang_kali($harga, $qty);

    if ($action === 'insert') {
        $stmt_check = $conn->prepare("SELECT sku FROM operasional WHERE sku = ?");
        $stmt_check->bind_param("s", $sku);
        $stmt_check->execute();
        $stmt_check->store_result();

        if ($stmt_check->num_rows === 0) {
            $created_by = $_SESSION['username'] ?? null;
            $stmt = $conn->prepare("INSERT INTO operasional (sku, tanggal, nama, qty, satuan, tempat, harga, jumlah, keterangan, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
            // harga dan jumlah diikat sebagai string, bukan double: DECIMAL menerima
              // teks apa adanya, sementara double bisa menggeser angka terakhir.
              $stmt->bind_param("sssissssss", $sku, $tanggal, $nama, $qty, $satuan, $tempat, $harga, $jumlah, $keterangan, $created_by);
            if ($stmt->execute()) {
                $status = 'inserted';
            }
            $stmt->close();
        }
        $stmt_check->close();
    } elseif ($action === 'update') {
        $stmt_check = $conn->prepare("SELECT sku FROM operasional WHERE sku = ? AND deleted_at IS NULL");
        $stmt_check->bind_param("s", $sku);
        $stmt_check->execute();
        $stmt_check->store_result();

        if ($stmt_check->num_rows > 0) {
            $stmt = $conn->prepare("UPDATE operasional SET tanggal=?, nama=?, qty=?, satuan=?, tempat=?, harga=?, jumlah=?, keterangan=? WHERE sku=? AND deleted_at IS NULL");
            $stmt->bind_param("ssissssss", $tanggal, $nama, $qty, $satuan, $tempat, $harga, $jumlah, $keterangan, $sku);
            if ($stmt->execute()) {
                $status = 'updated';
            }
            $stmt->close();
        }
        $stmt_check->close();
    }

    header('Location: ' . app_filter_url("../../pages/Expenses/operasional.php", ['status' => $status]));
    exit();
}

// === DELETE ===
if (isset($_GET['hapus_data'])) {
    app_require_permission($conn, 'expenses', 'delete');
    $sku = $_GET['hapus_data'];
    // Nama penghapusnya ikut dicatat supaya Trash bisa menampilkan
    // riwayat siapa yang membuang data ini.
    $deleted_by = $_SESSION['username'] ?? null;
    $stmt = $conn->prepare("UPDATE operasional SET deleted_at = CURRENT_TIMESTAMP(6), deleted_by = ? WHERE sku = ? AND deleted_at IS NULL");
    $stmt->bind_param("ss", $deleted_by, $sku);
    $deleted = $stmt->execute() && $stmt->affected_rows > 0;
    $stmt->close();
    header('Location: ' . app_filter_url("../../pages/Expenses/operasional.php", ['status' => ($deleted ? "deleted" : "error")]));
    exit();
}

// === PREVIEW UPDATE ===
$data_update = null;
if (isset($_GET['update_row'])) {
    app_require_permission($conn, 'expenses', 'update');
    $sku = $_GET['update_row'];
    $stmt = $conn->prepare("SELECT * FROM operasional WHERE sku = ? AND deleted_at IS NULL");
    $stmt->bind_param("s", $sku);
    $stmt->execute();
    $result = $stmt->get_result();
    $data_update = $result->fetch_assoc();
    $stmt->close();
}
