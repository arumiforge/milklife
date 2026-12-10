<?php
/**
 * Pengaturan > Tautan masuk (`GET /admin/pengaturan/tautan-masuk`, K383),
 * tata letak `admin_tw`. Data dari `TautanMasukController::index()`.
 *
 * - Tautan baru (`[data-tautan-baru]`): tampil sekali setelah dibuat, dengan
 *   tombol Salin (`aset/js/salin-tautan.js`) dan Kirim lewat WhatsApp.
 * - Formulir Buat tautan (`[data-buat-tautan]`): akun (dikelompokkan per
 *   peran), masa berlaku, dan Sekali pakai (bawaan menyala).
 * - Daftar tautan (`[data-daftar-tautan]`): akun, dibuat, berlaku sampai,
 *   jenis, pemakaian, status, dan Cabut untuk tautan yang masih aktif.
 *
 * @var CodeIgniter\View\View      $this
 * @var list<array<string, mixed>> $akun   semua akun (id, nama, nama_pengguna, peran)
 * @var list<array<string, mixed>> $daftar `TautanMasuk::daftar()`
 * @var array<string, mixed>|null  $baru   tautan yang baru dibuat
 */

use App\Libraries\Panel\TautanMasuk;
use App\Models\AdminModel;

// ikon-sprite: link copy send plus ban
$namaPeran = [AdminModel::PERAN_ADMIN => 'Admin', AdminModel::PERAN_JURI => 'Juri', AdminModel::PERAN_WASIT => 'Wasit'];
$perPeran  = [];
foreach ($akun as $a) {
    $perPeran[AdminModel::peranSah($a['peran'] ?? null)][] = $a;
}
$warnaStatus = [TautanMasuk::AKTIF => 'hijau', TautanMasuk::DIPAKAI => 'abu', TautanMasuk::KEDALUWARSA => 'abu', TautanMasuk::DICABUT => 'merah', TautanMasuk::SANDI_BARU => 'kuning'];
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Tautan masuk<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <?= $this->include('admin/pengaturan/_navigasi') ?>

    <?php if ($baru !== null) : ?>
        <?php $pesanWa = 'Tautan masuk panel ' . $namaPeran[$baru['peran']] . ' untuk ' . $baru['nama'] . ': ' . $baru['alamat'] . ' (berlaku sampai ' . tanggal_id($baru['berlaku_sampai'], true) . ($baru['sekali_pakai'] ? ', sekali pakai' : '') . '). Jangan dibagikan ke orang lain.'; ?>
        <section class="rounded-2xl border border-green-300 bg-green-50 p-4 shadow-lembut sm:p-5" aria-labelledby="judul-tautan-baru" data-tautan-baru>
            <h2 id="judul-tautan-baru" class="flex items-center gap-2 text-lg font-bold text-gray-900"><?= ikon('link', 'text-green-700') ?> Tautan untuk <?= esc($baru['nama']) ?></h2>
            <p class="mt-1 text-sm text-gray-700">
                Salin tautan ini sekarang. Setelah halaman ini ditutup, tautannya tidak bisa dilihat lagi; buat tautan baru bila perlu.
                Berlaku sampai <?= esc(tanggal_id($baru['berlaku_sampai'], true)) ?><?= $baru['sekali_pakai'] ? ', hanya untuk sekali masuk' : ', boleh dipakai berulang' ?>.
            </p>
            <div class="mt-3 flex flex-col gap-2 sm:flex-row">
                <label for="tautan-baru" class="sr-only">Tautan masuk</label>
                <input type="text" id="tautan-baru" class="<?= kelas_isian(false, 'font-mono') ?>" value="<?= esc($baru['alamat'], 'attr') ?>" readonly data-tanpa-salin>
                <div class="flex shrink-0 gap-2">
                    <?= komponen('tombol', ['label' => 'Salin', 'ikon' => 'copy', 'tipe' => 'button', 'atribut' => ['data-salin-tautan' => 'tautan-baru', 'hidden' => true]]) ?>
                    <?= komponen('tombol', ['label' => 'Kirim lewat WhatsApp', 'ikon' => 'send', 'varian' => 'kedua', 'href' => 'https://wa.me/?text=' . rawurlencode($pesanWa), 'atribut' => ['target' => '_blank', 'rel' => 'noopener noreferrer']]) ?>
                </div>
            </div>
            <p class="mt-2 text-sm font-semibold text-green-800" role="status" data-salin-pesan></p>
        </section>
    <?php endif ?>

    <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-buat-tautan">
        <h2 id="judul-buat-tautan" class="flex items-center gap-2 text-lg font-bold text-gray-900"><?= ikon('link', 'text-primary-700') ?> Buat tautan masuk</h2>
        <p class="mt-1 max-w-3xl text-sm text-gray-600">
            Tautan masuk membuka panel dengan satu ketukan, tanpa mengetik nama pengguna dan kata sandi. Cocok untuk juri atau wasit yang memakai ponsel.
            Siapa pun yang memegang tautan ini bisa masuk sebagai akun itu, jadi kirim hanya kepada pemilik akunnya.
        </p>
        <form action="<?= site_url('admin/pengaturan/tautan-masuk') ?>" method="post" class="mt-4 grid max-w-3xl gap-4 sm:grid-cols-2" data-buat-tautan>
            <?= csrf_field() ?>
            <div class="sm:col-span-2">
                <label for="admin_id" class="<?= kelas_label() ?>">Akun</label>
                <select id="admin_id" name="admin_id" class="<?= kelas_isian() ?>" required>
                    <option value="">Pilih akun</option>
                    <?php foreach ($namaPeran as $peran => $label) : ?>
                        <?php if (! empty($perPeran[$peran])) : ?>
                            <optgroup label="<?= esc($label, 'attr') ?>">
                                <?php foreach ($perPeran[$peran] as $a) : ?>
                                    <option value="<?= (int) $a['id'] ?>"><?= esc($a['nama'] . ' (' . $a['nama_pengguna'] . ')') ?></option>
                                <?php endforeach ?>
                            </optgroup>
                        <?php endif ?>
                    <?php endforeach ?>
                </select>
            </div>
            <div>
                <label for="berlaku" class="<?= kelas_label() ?>">Berlaku selama</label>
                <select id="berlaku" name="berlaku" class="<?= kelas_isian() ?>">
                    <?php foreach (TautanMasuk::BERLAKU as $menit => $label) : ?>
                        <option value="<?= $menit ?>"<?= $menit === TautanMasuk::BERLAKU_BAWAAN ? ' selected' : '' ?>><?= esc($label) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="flex items-start gap-2 sm:pt-7">
                <input type="checkbox" id="sekali_pakai" name="sekali_pakai" value="1" class="mt-0.5 size-5 rounded border-gray-300 text-primary-700 focus:ring-primary-300" checked>
                <label for="sekali_pakai" class="text-sm text-gray-800"><span class="font-semibold">Sekali pakai.</span> Matikan bila tautan boleh dipakai berulang, misalnya di beberapa perangkat, selama masih berlaku.</label>
            </div>
            <div class="sm:col-span-2">
                <?= komponen('tombol', ['label' => 'Buat tautan', 'tipe' => 'submit', 'ikon' => 'plus']) ?>
            </div>
        </form>
    </section>

    <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-daftar-tautan">
        <h2 id="judul-daftar-tautan" class="text-lg font-bold text-gray-900">Daftar tautan</h2>
        <p class="mt-1 max-w-3xl text-sm text-gray-600">
            Tautan tidak berlaku lagi bila sudah dipakai (sekali pakai), lewat waktunya, dicabut, atau kata sandi akunnya diganti.
            Tautan yang sudah tidak berlaku terhapus sendiri setelah <?= TautanMasuk::SIMPAN_HARI ?> hari.
        </p>
        <?php if ($daftar === []) : ?>
            <p class="mt-3 text-sm text-gray-600" data-tautan-kosong>Belum ada tautan masuk.</p>
        <?php else : ?>
            <div class="relative mt-3 overflow-x-auto rounded-xl border border-gray-200">
                <table class="w-full text-left text-sm text-gray-700" data-daftar-tautan>
                    <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-700">
                        <tr>
                            <th scope="col" class="px-4 py-3">Akun</th>
                            <th scope="col" class="px-4 py-3">Dibuat</th>
                            <th scope="col" class="px-4 py-3">Berlaku sampai</th>
                            <th scope="col" class="px-4 py-3">Dipakai</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3"><span class="sr-only">Tindakan</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daftar as $t) : ?>
                            <tr class="border-t border-gray-100 align-top" data-tautan="<?= (int) $t['id'] ?>" data-status="<?= esc($t['status'], 'attr') ?>">
                                <td class="min-w-40 px-4 py-3">
                                    <span class="font-semibold break-words text-gray-900"><?= esc($t['nama']) ?></span>
                                    <span class="block text-xs text-gray-600"><?= esc($namaPeran[AdminModel::peranSah($t['peran'] ?? null)]) ?> · <span class="font-mono"><?= esc($t['nama_pengguna']) ?></span></span>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <?= esc(tanggal_id($t['dibuat_pada'], true)) ?>
                                    <span class="block text-xs text-gray-600">oleh <?= esc($t['dibuat_oleh'] === '' ? 'perintah server' : $t['dibuat_oleh']) ?></span>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <?= esc(tanggal_id($t['berlaku_sampai'], true)) ?>
                                    <span class="block text-xs text-gray-600"><?= (int) $t['sekali_pakai'] === 1 ? 'Sekali pakai' : 'Boleh berulang' ?></span>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <?php if ((int) $t['jumlah_pakai'] === 0) : ?>
                                        Belum
                                    <?php else : ?>
                                        <?= (int) $t['jumlah_pakai'] ?> kali
                                        <span class="block text-xs text-gray-600">terakhir <?= esc(tanggal_id($t['dipakai_pada'], true)) ?></span>
                                    <?php endif ?>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap"><?= komponen('lencana', ['label' => TautanMasuk::LABEL_STATUS[$t['status']], 'warna' => $warnaStatus[$t['status']]]) ?></td>
                                <td class="px-4 py-3">
                                    <?php if ($t['status'] === TautanMasuk::AKTIF) : ?>
                                        <form action="<?= site_url('admin/pengaturan/tautan-masuk/' . (int) $t['id'] . '/cabut') ?>" method="post" class="flex justify-end"
                                            data-konfirmasi="<?= esc('Tautan masuk untuk ' . $t['nama'] . ' tidak bisa dipakai lagi setelah dicabut.', 'attr') ?>"
                                            data-konfirmasi-judul="Cabut tautan?"
                                            data-konfirmasi-tombol="Cabut tautan">
                                            <?= csrf_field() ?>
                                            <?= komponen('tombol', ['label' => 'Cabut', 'ikon' => 'ban', 'tipe' => 'submit', 'varian' => 'bahaya-garis', 'ukuran' => 'kecil', 'kelas' => 'whitespace-nowrap', 'atribut' => ['aria-label' => 'Cabut tautan untuk ' . $t['nama']]]) ?>
                                        </form>
                                    <?php endif ?>
                                </td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        <?php endif ?>
    </section>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/konfirmasi.js') ?>"></script>
<script src="<?= aset('js/salin-tautan.js') ?>"></script>
<?= $this->endSection() ?>
