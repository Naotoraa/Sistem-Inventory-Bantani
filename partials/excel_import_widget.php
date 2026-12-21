<?php
require_once __DIR__ . '/../config/excel_import_schema.php';
require_once __DIR__ . '/../config/access_control.php';

if (!isset($importModuleKey) || !isset($conn) || !($conn instanceof mysqli)) {
    return;
}

$__importSchemas = app_excel_import_schemas();
if (!isset($__importSchemas[$importModuleKey])) {
    return;
}

$__importSchema = $__importSchemas[$importModuleKey];
if (!app_user_can($conn, $__importSchema['permission_module'], 'create')) {
    return;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$__templateUrl = ($link ?? '../..') . '/pages/Menu/download_template.php?module=' . urlencode($importModuleKey);
$__importActionUrl = ($link ?? '../..') . '/pages/Menu/import_excel_action.php';
$__isBarangModule = ($importModuleKey === 'barang');

// Tabel pratinjau memakai empat kolom umum; judulnya mengikuti modulnya,
// karena isi tiap modul berbeda. Dulu judulnya dipatok "Kategori" dan
// "Satuan" milik Manage Stok, sehingga di Expenses tidak nyambung sama sekali.
$__judulPratinjau = [
    'barang'         => ['ID Barang', 'Nama Barang', 'Kategori', 'Satuan'],
    'barang_masuk'   => ['ID Barang', 'Nama Barang', 'Qty', 'Tanggal'],
    'barang_keluar'  => ['ID Barang', 'Nama Barang', 'Qty', 'Tanggal'],
    'barang_migrasi' => ['ID Barang', 'Nama Barang', 'Qty', 'Tanggal'],
    'barang_eror'    => ['ID Barang', 'Nama Barang', 'Qty', 'Tanggal'],
    'operasional'    => ['SKU', 'Nama Pengeluaran', 'Qty', 'Jumlah'],
    'service'        => ['ID Service', 'Nama Barang', 'Tanggal', 'Biaya'],
    'cicilan'        => ['No Cicilan', 'Nama Barang', 'Tanggal', 'Total'],
    'utilitas'       => ['ID Utilitas', 'Pembayaran', 'Tanggal', 'Biaya'],
][$importModuleKey] ?? ['Kolom 1', 'Kolom 2', 'Kolom 3', 'Kolom 4'];
?>
<style>
#excelImportModal .modal-dialog {
    max-width: 660px !important;
    width: 100% !important;
}
#excelImportModal .modal-content {
    display: flex !important;
    flex-direction: column !important;
    background: #FFFFFF !important;
    border: 1px solid #E5E7EB !important;
    border-radius: 16px !important;
    overflow: hidden !important;
    box-shadow: 0 20px 44px rgba(15, 23, 42, 0.14) !important;
    color: #1F2937 !important;
    font-size: 13.5px !important;
}
#excelImportModal .modal-header.bantani-modal-header {
    background: #FFFFFF !important;
    color: #1F2937 !important;
    background-image: none !important;
    padding: 18px 22px !important;
    border-bottom: 1px solid #E5E7EB !important;
}
#excelImportModal .btn-close {
    background-color: transparent !important;
    filter: none !important;
    opacity: 0.65 !important;
}
#excelImportModal #excelImportForm {
    display: block !important;
    width: 100% !important;
    margin: 0 !important;
    padding: 0 !important;
}
#excelImportModal .modal-body {
    display: block !important;
    width: 100% !important;
    padding: 20px 22px !important;
}
#excelImportModal .modal-footer {
    display: flex !important;
    width: 100% !important;
    justify-content: flex-end !important;
    background: #FFFFFF !important;
    border-top: 1px solid #E5E7EB !important;
    padding: 14px 22px !important;
}
#excelImportModal .bantani-header-icon {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    background: #ECFDF5;
    color: #059669;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1.15rem;
    flex-shrink: 0;
}
#excelImportModal .bantani-modal-title {
    font-size: 18px !important;
    font-weight: 700 !important;
    color: #1F2937 !important;
    line-height: 1.25 !important;
}
#excelImportModal .bantani-modal-subtitle {
    font-size: 13px;
    color: #6B7280;
}
.bantani-template-card {
    background: #FFFFFF;
    border: 1px solid #E5E7EB;
    border-radius: 12px;
    padding: 14px 16px;
}
.bantani-btn-outline-emerald {
    background: #FFFFFF;
    color: #059669 !important;
    border: 1px solid #059669;
    border-radius: 8px;
    padding: 7px 14px;
    font-size: 13px;
    font-weight: 600;
    transition: background-color 0.15s ease, color 0.15s ease;
}
.bantani-btn-outline-emerald:hover {
    background: #ECFDF5;
    color: #047857 !important;
}
.bantani-btn-emerald {
    background: #059669;
    color: #FFFFFF !important;
    border: 1px solid #059669;
    border-radius: 8px;
    padding: 8px 16px;
    font-size: 13px;
    font-weight: 600;
    transition: background-color 0.15s ease, box-shadow 0.15s ease;
}
.bantani-btn-emerald:hover {
    background: #047857;
    box-shadow: 0 4px 12px rgba(5, 150, 105, 0.22);
}
.bantani-btn-close-outline {
    background: #FFFFFF;
    color: #1F2937 !important;
    border: 1px solid #E5E7EB;
    border-radius: 8px;
    padding: 8px 16px;
    font-size: 13px;
    font-weight: 600;
    transition: background-color 0.15s ease;
}
.bantani-btn-close-outline:hover {
    background: #F9FAFB;
}
.bantani-import-dropzone {
    min-height: 185px;
    border: 1.5px dashed #059669;
    background: #ECFDF5;
    border-radius: 12px;
    padding: 24px 18px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    cursor: pointer;
    transition: background-color 0.2s ease, border-color 0.2s ease;
}
.bantani-import-dropzone:hover,
.bantani-import-dropzone.dragover {
    background: #D1FAE5;
    border-color: #047857;
}
.bantani-drop-icon {
    width: 48px;
    height: 48px;
    margin-bottom: 10px;
    border-radius: 12px;
    background: #D1FAE5;
    color: #059669;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.35rem;
}
.bantani-stat-pill {
    background: #FFFFFF;
    border: 1px solid #E5E7EB;
    border-radius: 10px;
    padding: 8px 10px;
    text-align: center;
}
.bantani-stat-pill .stat-val {
    font-size: 1.1rem;
    font-weight: 700;
    line-height: 1.2;
}
/* Kuning bawaan Bootstrap terlalu pucat di atas kartu putih. */
#excelImportModal .bantani-stat-pill .stat-val.text-warning {
    color: #B45309 !important;
}
.bantani-stat-pill .stat-lbl {
    font-size: 11px;
    color: #6B7280;
    text-transform: uppercase;
    letter-spacing: 0.03em;
}
@media (max-width: 576px) {
    #excelImportModal .modal-dialog {
        margin: 12px;
    }
    .bantani-template-card {
        flex-direction: column;
        align-items: flex-start !important;
    }
}

