<?php
/**
 * Masuk lewat tautan (K383), tata letak `polos_tw` seperti halaman masuk.
 * Tautan berlaku: siapa akunnya dan satu tombol Masuk (POST). Tidak
 * berlaku: pesan dan tautan ke halaman masuk biasa.
 *
 * @var CodeIgniter\View\View     $this
 * @var string|null               $galat    tautan tidak berlaku atau terlalu banyak percobaan
 * @var string|null               $token
 * @var array<string, mixed>|null $tautan   `TautanMasuk::periksa()`
 * @var string|null               $peran
 * @var string|null               $sekarang nama akun yang sedang masuk di peramban ini
 */

use App\Models\AdminModel;

$galat ??= null;
$namaPeran = [AdminModel::PERAN_ADMIN => 'admin', AdminModel::PERAN_JURI => 'juri', AdminModel::PERAN_WASIT => 'wasit'];
?>
<?= $this->extend('tata_letak/polos_tw') ?>

<?= $this->section('judul') ?>Masuk lewat tautan<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<h1 class="mb-6 text-2xl font-bold text-gray-900">Admin Area</h1>

<?php if ($galat !== null) : ?>
    <?= komponen('peringatan', ['jenis' => 'bahaya', 'isi' => esc($galat), 'kelas' => 'mb-4', 'atribut' => ['data-tautan-tidak-berlaku' => '1']]) ?>
    <?= komponen('tombol', ['label' => 'Masuk dengan kata sandi', 'href' => site_url('admin/masuk'), 'ikon' => 'log-in', 'blok' => true]) ?>
<?php else : ?>
    <p class="text-gray-800" data-masuk-sebagai>
        Masuk ke panel sebagai <span class="font-semibold"><?= esc($tautan['nama']) ?></span>
        (<?= esc($namaPeran[$peran] ?? 'admin') ?>, <span class="font-mono"><?= esc($tautan['nama_pengguna']) ?></span>).
    </p>
    <?php if ($sekarang !== null && $sekarang !== '') : ?>
        <p class="mt-2 text-sm text-gray-600" data-sedang-masuk>Peramban ini sedang masuk sebagai <?= esc($sekarang) ?>. Menekan Masuk akan menggantinya.</p>
    <?php endif ?>
    <form action="<?= site_url('admin/masuk/tautan/' . $token) ?>" method="post" class="mt-6">
        <?= csrf_field() ?>
        <?= komponen('tombol', ['label' => 'Masuk', 'tipe' => 'submit', 'ikon' => 'log-in', 'blok' => true]) ?>
    </form>
    <p class="mt-4 text-sm text-gray-600">Bukan akun Anda? Tutup halaman ini dan beri tahu admin panitia.</p>
<?php endif ?>
<?= $this->endSection() ?>
