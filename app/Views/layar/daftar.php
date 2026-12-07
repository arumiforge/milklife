<?php
/**
 * Daftar tampilan videotron (`/layar`, F11-09, K173; ringkas F13-11; seperti
 * slide F15-19, K280), tata letak `publik_tw`.
 *
 * Untuk operator videotron vendor: mencari acara, lalu mengeklik tautan yang
 * dibutuhkan. **Satu tautan satu tampilan** (`layar/<jenis>/…/<halaman>`),
 * paling banyak delapan baris, dibuka di tab baru dan tidak berganti sendiri.
 * Tabel yang lebih panjang dibagi beberapa tampilan dan setiap halaman punya
 * tautannya sendiri ("Daftar atlet 1/4", "2/4", …). Semua tautan selalu ada,
 * juga sebelum heat dikunci atau hasil terbit.
 *
 * Tiap tampilan bernomor urut (1, 2, 3, …) supaya panitia dan operator bisa
 * menyebut "tampilan nomor 12". Tombol Salin menyalin alamat lengkap
 * (`aset/js/layar-daftar.js`; tautan kecil tanpa tombol Salin supaya ringkas);
 * alamatnya juga tertulis di keterangan tautan (`title`).
 *
 * Pratinjau (F15-23, K296 butir 7): setiap tautan slide berisi gambar kecil
 * slide itu, berasio sama dengan Pengaturan > Videotron. Tempatnya
 * `[data-pratinjau-layar]` berisi alamat slide `?pratinjau=1`; bingkainya
 * dipasang `layar-daftar.js` hanya saat masuk layar, beberapa sekaligus,
 * jadi daftar dengan ratusan slide tetap ringan. Klik gambar atau teks
 * membuka slide di tab baru.
 *
 * Urutan: per hari (urut tanggal), acara urut jam lalu kode (K284) dengan
 * kelompok **Daftar atlet** dan **Hasil**; lalu hasil per sesi, klasemen,
 * kelompok umur dan nomor lomba, dan papan putar.
 *
 * Istilah (F15-13): Heat, Juara umum, dan Kelompok umur di judul dan lencana
 * memakai label web Pengaturan > Istilah; nama acara dan tautan sudah memakai
 * istilah dari `TampilanVideotron::daftar()`. Petunjuk dan keterangan bagian
 * adalah teks bebas (K273 butir 5).
 *
 * @var CodeIgniter\View\View $this
 * @var string                $namaAcara
 * @var array<string, mixed>  $daftar    `TampilanVideotron::daftar()`
 * @var string                $rasio     kode rasio slide (`PapanVideotron::rasio()`)
 */

use App\Libraries\Hasil\CaraStart;
use App\Libraries\Istilah;

// ikon-sprite: monitor copy calendar-days calendar-clock trophy users repeat chevron-down
$kartu = 'rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut';
$no    = 0;
// Lebar kartu dan rasio gambar kecil pratinjau mengikuti rasio slide (K296 butir 7).
[$lebarPratinjau, $aspekPratinjau] = match ($rasio ?? '16:9') {
    '4:3'   => ['w-36', 'aspect-[4/3]'],
    '21:9'  => ['w-52', 'aspect-[21/9]'],
    '32:9'  => ['w-64', 'aspect-[32/9]'],
    '9:16'  => ['w-24', 'aspect-[9/16]'],
    default => ['w-44', 'aspect-video'],
};

/**
 * Satu tautan tampilan bernomor urut: nomor dan label dalam tautan (tab
 * baru), keterangan pendek, dan tombol Salin alamat.
 */
