<?php
/**
 * Cetak nomor atlet (BIB) massal (F8-03, K137, K198, K206, K216), tata letak `admin_tw` (F9-16).
 * Data dari `CetakBibController::index()`.
 *
 * Per sekolah (K216): tabel admin `#tabel-bib-sekolah` dari
 * `admin/nomor-atlet/cetak/data` (berhalaman, cari, urut per kolom dengan
 * urutan nama alami, saringan kelompok umur dan kabupaten). Tombol unduh per
 * sekolah dibuat `aset/js/cetak-bib.js` (bentuk kolom `unduhBib`) dari
 * `<template id="templat-unduh-bib">`. Unduh semua dipisah: ZIP gambar
 * (`#unduh-semua-gambar`) dan ZIP PDF (`#unduh-semua-pdf`).
 *
 * Contoh hasil cetak: tulisan "Membuat gambar contoh…" di belakang gambar
 * terlihat selama gambar dimuat; bila gagal, `cetak-bib.js` menggantinya
 * dengan pesan dan tombol Coba lagi (`[data-contoh-keadaan]`).
 *
 * Latar: satu latar unggahan untuk semua BIB (latar panitia ada di
 * `data/bib/latar-bib-panitia-seri-2.jpg`), atau tanpa latar (BIB polos hitam
 * di atas, putih di bawah). Isi dan warna BIB tetap (K206): dua logo,
 * kelompok umur, nomor atlet, nama, dan sekolah.
 *
 * @var CodeIgniter\View\View $this
 * @var list<array{id: int, nama: string, atlet: int}> $kelompokUmur
 * @var int $jumlahSemua
 * @var int $jumlahSekolah
 * @var list<string> $kabupaten
 * @var App\Libraries\HariLomba\TampilanBib $tampilanBib
 */

use App\Libraries\HariLomba\CetakBib;
use App\Libraries\HariLomba\TampilanBib;
use App\Libraries\Unggahan;

$adaUnggahan = $tampilanBib->unggahan();
$label       = 'mb-1.5 block text-sm font-semibold text-gray-900';
$pilihan     = 'block min-h-11 w-full rounded-lg border border-gray-300 bg-white p-2.5 text-base text-gray-900 focus:border-primary-600 focus:ring-4 focus:ring-primary-100 sm:text-sm';
$tombolKecil = 'inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-semibold whitespace-nowrap text-gray-900 hover:bg-gray-50 hover:text-primary-700 focus:outline-none focus:ring-4 focus:ring-gray-100';
$angka       = static fn (int $n): string => number_format($n, 0, ',', '.');
$perkiraan   = CetakBib::perkiraanUnduhan($jumlahSemua, $jumlahSekolah);
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Cetak nomor atlet (BIB)<?= $this->endSection() ?>

