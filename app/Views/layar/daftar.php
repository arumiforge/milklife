<?php
/**
 * Daftar tampilan videotron (`/layar`, F11-09, K173; ringkas F13-11; seperti
 * slide F15-19, K280; ringkas untuk operator F15-28, K301), tata letak `publik_tw`.
 *
 * Untuk operator videotron vendor: memilih hari, mencari acara, lalu menekan
 * tombol slide yang dibutuhkan. **Satu tombol satu tampilan**
 * (`layar/<jenis>/…/<halaman>`), paling banyak delapan baris, dibuka di tab
 * baru dan tidak berganti sendiri. Tabel yang lebih panjang dibagi beberapa
 * tampilan dan setiap halaman punya tombolnya sendiri ("1/4", "2/4", …);
 * tabel satu halaman tanpa nomor halaman.
 * Semua tombol selalu ada, juga sebelum heat dikunci atau hasil terbit.
 *
 * Tiap tampilan bernomor urut (1, 2, 3, …) supaya panitia dan operator bisa
 * menyebut "tampilan nomor 12"; urutan nomor sama dengan sebelum F15-28.
 * Tombol Salin (ikon) menyalin alamat lengkap (`aset/js/layar-daftar.js`);
 * alamatnya juga tertulis di keterangan tombol (`title`).
 *
 * Per hari dan acara (K301): tab hari (`#hari-<tanggal>` atau `?hari=`),
 * kotak Cari acara, tombol Sekarang, dan satu acara satu baris: jam, kode,
 * nomor, KU, babak, lalu kelompok **Daftar atlet** dan **Hasil**, berkolom
 * rapi dengan judul kolom di layar lebar dan keadaan Terbit/Dikunci berupa
 * teks abu (F17-33, K359). Satu halaman tanpa "1/1"; babak satu heat cukup
 * tombol "Hasil", lebih dari satu heat "Gabungan". Tab
 * bawaan: `?hari=` bila ada, hari ini selama hari lomba, selain itu hari
 * pertama. Tanpa JavaScript semua hari tampil bersusun dan tab menjadi
 * tautan lompat; kotak cari, Sekarang, Pratinjau, dan Salin tersembunyi.
 *
 * Pratinjau (F15-23; hanya saat diminta sejak K301): HTML ini tidak berisi
 * `iframe`. Tombol Pratinjau per acara membuat gambar kecil semua slide acara
 * itu di `[data-pratinjau-tempat]`; rasio dari Pengaturan > Videotron
 * (`data-aspek`, `data-lebar`). Satu acara terbuka sekaligus.
 *
 * Urutan: per hari (urut tanggal), acara urut jam lalu kode (K284); lalu
 * hasil per sesi (dengan tautan "Semua hasil hari ini, berganti sendiri",
 * F17-06, K335), klasemen, kelompok umur dan nomor lomba, dan papan putar,
 * dengan tombol ringkas yang sama.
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
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Istilah;
use CodeIgniter\I18n\Time;

// ikon-sprite: monitor copy calendar-days calendar-clock trophy users repeat chevron-down search x
$kartu = 'rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut';
$no    = 0;
// Lebar dan rasio gambar kecil pratinjau mengikuti rasio slide (K296 butir 7);
// dipakai `layar-daftar.js` lewat `data-lebar` dan `data-aspek`.
[$lebarPratinjau, $aspekPratinjau] = match ($rasio ?? '16:9') {
    '4:3'   => ['w-36', 'aspect-[4/3]'],
    '21:9'  => ['w-52', 'aspect-[21/9]'],
    '32:9'  => ['w-64', 'aspect-[32/9]'],
    '9:16'  => ['w-24', 'aspect-[9/16]'],
    default => ['w-44', 'aspect-video'],
};

/**
 * Satu tombol tampilan bernomor urut (tab baru) dengan tombol Salin alamat
 * (ikon). `$awalan` dibuang dari label yang tampil supaya ringkas ("Daftar
 * atlet 1/3" menjadi "1/3") tetapi tetap dibaca pembaca layar.
 */