$tautan = static function (string $label, string $alamat, string $keterangan = '', string $gaya = 'baris') use (&$no, $lebarPratinjau, $aspekPratinjau): string {
    $url = site_url($alamat);
    $no++;
    $nomor = '<span class="inline-flex h-6 min-w-6 shrink-0 items-center justify-center rounded-full px-1 text-xs font-bold tabular-nums '
        . ($gaya === 'utama' ? 'bg-white text-primary-800' : 'bg-primary-100 text-primary-900') . '" data-nomor-tampilan>' . $no . '</span>';
    $kelasTautan = match ($gaya) {
        'utama' => 'bg-primary-700 px-2.5 font-bold text-white hover:bg-primary-800',
        'chip'  => 'px-1.5 font-semibold text-primary-800 hover:bg-primary-50',
        default => 'px-1.5 font-semibold text-primary-700 hover:bg-primary-50 hover:underline',
    };
    $salin = '<button type="button" class="hidden size-11 shrink-0 items-center justify-center rounded-lg text-gray-500 hover:bg-gray-100 hover:text-gray-900 focus:outline-none focus:ring-4 focus:ring-primary-300 data-tersalin:text-green-700" data-salin-alamat="' . esc($url, 'attr') . '" title="Salin alamat">'
        . ikon('copy', 'size-4') . '<span class="sr-only">Salin</span><span class="sr-only"> alamat tampilan ' . $no . ', ' . esc($label) . '</span></button>';

    if ($gaya === 'chip') {
        // Kartu kecil dengan gambar pratinjau slide di atas nomor dan label (K296 butir 7), tanpa
        // tombol Salin supaya ringkas; alamatnya di `title` dan menu klik kanan.
        return '<span class="inline-flex" data-tautan-layar="' . esc($alamat, 'attr') . '">'
            . '<a href="' . esc($url, 'attr') . '" target="_blank" rel="noopener" title="' . esc($url, 'attr') . '" class="grid ' . $lebarPratinjau . ' min-h-11 grid-cols-[auto_minmax(0,1fr)] items-center gap-x-1.5 gap-y-1.5 rounded-lg border border-gray-200 bg-gray-50 p-1.5 text-sm leading-tight break-words hover:border-primary-300 focus:outline-none focus:ring-4 focus:ring-primary-300 ' . $kelasTautan . '">'
            . '<span class="col-span-2 block overflow-hidden rounded-md bg-black ' . $aspekPratinjau . '" data-pratinjau-layar="' . esc($url . '?pratinjau=1', 'attr') . '" aria-hidden="true"></span>'
            . $nomor . esc($label) . '<span class="sr-only"> (membuka tab baru)</span></a></span>';
    }

    return '<div class="flex items-center gap-x-2" data-tautan-layar="' . esc($alamat, 'attr') . '">'
        . '<a href="' . esc($url, 'attr') . '" target="_blank" rel="noopener" title="' . esc($url, 'attr') . '" class="inline-flex min-h-11 min-w-0 items-center gap-2 rounded-lg focus:outline-none focus:ring-4 focus:ring-primary-300 ' . $kelasTautan . '">'
        . $nomor . '<span class="min-w-0 break-words">' . esc($label) . '</span><span class="sr-only"> (membuka tab baru)</span></a>'
        . ($keterangan === '' ? '' : '<span class="min-w-0 text-sm text-gray-600">' . esc($keterangan) . '</span>')
        . $salin . '</div>';
};
$judulBagian = 'flex items-center gap-2 text-xl font-bold text-primary-900';
$judulKu     = Istilah::web('kelompok_umur') . ' dan nomor lomba';
$judulJuara  = 'Klasemen ' . mb_strtolower(Istilah::web('juara_umum'));

/**
 * Deret tautan kecil (`chip`) satu kelompok, misalnya semua halaman Daftar atlet satu acara.
 *
 * @param list<array{label: string, alamat: string}> $daftarTautan
 */
$deret = static function (array $daftarTautan) use ($tautan): string {
    $html = '';

    foreach ($daftarTautan as $t) {
        $html .= $tautan($t['label'], $t['alamat'], '', 'chip');
    }

    return '<div class="flex flex-wrap gap-2">' . $html . '</div>';
};
?>
<?= $this->extend('tata_letak/publik_tw') ?>

<?= $this->section('judul') ?>Tampilan videotron – <?= esc($namaAcara) ?><?= $this->endSection() ?>

