<?php
/**
 * Menu Riwayat (F12-07, K203): semua tindakan admin langsung tampil, terbaru
 * di atas, termasuk pendaftaran yang sudah dihapus atau digabung. Tabel
 * sisi server `#tabel-riwayat` dari `admin/riwayat/data`
 * (`aset/js/tabel-admin.js`): halaman, pencarian, urut per kolom, dan
 * saringan `#saringan-riwayat` (admin, jenis tindakan, rentang tanggal, ID
 * pendaftaran). Excel dan PDF mengikuti saringan, pencarian, dan urutan yang
 * sama (alamat PDF diperbarui `aset/js/tabel-unduhan.js`). Data dari
 * `RiwayatController::index()`; riwayat satu pendaftaran tetap ada di
 * rinciannya (`admin/pendaftaran/_riwayat`).
 *
 * @var CodeIgniter\View\View                                  $this
 * @var list<string>                                           $admin    nama admin yang pernah tercatat
 * @var array<string, string>                                  $tindakan kode => label
 * @var string                                                 $id       ID pendaftaran dari alamat lama `?id=` (boleh kosong)
 * @var array{semua: int, hari_ini: int, terakhir: string|null} $angka
 */

$label   = kelas_label();
$pilihan = kelas_isian();
$angkaId = static fn (int $n): string => number_format($n, 0, ',', '.');
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Riwayat<?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Riwayat<?= $this->endSection() ?>

<?= $this->section('tabel') ?>ya<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <p class="text-gray-700">
        Semua tindakan admin, terbaru di atas: tandai Lunas, ubah, tolak atlet, hapus, bukti bayar, dan lainnya.
        Catatan tetap disimpan walau pendaftarannya sudah dihapus atau digabung.
    </p>

    <dl class="grid grid-cols-2 gap-3 sm:grid-cols-3" id="angka-riwayat">
        <div class="rounded-2xl border border-gray-200 bg-white p-3 shadow-lembut sm:p-4">
            <dt class="text-sm font-medium text-gray-500">Semua catatan</dt>
            <dd class="mt-1 text-xl font-extrabold text-gray-900 tabular-nums sm:text-2xl" data-nilai="semua"><?= $angkaId($angka['semua']) ?></dd>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-3 shadow-lembut sm:p-4">
            <dt class="text-sm font-medium text-gray-500">Hari ini</dt>
            <dd class="mt-1 text-xl font-extrabold text-gray-900 tabular-nums sm:text-2xl" data-nilai="hari_ini"><?= $angkaId($angka['hari_ini']) ?></dd>
        </div>
        <div class="col-span-2 rounded-2xl border border-gray-200 bg-white p-3 shadow-lembut sm:col-span-1 sm:p-4">
            <dt class="text-sm font-medium text-gray-500">Terakhir</dt>
            <dd class="mt-1 text-sm font-bold text-gray-900 sm:text-base" data-nilai="terakhir"><?= $angka['terakhir'] === null ? 'Belum ada' : esc(tanggal_id($angka['terakhir'], true)) ?></dd>
        </div>
    </dl>

    <section class="space-y-4 rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-tabel-riwayat">
        <h2 id="judul-tabel-riwayat" class="sr-only">Daftar tindakan admin</h2>

        <?php /* Tombol di sel terakhir kisi saringan, bukan baris sendiri (K324 butir 2). */ ?>
        <form id="saringan-riwayat" class="grid grid-cols-2 items-end gap-3 sm:grid-cols-3 xl:grid-cols-[repeat(5,minmax(0,1fr))_auto]" role="search" aria-label="Saring riwayat" data-saringan-tabel>
            <div class="min-w-0">
                <label class="<?= $label ?>" for="saring-tindakan">Jenis tindakan</label>
                <select class="<?= $pilihan ?>" id="saring-tindakan" name="tindakan">
                    <option value="">Semua tindakan</option>
                    <?php foreach ($tindakan as $kode => $nama) : ?>
                        <option value="<?= esc($kode, 'attr') ?>"><?= esc($nama) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="min-w-0">
                <label class="<?= $label ?>" for="saring-admin">Admin</label>
                <select class="<?= $pilihan ?>" id="saring-admin" name="admin">
                    <option value="">Semua admin</option>
                    <?php foreach ($admin as $nama) : ?>
                        <option value="<?= esc($nama, 'attr') ?>"><?= esc($nama) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="min-w-0">
                <label class="<?= $label ?>" for="saring-dari">Dari tanggal</label>
                <input class="<?= $pilihan ?>" type="date" id="saring-dari" name="dari">
            </div>
            <div class="min-w-0">
                <label class="<?= $label ?>" for="saring-sampai">Sampai tanggal</label>
                <input class="<?= $pilihan ?>" type="date" id="saring-sampai" name="sampai">
            </div>
            <div class="col-span-2 min-w-0 sm:col-span-1">
                <label class="<?= $label ?>" for="saring-id">ID pendaftaran</label>
                <input class="<?= $pilihan ?>" type="search" id="saring-id" name="id" value="<?= esc($id, 'attr') ?>" maxlength="20" autocomplete="off" placeholder="MAC2A0000126">
            </div>
            <div class="flex min-w-0 flex-wrap items-center gap-2" data-tombol-aksi>
                <?= komponen('tombol', ['label' => 'Kosongkan saringan', 'tipe' => 'reset', 'varian' => 'kedua', 'ikon' => 'circle-x']) ?>
                <?= komponen('menu_unduh', ['namaAksesibel' => 'Unduh riwayat perubahan', 'butir' => [
                    ['jenis' => 'excel', 'href' => site_url('admin/riwayat/excel'), 'atribut' => ['id' => 'excel-riwayat']],
                    ['jenis' => 'pdf', 'href' => site_url('admin/riwayat/pdf'), 'atribut' => ['id' => 'pdf-riwayat']],
                ]]) ?>
            </div>
        </form>

        <table id="tabel-riwayat" class="w-full" data-tabel-admin
            data-alamat="<?= site_url('admin/riwayat/data') ?>"
            data-saringan="#saringan-riwayat" data-excel="#excel-riwayat" data-pdf="#pdf-riwayat"
            data-urut="0" data-arah="desc"
            data-kosong="Belum ada tindakan admin yang tercatat."
            data-kosong-saring="Tidak ada tindakan yang cocok dengan pencarian atau saringan. Ubah atau kosongkan saringan.">
            <caption class="sr-only">Riwayat tindakan admin, terbaru di atas</caption>
            <thead>
                <tr>
                    <th data-kolom="waktu" data-bentuk="html" class="w-px whitespace-nowrap">Waktu</th>
                    <th data-kolom="tindakan" data-bentuk="html">Tindakan</th>
                    <th data-kolom="id_pendaftaran" data-bentuk="html" class="w-px whitespace-nowrap">ID pendaftaran</th>
                    <th data-kolom="nama_sekolah">Sekolah</th>
                    <th data-kolom="nama_admin">Admin</th>
                    <th data-kolom="ringkasan" data-urut="tidak" class="min-w-72">Ringkasan</th>
                </tr>
            </thead>
        </table>
    </section>

    <p class="text-sm text-gray-600">
        Pencarian mencocokkan ID pendaftaran, nama sekolah, nama admin, dan ringkasan. Excel memuat semua catatan yang cocok,
        PDF paling banyak <?= $angkaId(App\Controllers\Admin\RiwayatController::BATAS_PDF) ?> catatan. Riwayat satu pendaftaran juga ada di rincian pendaftarannya.
    </p>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/tabel-unduhan.js') ?>"></script>
<?= $this->endSection() ?>
