<?php
/**
 * Tata letak publik bertampilan baru (Tahap 9, K140, K141), dari potongan
 * navbar dan footer templat Flowbite Pro Landing Pages. Halaman berpindah ke
 * sini dengan `$this->extend('tata_letak/publik_tw')`. Tata letak lama
 * Bootstrap dilepas di F9-17.
 *
 * Bagian yang diisi tampilan:
 * - `judul`: judul tab peramban (di-escape pemanggil); juga `og:title`.
 * - `keterangan`: teks pendek halaman untuk `og:description` dan
 *   `meta description` (di-escape pemanggil); bawaan kalimat umum acara.
 * - `isi`: isi halaman di dalam `<main id="isi">`. Halaman menulis `<h1>`-nya sendiri.
 * - `kepala`: tag tambahan di `<head>`.
 * - `preload`: `<link rel="preload">` tambahan sebelum CSS, misalnya huruf judul
 *   Barlow Condensed yang tampil di layar pertama (F10-05).
 *
 * Kelas penanda `ada-<nama>` di `<html>` hanya ditulis untuk elemen G10-11 yang
 * berkasnya ada (`GambarOpsional::penandaElemen()`, F10-05).
 * - `skrip`: `<script src>` tambahan, dimuat setelah JS Flowbite. Modul ES
 *   (Three.js) memakai `<script type="module" src>`.
 *
 * - `tanpa_menu_bawah`: isi apa saja (misalnya `1`) untuk menyembunyikan menu
 *   bawah ponsel, dipakai wizard pendaftaran supaya tombol langkah tidak tertutup.
 *
 * Navigasi F10-07 (K154): bilah submenu atas di layar `lg` (`data-bilah-atas`),
 * menu utama (`nav[aria-label="Menu utama"]`), laci kanan ponsel
 * (`tata_letak/_laci_publik`, `aset/js/menu-publik.js`), dan menu bawah ponsel
 * (`tata_letak/_menu_bawah_publik`). Halaman yang menampilkan menu bawah
 * diberi ruang bawah di `<body>` supaya isinya tidak tertutup.
 *
 * Teks berjalan (`tata_letak/_teks_berjalan`, F12-06) tepat di bawah kepala,
 * ikut tergulir; jendela pengumuman (`tata_letak/_jendela_pengumuman`) di
 * akhir `<body>`. Keduanya bersakelar di Pengaturan (bawaan mati) dan tidak
 * tampil bila datanya gagal dibaca (misalnya tabel belum dimigrasi).
 *
 * Bagikan (F13-10, K230): tombol `[data-buka-bagikan]` di bilah atas dan
 * menu bawah ponsel membuka panel `tata_letak/_bagikan_publik`
 * (`aset/js/bagikan.js`) dengan tautan aplikasi, salin tautan, dan kode QR.
 *
 * Pasang aplikasi dan notifikasi (F12-05, K201): tombol di bilah atas dan
 * laci, jendela petunjuk iPhone, banner pasang aplikasi (F13-09, K227; tidak
 * di wizard yang memakai `tanpa_menu_bawah`), dan data untuk
 * `aset/js/aplikasi.js` di `tata_letak/_aplikasi_publik`; tombol notifikasi
 * hanya bila kunci VAPID ada.
 *
 * Menu dari `App\Libraries\MenuPublik`; teks dan logo kaki sama dengan tata
 * letak lama (`IsiHalamanDepan::kaki()`, logo Bakti Olahraga Djarum Foundation K84).
 *
 * @var CodeIgniter\View\View $this
 */

use App\Libraries\Bagikan;
use App\Libraries\GambarOpsional;
use App\Libraries\IsiHalamanDepan;
use App\Libraries\MenuPublik;
use App\Libraries\Notifikasi\KunciVapid;
use App\Libraries\Pengumuman\JendelaPengumuman;
use App\Libraries\VarianFoto;
use App\Models\TeksBerjalanModel;

$menu      = MenuPublik::butir();
$tombol    = MenuPublik::tombol();
$bilahAtas = MenuPublik::bilahAtas();
$sosial    = MenuPublik::mediaSosial();
$kaki      = IsiHalamanDepan::kaki();
// Kunci publik notifikasi web push, null bila belum dinyalakan (F12-05).
$vapid     = KunciVapid::publik();

