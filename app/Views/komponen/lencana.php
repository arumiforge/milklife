<?php
/**
 * Lencana keadaan (badge Flowbite Pro), satu bentuk untuk semua pil keadaan
 * di panel admin (F13-12, K232): ukuran, jarak, dan tebal huruf sama dengan
 * lencana tabel `tabel-admin.js`. Jangan menulis pil keadaan sendiri di view.
 *
 *     komponen('lencana', ['label' => 'Terverifikasi', 'warna' => 'hijau', 'ikon' => 'check']);
 *     komponen('lencana', ['label' => 'Aktif', 'warna' => 'hijau', 'atribut' => ['data-status' => 'aktif']]);
 *
 * Warna menurut arti:
 * - hijau: selesai atau berhasil (Lunas, Terbit, Dikunci, Aktif, Lengkap, Sudah …);
 * - kuning: menunggu atau belum (Menunggu, Belum terbit, Belum dikunci, Belum …);
 * - merah: ditolak, batal, DQ, tidak dilombakan;
 * - abu: keterangan biasa (Final, Ada foto, Baru, Tidak aktif, Disembunyikan, jumlah);
 * - biru: pil navigasi dan saringan saja (bawaan, dipakai halaman publik);
 * - oranye: hiasan halaman contoh gaya, bukan keadaan.
 *
 * @var string                     $label
 * @var string|null                $warna   biru (bawaan) | hijau | kuning | merah | abu | oranye
 * @var string|null                $ikon
 * @var string|null                $kelas   kelas tambahan, misalnya jarak `mt-2`
 * @var array<string, scalar|null> $atribut atribut tambahan (`data-*`, `title`, …)
 */

$warna = [
    'biru'   => 'bg-primary-100 text-primary-800',
    'hijau'  => 'bg-green-100 text-green-800',
    'kuning' => 'bg-yellow-100 text-yellow-800',
    'merah'  => 'bg-red-100 text-red-800',
    'abu'    => 'bg-gray-100 text-gray-800',
    'oranye' => 'bg-oranye-100 text-oranye-800',
][$warna ?? 'biru'] ?? '';
?>
<span class="<?= esc(trim('inline-flex items-center gap-1 rounded-md px-2.5 py-0.5 text-xs font-semibold ' . $warna . ' ' . ($kelas ?? ''))) ?>"<?= atribut_html($atribut ?? []) ?>><?= empty($ikon) ? '' : ikon($ikon, 'size-3.5 shrink-0') ?><?= esc($label) ?></span>
