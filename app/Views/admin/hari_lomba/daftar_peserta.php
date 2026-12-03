<?php
/**
 * Daftar peserta per nomor lomba (F8-03), tata letak `admin_tw`. Data dari
 * `DaftarPesertaController::index()`. Nomor tiap kelompok umur dalam kisi
 * 3 kolom di desktop, 2 di tablet, 1 di ponsel (F13-12).
 *
 * @var CodeIgniter\View\View $this
 * @var list<array{id: int, nama: string, nomor: list<array{id: int, nama: string, jenis: string, peserta: int}>}> $kelompokUmur
 */
// ikon-sprite: list-checks trophy
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Daftar peserta<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <?= view('admin/hari_lomba/_tab', ['aktif' => 'admin/daftar-peserta'], ['saveData' => false]) ?>

    <p class="text-sm text-gray-700">
        Unduh daftar peserta tiap nomor untuk pemanggilan atlet dan juri. Isinya hanya atlet dari pendaftaran Lunas; nomor beregu ditulis per regu.
        Unduh lagi menjelang pemanggilan supaya tanda hadirnya terbaru.
    </p>

    <?php if ($kelompokUmur === []) : ?>
        <div id="peserta-kosong">
            <?= komponen('kosong', ['padat' => true, 'gambar' => ['gambar/admin/kosong-admin.webp', 'gambar/keadaan/kosong-data.webp'], 'ikon' => 'list-checks', 'judul' => 'Belum ada nomor lomba', 'teks' => 'Daftar peserta dibuat dari nomor lomba. Tambahkan nomor lombanya di Pengaturan > Nomor lomba.', 'aksi' => komponen('tombol', ['label' => 'Buka nomor lomba', 'href' => site_url('admin/pengaturan/nomor-lomba'), 'ikon' => 'trophy'])]) ?>
        </div>
    <?php endif ?>

    <?php foreach ($kelompokUmur as $ku) : ?>
        <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-lembut" aria-labelledby="judul-ku-<?= $ku['id'] ?>">
            <div class="flex flex-wrap items-center gap-2 border-b border-gray-200 px-4 py-3 sm:px-5">
                <h2 class="me-auto text-lg font-bold text-gray-900" id="judul-ku-<?= $ku['id'] ?>"><?= esc($ku['nama']) ?> <span class="text-sm font-semibold text-gray-600">· <?= count($ku['nomor']) ?> nomor</span></h2>
                <span class="text-sm text-gray-600 max-sm:sr-only">Semua nomor:</span>
                <div class="flex gap-2" role="group" aria-label="<?= esc('Unduh semua nomor ' . $ku['nama'], 'attr') ?>">
                    <?= komponen('tombol_unduh', ['jenis' => 'pdf', 'href' => site_url('admin/daftar-peserta/kelompok-umur/' . $ku['id'] . '/pdf')]) ?>
                    <?= komponen('tombol_unduh', ['jenis' => 'excel', 'href' => site_url('admin/daftar-peserta/kelompok-umur/' . $ku['id'] . '/excel')]) ?>
                </div>
            </div>
            <ul class="-mt-px grid md:grid-cols-2 xl:grid-cols-3">
                <?php foreach ($ku['nomor'] as $n) : ?>
                    <li class="flex min-h-14 items-center gap-2 border-t border-gray-100 px-4 py-2 sm:px-5">
                        <div class="min-w-0 flex-1">
                            <div class="font-semibold break-words text-gray-900"><?= esc($n['nama']) ?></div>
                            <div class="text-sm <?= $n['peserta'] === 0 ? 'text-gray-500' : 'text-gray-600' ?>"><?= $n['jenis'] === 'beregu' ? 'Beregu · ' : '' ?><?= $n['peserta'] === 0 ? 'Belum ada peserta' : $n['peserta'] . ' atlet' ?></div>
                        </div>
                        <div class="flex shrink-0 gap-2" role="group" aria-label="<?= esc('Unduh ' . $n['nama'], 'attr') ?>">
                            <?= komponen('tombol_unduh', ['jenis' => 'pdf', 'href' => site_url('admin/daftar-peserta/' . $n['id'] . '/pdf'), 'label' => 'Unduh PDF ' . $n['nama']]) ?>
                            <?= komponen('tombol_unduh', ['jenis' => 'excel', 'href' => site_url('admin/daftar-peserta/' . $n['id'] . '/excel'), 'label' => 'Unduh Excel ' . $n['nama']]) ?>
                        </div>
                    </li>
                <?php endforeach ?>
            </ul>
        </section>
    <?php endforeach ?>
</div>
<?= $this->endSection() ?>
