<?php
/**
 * Klasemen sekolah publik (F8-05, K124), tata letak baru `publik_tw`
 * (F9-03): hanya nomor yang hasilnya sudah diterbitkan. Pengendali:
 * `App\Controllers\HasilController::klasemen()`.
 *
 * Ringkas di ponsel (F15-32, K303 butir 3; `aset/js/hasil-publik.js`): chip
 * KU/gabungan memilih satu tabel yang tampil (tanpa skrip semua bersusun dan
 * chip menjadi tautan lompat), tiap tabel 10 baris pertama dengan tombol
 * "Lihat semua", dan kotak Cari sekolah yang menyaring baris yang cocok di
 * semua tabel, menyorotnya, dan menampilkan tabelnya. PDF dan Excel tetap.
 * Penjelasan cara menghitung ada di `<details>` "Cara menghitung" yang
 * tertutup bawaan (K313), bukan di pita judul.
 *
 * Alamat bersih (F15-41, K307 butir 4): tiap tab punya alamat
 * `hasil/klasemen/ku-10` (`data-jalur` chip); alamat itu membuka tab
 * tersebut (`data-klasemen-awal`), dan skrip menulisnya ke alamat peramban
 * saat chip dipilih, juga saat halaman dibuka dari jangkar lama
 * `#klasemen-<kunci>`. Tanpa skrip chip tetap tautan jangkar.
 *
 * @var CodeIgniter\View\View               $this
 * @var string                              $namaAcara
 * @var array<string, array<string, mixed>> $klasemen   `HasilLomba::klasemen(true)`
 * @var string                              $metode     `Klasemen::MEDALI` atau `Klasemen::POIN` (Pengaturan > Hasil, F9-11)
 * @var string                              $keterangan `Klasemen::teksSusunan()` dan `Klasemen::keterangan()`
 * @var array<string, string>               $jalur      kunci klasemen => penggal alamat bersih (`HasilController::penggalKlasemen()`)
 * @var string|null                         $dipilih    kunci klasemen dari alamat `hasil/klasemen/<penggal>`, atau null
 */
use App\Libraries\Hasil\Klasemen;
use App\Libraries\Istilah;

$kataSekolah = mb_strtolower(Istilah::web('sekolah'));
$aksi = komponen('tombol', ['label' => 'Lihat hasil per nomor', 'href' => site_url('hasil'), 'varian' => 'kedua', 'ikon' => 'trophy']);

if ($klasemen !== []) {
    // Unduhan ikon saja dengan nama aksesibel lengkap (K175, K177).
    $aksi .= komponen('tombol_pdf', ['tambat' => 'tengah', 'href' => site_url('hasil/klasemen/pdf'), 'label' => 'Unduh PDF klasemen sekolah'])
        . komponen('tombol_unduh', ['tambat' => 'tengah', 'jenis' => 'excel', 'href' => site_url('hasil/klasemen/excel'), 'label' => 'Unduh Excel klasemen sekolah']);
}
?>
<?= $this->extend('tata_letak/publik_tw') ?>

<?= $this->section('judul') ?><?= Klasemen::adaSementara($klasemen) ? 'Klasemen Sementara' : 'Klasemen Sekolah' ?> – <?= esc($namaAcara) ?><?= $this->endSection() ?>

<?= $this->section('keterangan') ?>Klasemen sekolah per kelompok umur dari nomor lomba yang hasilnya sudah diterbitkan.<?= $this->endSection() ?>

<?= $this->section('kepala') ?>
    <link rel="canonical" href="<?= esc(current_url(), 'attr') ?>" data-kanonis>
<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<?= view('tata_letak/_judul_halaman_tw', [
    'inggris' => 'Standings',
    'judul' => 'Klasemen sekolah',
    // Keadaan tipis di kanan judul, bukan bagian judul (F17-33, K359).
    'keadaan' => Klasemen::adaSementara($klasemen) ? 'sementara' : null,
    'ikon'  => 'award',
    'gambar' => 'judul/klasemen.webp',
    // Penjelasan cara menghitung dilipat di bawah pita (K313); pita hanya satu kalimat pendek.
    'teks'  => 'Perolehan medali dan poin sekolah dari hasil yang sudah diterbitkan panitia.',
    'jejak' => [['Beranda', site_url('/')], ['Hasil', site_url('hasil')], ['Klasemen sekolah']],
    'aksi'  => $aksi,
], ['saveData' => false]) ?>

