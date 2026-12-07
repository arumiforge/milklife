<?php
/**
 * Laporan akhir panitia (F15-02, K260 butir 3), hanya akun admin.
 * Pengendali: `App\Controllers\Admin\LaporanAkhirController::index()`.
 *
 * - `#unduh-laporan`: Unduh PDF (A4 atau F4) dan Unduh Excel (satu lembar per
 *   tabel), ditambah Buku Hasil PDF dan halaman Hasil Lengkap bila sudah ada
 *   hasil terbit (laporan hasil bergaya POPDA dibuat F15-15 dan F15-16, K274).
 * - `#sakelar-ringkasan`: sakelar halaman ringkasan publik `/ringkasan`
 *   (`Ringkasan.tampil`, bawaan mati).
 * - `#analitik` dengan satu bagian `laporan`: pratinjau angka, grafik, dan
 *   tabel, digambar `aset/js/analitik.js` dari `admin/laporan-akhir/data`
 *   seperti halaman Analitik (gaya grafik sama, tabel bisa diunduh per tabel).
 *
 * ikon-sprite: file-chart-column file-spreadsheet refresh-cw image-down book-open external-link globe
 *
 * @var CodeIgniter\View\View $this
 * @var bool                  $tampil    sakelar halaman ringkasan publik
 * @var bool                  $adaTerbit ada nomor yang hasilnya terbit
 */

use App\Controllers\Admin\LaporanAkhirController;

$kartu = kelas_kartu();
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('tabel') ?>ya<?= $this->endSection() ?>

<?= $this->section('judul') ?>Laporan akhir<?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Laporan akhir<?= $this->endSection() ?>

