<?php
/**
 * Isian satu langkah Tahap dasbor (F16-07, K323), dipakai formulir tambah di
 * `tahap_dasbor/index.php` dan formulir ubah `tahap_dasbor/formulir.php`.
 * Tujuan langkah dipilih dari daftar berlabel menurut menu panel (`tujuan`,
 * `TujuanLangkah::pilihan()`); "Jalur lain" membuka isian `tautan` untuk
 * jalur `admin/…` yang diketik sendiri (F18-03, K394, `isian-bergantung.js`).
 *
 * @var array<string, string> $isian judul, keterangan, tanggal, tautan, pemicu, keadaan
 * @var array<string, string> $galat pesan per kotak
 */

use App\Libraries\Panel\TahapBerikutnya;
use App\Libraries\Panel\TujuanLangkah;
use App\Models\LangkahDasborModel;

$uraian = static fn (string $kotak): string => ' aria-describedby="' . $kotak . '-bantuan' . (isset($galat[$kotak]) ? ' ' . $kotak . '-galat' : '') . '"'
    . (isset($galat[$kotak]) ? ' aria-invalid="true"' : '');
$pesan = static fn (string $kotak): string => isset($galat[$kotak])
    ? '<p id="' . $kotak . '-galat" class="mt-1.5 text-sm font-medium text-red-700">' . esc($galat[$kotak]) . '</p>'
    : '';
