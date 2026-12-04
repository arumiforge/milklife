<?php
/**
 * Halaman album foto Galeri (`/galeri/<slug>[/<id foto>]`, F15-01, K267),
 * tata letak Tailwind `publik_tw`. Pengendali: `App\Controllers\GaleriController::album()`.
 *
 * Penampil di dalam halaman (bukan layar penuh), mengikuti konsep galeri
 * foto Djarum Foundation: foto besar di panggung gelap dengan tombol
 * sebelumnya/berikutnya di kiri dan kanan, keterangan dan nomor "3 / 18" di
 * bawahnya, daftar pratinjau bergulir di kanan (di ponsel: berderet di bawah),
 * dan tombol putar otomatis, layar penuh, unduh, serta bagikan.
 *
 * Tanpa JavaScript semuanya tetap jalan sebagai tautan: setiap foto punya
 * alamat `/galeri/<slug>/<id>` yang dibuka server dengan foto itu terpilih.
 * `galeri.js` mengganti foto tanpa memuat ulang halaman, memperbarui alamat
 * (`history.replaceState`), panah kiri/kanan, geser di layar sentuh, Esc
 * menutup layar penuh, dan memuat lebih dulu foto sebelum/sesudahnya.
 *
 * @var CodeIgniter\View\View $this
 * @var string                $namaAcara
 * @var array<string, mixed>  $album
 * @var list<array{id: int, nomor: int, besar: string, kecil: string, lebar: int, tinggi: int, keterangan: string, alamat: string, unduh: string}> $foto
 * @var int                   $indeks  foto yang terpilih (mulai 0)
 * @var bool                  $dipilih alamat menyebut foto tertentu
 */

use App\Libraries\Galeri\PenyimpananGaleri;

$judul    = (string) $album['judul'];
$total    = count($foto);
$aktif    = $foto[$indeks];
$sebelum  = $foto[($indeks - 1 + $total) % $total];
$sesudah  = $foto[($indeks + 1) % $total];
$tombolNav = 'absolute top-1/2 z-10 flex size-12 -translate-y-1/2 items-center justify-center bg-gray-950/70 text-white transition hover:bg-gray-950/90 focus:outline-none focus-visible:ring-4 focus-visible:ring-white/70 sm:h-16 sm:w-12';
$tombolAlat = 'inline-flex size-11 items-center justify-center rounded-full text-gray-200 transition hover:bg-white/10 hover:text-white focus:outline-none focus-visible:ring-4 focus-visible:ring-white/60';
$data = array_map(static fn (array $f): array => [
    'id'         => $f['id'],
    'besar'      => $f['besar'],
    'kecil'      => $f['kecil'],
    'lebar'      => $f['lebar'],
    'tinggi'     => $f['tinggi'],
    'keterangan' => $f['keterangan'],
    'alamat'     => $f['alamat'],
    'unduh'      => $f['unduh'],
], $foto);
?>
<?= $this->extend('tata_letak/publik_tw') ?>

<?= $this->section('judul') ?><?= esc($judul) ?><?= $dipilih ? ' – Foto ' . ($indeks + 1) : '' ?> – Galeri <?= esc($namaAcara) ?><?= $this->endSection() ?>

<?= $this->section('keterangan') ?><?= esc($aktif['keterangan'] !== '' && $dipilih ? mb_strimwidth($aktif['keterangan'], 0, 200, '…') : ((string) $album['keterangan'] !== '' ? (string) $album['keterangan'] : $total . ' foto ' . $judul . '.')) ?><?= $this->endSection() ?>

<?= $this->section('gambar_bagikan') ?><?= esc($aktif['besar']) ?><?= $this->endSection() ?>

<?= $this->section('preload') ?>
<link rel="preload" as="image" href="<?= esc($aktif['besar'], 'attr') ?>" fetchpriority="high">
<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<?= view('tata_letak/_judul_halaman_tw', [
    'inggris' => 'Gallery',
    'judul'   => $judul,
    'ikon'    => 'images',
    'teks'    => trim(((string) $album['keterangan'] !== '' ? $album['keterangan'] . ' · ' : '') . $total . ' foto'),
    'jejak'   => [['Beranda', site_url('/')], ['Galeri', site_url('galeri')], [$judul]],
], ['saveData' => false]) ?>

