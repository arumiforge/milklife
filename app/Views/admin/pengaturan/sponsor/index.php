<?php
/**
 * Pengaturan > Sponsor (`GET /admin/pengaturan/sponsor`, F15-40), tata letak
 * `admin_tw`: formulir tambah sponsor, lalu daftar sponsor dengan logo dan
 * tombol Naik, Turun, Ubah, Sembunyikan/Tampilkan, dan Hapus (dengan
 * konfirmasi). Sponsor yang tampil muncul di bagian "Didukung oleh" di atas
 * kaki semua halaman publik.
 *
 * @var CodeIgniter\View\View      $this
 * @var list<array<string, mixed>> $sponsor semua sponsor menurut urutan
 * @var array<string, string>      $isian   nama, tautan (formulir tambah)
 * @var array<string, string>      $galat   pesan per kotak formulir tambah
 */

use App\Models\SponsorModel;

$alamat   = static fn (string $jalur = ''): string => site_url('admin/pengaturan/sponsor' . ($jalur !== '' ? '/' . $jalur : ''));
$terakhir = count($sponsor) - 1;
$penuh    = count($sponsor) >= SponsorModel::BATAS;
$kartu    = kelas_kartu();
$jumlahTampil = count(array_filter($sponsor, static fn (array $s): bool => (int) $s['tampil'] === 1));
// ikon-sprite: arrow-up arrow-down eye eye-off
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Sponsor<?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Sponsor<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <?= $this->include('admin/pengaturan/_navigasi') ?>

    <p class="text-gray-700">
        Logo sponsor tampil di bagian "Didukung oleh" di atas kaki semua halaman publik, dengan urutan seperti daftar di bawah.
        Bila tidak ada sponsor yang tampil, bagian itu tidak muncul.
    </p>

    <section id="tambah-sponsor" class="<?= $kartu ?>" aria-labelledby="judul-tambah-sponsor">
        <h2 id="judul-tambah-sponsor" class="text-lg font-bold text-gray-900">Tambah sponsor</h2>
        <?php if ($penuh) : ?>
            <p class="mt-1 text-sm text-gray-600">Sudah ada <?= SponsorModel::BATAS ?> sponsor. Hapus sponsor yang tidak dipakai dulu, lalu tambahkan yang baru.</p>
        <?php else : ?>
            <div class="mt-3">
                <?= view('admin/_galat_isian_tw', ['galat' => $galat], ['saveData' => false]) ?>
            </div>
            <form action="<?= $alamat() ?>" method="post" enctype="multipart/form-data" novalidate class="mt-3" data-formulir-sponsor>
                <?= csrf_field() ?>
                <?= view('admin/pengaturan/sponsor/_isian', ['isian' => $isian, 'galat' => $galat], ['saveData' => false]) ?>
                <div class="mt-4">
                    <?= komponen('tombol', ['label' => 'Tambah sponsor', 'tipe' => 'submit', 'ikon' => 'plus']) ?>
                </div>
            </form>
        <?php endif ?>
    </section>

    <section class="<?= $kartu ?>" id="daftar-sponsor" aria-labelledby="judul-daftar-sponsor">
        <h2 id="judul-daftar-sponsor" class="flex flex-wrap items-center gap-2 text-lg font-bold text-gray-900">
            <?= ikon('handshake', 'text-primary-700') ?>
            Daftar sponsor
            <?= komponen('lencana', ['label' => (string) count($sponsor), 'warna' => 'abu']) ?>
        </h2>
        <p class="mt-1 text-sm text-gray-600">
            Urutan di sini sama dengan urutan tampil.
            <?php if ($sponsor !== []) : ?><?= $jumlahTampil ?> dari <?= count($sponsor) ?> sponsor tampil.<?php endif ?>
        </p>

        <?php if ($sponsor === []) : ?>
            <p class="mt-4 text-sm text-gray-600" data-sponsor-kosong>Belum ada sponsor. Tambahkan sponsor pertama di bagian Tambah sponsor.</p>
        <?php else : ?>
            <ol class="mt-4 divide-y divide-gray-100 rounded-xl border border-gray-200">
                <?php foreach ($sponsor as $i => $baris) : ?>
                    <?php
                    $id     = (int) $baris['id'];
                    $tampil = (int) $baris['tampil'] === 1;
                    $nama   = (string) $baris['nama'];
                    $tautan = (string) $baris['tautan'];
                    $logo   = (string) $baris['logo'];
                    ?>
                    <li id="sponsor-<?= $id ?>" class="flex flex-col gap-3 p-4 lg:flex-row lg:items-center lg:justify-between" data-butir-sponsor="<?= $id ?>">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="w-6 shrink-0 text-end text-sm text-gray-500"><?= $i + 1 ?></span>
                            <span class="flex h-14 w-28 shrink-0 items-center justify-center rounded-lg border border-gray-200 bg-white p-2">
                                <?php if ($logo !== '') : ?>
                                    <img src="<?= esc(base_url($logo), 'attr') ?>" alt="" class="max-h-full max-w-full object-contain<?= $tampil ? '' : ' opacity-50' ?>" loading="lazy" decoding="async">
                                <?php endif ?>
                            </span>
                            <div class="min-w-0">
                                <p class="break-words <?= $tampil ? 'font-semibold text-gray-900' : 'text-gray-500' ?>"><?= esc($nama) ?></p>
                                <div class="mt-1 flex flex-wrap items-center gap-2 text-sm">
                                    <?php if (! $tampil) : ?>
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
                                    <?= komponen('tombol', ['label' => '', 'ikon' => $ikon, 'tipe' => 'submit', 'varian' => 'kedua', 'ukuran' => 'kecil', 'kelas' => 'min-w-11', 'nonaktif' => $mati, 'atribut' => ['title' => $label, 'aria-label' => $label . ': ' . $nama]]) ?>
                                </form>
                            <?php endforeach ?>
                            <?= komponen('tombol', ['label' => 'Ubah', 'href' => $alamat($id . '/ubah'), 'ikon' => 'pencil', 'varian' => 'kedua', 'ukuran' => 'kecil', 'kelas' => 'whitespace-nowrap', 'atribut' => ['aria-label' => 'Ubah: ' . $nama]]) ?>
                            <form action="<?= $alamat($id . '/tampil') ?>" method="post">
                                <?= csrf_field() ?>
                                <?= komponen('tombol', ['label' => $tampil ? 'Sembunyikan' : 'Tampilkan', 'ikon' => $tampil ? 'eye-off' : 'eye', 'tipe' => 'submit', 'varian' => 'kedua', 'ukuran' => 'kecil', 'kelas' => 'whitespace-nowrap', 'atribut' => ['aria-label' => ($tampil ? 'Sembunyikan: ' : 'Tampilkan: ') . $nama]]) ?>
                            </form>
                            <form action="<?= $alamat($id . '/hapus') ?>" method="post"
                                data-konfirmasi="<?= esc('Sponsor "' . $nama . '" dan logonya akan dihapus dan tidak bisa dikembalikan. Bila hanya ingin menyembunyikannya, tekan Sembunyikan.', 'attr') ?>"
                                data-konfirmasi-judul="Hapus sponsor?"
                                data-konfirmasi-tombol="Hapus sponsor">
                                <?= csrf_field() ?>
                                <?= komponen('tombol', ['label' => 'Hapus', 'ikon' => 'trash-2', 'tipe' => 'submit', 'varian' => 'bahaya-garis', 'ukuran' => 'kecil', 'kelas' => 'whitespace-nowrap', 'atribut' => ['aria-label' => 'Hapus: ' . $nama]]) ?>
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
<?= $this->endSection() ?>
