<?php
/**
 * Formulir ubah teks berjalan (`GET …/teks-berjalan/<id>/ubah`, F12-06),
 * tata letak `admin_tw`. Ditampilkan ulang dengan isian yang diketik bila ada
 * yang salah.
 *
 * @var CodeIgniter\View\View $this
 * @var array<string, mixed>  $baris yang diubah
 * @var array<string, string> $isian teks, tautan, aktif
 * @var array<string, string> $galat pesan per kotak
 */
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Ubah teks berjalan<?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Teks berjalan<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <?= $this->include('admin/pengaturan/_navigasi') ?>

    <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-ubah-teks">
        <h2 id="judul-ubah-teks" class="flex items-center gap-2 text-lg font-bold text-gray-900">
            <?= ikon('megaphone', 'text-primary-700') ?> Ubah teks
        </h2>

        <div class="mt-4">
            <?= view('admin/_galat_isian_tw', ['galat' => $galat], ['saveData' => false]) ?>
        </div>

        <form action="<?= site_url('admin/pengaturan/teks-berjalan/' . (int) $baris['id']) ?>" method="post" novalidate class="mt-4 space-y-5" data-formulir-teks-berjalan>
            <?= csrf_field() ?>
            <?= view('admin/pengaturan/teks_berjalan/_isian', ['isian' => $isian, 'galat' => $galat], ['saveData' => false]) ?>
            <?= komponen('sakelar', ['label' => 'Tampilkan teks ini', 'nama' => 'aktif', 'centang' => $isian['aktif'] === '1']) ?>
            <div class="flex flex-wrap gap-2 pt-2">
                <?= komponen('tombol', ['label' => 'Simpan perubahan', 'tipe' => 'submit', 'ikon' => 'check']) ?>
                <?= komponen('tombol', ['label' => 'Batal', 'href' => site_url('admin/pengaturan/teks-berjalan'), 'varian' => 'kedua', 'ikon' => 'x']) ?>
            </div>
        </form>
    </section>
</div>
<?= $this->endSection() ?>
