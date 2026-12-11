<?php
/**
 * Halaman publik hasil lomba (F8-04, K124), tata letak baru `publik_tw`
 * (F9-03): nomor yang sudah diterbitkan admin per kelompok umur, dengan
 * juara I–III dari babak Final. Tombol Hasil Lengkap membuka semua hasil
 * bergaya lembar resmi (F15-16); tombol Rekap juara membuka juara 1–3 per
 * kelompok (F17-47, K375). Pengendali: `App\Controllers\HasilController::index()`.
 *
 * Ringkas di ponsel (F15-32, K303 butir 2, 8, 9; `aset/js/hasil-publik.js`):
 * - Strip **Terbaru**: paling banyak 6 nomor yang terakhir terbit, urut waktu
 *   terbit (`HasilLomba::terbaru()`), tanpa jam terbit (F17-33, K359).
 * - Chip KU lengket di bawah kepala halaman, melompat ke `#hasil-ku-<id>`
 *   dan membuka bagiannya.
 * - Tiap KU dalam `<details>`: terbuka di desktop; di ponsel hanya KU
 *   pertama (atau KU di alamat `#hasil-ku-<id>`) yang terbuka.
 * - Satu tautan per kartu: judul nomor menaut dan kliknya melebar ke seluruh
 *   kartu; "Lihat semua babak" hanya teks penunjuk.
 * - Kartu ajakan pasang aplikasi dihapus (K300 butir 3).
 * - Per KU kartu dipisah (F17-24, K349): **Sudah ada juara**, **Juara belum
 *   ditetapkan** (baru Penyisihan atau Semi final yang terbit), lalu **Tidak
 *   dilombakan**. Nomor komponen Trilomba tidak tampil; juaranya diumumkan
 *   lewat Trilomba gabungan (`HasilLomba::tanpaKomponen()`).
 * - Ringkas (F17-33, K359): tanpa angka dalam kurung di judul KU dan
 *   kelompok kartu, juara berkolom peringkat (angka) | nama dengan sekolah
 *   di bawahnya | prestasi (K404, `hasil/_juara_kartu`), garis kartu abu
 *   tipis, tombol tanpa ikon.
 * - Alamat bersih (F15-41, K307 butir 4): `hasil/ku-10` membuka halaman ini
 *   dengan bagian KU itu sebagai tujuan (`data-tujuan-awal`, dibuka dan
 *   digulir skrip). Chip tetap tautan `#hasil-ku-<id>` tanpa skrip; dengan
 *   skrip alamat peramban menjadi `hasil/ku-10` (`data-jalur`), juga saat
 *   halaman dibuka dari jangkar lama `hasil#hasil-ku-<id>`.
 *
 * @var CodeIgniter\View\View $this
 * @var string                $namaAcara
 * @var list<array{id: int, nama: string, nomor: list<array<string, mixed>>}> $kelompokUmur `HasilLomba::daftarNomor(true)`
 * @var array<int, list<array<string, mixed>>> $juara id nomor => juara (`HasilLomba::juara(true)`)
 * @var list<array<string, mixed>> $terbaru `HasilLomba::terbaru()`
 * @var array<int, string>         $jalurKu id KU => penggal alamat bersih (`HasilController::penggalKu()`)
 * @var int|null                   $tujuan  id KU dari alamat `hasil/ku-10`, atau null
 */
use App\Libraries\Istilah;

// Kartu per KU dipisah (F17-24, K349): sudah ada juara, juara belum ditetapkan
// (baru babak awal yang terbit), lalu nomor yang tidak dilombakan.
$kelompokKartu = static function (array $nomor) use ($juara): array {
    $hasil = ['juara' => [], 'belum' => [], 'batal' => []];

    foreach ($nomor as $n) {
        $hasil[! $n['dilombakan'] ? 'batal' : (($juara[$n['id']] ?? []) === [] ? 'belum' : 'juara')][] = $n;
    }

    return $hasil;
};
$judulKelompok = [
    'juara' => ['Sudah ada juara', ikon('medal', 'size-5 shrink-0 text-yellow-600')],
    'belum' => ['Juara belum ditetapkan', ikon('hourglass', 'size-5 shrink-0 text-gray-500')],
    'batal' => ['Tidak dilombakan', ikon('circle-slash', 'size-5 shrink-0 text-gray-500')],
];

?>
<?= $this->extend('tata_letak/publik_tw') ?>

<?= $this->section('judul') ?>Hasil Lomba – <?= esc($namaAcara) ?><?= $this->endSection() ?>

<?= $this->section('keterangan') ?>Hasil resmi lomba per kelompok umur dan nomor lomba yang sudah diterbitkan panitia.<?= $this->endSection() ?>

<?= $this->section('kepala') ?>
    <link rel="canonical" href="<?= esc(current_url(), 'attr') ?>" data-kanonis>