try {
    $isiDepan = new IsiHalamanDepan();
    $acara    = $isiDepan->acara();
    $tampilan = $isiDepan->tampilan();
    $logo     = IsiHalamanDepan::logoMerek($tampilan);
    // Logo unggahan admin bisa ratusan KB padahal tampil kecil: pakai salinan kecil (F10-07).
    $kunciLogo = IsiHalamanDepan::logoKepala($tampilan);
    if ($logo !== null && $kunciLogo !== null) {
        $logoKecil = VarianFoto::kecil((string) setting('HalamanDepan.' . $kunciLogo), VarianFoto::LEBAR_LOGO[$kunciLogo === 'logo_persegi' ? 0 : 1]);
        if ($logoKecil !== null) {
            $logo['alamat'] = base_url($logoKecil);
        }
    }
    // Logo Djarum unggahan admin, atau bawaan public/aset/gambar/logo-djarum.png (F10-01).
    $logoKaki = IsiHalamanDepan::logoDjarum($tampilan);
} catch (Throwable) {
    $acara    = ['nama' => 'MilkLife Athletics Challenge', 'seri_tahun' => ''];
    $logo     = IsiHalamanDepan::logoMerek([]);
    $logoKaki = IsiHalamanDepan::logoDjarum([]);
}

// Pratinjau tautan yang dibagikan (Open Graph, F9-19, G9-10). Gambar hanya bila berkasnya ada.
$judulHalaman = trim((string) preg_replace('/\s+/u', ' ', $this->renderSection('judul')));
$keterangan   = trim((string) preg_replace('/\s+/u', ' ', $this->renderSection('keterangan')));
if ($keterangan === '') {
    // Mode arsip (F15-03): tanpa kata pendaftaran dan jadwal.
    $keterangan = esc((App\Libraries\ModeArsip::aktif() ? 'Hasil, klasemen, dan foto ' : 'Pendaftaran, jadwal, dan hasil ') . trim($acara['nama'] . ' ' . $acara['seri_tahun']) . '.');
}
// Halaman boleh memberi gambar pratinjau sendiri (bagian `gambar_bagikan`, misalnya foto Galeri F15-01).
$gambarHalaman = trim($this->renderSection('gambar_bagikan'));
$gambarBagikan = $gambarHalaman !== '' ? $gambarHalaman : GambarOpsional::bagikan(uri_string());
// Panel Bagikan (F13-10, K230): alamat publik halaman ini tanpa kueri atau kode;
// halaman pribadi (bukti) dibagikan sebagai halaman lain bernama acara.
$jalurBagikan = Bagikan::jalurHalaman(uri_string());
$judulBagikan = $jalurBagikan === trim(uri_string(), '/')
    ? trim(html_entity_decode(strip_tags($judulHalaman), ENT_QUOTES | ENT_HTML5, 'UTF-8'))
    : $acara['nama'];
$menuBawah     = trim($this->renderSection('tanpa_menu_bawah')) === '';

// Teks berjalan dan jendela pengumuman (F12-06, K202), bawaan mati.
try {
    $teksBerjalan = TeksBerjalanModel::tampil() ? model(TeksBerjalanModel::class)->publik() : [];
} catch (Throwable) {
    $teksBerjalan = [];
}

try {
    $pengumuman = JendelaPengumuman::data();
    $pengumuman = $pengumuman !== null && JendelaPengumuman::tampilDi($pengumuman, uri_string()) ? $pengumuman : null;
} catch (Throwable) {
    $pengumuman = null;
}
?>
<!doctype html>
<html lang="id"<?= ($penandaElemen = GambarOpsional::penandaElemen()) === '' ? '' : ' class="' . esc($penandaElemen) . '"' ?>>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <meta name="theme-color" content="#021F7B">
    <title><?= $judulHalaman ?></title>
    <meta name="description" content="<?= $keterangan ?>">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="id_ID">
    <meta property="og:site_name" content="<?= esc($acara['nama']) ?>">
    <meta property="og:title" content="<?= $judulHalaman ?>">
    <meta property="og:description" content="<?= $keterangan ?>">
    <meta property="og:url" content="<?= esc(current_url()) ?>">
    <?php if ($gambarBagikan !== null) : ?>
        <meta property="og:image" content="<?= esc($gambarBagikan) ?>">
        <?php if ($gambarHalaman === '') : ?>
            <meta property="og:image:width" content="1200">
            <meta property="og:image:height" content="630">
        <?php endif ?>
        <meta name="twitter:card" content="summary_large_image">
    <?php else : ?>
        <meta name="twitter:card" content="summary">
    <?php endif ?>
    <?= view('tata_letak/_ikon_aplikasi', [], ['saveData' => false]) ?>
    <link rel="preload" href="<?= base_url('aset/vendor/inter/inter-latin-wght-normal.woff2') ?>" as="font" type="font/woff2" crossorigin>
    <?= $this->renderSection('preload') ?>
    <link rel="stylesheet" href="<?= aset('css/tw.css') ?>">
    <?= $this->renderSection('kepala') ?>
