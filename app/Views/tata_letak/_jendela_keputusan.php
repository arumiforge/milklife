<?php
/**
 * Jendela "Keputusan resmi panitia" (K200, F12-04): biaya yang sudah dibayar
 * dan dikonfirmasi tidak dikembalikan, atlet bisa digantikan, hubungi panitia.
 * Judul, isi, dan tulisan tombol diatur admin (K235, `JendelaKeputusan::isi()`);
 * pemanggil hanya memuatnya bila `JendelaKeputusan::aktif()`.
 *
 * Markah modal Flowbite (kelas sama dengan `komponen/modal`), dibuka dan
 * ditutup `public/aset/js/jendela-keputusan.js`; tanpa JavaScript tidak tampil.
 * Tombol tutup memakai `data-jendela-keputusan-tutup`, bukan `data-modal-hide`,
 * karena Flowbite hanya mengenali modal yang punya tombol pembuka.
 *
 * Tombol "Saya mengerti" memakai varian oranye berart; latar padatnya tetap ada
 * di bawah teks walau gambar kuas gagal dimuat (K226, blok F10-05 `masukan.css`).
 *
 *     view('tata_letak/_jendela_keputusan', ['mode' => 'jam', 'wa' => $isi->waPanitia()], ['saveData' => false]);
 *
 * @var string      $mode `jam` (halaman depan: sekali per jam per pengunjung, waktu tampil
 *                        disimpan di `localStorage`, K226) atau `selalu` (Cek Pendaftaran:
 *                        setiap hasil cek tampil)
 * @var string|null $wa   alamat WA panitia (`IsiHalamanDepan::waPanitia()`), atau null
 */

use App\Libraries\Pengumuman\JendelaKeputusan;

$mode       = ($mode ?? 'jam') === 'selalu' ? 'selalu' : 'jam';
$keputusan  = JendelaKeputusan::isi();
?>
<div id="jendela-keputusan" tabindex="-1" aria-hidden="true" aria-labelledby="jendela-keputusan-judul" aria-describedby="jendela-keputusan-isi" role="dialog" aria-modal="true" class="fixed inset-x-0 top-0 z-50 hidden h-full max-h-full w-full items-center justify-center overflow-y-auto overflow-x-hidden p-4" data-jendela-keputusan="<?= $mode ?>" data-jendela-keputusan-versi="<?= esc($keputusan['versi'], 'attr') ?>">
    <div class="relative max-h-full w-full max-w-md">
        <div class="relative overflow-hidden rounded-2xl bg-white shadow-angkat">
            <div class="flex items-start justify-between gap-4 border-b border-gray-200 bg-primary-900 p-4 text-white sm:px-6">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-full bg-oranye-500" aria-hidden="true"><?= ikon('megaphone', 'size-5') ?></span>
                    <h2 id="jendela-keputusan-judul" class="min-w-0 break-words text-lg font-bold"><?= esc($keputusan['judul']) ?></h2>
                </div>
                <button type="button" class="-me-2 inline-flex size-11 shrink-0 items-center justify-center rounded-lg text-white/80 hover:bg-white/10 hover:text-white focus:outline-none focus-visible:ring-4 focus-visible:ring-white/40" data-jendela-keputusan-tutup>
                    <?= ikon('x', '', 'Tutup') ?>
                </button>
            </div>
            <div id="jendela-keputusan-isi" class="space-y-3 break-words p-4 text-gray-700 sm:p-6">
                <?php foreach ($keputusan['paragraf'] as $i => $kalimat) : ?>
                    <p<?= $i === 0 ? ' class="font-semibold text-gray-900"' : '' ?>><?= esc($kalimat) ?></p>
                <?php endforeach ?>
            </div>
            <div class="flex flex-col-reverse gap-3 border-t border-gray-200 p-4 sm:flex-row sm:justify-end sm:px-6">
                <?php if (($wa ?? null) !== null) : ?>
                    <a href="<?= esc($wa, 'attr') ?>" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-green-300 bg-white px-5 py-2.5 text-sm font-semibold text-green-900 hover:bg-green-50 focus:outline-none focus:ring-4 focus:ring-green-200" data-jendela-keputusan-wa>
                        <?= ikon('message-circle') ?>Hubungi panitia lewat WA<span class="sr-only"> (di tab baru)</span>
                    </a>
                <?php endif ?>
                <?= komponen('tombol', ['label' => $keputusan['tombol'], 'varian' => 'oranye', 'kelas' => 'whitespace-nowrap', 'atribut' => ['data-jendela-keputusan-tutup' => true, 'data-jendela-keputusan-utama' => true]]) ?>
            </div>
        </div>
    </div>
</div>
