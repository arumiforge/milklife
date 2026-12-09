<?php
/**
 * Bingkai lembar resmi di web (F15-16): kertas putih berhuruf Courier New
 * (`.lembar-resmi`, blok F15-16 `masukan.css`) di dalam `.tabel-publik`
 * yang bisa digeser ke samping. Lembar tidak pernah menyembunyikan kolom:
 * di layar sempit lebarnya tetap seperti kertas dan petunjuk geser tampil di
 * atasnya. Di layar lebar lembar paling lebar `max-w-5xl` di tengah, kira-kira
 * selebar kertas, supaya kolomnya tidak terlalu berjauhan. Bayangan tepi
 * kiri/kanan dari `aset/js/tabel-publik.js`.
 *
 * @var string      $isi  HTML lembar
 * @var string|null $label    nama aksesibel wilayah gulir
 * @var bool|null   $petunjuk petunjuk geser di ponsel, bawaan tampil
 * @var bool|null   $lebar    selebar wadahnya, tanpa batas `max-w-5xl`
 *                            (Hasil Lengkap bergaya buku, F17-24)
 */

$label ??= 'Lembar resmi hasil';
$batas    = ($lebar ?? false) ? '' : ' mx-auto max-w-5xl';
?>
<?php if ($petunjuk ?? true) : ?>
<p class="mx-auto mb-2 flex max-w-5xl items-center gap-2 text-sm text-gray-600 md:hidden" data-petunjuk-geser><?= ikon('move-horizontal', 'size-4 shrink-0') ?>Geser lembar ke samping untuk melihat semua kolom.</p>
<?php endif ?>
<div class="tabel-publik<?= $batas ?>" data-bingkai-resmi>
    <div class="tabel-publik-gulir" tabindex="0" role="region" aria-label="<?= esc($label, 'attr') ?>">
        <div class="lembar-resmi" data-lembar-resmi><?= $isi ?></div>
    </div>
</div>
