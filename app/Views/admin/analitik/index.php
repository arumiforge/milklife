<?php
/**
 * Analitik (F13-13): grafik dan tabel lengkap dalam empat tab, terpisah dari
 * Dasbor. Data dari `AnalitikController`; tiap tab dimuat
 * `aset/js/analitik.js` dari `admin/analitik/<bagian>/data` saat pertama kali
 * dibuka (lalu disimpan di peramban sampai saringan berubah atau Muat ulang
 * ditekan). Grafik digambar ApexCharts; setiap grafik punya tabel datanya
 * (`data-tabel-klien`, `tabel-admin.js`) sebagai pengganti teks dan unduhan
 * Excel per tabel.
 *
 * Saringan `#saringan-analitik` (kelompok umur, putra/putri, kabupaten)
 * dikirim bersama setiap permintaan data dan unduhan, dan ditulis ke alamat
 * halaman. Tab aktif disimpan di `#<bagian>`.
 *
 * Setiap kartu grafik mendapat tombol ikon "Unduh grafik … sebagai gambar"
 * (F14-13, K250) dari templat `#tombol-unduh-grafik` (gaya
 * `komponen('tombol_unduh')`, K174, tetapi `<button>` karena gambarnya dibuat
 * di peramban). `analitik.js` menyusun PNG berlatar putih: judul,
 * keterangan, grafik, dan keterangan data; huruf grafik Inter dari
 * `data-huruf`.
 *
 * ikon-sprite: chart-no-axes-combined file-spreadsheet refresh-cw circle-x table
 * ikon-sprite: arrow-down users scan-qr-code trophy wallet image-down
 *
 * @var CodeIgniter\View\View                                                                 $this
 * @var array{ku: array<string, string>, jk: array<string, string>, kabupaten: array<string, string>} $pilihan
 * @var App\Libraries\Panel\AnalitikSaringan                                                  $saringan
 */

use App\Libraries\Panel\Analitik;

$kotakPilih = 'block min-h-11 w-full rounded-lg border border-gray-300 bg-white p-2.5 text-base text-gray-900 focus:border-primary-600 focus:ring-4 focus:ring-primary-100 sm:text-sm';
$labelIsian = 'mb-1.5 block text-sm font-semibold text-gray-900';
$ikonTab    = ['pendaftaran' => 'users', 'kehadiran' => 'scan-qr-code', 'hasil' => 'trophy', 'keuangan' => 'wallet'];
$pendek     = ['pendaftaran' => 'Pendaftaran', 'kehadiran' => 'Kehadiran', 'hasil' => 'Hasil', 'keuangan' => 'Keuangan'];
$isian      = [
    'ku'        => ['Kelompok umur', 'Semua kelompok umur', $saringan->ku === null ? '' : (string) $saringan->ku],
    'jk'        => ['Putra atau putri', 'Putra dan putri', (string) $saringan->jk],
    'kabupaten' => ['Kabupaten', 'Semua kabupaten', (string) $saringan->kabupaten],
];
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('tabel') ?>ya<?= $this->endSection() ?>

<?= $this->section('judul') ?>Analitik<?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Analitik<?= $this->endSection() ?>

