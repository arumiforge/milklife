<?php
/**
 * Dua tombol foto lembar juri (F17-34, K360 butir 1): **Ambil foto**
 * membuka aplikasi kamera ponsel (`capture="environment"`), **Pilih dari
 * galeri** memilih foto yang sudah ada. Di perangkat bertetikus
 * (`pointer-fine`) tombol kamera disembunyikan dan tombol galeri bertuliskan
 * Pilih foto. Tanpa kamera langsung di halaman.
 *
 * Dipakai di halaman Juri (unggah per heat dan Ganti foto, `admin-juri.js`)
 * dan panel Pindai lembar di Isian wasit (`admin-wasit.js`). Kotak berkasnya
 * tersembunyi di dalam label; skrip halaman menulis nama foto terpilih.
 * Batas ukuran (`data-ukuran-maksimal`), HEIC, dan pengecilan
 * `FotoLembarJuri` tetap.
 *
 *     <?= view('admin/juri/_pilih_foto', ['nama' => 'foto[]', 'namaKamera' => 'foto[]', 'banyak' => true, 'id' => 'foto-1'], ['saveData' => false]) ?>
 *
 * @var string|null           $nama       nama kotak galeri (null = tanpa nama, untuk skrip)
 * @var string|null           $namaKamera nama kotak kamera
 * @var bool|null             $banyak     galeri boleh memilih banyak foto
 * @var string                $id         awalan id kotak
 * @var array<string, string> $atribut    atribut tambahan kedua kotak, misalnya `data-pindai-berkas`
 * @var string|null           $label      teks tambahan untuk pembaca layar, misalnya "heat 2"
 * @var bool|null             $kecil      tombol kecil (Ganti foto)
 */

use App\Libraries\Hasil\FotoLembarJuri;

// ikon-sprite: camera images
$nama       ??= null;
$namaKamera ??= null;
$banyak     ??= false;
$atribut    ??= [];
$label      ??= '';
$kecil      ??= false;

$lain = '';

foreach ($atribut as $k => $v) {
    $lain .= ' ' . esc($k, 'attr') . '="' . esc($v, 'attr') . '"';
}

$tambah = $label === '' ? '' : '<span class="sr-only"> ' . esc($label) . '</span>';
$dasar  = 'inline-flex cursor-pointer items-center justify-center gap-2 rounded-[10px] font-semibold has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-primary-600 has-disabled:cursor-wait has-disabled:opacity-60 ' . ($kecil ? 'min-h-11 w-full px-2 text-xs' : 'min-h-11 px-4 text-sm');
$kotak  = static fn (string $akhiran, ?string $n, bool $kamera): string => '<input type="file" id="' . esc($id . '-' . $akhiran, 'attr') . '"'
    . ($n === null ? '' : ' name="' . esc($n, 'attr') . '"')
    . ' accept="image/*,.heic,.heif"' . ($kamera ? ' capture="environment"' : '') . (! $kamera && $banyak ? ' multiple' : '')
    . ' class="sr-only" data-ukuran-maksimal="' . FotoLembarJuri::BATAS_BITA . '" data-pilih-foto="' . ($kamera ? 'kamera' : 'galeri') . '"' . $lain . '>';
?>
<div class="flex flex-wrap gap-2" data-pilih-foto-blok>
    <label class="<?= $dasar ?> bg-primary-700 text-white hover:bg-primary-800 pointer-fine:hidden">
        <?= ikon('camera', 'size-4 shrink-0') ?>Ambil foto<?= $tambah ?>
        <?= $kotak('kamera', $namaKamera, true) ?>
    </label>
    <label class="<?= $dasar ?> border border-gray-300 bg-white text-gray-900 hover:bg-gray-50 pointer-fine:border-0 pointer-fine:bg-primary-700 pointer-fine:text-white pointer-fine:hover:bg-primary-800">
        <?= ikon('images', 'size-4 shrink-0') ?><span class="pointer-fine:hidden">Pilih dari galeri</span><span class="hidden pointer-fine:inline">Pilih foto</span><?= $tambah ?>
        <?= $kotak('galeri', $nama, false) ?>
    </label>
</div>
