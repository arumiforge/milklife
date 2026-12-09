<?php
/**
 * Halaman publik Hasil Lengkap (F15-16, K274 butir 6), per hari (F15-32,
 * K303 butir 1): nomor yang terbit berurutan seperti Buku Hasil (F15-15,
 * urut KU lalu urutan nomor, "Event n"), bergaya lembar resmi, hanya babak
 * hari yang dipilih. Seperti halaman Hasil, hanya nomor terbit yang tampil.
 * Pengendali: `App\Controllers\HasilController::lengkap()`.
 *
 * - Tab hari bergaya tab hari Jadwal, tautan `hasil/lengkap/<penggal>`
 *   (K266, tanpa JavaScript). Hari tanpa hasil terbit tetap punya tab dan
 *   tampil kosong.
 * - Tata letak buku (F17-24, K349): di layar lebar (lg) daftar isi lengket
 *   di kiri dan bisa digulir sendiri, kotak cari serta Buka semua dan Tutup
 *   semua di bawahnya, lembar selebar sisa layar di kanan. Daftar isi urut
 *   nomor seperti isinya (Event n, lalu babaknya dengan kode dan jam), menaut
 *   ke nomor dan babaknya di lembar, dan menyala (`data-aktif`) mengikuti
 *   bagian yang sedang dibaca. Di ponsel daftar isi `<details>` di atas,
 *   ditutup oleh `aset/js/hasil-publik.js` (`data-lipat-ponsel`), dan setiap
 *   nomor diakhiri tautan "Kembali ke daftar isi".
 * - Unduh Buku Hasil PDF semua hari (pita judul) dan hari itu (A4/F4).
 * - Tiap nomor satu bagian buka-tutup (`<details>`, F17-12) yang tertutup
 *   bawaan, supaya halaman tetap pendek walau hasilnya banyak; kop lembar di
 *   atasnya. Dengan skrip: kotak cari nomor, atlet, atau sekolah yang
 *   menyaring bagian dan daftar isinya (`[data-cari-event]`) serta tombol
 *   Buka semua dan Tutup semua; tautan daftar isi membuka bagian tujuannya.
 * - Nomor komponen Trilomba tidak tampil (F17-24, K349).
 *
 * @var CodeIgniter\View\View $this
 * @var string                $namaAcara
 * @var array<string, mixed>  $data    `LembarResmi::semua()`
 * @var list<string>          $hari    tab 'Y-m-d' urut (`HasilController::hariLengkap()`)
 * @var list<string>          $terbit  hari yang punya babak terbit
 * @var string|null           $dipilih hari yang dibuka
 * @var list<array<string, mixed>> $event  nomor dengan babak terbit hari itu (`HasilController::eventHari()`)
 */

use App\Libraries\Hasil\BukuHasil;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\LembarResmi;

// Label pil hari seperti Jadwal: [hari singkat, tanggal singkat], misalnya ['Rab', '9 Des'].
$labelTab = static function (string $tanggal): array {
    $bagian = explode(', ', JadwalPertandingan::namaHari($tanggal), 2);
    $tgl    = explode(' ', $bagian[1] ?? '');

    return [mb_substr($bagian[0], 0, 3), ($tgl[0] ?? '') . ' ' . mb_substr($tgl[1] ?? '', 0, 3)];
};
$jumlahBabak = array_sum(array_map(static fn (array $e): int => count($e['babak']), $event));
?>
<?= $this->extend('tata_letak/publik_tw') ?>

<?= $this->section('judul') ?>Hasil Lengkap<?= $dipilih === null ? '' : ' ' . esc(JadwalPertandingan::namaHari($dipilih)) ?> – <?= esc($namaAcara) ?><?= $this->endSection() ?>

<?= $this->section('keterangan') ?>Hasil lomba yang sudah diterbitkan panitia per hari, bergaya lembar resmi Buku Hasil.<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<?= view('tata_letak/_judul_halaman_tw', [
    'inggris' => 'Complete Results',
    'judul'   => 'Hasil Lengkap',
    'ikon'    => 'trophy',
    'gambar'  => 'judul/hasil.webp',
    'teks'    => 'Hasil lomba yang sudah diterbitkan panitia per hari, sama dengan Buku Hasil.',
    'jejak'   => [['Beranda', site_url('/')], ['Hasil', site_url('hasil')], ['Hasil Lengkap']],
    // Isi PDF: dengan percobaan atau hanya hasil terbaik, juga untuk tombol per hari (F17-31, K357).
    'aksi'    => $data['event'] === [] ? null : '<div class="flex flex-wrap items-center justify-center gap-2" id="unduh-buku-publik">'
        . view('hasil/_pilih_isi_unduh', ['sasaran' => 'unduh-buku-publik unduh-buku-hari', 'id' => 'isi-unduh-buku-publik', 'padat' => true], ['saveData' => false])
        . komponen('tombol_pdf', [
            'href'   => site_url('hasil/lengkap/pdf'),
            'tombol' => ['label' => 'Unduh Buku Hasil semua hari (PDF)', 'varian' => 'kedua', 'ikon' => 'download', 'atribut' => ['data-unduh-buku-hasil' => true]],
        ])
        // Final saja, gabungan saja, 8 besar, Juara 1–3, tanpa tanda lolos (F17-33, K359); dibuka di baris sendiri.
        . view('hasil/_pilih_tampilan_unduh', ['sasaran' => 'unduh-buku-publik unduh-buku-hari', 'id' => 'tampilan-buku-publik', 'padat' => true], ['saveData' => false])
        . '</div>',
], ['saveData' => false]) ?>

