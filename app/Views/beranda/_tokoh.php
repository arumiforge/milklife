<?php
/**
 * Bagian "Our Athletes" halaman depan (`#atlet`, F10-10, F13-09, F14-06): judul
 * editorial Inggris dengan sorot kuas G10-11 dan keterangan Indonesia (K153),
 * kartu atlet acak yang bergeser, angka ringkas, dan tokoh anime G10-01.
 *
 * Kartu atlet (`data-atlet-berjalan`, F14-06, K245): paling banyak 40 atlet
 * acak dari `GelembungAtlet` (pendaftaran terverifikasi, bukan Tidak ikut)
 * dalam dua baris (`GelembungAtlet::bagiBaris()`). Kartu mendatar lebar tetap:
 * avatar `komponen('avatar')` di kiri, lalu nama (satu baris), sekolah, dan
 * baris bawah berisi lencana KU dengan satu nomor lomba di kanannya. Kartu
 * menaut ke halaman Peserta dengan pencarian nama atlet itu.
 *
 * - Dua baris (`data-atlet-berjalan-baris`, 6 atlet atau lebih): isi tiap
 *   baris ditulis dua kali; salinan kedua (`data-atlet-berjalan-salinan`)
 *   `aria-hidden` dan `inert`. `aset/js/atlet-berjalan.js` menjalankan gerak
 *   CSS tanpa akhir, baris atas ke kiri dan baris bawah ke kanan (`data-arah`),
 *   dan memasang ketuk untuk menjeda per baris (K238, `ketuk-jeda.js`).
 *   Tanpa skrip atau saat kurangi gerak, kartu diam dan bisa digulir mendatar.
 * - Kurang dari 6 atlet: satu baris diam (`data-atlet-diam`), tanpa skrip.
 *
 * Kartu hanya tampil selama halaman Peserta dinyalakan, karena nama atlet
 * baru dibuka untuk umum di sana. Tanpa tombol (K230).
 *
 * Satu baris angka (`data-ringkas-atlet`, K302 butir 3, menggantikan blok biru
 * tua "Sudah bergabung" `#angka`): atlet, sekolah, kabupaten/kota, dan nomor
 * lomba, lalu atlet per kelompok umur (`data-angka-ku`), angka `tabular-nums`,
 * dengan tautan ke Peserta bila halamannya menyala. Atlet, sekolah, dan nomor
 * dari `$atlet['jumlah']`; kabupaten/kota dan per kelompok umur dari
 * `IsiHalamanDepan::angkaAcara()`. Semuanya hanya pendaftaran terverifikasi
 * (K225). Tanpa atlet terverifikasi baris ini tidak ditulis.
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
 * Penanda uji: `data-tokoh-lembar`, `data-tokoh-tunggal`, `data-atlet-berjalan`,
 * `data-atlet-berjalan-baris`, `data-atlet-diam`, `data-kartu-atlet`, `data-kartu-nama`,
 * `data-kartu-sekolah`, `data-kartu-ku`, `data-kartu-nomor`, `data-ringkas-atlet`.
 *
 * @var array{baris: list<list<array{nama: string, sekolah: string, kelompok_umur: string, jenis_kelamin: string, nomor: string}>>, jumlah: array{atlet: int, sekolah: int, nomor: int}, peserta: string|null}|null $atlet `IsiHalamanDepan::gelembungAtlet()`
 * @var array{atlet: int, sekolah: int, kabupaten: int, kelompok_umur: list<array{nama: string, atlet: int}>}|null                                                                $angka `IsiHalamanDepan::angkaAcara()`
 */

