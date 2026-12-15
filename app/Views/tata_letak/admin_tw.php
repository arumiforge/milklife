<?php
/**
 * Tata letak panel admin bertampilan baru (Tahap 9, K140, K141), dari potongan
 * navbar dan sidebar templat Flowbite Pro Admin Dashboard. Halaman berpindah ke
 * sini dengan `$this->extend('tata_letak/admin_tw')` (F9-14 sampai F9-16);
 * tata letak lama Bootstrap dilepas di F9-17. Menu dari
 * `App\Libraries\Panel\MenuAdmin`.
 *
 * Bagian yang diisi tampilan:
 * - `judul`: nama halaman; tab peramban `<judul> – Admin <nama acara>`.
 * - `judul_halaman` (pilihan): `<h1>` di kepala, hanya untuk pembaca layar
 *   (judul yang terlihat sudah ada di jejak, K174 butir 1); bila kosong
 *   memakai `judul`.
 * - `jejak` (pilihan): jejak navigasi dari `admin/_jejak_tw` (K117). Bila
 *   kosong, jejak disusun dari menu dan judul (`MenuAdmin::jejak()`, F10-03),
 *   jadi setiap halaman admin punya jejak. Jejak tampil di kepala halaman.
 * - `isi`: isi halaman, dimulai dari `<h2>`; bungkus dengan
 *   `<div class="p-4 sm:p-6">`.
 * - `kepala` (pilihan): tag tambahan di `<head>`.
 * - `skrip`: `<script src>` tambahan, dimuat paling akhir.
 * - `tabel` (pilihan): halaman dengan tabel data (`<table data-tabel-admin>`)
 *   mengisi bagian ini dengan teks apa pun. jQuery, DataTables (tanpa gaya
 *   Bootstrap), dan `aset/js/tabel-admin.js` lalu dimuat sebelum `skrip`;
 *   gaya tabelnya kelas Tailwind yang dipasang `tabel-admin.js` karena
 *   `<body data-tata="tw">`.
 * - `pesan_singkat` (pilihan, F16-06): halaman tindakan berulang hari lomba
 *   (daftar ulang, isian wasit, isian hasil, cadangan pengganti) mengisi
 *   bagian ini dengan teks apa pun, supaya `pesan_galat` tetap kotak di atas
 *   isi, bukan jendela pesan (K322 butir 2).
 * - `daftar` (pilihan, F16-08): halaman dengan daftar berhalaman
 *   (`<ol|ul data-daftar-berhalaman>`, tanpa tabel data) mengisi bagian ini;
 *   hanya `aset/js/tabel-admin.js` yang dimuat, tanpa jQuery dan DataTables.
 * - Kolom kanan (pilihan, F18-05, K388): `kanan_submenu` (Menu bagian ini,
 *   `komponen('submenu')`), `kanan_panduan` (Panduan, `komponen('panduan')`),
 *   `kanan_ringkasan` (Ringkasan dan keadaan), dan `kanan_tautan` (Tautan
 *   terkait dan unduhan, `komponen('daftar_tautan')`), tampil berurutan di
 *   `komponen('kolom_kanan')`; bagian kosong tidak tampil. Halaman tanpa
 *   keempatnya tetap selebar sekarang. `kanan_lipat` (teks apa pun):
 *   halaman bertabel lebar, kolom kanan bawaannya terlipat (diingat
 *   terpisah).
 *
 * Pesan kilat (`tata_letak/_pesan_tw`, F16-06, K322): `pesan_jendela` dan
 * `pesan_galat` tampil sebagai jendela di tengah layar (`aset/js/pesan-admin.js`),
 * `pesan_sukses` sebagai pesan singkat yang hilang sendiri.
 *
 * Bilah kemajuan di atas halaman (`#bilah-kemajuan`, `aset/js/kemajuan.js`)
 * sama dengan tata letak lama: menyala saat formulir dikirim, tautan dibuka,
 * atau tabel memuat data.
 *
 * Sidebar terang (K305 butir 1, F15-37, menggantikan sidebar biru tua K154):
 * lebar 256 px, latar #fafafa, garis kanan abu-abu; atas logo resmi 32 px
 * (`IsiHalamanDepan::logoMerek()`) dengan nama acara dan "Seri <n> · Panel
 * admin"; menu dari `_menu_admin_tw` (Pengaturan di bagian bawah); paling
 * bawah kartu akun: inisial, nama (menuju Akun), peran, tautan halaman depan
 * publik (tab baru), dan Keluar (`POST` dengan CSRF). Gaya di blok F15-37
 * `masukan.css`. Di layar lebar sidebar bisa dilipat ke ikon saja (tombol di
 * kepala, `aset/js/menu-admin.js`, diingat peramban); skrip itu dimuat di
 * `<head>` supaya lipatan terpasang sebelum halaman tampil.
 *
 * Kepala konten 56 px (K174 butir 1, K305 butir 1): tombol lipat sidebar (di
 * ponsel tombol menu pembuka laci), jejak (judul `<h1>` hanya untuk pembaca
 * layar), dan kotak cari menu di kanan (Ctrl K atau "/",
 * `aset/js/cari-menu.js`, `data-cari-menu`). Di ponsel kotak cari berupa ikon
 * saja dan terbuka menutupi kepala; jejak menjadi satu tautan kembali.
 *
 * Gaya panel (K305 butir 3–6, F15-38): `<body class="panel-admin">` membatasi
 * blok F15-38 `masukan.css` (kartu bersudut 12 px tanpa bayangan) ke panel;
 * komponen tombol, lencana, kartu, peringatan, dan unduh memilih varian
 * panelnya sendiri (`KelasTombol::panel()`); tombol Unduh bermenu
 * (`komponen('menu_unduh')`) diatur `aset/js/menu-unduh.js`.
 *
 * Baris tab (F15-37): halaman anggota butir bertab (`MenuAdmin::barisTab()`)
 * mendapat baris tab yang sama (`komponen('tab')`, `data-tab-menu`) di atas
 * isi, tepat di bawah kepala; tab tingkat 1 bergaris bawah (F18-05, K389).
 *
 * Tiga kolom (F18-05, K388, contoh F18-04 disetujui K415): bila ada isi
 * kolom kanan, `<main>` dan `#kolom-kanan` berdampingan di
 * `[data-tiga-kolom]` mulai 1280 px; kolom kanan bisa dilipat tombol
 * `[data-lipat-kanan]` di kepala. Di bawah 1280 px kepala halaman memuat
 * tombol `[data-buka-kanan="<slot>"]` ("Menu bagian ini", "Panduan", atau
 * "Bagian ini") yang membuka kolom sebagai laci dari kanan. Laci umum
 * (`komponen('laci')`) memakai latar `[data-latar-laci]` yang sama.
 * `aset/js/kolom-kanan.js` dimuat di `<head>` supaya lipatan terpasang
 * sebelum halaman tampil; pilihan lipat menu kiri dan kolom kanan diingat
 * per perangkat.
 *
 * Bilah simpan menempel (F18-06, K391 butir 1, K415): formulir bertanda
 * `data-formulir-simpan` dengan `komponen('bilah_simpan')` di halamannya
 * memunculkan bilah "Ada perubahan belum disimpan" + Simpan di bawah layar
 * begitu isian diubah, dan peringatan peramban bila halaman ditinggalkan
 * (`aset/js/bilah-simpan.js`, dimuat setelah skrip tata letak lain).
 *
 * Ponsel: sidebar menjadi laci bergaya sama (Flowbite `data-drawer-*`) yang
 * dibuka tombol menu di kepala (K131, K133); menu bawah 5 butir Dasbor,
 * Pendaftaran, Atlet, Rekap, Pengaturan (K174 butir 3), butir aktif ikon dan
 * label oranye (K133). Penanda uji: `data-menu-admin="samping|bawah"` pada
 * `<nav>`, `data-kepala-admin` pada `<header>`, `data-pojok-admin` pada blok
 * logo, `data-akun-admin` pada kartu akun dengan `data-nama-admin` dan
 * `data-keluar-admin` di dalamnya, `data-lipat-sidebar` pada tombol lipat.
 *
 * @var CodeIgniter\View\View $this
 */