/* Gaya tabel global mewarnai teks kepala tabel putih, karena di sana kepalanya
   berlatar hijau tua. Tabel pratinjau ini berlatar terang, sehingga judul
   kolomnya ikut putih dan tidak terbaca sama sekali. */
#excelPreviewTable thead th {
    background: #065F46 !important;
    color: #FFFFFF !important;
    font-weight: 600 !important;
    white-space: nowrap !important;
    border-color: #065F46 !important;
}
</style>

<button type="button" class="pdf import-excel-trigger" data-bs-toggle="modal" data-bs-target="#excelImportModal">
    <i class="fas fa-file-excel"></i> Import Excel
</button>

<div class="modal fade" id="excelImportModal" tabindex="-1" aria-labelledby="excelImportModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bantani-modal-header">
                <div class="d-flex align-items-center gap-3">
                    <span class="bantani-header-icon"><i class="fas fa-file-excel"></i></span>
                    <div>
                        <h5 class="modal-title bantani-modal-title mb-0" id="excelImportModalLabel">
                            Import Excel — <?= htmlspecialchars($__importSchema['label'], ENT_QUOTES, 'UTF-8') ?>
                        </h5>
                        <div class="bantani-modal-subtitle">Unggah data <?= htmlspecialchars(strtolower($__importSchema['label']), ENT_QUOTES, 'UTF-8') ?> secara massal</div>
                    </div>
                </div>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form id="excelImportForm" enctype="multipart/form-data">
                <div class="modal-body p-4 text-start">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="module" value="<?= htmlspecialchars($importModuleKey, ENT_QUOTES, 'UTF-8') ?>">

                    <div class="bantani-template-card d-flex justify-content-between align-items-center gap-3 mb-3">
                        <div class="d-flex align-items-center gap-3">
                            <span class="bantani-header-icon"><i class="fas fa-file-excel"></i></span>
                            <div>
                                <div class="fw-bold" style="font-size: 14px; color: #1F2937;">Template Excel</div>
                                <div style="font-size: 13px; color: #6B7280;">Dropdown dinamis dan validasi otomatis.</div>
                            </div>
                        </div>
                        <a href="<?= htmlspecialchars($__templateUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn bantani-btn-outline-emerald text-nowrap">
                            <i class="fas fa-download me-1"></i> Unduh Template
                        </a>
                    </div>

                    <div class="bantani-import-dropzone mb-3" id="excelDropzone">
                        <div class="bantani-drop-icon"><i class="fas fa-cloud-upload-alt"></i></div>
                        <div class="fw-bold" style="font-size: 14px; color: #1F2937;">Seret &amp; lepas file Excel di sini</div>
                        <div style="font-size: 13px; color: #6B7280;">atau klik untuk memilih file</div>
                        <div class="mt-1" style="font-size: 12.5px; color: #6B7280;">Format <code style="color: #059669;">.xlsx</code> atau <code style="color: #059669;">.csv</code></div>
                        <input id="excelImportFile" type="file" name="excel_file" class="d-none" accept=".xlsx,.csv" required>
                        <div id="excelFileInfo" class="mt-2 badge rounded-pill text-bg-success px-3 py-2 d-none"></div>
                    </div>

                    <?php if (!empty($__importSchema['supports_upsert']) && !$__isBarangModule): ?>
                    <div class="mb-3">
                        <label for="excelDuplicateMode" class="form-label fw-semibold small">Jika ID / SKU sudah ada</label>
                        <select id="excelDuplicateMode" name="duplicate_mode" class="form-select form-select-sm">
                            <option value="skip">Lewati baris yang sudah ada</option>
                            <option value="update">Perbarui data yang sudah ada</option>
                        </select>
                    </div>
                    <?php else: ?>
                        <input type="hidden" name="duplicate_mode" value="skip">
                    <?php endif; ?>

                    <div id="excelPreviewSection" class="d-none mb-3">
                        <div class="row g-2 mb-2">
                            <div class="col-6 col-md-3">
                                <div class="bantani-stat-pill">
                                    <div class="stat-val text-dark" id="statTotal">0</div>
                                    <div class="stat-lbl">Total Data</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="bantani-stat-pill">
                                    <div class="stat-val text-success" id="statValid">0</div>
                                    <div class="stat-lbl">Valid</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="bantani-stat-pill">
                                    <div class="stat-val text-danger" id="statInvalid">0</div>
                                    <div class="stat-lbl">Tidak Valid</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="bantani-stat-pill">
                                    <div class="stat-val text-warning" id="statDup">0</div>
                                    <div class="stat-lbl">Duplikat</div>
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive border rounded" style="max-height: 200px;">
                            <table class="table table-sm table-striped mb-0 small" id="excelPreviewTable">
                                <thead class="table-light sticky-top">
                                    <tr>
                                        <th>Baris</th>
