<?php
/**
 * Daftar nomor lomba untuk hasil lomba (F8-04, K124), tata letak Tailwind
 * `admin_tw`. Data dari `HasilController::index()`.
 *
 * @var CodeIgniter\View\View $this
 * @var list<array{id: int, nama: string, nomor: list<array<string, mixed>>}> $kelompokUmur `HasilLomba::daftarNomor()`
 * @var array<int, string> $peringatan id nomor => peringatan batas peserta (F11-03)
 */

use App\Libraries\Hasil\JenisHasil;

// ikon-sprite: trophy chevron-right triangle-alert settings
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Hasil lomba<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <div class="flex items-center gap-4">
        <p class="flex-1 text-sm text-gray-700">
            Pilih nomor lomba untuk menambah babak, memeriksa hasil, dan menerbitkannya. Juara I–III diambil dari babak Final.
            Hasil baru tampil untuk umum setelah Anda menekan <strong>Terbitkan</strong> di halaman nomornya.
        </p>
        <?= gambar_opsional('admin/hasil-lomba.webp', ['class' => 'hidden h-20 w-auto shrink-0 sm:block', 'data-gambar-admin' => 'hasil-lomba']) ?>
    </div>

    <?php if ($kelompokUmur === []) : ?>
        <div id="hasil-kosong">
            <?= komponen('kosong', ['padat' => true, 'gambar' => ['gambar/admin/kosong-admin.webp', 'gambar/keadaan/kosong-data.webp'], 'ikon' => 'trophy', 'judul' => 'Belum ada nomor lomba', 'teks' => 'Hasil diisi per nomor lomba. Tambahkan nomor lombanya di Pengaturan > Nomor lomba.', 'aksi' => komponen('tombol', ['label' => 'Buka nomor lomba', 'href' => site_url('admin/pengaturan/nomor-lomba'), 'ikon' => 'settings'])]) ?>
        </div>
    <?php endif ?>

    <?php foreach ($kelompokUmur as $ku) : ?>
        <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-lembut" aria-labelledby="judul-ku-<?= $ku['id'] ?>">
            <?php $terbit = count(array_filter($ku['nomor'], static fn (array $n): bool => $n['dilombakan'] && $n['terbit_pada'] !== null)); ?>
            <h2 class="border-b border-gray-100 px-4 py-3 text-lg font-bold text-gray-900 sm:px-5" id="judul-ku-<?= $ku['id'] ?>"><?= esc($ku['nama']) ?> <span class="text-sm font-semibold text-gray-600">· <?= count($ku['nomor']) ?> nomor, <?= $terbit ?> terbit</span></h2>
            <ul class="-mt-px grid lg:grid-cols-2 xl:grid-cols-3">
                <?php foreach ($ku['nomor'] as $n) : ?>
                    <li class="border-t border-gray-100">
                        <a href="<?= site_url('admin/hasil/nomor/' . $n['id']) ?>" class="flex min-h-14 items-center gap-3 px-4 py-2.5 hover:bg-gray-50 focus:bg-gray-50 sm:px-5">
                            <span class="min-w-0 flex-1">
                                <span class="block font-semibold break-words text-primary-700"><?= esc($n['nama']) ?></span>
                                <span class="block text-sm text-gray-600">
                                    <?= esc(JenisHasil::LABEL[$n['jenis_hasil']] ?? $n['jenis_hasil']) ?><?= $n['jenis'] === 'beregu' ? ' · beregu' : '' ?>
                                    · <?= $n['babak'] ?> babak<?= $n['final'] ? ' · Final ' . $n['peserta'] . ' peserta' : '' ?>
                                </span>
                                <?php if (isset($peringatan[$n['id']])) : ?>
                                    <span class="mt-0.5 flex items-center gap-1 text-sm font-medium text-yellow-800" data-peserta-kurang><?= ikon('triangle-alert', 'size-4 shrink-0') ?>Peserta kurang dari batas</span>
                                <?php endif ?>
                            </span>
                            <?php if (! $n['dilombakan']) : ?>
                                <?= komponen('lencana', ['label' => 'Tidak dilombakan', 'warna' => 'merah']) ?>
                            <?php elseif ($n['terbit_pada'] !== null) : ?>
                                <?= komponen('lencana', ['label' => 'Terbit', 'warna' => 'hijau']) ?>
                            <?php elseif ($n['final']) : ?>
                                <?= komponen('lencana', ['label' => 'Belum terbit', 'warna' => 'kuning']) ?>
                            <?php elseif ($n['babak'] === 0) : ?>
                                <?= komponen('lencana', ['label' => 'Belum ada babak', 'warna' => 'abu']) ?>
                            <?php endif ?>
                            <?= ikon('chevron-right', 'size-5 shrink-0 text-gray-400') ?>
                        </a>
                    </li>
                <?php endforeach ?>
            </ul>
        </section>
    <?php endforeach ?>
</div>
<?= $this->endSection() ?>
