<?php
/**
 * Daftar seri dan lintasan satu babak untuk umum (`/jadwal/<id babak>`,
 * F9-08), tata letak Tailwind `publik_tw`: kartu per seri berisi lintasan
 * (atau urutan tampil), nama, nomor atlet, dan sekolah; di bawahnya bagan
 * alur babak nomor itu. Data dari `SeriController::babak()`. Pita judul
 * bersama dengan jejak Beranda › Jadwal › Daftar heat (F14-10, K247).
 *
 * Cara start (F15-11, K272): Heat dan lintasan seperti biasa; Start bersama
 * satu daftar urutan start (atau per kelompok) tanpa lintasan; Lapangan satu
 * daftar urutan tampil. Final beberapa heat diberi catatan peringkat gabungan.
 *
 * Istilah (F15-13): BIB, Heat, Lintasan, Urutan tampil, nama nomor (Putra,
 * Putri, Mix), kelompok umur (KU), nama babak, dan tanda Q memakai label web
 * Pengaturan > Istilah. Penanda `data-*` dan alamat tetap.
 *
 * Ringkas (F15-33, K303 butir 5, 6, 9): kotak Cari atlet (`seri/_cari_atlet`,
 * `aset/js/cari-atlet.js`) di atas daftar; tautan lompat antar-heat
 * (`#seri-<n>`, `data-lompat-seri`) bila lebih dari 2 heat atau kelompok;
 * Alur babak publik tanpa daftar nama (lihat `seri/_bagan`). Target jangkar
 * memakai `scroll-margin-top` (`.target-jangkar`) supaya tidak tertutup kepala
 * lengket. Penjelasan (cara start, peringkat gabungan, arti Q) terlipat di
 * `seri/_keterangan` (K313).
 *
 * @var CodeIgniter\View\View                  $this
 * @var string                                 $namaAcara
 * @var array<string, mixed>                   $babak       `SeriLintasan::babak()`
 * @var array<int, list<array<string, mixed>>> $perSeri     seri => peserta
 * @var array<string, string>                  $tanda       kunci => Q (lolos pilihan panitia, hanya bila hasil terbit)
 * @var string|null                            $ke          nama babak tujuan yang lolos
 * @var list<array<string, mixed>>             $bagan       `SeriLintasan::bagan()` publik
 * @var bool                                   $terbit      hasil nomor sudah terbit
 * @var bool                                   $tampilJadwal halaman Jadwal terbuka
 */

use App\Libraries\Hasil\CaraStart;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\SeriLintasan;
use App\Libraries\Hasil\UnduhanSeri;
use App\Libraries\Istilah;

$nomor     = Istilah::nomor($babak['nomor']);
$cara      = $babak['aturan']['cara_start'];
$kolom     = $babak['kolom'];
$lintasan  = $kolom['seri'] === 'Heat';
$heat      = mb_strtolower(Istilah::web('heat'));
$sebutan   = $lintasan ? 'Daftar ' . $heat : 'Daftar start';
$namaBabak = Istilah::babak($babak['nama']);
$sebutSeri = $kolom['seri'] === null ? '' : mb_strtolower(CaraStart::label($kolom['seri']));
$sebutTempat = mb_strtolower(CaraStart::label($kolom['tempat']));
$beregu    = $nomor['jenis'] === 'beregu';
$jadwal    = UnduhanSeri::jadwal($babak);
$teksLolos = SeriLintasan::teksLolos($tanda, $ke);
$kodeQ     = Istilah::kode('Q');
?>
<?= $this->extend('tata_letak/publik_tw') ?>

<?= $this->section('judul') ?><?= esc($sebutan) ?> <?= esc($nomor['nama'] . ' ' . $nomor['kelompok_umur'] . ' ' . $namaBabak) ?> – <?= esc($namaAcara) ?><?= $this->endSection() ?>

<?= $this->section('isi') ?>
<?php
// Pita judul bersama (K247 butir 3, F14-10): tanpa alis oranye di atas judul (K164);
// kode acara, nomor, dan kelompok umur pindah ke judul dan keterangan, jejak menggantikan tautan kembali.
$teksJudul = ltrim(JadwalPertandingan::awalanAcara($babak['nomor_acara']) . ($jadwal === '' ? 'Jadwal menyusul.' : $jadwal . '.')
    . ($teksLolos === '' ? '' : ' ' . ucfirst($teksLolos) . '.'));