use App\Controllers\Admin\Pengaturan\AcaraController;
use App\Filters\AdminFilter;
use App\Libraries\AvatarAtlet;
use App\Libraries\IsiHalamanDepan;
use App\Libraries\Panel\MenuAdmin;
use App\Libraries\SesiAdmin;

try {
    $logoMerek = IsiHalamanDepan::logoMerek((new IsiHalamanDepan())->tampilan());
} catch (Throwable) {
    $logoMerek = IsiHalamanDepan::logoMerek([]);
}

$judul        = trim($this->renderSection('judul'));
$judulHalaman = trim($this->renderSection('judul_halaman'));
$judulHalaman = $judulHalaman === '' ? $judul : $judulHalaman;
$judulTab     = ($judul === '' ? '' : $judul . ' – ') . 'Admin ' . esc(AcaraController::namaTampil());
$jejak        = trim($this->renderSection('jejak'));
// Halaman tanpa jejak sendiri memakai jejak dari menu (F10-03).
$jejak = $jejak !== '' ? $jejak : view('admin/_jejak_tw', [
    'jejak' => MenuAdmin::jejak(trim(html_entity_decode(strip_tags($judul === '' ? $judulHalaman : $judul), ENT_QUOTES | ENT_HTML5, 'UTF-8'))),
], ['saveData' => false]);
$pakaiTabel = trim($this->renderSection('tabel')) !== '';
$pakaiDaftar = ! $pakaiTabel && trim($this->renderSection('daftar')) !== '';
$barisTab   = MenuAdmin::barisTab();
$slotKanan  = [
    'submenu'   => trim($this->renderSection('kanan_submenu')),
    'panduan'   => trim($this->renderSection('kanan_panduan')),
    'ringkasan' => trim($this->renderSection('kanan_ringkasan')),
    'tautan'    => trim($this->renderSection('kanan_tautan')),
];
$adaKanan   = array_filter($slotKanan, static fn (string $isi): bool => $isi !== '') !== [];
$kananLipat = $adaKanan && trim($this->renderSection('kanan_lipat')) !== '';
// Tombol pembuka laci kolom kanan di kepala halaman (di bawah 1280 px).
// ikon-sprite: list book-open-text panel-right
$tombolKanan = [];
if ($slotKanan['submenu'] !== '') {
    $tombolKanan[] = ['submenu', 'Menu bagian ini', 'list'];
}
if ($slotKanan['panduan'] !== '') {
    $tombolKanan[] = ['panduan', 'Panduan', 'book-open-text'];
}
if ($adaKanan && $tombolKanan === []) {
    $tombolKanan[] = [$slotKanan['ringkasan'] !== '' ? 'ringkasan' : 'tautan', 'Bagian ini', 'panel-right'];
}
$peran      = SesiAdmin::peran();
$namaAdmin  = (string) session('admin_nama');
$inisial    = AvatarAtlet::inisial($namaAdmin);
$seriAcara  = trim((string) setting('Acara.seri'));
$subjudul   = ($seriAcara !== '' ? 'Seri ' . $seriAcara . ' · ' : '') . (['juri' => 'Panel juri', 'wasit' => 'Panel wasit'][$peran] ?? 'Panel admin');
?>
<!doctype html>
<html lang="id"<?= $kananLipat ? ' data-kanan-bawaan="lipat"' : '' ?>>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="color-scheme" content="light">
    <title><?= $judulTab ?></title>
    <?= view('tata_letak/_ikon_aplikasi', [], ['saveData' => false]) ?>
    <link rel="preload" href="<?= base_url('aset/vendor/inter/inter-latin-wght-normal.woff2') ?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= aset('css/tw.css') ?>">
    <script src="<?= aset('js/menu-admin.js') ?>"></script>
    <script src="<?= aset('js/kolom-kanan.js') ?>"></script>
    <?= $this->renderSection('kepala') ?>
