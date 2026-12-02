<?php
/**
 * Isian teks dan tautan butir teks berjalan (F12-06), dipakai formulir tambah
 * di `teks_berjalan/index.php` dan formulir ubah `teks_berjalan/formulir.php`.
 *
 * @var array<string, string> $isian teks, tautan
 * @var array<string, string> $galat pesan per kotak
 */

use App\Models\TeksBerjalanModel;

$kelasIsian = static fn (string $kotak): string => 'block w-full rounded-lg border p-2.5 text-base focus:ring-4 sm:text-sm '
    . (isset($galat[$kotak])
        ? 'border-red-500 bg-red-50 text-red-900 focus:border-red-500 focus:ring-red-100'
        : 'border-gray-300 bg-white text-gray-900 focus:border-primary-600 focus:ring-primary-100');
$uraian = static fn (string $kotak): string => ' aria-describedby="' . $kotak . '-bantuan' . (isset($galat[$kotak]) ? ' ' . $kotak . '-galat' : '') . '"'
    . (isset($galat[$kotak]) ? ' aria-invalid="true"' : '');
$pesan = static fn (string $kotak): string => isset($galat[$kotak])
    ? '<p id="' . $kotak . '-galat" class="mt-1.5 text-sm font-medium text-red-700">' . esc($galat[$kotak]) . '</p>'
    : '';
?>
<div class="grid gap-5 lg:grid-cols-2 lg:items-start lg:gap-x-6">
    <div>
        <label for="teks" class="mb-1.5 block text-sm font-semibold text-gray-900">Teks</label>
        <input type="text" class="<?= $kelasIsian('teks') ?>" id="teks" name="teks"
            value="<?= esc($isian['teks'], 'attr') ?>" maxlength="<?= TeksBerjalanModel::PANJANG['teks'] ?>" required<?= $uraian('teks') ?>>
        <p id="teks-bantuan" class="mt-1.5 text-sm text-gray-600">Satu kalimat, paling banyak <?= TeksBerjalanModel::PANJANG['teks'] ?> huruf. Contoh: "Pengambilan nomor atlet (BIB) hari Jumat pukul 13.00 di sekretariat."</p>
        <?= $pesan('teks') ?>
    </div>
    <div>
        <label for="tautan" class="mb-1.5 block text-sm font-semibold text-gray-900">Tautan <span class="font-normal text-gray-500">(boleh kosong)</span></label>
        <input type="text" class="<?= $kelasIsian('tautan') ?>" id="tautan" name="tautan" inputmode="url" autocomplete="off"
            value="<?= esc($isian['tautan'], 'attr') ?>" maxlength="<?= TeksBerjalanModel::PANJANG['tautan'] ?>" placeholder="/jadwal"<?= $uraian('tautan') ?>>
        <p id="tautan-bantuan" class="mt-1.5 text-sm text-gray-600">Pengunjung yang menekan teks dibawa ke sini. Tulis halaman di web ini, misalnya /jadwal atau /unduhan, atau alamat lengkap yang diawali https://.</p>
        <?= $pesan('tautan') ?>
    </div>
</div>
