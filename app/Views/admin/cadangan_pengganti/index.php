<?php
/**
 * Cadangan dan pengganti (F14-17, K256), tata letak `admin_tw`. Data dari
 * `CadanganPenggantiController`. Tiga tab dengan alamat sendiri (`_tab.php`):
 *
 * - `bib` (`admin/cadangan-pengganti`): `_bib.php`, kartu per KU dengan
 *   pesan dan lepas, unduhan cetak, dan tabel `#tabel-bib-cadangan`.
 * - `regu` (`…/regu`): `_regu.php`, tabel `#tabel-cadangan-regu`.
 * - `ganti-atlet` (`…/ganti-atlet`): `_ganti.php`, tabel `#tabel-ganti-atlet`.
 *
 * Semua tabel `data-tabel-klien` (`tabel-admin.js`: bernomor, cari, urut,
 * saringan kolom, berhalaman); keadaan kosong `komponen('kosong')`.
 *
 * @var CodeIgniter\View\View $this
 * @var string $tab bib | regu | ganti-atlet
 * @var list<array<string, mixed>> $baris
 * @var list<array<string, mixed>> $ringkasan hanya tab bib (`BibCadangan::ringkasan()`)
 */
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('tabel') ?>ya<?= $this->endSection() ?>

<?= $this->section('judul') ?>Cadangan dan pengganti<?= $this->endSection() ?>
<?php // Tindakan berulang hari lomba: galat tetap kotak di atas isi, bukan jendela (F16-06, K322). ?>
<?= $this->section('pesan_singkat') ?>1<?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Cadangan dan pengganti<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="min-w-0 space-y-4 p-4 sm:px-6 sm:py-4" id="cadangan-pengganti" data-tab-aktif="<?= esc($tab, 'attr') ?>">
    <?= view('admin/cadangan_pengganti/_tab', ['aktif' => $tab], ['saveData' => false]) ?>

    <?php if ($tab === 'regu') : ?>
        <?= view('admin/cadangan_pengganti/_regu', ['baris' => $baris], ['saveData' => false]) ?>
    <?php elseif ($tab === 'ganti-atlet') : ?>
        <?= view('admin/cadangan_pengganti/_ganti', ['baris' => $baris], ['saveData' => false]) ?>
    <?php else : ?>
        <?= view('admin/cadangan_pengganti/_bib', ['baris' => $baris, 'ringkasan' => $ringkasan ?? []], ['saveData' => false]) ?>
    <?php endif ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/konfirmasi.js') ?>"></script>
<?= $this->endSection() ?>
