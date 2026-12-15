<?php
/**
 * Kotak pilih berkas panel berbahasa Indonesia (K394): tombol "Pilih berkas"
 * dan "Belum ada berkas dipilih", lalu nama berkas setelah dipilih
 * (`aset/js/pilih-berkas.js`, dimuat tata letak admin). Hanya kotaknya;
 * label, teks bantuan, dan galat tetap ditulis halaman.
 *
 *     <label for="berkas" class="<?= kelas_label() ?>">Berkas cadangan (.zip)</label>
 *     <?= komponen('pilih_berkas', ['id' => 'berkas', 'nama' => 'berkas', 'atribut' => [
 *         'accept' => '.zip', 'required' => true, 'aria-describedby' => 'berkas-bantuan',
 *         'aria-invalid' => isset($galat['berkas']) ? 'true' : null,
 *     ]]) ?>
 *
 * `<input type="file">` asli tetap ada, tak terlihat, menutupi seluruh kotak:
 * klik di mana saja membuka pemilih berkas, Tab berhenti di sana dan Spasi
 * atau Enter membukanya, nama aksesnya tetap dari `<label for>` halaman, dan
 * pesan isian wajib peramban menunjuk kotak ini. Formulirnya tetap dikirim
 * seperti biasa, juga lewat unggah berbilah kemajuan K374 (`proses-berkas.js`)
 * dan pemeriksa ukuran `data-ukuran-maksimal` (`konfirmasi.js`). Kotak merah
 * mengikuti `aria-invalid="true"` di kotak berkas, juga bila dipasang skrip.
 *
 * @var string                     $id
 * @var string|null                $nama    atribut `name`; kosong untuk kotak yang hanya dibaca skrip
 * @var bool|null                  $banyak  boleh memilih beberapa berkas (`multiple`)
 * @var string|null                $kelas   kelas tambahan pembungkus, misalnya `max-w-md`
 * @var string|null                $kelasMasukan kelas tambahan kotak berkas untuk skrip halaman, misalnya `pilih-foto`
 * @var array<string, scalar|null> $atribut atribut tambahan kotak berkas (`accept`, `required`, `aria-*`, `data-*`)
 * @var string|null                $atributHtml atribut yang sudah berupa teks HTML aman, misalnya dari
 *                                             `$uraian('berkas')` halaman (` aria-describedby="…" aria-invalid="true"`)
 */

$kosong   = 'Belum ada berkas dipilih';
$merah    = 'has-[[aria-invalid=true]]:border-red-500 has-[[aria-invalid=true]]:bg-red-50 has-[[aria-invalid=true]]:text-red-900';
$atribut  = ($atribut ?? []) + ['name' => empty($nama) ? null : $nama, 'multiple' => $banyak ?? false];
?>
<div class="group/berkas relative flex min-h-11 w-full min-w-0 items-center overflow-hidden rounded-lg border border-gray-300 bg-white text-sm text-gray-900 focus-within:border-primary-600 focus-within:ring-4 focus-within:ring-primary-100 has-disabled:cursor-not-allowed has-disabled:opacity-60 <?= $merah ?> <?= esc($kelas ?? '') ?>" data-pilih-berkas>
    <span class="inline-flex min-h-11 shrink-0 items-center gap-2 self-stretch border-e border-gray-300 bg-gray-100 px-4 font-semibold text-gray-900 group-hover/berkas:bg-gray-200" aria-hidden="true"><?= ikon('upload', 'size-4') ?>Pilih berkas</span>
    <span class="min-w-0 truncate px-3 text-gray-600" aria-hidden="true" data-pilih-berkas-nama data-kosong="<?= esc($kosong, 'attr') ?>"><?= esc($kosong) ?></span>
    <input type="file" id="<?= esc($id, 'attr') ?>" class="absolute inset-0 size-full cursor-pointer opacity-0 disabled:cursor-not-allowed <?= esc($kelasMasukan ?? '') ?>"<?= atribut_html($atribut) ?><?= $atributHtml ?? '' ?>>
</div>