</head>
<body class="flex min-h-screen flex-col bg-primary-50<?= $menuBawah ? ' ada-menu-bawah' : '' ?>">
    <a href="#isi" class="sr-only z-50 rounded-lg bg-white px-4 py-3 font-semibold text-primary-800 shadow-angkat focus:not-sr-only focus:fixed focus:start-4 focus:top-4">Lompat ke isi</a>

    <?php // ---------- Bilah submenu atas (F10-07, K154): layar lg ke atas ---------- ?>
    <?php if ($bilahAtas !== [] || $sosial !== []) : ?>
        <div class="hidden bg-primary-900 text-white lg:block" data-bilah-atas>
            <div class="mx-auto flex max-w-screen-xl items-center justify-end gap-4 px-4">
                <?php // Pasang aplikasi dan notifikasi (F12-05): tampil bila peramban mendukungnya (aset/js/aplikasi.js). ?>
                <ul class="flex items-center gap-1 border-e border-white/20 pe-3 text-xs font-semibold" hidden data-wadah-aplikasi>
                    <li hidden data-butir-aplikasi="pasang">
                        <button type="button" class="inline-flex min-h-10 items-center gap-1.5 px-2 text-white/80 hover:text-white" data-pasang-aplikasi>
                            <?= ikon('smartphone', 'size-4 text-primary-300') ?>Pasang aplikasi
                        </button>
                    </li>
                    <?php if ($vapid !== null) : ?>
                        <li hidden data-butir-aplikasi="notifikasi">
                            <button type="button" class="inline-flex min-h-10 items-center gap-1.5 px-2 text-white/80 hover:text-white" aria-pressed="false" data-tombol-notifikasi>
                                <?= ikon('bell', 'size-4 text-primary-300') ?><span data-label-notifikasi>Aktifkan notifikasi</span>
                            </button>
                        </li>
                    <?php endif ?>
                </ul>
                <?php // Bagikan halaman ini (F13-10, K230); di ponsel lewat menu bawah. ?>
                <button type="button" class="inline-flex min-h-10 items-center gap-1.5 border-e border-white/20 pe-3 ps-2 text-xs font-semibold text-white/80 hover:text-white" aria-haspopup="dialog" aria-controls="jendela-bagikan" data-buka-bagikan data-bilah-atas-bagikan>
                    <?= ikon('share-2', 'size-4 text-primary-300') ?>Bagikan
                </button>
                <?php if ($bilahAtas !== []) : ?>
                    <nav aria-label="Menu tambahan">
                        <ul class="flex items-center gap-1 text-xs font-semibold">
                            <?php foreach ($bilahAtas as $butir) : ?>
                                <li>
                                    <a href="<?= esc($butir['alamat']) ?>" class="<?= $butir['aktif'] ? 'text-white underline decoration-oranye-500 decoration-2 underline-offset-4' : 'text-white/80 hover:text-white' ?> inline-flex min-h-10 items-center gap-1.5 px-2"<?= $butir['aktif'] ? ' aria-current="page"' : '' ?><?= $butir['luar'] ? ' target="_blank" rel="noopener"' : '' ?> data-bilah-atas-butir="<?= esc($butir['kunci']) ?>">
                                        <?= ikon($butir['ikon'], 'size-4 text-primary-300') ?><?= esc($butir['label']) ?><?= $butir['luar'] ? '<span class="sr-only"> (di tab baru)</span>' : '' ?>
                                    </a>
                                </li>
                            <?php endforeach ?>
                        </ul>
                    </nav>
                <?php endif ?>
                <?php if ($sosial !== []) : ?>
                    <ul class="flex items-center gap-0.5 border-s border-white/20 ps-3" aria-label="Media sosial" data-bilah-atas-sosial>
                        <?php foreach ($sosial as $media) : ?>
                            <li>
                                <a href="<?= esc($media['alamat']) ?>" target="_blank" rel="noopener" class="inline-flex size-10 items-center justify-center text-white/80 hover:text-white">
                                    <?= ikon($media['ikon'], 'size-4', $media['label'] . ' (di tab baru)') ?>
                                </a>
                            </li>
                        <?php endforeach ?>
                    </ul>
                <?php endif ?>
            </div>
        </div>
    <?php endif ?>
    <?php // ---------- Akhir bilah submenu atas ---------- ?>

    <header class="sticky top-0 z-40 border-b border-gray-200/80 bg-white/90 backdrop-blur" data-kepala-publik>
        <nav class="mx-auto flex max-w-screen-xl items-center gap-2 px-4 py-2.5 lg:gap-6" aria-label="Menu utama">
            <a href="<?= site_url('/') ?>" class="flex min-h-11 min-w-0 flex-1 items-center gap-3 lg:flex-none" data-merek>
                <?php if ($logo !== null) : ?>
                    <img src="<?= esc($logo['alamat']) ?>" class="h-10 w-auto mix-blend-multiply sm:h-12" alt="<?= esc('Logo ' . $acara['nama']) ?>"<?= $logo['ukuran'] === null ? '' : ' width="' . (int) $logo['ukuran']['lebar'] . '" height="' . (int) $logo['ukuran']['tinggi'] . '"' ?>>
                <?php endif ?>
                <span class="flex min-w-0 flex-col leading-tight">
                    <span class="text-sm font-extrabold text-primary-900 sm:text-lg" data-merek-nama><?= esc($acara['nama']) ?></span>
                    <?php if (($acara['seri_tahun'] ?? '') !== '') : ?>
                        <span class="text-xs font-semibold text-oranye-700 sm:text-sm" data-kepala-seri><?= esc($acara['seri_tahun']) ?></span>
                    <?php endif ?>
                </span>
            </a>
            <ul class="hidden flex-1 items-center justify-end gap-1 font-semibold lg:flex" data-menu-utama>
                <?php foreach ($menu as $butir) : ?>
                    <li>
                        <a href="<?= esc($butir['alamat']) ?>" class="<?= $butir['aktif'] ? 'bg-primary-100 text-primary-900' : 'text-gray-700 hover:bg-gray-100 hover:text-primary-700' ?> flex min-h-12 items-center rounded-lg px-3"<?= $butir['aktif'] ? ' aria-current="page"' : '' ?>><?= esc($butir['label']) ?></a>
                    </li>
                <?php endforeach ?>
            </ul>
            <div class="hidden items-center gap-2 lg:flex">
                <?php foreach ($tombol as $t) : ?>
                    <?= komponen('tombol', ['label' => $t['label'], 'href' => $t['alamat'], 'varian' => $t['varian'], 'ikon' => $t['ikon'], 'ikonKanan' => $t['varian'] === 'oranye']) ?>
                <?php endforeach ?>
                <?php if (MenuPublik::ditutup()) : ?>
                    <?= view('tata_letak/_lencana_tutup', [], ['saveData' => false]) ?>
                <?php endif ?>
            </div>
            <?php // Tombol laci di kanan, laci muncul dari kanan (F10-08, permintaan pemilik). ?>
            <button type="button" class="-me-2 inline-flex size-12 shrink-0 items-center justify-center rounded-lg text-primary-900 hover:bg-gray-100 focus:outline-none focus-visible:ring-4 focus-visible:ring-primary-300 lg:hidden" aria-controls="laci-publik" aria-expanded="false" data-buka-laci>
                <?= ikon('menu', 'size-6', 'Buka menu') ?>
            </button>
        </nav>
    </header>

    <?php if ($teksBerjalan !== []) : ?>
        <?= view('tata_letak/_teks_berjalan', ['butir' => $teksBerjalan], ['saveData' => false]) ?>
    <?php endif ?>

    <?= view('tata_letak/_laci_publik', ['menu' => $menu, 'tombol' => $tombol, 'bilahAtas' => $bilahAtas, 'sosial' => $sosial, 'namaAcara' => $acara['nama'], 'vapid' => $vapid], ['saveData' => false]) ?>

    <main id="isi" class="flex-1">
        <?= view('tata_letak/_pesan_tw', [], ['saveData' => false]) ?>
        <?= $this->renderSection('isi') ?>
    </main>

    <footer class="mt-16 border-t border-gray-200 bg-white">
        <div class="mx-auto flex max-w-screen-xl flex-col items-center gap-6 px-4 py-8 text-center sm:flex-row sm:justify-between sm:text-start">
            <div class="text-sm text-gray-600">
                <p data-kaki-teks><?= nl2br(esc($kaki), false) ?></p>
            </div>
            <?php if ($logoKaki !== null) : ?>
                <img src="<?= esc($logoKaki['alamat']) ?>" alt="<?= esc($logoKaki['alt']) ?>" class="h-12 w-auto max-w-full" data-kaki-logo<?= $logoKaki['ukuran'] === null ? '' : ' width="' . (int) $logoKaki['ukuran']['lebar'] . '" height="' . (int) $logoKaki['ukuran']['tinggi'] . '"' ?>>
            <?php endif ?>
        </div>
        <div class="pita-merek h-1.5" aria-hidden="true"></div>
    </footer>

    <?php if ($menuBawah) : ?>
        <?= view('tata_letak/_menu_bawah_publik', ['butir' => MenuPublik::bawah()], ['saveData' => false]) ?>
    <?php endif ?>

    <?php // Salin ID pendaftaran sekali klik (F10-08): ikon untuk aset/js/salin-id.js dan pesan "tersalin". ?>
    <template id="templat-salin-id"><?= ikon('copy', 'salin-id-ikon salin-id-ikon-salin') ?><?= ikon('check', 'salin-id-ikon salin-id-ikon-ok') ?></template>
    <div class="fixed inset-x-0 bottom-24 z-[60] mx-auto w-fit max-w-[calc(100vw-2rem)] rounded-lg bg-primary-900 px-4 py-2.5 text-center text-sm font-semibold text-white shadow-angkat lg:bottom-8" role="status" aria-live="polite" hidden data-salin-pesan data-tanpa-salin></div>

    <?php if ($pengumuman !== null) : ?>
        <?= view('tata_letak/_jendela_pengumuman', ['data' => $pengumuman], ['saveData' => false]) ?>
    <?php endif ?>

    <?= view('tata_letak/_aplikasi_publik', ['vapid' => $vapid, 'banner' => $menuBawah], ['saveData' => false]) ?>

    <?= view('tata_letak/_bagikan_publik', ['judul' => $judulBagikan, 'jalur' => $jalurBagikan], ['saveData' => false]) ?>

    <?php // Asisten Sobat MilkLife (F14-16, K255): tombol mengambang dan panel obrolan, bersakelar. ?>
    <?= view('tata_letak/_asisten', [], ['saveData' => false]) ?>

    <script src="<?= base_url('aset/vendor/flowbite/flowbite.min.js') ?>"></script>
    <script src="<?= aset('js/menu-publik.js') ?>"></script>
    <script src="<?= aset('js/tombol-pdf.js') ?>"></script>
    <script src="<?= aset('js/aplikasi.js') ?>"></script>
    <script src="<?= aset('js/bagikan.js') ?>"></script>
    <script src="<?= aset('js/salin-id.js') ?>"></script>
    <script src="<?= aset('js/tombol-unduh.js') ?>"></script>
    <?php // Bayangan tepi tabel publik yang menggulir mendatar (F14-10, K254). ?>
    <script src="<?= aset('js/tabel-publik.js') ?>"></script>
    <?php // Ketuk untuk menjeda (K238): dipakai teks berjalan dan skrip halaman (carousel pembuka, Our Athletes). ?>
    <script src="<?= aset('js/ketuk-jeda.js') ?>"></script>
    <?php if ($teksBerjalan !== []) : ?>
        <script src="<?= aset('js/teks-berjalan.js') ?>"></script>
    <?php endif ?>
    <?php if ($pengumuman !== null) : ?>
        <script src="<?= aset('js/jendela-pengumuman.js') ?>"></script>
    <?php endif ?>
    <?= $this->renderSection('skrip') ?>
</body>
</html>
