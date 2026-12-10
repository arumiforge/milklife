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
 * Navigasi F10-07 (K154), kepala F15-30 (K310): kepala `fixed` dengan menu
 * kiri (`nav[aria-label="Menu utama"]`, layar `lg`), logo acara di tengah, dan
 * di kanan tombol kepala (bawaan Cek Pendaftaran dan Daftar saat buka, Cek
 * Jadwal pada masa lomba; diatur `TombolMenuPublik`, F16-02, K319) dan menu
 * Lainnya (`data-menu-lainnya`); setelah digulir menjadi kapsul melayang
 * (`aset/js/kepala-publik.js`, gaya F15-30 di `masukan.css`). `<body>` diberi
 * ruang atas setinggi bilah penuh. Laci kanan ponsel
 * (`tata_letak/_laci_publik`, `aset/js/menu-publik.js`) dan menu bawah ponsel
 * (`tata_letak/_menu_bawah_publik`) tetap. Halaman yang menampilkan menu bawah
 * diberi ruang bawah di `<body>` supaya isinya tidak tertutup.
 *
 * Teks berjalan (`tata_letak/_teks_berjalan`, F12-06) tepat di bawah kepala,
 * ikut tergulir; jendela pengumuman (`tata_letak/_jendela_pengumuman`) di
 * akhir `<body>`. Keduanya bersakelar di Pengaturan (bawaan mati) dan tidak
 * tampil bila datanya gagal dibaca (misalnya tabel belum dimigrasi).
 *
 * Bagikan (F13-10, K230): tombol `[data-buka-bagikan]` di menu Lainnya dan
 * menu bawah ponsel membuka panel `tata_letak/_bagikan_publik`
 * (`aset/js/bagikan.js`) dengan tautan aplikasi, salin tautan, dan kode QR.
 *
 * Pasang aplikasi dan notifikasi (F12-05, K201): tombol di menu Lainnya dan
 * laci, jendela petunjuk iPhone, banner pasang aplikasi (F13-09, K227; tidak
 * di wizard yang memakai `tanpa_menu_bawah`), dan data untuk
 * `aset/js/aplikasi.js` di `tata_letak/_aplikasi_publik`; tombol notifikasi
 * hanya bila kunci VAPID ada.
 *
 * Sponsor (F15-40): bagian "Didukung oleh" (`tata_letak/_sponsor`) tepat di
 * atas kaki, kecuali di wizard (`tanpa_menu_bawah`), daftar videotron
 * (`layar`), dan bukti (`bukti/*`); tidak ditulis bila tidak
 * ada sponsor yang tampil (Pengaturan > Sponsor).
 *
 * Menu dari `App\Libraries\MenuPublik`. Kaki putih empat kolom (F16-01,
 * K318 butir 2): media sosial, Tautan (Sobat MilkLife bila asisten tampil,
 * Pasang aplikasi bila peramban mendukung, Masuk panitia), narahubung WA, dan
 * logo Bakti Olahraga Djarum Foundation (K84); kolom yang kosong tidak
 * ditulis. Baris bawah bergradasi biru (K318 butir 3): hak cipta di kiri,
 * teks kaki admin (`IsiHalamanDepan::kaki()`) di kanan.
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