$tautan = static function (string $label, string $alamat, string $awalan = '') use (&$no): string {
    $url = site_url($alamat);
    $no++;
    $pendek = $label;
    $sisip  = '';

    if ($awalan !== '' && str_starts_with($label, $awalan) && mb_strlen($label) > mb_strlen($awalan)) {
        $pendek = ltrim(mb_substr($label, mb_strlen($awalan)));
        $pendek = mb_strtoupper(mb_substr($pendek, 0, 1)) . mb_substr($pendek, 1);
        $sisip  = '<span class="sr-only">' . esc(rtrim($awalan)) . ' </span>';
    }

    return '<span class="layar-tombol" data-tautan-layar="' . esc($alamat, 'attr') . '" data-label-penuh="' . esc($label, 'attr') . '">'
        . '<a href="' . esc($url, 'attr') . '" target="_blank" rel="noopener" title="' . esc($url, 'attr') . '" class="layar-tombol-buka">'
        . '<span class="layar-nomor" data-nomor-tampilan>' . $no . '</span>'
        . $sisip . '<span data-label-tautan>' . esc($pendek) . '</span><span class="sr-only"> (membuka tab baru)</span></a>'
        . '<button type="button" class="layar-tombol-salin hidden" data-salin-alamat="' . esc($url, 'attr') . '" title="Salin alamat">'
        . ikon('copy', 'size-4') . '<span class="sr-only">Salin</span><span class="sr-only"> alamat tampilan ' . $no . ', ' . esc($label) . '</span></button></span>';
};
$judulBagian = 'flex items-center gap-2 text-xl font-bold text-primary-900';
$judulKu     = Istilah::web('kelompok_umur') . ' dan nomor lomba';
$judulJuara  = 'Klasemen ' . mb_strtolower(Istilah::web('juara_umum'));

/**
 * Deret tombol ringkas satu kelompok, misalnya semua halaman Daftar atlet
 * satu acara (`$grup` `atlet` atau `hasil`).
 *
 * @param list<array{label: string, alamat: string}> $daftarTautan
 */
$deret = static function (array $daftarTautan, string $grup = '') use ($tautan): string {
    $html = '';

    foreach ($daftarTautan as $t) {
        // Label ringkas di baris acara (K301 butir 3): "Daftar atlet 1/3" menjadi
        // "1/3", "Hasil gabungan 1/3" menjadi "Gabungan 1/3"; "Hasil heat 1" tetap.
        $awalan = match (true) {
            $grup === 'atlet'                                                => 'Daftar atlet ',
            $grup === 'hasil' && str_starts_with($t['label'], 'Hasil gabungan') => 'Hasil ',
            default                                                          => '',
        };
        $html .= $tautan($t['label'], $t['alamat'], $awalan);
    }

    return $html;
};

// Tab hari (K301 butir 1): `?hari=` bila sah, hari ini selama hari lomba, selain itu hari pertama.
$tanggalHari = array_column($daftar['hari'], 'tanggal');
$hariIni     = Time::now(config('App')->appTimezone)->format('Y-m-d');
$hariDiminta = service('request')->getGet('hari');
$hariBawaan  = match (true) {
    is_string($hariDiminta) && in_array($hariDiminta, $tanggalHari, true) => $hariDiminta,
    in_array($hariIni, $tanggalHari, true)                                  => $hariIni,
    default                                                                  => $tanggalHari[0] ?? '',
};
$labelTab = static function (string $tanggal): array {
    $bagian = explode(', ', JadwalPertandingan::namaHari($tanggal), 2);
    $tgl    = explode(' ', $bagian[1] ?? '');

    return [mb_substr($bagian[0], 0, 3), ($tgl[0] ?? '') . ' ' . mb_substr($tgl[1] ?? '', 0, 3)];
};
?>
<?= $this->extend('tata_letak/publik_tw') ?>