<div class="mx-auto max-w-screen-2xl space-y-6 px-4 py-8 sm:py-10" data-hasil-publik>
    <?php if ($data['event'] === []) : ?>
        <div id="hasil-lengkap-kosong">
            <?= komponen('kosong', [
                'gambar' => 'gambar/keadaan/kosong-hasil.webp',
                'ikon'   => 'hourglass',
                'judul'  => 'Hasil belum diterbitkan',
                'teks'   => 'Panitia belum menerbitkan hasil lomba. Hasil tiap nomor tampil di sini setelah diumumkan.',
                'aksi'   => komponen('tombol', ['label' => 'Ke halaman Hasil', 'href' => site_url('hasil'), 'varian' => 'kedua', 'ikon' => 'arrow-left']),
            ]) ?>
        </div>
    <?php elseif ($dipilih !== null) : ?>
        <nav aria-label="Pilih hari" data-tab-hari>
            <ul class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1 sm:mx-0 sm:flex-wrap sm:overflow-visible sm:px-0 sm:pb-0">
                <?php foreach ($hari as $h) : ?>
                    <?php $tabAktif = $h === $dipilih; $adaHasil = in_array($h, $terbit, true); [$hariSingkat, $tanggalSingkat] = $labelTab($h); ?>
                    <li class="min-w-18 flex-1 sm:min-w-0 sm:flex-none">
                        <a href="<?= site_url('hasil/lengkap/' . JadwalPertandingan::penggalHari($h)) ?>" class="<?= $tabAktif ? 'border border-primary-700 bg-primary-700 text-white' : 'border border-gray-300 bg-white hover:bg-gray-50 ' . ($adaHasil ? 'text-gray-800' : 'text-gray-500') ?> relative flex min-h-11 flex-col items-center justify-center rounded-2xl px-2 py-1.5 text-center leading-tight whitespace-nowrap sm:inline-flex sm:flex-row sm:gap-1 sm:rounded-full sm:px-4 sm:py-0 sm:text-sm sm:font-semibold"<?= $tabAktif ? ' aria-current="page"' : '' ?> data-hari="<?= $h ?>"<?= $adaHasil ? '' : ' data-hari-kosong' ?>>
                            <span aria-hidden="true" class="text-xs font-medium sm:text-sm sm:font-semibold"><?= esc($hariSingkat) ?><span class="hidden sm:inline">,</span></span>
                            <span aria-hidden="true" class="text-sm font-bold sm:font-semibold"><?= esc($tanggalSingkat) ?></span>
                            <span class="sr-only"><?= esc(JadwalPertandingan::namaHari($h)) ?><?= $adaHasil ? '' : ', belum ada hasil' ?></span>
                        </a>
                    </li>
                <?php endforeach ?>
            </ul>
        </nav>

    <?php endif ?>

    <?php if ($data['event'] !== []) : ?>
        <?php if ($dipilih !== null) : ?>
        <div class="flex items-center justify-between gap-3 sm:flex-wrap">
            <h2 class="min-w-0 text-xl font-bold text-primary-900 sm:text-2xl" data-judul-hari><?= esc(JadwalPertandingan::namaHari((string) $dipilih)) ?></h2>
            <?php if ($event !== []) : ?>
                <?php // Buku Hasil hari ini saja; ikon di ponsel, berteks mulai layar sm. ?>
                <span id="unduh-buku-hari"><?= komponen('tombol_pdf', [
                    'href'   => site_url('hasil/lengkap/pdf') . '?hari=' . $dipilih,
                    'tombol' => ['label' => 'Unduh PDF ' . implode(', ', $labelTab((string) $dipilih)), 'labelKelas' => 'hidden sm:inline', 'varian' => 'kedua', 'ikon' => 'download', 'atribut' => ['aria-label' => 'Unduh Buku Hasil ' . JadwalPertandingan::namaHari((string) $dipilih) . ' (PDF)', 'data-unduh-buku-hari' => $dipilih]],
                ]) ?></span>
            <?php endif ?>
        </div>
        <?php endif ?>

        <?php if ($event === []) : ?>
            <div id="hasil-hari-kosong">
                <?= komponen('kosong', [
                    'gambar' => 'gambar/keadaan/kosong-hasil.webp',
                    'ikon'   => 'hourglass',
                    'judul'  => 'Belum ada hasil di hari ini',
                    'teks'   => 'Hasil lomba hari ini tampil di sini setelah diterbitkan panitia. Pilih hari lain untuk melihat hasil yang sudah ada.',
                ]) ?>
            </div>
        <?php else : ?>
            <?php
            $kop = '<div data-kop-hasil-lengkap>';

            foreach (BukuHasil::barisKop($data['hari']) as $baris) {
                $kop .= $baris === '' ? '' : '<p class="kop-baris">' . esc($baris) . '</p>';
            }

            $kop .= '<div class="garis" aria-hidden="true">' . LembarResmi::garis() . '</div></div>';
            $hariIni = $dipilih === null ? '' : ' ' . JadwalPertandingan::namaHari($dipilih);
            ?>
            <?php // Tata letak buku (F17-24): daftar isi dan alat cari lengket di kiri layar lebar, lembar di kanan. ?>
            <div class="lg:grid lg:grid-cols-[17rem_minmax(0,1fr)] lg:items-start lg:gap-8 xl:grid-cols-[19rem_minmax(0,1fr)]" data-buku-hasil>
                <aside class="mb-6 space-y-3 lg:mb-0" data-sisi-buku>
                    <?php // Daftar isi urut nomor seperti isinya; tertutup di ponsel (hasil-publik.js), menyala mengikuti bagian yang dibaca. ?>
                    <details class="group rounded-2xl border border-gray-200 bg-white shadow-lembut" id="daftar-isi" open data-daftar-isi data-lipat-ponsel>
                        <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 [&::-webkit-details-marker]:hidden">
                            <span class="text-lg font-extrabold text-primary-900" id="judul-daftar-isi">Daftar isi <span class="text-base font-semibold text-gray-600">(<?= count($event) ?> nomor, <?= $jumlahBabak ?> babak)</span></span>
                            <?= ikon('chevron-down', 'size-5 shrink-0 text-gray-600 transition-transform group-open:rotate-180') ?>
                        </summary>
                        <nav class="border-t border-gray-100 p-2" aria-labelledby="judul-daftar-isi" data-daftar-isi-gulir>
                            <section data-hari="<?= esc($dipilih ?? '', 'attr') ?>">
                                <ol class="divide-y divide-gray-100 text-sm">
                                    <?php foreach ($event as $e) : ?>
                                        <li class="py-1" data-isi-event="<?= (int) $e['id'] ?>">
                                            <a class="flex min-h-11 items-baseline gap-2 rounded-lg px-2 py-1.5 font-semibold text-gray-900 hover:bg-gray-50 hover:text-primary-700 lg:min-h-0" href="#event-<?= esc($e['kunci'], 'attr') ?>" data-isi-nomor="<?= (int) $e['id'] ?>">
                                                <span class="w-16 shrink-0 tabular-nums text-oranye-700">Event <?= (int) $e['no'] ?></span>
                                                <span class="min-w-0 break-words"><?= esc($e['judul']) ?></span>
                                            </a>
                                            <ol>
                                                <?php foreach ($e['babak'] as $b) : ?>
                                                    <li>
                                                        <a class="flex min-h-11 flex-wrap items-baseline gap-x-2 rounded-lg py-1 ps-20 pe-2 text-gray-700 hover:bg-gray-50 hover:text-primary-700 lg:min-h-0" href="#resmi-babak-<?= (int) $b['id'] ?>" data-isi-babak="<?= (int) $b['id'] ?>" data-isi-event="<?= (int) $e['id'] ?>">
                                                            <span class="font-semibold text-gray-900"><span class="sr-only"><?= esc($e['judul']) ?> – </span><?= esc($b['nama']) ?></span>
                                                            <span class="text-xs tabular-nums text-gray-600"><?= esc(implode(' · ', array_filter([JadwalPertandingan::labelAcara($b['kode']), ($b['jam'] ?? null) === null ? '' : jam_id($b['jam'])]))) ?></span>
                                                        </a>
                                                    </li>
                                                <?php endforeach ?>
                                            </ol>
                                        </li>
                                    <?php endforeach ?>
                                </ol>
                            </section>
                        </nav>
                    </details>

                    <?php // Cari dan Buka/Tutup semua di bawah daftar isi; butuh skrip (hasil-publik.js). ?>
                    <div class="space-y-2" data-alat-event hidden>
                        <label for="cari-event" class="sr-only">Cari nomor, atlet, atau sekolah</label>
                        <input type="search" id="cari-event" class="block min-h-11 w-full rounded-lg border border-gray-300 bg-white px-3 text-base text-gray-900 focus:border-primary-500 focus:ring-primary-500" placeholder="Cari nomor, atlet, atau sekolah" autocomplete="off" data-cari-event>
                        <div class="flex gap-2">
                            <button type="button" class="inline-flex min-h-11 flex-1 items-center justify-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3 text-sm font-semibold text-gray-800 hover:bg-gray-50" data-buka-semua-event><?= ikon('chevrons-up-down', 'size-4') ?>Buka semua</button>
                            <button type="button" class="inline-flex min-h-11 flex-1 items-center justify-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3 text-sm font-semibold text-gray-800 hover:bg-gray-50" data-tutup-semua-event><?= ikon('chevrons-down-up', 'size-4') ?>Tutup semua</button>
                        </div>
                        <p class="text-sm text-gray-600 empty:hidden" aria-live="polite" data-cari-event-status></p>
                    </div>
                </aside>

                <div class="min-w-0 space-y-3">
                    <?= view('hasil/lembar_resmi/_bingkai', ['label' => 'Kop Hasil Lengkap' . $hariIni, 'isi' => $kop, 'lebar' => true], ['saveData' => false]) ?>

                    <?php // Satu nomor satu bagian buka-tutup, tertutup bawaan (F17-12). ?>
                    <p class="flex items-center gap-2 text-sm text-gray-600 md:hidden" data-petunjuk-geser><?= ikon('move-horizontal', 'size-4 shrink-0') ?>Ketuk nomor untuk membuka hasilnya. Geser lembar ke samping untuk melihat semua kolom.</p>
                    <ol class="space-y-3" aria-label="Hasil per nomor<?= esc($hariIni, 'attr') ?>" data-daftar-event>
                        <?php foreach ($event as $e) : ?>
                            <li data-event-lengkap="<?= (int) $e['id'] ?>">
                                <details class="group rounded-2xl border border-gray-200 bg-white shadow-lembut" id="event-<?= esc($e['kunci'], 'attr') ?>">
                                    <summary class="flex min-h-12 cursor-pointer list-none items-center gap-3 rounded-2xl px-4 py-3 hover:bg-gray-50 focus:outline-none focus-visible:ring-4 focus-visible:ring-primary-300 [&::-webkit-details-marker]:hidden">
                                        <span class="w-20 shrink-0 font-semibold tabular-nums text-oranye-700">Event <?= (int) $e['no'] ?></span>
                                        <span class="min-w-0 flex-1 font-bold break-words text-gray-900"><?= esc($e['judul']) ?></span>
                                        <span class="hidden shrink-0 text-sm text-gray-600 sm:inline"><?= esc(implode(', ', array_map(static fn (array $b): string => (string) $b['nama'], $e['babak']))) ?></span>
                                        <?= ikon('chevron-down', 'size-5 shrink-0 text-gray-600 transition-transform group-open:rotate-180') ?>
                                    </summary>
                                    <div class="border-t border-gray-100 px-2 py-3 sm:px-4">
                                        <?= view('hasil/lembar_resmi/_bingkai', [
                                            'label'    => 'Lembar resmi Event ' . $e['no'] . ' ' . $e['judul'],
                                            'petunjuk' => false,
                                            'lebar'    => true,
                                            'isi'      => view('hasil/lembar_resmi/_nomor', ['e' => $e, 'tautan' => true], ['saveData' => false])
                                                . '<p class="kembali-isi"><a href="#daftar-isi" data-kembali-isi>Kembali ke daftar isi</a></p>',
                                        ], ['saveData' => false]) ?>
                                    </div>
                                </details>
                            </li>
                        <?php endforeach ?>
                    </ol>
                </div>
            </div>
        <?php endif ?>

        <p><a href="<?= site_url('hasil/klasemen') ?>" class="inline-flex min-h-11 items-center gap-1 font-semibold text-primary-700 hover:underline">Lihat klasemen sekolah<?= ikon('arrow-right', 'size-4') ?></a></p>
    <?php endif ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/hasil-publik.js') ?>"></script>
<?php if ($data['event'] !== []) : ?>
    <script src="<?= aset('js/pilih-babak-unduh.js') ?>"></script>
<?php endif ?>
<?= $this->endSection() ?>
