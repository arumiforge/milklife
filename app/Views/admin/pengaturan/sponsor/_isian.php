<?php
/**
 * Isian nama, logo, dan tautan sponsor (F15-40), dipakai formulir tambah di
 * `sponsor/index.php` dan formulir ubah `sponsor/formulir.php`.
 *
 * @var array<string, string> $isian nama, tautan
 * @var array<string, string> $galat pesan per kotak
 * @var bool                  $ubah  formulir ubah: logo boleh tidak diganti
 */

use App\Models\SponsorModel;

$ubah ??= false;
$uraian = static fn (string $kotak): string => ' aria-describedby="' . $kotak . '-bantuan' . (isset($galat[$kotak]) ? ' ' . $kotak . '-galat' : '') . '"'
    . (isset($galat[$kotak]) ? ' aria-invalid="true"' : '');
$pesan = static fn (string $kotak): string => isset($galat[$kotak])
    ? '<p id="' . $kotak . '-galat" class="mt-1.5 text-sm font-medium text-red-700">' . esc($galat[$kotak]) . '</p>'
    : '';
?>
<div class="grid gap-5 lg:grid-cols-2 lg:items-start lg:gap-x-6">
    <div>
        <label for="nama" class="<?= kelas_label() ?>">Nama sponsor</label>
        <input type="text" class="<?= kelas_isian(isset($galat['nama'])) ?>" id="nama" name="nama"
            value="<?= esc($isian['nama'], 'attr') ?>" maxlength="<?= SponsorModel::PANJANG['nama'] ?>" required<?= $uraian('nama') ?>>
        <p id="nama-bantuan" class="mt-1.5 text-sm text-gray-600">Ditulis seperti nama resminya. Pembaca layar membacakan nama ini sebagai pengganti logo.</p>
        <?= $pesan('nama') ?>
    </div>
    <div>
        <label for="tautan" class="<?= kelas_label() ?>">Alamat situs <span class="font-normal text-gray-500">(boleh kosong)</span></label>
        <input type="url" class="<?= kelas_isian(isset($galat['tautan'])) ?>" id="tautan" name="tautan" inputmode="url" autocomplete="off"
            value="<?= esc($isian['tautan'], 'attr') ?>" maxlength="<?= SponsorModel::PANJANG['tautan'] ?>" placeholder="https://"<?= $uraian('tautan') ?>>
        <p id="tautan-bantuan" class="mt-1.5 text-sm text-gray-600">Bila diisi, logo bisa ditekan dan membuka situs sponsor di tab baru. Tulis alamat lengkap yang diawali https://.</p>
        <?= $pesan('tautan') ?>
    </div>
    <div class="lg:col-span-2">
        <label for="logo" class="<?= kelas_label() ?>"><?= $ubah ? 'Ganti logo' : 'Logo' ?><?= $ubah ? ' <span class="font-normal text-gray-500">(boleh kosong)</span>' : '' ?></label>
        <input type="file" class="block w-full cursor-pointer rounded-lg border text-sm file:me-3 file:min-h-11 file:cursor-pointer file:border-0 file:bg-gray-100 file:px-4 file:font-semibold file:text-gray-900 hover:file:bg-gray-200 focus:outline-none focus:ring-4 focus:ring-primary-100 <?= isset($galat['logo']) ? 'border-red-500 bg-red-50 text-red-900' : 'border-gray-300 bg-white text-gray-900' ?>"
            id="logo" name="logo" accept=".png,.jpg,.jpeg,.webp,.svg"<?= $ubah ? '' : ' required' ?><?= $uraian('logo') ?>>
        <p id="logo-bantuan" class="mt-1.5 text-sm text-gray-600">
            PNG, JPG, WEBP, atau SVG, paling besar 1 MB. Logo berlatar transparan paling rapi. SVG yang berisi skrip ditolak.<?= $ubah ? ' Biarkan kosong bila logo tidak diganti.' : '' ?>
        </p>
        <?= $pesan('logo') ?>
    </div>
</div>
