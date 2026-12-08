<?php
/**
 * Kotak Cari atlet (F15-33, K303 butir 6) di halaman babak `/jadwal/<id>` dan
 * halaman hasil satu nomor `/hasil/<id>`. Tersembunyi (`hidden`) sampai
 * `aset/js/cari-atlet.js` memasangnya, jadi tanpa skrip kotak tidak tampil.
 * Skrip mencari nama, BIB, atau sekolah di baris `baris` (pemilih CSS) di
 * dalam `wadah`, menyorot yang cocok, membuka `<details>` yang tertutup,
 * menggulir ke kecocokan pertama, dan menulis jumlahnya ("2 atlet
 * ditemukan"); tombol Berikutnya pindah ke kecocokan berikutnya.
 *
 *     <?= view('seri/_cari_atlet', ['wadah' => '[data-daftar-seri]', 'baris' => '[data-peserta]'], ['saveData' => false]) ?>
 *
 * @var string      $wadah pemilih CSS wadah baris
 * @var string      $baris pemilih CSS baris atlet di dalam wadah
 * @var string|null $kelas kelas tambahan pembungkus, misalnya jarak `mt-4`
 */

use App\Libraries\Istilah;

$id = 'cari-atlet-' . substr(md5($wadah . $baris), 0, 6);
?>
<div class="cari-atlet <?= esc($kelas ?? '', 'attr') ?>" role="search" aria-label="Cari atlet" hidden data-cari-atlet data-cari-wadah="<?= esc($wadah, 'attr') ?>" data-cari-baris="<?= esc($baris, 'attr') ?>">
    <label for="<?= $id ?>" class="block text-sm font-bold text-gray-900">Cari atlet</label>
    <div class="mt-1 flex gap-2">
        <div class="relative min-w-0 flex-1">
            <span class="pointer-events-none absolute inset-y-0 start-0 flex items-center ps-3 text-gray-500" aria-hidden="true"><?= ikon('search', 'size-4') ?></span>
            <input type="search" id="<?= $id ?>" class="block min-h-11 w-full rounded-lg border border-gray-300 bg-white p-2.5 ps-9 text-base text-gray-900 focus:border-primary-600 focus:ring-4 focus:ring-primary-100 sm:text-sm" placeholder="Nama, <?= esc(Istilah::web('bib'), 'attr') ?>, atau <?= esc(mb_strtolower(Istilah::web('sekolah')), 'attr') ?>" autocomplete="off" enterkeyhint="search" aria-describedby="<?= $id ?>-status" data-cari-atlet-isian>
        </div>
        <?= komponen('tombol', ['label' => 'Berikutnya', 'labelKelas' => 'sr-only sm:not-sr-only', 'varian' => 'kedua', 'ikon' => 'arrow-down', 'kelas' => 'shrink-0 max-sm:w-11 max-sm:px-0 disabled:cursor-not-allowed disabled:opacity-60', 'atribut' => ['title' => 'Atlet berikutnya', 'disabled' => true, 'data-cari-atlet-berikut' => '']]) ?>
    </div>
    <p id="<?= $id ?>-status" class="mt-1 min-h-5 text-sm font-semibold text-gray-700" role="status" aria-live="polite" data-cari-atlet-status></p>
</div>
