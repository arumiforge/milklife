<?php
/**
 * Formulir ubah sponsor (`GET …/sponsor/<id>/ubah`, F15-40), tata letak
 * `admin_tw`. Logo sekarang tampil di atas; logo baru boleh tidak dipilih.
 * Ditampilkan ulang dengan isian yang diketik bila ada yang salah.
 *
 * @var CodeIgniter\View\View $this
 * @var array<string, mixed>  $baris yang diubah
 * @var array<string, string> $isian nama, tautan, tampil
 * @var array<string, string> $galat pesan per kotak
 */

$logo = (string) $baris['logo'];
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Ubah sponsor<?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Sponsor<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <?= $this->include('admin/pengaturan/_navigasi') ?>

    <section class="<?= kelas_kartu() ?>" aria-labelledby="judul-ubah-sponsor">
        <h2 id="judul-ubah-sponsor" class="flex items-center gap-2 text-lg font-bold text-gray-900">
            <?= ikon('handshake', 'text-primary-700') ?> Ubah sponsor
        </h2>

        <?php if ($logo !== '') : ?>
            <figure class="mt-4">
                <span class="flex h-20 w-44 items-center justify-center rounded-lg border border-gray-200 bg-white p-3">
                    <img src="<?= esc(base_url($logo), 'attr') ?>" alt="<?= esc('Logo ' . $baris['nama'] . ' sekarang', 'attr') ?>" class="max-h-full max-w-full object-contain" data-logo-sekarang>
                </span>
                <figcaption class="mt-1.5 text-sm text-gray-600">Logo sekarang</figcaption>
            </figure>
        <?php endif ?>

        <div class="mt-4">
            <?= view('admin/_galat_isian_tw', ['galat' => $galat], ['saveData' => false]) ?>
        </div>

        <form action="<?= site_url('admin/pengaturan/sponsor/' . (int) $baris['id']) ?>" method="post" enctype="multipart/form-data" novalidate class="mt-4 space-y-5" data-formulir-sponsor>
            <?= csrf_field() ?>
            <?= view('admin/pengaturan/sponsor/_isian', ['isian' => $isian, 'galat' => $galat, 'ubah' => true], ['saveData' => false]) ?>
            <?= komponen('sakelar', ['label' => 'Tampilkan sponsor ini', 'nama' => 'tampil', 'centang' => $isian['tampil'] === '1']) ?>
            <div class="flex flex-wrap gap-2 pt-2">
                <?= komponen('tombol', ['label' => 'Simpan perubahan', 'tipe' => 'submit', 'ikon' => 'check']) ?>
                <?= komponen('tombol', ['label' => 'Batal', 'href' => site_url('admin/pengaturan/sponsor'), 'varian' => 'kedua', 'ikon' => 'x']) ?>
            </div>
        </form>
    </section>
</div>
<?= $this->endSection() ?>
