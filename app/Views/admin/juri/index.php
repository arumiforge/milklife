<?php
/**
 * Lembar juri: pilih babak (F9-09; foto lembar juri F13-02, K223), tata
 * letak Tailwind `admin_tw`. Juri mengisi lembar kertas, lalu memfoto
 * lembarnya per heat di halaman babak. Data dari `Admin\JuriController::index()`.
 *
 * @var CodeIgniter\View\View                     $this
 * @var array<string, list<array<string, mixed>>> $hari      babak per hari, sudah disaring
 * @var list<string>                              $semuaHari
 * @var string|null                               $hariIni
 * @var array{hari: string, sesi: string, cari: string, belum: bool} $saringan
 * @var array<string, mixed>                      $sesi
 * @var bool                                      $adaBabak  ada babak sebelum disaring
 * @var bool                                      $bawaan    saringan bawaan hari lomba (F15-34)
 * @var string                                    $kueriDaftar kueri saringan aktif untuk tautan babak
 */

use App\Libraries\SesiAdmin;

// ikon-sprite: calendar-x trophy
// Akun juri tidak bisa membuka Hasil lomba (F11-16), jadi tanpa tautan ke sana.
$terbatas = SesiAdmin::terbatas();
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Lembar juri<?= $this->endSection() ?>

<?= $this->section('daftar') ?>ya<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <p class="text-sm text-gray-700">
        Setelah heat selesai, pilih babaknya di bawah, lalu foto lembar juri yang sudah diisi. Satu heat boleh lebih dari satu foto.
        <?php if (! $terbatas) : ?>
            Hasil diisi dari lembar wasit di
            <a href="<?= site_url('admin/wasit') ?>" class="font-semibold text-primary-700 underline">Isian wasit</a>.
        <?php else : ?>
            Hasil resmi diisi wasit atau admin panitia.
        <?php endif ?>
    </p>

    <?php if (! $adaBabak && $terbatas) : ?>
        <?= komponen('kosong', ['padat' => true, 'gambar' => ['gambar/admin/kosong-admin.webp', 'gambar/keadaan/kosong-data.webp'], 'ikon' => 'calendar-x', 'judul' => 'Belum ada babak', 'teks' => 'Admin panitia belum menyiapkan babak lomba. Muat ulang halaman ini nanti.']) ?>
    <?php elseif (! $adaBabak) : ?>
        <?= komponen('kosong', ['padat' => true, 'gambar' => ['gambar/admin/kosong-admin.webp', 'gambar/keadaan/kosong-data.webp'], 'ikon' => 'calendar-x', 'judul' => 'Belum ada babak', 'teks' => 'Lembar juri dibuat dari babak tiap nomor lomba. Tambahkan babak (misalnya Penyisihan dan Final) di Hasil lomba, lalu kembali ke sini.', 'aksi' => komponen('tombol', ['label' => 'Buka hasil lomba', 'href' => site_url('admin/hasil'), 'ikon' => 'trophy'])]) ?>
    <?php else : ?>
        <?= view('admin/juri/_daftar_babak', ['hari' => $hari, 'semuaHari' => $semuaHari, 'hariIni' => $hariIni, 'saringan' => $saringan, 'bawaan' => $bawaan, 'kueriDaftar' => $kueriDaftar, 'sesi' => $sesi, 'alamat' => 'admin/juri', 'tautan' => 'admin/juri/babak/', 'isian' => false], ['saveData' => false]) ?>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
