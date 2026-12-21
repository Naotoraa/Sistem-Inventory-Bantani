<?php
/**
 * Toolbar filter bersama bergaya Emerald Gold.
 *
 * Dipakai oleh Manage Stok, Item, dan Expenses lewat $filterConfig:
 *
 *   'action'             => 'barang_masuk.php'   wajib
 *   'search_name'        => 'cari'
 *   'search_value'       => ''
 *   'search_placeholder' => 'Cari barang...'
 *   'period'             => true                 pilih bulan di dalam popover
 *   'period_name'        => 'bulan'
 *   'period_value'       => ''
 *   'date_range'         => true                 Dari / Sampai di popover
 *   'tgl_dari'           => ''
 *   'tgl_sampai'         => ''
 *   'categories'         => []                   daftar atau peta nilai => label
 *   'category_name'      => 'kategori'
 *   'category_value'     => ''
 *   'category_label'     => 'Semua Kategori'
 *   'advanced_filters'   => [                    select tambahan di popover
 *        ['name'=>'status','label'=>'Status','value'=>'','icon'=>'fa-circle-check',
 *         'options'=>['' => 'Semua Status', 'low' => 'Stok Rendah']],
 *   ]
 *   'live_search'        => true                 pasang atribut data-live-search
 *   'hidden'             => ['key' => 'value']   parameter yang ikut terbawa
 *   'popover_label'      => 'Pilih Periode Data' nama tombol popover
 */

$fc = $filterConfig ?? [];
$ftbAction = (string) ($fc['action'] ?? '');
$ftbSearchName = (string) ($fc['search_name'] ?? 'cari');
$ftbSearchVal = (string) ($fc['search_value'] ?? '');
$ftbSearchPh = (string) ($fc['search_placeholder'] ?? 'Cari barang...');
$ftbUsePeriod = !empty($fc['period']);
$ftbPeriodName = (string) ($fc['period_name'] ?? 'bulan');
$ftbPeriodVal = (string) ($fc['period_value'] ?? '');
$ftbUseRange = !empty($fc['date_range']);
$ftbDari = (string) ($fc['tgl_dari'] ?? '');
$ftbSampai = (string) ($fc['tgl_sampai'] ?? '');
$ftbCats = $fc['categories'] ?? [];
$ftbCatName = (string) ($fc['category_name'] ?? 'kategori');
$ftbCatVal = (string) ($fc['category_value'] ?? '');
$ftbCatLabel = (string) ($fc['category_label'] ?? 'Semua Kategori');
$ftbAdv = $fc['advanced_filters'] ?? [];
$ftbLive = $fc['live_search'] ?? true;
$ftbLiveResults = (string) ($fc['live_results'] ?? '#tabel-data');
$ftbLivePaging = (string) ($fc['live_pagination'] ?? '#pagination-barang');
$ftbLiveStatus = (string) ($fc['live_status'] ?? '#search-status');
$ftbLiveModals = (string) ($fc['live_modals'] ?? '');
$ftbHidden = $fc['hidden'] ?? [];
// Nama tombol popover. Bawaannya menyebut periode karena di hampir semua
// halaman isinya memang pilihan bulan dan rentang tanggal; halaman yang
// tidak memakai periode bisa menamainya sendiri lewat 'popover_label'.
$ftbPopLabel = (string) ($fc['popover_label'] ?? 'Pilih Periode Data');

/** Pembungkus htmlspecialchars supaya penulisannya pendek. */
$ftbEsc = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

// Menyusun cip untuk tiap filter yang sedang aktif.
$ftbChips = [];
if ($ftbSearchVal !== '') {
    $ftbChips[] = ['param' => $ftbSearchName, 'label' => 'Cari: ' . $ftbSearchVal];
}
$ftbRangeOn = $ftbUseRange && ($ftbDari !== '' || $ftbSampai !== '');
// Bulan yang dipilih sudah terbaca pada kontrolnya sendiri, jadi tidak perlu
// cip terpisah. $ftbRangeOn tetap dipakai untuk meredupkan kontrol bulan.
if ($ftbRangeOn) {
    $ftbChips[] = [
        'param' => 'date_range',
        'label' => 'Tanggal: ' . ($ftbDari !== '' ? $ftbDari : '...') . ' s/d ' . ($ftbSampai !== '' ? $ftbSampai : '...'),
    ];
}
if ($ftbCatVal !== '') {
    $ftbChips[] = ['param' => $ftbCatName, 'label' => $ftbCatVal];
}
foreach ($ftbAdv as $af) {
    $v = (string) ($af['value'] ?? '');
    if ($v !== '') {
        $ftbChips[] = [
            'param' => (string) $af['name'],
            'label' => ($af['label'] ?? $af['name']) . ': ' . ($af['options'][$v] ?? $v),
        ];
    }
}

