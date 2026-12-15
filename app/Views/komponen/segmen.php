<?php
/**
 * Tombol segmen tingkat 3 (F18-05, K389 butir 3): pilihan kecil yang
 * menyaring isi di baris saringan (Semua / Lunas / Menunggu). Tingkat 1 tab
 * bergaris bawah (`komponen('tab')`), tingkat 2 pil (`komponen('tab', ['gaya'
 * => 'pil'])`), daftar panjang di Sub menu kolom kanan.
 *
 *     komponen('segmen', [
 *         'label' => 'Saring menurut status pembayaran',
 *         'butir' => [
 *             ['label' => 'Semua', 'href' => site_url('admin/rekap?status='), 'aktif' => true, 'angka' => 42],
 *             ['label' => 'Lunas', 'href' => site_url('admin/rekap?status=lunas'), 'angka' => 30],
 *         ],
 *     ]);
 *
 * Butir dengan `href` menjadi tautan (yang dipilih `aria-current="true"`);
 * tanpa `href` menjadi `<button type="button">` dengan `aria-pressed` untuk
 * saringan di peramban (skrip halaman membalik `aria-pressed`; gayanya ikut
 * lewat varian `aria-pressed:`). Butir bertipe `submit` (`nama`, `nilai`)
 * mengirim formulir saringan tanpa skrip.
 *
 * @var string $label nama kelompok untuk pembaca layar
 * @var list<array{label: string, href?: string|null, aktif?: bool, angka?: int|string|null, nama?: string|null, nilai?: string|null, atribut?: array<string, scalar|null>}> $butir
 * @var string|null $kelas   kelas tambahan pembungkus
 * @var array<string, scalar|null>|null $atribut atribut tambahan pembungkus
 */

$kelasButir = 'inline-flex min-h-10 items-center gap-1 whitespace-nowrap rounded-md px-2.5 text-sm font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-600 sm:px-3 lg:min-h-8'
    . ' text-gray-600 hover:text-gray-900'
    . ' aria-pressed:bg-white aria-pressed:text-gray-900 aria-pressed:shadow-xs aria-pressed:ring-1 aria-pressed:ring-gray-200'
    . ' aria-[current=true]:bg-white aria-[current=true]:text-gray-900 aria-[current=true]:shadow-xs aria-[current=true]:ring-1 aria-[current=true]:ring-gray-200';
?>
<div class="<?= esc(trim('inline-flex max-w-full shrink-0 flex-wrap rounded-lg border border-gray-200 bg-gray-100 p-0.5 ' . ($kelas ?? ''))) ?>" role="group" aria-label="<?= esc($label, 'attr') ?>" data-segmen<?= atribut_html($atribut ?? []) ?>>
    <?php foreach ($butir as $b) : ?>
        <?php
        $aktif = (bool) ($b['aktif'] ?? false);
        $isi   = esc($b['label']) . (isset($b['angka']) && $b['angka'] !== '' ? '<span class="text-xs font-medium tabular-nums text-gray-500">' . esc((string) $b['angka']) . '</span>' : '');
        ?>
        <?php if (! empty($b['href'])) : ?>
            <a href="<?= esc($b['href'], 'attr') ?>" class="<?= $kelasButir ?>"<?= atribut_html(($b['atribut'] ?? []) + ['aria-current' => $aktif ? 'true' : null]) ?>><?= $isi ?></a>
        <?php elseif (isset($b['nama'])) : ?>
            <button type="submit" name="<?= esc($b['nama'], 'attr') ?>" value="<?= esc($b['nilai'] ?? '', 'attr') ?>" class="<?= $kelasButir ?>" aria-pressed="<?= $aktif ? 'true' : 'false' ?>"<?= atribut_html($b['atribut'] ?? []) ?>><?= $isi ?></button>
        <?php else : ?>
            <button type="button" class="<?= $kelasButir ?>" aria-pressed="<?= $aktif ? 'true' : 'false' ?>"<?= atribut_html($b['atribut'] ?? []) ?>><?= $isi ?></button>
        <?php endif ?>
    <?php endforeach ?>
</div>
