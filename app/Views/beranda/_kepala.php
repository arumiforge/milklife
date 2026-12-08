<?php
/**
 * Bagian pembuka halaman depan (`#pembuka`, K81, F10-06): hero editorial
 * seperti `desain/referensi/hero-editorial.webp`, pita tiga fakta, lalu deret
 * kartu kelompok umur.
 *
 * F11-12 (K175): latar art hero kiri G11-02 (`beranda/hero-kiri.webp`, versi
 * tegak `hero-kiri-ponsel.webp`) bila berkasnya ada; gradasi foto lebih
 * panjang dan hiasan yang menyentuh foto memudar (`.tepi-pudar`), jadi tidak
 * ada garis potong lurus. Titik penanda slide hanya di layar lebar. Pita fakta
 * tanpa ikon; batas pendaftaran rata tengah di ponsel. Kartu KU: angka besar
 * berisian gradien sporty (`.isian-ku-<1–5>`) atau tekstur G11-01
 * (`ku/ku-<n>-isian.webp`, kelas `.isian-ku-gambar-<n>`), art G11-01
 * (`ku/ku-<n>-art.webp`, latar pudar seluruh kartu sejak K180) atau garis
 * cadangan `.kartu-ku-garis`.
 *
 * F11-15 (K179): angka KU (`.angka-ku`) memenuhi kartu, mengikuti lebar
 * kartu, dan melewati tepi bawah dan kanan, terpotong kotak kartu; jumlah
 * nomor berupa ikon dan angka di bawah, boleh menimpa angka. Di ponsel lokasi Supersoccer Arena ditulis SSA
 * (nama lengkap untuk pembaca layar dan mulai layar sm).
 *
 * - Hero berlatar biru tua tanpa alis (K164): judul besar
 *   Barlow Condensed huruf besar, keterangan Indonesia, dan dua tombol yang
 *   mengikuti buka/tutup pendaftaran (K81). Tombol tanpa alamat tampil
 *   nonaktif dengan keterangannya (K39).
 * - Foto asli carousel halaman depan (`CarouselHalamanDepan`) memenuhi sisi
 *   kanan dengan gradasi biru tua ke kiri; di ponsel foto di atas (4:3)
 *   dengan gradasi ke bawah. Keterangan foto kecil di pojok kanan bawah.
 *   Bila carousel kosong, gambar kepala dari pengaturan yang tampil; bila itu
 *   pun belum ada, ilustrasi tokoh G9-02 di layar lebar bila berkasnya ada,
 *   atau tidak ada gambar sama sekali (K41).
 * - Slideshow (lebih dari satu foto) diatur `public/aset/js/carousel-beranda.js`:
 *   ganti tiap 5 detik, hanya titik penanda (mulai lg). Tanpa JS hanya foto pertama yang
 *   tampil. Foto pertama `fetchpriority="high"`; foto lain tersembunyi
 *   (`hidden`) dengan `loading="lazy"`, jadi baru diunduh saat skrip
 *   menyiapkannya menjelang tampil. Semua foto ber-`srcset` 640/960/asli
 *   (`VarianFoto`). Selama foto dimuat, latarnya warna rata-rata foto itu
 *   (`warna`, F9-17), digambar sebagai `<svg>` karena CSP menolak `style`.
 * - Judul dari pengaturan, huruf besar; tiap kalimat (atau tiap kata bila
 *   hanya satu kalimat pendek) satu baris dan baris terakhir oranye (K83,
 *   K86). Bila kosong, nama acara menjadi judul. Tahun tidak ditulis di judul
 *   (permintaan 20). Satu-satunya `<h1>` halaman ada di sini (`#judul-acara`).
 * - Pita fakta berlatar krem tanpa ikon: Hari lomba, Lokasi (dipisah di koma terakhir,
 *   menaut ke bagian peta `#lokasi` F10-02 bila tampil),
 *   dan keadaan pendaftaran ("Batas pendaftaran 30 November 2026", K82
 *   diperbarui). Kalimat lengkap keadaan tetap untuk pembaca layar.
 * - Hiasan sapuan kecepatan G10-02 (`beranda/hero-sapuan.webp`) mulai layar md
 *   bila berkasnya ada, dan garis kecepatan G10-11 samar di tepi bawah hero mulai lg
 *   (`data-garis-kecepatan`, F10-10); adegan Three.js, pita G9-02, dan pita sudut G9-12
 *   hanya untuk pembuka tanpa foto.
 * - Teks admin di-escape; baris baru di dalam paragraf menjadi `<br>`.
 *
 * - F12-04 (K199 butir 2): setelah pendaftaran ditutup, lencana "Pendaftaran
 *   sudah ditutup" (`data-sorot-tutup="pembuka"`) tampil di atas tombol, bukan
 *   tombol Pendaftaran nonaktif; tombol menjadi Cek Pendaftaran dan Lihat tahap
 *   berikutnya (`IsiHalamanDepan::tombol()`). Kotak keadaan di pita fakta
 *   berlatar biru tua, cukup "Ditutup" tanpa tanggal (K230).
 *
 * - F15-03 (mode arsip, K260 butir 4): kotak "Seri 2 sudah selesai"
 *   (`data-sorot-arsip`) berisi ucapan terima kasih Markdown sederhana
 *   (`data-ucapan-arsip`) menggantikan teks pembuka dan lencana tutup; tombol
 *   menjadi tautan besar Hasil, Klasemen, Galeri, dan Ringkasan
 *   (`IsiHalamanDepan::tombolArsip()`); pita fakta menulis "Lomba / Selesai".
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
use App\Libraries\IlustrasiBeranda;
use App\Libraries\InfoPeserta;
use App\Libraries\IsiHalamanDepan;
use App\Libraries\KelasTombol;
use App\Libraries\ModeArsip;
use App\Libraries\PetaLokasi;

$keadaan = $bukaTutup->keadaan();
$batas   = $bukaTutup->batas();

// Fakta ketiga di pita: label, nilai, dan warna menurut keadaan (K82, permintaan 20: tanggal bertahun).
// Tanpa ikon sejak F11-12 (K175).
[$labelKeadaan, $nilaiKeadaan] = match ($keadaan) {
    BukaTutupPendaftaran::TERBUKA      => ['Batas pendaftaran', tanggal_id($batas)],
    BukaTutupPendaftaran::BELUM_DIBUKA => ['Pendaftaran dibuka', tanggal_id($batas)],
    BukaTutupPendaftaran::DITUTUP      => ['Pendaftaran', 'Ditutup'],
    default                            => ['Pendaftaran', 'Segera dibuka'],
};
$sorotKeadaan = $keadaan === BukaTutupPendaftaran::TERBUKA;
// Sorotan khusus setelah pendaftaran ditutup (F12-04, K199 butir 2).
$ditutup = $keadaan === BukaTutupPendaftaran::DITUTUP;
// Mode arsip (F15-03): ucapan terima kasih menggantikan sorotan tutup dan teks pembuka.
$ucapanArsip ??= null;
$arsip       = $ucapanArsip !== null && $bukaTutup->arsip();
if ($arsip) {
    [$labelKeadaan, $nilaiKeadaan] = $bukaTutup->ringkas();
}

// Hari lomba: "9–12 Desember" besar di atas "2026"; tempat dipisah di koma terakhir.
$tanggalInfo = preg_match('/^(.+?)\s+(\d{4})$/u', $acara['tanggal'], $c) === 1 ? [$c[1], $c[2]] : [$acara['tanggal'], ''];
$koma        = mb_strrpos($acara['tempat'], ',');
$adaPeta     = PetaLokasi::embed() !== '';
$tempatInfo  = $koma === false ? [$acara['tempat'], ''] : [trim(mb_substr($acara['tempat'], 0, $koma)), trim(mb_substr($acara['tempat'], $koma + 1))];
// Singkatan nama tempat di ponsel supaya pita satu baris (K179). Hanya nama
// yang ada di daftar ini yang disingkat; tempat lain tetap ditulis lengkap.
$singkatTempat = ['supersoccer arena' => 'SSA'][mb_strtolower($tempatInfo[0])] ?? null;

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
$putar = count($foto) > 1;

// Ilustrasi G9-02 bila belum ada foto sama sekali (K41: hanya bila berkasnya ada).
// Tiga tokoh bergantian per hari (lari, lompat, lempar); yang berkasnya belum ada dilewati.
$tokoh = null;
if ($foto === []) {
    $calonTokoh = ['tokoh-lari', 'tokoh-lompat', 'tokoh-lempar'];
    $mulaiTokoh = (int) date('z') % count($calonTokoh);
    for ($i = 0; $i < count($calonTokoh) && $tokoh === null; $i++) {
        $tokoh = IlustrasiBeranda::alamat('gambar/beranda/' . $calonTokoh[($mulaiTokoh + $i) % count($calonTokoh)] . '.webp');
    }
}

// Hiasan art: sapuan hero G10-02 mulai md; latar pita G9-02 (mulai md) dan pita sudut G9-12 (ponsel) hanya tanpa foto.
$sapuan        = gambar_opsional('beranda/hero-sapuan.webp', ['class' => 'tepi-pudar pointer-events-none absolute bottom-0 left-0 z-10 hidden w-2/3 max-w-3xl select-none opacity-50 md:block', 'data-hiasan' => 'hero-sapuan']);
$latarPita     = $foto === [] ? gambar_opsional('beranda/latar-pita.webp', ['class' => 'pointer-events-none absolute inset-0 hidden size-full select-none object-cover object-right opacity-30 md:block', 'data-hiasan' => 'latar-pita']) : '';
$pitaSudut     = $foto === [] ? gambar_opsional('pola/pita-sudut.webp', ['class' => 'pointer-events-none absolute -right-8 -top-8 w-36 select-none opacity-60 sm:w-72' . ($latarPita === '' ? '' : ' md:hidden'), 'loading' => false, 'data-hiasan' => 'pita-sudut']) : '';
// Latar art hero kiri G11-02 (K175): tepi kanannya memudar ke foto; versi tegak di ponsel di bawah foto.
$heroKiri       = gambar_opsional('beranda/hero-kiri.webp', ['class' => 'pointer-events-none absolute inset-y-0 left-0 z-10 hidden h-full w-[62%] select-none object-cover object-left lg:block', 'loading' => false, 'data-hiasan' => 'hero-kiri']);
$heroKiriPonsel = gambar_opsional('beranda/hero-kiri-ponsel.webp', ['class' => 'pointer-events-none absolute inset-x-0 bottom-0 -z-10 h-[75%] w-full select-none object-cover object-top lg:hidden', 'data-hiasan' => 'hero-kiri-ponsel']);
// Latar deret kartu KU selebar halaman, juga di ponsel (K307 butir 2).
$latarLintasan = gambar_opsional('beranda/latar-lintasan.webp', ['class' => 'pointer-events-none absolute inset-0 -z-10 size-full select-none object-cover', 'data-hiasan' => 'latar-lintasan']);

// Logo merek di kanan judul, hanya di bawah lg saat foto di atas judul (K191): logo unggahan admin
// (salinan 400 piksel supaya tajam di layar ponsel) atau logo bawaan.
$logoJudul = IsiHalamanDepan::logoBesar($tampilan);

$ukuranAtribut = static fn (?array $ukuran): string => $ukuran === null ? '' : ' width="' . (int) $ukuran['lebar'] . '" height="' . (int) $ukuran['tinggi'] . '"';

/** Nama kelompok umur dipisah bila admin menambah julukan dalam kurung: "KU 8 (Julukan)" → ["KU 8", "Julukan"]; "KU 8" → ["KU 8", ""]. */
$pisahNama = static fn (string $nama): array => preg_match('/^(.*?)\s*\((.+)\)\s*$/u', $nama, $c) === 1 ? [$c[1], $c[2]] : [$nama, ''];

