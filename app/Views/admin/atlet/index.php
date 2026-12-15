<?php
/**
 * Daftar semua atlet (F6-03): tabel data dari `admin/atlet/data` dengan
 * saringan kelompok umur, jenis kelamin, nomor lomba, dan status
 * pembayaran, kabupaten/kota (F12-08), dan daftar ulang (Ikut, Tidak ikut,
 * Belum; F15-35, juga kolom Daftar ulang), serta tombol unduh Excel dan PDF yang
 * mengikuti saringan, pencarian, dan urutan aktif.
 * Hanya untuk melihat dan mengunduh; ID pendaftaran menaut ke rincian
 * pendaftaran, tempat atlet diubah. Data dari `AtletController::index()`.
 * Tata letak `admin_tw` (F9-15). Tanpa avatar atlet: avatar hanya di
 * halaman publik (K262).
 *
 * @var CodeIgniter\View\View                                 $this
 * @var list<array{id: int|string, nama: string}>              $kelompokUmur
 * @var array<string, list<array{id: int, nama: string}>>      $nomorLomba   nama kelompok umur => nomor lomba
 * @var array<string, string>                                 $jenisKelamin kode => label
 * @var list<string>                                          $kabupaten
 * @var string|null                                           $diurutkanPada waktu nomor dada terakhir diurutkan ulang (K111)
 * @var string|null                                           $bibTerkunci  alasan Urutkan BIB mati (`UrutkanNomorDada::terkunci()`, K390 butir 5)
 */

use App\Controllers\Admin\AtletController;
use App\Libraries\Istilah;

$label   = kelas_label();
$pilihan = kelas_isian();
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Atlet<?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Atlet<?= $this->endSection() ?>