<div class="mx-auto max-w-screen-xl space-y-6 px-4 py-8 sm:py-10" data-hasil-publik data-klasemen-publik<?= $dipilih === null ? '' : ' data-klasemen-awal="' . esc($dipilih, 'attr') . '"' ?>>
    <?php if ($klasemen === []) : ?>
        <div id="klasemen-kosong">
            <?= komponen('kosong', [
                'gambar' => 'gambar/keadaan/kosong-hasil.webp',
                'ikon'   => 'hourglass',
                'judul'  => 'Klasemen belum tersedia',
                'teks'   => 'Klasemen tampil setelah panitia menerbitkan hasil babak Final. Sementara itu, Anda bisa melihat hasil per nomor.',
            ]) ?>
        </div>
    <?php endif ?>

    <?php // Cara menghitung klasemen tertutup bawaan (K313): <details> bisa dibuka tanpa skrip, dengan papan ketik, dan dibaca pembaca layar. ?>
    <details class="group max-w-3xl rounded-xl border border-gray-200 bg-white text-sm text-gray-700" data-keterangan-klasemen>
        <summary class="flex min-h-11 cursor-pointer list-none items-center gap-2 px-4 font-semibold text-primary-800 [&::-webkit-details-marker]:hidden"><?= ikon('info', 'size-4 shrink-0') ?>Cara menghitung<?= ikon('chevron-down', 'ms-auto size-4 shrink-0 transition-transform group-open:rotate-180') ?></summary>
        <p class="border-t border-gray-100 px-4 py-3" data-teks-keterangan><?= esc($keterangan . ' Klasemen dihitung dari nomor yang hasilnya sudah diterbitkan panitia.') ?></p>
    </details>

    <?php if ($klasemen !== []) : ?>
        <div class="space-y-3">
            <?php if (count($klasemen) > 1) : ?>
                <?php // Chip KU/gabungan: dengan skrip memilih satu tabel; tanpa skrip tautan lompat. ?>
                <nav aria-label="Pilih klasemen" data-chip-klasemen>
                    <ul class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1 sm:mx-0 sm:flex-wrap sm:overflow-visible sm:px-0">
                        <?php foreach ($klasemen as $jenjang) : ?>
                            <li class="shrink-0"><a href="#klasemen-<?= esc($jenjang['kunci'], 'attr') ?>" class="inline-flex min-h-11 items-center rounded-full border border-gray-300 bg-white px-4 text-sm font-semibold whitespace-nowrap text-gray-800 hover:bg-gray-50 aria-[current=true]:border-primary-700 aria-[current=true]:bg-primary-700 aria-[current=true]:text-white" data-chip-jenjang="<?= esc($jenjang['kunci'], 'attr') ?>" data-jalur="<?= esc(site_url('hasil/klasemen/' . $jalur[$jenjang['kunci']]), 'attr') ?>"><?= esc(Istilah::kelompokUmur($jenjang['label'])) ?></a></li>
                        <?php endforeach ?>
                    </ul>
                </nav>
            <?php endif ?>
            <?php // Cari sekolah hanya dengan JavaScript (`hasil-publik.js` membuka `hidden`). ?>
            <div class="relative max-w-md" hidden data-alat-cari-sekolah>
                <label for="cari-sekolah-klasemen" class="sr-only">Cari <?= esc($kataSekolah) ?></label>
                <?= ikon('search', 'pointer-events-none absolute start-3 top-1/2 size-5 -translate-y-1/2 text-gray-500') ?>
                <input type="search" id="cari-sekolah-klasemen" class="block min-h-11 w-full rounded-lg border border-gray-300 bg-white ps-10 pe-3 text-base text-gray-900 focus:border-primary-500 focus:ring-primary-500 sm:text-sm" placeholder="Cari <?= esc($kataSekolah, 'attr') ?>" autocomplete="off" data-cari-sekolah>
            </div>
            <p class="text-sm font-semibold text-gray-700 empty:hidden" role="status" aria-live="polite" data-cari-sekolah-status></p>
        </div>
    <?php endif ?>

    <?= view('hasil/_klasemen_tw', ['klasemen' => $klasemen, 'metode' => $metode], ['saveData' => false]) ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/hasil-publik.js') ?>"></script>
<?= $this->endSection() ?>
