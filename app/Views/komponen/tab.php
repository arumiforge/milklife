<?php
/**
 * Deretan tab panel admin (K247 butir 4, F14-11): pil biru terisi untuk tab
 * yang sedang dibuka, abu-abu untuk yang lain. Setiap tab berupa tautan ke
 * halaman (atau saringan) sendiri, jadi papan ketik cukup memakai Tab dan
 * Enter; tab yang dibuka ditandai `aria-current`.
 *
 *     komponen('tab', [
 *         'label' => 'Halaman hari lomba',
 *         'butir' => [
 *             ['label' => 'Cetak BIB', 'href' => site_url('admin/nomor-atlet/cetak'), 'aktif' => true, 'ikon' => 'printer'],
 *             ['label' => 'Daftar peserta', 'pendek' => 'Peserta', 'href' => site_url('admin/daftar-peserta')],
 *         ],
 *         'atribut' => ['data-tab-hari-lomba' => true],
 *     ]);
 *
 * Susunan (`susun`):
 * - `geser` (bawaan): satu baris yang digeser mendatar, di ponsel sampai tepi
 *   layar (untuk deretan di luar kartu, di dalam pembungkus `p-4`);
 * - `geser_lipat`: digeser di ponsel, dilipat ke baris berikutnya mulai `sm`
 *   (deretan panjang seperti Pengaturan);
 * - `lipat`: selalu dilipat (deretan pendek di dalam kartu).
 *
 * @var string      $label        nama deretan untuk pembaca layar (`aria-label` pada `<nav>`)
 * @var list<array{label: string, href: string, aktif?: bool, ikon?: string|null, pendek?: string|null, isi?: string|null, atribut?: array<string, scalar|null>}> $butir
 *                                `pendek`: label ponsel; `isi`: HTML tambahan setelah label (sudah di-escape pemanggil)
 * @var string|null $susun        geser | geser_lipat | lipat
 * @var bool|null   $ringkas      tab lebih pendek bila memakai tetikus di layar lebar
 * @var string|null $kini         nilai `aria-current` tab aktif, bawaan `page`
 * @var string|null $kelas        kelas tambahan `<nav>`
 * @var string|null $kelas_tautan kelas tambahan setiap tautan
 * @var array<string, scalar|null>|null $atribut        atribut tambahan `<nav>`
 * @var array<string, scalar|null>|null $atribut_daftar atribut tambahan `<ul>` (misalnya `id`)
 */

$susun ??= 'geser';
$kelasDaftar = match ($susun) {
    'lipat'       => 'relative flex flex-wrap gap-1',
    'geser_lipat' => 'relative -mx-4 flex gap-1 overflow-x-auto px-4 pb-1 sm:mx-0 sm:flex-wrap sm:overflow-visible sm:px-0',
    default       => 'relative -mx-4 flex gap-1 overflow-x-auto px-4 pb-1 sm:mx-0 sm:px-0',
};
$kelasTautan = 'inline-flex min-h-11 items-center gap-2 whitespace-nowrap rounded-lg px-3 text-sm font-semibold focus:outline-none focus-visible:ring-4 focus-visible:ring-primary-300'
    . (($ringkas ?? false) ? ' lg:pointer-fine:min-h-9 lg:pointer-fine:gap-1.5 lg:pointer-fine:px-2.5' : '')
    . (empty($kelas_tautan) ? '' : ' ' . $kelas_tautan);
?>
<nav class="<?= esc(trim('min-w-0 ' . ($kelas ?? ''))) ?>" aria-label="<?= esc($label, 'attr') ?>"<?= atribut_html($atribut ?? []) ?>>
    <ul class="<?= $kelasDaftar ?>"<?= atribut_html($atribut_daftar ?? []) ?>>
        <?php foreach ($butir as $tab) : ?>
            <?php $aktif = (bool) ($tab['aktif'] ?? false); ?>
            <li class="shrink-0">
                <a class="<?= esc($kelasTautan) ?> <?= $aktif ? 'bg-primary-700 text-white' : 'text-gray-700 hover:bg-gray-100 hover:text-primary-700' ?>" href="<?= esc($tab['href'], 'attr') ?>"<?= atribut_html(($tab['atribut'] ?? []) + ['aria-current' => $aktif ? ($kini ?? 'page') : null]) ?>>
                    <?php if (! empty($tab['ikon'])) : ?>
                        <?= ikon($tab['ikon'], 'size-4 shrink-0') ?>
                    <?php endif ?>
                    <?php if (empty($tab['pendek'])) : ?>
                        <?= esc($tab['label']) ?>
                    <?php else : ?>
                        <span class="max-sm:sr-only"><?= esc($tab['label']) ?></span><span class="sm:hidden" aria-hidden="true"><?= esc($tab['pendek']) ?></span>
                    <?php endif ?>
                    <?= $tab['isi'] ?? '' ?>
                </a>
            </li>
        <?php endforeach ?>
    </ul>
</nav>
