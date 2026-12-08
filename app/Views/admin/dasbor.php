<?php
/**
 * Dasbor admin (K102): kartu ringkasan data, tata letak `admin_tw` (F9-14).
 * Grafik pindah ke halaman Analitik (F13-13); dasbor menautkannya lewat
 * `#tautan-analitik` "Lihat analitik" di judul Ringkasan pendaftaran. Keadaan
 * pendaftaran, kelengkapan pengaturan, dan gambar kepala ada di Pengecekan;
 * di sini hanya lencana keadaan dan peringatan bila pengaturan belum lengkap.
 * Data dari `DasborController::index()`.
 *
 * Kartu utama `#angka-pendaftaran [data-angka]` dari `Rekap::ringkasan()`
 * (F6-06), kartu tambahan `#angka-tambahan [data-tambahan]` dari
 * `RingkasanDasbor::angka()`; angkanya di `[data-nilai]`.
 *
 * Kartu keadaan: label kecil dan lencana, kalimat keadaan sebagai baris utama,
 * tombol Pengecekan di bawahnya, dan ilustrasi sapaan G9-08/G10-08
 * `admin/dasbor-sapaan.webp` di panel kanan rata bawah mulai `md`, hanya bila
 * berkasnya ada (F9-19, disusun ulang F10-10).
 *
 * ikon-sprite: hourglass calendar-days lock-open lock clipboard-list circle-alert
 * ikon-sprite: file-text user-round school users receipt circle-check arrow-right
 * ikon-sprite: file-search bell clock badge-check hash user calculator calendar-check
 * ikon-sprite: calendar-plus map-pin eye app-window triangle-alert message-square-text inbox
 * ikon-sprite: list-checks flag list-ordered trophy user-x users-round
 * ikon-sprite: scan-qr-code user-check user-minus chevron-down chart-no-axes-combined
 *
 * F12-07 (K203):
 * - `#tahap-berikutnya` (hanya saat pendaftaran tutup): langkah panitia
 *   `TahapBerikutnya::langkah()` dengan tautan, keadaan, dan tanggal dari
 *   Agenda dan Pengaturan > Acara (`[data-langkah]`).
 * - `#atlet-unik`: atlet unik (satu atlet dihitung sekali walau ikut beberapa
 *   nomor) per kelompok umur, semua dan Lunas, beserta entri nomor lomba
 *   (`Rekap::ringkasanAtlet()`, `[data-atlet-unik]`).
 * - `#angka-persiapan`: angka persiapan lomba `RingkasanDasbor::persiapan()`
 *   (`[data-persiapan]`).
 *
 * F13-07 (K224 butir 3): angka tidak diulang (Atlet Lunas dan Entri nomor
 * lomba hanya di Atlet unik; BIB terbit, atlet putra, dan atlet putri tidak
 * lagi di Angka lain), dan bagian jarang dipakai terlipat: Angka lain
 * (`details#angka-tambahan`, terbuka bila ada bukti bayar yang perlu
 * diperiksa). Grafik terlipat F13-07 dipindah ke Analitik (F13-13).
 *
 * F15-35 (K304 butir 4): setelah pendaftaran ditutup bagian disusun ulang
 * (`$urutan`): Tahap berikutnya, Persiapan lomba, lalu `#hari-ini` (babak
 * hari ini: semua, belum diisi, diisi belum terbit, terbit; `[data-hari-ini]`,
 * bertautan ke `admin/hasil?hari=&keadaan=`), baru keadaan pendaftaran,
 * ringkasan pendaftaran dan uang, Atlet unik, dan Angka lain. Selama
 * pendaftaran belum tutup susunannya tetap.
 *
 * @var CodeIgniter\View\View $this
 * @var array{pendaftaran: int, atlet: int, tim: int, sekolah: int, tagihan: int, lunas: int, belum: int, tim_tanpa_pembayar: int} $angka
 * @var array<string, int|float> $tambahan
 * @var array<string, int> $persiapan `RingkasanDasbor::persiapan()`
 * @var array{tanggal: string, babak: int, belum: int, diisi: int, terbit: int}|null $hariIni `DasborController::hariIni()`, `null` selama pendaftaran belum tutup
 * @var array{atlet: int, putra: int, putri: int, entri: int, per_ku: list<array{nama: string, putra: int, putri: int, atlet: int, entri: int}>} $atletUnik semua status
 * @var array{atlet: int, putra: int, putri: int, entri: int, per_ku: list<array{nama: string, putra: int, putri: int, atlet: int, entri: int}>} $atletLunas pendaftaran Lunas
 * @var list<array{kunci: string, judul: string, ikon: string, tautan: list<array{label: string, alamat: string}>, keadaan: string, selesai: bool, tanggal: string|null, jarak: string|null}> $langkah kosong bila pendaftaran belum tutup
 * @var string $keadaan salah satu konstanta BukaTutupPendaftaran
 * @var string $labelKeadaan
 * @var string $kalimat
 * @var bool   $semuaLengkap
 * @var int    $jumlahLengkap
 * @var int    $jumlahButir
 * @var int    $usulanNama usulan nama sekolah yang menunggu keputusan (K99)
 */

