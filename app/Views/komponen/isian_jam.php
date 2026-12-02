<?php
/**
 * Isian jam 24 jam (K217), pengganti `<input type="time">` yang di sebagian
 * peramban tampil dengan AM/PM menurut bahasa perangkat.
 *
 *     komponen('isian_jam', ['label' => 'Jam mulai', 'nama' => 'jam_mulai', 'nilai' => '07:30:00', 'galat' => $galat['jam_mulai'] ?? null]);
 *
 * Kotak teks biasa (`inputmode="numeric"`, pola 24 jam) yang menerima
 * `07.00`, `07:00`, atau `0700`. Nilai yang terbaca selalu tampil `07.00`;
 * isian yang tidak terbaca (dikembalikan setelah galat) tampil apa adanya.
 * `public/aset/js/isian-jam.js` merapikan isian menjadi `07.00` saat kotak
 * ditinggalkan; muat di bagian `skrip` halaman. Server tetap memeriksa
 * dengan `urai_jam()` dan pesan `pesan_jam_salah()`.
 *
 * @var string|null                $label      `null` = tanpa label (beri `aria-label` lewat `atribut`)
 * @var string|null                $nama       atribut `name`; `null` = tidak ikut terkirim (isian bantu skrip)
 * @var string|null                $id         bawaan sama dengan `nama`
 * @var string|null                $nilai      jam tersimpan (`07:30:00`, `07:30`) atau isian yang tadi diketik
 * @var false|string|null          $bantuan    `null` = "Contoh: 07.00."; `false` = tanpa teks bantuan (contoh jadi placeholder)
 * @var string|null                $galat      pesan galat; isian ditandai merah
 * @var bool|null                  $wajib
 * @var bool|null                  $pesanGalat `false` = hanya tanda merah; pesan `<id>-galat` ditulis pemanggil
 * @var string|null                $kelasLabel ganti kelas label bawaan
 * @var array<string, scalar|null> $atribut    atribut tambahan (`data-*`, `aria-label`, …)
 */

$id ??= (string) $nama;
$adaGalat = ! empty($galat);
$bantuan  = $bantuan ?? 'Contoh: 07.00.';
$tampil   = jam_id($nilai ?? '');
$tampil   = $tampil !== '' ? $tampil : trim((string) ($nilai ?? ''));
$kelas    = 'block min-h-11 w-full rounded-lg border p-2.5 text-base tabular-nums focus:ring-4 sm:text-sm '
    . ($adaGalat
        ? 'border-red-500 bg-red-50 text-red-900 placeholder-red-400 focus:border-red-500 focus:ring-red-100'
        : 'border-gray-300 bg-white text-gray-900 focus:border-primary-600 focus:ring-primary-100');
$terkait = trim(($bantuan === false ? '' : $id . '-bantuan') . ' ' . ($adaGalat ? $id . '-galat' : ''));
$atribut = [
    'type'             => 'text',
    'id'               => $id,
    'name'             => $nama ?? null,
    'value'            => $tampil,
    'class'            => $kelas,
    'inputmode'        => 'numeric',
    'autocomplete'     => 'off',
    'maxlength'        => '8',
    'pattern'          => '(?:[01]?[0-9]|2[0-3])[.:][0-5][0-9]|(?:[01][0-9]|2[0-3])[0-5][0-9]',
    'placeholder'      => $bantuan === false ? '07.00' : null,
    'data-isian-jam'   => '',
] + ($atribut ?? []) + [
    'required'         => $wajib ?? false,
    'aria-invalid'     => $adaGalat ? 'true' : null,
    'aria-describedby' => $terkait === '' ? null : $terkait,
];
?>
<div>
    <?php if (($label ?? null) !== null) : ?>
        <label for="<?= esc($id, 'attr') ?>" class="<?= esc($kelasLabel ?? 'mb-1.5 block text-sm font-semibold text-gray-900', 'attr') ?>"><?= esc($label) ?><?php if ($wajib ?? false) : ?> <span class="text-red-700" aria-hidden="true">*</span><?php endif ?></label>
    <?php endif ?>
    <input<?= atribut_html($atribut) ?>>
    <?php if ($bantuan !== false) : ?>
        <p id="<?= esc($id, 'attr') ?>-bantuan" class="mt-1.5 text-sm text-gray-600"><?= esc($bantuan) ?></p>
    <?php endif ?>
    <?php if ($adaGalat && ($pesanGalat ?? true)) : ?>
        <p id="<?= esc($id, 'attr') ?>-galat" class="mt-1.5 text-sm font-medium text-red-700"><?= esc($galat) ?></p>
    <?php endif ?>
</div>
