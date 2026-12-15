<?php
/**
 * Seri dan lintasan satu babak di panel admin (F9-08), tata letak Tailwind
 * `admin_tw`: kotak langkah berikutnya (F13-07: bagi, kunci, lalu cetak
 * lembar juri, foto lembar juri, isian wasit, hasil, dan Susun babak berikut
 * setelah seri dibagi dan hasil ada, bukan dari Final), bagi otomatis
 * (babak pertama acak penuh dengan paling banyak 3 atlet satu sekolah per
 * seri, K196; terlipat bila tidak bisa dipakai), geser peserta antarseri
 * dan lintasan (satu formulir untuk semua), tambah satu peserta ke heat
 * yang sudah dibagi (F17-02, K331), kotak kuning atlet Lunas yang belum
 * masuk babak pertama dengan tombol tambah cepat dan kode acak berpola
 * (F17-03, K332), dan kunci daftar seri. Peserta
 * tiap heat berupa daftar bernomor urut otomatis, 3 kolom di desktop, 2 di
 * tablet, 1 di ponsel (F13-12, K232). Data dari `Admin\SeriController::babak()`.
 *
 * Cara start (F15-09, K272): kolom dan sebutan mengikuti `babak['kolom']`
 * (Heat dan Lintasan, Kelompok dan Urutan, atau Urutan saja). Nomor tanpa
 * cara start tidak bisa dibagi dan diberi tautan ke Pengaturan > Nomor
 * lomba. Start bersama memilih banyak kelompok (bawaan 1) tanpa kode acak;
 * Lapangan satu daftar tanpa kelompok. Babak berperingkat gabungan diberi
 * catatan, dan nomor Trilomba menulis urutan komponen lapangannya.
 *
 * Istilah (F15-22, K273): nama nomor, KU, babak, sebutan heat, kelompok,
 * lintasan, dan urutan, kotak Heat/Lint., kode, serta tanda Q memakai label
 * web Pengaturan > Istilah.
 *
 * @var CodeIgniter\View\View                  $this
 * @var array<string, mixed>                   $babak       `SeriLintasan::babak()`
 * @var list<array<string, mixed>>             $peserta     `SeriLintasan::peserta()`
 * @var array<int, list<array<string, mixed>>> $perSeri     seri => peserta; 0 = belum dibagi
 * @var array<string, string>                  $tanda       kunci => Q (sudah masuk babak sesudahnya, pilihan panitia)
 * @var array<string, array{peringkat: int|null, prestasi: string, keterangan: string|null, seri: int|null}> $asal hasil babak sebelumnya per kunci (F17-26, K352; hanya web)
 * @var array{id: int, nama: string}|null      $ke          babak sesudahnya yang sudah berpeserta
 * @var list<array{sekolah: string, seri: int, jumlah: int}> $pelanggaran seri dengan lebih dari 3 atlet satu sekolah (K196)
 * @var bool                                   $daftarUlang sudah ada atlet yang ditandai hadir
 * @var string|null                            $peringatan  batas peserta (F11-03)
 * @var array<int|string, string>              $galat       id hasil => pesan geser
 * @var array<int|string, mixed>               $isian       isian geser yang dikembalikan saat ada galat
 * @var array{calon: list<array{kunci: string, nama: string, sekolah: string, nomor_dada: string|null}>, tidak_ikut: int} $tambah `SeriLintasan::calonTambah()` (F17-02, K331)
 * @var array{seri: int, lintasan: int}        $saran       `SeriLintasan::tempatKosong()`
 * @var array<string, string>                  $galatTambah galat Tambah peserta: `kunci`, `tempat`
 * @var array<string, mixed>                   $isianTambah isian Tambah peserta yang dikembalikan saat ada galat
 * @var list<array{kunci: string, nama: string, sekolah: string, nomor_dada: string|null, hadir: bool}> $tertinggal `SeriLintasan::tertinggal()` (F17-03, K332)
 * @var string                                 $kodeBerikut kode acak berikutnya, misalnya 112-3 (F17-03, K332)
 */

use App\Libraries\Hasil\CaraStart;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\PembagiSeri;
use App\Libraries\Hasil\SeriLintasan;
use App\Libraries\Hasil\UnduhanSeri;
use App\Libraries\Istilah;

$nomor     = $babak['nomor'];
$aturan    = $babak['aturan'];
$lintasan  = $aturan['lintasan'];
$cara      = $aturan['cara_start'];
$kolom     = $babak['kolom'];
// Label web Pengaturan > Istilah (F15-22): sebutan heat, kelompok, lintasan, dan urutan.
$sebutan   = CaraStart::label($kolom['tempat']);
$namaSeri  = $kolom['seri'] === null ? null : CaraStart::label($kolom['seri']);
$label     = Istilah::nomor($nomor);
$namaBabak = Istilah::babak($babak['nama']);
// Judul pembungkus peserta: "Heat 2", "Kelompok 1", atau satu daftar tanpa nomor (F15-09).
$judulSeri = static fn (int $seri): string => CaraStart::judulSeri($cara, $kolom, $seri);
// Urutan komponen lapangan Trilomba (Lompat Jauh, Tolak Peluru) dari urutan 60 m.
$komponenLapangan = SeriLintasan::komponenLapangan($babak);
$urutLapangan     = $komponenLapangan === [] ? [] : SeriLintasan::urutanKomponenLapangan($peserta);
$beregu    = $nomor['jenis'] === 'beregu';
$jadwal    = UnduhanSeri::jadwal($babak);
$bisaBagi  = ! $babak['dikunci'] && ! $babak['ada_hasil'] && $cara !== null;
$pertama   = $babak['sebelum'] === null;
$teksLolos = SeriLintasan::teksLolos($tanda, $ke['nama'] ?? null);
// Susun babak berikut: hanya setelah seri dibagi dan hasil ada, bukan dari Final.
$bisaSusun = ! $babak['final'] && $babak['dibagi'] > 0 && $babak['ada_hasil'];