echo view('tata_letak/_judul_halaman_tw', [
    'inggris' => 'Start List',
    'judul'   => trim($nomor['nama'] . ' ' . $nomor['kelompok_umur']) . ' · ' . $namaBabak,
    'ikon'    => 'list-ordered',
    'id'      => 'judul-daftar-seri',
    'gambar'  => 'judul/seri.webp',
    'teks'    => $teksJudul,
    'jejak'   => [
        ['Beranda', site_url('/')],
        ['Jadwal', $tampilJadwal ? site_url('jadwal' . ($babak['tanggal'] === null ? '' : '/' . JadwalPertandingan::penggalHari($babak['tanggal']))) : null],
        [$sebutan],
    ],
], ['saveData' => false]);
?>

<div class="mx-auto max-w-screen-xl px-4 py-6 sm:py-8">
    <h2 class="text-xl font-bold text-primary-900 sm:text-2xl" data-judul-cara-start="<?= esc($cara ?? '', 'attr') ?>"><?= $kolom['seri'] === null ? ($cara === CaraStart::LAPANGAN ? esc(Istilah::web('urutan_tampil')) : 'Start bersama') : esc(CaraStart::label($kolom['seri']) . ' dan ' . $sebutTempat) ?></h2>
    <?php
    // Penjelasan cara start dan peringkat gabungan terlipat (K313).
    $penjelasan = match ($cara) {
        CaraStart::BERSAMA  => '<p>Semua atlet start bersama tanpa lintasan. Urutan mengikuti ' . esc(Istilah::web('bib')) . '.</p>',
        CaraStart::LAPANGAN => '<p>Atlet tampil sesuai urutan ini.</p>',
        default             => '',
    };

    if ($babak['peringkat_gabungan']) {
        $penjelasan .= '<p class="font-semibold text-oranye-800" data-peringkat-gabungan>Babak ini dibagi ' . (int) $babak['jumlah_seri'] . ' ' . esc($sebutSeri) . '. Peringkatnya digabung dari semua ' . esc($sebutSeri) . ' menurut waktu.</p>';
    }
    ?>
    <?php if ($penjelasan !== '') : ?>
        <?= view('seri/_keterangan', ['isi' => $penjelasan, 'kelas' => 'mt-1'], ['saveData' => false]) ?>
    <?php endif ?>
    <?php if (count($perSeri) > 2) : ?>
        <nav class="mt-4" aria-label="Lompat ke <?= esc($sebutSeri, 'attr') ?>" data-lompat-seri>
            <ul class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1 sm:flex-wrap sm:overflow-visible">
                <?php foreach (array_keys($perSeri) as $seri) : ?>
                    <li class="shrink-0"><a href="#seri-<?= $seri ?>" class="chip-ku"><?= esc(CaraStart::judulSeri($cara, $kolom, $seri)) ?></a></li>
                <?php endforeach ?>
            </ul>
        </nav>
    <?php endif ?>
    <?php // Kotak cari lengket hanya selama daftar heat terlihat: pembungkus membatasi `sticky`. ?>
    <div>
    <?php if ($perSeri !== []) : ?>
        <?= view('seri/_cari_atlet', ['wadah' => '[data-daftar-seri]', 'baris' => '[data-peserta]', 'kelas' => 'mt-4'], ['saveData' => false]) ?>
    <?php endif ?>
    <div class="mt-4 grid gap-4 <?= $kolom['seri'] === null ? 'md:grid-cols-2' : 'md:grid-cols-2 xl:grid-cols-3' ?>" data-daftar-seri>
        <?php foreach ($perSeri as $seri => $peserta) : ?>
            <section id="seri-<?= $seri ?>" class="target-jangkar rounded-2xl border border-gray-200 bg-white shadow-lembut" aria-labelledby="judul-seri-<?= $seri ?>" data-seri="<?= $seri ?>">
                <h3 id="judul-seri-<?= $seri ?>" class="rounded-t-2xl bg-linear-to-r from-oranye-600 to-magenta-600 px-4 py-2.5 text-base font-bold text-white"><?= esc(CaraStart::judulSeri($cara, $kolom, $seri)) ?> <span class="font-semibold">(<?= count($peserta) ?>)</span></h3>
                <ol class="divide-y divide-gray-100">
                    <?php foreach ($peserta as $p) : ?>
                        <?php $t = $tanda[$p['kunci']] ?? null; ?>
                        <?php $cari = implode(' ', array_filter([$p['nama'], $beregu ? '' : (string) ($p['nomor_dada'] ?? ''), $p['sekolah'], HasilLomba::teksAnggota($p)])); ?>
                        <li class="flex items-center gap-3 px-4 py-2.5" data-peserta="<?= esc($p['kunci'], 'attr') ?>" data-cari="<?= esc($cari, 'attr') ?>">
                            <span class="flex w-10 shrink-0 flex-col items-center justify-center text-primary-900">
                                <span class="font-tampilan text-3xl leading-none font-extrabold"><?= $p['lintasan'] ?? '–' ?></span>
                                <span class="sr-only"><?= esc($sebutTempat) ?></span>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block font-bold break-words text-gray-900"><?= esc($p['nama']) ?></span>
                                <span class="block text-sm break-words text-gray-600"><?= $beregu ? '' : (($p['nomor_dada'] ?? '') === '' ? '' : esc(Istilah::web('bib')) . ' ' . esc($p['nomor_dada']) . ' · ') ?><?= esc($p['sekolah']) ?></span>
                                <?php $anggota = HasilLomba::teksAnggota($p); ?>
                                <?php if ($anggota !== '') : ?><span class="block text-sm break-words text-gray-500" data-anggota-regu><?= esc($anggota) ?></span><?php endif ?>
                            </span>
                            <?php if ($terbit && $p['prestasi_teks'] !== '') : ?><span class="shrink-0 text-sm font-semibold text-gray-800"><?= esc($p['prestasi_teks']) ?></span><?php endif ?>
                            <?php if ($t !== null) : ?><span class="shrink-0 rounded-md bg-green-700 px-2 py-0.5 text-xs font-bold text-white" title="Lolos ke babak berikutnya" data-tanda-lolos="<?= $t ?>"><?= esc(Istilah::kode($t)) ?></span><?php endif ?>
                        </li>
                    <?php endforeach ?>
                </ol>
            </section>
        <?php endforeach ?>
    </div>
    </div>

    <h2 id="alur-babak" class="target-jangkar mt-10 text-xl font-bold text-primary-900 sm:text-2xl">Alur babak</h2>
    <?php if ($lintasan) : ?>
        <?= view('seri/_keterangan', ['isi' => '<p>' . esc($kodeQ) . ' berarti lolos ke babak berikutnya. Yang lolos ditentukan panitia dari hasil lapangan. Tanda lolos tampil setelah hasil diumumkan.</p>', 'kelas' => 'mt-1'], ['saveData' => false]) ?>
    <?php endif ?>
    <div class="mt-4">
        <?= view('seri/_bagan', ['bagan' => $bagan, 'jenisHasil' => (string) $nomor['jenis_hasil'], 'publik' => true, 'aktif' => $babak['id'], 'beregu' => $beregu], ['saveData' => false]) ?>
    </div>

    <?php if ($terbit) : ?>
        <p class="mt-6"><?= komponen('tombol', ['label' => 'Lihat hasil ' . $nomor['nama'], 'href' => site_url('hasil/' . $nomor['id']), 'varian' => 'kedua', 'ikon' => 'trophy']) ?></p>
    <?php endif ?>

    <p class="mt-8 text-sm text-gray-600">
        Ada pertanyaan tentang <?= $lintasan ? esc($heat . ' dan ' . $sebutTempat) : 'daftar start' ?>? Lihat halaman <a href="<?= site_url('bantuan') ?>" class="inline-flex min-h-11 items-center font-semibold text-primary-700 underline">Bantuan</a>.
    </p>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<?php if ($perSeri !== []) : ?>
    <script src="<?= aset('js/cari-atlet.js') ?>"></script>
<?php endif ?>
<?= $this->endSection() ?>
