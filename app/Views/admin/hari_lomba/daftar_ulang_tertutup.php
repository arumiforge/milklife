<?php
/**
 * Daftar ulang tertutup karena mode arsip menyala (F15-03, K260 butir 4),
 * tata letak `admin_tw`. Pemindai dan tindakan tidak tersedia; Rekap
 * kehadiran tetap bisa dibuka. Data dari `DaftarUlangController::index()`.
 *
 * ikon-sprite: archive
 *
 * @var CodeIgniter\View\View $this
 */
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Daftar ulang<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <?= view('admin/hari_lomba/_tab_daftar_ulang', ['aktif' => 'admin/daftar-ulang'], ['saveData' => false]) ?>

    <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" data-daftar-ulang-tertutup>
        <?= komponen('kosong', [
            'padat'  => true,
            'gambar' => ['gambar/admin/kosong-admin.webp', 'gambar/keadaan/kosong-data.webp'],
            'ikon'   => 'archive',
            'judul'  => 'Daftar ulang sudah ditutup',
            'teks'   => 'Mode arsip sedang menyala, jadi daftar ulang tidak bisa dicatat lagi. Rekap kehadiran tetap bisa dilihat dan diunduh. Bila masih perlu mencatat, matikan Mode arsip di Pengaturan > Data acara.',
            'aksi'   => komponen('tombol', ['label' => 'Buka rekap kehadiran', 'href' => site_url('admin/daftar-ulang/rekap'), 'ikon' => 'user-check']),
        ]) ?>
    </section>
</div>
<?= $this->endSection() ?>