if ($cara === null && ! $babak['dikunci'] && $babak['dibagi'] === 0) {
    $langkah = 'Langkah berikutnya: atur cara start nomor ini di Pengaturan > Nomor lomba, lalu bagi pesertanya.';
} elseif ($babak['peserta'] === 0 && ! $pertama) {
    $langkah = 'Peserta babak ini diisi dari ' . $babak['sebelum']['nama'] . ': buka heat ' . $babak['sebelum']['nama'] . ', lalu pilih Susun babak berikut.';
} elseif (! $babak['dikunci'] && $babak['dibagi'] === 0) {
    $langkah = $bisaBagi ? 'Langkah berikutnya: bagi peserta ke heat dengan Bagi otomatis.' : 'Langkah berikutnya: geser peserta ke heat di bawah, lalu kunci.';
} elseif (! $babak['dikunci']) {
    $langkah = 'Langkah berikutnya: periksa heat dan lintasan di bawah, lalu kunci daftarnya.';
} elseif (! $babak['ada_hasil']) {
    $langkah = 'Daftar heat dikunci. Langkah berikutnya: cetak lembar juri, foto lembar yang sudah diisi, lalu isi hasil di Isian wasit.';
} elseif ($bisaSusun) {
    $langkah = 'Hasil sudah diisi. Periksa dan terbitkan hasilnya, lalu susun babak berikut.';
} else {
    $langkah = 'Hasil sudah diisi. Periksa hasilnya, lalu terbitkan di halaman nomor di Hasil lomba.';
}
$nilai     = static fn (array $p, string $kotak): string => is_string($isian[$p['id']][$kotak] ?? null) ? $isian[$p['id']][$kotak] : (string) ($p[$kotak] ?? '');
$kelasKotak = static fn (bool $salah): string => 'block min-h-11 w-14 rounded-lg border p-2 text-center text-base sm:text-sm focus:ring-4 '
    . ($salah ? 'border-red-500 bg-red-50 text-red-900 focus:border-red-500 focus:ring-red-100' : 'border-gray-300 bg-white text-gray-900 focus:border-primary-600 focus:ring-primary-100')
    . ' disabled:bg-gray-100 disabled:text-gray-500';
// Ikon tombol dari `komponen('tombol')`; tulis juga di sini supaya masuk sprite (berkas ini tanpa `ikon()`).
// ikon-sprite: download list-ordered list-checks lock lock-open save shuffle trophy printer camera clipboard-pen chevron-down image-down settings user-plus
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Heat <?= esc($namaBabak) ?> <?= esc($label['nama']) ?> <?= esc($label['kelompok_umur']) ?><?= $this->endSection() ?>

