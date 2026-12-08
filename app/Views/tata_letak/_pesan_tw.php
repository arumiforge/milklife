<?php
/**
 * Pesan kilat untuk tata letak bertampilan baru (`publik_tw.php`, `admin_tw.php`).
 *
 * Membaca `pesan_sukses` (hijau), `pesan_galat` (merah), dan
 * `pesan_peringatan` (kuning, F15-27) dari sesi kilat;
 * teks biasa, di-escape di sini. Tombol tutup memakai `data-dismiss-target` Flowbite.
 * Di panel admin pesan sukses netral putih bergaris abu-abu dengan ikon
 * centang hijau (K305 butir 4, F15-38), sama dengan `komponen('peringatan')`.
 *
 * Panel admin (`$panel` benar, dari `admin_tw`; F16-06, K322):
 * - `pesan_jendela` (`pesan_jendela()`, `App\Libraries\Panel\JendelaPesan`)
 *   tampil sebagai `<dialog id="jendela-pesan" data-jendela-pesan>`: judul,
 *   ikon keadaan, isi (`[data-jendela-isi]`), daftar yang berubah
 *   (`[data-jendela-rincian]`), catatan (`[data-jendela-catatan]`), dan tombol Tutup (`<form method="dialog">`).
 *   Tanpa JavaScript dialog itu terbuka biasa sebagai kotak di atas isi
 *   halaman; `aset/js/pesan-admin.js` (dimuat tepat setelah pesan, sebelum
 *   halaman tampil) membukanya sebagai jendela modal: fokus di jendela, Esc
 *   dan ketuk latar menutup, fokus kembali ke `<main>`.
 * - `pesan_galat` ikut tampil sebagai jendela "Belum berhasil" bila belum ada
 *   `pesan_jendela`, kecuali ada kilat `pesan_singkat` (galat isian per baris)
 *   atau halaman mengisi bagian `pesan_singkat` (tindakan kecil hari lomba):
 *   galat itu tetap kotak.
 * - `pesan_sukses` adalah pesan singkat (`data-hilang-sendiri`): dengan
 *   JavaScript melayang di kanan atas dan hilang sendiri setelah sekitar 5
 *   detik (berhenti saat ditunjuk atau difokus). Peringatan dan galat tidak
 *   hilang sendiri.
 *
 * @var bool|null $panel
 * @var bool|null $singkat halaman tindakan berulang hari lomba (bagian `pesan_singkat` di `admin_tw`)
 */

use App\Libraries\KelasTombol;
use App\Libraries\Panel\JendelaPesan;

$panel ??= false;
$singkat ??= false;
$daftarPesan = [];
$warnaSukses = KelasTombol::panel() ? 'border-gray-200 bg-white text-gray-800 [&>.ikon]:text-green-600' : 'border-green-200 bg-green-50 text-green-900';
$jendela     = $panel ? JendelaPesan::dariSesi(session()->getFlashdata(JendelaPesan::KUNCI)) : null;
$galat       = session()->getFlashdata('pesan_galat');

// Galat yang bukan galat isian per kolom tampil sebagai jendela (K322 butir 1).
if ($panel && $jendela === null && is_string($galat) && trim($galat) !== '' && ! $singkat && ! session()->getFlashdata('pesan_singkat')) {
    $jendela = JendelaPesan::buat(JendelaPesan::JUDUL_GALAT, [], 'galat', $galat);
    $galat   = null;
}

foreach ([
    'pesan_sukses' => ['warna' => $warnaSukses, 'ikon' => 'circle-check', 'peran' => 'status'],
    'pesan_galat'  => ['warna' => 'border-red-200 bg-red-50 text-red-900', 'ikon' => 'circle-alert', 'peran' => 'alert'],
    // Pemberitahuan yang tidak menolak simpanan, misalnya peringkat berbeda dari urutan prestasi (F15-27).
    'pesan_peringatan' => ['warna' => 'border-yellow-300 bg-yellow-50 text-yellow-900', 'ikon' => 'triangle-alert', 'peran' => 'status'],
] as $kunci => $gaya) {
    $teks = $kunci === 'pesan_galat' ? $galat : session()->getFlashdata($kunci);

    if (is_string($teks) && trim($teks) !== '') {
        $daftarPesan[] = $gaya + ['teks' => trim($teks), 'kunci' => $kunci, 'singkat' => $panel && $kunci === 'pesan_sukses'];
    }
}

if ($daftarPesan === [] && $jendela === null) {
    return;
}