<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<?= view('tata_letak/_judul_halaman_tw', [
    'inggris' => 'Results',
    'judul' => 'Hasil lomba',
    'ikon'  => 'trophy',
    'gambar' => 'judul/hasil.webp',
    'jejak' => [['Beranda', site_url('/')], ['Hasil']],
    // Hasil Lengkap bergaya lembar resmi (F15-16) di samping klasemen.
    'aksi'  => $kelompokUmur === [] ? null : komponen('tombol', ['label' => 'Hasil Lengkap', 'href' => site_url('hasil/lengkap'), 'varian' => 'kedua', 'ikon' => 'file-text', 'atribut' => ['data-tautan-hasil-lengkap' => true]])
        . komponen('tombol', ['label' => 'Lihat klasemen sekolah', 'href' => site_url('hasil/klasemen'), 'varian' => 'kedua', 'ikon' => 'award', 'atribut' => ['data-tautan-klasemen' => true]])
        // Rekap juara 1–3 per kelompok (F17-47, K375).
        . komponen('tombol', ['label' => 'Rekap juara', 'href' => site_url('hasil/rekap-juara'), 'varian' => 'kedua', 'ikon' => 'medal', 'atribut' => ['data-tautan-rekap-juara' => true]]),
], ['saveData' => false]) ?>

