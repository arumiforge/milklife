<?php
/**
 * Saringan dan daftar babak per hari untuk Lembar juri dan Isian wasit
 * (F9-09, F13-02, K223). Babak dikelompokkan per hari jadwal (F9-07); hari
 * ini paling atas dan terbuka. Saringan dikirim lewat kueri (`hari`, `sesi`,
 * `cari`, `belum`), jadi bekerja tanpa skrip.
 *
 * @var array<string, list<array<string, mixed>>> $hari      'Y-m-d' (atau '' belum dijadwalkan) => babak, sudah disaring (`LembarJuri::daftar()`, `LembarJuri::saring()`)
 * @var list<string>                              $semuaHari semua tanggal yang punya babak (pilihan saringan)
 * @var string|null                               $hariIni   tanggal hari ini bila ada babaknya
 * @var array{hari: string, sesi: string, cari: string, belum: bool} $saringan
 * @var list<array{id: int, tanggal: string, keterangan: string, jam: string, nomor: int}> $sesi `SesiLomba::semua()`, bernomor lintas hari (K219)
 * @var string                                    $alamat    halaman daftar, misalnya `admin/wasit`
 * @var string                                    $tautan    awalan alamat babak, misalnya `admin/wasit/babak/`
 * @var bool                                      $isian     true = tampilkan jumlah baris terisi (Isian wasit)
 */

use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\SesiLomba;

// ikon-sprite: chevron-right chevron-down search image filter-x
$pertama  = array_key_first($hari);
$tersaring = $saringan['hari'] !== '' || $saringan['sesi'] !== '' || $saringan['cari'] !== '' || $saringan['belum'];
$kelasPilih = 'block h-11 w-full rounded-lg border border-gray-300 bg-white px-3 text-base text-gray-900 focus:border-primary-600 focus:ring-4 focus:ring-primary-100 sm:text-sm';
?>
<form method="get" action="<?= site_url($alamat) ?>" class="grid gap-3 rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:grid-cols-2 lg:grid-cols-12 lg:items-end" role="search" aria-label="Saring babak" data-saring-babak>
    <div class="lg:col-span-3">
        <label for="saring-hari" class="mb-1 block text-sm font-semibold text-gray-900">Hari</label>
        <select id="saring-hari" name="hari" class="<?= $kelasPilih ?>">
            <option value="">Semua hari</option>
            <?php foreach ($semuaHari as $t) : ?>
                <option value="<?= $t === '' ? 'belum' : esc($t, 'attr') ?>"<?= $saringan['hari'] === ($t === '' ? 'belum' : $t) ? ' selected' : '' ?>><?= $t === '' ? 'Belum dijadwalkan' : esc(JadwalPertandingan::namaHari($t)) ?></option>
            <?php endforeach ?>
        </select>
    </div>
    <div class="lg:col-span-2">
        <label for="saring-sesi" class="mb-1 block text-sm font-semibold text-gray-900">Sesi</label>
        <select id="saring-sesi" name="sesi" class="<?= $kelasPilih ?>">
            <option value="">Semua sesi</option>
            <?php foreach ($sesi as $s) : ?>
                <option value="sesi-<?= $s['nomor'] ?>"<?= $saringan['sesi'] === 'sesi-' . $s['nomor'] ? ' selected' : '' ?>><?= esc(SesiLomba::nama($s) . ($s['keterangan'] === '' ? '' : ' ' . $s['keterangan']) . ' · ' . JadwalPertandingan::namaHari($s['tanggal']) . ', mulai ' . jam_id($s['jam'])) ?></option>
            <?php endforeach ?>
            <option value="tanpa-jam"<?= $saringan['sesi'] === 'tanpa-jam' ? ' selected' : '' ?>>Jam menyusul</option>
        </select>
    </div>
    <div class="sm:col-span-2 lg:col-span-3">
        <label for="saring-cari" class="mb-1 block text-sm font-semibold text-gray-900">Cari nomor</label>
        <input type="search" id="saring-cari" name="cari" value="<?= esc($saringan['cari'], 'attr') ?>" maxlength="60" placeholder="Misalnya lari 60 atau KU 10" class="<?= $kelasPilih ?>">
    </div>
    <label for="saring-belum" class="flex min-h-11 items-center gap-2 text-sm text-gray-900 lg:col-span-2">
        <input type="checkbox" id="saring-belum" name="belum" value="1" class="size-4 rounded border-gray-300 text-primary-700 focus:ring-primary-300"<?= $saringan['belum'] ? ' checked' : '' ?>>
        Belum lengkap saja
    </label>
    <div class="flex flex-wrap gap-2 sm:col-span-2 lg:col-span-2">
        <?= komponen('tombol', ['label' => 'Saring', 'tipe' => 'submit', 'ikon' => 'search', 'varian' => 'kedua']) ?>
        <?php if ($tersaring) : ?>
            <?= komponen('tombol', ['label' => 'Hapus saringan', 'href' => site_url($alamat), 'ikon' => 'filter-x', 'varian' => 'hantu']) ?>
        <?php endif ?>
    </div>
