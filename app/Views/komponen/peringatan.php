<?php
/**
 * Kotak pesan (alert Flowbite Pro). Pembaca layar membacakan jenis bahaya/peringatan segera.
 *
 *     komponen('peringatan', ['jenis' => 'sukses', 'isi' => esc('Pendaftaran tersimpan.')]);
 *     komponen('peringatan', ['jenis' => 'bahaya', 'isi' => '', 'atribut' => ['id' => 'galat-unggah', 'hidden' => true, 'data-galat' => true]]);
 *
 * Semua kotak info/peringatan memakai komponen ini (K247 butir 2), termasuk
 * kotak yang diisi atau dimunculkan skrip: beri `id`/`data-*` dan `hidden`
 * lewat `atribut`; skrip menulis isinya ke elemen `[data-peringatan-isi]`.
 *
 * @var string|null                $jenis   info (bawaan) | sukses | peringatan | bahaya
 * @var string|null                $judul
 * @var string                     $isi     HTML yang sudah di-escape
 * @var string|null                $kelas
 * @var array<string, scalar|null> $atribut atribut tambahan pada kotak (`id`, `data-*`, `hidden`, `aria-live`, `role`)
 * @var string|null                $aksi    HTML satu tombol tindakan di kanan kotak (misalnya `komponen('tombol')`
 *                                          kedua kecil), untuk kotak ringkas di atas tabel (K305 butir 6)
 * @var bool|null                  $panel   gaya panel admin; bawaan: benar di halaman `admin/…`
 *
 * Gaya panel admin (K305 butir 4, F15-38; K156 butir 1 disesuaikan): info
 * dan sukses netral putih bergaris `gray-200` dengan ikon abu-abu tua (sukses
 * ikon hijau), peringatan kuning muda, bahaya merah muda (hanya untuk yang
 * mendesak). Kotak bertanda `data-jenis-peringatan`.
 */

use App\Libraries\KelasTombol;

$panel ??= KelasTombol::panel();

[$warna, $ikonJenis] = $panel ? ([
    'info'       => ['border-gray-200 bg-white text-gray-800 [&>.ikon]:text-gray-600', 'info'],
    'sukses'     => ['border-gray-200 bg-white text-gray-800 [&>.ikon]:text-green-600', 'circle-check'],
    'peringatan' => ['border-yellow-200 bg-yellow-50 text-yellow-900', 'triangle-alert'],
    'bahaya'     => ['border-red-200 bg-red-50 text-red-900', 'circle-alert'],
][$jenis ?? 'info'] ?? ['', 'info']) : [
    'info'       => ['border-transparent bg-primary-100 text-primary-900', 'info'],
    'sukses'     => ['border-green-200 bg-green-50 text-green-900', 'circle-check'],
    'peringatan' => ['border-yellow-200 bg-yellow-50 text-yellow-900', 'triangle-alert'],
    'bahaya'     => ['border-red-200 bg-red-50 text-red-900', 'circle-alert'],
][$jenis ?? 'info'] ?? ['', 'info'];

$atribut = ($atribut ?? []) + ['role' => in_array($jenis ?? 'info', ['bahaya', 'peringatan'], true) ? 'alert' : 'status'];
?>
<div class="<?= esc(trim('flex gap-3 rounded-xl border p-4 text-sm ' . (empty($aksi) ? '' : 'flex-wrap items-start sm:flex-nowrap ') . $warna . ' ' . ($kelas ?? ''))) ?>"<?= $panel ? ' data-jenis-peringatan="' . esc($jenis ?? 'info', 'attr') . '"' : '' ?><?= atribut_html($atribut) ?>>
    <?= ikon($ikonJenis, $panel ? 'mt-px size-[18px]' : 'mt-0.5') ?>
    <div class="<?= empty($aksi) ? 'min-w-0 flex-1' : 'min-w-0 flex-1 basis-[calc(100%-2.5rem)] sm:basis-auto' ?>">
        <?php if (! empty($judul)) : ?>
            <p class="font-semibold"><?= esc($judul) ?></p>
        <?php endif ?>
        <div class="<?= empty($judul) ? '' : 'mt-1' ?>" data-peringatan-isi><?= $isi ?></div>
    </div>
    <?php if (! empty($aksi)) : ?>
        <div class="ms-8 shrink-0 sm:ms-0 sm:self-center" data-peringatan-aksi><?= $aksi ?></div>
    <?php endif ?>
</div>
