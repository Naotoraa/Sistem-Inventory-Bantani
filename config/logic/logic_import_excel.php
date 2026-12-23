<?php

// Berkas ini dipanggil dari beberapa tempat, jadi pembantunya diminta
// sendiri di sini dan tidak mengandalkan pemanggilnya sudah memuatnya.
require_once __DIR__ . '/../uang.php';
require_once __DIR__ . '/../tempat.php';

/**
 * Mengubah berbagai format tanggal umum (YYYY-MM-DD, DD/MM/YYYY, DD-MM-YYYY) menjadi YYYY-MM-DD.
 */
function app_import_normalize_date(string $raw): ?string
{
    $val = trim($raw);
    if ($val === '') {
        return null;
    }

    if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $val, $m)) {
        if (checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return sprintf('%04d-%02d-%02d', (int) $m[1], (int) $m[2], (int) $m[3]);
        }
        return null;
    }

    if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $val, $m)) {
        if (checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]);
        }
        return null;
    }

    return null;
}

/**
 * Membersihkan format angka/rupiah (misal "Rp 150.000" atau "150000") menjadi integer.
 */
/**
 * Membaca nilai uang dari sel Excel atau CSV menjadi string desimal.
 *
 * Isi sel bisa bermacam bentuk: "450000", "450.000", "450.000,75",
 * "Rp 450.000", atau angka yang sudah diformat Excel sendiri. Semuanya
 * diserahkan ke app_uang_parse, yang sudah menangani titik ribuan maupun
 * koma desimal.
 *
 * Mengembalikan null bila selnya kosong atau bukan angka, supaya barisnya
 * bisa ditolak alih-alih diam-diam tersimpan sebagai nol.
 */
function app_import_normalize_uang(string $raw, ?string $default = null): ?string
{
    $val = trim($raw);
    if ($val === '') {
        return $default;
    }

    return app_uang_parse($val);
}

function app_import_normalize_int(string $raw, ?int $default = null): ?int
{
    $val = trim($raw);
    if ($val === '') {
        return $default;
    }

    $cleaned = preg_replace('/[^0-9\-]/', '', str_replace(['Rp', 'rp', '.'], '', $val));
    if ($cleaned === '' || !is_numeric($cleaned)) {
        return null;
    }

    return (int) $cleaned;
}

/**
 * Memproses baris data Excel/CSV ke tabel modul yang dipilih.
 */
/**
 * Mencatat satu baris ke pratinjau sekaligus menambah hitungannya. Modul
 * Expenses dulu tidak punya pratinjau sama sekali, sehingga tabel pratinjau
 * di widget selalu kosong dan tombolnya langsung menulis ke basis data.
 */
function app_import_catat_baris(array &$summary, int $rowNumber, array $kolom, string $status, string $error = ''): void
{
    if ($status === 'valid') {
        $summary['valid_count']++;
    } elseif ($status === 'duplicate') {
        $summary['duplicate_count']++;
    } else {
        $summary['invalid_count']++;
    }

    if (count($summary['preview_rows']) < 50) {
        $summary['preview_rows'][] = [
            'row' => $rowNumber,
            'kolom' => array_map(
                static fn($v) => (string) $v,
                array_pad(array_slice(array_values($kolom), 0, 4), 4, '')
            ),
            'status' => $status,
            'error' => $error,
        ];
    }
}

/** Menolak satu baris: catat pesannya, hitung sebagai dilewati, tampilkan di pratinjau. */
function app_import_tolak_baris(array &$summary, int $rowNumber, array $kolom, string $pesan): void
{
    $summary['errors'][] = $pesan;
    $summary['skipped']++;
    app_import_catat_baris($summary, $rowNumber, $kolom, 'invalid', $pesan);
}

/**
 * Mengembalikan keterangan kolom pertama yang melewati lebar kolomnya, atau
 * null bila semuanya muat. Lebarnya mengikuti tabel yang sebenarnya, karena
 * nilai yang kepanjangan membuat mysqli melempar "Data too long" dan
 * menghentikan seluruh permintaan impor tanpa pesan yang berguna.
 */
function app_import_cek_panjang(array $kolom): ?string
{
    foreach ($kolom as $nama => $aturan) {
        [$nilai, $maks] = $aturan;
        if ($maks > 0 && mb_strlen((string) $nilai) > $maks) {
            return "{$nama} melebihi {$maks} karakter.";
        }
    }

    return null;
}