</form>

<?php if ($hari === [] && $tersaring) : ?>
    <?= komponen('kosong', ['padat' => true, 'gambar' => ['gambar/admin/kosong-admin.webp', 'gambar/keadaan/kosong-data.webp'], 'ikon' => 'search', 'judul' => 'Tidak ada babak yang cocok', 'teks' => 'Ubah saringan di atas, atau tekan Hapus saringan untuk melihat semua babak.']) ?>
<?php endif ?>

<?php foreach ($hari as $tanggal => $daftar) : ?>
    <details class="group rounded-2xl border border-gray-200 bg-white shadow-lembut" data-hari-juri="<?= esc($tanggal === '' ? 'belum' : $tanggal, 'attr') ?>"<?= $tanggal === ($hariIni ?? $pertama) || count($hari) === 1 ? ' open' : '' ?>>
        <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-3 px-4 py-2.5 sm:px-5">
            <span>
                <span class="block text-lg font-bold text-gray-900"><?= $tanggal === '' ? 'Belum dijadwalkan' : esc(JadwalPertandingan::namaHari($tanggal)) ?></span>
                <span class="block text-sm text-gray-600"><?= count($daftar) ?> babak<?= $tanggal !== '' && $tanggal === $hariIni ? ' · hari ini' : '' ?></span>
            </span>
            <?= ikon('chevron-down', 'size-5 shrink-0 text-gray-500 transition-transform group-open:rotate-180') ?>
        </summary>
        <ul class="divide-y divide-gray-100 border-t border-gray-100">
            <?php foreach ($daftar as $b) : ?>
                <li>
                    <a href="<?= site_url($tautan . $b['id']) ?>" class="flex min-h-14 items-center gap-3 px-4 py-2.5 hover:bg-gray-50 focus:bg-gray-50 sm:px-5" data-babak-juri="<?= $b['id'] ?>">
                        <span class="w-14 shrink-0 text-base font-bold text-gray-900"><?= $b['jam'] === null ? '–' : esc(jam_id($b['jam'])) ?></span>
                        <span class="min-w-0 flex-1">
                            <span class="block font-semibold break-words text-gray-900"><?= esc($b['nomor_lengkap']) ?> <span class="font-normal text-gray-600"><?= esc($b['kelompok_umur']) ?></span></span>
                            <span class="block text-sm text-gray-600">
                                <?= esc(JadwalPertandingan::awalanAcara($b['nomor_acara'])) ?><?= esc($b['babak']) ?><?= $b['lokasi'] === '' ? '' : ' · ' . esc($b['lokasi']) ?>
                                · <?= $isian ? $b['terisi'] . '/' . $b['peserta'] . ' terisi' : $b['peserta'] . ' peserta' ?>
                                · <span data-jumlah-foto="<?= $b['foto'] ?>"><?= $b['foto'] ?> foto</span>
                            </span>
                        </span>
                        <?php if ($b['terbit']) : ?>
                            <?= komponen('lencana', ['label' => 'Terbit', 'warna' => 'hijau']) ?>
                        <?php elseif ($isian && $b['peserta'] > 0 && $b['terisi'] === $b['peserta']) : ?>
                            <?= komponen('lencana', ['label' => 'Lengkap', 'warna' => 'biru']) ?>
                        <?php elseif (! $isian && $b['foto'] > 0) : ?>
                            <?= komponen('lencana', ['label' => 'Ada foto', 'warna' => 'biru', 'ikon' => 'image']) ?>
                        <?php endif ?>
                        <?= ikon('chevron-right', 'size-5 shrink-0 text-gray-400') ?>
                    </a>
                </li>
            <?php endforeach ?>
        </ul>
    </details>
<?php endforeach ?>
