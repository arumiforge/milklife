<?php
/**
 * Saringan dan daftar babak per hari untuk Lembar juri dan Isian wasit
 * (F9-09, F13-02, K223). Babak dikelompokkan per hari jadwal (F9-07); hari
 * ini paling atas dan terbuka. Babak tiap hari berupa kartu bernomor urut
 * otomatis, 3 kolom di desktop, 2 di tablet, 1 di ponsel (F13-12, K232).
 * Saringan dikirim lewat kueri (`hari`, `sesi`, `cari`, `belum`), jadi
 * bekerja tanpa skrip. Nama nomor, KU, dan babak memakai label web
 * Pengaturan > Istilah (F15-22).
 *
 * Saringan bawaan hari lomba (F15-34, K304 butir 1): tanpa saringan di
 * alamat, daftar tersaring hari ini, sesi yang sedang berjalan, dan belum
 * lengkap; keterangan kecil di bawah formulir menyebutnya dengan tombol
 * Tampilkan semua (`?semua=1`). Tautan kartu babak membawa saringan yang
 * dipakai (`?kembali=`), untuk tombol Kembali ke daftar di halaman babak.
 *
 * F18-01: saringan langsung berlaku saat pilihan diganti
 * (`aset/js/saring-langsung.js`, K398 butir 6; tombol Saring tetap untuk
 * tanpa skrip). Kolom Sesi cukup lebar untuk nama sesi lengkap dan tombol
 * sejajar dengan isian (K394). Judul daftar menyebut banyak babak dan
 * saringan yang berlaku (`#judul-daftar-babak`, "16 babak tampil · Sesi 5 ·
 * belum lengkap", K398 butir 7).
 *
 * @var array<string, list<array<string, mixed>>> $hari      'Y-m-d' (atau '' belum dijadwalkan) => babak, sudah disaring (`LembarJuri::daftar()`, `LembarJuri::saring()`)
 * @var list<string>                              $semuaHari semua tanggal yang punya babak (pilihan saringan)
 * @var string|null                               $hariIni   tanggal hari ini bila ada babaknya
 * @var array{hari: string, sesi: string, cari: string, belum: bool} $saringan
 * @var list<array{id: int, tanggal: string, keterangan: string, jam: string, nomor: int}> $sesi `SesiLomba::semua()`, bernomor lintas hari (K219)
 * @var string                                    $alamat    halaman daftar, misalnya `admin/wasit`
 * @var string                                    $tautan    awalan alamat babak, misalnya `admin/wasit/babak/`
 * @var bool                                      $isian     true = tampilkan jumlah baris terisi (Isian wasit)
 * @var bool                                      $bawaan    saringan bawaan hari lomba sedang dipakai
 * @var string                                    $kueriDaftar kueri saringan aktif (`JuriController::kueriDaftar()`)
 */

use App\Controllers\Admin\JuriController;

use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\SesiLomba;
use App\Libraries\Istilah;

// ikon-sprite: chevron-right chevron-down search image filter-x globe check list-filter
$pertama  = array_key_first($hari);
$tersaring = $saringan['hari'] !== '' || $saringan['sesi'] !== '' || $saringan['cari'] !== '' || $saringan['belum'];
$kelasPilih = kelas_isian();
$semua    = site_url($alamat) . '?semua=1';
$bawaan ??= false;
$kueriDaftar ??= '';

// Keterangan saringan bawaan: "hari ini, Sesi 2 (Siang) mulai 13.00, yang belum lengkap".
$keteranganBawaan = '';

if ($bawaan) {
    $sesiAktif = null;

    foreach ($sesi as $s) {
        if ('sesi-' . $s['nomor'] === $saringan['sesi']) {
            $sesiAktif = $s;
        }
    }

    $keteranganBawaan = 'hari ini'
        . ($sesiAktif === null ? '' : ', ' . SesiLomba::nama($sesiAktif) . ($sesiAktif['keterangan'] === '' ? '' : ' (' . $sesiAktif['keterangan'] . ')') . ' mulai ' . jam_id($sesiAktif['jam']))
        . ', yang belum lengkap';
}

// Judul daftar: banyak babak tampil dan saringan yang berlaku (K398 butir 7).
$bagianJudul = [array_sum(array_map('count', $hari)) . ' babak tampil'];

if ($saringan['hari'] !== '') {
    $bagianJudul[] = $saringan['hari'] === 'belum' ? 'belum dijadwalkan' : JadwalPertandingan::namaHari($saringan['hari']);
}

if ($saringan['sesi'] === 'tanpa-jam') {
    $bagianJudul[] = 'jam menyusul';
} elseif ($saringan['sesi'] !== '') {
    foreach ($sesi as $s) {
        if ('sesi-' . $s['nomor'] === $saringan['sesi']) {
            $bagianJudul[] = SesiLomba::nama($s);
        }
    }
}

