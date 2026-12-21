<?php

if (!defined('APP_SEARCH_PAGE_SIZE')) {
    define('APP_SEARCH_PAGE_SIZE', 10);
}

if (!defined('APP_LOW_STOCK_THRESHOLD')) {
    define('APP_LOW_STOCK_THRESHOLD', 5);
}

function app_search_text($value, int $maxLength = 100): string
{
    if (!is_scalar($value)) {
        return '';
    }

    $value = trim((string) $value);
    return function_exists('mb_substr')
        ? mb_substr($value, 0, $maxLength, 'UTF-8')
        : substr($value, 0, $maxLength);
}

function app_search_page_number($value): int
{
    if (!is_scalar($value)) {
        return 1;
    }

    $page = filter_var((string) $value, FILTER_VALIDATE_INT);
    return $page !== false && $page > 0 ? $page : 1;
}

function app_search_month_range($value): ?array
{
    $month = app_search_text($value, 7);
    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
        return null;
    }

    $start = DateTimeImmutable::createFromFormat('!Y-m-d', $month . '-01');
    if ($start === false) {
        return null;
    }

    return [
        $start->format('Y-m-d'),
        $start->modify('first day of next month')->format('Y-m-d'),
    ];
}

function app_search_date_range(?string $fromDate, ?string $toDate): ?array
{
    $from = trim((string) $fromDate);
    $to = trim((string) $toDate);
    if ($from === '' && $to === '') {
        return null;
    }

    $start = null;
    $endExcl = null;

    if ($from !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $from);
        if ($d && $d->format('Y-m-d') === $from) {
            $start = $d->format('Y-m-d');
        }
    }
    if ($to !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $to);
        if ($d && $d->format('Y-m-d') === $to) {
            $endExcl = $d->modify('+1 day')->format('Y-m-d');
        }
    }

    if ($start === null && $endExcl === null) {
        return null;
    }

    return [$start, $endExcl];
}

/**
 * Menyatukan filter periode: rentang tanggal didahulukan, bulan dipakai
 * kalau rentangnya kosong. Mengembalikan [mulai, sebelum] dengan salah satu
 * sisi boleh null saat penggunanya hanya mengisi satu ujung, atau null kalau
 * tidak ada periode yang dipilih sama sekali.
 */
function app_search_period_range(?string $month, ?string $fromDate, ?string $toDate): ?array
{
    $range = app_search_date_range($fromDate, $toDate);
    if ($range !== null) {
        return $range;
    }

    return app_search_month_range((string) $month);
}

/**
 * Bentuk tertutup dari app_search_period_range, untuk query yang menuntut
 * kedua ujungnya terisi. Ujung yang kosong diganti batas yang sangat lebar.
 */
function app_search_period_bounds(?string $month, ?string $fromDate, ?string $toDate): array
{
    $range = app_search_period_range($month, $fromDate, $toDate);
    if ($range === null) {
        $range = app_search_month_range(date('Y-m'));
    }

    return [$range[0] ?? '1000-01-01', $range[1] ?? '9999-12-31'];
}