<?= $this->section('jejak') ?><?= view('admin/_jejak_tw', ['jejak' => [['label' => 'Analitik']]], ['saveData' => false]) ?><?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="min-w-0 space-y-4 p-4 sm:px-6 sm:py-4" id="analitik">
    <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-saringan-analitik">
        <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-1">
            <div class="min-w-0">
                <h2 class="flex items-center gap-2 text-lg font-bold text-gray-900" id="judul-saringan-analitik"><?= ikon('chart-no-axes-combined', 'size-5 text-primary-700') ?> Grafik dan data lengkap</h2>
                <p class="mt-1 text-sm text-gray-600">Setiap grafik punya tabel data di bawahnya. Tabel bisa diunduh sebagai Excel.</p>
            </div>
        </div>
        <form id="saringan-analitik" class="mt-3 grid grid-cols-1 items-end gap-3 sm:grid-cols-2 lg:grid-cols-4" method="get" action="<?= site_url('admin/analitik') ?>" role="search" aria-label="Saring analitik">
            <?php foreach ($isian as $nama => [$label, $semua, $nilai]) : ?>
                <div class="min-w-0">
                    <label class="<?= $labelIsian ?>" for="saring-<?= $nama ?>"><?= $label ?></label>
                    <select class="<?= $kotakPilih ?>" id="saring-<?= $nama ?>" name="<?= $nama ?>">
                        <option value=""><?= $semua ?></option>
                        <?php foreach ($pilihan[$nama] as $kode => $teks) : ?>
                            <option value="<?= esc((string) $kode, 'attr') ?>"<?= $nilai === (string) $kode ? ' selected' : '' ?>><?= esc($teks) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
            <?php endforeach ?>
            <div class="flex flex-wrap gap-2">
                <noscript><?= komponen('tombol', ['label' => 'Terapkan', 'tipe' => 'submit']) ?></noscript>
                <?= komponen('tombol', ['label' => 'Kosongkan saringan', 'href' => site_url('admin/analitik'), 'varian' => 'kedua', 'ikon' => 'circle-x', 'atribut' => ['data-kosongkan-saringan' => '']]) ?>
            </div>
        </form>
    </section>

    <div class="min-w-0">
        <div class="-mx-4 flex gap-1 overflow-x-auto border-b border-gray-200 px-4 sm:mx-0 sm:px-0" role="tablist" aria-label="Bagian analitik" id="tab-analitik">
            <?php foreach (Analitik::BAGIAN as $kode => $judul) : ?>
                <?php $pertama = $kode === array_key_first(Analitik::BAGIAN); ?>
                <button type="button" role="tab" id="tab-<?= $kode ?>" aria-controls="bagian-<?= $kode ?>" aria-selected="<?= $pertama ? 'true' : 'false' ?>"<?= $pertama ? '' : ' tabindex="-1"' ?>
                    class="-mb-px inline-flex min-h-11 shrink-0 items-center gap-2 whitespace-nowrap border-b-2 border-transparent px-3 text-sm font-semibold text-gray-600 hover:border-gray-300 hover:text-gray-900 aria-selected:border-primary-700 aria-selected:text-primary-700"
                    data-tab-analitik="<?= $kode ?>">
                    <?= ikon($ikonTab[$kode], 'size-4') ?><span class="sm:hidden"><?= $pendek[$kode] ?></span><span class="hidden sm:inline"><?= esc($judul) ?></span>
                </button>
            <?php endforeach ?>
        </div>

        <?php foreach (Analitik::BAGIAN as $kode => $judul) : ?>
            <?php $pertama = $kode === array_key_first(Analitik::BAGIAN); ?>
            <section class="min-w-0 space-y-4 pt-4" role="tabpanel" id="bagian-<?= $kode ?>" aria-labelledby="tab-<?= $kode ?>" tabindex="0"
                data-bagian="<?= $kode ?>" data-alamat="<?= site_url('admin/analitik/' . $kode . '/data') ?>" data-excel="<?= site_url('admin/analitik/' . $kode . '/excel') ?>"<?= $pertama ? '' : ' hidden' ?>>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="text-lg font-bold text-gray-900"><?= esc($judul) ?></h2>
                        <p class="text-sm text-gray-600" data-keterangan-bagian aria-live="polite"></p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <?= komponen('tombol', ['label' => 'Muat ulang data', 'varian' => 'kedua', 'ukuran' => 'kecil', 'ikon' => 'refresh-cw', 'atribut' => ['data-muat-ulang' => '']]) ?>
                        <?= komponen('tombol', ['label' => 'Unduh semua tabel', 'href' => site_url('admin/analitik/' . $kode . '/excel'), 'varian' => 'kedua', 'ukuran' => 'kecil', 'ikon' => 'file-spreadsheet', 'atribut' => ['data-excel-semua' => '']]) ?>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3 md:grid-cols-4" data-angka-bagian></div>
                <div class="grid grid-cols-1 gap-4 lg:grid-cols-6" data-grafik-bagian>
                    <div class="rounded-2xl border border-gray-200 bg-white p-4 lg:col-span-6"><?= komponen('kerangka', ['jenis' => 'grafik', 'label' => 'Memuat ' . $judul . '…']) ?></div>
                </div>
                <div class="space-y-4" data-tabel-bagian></div>
            </section>
        <?php endforeach ?>
    </div>
</div>

<template id="kerangka-grafik"><?= komponen('kerangka', ['jenis' => 'grafik', 'label' => 'Memuat grafik…']) ?></template>
<template id="tombol-unduh-grafik"><button type="button" class="group/unduh relative inline-flex size-11 shrink-0 items-center justify-center rounded-lg border border-gray-300 bg-white text-primary-700 hover:bg-gray-50 focus:outline-none focus:ring-4 focus:ring-gray-100 aria-disabled:cursor-wait aria-disabled:opacity-60" aria-label="Unduh grafik sebagai gambar" data-tombol-unduh="gambar" data-unduh-grafik><?= ikon('image-down', 'size-6') ?><span class="pointer-events-none absolute end-0 bottom-full z-30 mb-1.5 hidden whitespace-nowrap rounded-md bg-gray-900 px-2 py-1 text-xs font-semibold text-white shadow-lg group-hover/unduh:block group-focus-visible/unduh:block group-active/unduh:block group-data-tampil-label/unduh:block" aria-hidden="true">Unduh gambar</span></button></template>
<script type="application/json" id="data-analitik" data-huruf="<?= esc(aset('vendor/inter/inter-latin-wght-normal.woff2'), 'attr') ?>" data-nonce-gaya="<?= service('csp')->enabled() ? esc(service('csp')->getStyleNonce(), 'attr') : '' ?>"><?= json_encode(['saringan' => $saringan->kueri()], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('vendor/apexcharts/apexcharts.min.js') ?>"></script>
<script src="<?= aset('js/analitik.js') ?>"></script>
<?= $this->endSection() ?>