if ($saringan['cari'] !== '') {
    $bagianJudul[] = '"' . $saringan['cari'] . '"';
}

if ($saringan['belum']) {
    $bagianJudul[] = 'belum lengkap';
}
?>
<?php if ($bawaan) : ?>
    <div class="flex flex-wrap items-center gap-x-3 gap-y-2 rounded-xl border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-800" data-saringan-bawaan>
        <p class="flex min-w-0 flex-1 basis-60 items-start gap-1.5">
            <?= ikon('list-filter', 'mt-0.5 size-4 shrink-0') ?>
            <span>Yang tampil: babak <?= esc($keteranganBawaan) ?>.</span>
        </p>
        <?= komponen('tombol', ['label' => 'Tampilkan semua', 'href' => $semua, 'varian' => 'kedua', 'ukuran' => 'kecil', 'atribut' => ['data-tampilkan-semua' => '1']]) ?>
    </div>
<?php endif ?>

<form method="get" action="<?= site_url($alamat) ?>" class="flex flex-wrap items-end gap-3 rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut" role="search" aria-label="Saring babak" data-saring-babak data-saring-langsung>
    <div class="w-full sm:w-56">
        <label for="saring-hari" class="<?= kelas_label() ?>">Hari</label>
        <select id="saring-hari" name="hari" class="<?= $kelasPilih ?>">
            <option value="">Semua hari</option>
            <?php foreach ($semuaHari as $t) : ?>
                <option value="<?= $t === '' ? 'belum' : esc($t, 'attr') ?>"<?= $saringan['hari'] === ($t === '' ? 'belum' : $t) ? ' selected' : '' ?>><?= $t === '' ? 'Belum dijadwalkan' : esc(JadwalPertandingan::namaHari($t)) ?></option>
            <?php endforeach ?>
        </select>
    </div>
    <?php // Cukup lebar untuk "Sesi 4 Sore · Kamis, 11 Desember 2026, mulai 13.00" (K394). ?>
    <div class="w-full sm:w-[27rem] sm:max-w-full">
        <label for="saring-sesi" class="<?= kelas_label() ?>">Sesi</label>
        <select id="saring-sesi" name="sesi" class="<?= $kelasPilih ?>">
            <option value="">Semua sesi</option>
            <?php foreach ($sesi as $s) : ?>
                <option value="sesi-<?= $s['nomor'] ?>"<?= $saringan['sesi'] === 'sesi-' . $s['nomor'] ? ' selected' : '' ?>><?= esc(SesiLomba::nama($s) . ($s['keterangan'] === '' ? '' : ' ' . $s['keterangan']) . ' · ' . JadwalPertandingan::namaHari($s['tanggal']) . ', mulai ' . jam_id($s['jam'])) ?></option>
            <?php endforeach ?>
            <option value="tanpa-jam"<?= $saringan['sesi'] === 'tanpa-jam' ? ' selected' : '' ?>>Jam menyusul</option>
        </select>
    </div>
    <div class="w-full sm:w-auto sm:min-w-56 sm:flex-1">
        <label for="saring-cari" class="<?= kelas_label() ?>">Cari nomor</label>
        <input type="search" id="saring-cari" name="cari" value="<?= esc($saringan['cari'], 'attr') ?>" maxlength="60" placeholder="Misalnya lari 60 atau KU 10" class="<?= $kelasPilih ?>">
    </div>
    <label for="saring-belum" class="flex min-h-11 items-center gap-2 text-sm text-gray-900">
        <input type="checkbox" id="saring-belum" name="belum" value="1" class="size-4 rounded border-gray-300 text-primary-700 focus:ring-primary-300"<?= $saringan['belum'] ? ' checked' : '' ?>>
        Belum lengkap saja
    </label>
    <div class="flex flex-wrap items-end gap-2">
        <?= komponen('tombol', ['label' => 'Saring', 'tipe' => 'submit', 'ikon' => 'search', 'varian' => 'kedua']) ?>
        <?php if ($tersaring) : ?>
            <?= komponen('tombol', ['label' => 'Hapus saringan', 'href' => $semua, 'ikon' => 'filter-x', 'varian' => 'hantu']) ?>
        <?php endif ?>
    </div>
</form>
<script src="<?= aset('js/saring-langsung.js') ?>"></script>

<?php if ($hari !== [] || $tersaring) : ?>
    <h2 class="text-base font-bold text-gray-900" id="judul-daftar-babak" data-judul-daftar-babak><?= esc(implode(' · ', $bagianJudul)) ?></h2>
<?php endif ?>