// Menghitung isi popover yang terisi, untuk lencana dan teks di kakinya.
$ftbAdvCount = 0;
if ($ftbRangeOn) {
    $ftbAdvCount++;
}
foreach ($ftbAdv as $af) {
    if ((string) ($af['value'] ?? '') !== '') {
        $ftbAdvCount++;
    }
}
$ftbHasPopover = $ftbUsePeriod || $ftbUseRange || !empty($ftbAdv);
// Ikonnya mengikuti isi: kalender bila ada pilihan periode, penggeser bila
// popovernya hanya memuat penyaring lain.
$ftbPopIcon = ($ftbUsePeriod || $ftbUseRange) ? 'fa-calendar-alt' : 'fa-sliders-h';
$ftbId = 'ftb' . substr(md5($ftbAction . count($ftbAdv)), 0, 6);
?>
<div class="bantani-toolbar-wrap">
    <form method="get" action="<?= $ftbEsc($ftbAction) ?>" class="bantani-toolbar" id="<?= $ftbId ?>Form"
        autocomplete="off"
        <?php if ($ftbLive): ?>data-live-search data-search-results="<?= $ftbEsc($ftbLiveResults) ?>"
        data-search-pagination="<?= $ftbEsc($ftbLivePaging) ?>" data-search-status-selector="<?= $ftbEsc($ftbLiveStatus) ?>"
        <?= $ftbLiveModals !== '' ? 'data-search-modals="' . $ftbEsc($ftbLiveModals) . '"' : '' ?><?php endif; ?>>

        <?php foreach ($ftbHidden as $hk => $hv): ?>
            <input type="hidden" name="<?= $ftbEsc($hk) ?>" value="<?= $ftbEsc($hv) ?>">
        <?php endforeach; ?>

        <div class="bantani-tb-search">
            <span class="bantani-tb-icon-pill"><i class="fas fa-search"></i></span>
            <input type="text" name="<?= $ftbEsc($ftbSearchName) ?>" value="<?= $ftbEsc($ftbSearchVal) ?>"
                placeholder="<?= $ftbEsc($ftbSearchPh) ?>" aria-label="<?= $ftbEsc($ftbSearchPh) ?>"
                autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false">
            <img src="../../assets/img/Bantani 1.png" alt="Logo Bantani">
        </div>

        <?php if (!empty($ftbCats)): ?>
            <label class="bantani-tb-control <?= $ftbCatVal !== '' ? 'is-active' : '' ?>">
                <span class="bantani-tb-icon-pill"><i class="fas fa-layer-group"></i></span>
                <select name="<?= $ftbEsc($ftbCatName) ?>" aria-label="<?= $ftbEsc($ftbCatLabel) ?>"
                    onchange="this.form.requestSubmit()">
                    <option value=""><?= $ftbEsc($ftbCatLabel) ?></option>
                    <?php foreach ($ftbCats as $oVal => $oLbl): ?>
                        <?php $val = is_int($oVal) ? $oLbl : $oVal; ?>
                        <option value="<?= $ftbEsc($val) ?>" <?= $ftbCatVal === (string) $val ? 'selected' : '' ?>>
                            <?= $ftbEsc($oLbl) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
        <?php endif; ?>

        <?php if ($ftbHasPopover): ?>
            <div class="bantani-tb-popover-wrap" data-ftb-wrap>
                <button type="button" class="bantani-tb-btn-emerald" data-ftb-trigger aria-expanded="false">
                    <i class="fas <?= $ftbEsc($ftbPopIcon) ?>"></i>
                    <span><?= $ftbEsc($ftbPopLabel) ?></span>
                    <?php if ($ftbAdvCount > 0): ?>
                        <span class="ftb-count"><?= (int) $ftbAdvCount ?></span>
                    <?php endif; ?>
                </button>

                <div class="bantani-tb-popover" data-ftb-popover>
                    <div class="bantani-tb-pop-head">
                        <span><i class="fas <?= $ftbEsc($ftbPopIcon) ?> me-2"></i><?= $ftbEsc($ftbPopLabel) ?></span>
                        <button type="button" class="btn-close btn-sm shadow-none" data-ftb-close aria-label="Tutup"></button>
                    </div>

                    <div class="bantani-tb-pop-body">
                        <?php if ($ftbUsePeriod): ?>
                            <div class="bantani-tb-pop-field">
                                <label for="<?= $ftbId ?>Bulan">Periode Bulan</label>
                                <div class="bantani-tb-pop-input <?= ($ftbPeriodVal !== '' && !$ftbRangeOn) ? 'is-active' : '' ?>"
                                    <?= $ftbRangeOn ? 'title="Nonaktif karena rentang tanggal sedang dipakai" style="opacity:.55"' : '' ?>>
                                    <span class="bantani-tb-icon-pill"><i class="fas fa-calendar-alt"></i></span>
                                    <input type="month" id="<?= $ftbId ?>Bulan" name="<?= $ftbEsc($ftbPeriodName) ?>"
                                        value="<?= $ftbEsc($ftbPeriodVal) ?>" aria-label="Periode Bulan">
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if ($ftbUseRange): ?>
                            <div class="bantani-tb-pop-field is-wide">
                                <label for="<?= $ftbId ?>Dari">Rentang Tanggal</label>
                                <div class="bantani-tb-range">
                                    <div class="bantani-tb-pop-input <?= $ftbDari !== '' ? 'is-active' : '' ?>">
                                        <span class="bantani-tb-icon-pill"><i class="fas fa-calendar-day"></i></span>
                                        <input type="date" id="<?= $ftbId ?>Dari" name="tgl_dari"
                                            value="<?= $ftbEsc($ftbDari) ?>" aria-label="Dari tanggal">
                                    </div>
                                    <span class="bantani-tb-range-sep">s/d</span>
                                    <div class="bantani-tb-pop-input <?= $ftbSampai !== '' ? 'is-active' : '' ?>">
                                        <span class="bantani-tb-icon-pill"><i class="fas fa-calendar-check"></i></span>
                                        <input type="date" name="tgl_sampai"
                                            value="<?= $ftbEsc($ftbSampai) ?>" aria-label="Sampai tanggal">
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php foreach ($ftbAdv as $af): ?>
                            <?php $afVal = (string) ($af['value'] ?? ''); ?>
                            <div class="bantani-tb-pop-field">
                                <label><?= $ftbEsc($af['label'] ?? $af['name']) ?></label>
                                <div class="bantani-tb-pop-input <?= $afVal !== '' ? 'is-active' : '' ?>">
                                    <span class="bantani-tb-icon-pill">
                                        <i class="fas <?= $ftbEsc($af['icon'] ?? 'fa-filter') ?>"></i>
                                    </span>
                                    <select name="<?= $ftbEsc($af['name']) ?>"
                                        aria-label="<?= $ftbEsc($af['label'] ?? $af['name']) ?>">
                                        <?php foreach ($af['options'] as $oVal => $oLbl): ?>
                                            <option value="<?= $ftbEsc($oVal) ?>" <?= $afVal === (string) $oVal ? 'selected' : '' ?>>
                                                <?= $ftbEsc($oLbl) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="bantani-tb-pop-foot">
                        <a href="<?= $ftbEsc($ftbAction) ?>" class="bantani-tb-btn-reset">
                            <i class="fas fa-redo-alt"></i> Reset
                        </a>
                        <span class="bantani-tb-pop-count"><?= (int) $ftbAdvCount ?> filter dipilih</span>
                        <button type="submit" class="bantani-tb-btn-emerald">
                            <i class="fas fa-check"></i> Terapkan Filter
                        </button>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <a href="<?= $ftbEsc($ftbAction) ?>" class="bantani-tb-btn-reset" title="Muat ulang filter"
            aria-label="Muat ulang filter">
            <i class="fas fa-redo-alt"></i>
        </a>
    </form>

    <?php if (!empty($ftbChips)): ?>
        <div class="bantani-tb-chips">
            <?php foreach ($ftbChips as $chip): ?>
                <span class="bantani-tb-chip">
                    <?= $ftbEsc($chip['label']) ?>
                    <button type="button" data-ftb-chip="<?= $ftbEsc($chip['param']) ?>" aria-label="Hapus filter">&times;</button>
                </span>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php if (!defined('BANTANI_FILTER_TOOLBAR_JS')): define('BANTANI_FILTER_TOOLBAR_JS', true); ?>
