<?php
/**
 * Kepala halaman bersama.
 *
 * Halaman pemanggil menyiapkan $pageHeader sebelum menyertakan berkas ini:
 *   'trail' => daftar jejak navigasi, butir terakhir adalah halaman saat ini
 *   'title' => judul halaman
 *   'lede'  => kalimat pengantar; kata pertamanya ditebalkan dan diberi warna
 *              emas lewat 'strong'
 */

$phTrail = isset($pageHeader['trail']) && is_array($pageHeader['trail'])
    ? $pageHeader['trail']
    : [];
$phTitle = (string) ($pageHeader['title'] ?? '');
$phStrong = (string) ($pageHeader['strong'] ?? '');
$phLede = (string) ($pageHeader['lede'] ?? '');
?>
<header class="page-header">
    <?php if ($phTrail !== []): ?>
        <nav class="page-breadcrumb" aria-label="Jejak navigasi">
            <?php $phLast = count($phTrail) - 1; ?>
            <?php foreach ($phTrail as $phIndex => $phCrumb): ?>
                <?php if ($phIndex > 0): ?>
                    <i class="fas fa-chevron-right" aria-hidden="true"></i>
                <?php endif; ?>
                <span<?= $phIndex === $phLast ? ' aria-current="page"' : '' ?>><?= htmlspecialchars($phCrumb, ENT_QUOTES, 'UTF-8') ?></span>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
    <h1 class="page-title"><?= htmlspecialchars($phTitle, ENT_QUOTES, 'UTF-8') ?></h1>
    <?php if ($phLede !== ''): ?>
        <p class="page-lede"><?php if ($phStrong !== ''): ?><strong><?= htmlspecialchars($phStrong, ENT_QUOTES, 'UTF-8') ?></strong> <?php endif; ?><?= htmlspecialchars($phLede, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>
</header>
<?php
// Supaya konfigurasi satu halaman tidak bocor ke sisipan berikutnya.
unset($pageHeader, $phTrail, $phTitle, $phStrong, $phLede, $phLast, $phIndex, $phCrumb);
?>
