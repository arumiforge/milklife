<?php
/**
 * Daftar sekolah (K97): tabel data dari `admin/sekolah/data` dengan
 * saringan kabupaten, jenjang, nama kembar, sudah disunting, dan sudah
 * mendaftar (F12-08; kolom Pendaftaran = jumlah pendaftaran), serta
 * tombol unduh Excel dan PDF (F12-08) yang mengikuti saringan aktif. Tiap baris punya
 * tautan Ubah ke formulir sekolah. Bila ada nama kembar, tombol "Tambahkan nama
 * desa ke nama yang sama" membuka `admin/sekolah/nama-desa` (K114). Data dari
 * `SekolahController::index()`. Tata letak `admin_tw` (F9-15).
 *
 * Penanda uji: peringatan nama kembar `[data-peringatan-kembar]`.
 *
 * @var CodeIgniter\View\View  $this
 * @var list<string>           $kabupaten
 * @var array<string, string>  $jenjang      kode data sekolah => label
 * @var int                    $jumlahKembar sekolah yang namanya sama dengan sekolah lain
 * @var int                    $jumlahUsulan usulan nama dari pendaftar yang menunggu (K99)
 */

use App\Controllers\Admin\SekolahController;

$label   = kelas_label();
$pilihan = kelas_isian();
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Sekolah<?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Sekolah<?= $this->endSection() ?>