<?= $this->section('tabel') ?>ya<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <?= view('admin/hari_lomba/_tab', ['aktif' => 'admin/nomor-atlet/cetak'], ['saveData' => false]) ?>

    <div class="flex items-center gap-4">
        <p class="flex-1 text-gray-700">
            Satu nomor atlet (BIB) seukuran setengah A4 mendatar (210 × 148,5 mm). PDF memuat dua BIB per halaman A4. Potong di garis putus-putus.
            Gambar JPG berukuran 2480 × 1754 piksel (300 dpi), satu berkas per atlet, untuk dikirim ke percetakan.
            Isinya kelompok umur di antara dua logo MilkLife Athletics Challenge, nomor atlet sebesar mungkin, lalu nama atlet dan sekolah berukuran kecil. Hanya atlet dari pendaftaran Lunas.
            Urutkan nomor atlet lebih dulu bila perlu (<a class="font-semibold text-primary-700 underline" href="<?= site_url('admin/atlet/nomor-dada') ?>">Urutkan nomor atlet</a>).
        </p>
        <?= gambar_opsional('admin/cetak-bib.webp', ['class' => 'hidden h-20 w-auto shrink-0 sm:block', 'data-gambar-admin' => 'cetak-bib']) ?>
    </div>

    <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-tampilan">
        <h2 class="text-lg font-bold text-gray-900" id="judul-tampilan">Tampilan BIB</h2>
        <div class="mt-4 grid gap-4 lg:grid-cols-2">
            <div class="min-w-0">
                <p class="mb-2 text-sm text-gray-600" id="keterangan-contoh" data-tanpa-ringkas>
                    <?php if ($jumlahSemua > 0) : ?>
                        Contoh hasil cetak (atlet dengan nomor atlet terkecil):
                    <?php else : ?>
                        Contoh hasil cetak. Belum ada atlet dengan nomor atlet (BIB), jadi contoh ini memakai nomor dan nama contoh.
                    <?php endif ?>
                </p>
                <div class="relative overflow-hidden rounded-lg border border-gray-200 bg-gray-50" data-contoh-wadah>
                    <div class="absolute inset-0 flex flex-col items-center justify-center gap-3 p-4 text-center text-sm text-gray-600" data-contoh-keadaan aria-live="polite">
                        <span data-contoh-pesan>Membuat gambar contoh…</span>
                        <button type="button" class="<?= $tombolKecil ?>" data-contoh-ulang hidden><?= ikon('refresh-cw', 'size-4') ?>Coba lagi</button>
                    </div>
                    <img src="<?= site_url('admin/nomor-atlet/cetak/contoh') ?>?v=<?= esc(md5((string) $tampilanBib->latar), 'attr') ?>"
                        class="relative block h-auto w-full" id="contoh-bib" alt="Contoh nomor atlet (BIB) dengan tampilan yang berlaku" width="2480" height="1754" decoding="async">
                </div>
            </div>
            <form action="<?= site_url('admin/nomor-atlet/cetak/tampilan') ?>" method="post" enctype="multipart/form-data" id="form-tampilan-bib" class="min-w-0 space-y-5">
                <?= csrf_field() ?>

                <p class="text-sm text-gray-900" id="keadaan-latar" data-ada-latar="<?= $adaUnggahan ? '1' : '0' ?>">
                    <span class="font-semibold">Latar sekarang:</span>
                    <?= $adaUnggahan ? 'gambar latar yang Anda unggah.' : 'belum ada, jadi BIB dicetak polos (bagian atas hitam, bagian bawah putih).' ?>
                </p>

                <div>
                    <label for="latar" class="mb-1.5 block text-sm font-semibold text-gray-900"><?= $adaUnggahan ? 'Ganti latar' : 'Unggah latar' ?></label>
                    <input type="file" class="block w-full cursor-pointer rounded-lg border border-gray-300 bg-gray-50 text-sm text-gray-900 file:me-3 file:min-h-11 file:cursor-pointer file:border-0 file:bg-primary-700 file:px-4 file:font-semibold file:text-white hover:file:bg-primary-800 focus:outline-none focus:ring-4 focus:ring-primary-100"
                        id="latar" name="latar" accept="image/jpeg,image/png,image/webp"
                        data-ukuran-maksimal="<?= TampilanBib::BATAS_LATAR ?>" aria-describedby="latar-bantuan">
                    <p id="latar-bantuan" class="mt-1.5 text-sm text-gray-600">
                        Satu gambar latar untuk semua BIB. Latar resmi dari panitia adalah berkas <span class="font-semibold">latar-bib-panitia-seri-2.jpg</span>; unggah berkas itu di sini supaya semua BIB memakai latar panitia.
                        JPG, PNG, atau WEBP, paling besar <?= Unggahan::ukuranTeks(TampilanBib::BATAS_LATAR) ?>. Ukuran terbaik 2480 × 1754 piksel (mendatar). Gambar berukuran lain dipotong di bagian tengah supaya pas.
                        Warna tulisan selalu sama: kelompok umur putih, nomor atlet biru tua, nama dan sekolah putih bergaris tepi hitam. Jadi pilih latar yang gelap di bagian atas dan terang di bagian tengah, seperti latar panitia.
                    </p>
                    <?php if ($adaUnggahan) : ?>
                        <label class="mt-2 inline-flex min-h-11 items-center gap-2 text-sm text-gray-900">
                            <input class="size-4 rounded border-gray-300 text-primary-700 focus:ring-primary-300" type="checkbox" value="1" id="hapus_latar" name="hapus_latar"
                                data-konfirmasi-centang="Latar BIB unggahan akan dihapus dari server saat tampilan disimpan. Latar itu tidak bisa dikembalikan." data-konfirmasi-tombol="Hapus latar">
                            Hapus latar (BIB dicetak polos hitam-putih)
                        </label>
                    <?php endif ?>
                </div>

                <?= komponen('tombol', ['label' => 'Simpan tampilan', 'tipe' => 'submit', 'ikon' => 'check']) ?>
            </form>
        </div>
    </section>

    <section class="space-y-4 rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-sekolah-bib">
        <h2 class="text-lg font-bold text-gray-900" id="judul-sekolah-bib">Per sekolah</h2>
        <?php if ($jumlahSekolah === 0) : ?>
            <p class="text-gray-600" id="bib-sekolah-kosong">Belum ada sekolah yang atletnya sudah punya nomor atlet (BIB).</p>
        <?php else : ?>
            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4" id="unduh-semua-sekolah">
                <h3 class="font-semibold text-gray-900">Unduh semua sekolah (<?= $angka($jumlahSekolah) ?> sekolah, <?= $angka($jumlahSemua) ?> atlet)</h3>
                <div class="mt-3 flex flex-wrap gap-2">
                    <?= komponen('tombol', ['label' => 'Semua gambar (ZIP JPG)', 'href' => site_url('admin/nomor-atlet/cetak/semua/gambar'), 'varian' => 'kedua', 'ikon' => 'file-archive', 'atribut' => ['id' => 'unduh-semua-gambar']]) ?>
                    <?= komponen('tombol', ['label' => 'Semua PDF', 'href' => site_url('admin/nomor-atlet/cetak/semua/pdf'), 'varian' => 'kedua', 'ikon' => 'file-text', 'atribut' => ['id' => 'unduh-semua-pdf']]) ?>
                </div>
                <ul class="mt-3 list-disc space-y-1 ps-5 text-sm text-gray-700" id="keterangan-unduh-semua" data-tanpa-ringkas>
                    <li><span class="font-semibold">Semua gambar (ZIP JPG):</span> satu folder per sekolah, berisi <?= $angka($jumlahSemua) ?> gambar JPG (satu per atlet) untuk percetakan. Kira-kira <?= $angka($perkiraan['gambar_mb']) ?> MB, selesai dalam sekitar <?= $angka($perkiraan['gambar_menit']) ?> menit.</li>
                    <li><span class="font-semibold">Semua PDF:</span> ZIP berisi <?= $angka($jumlahSekolah) ?> PDF, satu per sekolah, dua BIB per halaman A4 untuk dicetak sendiri. Kira-kira <?= $angka($perkiraan['pdf_mb']) ?> MB, selesai dalam sekitar <?= $angka($perkiraan['pdf_menit']) ?> menit.</li>
                    <li>Unduhan mulai dalam beberapa detik. Biarkan sampai selesai, lalu buka ZIP-nya. Bila hanya perlu satu sekolah, pakai tombol di baris sekolah itu.</li>
                </ul>
            </div>

            <form id="saringan-bib-sekolah" class="grid grid-cols-2 items-end gap-3 lg:grid-cols-4" role="search" aria-label="Saring daftar sekolah" data-saringan-tabel>
                <div class="min-w-0">
                    <label class="<?= $label ?>" for="saring-ku">Kelompok umur</label>
                    <select class="<?= $pilihan ?>" id="saring-ku" name="ku">
                        <option value="">Semua</option>
                        <?php foreach ($kelompokUmur as $ku) : ?>
                            <?php if ($ku['atlet'] > 0) : ?>
                                <option value="<?= $ku['id'] ?>"><?= esc($ku['nama']) ?></option>
                            <?php endif ?>
                        <?php endforeach ?>
                    </select>
                </div>
                <div class="min-w-0">
                    <label class="<?= $label ?>" for="saring-kabupaten">Kabupaten</label>
                    <select class="<?= $pilihan ?>" id="saring-kabupaten" name="kabupaten">
                        <option value="">Semua</option>
                        <?php foreach ($kabupaten as $nama) : ?>
                            <option value="<?= esc($nama, 'attr') ?>"><?= esc($nama) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div class="col-span-2 flex flex-wrap gap-2" data-tombol-aksi>
                    <?= komponen('tombol', ['label' => 'Kosongkan', 'tipe' => 'reset', 'varian' => 'kedua', 'ikon' => 'circle-x']) ?>
                </div>
            </form>

            <table id="tabel-bib-sekolah" class="w-full" data-tabel-admin
                data-alamat="<?= site_url('admin/nomor-atlet/cetak/data') ?>"
                data-saringan="#saringan-bib-sekolah" data-urut="1" data-arah="asc"
                data-kosong="Belum ada sekolah yang atletnya sudah punya nomor atlet (BIB)."
                data-kosong-saring="Tidak ada sekolah yang cocok dengan pencarian atau saringan. Ubah atau kosongkan saringan.">
                <caption class="sr-only">Sekolah dengan atlet yang sudah punya nomor atlet (BIB)</caption>
                <thead>
                    <tr>
                        <th data-bentuk="nomor" class="text-end">No</th>
                        <th data-kolom="nama">Sekolah</th>
                        <th data-kolom="npsn">NPSN</th>
                        <th data-kolom="kabupaten">Kabupaten</th>
                        <th data-kolom="ku">Kelompok umur</th>
                        <th data-kolom="atlet" data-bentuk="angka" class="text-end">Jumlah atlet</th>
                        <th data-kolom="kunci" data-bentuk="unduhBib" data-urut="tidak">Unduh</th>
                    </tr>
                </thead>
            </table>
            <p class="text-sm text-gray-600">Kolom Kelompok umur: banyak atlet per kelompok umur. Unduhan per sekolah selalu berisi semua atlet sekolah itu.</p>

            <template id="templat-unduh-bib">
                <div class="flex flex-wrap gap-2">
                    <a class="<?= $tombolKecil ?> flex-1" href="<?= site_url('admin/nomor-atlet/cetak/sekolah/__KUNCI__/zip') ?>" aria-label="Gambar (ZIP JPG) BIB __NAMA__" data-unduh-bib="zip"><?= ikon('file-archive', 'size-4 text-primary-700') ?>Gambar (ZIP JPG)</a>
                    <a class="<?= $tombolKecil ?> flex-1" href="<?= site_url('admin/nomor-atlet/cetak/sekolah/__KUNCI__/pdf') ?>" aria-label="PDF BIB __NAMA__" data-unduh-bib="pdf"><?= ikon('file-text', 'size-4 text-red-700') ?>PDF</a>
                </div>
            </template>
        <?php endif ?>
    </section>

    <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-bib">
        <h2 class="mb-3 text-lg font-bold text-gray-900" id="judul-bib">Per kelompok umur (PDF)</h2>
        <?php if ($jumlahSemua === 0) : ?>
            <p class="text-gray-600" id="bib-kosong">Belum ada atlet dengan nomor atlet (BIB). Nomor atlet dibuat saat pendaftaran ditandai Lunas.</p>
        <?php else : ?>
            <div class="divide-y divide-gray-100 overflow-hidden rounded-xl border border-gray-200" id="daftar-bib">
                <?php foreach ($kelompokUmur as $ku) : ?>
                    <?php if ($ku['atlet'] > 0) : ?>
                        <a class="flex min-h-12 flex-wrap items-center justify-between gap-2 px-4 py-2 hover:bg-gray-50" href="<?= site_url('admin/nomor-atlet/cetak/pdf') ?>?ku=<?= $ku['id'] ?>">
                            <span class="inline-flex items-center gap-2 font-semibold text-primary-800"><?= ikon('file-text', 'size-4') ?><?= esc($ku['nama']) ?></span>
                            <span class="text-sm text-gray-600"><?= $ku['atlet'] ?> atlet · <?= (int) ceil($ku['atlet'] / 2) ?> halaman</span>
                        </a>
                    <?php else : ?>
                        <div class="flex min-h-12 flex-wrap items-center justify-between gap-2 px-4 py-2 text-gray-500">
                            <span><?= esc($ku['nama']) ?></span><span class="text-sm">Belum ada atlet</span>
                        </div>
                    <?php endif ?>
                <?php endforeach ?>
                <a class="flex min-h-12 flex-wrap items-center justify-between gap-2 bg-gray-50 px-4 py-2 hover:bg-gray-100" href="<?= site_url('admin/nomor-atlet/cetak/pdf') ?>?ku=semua">
                    <span class="inline-flex items-center gap-2 font-bold text-primary-800"><?= ikon('file-text', 'size-4') ?>Semua kelompok umur</span>
                    <span class="text-sm text-gray-600"><?= $jumlahSemua ?> atlet · <?= (int) ceil($jumlahSemua / 2) ?> halaman</span>
                </a>
            </div>
            <p class="mt-3 text-sm text-gray-600">Berkas besar butuh beberapa detik sampai terunduh.</p>
        <?php endif ?>
    </section>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/konfirmasi.js') ?>"></script>
<script src="<?= aset('js/cetak-bib.js') ?>"></script>
<?= $this->endSection() ?>
