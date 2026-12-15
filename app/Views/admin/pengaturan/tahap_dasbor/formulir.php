<?php
/**
 * Formulir ubah langkah Tahap dasbor (`GET …/tahap-dasbor/<id>/ubah`, F16-07,
 * K323), tata letak `admin_tw`. Ditampilkan ulang dengan isian yang diketik
 * bila ada yang salah.
 *
 * @var CodeIgniter\View\View $this
 * @var array<string, mixed>  $baris yang diubah
 * @var array<string, string> $isian judul, keterangan, tanggal, tautan, pemicu, keadaan
 * @var array<string, string> $galat pesan per kotak
 */
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Ubah langkah dasbor<?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Tahap dasbor<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <?= $this->include('admin/pengaturan/_navigasi') ?>

    <section class="<?= kelas_kartu() ?>" aria-labelledby="judul-ubah-langkah">
        <h2 id="judul-ubah-langkah" class="flex items-center gap-2 text-lg font-bold text-gray-900">
            <?= ikon('list-checks', 'text-primary-700') ?> Ubah langkah
        </h2>

        <div class="mt-4">
            <?= view('admin/_galat_isian_tw', ['galat' => $galat], ['saveData' => false]) ?>
        </div>

        <form action="<?= site_url('admin/pengaturan/tahap-dasbor/' . (int) $baris['id']) ?>" method="post" novalidate class="mt-4 space-y-5" data-formulir-langkah-dasbor>
            <?= csrf_field() ?>
            <?= view('admin/pengaturan/tahap_dasbor/_isian', ['isian' => $isian, 'galat' => $galat], ['saveData' => false]) ?>
            <div class="flex flex-wrap gap-2 pt-2">
                <?= komponen('tombol', ['label' => 'Simpan perubahan', 'tipe' => 'submit', 'ikon' => 'check']) ?>
                <?= komponen('tombol', ['label' => 'Batal', 'href' => site_url('admin/pengaturan/tahap-dasbor'), 'varian' => 'kedua', 'ikon' => 'x']) ?>
            </div>
        </form>
    </section>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/isian-bergantung.js') ?>"></script>
<?= $this->endSection() ?>
