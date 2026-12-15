<?php
/**
 * Urutkan ulang nomor dada per sekolah (K111). Data dari
 * `NomorDadaController::index()` (`UrutkanNomorDada::ringkasan()`).
 * Tata letak `admin_tw` (F9-15).
 *
 * @var CodeIgniter\View\View $this
 * @var array{atlet: int, sekolah: int, menunggu_bernomor: int, per_kelompok_umur: list<array{nama: string, atlet: int, awalan: string, cukup: bool}>, diurutkan_pada: string|null, diurutkan_oleh: string|null, cadangan: int, cadangan_dipakai: int, khusus: int, terkunci: string|null} $ringkasan
 */

use App\Controllers\Admin\NomorDadaController;

$kurang = array_filter($ringkasan['per_kelompok_umur'], static fn (array $ku): bool => ! $ku['cukup']);
$kosong = $ringkasan['atlet'] === 0;
// Tombol mati selama BIB terkunci (K390 butir 5); `urutkan()` tetap menolak sendiri.
$mati   = $kosong || $ringkasan['terkunci'] !== null;
$th     = 'border-b border-gray-200 bg-gray-50 px-3 py-2 text-xs font-bold uppercase tracking-wide whitespace-nowrap text-gray-600';
$td     = 'px-3 py-2 align-top';
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('tabel') ?>ya<?= $this->endSection() ?>