$atlet ??= null;
$angka ??= null;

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
$baris     = $atlet['baris'] ?? [];
$bergeser  = count($baris) > 1;
$peserta   = $atlet['peserta'] ?? null;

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
    <div class="mx-auto max-w-screen-xl px-4 pt-12 sm:pt-16">
        <p class="judul-tampilan" lang="en" aria-hidden="true" data-judul-inggris>Our <span class="sorot-kuas">Athletes</span></p>
        <h2 id="judul-atlet" class="judul-keterangan mt-2">Kenalan dengan para atlet</h2>
        <?php if ($baris !== []) : ?>
            <p class="mt-3 max-w-3xl text-lg text-gray-700">Sebagian atlet yang sudah terverifikasi, dari SD sampai SMA, dengan nomor lomba masing-masing: lari, lompat, dan lempar.</p>
        <?php else : ?>
            <p class="mt-3 max-w-3xl text-lg text-gray-700">Dari SD sampai SMA, setiap anak punya nomor lomba yang pas: lari, lompat, dan lempar. Panitia siap mendampingi di lintasan.</p>
        <?php endif ?>
    </div>

    <?php if ($baris !== []) : ?>
        <div class="mt-6 space-y-2 sm:mt-8" data-atlet-berjalan>
            <?php foreach ($baris as $i => $isi) : ?>
                <?php
                ob_start();

                foreach ($isi as $a) :
                    // Pencarian nama atlet itu di halaman Peserta (kartu hanya ada selama halaman itu menyala).
                    $tautan = ($peserta ?? site_url('peserta')) . '?' . http_build_query(['q' => $a['nama']]);
                    ?>
                    <li class="kartu-atlet-berjalan" data-kartu-atlet>
                        <a href="<?= esc($tautan, 'attr') ?>" class="kartu-atlet-berjalan-isi">
                            <?= komponen('avatar', ['nama' => $a['nama'], 'ku' => $a['kelompok_umur'], 'jenis_kelamin' => $a['jenis_kelamin'], 'ukuran' => 'besar']) ?>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate font-bold leading-snug text-gray-900" data-kartu-nama><?= esc($a['nama']) ?></span>
                                <span class="block truncate text-sm leading-snug text-gray-600" data-kartu-sekolah><?= esc($a['sekolah']) ?></span>
                                <span class="mt-1.5 flex min-w-0 items-center gap-2">
                                    <?= komponen('lencana', ['label' => $a['kelompok_umur'], 'kelas' => 'shrink-0', 'atribut' => ['data-kartu-ku' => true]]) ?>
                                    <?php if ($a['nomor'] !== '') : ?>
                                        <span class="min-w-0 truncate text-xs font-semibold text-oranye-700" data-kartu-nomor><?= esc($a['nomor']) ?></span>
                                    <?php endif ?>
                                </span>
                            </span>
                        </a>
                    </li>
                <?php endforeach;

                $kartu = (string) ob_get_clean();
                $label = 'Sebagian atlet yang ikut' . ($bergeser ? ', baris ' . ($i + 1) : '');
                ?>
                <?php if ($bergeser) : ?>
                    <div class="atlet-berjalan-baris relative" data-atlet-berjalan-baris data-arah="<?= $i === 0 ? 'kiri' : 'kanan' ?>">
                        <div class="atlet-berjalan-jendela">
                            <div class="atlet-berjalan-jalur" data-atlet-berjalan-jalur>
                                <ul class="atlet-berjalan-kelompok" aria-label="<?= esc($label, 'attr') ?>" data-atlet-berjalan-asli><?= $kartu ?></ul>
                                <ul class="atlet-berjalan-kelompok" aria-hidden="true" inert data-atlet-berjalan-salinan><?= $kartu ?></ul>
                            </div>
                        </div>
                    </div>
                <?php else : ?>
                    <div class="atlet-berjalan-baris" data-atlet-diam>
                        <div class="atlet-berjalan-jendela">
                            <div class="atlet-berjalan-jalur">
                                <ul class="atlet-berjalan-kelompok" aria-label="<?= esc($label, 'attr') ?>"><?= $kartu ?></ul>
                            </div>
                        </div>
                    </div>
                <?php endif ?>
            <?php endforeach ?>
        </div>
    <?php endif ?>

    <div class="mx-auto max-w-screen-xl px-4 pb-12 sm:pb-16">
        <?php if ($atlet !== null) : ?>
            <?php
            $ringkas = [
                'atlet'     => ['atlet', $atlet['jumlah']['atlet']],
                'sekolah'   => ['sekolah', $atlet['jumlah']['sekolah']],
                'kabupaten' => ['kabupaten/kota', $angka['kabupaten'] ?? 0],
                'nomor'     => ['nomor lomba', $atlet['jumlah']['nomor']],
            ];

            // Kabupaten/kota hanya ditulis bila ada yang terisi.
            if ($ringkas['kabupaten'][1] === 0) {
                unset($ringkas['kabupaten']);
            }
            $perKu = $angka['kelompok_umur'] ?? [];
            ?>
            <?php // Permukaan biru besar bergradasi (K311); teks sekunder primary-100 supaya AA di ujung terang. ?>
            <div class="latar-gradasi-biru mt-8 rounded-2xl p-5 text-white shadow-lembut sm:p-6" data-ringkas-atlet>
                <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                    <dl class="grid grid-cols-2 gap-4 text-center sm:flex sm:flex-wrap sm:gap-x-10 sm:text-start">
                        <?php foreach ($ringkas as $kunci => [$label, $nilai]) : ?>
                            <div class="flex flex-col-reverse">
                                <dt class="text-sm font-semibold text-primary-100"><?= $label ?></dt>
                                <dd class="font-tampilan text-4xl font-extrabold leading-none tabular-nums text-white sm:text-5xl" data-ringkas="<?= $kunci ?>"><?= $format($nilai) ?></dd>
                            </div>
                        <?php endforeach ?>
                    </dl>
                    <?php if ($atlet['peserta'] !== null) : ?>
                        <?= komponen('tombol', ['label' => 'Lihat semua peserta', 'href' => $atlet['peserta'], 'varian' => 'kedua', 'ikon' => 'arrow-right', 'ikonKanan' => true, 'kelas' => 'shrink-0 self-start lg:self-center', 'atribut' => ['data-tautan-peserta' => true]]) ?>
                    <?php endif ?>
                </div>
                <?php if ($perKu !== []) : ?>
                    <ul class="mt-5 flex flex-wrap gap-2 border-t border-white/15 pt-4" aria-label="Atlet per kelompok umur" data-angka-ku>
                        <?php foreach ($perKu as $ku) : ?>
                            <li class="inline-flex items-baseline gap-1.5 rounded-full bg-primary-950/35 px-3 py-1 text-sm text-primary-100">
                                <span class="font-bold text-white"><?= esc($ku['nama']) ?></span>
                                <span class="font-bold tabular-nums text-oranye-200"><?= $format($ku['atlet']) ?></span>
                                <span>atlet</span>
                            </li>
                        <?php endforeach ?>
                    </ul>
                <?php endif ?>
                <?= view('seri/_keterangan', ['nada' => 'terang', 'kelas' => 'mt-2', 'isi' => '<p>Angka ini hanya menghitung pendaftaran yang sudah terverifikasi.</p>'], ['saveData' => false]) ?>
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
