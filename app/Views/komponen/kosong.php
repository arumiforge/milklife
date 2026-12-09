<?php
/**
 * Keadaan kosong: ilustrasi (bila berkasnya ada, K41), judul, penjelasan, dan tindakan.
 *
 *     komponen('kosong', ['gambar' => 'gambar/keadaan/kosong-hasil.webp', 'judul' => 'Hasil belum terbit']);
 *
 * Halaman publik cukup judul (tanpa `teks`): penjelasan hanya di Bantuan dan FAQ.
 *
 * Panel admin memberi `['gambar/admin/kosong-admin.webp', 'gambar/keadaan/kosong-data.webp']`:
 * ilustrasi G9-08, dengan cadangan G9-04 selama G9-08 belum ada (F9-19).
 *
 * @var list<string>|string|null $gambar jalur relatif `public/aset/` (ilustrasi Codex G9-04 publik), atau
 *                                       beberapa jalur berurutan (yang pertama ada dipakai); disembunyikan bila belum ada
 * @var string|null $ikon   ikon Lucide pengganti bila gambar belum ada
 * @var string      $judul
 * Satu bagian yang kosong memakai komponen ini (`padat` di panel admin); daftar
 * kosong di dalam bagian yang tetap tampil cukup satu baris
 * `<p class="text-sm text-gray-600">Belum ada …</p>` (K247 butir 2).
 *
 * @var string|null $teks
 * @var string|null $teksHtml penjelasan berupa HTML yang sudah di-escape (misalnya berisi tautan); menggantikan `teks`
 * @var string|null $aksi   HTML tombol
 * @var bool|null   $padat  true untuk panel admin: jarak dan ilustrasi lebih kecil (F10-08); halaman publik tetap bawaan
 * @var string|null $idJudul `id` judul, untuk `aria-labelledby`
 * @var string|null $kelas  kelas tambahan pembungkus
 * @var array<string, scalar|null> $atribut atribut tambahan pembungkus (`id`, `data-*`, `aria-labelledby`)
 */

// Jalur `gambar/…` relatif `public/aset/`; pembantu gambar opsional memakai jalur di dalam `gambar/` (F9-19).
$padat     = ! empty($padat);
$ilustrasi = '';
foreach ((array) ($gambar ?? []) as $calon) {
    $ilustrasi = gambar_opsional((string) preg_replace('#^/?gambar/#', '', (string) $calon), ['class' => $padat ? 'mb-3 h-28 w-auto' : 'mb-4 h-40 w-auto']);

    if ($ilustrasi !== '') {
        break;
    }
}
?>
<div class="<?= esc(trim('flex flex-col items-center rounded-2xl border border-dashed border-gray-300 bg-white ' . ($padat ? 'px-4 py-6' : 'px-6 py-10') . ' text-center ' . ($kelas ?? ''))) ?>"<?= atribut_html($atribut ?? []) ?>>
    <?php if ($ilustrasi !== '') : ?>
        <?= $ilustrasi ?>
    <?php else : ?>
        <?= ikon($ikon ?? 'info', $padat ? 'mb-3 size-10 text-primary-700' : 'mb-4 size-12 text-primary-700') ?>
    <?php endif ?>
    <h2 class="text-lg font-bold text-gray-900"<?= atribut_html(['id' => $idJudul ?? null]) ?>><?= esc($judul) ?></h2>
    <?php if (! empty($teksHtml)) : ?>
        <p class="mt-1 max-w-md text-gray-600"><?= $teksHtml ?></p>
    <?php elseif (! empty($teks)) : ?>
        <p class="mt-1 max-w-md text-gray-600"><?= esc($teks) ?></p>
    <?php endif ?>
    <?php if (! empty($aksi)) : ?>
        <div class="<?= $padat ? 'mt-4' : 'mt-5' ?> flex flex-wrap justify-center gap-3"><?= $aksi ?></div>
    <?php endif ?>
</div>