<?php if ($hari === [] && $tersaring) : ?>
    <?= komponen('kosong', ['padat' => true, 'gambar' => ['gambar/admin/kosong-admin.webp', 'gambar/keadaan/kosong-data.webp'], 'ikon' => 'search', 'judul' => $bawaan ? 'Babak sesi ini sudah lengkap' : 'Tidak ada babak yang cocok', 'teks' => $bawaan ? 'Semua babak sesi ini sudah terisi. Tekan Tampilkan semua untuk melihat babak lain.' : 'Ubah saringan di atas, atau tekan Hapus saringan untuk melihat semua babak.']) ?>
<?php endif ?>

<?php foreach ($hari as $tanggal => $daftar) : ?>
    <details class="group rounded-2xl border border-gray-200 bg-white shadow-lembut" data-hari-juri="<?= esc($tanggal === '' ? 'belum' : $tanggal, 'attr') ?>"<?= $tanggal === ($hariIni ?? $pertama) || count($hari) === 1 ? ' open' : '' ?>>
        <summary class="lipat flex min-h-14 cursor-pointer list-none items-center justify-between gap-3 px-4 py-2.5 sm:px-5">
            <span>
                <span class="block text-lg font-bold text-gray-900"><?= $tanggal === '' ? 'Belum dijadwalkan' : esc(JadwalPertandingan::namaHari($tanggal)) ?></span>
                <span class="block text-sm text-gray-600"><?= count($daftar) ?> babak<?= $tanggal !== '' && $tanggal === $hariIni ? ' · hari ini' : '' ?></span>
            </span>
            <?= ikon('chevron-down', 'size-5 shrink-0 text-gray-500 transition-transform group-open:rotate-180') ?>
        </summary>
        <ol class="grid gap-2 border-t border-gray-100 p-3 sm:p-4 md:grid-cols-2 xl:grid-cols-3" data-daftar-berhalaman data-panjang="24" aria-label="<?= esc('Babak ' . ($tanggal === '' ? 'belum dijadwalkan' : JadwalPertandingan::namaHari($tanggal)), 'attr') ?>">
            <?php foreach (array_values($daftar) as $urut => $b) : ?>
                <?php
                $lengkap = $b['peserta'] > 0 && $b['terisi'] === $b['peserta'];
                if ($b['peserta'] === 0) {
                    $lencana = ['label' => 'Tanpa peserta', 'warna' => 'abu'];
                } elseif ($b['terbit']) {
                    $lencana = ['label' => 'Terbit', 'warna' => 'hijau'];
                } elseif ($isian) {
                    $lencana = $lengkap ? ['label' => 'Lengkap', 'warna' => 'hijau'] : ['label' => 'Belum lengkap', 'warna' => 'kuning'];
                } else {
                    $lencana = $b['foto'] > 0 ? ['label' => 'Ada foto', 'warna' => 'hijau'] : ['label' => 'Belum ada foto', 'warna' => 'kuning'];
                }
                ?>
                <li class="min-w-0">
                    <a href="<?= esc(JuriController::alamatBabak($alamat, $b['id'], $kueriDaftar), 'attr') ?>" class="group/babak flex h-full items-start gap-2 rounded-xl border border-gray-200 p-2.5 hover:border-gray-300 hover:bg-gray-50 focus:outline-none focus:ring-4 focus:ring-primary-100" data-babak-juri="<?= $b['id'] ?>">
                        <span class="w-6 shrink-0 pt-0.5 text-end text-sm font-bold text-gray-500 tabular-nums" data-nomor-urut><?= $urut + 1 ?>.</span>
                        <span class="min-w-0 flex-1">
                            <span class="flex flex-wrap items-baseline gap-x-2">
                                <span class="text-base font-bold text-gray-900 tabular-nums"><?= $b['jam'] === null ? '–' : esc(jam_id($b['jam'])) ?></span>
                                <span class="min-w-0 font-semibold break-words text-gray-900 group-hover/babak:underline"><?= esc(Istilah::namaNomor($b['nomor_lengkap'], $b['kategori'])) ?> <span class="font-normal text-gray-600"><?= esc(Istilah::kelompokUmur($b['kelompok_umur'])) ?></span></span>
                            </span>
                            <span class="block text-sm text-gray-600">
                                <?= esc(JadwalPertandingan::awalanAcara($b['nomor_acara'])) ?><?= esc(Istilah::babak($b['babak'])) ?><?= $b['lokasi'] === '' ? '' : ' · ' . esc($b['lokasi']) ?>
                            </span>
                            <span class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-gray-600">
                                <span><?= $isian ? $b['terisi'] . '/' . $b['peserta'] . ' terisi' : $b['peserta'] . ' peserta' ?> · <span data-jumlah-foto="<?= $b['foto'] ?>"><?= $b['foto'] ?> foto</span></span>
                                <?= komponen('lencana', $lencana) ?>
                            </span>
                        </span>
                        <?= ikon('chevron-right', 'mt-0.5 size-5 shrink-0 text-gray-400') ?>
                    </a>
                </li>
            <?php endforeach ?>
        </ol>
    </details>
<?php endforeach ?>