// Tombol dan menu dari satu sumber aturan (F16-02, K319), dibaca sekali per halaman.
$aturanMenu    = MenuPublik::aturan();
$menu          = MenuPublik::butir($aturanMenu);
$menuUtama     = MenuPublik::utama($aturanMenu);
$tombol        = MenuPublik::tombol($aturanMenu);
$bilahAtas     = MenuPublik::bilahAtas($aturanMenu);
$lainnya       = MenuPublik::lainnya($aturanMenu);
$tombolLainnya = MenuPublik::tombolLainnya($aturanMenu);
$sosial    = MenuPublik::mediaSosial();
$kaki      = IsiHalamanDepan::kaki();
// Asisten Sobat MilkLife (F14-16): dirender lebih dulu supaya butir Sobat di
// kaki (F16-01) hanya tampil bila tombol mengambangnya juga tampil.
$asisten   = view('tata_letak/_asisten', [], ['saveData' => false]);
$adaSobat  = str_contains($asisten, 'data-buka-asisten');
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
    // Narahubung WA untuk kolom kontak kaki (F15-30).
    $narahubung = $isiDepan->narahubung();
} catch (Throwable) {
    $acara      = ['nama' => 'MilkLife Athletics Challenge', 'seri_tahun' => ''];
    $logo       = IsiHalamanDepan::logoMerek([]);
    $logoKaki   = IsiHalamanDepan::logoDjarum([]);
    $narahubung = [];
}
// Tahun hak cipta kaki: tahun acara di Pengaturan, atau tahun berjalan.
try {
    $tahunKaki = trim((string) setting('Acara.tahun'));
} catch (Throwable) {
    $tahunKaki = '';
}
$tahunKaki = $tahunKaki !== '' ? $tahunKaki : date('Y');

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
<body class="ada-kepala-publik flex min-h-screen flex-col bg-slate-50<?= $menuBawah ? ' ada-menu-bawah' : '' ?>">
    <a href="#isi" class="sr-only z-50 rounded-lg bg-white px-4 py-3 font-semibold text-primary-800 shadow-angkat focus:not-sr-only focus:fixed focus:start-4 focus:top-4">Lompat ke isi</a>

    <?php // ---------- Kepala logo tengah (F15-30, K310) ----------
    // Bilah `fixed` tiga kolom: menu kiri (lg), logo acara di tengah, aksi kanan.
    // `aset/js/kepala-publik.js` memberi `data-kepala-siap` (bilah tanpa latar,
    // menyatu dengan halaman) dan `data-kapsul` setelah halaman digulir melewati
    // penanda 24 px; tanpa JavaScript bilah tetap berlatar putih.
    // Bilah utilitas biru lama (K154) dihapus: isinya pindah ke menu Lainnya,
    // Masuk panitia dan media sosial ke kaki halaman (K300 butir 4). ?>
    <div class="kepala-penanda" aria-hidden="true" data-penanda-kepala></div>
    <header class="kepala-publik" data-kepala-publik>
        <div class="kepala-bilah">
            <nav class="kepala-menu" aria-label="Menu utama">
                <ul class="flex items-center gap-1" data-menu-utama>
                    <?php foreach ($menuUtama as $butir) : ?>
                        <li>
                            <a href="<?= esc($butir['alamat']) ?>" class="kepala-menu-butir"<?= $butir['aktif'] ? ' aria-current="page"' : '' ?><?= $butir['luar'] ? ' target="_blank" rel="noopener"' : '' ?> data-menu-utama-butir="<?= esc($butir['kunci'], 'attr') ?>"><?= esc($butir['label']) ?><?= $butir['luar'] ? '<span class="sr-only"> (di tab baru)</span>' : '' ?></a>
                        </li>
                    <?php endforeach ?>
                </ul>
            </nav>

            <a href="<?= site_url('/') ?>" class="kepala-logo" data-merek>
                <?php if ($logo !== null) : ?>
                    <img src="<?= esc($logo['alamat']) ?>" alt="<?= esc($acara['nama']) ?>"<?= $logo['ukuran'] === null ? '' : ' width="' . (int) $logo['ukuran']['lebar'] . '" height="' . (int) $logo['ukuran']['tinggi'] . '"' ?>>
                <?php else : ?>
                    <?php // Tanpa berkas logo: nama acara sebagai teks supaya kepala tidak kosong. ?>
                    <span class="kepala-logo-teks" data-merek-nama><?= esc($acara['nama']) ?></span>
                <?php endif ?>
            </a>

            <div class="kepala-aksi">
                <div class="kepala-aksi-lebar">
                    <?php foreach ($tombol as $t) : ?>
                        <a href="<?= esc($t['alamat']) ?>" class="kepala-tombol <?= $t['varian'] === 'oranye' ? 'kepala-tombol-oranye' : 'kepala-tombol-utama' ?>" data-kepala-tombol="<?= esc($t['kode'], 'attr') ?>">
                            <?php // Tombol berteks tanpa ikon (F17-33, K359). ?><?= esc($t['label']) ?>
                        </a>
                    <?php endforeach ?>

                    <?php // Menu Lainnya (K300 butir 4, K310): Esc menutup dan fokus kembali ke tombol (aset/js/kepala-publik.js). ?>
                    <div class="relative" data-lainnya>
                        <button type="button" class="kepala-tombol kepala-tombol-garis" aria-expanded="false" aria-controls="menu-lainnya" data-buka-lainnya>
                            Lainnya<?= ikon('chevron-down', 'kepala-lainnya-panah size-4 shrink-0') ?>
                        </button>
                        <div id="menu-lainnya" class="kepala-lainnya-panel" hidden data-menu-lainnya>
                            <ul class="space-y-0.5">
                                <?php foreach ($lainnya as $butir) : ?>
                                    <li>
                                        <a href="<?= esc($butir['alamat']) ?>" class="kepala-lainnya-butir"<?= $butir['aktif'] ? ' aria-current="page"' : '' ?><?= $butir['luar'] ? ' target="_blank" rel="noopener"' : '' ?> data-lainnya-butir="<?= esc($butir['kunci']) ?>">
                                            <?= ikon($butir['ikon'], 'size-5 shrink-0 text-primary-700') ?><?= esc($butir['label']) ?><?= $butir['luar'] ? '<span class="sr-only"> (di tab baru)</span>' : '' ?>
                                        </a>
                                    </li>
                                <?php endforeach ?>
                                <?php if (in_array('bagikan', $tombolLainnya, true)) : ?>
                                    <li>
                                        <?php // Bagikan halaman ini (F13-10, K230); di ponsel lewat menu bawah. ?>
                                        <button type="button" class="kepala-lainnya-butir" aria-haspopup="dialog" aria-controls="jendela-bagikan" data-buka-bagikan data-lainnya-butir="bagikan">
                                            <?= ikon('share-2', 'size-5 shrink-0 text-primary-700') ?>Bagikan
                                        </button>
                                    </li>
                                <?php endif ?>
                            </ul>
                            <?php // Notifikasi dan pasang aplikasi (F12-05): tampil bila peramban mendukungnya (aset/js/aplikasi.js). ?>
                            <ul class="mt-1 space-y-0.5 border-t border-gray-200 pt-1" hidden data-wadah-aplikasi>
                                <?php if ($vapid !== null && in_array('notifikasi', $tombolLainnya, true)) : ?>
                                    <li hidden data-butir-aplikasi="notifikasi">
                                        <button type="button" class="kepala-lainnya-butir" aria-pressed="false" data-tombol-notifikasi>
                                            <?= ikon('bell', 'size-5 shrink-0 text-primary-700') ?><span data-label-notifikasi>Aktifkan notifikasi</span>
                                        </button>
                                    </li>
                                <?php endif ?>
                                <?php if (in_array('aplikasi', $tombolLainnya, true)) : ?>
                                    <li hidden data-butir-aplikasi="pasang">
                                        <button type="button" class="kepala-lainnya-butir" data-pasang-aplikasi>
                                            <?= ikon('smartphone', 'size-5 shrink-0 text-primary-700') ?>Pasang aplikasi
                                        </button>
                                    </li>
                                <?php endif ?>
                            </ul>
                        </div>
                    </div>
                </div>

                <?php // Tombol laci di kanan, laci muncul dari kanan (F10-08, K168); hanya di bawah lg. ?>
                <button type="button" class="kepala-tombol-laci" aria-controls="laci-publik" aria-expanded="false" data-buka-laci>
                    <?= ikon('menu', 'size-6', 'Buka menu') ?>
                </button>
            </div>
        </div>
    </header>
    <?php // ---------- Akhir kepala ---------- ?>

    <?php if ($teksBerjalan !== []) : ?>
        <?= view('tata_letak/_teks_berjalan', ['butir' => $teksBerjalan], ['saveData' => false]) ?>
    <?php endif ?>

    <?= view('tata_letak/_laci_publik', ['menu' => $menu, 'tombol' => $tombol, 'bilahAtas' => $bilahAtas, 'tombolLainnya' => $tombolLainnya, 'sosial' => $sosial, 'namaAcara' => $acara['nama'], 'vapid' => $vapid], ['saveData' => false]) ?>

    <main id="isi" class="flex-1">
        <?= view('tata_letak/_pesan_tw', [], ['saveData' => false]) ?>
        <?= $this->renderSection('isi') ?>
    </main>

    <?php // Bagian "Didukung oleh" tepat di atas kaki (F15-40); tidak di wizard pendaftaran, daftar videotron, dan bukti. ?>
    <?php if ($menuBawah && ! url_is('layar') && ! url_is('layar/*') && ! url_is('bukti/*')) : ?>
        <?= view('tata_letak/_sponsor', ['sponsor' => App\Models\SponsorModel::untukTataLetak()], ['saveData' => false]) ?>
    <?php endif ?>

    <?php // ---------- Kaki empat kolom (F16-01, K318 butir 2 dan 3) ----------
    // Putih bergaris atas tipis: media sosial, Tautan, Kontak, logo Djarum.
    // Kolom yang kosong tidak ditulis; kisi mengikuti jumlah kolom yang ada.
    // Di ponsel bersusun dan rata tengah (K168 butir 9). Baris bawah
    // bergradasi biru: hak cipta di kiri, teks kaki admin di kanan.
    $kolomKaki = 1 + ($sosial !== [] ? 1 : 0) + ($narahubung !== [] ? 1 : 0) + ($logoKaki !== null ? 1 : 0);
    $kisiKaki  = [
        1 => '',
        2 => 'sm:grid-cols-2',
        3 => 'lg:grid-cols-3',
        4 => 'sm:grid-cols-2 lg:grid-cols-4',
    ][$kolomKaki]; ?>
    <footer class="kaki-publik" data-kaki-publik>
        <div class="mx-auto grid max-w-screen-xl gap-10 px-4 py-12 text-center sm:px-6 lg:gap-12 lg:px-8 lg:text-start <?= $kisiKaki ?>" data-kaki-kisi="<?= $kolomKaki ?>">
            <?php if ($sosial !== []) : ?>
                <div data-kaki-kolom="sosial">
                    <h2 class="kaki-judul">Media sosial</h2>
                    <ul class="mt-3 flex flex-wrap justify-center gap-2 lg:justify-start" aria-label="Media sosial" data-kaki-sosial>
                        <?php foreach ($sosial as $media) : ?>
                            <li>
                                <a href="<?= esc($media['alamat']) ?>" target="_blank" rel="noopener" class="kaki-sosial">
                                    <?= ikon($media['ikon'], 'size-5', $media['label'] . ' (di tab baru)') ?>
                                </a>
                            </li>
                        <?php endforeach ?>
                    </ul>
                </div>
            <?php endif ?>

            <nav aria-labelledby="kaki-judul-tautan" data-kaki-kolom="tautan">
                <h2 id="kaki-judul-tautan" class="kaki-judul">Tautan</h2>
                <ul class="mt-3 flex flex-col items-center lg:items-start" data-kaki-tautan>
                    <?php if ($adaSobat) : ?>
                        <li>
                            <?php // Membuka panel Sobat lewat tombol mengambangnya (aset/js/asisten-muat.js). ?>
                            <button type="button" class="kaki-tautan" aria-haspopup="dialog" aria-controls="panel-asisten" aria-expanded="false" data-kaki-sobat><?= ikon('bot', 'size-4 shrink-0 text-primary-700') ?>Sobat MilkLife</button>
                        </li>
                    <?php endif ?>
                    <?php // Tampil bila peramban bisa memasang aplikasi dan aplikasi belum terpasang (aset/js/aplikasi.js). ?>
                    <li hidden data-butir-aplikasi="pasang">
                        <button type="button" class="kaki-tautan" data-pasang-aplikasi data-kaki-pasang><?= ikon('smartphone', 'size-4 shrink-0 text-primary-700') ?>Pasang aplikasi</button>
                    </li>
                    <li>
                        <a href="<?= site_url('admin/masuk') ?>" class="kaki-tautan" data-kaki-masuk><?= ikon('lock', 'size-4 shrink-0 text-primary-700') ?>Masuk panitia</a>
                    </li>
                </ul>
            </nav>

            <?php if ($narahubung !== []) : ?>
                <div data-kaki-kolom="kontak">
                    <h2 class="kaki-judul">Kontak</h2>
                    <ul class="mt-3 flex flex-col items-center lg:items-start" data-kaki-kontak>
                        <?php foreach ($narahubung as $orang) : ?>
                            <li>
                                <a href="<?= esc($orang['alamat']) ?>" target="_blank" rel="noopener" class="kaki-tautan">
                                    <?= view('tata_letak/_ikon_wa', ['kelas' => 'size-4 shrink-0 text-primary-700'], ['saveData' => false]) ?>
                                    <span><?= esc($orang['nama'] !== '' ? $orang['nama'] . ': ' : '') ?><span class="tabular-nums"><?= esc($orang['nomor']) ?></span><span class="sr-only"> (WhatsApp, di tab baru)</span></span>
                                </a>
                            </li>
                        <?php endforeach ?>
                    </ul>
                </div>
            <?php endif ?>

            <?php if ($logoKaki !== null) : ?>
                <div class="flex justify-center lg:justify-end" data-kaki-kolom="logo">
                    <?php // Logo penyelenggara utuh (K84), langsung di atas latar putih. ?>
                    <img src="<?= esc($logoKaki['alamat']) ?>" alt="<?= esc($logoKaki['alt']) ?>" class="h-14 w-auto max-w-full object-contain" data-kaki-logo<?= $logoKaki['ukuran'] === null ? '' : ' width="' . (int) $logoKaki['ukuran']['lebar'] . '" height="' . (int) $logoKaki['ukuran']['tinggi'] . '"' ?>>
                </div>
            <?php endif ?>
        </div>
        <div class="kaki-bawah" data-kaki-bawah>
            <div class="mx-auto flex max-w-screen-xl flex-col items-center gap-2 px-4 text-center text-xs sm:px-6 lg:flex-row lg:items-start lg:justify-between lg:gap-8 lg:px-8 lg:text-start">
                <p class="font-semibold text-white" data-kaki-hak-cipta>&copy; <?= esc(trim($tahunKaki . ' ' . $acara['nama'])) ?></p>
                <?php if (trim($kaki) !== '') : ?>
                    <p class="text-primary-100 lg:text-end" data-kaki-teks><?= nl2br(esc($kaki), false) ?></p>
                <?php endif ?>
            </div>
        </div>
    </footer>
    <?php // ---------- Akhir kaki ---------- ?>

    <?php if ($menuBawah) : ?>
        <?= view('tata_letak/_menu_bawah_publik', ['butir' => MenuPublik::bawah($aturanMenu)], ['saveData' => false]) ?>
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
    <?= $asisten ?>

    <script src="<?= base_url('aset/vendor/flowbite/flowbite.min.js') ?>"></script>
    <?php // Unggah dan unduh di latar (K374); sebelum kemajuan.js di skrip halaman. ?>
    <script src="<?= aset('js/proses-berkas.js') ?>"></script>
    <script src="<?= aset('js/menu-publik.js') ?>"></script>
    <script src="<?= aset('js/kepala-publik.js') ?>"></script>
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
