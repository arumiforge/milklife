<?php
/**
 * Lencana keadaan (badge Flowbite Pro), satu bentuk untuk semua pil keadaan
 * di panel admin (F13-12, K232) dan halaman publik (F14-10, K247 butir 3):
 * ukuran, jarak, dan tebal huruf sama dengan lencana tabel `tabel-admin.js`,
 * bersudut kecil (`rounded-md`). Jangan menulis pil keadaan sendiri di view;
 * bulat penuh hanya untuk tab hari Jadwal.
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
 * - oranye: hiasan halaman contoh gaya, bukan keadaan;
 * - emas, perak, perunggu: juara I, II, III. Satu peta warna medali untuk
 *   semua halaman (F14-10): `Klasemen::NAMA_MEDALI[$peringkat]` memberi namanya.
 *
 *     komponen('lencana', ['label' => 'Juara I', 'warna' => Klasemen::NAMA_MEDALI[1]]);
 *
 * @var string                     $label
 * @var string|null                $warna   biru (bawaan) | hijau | kuning | merah | abu | oranye | emas | perak | perunggu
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
    // Medali juara I–III (F14-10): satu peta untuk Hasil, halaman depan, dan Klasemen.
    'emas'     => 'bg-yellow-100 text-yellow-800',
    'perak'    => 'bg-gray-200 text-gray-800',
    'perunggu' => 'bg-oranye-100 text-oranye-800',
][$warna ?? 'biru'] ?? '';
?>
<span class="<?= esc(trim('inline-flex items-center gap-1 rounded-md px-2.5 py-0.5 text-xs font-semibold ' . $warna . ' ' . ($kelas ?? ''))) ?>"<?= atribut_html($atribut ?? []) ?>><?= empty($ikon) ? '' : ikon($ikon, 'size-3.5 shrink-0') ?><?= esc($label) ?></span>
