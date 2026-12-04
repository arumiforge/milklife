<?php
/**
 * Isian teks dan tautan butir teks berjalan (F12-06), dipakai formulir tambah
 * di `teks_berjalan/index.php` dan formulir ubah `teks_berjalan/formulir.php`.
 *
 * @var array<string, string> $isian teks, tautan
 * @var array<string, string> $galat pesan per kotak
 */

use App\Models\TeksBerjalanModel;

$uraian = static fn (string $kotak): string => ' aria-describedby="' . $kotak . '-bantuan' . (isset($galat[$kotak]) ? ' ' . $kotak . '-galat' : '') . '"'
    . (isset($galat[$kotak]) ? ' aria-invalid="true"' : '');
$pesan = static fn (string $kotak): string => isset($galat[$kotak])
    ? '<p id="' . $kotak . '-galat" class="mt-1.5 text-sm font-medium text-red-700">' . esc($galat[$kotak]) . '</p>'
    : '';
?>
<div class="grid gap-5 lg:grid-cols-2 lg:items-start lg:gap-x-6">
    <div>
        <label for="teks" class="<?= kelas_label() ?>">Teks</label>
        <input type="text" class="<?= kelas_isian(isset($galat['teks'])) ?>" id="teks" name="teks"
            value="<?= esc($isian['teks'], 'attr') ?>" maxlength="<?= TeksBerjalanModel::PANJANG['teks'] ?>" required<?= $uraian('teks') ?>>
        <p id="teks-bantuan" class="mt-1.5 text-sm text-gray-600">Satu kalimat, paling banyak <?= TeksBerjalanModel::PANJANG['teks'] ?> huruf. Contoh: "Pengambilan nomor atlet (BIB) hari Jumat pukul 13.00 di sekretariat."</p>
        <?= $pesan('teks') ?>
    </div>
    <div>
        <label for="tautan" class="<?= kelas_label() ?>">Tautan <span class="font-normal text-gray-500">(boleh kosong)</span></label>
        <input type="text" class="<?= kelas_isian(isset($galat['tautan'])) ?>" id="tautan" name="tautan" inputmode="url" autocomplete="off"
            value="<?= esc($isian['tautan'], 'attr') ?>" maxlength="<?= TeksBerjalanModel::PANJANG['tautan'] ?>" placeholder="/jadwal"<?= $uraian('tautan') ?>>
        <p id="tautan-bantuan" class="mt-1.5 text-sm text-gray-600">Pengunjung yang menekan teks dibawa ke sini. Tulis halaman di web ini, misalnya /jadwal atau /unduhan, atau alamat lengkap yang diawali https://.</p>
        <?= $pesan('tautan') ?>
    </div>
</div>
