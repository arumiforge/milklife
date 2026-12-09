<?php
/**
 * Ringkasan seri publik (F15-02, K260 butir 3), tata letak `publik_tw`.
 * Pengendali: `App\Controllers\RingkasanController::index()`; data dari
 * `App\Libraries\Panel\RingkasanSeri::publik()`.
 *
 * - `#angka-ringkasan`: atlet, sekolah, nomor lomba terbit, atlet hadir
 *   (kartu hadir hanya bila daftar ulang sudah dipakai).
 * - `#juara-umum-ringkasan`: juara umum I–III setiap klasemen dari nomor
 *   terbit, seperti halaman Klasemen.
 * - `#tautan-ringkasan`: Hasil, Hasil Lengkap (bila ada hasil terbit),
 *   Klasemen, dan Galeri (bila halamannya dinyalakan).
 * Tanpa uang, NISN, atau data pribadi lain.
 *
 * ikon-sprite: chart-pie users school trophy user-check award images book-open arrow-right
 *
 * @var CodeIgniter\View\View $this
 * @var string                $namaAcara
 * @var array{angka: array{atlet: int, putra: int, putri: int, sekolah: int, kabupaten: int, nomor: int, hadir: int}, juara_umum: list<array{label: string, juara: list<array{juara_umum: int, sekolah: string, emas: int, perak: int, perunggu: int, poin: int}>}>, ada_terbit: bool} $data
 * @var bool                  $galeri sakelar halaman Galeri
 */

use App\Libraries\Hasil\Klasemen;
use App\Libraries\Istilah;

$a      = $data['angka'];
$angka  = static fn (int $n): string => number_format($n, 0, ',', '.');
$romawi = [1 => 'I', 2 => 'II', 3 => 'III'];
$kartu  = [
    ['atlet', 'users', 'Atlet', $angka($a['atlet']), $angka($a['putra']) . ' putra dan ' . $angka($a['putri']) . ' putri'],
    ['sekolah', 'school', 'Sekolah', $angka($a['sekolah']), 'dari ' . $angka($a['kabupaten']) . ' kabupaten'],
    ['nomor', 'trophy', 'Nomor lomba', $angka($a['nomor']), 'hasilnya sudah terbit'],
];

if ($a['hadir'] > 0) {
    $kartu[] = ['hadir', 'user-check', 'Atlet hadir', $angka($a['hadir']), 'ikut bertanding'];
}

$tautan = [['hasil', 'Hasil lomba', 'Hasil setiap nomor lomba', site_url('hasil'), 'trophy']];

if ($data['ada_terbit']) {
    $tautan[] = ['hasil-lengkap', 'Hasil Lengkap', 'Semua nomor dalam satu halaman, juga PDF', site_url('hasil/lengkap'), 'book-open'];
}

$tautan[] = ['klasemen', 'Klasemen sekolah', 'Perolehan medali setiap sekolah', site_url('hasil/klasemen'), 'award'];

if ($galeri) {
    $tautan[] = ['galeri', 'Galeri', 'Foto-foto selama lomba', site_url('galeri'), 'images'];
}
?>
<?= $this->extend('tata_letak/publik_tw') ?>

<?= $this->section('judul') ?>Ringkasan – <?= esc($namaAcara) ?><?= $this->endSection() ?>

<?= $this->section('keterangan') ?>Ringkasan <?= esc($namaAcara) ?>: jumlah atlet, sekolah, nomor lomba, dan juara umum.<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<?= view('tata_letak/_judul_halaman_tw', [
    'inggris' => 'Event Summary',
    'judul'   => 'Ringkasan lomba',
    'id'      => 'judul-ringkasan',
    'ikon'    => 'chart-pie',
    'gambar'  => 'judul/klasemen.webp',
    'teks'    => 'Angka utama ' . $namaAcara . '. Hasil dan juara umum dihitung dari nomor yang hasilnya sudah diterbitkan panitia.',
    'jejak'   => [['Beranda', site_url('/')], ['Ringkasan']],
], ['saveData' => false]) ?>

