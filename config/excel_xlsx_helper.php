<?php

/**
 * Mengambil daftar kategori dan satuan unik dari tabel barang (urut alfabetis).
 */
function app_get_barang_master_options(mysqli $conn): array
{
    $categories = [];
    $units = [];

    $resCat = $conn->query("SELECT DISTINCT kategori FROM barang WHERE deleted_at IS NULL AND kategori IS NOT NULL AND TRIM(kategori) <> '' ORDER BY kategori ASC");
    if ($resCat) {
        while ($row = $resCat->fetch_assoc()) {
            $categories[] = trim((string) $row['kategori']);
        }
    }

    $resUnit = $conn->query("SELECT DISTINCT satuan FROM barang WHERE deleted_at IS NULL AND satuan IS NOT NULL AND TRIM(satuan) <> '' ORDER BY satuan ASC");
    if ($resUnit) {
        while ($row = $resUnit->fetch_assoc()) {
            $units[] = trim((string) $row['satuan']);
        }
    }

    // Daftar barang dipakai templat modul Item sebagai isi dropdown ID,
    // supaya penggunanya memilih barang yang memang ada, bukan mengetik ulang.
    $items = [];
    $resItem = $conn->query("SELECT id_barang, nama_barang FROM barang WHERE deleted_at IS NULL AND id_barang IS NOT NULL AND TRIM(id_barang) <> '' ORDER BY id_barang ASC");
    if ($resItem) {
        while ($row = $resItem->fetch_assoc()) {
            $items[] = [
                'id' => trim((string) $row['id_barang']),
                'nama' => trim((string) ($row['nama_barang'] ?? '')),
            ];
        }
    }

    return [
        'categories' => array_values(array_unique($categories)),
        'units' => array_values(array_unique($units)),
        'items' => $items,
    ];
}

function app_excel_col_letter(int $index): string
{
    $letter = '';
    $index += 1;
    while ($index > 0) {
        $mod = ($index - 1) % 26;
        $letter = chr(65 + $mod) . $letter;
        $index = (int) (($index - $mod) / 26);
    }
    return $letter;
}

function app_excel_col_index(string $cellRef): int
{
    if (!preg_match('/^([A-Z]+)/i', $cellRef, $matches)) {
        return 0;
    }
    $letters = strtoupper($matches[1]);
    $index = 0;
    $len = strlen($letters);
    for ($i = 0; $i < $len; $i++) {
        $index = $index * 26 + (ord($letters[$i]) - 64);
    }
    return $index - 1;
}