<?= $this->section('judul') ?>Tampilan videotron – <?= esc($namaAcara) ?><?= $this->endSection() ?>

<?= $this->section('keterangan') ?>Daftar tampilan videotron per hari dan acara (daftar atlet dan hasil), sesi, klasemen, kelompok umur, dan nomor lomba.<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<?php // Pita judul bersama (K247 butir 3, F14-10). ?>
<?= view('tata_letak/_judul_halaman_tw', [
    'inggris' => 'Big Screen',
    'judul'   => 'Tampilan videotron',
    'ikon'    => 'monitor',
    'id'      => 'judul-tampilan-videotron',
    'teks'    => 'Pilih hari, cari acaranya, lalu tekan tombol Daftar atlet sebelum lomba atau Hasil setelah lomba. Satu tombol satu slide: terbuka di tab baru, tidak berganti sendiri, dan isinya masuk sendiri tanpa memuat ulang.',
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
                <li>Pilih hari di tab. Cari acaranya menurut jam, atau ketik kode, nomor lomba, KU, atau putra/putri di kotak <strong>Cari acara</strong>. Pada hari lomba, tombol <strong>Sekarang</strong> membawa Anda ke acara yang sedang berjalan.</li>
                <li>Sebelum lomba, tekan tombol di <strong>Daftar atlet</strong>. Setelah lomba, tekan tombol di <strong>Hasil</strong>. Satu tombol berisi satu slide dengan 8 baris. Daftar yang lebih panjang punya beberapa tombol, misalnya <strong>1/4</strong> sampai <strong>4/4</strong>. Slide tidak berganti sendiri.</li>
                <li>Ingin melihat isi slide dulu? Tekan <strong>Pratinjau</strong> di baris acara. Gambar kecil slide acara itu muncul di bawahnya. Tekan <strong>Tutup</strong> bila sudah.</li>
                <li>Slide terbuka di tab baru. Tekan tombol <kbd class="rounded border border-gray-300 bg-gray-50 px-1.5 text-sm">F</kbd> atau tombol layar penuh di pojok kanan atas. <?= ($rasio ?? '16:9') === 'penuh' ? 'Slide memenuhi layar.' : 'Slide selalu berbentuk ' . esc($rasio ?? '16:9') . ' di tengah layar; sisa layar hitam.' ?></li>
                <li>Semua tombol sudah bisa dibuka sebelum datanya ada. Slide menulis "Daftar atlet belum ada" atau "Hasil belum ada". Biarkan terbuka; isinya masuk sendiri setelah panitia mengunci heat atau menerbitkan hasil.</li>
                <li>Bentuk slide tidak cocok dengan layar? Tambahkan <code class="rounded bg-gray-100 px-1">?rasio=4:3</code>, <code class="rounded bg-gray-100 px-1">?rasio=32:9</code>, <code class="rounded bg-gray-100 px-1">?rasio=9:16</code>, atau <code class="rounded bg-gray-100 px-1">?rasio=penuh</code> di belakang alamat. Huruf terlalu kecil atau terlalu besar? Tambahkan <code class="rounded bg-gray-100 px-1">?skala=1.2</code> atau <code class="rounded bg-gray-100 px-1">?skala=0.9</code>.</li>
            </ol>
        </details>
    </div>

    <section id="bagian-acara" class="scroll-mt-24 space-y-3" aria-labelledby="judul-bagian-acara" data-bagian-layar="acara" data-daftar-hari data-hari-bawaan="<?= esc($hariBawaan, 'attr') ?>" data-lebar="<?= $lebarPratinjau ?>" data-aspek="<?= $aspekPratinjau ?>">
        <h2 id="judul-bagian-acara" class="<?= $judulBagian ?>"><?= ikon('calendar-days', 'size-6 text-oranye-600') ?>Per hari dan acara</h2>
        <p class="text-sm text-gray-700">Satu baris satu acara, urut jam lalu kode. Daftar atlet tampil setelah panitia mengunci daftar heat. Hasil tampil setelah panitia menerbitkannya. Gabungan berisi peringkat semua heat.</p>

        <?php if ($daftar['hari'] === []) : ?>
            <p class="<?= $kartu ?> text-gray-700">Jadwal pertandingan belum diisi panitia. Tautan per acara muncul di sini setelah babak diberi tanggal.</p>
        <?php else : ?>
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <nav aria-label="Pilih hari" data-tab-hari-layar>
                    <ul class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1 sm:mx-0 sm:flex-wrap sm:overflow-visible sm:px-0 sm:pb-0">
                        <?php foreach ($tanggalHari as $h) : ?>
                            <?php [$hariSingkat, $tanggalSingkat] = $labelTab($h); ?>
                            <li class="min-w-18 flex-1 sm:min-w-0 sm:flex-none">
                                <a href="#hari-<?= esc($h, 'attr') ?>" class="relative flex min-h-11 flex-col items-center justify-center rounded-2xl border border-gray-300 bg-white px-2 py-1.5 text-center leading-tight whitespace-nowrap text-gray-800 hover:bg-gray-50 aria-[current=true]:border-primary-700 aria-[current=true]:bg-primary-700 aria-[current=true]:text-white sm:inline-flex sm:flex-row sm:gap-1 sm:rounded-full sm:px-4 sm:py-0 sm:text-sm sm:font-semibold"<?= $h === $hariBawaan ? ' aria-current="true"' : '' ?> data-hari="<?= esc($h, 'attr') ?>">
                                    <span aria-hidden="true" class="text-xs font-medium sm:text-sm sm:font-semibold"><?= esc($hariSingkat) ?><span class="hidden sm:inline">,</span></span>
                                    <span aria-hidden="true" class="text-sm font-bold sm:font-semibold"><?= esc($tanggalSingkat) ?></span>
                                    <span class="sr-only"><?= esc(JadwalPertandingan::namaHari($h)) ?></span>
                                </a>
                            </li>
                        <?php endforeach ?>
                    </ul>
                </nav>
                <?php // Cari dan Sekarang hanya dengan JavaScript (`layar-daftar.js` membuka `hidden`). ?>
                <div class="flex items-center gap-2" hidden data-alat-cari>
                    <div class="relative min-w-0 flex-1 lg:w-96 lg:flex-none">
                        <label for="cari-acara-layar" class="sr-only">Cari acara</label>
                        <?= ikon('search', 'pointer-events-none absolute start-3 top-1/2 size-5 -translate-y-1/2 text-gray-500') ?>
                        <input type="search" id="cari-acara-layar" class="block min-h-11 w-full rounded-lg border border-gray-300 bg-white ps-10 pe-3 text-sm text-gray-900 focus:border-primary-500 focus:ring-primary-500" placeholder="Cari acara: kode, nomor, KU, putra/putri" autocomplete="off" data-cari-acara>
                    </div>
                    <button type="button" class="inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-lg bg-oranye-600 px-4 text-sm font-bold text-white hover:bg-oranye-700 focus:outline-none focus:ring-4 focus:ring-oranye-300" hidden data-sekarang>Sekarang</button>
                </div>
            </div>
            <p class="text-sm font-semibold text-gray-700 empty:hidden" role="status" aria-live="polite" data-cari-status></p>
            <p class="<?= $kartu ?> text-gray-700" hidden data-cari-kosong>Tidak ada acara yang cocok.</p>
        <?php endif ?>

        <?php foreach ($daftar['hari'] as $hari) : ?>
            <div id="hari-<?= esc($hari['tanggal'], 'attr') ?>" class="layar-hari scroll-mt-24 space-y-2" data-hari-layar="<?= esc($hari['tanggal'], 'attr') ?>"<?= $hari['tanggal'] === $hariBawaan ? ' data-hari-aktif' : '' ?>>
                <h3 class="text-lg font-bold text-gray-900"><?= esc($hari['label']) ?></h3>
                <?php // Daftar berkolom (F17-33, K359): judul kolom di layar lebar, di ponsel tiap kelompok berlabel. ?>
                <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-lembut">
                <div class="layar-baris layar-kepala-kolom" aria-hidden="true">
                    <span>Jam</span><span>Kode</span><span>Acara</span><span>Daftar atlet</span><span>Hasil</span><span></span>
                </div>
                <ul class="divide-y divide-gray-100">
                    <?php foreach ($hari['acara'] as $a) : ?>
                        <?php
                        $kode  = $a['kode'] ?? '';
                        $nomor = $a['nomor'] ?? $a['judul'];
                        $sisa  = implode(' · ', array_filter([$a['ku'] ?? '', $a['babak'] ?? ''], static fn (string $t): bool => $t !== ''));
                        $cari  = mb_strtolower($a['judul']);
                        ?>
                        <li class="layar-acara scroll-mt-28 px-3 py-2" data-acara-layar="<?= $a['id'] ?>" data-jam="<?= esc($a['jam'], 'attr') ?>" data-cari="<?= esc($cari, 'attr') ?>" tabindex="-1">
                            <div class="layar-baris">
                                <span class="layar-jam tabular-nums"><?= $a['jam'] === '' ? '–' : esc($a['jam']) ?></span>
                                <span class="layar-kode tabular-nums"><?= $kode === '' ? '' : esc($kode) ?></span>
                                <p class="layar-nama-acara" data-judul-acara>
                                    <span class="font-semibold"><?= esc($nomor) ?></span><?= $sisa === '' ? '' : ' · ' . esc($sisa) ?>
                                    <?php // Keadaan berupa teks abu, tanpa lencana berwarna (F17-33, K359). ?>
                                    <?php if ($a['terbit'] || $a['dikunci']) : ?><span class="block text-xs font-semibold text-gray-600" data-keadaan-acara title="<?= $a['terbit'] ? '' : esc(CaraStart::label('Heat') . ' dikunci', 'attr') ?>"><?= $a['terbit'] ? 'Terbit' : 'Dikunci' ?></span><?php endif ?>
                                </p>
                                <div class="layar-grup layar-kolom" data-grup-layar="atlet">
                                    <span class="layar-label-grup">Daftar atlet</span>
                                    <?= $deret($a['atlet'], 'atlet') ?>
                                </div>
                                <div class="layar-grup layar-kolom" data-grup-layar="hasil">
                                    <span class="layar-label-grup">Hasil</span>
                                    <?= $deret($a['hasil'], 'hasil') ?>
                                </div>
                                <button type="button" class="layar-pratinjau-buka" hidden aria-expanded="false" aria-controls="pratinjau-acara-<?= $a['id'] ?>" data-pratinjau-acara><span data-pratinjau-teks>Pratinjau</span><span class="sr-only"> <?= esc($a['judul']) ?></span></button>
                            </div>
                            <div id="pratinjau-acara-<?= $a['id'] ?>" class="mt-2 flex flex-wrap gap-2" hidden data-pratinjau-tempat></div>
                        </li>
                    <?php endforeach ?>
                </ul>
                </div>
            </div>
        <?php endforeach ?>
    </section>

    <section id="bagian-sesi" class="scroll-mt-24 space-y-3" aria-labelledby="judul-bagian-sesi" data-bagian-layar="sesi">
        <h2 id="judul-bagian-sesi" class="<?= $judulBagian ?>"><?= ikon('calendar-clock', 'size-6 text-oranye-600') ?>Hasil per sesi</h2>
        <p class="text-sm text-gray-700">Semua hasil terbit satu sesi, satu babak per tampilan. Sesi menurut jam mulai babak: Pagi sebelum 11.00, Siang 11.00 sampai sebelum 15.00, Sore mulai 15.00.</p>
        <p class="text-sm text-gray-700"><strong>Semua hasil hari ini</strong> berganti sendiri dengan transisi, urut jadwal. Pindah slide dengan panah kanan atau kiri, Page Down atau Page Up (remote presentasi), atau Spasi. Tekan P untuk berhenti sebentar atau jalan lagi. Tambahkan <code>?putar=0</code> di alamat bila slide hanya pindah dengan tombol.</p>
        <?php if ($daftar['sesi'] === []) : ?>
            <p class="<?= $kartu ?> text-gray-700">Tautan per sesi muncul di sini setelah babak diberi tanggal.</p>
        <?php endif ?>
        <div class="grid items-start gap-3 lg:grid-cols-2">
            <?php foreach ($daftar['sesi'] as $hari) : ?>
                <div class="<?= $kartu ?> space-y-2" data-sesi-hari-layar="<?= esc($hari['tanggal'], 'attr') ?>">
                    <h3 class="text-base font-bold text-oranye-700"><?= esc($hari['label']) ?></h3>
                    <div class="layar-grup" data-putar-hari-layar="<?= esc($hari['tanggal'], 'attr') ?>">
                        <span class="layar-label-grup">Berganti sendiri</span>
                        <?= $tautan($hari['putar']['label'], $hari['putar']['alamat']) ?>
                    </div>
                    <?php foreach ($hari['sesi'] as $sesi) : ?>
                        <div class="layar-grup" data-sesi-layar="<?= esc($sesi['bagian'], 'attr') ?>">
                            <span class="layar-label-grup"><?= $sesi['bagian'] === 'tanpa-jam' ? 'Jam menyusul' : 'Sesi ' . esc(mb_strtolower($sesi['label'])) ?> · <?= $sesi['terbit'] ?>/<?= $sesi['babak'] ?> terbit</span>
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
                <div class="flex flex-wrap gap-x-4 gap-y-2">
                    <?php foreach ($daftar['klasemen'] as $k) : ?>
                        <div class="layar-grup" data-klasemen-layar="<?= esc($k['kunci'], 'attr') ?>"><?= $deret($k['tautan']) ?></div>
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
        <div class="grid items-start gap-3 lg:grid-cols-2">
            <?php foreach ($daftar['kelompok_umur'] as $ku) : ?>
                <div class="<?= $kartu ?> space-y-2" data-kelompok-umur-layar="<?= $ku['id'] ?>">
                    <h3 class="text-base font-bold text-oranye-700"><?= esc($ku['nama']) ?> <span class="text-sm font-normal text-gray-600">· <?= $ku['terbit'] ?>/<?= count($ku['nomor']) ?> terbit</span></h3>
                    <div class="layar-grup"><?= $deret($ku['tautan']) ?></div>
                    <ul class="divide-y divide-gray-100 border-t border-gray-100">
                        <?php foreach ($ku['nomor'] as $n) : ?>
                            <li class="layar-grup py-1.5" data-nomor-layar="<?= $n['id'] ?>"><?= $deret($n['tautan']) ?></li>
                        <?php endforeach ?>
                    </ul>
                </div>
            <?php endforeach ?>
        </div>
    </section>

    <section id="bagian-putar" class="scroll-mt-24 space-y-3" aria-labelledby="judul-bagian-putar" data-bagian-layar="putar">
        <h2 id="judul-bagian-putar" class="<?= $judulBagian ?>"><?= ikon('repeat', 'size-6 text-oranye-600') ?>Papan putar</h2>
        <div class="<?= $kartu ?> space-y-2">
            <p class="text-sm text-gray-700">Berganti sendiri antara hasil terbaru, juara umum, babak yang sedang berlangsung, dan jadwal berikutnya. Isi dan lamanya diatur admin.</p>
            <div class="layar-grup"><?= $tautan('Papan putar', 'layar/putar') ?></div>
        </div>
    </section>

    <p class="sr-only" role="status" aria-live="polite" data-salin-status></p>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/layar-daftar.js') ?>" defer></script>
<?= $this->endSection() ?>