<?= $this->section('judul') ?>Urutkan BIB<?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Urutkan BIB<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <p class="text-gray-700">
        Nomor atlet (BIB) diambil sekolah sebelum lomba (lihat <a class="font-semibold text-primary-700 underline hover:no-underline" href="<?= site_url('admin/pengaturan/jadwal') ?>">Pengaturan › Agenda</a>). Sebelum itu, nomor bisa dibuat ulang supaya nomor atlet satu sekolah berurutan,
        walau pendaftarannya masuk tidak berurutan. Sekolah yang mendaftar lebih dulu mendapat nomor lebih kecil, dan di dalam satu sekolah
        atlet diurutkan menurut urutan mendaftar. Nomor dimulai lagi dari 001 di awalan setiap kelompok umur.
    </p>

    <div class="grid gap-4 lg:grid-cols-12 lg:items-stretch">
        <section class="space-y-4 rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5 min-w-0 lg:col-span-7" aria-labelledby="judul-ringkasan">
            <h2 class="text-lg font-bold text-gray-900" id="judul-ringkasan">Yang akan diberi nomor</h2>

            <?php if ($kosong) : ?>
                <p class="text-sm text-gray-600" id="ringkasan-kosong">Belum ada atlet dari pendaftaran Lunas. Nomor atlet (BIB) hanya dibuat untuk pendaftaran yang sudah Lunas.</p>
            <?php else : ?>
                <p class="text-gray-700" id="ringkasan-jumlah"><strong><?= angka($ringkasan['atlet']) ?></strong> atlet dari <strong><?= angka($ringkasan['sekolah']) ?></strong> sekolah dengan pendaftaran Lunas.</p>
                <div class="relative overflow-x-auto rounded-xl border border-gray-200">
                    <table class="w-full text-left text-sm text-gray-700" data-tabel-klien>
                        <thead><tr><th scope="col" class="<?= $th ?>">Kelompok umur</th><th scope="col" class="<?= $th ?> text-end">Atlet</th><th scope="col" class="<?= $th ?>">Awalan</th><th scope="col" class="<?= $th ?>" data-saring-kolom>Keadaan</th></tr></thead>
                        <tbody>
                            <?php foreach ($ringkasan['per_kelompok_umur'] as $ku) : ?>
                                <tr class="border-b border-gray-100 last:border-b-0">
                                    <td class="<?= $td ?>"><?= esc($ku['nama']) ?></td>
                                    <td class="<?= $td ?> text-end"><?= angka($ku['atlet']) ?></td>
                                    <td class="<?= $td ?>"><?= $ku['awalan'] === '' ? '<span class="font-semibold text-red-700">Belum ada</span>' : esc($ku['awalan']) ?></td>
                                    <td class="<?= $td ?>"><?= $ku['cukup'] ? '<span class="font-semibold text-green-700">Cukup</span>' : '<span class="font-semibold text-red-700">Awalan kurang</span>' ?></td>
                                </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            <?php endif ?>

            <?php if ($ringkasan['menunggu_bernomor'] > 0) : ?>
                <p class="text-sm text-gray-600">
                    <?= angka($ringkasan['menunggu_bernomor']) ?> atlet dari pendaftaran yang kembali ke Menunggu masih memegang nomor lama.
                    Nomornya akan dikosongkan, lalu dibuat lagi saat pendaftarannya ditandai Lunas.
                </p>
            <?php endif ?>

            <?php if ($ringkasan['cadangan'] > 0) : ?>
                <p class="text-sm text-gray-600" id="keterangan-cadangan">
                    <?php if ($ringkasan['cadangan_dipakai'] > 0) : ?>
                        <?= angka($ringkasan['cadangan_dipakai']) ?> BIB cadangan sudah dipakai atlet, jadi nomor atlet (BIB) tidak bisa diurutkan ulang lagi.
                    <?php else : ?>
                        Ada <?= angka($ringkasan['cadangan']) ?> BIB cadangan yang belum dipakai. Setelah diurutkan, cadangan dipesan ulang dengan jumlah sama setelah nomor terakhir yang baru, jadi BIB cadangan perlu dicetak ulang.
                    <?php endif ?>
                </p>
            <?php endif ?>

            <?php if ($ringkasan['khusus'] > 0) : ?>
                <p class="text-sm text-gray-600" id="keterangan-khusus">
                    Ada <?= angka($ringkasan['khusus']) ?> BIB khusus, jadi nomor atlet (BIB) tidak bisa diurutkan ulang. Hapus dulu BIB khususnya di menu BIB khusus bila memang perlu.
                </p>
            <?php endif ?>
        </section>

        <section class="space-y-4 rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5 min-w-0 lg:col-span-5" aria-labelledby="judul-urutkan">
            <h2 class="text-lg font-bold text-gray-900" id="judul-urutkan">Urutkan ulang</h2>

            <p class="text-sm text-gray-700" id="terakhir-diurutkan">
                <?php if ($ringkasan['diurutkan_pada'] === null) : ?>
                    Nomor atlet (BIB) belum pernah diurutkan ulang.
                <?php else : ?>
                    Terakhir diurutkan ulang <?= esc(tanggal_id($ringkasan['diurutkan_pada'])) ?><?= $ringkasan['diurutkan_oleh'] !== null ? ' oleh ' . esc($ringkasan['diurutkan_oleh']) : '' ?>.
                    Halaman Cek Pendaftaran, bukti PDF, dan rincian pendaftaran menuliskan keterangan ini.
                <?php endif ?>
            </p>

            <?php ob_start() ?>
                <p>Semua nomor atlet (BIB) lama diganti. Jangan urutkan ulang setelah nomor atlet dibagikan ke peserta.
                Pendaftaran yang ditandai Lunas sesudahnya mendapat nomor lanjutan. Bila perlu, urutkan lagi sebelum nomor atlet diambil sekolah.</p>
            <?= komponen('peringatan', ['jenis' => 'peringatan', 'isi' => ob_get_clean(), 'atribut' => ['role' => 'note']]) ?>

            <?php if ($kurang !== []) : ?>
                <p class="text-sm font-medium text-red-700" id="awalan-kurang">
                    Tambahkan awalan untuk <?= esc(implode(', ', array_column($kurang, 'nama'))) ?> di
                    <a class="font-semibold underline hover:no-underline" href="<?= site_url('admin/pengaturan/kelompok-umur') ?>">Pengaturan > Kelompok umur</a> sebelum mengurutkan.
                </p>
            <?php endif ?>

            <form action="<?= site_url('admin/atlet/nomor-dada') ?>" method="post" id="formulir-urutkan" class="space-y-3"
                data-konfirmasi="<?= esc('Nomor atlet (BIB) ' . angka($ringkasan['atlet']) . ' atlet akan dibuat ulang, berurutan per sekolah. Nomor lama tidak berlaku lagi.', 'attr') ?>"
                data-konfirmasi-judul="Urutkan ulang nomor atlet (BIB)?"
                data-konfirmasi-tombol="Urutkan ulang">
                <?= csrf_field() ?>
                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-gray-900" for="konfirmasi">Ketik <strong><?= NomorDadaController::KATA_KONFIRMASI ?></strong> untuk melanjutkan</label>
                    <input class="block min-h-11 w-full rounded-lg border border-gray-300 bg-white p-2.5 text-base text-gray-900 focus:border-primary-600 focus:ring-4 focus:ring-primary-100 disabled:cursor-not-allowed disabled:bg-gray-100 sm:text-sm" type="text" id="konfirmasi" name="konfirmasi" autocomplete="off" required
                        pattern="[Uu][Rr][Uu][Tt][Kk][Aa][Nn]" title="Ketik <?= NomorDadaController::KATA_KONFIRMASI ?>"<?= $mati ? ' disabled' : '' ?><?= $ringkasan['terkunci'] !== null ? ' aria-describedby="alasan-terkunci"' : '' ?>>
                </div>
                <?= komponen('tombol', ['label' => 'Urutkan ulang nomor atlet (BIB)', 'tipe' => 'submit', 'varian' => 'bahaya', 'ikon' => 'arrow-down-0-1', 'kelas' => 'disabled:pointer-events-none disabled:opacity-50', 'atribut' => ['disabled' => $mati, 'aria-describedby' => $ringkasan['terkunci'] !== null ? 'alasan-terkunci' : null]]) ?>
                <?php if ($ringkasan['terkunci'] !== null) : ?>
                    <p class="flex items-start gap-1.5 text-sm font-medium text-gray-700" id="alasan-terkunci"><?= ikon('lock', 'mt-0.5 size-4 shrink-0 text-gray-500') ?><?= esc($ringkasan['terkunci']) ?></p>
                <?php endif ?>
            </form>
        </section>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/konfirmasi.js') ?>"></script>
<?= $this->endSection() ?>
