<?php
/**
 * Bagian pembuka halaman depan (`#pembuka`, K81; pembuka tenang F15-40,
 * K307 butir 1, K314): judul, satu kalimat, dua tombol, kolase foto, pita
 * fakta, lalu deret kartu kelompok umur. Mockup yang disetujui (K312):
 * `desain/referensi/mockup-k305-k310/mockup-beranda-desktop.webp`,
 * `mockup-beranda-ponsel.webp`, dan `mockup-kolase-urutan-ganti.webp`.
 *
 * - Latar putih berkisi abu-abu sangat tipis (`.pembuka-kisi`, garis
 *   `#f1f5f9` tiap 48 px). Selama pembuka paling atas dan tanpa teks
 *   berjalan, kisinya naik ke belakang kepala `fixed` (`.pembuka-tenang`),
 *   jadi ruang atas pas dengan tinggi kepala.
 * - Layar lebar dua kolom (kiri 1,05fr teks, kanan 1fr kolase, jarak 48 px);
 *   ponsel kolase di atas, lalu teks dan tombol bersusun selebar layar.
 * - Tanpa art Codex (K314): tanpa latar hero kiri, sapuan, garis kecepatan,
 *   pita, tokoh cadangan, adegan Three.js, logo watermark, dan logo di kanan
 *   judul ponsel. Tombol kuas utama tetap (K300 butir 1).
 * - Judul dari pengaturan, huruf besar Barlow Condensed 800; tiap kalimat
 *   (atau tiap kata bila hanya satu kalimat pendek) satu baris dan baris
 *   terakhir oranye (K83, K86). Bila kosong, nama acara menjadi judul.
 *   Satu-satunya `<h1>` halaman ada di sini (`#judul-acara`).
 * - Tombol (`IsiHalamanDepan::tombol()`, aturan `TombolMenuPublik`, K319):
 *   kuas utama Daftar (buka), Cek Jadwal (masa lomba), atau Cek Pendaftaran
 *   (tutup), lalu Lihat jadwal lomba (atau Hasil bila sakelar hasil di atas
 *   menyala); bisa ditimpa admin. Tanpa lencana tanggal di atas judul dan tanpa
 *   baris keadaan di bawah tombol: tanggal, tempat, dan keadaan hanya di pita
 *   fakta, jadi tidak ada yang tertulis dua kali.
 * - Kolase (`#carousel-beranda`, `data-kolase`): empat kotak berpotongan
 *   miring (`.kolase-4`), tiga kotak bila foto tiga (`.kolase-3`), atau satu
 *   foto (`.kolase-1`) bila foto satu atau dua. Foto berikutnya menunggu di
 *   `<template data-kolase-cadangan>`, jadi baru diunduh saat dipakai.
 *   `aset/js/carousel-beranda.js` mengganti satu kotak tiap 3 detik dengan
 *   pudar halus, urutan kotak 2, 4, 1, 3; foto yang sedang tampil tidak
 *   dipakai kotak lain; berhenti saat kurangi gerak, ditunjuk, difokus, atau
 *   diketuk (K238). Keterangan foto tersembunyi dan muncul saat ditunjuk,
 *   difokus, atau disentuh; pembaca layar membacanya dari `alt`. Selama foto
 *   dimuat, latarnya warna rata-rata foto (`warna`, F9-17), digambar sebagai
 *   `<svg>` karena CSP menolak `style`. Bila carousel kosong, gambar kepala
 *   dari pengaturan yang tampil; bila itu pun belum ada, kolom kolase tidak
 *   ditulis dan teks berdiri satu kolom (K314 butir 2).
 * - Pita fakta satu kotak bergaris tipis bersekat (`data-pembuka-info`):
 *   Hari lomba, Lokasi (menaut ke `#lokasi` bila peta tampil), dan
 *   Pendaftaran (Dibuka sampai tanggal; Ditutup abu-abu). Kalimat lengkap
 *   keadaan tetap untuk pembaca layar.
 * - Mode arsip (F15-03, K260 butir 4): ucapan terima kasih
 *   (`data-sorot-arsip`, `data-ucapan-arsip`) menggantikan kalimat; tombol
 *   menjadi tautan Hasil, Klasemen, Galeri, dan Ringkasan
 *   (`IsiHalamanDepan::tombolArsip()`); pita fakta menulis "Lomba / Selesai".
 * - Teks admin di-escape; baris baru di dalam paragraf menjadi `<br>`.
 *
 * Kartu KU (F11-12, F11-15, K175, K179, K180, tidak diubah F15-40): angka
 * besar berisian gradien (`.isian-ku-<1–5>`) atau tekstur G11-01
 * (`ku/ku-<n>-isian.webp`), art G11-01 (`ku/ku-<n>-art.webp`) sebagai latar
 * pudar kartu, di atas latar lintasan selebar halaman (K307 butir 2).
 *
 * Penanda untuk uji dan skrip memakai atribut `data-*`, bukan kelas.
 *
 * @var array{nama: string, seri_tahun: string, tempat: string, tanggal: string}                              $acara
 * @var array<string, mixed>                                                                                   $tampilan     lihat IsiHalamanDepan::tampilan()
 * @var App\Libraries\BukaTutupPendaftaran                                                                     $bukaTutup
 * @var list<array{kunci: string, label: string, alamat: string|null, utama: bool, keterangan?: string|null}> $tombol
 * @var list<array{id: int, nama: string, nomor_individu: list<mixed>, nomor_beregu: list<mixed>}>             $kelompokUmur
 * @var list<array{alamat: string, keterangan: string, ukuran: array{lebar: int, tinggi: int}|null, warna?: string|null, srcset?: string|null}> $carousel
 * @var string|null                                                                                            $ucapanArsip  ucapan terima kasih mode arsip (HTML aman), null bila mati
 */