function app_inventory_stock_query(array $monthRange): array
{
    [$firstDay, $nextMonthFirst] = $monthRange;
    $sql = "
        SELECT
            b.id_barang,
            b.nama_barang,
            b.kategori,
            b.satuan,
            b.foto,
            GREATEST(0, COALESCE(prev_m.masuk_prev, 0) - COALESCE(prev_k.keluar_prev, 0)
                + COALESCE(prev_g.mig_prev, 0) - COALESCE(prev_e.err_prev, 0)) AS stok_awal,
            COALESCE(cur_m.masuk, 0) AS barang_masuk,
            COALESCE(cur_k.keluar, 0) AS barang_keluar,
            COALESCE(cur_g.mig, 0) AS barang_migrasi,
            COALESCE(cur_e.err, 0) AS barang_eror,
            GREATEST(0, COALESCE(prev_m.masuk_prev, 0) - COALESCE(prev_k.keluar_prev, 0)
                + COALESCE(prev_g.mig_prev, 0) - COALESCE(prev_e.err_prev, 0)
                + COALESCE(cur_m.masuk, 0) - COALESCE(cur_k.keluar, 0)
                + COALESCE(cur_g.mig, 0) - COALESCE(cur_e.err, 0)) AS stok_akhir
        FROM barang b
        LEFT JOIN (
            SELECT id_barang, SUM(qty) AS masuk_prev FROM barang_masuk
            WHERE deleted_at IS NULL AND tanggal_masuk < ? GROUP BY id_barang
        ) prev_m ON prev_m.id_barang = b.id_barang
        LEFT JOIN (
            SELECT id_barang, SUM(qty) AS keluar_prev FROM barang_keluar
            WHERE deleted_at IS NULL AND tanggal_keluar < ? GROUP BY id_barang
        ) prev_k ON prev_k.id_barang = b.id_barang
        LEFT JOIN (
            SELECT id_barang, SUM(qty) AS mig_prev FROM barang_migrasi
            WHERE deleted_at IS NULL AND tanggal < ? GROUP BY id_barang
        ) prev_g ON prev_g.id_barang = b.id_barang
        LEFT JOIN (
            SELECT id_barang, SUM(qty) AS err_prev FROM barang_eror
            WHERE deleted_at IS NULL AND tanggal < ? GROUP BY id_barang
        ) prev_e ON prev_e.id_barang = b.id_barang
        LEFT JOIN (
            SELECT id_barang, SUM(qty) AS masuk FROM barang_masuk
            WHERE deleted_at IS NULL AND tanggal_masuk >= ? AND tanggal_masuk < ? GROUP BY id_barang
        ) cur_m ON cur_m.id_barang = b.id_barang
        LEFT JOIN (
            SELECT id_barang, SUM(qty) AS keluar FROM barang_keluar
            WHERE deleted_at IS NULL AND tanggal_keluar >= ? AND tanggal_keluar < ? GROUP BY id_barang
        ) cur_k ON cur_k.id_barang = b.id_barang
        LEFT JOIN (
            SELECT id_barang, SUM(qty) AS mig FROM barang_migrasi
            WHERE deleted_at IS NULL AND tanggal >= ? AND tanggal < ? GROUP BY id_barang
        ) cur_g ON cur_g.id_barang = b.id_barang
        LEFT JOIN (
            SELECT id_barang, SUM(qty) AS err FROM barang_eror
            WHERE deleted_at IS NULL AND tanggal >= ? AND tanggal < ? GROUP BY id_barang
        ) cur_e ON cur_e.id_barang = b.id_barang
        WHERE b.deleted_at IS NULL
    ";

    return [
        'sql' => $sql,
        'types' => str_repeat('s', 12),
        'values' => [
            $firstDay,
            $firstDay,
            $firstDay,
            $firstDay,
            $firstDay,
            $nextMonthFirst,
            $firstDay,
            $nextMonthFirst,
            $firstDay,
            $nextMonthFirst,
            $firstDay,
            $nextMonthFirst,
        ],
    ];
}

/**
 * Menghitung stok tersedia untuk satu id_barang dalam 1 query terindeks (<1ms).
 */
function app_get_available_stock(mysqli $conn, string $idBarang): int
{
    $stmt = $conn->prepare(
        "SELECT
            (SELECT COALESCE(SUM(qty), 0) FROM barang_masuk WHERE id_barang = ? AND deleted_at IS NULL)
            + (SELECT COALESCE(SUM(qty), 0) FROM barang_migrasi WHERE id_barang = ? AND deleted_at IS NULL)
            - (SELECT COALESCE(SUM(qty), 0) FROM barang_keluar WHERE id_barang = ? AND deleted_at IS NULL)
            - (SELECT COALESCE(SUM(qty), 0) FROM barang_eror WHERE id_barang = ? AND deleted_at IS NULL) AS stok"
    );
    $stmt->bind_param('ssss', $idBarang, $idBarang, $idBarang, $idBarang);
    $stmt->execute();
    $stmt->bind_result($stok);
    $stmt->fetch();
    $stmt->close();

    return max(0, (int) $stok);
}

function app_search_bind_values(mysqli_stmt $statement, string $types, array $values): void
{
    if ($types === '') {
        return;
    }

    if (strlen($types) !== count($values)) {
        throw new InvalidArgumentException('Search query parameter count does not match its types.');
    }

    $arguments = [$types];
    foreach ($values as $index => $value) {
        $arguments[] = &$values[$index];
    }

    if (!call_user_func_array([$statement, 'bind_param'], $arguments)) {
        throw new RuntimeException('Unable to bind search query parameters.');
    }
}

function app_search_query(mysqli $connection, string $sql, string $types = '', array $values = []): mysqli_result
{
    $statement = $connection->prepare($sql);
    if (!$statement) {
        throw new RuntimeException('Unable to prepare search query: ' . $connection->error);
    }

    app_search_bind_values($statement, $types, $values);
    if (!$statement->execute()) {
        $error = $statement->error;
        $statement->close();
        throw new RuntimeException('Unable to execute search query: ' . $error);
    }

    $result = $statement->get_result();
    $statement->close();
    if (!$result) {
        throw new RuntimeException('Unable to read search query results.');
    }

    return $result;
}

