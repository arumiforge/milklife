<?php
/**
 * Pengaturan > Teks berjalan (`GET /admin/pengaturan/teks-berjalan`, F12-06,
 * K202), tata letak `admin_tw`: sakelar, pratinjau baris, formulir tambah
 * teks, lalu daftar teks dengan tombol Naik, Turun, Ubah,
 * Sembunyikan/Tampilkan, dan Hapus (dengan konfirmasi).
 *
 * @var CodeIgniter\View\View       $this
 * @var list<array<string, mixed>>  $butir  semua teks menurut urutan
 * @var list<array<string, mixed>>  $publik teks yang tampil (`TeksBerjalanModel::publik()`)
 * @var bool                        $tampil sakelar `TeksBerjalan.tampil`
 * @var array<string, string>       $isian  teks, tautan (formulir tambah)
 * @var array<string, string>       $galat  pesan per kotak formulir tambah
 */

use App\Models\TeksBerjalanModel;

$alamat   = static fn (string $jalur = ''): string => site_url('admin/pengaturan/teks-berjalan' . ($jalur !== '' ? '/' . $jalur : ''));
$terakhir = count($butir) - 1;
$penuh    = count($butir) >= TeksBerjalanModel::BATAS;
$kartu    = 'rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5';
// ikon-sprite: arrow-up arrow-down eye eye-off
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Teks berjalan<?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Teks berjalan<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <?= $this->include('admin/pengaturan/_navigasi') ?>

    <p class="text-gray-700">
        Satu baris pengumuman singkat di bawah kepala semua halaman publik. Bila ada beberapa teks, teks tampil bergantian.
        Teks yang lebih panjang dari layar bergeser pelan sampai terbaca semua.
    </p>

    <section id="sakelar-teks-berjalan" class="<?= $kartu ?>" aria-labelledby="judul-sakelar-teks-berjalan">
        <h2 id="judul-sakelar-teks-berjalan" class="text-lg font-bold text-gray-900">Tampilkan teks berjalan</h2>
        <p class="mt-1 text-sm text-gray-600">Bila dimatikan, baris teks berjalan tidak tampil di halaman publik. Teks di bawah tetap tersimpan.</p>
        <form action="<?= $alamat('tampil') ?>" method="post" class="mt-3 flex flex-wrap items-center gap-3">
            <?= csrf_field() ?>
            <?= komponen('sakelar', ['label' => 'Tampilkan teks berjalan di halaman publik', 'nama' => 'tampil', 'id' => 'tampil_teks_berjalan', 'centang' => $tampil]) ?>
            <?= komponen('tombol', ['label' => 'Simpan sakelar', 'tipe' => 'submit', 'varian' => 'kedua', 'ikon' => 'check']) ?>
        </form>
    </section>

    <?php if ($publik !== []) : ?>
        <section class="<?= $kartu ?>" aria-labelledby="judul-pratinjau-teks-berjalan" data-pratinjau-teks-berjalan>
            <h2 id="judul-pratinjau-teks-berjalan" class="text-lg font-bold text-gray-900">Pratinjau</h2>
            <p class="mt-1 text-sm text-gray-600">Begini baris itu tampil di halaman publik<?= $tampil ? '' : ' setelah sakelarnya dinyalakan' ?>. Teks yang disembunyikan tidak ikut.</p>
            <div class="mt-3 overflow-hidden rounded-lg">
                <?= view('tata_letak/_teks_berjalan', ['butir' => $publik], ['saveData' => false]) ?>
            </div>
        </section>
    <?php endif ?>

    <section id="tambah-teks" class="<?= $kartu ?>" aria-labelledby="judul-tambah-teks">
        <h2 id="judul-tambah-teks" class="text-lg font-bold text-gray-900">Tambah teks</h2>
        <?php if ($penuh) : ?>
            <p class="mt-1 text-sm text-gray-600">Sudah ada <?= TeksBerjalanModel::BATAS ?> teks. Hapus teks yang tidak dipakai dulu, lalu tambahkan teks baru.</p>
        <?php else : ?>
            <div class="mt-3">
                <?= view('admin/_galat_isian_tw', ['galat' => $galat], ['saveData' => false]) ?>
            </div>
            <form action="<?= $alamat() ?>" method="post" novalidate class="mt-3" data-formulir-teks-berjalan>
                <?= csrf_field() ?>
                <?= view('admin/pengaturan/teks_berjalan/_isian', ['isian' => $isian, 'galat' => $galat], ['saveData' => false]) ?>
                <div class="mt-4">
                    <?= komponen('tombol', ['label' => 'Tambah teks', 'tipe' => 'submit', 'ikon' => 'plus']) ?>
                </div>
            </form>
        <?php endif ?>
    </section>

    <section class="<?= $kartu ?>" id="daftar-teks" aria-labelledby="judul-daftar-teks">
        <h2 id="judul-daftar-teks" class="flex flex-wrap items-center gap-2 text-lg font-bold text-gray-900">
            <?= ikon('megaphone', 'text-primary-700') ?>
            Daftar teks
            <?= komponen('lencana', ['label' => (string) count($butir), 'warna' => 'abu']) ?>
        </h2>
        <p class="mt-1 text-sm text-gray-600">Urutan di sini sama dengan urutan tampil.</p>

        <?php if ($butir === []) : ?>
            <p class="mt-4 rounded-xl border border-gray-200 px-4 py-3 text-gray-600">Belum ada teks. Tulis teks pertama di bagian Tambah teks.</p>
        <?php else : ?>
            <ol class="mt-4 divide-y divide-gray-100 rounded-xl border border-gray-200">
                <?php foreach ($butir as $i => $baris) : ?>
                    <?php
                    $id      = (int) $baris['id'];
                    $aktif   = (int) $baris['aktif'] === 1;
                    $teks    = (string) $baris['teks'];
                    $tautan  = (string) $baris['tautan'];
                    $ringkas = mb_strlen($teks) > 40 ? rtrim(mb_substr($teks, 0, 40)) . '…' : $teks;
                    ?>
                    <li id="butir-<?= $id ?>" class="flex flex-col gap-3 p-4 lg:flex-row lg:items-start lg:justify-between" data-butir-teks="<?= $id ?>">
                        <div class="flex min-w-0 gap-3">
                            <span class="w-6 shrink-0 text-end text-sm text-gray-500"><?= $i + 1 ?></span>
                            <div class="min-w-0">
                                <p class="break-words <?= $aktif ? 'font-semibold text-gray-900' : 'text-gray-500' ?>"><?= esc($teks) ?></p>
                                <div class="mt-1 flex flex-wrap items-center gap-2 text-sm">
                                    <?php if (! $aktif) : ?>
                                        <?= komponen('lencana', ['label' => 'Disembunyikan', 'warna' => 'abu', 'ikon' => 'eye-off']) ?>
                                    <?php endif ?>
                                    <?php if ($tautan !== '') : ?>
                                        <span class="inline-flex min-w-0 items-center gap-1 break-all text-gray-600"><?= ikon('link', 'size-4 shrink-0') ?><?= esc($tautan) ?></span>
                                    <?php endif ?>
                                </div>
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-2 lg:shrink-0 lg:justify-end">
                            <?php foreach (['naik' => ['arrow-up', 'Naikkan', $i === 0], 'turun' => ['arrow-down', 'Turunkan', $i === $terakhir]] as $arah => [$ikon, $label, $mati]) : ?>
                                <form action="<?= $alamat($id . '/' . $arah) ?>" method="post">
                                    <?= csrf_field() ?>
                                    <?= komponen('tombol', ['label' => '', 'ikon' => $ikon, 'tipe' => 'submit', 'varian' => 'kedua', 'ukuran' => 'kecil', 'kelas' => 'min-h-11 min-w-11', 'nonaktif' => $mati, 'atribut' => ['title' => $label, 'aria-label' => $label . ': ' . $ringkas]]) ?>
                                </form>
                            <?php endforeach ?>
                            <?= komponen('tombol', ['label' => 'Ubah', 'href' => $alamat($id . '/ubah'), 'ikon' => 'pencil', 'varian' => 'kedua', 'ukuran' => 'kecil', 'kelas' => 'min-h-11 whitespace-nowrap', 'atribut' => ['aria-label' => 'Ubah: ' . $ringkas]]) ?>
                            <form action="<?= $alamat($id . '/aktif') ?>" method="post">
                                <?= csrf_field() ?>
                                <?= komponen('tombol', ['label' => $aktif ? 'Sembunyikan' : 'Tampilkan', 'ikon' => $aktif ? 'eye-off' : 'eye', 'tipe' => 'submit', 'varian' => 'kedua', 'ukuran' => 'kecil', 'kelas' => 'min-h-11 whitespace-nowrap', 'atribut' => ['aria-label' => ($aktif ? 'Sembunyikan: ' : 'Tampilkan: ') . $ringkas]]) ?>
                            </form>
                            <form action="<?= $alamat($id . '/hapus') ?>" method="post"
                                data-konfirmasi="<?= esc('Teks "' . $ringkas . '" akan dihapus dan tidak bisa dikembalikan. Bila hanya ingin menyembunyikannya, tekan Sembunyikan.', 'attr') ?>"
                                data-konfirmasi-judul="Hapus teks?"
                                data-konfirmasi-tombol="Hapus teks">
                                <?= csrf_field() ?>
                                <?= komponen('tombol', ['label' => 'Hapus', 'ikon' => 'trash-2', 'tipe' => 'submit', 'varian' => 'kedua', 'ukuran' => 'kecil', 'kelas' => 'min-h-11 whitespace-nowrap text-red-700 hover:text-red-800', 'atribut' => ['aria-label' => 'Hapus: ' . $ringkas]]) ?>
                            </form>
                        </div>
                    </li>
                <?php endforeach ?>
            </ol>
        <?php endif ?>
    </section>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/konfirmasi.js') ?>"></script>
<?php if ($publik !== []) : ?>
    <script src="<?= aset('js/ketuk-jeda.js') ?>"></script>
    <script src="<?= aset('js/teks-berjalan.js') ?>"></script>
<?php endif ?>
<?= $this->endSection() ?>