</head>
<body class="panel-admin bg-white" data-tata="tw">
    <div id="bilah-kemajuan" class="fixed inset-x-0 top-0 z-50 h-[3px]" hidden aria-hidden="true">
        <div class="bilah-kemajuan-isi h-full w-0 bg-oranye-500 transition-[width,opacity] duration-300 ease-out [.selesai_&]:opacity-0"></div>
    </div>

    <a href="#isi" class="sr-only z-50 rounded-lg bg-white px-4 py-3 font-semibold text-primary-800 shadow-angkat focus:not-sr-only focus:fixed focus:start-4 focus:top-4">Lompat ke isi</a>

    <header data-kepala-admin class="fixed inset-x-0 top-0 z-30 flex h-14 items-center gap-2 border-b border-gray-200 bg-white px-2 sm:px-4 lg:start-64 lg:px-6">
        <button type="button" data-drawer-target="menu-laci" data-drawer-toggle="menu-laci" aria-controls="menu-laci" class="inline-flex size-11 shrink-0 items-center justify-center rounded-lg text-gray-600 hover:bg-gray-100 lg:hidden">
            <?= ikon('menu', 'size-5', 'Buka menu') ?>
        </button>
        <button type="button" data-lipat-sidebar aria-controls="menu-laci" aria-pressed="false" class="-ms-2 hidden size-9 shrink-0 items-center justify-center rounded-lg text-gray-600 hover:bg-gray-100 focus-visible:outline-2 focus-visible:outline-primary-600 lg:inline-flex" title="Lipat atau buka menu samping">
            <?= ikon('panel-left', 'size-5', 'Lipat menu samping') ?>
        </button>
        <span class="mx-1 hidden h-5 w-px shrink-0 bg-gray-200 lg:block" aria-hidden="true"></span>
        <h1 class="sr-only"><?= $judulHalaman ?></h1>
        <div class="min-w-0 flex-1" data-jejak-kepala><?= $jejak ?></div>
        <div class="group/cari flex shrink-0 items-center justify-end" data-cari-menu>
            <div class="items-center gap-2 bg-white max-sm:absolute max-sm:inset-0 max-sm:z-10 max-sm:hidden max-sm:px-2 max-sm:group-data-terbuka/cari:flex sm:flex sm:w-56 lg:w-64 xl:w-80" id="cari-menu-panel" data-cari-menu-panel hidden>
                <div class="relative min-w-0 flex-1" role="search" aria-label="Cari menu">
                    <label for="cari-menu" class="sr-only">Cari menu</label>
                    <span class="pointer-events-none absolute inset-y-0 start-0 flex items-center ps-3 text-gray-500"><?= ikon('search', 'size-4') ?></span>
                    <input id="cari-menu" type="search" autocomplete="off" spellcheck="false" placeholder="Cari menu…" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="cari-menu-hasil" aria-describedby="cari-menu-petunjuk" aria-keyshortcuts="Control+K /" class="block min-h-11 w-full rounded-lg border border-gray-200 bg-white ps-9 pe-3 text-sm text-gray-900 placeholder:text-gray-500 focus:border-primary-500 focus:ring-primary-500 max-sm:[&::-webkit-search-cancel-button]:appearance-none sm:min-h-9 sm:pe-16" data-cari-menu-isian>
                    <kbd class="pointer-events-none absolute inset-y-0 end-2 my-auto hidden h-5 items-center rounded border border-gray-200 bg-gray-50 px-1.5 font-mono text-[11px] text-gray-500 sm:inline-flex" aria-hidden="true">Ctrl K</kbd>
                    <span id="cari-menu-petunjuk" class="sr-only">Ketik nama menu, pilih dengan panah atas atau bawah, lalu tekan Enter untuk membuka halamannya.</span>
                    <ul id="cari-menu-hasil" role="listbox" aria-label="Menu yang cocok" class="absolute inset-x-0 top-full z-40 mt-1 max-h-80 overflow-y-auto rounded-lg border border-gray-200 bg-white p-1 shadow-lg" data-cari-menu-hasil hidden></ul>
                    <p class="absolute inset-x-0 top-full z-40 mt-1 rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-600 shadow-lg" data-cari-menu-kosong hidden>Tidak ada menu yang cocok.</p>
                    <span class="sr-only" role="status" data-cari-menu-status></span>
                </div>
                <button type="button" class="inline-flex size-11 shrink-0 items-center justify-center rounded-lg text-gray-600 hover:bg-gray-100 sm:hidden" data-cari-menu-tutup>
                    <?= ikon('x', 'size-5', 'Tutup pencarian menu') ?>
                </button>
            </div>
            <button type="button" class="inline-flex size-11 shrink-0 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-700 hover:bg-gray-100 sm:hidden" aria-controls="cari-menu-panel" aria-expanded="false" data-cari-menu-buka hidden>
                <?= ikon('search', 'size-5', 'Cari menu') ?>
            </button>
        </div>
        <?php if ($adaKanan) : ?>
            <div class="flex shrink-0 items-center gap-1.5 xl:hidden" data-tombol-kanan>
                <?php foreach ($tombolKanan as [$slotTombol, $labelTombol, $ikonTombol]) : ?>
                    <button type="button" class="inline-flex min-h-11 shrink-0 items-center gap-2 rounded-lg border border-gray-200 bg-white px-3 text-sm font-semibold text-gray-800 hover:bg-gray-50 focus-visible:outline-2 focus-visible:outline-primary-600 max-sm:size-11 max-sm:justify-center max-sm:px-0 lg:min-h-9" aria-controls="kolom-kanan" aria-expanded="false" data-buka-kanan="<?= $slotTombol ?>">
                        <?= ikon($ikonTombol, 'size-4 shrink-0') ?><span class="max-sm:sr-only"><?= $labelTombol ?></span>
                    </button>
                <?php endforeach ?>
            </div>
            <button type="button" class="hidden size-9 shrink-0 items-center justify-center rounded-lg text-gray-600 hover:bg-gray-100 focus-visible:outline-2 focus-visible:outline-primary-600 xl:inline-flex" aria-controls="kolom-kanan" aria-pressed="false" title="Lipat atau buka kolom kanan" data-lipat-kanan>
                <?= ikon('panel-right', 'size-5', 'Lipat kolom kanan') ?>
            </button>
        <?php endif ?>
    </header>

    <aside id="menu-laci" class="menu-admin fixed start-0 top-0 z-40 flex h-dvh w-64 -translate-x-full flex-col transition-[transform,width] lg:z-30 lg:translate-x-0" tabindex="-1" aria-label="Menu panel admin">
        <div class="flex h-14 shrink-0 items-center gap-2 ps-4 pe-1" data-pojok-admin>
            <a href="<?= site_url(AdminFilter::halamanAwal($peran)) ?>" class="flex min-w-0 flex-1 items-center gap-2.5 rounded-lg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600" data-merek-admin>
                <span class="inline-flex size-8 shrink-0 items-center justify-center">
                    <?php if ($logoMerek !== null) : ?>
                        <img src="<?= esc($logoMerek['alamat']) ?>" class="max-h-8 w-auto max-w-8 object-contain" alt=""<?= $logoMerek['ukuran'] === null ? '' : ' width="' . (int) $logoMerek['ukuran']['lebar'] . '" height="' . (int) $logoMerek['ukuran']['tinggi'] . '"' ?> data-logo-merek>
                    <?php else : ?>
                        <?= ikon('zap', 'size-6 text-slate-700') ?>
                    <?php endif ?>
                </span>
                <span class="min-w-0 leading-tight" data-merek-teks><span class="block truncate text-sm font-bold text-slate-900" title="<?= esc(AcaraController::namaTampil(), 'attr') ?>"><?= esc(AcaraController::namaTampil()) ?></span> <span class="block truncate text-xs text-gray-500" data-merek-sub><?= esc($subjudul) ?></span></span>
            </a>
            <button type="button" data-drawer-hide="menu-laci" aria-controls="menu-laci" class="inline-flex size-11 shrink-0 items-center justify-center rounded-lg text-gray-600 hover:bg-gray-100 lg:hidden">
                <?= ikon('x', 'size-5', 'Tutup menu') ?>
            </button>
        </div>
        <nav aria-label="Menu admin" class="flex min-h-0 flex-1 flex-col" data-menu-admin="samping">
            <?= view('tata_letak/_menu_admin_tw', ['tempatMenu' => 'samping'], ['saveData' => false]) ?>
        </nav>
        <div class="menu-admin-akun" data-akun-admin>
            <span class="menu-admin-inisial" aria-hidden="true"><?= $inisial === '' ? ikon('user', 'size-4') : esc($inisial) ?></span>
            <a href="<?= site_url('admin/akun') ?>" class="min-w-0 flex-1 rounded-lg leading-tight" data-nama-admin data-akun-teks title="Buka Akun: ganti nama dan kata sandi">
                <span class="sr-only">Masuk sebagai</span>
                <span class="block truncate text-sm font-semibold text-slate-900"><?= esc($namaAdmin) ?></span>
                <span class="block truncate text-xs text-gray-500"><?= esc($peran) ?></span>
            </a>
            <span class="flex shrink-0 items-center" data-akun-aksi>
                <a href="<?= site_url('/') ?>" target="_blank" rel="noopener" data-menu-halaman-depan class="inline-flex size-9 items-center justify-center rounded-lg text-gray-500 hover:bg-gray-200 hover:text-slate-900" title="Lihat halaman depan">
                    <?= ikon('external-link', 'size-4', 'Lihat halaman depan (tab baru)') ?>
                </a>
                <form action="<?= site_url('admin/keluar') ?>" method="post">
                    <?= csrf_field() ?>
                    <button type="submit" class="inline-flex size-9 items-center justify-center rounded-lg text-gray-500 hover:bg-gray-200 hover:text-slate-900" title="Keluar" data-keluar-admin>
                        <?= ikon('log-out', 'size-4') ?><span class="sr-only">Keluar</span>
                    </button>
                </form>
            </span>
        </div>
    </aside>

    <div class="pb-20 pt-14 lg:ps-64 lg:pb-0" data-isi-admin>
        <?php if ($adaKanan) : ?>
        <div class="xl:flex xl:items-start" data-tiga-kolom>
        <?php endif ?>
        <main id="isi"<?= $adaKanan ? ' class="min-w-0 flex-1"' : '' ?>>
            <?php if ($barisTab !== null) : ?>
                <div class="px-4 pt-3 sm:px-6" data-baris-tab>
                    <?= komponen('tab', [
                        'label'   => 'Halaman ' . $barisTab['butir']['label'],
                        'gaya'    => 'garis',
                        'atribut' => ['data-tab-menu' => $barisTab['butir']['alamat']],
                        'butir'   => array_map(static fn (array $tab): array => [
                            'label'  => $tab['label'],
                            'pendek' => $tab['pendek'] ?? null,
                            'href'   => site_url($tab['alamat']),
                            'aktif'  => $tab['aktif'],
                        ], $barisTab['tab']),
                    ]) ?>
                </div>
            <?php endif ?>
            <?= view('tata_letak/_pesan_tw', ['panel' => true, 'singkat' => trim($this->renderSection('pesan_singkat')) !== ''], ['saveData' => false]) ?>
            <?= $this->renderSection('isi') ?>
        </main>
        <?php if ($adaKanan) : ?>
            <?= komponen('kolom_kanan', ['slot' => $slotKanan]) ?>
        </div>
        <?php endif ?>
    </div>

    <div class="latar-laci" hidden data-latar-laci></div>

    <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-gray-200 bg-white pb-[env(safe-area-inset-bottom)] lg:hidden" aria-label="Menu bawah" data-menu-admin="bawah">
        <?= view('tata_letak/_menu_admin_tw', ['tempatMenu' => 'bawah'], ['saveData' => false]) ?>
    </nav>

    <script src="<?= base_url('aset/vendor/flowbite/flowbite.min.js') ?>"></script>
    <?php // Unggah dan unduh di latar (K374); sebelum kemajuan.js supaya bilah atas tidak ikut menyala. ?>
    <script src="<?= aset('js/proses-berkas.js') ?>"></script>
    <script src="<?= aset('js/pilih-berkas.js') ?>"></script>
    <script src="<?= aset('js/kemajuan.js') ?>"></script>
    <script src="<?= aset('js/cari-menu.js') ?>"></script>
    <script src="<?= aset('js/panel-ringkas.js') ?>"></script>
    <script src="<?= aset('js/tombol-unduh.js') ?>"></script>
    <script src="<?= aset('js/tombol-pdf.js') ?>"></script>
    <script src="<?= aset('js/menu-unduh.js') ?>"></script>
    <?php // Bilah simpan menempel (F18-06, K391 butir 1); token CSRF tidak dihitung sebagai perubahan. ?>
    <script src="<?= aset('js/bilah-simpan.js') ?>" data-csrf-nama="<?= esc(csrf_token(), 'attr') ?>"></script>
    <?php if ($pakaiTabel) : ?>
    <script src="<?= aset('vendor/jquery/jquery.min.js') ?>"></script>
    <script src="<?= aset('vendor/datatables/js/dataTables.min.js') ?>"></script>
    <script src="<?= aset('js/tabel-admin.js') ?>"></script>
    <?php elseif ($pakaiDaftar) : ?>
    <script src="<?= aset('js/tabel-admin.js') ?>"></script>
    <?php endif ?>
    <?= $this->renderSection('skrip') ?>
</body>
</html>