use App\Libraries\BukaTutupPendaftaran;
use App\Libraries\InfoPeserta;
use App\Libraries\KelasTombol;
use App\Libraries\ModeArsip;
use App\Libraries\PetaLokasi;

$keadaan = $bukaTutup->keadaan();
$batas   = $bukaTutup->batas();
$ditutup = $keadaan === BukaTutupPendaftaran::DITUTUP;
// Mode arsip (F15-03): ucapan terima kasih menggantikan kalimat pembuka.
$ucapanArsip ??= null;
$arsip       = $ucapanArsip !== null && $bukaTutup->arsip();

// Fakta ketiga di pita: label dan nilai menurut keadaan (K82, K230).
[$labelKeadaan, $nilaiKeadaan] = match (true) {
    $arsip                                       => $bukaTutup->ringkas(),
    $keadaan === BukaTutupPendaftaran::TERBUKA      => ['Pendaftaran', 'Dibuka sampai ' . tanggal_id($batas)],
    $keadaan === BukaTutupPendaftaran::BELUM_DIBUKA => ['Pendaftaran', 'Dibuka ' . tanggal_id($batas)],
    $ditutup                                     => ['Pendaftaran', 'Ditutup'],
    default                                      => ['Pendaftaran', 'Segera dibuka'],
};
$adaPeta = PetaLokasi::embed() !== '';

// Judul per kalimat; judul satu kalimat paling banyak 4 kata per kata (K83, K86).
$kalimatJudul = preg_split('/(?<=[.!?])\s+/u', $tampilan['judul'], -1, PREG_SPLIT_NO_EMPTY) ?: [];
$kataJudul    = count($kalimatJudul) === 1 ? (preg_split('/\s+/u', $kalimatJudul[0], -1, PREG_SPLIT_NO_EMPTY) ?: []) : [];
if (count($kataJudul) > 1 && count($kataJudul) <= 4) {
    $kalimatJudul = $kataJudul;
}
if ($kalimatJudul === []) {
    $kalimatJudul = [$acara['nama']];
}