$pilihanTujuan = TujuanLangkah::pilihan();
$tautanIsian   = ltrim($isian['tautan'], '/');
// Pilihan terpilih: jalur yang ada di menu, Tanpa tautan, atau Jalur lain
// (jalur lama di luar menu, atau jalur yang ditolak supaya bisa dibetulkan).
$tujuan = match (true) {
    isset($galat['tautan'])                                           => TujuanLangkah::LAIN,
    $tautanIsian === ''                                               => '',
    isset(array_merge(...array_values($pilihanTujuan))[$tautanIsian]) => $tautanIsian,
    default                                                           => TujuanLangkah::LAIN,
};
$radio = 'size-4 border-gray-300 text-primary-700 focus:ring-primary-300';
$keteranganKeadaan = [
    TahapBerikutnya::OTOMATIS => 'Dicoret sendiri bila datanya sudah lengkap (menurut pemicu) atau tanggalnya sudah lewat.',
    TahapBerikutnya::SELESAI  => 'Selalu dicoret.',
    TahapBerikutnya::BELUM    => 'Tidak dicoret walau tanggalnya lewat. Bila tanggalnya lewat, langkah diberi tanda oranye "Sudah lewat".',
];
?>
<div class="grid gap-5 lg:grid-cols-2 lg:items-start lg:gap-x-6">
    <div>
        <label for="judul" class="<?= kelas_label() ?>">Judul langkah</label>
        <input type="text" class="<?= kelas_isian(isset($galat['judul'])) ?>" id="judul" name="judul"
            value="<?= esc($isian['judul'], 'attr') ?>" maxlength="<?= LangkahDasborModel::PANJANG['judul'] ?>" required<?= $uraian('judul') ?>>
        <p id="judul-bantuan" class="mt-1.5 text-sm text-gray-600">Paling banyak <?= LangkahDasborModel::PANJANG['judul'] ?> huruf. Contoh: "Kirim undangan pertemuan teknik ke sekolah".</p>
        <?= $pesan('judul') ?>
    </div>
    <div>
        <label for="tanggal" class="<?= kelas_label() ?>">Tanggal <span class="font-normal text-gray-500">(boleh kosong)</span></label>
        <input type="date" class="<?= kelas_isian(isset($galat['tanggal'])) ?>" id="tanggal" name="tanggal"
            value="<?= esc($isian['tanggal'], 'attr') ?>"<?= $uraian('tanggal') ?>>
        <p id="tanggal-bantuan" class="mt-1.5 text-sm text-gray-600">Langkah Otomatis dicoret setelah hari ini lewat pukul 23.59. Tanggal tidak ikut berubah bila Agenda diubah.</p>
        <?= $pesan('tanggal') ?>
    </div>
    <div class="lg:col-span-2">
        <label for="keterangan" class="<?= kelas_label() ?>">Keterangan <span class="font-normal text-gray-500">(boleh kosong)</span></label>
        <input type="text" class="<?= kelas_isian(isset($galat['keterangan'])) ?>" id="keterangan" name="keterangan"
            value="<?= esc($isian['keterangan'], 'attr') ?>" maxlength="<?= LangkahDasborModel::PANJANG['keterangan'] ?>"<?= $uraian('keterangan') ?>>
        <p id="keterangan-bantuan" class="mt-1.5 text-sm text-gray-600">Satu kalimat pendek di bawah judul, misalnya jam dan tempat.</p>
        <?= $pesan('keterangan') ?>
    </div>
    <div>
        <label for="tujuan" class="<?= kelas_label() ?>">Tujuan langkah <span class="font-normal text-gray-500">(boleh kosong)</span></label>
        <select class="<?= kelas_isian() ?>" id="tujuan" name="tujuan" aria-describedby="tujuan-bantuan">
            <option value=""<?= $tujuan === '' ? ' selected' : '' ?>>Tanpa tautan</option>
            <?php foreach ($pilihanTujuan as $kelompok => $halaman) : ?>
                <optgroup label="<?= esc($kelompok, 'attr') ?>">
                    <?php foreach ($halaman as $alamat => $label) : ?>
                        <option value="<?= esc($alamat, 'attr') ?>"<?= $tujuan === $alamat ? ' selected' : '' ?>><?= esc($label) ?></option>
                    <?php endforeach ?>
                </optgroup>
            <?php endforeach ?>
            <option value="<?= TujuanLangkah::LAIN ?>"<?= $tujuan === TujuanLangkah::LAIN ? ' selected' : '' ?>>Jalur lain…</option>
        </select>
        <p id="tujuan-bantuan" class="mt-1.5 text-sm text-gray-600">Halaman panel yang dibuka dari langkah ini, menurut menu.</p>
        <div class="mt-3" data-jalur-lain data-tampil-bila="tujuan=<?= TujuanLangkah::LAIN ?>"<?= $tujuan === TujuanLangkah::LAIN ? '' : ' hidden' ?>>
            <label for="tautan" class="<?= kelas_label() ?>">Jalur lain</label>
            <input type="text" class="<?= kelas_isian(isset($galat['tautan'])) ?>" id="tautan" name="tautan" autocomplete="off"
                value="<?= esc($isian['tautan'], 'attr') ?>" maxlength="<?= LangkahDasborModel::PANJANG['tautan'] ?>" placeholder="admin/hasil"<?= $uraian('tautan') ?>>
            <p id="tautan-bantuan" class="mt-1.5 text-sm text-gray-600">Jalur halaman panel yang diawali admin/, misalnya admin/daftar-ulang.</p>
            <?= $pesan('tautan') ?>
        </div>
    </div>
    <div>
        <label for="pemicu" class="<?= kelas_label() ?>">Pemicu <span class="font-normal text-gray-500">(boleh kosong)</span></label>
        <select class="<?= kelas_isian(isset($galat['pemicu'])) ?>" id="pemicu" name="pemicu"<?= $uraian('pemicu') ?>>
            <option value="">Tanpa pemicu</option>
            <?php foreach (TahapBerikutnya::PEMICU as $kunci => $p) : ?>
                <option value="<?= esc($kunci, 'attr') ?>"<?= $isian['pemicu'] === $kunci ? ' selected' : '' ?>><?= esc($p['label']) ?></option>
            <?php endforeach ?>
        </select>
        <p id="pemicu-bantuan" class="mt-1.5 text-sm text-gray-600">Pemicu memberi ikon dan membaca data panel. Langkah Otomatis dicoret sendiri saat datanya lengkap.</p>
        <?= $pesan('pemicu') ?>
    </div>
    <fieldset class="lg:col-span-2"<?= isset($galat['keadaan']) ? ' aria-describedby="keadaan-galat"' : '' ?>>
        <legend class="<?= kelas_label() ?>">Keadaan</legend>
        <div class="space-y-1">
            <?php foreach (TahapBerikutnya::KEADAAN as $nilai => $label) : ?>
                <label class="flex min-h-11 items-start gap-3 py-1" for="keadaan-<?= esc($nilai, 'attr') ?>">
                    <input class="mt-1 shrink-0 <?= $radio ?>" type="radio" name="keadaan" id="keadaan-<?= esc($nilai, 'attr') ?>"
                        value="<?= esc($nilai, 'attr') ?>"<?= $isian['keadaan'] === $nilai ? ' checked' : '' ?>>
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold text-gray-900"><?= esc($label) ?></span>
                        <span class="block text-sm text-gray-600"><?= esc($keteranganKeadaan[$nilai]) ?></span>
                    </span>
                </label>
            <?php endforeach ?>
        </div>
        <?= $pesan('keadaan') ?>
    </fieldset>
</div>
