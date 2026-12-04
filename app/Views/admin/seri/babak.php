<?php
/**
 * Seri dan lintasan satu babak di panel admin (F9-08), tata letak Tailwind
 * `admin_tw`: kotak langkah berikutnya (F13-07: bagi, kunci, lalu cetak
 * lembar juri, foto lembar juri, isian wasit, hasil, dan Susun babak berikut
 * setelah seri dibagi dan hasil ada, bukan dari Final), bagi otomatis
 * (babak pertama acak penuh dengan paling banyak 3 atlet satu sekolah per
 * seri, K196; terlipat bila tidak bisa dipakai), geser peserta antarseri
 * dan lintasan (satu formulir untuk semua), dan kunci daftar seri. Peserta
 * tiap heat berupa daftar bernomor urut otomatis, 3 kolom di desktop, 2 di
 * tablet, 1 di ponsel (F13-12, K232). Data dari `Admin\SeriController::babak()`.
 *
 * @var CodeIgniter\View\View                  $this
 * @var array<string, mixed>                   $babak       `SeriLintasan::babak()`
 * @var list<array<string, mixed>>             $peserta     `SeriLintasan::peserta()`
 * @var array<int, list<array<string, mixed>>> $perSeri     seri => peserta; 0 = belum dibagi
 * @var array<string, string>                  $tanda       kunci => Q (sudah masuk babak sesudahnya, pilihan panitia)
 * @var array{id: int, nama: string}|null      $ke          babak sesudahnya yang sudah berpeserta
 * @var list<array{sekolah: string, seri: int, jumlah: int}> $pelanggaran seri dengan lebih dari 3 atlet satu sekolah (K196)
 * @var bool                                   $daftarUlang sudah ada atlet yang ditandai hadir
 * @var string|null                            $peringatan  batas peserta (F11-03)
 * @var array<int|string, string>              $galat       id hasil => pesan geser
 * @var array<int|string, mixed>               $isian       isian geser yang dikembalikan saat ada galat
 */

use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\PembagiSeri;
use App\Libraries\Hasil\SeriLintasan;
use App\Libraries\Hasil\UnduhanSeri;

$nomor     = $babak['nomor'];
$aturan    = $babak['aturan'];
$lintasan  = $aturan['lintasan'];
$sebutan   = $lintasan ? 'Lintasan' : 'Urutan';
$beregu    = $nomor['jenis'] === 'beregu';
$jadwal    = UnduhanSeri::jadwal($babak);
$bisaBagi  = ! $babak['dikunci'] && ! $babak['ada_hasil'];
$pertama   = $babak['sebelum'] === null;
$teksLolos = SeriLintasan::teksLolos($tanda, $ke['nama'] ?? null);
// Susun babak berikut: hanya setelah seri dibagi dan hasil ada, bukan dari Final.
$bisaSusun = ! $babak['final'] && $babak['dibagi'] > 0 && $babak['ada_hasil'];

