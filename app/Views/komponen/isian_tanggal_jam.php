<?php
/**
 * Pasangan isian tanggal dan isian jam 24 jam (K217), pengganti
 * `<input type="datetime-local">`. Tanggal memakai `<input type="date">`
 * yang ditampilkan `pilih-tanggal.js` sebagai pilihan Tanggal, Bulan, Tahun
 * (K89); jam memakai `komponen('isian_jam')`. Muat `js/pilih-tanggal.js`
 * dan `js/isian-jam.js` di bagian `skrip` halaman.
 *
 *     komponen('isian_tanggal_jam', [
 *         'label'   => 'Waktu tutup',
 *         'nama'    => 'akhir',                  // kotak `akhir_tanggal` dan `akhir_jam`
 *         'nilai'   => '2026-11-30 23:59:00',    // atau 'tanggal' => …, 'jam' => … (isian yang tadi diketik)
 *         'galat'   => ['tanggal' => $galat['akhir_tanggal'] ?? null, 'jam' => $galat['akhir_jam'] ?? null],
 *         'bantuan' => 'Contoh: 30 November 2026, jam 23.59.',
 *     ]);
 *
 * Server menggabungkan keduanya dengan `urai_tanggal_jam()`; nilai tersimpan
 * dipisah dengan `pisah_tanggal_jam()`.
 *
 * @var string                     $label           judul kelompok (legend)
 * @var string                     $nama            awalan nama dan id: `<nama>_tanggal`, `<nama>_jam`
 * @var string|null                $nilai           waktu tersimpan `Y-m-d H:i[:s]`; dipakai bila `tanggal`/`jam` tidak diberi
 * @var string|null                $tanggal         isian tanggal `Y-m-d`
 * @var string|null                $jam             isian jam
 * @var array<string, string|null> $galat           ['tanggal' => …, 'jam' => …]
 * @var string|null                $bantuan         teks di bawah kedua isian
 * @var bool|null                  $wajib
 * @var array<string, scalar|null> $atributTanggal  atribut tambahan isian tanggal; bawaan `min`/`max` setahun
 *                                                  ke belakang sampai dua tahun ke depan (rentang tahun `pilih-tanggal.js`)
 */

$pisah    = pisah_tanggal_jam($nilai ?? null);
$tanggal ??= $pisah['tanggal'];
$jam     ??= $pisah['jam'];
$galat   = (array) ($galat ?? []);
$idT     = $nama . '_tanggal';
$idJ     = $nama . '_jam';
$salahT  = ! empty($galat['tanggal']);
$kelasT  = 'block min-h-11 w-full rounded-lg border p-2.5 text-base focus:ring-4 sm:text-sm '
    . ($salahT
        ? 'border-red-500 bg-red-50 text-red-900 focus:border-red-500 focus:ring-red-100'
        : 'border-gray-300 bg-white text-gray-900 focus:border-primary-600 focus:ring-primary-100');
$idBantuan = empty($bantuan) ? '' : $nama . '-bantuan';
$label2    = 'mb-1 block text-sm text-gray-700';
$atributT  = [
    'type'  => 'date',
    'id'    => $idT,
    'name'  => $idT,
    'value' => $tanggal,
    'class' => $kelasT,
] + ($atributTanggal ?? [
    'min' => ((int) date('Y') - 1) . '-01-01',
    'max' => ((int) date('Y') + 2) . '-12-31',
]) + [
    'required'         => $wajib ?? false,
    'aria-invalid'     => $salahT ? 'true' : null,
    'aria-describedby' => trim($idBantuan . ($salahT ? ' ' . $idT . '-galat' : '')) ?: null,
];
?>
<fieldset<?= $idBantuan === '' ? '' : ' aria-describedby="' . esc($idBantuan, 'attr') . '"' ?> data-isian-tanggal-jam="<?= esc($nama, 'attr') ?>">
    <legend class="mb-1.5 text-sm font-semibold text-gray-900"><?= esc($label) ?><?php if ($wajib ?? false) : ?> <span class="text-red-700" aria-hidden="true">*</span><?php endif ?></legend>
    <div class="flex flex-wrap items-start gap-3">
        <div class="min-w-0 flex-1 basis-64">
            <label for="<?= esc($idT, 'attr') ?>" class="<?= $label2 ?>">Tanggal</label>
            <input<?= atribut_html($atributT) ?>>
        </div>
        <div class="w-28 shrink-0">
            <?= komponen('isian_jam', [
                'label'      => 'Jam',
                'nama'       => $idJ,
                'nilai'      => $jam,
                'bantuan'    => false,
                'galat'      => $galat['jam'] ?? null,
                'pesanGalat' => false,
                'kelasLabel' => $label2,
                'atribut'    => ['required' => $wajib ?? false, 'aria-describedby' => trim($idBantuan . (empty($galat['jam']) ? '' : ' ' . $idJ . '-galat')) ?: null],
            ]) ?>
        </div>
    </div>
    <?php foreach (['tanggal' => $idT, 'jam' => $idJ] as $bagian => $idBagian) : ?>
        <?php if (! empty($galat[$bagian])) : ?>
            <p id="<?= esc($idBagian, 'attr') ?>-galat" class="mt-1.5 text-sm font-medium text-red-700"><?= esc($galat[$bagian]) ?></p>
        <?php endif ?>
    <?php endforeach ?>
    <?php if ($idBantuan !== '') : ?>
        <p id="<?= esc($idBantuan, 'attr') ?>" class="mt-1.5 text-sm text-gray-600"><?= esc($bantuan) ?></p>
    <?php endif ?>
</fieldset>
