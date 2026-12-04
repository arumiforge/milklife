<?php
/**
 * Tab halaman Cadangan dan pengganti (F14-17, K256): tiap tab alamat sendiri.
 *
 * ikon-sprite: ticket users-round arrow-left-right
 *
 * @var string $aktif bib | regu | ganti-atlet
 */
$tab = [
    'bib'         => ['admin/cadangan-pengganti', 'BIB cadangan', 'ticket'],
    'regu'        => ['admin/cadangan-pengganti/regu', 'Cadangan regu', 'users-round'],
    'ganti-atlet' => ['admin/cadangan-pengganti/ganti-atlet', 'Ganti atlet', 'arrow-left-right'],
];
?>
<nav class="min-w-0" aria-label="Halaman cadangan dan pengganti" data-tab-cadangan>
    <ul class="-mx-4 flex gap-1 overflow-x-auto px-4 pb-1 sm:mx-0 sm:px-0">
        <?php foreach ($tab as $kunci => [$alamat, $label, $ikon]) : ?>
            <?php $kini = $kunci === $aktif; ?>
            <li class="shrink-0">
                <a class="inline-flex min-h-11 items-center gap-2 whitespace-nowrap rounded-lg px-3 text-sm font-semibold <?= $kini ? 'bg-primary-700 text-white' : 'text-gray-700 hover:bg-gray-100 hover:text-primary-700' ?>" href="<?= site_url($alamat) ?>"<?= $kini ? ' aria-current="page"' : '' ?> data-tab="<?= $kunci ?>">
                    <?= ikon($ikon, 'size-4') ?>
                    <?= esc($label) ?>
                </a>
            </li>
        <?php endforeach ?>
    </ul>
</nav>
