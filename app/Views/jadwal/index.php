<?php
/**
 * Halaman publik Jadwal pertandingan (`/jadwal`, F9-07), tata letak Tailwind
 * `publik_tw`. Kolom seperti `sumber/foto-acara/contohjadwal1.jpg`: waktu, nomor, putra/putri,
 * kelompok umur, babak; ditambah status otomatis dan tautan hasil.
 *
 * - Tab hari berupa tautan `jadwal/<penggal>`, misalnya `jadwal/rabu-9-des` (tanpa JavaScript, K266).
 * - Pita judul bersama `tata_letak/_judul_halaman_tw` (K247 butir 3).
 * - Ponsel: kartu per babak; layar lebar: tabel berbingkai dan berkepala
 *   gradasi bersama `.tabel-publik` (F14-10), menggulir di dalam bingkainya
 *   bila lebih lebar dari layar.
 * - Ilustrasi nomor lomba hanya bila berkasnya ada (`IlustrasiBeranda::nomor()`, `is_file()`),
 *   gambar putra atau putri sesuai babak bila ada (K243), selain itu gambar lama.
 * - Tautan daftar seri (F9-08) tampil bila baris membawa `alamat_seri`. Di tabel
 *   layar lebar Daftar heat dan Lihat hasil masing-masing satu kolom, satu baris
 *   tanpa patah (F17-13); kolom Daftar heat hanya bila daftar heat publik menyala.
 * - Tanpa kartu ajakan pasang aplikasi (K300 butir 3, F15-33); butir Pasang
 *   aplikasi di menu dan banner ponsel tetap.
 * - Tombol Sekarang dan chip saring KU (F15-33, K303 butir 4) di
 *   `[data-alat-jadwal]`, tersembunyi tanpa skrip; skripnya di
 *   `aset/js/tabel-publik.js`. Sekarang tampil hanya bila tab yang dibuka
 *   hari ini (WIB), menggulir ke acara yang sedang berlangsung atau
 *   berikutnya, dan menyorot kartu ponsel serta baris tabelnya (pasangan
 *   kartu dan baris lewat `data-kunci-acara`). Chip menyembunyikan acara KU
 *   lain (`data-ku`); UPP dan ISHOMA tanpa `data-ku`, jadi tetap tampil.
 *   Kartu ponsel acara Berlangsung berlatar oranye muda seperti barisnya.
 * - Penjelasan (jam bisa bergeser, cara pakai Sekarang dan KU, isi denah)
 *   terlipat di `seri/_keterangan` (K313); pita judul cukup satu kalimat.
 * - Kode (F11-07, K240; dulu "nomor acara") tampil bila ada babak hari itu
 *   yang punya kode.
 * - Baris sehari urut jam dan dikelompokkan per sesi bernomor lintas hari
 *   (F13-04, K219, `SesiLomba::kelompokkan()`): judul sesi, lalu kartu
 *   (ponsel) dan tabel (layar lebar) tiap sesi. UPP dan ISHOMA (K220) tampil
 *   sebagai baris di tempat jamnya, tanpa ikon dan berwarna sendiri (K252):
 *   UPP oranye muda dengan jam di sel Kode dan Waktu yang digabung, ISHOMA
 *   hijau muda satu sel rata tengah selebar baris. Babak Trilomba diganti
 *   baris komponennya dengan kode masing-masing (K221). Jam per seri dari Excel panitia
 *   di bawah nama babak.
 * - Baris unduh (F16-04, K320): teks "Unduh" lalu tombol PDF dan JPG. JPG
 *   (K251) flyer jadwal hari itu bergaya flyer Seri 1 (`Flyer\FlyerJadwal`),
 *   selalu JPG, tidak pernah ZIP. Satu gambar: JPG langsung mengunduh. Lebih
 *   dari satu: JPG membuka menu `<details>` berisi Gambar 1 (kode …),
 *   Gambar 2, … (`jpg?gambar=<n>`), dan Semua gambar yang hanya tampil
 *   dengan skrip (`aset/js/unduh-gambar.js`, unduh berurutan).
 * - Denah venue (K222, `DenahVenue`) di bawah jadwal. "Perbesar denah" (K246,
 *   F14-08) membuka penampil layar penuh `<dialog data-penampil-denah>` di
 *   halaman yang sama (`aset/js/denah.js`): geser, cubit, roda tetikus,
 *   tombol + dan −, Ukuran awal, Tutup/Esc/ketuk latar. Tanpa JavaScript
 *   tautannya membuka berkas gambar di tab yang sama.
 * - Istilah (F15-13): judul kolom Putra/Putri dan KU, isi putra/putri,
 *   kelompok umur, nama babak, "Heat n" jam per seri, dan tautan "Daftar
 *   heat" memakai label web Pengaturan > Istilah. "Kode" dan "Waktu" (jam
 *   jadwal, bukan prestasi) tetap.
 *
 * @var CodeIgniter\View\View      $this
 * @var string                     $namaAcara
 * @var list<string>               $hari     'Y-m-d' urut
 * @var string|null                $dipilih  hari yang dibuka
 * @var list<array<string, mixed>> $baris    `JadwalPertandingan::barisHari()` hari itu
 * @var list<array<string, mixed>> $grup     `SesiLomba::kelompokkan($baris, …)`
 * @var array<string, mixed>|null  $denah    `DenahVenue::gambar()`
 * @var DateTimeInterface          $kini
 * @var array<string, string>      $kelompokUmur kunci `JadwalController::kunciKu()` => nama KU hari itu
 * @var list<array{ke: int, kode: string}> $gambarJpg gambar flyer JPG hari itu (`UnduhanFlyer::daftarGambarJadwal()`)
 */

