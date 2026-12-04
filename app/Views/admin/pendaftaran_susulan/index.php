<?php
/**
 * Daftar pendaftaran susulan buatan admin (`GET /admin/pendaftaran-susulan`,
 * F14-18, K258), tata letak `admin_tw`. Data dari
 * `PendaftaranSusulanController::index()`. Tabel bisa diurutkan di peramban
 * (`data-tabel-klien`, F12-08).
 *
 * @var CodeIgniter\View\View      $this
 * @var list<array<string, mixed>> $daftar pendaftaran susulan, terbaru dulu
 */

use App\Controllers\Admin\PendaftaranSusulanController;

// ikon-sprite: user-plus
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Pendaftaran susulan<?= $this->endSection() ?>

<?= $this->section('tabel') ?>ya<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-susulan">
        <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <h2 id="judul-susulan" class="flex items-center gap-2 text-lg font-bold text-gray-900">
                    <?= ikon('user-plus', 'text-primary-700') ?> Pendaftaran susulan
                </h2>
                <p class="mt-1 max-w-3xl text-sm text-gray-600">
                    Tambahkan atlet yang disetujui panitia setelah pendaftaran tutup. Pemeriksaannya sama dengan formulir pendaftaran:
                    umur per kelompok umur, NISN ganda, batas atlet per nomor lomba, dan aturan regu.
                    Pendaftaran susulan langsung Lunas tanpa biaya, dan setiap atlet langsung mendapat nomor atlet (BIB) baru.
                    Pembayarannya diurus panitia di luar sistem.
                </p>
            </div>
            <?= komponen('tombol', ['label' => 'Buat pendaftaran susulan', 'href' => site_url(PendaftaranSusulanController::ALAMAT . '/buat'), 'ikon' => 'user-plus', 'atribut' => ['id' => 'tombol-buat-susulan']]) ?>
        </div>

        <?php if ($daftar === []) : ?>
            <p class="text-sm text-gray-600" data-susulan-kosong><?= esc(PendaftaranSusulanController::PESAN_KOSONG) ?></p>
        <?php else : ?>
            <div class="relative overflow-x-auto rounded-xl border border-gray-200">
                <table class="w-full text-left text-sm text-gray-700" data-daftar-susulan data-tabel-klien>
                    <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-700">
                        <tr>
                            <th scope="col" class="px-4 py-3 text-end">No</th>
                            <th scope="col" class="px-4 py-3">ID</th>
                            <th scope="col" class="px-4 py-3">Sekolah</th>
                            <th scope="col" class="px-4 py-3">NPSN</th>
                            <th scope="col" class="px-4 py-3 text-end">Jumlah atlet</th>
                            <th scope="col" class="px-4 py-3">Dibuat oleh</th>
                            <th scope="col" class="px-4 py-3">Waktu</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daftar as $no => $p) : ?>
                            <tr data-id="<?= (int) $p['id'] ?>" class="border-t border-gray-100">
                                <td class="px-4 py-3 text-end align-top text-gray-500"><?= $no + 1 ?></td>
                                <td class="px-4 py-3 align-top whitespace-nowrap font-mono">
                                    <a class="text-primary-700 hover:underline" href="<?= site_url('admin/pendaftaran/' . (int) $p['id'] . '?dari=susulan') ?>"><?= esc($p['id_pendaftaran']) ?></a>
                                </td>
                                <td class="min-w-40 px-4 py-3 align-top break-words font-semibold text-gray-900"><?= esc($p['nama_sekolah']) ?></td>
                                <td class="px-4 py-3 align-top whitespace-nowrap font-mono"><?= $p['npsn'] === null ? '–' : esc($p['npsn']) ?></td>
                                <td class="px-4 py-3 text-end align-top"><?= (int) $p['jumlah_atlet'] ?></td>
                                <td class="px-4 py-3 align-top"><?= $p['dibuat_oleh'] === '' ? '–' : esc($p['dibuat_oleh']) ?></td>
                                <td class="px-4 py-3 align-top whitespace-nowrap" data-order="<?= esc((string) $p['dibuat_pada'], 'attr') ?>"><?= esc(tanggal_id($p['dibuat_pada'], true)) ?></td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        <?php endif ?>
    </section>
</div>
<?= $this->endSection() ?>
