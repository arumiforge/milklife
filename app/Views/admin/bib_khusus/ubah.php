<?php
/**
 * Ubah satu BIB khusus (K268), tata letak `admin_tw`. Data dari
 * `BibKhususController::formUbah()` dan `ubah()`.
 *
 * Nama dan sekolah diperbaiki di tempat; kelompok umur yang berubah memberi
 * nomor baru di KU itu (nomor lama tidak dipakai lagi kecuali nomor
 * teratas). Gambar BIB yang berlaku tampil di samping formulir.
 *
 * @var CodeIgniter\View\View $this
 * @var array{id: int, nomor_dada: string, nama: string, sekolah: string, kelompok_umur_id: int, kelompok_umur: string, dibuat_pada: string, dibuat_oleh: string, diubah_pada: string} $bib
 * @var array{nama: string, sekolah: string, ku: int} $isian
 * @var list<array{id: int, nama: string, berikutnya: string|null}> $ku `BibCadangan::ringkasan()`
 * @var array<string, string> $galat kolom => pesan (`umum` untuk pesan tanpa kolom)
 */

use App\Libraries\Panel\BibKhusus;

$alamat = site_url('admin/bib-khusus');
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Ubah BIB khusus <?= esc($bib['nomor_dada']) ?><?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Ubah BIB khusus <?= esc($bib['nomor_dada']) ?><?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="min-w-0 space-y-4 p-4 sm:px-6 sm:py-4" id="ubah-bib-khusus">
    <p>
        <a href="<?= $alamat . '#bib-' . $bib['id'] ?>" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-primary-700 hover:underline"><?= ikon('arrow-left', 'size-4') ?> Kembali ke BIB khusus</a>
    </p>

    <div class="grid gap-4 lg:grid-cols-5">
        <section class="space-y-4 rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5 lg:col-span-3" aria-labelledby="judul-ubah">
            <h2 class="text-lg font-bold text-gray-900" id="judul-ubah">BIB <?= esc($bib['nomor_dada']) ?> · <?= esc($bib['kelompok_umur']) ?></h2>

            <?= view('admin/_galat_isian_tw', ['galat' => $galat], ['saveData' => false]) ?>

            <form action="<?= $alamat . '/' . $bib['id'] . '/ubah' ?>" method="post" class="space-y-4" id="formulir-ubah-bib-khusus" data-kirim-sekali>
                <?= csrf_field() ?>
                <div>
                    <label class="<?= kelas_label() ?>" for="nama">Nama</label>
                    <input type="text" class="<?= kelas_isian(isset($galat['nama'])) ?>" id="nama" name="nama" value="<?= esc($isian['nama'], 'attr') ?>" maxlength="<?= BibKhusus::NAMA_MAKS ?>" required autocomplete="off"
                        <?= isset($galat['nama']) ? 'aria-invalid="true" aria-describedby="nama-galat"' : '' ?>>
                    <?php if (isset($galat['nama'])) : ?><p class="mt-1 text-sm text-red-700" id="nama-galat"><?= esc($galat['nama']) ?></p><?php endif ?>
                </div>
                <div>
                    <label class="<?= kelas_label() ?>" for="sekolah">Sekolah <span class="font-normal text-gray-600">(boleh kosong)</span></label>
                    <input type="text" class="<?= kelas_isian(isset($galat['sekolah'])) ?>" id="sekolah" name="sekolah" value="<?= esc($isian['sekolah'], 'attr') ?>" maxlength="<?= BibKhusus::SEKOLAH_MAKS ?>" autocomplete="off"
                        <?= isset($galat['sekolah']) ? 'aria-invalid="true" aria-describedby="sekolah-galat"' : '' ?>>
                    <?php if (isset($galat['sekolah'])) : ?><p class="mt-1 text-sm text-red-700" id="sekolah-galat"><?= esc($galat['sekolah']) ?></p><?php endif ?>
                </div>
                <div>
                    <label class="<?= kelas_label() ?>" for="ku">Kelompok umur</label>
                    <select class="<?= kelas_isian(isset($galat['ku'])) ?>" id="ku" name="ku" required aria-describedby="ku-bantuan<?= isset($galat['ku']) ? ' ku-galat' : '' ?>"<?= isset($galat['ku']) ? ' aria-invalid="true"' : '' ?>>
                        <?php foreach ($ku as $k) : ?>
                            <?php $sekarang = $k['id'] === $bib['kelompok_umur_id']; ?>
                            <option value="<?= $k['id'] ?>"<?= $isian['ku'] === $k['id'] ? ' selected' : '' ?><?= ! $sekarang && $k['berikutnya'] === null ? ' disabled' : '' ?>>
                                <?= esc($k['nama']) ?><?= $sekarang ? ' (sekarang)' : ($k['berikutnya'] === null ? ' (awalan penuh)' : '') ?>
                            </option>
                        <?php endforeach ?>
                    </select>
                    <p class="mt-1 text-sm text-gray-600" id="ku-bantuan">Ganti kelompok umur = nomor BIB baru di kelompok umur itu. BIB lama yang sudah dicetak jangan dipakai lagi.</p>
                    <?php if (isset($galat['ku'])) : ?><p class="mt-1 text-sm text-red-700" id="ku-galat"><?= esc($galat['ku']) ?></p><?php endif ?>
                </div>
                <div class="flex flex-wrap gap-2">
                    <?= komponen('tombol', ['label' => 'Simpan', 'tipe' => 'submit', 'ikon' => 'check']) ?>
                    <?= komponen('tombol', ['label' => 'Batal', 'href' => $alamat . '#bib-' . $bib['id'], 'varian' => 'kedua']) ?>
                </div>
            </form>

            <p class="text-xs text-gray-600">
                Dibuat <?= esc(tanggal_id($bib['dibuat_pada'])) ?><?= $bib['dibuat_oleh'] !== '' ? ' oleh ' . esc($bib['dibuat_oleh']) : '' ?><?= $bib['diubah_pada'] !== '' ? ', terakhir diubah ' . esc(tanggal_id($bib['diubah_pada'])) : '' ?>.
            </p>
        </section>

        <figure class="min-w-0 rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5 lg:col-span-2">
            <img src="<?= $alamat . '/' . $bib['id'] . '/jpg' ?>" class="block h-auto w-full rounded-lg border border-gray-200 bg-gray-50" id="gambar-bib-khusus"
                alt="BIB <?= esc($bib['nomor_dada'], 'attr') ?> <?= esc($bib['nama'], 'attr') ?>" width="2480" height="1754" decoding="async">
            <figcaption class="mt-2 flex items-center justify-between gap-2 text-xs text-gray-600">
                <span>BIB yang berlaku sekarang, dengan latar Cetak BIB.</span>
                <?= komponen('tombol_unduh', ['jenis' => 'jpg', 'href' => $alamat . '/' . $bib['id'] . '/jpg', 'label' => 'Unduh JPG BIB ' . $bib['nomor_dada'] . ' ' . $bib['nama'], 'atribut' => ['download' => true]]) ?>
            </figcaption>
        </figure>
    </div>
</div>
<?= $this->endSection() ?>
