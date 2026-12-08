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
 * - Daftar isi hari itu (babak terbit urut jam lalu kode, menaut ke babaknya
 *   di lembar) di dalam `<details>`: terbuka di desktop, ditutup di ponsel oleh
 *   `aset/js/hasil-publik.js` (`data-lipat-ponsel`). Setiap nomor diakhiri
 *   tautan "Kembali ke daftar isi".
 * - Unduh Buku Hasil PDF semua hari (pita judul) dan hari itu (A4/F4).
 *
 * @var CodeIgniter\View\View $this
 * @var string                $namaAcara
 * @var array<string, mixed>  $data    `LembarResmi::semua()`
 * @var list<string>          $hari    tab 'Y-m-d' urut (`HasilController::hariLengkap()`)
 * @var list<string>          $terbit  hari yang punya babak terbit
 * @var string|null           $dipilih hari yang dibuka
 * @var list<array<string, mixed>> $event  nomor dengan babak terbit hari itu (`HasilController::eventHari()`)
 * @var list<array<string, mixed>> $daftar `LembarResmi::daftarPerHari($event)`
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
$jumlahBabak = array_sum(array_map(static fn (array $h): int => count($h['babak']), $daftar));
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
    'aksi'    => $data['event'] === [] ? null : komponen('tombol_pdf', [
        'href'   => site_url('hasil/lengkap/pdf'),
        'tombol' => ['label' => 'Unduh Buku Hasil semua hari (PDF)', 'varian' => 'kedua', 'ikon' => 'download', 'atribut' => ['data-unduh-buku-hasil' => true]],
    ]),
], ['saveData' => false]) ?>

<div class="mx-auto max-w-screen-xl space-y-6 px-4 py-8 sm:py-10" data-hasil-publik>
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
                <?= komponen('tombol_pdf', [
                    'href'   => site_url('hasil/lengkap/pdf') . '?hari=' . $dipilih,
                    'tombol' => ['label' => 'Unduh PDF ' . implode(', ', $labelTab((string) $dipilih)), 'labelKelas' => 'hidden sm:inline', 'varian' => 'kedua', 'ikon' => 'download', 'atribut' => ['aria-label' => 'Unduh Buku Hasil ' . JadwalPertandingan::namaHari((string) $dipilih) . ' (PDF)', 'data-unduh-buku-hari' => $dipilih]],
                ]) ?>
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
            <?php // Daftar isi hari ini: babak terbit urut jam lalu kode, menaut ke babaknya di lembar. Tertutup di ponsel (hasil-publik.js). ?>
            <details class="group rounded-2xl border border-gray-200 bg-white shadow-lembut" id="daftar-isi" open data-daftar-isi data-lipat-ponsel>
                <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 px-5 py-3 [&::-webkit-details-marker]:hidden">
                    <span class="text-lg font-extrabold text-primary-900" id="judul-daftar-isi">Daftar isi <span class="font-semibold text-gray-600">(<?= $jumlahBabak ?> babak)</span></span>
                    <?= ikon('chevron-down', 'size-5 shrink-0 text-gray-600 transition-transform group-open:rotate-180') ?>
                </summary>
                <nav class="border-t border-gray-100 px-5 pb-4" aria-labelledby="judul-daftar-isi">
                    <?php foreach ($daftar as $grup) : ?>
                        <section data-hari="<?= esc($grup['tanggal'] ?? '', 'attr') ?>">
                            <?php if ($grup['tanggal'] === null) : ?><h3 class="mt-3 text-base font-bold text-gray-900">Tanpa tanggal</h3><?php endif ?>
                            <ol class="mt-1 divide-y divide-gray-100 text-sm lg:columns-2 lg:gap-8">
                                <?php foreach ($grup['babak'] as $b) : ?>
                                    <li class="break-inside-avoid">
                                        <a class="flex min-h-11 items-baseline gap-3 py-2 text-gray-800 hover:text-primary-700 hover:underline" href="#resmi-babak-<?= $b['id'] ?>" data-isi-babak="<?= $b['id'] ?>">
                                            <span class="w-20 shrink-0 font-semibold tabular-nums text-oranye-700"><?= esc(JadwalPertandingan::labelAcara($b['kode']) ?: '–') ?></span>
                                            <span class="w-12 shrink-0 tabular-nums text-gray-600"><?= $b['jam'] === null ? '' : esc(jam_id($b['jam'])) ?></span>
                                            <span class="min-w-0 break-words"><span class="font-semibold text-gray-900"><?= esc($b['nomor']) ?></span> – <?= esc($b['nama']) ?></span>
                                        </a>
                                    </li>
                                <?php endforeach ?>
                            </ol>
                        </section>
                    <?php endforeach ?>
                </nav>
            </details>

            <?php
            $isi = '<div data-kop-hasil-lengkap>';

            foreach (BukuHasil::barisKop($data['hari']) as $baris) {
                $isi .= $baris === '' ? '' : '<p class="kop-baris">' . esc($baris) . '</p>';
            }

            $isi .= '<div class="garis" aria-hidden="true">' . LembarResmi::garis() . '</div></div>';

            foreach ($event as $i => $e) {
                $isi .= view('hasil/lembar_resmi/_nomor', ['e' => $e, 'garisAtas' => $i > 0, 'tautan' => true], ['saveData' => false])
                    . '<p class="kembali-isi"><a href="#daftar-isi" data-kembali-isi>Kembali ke daftar isi</a></p>';
            }
            ?>
            <?= view('hasil/lembar_resmi/_bingkai', ['label' => 'Lembar resmi Hasil Lengkap' . ($dipilih === null ? '' : ' ' . JadwalPertandingan::namaHari($dipilih)), 'isi' => $isi], ['saveData' => false]) ?>
        <?php endif ?>

        <p><a href="<?= site_url('hasil/klasemen') ?>" class="inline-flex min-h-11 items-center gap-1 font-semibold text-primary-700 hover:underline">Lihat klasemen sekolah<?= ikon('arrow-right', 'size-4') ?></a></p>
    <?php endif ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/hasil-publik.js') ?>"></script>
<?= $this->endSection() ?>
