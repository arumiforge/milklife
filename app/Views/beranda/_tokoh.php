<?php
/**
 * Bagian "Our Athletes" halaman depan (`#atlet`, F10-10, F13-09 K228): judul
 * editorial Inggris dengan sorot kuas G10-11 dan keterangan Indonesia (K153),
 * gelembung atlet acak, angka ringkas, dan tokoh anime G10-01.
 *
 * Gelembung (`data-gelembung-atlet`, F13-09): paling banyak 12 atlet acak dari
 * `GelembungAtlet` (pendaftaran terverifikasi, bukan Tidak ikut), masing-masing
 * avatar `komponen('avatar')`, nama, sekolah, kelompok umur, dan satu nomor
 * lomba. Tanpa JavaScript atau saat pengunjung memilih kurangi gerak, beberapa
 * gelembung pertama tampil diam; `aset/js/gelembung-atlet.js` menggantinya
 * bergantian dengan tombol Jeda. Gelembung hanya tampil selama halaman Peserta
 * dinyalakan, karena nama atlet baru dibuka untuk umum di sana.
 *
 * Angka ringkas (`data-ringkas-atlet`): atlet, sekolah, dan nomor lomba, dengan
 * tautan ke Peserta bila halamannya menyala.
 *
 * Tokoh G10-01 di `public/aset/gambar/tokoh/` (bila berkasnya ada):
 * - Layar md ke atas: lembar tokoh `tokoh/lembar-tokoh.webp` (lima tokoh berjajar).
 * - Ponsel: dua tokoh tunggal `tokoh/tokoh-*.webp` berdampingan (urutan pilihan A, C,
 *   lalu B, D, E bila ada yang belum ada). Gambar yang `hidden` di satu ukuran
 *   tidak diunduh peramban karena semuanya `loading="lazy"` (di bawah lipatan).
 * - Hanya lembar yang ada: lembar tampil di semua ukuran; hanya tokoh tunggal yang
 *   ada: tokoh tunggal tampil di semua ukuran.
 *
 * Tanpa berkas tokoh dan tanpa atlet terverifikasi, bagian ini tidak ditulis (K41).
 *
 * Penanda uji: `data-tokoh-lembar`, `data-tokoh-tunggal`, `data-gelembung-atlet`,
 * `data-gelembung`, `data-ringkas-atlet`.
 *
 * @var array{atlet: list<array{nama: string, sekolah: string, kelompok_umur: string, jenis_kelamin: string, nomor: string}>, jumlah: array{atlet: int, sekolah: int, nomor: int}, peserta: string|null}|null $atlet `IsiHalamanDepan::gelembungAtlet()`
 */

$atlet ??= null;

// Tokoh G10-01 (brief `desain/tugas/G10-01-lembar-tokoh.md`) dan teks alternatifnya.
$tokohTunggal = [
    'a' => 'Siswi SD berkaus biru sedang berlari',
    'c' => 'Siswa SMA berkaus oranye menolak peluru',
    'b' => 'Siswi SMP berjilbab olahraga melayang di lompat jauh',
    'd' => 'Siswa SD berkaus biru muda bersiap start jongkok',
    'e' => 'Panitia bertopi memegang stopwatch dan papan klip',
];

$tunggal = [];
foreach ($tokohTunggal as $kode => $alt) {
    if (count($tunggal) === 2) {
        break;
    }
    if (ada_gambar('tokoh/tokoh-' . $kode . '.webp')) {
        $tunggal[$kode] = $alt;
    }
}

$adaLembar = ada_gambar('tokoh/lembar-tokoh.webp');
$adaTokoh  = $adaLembar || $tunggal !== [];
$gelembung = $atlet['atlet'] ?? [];

if (! $adaTokoh && $atlet === null) {
    return;
}