use App\Controllers\JadwalController;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\SeriLintasan;
use App\Libraries\Hasil\SesiLomba;
use App\Libraries\IlustrasiBeranda;
use App\Libraries\Istilah;
use App\Libraries\KelasTombol;

// Ilustrasi nomor lomba lewat pemeta nama nomor milik halaman depan (F9-03, K144),
// sesuai putra/putri babak (K243); `null` bila nama tidak cocok atau berkasnya belum ada.
$ilustrasi = static fn (string $nama, string $jenisKelamin): ?string => IlustrasiBeranda::nomor($nama, $jenisKelamin);

// ikon-sprite: clock circle-play circle-check map zoom-in image-down
$warnaStatus = ['belum' => 'abu', 'berlangsung' => 'oranye', 'selesai' => 'hijau'];
$ikonStatus  = ['belum' => 'clock', 'berlangsung' => 'circle-play', 'selesai' => 'circle-check'];
$babakHari   = array_values(array_filter(array_map(JadwalPertandingan::babakBaris(...), $baris)));
$adaLokasi   = in_array(true, array_map(static fn (array $b): bool => $b['lokasi'] !== '', $babakHari), true);
$adaAcara    = in_array(true, array_map(static fn (array $b): bool => ($b['nomor_acara'] ?? null) !== null, $baris), true);
$adaSeri    = SeriLintasan::tampil();
$kolomTabel  = 7 + ($adaAcara ? 1 : 0) + ($adaSeri ? 1 : 0);
$kelompokUmur ??= [];

// Penanda acara untuk tombol Sekarang dan chip KU (F15-33): kunci baris, jam, dan KU.
$penanda = static fn (array $r, array $b): string => ' data-kunci-acara="' . esc($r['kunci'], 'attr') . '" data-jam="' . ($r['jam'] === null ? '' : esc(substr((string) $r['jam'], 0, 5), 'attr')) . '" data-ku="' . esc(JadwalController::kunciKu((string) $b['kelompok_umur']), 'attr') . '"';

// Istilah (F15-13): putra/putri ("Mixed" tetap selama label Mix paket Indonesia), kelompok umur, dan babak.
$istilah = static fn (array $b): array => [
    'jenis_kelamin' => in_array($b['kategori'] ?? '', ['putra', 'putri', 'mix'], true) ? Istilah::atau((string) $b['kategori'], (string) $b['jenis_kelamin']) : (string) $b['jenis_kelamin'],
    'kelompok_umur' => Istilah::kelompokUmur((string) $b['kelompok_umur']),
    'babak'         => Istilah::babak((string) $b['babak']),
    'nomor_lengkap' => Istilah::namaNomor((string) $b['nomor_lengkap'], (string) ($b['kategori'] ?? '')),
];

// Label tab pendek: "Sab, 5 Des".
// Label pil hari: [hari singkat, tanggal singkat], misalnya ['Rab', '9 Des'].
// Ponsel: dua baris dalam pil selebar sama; layar lebar: satu baris "Rab, 9 Des".
$labelTab = static function (string $tanggal): array {
    $bagian = explode(', ', JadwalPertandingan::namaHari($tanggal), 2);
    $tgl    = explode(' ', $bagian[1] ?? '');

    return [mb_substr($bagian[0], 0, 3), ($tgl[0] ?? '') . ' ' . mb_substr($tgl[1] ?? '', 0, 3)];
};

// Jam per seri dari Excel panitia (F12-11), bila babak punya lebih dari satu seri berjam.
$teksSeri = static function (array $b): string {
    if (count($b['jam_seri']) < 2) {
        return '';
    }

    return '<span class="mt-0.5 block text-xs text-gray-600" data-jam-seri>' . esc(implode(' · ', array_map(
        static fn (array $s): string => Istilah::web('heat') . ' ' . $s['seri'] . ' ' . ($s['jam'] === null ? '–' : SesiLomba::tulisJam($s['jam'])),
        JadwalPertandingan::daftarSeri($b),
    ))) . '</span>';
};