<?= $this->section('tabel') ?>ya<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <p class="text-gray-700">
        Data sekolah yang dicari lewat NPSN saat pendaftaran. Nama yang disimpan di sini dipakai untuk pendaftaran baru,
        rekap, dan bukti pendaftaran.
    </p>

    <div class="flex flex-wrap gap-2">
        <?= komponen('tombol', ['labelHtml' => 'Usulan nama dari pendaftar' . ($jumlahUsulan > 0 ? '<span class="ms-1 inline-flex items-center rounded-md bg-white px-2.5 py-0.5 text-xs font-semibold text-primary-800">' . $jumlahUsulan . ' menunggu</span>' : ''), 'href' => site_url('admin/sekolah/usulan'), 'ikon' => 'message-square-text', 'varian' => $jumlahUsulan > 0 ? 'utama' : 'kedua', 'atribut' => ['id' => 'tautan-usulan']]) ?>
        <?php if ($jumlahKembar > 0) : ?>
            <?= komponen('tombol', ['label' => 'Tambahkan nama desa ke nama yang sama', 'href' => site_url('admin/sekolah/nama-desa'), 'varian' => 'kedua', 'ikon' => 'map-pin', 'atribut' => ['id' => 'tautan-nama-desa']]) ?>
        <?php endif ?>
    </div>

    <?php if ($jumlahKembar > 0) : ?>
        <?php ob_start() ?>
                <strong><?= number_format($jumlahKembar, 0, ',', '.') ?> sekolah</strong> memakai nama yang sama dengan sekolah lain,
                misalnya beberapa MI dengan nama MUHAMMADIYAH di desa berbeda. Tekan
                <a class="font-semibold underline hover:no-underline" href="<?= site_url('admin/sekolah/nama-desa') ?>">Tambahkan nama desa ke nama yang sama</a> untuk memberi semuanya
                nama desa sekaligus, contohnya MIS MUHAMMADIYAH JATI. Bisa juga satu per satu: pilih <em>Sama dengan sekolah lain</em>
                di saringan Nama, lalu tekan Ubah.
        <?= komponen('peringatan', ['jenis' => 'peringatan', 'isi' => ob_get_clean(), 'atribut' => ['role' => 'status', 'data-peringatan-kembar' => true]]) ?>
    <?php endif ?>

    <section class="space-y-4 rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-label="Daftar sekolah">
        <?php /* Tombol di sel terakhir kisi saringan, bukan baris sendiri (K324 butir 2). */ ?>
        <form id="saringan-sekolah" class="grid grid-cols-2 items-end gap-3 sm:grid-cols-3 xl:grid-cols-[repeat(5,minmax(0,1fr))_auto]" role="search" aria-label="Saring daftar sekolah" data-saringan-tabel>
            <div class="min-w-0">
                <label class="<?= $label ?>" for="saring-kabupaten">Kabupaten</label>
                <select class="<?= $pilihan ?>" id="saring-kabupaten" name="kabupaten">
                    <option value="">Semua</option>
                    <?php foreach ($kabupaten as $nama) : ?>
                        <option value="<?= esc($nama, 'attr') ?>"><?= esc($nama) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="min-w-0">
                <label class="<?= $label ?>" for="saring-jenjang">Jenjang</label>
                <select class="<?= $pilihan ?>" id="saring-jenjang" name="jenjang">
                    <option value="">Semua</option>
                    <?php foreach ($jenjang as $kode => $labelJenjang) : ?>
                        <option value="<?= esc($kode, 'attr') ?>"><?= esc($labelJenjang) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="min-w-0">
                <label class="<?= $label ?>" for="saring-nama">Nama</label>
                <select class="<?= $pilihan ?>" id="saring-nama" name="nama">
                    <option value="">Semua</option>
                    <?php foreach (SekolahController::SARING_NAMA as $kode => $labelNama) : ?>
                        <option value="<?= esc($kode, 'attr') ?>"><?= esc($labelNama) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="min-w-0">
                <label class="<?= $label ?>" for="saring-disunting">Disunting</label>
                <select class="<?= $pilihan ?>" id="saring-disunting" name="disunting">
                    <option value="">Semua</option>
                    <?php foreach (SekolahController::SARING_DISUNTING as $kode => $labelDisunting) : ?>
                        <option value="<?= esc($kode, 'attr') ?>"><?= esc($labelDisunting) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="min-w-0">
                <label class="<?= $label ?>" for="saring-daftar">Pendaftaran</label>
                <select class="<?= $pilihan ?>" id="saring-daftar" name="daftar">
                    <option value="">Semua</option>
                    <?php foreach (SekolahController::SARING_DAFTAR as $kode => $labelDaftar) : ?>
                        <option value="<?= esc($kode, 'attr') ?>"><?= esc($labelDaftar) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex min-w-0 flex-wrap items-center gap-2" data-tombol-aksi>
                <?= komponen('tombol', ['label' => 'Kosongkan', 'tipe' => 'reset', 'varian' => 'kedua', 'ikon' => 'circle-x']) ?>
                <?= komponen('menu_unduh', ['namaAksesibel' => 'Unduh daftar sekolah', 'butir' => [
                    ['jenis' => 'excel', 'href' => site_url('admin/sekolah/excel'), 'atribut' => ['id' => 'excel-sekolah']],
                    ['jenis' => 'pdf', 'href' => site_url('admin/sekolah/pdf'), 'atribut' => ['id' => 'pdf-sekolah']],
                ]]) ?>
            </div>
        </form>

        <table id="tabel-sekolah" class="w-full" data-tabel-admin
            data-alamat="<?= site_url('admin/sekolah/data') ?>"
            data-saringan="#saringan-sekolah" data-excel="#excel-sekolah" data-pdf="#pdf-sekolah"
            data-kosong="<?= esc(SekolahController::PESAN_KOSONG, 'attr') ?>"
            data-kosong-saring="Tidak ada sekolah yang cocok dengan pencarian atau saringan. Ubah atau kosongkan saringan.">
            <caption class="sr-only">Daftar sekolah</caption>
            <thead>
                <tr>
                    <th data-bentuk="nomor" class="text-end">No</th>
                    <th data-kolom="npsn" class="w-px whitespace-nowrap">NPSN</th>
                    <th data-kolom="nama">Nama</th>
                    <th data-kolom="bentuk" class="w-px whitespace-nowrap">Bentuk</th>
                    <th data-kolom="jenjang" class="w-px whitespace-nowrap">Jenjang</th>
                    <th data-kolom="status" class="w-px whitespace-nowrap">Status</th>
                    <th data-kolom="desa_kelurahan">Desa/kelurahan</th>
                    <th data-kolom="kecamatan">Kecamatan</th>
                    <th data-kolom="kabupaten">Kabupaten</th>
                    <th data-kolom="nama_sama" data-bentuk="angka" class="w-px whitespace-nowrap text-end">Nama sama</th>
                    <th data-kolom="disunting" class="w-px whitespace-nowrap">Disunting</th>
                    <th data-kolom="pendaftaran" data-bentuk="angka" class="w-px whitespace-nowrap text-end">Pendaftaran</th>
                    <th data-kolom="ubah" data-bentuk="tautan" data-urut="tidak" class="w-px whitespace-nowrap"><span class="sr-only">Tindakan</span></th>
                </tr>
            </thead>
        </table>
    </section>
</div>
<?= $this->endSection() ?>
