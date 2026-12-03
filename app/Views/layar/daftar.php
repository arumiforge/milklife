<?php
/**
 * Daftar tampilan videotron (`/layar`, F11-09, K173; ringkas F13-11), tata
 * letak `publik_tw`.
 *
 * Untuk operator videotron vendor: memilih satu tampilan sesuai keadaan di
 * arena, lalu membuka alamatnya di peramban videotron. Setiap tautan membuka
 * satu tampilan tetap layar penuh (`layar/<jenis>/…`) di tab baru dan tidak
 * berganti sendiri. Tiap tampilan bernomor urut (1, 2, 3, …) supaya panitia
 * dan operator bisa menyebut "tampilan nomor 12". Tombol Salin menyalin
 * alamat lengkap (`aset/js/layar-daftar.js`; tautan heat tanpa tombol Salin
 * supaya ringkas); alamatnya juga tertulis di keterangan tautan (`title`).
 *
 * Per hari, sesi Pagi dan Siang berdampingan di desktop (Sore di kolom ketiga
 * bila muat, selain itu di bawah); ponsel satu kolom. Tiap babak berisi satu
 * tampilan per heat (`layar/heat/<babak>/<n>`): daftar start setelah
 * pembagian heat dikunci, lalu hasil heat itu setelah terbit.
 *
 * @var CodeIgniter\View\View $this
 * @var string                $namaAcara
 * @var array<string, mixed>  $daftar    `TampilanVideotron::daftar()`
 */

// ikon-sprite: monitor copy calendar-clock trophy users repeat chevron-down
$kartu = 'rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut';
$no    = 0;

/**
 * Satu tautan tampilan bernomor urut: nomor dan label dalam tautan (tab
 * baru), keterangan pendek, dan tombol Salin alamat.
 */
$tautan = static function (string $label, string $alamat, string $keterangan = '', string $gaya = 'baris') use (&$no): string {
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
        // Tautan heat tanpa tombol Salin supaya ringkas; alamatnya di `title` dan menu klik kanan.
        return '<span class="inline-flex items-center rounded-lg border border-gray-200 bg-gray-50" data-tautan-layar="' . esc($alamat, 'attr') . '">'
            . '<a href="' . esc($url, 'attr') . '" target="_blank" rel="noopener" title="' . esc($url, 'attr') . '" class="inline-flex min-h-11 items-center gap-1.5 rounded-lg pe-3 text-sm focus:outline-none focus:ring-4 focus:ring-primary-300 ' . $kelasTautan . '">'
            . $nomor . esc($label) . '<span class="sr-only"> (membuka tab baru)</span></a></span>';
    }

    return '<div class="flex items-center gap-x-2" data-tautan-layar="' . esc($alamat, 'attr') . '">'
        . '<a href="' . esc($url, 'attr') . '" target="_blank" rel="noopener" title="' . esc($url, 'attr') . '" class="inline-flex min-h-11 min-w-0 items-center gap-2 rounded-lg focus:outline-none focus:ring-4 focus:ring-primary-300 ' . $kelasTautan . '">'
        . $nomor . '<span class="min-w-0 break-words">' . esc($label) . '</span><span class="sr-only"> (membuka tab baru)</span></a>'
        . ($keterangan === '' ? '' : '<span class="min-w-0 text-sm text-gray-600">' . esc($keterangan) . '</span>')
        . $salin . '</div>';
};
$judulBagian = 'flex items-center gap-2 text-xl font-bold text-primary-900';
?>
<?= $this->extend('tata_letak/publik_tw') ?>

<?= $this->section('judul') ?>Tampilan videotron – <?= esc($namaAcara) ?><?= $this->endSection() ?>

<?= $this->section('keterangan') ?>Daftar tampilan videotron per heat, sesi, klasemen, kelompok umur, dan nomor lomba.<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<section class="latar-merek border-b border-gray-200/70" aria-labelledby="judul-tampilan-videotron">
    <div class="mx-auto max-w-screen-xl px-4 py-6 sm:py-8">
        <?= view('tata_letak/_judul_editorial', ['inggris' => 'Big Screen', 'judul' => 'Tampilan videotron', 'ikon' => 'monitor', 'id' => 'judul-tampilan-videotron'], ['saveData' => false]) ?>
        <p class="mt-2 max-w-3xl text-gray-700">Pilih tampilan, lalu buka di peramban videotron. Tiap tautan terbuka di tab baru dan tidak berganti sendiri. Hasil baru masuk sendiri tanpa perlu memuat ulang.</p>
    </div>
