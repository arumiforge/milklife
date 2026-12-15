<?php
/**
 * Pengaturan > Tahap dasbor (`GET /admin/pengaturan/tahap-dasbor`, F16-07,
 * K323), tata letak `admin_tw`: formulir tambah langkah, lalu daftar langkah
 * dengan keadaannya di dasbor sekarang dan tombol Naik, Turun, Ubah, dan
 * Hapus (dengan konfirmasi). Tujuan langkah tampil dengan label menunya
 * ("BIB › Urutkan BIB", `TujuanLangkah::label()`); jalur di luar menu
 * tampil apa adanya (F18-03, K394).
 *
 * @var CodeIgniter\View\View                    $this
 * @var list<array<string, mixed>>               $baris semua langkah menurut urutan
 * @var array<int, array<string, mixed>>         $butir langkah seperti di dasbor (`TahapBerikutnya::langkah()`), per id
 * @var array<string, string>                    $isian formulir tambah
 * @var array<string, string>                    $galat pesan per kotak formulir tambah
 */

use App\Libraries\Panel\TahapBerikutnya;
use App\Libraries\Panel\TujuanLangkah;
use App\Models\LangkahDasborModel;

$alamat   = static fn (string $jalur = ''): string => site_url('admin/pengaturan/tahap-dasbor' . ($jalur !== '' ? '/' . $jalur : ''));
$terakhir = count($baris) - 1;
$penuh    = count($baris) >= LangkahDasborModel::BATAS;
$kartu    = kelas_kartu();
$tujuan   = TujuanLangkah::pilihan();
// ikon-sprite: arrow-up arrow-down pencil trash-2 plus link zap circle-check list-checks
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Tahap dasbor<?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Tahap dasbor<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <?= $this->include('admin/pengaturan/_navigasi') ?>

    <p class="text-gray-700">
        Langkah di kartu Tahap berikutnya di <a class="font-semibold text-primary-700 underline hover:no-underline" href="<?= site_url('admin/dasbor') ?>#tahap-berikutnya">dasbor</a>.
        Langkah yang selesai dicoret dan berwarna hijau. Kartunya tampil setelah pendaftaran ditutup, atau lebih awal bila Anda menambah langkah sendiri atau mengatur keadaannya Selesai atau Belum.
    </p>

    <section class="<?= $kartu ?>" id="daftar-langkah" aria-labelledby="judul-daftar-langkah">
        <h2 id="judul-daftar-langkah" class="flex flex-wrap items-center gap-2 text-lg font-bold text-gray-900">
            <?= ikon('list-checks', 'text-primary-700') ?>
            Daftar langkah
            <?= komponen('lencana', ['label' => (string) count($baris), 'warna' => 'abu']) ?>
        </h2>
        <p class="mt-1 text-sm text-gray-600">Urutan di sini sama dengan urutan di dasbor.</p>

        <?php if ($baris === []) : ?>
            <p class="mt-4 text-sm text-gray-600" data-langkah-kosong>Belum ada langkah. Tulis langkah pertama di bagian Tambah langkah.</p>
        <?php else : ?>
            <ol class="mt-4 divide-y divide-gray-100 rounded-xl border border-gray-200">
                <?php foreach ($baris as $i => $b) : ?>
                    <?php
                    $id      = (int) $b['id'];
                    $l       = $butir[$id];
                    $judul   = (string) $b['judul'];
                    $ringkas = mb_strlen($judul) > 40 ? rtrim(mb_substr($judul, 0, 40)) . '…' : $judul;
                    $pemicu  = TahapBerikutnya::PEMICU[$l['kunci']] ?? null;
                    ?>
                    <li id="langkah-<?= $id ?>" class="flex flex-col gap-3 p-4 lg:flex-row lg:items-start lg:justify-between" data-butir-langkah="<?= $id ?>" data-keadaan-diatur="<?= esc($l['keadaan'], 'attr') ?>"<?= $l['selesai'] ? ' data-selesai' : '' ?>>
                        <div class="flex min-w-0 gap-3">
                            <span class="w-6 shrink-0 text-end text-sm text-gray-500"><?= $i + 1 ?></span>
                            <?= $l['selesai'] ? ikon('circle-check', 'mt-0.5 size-5 shrink-0 text-green-600') : ikon($l['ikon'], 'mt-0.5 size-5 shrink-0 text-gray-700') ?>
                            <div class="min-w-0">
                                <p class="break-words font-semibold <?= $l['selesai'] ? 'text-green-800/70 line-through' : 'text-gray-900' ?>"><?= esc($judul) ?></p>
                                <?php if ($l['keterangan'] !== '') : ?>
                                    <p class="mt-0.5 text-sm text-gray-600"><?= esc($l['keterangan']) ?></p>
                                <?php endif ?>
                                <div class="mt-1.5 flex flex-wrap items-center gap-2 text-sm">
                                    <?= komponen('lencana', ['label' => TahapBerikutnya::KEADAAN[$l['keadaan']], 'warna' => $l['keadaan'] === TahapBerikutnya::OTOMATIS ? 'biru' : 'abu', 'atribut' => ['data-keadaan-langkah' => $l['keadaan']]]) ?>
                                    <?= komponen('lencana', $l['selesai']
                                        ? ['label' => 'Dicoret di dasbor', 'warna' => 'hijau', 'ikon' => 'circle-check']
                                        : ['label' => 'Belum dicoret', 'warna' => 'abu']) ?>
                                    <?php if ($l['terlambat']) : ?>
                                        <?= komponen('lencana', ['label' => 'Sudah lewat', 'warna' => 'oranye', 'atribut' => ['data-terlambat' => true]]) ?>
                                    <?php endif ?>
                                    <?php if ($l['tanggal'] !== null) : ?>
                                        <span class="inline-flex items-center gap-1 text-gray-600"><?= ikon('calendar-days', 'size-4 shrink-0') ?><?= esc($l['tanggal']) ?></span>
                                    <?php endif ?>
                                </div>
                                <div class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-gray-600">
                                    <?php if (($b['tautan'] ?? '') !== '' && $b['tautan'] !== null) : ?>
                                        <?php $labelTujuan = TujuanLangkah::label((string) $b['tautan'], $tujuan); ?>
                                        <span class="inline-flex min-w-0 items-center gap-1<?= $labelTujuan === null ? ' break-all' : '' ?>" data-tujuan-langkah="<?= esc((string) $b['tautan'], 'attr') ?>"><?= ikon('link', 'size-4 shrink-0') ?>Tujuan: <?= esc($labelTujuan ?? (string) $b['tautan']) ?></span>
                                    <?php endif ?>
                                    <?php if ($pemicu !== null) : ?>
                                        <span class="inline-flex min-w-0 items-center gap-1"><?= ikon('zap', 'size-4 shrink-0') ?>Pemicu: <?= esc($pemicu['label']) ?></span>
                                    <?php endif ?>
                                </div>
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-2 lg:shrink-0 lg:justify-end">
                            <?php foreach (['naik' => ['arrow-up', 'Naikkan', $i === 0], 'turun' => ['arrow-down', 'Turunkan', $i === $terakhir]] as $arah => [$ikon, $label, $mati]) : ?>
                                <form action="<?= $alamat($id . '/' . $arah) ?>" method="post">
                                    <?= csrf_field() ?>
                                    <?= komponen('tombol', ['label' => '', 'ikon' => $ikon, 'tipe' => 'submit', 'varian' => 'kedua', 'ukuran' => 'kecil', 'kelas' => 'min-w-11', 'nonaktif' => $mati, 'atribut' => ['title' => $label, 'aria-label' => $label . ': ' . $ringkas]]) ?>
                                </form>
                            <?php endforeach ?>
                            <?= komponen('tombol', ['label' => 'Ubah', 'href' => $alamat($id . '/ubah'), 'ikon' => 'pencil', 'varian' => 'kedua', 'ukuran' => 'kecil', 'kelas' => 'whitespace-nowrap', 'atribut' => ['aria-label' => 'Ubah: ' . $ringkas]]) ?>
                            <form action="<?= $alamat($id . '/hapus') ?>" method="post"
                                data-konfirmasi="<?= esc('Langkah "' . $ringkas . '" akan dihapus dari dasbor dan tidak bisa dikembalikan.', 'attr') ?>"
                                data-konfirmasi-judul="Hapus langkah?"
                                data-konfirmasi-tombol="Hapus langkah">
                                <?= csrf_field() ?>
                                <?= komponen('tombol', ['label' => 'Hapus', 'ikon' => 'trash-2', 'tipe' => 'submit', 'varian' => 'bahaya-garis', 'ukuran' => 'kecil', 'kelas' => 'whitespace-nowrap', 'atribut' => ['aria-label' => 'Hapus: ' . $ringkas]]) ?>
                            </form>
                        </div>
                    </li>
                <?php endforeach ?>
            </ol>
        <?php endif ?>
    </section>

    <section id="tambah-langkah" class="<?= $kartu ?>" aria-labelledby="judul-tambah-langkah">
        <h2 id="judul-tambah-langkah" class="text-lg font-bold text-gray-900">Tambah langkah</h2>
        <?php if ($penuh) : ?>
            <p class="mt-1 text-sm text-gray-600">Sudah ada <?= LangkahDasborModel::BATAS ?> langkah. Hapus langkah yang tidak dipakai dulu, lalu tambahkan langkah baru.</p>
        <?php else : ?>
            <div class="mt-3">
                <?= view('admin/_galat_isian_tw', ['galat' => $galat], ['saveData' => false]) ?>
            </div>
            <form action="<?= $alamat() ?>" method="post" novalidate class="mt-3" data-formulir-langkah-dasbor>
                <?= csrf_field() ?>
                <?= view('admin/pengaturan/tahap_dasbor/_isian', ['isian' => $isian, 'galat' => $galat], ['saveData' => false]) ?>
                <div class="mt-4">
                    <?= komponen('tombol', ['label' => 'Tambah langkah', 'tipe' => 'submit', 'ikon' => 'plus']) ?>
                </div>
            </form>
        <?php endif ?>
    </section>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/konfirmasi.js') ?>"></script>
<script src="<?= aset('js/isian-bergantung.js') ?>"></script>
<?= $this->endSection() ?>