<?= $this->section('jejak') ?><?= view('admin/_jejak_tw', ['jejak' => [['label' => 'Heat dan lintasan', 'alamat' => 'admin/seri'], ['label' => $label['nama'] . ' ' . $label['kelompok_umur'], 'alamat' => 'admin/seri/nomor/' . $nomor['id']], ['label' => $namaBabak]]], ['saveData' => false]) ?><?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <?= view('admin/hasil/_status_nomor', ['nomor' => $babak['nomor'], 'peringatan' => $peringatan], ['saveData' => false]) ?>

    <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-ringkas-babak">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <h2 id="judul-ringkas-babak" class="text-lg font-bold break-words text-gray-900"><?= esc(JadwalPertandingan::awalanAcara($babak['nomor_acara'])) ?><?= esc($namaBabak) ?></h2>
                <p class="text-sm text-gray-600"><?= $jadwal === '' ? 'Jadwal menyusul' : esc($jadwal) ?> · <?= $babak['peserta'] ?> <?= $beregu ? 'regu' : 'peserta' ?><?= $babak['jumlah_seri'] === null ? '' : ' · ' . ($namaSeri === null ? 'satu daftar' : $babak['jumlah_seri'] . ' ' . mb_strtolower($namaSeri)) ?></p>
                <p class="text-sm text-gray-600">Cara start: <strong data-cara-start="<?= esc($cara ?? '', 'attr') ?>"><?= $cara === null ? 'belum diatur' : esc(CaraStart::LABEL[$cara]) ?></strong><?php if ($babak['dibagi'] > 0 && $babak['kode_acak'] !== null) : ?> · Kode acak: <strong data-kode-acak><?= esc($babak['kode_acak']) ?></strong><?php endif ?></p>
            </div>
            <?= $babak['dikunci']
                ? komponen('lencana', ['label' => 'Dikunci', 'warna' => 'hijau', 'ikon' => 'lock'])
                : komponen('lencana', ['label' => 'Belum dikunci', 'warna' => 'kuning', 'ikon' => 'lock-open']) ?>
        </div>
        <?php if ($babak['peringkat_gabungan']) : ?>
            <p class="mt-3 flex items-start gap-1.5 rounded-xl border border-gray-200 bg-gray-50 p-3 text-sm text-gray-800" data-peringkat-gabungan>
                <?= ikon('list-ordered', 'mt-0.5 size-4 shrink-0') ?>
                <span>Peringkat gabungan semua <?= esc(mb_strtolower((string) $namaSeri)) ?>: juri mengisi satu peringkat untuk semua <?= esc(mb_strtolower((string) $namaSeri)) ?> babak ini menurut waktu.</span>
            </p>
        <?php endif ?>
        <?php // Langkah berikutnya (F13-07, temuan alur F13-05). ?>
        <div class="mt-3 rounded-xl border border-gray-200 bg-gray-50 p-3" data-langkah-babak>
            <p class="text-sm font-semibold text-gray-900"><?= esc($langkah) ?></p>
            <?php if ($bisaSusun && $teksLolos !== '') : ?>
                <p class="mt-1 text-sm text-gray-700">Babak berikut sekarang: <strong data-lolos-berlaku><?= esc(ucfirst($teksLolos)) ?></strong>.</p>
            <?php endif ?>
            <div class="mt-2 flex flex-wrap gap-2">
                <?php if ($cara === null) : ?>
                    <?= komponen('tombol', ['label' => 'Atur cara start', 'href' => site_url('admin/pengaturan/nomor-lomba/' . $nomor['id'] . '/ubah') . '#bagian-cara-start', 'ikon' => 'settings', 'ukuran' => 'kecil', 'atribut' => ['data-tautan-langkah' => 'cara-start']]) ?>
                <?php endif ?>
                <?php if (! $babak['dikunci'] && $babak['dibagi'] === 0 && $bisaBagi) : ?>
                    <?= komponen('tombol', ['label' => 'Ke Bagi otomatis', 'href' => '#bagi-otomatis', 'ikon' => 'shuffle', 'ukuran' => 'kecil']) ?>
                <?php elseif (! $babak['dikunci'] && $babak['peserta'] > 0) : ?>
                    <?= komponen('tombol', ['label' => 'Ke Kunci daftar heat', 'href' => '#kunci-seri', 'ikon' => 'lock', 'ukuran' => 'kecil']) ?>
                <?php endif ?>
                <?php if ($babak['dikunci']) : ?>
                    <?= komponen('tombol_pdf', ['href' => site_url('admin/juri/babak/' . $babak['id'] . '/pdf'), 'tombol' => ['label' => 'Cetak lembar juri', 'varian' => $babak['ada_hasil'] ? 'kedua' : 'utama', 'ikon' => 'printer', 'ukuran' => 'kecil', 'atribut' => ['data-tautan-langkah' => 'lembar-juri']]]) ?>
                    <?= komponen('tombol', ['label' => 'Foto lembar juri', 'href' => site_url('admin/juri/babak/' . $babak['id']), 'varian' => 'kedua', 'ikon' => 'camera', 'ukuran' => 'kecil', 'atribut' => ['data-tautan-langkah' => 'foto-juri']]) ?>
                    <?= komponen('tombol', ['label' => 'Isian wasit', 'href' => site_url('admin/wasit/babak/' . $babak['id']), 'varian' => 'kedua', 'ikon' => 'clipboard-pen', 'ukuran' => 'kecil', 'atribut' => ['data-tautan-langkah' => 'isian-wasit']]) ?>
                <?php endif ?>
                <?= komponen('tombol', ['label' => 'Hasil babak ini', 'href' => site_url('admin/hasil/babak/' . $babak['id']), 'varian' => 'kedua', 'ikon' => 'trophy', 'ukuran' => 'kecil', 'atribut' => ['data-tautan-langkah' => 'hasil']]) ?>
                <?php if ($bisaSusun) : ?>
                    <?= komponen('tombol', ['label' => 'Susun babak berikut', 'href' => site_url('admin/seri/babak/' . $babak['id'] . '/susun'), 'varian' => 'kedua', 'ikon' => 'list-checks', 'ukuran' => 'kecil', 'atribut' => ['id' => 'tautan-susun-berikut', 'data-tautan-langkah' => 'susun']]) ?>
                <?php endif ?>
                <?php if ($babak['dibagi'] > 0) : ?>
                    <?php
                    // Lembar acara, PDF nomor, dan flyer JPG dalam satu menu Unduh (K305 butir 5).
                    $butirUnduh = [
                        ['jenis' => 'pdf', 'href' => site_url('admin/seri/babak/' . $babak['id'] . '/lembar-acara/pdf'), 'teks' => 'Cetak lembar acara', 'atribut' => ['data-tautan-langkah' => 'lembar-acara']],
                        ['jenis' => 'pdf', 'href' => site_url('admin/seri/nomor/' . $nomor['id'] . '/pdf'), 'teks' => 'Daftar heat nomor ini'],
                    ];

                    if ($babak['dikunci']) {
                        $butirUnduh[] = ['jenis' => 'jpg', 'href' => site_url('admin/seri/babak/' . $babak['id'] . '/jpg'), 'teks' => 'Flyer daftar start', 'atribut' => ['data-flyer-jpg' => 'heat']];
                    }
                    ?>
                    <?= komponen('menu_unduh', ['butir' => $butirUnduh, 'ukuran' => 'kecil', 'namaAksesibel' => 'Unduh lembar acara, daftar heat, atau flyer']) ?>
                <?php endif ?>
            </div>
        </div>
    </section>

    <?php if ($tertinggal !== []) : ?>
        <?php
        // Atlet Lunas yang belum masuk babak pertama (F17-03, K332), dengan tombol tambah cepat ke tempat kosong yang disarankan.
        $bisaTambah = ! $babak['dikunci'] && $cara !== null;
        ob_start();
        ?>
        <p><?= $bisaTambah ? 'Tekan Tambah untuk memasukkannya ke ' . esc(SeriLintasan::teksTempat($babak, $saran)) . ', tempat kosong yang disarankan, atau pilih tempat lain di Tambah peserta di bawah.' : ($babak['dikunci'] ? 'Daftar heat sudah dikunci. Buka kuncinya dulu di bawah, tambahkan atletnya, lalu kunci lagi.' : 'Atur cara start nomor ini dulu.') ?></p>
        <ul class="mt-2 max-h-80 space-y-1.5 overflow-y-auto" data-daftar-tertinggal>
            <?php foreach ($tertinggal as $t) : ?>
                <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-white/70 px-2.5 py-1.5" data-tertinggal="<?= esc($t['kunci'], 'attr') ?>">
                    <span class="min-w-0 break-words text-gray-900"><?php if (! $beregu && ($t['nomor_dada'] ?? '') !== '') : ?><span class="tabular-nums text-gray-600"><?= esc($t['nomor_dada']) ?></span> · <?php endif ?><strong class="font-semibold"><?= esc($t['nama']) ?></strong> – <?= esc($t['sekolah']) ?><?php if ($daftarUlang && ! $t['hadir']) : ?> <span class="text-yellow-800" data-belum-hadir>(belum ditandai hadir)</span><?php endif ?></span>
                    <?php if ($bisaTambah) : ?>
                        <form action="<?= site_url('admin/seri/babak/' . $babak['id'] . '/tambah') ?>" method="post" class="shrink-0">
                            <?= csrf_field() ?>
                            <input type="hidden" name="kunci" value="<?= esc($t['kunci'], 'attr') ?>">
                            <input type="hidden" name="seri" value="<?= $saran['seri'] ?>">
                            <input type="hidden" name="lintasan" value="<?= $saran['lintasan'] ?>">
                            <?= komponen('tombol', ['label' => 'Tambah', 'tipe' => 'submit', 'varian' => 'kedua', 'ukuran' => 'ringkas', 'ikon' => 'user-plus', 'atribut' => ['aria-label' => 'Tambah ' . $t['nama'] . ' ke ' . SeriLintasan::teksTempat($babak, $saran)]]) ?>
                        </form>
                    <?php endif ?>
                </li>
            <?php endforeach ?>
        </ul>
        <?php $isiTertinggal = (string) ob_get_clean(); ?>
        <div id="tertinggal" data-tertinggal-babak="<?= count($tertinggal) ?>">
            <?= komponen('peringatan', ['jenis' => 'peringatan', 'judul' => count($tertinggal) . ' ' . ($beregu ? 'regu' : 'atlet') . ' Lunas nomor ini belum masuk ' . mb_strtolower($namaSeri ?? 'daftar'), 'isi' => $isiTertinggal]) ?>
        </div>
    <?php endif ?>

    <?php if ($pelanggaran !== []) : ?>
        <div data-pelanggaran-sekolah>
            <?= komponen('peringatan', ['jenis' => 'peringatan', 'judul' => 'Lebih dari 3 atlet satu sekolah dalam satu heat', 'isi' => esc(SeriLintasan::teksPelanggaran($pelanggaran) . '. Batasnya paling banyak ' . PembagiSeri::BATAS_SEKOLAH . ' atlet satu sekolah per heat. Bila sekolah itu memang punya banyak atlet, tambah banyak heat lalu bagi ulang, atau geser atletnya. Bila tidak mungkin, biarkan: atletnya sudah dibagi serata mungkin.')]) ?>
        </div>
    <?php endif ?>

    <?php // Bagi otomatis terlipat bila tidak bisa dipakai (dikunci atau sudah berprestasi, F13-07). ?>
    <details id="bagi-otomatis" class="group rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5"<?= $bisaBagi ? ' open' : '' ?>>
        <summary class="lipat flex min-h-11 cursor-pointer list-none items-center justify-between gap-3">
            <h2 class="text-lg font-bold text-gray-900">Bagi otomatis</h2>
            <?= ikon('chevron-down', 'size-5 shrink-0 text-gray-600 transition-transform group-open:rotate-180') ?>
        </summary>
        <p class="mt-1 text-sm text-gray-600">
            <?php if ($cara === null) : ?>
                Cara start nomor ini belum diatur, jadi pesertanya belum bisa dibagi.
            <?php elseif ($cara === CaraStart::BERSAMA) : ?>
                <?= $pertama ? 'Peserta diambil dari pendaftaran Lunas nomor ini.' : 'Peserta babak ini dipilih panitia lewat Susun babak berikut di ' . esc($babak['sebelum']['nama']) . '.' ?>
                Semua start bersama tanpa lintasan, urut BIB. Bila perlu, bagi ke beberapa kelompok; peringkatnya tetap gabungan semua kelompok. Tanpa batas sekolah.
            <?php elseif ($cara === CaraStart::LAPANGAN) : ?>
                <?= $pertama ? 'Peserta diambil dari pendaftaran Lunas nomor ini' : 'Peserta babak ini dipilih panitia lewat Susun babak berikut di ' . esc($babak['sebelum']['nama']) ?>, lalu disusun menjadi satu daftar urutan tampil yang diacak, tanpa heat dan tanpa kelompok.
            <?php elseif ($pertama) : ?>
                Peserta diambil dari pendaftaran Lunas nomor ini, lalu diacak penuh ke heat yang sama rata. Satu sekolah paling banyak <?= PembagiSeri::BATAS_SEKOLAH ?> atlet dalam satu heat; bila tidak mungkin, atletnya dibagi serata mungkin dan Anda diberi peringatan. Lintasannya juga diacak.
            <?php else : ?>
                Peserta babak ini dipilih panitia lewat Susun babak berikut di <?= esc($babak['sebelum']['nama']) ?>. Bagi ulang memakai urutan peringkat <?= esc($babak['sebelum']['nama']) ?> dan urutan lintasan <?= esc($aturan['urutan']) ?>.
            <?php endif ?>
        </p>
        <?php if ($cara === null) : ?>
            <p class="mt-3 text-sm font-semibold text-gray-800" data-cara-start-belum>Atur cara start di <a class="text-primary-700 underline" href="<?= site_url('admin/pengaturan/nomor-lomba/' . $nomor['id'] . '/ubah') ?>#bagian-cara-start">Pengaturan &gt; Nomor lomba</a>, lalu kembali ke sini.</p>
        <?php elseif ($babak['dikunci']) : ?>
            <p class="mt-3 text-sm font-semibold text-gray-800">Daftar heat sudah dikunci. Buka kuncinya di bawah bila perlu dibagi ulang.</p>
        <?php elseif ($babak['ada_hasil']) : ?>
            <p class="mt-3 text-sm font-semibold text-gray-800">Babak ini sudah berisi prestasi. Pesertanya tidak bisa dibagi ulang. Geser peserta satu per satu bila perlu.</p>
        <?php else : ?>
            <form action="<?= site_url('admin/seri/babak/' . $babak['id'] . '/bagi') ?>" method="post" class="mt-4 space-y-4"<?= $babak['dibagi'] > 0 ? ' data-konfirmasi="' . esc('Pembagian heat ' . $babak['nama'] . ' sekarang akan diganti dengan pembagian baru.', 'attr') . '" data-konfirmasi-tombol="Bagi ulang" data-konfirmasi-jenis="utama"' : '' ?>>
                <?= csrf_field() ?>
                <?php if ($pertama) : ?>
                    <label class="flex min-h-11 items-center gap-3 text-sm font-semibold text-gray-900">
                        <input type="checkbox" name="hanya_hadir" value="1" class="size-5 rounded border-gray-300 text-primary-700 focus:ring-primary-300"<?= $daftarUlang ? ' checked' : '' ?>>
                        Hanya yang sudah hadir di daftar ulang
                    </label>
                <?php endif ?>
                <?php if ($cara === CaraStart::BERSAMA) : ?>
                    <div class="max-w-xs">
                        <?= komponen('isian', ['label' => 'Banyak kelompok', 'nama' => 'jumlah_seri', 'tipe' => 'number', 'nilai' => (string) ($babak['jumlah_seri'] ?? 1), 'bantuan' => 'Bawaan 1: semua peserta start bersama. Isi 2 atau lebih bila lintasan tidak muat; peserta dibagi berurutan menurut BIB.', 'atribut' => ['min' => 1, 'max' => PembagiSeri::SERI_MAKSIMAL, 'inputmode' => 'numeric']]) ?>
                    </div>
                <?php else : ?>
                    <?php // Kode acak berpola (F17-03, K332): kode acara, tanda minus, nomor acakan. ?>
                    <div class="max-w-md" data-isian-kode-acak>
                        <?= komponen('isian', ['label' => 'Kode acak', 'nama' => 'kode_acak', 'nilai' => '', 'bantuan' => 'Kosongkan untuk acakan baru dengan kode ' . $kodeBerikut . '. Untuk mengulang pembagian yang persis sama, isi kode yang pernah dipakai' . ($babak['dibagi'] > 0 && $babak['kode_acak'] !== null ? ', misalnya kode sekarang ' . $babak['kode_acak'] : '') . '; hasilnya sama selama pesertanya sama. Pola kode: kode acara, tanda minus, lalu nomor acakan (' . SeriLintasan::awalanKode($babak) . '-1, ' . SeriLintasan::awalanKode($babak) . '-2, dan seterusnya).', 'atribut' => ['placeholder' => $kodeBerikut, 'autocomplete' => 'off', 'maxlength' => 13, 'spellcheck' => 'false']]) ?>
                    </div>
                    <?php if ($cara === CaraStart::LINTASAN) : ?>
                        <details class="rounded-lg border border-gray-200 p-3">
                            <summary class="lipat min-h-11 cursor-pointer content-center text-sm font-semibold text-gray-900">Pilihan lanjutan</summary>
                            <div class="mt-3 max-w-md">
                                <?= komponen('isian', ['label' => 'Banyak heat', 'nama' => 'jumlah_seri', 'tipe' => 'number', 'bantuan' => 'Bila kosong, dipakai jumlah heat paling sedikit yang muat (' . $aturan['tempat'] . ' lintasan per heat).', 'atribut' => ['min' => 1, 'max' => PembagiSeri::SERI_MAKSIMAL, 'inputmode' => 'numeric']]) ?>
                            </div>
                        </details>
                    <?php endif ?>
                <?php endif ?>
                <?= komponen('tombol', ['label' => $babak['dibagi'] > 0 ? 'Bagi ulang' : 'Bagi otomatis', 'tipe' => 'submit', 'ikon' => 'shuffle']) ?>
            </form>
        <?php endif ?>
    </details>

    <form id="daftar-seri" action="<?= site_url('admin/seri/babak/' . $babak['id'] . '/geser') ?>" method="post" novalidate>
        <?= csrf_field() ?>
        <section class="rounded-2xl border border-gray-200 bg-white shadow-lembut" aria-labelledby="judul-daftar-seri">
            <header class="border-b border-gray-200 p-4 sm:p-5">
                <h2 id="judul-daftar-seri" class="text-lg font-bold text-gray-900"><?= $namaSeri === null ? esc($judulSeri(1)) : esc($namaSeri . ' dan ' . mb_strtolower($sebutan)) ?></h2>
                <p class="text-sm text-gray-600">
                    <?php if ($babak['dikunci']) : ?>
                        Daftar ini sudah dikunci.
                    <?php elseif ($cara === CaraStart::LAPANGAN) : ?>
                        Ubah angka urutan, lalu simpan. Kosongkan urutannya untuk mengeluarkan peserta dari daftar.
                    <?php else : ?>
                        Geser peserta dengan mengubah angka <?= esc(mb_strtolower($namaSeri ?? CaraStart::label('Kelompok'))) ?> dan <?= esc(mb_strtolower($sebutan)) ?>, lalu simpan. Kosongkan keduanya untuk mengeluarkan peserta dari daftar.
                    <?php endif ?>
                    <?php if ($komponenLapangan !== [] && $urutLapangan !== []) : ?> Urutan <?= esc(implode(' dan ', $komponenLapangan)) ?> mengikuti urutan heat lalu lintasan (<span data-urut-lapangan-catatan>ditulis di tiap atlet</span>).<?php endif ?>
                    <?php if ($tanda !== [] && $ke !== null) : ?> Tanda <?= esc(Istilah::kode((string) reset($tanda))) ?> berarti lolos ke <?= esc(Istilah::babak($ke['nama'])) ?>.<?php endif ?>
                </p>
                <?php if (! $pertama && $peserta !== []) : ?>
                    <p class="mt-1 text-sm text-gray-600" data-catatan-asal>Kotak abu-abu berisi peringkat, hasil, dan heat tiap peserta di <?= esc(Istilah::babak($babak['sebelum']['nama'])) ?>, untuk memeriksa hasil pembagian. Kotak ini hanya tampil di sini, tidak ikut di PDF, Excel, atau halaman publik.</p>
                <?php endif ?>
            </header>

            <?php if ($peserta === []) : ?>
                <div class="p-4 sm:p-5"><?= komponen('kosong', ['padat' => true, 'gambar' => ['gambar/admin/kosong-admin.webp', 'gambar/keadaan/kosong-data.webp'], 'ikon' => 'list-ordered', 'judul' => 'Belum ada peserta', 'teks' => $pertama ? 'Tekan Bagi otomatis untuk mengambil peserta Lunas nomor ini.' : 'Buka heat ' . $babak['sebelum']['nama'] . ', lalu pilih Susun babak berikut untuk mencentang yang lolos.']) ?></div>
            <?php endif ?>

            <?php foreach ($perSeri as $seri => $daftar) : ?>
                <div class="border-b border-gray-100 last:border-b-0" data-seri-admin="<?= $seri ?>">
                    <h3 class="bg-gray-50 px-4 py-2 text-sm font-bold tracking-wide text-gray-700 uppercase sm:px-5"><?= esc($judulSeri($seri)) ?> <span class="font-semibold text-gray-600 normal-case">(<?= count($daftar) ?>)</span></h3>
                    <ol class="grid gap-2 p-3 sm:p-4 md:grid-cols-2 <?= $pertama ? 'xl:grid-cols-3' : '2xl:grid-cols-3' ?>" aria-label="<?= esc($judulSeri($seri), 'attr') ?>">
                        <?php foreach (array_values($daftar) as $urut => $p) : ?>
                            <?php $g = $galat[$p['id']] ?? null; $t = $tanda[$p['kunci']] ?? null; $awal = 'posisi-' . $p['id']; ?>
                            <li class="flex items-start gap-2 rounded-xl border p-2.5 <?= $g !== null ? 'border-red-300 bg-red-50' : 'border-gray-200 bg-white' ?>" data-baris-seri="<?= $p['id'] ?>">
                                <span class="w-6 shrink-0 pt-0.5 text-end text-sm font-bold text-gray-500 tabular-nums" data-nomor-urut><?= $urut + 1 ?>.</span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-semibold break-words text-gray-900">
                                        <?php if (! $beregu && ($p['nomor_dada'] ?? '') !== '') : ?><span class="text-gray-600 tabular-nums"><?= esc($p['nomor_dada']) ?></span> · <?php endif ?><?= esc($p['nama']) ?>
                                        <?php if ($t !== null) : ?><?= komponen('lencana', ['label' => Istilah::kode($t), 'warna' => 'hijau', 'kelas' => 'ms-1', 'atribut' => ['data-tanda-lolos' => $t, 'title' => 'Lolos ke ' . ($ke === null ? 'babak berikut' : Istilah::babak($ke['nama']))]]) ?><?php endif ?>
                                    </p>
                                    <p class="text-xs break-words text-gray-600"><?= esc($p['sekolah']) ?><?= $p['prestasi_teks'] !== '' ? ' · ' . esc($p['prestasi_teks']) : '' ?><?= $p['keterangan'] !== null ? ' · ' . esc(Istilah::kode($p['keterangan'])) : '' ?></p>
                                    <?php if (isset($urutLapangan[$p['kunci']])) : ?><p class="text-xs font-semibold text-gray-700" data-urut-lapangan="<?= $urutLapangan[$p['kunci']] ?>">Urutan <?= esc(implode(' dan ', $komponenLapangan)) ?>: <?= $urutLapangan[$p['kunci']] ?></p><?php endif ?>
                                    <?php if ($g !== null) : ?><p id="<?= $awal ?>-galat" class="mt-1 text-sm text-red-700"><?= esc($g) ?></p><?php endif ?>
                                </div>
                                <?php if (! $pertama) : ?>
                                    <?php // Peringkat dan hasil babak sebelumnya, kolom sendiri, hanya di web admin (F17-26, K352). ?>
                                    <?php $a = $asal[$p['kunci']] ?? null; ?>
                                    <div class="w-20 shrink-0 rounded-lg bg-gray-50 px-1.5 py-1 text-center" data-asal-sebelum="<?= esc($p['kunci'], 'attr') ?>" title="<?= esc('Hasil ' . Istilah::babak($babak['sebelum']['nama']), 'attr') ?>">
                                        <p class="truncate text-[0.6875rem] leading-tight font-semibold text-gray-600"><?= esc(Istilah::babak($babak['sebelum']['nama'])) ?></p>
                                        <p class="text-base leading-tight font-bold text-gray-900 tabular-nums" data-peringkat-sebelum><?= $a !== null && $a['peringkat'] !== null ? '#' . $a['peringkat'] : '–' ?></p>
                                        <p class="text-xs leading-tight text-gray-700 tabular-nums" data-prestasi-sebelum><?= $a === null ? '' : esc(trim($a['prestasi'] . ($a['keterangan'] !== null ? ' ' . Istilah::kode($a['keterangan']) : '')) ?: '–') ?></p>
                                        <?php if ($a !== null && $a['seri'] !== null) : ?><p class="text-[0.6875rem] leading-tight text-gray-600" data-heat-sebelum><?= esc(CaraStart::singkat($lintasan ? 'Heat' : 'Kelompok')) ?> <?= $a['seri'] ?></p><?php endif ?>
                                    </div>
                                <?php endif ?>
                                <div class="flex shrink-0 items-end gap-1.5">
                                    <?php if ($cara !== CaraStart::LAPANGAN) : ?>
                                    <div>
                                        <label for="<?= $awal ?>-seri" class="block text-xs font-semibold text-gray-700"><?= esc($lintasan ? CaraStart::label('Heat') : Istilah::atau('kelompok_start', 'Kel.')) ?></label>
                                        <input type="number" id="<?= $awal ?>-seri" name="posisi[<?= $p['id'] ?>][seri]" value="<?= esc($nilai($p, 'seri'), 'attr') ?>" min="1" max="<?= PembagiSeri::SERI_MAKSIMAL ?>" inputmode="numeric" class="<?= $kelasKotak($g !== null) ?>"<?= $babak['dikunci'] ? ' disabled' : '' ?><?= $g !== null ? ' aria-invalid="true" aria-describedby="' . $awal . '-galat"' : '' ?><?= $lintasan ? '' : ' aria-label="Kelompok"' ?>>
                                    </div>
                                    <?php endif ?>
                                    <div>
                                        <label for="<?= $awal ?>-lintasan" class="block text-xs font-semibold text-gray-700"><?= esc(CaraStart::singkat($lintasan ? 'Lintasan' : 'Urutan')) ?></label>
                                        <input type="number" id="<?= $awal ?>-lintasan" name="posisi[<?= $p['id'] ?>][lintasan]" value="<?= esc($nilai($p, 'lintasan'), 'attr') ?>" min="1" max="<?= $lintasan ? $aturan['tempat'] : PembagiSeri::KELOMPOK_MAKSIMAL ?>" inputmode="numeric" class="<?= $kelasKotak($g !== null) ?>"<?= $babak['dikunci'] ? ' disabled' : '' ?><?= $g !== null ? ' aria-invalid="true" aria-describedby="' . $awal . '-galat"' : '' ?> aria-label="<?= $sebutan ?>">
                                    </div>
                                </div>
                            </li>
                        <?php endforeach ?>
                    </ol>
                </div>
            <?php endforeach ?>

            <?php if ($peserta !== [] && ! $babak['dikunci']) : ?>
                <footer class="sticky bottom-16 border-t border-gray-200 bg-white/95 p-4 backdrop-blur sm:px-6 lg:bottom-0">
                    <?= komponen('tombol', ['label' => 'Simpan heat dan ' . mb_strtolower($sebutan), 'tipe' => 'submit', 'ikon' => 'save']) ?>
                </footer>
            <?php endif ?>
        </section>
    </form>

    <?php if ($cara !== null && $babak['dibagi'] > 0) : ?>
        <?php
        // Tambah satu peserta tanpa membagi ulang (F17-02, K331): atlet yang baru Lunas atau baru hadir setelah dibagi.
        $opsiTambah = [];

        foreach ($tambah['calon'] as $c) {
            $opsiTambah[$c['kunci']] = (! $beregu && ($c['nomor_dada'] ?? '') !== '' ? $c['nomor_dada'] . ' · ' : '') . $c['nama'] . ' – ' . $c['sekolah'];
        }

        $nilaiTambah = static fn (string $kotak, int $saran): string => is_string($isianTambah[$kotak] ?? null) ? $isianTambah[$kotak] : (string) $saran;
        $kataPeserta = $beregu ? 'regu' : 'atlet';
        ?>
        <section id="tambah-peserta" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-tambah-peserta">
            <h2 id="judul-tambah-peserta" class="text-lg font-bold text-gray-900">Tambah peserta</h2>
            <p class="mt-1 text-sm text-gray-600">Untuk <?= $kataPeserta ?> yang belum masuk <?= esc(mb_strtolower($namaSeri ?? 'daftar')) ?>, misalnya baru Lunas atau baru hadir setelah dibagi. <?= ucfirst($kataPeserta) ?> itu langsung masuk ke tempat yang Anda pilih. Peserta lain tidak digeser.</p>
            <?php if ($babak['dikunci']) : ?>
                <p class="mt-3 text-sm font-semibold text-gray-800" data-tambah-dikunci>Daftar heat sudah dikunci. Buka kuncinya dulu di bawah, tambahkan pesertanya, lalu kunci lagi.</p>
            <?php elseif ($opsiTambah === []) : ?>
                <p class="mt-3 text-sm font-semibold text-gray-800" data-tambah-kosong>Semua <?= $kataPeserta ?> dari pendaftaran Lunas di nomor ini sudah ada di babak ini.</p>
            <?php else : ?>
                <form action="<?= site_url('admin/seri/babak/' . $babak['id'] . '/tambah') ?>" method="post" class="mt-4 space-y-4" novalidate>
                    <?= csrf_field() ?>
                    <?= komponen('pilihan', ['label' => ucfirst($kataPeserta), 'nama' => 'kunci', 'id' => 'tambah-kunci', 'opsi' => $opsiTambah, 'nilai' => is_string($isianTambah['kunci'] ?? null) ? $isianTambah['kunci'] : null, 'kosong' => 'Pilih ' . $kataPeserta, 'wajib' => true, 'galat' => $galatTambah['kunci'] ?? null, 'bantuan' => $beregu ? null : 'Urut BIB, lalu nama.']) ?>
                    <div class="flex flex-wrap items-start gap-4">
                        <?php if ($cara !== CaraStart::LAPANGAN) : ?>
                            <div class="w-32">
                                <?= komponen('isian', ['label' => $lintasan ? CaraStart::label('Heat') : CaraStart::label('Kelompok'), 'nama' => 'seri', 'id' => 'tambah-seri', 'tipe' => 'number', 'nilai' => $nilaiTambah('seri', $saran['seri']), 'wajib' => true, 'atribut' => ['min' => 1, 'max' => PembagiSeri::SERI_MAKSIMAL, 'inputmode' => 'numeric']]) ?>
                            </div>
                        <?php endif ?>
                        <div class="w-32">
                            <?= komponen('isian', ['label' => CaraStart::label($lintasan ? 'Lintasan' : 'Urutan'), 'nama' => 'lintasan', 'id' => 'tambah-lintasan', 'tipe' => 'number', 'nilai' => $nilaiTambah('lintasan', $saran['lintasan']), 'wajib' => true, 'galat' => $galatTambah['tempat'] ?? null, 'atribut' => ['min' => 1, 'max' => $lintasan ? $aturan['tempat'] : PembagiSeri::KELOMPOK_MAKSIMAL, 'inputmode' => 'numeric']]) ?>
                        </div>
                    </div>
                    <p class="text-sm text-gray-600" data-saran-tempat>Sudah terisi tempat kosong yang disarankan: <?= esc(SeriLintasan::teksTempat($babak, $saran)) ?>. Ubah bila perlu.</p>
                    <?= komponen('tombol', ['label' => 'Tambah ke ' . mb_strtolower($namaSeri ?? 'daftar'), 'tipe' => 'submit', 'ikon' => 'user-plus']) ?>
                </form>
            <?php endif ?>
            <p class="mt-3 text-sm text-gray-600" data-tambah-catatan>
                <?= ucfirst($kataPeserta) ?> tidak ada di daftar? Yang muncul hanya <?= $kataPeserta ?> dari pendaftaran Lunas di nomor ini. Periksa status pendaftarannya, nomor lomba atletnya, dan tanda Tidak ikut di Daftar ulang.
                <?php if ($tambah['tidak_ikut'] > 0) : ?><span data-tambah-tidak-ikut><?= $tambah['tidak_ikut'] ?> <?= $kataPeserta ?> ditandai Tidak ikut di Daftar ulang, jadi tidak ditampilkan.</span><?php endif ?>
            </p>
        </section>
    <?php endif ?>

    <section id="kunci-seri" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-kunci-seri">
        <h2 id="judul-kunci-seri" class="text-lg font-bold text-gray-900">Kunci daftar heat</h2>
        <?php if ($babak['dikunci']) : ?>
            <p class="mt-1 text-sm text-gray-600">Dikunci sejak <?= esc(tanggal_id(new DateTimeImmutable((string) $babak['dikunci_pada'])) . ' ' . substr((string) $babak['dikunci_pada'], 11, 5)) ?>. Daftar ini yang dicetak untuk juri dan tampil untuk umum bila sakelarnya menyala. Buka kunci hanya bila ada perubahan dari panitia.</p>
            <form action="<?= site_url('admin/seri/babak/' . $babak['id'] . '/buka') ?>" method="post" class="mt-3" data-konfirmasi="<?= esc('Kunci daftar heat ' . $babak['nama'] . ' akan dibuka. Daftar bisa diubah lagi dan sementara tidak tampil untuk umum.', 'attr') ?>" data-konfirmasi-tombol="Buka kunci" data-konfirmasi-jenis="utama">
                <?= csrf_field() ?>
                <?= komponen('tombol', ['label' => 'Buka kunci', 'tipe' => 'submit', 'varian' => 'kedua', 'ikon' => 'lock-open']) ?>
            </form>
        <?php else : ?>
            <p class="mt-1 text-sm text-gray-600">Setelah diperiksa, kunci daftarnya supaya tidak berubah lagi. Daftar yang dikunci tampil untuk umum (bila sakelarnya menyala) dan dipakai juri.</p>
            <form action="<?= site_url('admin/seri/babak/' . $babak['id'] . '/kunci') ?>" method="post" class="mt-3" data-konfirmasi="<?= esc('Daftar heat ' . $babak['nama'] . ' akan dikunci dan tidak bisa diubah sebelum kuncinya dibuka. Daftar ini dipakai juri dan tampil untuk umum bila sakelarnya menyala.', 'attr') ?>" data-konfirmasi-judul="Kunci daftar heat?" data-konfirmasi-tombol="Kunci daftar heat" data-konfirmasi-jenis="utama">
                <?= csrf_field() ?>
                <?= komponen('tombol', ['label' => 'Kunci daftar heat', 'tipe' => 'submit', 'ikon' => 'lock', 'nonaktif' => $babak['peserta'] === 0]) ?>
            </form>
        <?php endif ?>
    </section>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/konfirmasi.js') ?>"></script>
<?= $this->endSection() ?>