<div class="mx-auto max-w-screen-xl space-y-10 px-4 py-10">
    <section aria-labelledby="judul-angka-ringkasan">
        <h2 class="sr-only" id="judul-angka-ringkasan">Angka utama</h2>
        <ul class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4" id="angka-ringkasan">
            <?php foreach ($kartu as [$kunci, $ikon, $label, $nilai, $ket]) : ?>
                <li class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" data-angka="<?= $kunci ?>">
                    <p class="flex items-center gap-2 text-sm font-semibold text-gray-600"><?= ikon($ikon, 'size-5 text-primary-700') ?><?= esc($label) ?></p>
                    <p class="mt-1 text-3xl font-extrabold tabular-nums text-primary-900 sm:text-4xl"><?= $nilai ?></p>
                    <p class="mt-1 text-sm text-gray-600"><?= esc($ket) ?></p>
                </li>
            <?php endforeach ?>
        </ul>
    </section>

    <section aria-labelledby="judul-juara-umum-ringkasan" id="juara-umum-ringkasan">
        <h2 class="text-2xl font-extrabold text-primary-900" id="judul-juara-umum-ringkasan"><?= esc(Istilah::web('juara_umum')) ?></h2>
        <?php if ($data['juara_umum'] === []) : ?>
            <div class="mt-4">
                <?= komponen('kosong', [
                    'gambar' => 'gambar/keadaan/kosong-hasil.webp',
                    'ikon'   => 'hourglass',
                    'judul'  => 'Juara umum belum ada',
                    'teks'   => 'Juara umum ditetapkan setelah semua nomor selesai dan hasilnya diterbitkan. Sementara itu, lihat klasemen sementara di halaman Klasemen.',
                ]) ?>
            </div>
        <?php else : ?>
            <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                <?php foreach ($data['juara_umum'] as $k) : ?>
                    <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" data-klasemen-ringkasan>
                        <h3 class="text-lg font-bold text-gray-900"><?= esc(Istilah::kelompokUmur($k['label'])) ?></h3>
                        <ol class="mt-3 space-y-3">
                            <?php foreach ($k['juara'] as $j) : ?>
                                <li class="flex items-start gap-3" data-juara-umum="<?= $j['juara_umum'] ?>">
                                    <?= komponen('lencana', ['label' => $romawi[$j['juara_umum']] ?? (string) $j['juara_umum'], 'warna' => Klasemen::NAMA_MEDALI[$j['juara_umum']] ?? 'kuning']) ?>
                                    <span class="min-w-0">
                                        <span class="block font-semibold break-words text-gray-900"><?= esc($j['sekolah']) ?></span>
                                        <span class="block text-sm text-gray-600"><?= $j['emas'] ?> emas, <?= $j['perak'] ?> perak, <?= $j['perunggu'] ?> perunggu</span>
                                    </span>
                                </li>
                            <?php endforeach ?>
                        </ol>
                    </section>
                <?php endforeach ?>
            </div>
        <?php endif ?>
    </section>

    <section aria-labelledby="judul-tautan-ringkasan">
        <h2 class="text-2xl font-extrabold text-primary-900" id="judul-tautan-ringkasan">Lihat selengkapnya</h2>
        <ul class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4" id="tautan-ringkasan">
            <?php foreach ($tautan as [$kunci, $label, $ket, $alamat, $ikon]) : ?>
                <li>
                    <a href="<?= esc($alamat, 'attr') ?>" class="flex min-h-11 items-start gap-3 rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut hover:border-primary-300 hover:bg-primary-50 focus:outline-none focus-visible:ring-4 focus-visible:ring-primary-300" data-tautan="<?= $kunci ?>">
                        <?= ikon($ikon, 'mt-0.5 size-6 shrink-0 text-primary-700') ?>
                        <span class="min-w-0 flex-1">
                            <span class="block font-bold text-gray-900"><?= esc($label) ?></span>
                            <span class="block text-sm text-gray-600"><?= esc($ket) ?></span>
                        </span>
                        <?= ikon('arrow-right', 'mt-1 size-5 shrink-0 text-primary-700') ?>
                    </a>
                </li>
            <?php endforeach ?>
        </ul>
    </section>
</div>
<?= $this->endSection() ?>
