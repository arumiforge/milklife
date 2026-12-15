<?php
/**
 * Rekap juara per kelompok di panel admin (F17-47, K375), tata letak
 * `admin_tw`. Data dari `RekapJuaraController::index()`.
 *
 * Satu bagian per kelompok (`data-rekap-kelompok`, kelompok umur yang
 * digabung dalam satu klasemen menjadi satu bagian; tidak disebut klasemen):
 * nama kelompok sebagai judul yang bisa diubah langsung (K394): ikon pensil
 * `[data-ubah-nama-buka]` membuka isian di tempat (`data-ubah-nama`, kosong =
 * nama kelompok umurnya) dengan Simpan dan Batal (`aset/js/admin-rekap-juara.js`);
 * tanpa skrip pensil dan Batal tersembunyi dan formulir lama tetap tampil.
 * Lalu unduh PDF/Excel kelompok itu, lalu satu tabel per nomor
 * (`hasil/_rekap_juara_tabel`). Nomor yang belum terbit diberi tanda.
 * Unduh semua kelompok di kanan atas.
 *
 * @var CodeIgniter\View\View      $this
 * @var list<array<string, mixed>> $kelompok `RekapJuara::data()`
 * @var array<string, string>      $galat    kunci kelompok => pesan
 */

use App\Libraries\Hasil\RekapJuara;
use App\Libraries\Istilah;

// ikon-sprite: pencil