<div class="mx-auto max-w-screen-xl space-y-8 px-4 py-8 sm:py-10" data-hasil-publik>
    <?php if ($kelompokUmur === []) : ?>
        <div id="hasil-kosong">
            <?= komponen('kosong', [
                'gambar' => 'gambar/keadaan/kosong-hasil.webp',
                'ikon'   => 'hourglass',
                'judul'  => 'Hasil belum diterbitkan',
                'aksi'   => komponen('tombol', ['label' => 'Ke halaman depan', 'href' => site_url('/'), 'varian' => 'kedua', 'ikon' => 'arrow-left']),
            ]) ?>
        </div>
    <?php endif ?>

    <?php if ($terbaru !== []) : ?>
        <?php // Strip Terbaru: nomor yang terakhir terbit, urut waktu terbit (K303 butir 2). ?>
        <section aria-labelledby="judul-hasil-terbaru" data-hasil-terbaru>
            <h2 class="flex items-center gap-2 text-xl font-extrabold text-primary-900" id="judul-hasil-terbaru"><?= ikon('sparkles', 'size-5 text-oranye-600') ?>Terbaru</h2>
            <ol class="-mx-4 mt-3 flex snap-x gap-3 overflow-x-auto px-4 pb-2 md:mx-0 md:grid md:grid-cols-3 md:overflow-visible md:px-0 md:pb-0">
                <?php foreach ($terbaru as $t) : ?>
                    <?php $t = Istilah::nomor($t); $juaraSatu = $juara[$t['id']][0] ?? null; ?>
                    <li class="relative w-64 shrink-0 snap-start md:w-auto" data-terbaru="<?= (int) $t['id'] ?>">
                        <a href="<?= site_url('hasil/' . $t['id']) ?>" class="flex h-full min-h-11 flex-col rounded-xl border border-gray-200 bg-white p-4 shadow-lembut hover:bg-gray-50 focus:outline-none focus:ring-4 focus:ring-primary-300">
                            <span class="text-xs font-semibold text-gray-600"><?= esc(Istilah::kelompokUmur((string) $t['kelompok_umur'])) ?></span>
                            <span class="mt-1 font-bold break-words text-primary-800"><?= esc($t['nama']) ?></span>
                            <?php if ($juaraSatu !== null) : ?>
                                <span class="mt-1 flex gap-2 text-sm text-gray-700" data-juara-satu><span class="font-bold tabular-nums text-gray-900"><span class="sr-only">Juara </span>1</span><span class="min-w-0 break-words"><?= esc($juaraSatu['nama']) ?></span></span>
                            <?php endif ?>
                        </a>
                    </li>
                <?php endforeach ?>
            </ol>
        </section>
    <?php endif ?>

    <?php if (count($kelompokUmur) > 1) : ?>
        <?php // Chip KU lengket di bawah kepala halaman (K303 butir 2); skrip membuka bagian tujuannya. ?>
        <nav class="chip-ku-lengket -mx-4 border-b border-gray-200 bg-gray-50/95 px-4 py-2 backdrop-blur" aria-label="Lompat ke kelompok umur" data-chip-ku>
            <ul class="flex gap-2 overflow-x-auto">
                <?php foreach ($kelompokUmur as $ku) : ?>
                    <li class="shrink-0"><a href="#hasil-ku-<?= $ku['id'] ?>" class="inline-flex min-h-11 items-center rounded-full border border-gray-300 bg-white px-4 text-sm font-semibold whitespace-nowrap text-gray-800 hover:border-gray-400 hover:bg-gray-100" data-chip-ke="hasil-ku-<?= $ku['id'] ?>" data-jalur="<?= esc(site_url('hasil/' . $jalurKu[$ku['id']]), 'attr') ?>"><?= esc(Istilah::kelompokUmur($ku['nama'])) ?></a></li>
                <?php endforeach ?>
            </ul>
        </nav>
    <?php endif ?>

    <?php foreach ($kelompokUmur as $i => $ku) : ?>
        <details class="group sasaran-jangkar" id="hasil-ku-<?= $ku['id'] ?>" open data-hasil-ku="<?= $ku['id'] ?>" data-jalur="<?= esc(site_url('hasil/' . $jalurKu[$ku['id']]), 'attr') ?>"<?= $i === 0 ? '' : ' data-lipat-ponsel' ?><?= $tujuan === $ku['id'] ? ' data-tujuan-awal' : '' ?>>
            <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 rounded-xl py-1 [&::-webkit-details-marker]:hidden">
                <h2 class="text-2xl font-extrabold text-primary-900"><?= esc(Istilah::kelompokUmur($ku['nama'])) ?></h2>
                <?= ikon('chevron-down', 'size-6 shrink-0 text-gray-600 transition-transform group-open:rotate-180') ?>
            </summary>
            <?php // Dipisah: sudah ada juara, juara belum ditetapkan, dan tidak dilombakan (F17-24, K349). ?>
            <?php foreach ($kelompokKartu($ku['nomor']) as $kelompok => $daftarKartu) : ?>
                <?php if ($daftarKartu === []) {
                    continue;
                } ?>
                <section class="mt-4" aria-labelledby="judul-<?= $kelompok ?>-<?= $ku['id'] ?>" data-kelompok-hasil="<?= $kelompok ?>">
                    <h3 class="flex items-center gap-2 text-base font-bold text-gray-800" id="judul-<?= $kelompok ?>-<?= $ku['id'] ?>"><?= $judulKelompok[$kelompok][1] ?><?= esc($judulKelompok[$kelompok][0]) ?></h3>
                    <ul class="mt-3 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                        <?php foreach ($daftarKartu as $n) : ?>
                            <?php $n = Istilah::nomor($n); // nama nomor dengan label Putra/Putri/Mix (F15-13) ?>
                            <?php // Satu tautan per kartu: tautan judul melebar ke seluruh kartu (after:inset-0). ?>
                            <li class="relative flex flex-col rounded-2xl border p-5 shadow-lembut focus-within:ring-4 focus-within:ring-primary-300 hover:border-gray-300 <?= $kelompok === 'juara' ? 'border-gray-200 bg-white' : 'border-gray-200 bg-gray-50' ?>" data-hasil-nomor="<?= (int) $n['id'] ?>">
                                <h4 class="text-lg font-bold"><a class="inline-flex min-h-11 items-center break-words text-primary-800 after:absolute after:inset-0 after:rounded-2xl focus:outline-none" href="<?= site_url('hasil/' . $n['id']) ?>" data-tautan-kartu><?= esc($n['nama']) ?></a></h4>
                                <?php if (! $n['dilombakan']) : ?>
                                    <?php // Nomor yang tidak dilombakan (F11-03). ?>
                                    <p class="mt-2 text-sm text-gray-700" data-tidak-dilombakan><?= esc($n['keterangan']) ?></p>
                                <?php elseif (($juara[$n['id']] ?? []) === []) : ?>
                                    <p class="mt-2 text-sm text-gray-600">Juara belum ditetapkan.</p>
                                <?php else : ?>
                                    <?= view('hasil/_juara_kartu', ['juara' => $juara[$n['id']], 'beregu' => $n['jenis'] === 'beregu'], ['saveData' => false]) ?>
                                <?php endif ?>
                                <?php if ($n['dilombakan']) : ?>
                                    <span class="mt-auto inline-flex items-center gap-1 pt-3 text-sm font-semibold text-primary-700" aria-hidden="true">Lihat semua babak<?= ikon('arrow-right', 'size-4') ?></span>
                                <?php endif ?>
                            </li>
                        <?php endforeach ?>
                    </ul>
                </section>
            <?php endforeach ?>
        </details>
    <?php endforeach ?>

    <?php if (App\Libraries\Hasil\Rekor::tampil()) : ?>
        <?php // Rekor kejuaraan (F11-06), bila halamannya dinyalakan. ?>
        <p data-tautan-rekor><a href="<?= site_url('rekor') ?>" class="inline-flex min-h-11 items-center gap-1 font-semibold text-primary-700 hover:underline">Lihat rekor kejuaraan<?= ikon('arrow-right', 'size-4') ?></a></p>
    <?php endif ?>

</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/hasil-publik.js') ?>"></script>
<?= $this->endSection() ?>