// Foto pembuka: carousel, atau gambar kepala bila carousel kosong.
$foto = $carousel;
if ($foto === [] && $tampilan['gambar_kepala'] !== null) {
    $foto = [['alamat' => $tampilan['gambar_kepala'], 'keterangan' => 'Gambar kepala ' . $acara['nama'], 'ukuran' => $tampilan['ukuran']['gambar_kepala'] ?? null]];
}
// Kotak kolase: 4 bila foto 4 atau lebih, 3 bila tiga, selain itu 1.
$jumlahKotak   = count($foto) >= 4 ? 4 : (count($foto) === 3 ? 3 : 1);
$putar         = count($foto) > $jumlahKotak;
$adaKeterangan = array_filter($foto, static fn (array $f): bool => $f['keterangan'] !== '') !== [];

// Latar deret kartu KU selebar halaman, juga di ponsel (K307 butir 2).
$latarLintasan = gambar_opsional('beranda/latar-lintasan.webp', ['class' => 'pointer-events-none absolute inset-0 -z-10 size-full select-none object-cover', 'data-hiasan' => 'latar-lintasan']);

$ukuranAtribut = static fn (?array $ukuran): string => $ukuran === null ? '' : ' width="' . (int) $ukuran['lebar'] . '" height="' . (int) $ukuran['tinggi'] . '"';

/** Satu foto kolase: `<figure>` berisi latar warna, gambar, dan keterangan tersembunyi. */
$figurFoto = static function (array $f, int $i, bool $utama) use ($ukuranAtribut): string {
    $alt   = $f['keterangan'] !== '' ? $f['keterangan'] : 'Foto acara ' . ($i + 1);
    $latar = preg_match('/^#[0-9a-f]{6}$/D', (string) ($f['warna'] ?? '')) === 1
        ? '<svg class="absolute inset-0 size-full" viewBox="0 0 1 1" preserveAspectRatio="none" aria-hidden="true" focusable="false" data-latar-foto><rect width="1" height="1" fill="' . $f['warna'] . '"/></svg>'
        : '';
    $srcset = ($f['srcset'] ?? null) !== null ? ' srcset="' . esc($f['srcset'], 'attr') . '" sizes="(min-width: 1024px) 34vw, 70vw"' : '';
    // Keterangan sama dengan alt, jadi disembunyikan dari pembaca layar supaya tidak terbaca dua kali.
    $keterangan = $f['keterangan'] !== '' ? '<figcaption class="kolase-keterangan" aria-hidden="true" data-keterangan-foto>' . esc($f['keterangan']) . '</figcaption>' : '';

    return '<figure class="kolase-foto-isi" data-foto-pembuka="' . $i . '">' . $latar
        . '<img src="' . esc($f['alamat'], 'attr') . '"' . $srcset . ' alt="' . esc($alt, 'attr') . '" class="absolute inset-0 size-full object-cover"' . $ukuranAtribut($f['ukuran']) . ' decoding="async"' . ($utama ? ' fetchpriority="high"' : '') . '>'
        . $keterangan . '</figure>';
};

/** Nama kelompok umur dipisah bila admin menambah julukan dalam kurung: "KU 8 (Julukan)" → ["KU 8", "Julukan"]; "KU 8" → ["KU 8", ""]. */
$pisahNama = static fn (string $nama): array => preg_match('/^(.*?)\s*\((.+)\)\s*$/u', $nama, $c) === 1 ? [$c[1], $c[2]] : [$nama, ''];