<div class="mx-auto max-w-screen-xl px-4 py-6 sm:py-8">
    <section class="penampil-galeri rounded-3xl bg-gray-950 p-3 text-white shadow-lembut sm:p-4 lg:p-5" data-penampil-galeri
        aria-roledescription="carousel" aria-label="Foto <?= esc($judul, 'attr') ?>" tabindex="-1">
        <div class="grid gap-3 lg:grid-cols-[minmax(0,1fr)_13rem] lg:gap-5 xl:grid-cols-[minmax(0,1fr)_15rem]">
            <div class="flex min-w-0 flex-col">
                <div class="mb-2 flex items-center gap-1">
                    <p class="me-auto ps-1 text-sm font-semibold text-gray-300 tabular-nums" aria-live="polite" data-nomor-foto>Foto <?= $indeks + 1 ?> dari <?= $total ?></p>
                    <button type="button" class="<?= $tombolAlat ?>" data-putar aria-pressed="false" hidden>
                        <span data-ikon-putar><?= ikon('play', 'size-5') ?></span>
                        <span data-ikon-jeda hidden><?= ikon('pause', 'size-5') ?></span>
                        <span class="sr-only" data-label-putar>Putar otomatis</span>
                    </button>
                    <button type="button" class="<?= $tombolAlat ?>" data-layar-penuh aria-pressed="false" hidden>
                        <span data-ikon-perbesar><?= ikon('maximize', 'size-5') ?></span>
                        <span data-ikon-perkecil hidden><?= ikon('minimize', 'size-5') ?></span>
                        <span class="sr-only" data-label-layar>Layar penuh</span>
                    </button>
                    <a href="<?= esc($aktif['unduh'], 'attr') ?>" class="<?= $tombolAlat ?>" data-unduh-foto download>
                        <?= ikon('download', 'size-5') ?><span class="sr-only">Unduh foto ini</span>
                    </a>
                    <button type="button" class="<?= $tombolAlat ?>" data-bagikan-foto hidden>
                        <?= ikon('share-2', 'size-5') ?><span class="sr-only">Bagikan foto ini</span>
                    </button>
                </div>

                <div class="panggung-galeri relative flex aspect-[4/3] items-center justify-center overflow-hidden rounded-xl bg-black sm:aspect-[3/2]" data-panggung>
                    <img src="<?= esc($aktif['besar'], 'attr') ?>" srcset="<?= esc($aktif['kecil'] . ' ' . PenyimpananGaleri::UKURAN['kecil'] . 'w, ' . $aktif['besar'] . ' ' . PenyimpananGaleri::UKURAN['besar'] . 'w', 'attr') ?>"
                        sizes="(min-width: 1280px) 960px, (min-width: 1024px) 70vw, 100vw"
                        width="<?= $aktif['lebar'] ?>" height="<?= $aktif['tinggi'] ?>" alt="<?= esc($aktif['keterangan'] !== '' ? $aktif['keterangan'] : 'Foto ' . ($indeks + 1) . ' dari ' . $total . ', ' . $judul, 'attr') ?>"
                        class="max-h-full max-w-full object-contain transition-opacity duration-200 motion-reduce:transition-none" decoding="async" fetchpriority="high" data-foto-besar>
                    <?php if ($total > 1) : ?>
                        <a href="<?= esc($sebelum['alamat'], 'attr') ?>" class="<?= $tombolNav ?> start-0 rounded-e-lg" data-sebelumnya rel="prev">
                            <?= ikon('chevron-left', 'size-8') ?><span class="sr-only">Foto sebelumnya</span>
                        </a>
                        <a href="<?= esc($sesudah['alamat'], 'attr') ?>" class="<?= $tombolNav ?> end-0 rounded-s-lg" data-berikutnya rel="next">
                            <?= ikon('chevron-right', 'size-8') ?><span class="sr-only">Foto berikutnya</span>
                        </a>
                    <?php endif ?>
                </div>

                <div class="keterangan-galeri flex min-h-20 flex-col items-center justify-start gap-2 px-2 pt-4 text-center">
                    <p class="max-w-3xl text-sm leading-relaxed whitespace-pre-line text-gray-100 sm:text-base" data-keterangan-foto<?= $aktif['keterangan'] === '' ? ' hidden' : '' ?>><?= esc($aktif['keterangan']) ?></p>
                    <p class="text-sm font-medium text-gray-400 tabular-nums" aria-hidden="true" data-hitungan><?= $indeks + 1 ?> / <?= $total ?></p>
                    <p class="sr-only" role="status" data-pesan-penampil></p>
                </div>
            </div>

            <nav class="relative min-w-0" aria-label="Daftar foto">
                <ol class="daftar-pratinjau-galeri flex snap-x gap-2 overflow-x-auto pb-1 lg:absolute lg:inset-0 lg:snap-y lg:flex-col lg:overflow-x-hidden lg:overflow-y-auto lg:pe-1 lg:pb-0" data-daftar-pratinjau>
                    <?php foreach ($foto as $i => $f) : ?>
                        <li class="shrink-0 snap-start lg:shrink">
                            <a href="<?= esc($f['alamat'], 'attr') ?>" data-pratinjau="<?= $i ?>"<?= $i === $indeks ? ' aria-current="true"' : '' ?>
                                class="pratinjau-galeri relative block w-24 overflow-hidden rounded-lg border-2 opacity-70 transition hover:opacity-100 focus:outline-none focus-visible:ring-4 focus-visible:ring-white/70 sm:w-28 lg:w-full aria-[current=true]:border-white aria-[current=true]:opacity-100 border-transparent">
                                <img src="<?= esc($f['kecil'], 'attr') ?>" alt="" width="480" height="320" class="aspect-[3/2] w-full object-cover" loading="<?= abs($i - $indeks) < 8 ? 'eager' : 'lazy' ?>" decoding="async">
                                <span class="sr-only">Foto <?= $i + 1 ?><?= $f['keterangan'] !== '' ? ': ' . esc(mb_strimwidth($f['keterangan'], 0, 80, '…')) : '' ?></span>
                            </a>
                        </li>
                    <?php endforeach ?>
                </ol>
            </nav>
        </div>
    </section>

    <p class="mt-4 text-sm text-gray-600">
        <a href="<?= site_url('galeri') ?>" class="inline-flex min-h-11 items-center gap-1.5 font-semibold text-primary-700 hover:underline"><?= ikon('arrow-left', 'size-4') ?> Semua album</a>
    </p>
    <script type="application/json" id="data-galeri"><?= json_encode(['judul' => $judul, 'indeks' => $indeks, 'foto' => $data], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/galeri.js') ?>"></script>
<?= $this->endSection() ?>