function app_search_paginate(
    mysqli $connection,
    string $baseSql,
    string $orderBy,
    string $types,
    array $values,
    int $requestedPage,
    int $pageSize = APP_SEARCH_PAGE_SIZE
): array {
    $pageSize = max(1, $pageSize);
    $countResult = app_search_query(
        $connection,
        'SELECT COUNT(*) AS result_count FROM (' . $baseSql . ') AS app_search_results',
        $types,
        $values
    );
    $countRow = $countResult->fetch_assoc();
    $total = (int) ($countRow['result_count'] ?? 0);
    $totalPages = max(1, (int) ceil($total / $pageSize));
    $page = min(max(1, $requestedPage), $totalPages);
    $offset = ($page - 1) * $pageSize;

    $result = app_search_query(
        $connection,
        $baseSql . ' ' . $orderBy . ' LIMIT ? OFFSET ?',
        $types . 'ii',
        array_merge($values, [$pageSize, $offset])
    );

    return [
        'result' => $result,
        'total' => $total,
        'page' => $page,
        'page_size' => $pageSize,
        'total_pages' => $totalPages,
    ];
}

function app_search_result_message(int $total, bool $hasFilters): string
{
    if ($total === 0) {
        return $hasFilters ? 'Tidak ada hasil yang cocok.' : 'Belum ada data.';
    }

    return number_format($total, 0, ',', '.') . ' hasil ditemukan.';
}

function app_search_pagination_html(int $page, int $totalPages): string
{
    if ($totalPages <= 1) {
        return '';
    }

    $start = max(1, $page - 2);
    $end = min($totalPages, $start + 4);
    $start = max(1, $end - 4);
    $parameters = $_GET;
    unset($parameters['page']);

    $link = static function (int $targetPage, string $label, bool $active = false) use ($parameters): string {
        $query = http_build_query(array_merge($parameters, ['page' => $targetPage]));
        $class = $active ? 'pag-link active' : 'pag-link';
        $current = $active ? ' aria-current="page"' : '';

        return '<a class="' . $class . '" href="?' . htmlspecialchars($query, ENT_QUOTES, 'UTF-8')
            . '" data-search-page="' . $targetPage . '"' . $current . '>'
            . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</a>';
    };

    $html = '<nav class="ajax-pagination" aria-label="Pagination hasil pencarian">';
    if ($page > 1) {
        $html .= $link($page - 1, 'Sebelumnya');
    }
    for ($number = $start; $number <= $end; $number++) {
        $html .= $link($number, (string) $number, $number === $page);
    }
    if ($page < $totalPages) {
        $html .= $link($page + 1, 'Berikutnya');
    }

    return $html . '</nav>';
}

/**
 * Parameter penyaring yang sedang berlaku pada permintaan ini.
 *
 * Tombol aksi (edit, hapus, simpan) dulu memulangkan halaman ke alamat polos,
 * sehingga penyaring yang dipasang pengguna hilang dan baris yang baru diubah
 * seolah lenyap. Nilainya diambil dari kolom tersembunyi "kembali" kalau
 * aksinya lewat POST, atau dari alamat halaman kalau lewat tautan GET. Hanya
 * nama parameter yang dikenali yang diteruskan supaya alamatnya tidak bisa
 * disisipi dari luar.
 */
function app_filter_params(): array
{
    $izin = ['cari', 'bulan', 'minggu', 'tgl_dari', 'tgl_sampai', 'kategori', 'page'];
    if (isset($_POST['kembali']) && is_string($_POST['kembali']) && $_POST['kembali'] !== '') {
        $sumber = [];
        parse_str($_POST['kembali'], $sumber);
    } else {
        $sumber = $_GET;
    }

    $hasil = [];
    foreach ($izin as $kunci) {
        if (isset($sumber[$kunci]) && is_string($sumber[$kunci]) && $sumber[$kunci] !== '') {
            $hasil[$kunci] = $sumber[$kunci];
        }
    }

    return $hasil;
}

/** Alamat halaman yang sudah membawa kembali penyaringnya. */
function app_filter_url(string $halaman, array $tambahan = []): string
{
    $query = array_merge(app_filter_params(), $tambahan);

    return $query === [] ? $halaman : $halaman . '?' . http_build_query($query);
}