<?php foreach ($__judulPratinjau as $__judul): ?>
                                        <th><?= htmlspecialchars($__judul, ENT_QUOTES, 'UTF-8') ?></th>
<?php endforeach; ?>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>

                    <div class="progress d-none mb-3" id="excelImportProgressWrap" style="height: 10px;">
                        <div class="progress-bar progress-bar-striped progress-bar-animated bg-success" id="excelImportProgressBar" style="width: 0%;"></div>
                    </div>

                    <div id="excelImportResult" class="d-none"></div>
                </div>
                <div class="modal-footer bg-white border-top px-4 py-3 justify-content-end gap-2" style="border-color: #E5E7EB !important;">
                    <button type="button" class="btn bantani-btn-close-outline" data-bs-dismiss="modal">Tutup</button>
                    <button type="button" class="btn btn-outline-danger btn-sm d-none" id="excelDownloadErrorBtn" style="border-radius: 8px; padding: 8px 14px; font-size: 13px;">
                        <i class="fas fa-file-csv me-1"></i> Download Laporan Error
                    </button>
                    <button type="submit" class="btn bantani-btn-emerald" id="excelImportSubmitBtn">
                        <i class="fas fa-file-import me-1"></i> Mulai Import
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function() {
    const form = document.getElementById('excelImportForm');
    if (!form) return;

    const dropzone = document.getElementById('excelDropzone');
    const fileInput = document.getElementById('excelImportFile');
    const fileInfo = document.getElementById('excelFileInfo');
    const previewSection = document.getElementById('excelPreviewSection');
    const previewBody = document.querySelector('#excelPreviewTable tbody');
    const progressWrap = document.getElementById('excelImportProgressWrap');
    const progressBar = document.getElementById('excelImportProgressBar');
    const resultBox = document.getElementById('excelImportResult');
    const submitBtn = document.getElementById('excelImportSubmitBtn');
    const errorBtn = document.getElementById('excelDownloadErrorBtn');
    const actionUrl = <?= json_encode($__importActionUrl) ?>;
    const KUNCI_HASIL = 'bantaniHasilImport';

    // Notifikasi memakai SweetAlert seperti aksi simpan dan hapus di halaman
    // lain, supaya umpan baliknya seragam. Tanpa window.Swal, pesannya tetap
    // sampai lewat alert bawaan peramban.
    function beriNotif(ikon, judul, teks, suara) {
        if (suara && window.playAppSound) {
            window.playAppSound(suara);
        }
        if (window.Swal) {
            Swal.fire({
                icon: ikon,
                title: judul,
                text: teks,
                confirmButtonColor: '#065f46',
                ...(ikon === 'success' ? { timer: 2600, showConfirmButton: false } : {}),
            });
        } else {
            window.alert(judul + '\n\n' + teks);
        }
    }

    function rangkumanHasil(s) {
        const bagian = [`${s.inserted} ditambahkan`];
        if (s.updated > 0) { bagian.push(`${s.updated} diperbarui`); }
        if (s.skipped > 0) { bagian.push(`${s.skipped} dilewati`); }
        return `Dari ${s.total} baris: ` + bagian.join(', ') + '.';
    }

    // Impor yang berhasil memuat ulang halaman supaya tabelnya ikut segar,
    // sehingga notifikasinya dititipkan dulu dan ditampilkan sesudahnya.
    // Menunggu dokumen siap, karena skrip SweetAlert dimuat setelah widget ini
    // dan tanpa itu pesannya turun ke alert bawaan peramban.
    function tampilkanTitipan() {
        try {
            const titipan = sessionStorage.getItem(KUNCI_HASIL);
            if (!titipan) {
                return;
            }
            sessionStorage.removeItem(KUNCI_HASIL);
            const h = JSON.parse(titipan);
            if (h.gagal > 0) {
                beriNotif('warning', 'Import Selesai Sebagian', rangkumanHasil(h) + ` ${h.gagal} baris bermasalah.`, 'save');
            } else {
                beriNotif('success', 'Import Berhasil', rangkumanHasil(h), 'save');
            }
        } catch (e) {}
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', tampilkanTitipan);
    } else {
        tampilkanTitipan();
    }

    // Semua modul kini punya pratinjau, Expenses termasuk.
    const isPreviewSupported = true;
    let lastErrors = [];

    function formatBytes(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / 1048576).toFixed(2) + ' MB';
    }

    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
    }

    async function runPreview(file) {
        if (!isPreviewSupported || !file) return;
        const fd = new FormData(form);
        fd.set('duplicate_mode', 'preview');
        fd.set('excel_file', file);

        try {
            const res = await fetch(actionUrl, { method: 'POST', body: fd });
            const data = await res.json();
            if (!res.ok || !data.summary) return;

            const s = data.summary;
            document.getElementById('statTotal').textContent = s.total ?? 0;
            document.getElementById('statValid').textContent = s.valid_count ?? 0;
            document.getElementById('statInvalid').textContent = s.invalid_count ?? 0;
            document.getElementById('statDup').textContent = s.duplicate_count ?? 0;

            previewBody.innerHTML = (s.preview_rows || []).map(r => {
                const badge = r.status === 'valid'
                    ? '<span class="badge text-bg-success">Valid</span>'
                    : (r.status === 'duplicate'
                        ? '<span class="badge text-bg-warning">Duplikat</span>'
                        : '<span class="badge text-bg-danger">Invalid</span>');
                return `<tr>
                    <td>${r.row}</td>
                    ${(r.kolom || []).map(v => `<td>${escapeHtml(v)}</td>`).join('')}
                    <td title="${escapeHtml(r.error)}">${badge}</td>
                </tr>`;
            }).join('');

            previewSection.classList.remove('d-none');
        } catch (e) {}
    }

    function handleFileSelected(file) {
        if (!file) return;
        fileInfo.textContent = `File: ${file.name} (${formatBytes(file.size)})`;
        fileInfo.classList.remove('d-none');
        resultBox.className = 'd-none';
        errorBtn.classList.add('d-none');
        runPreview(file);
    }

    dropzone.addEventListener('click', () => fileInput.click());
    dropzone.addEventListener('dragover', (e) => { e.preventDefault(); dropzone.classList.add('dragover'); });
    dropzone.addEventListener('dragleave', () => dropzone.classList.remove('dragover'));
    dropzone.addEventListener('drop', (e) => {
        e.preventDefault();
        dropzone.classList.remove('dragover');
        if (e.dataTransfer.files.length > 0) {
            fileInput.files = e.dataTransfer.files;
            handleFileSelected(e.dataTransfer.files[0]);
        }
    });
    fileInput.addEventListener('change', () => {
        if (fileInput.files.length > 0) handleFileSelected(fileInput.files[0]);
    });

    errorBtn.addEventListener('click', () => {
        if (!lastErrors.length) return;
        const csv = 'Baris_Error\n' + lastErrors.map(e => '"' + String(e).replace(/"/g, '""') + '"').join('\n');
        const blob = new Blob(['\uFEFF' + csv], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'laporan_error_import.csv';
        a.click();
        URL.revokeObjectURL(url);
    });

    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        resultBox.className = 'd-none';
        errorBtn.classList.add('d-none');
        lastErrors = [];

        const originalHtml = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Mengimpor...';
        progressWrap.classList.remove('d-none');
        progressBar.style.width = '45%';

        try {
            const formData = new FormData(form);
            const res = await fetch(actionUrl, { method: 'POST', body: formData });
            progressBar.style.width = '100%';
            const data = await res.json();

            if (!res.ok || !data.summary) {
                const pesan = data.message || 'Terjadi kesalahan saat mengimpor data.';
                resultBox.className = 'alert alert-danger mt-2 mb-0 small';
                resultBox.textContent = pesan;
                beriNotif('error', 'Import Gagal', pesan);
                return;
            }

            const s = data.summary;
            lastErrors = Array.isArray(s.errors) ? s.errors : [];
            const hasErrors = lastErrors.length > 0;
            resultBox.className = 'alert ' + (hasErrors ? 'alert-warning' : 'alert-success') + ' mt-2 mb-0 small';

            let html = `<strong>Hasil Import:</strong> Total: <b>${s.total}</b> | Ditambahkan: <b>${s.inserted}</b> | Diperbarui: <b>${s.updated}</b> | Dilewati: <b>${s.skipped}</b>`;
            if (hasErrors) {
                const shown = lastErrors.slice(0, 8).map(err => `<li>${escapeHtml(err)}</li>`).join('');
                html += `<ul class="mt-2 mb-0 ps-3">${shown}</ul>`;
                if (lastErrors.length > 8) {
                    html += `<div class="mt-1">...dan ${lastErrors.length - 8} catatan lainnya.</div>`;
                }
                errorBtn.classList.remove('d-none');
            }
            resultBox.innerHTML = html;

            if (s.inserted > 0 || s.updated > 0) {
                try {
                    sessionStorage.setItem(KUNCI_HASIL, JSON.stringify({
                        total: s.total,
                        inserted: s.inserted,
                        updated: s.updated,
                        skipped: s.skipped,
                        gagal: lastErrors.length,
                    }));
                } catch (e) {}
                setTimeout(() => window.location.reload(), 900);
            } else if (s.total === 0) {
                beriNotif('error', 'Import Gagal', 'Tidak ada baris data yang terbaca dari file. Pastikan isinya dimulai di baris kedua.');
            } else if (hasErrors) {
                beriNotif('error', 'Import Gagal', `Tidak ada data yang masuk. ${lastErrors.length} dari ${s.total} baris bermasalah.`);
            } else {
                beriNotif('info', 'Tidak Ada Perubahan', rangkumanHasil(s));
            }
        } catch (err) {
            resultBox.className = 'alert alert-danger mt-2 mb-0 small';
            resultBox.textContent = 'Gagal menghubungi server untuk proses import.';
            beriNotif('error', 'Import Gagal', 'Gagal menghubungi server untuk proses import.');
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalHtml;
            setTimeout(() => {
                progressWrap.classList.add('d-none');
                progressBar.style.width = '0%';
            }, 600);
        }
    });
})();
</script>