</section>

<div class="mx-auto max-w-screen-xl space-y-6 px-4 py-6">
    <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
        <nav aria-label="Jenis tampilan" class="flex flex-wrap gap-2">
            <?php foreach (['bagian-sesi' => 'Per hari dan sesi', 'bagian-klasemen' => 'Klasemen', 'bagian-kelompok-umur' => 'Kelompok umur dan nomor lomba', 'bagian-putar' => 'Papan putar'] as $id => $label) : ?>
                <a href="#<?= $id ?>" class="inline-flex min-h-11 items-center rounded-full border border-gray-300 bg-white px-4 text-sm font-semibold text-gray-800 hover:bg-gray-50"><?= esc($label) ?></a>
            <?php endforeach ?>
        </nav>
        <details class="group rounded-2xl border border-gray-200 bg-white px-4 shadow-lembut lg:max-w-md" data-petunjuk-layar>
            <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 font-semibold text-gray-900 [&::-webkit-details-marker]:hidden">
                Cara memakai di videotron
                <?= ikon('chevron-down', 'size-5 shrink-0 text-gray-500 transition-transform group-open:rotate-180') ?>
            </summary>
            <ol class="mb-4 mt-1 list-decimal space-y-1.5 ps-5 text-sm text-gray-700">
                <li>Tekan nomor tampilan. Tampilan terbuka di tab baru.</li>
                <li>Tekan tombol <kbd class="rounded border border-gray-300 bg-gray-50 px-1.5 text-sm">F</kbd> atau tombol layar penuh di pojok kanan atas.</li>
                <li>Bila tabel tidak muat satu layar, tabel dibagi beberapa halaman. Tekan panah kanan atau kiri untuk berpindah halaman, atau tambahkan <code class="rounded bg-gray-100 px-1">?halaman=2</code> di belakang alamat.</li>
                <li>Huruf terlalu kecil atau terlalu besar? Tambahkan <code class="rounded bg-gray-100 px-1">?skala=1.3</code> (lebih besar) atau <code class="rounded bg-gray-100 px-1">?skala=0.8</code> (lebih kecil). Bisa digabung: <code class="rounded bg-gray-100 px-1">?skala=1.3&amp;halaman=2</code>.</li>
                <li>Tampilan yang belum punya data menulis kapan isinya muncul. Biarkan terbuka; isinya masuk sendiri setelah panitia mengunci heat atau menerbitkan hasil.</li>
            </ol>
        </details>
    </div>

    <section id="bagian-sesi" class="scroll-mt-24 space-y-3" aria-labelledby="judul-bagian-sesi" data-bagian-layar="sesi">
        <h2 id="judul-bagian-sesi" class="<?= $judulBagian ?>"><?= ikon('calendar-clock', 'size-6 text-oranye-600') ?>Per hari dan sesi</h2>
        <p class="text-sm text-gray-700">Sesi menurut jam mulai babak: Pagi sebelum 11.00, Siang 11.00 sampai sebelum 15.00, Sore mulai 15.00. Tampilan heat berisi daftar start setelah panitia mengunci pembagian heat, lalu hasil heat itu setelah terbit.</p>

        <?php if ($daftar['hari'] === []) : ?>
            <p class="<?= $kartu ?> text-gray-700">Jadwal pertandingan belum diisi panitia. Tampilan per sesi dan per heat muncul di sini setelah babak diberi tanggal.</p>
        <?php endif ?>

        <?php foreach ($daftar['hari'] as $hari) : ?>
            <div class="space-y-2" data-hari-layar="<?= esc($hari['tanggal'], 'attr') ?>">
                <h3 class="border-b border-gray-200 pb-1 text-lg font-bold text-gray-900"><?= esc($hari['label']) ?></h3>
                <div class="grid items-start gap-4 lg:grid-cols-2<?= count($hari['sesi']) > 2 ? ' xl:grid-cols-3' : '' ?>">
                    <?php foreach ($hari['sesi'] as $sesi) : ?>
                        <div class="<?= $kartu ?>" data-sesi-layar="<?= esc($sesi['bagian'], 'attr') ?>">
                            <h4 class="mb-2 text-base font-bold text-oranye-700"><?= $sesi['bagian'] === 'tanpa-jam' ? 'Jam menyusul' : 'Sesi ' . esc(mb_strtolower($sesi['label'])) ?></h4>
                            <?= $tautan('Semua hasil sesi ' . mb_strtolower($sesi['label']), $sesi['alamat'], $sesi['terbit'] . '/' . count($sesi['babak']) . ' terbit', 'utama') ?>
                            <ul class="mt-2 divide-y divide-gray-100 border-t border-gray-100">
                                <?php foreach ($sesi['babak'] as $b) : ?>
                                    <li class="py-2" data-babak-layar="<?= $b['id'] ?>">
                                        <p class="text-sm font-semibold break-words text-gray-900">
                                            <?php if ($b['jam'] !== '') : ?><span class="me-1 text-oranye-700 tabular-nums"><?= esc($b['jam']) ?></span><?php endif ?>
                                            <?= esc($b['nomor']) ?> · <?= esc($b['kelompok_umur']) ?> · <?= esc($b['babak']) ?>
                                            <?= $b['terbit'] ? komponen('lencana', ['label' => 'Hasil terbit', 'warna' => 'hijau']) : '' ?>
                                        </p>
                                        <?php if ($b['seri'] !== []) : ?>
                                            <div class="mt-1.5 flex flex-wrap gap-1.5">
                                                <?php foreach ($b['seri'] as $s) : ?>
                                                    <?= $tautan('Heat ' . $s, 'layar/heat/' . $b['id'] . '/' . $s, '', 'chip') ?>
                                                <?php endforeach ?>
                                            </div>
                                        <?php else : ?>
                                            <p class="text-xs text-gray-500"><?= esc($b['dikunci'] ? 'Babak ini tidak dibagi ke heat.' : 'Pembagian heat belum dikunci panitia.') ?></p>
                                        <?php endif ?>
                                    </li>
                                <?php endforeach ?>
                            </ul>
                        </div>
                    <?php endforeach ?>
                </div>
            </div>
        <?php endforeach ?>
    </section>

    <section id="bagian-klasemen" class="scroll-mt-24 space-y-3" aria-labelledby="judul-bagian-klasemen" data-bagian-layar="klasemen">
        <h2 id="judul-bagian-klasemen" class="<?= $judulBagian ?>"><?= ikon('trophy', 'size-6 text-oranye-600') ?>Klasemen juara umum</h2>
        <div class="<?= $kartu ?>">
            <?php if ($daftar['klasemen'] === []) : ?>
                <p class="text-gray-700">Klasemen muncul di sini setelah ada hasil Final yang terbit.</p>
            <?php else : ?>
                <div class="grid gap-x-4 sm:grid-cols-2 xl:grid-cols-3">
                    <?php foreach ($daftar['klasemen'] as $k) : ?>
                        <?= $tautan('Klasemen ' . $k['label'], $k['alamat']) ?>
                    <?php endforeach ?>
                </div>
            <?php endif ?>
        </div>
    </section>

    <section id="bagian-kelompok-umur" class="scroll-mt-24 space-y-3" aria-labelledby="judul-bagian-kelompok-umur" data-bagian-layar="kelompok-umur">
        <h2 id="judul-bagian-kelompok-umur" class="<?= $judulBagian ?>"><?= ikon('users', 'size-6 text-oranye-600') ?>Kelompok umur dan nomor lomba</h2>
        <p class="text-sm text-gray-700">Hasil per nomor memuat semua babak yang sudah terbit, Final paling atas.</p>
        <?php if ($daftar['kelompok_umur'] === []) : ?>
            <p class="<?= $kartu ?> text-gray-700">Nomor lomba belum ada.</p>
        <?php endif ?>
        <div class="grid items-start gap-4 lg:grid-cols-2 xl:grid-cols-3">
            <?php foreach ($daftar['kelompok_umur'] as $ku) : ?>
                <div class="<?= $kartu ?>" data-kelompok-umur-layar="<?= $ku['id'] ?>">
                    <h3 class="mb-2 text-base font-bold text-oranye-700"><?= esc($ku['nama']) ?></h3>
                    <?= $tautan('Semua hasil ' . $ku['nama'], $ku['alamat'], $ku['terbit'] . '/' . count($ku['nomor']) . ' terbit', 'utama') ?>
                    <ul class="mt-2 divide-y divide-gray-100 border-t border-gray-100">
                        <?php foreach ($ku['nomor'] as $n) : ?>
                            <li><?= $tautan($n['nama'], $n['alamat'], $n['terbit'] ? 'Terbit' : '') ?></li>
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