$kelasLembar  = $tunggal === [] ? 'block' : 'hidden md:block';
$kelasTunggal = $adaLembar ? 'md:hidden' : '';
// Lembar 2:1 dibatasi lebarnya supaya tidak setinggi layar; dua tokoh tunggal di layar lebar juga.
$kelasBingkai = $adaLembar ? 'md:mx-auto md:max-w-4xl' : 'mx-auto max-w-2xl';
$format       = static fn (int $n): string => number_format($n, 0, ',', '.');
?>
<section id="atlet" class="tekstur-kertas scroll-mt-20" aria-labelledby="judul-atlet" data-bagian-tokoh>
    <div class="mx-auto max-w-screen-xl px-4 py-12 sm:py-16">
        <p class="judul-tampilan" lang="en" aria-hidden="true" data-judul-inggris>Our <span class="sorot-kuas">Athletes</span></p>
        <h2 id="judul-atlet" class="judul-keterangan mt-2">Kenalan dengan para atlet</h2>
        <p class="mt-3 max-w-3xl text-lg text-gray-700">Dari SD sampai SMA, setiap anak punya nomor lomba yang pas: lari, lompat, dan lempar. Panitia siap mendampingi di lintasan.</p>

        <?php if ($gelembung !== []) : ?>
            <div class="mt-8" data-gelembung-atlet-wadah>
                <div class="flex min-h-11 items-center justify-between gap-3">
                    <p class="text-sm font-semibold text-gray-700">Sebagian atlet yang ikut, dipilih acak</p>
                    <?php // Tombol Jeda baru tampil saat gelembung bergantian (aset/js/gelembung-atlet.js). ?>
                    <button type="button" class="inline-flex min-h-11 shrink-0 items-center gap-2 rounded-lg border border-gray-300 bg-white px-3 text-sm font-semibold text-gray-800 hover:bg-gray-50 hover:text-primary-800 focus:outline-none focus-visible:ring-4 focus-visible:ring-primary-300" aria-pressed="false" hidden data-gelembung-jeda>
                        <span class="inline-flex items-center gap-2" data-ikon-jeda><?= ikon('pause', 'size-4') ?>Jeda</span>
                        <span class="inline-flex items-center gap-2" hidden data-ikon-lanjut><?= ikon('play', 'size-4') ?>Putar lagi</span>
                    </button>
                </div>
                <ul class="gelembung-atlet mt-4 grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-6" aria-label="Sebagian atlet yang ikut" data-gelembung-atlet>
                    <?php foreach ($gelembung as $i => $a) : ?>
                        <li class="gelembung" data-gelembung="<?= $i ?>">
                            <?= komponen('avatar', ['nama' => $a['nama'], 'ku' => $a['kelompok_umur'], 'jenis_kelamin' => $a['jenis_kelamin'], 'ukuran' => 'besar']) ?>
                            <span class="mt-3 line-clamp-2 break-words font-bold leading-snug text-gray-900" data-gelembung-nama><?= esc($a['nama']) ?></span>
                            <span class="mt-1 line-clamp-2 break-words text-sm leading-snug text-gray-600" data-gelembung-sekolah><?= esc($a['sekolah']) ?></span>
                            <span class="mt-auto flex flex-wrap items-center justify-center gap-1.5 pt-3">
                                <span class="rounded-full bg-primary-100 px-2.5 py-0.5 text-xs font-bold text-primary-800" data-gelembung-ku><?= esc($a['kelompok_umur']) ?></span>
                                <?php if ($a['nomor'] !== '') : ?>
                                    <span class="rounded-full bg-oranye-100 px-2.5 py-0.5 text-xs font-semibold text-oranye-800" data-gelembung-nomor><?= esc($a['nomor']) ?></span>
                                <?php endif ?>
                            </span>
                        </li>
                    <?php endforeach ?>
                </ul>
            </div>
        <?php endif ?>

        <?php if ($atlet !== null) : ?>
            <div class="mt-8 flex flex-col gap-5 rounded-2xl border border-gray-200 bg-white/90 p-5 shadow-lembut sm:flex-row sm:items-center sm:justify-between sm:p-6" data-ringkas-atlet>
                <dl class="grid grid-cols-3 gap-4 text-center sm:flex sm:gap-10 sm:text-start">
                    <?php foreach (['atlet' => 'atlet', 'sekolah' => 'sekolah', 'nomor' => 'nomor lomba'] as $kunci => $label) : ?>
                        <div class="flex flex-col-reverse">
                            <dt class="text-sm font-semibold text-gray-600"><?= $label ?></dt>
                            <dd class="font-tampilan text-4xl font-extrabold leading-none text-primary-900 sm:text-5xl" data-ringkas="<?= $kunci ?>"><?= $format($atlet['jumlah'][$kunci]) ?></dd>
                        </div>
                    <?php endforeach ?>
                </dl>
                <?php if ($atlet['peserta'] !== null) : ?>
                    <?= komponen('tombol', ['label' => 'Lihat semua peserta', 'href' => $atlet['peserta'], 'varian' => 'kedua', 'ikon' => 'arrow-right', 'ikonKanan' => true, 'kelas' => 'shrink-0', 'atribut' => ['data-tautan-peserta' => true]]) ?>
                <?php endif ?>
            </div>
        <?php endif ?>

        <?php if ($adaTokoh) : ?>
            <div class="bingkai-foto mt-8 <?= $kelasBingkai ?>">
                <div class="bg-linear-to-b from-langit-100 to-white px-3 pt-4 sm:px-6 sm:pt-6">
                    <?php if ($adaLembar) : ?>
                        <?= gambar_opsional('tokoh/lembar-tokoh.webp', [
                            'class'             => $kelasLembar . ' h-auto w-full select-none',
                            'alt'               => 'Lima tokoh MilkLife Athletics Challenge berdiri berjajar: siswi SD berkuncir kuda, siswi SMP berjilbab olahraga, siswa SMA berkaus oranye, siswa SD berambut ikal, dan panitia bertopi dengan papan klip',
                            'data-tokoh-lembar' => true,
                        ]) ?>
                    <?php endif ?>
                    <?php if ($tunggal !== []) : ?>
                        <div class="<?= $kelasTunggal ?> grid grid-cols-2 items-end gap-2 sm:gap-4" data-tokoh-tunggal>
                            <?php foreach ($tunggal as $kode => $alt) : ?>
                                <?= gambar_opsional('tokoh/tokoh-' . $kode . '.webp', ['class' => 'h-auto w-full select-none', 'alt' => $alt]) ?>
                            <?php endforeach ?>
                        </div>
                    <?php endif ?>
                </div>
            </div>
        <?php endif ?>
    </div>
</section>
