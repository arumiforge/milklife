<?php
/**
 * Tab halaman hari lomba (F8-03), tata letak `admin_tw`: Cetak BIB (Daftar
 * ulang punya menu dan tab sendiri sejak F12-01), Daftar peserta, Jadwal pertandingan (F9-07), Heat dan lintasan (F9-08),
 * Lembar juri (F9-09), dan Isian wasit (F13-02). Di ponsel deretannya bisa digeser mendatar dan
 * label panjang dipendekkan supaya muat.
 *
 * @var string $aktif alamat tab yang sedang dibuka
 */
$tab = [
    'admin/nomor-atlet/cetak'   => ['Cetak BIB', 'printer', null],
    'admin/daftar-peserta'      => ['Daftar peserta', 'list-checks', 'Peserta'],
    'admin/jadwal-pertandingan' => ['Jadwal pertandingan', 'calendar-clock', 'Jadwal'],
    'admin/seri'                => ['Heat dan lintasan', 'list-ordered', 'Heat'],
    'admin/juri'                => ['Lembar juri', 'clipboard-pen', 'Juri'],
    'admin/wasit'               => ['Isian wasit', 'notebook-pen', 'Wasit'],
];
// Ikon sama dengan butir menu samping (`MenuAdmin`, F13-12).
// ikon-sprite: printer list-checks calendar-clock list-ordered clipboard-pen notebook-pen
?>
<nav class="min-w-0" aria-label="Halaman hari lomba" data-tab-hari-lomba>
    <ul class="relative -mx-4 flex gap-1 overflow-x-auto px-4 pb-1 sm:mx-0 sm:px-0">
        <?php foreach ($tab as $alamat => [$label, $ikon, $pendek]) : ?>
            <?php $aktifTab = $alamat === $aktif; ?>
            <li class="shrink-0">
                <a class="inline-flex min-h-11 items-center gap-2 whitespace-nowrap rounded-lg px-3 text-sm font-semibold <?= $aktifTab ? 'bg-primary-700 text-white' : 'text-gray-700 hover:bg-gray-100 hover:text-primary-700' ?>" href="<?= site_url($alamat) ?>"<?= $aktifTab ? ' aria-current="page"' : '' ?>>
                    <?= ikon($ikon, 'size-4') ?>
                    <?php if ($pendek === null) : ?>
                        <?= esc($label) ?>
                    <?php else : ?>
                        <span class="max-sm:sr-only"><?= esc($label) ?></span><span class="sm:hidden" aria-hidden="true"><?= esc($pendek) ?></span>
                    <?php endif ?>
                </a>
            </li>
        <?php endforeach ?>
    </ul>
</nav>