function app_excel_xml_escape(string $val): string
{
    return htmlspecialchars($val, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

/**
 * Membangun XML untuk Sheet 1 (Data) dengan desain Premium Emerald Enterprise,
 * freeze header, tanpa gridlines, format teks untuk id_barang, dropdown dinamis,
 * dan conditional formatting hingga 1.000 baris.
 */
function app_excel_build_data_sheet_xml(array $headers, int $catCount, int $unitCount, bool $isBarangModule, int $barangCount = 0): string
{
    $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
    $xml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
    $xml .= '<sheetViews><sheetView workbookViewId="0" showGridLines="0">'
        . '<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/>'
        . '</sheetView></sheetViews>';
    $xml .= '<sheetFormatPr defaultRowHeight="20"/>';

    // Lebar kolom proporsional
    $xml .= '<cols>';
    if ($isBarangModule) {
        $xml .= '<col min="1" max="1" width="22" customWidth="1"/>';
        $xml .= '<col min="2" max="2" width="42" customWidth="1"/>';
        $xml .= '<col min="3" max="3" width="28" customWidth="1"/>';
        $xml .= '<col min="4" max="4" width="18" customWidth="1"/>';
    } else {
        $colCount = count($headers);
        for ($c = 1; $c <= $colCount; $c++) {
            // Kolom pertama memuat ID barang beserta dropdownnya, jadi dilebarkan.
            $width = ($c === 1 && $barangCount > 0) ? 28 : 24;
            $xml .= '<col min="' . $c . '" max="' . $c . '" width="' . $width . '" customWidth="1"/>';
        }
    }
    $xml .= '</cols>';

    $xml .= '<sheetData>';
    // Row 1: Header elegan Deep Emerald (#065F46)
    $xml .= '<row r="1" ht="28" customHeight="1">';
    foreach (array_values($headers) as $colIdx => $headerName) {
        $cellRef = app_excel_col_letter($colIdx) . '1';
        $xml .= '<c r="' . $cellRef . '" t="inlineStr" s="1"><is><t>' . app_excel_xml_escape((string) $headerName) . '</t></is></c>';
    }
    $xml .= '</row>';

    // Rows 2..1001: Alternating row colors (putih s="2" / soft mint s="3"), kolom A format teks (s="4" / s="5")
    $colCount = count($headers);
    for ($r = 2; $r <= 1001; $r++) {
        $isEven = ($r % 2 === 0);
        $xml .= '<row r="' . $r . '" ht="22" customHeight="1">';
        for ($c = 0; $c < $colCount; $c++) {
            $cellRef = app_excel_col_letter($c) . $r;
            if ($c === 0) {
                $style = $isEven ? '4' : '5'; // Text format '@'
            } else {
                $style = $isEven ? '2' : '3';
            }
            $xml .= '<c r="' . $cellRef . '" s="' . $style . '"/>';
        }
        $xml .= '</row>';
    }
    $xml .= '</sheetData>';

    // Conditional Formatting (harus sebelum dataValidations sesuai skema OpenXML CT_Worksheet)
    if ($isBarangModule) {
        $xml .= '<conditionalFormatting sqref="A2:A1001">'
            . '<cfRule type="expression" dxfId="0" priority="1"><formula>AND(A2&lt;&gt;"",COUNTIF($A$2:$A$1001,A2)&gt;1)</formula></cfRule>'
            . '</conditionalFormatting>';
        $xml .= '<conditionalFormatting sqref="A2:D1001">'
            . '<cfRule type="expression" dxfId="1" priority="2"><formula>AND(COUNTA($A2:$D2)&gt;0,A2="")</formula></cfRule>'
            . '</conditionalFormatting>';
        if ($catCount > 0) {
            $xml .= '<conditionalFormatting sqref="C2:C1001">'
                . '<cfRule type="expression" dxfId="0" priority="3"><formula>AND(C2&lt;&gt;"",COUNTIF(KategoriList,C2)=0)</formula></cfRule>'
                . '</conditionalFormatting>';
        }
        if ($unitCount > 0) {
            $xml .= '<conditionalFormatting sqref="D2:D1001">'
                . '<cfRule type="expression" dxfId="0" priority="4"><formula>AND(D2&lt;&gt;"",COUNTIF(SatuanList,D2)=0)</formula></cfRule>'
                . '</conditionalFormatting>';
        }
    }

    // Modul Item: ID barang ditandai merah bila tidak ada di master, dan baris
    // yang sudah diisi tapi ID-nya kosong ditandai kuning.
    if (!$isBarangModule && $barangCount > 0) {
        $kolomAkhir = app_excel_col_letter(max(0, count($headers) - 1));
        $xml .= '<conditionalFormatting sqref="A2:A1001">'
            . '<cfRule type="expression" dxfId="0" priority="1"><formula>AND(A2&lt;&gt;"",COUNTIF(BarangList,A2)=0)</formula></cfRule>'
            . '</conditionalFormatting>';
        $xml .= '<conditionalFormatting sqref="A2:' . $kolomAkhir . '1001">'
            . '<cfRule type="expression" dxfId="1" priority="2"><formula>AND(COUNTA($A2:$' . $kolomAkhir . '2)&gt;0,$A2="")</formula></cfRule>'
            . '</conditionalFormatting>';
    }

    // Data Validation (Dropdown ID barang pada modul Item)
    if (!$isBarangModule && $barangCount > 0) {
        $xml .= '<dataValidations count="1">'
            . '<dataValidation type="list" allowBlank="1" showInputMessage="1" showErrorMessage="1" errorStyle="stop" '
            . 'promptTitle="Pilih Barang" prompt="Klik panah di kanan sel untuk memilih ID barang yang sudah terdaftar." '
            . 'errorTitle="ID Barang Tidak Terdaftar" error="Pilih ID barang dari daftar dropdown. Barang baru harus didaftarkan lebih dulu di Manage Stok." '
            . 'sqref="A2:A1001"><formula1>BarangList</formula1></dataValidation>'
            . '</dataValidations>';
    }

    // Data Validation (Dropdown kategori & satuan pada baris 2..1001)
    if ($isBarangModule && ($catCount > 0 || $unitCount > 0)) {
        $xml .= '<dataValidations count="' . (($catCount > 0 ? 1 : 0) + ($unitCount > 0 ? 1 : 0)) . '">';
        if ($catCount > 0) {
            $xml .= '<dataValidation type="list" allowBlank="0" showInputMessage="1" showErrorMessage="1" errorStyle="stop" '
                . 'errorTitle="Kategori Tidak Valid" error="Pilih kategori yang tersedia pada daftar dropdown." '
                . 'sqref="C2:C1001"><formula1>KategoriList</formula1></dataValidation>';
        }
        if ($unitCount > 0) {
            $xml .= '<dataValidation type="list" allowBlank="0" showInputMessage="1" showErrorMessage="1" errorStyle="stop" '
                . 'errorTitle="Satuan Tidak Valid" error="Pilih satuan yang tersedia pada daftar dropdown." '
                . 'sqref="D2:D1001"><formula1>SatuanList</formula1></dataValidation>';
        }
        $xml .= '</dataValidations>';
    }

    $xml .= '</worksheet>';
    return $xml;
}

/**
 * Membangun XML untuk Sheet 2 (Panduan) bergaya dashboard enterprise.
 */
function app_excel_build_guide_sheet_xml(array $schema): string
{
    $today = date('d M Y H:i');
    // Petunjuk dan ketentuannya berbeda antara Manage Stok (mengetik data baru)
    // dan modul Item (memilih barang yang sudah ada), jadi teksnya mengikuti
    // skema, bukan ditulis sama untuk semua templat.
    $pakaiPickerBarang = !empty($schema['barang_picker']);
    $langkahDua = $pakaiPickerBarang
        ? '2. Kolom id_barang wajib dipilih dari dropdown; nama, kategori, dan satuannya diisi otomatis saat diimpor.'
        : '2. Kolom kategori dan satuan wajib dipilih dari dropdown (jika tersedia).';
    $ketentuan = $pakaiPickerBarang
        ? [
            '• ID Barang di luar daftar master ditandai merah lembut dan ditolak backend.',
            '• Kolom wajib yang kosong pada baris berisi data ditandai kuning lembut.',
            '• Qty harus lebih dari 0 dan tidak boleh melebihi stok yang tersedia.',
        ]
        : [
            '• ID Barang duplikat ditandai merah lembut dan tidak akan menimpa data existing.',
            '• Kolom wajib yang kosong pada baris berisi data ditandai kuning lembut.',
            '• Kategori/satuan di luar daftar master ditandai merah lembut dan ditolak backend.',
        ];

    $rows = [
        ['BANTANI / INVENTORY', '', '', '', '', '', 'IMPORT KIT / 01', ''],
        ['Template Import: ' . $schema['label'], '', '', '', '', '', '', ''],
        ['Tanggal dibuat: ' . $today . '  •  Panduan & Standar Data', '', '', '', '', '', '', ''],
        ['', '', '', '', '', '', '', ''],
        ['01 / PETUNJUK PENGISIAN', '', '', '', '', '', '', ''],
        ['1. Buka sheet Data, isi mulai baris ke-2 tanpa mengubah nama kolom di baris 1.', '', '', '', '', '', '', ''],
        [$langkahDua, '', '', '', '', '', '', ''],
        ['3. Simpan file (.xlsx) lalu unggah kembali melalui tombol Import Excel di aplikasi.', '', '', '', '', '', '', ''],
        ['', '', '', '', '', '', '', ''],
        ['02 / STANDAR KOLOM', '', '', '', '', '', '', ''],
        ['FIELD', 'LABEL', 'WAJIB', 'TIPE', 'FORMAT / KETERANGAN', '', '', ''],
    ];

    foreach ($schema['columns'] as $colKey => $meta) {
        $rows[] = [
            $colKey,
            $meta['label'],
            $meta['required'] ? 'YA' : 'OPSIONAL',
            strtoupper($meta['type']),
            $meta['desc'],
            '',
            '',
            '',
        ];
    }

    $rows[] = ['', '', '', '', '', '', '', ''];
    $rows[] = ['03 / CONTOH PENGISIAN YANG BENAR', '', '', '', '', '', '', ''];
    $rows[] = array_pad(array_keys($schema['columns']), 8, '');
    foreach ($schema['examples'] as $ex) {
        $rows[] = array_pad($ex, 8, '');
    }

    $rows[] = ['', '', '', '', '', '', '', ''];
    $rows[] = ['04 / KETENTUAN VALIDASI', '', '', '', '', '', '', ''];
    foreach ($ketentuan as $baris) {
        $rows[] = [$baris, '', '', '', '', '', '', ''];
    }

    $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
    $xml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
    $xml .= '<sheetViews><sheetView workbookViewId="0" showGridLines="0"/></sheetViews>';
    $xml .= '<cols>';
    $xml .= '<col min="1" max="1" width="22" customWidth="1"/>';
    $xml .= '<col min="2" max="2" width="24" customWidth="1"/>';
    $xml .= '<col min="3" max="3" width="14" customWidth="1"/>';
    $xml .= '<col min="4" max="4" width="14" customWidth="1"/>';
    $xml .= '<col min="5" max="5" width="48" customWidth="1"/>';
    $xml .= '<col min="6" max="8" width="18" customWidth="1"/>';
    $xml .= '</cols>';
    $xml .= '<sheetData>';

    foreach ($rows as $idx => $row) {
        $r = $idx + 1;
        $rowHeight = ($r <= 2) ? 26 : ((str_starts_with((string) ($row[0] ?? ''), '0') && str_contains((string) ($row[0] ?? ''), '/')) ? 24 : 22);
        $xml .= '<row r="' . $r . '" ht="' . $rowHeight . '" customHeight="1">';
        foreach ($row as $cIdx => $val) {
            $cellRef = app_excel_col_letter($cIdx) . $r;
            $style = '2';
            if ($r <= 3) {
                $style = '1';
            } elseif (str_starts_with((string) $val, '0') && str_contains((string) $val, '/')) {
                $style = '6';
            } elseif ($val === 'FIELD' || $r === 11) {
                $style = '1';
            }
            $xml .= '<c r="' . $cellRef . '" t="inlineStr" s="' . $style . '"><is><t>' . app_excel_xml_escape((string) $val) . '</t></is></c>';
        }
        $xml .= '</row>';
    }

    $xml .= '</sheetData>';

    // Merge cells pada sheet Panduan agar teks judul, petunjuk, dan keterangan tidak terpotong
    $merges = [
        'A1:F1', 'G1:H1',
        'A2:H2', 'A3:H3',
        'A5:H5', 'A6:H6', 'A7:H7', 'A8:H8',
        'A10:H10',
        'E11:H11',
    ];
    $colStartRow = 12;
    $colEndRow = $colStartRow + count($schema['columns']) - 1;
    for ($cr = $colStartRow; $cr <= $colEndRow; $cr++) {
        $merges[] = "E{$cr}:H{$cr}";
    }
    $sec3Row = $colEndRow + 2;
    $merges[] = "A{$sec3Row}:H{$sec3Row}";
    // Setelah judul bagian 03 ada satu baris nama kolom, lalu barisan contoh,
    // lalu satu baris kosong. Hitungannya dulu kelebihan satu, sehingga judul
    // bagian 04 tidak ikut tergabung dan ada penggabungan ke baris yang tidak
    // pernah ditulis.
    $sec4Row = $sec3Row + 1 + count($schema['examples']) + 2;
    $merges[] = "A{$sec4Row}:H{$sec4Row}";
    foreach ($ketentuan as $i => $_) {
        $baris = $sec4Row + 1 + $i;
        $merges[] = 'A' . $baris . ':H' . $baris;
    }

    $xml .= '<mergeCells count="' . count($merges) . '">';
    foreach ($merges as $ref) {
        $xml .= '<mergeCell ref="' . $ref . '"/>';
    }
    $xml .= '</mergeCells></worksheet>';
    return $xml;
}

/**
 * Membangun XML untuk Sheet 3 (Referensi) berisi daftar kategori & satuan dinamis.
 */
function app_excel_build_reference_sheet_xml(array $categories, array $units, array $items = []): string
{
    $maxRows = max(count($categories), count($units), count($items), 1);
    $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
    $xml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
    $xml .= '<sheetViews><sheetView workbookViewId="0" showGridLines="0"/></sheetViews>';
    $xml .= '<cols><col min="1" max="1" width="32" customWidth="1"/><col min="2" max="2" width="20" customWidth="1"/>'
        . '<col min="3" max="3" width="22" customWidth="1"/><col min="4" max="4" width="42" customWidth="1"/></cols>';
    $xml .= '<sheetData>';
    $xml .= '<row r="1"><c r="A1" t="inlineStr" s="1"><is><t>BANTANI / REFERENSI MASTER</t></is></c></row>';
    $xml .= '<row r="2"><c r="A2" t="inlineStr" s="2"><is><t>Diambil dinamis dari database pada ' . date('d M Y H:i') . '</t></is></c></row>';
    $xml .= '<row r="4"><c r="A4" t="inlineStr" s="1"><is><t>KATEGORI</t></is></c><c r="B4" t="inlineStr" s="1"><is><t>SATUAN</t></is></c>'
        . '<c r="C4" t="inlineStr" s="1"><is><t>ID BARANG</t></is></c><c r="D4" t="inlineStr" s="1"><is><t>NAMA BARANG</t></is></c></row>';

    for ($i = 0; $i < $maxRows; $i++) {
        $r = $i + 5;
        $cat = $categories[$i] ?? '';
        $unit = $units[$i] ?? '';
        $xml .= '<row r="' . $r . '">';
        if ($cat !== '') {
            $xml .= '<c r="A' . $r . '" t="inlineStr" s="2"><is><t>' . app_excel_xml_escape($cat) . '</t></is></c>';
        }
        if ($unit !== '') {
            $xml .= '<c r="B' . $r . '" t="inlineStr" s="2"><is><t>' . app_excel_xml_escape($unit) . '</t></is></c>';
        }
        // Kolom C jadi sumber dropdown ID barang, kolom D hanya penjelasnya.
        if (isset($items[$i])) {
            $xml .= '<c r="C' . $r . '" t="inlineStr" s="2"><is><t>' . app_excel_xml_escape((string) $items[$i]['id']) . '</t></is></c>';
            $xml .= '<c r="D' . $r . '" t="inlineStr" s="2"><is><t>' . app_excel_xml_escape((string) $items[$i]['nama']) . '</t></is></c>';
        }
        $xml .= '</row>';
    }

    $xml .= '</sheetData></worksheet>';
    return $xml;
}

/**
 * Mengirimkan file template .xlsx (atau fallback CSV jika ZipArchive tidak tersedia).
 */
function app_excel_output_template(string $moduleKey, array $schema, ?mysqli $conn = null): void
{
    $headers = array_keys($schema['columns']);
    $isBarangModule = ($moduleKey === 'barang');

    // Modul Item memakai daftar barang sebagai dropdown ID; modul Manage Stok
    // tetap memakai daftar kategori dan satuan seperti sebelumnya.
    $hasBarangPicker = !empty($schema['barang_picker']);
    $categories = [];
    $units = [];
    $items = [];
    if ($conn instanceof mysqli && ($isBarangModule || $hasBarangPicker)) {
        $master = app_get_barang_master_options($conn);
        if ($isBarangModule) {
            $categories = $master['categories'];
            $units = $master['units'];
        }
        if ($hasBarangPicker) {
            $items = $master['items'];
        }
    }

    if (!class_exists('ZipArchive')) {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="template_' . $moduleKey . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $headers);
        fclose($out);
        exit;
    }

    $tmpFile = tempnam(sys_get_temp_dir(), 'xlsx_');
    $zip = new ZipArchive();
    if ($zip->open($tmpFile, ZipArchive::OVERWRITE) !== true) {
        http_response_code(500);
        exit('Gagal membuat file template Excel.');
    }

    $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        // Tipe konten berkas .rels ditetapkan paket OPC, bukan turunan
        // spreadsheetml. Nilai yang salah membuat sebagian versi Excel
        // menganggap paketnya cacat dan menawarkan perbaikan saat dibuka.
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet3.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        . '</Types>';

    $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '</Relationships>';

    $definedNamesXml = '';
    if (count($categories) > 0 || count($units) > 0 || count($items) > 0) {
        $definedNamesXml = '<definedNames>';
        if (count($items) > 0) {
            $lastItemRow = 4 + count($items);
            $definedNamesXml .= '<definedName name="BarangList">Referensi!$C$5:$C$' . $lastItemRow . '</definedName>';
        }
        if (count($categories) > 0) {
            $lastCatRow = 4 + count($categories);
            $definedNamesXml .= '<definedName name="KategoriList">Referensi!$A$5:$A$' . $lastCatRow . '</definedName>';
        }
        if (count($units) > 0) {
            $lastUnitRow = 4 + count($units);
            $definedNamesXml .= '<definedName name="SatuanList">Referensi!$B$5:$B$' . $lastUnitRow . '</definedName>';
        }
        $definedNamesXml .= '</definedNames>';
    }

    $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
        . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets>'
        . '<sheet name="Data" sheetId="1" r:id="rId1"/>'
        . '<sheet name="Panduan" sheetId="2" r:id="rId2"/>'
        . '<sheet name="Referensi" sheetId="3" state="hidden" r:id="rId3"/>'
        . '</sheets>'
        . $definedNamesXml
        . '</workbook>';

    $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>'
        . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet3.xml"/>'
        . '<Relationship Id="rId4" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
        . '</Relationships>';

    // Styles:
    // s=0 default, s=1 header (#065F46 bold white), s=2 white cell, s=3 soft mint (#ECFDF5),
    // s=4 white text '@', s=5 soft mint text '@', s=6 section header (#059669 bold white)
    // dxfs: 0 = soft red (#FEE2E2), 1 = soft yellow (#FEF3C7)
    $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<fonts count="3">'
        . '<font><sz val="11"/><color rgb="FF1E293B"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="11"/><color rgb="FF065F46"/><name val="Calibri"/></font>'
        . '</fonts>'
        . '<fills count="6">'
        . '<fill><patternFill patternType="none"/></fill>'
        . '<fill><patternFill patternType="gray125"/></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FF065F46"/></patternFill></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFECFDF5"/></patternFill></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFFFFFFF"/></patternFill></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FF059669"/></patternFill></fill>'
        . '</fills>'
        . '<borders count="2">'
        . '<border><left/><right/><top/><bottom/><diagonal/></border>'
        . '<border>'
        . '<left style="thin"><color rgb="FFD1FAE5"/></left>'
        . '<right style="thin"><color rgb="FFD1FAE5"/></right>'
        . '<top style="thin"><color rgb="FFD1FAE5"/></top>'
        . '<bottom style="thin"><color rgb="FFD1FAE5"/></bottom>'
        . '</border>'
        . '</borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="7">'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
        . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
        . '<xf numFmtId="49" fontId="0" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
        . '<xf numFmtId="49" fontId="0" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="1" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
        . '</cellXfs>'
        // Excel mewajibkan gaya bawaan "Normal" ada di sini. Tanpa bagian ini
        // berkas dianggap rusak dan muncul tawaran perbaikan saat dibuka.
        . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
        . '<dxfs count="2">'
        . '<dxf><fill><patternFill patternType="solid"><bgColor rgb="FFFEE2E2"/></patternFill></fill></dxf>'
        . '<dxf><fill><patternFill patternType="solid"><bgColor rgb="FFFEF3C7"/></patternFill></fill></dxf>'
        . '</dxfs>'
        . '</styleSheet>';

    $zip->addFromString('[Content_Types].xml', $contentTypes);
    $zip->addFromString('_rels/.rels', $rels);
    $zip->addFromString('xl/workbook.xml', $workbook);
    $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
    $zip->addFromString('xl/styles.xml', $styles);
    $zip->addFromString('xl/worksheets/sheet1.xml', app_excel_build_data_sheet_xml($headers, count($categories), count($units), $isBarangModule, count($items)));
    $zip->addFromString('xl/worksheets/sheet2.xml', app_excel_build_guide_sheet_xml($schema));
    $zip->addFromString('xl/worksheets/sheet3.xml', app_excel_build_reference_sheet_xml($categories, $units, $items));
    $zip->close();

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="template_' . $moduleKey . '.xlsx"');
    header('Content-Length: ' . filesize($tmpFile));
    readfile($tmpFile);
    @unlink($tmpFile);
    exit;
}

function app_excel_is_date_style(int $styleIndex, array $dateStyleIndices): bool
{
    return isset($dateStyleIndices[$styleIndex]);
}

function app_excel_serial_to_date(float $serial): string
{
    $unixDays = (int) floor($serial) - 25569;
    $timestamp = $unixDays * 86400;
    return gmdate('Y-m-d', $timestamp);
}

/**
 * Mencari path XML worksheet bernama "Data" secara eksplisit (mengabaikan Panduan & Referensi).
 */
function app_excel_find_data_sheet_path(ZipArchive $zip): string
{
    $wbXml = $zip->getFromName('xl/workbook.xml');
    $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');

    if ($wbXml !== false && $relsXml !== false) {
        $wb = @simplexml_load_string($wbXml);
        $rels = @simplexml_load_string($relsXml);
        if ($wb !== false && $rels !== false && isset($wb->sheets->sheet)) {
            $relMap = [];
            foreach ($rels->Relationship as $rel) {
                $relMap[(string) $rel['Id']] = (string) $rel['Target'];
            }
            foreach ($wb->sheets->sheet as $sheet) {
                $name = strtolower(trim((string) $sheet['name']));
                if ($name === 'data') {
                    $attrs = $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                    $rId = (string) ($attrs['id'] ?? '');
                    if ($rId !== '' && isset($relMap[$rId])) {
                        $target = ltrim($relMap[$rId], '/');
                        return str_starts_with($target, 'xl/') ? $target : 'xl/' . $target;
                    }
                }
            }
        }
    }

    return 'xl/worksheets/sheet1.xml';
}

/**
 * Membaca file .xlsx (sheet Data secara eksplisit) atau .csv menjadi array baris.
 */
function app_excel_parse_file(string $filePath, string $extension, ?string &$errorMessage = null): ?array
{
    $ext = strtolower($extension);

    if ($ext === 'csv') {
        $handle = @fopen($filePath, 'r');
        if (!$handle) {
            $errorMessage = 'Gagal membaca file CSV.';
            return null;
        }
        $firstLine = fgets($handle);
        if ($firstLine === false) {
            fclose($handle);
            $errorMessage = 'File CSV kosong.';
            return null;
        }
        $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine);
        $delimiter = (substr_count($firstLine, ';') > substr_count($firstLine, ',')) ? ';' : ',';
        rewind($handle);

        $rows = [];
        $lineNum = 0;
        while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
            if ($lineNum === 0 && isset($data[0])) {
                $data[0] = preg_replace('/^\xEF\xBB\xBF/', '', $data[0]);
            }
            $rows[] = array_map(fn($v) => trim((string) $v), $data);
            $lineNum++;
        }
        fclose($handle);
        return $rows;
    }

    if ($ext !== 'xlsx') {
        $errorMessage = 'Format file tidak didukung. Gunakan file .xlsx atau .csv.';
        return null;
    }

    if (!class_exists('ZipArchive')) {
        $errorMessage = 'Ekstensi PHP ZipArchive tidak tersedia untuk membaca file .xlsx.';
        return null;
    }

    $zip = new ZipArchive();
    if ($zip->open($filePath) !== true) {
        $errorMessage = 'File .xlsx tidak valid atau rusak.';
        return null;
    }

    $sharedStrings = [];
    $ssXml = $zip->getFromName('xl/sharedStrings.xml');
    if ($ssXml !== false) {
        $ss = @simplexml_load_string($ssXml);
        if ($ss !== false) {
            foreach ($ss->si as $si) {
                if (isset($si->t)) {
                    $sharedStrings[] = (string) $si->t;
                } else {
                    $text = '';
                    foreach ($si->r as $r) {
                        $text .= (string) $r->t;
                    }
                    $sharedStrings[] = $text;
                }
            }
        }
    }

    $dateStyleIndices = [];
    $stylesXml = $zip->getFromName('xl/styles.xml');
    if ($stylesXml !== false) {
        $styles = @simplexml_load_string($stylesXml);
        if ($styles !== false && isset($styles->cellXfs->xf)) {
            $customDateFmts = [];
            if (isset($styles->numFmts->numFmt)) {
                foreach ($styles->numFmts->numFmt as $nf) {
                    $id = (int) $nf['numFmtId'];
                    $code = strtolower((string) $nf['formatCode']);
                    if (preg_match('/[ymd]/', preg_replace('/"[^"]*"/', '', $code))) {
                        $customDateFmts[$id] = true;
                    }
                }
            }
            $builtinDateFmts = array_flip([14, 15, 16, 17, 18, 19, 20, 21, 22, 45, 46, 47]);
            $idx = 0;
            foreach ($styles->cellXfs->xf as $xf) {
                $numFmtId = (int) $xf['numFmtId'];
                if (isset($builtinDateFmts[$numFmtId]) || isset($customDateFmts[$numFmtId])) {
                    $dateStyleIndices[$idx] = true;
                }
                $idx++;
            }
        }
    }

    $dataSheetPath = app_excel_find_data_sheet_path($zip);
    $sheetXml = $zip->getFromName($dataSheetPath);
    $zip->close();

    if ($sheetXml === false) {
        $errorMessage = 'Worksheet Data tidak ditemukan di file .xlsx.';
        return null;
    }

    $sheet = @simplexml_load_string($sheetXml);
    if ($sheet === false || !isset($sheet->sheetData->row)) {
        $errorMessage = 'Gagal membaca data dari worksheet Excel.';
        return null;
    }

    $rows = [];
    foreach ($sheet->sheetData->row as $rowNode) {
        $rowData = [];
        $maxCol = -1;
        foreach ($rowNode->c as $cell) {
            $colIdx = app_excel_col_index((string) $cell['r']);
            if ($colIdx > $maxCol) {
                $maxCol = $colIdx;
            }
            $type = (string) $cell['t'];
            $styleIdx = (int) $cell['s'];
            $value = '';

            if ($type === 's') {
                $ssIdx = (int) $cell->v;
                $value = $sharedStrings[$ssIdx] ?? '';
            } elseif ($type === 'inlineStr') {
                $value = isset($cell->is->t) ? (string) $cell->is->t : '';
                if ($value === '' && isset($cell->is->r)) {
                    foreach ($cell->is->r as $r) {
                        $value .= (string) $r->t;
                    }
                }
            } elseif ($type === 'str' || $type === 'b') {
                $value = (string) $cell->v;
            } else {
                $rawVal = (string) $cell->v;
                if ($rawVal !== '' && is_numeric($rawVal) && app_excel_is_date_style($styleIdx, $dateStyleIndices)) {
                    $value = app_excel_serial_to_date((float) $rawVal);
                } else {
                    $value = $rawVal;
                }
            }

            $rowData[$colIdx] = trim($value);
        }

        if ($maxCol >= 0) {
            $normalized = [];
            for ($i = 0; $i <= $maxCol; $i++) {
                $normalized[] = $rowData[$i] ?? '';
            }
            $rows[] = $normalized;
        }
    }

    return $rows;
}
