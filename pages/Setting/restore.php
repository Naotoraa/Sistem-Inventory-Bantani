<?php
require_once __DIR__ . '/../../config/session_boot.php';
// Memakai koneksi bersama agar pemulihan database memakai pengaturan Podman yang sama.
require_once '../../config/conn.php';
require_once '../../config/access_control.php';
app_require_admin($conn);

/** Kembali ke halaman pengaturan sambil menitipkan pesan hasilnya. */
function app_restore_selesai(string $status, string $pesan = ''): void
{
    $_SESSION['restore_pesan'] = $pesan;
    header('Location: ../Menu/setting.php?status=' . $status);
    exit;
}

/**
 * Memecah skrip SQL menjadi perintah satuan.
 *
 * Dulu seluruh berkas dikirim sekaligus lewat mysqli_multi_query. Begitu satu
 * perintah gagal, sisanya tidak dijalankan dan pengguna hanya melihat
 * "Pemulihan gagal" tanpa tahu barisnya. Memecah sendiri membuat kesalahannya
 * bisa ditunjuk, dan tanda titik koma di dalam teks tidak lagi salah dibaca.
 */
function app_restore_pisah(string $skrip): array
{
    $perintah = [];
    $sekarang = '';
    $panjang = strlen($skrip);
    $kutip = null;

    for ($i = 0; $i < $panjang; $i++) {
        $huruf = $skrip[$i];

        if ($kutip !== null) {
            $sekarang .= $huruf;
            if ($huruf === '\\' && $i + 1 < $panjang) {
                $sekarang .= $skrip[++$i];
            } elseif ($huruf === $kutip) {
                // Kutip ganda berurutan berarti kutip yang di-escape, bukan penutup.
                if ($i + 1 < $panjang && $skrip[$i + 1] === $kutip) {
                    $sekarang .= $skrip[++$i];
                } else {
                    $kutip = null;
                }
            }
            continue;
        }

        if ($huruf === "'" || $huruf === '"' || $huruf === '`') {
            $kutip = $huruf;
            $sekarang .= $huruf;
            continue;
        }

        // Komentar sampai akhir baris: -- , # , dan /* ... */
        if (($huruf === '-' && substr($skrip, $i, 3) === '-- ')
            || ($huruf === '-' && substr($skrip, $i, 3) === "--\n")
            || $huruf === '#'
        ) {
            $akhir = strpos($skrip, "\n", $i);
            if ($akhir === false) {
                break;
            }
            $i = $akhir;
            $sekarang .= "\n";
            continue;
        }
        if ($huruf === '/' && substr($skrip, $i, 2) === '/*') {
            $akhir = strpos($skrip, '*/', $i + 2);
            if ($akhir === false) {
                break;
            }
            $i = $akhir + 1;
            continue;
        }

        if ($huruf === ';') {
            if (trim($sekarang) !== '') {
                $perintah[] = trim($sekarang);
            }
            $sekarang = '';
            continue;
        }

        $sekarang .= $huruf;
    }

    if (trim($sekarang) !== '') {
        $perintah[] = trim($sekarang);
    }

    return $perintah;
}

// Unggahan yang melebihi post_max_size membuat $_POST kosong, sehingga dulu
// permintaannya diam-diam dialihkan tanpa pesan apa pun.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    app_restore_selesai('restore_invalid', 'Berkasnya melebihi batas unggah server (' . ini_get('post_max_size') . 'B).');
}

if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
    http_response_code(400);
    exit('Token keamanan tidak valid.');
}

if (!isset($_POST['restore'])) {
    header('Location: ../Menu/setting.php');
    exit;
}

$berkas = $_FILES['file_sql'] ?? null;
if (!$berkas || $berkas['error'] !== UPLOAD_ERR_OK) {
    $alasan = [
        UPLOAD_ERR_INI_SIZE => 'Ukuran berkas melebihi batas server.',
        UPLOAD_ERR_FORM_SIZE => 'Ukuran berkas melebihi batas formulir.',
        UPLOAD_ERR_PARTIAL => 'Berkas hanya terunggah sebagian.',
        UPLOAD_ERR_NO_FILE => 'Belum ada berkas yang dipilih.',
        UPLOAD_ERR_NO_TMP_DIR => 'Folder sementara server tidak tersedia.',
        UPLOAD_ERR_CANT_WRITE => 'Server gagal menyimpan berkas sementara.',
    ][$berkas['error'] ?? UPLOAD_ERR_NO_FILE] ?? 'Berkas gagal diunggah.';
    app_restore_selesai('restore_invalid', $alasan);
}

if (strtolower(pathinfo($berkas['name'], PATHINFO_EXTENSION)) !== 'sql') {
    app_restore_selesai('restore_invalid', 'Hanya berkas berekstensi .sql yang bisa dipulihkan.');
}

$skrip = file_get_contents($berkas['tmp_name']);
if ($skrip === false || trim($skrip) === '') {
    app_restore_selesai('restore_invalid', 'Isi berkasnya kosong.');
}

// Berkas yang pernah tercemar keluaran PHP tidak akan pernah berhasil
// dijalankan, jadi lebih baik ditolak sejak awal dengan alasan yang jelas.
if (stripos($skrip, '<?php') !== false || preg_match('/^(Deprecated|Warning|Fatal error|Notice):/mi', $skrip)) {
    app_restore_selesai('restore_invalid', 'Berkas memuat pesan atau kode PHP, bukan murni perintah SQL.');
}

$skrip = preg_replace('/^\xEF\xBB\xBF/', '', $skrip);
$perintah = app_restore_pisah($skrip);
if ($perintah === []) {
    app_restore_selesai('restore_invalid', 'Tidak ada perintah SQL yang bisa dijalankan.');
}

@set_time_limit(0);
mysqli_report(MYSQLI_REPORT_OFF);

$berhasil = 0;
$galat = null;
$conn->query('SET FOREIGN_KEY_CHECKS=0');

foreach ($perintah as $nomor => $satu) {
    if (!$conn->query($satu)) {
        $galat = 'Perintah ke-' . ($nomor + 1) . ': ' . $conn->error;
        break;
    }
    $berhasil++;
    // Hasil SELECT di dalam skrip harus dibersihkan sebelum perintah berikutnya.
    while ($conn->more_results() && $conn->next_result()) {
        if ($sisa = $conn->store_result()) {
            $sisa->free();
        }
    }
}

$conn->query('SET FOREIGN_KEY_CHECKS=1');

if ($galat !== null) {
    error_log('Database restore failed: ' . $galat);
    app_restore_selesai(
        'restore_error',
        $berhasil . ' dari ' . count($perintah) . ' perintah berhasil, lalu berhenti. ' . $galat
    );
}

app_restore_selesai('restored', $berhasil . ' perintah SQL berhasil dijalankan.');
