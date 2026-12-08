<?php
/**
 * Asisten "Sobat MilkLife" di tata letak publik (F14-16, K255): tombol
 * mengambang kanan bawah (di atas menu bawah ponsel) dan panel obrolan.
 * Tombol 48 px di ponsel dan 56 px di layar lebar, 24 px dari tepi; `main`
 * diberi ruang bawah setinggi tombol dan tombol memudar saat kaki halaman
 * terlihat (`asisten-muat.js`, blok F14-16 `masukan.css`; F15-31, K300 butir 2).
 * Satu-satunya kaitan di `tata_letak/publik_tw.php`.
 *
 * Tidak dirender bila sakelar `Asisten.tampil` mati, atau di wizard Daftar,
 * Cek Pendaftaran, bukti, dan videotron (`Asisten::tampilDi()` di bawah).
 * Panel sudah ada di HTML (tersembunyi); `aset/js/asisten.js` dimuat malas
 * oleh `aset/js/asisten-muat.js` saat tombol pertama kali diketuk. Obrolan
 * hanya di `sessionStorage` peramban; peramban hanya bicara ke `asisten/*`.
 *
 * Gambar maskot G14-02 (`aset/gambar/asisten/sobat-*.webp`) dipakai bila
 * berkasnya ada (`GambarOpsional`), selain itu ikon. Pasangan WebP beranimasi
 * G14-03 (`sobat-*-gerak.webp`, F14-19, K259) dipakai otomatis bila ada, lewat
 * `<picture>` yang hanya memilihnya bila pengunjung tidak memilih kurangi gerak.
 * Kelas gerak CSS (`tombol-asisten`, `maskot-*`, blok F14-16 `masukan.css`)
 * hanya bergerak di dalam `prefers-reduced-motion: no-preference`.
 *
 * @var CodeIgniter\View\View $this
 */

use App\Libraries\Asisten\PengaturanAsisten;
use App\Libraries\GambarOpsional;

// ikon-sprite: bot x send-horizontal arrow-up-right circle-help loader-circle sparkles

if (! PengaturanAsisten::tampil() || preg_match('#^(layar|cek-pendaftaran|bukti|pendaftaran|admin)(/|$)#', trim(uri_string(), '/')) === 1) {
    return;
}

try {
    $atur = PengaturanAsisten::semua();
} catch (Throwable) {
    return;
}

$gambar = static fn (string $nama): ?string => GambarOpsional::alamat('asisten/' . $nama . '.webp');
$gerak  = static fn (string $nama): ?string => $gambar($nama) === null ? null : GambarOpsional::alamat('asisten/' . $nama . '-gerak.webp');
$maskot = static fn (string $nama, array $atribut): string => GambarOpsional::imgGerak('asisten/' . $nama . '.webp', $atribut);
$tombol = $maskot('sobat-tombol', ['class' => 'maskot-asisten maskot-tombol size-full rounded-full bg-white object-contain', 'width' => 192, 'height' => 192]);
$avatar = $gambar('sobat-avatar');
$sobat  = $maskot('sobat', ['class' => 'maskot-asisten maskot-sapa size-16 shrink-0 object-contain', 'width' => 768, 'height' => 768]);
$pita   = GambarOpsional::img('asisten/sobat-sapa-latar.webp', ['class' => 'block h-auto w-full rounded-xl', 'width' => 960, 'height' => 400, 'data-pita-asisten' => true]);
?>
<button type="button" class="tombol-asisten fixed end-6 z-[44] inline-flex size-12 items-center justify-center rounded-full bg-primary-800 text-white shadow-angkat ring-[3px] ring-white hover:bg-primary-900 focus:outline-none focus-visible:ring-oranye-300 lg:size-14" aria-haspopup="dialog" aria-controls="panel-asisten" aria-expanded="false" data-buka-asisten>
    <?php if ($tombol !== '') : ?>
        <?= $tombol ?>
    <?php else : ?>
        <?= ikon('bot', 'maskot-tombol size-6 lg:size-7') ?>
    <?php endif ?>
    <span class="sr-only">Tanya Sobat MilkLife</span>
</button>