// Tautan Lihat hasil dan Daftar heat; di tabel layar lebar masing-masing satu
// kolom dan satu baris (F17-13), di kartu ponsel berdampingan.
$tautanHasil = static function (array $b) use ($istilah): string {
    if (! ($b['hasil_tampil'] ?? $b['terbit'])) {
        return '';
    }

    // Babak komponen Trilomba menaut ke Trilomba gabungannya (F17-24, K349).
    return '<a href="' . site_url('hasil/' . ($b['hasil_nomor_id'] ?? $b['nomor_id'])) . '" class="inline-flex min-h-11 items-center gap-1.5 rounded-lg px-2 text-sm font-semibold whitespace-nowrap text-primary-700 hover:bg-primary-100 hover:underline" data-tautan-hasil>'
        . ikon('trophy', 'size-4 shrink-0') . 'Lihat hasil<span class="sr-only"> ' . esc($istilah($b)['nomor_lengkap'] . ' ' . $istilah($b)['kelompok_umur']) . '</span></a>';
};

$tautanSeri = static function (array $b) use ($istilah): string {
    if (empty($b['alamat_seri'])) {
        return '';
    }

    return '<a href="' . esc($b['alamat_seri'], 'attr') . '" class="inline-flex min-h-11 items-center gap-1.5 rounded-lg px-2 text-sm font-semibold whitespace-nowrap text-primary-700 hover:bg-primary-100 hover:underline" data-tautan-seri>'
        . ikon('list-ordered', 'size-4 shrink-0') . 'Daftar ' . esc(mb_strtolower(Istilah::web('heat'))) . '<span class="sr-only"> ' . esc($istilah($b)['nomor_lengkap'] . ' ' . $istilah($b)['babak']) . '</span></a>';
};

// Komponen Trilomba yang selesai tetap "Hasil menyusul" sampai Trilomba gabungannya terbit (F17-24).
$menyusul = static fn (string $status, array $b = []): string => '<span class="text-sm whitespace-nowrap text-gray-500">' . ($status === 'selesai' && ($b['hasil_tampil'] ?? true) ? '' : 'Hasil menyusul') . '</span>';

$tindakan = static function (array $b, string $status) use ($tautanHasil, $tautanSeri, $menyusul): string {
    $html = $tautanHasil($b) . $tautanSeri($b);

    return $html === '' ? $menyusul($status, $b) : $html;
};
?>
<?= $this->extend('tata_letak/publik_tw') ?>

<?= $this->section('judul') ?>Jadwal pertandingan – <?= esc($namaAcara) ?><?= $this->endSection() ?>

<?= $this->section('keterangan') ?>Jadwal pertandingan per hari: nomor lomba, babak, jam, dan lokasi.<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<?= view('tata_letak/_judul_halaman_tw', [
    'inggris' => 'Race Day',
    'judul'   => 'Jadwal pertandingan',
    'ikon'    => 'calendar-clock',
    'id'      => 'judul-jadwal-pertandingan',
    'gambar'  => 'judul/jadwal.webp',
    'teks'    => 'Urutan lomba tiap hari.',
    'aksi'    => komponen('tombol', ['label' => 'Cek Jadwal', 'href' => site_url('cek-jadwal'), 'varian' => 'kedua', 'ikon' => 'calendar-search', 'atribut' => ['title' => 'Cari jadwal atlet lewat nama, BIB, atau sekolah', 'data-tautan-cek-jadwal' => '']]),
], ['saveData' => false]) ?>

