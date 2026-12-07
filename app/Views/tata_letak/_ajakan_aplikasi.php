<?php
/**
 * Kartu ajakan pasang aplikasi (F13-09, K227) di halaman depan, Jadwal, dan
 * Hasil. Tersembunyi (`hidden`) sampai `aset/js/aplikasi.js` memastikan
 * peramban bisa memasang web ini (`data-butir-aplikasi="pasang"`, sama dengan
 * tombol menu), dan tetap tersembunyi bila web sudah dibuka sebagai aplikasi.
 * Tombolnya `data-pasang-aplikasi`: tawaran pasang peramban, atau petunjuk
 * Bagikan > Tambah ke Layar Utama di iPhone dan iPad.
 *
 *     view('tata_letak/_ajakan_aplikasi', ['teks' => 'Lihat jadwal …'], ['saveData' => false]);
 *     view('tata_letak/_ajakan_aplikasi', ['bungkus' => true], ['saveData' => false]); // dengan wadah selebar halaman
 *
 * @var string|null $teks    kalimat ajakan sesuai halaman
 * @var bool|null   $bungkus bungkus dengan wadah `max-w-screen-xl px-4 py-6` (bawaan false)
 */

// Mode arsip (F15-03): tanpa jadwal dan pengumuman, yang tersisa hasil dan foto.
$teks ??= App\Libraries\ModeArsip::aktif()
    ? 'Hasil lomba, klasemen sekolah, dan foto terbuka langsung dari layar utama HP Anda, tanpa mengetik alamat web.'
    : 'Jadwal, hasil, dan pengumuman panitia terbuka langsung dari layar utama HP Anda, tanpa mengetik alamat web.';
$bungkus ??= false;
?>
<?php if ($bungkus) : ?><div class="mx-auto max-w-screen-xl px-4 py-6" hidden data-butir-aplikasi="pasang"><?php endif ?>
<aside class="relative isolate overflow-hidden rounded-2xl bg-primary-900 p-5 text-white shadow-angkat sm:flex sm:items-center sm:gap-6 sm:p-6" aria-labelledby="ajakan-aplikasi-judul"<?= $bungkus ? '' : ' hidden data-butir-aplikasi="pasang"' ?> data-ajakan-aplikasi>
    <div class="pita-merek absolute inset-x-0 top-0 h-1.5" aria-hidden="true"></div>
    <span class="hidden size-14 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-oranye-300 sm:inline-flex" aria-hidden="true"><?= ikon('smartphone', 'size-7') ?></span>
    <div class="min-w-0 flex-1">
        <h2 id="ajakan-aplikasi-judul" class="text-lg font-bold sm:text-xl">Pasang aplikasinya di HP Anda</h2>
        <p class="mt-1 text-primary-100"><?= esc($teks) ?></p>
    </div>
    <button type="button" class="mt-4 inline-flex min-h-11 w-full shrink-0 items-center justify-center gap-2 rounded-lg bg-oranye-600 px-5 text-sm font-semibold text-white hover:bg-oranye-700 focus:outline-none focus:ring-4 focus:ring-oranye-300 sm:mt-0 sm:w-auto" data-pasang-aplikasi>
        <?= ikon('download', 'size-4') ?>Pasang aplikasi
    </button>
</aside>
<?php if ($bungkus) : ?></div><?php endif ?>