$adaJuara = RekapJuara::berisi($kelompok) !== [];
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Rekap juara<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <div class="flex flex-wrap items-start gap-4">
        <p class="min-w-0 flex-1 basis-72 text-gray-700">
            Juara 1 sampai 3 dari babak Final tiap nomor lomba, sama dengan juara yang dihitung di klasemen. Kelompok umur yang digabung di
            <a href="<?= site_url('admin/pengaturan/hasil') ?>" class="font-semibold text-primary-700 underline">Pengaturan &gt; Hasil</a> menjadi satu rekap.
            Nama tiap rekap bisa Anda ubah; kosongkan untuk kembali ke nama kelompok umur.
            Halaman publik hanya memuat nomor yang sudah diterbitkan.
        </p>
        <?= komponen('menu_unduh', ['namaAksesibel' => 'Unduh rekap juara semua kelompok', 'label' => 'Unduh semua', 'butir' => [
            ['jenis' => 'pdf', 'href' => site_url('admin/rekap-juara/pdf'), 'atribut' => ['data-unduh-rekap' => 'pdf']],
            ['jenis' => 'excel', 'href' => site_url('admin/rekap-juara/excel'), 'atribut' => ['data-unduh-rekap' => 'excel']],
        ]]) ?>
    </div>

    <?php if (! $adaJuara) : ?>
        <div id="rekap-juara-kosong">
            <?= komponen('kosong', ['padat' => true, 'gambar' => ['gambar/admin/kosong-admin.webp', 'gambar/keadaan/kosong-data.webp'], 'ikon' => 'medal', 'judul' => 'Belum ada juara', 'teks' => 'Juara diambil dari babak Final di menu Hasil lomba. Rekap terisi setelah peringkat Final diisi.']) ?>
        </div>
    <?php endif ?>

    <?php if (count($kelompok) > 1) : ?>
        <nav aria-label="Lompat ke rekap" class="flex flex-wrap gap-2">
            <?php foreach ($kelompok as $k) : ?>
                <?= komponen('tombol', ['label' => RekapJuara::judul($k), 'href' => '#rekap-' . $k['kunci'], 'varian' => 'kedua', 'ukuran' => 'kecil']) ?>
            <?php endforeach ?>
        </nav>
    <?php endif ?>

    <?php foreach ($kelompok as $k) : ?>
        <?php $idNama = 'nama-' . $k['kunci']; $galatNama = $galat[$k['kunci']] ?? null; $isianLama = old('nama'); ?>
        <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-6" id="rekap-<?= esc($k['kunci'], 'attr') ?>" aria-labelledby="judul-rekap-<?= esc($k['kunci'], 'attr') ?>" data-rekap-kelompok="<?= esc($k['kunci'], 'attr') ?>">
            <div class="flex flex-wrap items-start gap-3">
                <div class="min-w-0 flex-1 basis-60">
                    <div class="flex items-center gap-1" data-judul-rekap>
                        <h2 class="min-w-0 text-xl font-extrabold break-words text-primary-900" id="judul-rekap-<?= esc($k['kunci'], 'attr') ?>"><?= esc(RekapJuara::judul($k)) ?></h2>
                        <?php // Ikon pensil membuka isian nama di tempat (K394); muncul lewat skrip. ?>
                        <button type="button" class="inline-flex size-9 shrink-0 items-center justify-center rounded-lg text-gray-500 hover:bg-gray-100 hover:text-gray-900 focus:outline-none focus:ring-4 focus:ring-primary-100" aria-controls="ubah-nama-<?= esc($k['kunci'], 'attr') ?>" aria-expanded="false" data-ubah-nama-buka hidden>
                            <?= ikon('pencil', 'size-4', 'Ubah nama rekap ' . RekapJuara::judul($k)) ?>
                        </button>
                    </div>
                    <?php if ($k['nama_ubah'] !== null) : ?>
                        <p class="text-sm text-gray-600" data-nama-bawaan><?= esc(Istilah::kelompokUmur($k['label'])) ?></p>
                    <?php endif ?>
                </div>
                <?= komponen('menu_unduh', ['namaAksesibel' => 'Unduh rekap juara ' . RekapJuara::judul($k), 'ukuran' => 'kecil', 'butir' => [
                    ['jenis' => 'pdf', 'href' => site_url('admin/rekap-juara/pdf?kelompok=' . rawurlencode($k['kunci']))],
                    ['jenis' => 'excel', 'href' => site_url('admin/rekap-juara/excel?kelompok=' . rawurlencode($k['kunci']))],
                ]]) ?>
            </div>

            <form method="post" action="<?= site_url('admin/rekap-juara/nama') ?>" class="mt-3 flex flex-wrap items-end gap-2" id="ubah-nama-<?= esc($k['kunci'], 'attr') ?>" data-ubah-nama="<?= esc($k['kunci'], 'attr') ?>"<?= $galatNama !== null ? ' data-ada-galat' : '' ?>>
                <?= csrf_field() ?>
                <div class="min-w-0 flex-1 basis-60 max-w-md">
                    <label for="<?= esc($idNama, 'attr') ?>" class="<?= kelas_label() ?>">Nama rekap</label>
                    <input type="text" id="<?= esc($idNama, 'attr') ?>" name="nama[<?= esc($k['kunci'], 'attr') ?>]" value="<?= esc((string) ($galatNama !== null && is_array($isianLama) ? ($isianLama[$k['kunci']] ?? '') : ($k['nama_ubah'] ?? ''))) ?>" maxlength="<?= RekapJuara::NAMA_MAKSIMAL ?>" placeholder="<?= esc(Istilah::kelompokUmur($k['label']), 'attr') ?>" class="<?= kelas_isian($galatNama !== null) ?>"<?= $galatNama !== null ? ' aria-invalid="true" aria-describedby="' . esc($idNama, 'attr') . '-galat"' : '' ?>>
                    <?php if ($galatNama !== null) : ?>
                        <p id="<?= esc($idNama, 'attr') ?>-galat" class="mt-1.5 text-sm font-medium text-red-700"><?= esc($galatNama) ?></p>
                    <?php endif ?>
                </div>
                <?= komponen('tombol', ['label' => 'Simpan', 'tipe' => 'submit', 'varian' => 'kedua']) ?>
                <?= komponen('tombol', ['label' => 'Batal', 'varian' => 'hantu', 'atribut' => ['data-ubah-nama-batal' => true, 'hidden' => true]]) ?>
            </form>

            <?php if ($k['nomor'] === []) : ?>
                <p class="mt-4 text-sm text-gray-600" data-rekap-kosong>Belum ada juara di kelompok ini.</p>
            <?php endif ?>

            <div class="mt-4 space-y-5">
                <?= view('hasil/_rekap_juara_tabel', ['nomor' => $k['nomor'], 'admin' => true], ['saveData' => false]) ?>
            </div>
        </section>
    <?php endforeach ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/admin-rekap-juara.js') ?>"></script>
<?= $this->endSection() ?>