$labelFakta = 'flex items-center gap-1.5 text-xs font-bold uppercase tracking-[0.14em] text-gray-600';
$nilaiFakta = 'mt-1 font-tampilan text-[clamp(1.25rem,6.4vw,1.75rem)] font-extrabold leading-none tabular-nums sm:text-4xl';
?>
<section id="pembuka" class="relative" aria-labelledby="judul-acara"<?= $foto !== [] ? ' data-pembuka-foto="' . count($foto) . '"' : '' ?>>
    <div class="relative isolate overflow-hidden bg-primary-900 text-white" data-pembuka-hero>
        <?php if ($foto === []) : ?>
            <?php // Adegan Three.js hanya untuk pembuka tanpa foto, di lapisan sendiri yang disamarkan. ?>
            <div class="pointer-events-none absolute inset-0 -z-10 opacity-40" aria-hidden="true" data-adegan-merek>
                <div data-adegan-cadangan class="absolute inset-0 transition-opacity duration-700"></div>
            </div>
            <?= $latarPita ?>
            <?= $pitaSudut ?>
        <?php endif ?>

        <?php if ($foto !== []) : ?>
            <div id="carousel-beranda" class="relative lg:absolute lg:inset-y-0 lg:right-0 lg:w-[66%]"<?= $putar ? ' data-carousel-beranda role="region" aria-roledescription="carousel" aria-label="' . esc('Foto ' . $acara['nama'] . ' seri sebelumnya', 'attr') . '"' : '' ?>>
                <div class="relative aspect-[4/3] overflow-hidden bg-primary-950 sm:aspect-[16/9] lg:aspect-auto lg:h-full">
                    <?php foreach ($foto as $i => $f) : ?>
                        <?php $alt = $f['keterangan'] !== '' ? $f['keterangan'] : 'Foto acara ' . ($i + 1); ?>
                        <figure class="absolute inset-0 m-0<?= $putar ? ' transition-opacity duration-700 ease-in-out motion-reduce:transition-none' . ($i === 0 ? ' opacity-100' : ' hidden opacity-0') : '' ?>"<?= $putar ? ' data-carousel-item' . ($i === 0 ? '="active"' : '') . ' role="group" aria-roledescription="slide" aria-label="Foto ' . ($i + 1) . ' dari ' . count($foto) . '"' : '' ?> data-foto-pembuka>
                            <?php if (preg_match('/^#[0-9a-f]{6}$/D', (string) ($f['warna'] ?? '')) === 1) : ?>
                                <svg class="absolute inset-0 size-full" viewBox="0 0 1 1" preserveAspectRatio="none" aria-hidden="true" focusable="false" data-latar-foto><rect width="1" height="1" fill="<?= $f['warna'] ?>"/></svg>
                            <?php endif ?>
                            <img src="<?= esc($f['alamat'], 'attr') ?>"<?= ($f['srcset'] ?? null) !== null ? ' srcset="' . esc($f['srcset'], 'attr') . '" sizes="(min-width: 1024px) 66vw, 100vw"' : '' ?> alt="<?= esc($alt, 'attr') ?>" class="absolute inset-0 size-full object-cover"<?= $ukuranAtribut($f['ukuran']) ?> decoding="async"<?= $i === 0 ? ' fetchpriority="high"' : ' loading="lazy"' ?>>
                            <?php if ($f['keterangan'] !== '') : ?>
                                <?php // Keterangan kecil di pojok kanan bawah; isinya sama dengan alt, jadi disembunyikan dari pembaca layar. ?>
                                <figcaption class="absolute bottom-3 right-4 z-20 max-w-[70%] text-right text-xs leading-snug text-white/90 lg:bottom-6 lg:right-8 lg:max-w-sm" aria-hidden="true" data-keterangan-foto><?= esc($f['keterangan']) ?></figcaption>
                            <?php endif ?>
                        </figure>
                    <?php endforeach ?>
                    <?php // Gradasi biru tua: ke bawah di ponsel, ke kiri di layar lebar. ?>
                    <div class="pointer-events-none absolute inset-x-0 bottom-0 z-10 h-1/2 bg-linear-to-b from-transparent to-primary-900 lg:hidden" aria-hidden="true"></div>
                    <?php // Gradasi kiri panjang dan bertahap supaya batas dengan sisi kiri tidak terlihat sebagai garis (K175). ?>
                    <div class="pointer-events-none absolute inset-y-0 left-0 z-10 hidden w-[85%] bg-linear-to-r from-primary-900 via-primary-900/70 via-30% to-transparent lg:block" aria-hidden="true" data-gradasi-foto></div>
                    <div class="pointer-events-none absolute inset-x-0 bottom-0 z-10 hidden h-1/3 bg-linear-to-t from-primary-900/60 to-transparent lg:block" aria-hidden="true"></div>
                </div>
                <?php if ($putar) : ?>
                    <?php // Titik penanda slide hanya di layar lebar (K175); di ponsel foto tetap berganti otomatis. ?>
                    <div class="absolute bottom-12 right-6 z-20 hidden justify-end lg:flex" data-indikator-carousel>
                        <?php foreach ($foto as $i => $f) : ?>
                            <button type="button" class="group inline-flex h-11 w-7 items-center justify-center focus:outline-none" aria-current="<?= $i === 0 ? 'true' : 'false' ?>" aria-label="Foto <?= $i + 1 ?> dari <?= count($foto) ?>" data-carousel-slide-to="<?= $i ?>">
                                <span class="block h-2 w-2 rounded-full bg-white/50 transition-all group-hover:bg-white/80 group-focus-visible:ring-2 group-focus-visible:ring-white group-focus-visible:ring-offset-2 group-focus-visible:ring-offset-primary-900 group-aria-[current=true]:w-5 group-aria-[current=true]:bg-oranye-400 motion-reduce:transition-none" aria-hidden="true"></span>
                            </button>
                        <?php endforeach ?>
                    </div>
                <?php endif ?>
            </div>
        <?php elseif ($tokoh !== null) : ?>
            <img src="<?= esc($tokoh, 'attr') ?>" alt="" class="pointer-events-none absolute bottom-0 right-0 hidden h-auto w-[42%] max-w-xl lg:block" width="1200" height="1200" fetchpriority="high">
        <?php endif ?>

        <?= $heroKiri ?>
        <?= $heroKiriPonsel ?>
        <?= $sapuan ?>

        <?php if (ada_gambar('elemen/garis-kecepatan.webp')) : ?>
            <?php // Garis kecepatan G10-11 samar di tepi bawah hero, di bawah tombol (mulai lg; di ponsel akan memotong tombol garis tepi), latar CSS lewat penanda `ada-garis-kecepatan` (F10-10). ?>
            <div class="garis-kecepatan tepi-pudar pointer-events-none absolute bottom-0 left-0 z-10 hidden bg-[length:100%_100%] bg-no-repeat h-24 w-[55%] opacity-40 lg:block" aria-hidden="true" data-garis-kecepatan></div>
        <?php endif ?>

        <?php // Di layar lebar wadah ini menutupi carousel: ruang kosongnya meneruskan tunjuk dan ketuk ke foto (ketuk untuk menjeda, K238). ?>
        <div class="relative z-10 mx-auto max-w-screen-xl px-4 pb-10 lg:pointer-events-none lg:*:pointer-events-auto lg:flex lg:min-h-[34rem] lg:items-center lg:py-16 xl:min-h-[38rem] <?= $foto !== [] ? 'pt-2 sm:pt-4' : 'pt-10 sm:pt-14' ?>">
            <div class="flex max-w-2xl flex-col gap-5 sm:gap-6 lg:w-1/2 xl:w-[46%]">
                <div class="relative">
                    <h1 id="judul-acara" class="font-tampilan text-[clamp(2.75rem,1.6rem+5vw,5.5rem)] font-extrabold uppercase italic leading-[0.9] tracking-tight text-white">
                        <?php foreach ($kalimatJudul as $i => $kalimat) : ?>
                            <?php $sorot = $i === count($kalimatJudul) - 1 && $i > 0; ?>
                            <span class="block<?= $sorot ? ' text-oranye-400' : '' ?>"<?= $sorot ? ' data-judul-sorot' : '' ?>><?= esc($kalimat) ?></span>
                        <?php endforeach ?>
                    </h1>
                    <?php if ($logoJudul !== null) : ?>
                        <?php
                        // Di kanan judul, lapisan teratas hero (K191). Ukurannya dalam em huruf judul: lebar 2,4 em
                        // muat di samping baris terpanjang "Challenge" (3,9 em) mulai layar 320 piksel, tinggi
                        // hampir setinggi tiga baris judul, dan tengahnya sejajar tengah judul. Hiasan: nama acara
                        // sudah dibaca dari judul dan logo kepala.
                        ?>
                        <img src="<?= esc($logoJudul['alamat'], 'attr') ?>" alt="" class="pointer-events-none absolute right-0 top-1/2 z-50 h-[2.5em] w-[2.4em] -translate-y-1/2 select-none object-contain object-right text-[clamp(2.75rem,1.6rem+5vw,5.5rem)] drop-shadow-[0_6px_14px_rgba(0,0,0,0.35)] lg:hidden"<?= $ukuranAtribut($logoJudul['ukuran']) ?> decoding="async" data-logo-judul>
                    <?php endif ?>
                </div>

                <?php if ($arsip) : ?>
                    <div class="rounded-2xl border border-white/25 bg-white/10 p-4 backdrop-blur-sm sm:p-5" data-sorot-arsip>
                        <div class="flex items-center gap-3 sm:gap-4">
                            <span class="inline-flex size-11 shrink-0 items-center justify-center rounded-full bg-oranye-500 text-white shadow-lembut sm:size-12" aria-hidden="true"><?= ikon('party-popper', 'size-5 sm:size-6') ?></span>
                            <p class="font-tampilan text-2xl font-extrabold uppercase italic leading-none tracking-wide text-white sm:text-3xl"><?= esc(ModeArsip::judul()) ?></p>
                        </div>
                        <div class="mt-3 space-y-2 break-words text-base text-primary-100 sm:text-lg [&_a]:font-semibold [&_a]:text-oranye-300 [&_a]:underline [&_li]:ms-5 [&_ol]:list-decimal [&_strong]:text-white [&_ul]:list-disc" data-ucapan-arsip><?= $ucapanArsip ?></div>
                    </div>
                <?php elseif ($tampilan['teks'] !== []) : ?>
                    <div class="space-y-2 text-base text-primary-100 sm:text-lg" data-pembuka-teks>
                        <?php foreach ($tampilan['teks'] as $paragraf) : ?>
                            <p><?= nl2br(esc($paragraf), false) ?></p>
                        <?php endforeach ?>
                    </div>
                <?php endif ?>

                <?php if ($ditutup && ! $arsip) : ?>
                    <?php // Keadaan, bukan tombol: tidak bisa ditekan dan tidak tampak seperti tombol nonaktif (F12-04). ?>
                    <div class="flex items-start gap-3 rounded-2xl border border-white/25 bg-white/10 p-4 backdrop-blur-sm sm:items-center sm:gap-4" role="status" data-sorot-tutup="pembuka">
                        <span class="inline-flex size-11 shrink-0 items-center justify-center rounded-full bg-oranye-500 text-white shadow-lembut sm:size-12" aria-hidden="true"><?= ikon('lock', 'size-5 sm:size-6') ?></span>
                        <div class="min-w-0">
                            <p class="font-tampilan text-2xl font-extrabold uppercase italic leading-none tracking-wide text-white sm:text-3xl"><?= esc(InfoPeserta::TUTUP_JUDUL) ?></p>
                            <p class="mt-1.5 text-sm text-primary-100 sm:text-base">Lihat data dan status pembayaran sekolah Anda di Cek Pendaftaran.</p>
                        </div>
                    </div>
                <?php endif ?>

                <nav class="flex flex-col gap-3 sm:flex-row<?= $arsip ? ' sm:flex-wrap' : '' ?>" aria-label="<?= $arsip ? 'Arsip lomba' : ($ditutup ? 'Setelah pendaftaran ditutup' : 'Pendaftaran') ?>" data-tombol-utama>
                    <?php foreach ($tombol as $butir) : ?>
                        <?php
                        // Satu-satunya tempat sapuan kuas (K300 butir 1): tombol utama oranye bergaya kuas, tetap
                        // berlatar penuh bila gambar kuas gagal (K226). Tombol kedua di atas foto: latar gelap
                        // semi-transparan berkabur dengan garis putih tipis supaya selalu terbaca.
                        $kelas = 'inline-flex min-h-14 items-center justify-center gap-2 rounded-[10px] px-6 py-3 text-lg font-bold transition-colors focus:outline-none focus:ring-4 '
                            . ($butir['utama'] ? KelasTombol::ORANYE . ' ' . KelasTombol::KUAS : 'border border-white/40 bg-primary-950/45 text-white backdrop-blur-md hover:bg-primary-950/65 focus:ring-white/40');
                        ?>
                        <?php if ($butir['alamat'] === null) : ?>
                            <a class="<?= $kelas ?> cursor-not-allowed opacity-70" role="link" aria-disabled="true" data-tombol="<?= esc($butir['kunci'], 'attr') ?>"<?= $butir['utama'] ? ' data-utama' : '' ?>>
                                <?= esc($butir['label']) ?>
                                <span class="rounded-md bg-white/15 px-2 py-0.5 text-xs font-semibold uppercase"><?= esc($butir['keterangan'] ?? 'Segera') ?></span>
                            </a>
                        <?php else : ?>
                            <?php
                            $ikonTombol = match ($butir['kunci']) {
                                'cek'       => ikon('search'),
                                'tahap'     => ikon('arrow-down'),
                                'hasil'     => ikon('trophy'),
                                'klasemen'  => ikon('award'),
                                'galeri'    => ikon('images'),
                                'ringkasan' => ikon('chart-column'),
                                default     => ikon('arrow-right'),
                            };
                            ?>
                            <a class="<?= $kelas ?>" href="<?= str_starts_with($butir['alamat'], '#') ? esc($butir['alamat'], 'attr') : site_url($butir['alamat']) ?>" data-tombol="<?= esc($butir['kunci'], 'attr') ?>"<?= $butir['utama'] ? ' data-utama' : '' ?>><?= esc($butir['label']) ?><?= $ikonTombol ?></a>
                        <?php endif ?>
                    <?php endforeach ?>
                </nav>
            </div>
        </div>
    </div>

    <?php // Pita tiga fakta (rujukan hero editorial): hari lomba, lokasi, keadaan pendaftaran. ?>
    <div class="tekstur-kertas border-b border-primary-900/10 text-primary-900" data-pembuka-info>
        <div class="mx-auto grid max-w-screen-xl grid-cols-2 sm:grid-cols-3">
            <div class="contents" data-pembuka-waktu>
                <?php if ($acara['tanggal'] === '' && $acara['tempat'] === '') : ?>
                    <p class="col-span-2 px-4 py-5 font-semibold text-gray-700">Tanggal dan tempat acara segera diumumkan</p>
                <?php else : ?>
                    <?php if ($acara['tanggal'] !== '') : ?>
                        <div class="min-w-0 border-r border-primary-900/10 px-4 py-4 sm:py-5<?= $acara['tempat'] === '' ? ' col-span-2' : '' ?>">
                            <p class="<?= $labelFakta ?>">Hari lomba</p>
                            <p class="<?= $nilaiFakta ?>"><span data-info-besar><?= esc($tanggalInfo[0]) ?></span><?php if ($tanggalInfo[1] !== '') : ?> <span class="mt-1.5 block font-sans text-sm font-semibold text-gray-700"><?= esc($tanggalInfo[1]) ?></span><?php endif ?></p>
                        </div>
                    <?php endif ?>
                    <?php if ($acara['tempat'] !== '') : ?>
                        <div class="min-w-0 px-4 py-4 sm:border-r sm:border-primary-900/10 sm:py-5<?= $acara['tanggal'] === '' ? ' col-span-2' : '' ?>">
                            <p class="<?= $labelFakta ?>">Lokasi</p>
                            <?php // Tautan ke bagian peta `#lokasi` (F10-02) bila bagian itu tampil. ?>
                            <p class="<?= $nilaiFakta ?> break-words"><?php if ($adaPeta) : ?><a class="decoration-oranye-500 decoration-2 underline-offset-4 hover:underline focus:outline-none focus-visible:underline" href="#lokasi" data-fakta-lokasi><?php endif ?><?php if ($singkatTempat !== null) : ?><span class="sm:hidden" aria-hidden="true" data-tempat-singkat><?= esc($singkatTempat) ?></span><span class="sr-only sm:not-sr-only"><?= esc($tempatInfo[0]) ?></span><?php else : ?><?= esc($tempatInfo[0]) ?><?php endif ?><?php if ($adaPeta) : ?></a><?php endif ?><?php if ($tempatInfo[1] !== '') : ?><span class="sr-only">,</span> <span class="mt-1.5 block font-sans text-sm font-semibold text-gray-700"><?= esc($tempatInfo[1]) ?></span><?php endif ?></p>
                        </div>
                    <?php endif ?>
                <?php endif ?>
            </div>

            <div class="<?= $ditutup ? 'latar-gradasi-biru text-white' : ($sorotKeadaan ? 'bg-oranye-100/60' : 'bg-primary-900/5') ?> col-span-2 border-t border-primary-900/10 px-4 py-4 text-center sm:col-span-1 sm:border-t-0 sm:py-5 sm:text-left" data-keadaan="<?= esc($keadaan, 'attr') ?>">
                <?php // Tampilan ringkas; kalimat lengkap tetap dibaca pembaca layar. ?>
                <div aria-hidden="true" data-keadaan-ringkas>
                    <p class="<?= $labelFakta ?> justify-center sm:justify-start<?= $ditutup ? ' !text-primary-200' : '' ?>"><?= esc($labelKeadaan) ?></p>
                    <p class="<?= $nilaiFakta ?><?= $sorotKeadaan ? ' text-oranye-700' : ($ditutup ? ' text-oranye-400' : '') ?>"><?= esc($nilaiKeadaan) ?></p>
                </div>
                <div class="sr-only">
                    <p data-keadaan-label><?= esc($bukaTutup->label()) ?></p>
                    <?php // Setelah ditutup tanpa tanggal (K230): cukup "Pendaftaran sudah ditutup." ?>
                    <p data-keadaan-kalimat><?= esc($arsip ? ModeArsip::judul() . '. Pendaftaran dan daftar ulang sudah ditutup.' : ($ditutup ? InfoPeserta::TUTUP_JUDUL . '.' : $bukaTutup->kalimat())) ?></p>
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