<div class="mx-auto max-w-screen-xl px-4 py-6 sm:py-8">
    <?php if ($dipilih === null) : ?>
        <?= komponen('kosong', ['gambar' => 'gambar/keadaan/kosong-data.webp', 'ikon' => 'calendar-x', 'judul' => 'Jadwal belum diumumkan', 'teks' => 'Jadwal pertandingan tampil di sini setelah panitia mengisinya. Agenda pendaftaran ada di halaman depan.', 'aksi' => komponen('tombol', ['label' => 'Ke halaman depan', 'href' => site_url('/'), 'varian' => 'kedua', 'ikon' => 'house'])]) ?>
    <?php else : ?>
        <nav aria-label="Pilih hari" data-tab-hari>
            <ul class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1 sm:mx-0 sm:flex-wrap sm:overflow-visible sm:px-0 sm:pb-0">
                <?php foreach ($hari as $h) : ?>
                    <?php $tabAktif = $h === $dipilih; [$hariSingkat, $tanggalSingkat] = $labelTab($h); ?>
                    <li class="min-w-18 flex-1 sm:min-w-0 sm:flex-none">
                        <a href="<?= site_url('jadwal/' . JadwalPertandingan::penggalHari($h)) ?>" class="<?= $tabAktif ? 'border border-primary-700 bg-primary-700 text-white' : 'border border-gray-300 bg-white text-gray-800 hover:bg-gray-50' ?> relative flex min-h-11 flex-col items-center justify-center rounded-2xl px-2 py-1.5 text-center leading-tight whitespace-nowrap sm:inline-flex sm:flex-row sm:gap-1 sm:rounded-full sm:px-4 sm:py-0 sm:text-sm sm:font-semibold"<?= $tabAktif ? ' aria-current="page"' : '' ?> data-hari="<?= $h ?>">
                            <span aria-hidden="true" class="text-xs font-medium sm:text-sm sm:font-semibold"><?= esc($hariSingkat) ?><span class="hidden sm:inline">,</span></span>
                            <span aria-hidden="true" class="text-sm font-bold sm:font-semibold"><?= esc($tanggalSingkat) ?></span>
                            <span class="sr-only"><?= esc(JadwalPertandingan::namaHari($h)) ?></span>
                        </a>
                    </li>
                <?php endforeach ?>
            </ul>
        </nav>

        <?php // Baris unduh (F16-04, K320): teks Unduh lalu tombol PDF dan JPG, label pendek juga di ponsel. ?>
        <?php $namaHariDipilih = JadwalPertandingan::namaHari($dipilih); ?>
        <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
            <h2 class="min-w-0 text-xl font-bold text-primary-900 sm:text-2xl" data-judul-hari><?= esc($namaHariDipilih) ?></h2>
            <div class="flex shrink-0 items-center gap-2" data-baris-unduh-jadwal>
                <span class="text-sm font-semibold text-gray-700" aria-hidden="true">Unduh</span>
                <?= komponen('tombol_pdf', ['href' => site_url('jadwal/' . $dipilih . '/pdf'), 'tombol' => ['label' => 'PDF', 'varian' => 'kedua', 'ikon' => 'file-text', 'atribut' => ['aria-label' => 'Unduh jadwal ' . $namaHariDipilih . ' (PDF)', 'data-unduh-jadwal' => '']]]) ?>
                <?php if (count($gambarJpg) <= 1) : ?>
                    <?= komponen('tombol', ['label' => 'JPG', 'href' => site_url('jadwal/' . $dipilih . '/jpg'), 'varian' => 'kedua', 'ikon' => 'image-down', 'atribut' => ['aria-label' => 'Unduh jadwal ' . $namaHariDipilih . ' (JPG)', 'data-unduh-jpg' => '']]) ?>
                <?php else : ?>
                    <?php // Lebih dari satu gambar: menu <details>, tanpa skrip tetap bisa dibuka; Semua gambar hanya dengan skrip (aset/js/unduh-gambar.js). ?>
                    <details class="group/jpg relative" data-unduh-gambar>
                        <summary class="<?= KelasTombol::DASAR . ' ' . KelasTombol::KEDUA . ' ' . KelasTombol::SEDANG ?> cursor-pointer list-none [&::-webkit-details-marker]:hidden" aria-label="<?= esc('Unduh jadwal ' . $namaHariDipilih . ' (JPG), ' . count($gambarJpg) . ' gambar', 'attr') ?>" data-unduh-jpg>
                            <?= ikon('image-down') ?>
                            <span>JPG</span>
                            <?= ikon('chevron-down', 'size-4 shrink-0 opacity-60 transition-transform group-open/jpg:rotate-180') ?>
                        </summary>
                        <ul class="absolute end-0 top-full z-30 mt-1 w-max max-w-[calc(100vw-2rem)] min-w-56 rounded-lg border border-gray-200 bg-white p-1 shadow-lg" data-unduh-gambar-menu>
                            <?php foreach ($gambarJpg as $g) : ?>
                                <li>
                                    <a href="<?= esc(site_url('jadwal/' . $dipilih . '/jpg') . '?gambar=' . $g['ke'], 'attr') ?>" class="flex min-h-11 items-center gap-2 rounded-md px-3 text-sm font-semibold text-gray-900 hover:bg-gray-100 focus:bg-gray-100 focus:outline-none" data-gambar-jadwal="<?= $g['ke'] ?>">
                                        <?= ikon('image-down', 'size-4 shrink-0 text-gray-500') ?>
                                        <span>Gambar <?= $g['ke'] ?><?php if ($g['kode'] !== '') : ?> <span class="font-normal text-gray-600">(kode <?= esc($g['kode']) ?>)</span><?php endif ?></span>
                                    </a>
                                </li>
                            <?php endforeach ?>
                            <li class="mt-1 border-t border-gray-100 pt-1" hidden data-semua-gambar>
                                <button type="button" class="flex min-h-11 w-full items-center gap-2 rounded-md px-3 text-start text-sm font-semibold text-gray-900 hover:bg-gray-100 focus:bg-gray-100 focus:outline-none">
                                    <?= ikon('images', 'size-4 shrink-0 text-gray-500') ?>
                                    <span>Semua gambar</span>
                                </button>
                            </li>
                        </ul>
                    </details>
                <?php endif ?>
            </div>
        </div>

        <?php // Alat Jadwal (F15-33, K303 butir 4): tampil lewat skrip saja. ?>
        <div class="mt-4 flex items-center gap-2" hidden data-alat-jadwal data-jadwal-hari="<?= esc($dipilih, 'attr') ?>">
            <?= komponen('tombol', ['label' => 'Sekarang', 'varian' => 'oranye', 'ikon' => 'clock', 'kelas' => 'shrink-0', 'atribut' => ['hidden' => true, 'data-sekarang' => '', 'title' => 'Lompat ke acara yang sedang atau akan berlangsung']]) ?>
            <?php if (count($kelompokUmur) > 1) : ?>
                <div class="-my-1 flex min-w-0 flex-1 gap-2 overflow-x-auto py-1 sm:flex-wrap sm:overflow-visible" role="group" aria-label="Saring <?= esc(mb_strtolower(Istilah::web('kelompok_umur')), 'attr') ?>" data-saring-ku>
                    <button type="button" class="chip-ku" aria-pressed="true" data-ku-pilih="">Semua</button>
                    <?php foreach ($kelompokUmur as $kunci => $nama) : ?>
                        <button type="button" class="chip-ku" aria-pressed="false" data-ku-pilih="<?= esc($kunci, 'attr') ?>"><?= esc(Istilah::kelompokUmur($nama)) ?></button>
                    <?php endforeach ?>
                </div>
            <?php endif ?>
        </div>
        <?php // Hanya untuk pembaca layar (K320 butir 3): chip yang ditekan sudah terlihat. ?>
        <p class="sr-only" role="status" aria-live="polite" data-saring-ku-status></p>
        <?= view('seri/_keterangan', ['isi' => '<p>Jam bisa bergeser mengikuti jalannya lomba.</p>'
            . '<p>Tombol Sekarang (hanya pada hari lomba) membawa Anda ke acara yang sedang berlangsung atau yang berikutnya. Pilih ' . esc(Istilah::web('ku')) . ' untuk melihat acara kelompok umur itu saja.</p>'
            . (SeriLintasan::tampil() ? '<p>Ketuk Daftar ' . esc(mb_strtolower(Istilah::web('heat'))) . ' untuk melihat pembagian atlet tiap babak, dan Lihat hasil setelah hasil diumumkan.</p>' : ''), 'kelas' => 'mt-1'], ['saveData' => false]) ?>

        <?php foreach ($grup as $g) : ?>
            <section class="mt-6" <?= $g['nama'] === '' ? 'aria-label="' . esc('Jadwal ' . JadwalPertandingan::namaHari($dipilih), 'attr') . '"' : 'aria-labelledby="judul-sesi-' . esc($g['kunci'], 'attr') . '"' ?> data-sesi="<?= esc($g['kunci'], 'attr') ?>">
                <?php if ($g['nama'] !== '') : ?>
                    <h3 id="judul-sesi-<?= esc($g['kunci'], 'attr') ?>" class="text-lg font-bold text-gray-900"><?= esc(SesiLomba::judul($g)) ?></h3>
                <?php endif ?>

                <ol class="mt-3 grid gap-3 md:hidden" data-daftar-kartu-jadwal>
                    <?php foreach ($g['baris'] as $r) : ?>
                        <?php if ($r['jenis'] === 'upp') : ?>
                            <li class="flex gap-3 rounded-2xl border border-oranye-200 bg-oranye-50 p-4 text-oranye-800" data-butir="upp">
                                <div class="w-16 shrink-0 text-lg font-extrabold leading-tight" data-jam-butir><?= $r['jam'] === null ? '' : esc(jam_id($r['jam'])) ?></div>
                                <div class="min-w-0 flex-1">
                                    <p class="font-bold"><?= esc($r['butir']['judul']) ?></p>
                                    <?php if ($r['butir']['isi'] !== '') : ?><p class="mt-0.5 text-sm break-words"><?= esc($r['butir']['isi']) ?></p><?php endif ?>
                                </div>
                            </li>
                            <?php continue ?>
                        <?php endif ?>
                        <?php if ($r['jenis'] === 'ishoma') : ?>
                            <li class="rounded-2xl border border-green-200 bg-green-50 p-4 text-center text-green-800" data-butir="ishoma">
                                <p class="font-bold"><?= esc($r['butir']['judul']) ?></p>
                                <?php if ($r['jam'] !== null) : ?><p class="mt-0.5 text-lg font-extrabold leading-tight" data-jam-butir><?= esc(jam_id($r['jam'])) ?></p><?php endif ?>
                                <?php if ($r['butir']['isi'] !== '') : ?><p class="mt-0.5 text-sm break-words"><?= esc($r['butir']['isi']) ?></p><?php endif ?>
                            </li>
                            <?php continue ?>
                        <?php endif ?>
                        <?php $b = JadwalPertandingan::babakBaris($r); ?>
                        <?php if ($b === null) : ?><?php continue ?><?php endif ?>
                        <?php $status = JadwalPertandingan::status($b, $kini); $gambar = $ilustrasi($b['nomor'], $b['jenis_kelamin']); $judul = $r['jenis'] === 'komponen' ? $r['butir']['judul'] : $b['nomor']; $t = $istilah($b); ?>
                        <li class="acara-jadwal rounded-2xl border p-4 shadow-lembut <?= $status === 'berlangsung' ? 'border-oranye-300 bg-oranye-50' : 'border-gray-200 bg-white' ?>" data-babak="<?= $b['id'] ?>" data-status="<?= $status ?>"<?= $r['jenis'] === 'komponen' ? ' data-komponen="' . $r['butir']['id'] . '"' : '' ?><?= $penanda($r, $b) ?>>
                            <div class="flex items-start gap-3">
                                <div class="w-16 shrink-0 text-lg font-extrabold leading-tight text-oranye-700"><?= $r['jam'] === null ? '–<span class="block text-xs font-semibold text-gray-600">Jam menyusul</span>' : esc(jam_id($r['jam'])) ?></div>
                                <div class="min-w-0 flex-1">
                                    <?php if ($r['nomor_acara'] !== null) : ?><p class="text-xs font-bold tracking-wide text-primary-700 uppercase" data-nomor-acara><?= esc(JadwalPertandingan::labelAcara($r['nomor_acara'])) ?></p><?php endif ?>
                                    <p class="font-bold break-words text-gray-900"><?= esc($judul) ?></p>
                                    <p class="text-sm text-gray-700"><?= esc($t['jenis_kelamin']) ?> · <?= esc($t['kelompok_umur']) ?> · <?= esc($t['babak']) ?></p>
                                    <?= $teksSeri($b) ?>
                                    <?php if ($b['lokasi'] !== '') : ?><p class="mt-0.5 flex items-center gap-1 text-sm text-gray-600"><?= ikon('map-pin', 'size-4 shrink-0') ?><span class="break-words"><?= esc($b['lokasi']) ?></span></p><?php endif ?>
                                </div>
                                <?php if ($gambar !== null) : ?><img src="<?= esc($gambar, 'attr') ?>" alt="" class="size-12 shrink-0" width="48" height="48" loading="lazy"><?php endif ?>
                            </div>
                            <div class="mt-2 flex flex-wrap items-center justify-between gap-2 border-t border-gray-100 pt-2">
                                <?= komponen('lencana', ['label' => JadwalPertandingan::STATUS[$status], 'warna' => $warnaStatus[$status], 'ikon' => $ikonStatus[$status]]) ?>
                                <div class="flex flex-wrap gap-1"><?= $tindakan($b, $status) ?></div>
                            </div>
                        </li>
                    <?php endforeach ?>
                </ol>

                <div class="tabel-publik mt-3 hidden md:block">
                    <div class="tabel-publik-gulir">
                    <table class="w-full min-w-[64rem] table-fixed text-left text-sm text-gray-800" data-tabel-jadwal>
                        <caption class="sr-only">Jadwal pertandingan <?= esc(JadwalPertandingan::namaHari($dipilih)) ?><?= $g['nama'] === '' ? '' : ', ' . esc($g['nama']) ?></caption>
                        <thead class="kepala-tabel-publik">
                            <tr>
                                <?php if ($adaAcara) : ?><th scope="col" class="w-20 px-4 py-3 font-bold">Kode</th><?php endif ?>
                                <th scope="col" class="w-28 px-4 py-3 font-bold whitespace-nowrap">Waktu</th>
                                <th scope="col" class="px-4 py-3 font-bold">Nomor</th>
                                <th scope="col" class="w-28 px-4 py-3 font-bold whitespace-nowrap"><?= esc(Istilah::web('putra') . '/' . Istilah::web('putri')) ?></th>
                                <th scope="col" class="w-20 px-4 py-3 font-bold"><?= esc(Istilah::web('ku')) ?></th>
                                <th scope="col" class="w-44 px-4 py-3 font-bold">Babak</th>
                                <th scope="col" class="w-36 px-4 py-3 font-bold">Status</th>
                                <?php if ($adaSeri) : ?><th scope="col" class="w-36 px-2 py-3 font-bold whitespace-nowrap" data-kolom-seri>Daftar <?= esc(mb_strtolower(Istilah::web('heat'))) ?></th><?php endif ?>
                                <th scope="col" class="w-32 px-2 py-3 font-bold" data-kolom-hasil>Hasil</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php foreach ($g['baris'] as $r) : ?>
                                <?php if ($r['jenis'] === 'upp') : ?>
                                    <?php // Kode UPP selalu kosong: sel Kode dan Waktu digabung berisi jam (K252). ?>
                                    <tr class="bg-oranye-50 text-oranye-800" data-butir="upp">
                                        <td<?= $adaAcara ? ' colspan="2"' : '' ?> class="px-4 py-3 text-base font-extrabold whitespace-nowrap" data-jam-butir><?= $r['jam'] === null ? '' : esc(jam_id($r['jam'])) ?></td>
                                        <td colspan="<?= $kolomTabel - ($adaAcara ? 2 : 1) ?>" class="px-4 py-3">
                                            <span class="block font-bold"><?= esc($r['butir']['judul']) ?></span>
                                            <?php if ($r['butir']['isi'] !== '') : ?><span class="mt-0.5 block"><?= esc($r['butir']['isi']) ?></span><?php endif ?>
                                        </td>
                                    </tr>
                                    <?php continue ?>
                                <?php endif ?>
                                <?php if ($r['jenis'] === 'ishoma') : ?>
                                    <?php // ISHOMA satu sel selebar baris, rata tengah, jam di bawah judul bila ada (K252). ?>
                                    <tr class="bg-green-50 text-green-800" data-butir="ishoma">
                                        <td colspan="<?= $kolomTabel ?>" class="px-4 py-3 text-center">
                                            <span class="block font-bold"><?= esc($r['butir']['judul']) ?></span>
                                            <?php if ($r['jam'] !== null) : ?><span class="mt-0.5 block text-base font-extrabold" data-jam-butir><?= esc(jam_id($r['jam'])) ?></span><?php endif ?>
                                            <?php if ($r['butir']['isi'] !== '') : ?><span class="mt-0.5 block"><?= esc($r['butir']['isi']) ?></span><?php endif ?>
                                        </td>
                                    </tr>
                                    <?php continue ?>
                                <?php endif ?>
                                <?php $b = JadwalPertandingan::babakBaris($r); ?>
                                <?php if ($b === null) : ?><?php continue ?><?php endif ?>
                                <?php $status = JadwalPertandingan::status($b, $kini); $gambar = $ilustrasi($b['nomor'], $b['jenis_kelamin']); $judul = $r['jenis'] === 'komponen' ? $r['butir']['judul'] : $b['nomor']; $t = $istilah($b); ?>
                                <tr class="acara-jadwal <?= $status === 'berlangsung' ? 'bg-oranye-50' : 'odd:bg-white even:bg-primary-50' ?>" data-babak="<?= $b['id'] ?>" data-status="<?= $status ?>"<?= $r['jenis'] === 'komponen' ? ' data-komponen="' . $r['butir']['id'] . '"' : '' ?><?= $penanda($r, $b) ?>>
                                    <?php if ($adaAcara) : ?><td class="px-4 py-3 font-bold whitespace-nowrap text-gray-900"><?= $r['nomor_acara'] ?? '–' ?></td><?php endif ?>
                                    <td class="px-4 py-3 text-base font-extrabold whitespace-nowrap text-oranye-700"><?= $r['jam'] === null ? '<span class="text-sm font-semibold text-gray-600">Menyusul</span>' : esc(jam_id($r['jam'])) ?></td>
                                    <td class="px-4 py-3">
                                        <span class="flex items-center gap-3">
                                            <?php if ($gambar !== null) : ?><img src="<?= esc($gambar, 'attr') ?>" alt="" class="size-10 shrink-0" width="40" height="40" loading="lazy"><?php endif ?>
                                            <span class="font-bold text-gray-900"><?= esc($judul) ?></span>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3"><?= esc($t['jenis_kelamin']) ?></td>
                                    <td class="px-4 py-3"><?= esc($t['kelompok_umur']) ?></td>
                                    <td class="px-4 py-3">
                                        <?= esc($t['babak']) ?>
                                        <?= $teksSeri($b) ?>
                                        <?php if ($adaLokasi && $b['lokasi'] !== '') : ?><span class="mt-0.5 flex items-center gap-1 text-xs text-gray-600"><?= ikon('map-pin', 'size-3.5 shrink-0') ?><?= esc($b['lokasi']) ?></span><?php endif ?>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap"><?= komponen('lencana', ['label' => JadwalPertandingan::STATUS[$status], 'warna' => $warnaStatus[$status], 'ikon' => $ikonStatus[$status]]) ?></td>
                                    <?php if ($adaSeri) : ?><td class="px-2 py-2" data-sel-seri><?= $tautanSeri($b) ?></td><?php endif ?>
                                    <td class="px-2 py-2" data-sel-hasil><?= $tautanHasil($b) ?: $menyusul($status, $b) ?></td>
                                </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                    </div>
                </div>
            </section>
        <?php endforeach ?>

        <p class="mt-8 text-sm text-gray-600">
            Ada pertanyaan tentang jadwal? Lihat halaman <a href="<?= site_url('bantuan') ?>" class="inline-flex min-h-11 items-center font-semibold text-primary-700 underline">Bantuan</a>.
        </p>
    <?php endif ?>

    <?php if ($denah !== null) : ?>
        <?php
        $altDenah    = 'Denah venue lomba: lintasan lari, lapangan lompat jauh, lompat tinggi, lempar, area Formula One, Lempar Turbo, Frog Jump, roll call, tenda medis, dan tribun penonton';
        $ukuranDenah = $denah['lebar'] > 0 ? ' width="' . $denah['lebar'] . '" height="' . $denah['tinggi'] . '"' : '';
        $tombolDenah = 'inline-flex min-h-11 min-w-11 shrink-0 items-center justify-center gap-1.5 rounded-lg px-2 text-sm font-semibold text-white hover:bg-white/15 focus-visible:outline-2 focus-visible:outline-white';
        // ikon-sprite: zoom-in zoom-out rotate-ccw x
        ?>
        <section class="mt-10" aria-labelledby="judul-denah" data-denah>
            <h2 id="judul-denah" class="flex items-center gap-2 text-xl font-bold text-primary-900 sm:text-2xl"><?= ikon('map', 'size-6 shrink-0') ?>Denah venue</h2>
            <?= view('seri/_keterangan', ['isi' => '<p>Letak lintasan, lapangan lompat dan lempar, area roll call, tenda medis, dan tribun. Ketuk gambar untuk memperbesar.</p>', 'kelas' => 'mt-1'], ['saveData' => false]) ?>
            <a href="<?= esc($denah['alamat'], 'attr') ?>" class="group relative mt-3 block overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-lembut focus:outline-none focus-visible:ring-4 focus-visible:ring-primary-300" aria-haspopup="dialog" data-perbesar-denah>
                <img src="<?= esc($denah['alamat'], 'attr') ?>" alt="<?= esc($altDenah, 'attr') ?>" class="h-auto w-full"<?= $ukuranDenah ?> loading="lazy">
                <span class="absolute right-3 bottom-3 inline-flex min-h-11 items-center gap-1.5 rounded-full bg-primary-900/90 px-4 text-sm font-semibold text-white group-hover:bg-primary-800"><?= ikon('zoom-in', 'size-4') ?>Perbesar denah</span>
            </a>
        </section>

        <dialog aria-labelledby="judul-penampil-denah" class="fixed inset-0 m-0 hidden h-full max-h-none w-full max-w-none flex-col bg-gray-950 p-0 text-white open:flex backdrop:bg-gray-950/80" data-penampil-denah>
            <div class="flex flex-wrap items-center gap-1 border-b border-white/15 px-2 py-1">
                <h2 id="judul-penampil-denah" class="min-w-0 flex-1 truncate px-2 font-bold">Denah venue</h2>
                <button type="button" class="<?= $tombolDenah ?>" aria-label="Perkecil denah" data-denah-aksi="kecil"><?= ikon('zoom-out', 'size-5') ?></button>
                <span class="w-12 text-center text-sm tabular-nums" aria-live="polite" data-denah-skala>100%</span>
                <button type="button" class="<?= $tombolDenah ?>" aria-label="Perbesar denah" data-denah-aksi="besar"><?= ikon('zoom-in', 'size-5') ?></button>
                <button type="button" class="<?= $tombolDenah ?>" data-denah-aksi="awal"><?= ikon('rotate-ccw', 'size-5') ?><span class="hidden sm:inline">Ukuran awal</span><span class="sr-only sm:hidden">Ukuran awal</span></button>
                <button type="button" class="<?= $tombolDenah ?>" data-denah-aksi="tutup"><?= ikon('x', 'size-5') ?>Tutup</button>
            </div>
            <div class="relative min-h-0 flex-1 cursor-grab touch-none overflow-hidden select-none active:cursor-grabbing" data-denah-wadah>
                <img src="<?= esc($denah['alamat'], 'attr') ?>" alt="<?= esc($altDenah, 'attr') ?>" class="absolute top-0 left-0 max-w-none origin-top-left" draggable="false"<?= $ukuranDenah ?> loading="lazy" data-denah-gambar>
            </div>
            <p class="border-t border-white/15 px-4 py-2 text-center text-xs text-gray-300">Geser untuk melihat bagian lain. Cubit, putar roda tetikus, atau pakai tombol + dan − untuk memperbesar.</p>
        </dialog>
    <?php endif ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<?php if (count($gambarJpg) > 1) : ?>
    <script src="<?= aset('js/unduh-gambar.js') ?>"></script>
<?php endif ?>
<?php if ($denah !== null) : ?>
    <script src="<?= aset('js/denah.js') ?>"></script>
<?php endif ?>
<?= $this->endSection() ?>
