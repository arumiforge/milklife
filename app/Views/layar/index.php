<?php
/**
 * Layar videotron (F9-13, K141, F11-09; gaya slide panitia F15-23, K296):
 * kerangka kosong yang diisi `public/aset/js/layar.js` dari data awal
 * (`data-awal`) lalu dari `data-sumber` setiap `data-segar` detik. Dipakai
 * tampilan tetap (`/layar/<jenis>/…`, data `pengaturan.tetap`) dan papan putar
 * (`/layar/putar`). Tanpa tata letak publik: layar penuh tanpa menu, slide
 * berasio tetap di tengah dan sisa layar hitam.
 *
 * Parameter alamat (dibaca JS): `?rasio=16:9|4:3|21:9|32:9|9:16|penuh`
 * (menimpa Pengaturan > Videotron untuk satu tautan; server juga membacanya
 * ke `data-rasio`), `?skala=1.2` (perbesar/perkecil huruf, 0,5–3),
 * `?pratinjau=1` (gambar kecil daftar `/layar`: tanpa pengambilan data
 * berkala dan tanpa tombol layar penuh), `?halaman=2` dan `?lama=15` (papan
 * putar saja). Parameter lama `?susunan=` dan `?baris=` diabaikan.
 *
 * Latar: gambar unggahan admin (`data-latar`, K173) atau gradien bawaan
 * oranye/biru menurut isi slide (K296 butir 2).
 *
 * `alat/uji-layar.mjs` menyusun kerangka yang sama untuk uji tampilan
 * Playwright; bila atribut di sini berubah, ubah juga di sana.
 *
 * @var array<string, mixed> $data      hasil `PapanVideotron::data()` atau `TampilanVideotron::tampilan()`
 * @var string               $sumber    alamat JSON yang diambil ulang
 * @var string|null          $latar     alamat gambar latar unggahan admin, `null` = gradien bawaan
 * @var string|null          $logo      alamat logo acara di kiri atas slide, `null` bila belum ada
 * @var string               $rasio     kode rasio slide (`PapanVideotron::RASIO`)
 * @var bool                 $pratinjau gambar kecil daftar `/layar`
 * @var int                  $segar     detik antarpengambilan data
 */
$atribut = ' data-rasio="' . esc($rasio, 'attr') . '"';

if (($latar ?? null) !== null) {
    $atribut .= ' data-latar="' . esc($latar, 'attr') . '"';
}

if (($logo ?? null) !== null) {
    $atribut .= ' data-logo="' . esc($logo, 'attr') . '"';
}

if (! empty($pratinjau)) {
    $atribut .= ' data-pratinjau';
}
?>
<!doctype html>
<html lang="id" class="h-full bg-black">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="color-scheme" content="dark">
    <meta name="theme-color" content="#000000">
    <title><?= esc(($data['judul'] ?? 'Papan hasil') . ' – ' . $data['acara']['nama']) ?></title>
    <?= view('tata_letak/_ikon_aplikasi', [], ['saveData' => false]) ?>
    <link rel="preload" href="<?= base_url('aset/vendor/inter/inter-latin-wght-normal.woff2') ?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= aset('css/tw.css') ?>">
</head>
<body class="h-full overflow-hidden bg-black font-sans text-white antialiased">
    <div id="layar" class="vt-layar" data-layar
        data-sumber="<?= esc($sumber, 'attr') ?>"
        data-segar="<?= (int) $segar ?>"
        data-awal="<?= esc((string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'attr') ?>"<?= $atribut ?>>
        <h1 class="sr-only"><?= esc(($data['judul'] ?? 'Papan hasil') . ' – ' . $data['acara']['nama']) ?></h1>
        <?php // Kerangka (F9-17) selama modul `layar.js` dimuat; dibuang skrip begitu slide tersusun. ?>
        <div class="vt-slide" data-latar-bawaan="<?= ($data['latar'] ?? 'oranye') === 'biru' ? 'biru' : 'oranye' ?>" role="status" data-kerangka-layar>
            <span class="sr-only">Memuat papan hasil…</span>
            <div class="vt-tabel" aria-hidden="true">
                <?php for ($i = 0; $i < 8; $i++) : ?>
                    <div class="vt-bilah"></div>
                <?php endfor ?>
            </div>
        </div>
        <noscript>
            <p class="relative z-10 p-8 text-2xl font-semibold">Papan hasil memerlukan JavaScript. Hasil lengkap ada di <a class="underline" href="<?= site_url('hasil') ?>"><?= esc(site_url('hasil')) ?></a>.</p>
        </noscript>
    </div>

    <?php if (empty($pratinjau)) : ?>
        <?php // Panah kecil sebelum/sesudah di pojok kanan bawah semua layar (F17-43, K370): tipis, agak transparan. ?>
        <nav class="vt-panah" aria-label="Pindah slide" data-panah-layar>
            <button type="button" data-panah="sebelum" aria-label="Slide sebelumnya" title="Sebelumnya (panah kiri)">
                <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="m15 18-6-6 6-6"/></svg>
            </button>
            <button type="button" data-panah="sesudah" aria-label="Slide berikutnya" title="Berikutnya (panah kanan)">
                <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="m9 18 6-6-6-6"/></svg>
            </button>
        </nav>
        <button type="button" data-layar-penuh
            class="fixed end-3 top-3 z-30 hidden size-11 items-center justify-center rounded-lg bg-primary-900/80 text-white ring-1 ring-white/30 transition-opacity hover:bg-primary-800 focus:outline-none focus:ring-4 focus:ring-white/60"
            aria-label="Layar penuh" title="Layar penuh (F)">
            <?= ikon('maximize', 'size-6', null) ?>
            <?= ikon('minimize', 'hidden size-6', null) ?>
        </button>
    <?php endif ?>

    <script type="module" src="<?= aset('js/layar.js') ?>"></script>
</body>
</html>