use App\Libraries\BukaTutupPendaftaran;
use App\Libraries\Hasil\JadwalPertandingan;

[$warnaKeadaan, $ikonKeadaan] = [
    BukaTutupPendaftaran::DISIAPKAN    => ['kuning', 'hourglass'],
    BukaTutupPendaftaran::BELUM_DIBUKA => ['biru', 'calendar-days'],
    BukaTutupPendaftaran::TERBUKA      => ['hijau', 'lock-open'],
    BukaTutupPendaftaran::DITUTUP      => ['abu', 'lock'],
][$keadaan];

$angkaBiasa  = static fn (int|float $n): string => number_format($n, is_float($n) && floor($n) !== $n ? 1 : 0, ',', '.');
$persenLunas = $angka['tagihan'] > 0 ? (int) round($angka['lunas'] / $angka['tagihan'] * 100) : 0;

$warnaIkon = [
    'biru'   => 'bg-primary-100 text-primary-700',
    'oranye' => 'bg-oranye-100 text-oranye-700',
    'hijau'  => 'bg-green-100 text-green-700',
    'ungu'   => 'bg-purple-100 text-purple-700',
    'abu'    => 'bg-gray-100 text-gray-600',
];
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Dasbor<?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Dasbor<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <?php $bagian = []; ?>
    <?php ob_start() ?>
    <?php
    // Kartu keadaan (F10-10): label kecil dan lencana, kalimat keadaan sebagai baris utama, tombol di bawahnya;
    // ilustrasi sapaan G10-08 di panel kanan, rata bawah, mulai md (hanya bila berkasnya ada).
    $sapaan = gambar_opsional('admin/dasbor-sapaan.webp', ['class' => 'hidden h-24 w-auto max-w-full object-contain md:block lg:h-28', 'data-gambar-admin' => 'dasbor-sapaan']);
    ?>
    <section class="flex overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-lembut" aria-label="Keadaan pendaftaran">
        <div class="min-w-0 flex-1 p-4 sm:p-5">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Keadaan pendaftaran</p>
                <span data-keadaan="<?= esc($keadaan, 'attr') ?>"><?= komponen('lencana', ['label' => $labelKeadaan, 'warna' => $warnaKeadaan, 'ikon' => $ikonKeadaan]) ?></span>
            </div>
            <p class="mt-2 max-w-2xl text-lg font-bold leading-snug text-balance text-gray-900 sm:text-xl" data-kalimat-keadaan><?= esc($kalimat) ?></p>
            <?php if (! $semuaLengkap) : ?>
                <p class="mt-3 flex items-start gap-2 text-sm text-yellow-800" id="peringatan-kelengkapan">
                    <?= ikon('circle-alert', 'mt-0.5 size-4 shrink-0') ?>
                    <span>Pengaturan wajib baru <?= $jumlahLengkap ?> dari <?= $jumlahButir ?> yang lengkap.
                    <a class="font-semibold underline hover:no-underline" href="<?= site_url('admin/pengecekan') ?>#kelengkapan-pengaturan">Lihat yang belum lengkap</a>.</span>
                </p>
            <?php endif ?>
            <div class="mt-4">
                <?= komponen('tombol', ['label' => 'Buka pengecekan', 'href' => site_url('admin/pengecekan'), 'varian' => 'kedua', 'ukuran' => 'kecil', 'ikon' => 'clipboard-list']) ?>
            </div>
        </div>
        <?php if ($sapaan !== '') : ?>
            <div class="hidden w-48 shrink-0 items-end justify-center bg-linear-to-l from-primary-50 to-white px-4 pt-3 md:flex lg:w-60" aria-hidden="true"><?= $sapaan ?></div>
        <?php endif ?>
    </section>
    <?php $bagian['keadaan'] = ob_get_clean() ?>
    <?php ob_start() ?>
    <?php if ($langkah !== []) : ?>
    <section class="rounded-2xl border border-primary-200 bg-white p-4 shadow-lembut sm:p-5" id="tahap-berikutnya" aria-labelledby="judul-tahap-berikutnya">
        <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
            <h2 id="judul-tahap-berikutnya" class="text-lg font-bold text-gray-900">Tahap berikutnya</h2>
            <p class="text-sm text-gray-500">Pendaftaran sudah tutup. Ini langkah panitia sampai lomba selesai.</p>
        </div>
        <ol class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <?php foreach ($langkah as $ke => $l) : ?>
                <li class="flex flex-col rounded-xl border p-3 <?= $l['selesai'] ? 'border-green-200 bg-green-50' : 'border-gray-200 bg-white' ?>" data-langkah="<?= esc($l['kunci'], 'attr') ?>"<?= $l['selesai'] ? ' data-selesai' : '' ?>>
                    <div class="flex items-start gap-3">
                        <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-lg <?= $l['selesai'] ? 'bg-green-100 text-green-700' : 'bg-primary-100 text-primary-700' ?>"><?= ikon($l['ikon'], 'size-4') ?></span>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Langkah <?= $ke + 1 ?></p>
                            <h3 class="font-bold leading-snug text-gray-900"><?= esc($l['judul']) ?></h3>
                        </div>
                        <?php if ($l['selesai']) : ?>
                            <?= ikon('circle-check', 'size-5 shrink-0 text-green-700', 'Selesai') ?>
                        <?php endif ?>
                    </div>
                    <?php if ($l['tanggal'] !== null) : ?>
                        <p class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm font-semibold text-gray-900" data-tanggal>
                            <span class="inline-flex items-center gap-1.5"><?= ikon('calendar-days', 'size-4 text-gray-500') ?><?= esc($l['tanggal']) ?></span>
                            <?php if ($l['jarak'] !== null) : ?>
                                <?= komponen('lencana', ['label' => $l['jarak'], 'warna' => 'abu', 'atribut' => ['data-jarak' => true]]) ?>
                            <?php endif ?>
                        </p>
                    <?php endif ?>
                    <?php if ($l['keadaan'] !== '') : ?>
                        <p class="mt-1 text-sm text-gray-600" data-keadaan-langkah><?= esc($l['keadaan']) ?></p>
                    <?php endif ?>
                    <div class="mt-auto flex flex-wrap gap-x-4 pt-1">
                        <?php foreach ($l['tautan'] as $t) : ?>
                            <a class="inline-flex min-h-11 items-center gap-1 text-sm font-semibold text-primary-700 hover:underline" href="<?= site_url($t['alamat']) ?>"><?= esc($t['label']) ?><?= ikon('arrow-right', 'size-4') ?></a>
                        <?php endforeach ?>
                    </div>
                </li>
            <?php endforeach ?>
        </ol>
    </section>
    <?php endif ?>
    <?php $bagian['tahap'] = ob_get_clean() ?>
    <?php ob_start() ?>
    <?php if ($hariIni !== null) : ?>
    <?php $alamatHasil = static fn (string $keadaanHasil): string => site_url('admin/hasil') . '?' . http_build_query(array_filter(['hari' => $hariIni['tanggal'], 'keadaan' => $keadaanHasil])); ?>
    <section class="rounded-2xl border border-primary-200 bg-white p-4 shadow-lembut sm:p-5" id="hari-ini" aria-labelledby="judul-hari-ini" data-tanggal="<?= esc($hariIni['tanggal'], 'attr') ?>">
        <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
            <h2 id="judul-hari-ini" class="text-lg font-bold text-gray-900">Hari ini</h2>
            <p class="text-sm text-gray-600"><?= esc(JadwalPertandingan::namaHari($hariIni['tanggal'])) ?></p>
        </div>
        <?php if ($hariIni['babak'] === 0) : ?>
            <p class="mt-2 text-sm text-gray-600" data-hari-ini-kosong>Tidak ada babak lomba di jadwal hari ini. <a class="font-semibold text-primary-700 underline hover:no-underline" href="<?= site_url('admin/jadwal-pertandingan') ?>">Lihat Jadwal pertandingan</a>.</p>
        <?php else : ?>
            <div class="mt-3 grid grid-cols-2 gap-3 xl:grid-cols-4">
                <?php foreach ([
                    // kunci => [label, ikon, keadaan saringan Hasil lomba (F15-34), warna ikon, keterangan]
                    'babak'  => ['Babak hari ini', 'list-ordered', '', 'text-gray-400', 'Semua babak di jadwal hari ini'],
                    'belum'  => ['Hasil belum diisi', 'clipboard-list', 'belum', 'text-oranye-600', 'dari ' . $hariIni['babak'] . ' babak hari ini'],
                    'diisi'  => ['Diisi, belum terbit', 'hourglass', 'diisi', 'text-primary-600', 'Periksa lalu terbitkan'],
                    'terbit' => ['Hasil terbit', 'trophy', 'terbit', 'text-green-700', 'dari ' . $hariIni['babak'] . ' babak hari ini'],
                ] as $kunci => [$labelHari, $ikonHari, $saringHasil, $warnaHari, $keteranganHari]) : ?>
                    <div class="relative rounded-2xl border border-gray-200 bg-white p-3 hover:border-primary-300 hover:bg-primary-50 sm:px-4" data-hari-ini="<?= $kunci ?>">
                        <?= ikon($ikonHari, $warnaHari) ?>
                        <p class="mt-1 text-2xl font-extrabold text-gray-900 tabular-nums" data-nilai><?= $angkaBiasa($hariIni[$kunci]) ?></p>
                        <p class="text-sm font-medium text-gray-600">
                            <a class="text-primary-800 underline after:absolute after:inset-0 hover:no-underline" href="<?= esc($alamatHasil($saringHasil), 'attr') ?>"><?= esc($labelHari) ?></a>
                        </p>
                        <p class="mt-0.5 text-xs text-gray-600" data-keterangan><?= esc($keteranganHari) ?></p>
                    </div>
                <?php endforeach ?>
            </div>
            <p class="mt-2 text-xs text-gray-600">Angka dihitung per babak. Tautannya membuka Hasil lomba yang tersaring hari ini, berisi nomor lomba.</p>
        <?php endif ?>
    </section>
    <?php endif ?>
    <?php $bagian['hari_ini'] = ob_get_clean() ?>
    <?php ob_start() ?>
    <section aria-labelledby="judul-angka" id="angka-pendaftaran">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
            <h2 id="judul-angka" class="text-lg font-bold text-gray-900">Ringkasan pendaftaran</h2>
            <a class="inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-primary-700 hover:underline" href="<?= site_url('admin/analitik') ?>" id="tautan-analitik"><?= ikon('chart-no-axes-combined', 'size-4') ?>Lihat analitik<?= ikon('arrow-right', 'size-4') ?></a>
        </div>
        <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
            <?php foreach ([
                'pendaftaran' => ['Pendaftaran', 'file-text', 'biru', false, $tambahan['pendaftaran_hari_ini'] > 0 ? '+' . $tambahan['pendaftaran_hari_ini'] . ' hari ini' : ''],
                'atlet'       => ['Atlet unik', 'user-round', 'oranye', false, $angkaBiasa($atletUnik['entri']) . ' entri nomor lomba'],
                'sekolah'     => ['Sekolah', 'school', 'hijau', false, $tambahan['kabupaten'] . ' kabupaten'],
                'tim'         => ['Tim beregu', 'users', 'ungu', false, ''],
                'tagihan'     => ['Tagihan', 'receipt', 'biru', true, ''],
                'lunas'       => ['Lunas', 'circle-check', 'hijau', true, $persenLunas . '% dari tagihan'],
                'belum'       => ['Belum dibayar', 'hourglass', 'oranye', true, ''],
            ] as $kunci => [$label, $ikon, $warna, $uang, $catatan]) : ?>
                <div class="<?= $uang ? 'col-span-2 sm:col-span-1' : '' ?> rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut" data-angka="<?= $kunci ?>">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-gray-500"><?= $label ?></p>
                            <p class="mt-1 font-extrabold tracking-tight text-gray-900 <?= $uang ? 'text-xl sm:text-2xl' : 'text-2xl sm:text-3xl' ?>" data-nilai><?= $uang ? esc(rupiah($angka[$kunci])) : $angka[$kunci] ?></p>
                        </div>
                        <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl <?= $warnaIkon[$warna] ?>"><?= ikon($ikon) ?></span>
                    </div>
                    <?php if ($catatan !== '') : ?>
                        <p class="mt-1 text-sm text-gray-500"><?= esc($catatan) ?></p>
                    <?php endif ?>
                    <?php if ($kunci === 'lunas') : ?>
                        <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-gray-200" role="progressbar" aria-label="Bagian tagihan yang sudah lunas" aria-valuenow="<?= $persenLunas ?>" aria-valuemin="0" aria-valuemax="100">
                            <div class="h-full rounded-full bg-green-600 <?= lebar_tw($persenLunas) ?>"></div>
                        </div>
                    <?php endif ?>
                </div>
            <?php endforeach; ?>
            <a class="group col-span-2 rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut hover:border-primary-300 hover:bg-primary-50 sm:col-span-1" href="<?= site_url('admin/rekap') ?>">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-sm font-medium text-gray-500">Rekap lengkap</p>
                        <p class="mt-1 font-semibold text-primary-800">Lihat rekap dan unduh Excel</p>
                    </div>
                    <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl <?= $warnaIkon['abu'] ?> group-hover:bg-primary-100 group-hover:text-primary-700"><?= ikon('arrow-right') ?></span>
                </div>
            </a>
        </div>

        <?php if ($angka['tim_tanpa_pembayar'] > 0) : ?>
            <div class="mt-3" id="tim-tanpa-pembayar">
                <?= komponen('peringatan', ['jenis' => 'peringatan', 'isi' => '<strong>' . (int) $angka['tim_tanpa_pembayar'] . '</strong> regu beregu tidak punya pembayar biaya regu. <a class="font-semibold underline hover:no-underline" href="' . site_url('admin/rekap/keuangan') . '#judul-tim-tanpa-pembayar">Lihat daftarnya di rekap keuangan</a>.']) ?>
            </div>
        <?php endif ?>
        <?php if ($usulanNama > 0) : ?>
            <div class="mt-3" id="usulan-nama-menunggu">
                <?= komponen('peringatan', ['jenis' => 'info', 'isi' => '<strong>' . $usulanNama . '</strong> usulan nama sekolah dari pendaftar menunggu keputusan. <a class="font-semibold underline hover:no-underline" href="' . site_url('admin/sekolah/usulan') . '">Periksa usulannya</a>.']) ?>
            </div>
        <?php endif ?>
    </section>
    <?php $bagian['ringkasan'] = ob_get_clean() ?>
    <?php ob_start() ?>
    <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" id="atlet-unik" aria-labelledby="judul-atlet-unik">
        <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-2">
            <div class="min-w-0">
                <h2 id="judul-atlet-unik" class="text-lg font-bold text-gray-900">Atlet unik</h2>
                <p class="text-sm text-gray-600">Satu atlet dihitung sekali walau ikut beberapa nomor. Entri nomor lomba menghitung setiap nomor yang diikuti.</p>
            </div>
            <a class="inline-flex min-h-11 items-center gap-1 text-sm font-semibold text-primary-700 hover:underline" href="<?= site_url('admin/rekap/atlet-unik') ?>">Rekap atlet unik per sekolah<?= ikon('arrow-right', 'size-4') ?></a>
        </div>
        <dl class="mt-3 grid grid-cols-2 gap-3 md:grid-cols-4">
            <?php foreach ([
                'atlet' => ['Atlet unik', 'user-round', 'bg-oranye-100 text-oranye-700'],
                'putra' => ['Putra', 'user', 'bg-primary-100 text-primary-700'],
                'putri' => ['Putri', 'user-round', 'bg-purple-100 text-purple-700'],
                'entri' => ['Entri nomor lomba', 'list-checks', 'bg-green-100 text-green-700'],
            ] as $kunci => [$label, $ikon, $warna]) : ?>
                <div class="flex items-center gap-3 rounded-xl border border-gray-200 p-3" data-atlet-unik="<?= $kunci ?>">
                    <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl <?= $warna ?>"><?= ikon($ikon) ?></span>
                    <div class="min-w-0">
                        <dt class="text-sm font-medium text-gray-500"><?= $label ?></dt>
                        <dd class="text-2xl font-extrabold tracking-tight text-gray-900 tabular-nums" data-nilai><?= $angkaBiasa($atletUnik[$kunci]) ?></dd>
                        <dd class="text-xs text-gray-600" data-lunas><?= $angkaBiasa($atletLunas[$kunci]) ?> dari pendaftaran Lunas</dd>
                    </div>
                </div>
            <?php endforeach; ?>
        </dl>
        <?php if ($atletUnik['per_ku'] !== []) : ?>
            <?php $lunasKu = array_column($atletLunas['per_ku'], null, 'nama'); ?>
            <div class="mt-3 overflow-x-auto rounded-xl border border-gray-200">
                <table class="w-full text-left text-sm text-gray-700" id="tabel-atlet-unik-ku">
                    <caption class="sr-only">Atlet unik per kelompok umur</caption>
                    <thead class="bg-gray-50 text-xs font-bold uppercase tracking-wide text-gray-600">
                        <tr>
                            <th scope="col" class="px-3 py-2">Kelompok umur</th>
                            <th scope="col" class="px-3 py-2 text-end">Putra</th>
                            <th scope="col" class="px-3 py-2 text-end">Putri</th>
                            <th scope="col" class="px-3 py-2 text-end">Atlet unik</th>
                            <th scope="col" class="px-3 py-2 text-end">Lunas</th>
                            <th scope="col" class="px-3 py-2 text-end">Entri nomor</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($atletUnik['per_ku'] as $ku) : ?>
                            <tr class="border-t border-gray-100" data-ku="<?= esc($ku['nama'], 'attr') ?>">
                                <th scope="row" class="px-3 py-2 font-semibold text-gray-900"><?= esc($ku['nama']) ?></th>
                                <td class="px-3 py-2 text-end tabular-nums"><?= $angkaBiasa($ku['putra']) ?></td>
                                <td class="px-3 py-2 text-end tabular-nums"><?= $angkaBiasa($ku['putri']) ?></td>
                                <td class="px-3 py-2 text-end font-bold tabular-nums text-gray-900"><?= $angkaBiasa($ku['atlet']) ?></td>
                                <td class="px-3 py-2 text-end tabular-nums"><?= $angkaBiasa($lunasKu[$ku['nama']]['atlet'] ?? 0) ?></td>
                                <td class="px-3 py-2 text-end tabular-nums"><?= $angkaBiasa($ku['entri']) ?></td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                    <tfoot class="border-t-2 border-gray-200 bg-gray-50 font-semibold text-gray-900">
                        <tr>
                            <th scope="row" class="px-3 py-2">Jumlah</th>
                            <td class="px-3 py-2 text-end tabular-nums"><?= $angkaBiasa($atletUnik['putra']) ?></td>
                            <td class="px-3 py-2 text-end tabular-nums"><?= $angkaBiasa($atletUnik['putri']) ?></td>
                            <td class="px-3 py-2 text-end tabular-nums"><?= $angkaBiasa($atletUnik['atlet']) ?></td>
                            <td class="px-3 py-2 text-end tabular-nums"><?= $angkaBiasa($atletLunas['atlet']) ?></td>
                            <td class="px-3 py-2 text-end tabular-nums"><?= $angkaBiasa($atletUnik['entri']) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        <?php endif ?>
    </section>
    <?php $bagian['atlet_unik'] = ob_get_clean() ?>
    <?php ob_start() ?>
    <section aria-labelledby="judul-persiapan" id="angka-persiapan">
        <h2 id="judul-persiapan" class="mb-3 text-lg font-bold text-gray-900">Persiapan lomba</h2>
        <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5">
            <?php foreach ([
                // kunci => [label, ikon, alamat, pembanding (dari …) atau keterangan]
                // F13-07: Atlet Lunas dan Entri nomor lomba sudah ada di Atlet unik (tidak diulang).
                'sekolah_lunas'    => ['Sekolah Lunas', 'school', '', 'dari ' . $angkaBiasa($angka['sekolah']) . ' sekolah', $angka['sekolah']],
                'bib_lunas'        => ['BIB sudah dibuat', 'hash', 'admin/atlet/nomor-dada', 'dari ' . $angkaBiasa($persiapan['atlet_lunas']) . ' atlet Lunas', $persiapan['atlet_lunas']],
                'ofisial'          => ['Ofisial', 'users-round', '', $angkaBiasa($persiapan['ofisial_lunas']) . ' dari pendaftaran Lunas', null],
                'nomor_berpeserta' => ['Nomor lomba berpeserta', 'flag', '', 'dari ' . $angkaBiasa($persiapan['nomor_aktif']) . ' nomor aktif', $persiapan['nomor_aktif']],
                'babak_dikunci'    => ['Babak sudah dikunci', 'list-ordered', 'admin/seri', 'dari ' . $angkaBiasa($persiapan['babak']) . ' babak', $persiapan['babak']],
                'hasil_terbit'     => ['Hasil terbit', 'trophy', 'admin/hasil', 'dari ' . $angkaBiasa($persiapan['nomor_dilombakan']) . ' nomor dilombakan', $persiapan['nomor_dilombakan']],
                'atlet_ditolak'    => ['Atlet ditolak', 'user-x', 'admin/atlet-ditolak', 'Ditolak panitia, tidak ikut lomba', null],
                // Daftar ulang (F12-01, K195).
                'daftar_ulang'     => ['Sudah daftar ulang', 'scan-qr-code', 'admin/daftar-ulang/rekap', 'BIB diambil, dari ' . $angkaBiasa($tambahan['pendaftaran_lunas']) . ' pendaftaran Lunas', $tambahan['pendaftaran_lunas']],
                'atlet_ikut'       => ['Atlet Ikut', 'user-check', 'admin/daftar-ulang/rekap', 'dari ' . $angkaBiasa($persiapan['atlet_lunas']) . ' atlet Lunas', $persiapan['atlet_lunas']],
                'atlet_tidak_ikut' => ['Atlet Tidak ikut', 'user-minus', 'admin/daftar-ulang/rekap', 'Tidak masuk pembagian heat', null],
            ] as $kunci => [$label, $ikon, $alamat, $keterangan, $dari]) : ?>
                <?php $persen = $dari !== null && $dari > 0 ? (int) min(100, round($persiapan[$kunci] / $dari * 100)) : null; ?>
                <div class="relative rounded-2xl border border-gray-200 bg-white p-3 sm:px-4" data-persiapan="<?= $kunci ?>">
                    <?= ikon($ikon, 'text-gray-400') ?>
                    <p class="mt-1 text-2xl font-extrabold text-gray-900 tabular-nums" data-nilai><?= $angkaBiasa($persiapan[$kunci]) ?></p>
                    <p class="text-sm font-medium text-gray-600">
                        <?php if ($alamat !== '') : ?>
                            <a class="text-primary-800 underline after:absolute after:inset-0 hover:no-underline" href="<?= site_url($alamat) ?>"><?= $label ?></a>
                        <?php else : ?>
                            <?= $label ?>
                        <?php endif ?>
                    </p>
                    <p class="mt-0.5 text-xs text-gray-600" data-keterangan><?= esc($keterangan) ?></p>
                    <?php if ($persen !== null) : ?>
                        <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-gray-200" role="progressbar" aria-label="<?= esc($label . ' ' . $keterangan, 'attr') ?>" aria-valuenow="<?= $persen ?>" aria-valuemin="0" aria-valuemax="100">
                            <div class="h-full rounded-full bg-primary-600 <?= lebar_tw($persen) ?>"></div>
                        </div>
                    <?php endif ?>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php $bagian['persiapan'] = ob_get_clean() ?>
    <?php ob_start() ?>
    <?php // F13-07: jarang dipakai, jadi terlipat; terbuka sendiri bila ada bukti bayar yang perlu diperiksa. BIB terbit, atlet putra, dan atlet putri sudah ada di atas. ?>
    <?php $adaSorot = $tambahan['perlu_diperiksa'] > 0 || $tambahan['bukti_baru'] > 0; ?>
    <details class="group" id="angka-tambahan"<?= $adaSorot ? ' open' : '' ?>>
        <summary class="mb-3 flex min-h-11 cursor-pointer list-none items-center gap-2">
            <h2 id="judul-tambahan" class="text-lg font-bold text-gray-900">Angka lain</h2>
            <span class="text-sm text-gray-600 group-open:hidden">bukti bayar, pendaftaran, kunjungan</span>
            <?= ikon('chevron-down', 'ms-auto size-5 shrink-0 text-gray-600 transition-transform group-open:rotate-180') ?>
        </summary>
        <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5 2xl:grid-cols-6">
            <?php foreach ([
                // F10-04: dua angka bukti bayar berbeda; keterangannya menyebut bedanya.
                'perlu_diperiksa'      => ['Menunggu, bukti sudah ada', 'file-search', 'admin/pendaftaran?status=menunggu&bukti=ada', 'Tinggal diperiksa lalu ditandai Lunas'],
                // F8-02: pendaftaran dengan bukti bayar baru dari ofisial yang belum diperiksa.
                'bukti_baru'           => ['Bukti bayar baru belum diperiksa', 'bell', 'admin/pendaftaran?bukti=baru', 'Belum ditandai "Sudah diperiksa", termasuk di pendaftaran Lunas'],
                'pendaftaran_menunggu' => ['Pendaftaran menunggu', 'clock', ''],
                'pendaftaran_lunas'    => ['Pendaftaran lunas', 'badge-check', ''],
                'rata_atlet'           => ['Atlet per pendaftaran', 'calculator', ''],
                'pendaftaran_hari_ini' => ['Pendaftaran hari ini', 'calendar-check', ''],
                'atlet_hari_ini'       => ['Atlet hari ini', 'calendar-plus', ''],
                'kabupaten'            => ['Kabupaten', 'map-pin', ''],
                'pengunjung_hari_ini'  => ['Pengunjung hari ini', 'eye', ''],
                'kunjungan_hari_ini'   => ['Halaman dibuka hari ini', 'app-window', ''],
            ] as $kunci => $kartuTambahan) : ?>
                <?php [$label, $ikon, $alamat] = $kartuTambahan; $keterangan = $kartuTambahan[3] ?? ''; ?>
                <?php $sorot = in_array($kunci, ['perlu_diperiksa', 'bukti_baru'], true) && $tambahan[$kunci] > 0; ?>
                <div class="relative rounded-2xl border p-3 sm:px-4 <?= $sorot ? 'border-oranye-300 bg-oranye-50' : 'border-gray-200 bg-white' ?>" data-tambahan="<?= $kunci ?>"<?= $sorot ? ' data-sorot' : '' ?>>
                    <?= ikon($ikon, $sorot ? 'text-oranye-600' : 'text-gray-400') ?>
                    <p class="mt-1 text-2xl font-extrabold text-gray-900" data-nilai><?= $angkaBiasa($tambahan[$kunci]) ?></p>
                    <p class="text-sm font-medium text-gray-600">
                        <?php if ($alamat !== '') : ?>
                            <a class="text-primary-800 underline after:absolute after:inset-0 hover:no-underline" href="<?= site_url($alamat) ?>"><?= $label ?></a>
                        <?php else : ?>
                            <?= $label ?>
                        <?php endif ?>
                    </p>
                    <?php if ($keterangan !== '') : ?>
                        <p class="mt-1 text-xs text-gray-600" data-keterangan><?= esc($keterangan) ?></p>
                    <?php endif ?>
                </div>
            <?php endforeach; ?>
        </div>
    </details>
    <?php $bagian['tambahan'] = ob_get_clean() ?>
    <?php ob_start() ?>
    <?php if ($angka['pendaftaran'] === 0) : ?>
    <section aria-labelledby="judul-kosong" data-dasbor-kosong>
        <?= komponen('kosong', [
            'padat'    => true,
            'gambar' => ['gambar/admin/kosong-admin.webp', 'gambar/keadaan/kosong-data.webp'],
            'ikon'     => 'inbox',
            'judul'    => 'Belum ada pendaftaran',
            'idJudul'  => 'judul-kosong',
            'teksHtml' => 'Pendaftaran dari sekolah akan muncul di sini setelah formulir pendaftaran dibuka. <strong>Langkah berikutnya:</strong> pastikan semua butir di <a class="font-semibold text-primary-700 underline hover:no-underline" href="' . site_url('admin/pengecekan') . '">Pengecekan</a> sudah bercentang.',
        ]) ?>
    </section>
    <?php endif ?>
    <?php $bagian['kosong'] = ob_get_clean() ?>
    <?php
    // F15-35 (K304 butir 4): setelah pendaftaran ditutup, pekerjaan lomba di atas
    // (Tahap berikutnya, Persiapan lomba, Hari ini), pendaftaran dan uang di bawah.
    $urutan = $hariIni !== null
        ? ['tahap', 'persiapan', 'hari_ini', 'keadaan', 'ringkasan', 'atlet_unik', 'tambahan', 'kosong']
        : ['keadaan', 'tahap', 'ringkasan', 'atlet_unik', 'persiapan', 'tambahan', 'kosong'];

    foreach ($urutan as $kunciBagian) {
        echo $bagian[$kunciBagian];
    }
    ?>
</div>
<?= $this->endSection() ?>