<div id="panel-asisten" class="fixed inset-0 z-[65] flex items-end justify-end sm:inset-auto sm:end-4 sm:bottom-4 lg:end-6 lg:bottom-6" role="dialog" aria-modal="true" aria-labelledby="judul-asisten" hidden
    data-panel-asisten
    data-alamat-token="<?= esc(site_url('asisten/token'), 'attr') ?>"
    data-alamat-tanya="<?= esc(site_url('asisten/tanya'), 'attr') ?>"
    data-panjang="<?= (int) $atur['panjang_tanya'] ?>"
    data-gambar-berpikir="<?= esc((string) $gambar('sobat-berpikir'), 'attr') ?>"
    data-gambar-berpikir-gerak="<?= esc((string) $gerak('sobat-berpikir'), 'attr') ?>"
    data-gambar-arahan="<?= esc((string) $gambar('sobat-arahan'), 'attr') ?>"
    data-gambar-arahan-gerak="<?= esc((string) $gerak('sobat-arahan'), 'attr') ?>"
    data-gambar-maaf="<?= esc((string) $gambar('sobat-maaf'), 'attr') ?>"
    data-gambar-maaf-gerak="<?= esc((string) $gerak('sobat-maaf'), 'attr') ?>"
    data-media-gerak="<?= esc(GambarOpsional::MEDIA_GERAK, 'attr') ?>">
    <div class="absolute inset-0 bg-gray-900/50 sm:hidden" data-tutup-asisten aria-hidden="true"></div>
    <div class="relative flex h-[85dvh] max-h-[85dvh] w-full flex-col overflow-hidden rounded-t-2xl bg-white shadow-angkat sm:h-[560px] sm:max-h-[calc(100dvh-2rem)] sm:w-[380px] sm:rounded-2xl" data-jendela-asisten>
        <div class="flex items-center gap-3 bg-primary-900 px-4 py-3 text-white">
            <span class="inline-flex size-11 shrink-0 items-center justify-center overflow-hidden rounded-full bg-white text-primary-800">
                <?php if ($avatar !== null) : ?>
                    <img src="<?= esc($avatar, 'attr') ?>" alt="" width="128" height="128" class="size-full object-cover" loading="lazy" decoding="async">
                <?php else : ?>
                    <?= ikon('bot', 'size-6') ?>
                <?php endif ?>
            </span>
            <div class="min-w-0 flex-1 leading-tight">
                <h2 id="judul-asisten" class="text-base font-extrabold">Sobat MilkLife</h2>
                <p class="text-xs text-primary-100">Siap bantu cari info lomba</p>
            </div>
            <button type="button" class="-me-1 inline-flex size-11 shrink-0 items-center justify-center rounded-lg text-white/90 hover:bg-white/10 hover:text-white focus:outline-none focus-visible:ring-4 focus-visible:ring-white/40" data-tutup-asisten>
                <?= ikon('x', 'size-6', 'Tutup Sobat MilkLife') ?>
            </button>
        </div>

        <div class="flex-1 space-y-3 overflow-y-auto overscroll-contain bg-primary-50 px-4 py-4" data-isi-asisten>
            <?= $pita ?>
            <div class="flex items-start gap-2" data-sapaan-asisten>
                <?= $sobat ?>
                <p class="rounded-2xl rounded-ss-sm bg-white px-3 py-2 text-sm text-gray-800 shadow-lembut"><?= esc($atur['sapaan']) ?></p>
            </div>
            <ul class="flex flex-wrap gap-2" aria-label="Saran pertanyaan" data-saran-asisten>
                <?php foreach ($atur['saran'] as $saran) : ?>
                    <li>
                        <button type="button" class="min-h-11 rounded-full border border-primary-200 bg-white px-3 py-1.5 text-start text-sm font-semibold text-primary-800 hover:bg-primary-100 focus:outline-none focus-visible:ring-4 focus-visible:ring-primary-300" data-saran="<?= esc($saran, 'attr') ?>"><?= esc($saran) ?></button>
                    </li>
                <?php endforeach ?>
            </ul>
            <div class="space-y-3" aria-live="polite" aria-relevant="additions" data-obrolan-asisten></div>
        </div>

        <form class="border-t border-gray-200 bg-white px-3 pt-2 pb-[max(0.5rem,env(safe-area-inset-bottom))]" novalidate data-form-asisten>
            <label for="tanya-asisten" class="sr-only">Pertanyaanmu</label>
            <div class="flex items-end gap-2">
                <textarea id="tanya-asisten" rows="1" maxlength="<?= (int) $atur['panjang_tanya'] ?>" class="block max-h-28 min-h-11 w-full resize-none rounded-xl border border-gray-300 bg-gray-50 px-3 py-2.5 text-base text-gray-900 focus:border-primary-600 focus:ring-4 focus:ring-primary-100 sm:text-sm" placeholder="Tulis pertanyaanmu…" aria-describedby="asisten-privasi" data-tanya-asisten></textarea>
                <button type="submit" class="inline-flex size-11 shrink-0 items-center justify-center rounded-xl bg-oranye-600 text-white hover:bg-oranye-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-oranye-300 disabled:cursor-wait disabled:opacity-60" data-kirim-asisten>
                    <?= ikon('send-horizontal', 'size-5', 'Kirim pertanyaan') ?>
                </button>
            </div>
            <p id="asisten-privasi" class="mt-1.5 text-xs leading-snug text-gray-500" data-privasi-asisten>Pertanyaanmu disimpan secara anonim. Butuh jawaban yang lebih pasti? Tanya langsung ke panitia, ya.</p>
        </form>
    </div>
</div>

<template id="templat-asisten-berpikir"><?= ikon('loader-circle', 'size-5 motion-safe:animate-spin') ?></template>
<template id="templat-asisten-tautan"><?= ikon('arrow-up-right', 'size-4 shrink-0') ?></template>
<template id="templat-asisten-bot"><?= ikon('bot', 'size-5') ?></template>

<script src="<?= aset('js/asisten-muat.js') ?>" data-alamat-skrip="<?= esc(aset('js/asisten.js'), 'attr') ?>" defer></script>
