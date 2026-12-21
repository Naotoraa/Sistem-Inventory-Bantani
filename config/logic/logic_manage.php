<?php
require_once __DIR__ . '/../session_boot.php';
if (empty($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (!isset($_SESSION['username'])) {
  header("Location: ../Menu/login.php?expired=1");
  exit();
}

require '../../config/conn.php';
require_once __DIR__ . '/../access_control.php';
require_once __DIR__ . '/../search.php';
app_require_permission($conn, 'inventory', 'view');
$cari = app_search_text($_GET['cari'] ?? '');
$bulan = app_search_text($_GET['bulan'] ?? date('Y-m'), 7);
if (app_search_month_range($bulan) === null) {
  $bulan = date('Y-m');
}
// Rentang tanggal mengalahkan pilihan bulan kalau penggunanya mengisinya.
$tglDari = app_search_text($_GET['tgl_dari'] ?? '', 10);
$tglSampai = app_search_text($_GET['tgl_sampai'] ?? '', 10);
$monthRange = app_search_period_bounds($bulan, $tglDari, $tglSampai);
$stockStatus = app_search_text($_GET['status'] ?? '', 20);
if (!in_array($stockStatus, ['available', 'low', 'out'], true)) {
  $stockStatus = '';
}
// Daftar kategori untuk penyaring di toolbar, diambil dari data barang yang
// masih hidup supaya pilihannya selalu mengikuti isi gudang.
$categoryOptions = [];
$categoryResult = $conn->query("SELECT DISTINCT kategori FROM barang WHERE deleted_at IS NULL AND kategori IS NOT NULL AND TRIM(kategori) <> '' ORDER BY kategori");
if ($categoryResult) {
  while ($row = $categoryResult->fetch_assoc()) {
    $categoryOptions[] = $row['kategori'];
  }
}
$selectedCategory = app_search_text($_GET['kategori'] ?? '', 150);
if ($selectedCategory !== '' && !in_array($selectedCategory, $categoryOptions, true)) {
  $selectedCategory = '';
}
$currentPage = app_search_page_number($_GET['page'] ?? 1);

// Rangkuman penyaring yang sedang berlaku, dititipkan ke form di dalam modal
// supaya halaman kembali ke tampilan yang sama setelah aksinya selesai.
$filterAktif = http_build_query(array_filter([
  'cari' => $cari,
  'tgl_dari' => $tglDari,
  'tgl_sampai' => $tglSampai,
  'kategori' => $selectedCategory,
  'status' => $stockStatus,
  'page' => $currentPage > 1 ? (string) $currentPage : '',
], static function ($nilai) {
  return $nilai !== '' && $nilai !== null;
}));

$stockQuery = app_inventory_stock_query($monthRange);
$baseSql = $stockQuery['sql'];
$queryTypes = $stockQuery['types'];
$queryValues = $stockQuery['values'];
if ($cari !== '') {
  $baseSql .= ' AND (LOWER(b.id_barang) LIKE LOWER(?) OR LOWER(b.nama_barang) LIKE LOWER(?) OR LOWER(b.kategori) LIKE LOWER(?))';
  $searchPattern = '%' . $cari . '%';
  $queryTypes .= 'sss';
  array_push($queryValues, $searchPattern, $searchPattern, $searchPattern);
}

if ($selectedCategory !== '') {
  $baseSql .= ' AND b.kategori = ?';
  $queryTypes .= 's';
  $queryValues[] = $selectedCategory;
}

$baseSql = 'SELECT stock_rows.* FROM (' . $baseSql . ') AS stock_rows';
// Syarat di lapisan luar dikumpulkan dulu supaya penyaring status bisa
// berdampingan dengan penyaring lain tanpa saling menimpa WHERE-nya.
$outerWhere = [];
if ($stockStatus === 'available') {
  $outerWhere[] = 'stock_rows.stok_akhir > ?';
  $queryTypes .= 'i';
  $queryValues[] = APP_LOW_STOCK_THRESHOLD;
} elseif ($stockStatus === 'low') {
  $outerWhere[] = 'stock_rows.stok_akhir > 0 AND stock_rows.stok_akhir <= ?';
  $queryTypes .= 'i';
  $queryValues[] = APP_LOW_STOCK_THRESHOLD;
} elseif ($stockStatus === 'out') {
  $outerWhere[] = 'stock_rows.stok_akhir <= 0';
}
if (!empty($outerWhere)) {
  $baseSql .= ' WHERE ' . implode(' AND ', $outerWhere);
}

$searchPage = app_search_paginate($conn, $baseSql, 'ORDER BY stock_rows.id_barang ASC', $queryTypes, $queryValues, $currentPage);
$result = $searchPage['result'];
$searchStatusMessage = app_search_result_message($searchPage['total'], $cari !== '' || $stockStatus !== '' || $selectedCategory !== '');

// Aksi di modal (ubah nama, ganti foto, hapus) mengirim kembali penyaring yang
// sedang aktif lewat kolom tersembunyi "kembali". Tanpa itu, halaman selalu
// pulang ke daftar penuh sehingga barang yang baru diubah seolah hilang dan
// suntingannya terlihat gagal. Pesan hasilnya dikirim lewat "notif", bukan
// "status", karena di halaman ini "status" sudah dipakai penyaring stok.
function app_manage_kembali(): string
{
  $izin = ['cari', 'tgl_dari', 'tgl_sampai', 'kategori', 'status', 'page'];
  parse_str((string) ($_POST['kembali'] ?? ''), $asal);
  $hasil = [];
  foreach ($izin as $kunci) {
    if (isset($asal[$kunci]) && is_string($asal[$kunci]) && $asal[$kunci] !== '') {
      $hasil[$kunci] = $asal[$kunci];
    }
  }
  return http_build_query($hasil);
}

function app_manage_redirect(string $notif): void
{
  $query = app_manage_kembali();
  header('Location: manage_stok.php?' . ($query !== '' ? $query . '&' : '') . 'notif=' . rawurlencode($notif));
  exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $submittedToken = $_POST['csrf_token'] ?? null;
  if (!is_string($submittedToken) || !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
    http_response_code(400);
    exit('Token keamanan tidak valid.');
  }

  // ====================================================================
  // 1. TANGKAP REQUEST EDIT DARI SWEETALERT (Logic Baru)
  // ====================================================================
  if (isset($_POST['action_update']) && $_POST['action_update'] == '1') {
    app_require_permission($conn, 'inventory', 'update');
    $id = trim($_POST['update_id']);
    $field = trim($_POST['update_field']);
    $value = trim($_POST['update_value']);

    // Validasi biar aman, cuma field nama dan satuan yang bisa diubah
    if (in_array($field, ['nama_barang', 'satuan']) && !empty($id) && !empty($value)) {
      $stmt = $conn->prepare("UPDATE barang SET $field = ? WHERE id_barang = ? AND deleted_at IS NULL");
      $stmt->bind_param("ss", $value, $id);
      if ($stmt->execute()) {
        app_manage_redirect("updated");
      } else {
        app_manage_redirect("error_update");
      }
      $stmt->close();
      exit;
    }
  }

  elseif (isset($_POST['action_upload_foto']) && $_POST['action_upload_foto'] == '1') {
    app_require_permission($conn, 'inventory', 'update');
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
          $stmt->bind_param("ss", $fotoPath, $idFoto);
          $stmt->execute();
          $stmt->close();
          app_manage_redirect("updated");
          exit;
        }
      }
    }
    app_manage_redirect("error_update");
    exit;
  }

  // ====================================================================
  // 2. TANGKAP REQUEST HAPUS DARI ZONA BAHAYA (Logic Baru)
  // ====================================================================
  elseif (isset($_POST['action_delete']) && $_POST['action_delete'] == '1') {
    app_require_permission($conn, 'inventory', 'delete');
    $id_barang_hapus = trim($_POST['id_barang_hapus']);

    if (!empty($id_barang_hapus)) {
      $conn->begin_transaction();
      try {
        $deletedAtResult = $conn->query("SELECT CURRENT_TIMESTAMP(6) AS deleted_at");
        $deletedAt = $deletedAtResult->fetch_assoc()['deleted_at'];
        // Nama penghapusnya ikut dicatat supaya Trash bisa menampilkan
        // riwayat siapa yang membuang data ini, termasuk pada riwayat
        // barang yang ikut terbawa.
        $deletedBy = $_SESSION['username'] ?? null;

        foreach (['barang_masuk', 'barang_keluar', 'barang_migrasi', 'barang_eror'] as $table) {
          $archive = $conn->prepare("UPDATE `$table` SET deleted_at = ?, deleted_by = ? WHERE id_barang = ? AND deleted_at IS NULL");
          $archive->bind_param("sss", $deletedAt, $deletedBy, $id_barang_hapus);
          $archive->execute();
          $archive->close();
        }

        $del_b = $conn->prepare("UPDATE barang SET deleted_at = ?, deleted_by = ? WHERE id_barang = ? AND deleted_at IS NULL");
        $del_b->bind_param("sss", $deletedAt, $deletedBy, $id_barang_hapus);
        $del_b->execute();

        if ($del_b->affected_rows < 1) {
          throw new RuntimeException("Stock item was not found.");
        }

        $conn->commit();
        app_manage_redirect("deleted");
        exit;
      } catch (Exception $e) {
        $conn->rollback();
        error_log("Failed to delete stock item: " . $e->getMessage());
        app_manage_redirect("error_delete");
        exit;
      }
    }
  }

  // ====================================================================
  // 3. LOGIC TAMBAH BARANG (ASLI PUNYAMU 100% UTUH TANPA DIUBAH)
  // ====================================================================
  elseif (isset($_POST['id_barang'])) {
    app_require_permission($conn, 'inventory', 'create');
    $id_barang = trim($_POST['id_barang']);
    $nama_barang = trim($_POST['nama_barang']);
    $kategori = trim($_POST['kategori']);
    $satuan = trim($_POST['satuan']);
    $foto = '';

    if (empty($id_barang) || empty($nama_barang) || empty($kategori) || empty($satuan) || !isset($_FILES['foto'])) {
      app_manage_redirect("field_required");
      exit;
    }

    // Kolom barang.id_barang hanya menampung 10 karakter. Dijaga di sini
    // supaya masukan yang kepanjangan memunculkan pesan yang jelas, bukan
    // galat fatal "Data too long" dari basis data.
    if (mb_strlen($id_barang) > 10) {
      app_manage_redirect("id_terlalu_panjang");
      exit;
    }

    $existingItem = $conn->prepare("SELECT id_barang FROM barang WHERE id_barang = ?");
    $existingItem->bind_param("s", $id_barang);
    $existingItem->execute();
    $existingItem->store_result();
    if ($existingItem->num_rows > 0) {
      $existingItem->close();
      app_manage_redirect("error");
      exit;
    }
    $existingItem->close();

    if ($_FILES['foto']['error'] === 0) {
      $filename = time() . "_" . basename($_FILES["foto"]["name"]);
      $target_dir = "uploads/";
      $target_file = $target_dir . $filename;

      // Buat folder jika belum ada
      if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
      }

      if (move_uploaded_file($_FILES["foto"]["tmp_name"], $target_file)) {
        $foto = $target_file;
      } else {
        app_manage_redirect("error_upload");
        exit;
      }
    } else {
      app_manage_redirect("error_upload");
      exit;
    }

    $stmt = $conn->prepare("INSERT INTO barang (id_barang, nama_barang, kategori, satuan, foto) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $id_barang, $nama_barang, $kategori, $satuan, $foto);

    if ($stmt->execute()) {
      app_manage_redirect("inserted");
    } else {
      app_manage_redirect("error");
    }

    $stmt->close();
    $conn->close();
    exit;
  }
}