<script>
/* Perilaku popover filter. Satu pendengar di dokumen melayani semua toolbar
   di halaman, jadi tidak ada pendengar per tombol dan tidak ada pustaka baru. */
(function () {
    function closeAll(except) {
        document.querySelectorAll('[data-ftb-popover].is-open').forEach(function (p) {
            if (p !== except) {
                p.classList.remove('is-open');
                const t = p.parentElement.querySelector('[data-ftb-trigger]');
                if (t) t.setAttribute('aria-expanded', 'false');
            }
        });
    }

    document.addEventListener('click', function (e) {
        const trigger = e.target.closest('[data-ftb-trigger]');
        if (trigger) {
            const pop = trigger.parentElement.querySelector('[data-ftb-popover]');
            if (!pop) return;
            const willOpen = !pop.classList.contains('is-open');
            closeAll(pop);
            pop.classList.toggle('is-open', willOpen);
            trigger.setAttribute('aria-expanded', String(willOpen));
            return;
        }

        if (e.target.closest('[data-ftb-close]')) {
            closeAll(null);
            return;
        }

        // Menghapus satu filter lewat cip: parameternya dibuang dari URL.
        const chip = e.target.closest('[data-ftb-chip]');
        if (chip) {
            const url = new URL(window.location.href);
            const param = chip.dataset.ftbChip;
            if (param === 'date_range') {
                url.searchParams.delete('tgl_dari');
                url.searchParams.delete('tgl_sampai');
            } else {
                url.searchParams.delete(param);
            }
            url.searchParams.delete('page');
            window.location.href = url.toString();
            return;
        }

        if (!e.target.closest('[data-ftb-popover]')) {
            closeAll(null);
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeAll(null);
    });
})();
</script>
<?php endif; ?>