$gayaIkon = [
    'sukses'     => 'bg-green-50 text-green-700',
    'peringatan' => 'bg-yellow-50 text-yellow-700',
    'galat'      => 'bg-red-50 text-red-700',
];
// Pesan singkat melayang hanya bila JavaScript menyala (yang menyembunyikannya).
$melayang = '[@media(scripting:enabled)]:fixed [@media(scripting:enabled)]:inset-x-4 [@media(scripting:enabled)]:top-16 [@media(scripting:enabled)]:z-40 [@media(scripting:enabled)]:shadow-lg sm:[@media(scripting:enabled)]:left-auto sm:[@media(scripting:enabled)]:w-96 transition-opacity duration-300 motion-reduce:transition-none data-[hilang]:opacity-0';
?>
<div class="mx-auto max-w-screen-xl space-y-3 px-4 pt-4">
    <?php if ($jendela !== null) : ?>
        <dialog open id="jendela-pesan" aria-labelledby="jendela-pesan-judul" class="m-0 w-full max-w-none rounded-xl border border-gray-200 bg-white p-0 text-gray-800 [&:not(:modal)]:static [&:modal]:m-auto [&:modal]:max-h-[calc(100dvh-2rem)] [&:modal]:w-[calc(100%-2rem)] [&:modal]:max-w-lg [&:modal]:overflow-y-auto [&:modal]:rounded-2xl [&:modal]:border-0 [&:modal]:shadow-angkat backdrop:bg-gray-900/50" data-jendela-pesan data-pesan="pesan_jendela" data-jenis="<?= esc($jendela['jenis'], 'attr') ?>">
            <div class="flex items-start gap-3 border-b border-gray-200 p-4 sm:px-6">
                <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-full <?= $gayaIkon[$jendela['jenis']] ?>"><?= ikon(JendelaPesan::JENIS[$jendela['jenis']], 'size-5') ?></span>
                <h2 id="jendela-pesan-judul" class="self-center text-lg font-bold text-gray-900"><?= esc($jendela['judul']) ?></h2>
            </div>
            <?php if ($jendela['isi'] !== '' || $jendela['rincian'] !== [] || $jendela['catatan'] !== '') : ?>
                <div class="space-y-3 p-4 text-sm text-gray-700 sm:px-6">
                    <?php if ($jendela['isi'] !== '') : ?>
                        <p data-jendela-isi><?= esc($jendela['isi']) ?></p>
                    <?php endif ?>
                    <?php if ($jendela['rincian'] !== []) : ?>
                        <ul class="list-disc space-y-1 ps-5" data-jendela-rincian>
                            <?php foreach ($jendela['rincian'] as $butir) : ?>
                                <li><?= esc($butir) ?></li>
                            <?php endforeach ?>
                        </ul>
                    <?php endif ?>
                    <?php if ($jendela['catatan'] !== '') : ?>
                        <p data-jendela-catatan><?= esc($jendela['catatan']) ?></p>
                    <?php endif ?>
                </div>
            <?php endif ?>
            <form method="dialog" class="flex justify-end border-t border-gray-200 p-4 sm:px-6">
                <button type="submit" autofocus class="inline-flex min-h-11 items-center justify-center rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-gray-900 hover:bg-gray-50 focus:outline-none focus:ring-4 focus:ring-gray-100" data-jendela-tutup>Tutup</button>
            </form>
        </dialog>
    <?php endif ?>
    <?php foreach ($daftarPesan as $i => $pesan) : ?>
        <div id="pesan-kilat-<?= $i ?>" class="flex items-start gap-3 rounded-xl border p-4 text-sm <?= $pesan['singkat'] ? $melayang . ' ' : '' ?><?= $pesan['warna'] ?>" role="<?= $pesan['peran'] ?>" data-pesan="<?= $pesan['kunci'] ?>"<?= $pesan['singkat'] ? ' data-hilang-sendiri' : '' ?>>
            <?= ikon($pesan['ikon'], 'mt-0.5') ?>
            <div class="flex-1"><?= esc($pesan['teks']) ?></div>
            <button type="button" class="-m-2 inline-flex size-11 items-center justify-center rounded-lg hover:bg-black/5" data-dismiss-target="#pesan-kilat-<?= $i ?>">
                <?= ikon('x', '', 'Tutup pesan') ?>
            </button>
        </div>
    <?php endforeach ?>
</div>
<?php if ($panel) : ?>
    <script src="<?= aset('js/pesan-admin.js') ?>"></script>
<?php endif ?>