if ($babak['peserta'] === 0 && ! $pertama) {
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
// ikon-sprite: download list-ordered list-checks lock lock-open save shuffle trophy printer camera clipboard-pen chevron-down image-down
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Heat <?= esc($babak['nama']) ?> <?= esc($nomor['nama']) ?> <?= esc($nomor['kelompok_umur']) ?><?= $this->endSection() ?>

<?= $this->section('jejak') ?><?= view('admin/_jejak_tw', ['jejak' => [['label' => 'Heat dan lintasan', 'alamat' => 'admin/seri'], ['label' => $nomor['nama'] . ' ' . $nomor['kelompok_umur'], 'alamat' => 'admin/seri/nomor/' . $nomor['id']], ['label' => $babak['nama']]]], ['saveData' => false]) ?><?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <?= view('admin/hasil/_status_nomor', ['nomor' => $babak['nomor'], 'peringatan' => $peringatan], ['saveData' => false]) ?>

    <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-ringkas-babak">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <h2 id="judul-ringkas-babak" class="text-lg font-bold break-words text-gray-900"><?= esc(JadwalPertandingan::awalanAcara($babak['nomor_acara'])) ?><?= esc($babak['nama']) ?></h2>
                <p class="text-sm text-gray-600"><?= $jadwal === '' ? 'Jadwal menyusul' : esc($jadwal) ?> · <?= $babak['peserta'] ?> <?= $beregu ? 'regu' : 'peserta' ?><?= $babak['jumlah_seri'] === null ? '' : ' · ' . $babak['jumlah_seri'] . ($lintasan ? ' heat' : ' kelompok') ?></p>
            </div>
            <?= $babak['dikunci']
                ? komponen('lencana', ['label' => 'Dikunci', 'warna' => 'hijau', 'ikon' => 'lock'])
                : komponen('lencana', ['label' => 'Belum dikunci', 'warna' => 'kuning', 'ikon' => 'lock-open']) ?>
        </div>
        <?php // Langkah berikutnya (F13-07, temuan alur F13-05). ?>
        <div class="mt-3 rounded-xl bg-primary-50 p-3" data-langkah-babak>
            <p class="text-sm font-semibold text-gray-900"><?= esc($langkah) ?></p>
            <?php if ($bisaSusun && $teksLolos !== '') : ?>
                <p class="mt-1 text-sm text-gray-700">Babak berikut sekarang: <strong data-lolos-berlaku><?= esc(ucfirst($teksLolos)) ?></strong>.</p>
            <?php endif ?>
            <div class="mt-2 flex flex-wrap gap-2">
                <?php if (! $babak['dikunci'] && $babak['dibagi'] === 0 && $bisaBagi) : ?>
                    <?= komponen('tombol', ['label' => 'Ke Bagi otomatis', 'href' => '#bagi-otomatis', 'ikon' => 'shuffle', 'ukuran' => 'kecil', 'kelas' => 'min-h-11']) ?>
                <?php elseif (! $babak['dikunci'] && $babak['peserta'] > 0) : ?>
                    <?= komponen('tombol', ['label' => 'Ke Kunci daftar heat', 'href' => '#kunci-seri', 'ikon' => 'lock', 'ukuran' => 'kecil', 'kelas' => 'min-h-11']) ?>
                <?php endif ?>
                <?php if ($babak['dikunci']) : ?>
                    <?= komponen('tombol_pdf', ['href' => site_url('admin/juri/babak/' . $babak['id'] . '/pdf'), 'tombol' => ['label' => 'Cetak lembar juri', 'varian' => $babak['ada_hasil'] ? 'kedua' : 'utama', 'ikon' => 'printer', 'ukuran' => 'kecil', 'kelas' => 'min-h-11', 'atribut' => ['data-tautan-langkah' => 'lembar-juri']]]) ?>
                    <?= komponen('tombol', ['label' => 'Foto lembar juri', 'href' => site_url('admin/juri/babak/' . $babak['id']), 'varian' => 'kedua', 'ikon' => 'camera', 'ukuran' => 'kecil', 'kelas' => 'min-h-11', 'atribut' => ['data-tautan-langkah' => 'foto-juri']]) ?>
                    <?= komponen('tombol', ['label' => 'Isian wasit', 'href' => site_url('admin/wasit/babak/' . $babak['id']), 'varian' => 'kedua', 'ikon' => 'clipboard-pen', 'ukuran' => 'kecil', 'kelas' => 'min-h-11', 'atribut' => ['data-tautan-langkah' => 'isian-wasit']]) ?>
                <?php endif ?>
                <?= komponen('tombol', ['label' => 'Hasil babak ini', 'href' => site_url('admin/hasil/babak/' . $babak['id']), 'varian' => 'kedua', 'ikon' => 'trophy', 'ukuran' => 'kecil', 'kelas' => 'min-h-11', 'atribut' => ['data-tautan-langkah' => 'hasil']]) ?>
                <?php if ($bisaSusun) : ?>
                    <?= komponen('tombol', ['label' => 'Susun babak berikut', 'href' => site_url('admin/seri/babak/' . $babak['id'] . '/susun'), 'varian' => 'kedua', 'ikon' => 'list-checks', 'ukuran' => 'kecil', 'kelas' => 'min-h-11', 'atribut' => ['id' => 'tautan-susun-berikut', 'data-tautan-langkah' => 'susun']]) ?>
                <?php endif ?>
                <?php if ($babak['dibagi'] > 0) : ?>
                    <?= komponen('tombol_pdf', ['href' => site_url('admin/seri/nomor/' . $nomor['id'] . '/pdf'), 'tombol' => ['label' => 'Unduh PDF nomor ini', 'varian' => 'hantu', 'ikon' => 'download', 'ukuran' => 'kecil', 'kelas' => 'min-h-11']]) ?>
                    <?php if ($babak['dikunci']) : ?>
                        <?= komponen('tombol', ['label' => 'Flyer JPG daftar start', 'href' => site_url('admin/seri/babak/' . $babak['id'] . '/jpg'), 'varian' => 'hantu', 'ikon' => 'image-down', 'ukuran' => 'kecil', 'kelas' => 'min-h-11', 'atribut' => ['aria-label' => 'Unduh flyer JPG daftar start per heat ' . $babak['nama'], 'data-flyer-jpg' => 'heat']]) ?>
                    <?php endif ?>
                <?php endif ?>
            </div>
        </div>
    </section>

    <?php if ($pelanggaran !== []) : ?>
        <div data-pelanggaran-sekolah>
            <?= komponen('peringatan', ['jenis' => 'peringatan', 'judul' => 'Lebih dari 3 atlet satu sekolah dalam satu heat', 'isi' => esc(SeriLintasan::teksPelanggaran($pelanggaran) . '. Batasnya paling banyak ' . PembagiSeri::BATAS_SEKOLAH . ' atlet satu sekolah per heat. Bila sekolah itu memang punya banyak atlet, tambah banyak heat lalu bagi ulang, atau geser atletnya. Bila tidak mungkin, biarkan: atletnya sudah dibagi serata mungkin.')]) ?>
        </div>
    <?php endif ?>

    <?php // Bagi otomatis terlipat bila tidak bisa dipakai (dikunci atau sudah berprestasi, F13-07). ?>
    <details id="bagi-otomatis" class="group rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5"<?= $bisaBagi ? ' open' : '' ?>>
        <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3">
            <h2 class="text-lg font-bold text-gray-900">Bagi otomatis</h2>
            <?= ikon('chevron-down', 'size-5 shrink-0 text-gray-600 transition-transform group-open:rotate-180') ?>
        </summary>
        <p class="mt-1 text-sm text-gray-600">
            <?php if ($pertama) : ?>
                Peserta diambil dari pendaftaran Lunas nomor ini, lalu diacak penuh ke heat yang sama rata. Satu sekolah paling banyak <?= PembagiSeri::BATAS_SEKOLAH ?> atlet dalam satu heat; bila tidak mungkin, atletnya dibagi serata mungkin dan Anda diberi peringatan. <?= $lintasan ? 'Lintasannya' : 'Urutan tampilnya' ?> juga diacak.
            <?php else : ?>
                Peserta babak ini dipilih panitia lewat Susun babak berikut di <?= esc($babak['sebelum']['nama']) ?>. Bagi ulang memakai urutan peringkat <?= esc($babak['sebelum']['nama']) ?><?= $lintasan ? ' dan urutan lintasan ' . esc($aturan['urutan']) : '' ?>.
            <?php endif ?>
            Setiap acakan punya kode acak yang disimpan, jadi pembagian yang sama bisa diulang persis.
        </p>
        <?php if ($babak['dikunci']) : ?>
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
                <details class="rounded-lg border border-gray-200 p-3">
                    <summary class="min-h-11 cursor-pointer content-center text-sm font-semibold text-gray-900">Pilihan lanjutan</summary>
                    <div class="mt-3 grid gap-4 sm:grid-cols-2">
                        <?= komponen('isian', ['label' => 'Banyak heat', 'nama' => 'jumlah_seri', 'tipe' => 'number', 'bantuan' => 'Bila kosong, dipakai jumlah heat paling sedikit yang muat (' . ($lintasan ? $aturan['tempat'] . ' lintasan per heat' : ($aturan['tempat'] > 0 ? $aturan['tempat'] . ' per kelompok' : 'satu kelompok')) . ').', 'atribut' => ['min' => 1, 'max' => PembagiSeri::SERI_MAKSIMAL, 'inputmode' => 'numeric']]) ?>
                        <?= komponen('isian', ['label' => 'Kode acak', 'nama' => 'benih', 'tipe' => 'number', 'nilai' => '', 'bantuan' => 'Angka ini menentukan hasil acakan. Isi angka yang sama untuk mengulang pembagian yang persis sama. Bila kosong, dipakai kode baru.' . ($babak['benih'] === null ? '' : ' Kode terakhir: ' . $babak['benih'] . '.'), 'atribut' => ['min' => 1, 'inputmode' => 'numeric']]) ?>
                    </div>
                </details>
                <?= komponen('tombol', ['label' => $babak['dibagi'] > 0 ? 'Bagi ulang' : 'Bagi otomatis', 'tipe' => 'submit', 'ikon' => 'shuffle']) ?>
            </form>
        <?php endif ?>
    </details>

    <form id="daftar-seri" action="<?= site_url('admin/seri/babak/' . $babak['id'] . '/geser') ?>" method="post" novalidate>
        <?= csrf_field() ?>
        <section class="rounded-2xl border border-gray-200 bg-white shadow-lembut" aria-labelledby="judul-daftar-seri">
            <header class="border-b border-gray-200 p-4 sm:p-5">
                <h2 id="judul-daftar-seri" class="text-lg font-bold text-gray-900"><?= $lintasan ? 'Heat dan lintasan' : 'Kelompok dan urutan tampil' ?></h2>
                <p class="text-sm text-gray-600">
                    <?= $babak['dikunci'] ? 'Daftar ini sudah dikunci.' : 'Geser peserta dengan mengubah angka heat dan ' . mb_strtolower($sebutan) . ', lalu simpan. Kosongkan keduanya untuk mengeluarkan peserta dari heat.' ?>
                    <?php if ($tanda !== [] && $ke !== null) : ?> Tanda Q berarti lolos ke <?= esc($ke['nama']) ?>.<?php endif ?>
                </p>
            </header>

            <?php if ($peserta === []) : ?>
                <div class="p-4 sm:p-5"><?= komponen('kosong', ['padat' => true, 'gambar' => ['gambar/admin/kosong-admin.webp', 'gambar/keadaan/kosong-data.webp'], 'ikon' => 'list-ordered', 'judul' => 'Belum ada peserta', 'teks' => $pertama ? 'Tekan Bagi otomatis untuk mengambil peserta Lunas nomor ini.' : 'Buka heat ' . $babak['sebelum']['nama'] . ', lalu pilih Susun babak berikut untuk mencentang yang lolos.']) ?></div>
            <?php endif ?>

            <?php foreach ($perSeri as $seri => $daftar) : ?>
                <div class="border-b border-gray-100 last:border-b-0" data-seri-admin="<?= $seri ?>">
                    <h3 class="bg-gray-50 px-4 py-2 text-sm font-bold tracking-wide text-oranye-700 uppercase sm:px-5"><?= $seri === 0 ? 'Belum dibagi' : ($lintasan ? 'Heat ' . $seri : 'Kelompok ' . $seri) ?> <span class="font-semibold text-gray-600 normal-case">(<?= count($daftar) ?>)</span></h3>
                    <ol class="grid gap-2 p-3 sm:p-4 md:grid-cols-2 xl:grid-cols-3" aria-label="<?= esc(($seri === 0 ? 'Belum dibagi' : ($lintasan ? 'Heat ' : 'Kelompok ') . $seri), 'attr') ?>">
                        <?php foreach (array_values($daftar) as $urut => $p) : ?>
                            <?php $g = $galat[$p['id']] ?? null; $t = $tanda[$p['kunci']] ?? null; $awal = 'posisi-' . $p['id']; ?>
                            <li class="flex items-start gap-2 rounded-xl border p-2.5 <?= $g !== null ? 'border-red-300 bg-red-50' : ($t !== null ? 'border-green-200 bg-green-50' : 'border-gray-200 bg-white') ?>" data-baris-seri="<?= $p['id'] ?>">
                                <span class="w-6 shrink-0 pt-0.5 text-end text-sm font-bold text-gray-500 tabular-nums" data-nomor-urut><?= $urut + 1 ?>.</span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-semibold break-words text-gray-900">
                                        <?php if (! $beregu && ($p['nomor_dada'] ?? '') !== '') : ?><span class="text-gray-600 tabular-nums"><?= esc($p['nomor_dada']) ?></span> · <?php endif ?><?= esc($p['nama']) ?>
                                        <?php if ($t !== null) : ?><?= komponen('lencana', ['label' => $t, 'warna' => 'hijau', 'kelas' => 'ms-1', 'atribut' => ['data-tanda-lolos' => $t, 'title' => 'Lolos ke ' . ($ke['nama'] ?? 'babak berikut')]]) ?><?php endif ?>
                                    </p>
                                    <p class="text-xs break-words text-gray-600"><?= esc($p['sekolah']) ?><?= $p['prestasi_teks'] !== '' ? ' · ' . esc($p['prestasi_teks']) : '' ?><?= $p['keterangan'] !== null ? ' · ' . esc($p['keterangan']) : '' ?></p>
                                    <?php if ($g !== null) : ?><p id="<?= $awal ?>-galat" class="mt-1 text-sm text-red-700"><?= esc($g) ?></p><?php endif ?>
                                </div>
                                <div class="flex shrink-0 items-end gap-1.5">
                                    <div>
                                        <label for="<?= $awal ?>-seri" class="block text-xs font-semibold text-gray-700"><?= $lintasan ? 'Heat' : 'Kel.' ?></label>
                                        <input type="number" id="<?= $awal ?>-seri" name="posisi[<?= $p['id'] ?>][seri]" value="<?= esc($nilai($p, 'seri'), 'attr') ?>" min="1" max="<?= PembagiSeri::SERI_MAKSIMAL ?>" inputmode="numeric" class="<?= $kelasKotak($g !== null) ?>"<?= $babak['dikunci'] ? ' disabled' : '' ?><?= $g !== null ? ' aria-invalid="true" aria-describedby="' . $awal . '-galat"' : '' ?><?= $lintasan ? '' : ' aria-label="Kelompok"' ?>>
                                    </div>
                                    <div>
                                        <label for="<?= $awal ?>-lintasan" class="block text-xs font-semibold text-gray-700"><?= $lintasan ? 'Lint.' : 'Urut' ?></label>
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