function app_import_execute(mysqli $conn, string $moduleKey, array $schema, array $rows, string $duplicateMode): array
{
    // Baris hasil impor dicatat atas nama pengguna yang mengunggah berkasnya.
    // Kedua pemanggil fungsi ini sudah memulai sesi dan menolak sesi kosong.
    $importedBy = $_SESSION['username'] ?? null;

    $summary = [
        'total' => 0,
        'inserted' => 0,
        'updated' => 0,
        'skipped' => 0,
        'errors' => [],
        'valid_count' => 0,
        'invalid_count' => 0,
        'duplicate_count' => 0,
        'preview_rows' => [],
    ];

    if (count($rows) < 2) {
        $summary['errors'][] = 'File tidak memiliki baris data (minimal 1 baris header dan 1 baris data).';
        return $summary;
    }

    $headerRow = array_map(fn($h) => strtolower(trim((string) $h)), $rows[0]);
    $colMap = [];
    foreach ($headerRow as $idx => $colName) {
        if ($colName !== '') {
            $colMap[$colName] = $idx;
        }
    }

    foreach ($schema['columns'] as $colKey => $colMeta) {
        if ($colMeta['required'] && !array_key_exists($colKey, $colMap)) {
            $summary['errors'][] = "Kolom wajib '{$colKey}' tidak ditemukan pada baris header.";
        }
    }

    if (!empty($summary['errors'])) {
        return $summary;
    }

    $getVal = static function (array $row, string $colKey) use ($colMap): string {
        if (!isset($colMap[$colKey])) {
            return '';
        }
        return trim((string) ($row[$colMap[$colKey]] ?? ''));
    };

    // Cache daftar barang aktif dan stok tersedia (1 query agregat) untuk validasi transaksi Inventory.
    // Nama, kategori, dan satuan ikut diambil karena ketiganya kolom wajib di
    // tabel transaksi. Dulu hanya kategori yang disalin, sehingga setiap impor
    // Barang Keluar/Migrasi/Error gagal dengan "Field 'nama_barang' doesn't
    // have a default value" dan Barang Masuk tersimpan tanpa nama dan satuan.
    $barangInfoMap = [];
    $barangKategoriMap = [];
    $barangStockMap = [];
    if (in_array($moduleKey, ['barang_masuk', 'barang_keluar', 'barang_migrasi', 'barang_eror'], true)) {
        $res = $conn->query("SELECT id_barang, nama_barang, kategori, satuan FROM barang WHERE deleted_at IS NULL");
        while ($b = $res->fetch_assoc()) {
            $id = (string) $b['id_barang'];
            $barangInfoMap[$id] = [
                'nama' => (string) ($b['nama_barang'] ?? ''),
                'kategori' => (string) ($b['kategori'] ?? ''),
                'satuan' => (string) ($b['satuan'] ?? ''),
            ];
            $barangKategoriMap[$id] = (string) ($b['kategori'] ?? '');
        }
    }
    if (in_array($moduleKey, ['barang_keluar', 'barang_eror'], true)) {
        $resStock = $conn->query("
            SELECT b.id_barang,
                COALESCE(m.total, 0) + COALESCE(g.total, 0) - COALESCE(k.total, 0) - COALESCE(e.total, 0) AS stok
            FROM barang b
            LEFT JOIN (SELECT id_barang, SUM(qty) AS total FROM barang_masuk WHERE deleted_at IS NULL GROUP BY id_barang) m ON m.id_barang = b.id_barang
            LEFT JOIN (SELECT id_barang, SUM(qty) AS total FROM barang_migrasi WHERE deleted_at IS NULL GROUP BY id_barang) g ON g.id_barang = b.id_barang
            LEFT JOIN (SELECT id_barang, SUM(qty) AS total FROM barang_keluar WHERE deleted_at IS NULL GROUP BY id_barang) k ON k.id_barang = b.id_barang
            LEFT JOIN (SELECT id_barang, SUM(qty) AS total FROM barang_eror WHERE deleted_at IS NULL GROUP BY id_barang) e ON e.id_barang = b.id_barang
            WHERE b.deleted_at IS NULL
        ");
        if ($resStock) {
            while ($s = $resStock->fetch_assoc()) {
                $barangStockMap[(string) $s['id_barang']] = max(0, (int) $s['stok']);
            }
        }
    }

    // Untuk modul barang: validasi batch tanpa query di dalam loop & tanpa overwrite otomatis.
    if ($moduleKey === 'barang') {
        $existingIds = [];
        $resExisting = $conn->query("SELECT id_barang FROM barang");
        if ($resExisting) {
            while ($b = $resExisting->fetch_assoc()) {
                $existingIds[strtolower((string) $b['id_barang'])] = true;
            }
        }

        $master = app_get_barang_master_options($conn);
        $validCategories = array_flip($master['categories']);
        $validUnits = array_flip($master['units']);

        $seenInFile = [];
        $validRows = [];
        $previewRows = [];
        $duplicateCount = 0;
        $invalidCount = 0;

        $totalRows = count($rows);
        for ($i = 1; $i < $totalRows; $i++) {
            $row = $rows[$i];
            $rowNumber = $i + 1;
            $nonEmpty = array_filter($row, fn($v) => trim((string) $v) !== '');
            if (empty($nonEmpty)) {
                continue;
            }

            $summary['total']++;
            $idBarang = $getVal($row, 'id_barang');
            $namaBarang = $getVal($row, 'nama_barang');
            $kategori = $getVal($row, 'kategori');
            $satuan = $getVal($row, 'satuan');

            $rowError = null;
            $rowStatus = 'valid';

            if ($idBarang === '' || $namaBarang === '' || $kategori === '' || $satuan === '') {
                $rowStatus = 'invalid';
                $rowError = "Baris {$rowNumber}: id_barang, nama_barang, kategori, dan satuan wajib diisi.";
            // Batas di bawah mengikuti lebar kolom tabel barang yang
            // sebenarnya (id_barang VARCHAR(10), nama_barang VARCHAR(100)),
            // bukan angka di database/inventory_setup.sql yang lebih longgar.
            // Dengan begitu baris yang kepanjangan dilaporkan sebagai baris
            // tidak sah, bukan menghentikan impor dengan galat "Data too long".
            } elseif (mb_strlen($idBarang) > 10) {
                $rowStatus = 'invalid';
                $rowError = "Baris {$rowNumber}: id_barang '{$idBarang}' melebihi 10 karakter.";
            } elseif (mb_strlen($namaBarang) > 100) {
                $rowStatus = 'invalid';
                $rowError = "Baris {$rowNumber}: nama_barang melebihi 100 karakter.";
            } elseif (!empty($validCategories) && !isset($validCategories[$kategori])) {
                $rowStatus = 'invalid';
                $rowError = "Baris {$rowNumber}: kategori '{$kategori}' tidak terdaftar di master.";
            } elseif (!empty($validUnits) && !isset($validUnits[$satuan])) {
                $rowStatus = 'invalid';
                $rowError = "Baris {$rowNumber}: satuan '{$satuan}' tidak terdaftar di master.";
            } else {
                $idKey = strtolower($idBarang);
                if (isset($seenInFile[$idKey])) {
                    $rowStatus = 'duplicate';
                    $rowError = "Baris {$rowNumber}: id_barang '{$idBarang}' duplikat di dalam file Excel.";
                } elseif (isset($existingIds[$idKey])) {
                    $rowStatus = 'duplicate';
                    $rowError = "Baris {$rowNumber}: id_barang '{$idBarang}' sudah ada di database (dilewati).";
                }
                $seenInFile[$idKey] = true;
            }

            if ($rowStatus === 'valid') {
                $validRows[] = [$idBarang, $namaBarang, $kategori, $satuan];
            } else {
                if ($rowStatus === 'duplicate') {
                    $duplicateCount++;
                } else {
                    $invalidCount++;
                }
                $summary['errors'][] = $rowError;
                $summary['skipped']++;
            }

            if (count($previewRows) < 50) {
                $previewRows[] = [
                    'row' => $rowNumber,
                    'kolom' => [$idBarang, $namaBarang, $kategori, $satuan],
                    'status' => $rowStatus,
                    'error' => $rowError ?? '',
                ];
            }
        }

        $summary['valid_count'] = count($validRows);
        $summary['invalid_count'] = $invalidCount;
        $summary['duplicate_count'] = $duplicateCount;
        $summary['preview_rows'] = $previewRows;

        if ($duplicateMode === 'preview') {
            return $summary;
        }

        if (!empty($validRows)) {
            $conn->begin_transaction();
            try {
                $ins = $conn->prepare("INSERT INTO barang (id_barang, nama_barang, kategori, satuan) VALUES (?, ?, ?, ?)");
                foreach ($validRows as $vRow) {
                    $ins->bind_param('ssss', $vRow[0], $vRow[1], $vRow[2], $vRow[3]);
                    $ins->execute();
                    $summary['inserted']++;
                }
                $ins->close();
                $conn->commit();
            } catch (Throwable $e) {
                $conn->rollback();
                $summary['inserted'] = 0;
                $summary['errors'][] = 'Transaksi database gagal: ' . $e->getMessage();
            }
        }

        return $summary;
    }

    $totalRows = count($rows);
    for ($i = 1; $i < $totalRows; $i++) {
        $row = $rows[$i];
        $rowNumber = $i + 1;

        // Lewati baris kosong total.
        $nonEmpty = array_filter($row, fn($v) => trim((string) $v) !== '');
        if (empty($nonEmpty)) {
            continue;
        }

        $summary['total']++;

        if ($moduleKey === 'barang') {
            $idBarang = $getVal($row, 'id_barang');
            $namaBarang = $getVal($row, 'nama_barang');
            $kategori = $getVal($row, 'kategori');
            $satuan = $getVal($row, 'satuan');

            if ($idBarang === '' || $namaBarang === '' || $kategori === '' || $satuan === '') {
                $summary['errors'][] = "Baris {$rowNumber}: id_barang, nama_barang, kategori, dan satuan wajib diisi.";
                $summary['skipped']++;
                continue;
            }

            $check = $conn->prepare("SELECT id_barang FROM barang WHERE id_barang = ? LIMIT 1");
            $check->bind_param('s', $idBarang);
            $check->execute();
            $exists = $check->get_result()->num_rows > 0;
            $check->close();

            if ($exists) {
                if ($duplicateMode === 'update') {
                    $upd = $conn->prepare("UPDATE barang SET nama_barang = ?, kategori = ?, satuan = ?, deleted_at = NULL WHERE id_barang = ?");
                    $upd->bind_param('ssss', $namaBarang, $kategori, $satuan, $idBarang);
                    if ($upd->execute()) {
                        $summary['updated']++;
                    } else {
                        $summary['errors'][] = "Baris {$rowNumber}: gagal memperbarui barang '{$idBarang}'.";
                        $summary['skipped']++;
                    }
                    $upd->close();
                } else {
                    $summary['skipped']++;
                }
            } else {
                $ins = $conn->prepare("INSERT INTO barang (id_barang, nama_barang, kategori, satuan) VALUES (?, ?, ?, ?)");
                $ins->bind_param('ssss', $idBarang, $namaBarang, $kategori, $satuan);
                if ($ins->execute()) {
                    $summary['inserted']++;
                } else {
                    $summary['errors'][] = "Baris {$rowNumber}: gagal menyimpan barang '{$idBarang}'.";
                    $summary['skipped']++;
                }
                $ins->close();
            }
            continue;
        }

        if (in_array($moduleKey, ['barang_masuk', 'barang_keluar', 'barang_migrasi', 'barang_eror'], true)) {
            $previewRows = [];
            $validTxRows = [];
            $invalidCount = 0;

            for ($j = $i; $j < $totalRows; $j++) {
                $txRow = $rows[$j];
                $txRowNum = $j + 1;
                $txNonEmpty = array_filter($txRow, fn($v) => trim((string) $v) !== '');
                if (empty($txNonEmpty)) {
                    continue;
                }
                if ($j > $i) {
                    $summary['total']++;
                }

                $idBarang = trim((string) ($txRow[$colMap['id_barang'] ?? -1] ?? ''));
                $qty = app_import_normalize_int(trim((string) ($txRow[$colMap['qty'] ?? -1] ?? '')));
                $dateCol = $moduleKey === 'barang_masuk' ? 'tanggal_masuk' : ($moduleKey === 'barang_keluar' ? 'tanggal_keluar' : 'tanggal');
                $tanggal = app_import_normalize_date(trim((string) ($txRow[$colMap[$dateCol] ?? -1] ?? '')));
                $keterangan = trim((string) ($txRow[$colMap['keterangan'] ?? -1] ?? ''));

                $rowErr = null;
                if ($idBarang === '' || !isset($barangKategoriMap[$idBarang])) {
                    $rowErr = "Baris {$txRowNum}: id_barang '{$idBarang}' tidak ditemukan di data barang.";
                } elseif ($qty === null || $qty <= 0) {
                    $rowErr = "Baris {$txRowNum}: qty harus berupa angka lebih dari 0.";
                } elseif ($tanggal === null) {
                    $rowErr = "Baris {$txRowNum}: format {$dateCol} tidak valid (gunakan YYYY-MM-DD).";
                } elseif (in_array($moduleKey, ['barang_keluar', 'barang_eror'], true)) {
                    $availableStock = $barangStockMap[$idBarang] ?? 0;
                    if ($availableStock <= 0 || $qty > $availableStock) {
                        $rowErr = "Baris {$txRowNum}: stok '{$idBarang}' tidak mencukupi (tersedia: {$availableStock}, diminta: {$qty}).";
                    } else {
                        $barangStockMap[$idBarang] = $availableStock - $qty;
                    }
                }

                if ($rowErr !== null) {
                    $invalidCount++;
                    $summary['errors'][] = $rowErr;
                    $summary['skipped']++;
                } else {
                    $info = $barangInfoMap[$idBarang];
                    $validTxRows[] = [$idBarang, $info['kategori'], $qty, $tanggal, $keterangan, $info['nama'], $info['satuan']];
                }

                if (count($previewRows) < 50) {
                    // Kolom pratinjau bersifat umum: judulnya ditentukan per
                    // modul oleh widget, jadi isinya cukup berurutan.
                    $previewRows[] = [
                        'row' => $txRowNum,
                        'kolom' => [
                            $idBarang,
                            $barangInfoMap[$idBarang]['nama'] ?? '-',
                            (string) ($qty ?? '-'),
                            (string) ($tanggal ?? '-'),
                        ],
                        'status' => $rowErr === null ? 'valid' : 'invalid',
                        'error' => $rowErr ?? '',
                    ];
                }
            }

            $summary['valid_count'] = count($validTxRows);
            $summary['invalid_count'] = $invalidCount;
            $summary['duplicate_count'] = 0;
            $summary['preview_rows'] = $previewRows;

            if ($duplicateMode === 'preview') {
                return $summary;
            }

            if (!empty($validTxRows)) {
                $conn->begin_transaction();
                try {
                    if ($moduleKey === 'barang_masuk') {
                        $ins = $conn->prepare("INSERT INTO barang_masuk (id_barang, nama_barang, kategori, satuan, qty, tanggal_masuk, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
                        foreach ($validTxRows as $v) {
                            $ins->bind_param('ssssiss', $v[0], $v[5], $v[1], $v[6], $v[2], $v[3], $importedBy);
                            $ins->execute();
                            $summary['inserted']++;
                        }
                    } elseif ($moduleKey === 'barang_keluar') {
                        $ins = $conn->prepare("INSERT INTO barang_keluar (id_barang, nama_barang, kategori, satuan, qty, tanggal_keluar, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
                        foreach ($validTxRows as $v) {
                            $ins->bind_param('ssssiss', $v[0], $v[5], $v[1], $v[6], $v[2], $v[3], $importedBy);
                            $ins->execute();
                            $summary['inserted']++;
                        }
                    } elseif ($moduleKey === 'barang_migrasi') {
                        $ins = $conn->prepare("INSERT INTO barang_migrasi (id_barang, nama_barang, kategori, satuan, qty, tanggal, keterangan, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                        foreach ($validTxRows as $v) {
                            $ins->bind_param('ssssisss', $v[0], $v[5], $v[1], $v[6], $v[2], $v[3], $v[4], $importedBy);
                            $ins->execute();
                            $summary['inserted']++;
                        }
                    } else {
                        $ins = $conn->prepare("INSERT INTO barang_eror (id_barang, nama_barang, kategori, satuan, qty, tanggal, keterangan, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                        foreach ($validTxRows as $v) {
                            $ins->bind_param('ssssisss', $v[0], $v[5], $v[1], $v[6], $v[2], $v[3], $v[4], $importedBy);
                            $ins->execute();
                            $summary['inserted']++;
                        }
                    }
                    $ins->close();
                    $conn->commit();
                } catch (Throwable $e) {
                    $conn->rollback();
                    $summary['inserted'] = 0;
                    $summary['errors'][] = 'Transaksi database gagal: ' . $e->getMessage();
                }
            }
            return $summary;
        }

        // Keempat tabel Expenses tidak punya nilai bawaan untuk created_at,
        // jadi perintah INSERT di bawah mengisinya dengan NOW() persis seperti
        // form manualnya. Tanpa itu baris hasil impor tampil berjam 00.00 di
        // aktivitas terkini.
        if ($moduleKey === 'operasional') {
            $sku = $getVal($row, 'sku');
            $tanggal = app_import_normalize_date($getVal($row, 'tanggal'));
            $nama = $getVal($row, 'nama');
            $qty = app_import_normalize_int($getVal($row, 'qty'));
            $satuan = $getVal($row, 'satuan');
            $tempat = app_tempat_sah($getVal($row, 'tempat'));
            $harga = app_import_normalize_uang($getVal($row, 'harga'));
            $jumlah = app_import_normalize_uang($getVal($row, 'jumlah'));
            $keterangan = $getVal($row, 'keterangan');

            $tampil = [$sku, $nama, $getVal($row, 'qty'), $getVal($row, 'harga')];

            if ($sku === '' || $nama === '' || $tanggal === null || $qty === null || $harga === null) {
                app_import_tolak_baris($summary, $rowNumber, $tampil, "Baris {$rowNumber}: sku, tanggal, nama, qty, dan harga wajib diisi dengan benar.");
                continue;
            }
            $terlalu = app_import_cek_panjang(['sku' => [$sku, 20], 'nama' => [$nama, 100], 'satuan' => [$satuan, 20]]);
            if ($terlalu !== null) {
                app_import_tolak_baris($summary, $rowNumber, $tampil, "Baris {$rowNumber}: {$terlalu}");
                continue;
            }
            // Jumlah Total selalu dihitung ulang dari qty dan harga, juga
            // ketika kolomnya terisi di berkas. Angka di berkas sering tidak
            // cocok dengan hasil perkaliannya, dan yang benar adalah
            // perkaliannya. Hitungannya memakai satuan sen supaya tepat.
            $jumlah = app_uang_kali($harga, $qty);

            $check = $conn->prepare("SELECT sku FROM operasional WHERE sku = ? LIMIT 1");
            $check->bind_param('s', $sku);
            $check->execute();
            $exists = $check->get_result()->num_rows > 0;
            $check->close();

            app_import_catat_baris(
                $summary,
                $rowNumber,
                [$sku, $nama, (string) $qty, (string) $jumlah],
                $exists ? 'duplicate' : 'valid',
                $exists ? "Baris {$rowNumber}: sku '{$sku}' sudah ada di database." : ''
            );
            // Mode pratinjau hanya melaporkan. Dulu modul Expenses
            // mengabaikannya, sehingga menekan "Pratinjau" di widget justru
            // menyimpan datanya ke basis data.
            if ($duplicateMode === 'preview') {
                continue;
            }

            if ($exists) {
                if ($duplicateMode === 'update') {
                    $upd = $conn->prepare("UPDATE operasional SET tanggal=?, nama=?, qty=?, satuan=?, tempat=?, harga=?, jumlah=?, keterangan=?, deleted_at=NULL, deleted_by=NULL WHERE sku=?");
                    $upd->bind_param('ssissssss', $tanggal, $nama, $qty, $satuan, $tempat, $harga, $jumlah, $keterangan, $sku);
                    if ($upd->execute()) {
                        $summary['updated']++;
                    } else {
                        $summary['errors'][] = "Baris {$rowNumber}: gagal memperbarui SKU '{$sku}'.";
                        $summary['skipped']++;
                    }
                    $upd->close();
                } else {
                    $summary['skipped']++;
                }
            } else {
                $ins = $conn->prepare("INSERT INTO operasional (sku, tanggal, nama, qty, satuan, tempat, harga, jumlah, keterangan, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                $ins->bind_param('sssissssss', $sku, $tanggal, $nama, $qty, $satuan, $tempat, $harga, $jumlah, $keterangan, $importedBy);
                if ($ins->execute()) {
                    $summary['inserted']++;
                } else {
                    $summary['errors'][] = "Baris {$rowNumber}: gagal menyimpan SKU '{$sku}'.";
                    $summary['skipped']++;
                }
                $ins->close();
            }
            continue;
        }

        if ($moduleKey === 'service') {
            $idService = $getVal($row, 'id_service');
            $tanggal = app_import_normalize_date($getVal($row, 'tanggal_service'));
            $namaBarang = $getVal($row, 'nama_barang');
            $tempat = app_tempat_sah($getVal($row, 'tempat'));
            $biaya = app_import_normalize_uang($getVal($row, 'biaya_service'));
            $keterangan = $getVal($row, 'keterangan');

            $tampil = [$idService, $namaBarang, $getVal($row, 'tanggal_service'), $getVal($row, 'biaya_service')];

            if ($idService === '' || $tanggal === null || $namaBarang === '' || $biaya === null) {
                app_import_tolak_baris($summary, $rowNumber, $tampil, "Baris {$rowNumber}: id_service, tanggal_service, nama_barang, dan biaya_service wajib diisi.");
                continue;
            }
            $terlalu = app_import_cek_panjang(['id_service' => [$idService, 10], 'nama_barang' => [$namaBarang, 100]]);
            if ($terlalu !== null) {
                app_import_tolak_baris($summary, $rowNumber, $tampil, "Baris {$rowNumber}: {$terlalu}");
                continue;
            }

            $check = $conn->prepare("SELECT id_service FROM service WHERE id_service = ? LIMIT 1");
            $check->bind_param('s', $idService);
            $check->execute();
            $exists = $check->get_result()->num_rows > 0;
            $check->close();

            app_import_catat_baris(
                $summary,
                $rowNumber,
                [$idService, $namaBarang, (string) $tanggal, (string) $biaya],
                $exists ? 'duplicate' : 'valid',
                $exists ? "Baris {$rowNumber}: id_service '{$idService}' sudah ada di database." : ''
            );
            if ($duplicateMode === 'preview') {
                continue;
            }

            if ($exists) {
                if ($duplicateMode === 'update') {
                    $upd = $conn->prepare("UPDATE service SET tanggal_service=?, nama_barang=?, tempat=?, keterangan=?, biaya_service=?, deleted_at=NULL, deleted_by=NULL WHERE id_service=?");
                    $upd->bind_param('ssssss', $tanggal, $namaBarang, $tempat, $keterangan, $biaya, $idService);
                    if ($upd->execute()) {
                        $summary['updated']++;
                    } else {
                        $summary['errors'][] = "Baris {$rowNumber}: gagal memperbarui service '{$idService}'.";
                        $summary['skipped']++;
                    }
                    $upd->close();
                } else {
                    $summary['skipped']++;
                }
            } else {
                $ins = $conn->prepare("INSERT INTO service (id_service, tanggal_service, nama_barang, tempat, keterangan, biaya_service, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
                $ins->bind_param('sssssss', $idService, $tanggal, $namaBarang, $tempat, $keterangan, $biaya, $importedBy);
                if ($ins->execute()) {
                    $summary['inserted']++;
                } else {
                    $summary['errors'][] = "Baris {$rowNumber}: gagal menyimpan service '{$idService}'.";
                    $summary['skipped']++;
                }
                $ins->close();
            }
            continue;
        }

        if ($moduleKey === 'cicilan') {
            $noCicilan = $getVal($row, 'no_cicilan');
            $namaBarang = $getVal($row, 'nama_barang');
            $tanggal = app_import_normalize_date($getVal($row, 'tanggal_cicilan'));
            $pokok = app_import_normalize_uang($getVal($row, 'pokok_cicilan'));
            $bunga = app_import_normalize_uang($getVal($row, 'bunga_cicilan'), '0.00');
            $total = app_import_normalize_uang($getVal($row, 'total_cicilan'));
            $keterangan = $getVal($row, 'keterangan');

            $tampil = [$noCicilan, $namaBarang, $getVal($row, 'tanggal_cicilan'), $getVal($row, 'pokok_cicilan')];

            if ($noCicilan === '' || $namaBarang === '' || $tanggal === null || $pokok === null || $bunga === null) {
                app_import_tolak_baris($summary, $rowNumber, $tampil, "Baris {$rowNumber}: no_cicilan, nama_barang, tanggal_cicilan, dan pokok_cicilan wajib diisi.");
                continue;
            }
            $terlalu = app_import_cek_panjang(['no_cicilan' => [$noCicilan, 20], 'nama_barang' => [$namaBarang, 100]]);
            if ($terlalu !== null) {
                app_import_tolak_baris($summary, $rowNumber, $tampil, "Baris {$rowNumber}: {$terlalu}");
                continue;
            }
            $total = app_uang_jumlah($pokok, $bunga);

            $check = $conn->prepare("SELECT id_cicilan FROM cicilan WHERE no_cicilan = ? LIMIT 1");
            $check->bind_param('s', $noCicilan);
            $check->execute();
            $exists = $check->get_result()->num_rows > 0;
            $check->close();

            app_import_catat_baris(
                $summary,
                $rowNumber,
                [$noCicilan, $namaBarang, (string) $tanggal, (string) $total],
                $exists ? 'duplicate' : 'valid',
                $exists ? "Baris {$rowNumber}: no_cicilan '{$noCicilan}' sudah ada di database." : ''
            );
            if ($duplicateMode === 'preview') {
                continue;
            }

            if ($exists) {
                if ($duplicateMode === 'update') {
                    $upd = $conn->prepare("UPDATE cicilan SET nama_barang=?, tanggal_cicilan=?, pokok_cicilan=?, bunga_cicilan=?, total_cicilan=?, keterangan=?, deleted_at=NULL, deleted_by=NULL WHERE no_cicilan=?");
                    $upd->bind_param('ssiiiss', $namaBarang, $tanggal, $pokok, $bunga, $total, $keterangan, $noCicilan);
                    if ($upd->execute()) {
                        $summary['updated']++;
                    } else {
                        $summary['errors'][] = "Baris {$rowNumber}: gagal memperbarui cicilan '{$noCicilan}'.";
                        $summary['skipped']++;
                    }
                    $upd->close();
                } else {
                    $summary['skipped']++;
                }
            } else {
                $ins = $conn->prepare("INSERT INTO cicilan (no_cicilan, nama_barang, tanggal_cicilan, pokok_cicilan, bunga_cicilan, total_cicilan, keterangan, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                $ins->bind_param('sssiiiss', $noCicilan, $namaBarang, $tanggal, $pokok, $bunga, $total, $keterangan, $importedBy);
                if ($ins->execute()) {
                    $summary['inserted']++;
                } else {
                    $summary['errors'][] = "Baris {$rowNumber}: gagal menyimpan cicilan '{$noCicilan}'.";
                    $summary['skipped']++;
                }
                $ins->close();
            }
            continue;
        }

        if ($moduleKey === 'utilitas') {
            $idUtilitas = $getVal($row, 'id_utilitas');
            $pembayaran = $getVal($row, 'pembayaran');
            $tanggal = app_import_normalize_date($getVal($row, 'tanggal'));
            $biaya = app_import_normalize_uang($getVal($row, 'biaya'));
            $keterangan = $getVal($row, 'keterangan');

            $tampil = [$idUtilitas, $pembayaran, $getVal($row, 'tanggal'), $getVal($row, 'biaya')];

            if ($idUtilitas === '' || $pembayaran === '' || $tanggal === null || $biaya === null) {
                app_import_tolak_baris($summary, $rowNumber, $tampil, "Baris {$rowNumber}: id_utilitas, pembayaran, tanggal, dan biaya wajib diisi.");
                continue;
            }
            $terlalu = app_import_cek_panjang(['id_utilitas' => [$idUtilitas, 50], 'pembayaran' => [$pembayaran, 100]]);
            if ($terlalu !== null) {
                app_import_tolak_baris($summary, $rowNumber, $tampil, "Baris {$rowNumber}: {$terlalu}");
                continue;
            }

            $check = $conn->prepare("SELECT id_utilitas FROM utilitas WHERE id_utilitas = ? LIMIT 1");
            $check->bind_param('s', $idUtilitas);
            $check->execute();
            $exists = $check->get_result()->num_rows > 0;
            $check->close();

            app_import_catat_baris(
                $summary,
                $rowNumber,
                [$idUtilitas, $pembayaran, (string) $tanggal, (string) $biaya],
                $exists ? 'duplicate' : 'valid',
                $exists ? "Baris {$rowNumber}: id_utilitas '{$idUtilitas}' sudah ada di database." : ''
            );
            if ($duplicateMode === 'preview') {
                continue;
            }

            if ($exists) {
                if ($duplicateMode === 'update') {
                    $upd = $conn->prepare("UPDATE utilitas SET pembayaran=?, tanggal=?, biaya=?, keterangan=?, deleted_at=NULL, deleted_by=NULL WHERE id_utilitas=?");
                    $upd->bind_param('ssiss', $pembayaran, $tanggal, $biaya, $keterangan, $idUtilitas);
                    if ($upd->execute()) {
                        $summary['updated']++;
                    } else {
                        $summary['errors'][] = "Baris {$rowNumber}: gagal memperbarui utilitas '{$idUtilitas}'.";
                        $summary['skipped']++;
                    }
                    $upd->close();
                } else {
                    $summary['skipped']++;
                }
            } else {
                $ins = $conn->prepare("INSERT INTO utilitas (id_utilitas, pembayaran, tanggal, biaya, keterangan, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
                $ins->bind_param('sssiss', $idUtilitas, $pembayaran, $tanggal, $biaya, $keterangan, $importedBy);
                if ($ins->execute()) {
                    $summary['inserted']++;
                } else {
                    $summary['errors'][] = "Baris {$rowNumber}: gagal menyimpan utilitas '{$idUtilitas}'.";
                    $summary['skipped']++;
                }
                $ins->close();
            }
        }
    }

    return $summary;
}
