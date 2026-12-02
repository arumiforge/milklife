<?php
/**
 * Tab menu Daftar ulang (F12-01), tata letak `admin_tw`: halaman pindai dan
 * rekap kehadiran. Labelnya sama dengan butir menu supaya sejalan dengan
 * jejak navigasi.
 *
 * ikon-sprite: scan-qr-code user-check
 *
 * @var string $aktif alamat tab yang sedang dibuka
 */
$tab = [
    'admin/daftar-ulang'       => ['Daftar ulang', 'scan-qr-code'],
    'admin/daftar-ulang/rekap' => ['Rekap kehadiran', 'user-check'],
];
?>
<nav class="min-w-0" aria-label="Halaman daftar ulang" data-tab-daftar-ulang>
    <ul class="flex gap-1 overflow-x-auto pb-1">
        <?php foreach ($tab as $alamat => [$label, $ikon]) : ?>
            <?php $aktifTab = $alamat === $aktif; ?>
            <li class="shrink-0">
                <a class="inline-flex min-h-11 items-center gap-2 whitespace-nowrap rounded-lg px-3 text-sm font-semibold <?= $aktifTab ? 'bg-primary-700 text-white' : 'text-gray-700 hover:bg-gray-100 hover:text-primary-700' ?>" href="<?= site_url($alamat) ?>"<?= $aktifTab ? ' aria-current="page"' : '' ?>>
                    <?= ikon($ikon, 'size-4') ?>
                    <?= esc($label) ?>
                </a>
            </li>
        <?php endforeach ?>
    </ul>
</nav>