<?= $this->section('keterangan') ?>Daftar tampilan videotron per acara (daftar atlet dan hasil), sesi, klasemen, kelompok umur, dan nomor lomba.<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<?php // Pita judul bersama (K247 butir 3, F14-10). ?>
<?= view('tata_letak/_judul_halaman_tw', [
    'inggris' => 'Big Screen',
    'judul'   => 'Tampilan videotron',
    'ikon'    => 'monitor',
    'id'      => 'judul-tampilan-videotron',
    'teks'    => 'Cari acaranya, lalu tekan gambar atau tautan Daftar atlet sebelum lomba atau Hasil setelah lomba. Satu tautan satu slide: terbuka di tab baru, tidak berganti sendiri, dan isinya masuk sendiri tanpa memuat ulang.',
], ['saveData' => false]) ?>

<div class="mx-auto max-w-screen-xl space-y-6 px-4 py-6">
    <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
        <nav aria-label="Jenis tampilan" class="flex flex-wrap gap-2">
            <?php foreach (['bagian-acara' => 'Per hari dan acara', 'bagian-sesi' => 'Per sesi', 'bagian-klasemen' => 'Klasemen', 'bagian-kelompok-umur' => $judulKu, 'bagian-putar' => 'Papan putar'] as $id => $label) : ?>
                <a href="#<?= $id ?>" class="inline-flex min-h-11 items-center rounded-lg border border-gray-300 bg-white px-4 text-sm font-semibold text-gray-800 hover:bg-gray-50"><?= esc($label) ?></a>
            <?php endforeach ?>
        </nav>
        <details class="group rounded-2xl border border-gray-200 bg-white px-4 shadow-lembut lg:max-w-md" data-petunjuk-layar>
            <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 font-semibold text-gray-900 [&::-webkit-details-marker]:hidden">
                Cara memakai di videotron
                <?= ikon('chevron-down', 'size-5 shrink-0 text-gray-500 transition-transform group-open:rotate-180') ?>
            </summary>
            <ol class="mb-4 mt-1 list-decimal space-y-1.5 ps-5 text-sm text-gray-700">
                <li>Cari acaranya menurut hari dan jam. Sebelum lomba, tekan tautan di <strong>Daftar atlet</strong>. Setelah lomba, tekan tautan di <strong>Hasil</strong>.</li>
                <li>Satu tautan berisi satu slide dengan 8 baris. Gambar kecil di atas tautan menunjukkan isi slide itu. Daftar yang lebih panjang punya beberapa tautan, misalnya <strong>Daftar atlet 1/4</strong> sampai <strong>4/4</strong>. Slide tidak berganti sendiri.</li>
                <li>Slide terbuka di tab baru. Tekan tombol <kbd class="rounded border border-gray-300 bg-gray-50 px-1.5 text-sm">F</kbd> atau tombol layar penuh di pojok kanan atas. <?= ($rasio ?? '16:9') === 'penuh' ? 'Slide memenuhi layar.' : 'Slide selalu berbentuk ' . esc($rasio ?? '16:9') . ' di tengah layar; sisa layar hitam.' ?></li>
                <li>Semua tautan sudah bisa dibuka sebelum datanya ada. Slide menulis "Daftar atlet belum ada" atau "Hasil belum ada". Biarkan terbuka; isinya masuk sendiri setelah panitia mengunci heat atau menerbitkan hasil.</li>
                <li>Bentuk slide tidak cocok dengan layar? Tambahkan <code class="rounded bg-gray-100 px-1">?rasio=4:3</code>, <code class="rounded bg-gray-100 px-1">?rasio=32:9</code>, <code class="rounded bg-gray-100 px-1">?rasio=9:16</code>, atau <code class="rounded bg-gray-100 px-1">?rasio=penuh</code> di belakang alamat. Huruf terlalu kecil atau terlalu besar? Tambahkan <code class="rounded bg-gray-100 px-1">?skala=1.2</code> atau <code class="rounded bg-gray-100 px-1">?skala=0.9</code>.</li>
            </ol>
        </details>
    </div>

    <section id="bagian-acara" class="scroll-mt-24 space-y-3" aria-labelledby="judul-bagian-acara" data-bagian-layar="acara">
        <h2 id="judul-bagian-acara" class="<?= $judulBagian ?>"><?= ikon('calendar-days', 'size-6 text-oranye-600') ?>Per hari dan acara</h2>
        <p class="text-sm text-gray-700">Acara urut jam lalu kode. Daftar atlet tampil setelah panitia mengunci daftar heat. Hasil tampil setelah panitia menerbitkannya. Hasil gabungan berisi peringkat semua heat; untuk Final berisi juara. Gambar kecil dimuat saat digulir ke layar.</p>

        <?php if ($daftar['hari'] === []) : ?>
            <p class="<?= $kartu ?> text-gray-700">Jadwal pertandingan belum diisi panitia. Tautan per acara muncul di sini setelah babak diberi tanggal.</p>
        <?php endif ?>

        <?php foreach ($daftar['hari'] as $hari) : ?>
            <div class="space-y-2" data-hari-layar="<?= esc($hari['tanggal'], 'attr') ?>">
                <h3 class="border-b border-gray-200 pb-1 text-lg font-bold text-gray-900"><?= esc($hari['label']) ?></h3>
                <ul class="grid items-start gap-3 lg:grid-cols-2">
                    <?php foreach ($hari['acara'] as $a) : ?>
                        <li class="<?= $kartu ?> space-y-2" data-acara-layar="<?= $a['id'] ?>">
                            <p class="text-sm font-semibold break-words text-gray-900">
                                <?php if ($a['jam'] !== '') : ?><span class="me-1 text-oranye-700 tabular-nums"><?= esc($a['jam']) ?></span><?php endif ?>
                                <?= esc($a['judul']) ?>
                                <?= $a['terbit'] ? komponen('lencana', ['label' => 'Hasil terbit', 'warna' => 'hijau']) : ($a['dikunci'] ? komponen('lencana', ['label' => CaraStart::label('Heat') . ' dikunci', 'warna' => 'biru']) : '') ?>
                            </p>
                            <div class="grid gap-2 sm:grid-cols-[auto_1fr] sm:items-start sm:gap-x-3" data-grup-layar="atlet">
                                <p class="text-xs font-bold uppercase tracking-wide text-gray-600 sm:min-h-11 sm:w-24 sm:pt-3.5">Daftar atlet</p>
                                <?= $deret($a['atlet']) ?>
                            </div>
                            <div class="grid gap-2 sm:grid-cols-[auto_1fr] sm:items-start sm:gap-x-3" data-grup-layar="hasil">
                                <p class="text-xs font-bold uppercase tracking-wide text-gray-600 sm:min-h-11 sm:w-24 sm:pt-3.5">Hasil</p>
                                <?= $deret($a['hasil']) ?>
                            </div>
                        </li>
                    <?php endforeach ?>
                </ul>
            </div>
        <?php endforeach ?>
    </section>

    <section id="bagian-sesi" class="scroll-mt-24 space-y-3" aria-labelledby="judul-bagian-sesi" data-bagian-layar="sesi">
        <h2 id="judul-bagian-sesi" class="<?= $judulBagian ?>"><?= ikon('calendar-clock', 'size-6 text-oranye-600') ?>Hasil per sesi</h2>
        <p class="text-sm text-gray-700">Semua hasil terbit satu sesi, satu babak per tampilan. Sesi menurut jam mulai babak: Pagi sebelum 11.00, Siang 11.00 sampai sebelum 15.00, Sore mulai 15.00.</p>
        <?php if ($daftar['sesi'] === []) : ?>
            <p class="<?= $kartu ?> text-gray-700">Tautan per sesi muncul di sini setelah babak diberi tanggal.</p>
        <?php endif ?>
        <div class="grid items-start gap-4 lg:grid-cols-2 xl:grid-cols-3">
            <?php foreach ($daftar['sesi'] as $hari) : ?>
                <div class="<?= $kartu ?> space-y-3" data-sesi-hari-layar="<?= esc($hari['tanggal'], 'attr') ?>">
                    <h3 class="text-base font-bold text-oranye-700"><?= esc($hari['label']) ?></h3>
                    <?php foreach ($hari['sesi'] as $sesi) : ?>
                        <div class="space-y-1" data-sesi-layar="<?= esc($sesi['bagian'], 'attr') ?>">
                            <p class="text-sm font-semibold text-gray-900"><?= $sesi['bagian'] === 'tanpa-jam' ? 'Jam menyusul' : 'Sesi ' . esc(mb_strtolower($sesi['label'])) ?> <span class="font-normal text-gray-600">· <?= $sesi['terbit'] ?>/<?= $sesi['babak'] ?> terbit</span></p>
                            <?= $deret($sesi['tautan']) ?>
                        </div>
                    <?php endforeach ?>
                </div>
            <?php endforeach ?>
        </div>
    </section>

    <section id="bagian-klasemen" class="scroll-mt-24 space-y-3" aria-labelledby="judul-bagian-klasemen" data-bagian-layar="klasemen">
        <h2 id="judul-bagian-klasemen" class="<?= $judulBagian ?>"><?= ikon('trophy', 'size-6 text-oranye-600') ?><?= esc($judulJuara) ?></h2>
        <div class="<?= $kartu ?>">
            <?php if ($daftar['klasemen'] === []) : ?>
                <p class="text-gray-700">Klasemen muncul di sini setelah ada hasil Final yang terbit.</p>
            <?php else : ?>
                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    <?php foreach ($daftar['klasemen'] as $k) : ?>
                        <div data-klasemen-layar="<?= esc($k['kunci'], 'attr') ?>"><?= $deret($k['tautan']) ?></div>
                    <?php endforeach ?>
                </div>
            <?php endif ?>
        </div>
    </section>

    <section id="bagian-kelompok-umur" class="scroll-mt-24 space-y-3" aria-labelledby="judul-bagian-kelompok-umur" data-bagian-layar="kelompok-umur">
        <h2 id="judul-bagian-kelompok-umur" class="<?= $judulBagian ?>"><?= ikon('users', 'size-6 text-oranye-600') ?><?= esc($judulKu) ?></h2>
        <p class="text-sm text-gray-700">Semua babak yang sudah terbit, Final paling atas, satu babak per tampilan.</p>
        <?php if ($daftar['kelompok_umur'] === []) : ?>
            <p class="<?= $kartu ?> text-gray-700">Nomor lomba belum ada.</p>
        <?php endif ?>
        <div class="grid items-start gap-4 lg:grid-cols-2 xl:grid-cols-3">
            <?php foreach ($daftar['kelompok_umur'] as $ku) : ?>
                <div class="<?= $kartu ?> space-y-2" data-kelompok-umur-layar="<?= $ku['id'] ?>">
                    <h3 class="text-base font-bold text-oranye-700"><?= esc($ku['nama']) ?> <span class="text-sm font-normal text-gray-600">· <?= $ku['terbit'] ?>/<?= count($ku['nomor']) ?> terbit</span></h3>
                    <?= $deret($ku['tautan']) ?>
                    <ul class="divide-y divide-gray-100 border-t border-gray-100">
                        <?php foreach ($ku['nomor'] as $n) : ?>
                            <li class="py-1.5" data-nomor-layar="<?= $n['id'] ?>"><?= $deret($n['tautan']) ?></li>
                        <?php endforeach ?>
                    </ul>
                </div>
            <?php endforeach ?>
        </div>
    </section>

    <section id="bagian-putar" class="scroll-mt-24 space-y-3" aria-labelledby="judul-bagian-putar" data-bagian-layar="putar">
        <h2 id="judul-bagian-putar" class="<?= $judulBagian ?>"><?= ikon('repeat', 'size-6 text-oranye-600') ?>Papan putar</h2>
        <div class="<?= $kartu ?>">
            <p class="mb-1 text-sm text-gray-700">Berganti sendiri antara hasil terbaru, juara umum, babak yang sedang berlangsung, dan jadwal berikutnya. Isi dan lamanya diatur admin.</p>
            <?= $tautan('Papan putar', 'layar/putar') ?>
        </div>
    </section>

    <p class="sr-only" role="status" aria-live="polite" data-salin-status></p>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/layar-daftar.js') ?>" defer></script>
<?= $this->endSection() ?>
