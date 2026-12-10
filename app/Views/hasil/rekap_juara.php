<?php
/**
 * Rekap juara publik (F17-47, K375), tata letak `publik_tw`: juara 1–3
 * babak Final tiap nomor yang hasilnya sudah terbit, satu bagian per kelompok
 * (`data-rekap-kelompok`; kelompok umur yang digabung admin menjadi satu
 * bagian, dengan nama dari panel). Chip melompat ke bagiannya; unduh PDF
 * (A4/F4) dan Excel semua kelompok di pita judul, PDF satu kelompok di tiap
 * bagian. Pengendali: `App\Controllers\RekapJuaraController::index()`.
 *
 * @var CodeIgniter\View\View      $this
 * @var string                     $namaAcara
 * @var list<array<string, mixed>> $kelompok `RekapJuara::berisi(RekapJuara::data(true))`
 */

use App\Libraries\Hasil\RekapJuara;

$aksi = komponen('tombol', ['label' => 'Lihat hasil per nomor', 'href' => site_url('hasil'), 'varian' => 'kedua']);

if ($kelompok !== []) {
    // Unduhan ikon saja dengan nama aksesibel lengkap (K175, K177).
    $aksi .= komponen('tombol_pdf', ['tambat' => 'tengah', 'href' => site_url('hasil/rekap-juara/pdf'), 'label' => 'Unduh PDF rekap juara'])
        . komponen('tombol_unduh', ['tambat' => 'tengah', 'jenis' => 'excel', 'href' => site_url('hasil/rekap-juara/excel'), 'label' => 'Unduh Excel rekap juara']);
}
?>
<?= $this->extend('tata_letak/publik_tw') ?>

<?= $this->section('judul') ?>Rekap Juara – <?= esc($namaAcara) ?><?= $this->endSection() ?>

<?= $this->section('keterangan') ?>Juara 1 sampai 3 tiap nomor lomba yang hasilnya sudah diterbitkan panitia.<?= $this->endSection() ?>

<?= $this->section('kepala') ?>
    <link rel="canonical" href="<?= esc(current_url(), 'attr') ?>" data-kanonis>
<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<?= view('tata_letak/_judul_halaman_tw', [
    'inggris' => 'Winners',
    'judul'   => 'Rekap juara',
    'ikon'    => 'medal',
    'gambar'  => 'judul/hasil.webp',
    'jejak'   => [['Beranda', site_url('/')], ['Hasil', site_url('hasil')], ['Rekap juara']],
    'aksi'    => $aksi,
], ['saveData' => false]) ?>

<div class="mx-auto max-w-screen-xl space-y-8 px-4 py-8 sm:py-10" data-rekap-juara-publik>
    <?php if ($kelompok === []) : ?>
        <div id="rekap-juara-kosong">
            <?= komponen('kosong', [
                'gambar' => 'gambar/keadaan/kosong-hasil.webp',
                'ikon'   => 'hourglass',
                'judul'  => 'Belum ada juara',
                'aksi'   => komponen('tombol', ['label' => 'Ke halaman hasil', 'href' => site_url('hasil'), 'varian' => 'kedua']),
            ]) ?>
        </div>
    <?php endif ?>

    <?php if (count($kelompok) > 1) : ?>
        <nav aria-label="Lompat ke rekap">
            <ul class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1 sm:mx-0 sm:flex-wrap sm:overflow-visible sm:px-0">
                <?php foreach ($kelompok as $k) : ?>
                    <li class="shrink-0"><a href="#rekap-<?= esc($k['kunci'], 'attr') ?>" class="inline-flex min-h-11 items-center rounded-full border border-gray-300 bg-white px-4 text-sm font-semibold whitespace-nowrap text-gray-800 hover:bg-gray-50"><?= esc(RekapJuara::judul($k)) ?></a></li>
                <?php endforeach ?>
            </ul>
        </nav>
    <?php endif ?>

    <?php foreach ($kelompok as $k) : ?>
        <section class="scroll-mt-24 space-y-5" id="rekap-<?= esc($k['kunci'], 'attr') ?>" aria-labelledby="judul-rekap-<?= esc($k['kunci'], 'attr') ?>" data-rekap-kelompok="<?= esc($k['kunci'], 'attr') ?>">
            <div class="flex flex-wrap items-center gap-3">
                <h2 class="min-w-0 flex-1 text-2xl font-extrabold text-primary-900" id="judul-rekap-<?= esc($k['kunci'], 'attr') ?>"><?= esc(RekapJuara::judul($k)) ?></h2>
                <?= komponen('tombol_pdf', ['tambat' => 'akhir', 'href' => site_url('hasil/rekap-juara/pdf?kelompok=' . rawurlencode($k['kunci'])), 'label' => 'Unduh PDF rekap juara ' . RekapJuara::judul($k)]) ?>
            </div>
            <?= view('hasil/_rekap_juara_tabel', ['nomor' => $k['nomor']], ['saveData' => false]) ?>
        </section>
    <?php endforeach ?>
</div>
<?= $this->endSection() ?>
