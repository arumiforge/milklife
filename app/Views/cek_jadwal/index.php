<?php
/**
 * Halaman publik Cek Jadwal (`/cek-jadwal`, F16-03, K319 butir 1), tata
 * letak Tailwind `publik_tw`.
 *
 * - Pita judul bersama `tata_letak/_judul_halaman_tw` dengan kotak cari di
 *   bawah keterangan (formulir GET `?cari=`, tanpa JavaScript).
 * - Hasil per atlet di `cek_jadwal/_atlet` (kartu; acara sebagai baris ringkas
 *   di ponsel dan tabel `.tabel-publik` di layar lebar).
 * - Keadaan kosong `komponen('kosong')` dengan saran memeriksa ejaan.
 * - Tanpa NISN, tanggal lahir, dan kata "Lunas" (K225).
 *
 * @var CodeIgniter\View\View $this
 * @var string                $namaAcara
 * @var string                $cari   teks cari yang sudah rapi ('' = belum mencari)
 * @var string|null           $galat  pesan teks cari terlalu pendek atau batas permintaan
 * @var array{atlet: list<array<string, mixed>>, lebih: bool}|null $hasil `CariJadwalAtlet::cari()`
 */

use App\Libraries\Hasil\CariJadwalAtlet;
use App\Libraries\Istilah;

$bib = Istilah::web('bib');

ob_start();
?>
    <form action="<?= site_url('cek-jadwal') ?>" method="get" role="search" data-cari-jadwal>
        <label for="cari-jadwal" class="mb-2 block font-semibold text-gray-900">Nama atlet, <?= esc($bib) ?>, atau sekolah</label>
        <div class="flex flex-col gap-2 sm:flex-row">
            <div class="relative min-w-0 flex-1">
                <span class="pointer-events-none absolute inset-y-0 start-0 flex items-center ps-4 text-gray-500"><?= ikon('search', 'size-5') ?></span>
                <input type="search" id="cari-jadwal" name="cari" value="<?= esc($cari, 'attr') ?>" maxlength="<?= CariJadwalAtlet::PANJANG_CARI ?>" class="block min-h-12 w-full rounded-xl border border-gray-300 bg-white ps-12 pe-4 text-base text-gray-900 shadow-lembut focus:border-primary-600 focus:ring-4 focus:ring-primary-100" placeholder="Contoh: Budi Santoso, 1023, atau SD Negeri 1" autocomplete="off" enterkeyhint="search" aria-describedby="petunjuk-cari-jadwal">
            </div>
            <?= komponen('tombol', ['label' => 'Cari', 'tipe' => 'submit', 'varian' => 'oranye', 'ikon' => 'search', 'kelas' => 'min-h-12 sm:px-6']) ?>
        </div>
        <p id="petunjuk-cari-jadwal" class="mt-2 text-sm text-gray-600">Nama atau sekolah paling sedikit <?= CariJadwalAtlet::MINIMAL_HURUF ?> huruf. <?= esc($bib) ?> cukup angkanya.</p>
    </form>
<?php $formulir = (string) ob_get_clean(); ?>
<?= $this->extend('tata_letak/publik_tw') ?>

<?= $this->section('judul') ?><?= $cari === '' ? '' : esc($cari) . ' – ' ?>Cek Jadwal – <?= esc($namaAcara) ?><?= $this->endSection() ?>

<?= $this->section('keterangan') ?>Cari nama atlet, <?= esc($bib) ?>, atau sekolah untuk melihat hari, jam, dan heat lombanya.<?= $this->endSection() ?>

<?= $this->section('kepala') ?>
    <meta name="robots" content="noindex">
<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<?= view('tata_letak/_judul_halaman_tw', [
    'inggris' => 'Find Your Race',
    'judul'   => 'Cek Jadwal',
    'ikon'    => 'calendar-search',
    'id'      => 'judul-cek-jadwal',
    'gambar'  => 'judul/jadwal.webp',
    'teks'    => 'Lihat kapan dan di mana atlet bertanding.',
    'jejak'   => [['Beranda', site_url('/')], ['Jadwal', site_url('jadwal')], ['Cek Jadwal']],
    'isi'     => $formulir,
], ['saveData' => false]) ?>

<div class="mx-auto max-w-screen-xl px-4 py-6 sm:py-8" data-hasil-cek-jadwal>
    <?php if ($galat !== null) : ?>
        <?= komponen('peringatan', ['jenis' => 'peringatan', 'isi' => esc($galat), 'atribut' => ['role' => 'alert', 'data-galat-cari' => '']]) ?>
    <?php elseif ($hasil === null) : ?>
        <p class="text-gray-700">Ketik nama atlet, nomor <?= esc($bib) ?>, atau nama sekolah, lalu pilih <strong>Cari</strong>. Jadwal semua acara ada di halaman <a href="<?= site_url('jadwal') ?>" class="inline-flex min-h-11 items-center font-semibold text-primary-700 underline">Jadwal</a>.</p>
    <?php elseif ($hasil['atlet'] === []) : ?>
        <?= komponen('kosong', [
            'gambar' => 'gambar/keadaan/tidak-ketemu.webp',
            'ikon'   => 'search-x',
            'judul'  => 'Atlet tidak ditemukan',
            'teks'   => 'Periksa ejaan nama atau coba nama sekolah. Yang tampil hanya atlet dari pendaftaran yang sudah terverifikasi.',
            'aksi'   => komponen('tombol', ['label' => 'Lihat jadwal lengkap', 'href' => site_url('jadwal'), 'varian' => 'kedua', 'ikon' => 'calendar-clock']),
            'atribut' => ['data-cari-kosong' => ''],
        ]) ?>
    <?php else : ?>
        <p class="font-semibold text-gray-800" role="status" data-jumlah-atlet><?= count($hasil['atlet']) ?> atlet cocok dengan “<?= esc($cari) ?>”.</p>
        <?php if ($hasil['lebih']) : ?>
            <?= komponen('peringatan', ['jenis' => 'info', 'isi' => esc('Lebih dari ' . CariJadwalAtlet::BATAS_ATLET . ' atlet cocok, jadi hanya ' . CariJadwalAtlet::BATAS_ATLET . ' yang tampil. Tulis nama lebih lengkap atau tambahkan nama sekolah.'), 'kelas' => 'mt-3', 'atribut' => ['data-cari-lebih' => '']]) ?>
        <?php endif ?>
        <div class="mt-4 grid gap-5">
            <?php foreach ($hasil['atlet'] as $atlet) : ?>
                <?= view('cek_jadwal/_atlet', ['atlet' => $atlet], ['saveData' => false]) ?>
            <?php endforeach ?>
        </div>
        <?= view('seri/_keterangan', ['isi' => '<p>Jam bisa bergeser mengikuti jalannya lomba.</p>'
            . '<p>' . esc(Istilah::web('heat')) . ' dan ' . esc(mb_strtolower(Istilah::atau('lintasan', 'Lintasan'))) . ' tampil setelah panitia mengunci pembagian ' . esc(mb_strtolower(Istilah::web('heat'))) . '. Sebelum itu tertulis ' . esc(Istilah::web('heat')) . ' belum dibagi.</p>'
            . '<p>Babak berikutnya, misalnya Final, tampil setelah atlet lolos ke babak itu.</p>', 'kelas' => 'mt-6'], ['saveData' => false]) ?>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