<?= $this->section('jejak') ?><?= view('admin/_jejak_tw', ['jejak' => [['label' => 'Laporan akhir']]], ['saveData' => false]) ?><?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="min-w-0 space-y-4 p-4 sm:px-6 sm:py-4" id="analitik">
    <section class="<?= $kartu ?>" aria-labelledby="judul-unduh-laporan" id="unduh-laporan">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0 flex-1 basis-64">
                <h2 class="flex items-center gap-2 text-lg font-bold text-gray-900" id="judul-unduh-laporan"><?= ikon('file-chart-column', 'size-5 text-primary-700') ?> Laporan akhir untuk panitia dan sponsor</h2>
                <p class="mt-1 text-sm text-gray-600">PDF berisi angka utama dan grafik. Excel berisi semua tabel, satu lembar per tabel: sekolah, atlet per kelompok umur, kehadiran, juara per nomor, klasemen, dan lainnya.</p>
                <p class="mt-1 text-sm text-gray-600">Hanya pendaftaran Lunas. Juara, klasemen, dan rekor hanya dari nomor yang hasilnya sudah terbit. Pendaftaran susulan dihitung sebagai atlet, tidak dihitung dalam uang. Bagian uang hanya ada di laporan ini, tidak di halaman Ringkasan.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <?= komponen('tombol_pdf', ['href' => site_url('admin/laporan-akhir/pdf'), 'tombol' => ['label' => 'Unduh PDF', 'varian' => 'kedua', 'ikon' => 'download', 'atribut' => ['id' => 'pdf-laporan-akhir']]]) ?>
                <?= komponen('tombol', ['label' => 'Unduh Excel', 'href' => site_url('admin/laporan-akhir/excel'), 'varian' => 'kedua', 'ikon' => 'file-spreadsheet', 'atribut' => ['id' => 'excel-laporan-akhir']]) ?>
            </div>
        </div>
        <?php if ($adaTerbit) : ?>
            <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-gray-100 pt-3" id="tautan-hasil-lengkap">
                <span class="text-sm text-gray-600">Hasil semua babak bergaya Hy-Tek:</span>
                <?= komponen('tombol_pdf', ['href' => site_url('admin/hasil/buku/pdf'), 'tombol' => ['label' => 'Buku Hasil (PDF)', 'varian' => 'kedua', 'ukuran' => 'kecil', 'ikon' => 'book-open']]) ?>
                <?= komponen('tombol', ['label' => 'Halaman Hasil Lengkap', 'href' => site_url('hasil/lengkap'), 'varian' => 'kedua', 'ukuran' => 'kecil', 'ikon' => 'external-link', 'atribut' => ['target' => '_blank', 'rel' => 'noopener']]) ?>
            </div>
        <?php endif ?>
    </section>

    <section class="<?= $kartu ?>" aria-labelledby="judul-sakelar-ringkasan" id="sakelar-ringkasan">
        <h2 class="flex items-center gap-2 text-lg font-bold text-gray-900" id="judul-sakelar-ringkasan"><?= ikon('globe', 'size-5 text-primary-700') ?> Halaman Ringkasan untuk umum</h2>
        <p class="mt-1 text-sm text-gray-600">Halaman Ringkasan menampilkan jumlah atlet, sekolah, nomor lomba yang hasilnya terbit, atlet hadir, dan juara umum, dengan tautan ke Hasil, Klasemen, dan Galeri. Tanpa uang dan data pribadi.</p>
        <form method="post" action="<?= site_url(LaporanAkhirController::ALAMAT . '/ringkasan') ?>" class="mt-3 flex flex-wrap items-center gap-3">
            <?= csrf_field() ?>
            <?= komponen('sakelar', ['label' => 'Tampilkan halaman Ringkasan', 'nama' => 'tampil_ringkasan', 'centang' => $tampil]) ?>
            <?= komponen('tombol', ['label' => 'Simpan', 'tipe' => 'submit']) ?>
            <?php if ($tampil) : ?>
                <a href="<?= site_url('ringkasan') ?>" class="inline-flex min-h-11 items-center gap-1 text-sm font-semibold text-primary-700 hover:underline" target="_blank" rel="noopener" id="buka-ringkasan">Buka halaman Ringkasan <?= ikon('external-link', 'size-4') ?></a>
            <?php endif ?>
        </form>
    </section>

    <section class="min-w-0 space-y-4" id="bagian-laporan" aria-labelledby="judul-pratinjau-laporan" data-bagian="laporan" data-alamat="<?= site_url('admin/laporan-akhir/data') ?>" data-excel="<?= site_url('admin/laporan-akhir/excel') ?>">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <h2 class="text-lg font-bold text-gray-900" id="judul-pratinjau-laporan">Pratinjau</h2>
                <p class="text-sm text-gray-600" data-keterangan-bagian aria-live="polite"></p>
            </div>
            <?= komponen('tombol', ['label' => 'Muat ulang data', 'varian' => 'kedua', 'ukuran' => 'kecil', 'ikon' => 'refresh-cw', 'atribut' => ['data-muat-ulang' => '']]) ?>
        </div>
        <div class="grid grid-cols-2 gap-3 md:grid-cols-4" data-angka-bagian></div>
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-6" data-grafik-bagian>
            <div class="rounded-2xl border border-gray-200 bg-white p-4 lg:col-span-6"><?= komponen('kerangka', ['jenis' => 'grafik', 'label' => 'Memuat laporan…']) ?></div>
        </div>
        <div class="space-y-4" data-tabel-bagian></div>
    </section>
</div>

<template id="kerangka-grafik"><?= komponen('kerangka', ['jenis' => 'grafik', 'label' => 'Memuat grafik…']) ?></template>
<template id="tombol-unduh-grafik"><button type="button" class="group/unduh relative inline-flex size-11 shrink-0 items-center justify-center rounded-lg border border-gray-300 bg-white text-primary-700 hover:bg-gray-50 focus:outline-none focus:ring-4 focus:ring-gray-100 aria-disabled:cursor-wait aria-disabled:opacity-60" aria-label="Unduh grafik sebagai gambar" data-tombol-unduh="gambar" data-unduh-grafik><?= ikon('image-down', 'size-6') ?><span class="pointer-events-none absolute end-0 bottom-full z-30 mb-1.5 hidden whitespace-nowrap rounded-md bg-gray-900 px-2 py-1 text-xs font-semibold text-white shadow-lg group-hover/unduh:block group-focus-visible/unduh:block group-active/unduh:block group-data-tampil-label/unduh:block" aria-hidden="true">Unduh gambar</span></button></template>
<script type="application/json" id="data-analitik" data-huruf="<?= esc(aset('vendor/inter/inter-latin-wght-normal.woff2'), 'attr') ?>" data-nonce-gaya="<?= service('csp')->enabled() ? esc(service('csp')->getStyleNonce(), 'attr') : '' ?>"><?= json_encode(['saringan' => []], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('vendor/apexcharts/apexcharts.min.js') ?>"></script>
<script src="<?= aset('js/analitik.js') ?>"></script>
<?= $this->endSection() ?>