$labelFakta = 'text-sm font-medium text-gray-600';
$nilaiFakta = 'mt-1 font-tampilan text-[1.625rem] font-extrabold uppercase leading-none tracking-tight sm:text-[1.75rem]';
?>
<section id="pembuka" class="pembuka-tenang relative" aria-labelledby="judul-acara"<?= $foto !== [] ? ' data-pembuka-foto="' . count($foto) . '"' : '' ?>>
    <div class="pembuka-kisi text-primary-900" data-pembuka-hero>
        <div class="mx-auto max-w-screen-xl px-4 pb-10 pt-6 sm:pt-10 lg:pb-12 lg:pt-16">
            <div class="<?= $foto !== [] ? 'grid items-center gap-8 lg:grid-cols-[1.05fr_1fr] lg:gap-12' : 'max-w-3xl py-6 lg:py-10' ?>">
                <div class="flex min-w-0 flex-col gap-5 sm:gap-6" data-pembuka-teks-kolom>
                    <h1 id="judul-acara" class="font-tampilan text-[2.875rem] font-extrabold uppercase leading-[0.92] tracking-tight text-primary-900 sm:text-6xl lg:text-[4.75rem]">
                        <?php foreach ($kalimatJudul as $i => $kalimat) : ?>
                            <?php $sorot = $i === count($kalimatJudul) - 1 && $i > 0; ?>
                            <span class="block<?= $sorot ? ' text-oranye-600' : '' ?>"<?= $sorot ? ' data-judul-sorot' : '' ?>><?= esc($kalimat) ?></span>
                        <?php endforeach ?>
                    </h1>

                    <?php if ($arsip) : ?>
                        <div class="max-w-xl" data-sorot-arsip>
                            <p class="font-tampilan text-2xl font-extrabold uppercase leading-none text-primary-900 sm:text-3xl"><?= esc(ModeArsip::judul()) ?></p>
                            <div class="mt-3 space-y-2 break-words text-base text-gray-700 sm:text-lg [&_a]:font-semibold [&_a]:text-primary-700 [&_a]:underline [&_li]:ms-5 [&_ol]:list-decimal [&_strong]:text-gray-900 [&_ul]:list-disc" data-ucapan-arsip><?= $ucapanArsip ?></div>
                        </div>
                    <?php elseif ($tampilan['teks'] !== []) : ?>
                        <div class="max-w-xl space-y-2 text-base text-gray-700 sm:text-lg" data-pembuka-teks>
                            <?php foreach ($tampilan['teks'] as $paragraf) : ?>
                                <p><?= nl2br(esc($paragraf), false) ?></p>
                            <?php endforeach ?>
                        </div>
                    <?php endif ?>

                    <nav class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center" aria-label="<?= $arsip ? 'Arsip lomba' : ($ditutup ? 'Setelah pendaftaran ditutup' : 'Pendaftaran') ?>" data-tombol-utama>
                        <?php foreach ($tombol as $butir) : ?>
                            <?php
                            // Satu-satunya tempat sapuan kuas (K300 butir 1): tombol utama oranye bergaya kuas, tetap
                            // berlatar penuh bila gambar kuas gagal (K226). Tombol lain putih bergaris tipis.
                            $kelas = 'inline-flex min-h-14 items-center justify-center gap-2 rounded-[10px] px-6 py-3 text-lg font-bold transition-colors focus:outline-none focus:ring-4 '
                                . ($butir['utama'] ? KelasTombol::ORANYE . ' ' . KelasTombol::KUAS : 'border border-gray-200 bg-white text-primary-900 shadow-sm hover:bg-gray-50 focus:ring-primary-200');
                            $ikonTombol = match ($butir['kunci']) {
                                'cek'        => ikon('search'),
                                'cek-jadwal' => ikon('calendar-search'),
                                'jadwal'     => ikon('calendar-days'),
                                'tahap'      => ikon('arrow-down'),
                                'hasil'      => ikon('trophy'),
                                'klasemen'   => ikon('award'),
                                'galeri'     => ikon('images'),
                                'ringkasan'  => ikon('chart-column'),
                                default      => ikon('arrow-right'),
                            };
                            ?>
                            <?php if ($butir['alamat'] === null) : ?>
                                <a class="<?= $kelas ?> cursor-not-allowed opacity-70" role="link" aria-disabled="true" data-tombol="<?= esc($butir['kunci'], 'attr') ?>"<?= $butir['utama'] ? ' data-utama' : '' ?>>
                                    <?= esc($butir['label']) ?>
                                    <span class="rounded-md bg-white/15 px-2 py-0.5 text-xs font-semibold uppercase"><?= esc($butir['keterangan'] ?? 'Segera') ?></span>
                                </a>
                            <?php else : ?>
                                <a class="<?= $kelas ?>" href="<?= str_starts_with($butir['alamat'], '#') ? esc($butir['alamat'], 'attr') : site_url($butir['alamat']) ?>" data-tombol="<?= esc($butir['kunci'], 'attr') ?>"<?= $butir['utama'] ? ' data-utama' : '' ?>><?= $butir['kunci'] === 'pendaftaran' ? esc($butir['label']) . $ikonTombol : $ikonTombol . esc($butir['label']) ?></a>
                            <?php endif ?>
                        <?php endforeach ?>
                    </nav>
                </div>

                <?php if ($foto !== []) : ?>
                    <?php
                    // Kolase di kanan (layar lebar) atau di atas judul (ponsel). Urutan kotak berganti: 2, 4, 1, 3.
                    $urutanGanti = [4 => '1,3,0,2', 3 => '1,2,0', 1 => '0'][$jumlahKotak];
                    ?>
                    <div class="order-first min-w-0 lg:order-last">
                        <div id="carousel-beranda" class="kolase-foto kolase-<?= $jumlahKotak ?>" data-kolase="<?= $jumlahKotak ?>"<?= $putar ? ' data-carousel-beranda data-urutan-ganti="' . $urutanGanti . '" role="region" aria-roledescription="carousel" aria-label="' . esc('Foto ' . $acara['nama'] . ' seri sebelumnya', 'attr') . '"' : '' ?>>
                            <?php for ($k = 0; $k < $jumlahKotak; $k++) : ?>
                                <div class="kolase-kotak kolase-kotak-<?= $k + 1 ?>" data-kolase-kotak="<?= $k ?>"<?= $adaKeterangan ? ' tabindex="0"' : '' ?>>
                                    <?= $figurFoto($foto[$k], $k, $k === 0) ?>
                                </div>
                            <?php endfor ?>
                            <?php if ($jumlahKotak > 1) : ?>
                                <span class="kolase-aksen kolase-aksen-oranye" aria-hidden="true"></span>
                                <span class="kolase-aksen kolase-aksen-biru" aria-hidden="true"></span>
                            <?php endif ?>
                            <?php if ($putar) : ?>
                                <template data-kolase-cadangan>
                                    <?php for ($k = $jumlahKotak; $k < count($foto); $k++) : ?>
                                        <?= $figurFoto($foto[$k], $k, false) ?>
                                    <?php endfor ?>
                                </template>
                            <?php endif ?>
                        </div>
                    </div>
                <?php endif ?>
            </div>

            <?php // Pita fakta satu kotak bergaris tipis bersekat: hari lomba, lokasi, keadaan pendaftaran. ?>
            <div class="mt-8 grid overflow-hidden rounded-2xl border border-gray-200 bg-white text-primary-900 shadow-sm sm:grid-cols-3 lg:mt-12" data-pembuka-info>
                <div class="contents" data-pembuka-waktu>
                    <?php if ($acara['tanggal'] === '' && $acara['tempat'] === '') : ?>
                        <p class="px-5 py-5 font-semibold text-gray-700 sm:col-span-2">Tanggal dan tempat acara segera diumumkan</p>
                    <?php else : ?>
                        <?php if ($acara['tanggal'] !== '') : ?>
                            <div class="min-w-0 border-b border-gray-200 px-5 py-4 sm:border-b-0 sm:border-r sm:py-5<?= $acara['tempat'] === '' ? ' sm:col-span-2' : '' ?>">
                                <p class="<?= $labelFakta ?>">Hari lomba</p>
                                <p class="<?= $nilaiFakta ?>" data-info-besar><?= esc($acara['tanggal']) ?></p>
                            </div>
                        <?php endif ?>
                        <?php if ($acara['tempat'] !== '') : ?>
                            <div class="min-w-0 border-b border-gray-200 px-5 py-4 sm:border-b-0 sm:border-r sm:py-5<?= $acara['tanggal'] === '' ? ' sm:col-span-2' : '' ?>">
                                <p class="<?= $labelFakta ?>">Lokasi</p>
                                <?php // Tautan ke bagian peta `#lokasi` (F10-02) bila bagian itu tampil. ?>
                                <p class="<?= $nilaiFakta ?> break-words"><?php if ($adaPeta) : ?><a class="decoration-oranye-500 decoration-2 underline-offset-4 hover:underline focus:outline-none focus-visible:underline" href="#lokasi" data-fakta-lokasi><?= esc($acara['tempat']) ?></a><?php else : ?><?= esc($acara['tempat']) ?><?php endif ?></p>
                            </div>
                        <?php endif ?>
                    <?php endif ?>
                </div>

                <div class="min-w-0 px-5 py-4 sm:py-5" data-keadaan="<?= esc($keadaan, 'attr') ?>">
                    <?php // Tampilan ringkas; kalimat lengkap tetap dibaca pembaca layar. ?>
                    <div aria-hidden="true" data-keadaan-ringkas>
                        <p class="<?= $labelFakta ?>"><?= esc($labelKeadaan) ?></p>
                        <p class="<?= $nilaiFakta ?><?= $ditutup || $arsip ? ' text-gray-500' : '' ?>"><?= esc($nilaiKeadaan) ?></p>
                    </div>
                    <div class="sr-only">
                        <p data-keadaan-label><?= esc($bukaTutup->label()) ?></p>
                        <?php // Setelah ditutup tanpa tanggal (K230): cukup "Pendaftaran sudah ditutup." ?>
                        <p data-keadaan-kalimat><?= esc($arsip ? ModeArsip::judul() . '. Pendaftaran dan daftar ulang sudah ditutup.' : ($ditutup ? InfoPeserta::TUTUP_JUDUL . '.' : $bukaTutup->kalimat())) ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if ($kelompokUmur !== []) : ?>
        <?php // Latar lintasan di pembungkus selebar halaman, bukan di wadah 1280 px (K307 butir 2); di bawah md diberi gradien terang supaya kartu terbaca. ?>
        <div class="relative isolate" data-pembuka-ku>
            <?php if ($latarLintasan !== '') : ?>
                <?= $latarLintasan ?>
                <span class="pointer-events-none absolute inset-0 -z-10 bg-linear-to-b from-white/85 via-white/55 to-white/85 md:hidden" aria-hidden="true" data-latar-lintasan-gradien></span>
            <?php endif ?>
            <div class="mx-auto max-w-screen-xl px-4 py-10">
                <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 <?= [3 => 'lg:grid-cols-3', 4 => 'lg:grid-cols-4', 5 => 'lg:grid-cols-5'][min(5, max(3, count($kelompokUmur)))] ?>">
                    <?php foreach ($kelompokUmur as $i => $ku) : ?>
                        <?php
                        [$namaKu, $julukan] = $pisahNama($ku['nama']);
                        // Angka KU besar berisian tekstur G11-01 (`ku/ku-<n>-isian.webp`) bila ada, selain itu gradien (K175).
                        // Art G11-01 (`ku/ku-<n>-art.webp`, 5:4) menjadi latar pudar seluruh kartu di belakang angka (K180).
                        $angkaKu  = preg_match('/^(.*?)(\d+)\s*$/u', $namaKu, $c) === 1 ? [trim($c[1]), $c[2]] : null;
                        $isian    = $angkaKu !== null && ada_gambar('ku/ku-' . $angkaKu[1] . '-isian.webp');
                        $artKu    = $angkaKu === null ? '' : gambar_opsional('ku/ku-' . $angkaKu[1] . '-art.webp', ['class' => 'pointer-events-none absolute inset-0 -z-10 size-full select-none object-cover', 'data-hiasan' => 'ku-art']);
                        $individu = count($ku['nomor_individu'] ?? []);
                        $beregu   = count($ku['nomor_beregu'] ?? []);
                        ?>
                        <li>
                            <a class="kartu-ku group relative isolate flex h-full flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white px-3 pt-2 shadow-lembut transition hover:-translate-y-0.5 hover:border-gray-300 hover:shadow-angkat focus:outline-none focus:ring-4 focus:ring-primary-200 sm:px-4<?= $artKu === '' ? ' kartu-ku-garis kartu-ku-garis-' . ($i % 5 + 1) : '' ?>" href="#lomba-ku-<?= (int) $ku['id'] ?>" data-ku-kartu>
                                <?= $artKu ?>
                                <?php
                                // Angka KU memenuhi kartu: melewati tepi bawah dan kanan lalu terpotong kotak. Jumlah nomor
                                // berupa ikon dan angka di bawah, boleh menimpa angka KU; nama aksesibel tetap lengkap (K88, K179).
                                ?>
                                <span class="angka-ku flex items-baseline gap-[0.04em] whitespace-nowrap font-tampilan font-extrabold uppercase italic text-primary-900" data-ku-nama>
                                    <?php if ($angkaKu !== null) : ?>
                                        <?php if ($angkaKu[0] !== '') : ?><span class="relative -top-[1.6em] text-[0.22em]"><?= esc($angkaKu[0]) ?></span> <?php endif ?>
                                        <span class="isian-ku isian-ku-<?= $i % 5 + 1 ?> relative left-[0.06em] -mb-[0.3em] -mt-[0.17em] pr-[0.08em] tracking-tight<?= $isian ? ' isian-ku-gambar-' . esc($angkaKu[1], 'attr') : '' ?>" data-ku-angka<?= $isian ? ' data-isian-gambar' : '' ?>><?= esc($angkaKu[1]) ?></span>
                                    <?php else : ?>
                                        <span class="mb-12 mt-2 whitespace-normal text-2xl"><?= esc($namaKu) ?></span>
                                    <?php endif ?>
                                </span>
                                <?php if ($julukan !== '') : ?>
                                    <span class="absolute left-3 top-2 z-10 text-sm font-semibold text-oranye-700 sm:left-4"><?= esc($julukan) ?></span>
                                <?php endif ?>
                                <?php if ($individu + $beregu > 0) : ?>
                                    <span class="kartu-ku-jumlah absolute bottom-2 left-3 z-10 flex items-center gap-1 font-bold text-primary-900 sm:left-4" data-ku-jumlah>
                                        <?php if ($individu > 0) : ?>
                                            <span class="flex items-center gap-1 rounded-full bg-white/90 px-1.5 py-0.5 shadow-sm" data-ku-jumlah-individu><?= ikon('user', 'size-[1.15em] shrink-0 text-primary-700') ?><span aria-hidden="true"><?= $individu ?></span><span class="sr-only"><?= $individu ?> nomor individu</span></span>
                                        <?php endif ?>
                                        <?php if ($beregu > 0) : ?>
                                            <span class="flex items-center gap-1 rounded-full bg-white/90 px-1.5 py-0.5 shadow-sm" data-ku-jumlah-beregu><?= ikon('users', 'size-[1.15em] shrink-0 text-oranye-600') ?><span aria-hidden="true"><?= $beregu ?></span><span class="sr-only"><?= $beregu ?> nomor beregu</span></span>
                                        <?php endif ?>
                                    </span>
                                <?php endif ?>
                            </a>
                        </li>
                    <?php endforeach ?>
                </ul>
            </div>
        </div>
    <?php endif ?>
</section>
