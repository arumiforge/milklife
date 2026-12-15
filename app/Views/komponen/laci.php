<?php
/**
 * Laci dari kanan panel admin (F18-05, K388, K391 butir 4): untuk formulir
 * sekunder (Sesi, Impor Excel, Beri kode) dan rincian baris tabel. Dibuka
 * tombol `[data-buka-laci="<id>"]`, ditutup tombol `[data-tutup-laci]`, Esc,
 * atau klik di luar laci; fokus pindah ke laci, tetap di dalamnya selama
 * terbuka, lalu kembali ke tombol pembuka (`aset/js/kolom-kanan.js`, gaya
 * `.laci` di blok F18-05 `masukan.css`).
 *
 *     <?= komponen('tombol', ['label' => 'Impor Excel', 'varian' => 'kedua', 'ikon' => 'upload',
 *         'atribut' => ['data-buka-laci' => 'laci-impor', 'aria-controls' => 'laci-impor', 'aria-expanded' => 'false']]) ?>
 *     <?= komponen('laci', [
 *         'id'    => 'laci-impor',
 *         'judul' => 'Impor Excel',
 *         'isi'   => '<form …>…</form>',
 *         'kaki'  => komponen('tombol', ['label' => 'Impor', 'tipe' => 'submit', 'atribut' => ['form' => 'formulir-impor']]),
 *     ]) ?>
 *
 * Rincian baris tabel: tombol pembuka boleh membawa `data-laci-templat="<id
 * <template>>"` (isi templat disalin ke `[data-laci-isi]`) dan
 * `data-laci-judul="…"` (mengganti judul laci), jadi satu laci cukup untuk
 * semua baris.
 *
 * Tanpa JavaScript laci tetap tersembunyi; halaman panel memang memerlukan
 * skrip (formulir utama tetap di isi halaman).
 *
 * @var string                     $id      id unik laci
 * @var string                     $judul   judul laci (teks biasa)
 * @var string|null                $isi     HTML isi (sudah di-escape)
 * @var string|null                $kaki    HTML kaki (tombol), menempel di bawah
 * @var string|null                $lebar   sedang (bawaan, 448 px) | lebar (640 px)
 * @var array<string, scalar|null> $atribut atribut tambahan pada laci
 */

// ikon-sprite: x
$idJudul = $id . '-judul';
?>
<div id="<?= esc($id, 'attr') ?>" class="laci<?= ($lebar ?? 'sedang') === 'lebar' ? ' laci-lebar' : '' ?>" role="dialog" aria-modal="true" aria-labelledby="<?= esc($idJudul, 'attr') ?>" tabindex="-1" hidden data-laci<?= atribut_html($atribut ?? []) ?>>
    <div class="flex h-14 shrink-0 items-center justify-between gap-2 border-b border-gray-200 ps-4 pe-2 sm:ps-5">
        <h2 id="<?= esc($idJudul, 'attr') ?>" class="min-w-0 truncate text-base font-bold text-gray-900" data-laci-judul><?= esc($judul) ?></h2>
        <button type="button" class="inline-flex size-11 shrink-0 items-center justify-center rounded-lg text-gray-600 hover:bg-gray-100 focus-visible:outline-2 focus-visible:outline-primary-600" data-tutup-laci>
            <?= ikon('x', 'size-5', 'Tutup ' . $judul) ?>
        </button>
    </div>
    <div class="min-h-0 flex-1 overflow-y-auto" data-laci-isi><?= $isi ?? '' ?></div>
    <?php if (! empty($kaki)) : ?>
        <div class="flex shrink-0 flex-wrap items-center justify-end gap-2 border-t border-gray-200 bg-white p-4 sm:px-5" data-laci-kaki><?= $kaki ?></div>
    <?php endif ?>
</div>