<?= $this->section('tabel') ?>ya<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <p class="min-w-0 flex-1 basis-72 text-gray-700">
            Semua atlet dari setiap pendaftaran. Untuk mengubah data atlet, buka rincian pendaftarannya lewat ID pendaftaran.
            <?php if ($diurutkanPada !== null) : ?>
                <br><span id="keterangan-nomor-dada" class="text-sm text-gray-600">Nomor atlet (BIB) diurutkan ulang per sekolah pada <?= esc(tanggal_id($diurutkanPada)) ?>.</span>
            <?php endif ?>
        </p>
        <?php // Urutkan ulang nomor dada per sekolah (K111); mati selama BIB terkunci, sama dengan halaman Urutkan BIB (K390 butir 5). ?>
        <div class="flex flex-col items-end gap-1">
            <?= komponen('tombol', ['label' => 'Urutkan BIB', 'href' => site_url('admin/atlet/nomor-dada'), 'varian' => 'kedua', 'ikon' => 'arrow-down-0-1', 'nonaktif' => $bibTerkunci !== null, 'atribut' => ['id' => 'tombol-urutkan-nomor-dada', 'aria-describedby' => $bibTerkunci !== null ? 'alasan-bib-terkunci' : null]]) ?>
            <?php if ($bibTerkunci !== null) : ?>
                <p class="flex max-w-xs items-start gap-1 text-end text-xs text-gray-600" id="alasan-bib-terkunci"><?= ikon('lock', 'mt-0.5 size-3.5 shrink-0') ?><?= esc($bibTerkunci) ?></p>
            <?php endif ?>
        </div>
    </div>

    <section class="space-y-4 rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-label="Daftar atlet">
        <?php /* Tombol di sel terakhir kisi saringan, bukan baris sendiri (K324 butir 2). */ ?>
        <form id="saringan-atlet" class="grid grid-cols-2 items-end gap-3 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-[repeat(6,minmax(0,1fr))_auto]" role="search" aria-label="Saring daftar atlet" data-saringan-tabel>
            <div class="min-w-0">
                <label class="<?= $label ?>" for="saring-kelompok-umur">Kelompok umur</label>
                <select class="<?= $pilihan ?>" id="saring-kelompok-umur" name="kelompok_umur">
                    <option value="">Semua</option>
                    <?php foreach ($kelompokUmur as $ku) : ?>
                        <option value="<?= (int) $ku['id'] ?>"><?= esc($ku['nama']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="min-w-0">
                <label class="<?= $label ?>" for="saring-jenis-kelamin">Jenis kelamin</label>
                <select class="<?= $pilihan ?>" id="saring-jenis-kelamin" name="jenis_kelamin">
                    <option value="">Semua</option>
                    <?php foreach ($jenisKelamin as $kode => $labelJk) : ?>
                        <option value="<?= esc($kode, 'attr') ?>"><?= esc($labelJk) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="min-w-0">
                <label class="<?= $label ?>" for="saring-nomor-lomba">Nomor lomba</label>
                <select class="<?= $pilihan ?>" id="saring-nomor-lomba" name="nomor_lomba">
                    <option value="">Semua</option>
                    <?php foreach ($nomorLomba as $namaKu => $daftar) : ?>
                        <optgroup label="<?= esc($namaKu, 'attr') ?>">
                            <?php foreach ($daftar as $nomor) : ?>
                                <option value="<?= $nomor['id'] ?>"><?= esc($nomor['nama']) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="min-w-0">
                <label class="<?= $label ?>" for="saring-status">Status pembayaran</label>
                <select class="<?= $pilihan ?>" id="saring-status" name="status">
                    <option value="">Semua</option>
                    <?php foreach (AtletController::STATUS as $kode => $labelStatus) : ?>
                        <option value="<?= esc($kode, 'attr') ?>"><?= esc($labelStatus) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="min-w-0">
                <label class="<?= $label ?>" for="saring-kabupaten">Kabupaten/kota</label>
                <select class="<?= $pilihan ?>" id="saring-kabupaten" name="kabupaten">
                    <option value="">Semua</option>
                    <?php foreach ($kabupaten as $nama) : ?>
                        <option value="<?= esc($nama, 'attr') ?>"><?= esc($nama) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="min-w-0">
                <label class="<?= $label ?>" for="saring-ikut">Daftar ulang</label>
                <select class="<?= $pilihan ?>" id="saring-ikut" name="ikut">
                    <option value="">Semua</option>
                    <?php foreach (AtletController::DAFTAR_ULANG as $kode => $labelIkut) : ?>
                        <option value="<?= esc($kode, 'attr') ?>"><?= esc($labelIkut) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex min-w-0 flex-wrap items-center gap-2" data-tombol-aksi>
                <?= komponen('tombol', ['label' => 'Hapus saringan', 'tipe' => 'reset', 'varian' => 'kedua', 'ikon' => 'circle-x']) ?>
                <?= komponen('menu_unduh', ['namaAksesibel' => 'Unduh daftar atlet', 'butir' => [
                    ['jenis' => 'excel', 'href' => site_url('admin/atlet/excel'), 'atribut' => ['id' => 'excel-atlet']],
                    ['jenis' => 'pdf', 'href' => site_url('admin/atlet/pdf'), 'atribut' => ['id' => 'pdf-atlet']],
                ]]) ?>
            </div>
        </form>

        <table id="tabel-atlet" class="w-full" data-tabel-admin
            data-alamat="<?= site_url('admin/atlet/data') ?>"
            data-saringan="#saringan-atlet" data-excel="#excel-atlet" data-pdf="#pdf-atlet"
            data-kosong="<?= esc(AtletController::PESAN_KOSONG, 'attr') ?>"
            data-kosong-saring="Tidak ada atlet yang cocok dengan pencarian atau saringan. Ubah atau hapus saringan.">
            <caption class="sr-only">Daftar atlet</caption>
            <thead>
                <tr>
                    <th data-bentuk="nomor" class="text-end">No</th>
                    <th data-kolom="nomor_dada" class="w-px whitespace-nowrap"><?= esc(Istilah::web('bib')) ?></th>
                    <th data-kolom="nama" class="min-w-40">Nama</th>
                    <th data-kolom="nisn" class="w-px whitespace-nowrap">NISN</th>
                    <th data-kolom="jenis_kelamin" class="w-px whitespace-nowrap">Jenis kelamin</th>
                    <th data-kolom="tanggal_lahir" data-bentuk="tanggal" class="w-px whitespace-nowrap">Tanggal lahir</th>
                    <th data-kolom="kelompok_umur" class="w-px whitespace-nowrap">Kelompok umur</th>
                    <th data-kolom="nomor_lomba" data-urut="tidak">Nomor lomba</th>
                    <th data-kolom="nama_sekolah" class="min-w-48">Sekolah</th>
                    <th data-kolom="id_pendaftaran" data-bentuk="tautan" class="w-px whitespace-nowrap">ID pendaftaran</th>
                    <th data-kolom="status" data-bentuk="status" class="w-px whitespace-nowrap">Status</th>
                    <th data-kolom="daftar_ulang" class="w-px whitespace-nowrap">Daftar ulang</th>
                </tr>
            </thead>
        </table>
    </section>
</div>
<?= $this->endSection() ?>
