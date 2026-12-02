<?php
/**
 * Satu baris babak di formulir Jadwal pertandingan admin (F9-07), dipisah
 * dari `index.php` supaya baris bisa dikelompokkan per hari dan sesi (F12-11).
 * Jam per seri dari Excel panitia tampil sebagai teks di bawah status.
 *
 * @var array<string, mixed>  $b              `JadwalPertandingan::semua()`
 * @var array<string, string> $g              galat baris ini
 * @var array<string, mixed>  $isianBaris     isian yang dikembalikan saat ada galat
 * @var DateTimeInterface     $kini
 * @var string                $rentangTanggal atribut min/max isian tanggal
 */

use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\SesiLomba;

$kelasIsian = static fn (bool $salah): string => 'block min-h-11 w-full rounded-lg border p-2.5 text-base sm:text-sm focus:ring-4 '
    . ($salah ? 'border-red-500 bg-red-50 text-red-900 focus:border-red-500 focus:ring-red-100' : 'border-gray-300 bg-white text-gray-900 focus:border-primary-600 focus:ring-primary-100');
$nilai = static fn (string $kotak, string $asal): string => is_string($isianBaris[$kotak] ?? null) ? $isianBaris[$kotak] : $asal;

// ikon-sprite: clock circle-play circle-check
$warnaStatus = ['belum' => 'abu', 'berlangsung' => 'oranye', 'selesai' => 'hijau'];
$ikonStatus  = ['belum' => 'clock', 'berlangsung' => 'circle-play', 'selesai' => 'circle-check'];
$awal        = 'babak-' . $b['id'];
$status      = JadwalPertandingan::status($b, $kini);
$jamSeri     = $b['jam_seri'] === [] ? [] : JadwalPertandingan::daftarSeri($b);
// Satu seri cukup jam mulai babak.
$jamSeri = count($jamSeri) > 1 ? $jamSeri : [];
?>
<li id="jadwal-babak-<?= $b['id'] ?>" class="grid gap-3 p-4 sm:px-6 lg:grid-cols-12 lg:items-start" data-baris-jadwal="<?= $b['id'] ?>">
    <div class="flex items-start gap-3 lg:col-span-4">
        <input type="checkbox" class="mt-1 hidden size-5 shrink-0 rounded border-gray-300 text-primary-700 focus:ring-primary-300" aria-label="<?= esc('Centang ' . $b['nomor_lengkap'] . ' ' . $b['kelompok_umur'] . ' ' . $b['babak'], 'attr') ?>" data-centang-babak>
        <div class="min-w-0">
            <p class="font-bold break-words text-gray-900"><?= esc($b['nomor']) ?> <span class="font-semibold text-gray-600"><?= esc($b['jenis_kelamin']) ?></span></p>
            <p class="text-sm text-gray-700"><?= esc($b['kelompok_umur']) ?> · <a href="<?= site_url('admin/hasil/babak/' . $b['id']) ?>" class="font-semibold text-primary-700 underline"><?= esc($b['babak']) ?></a></p>
            <p class="mt-1"><?= komponen('lencana', ['label' => JadwalPertandingan::STATUS[$status], 'warna' => $warnaStatus[$status], 'ikon' => $ikonStatus[$status]]) ?></p>
            <?php if ($jamSeri !== []) : ?>
                <p class="mt-1 text-sm text-gray-600" data-jam-seri>
                    <?= esc(implode(' · ', array_map(static fn (array $s): string => 'Seri ' . $s['seri'] . ' ' . ($s['jam'] === null ? '–' : SesiLomba::tulisJam($s['jam'])), $jamSeri))) ?>
                </p>
            <?php endif ?>
        </div>
    </div>
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:col-span-8">
        <div class="col-span-2 sm:col-span-3">
            <label for="<?= $awal ?>-tanggal" class="mb-1 block text-sm font-semibold text-gray-900">Tanggal</label>
            <input type="date" id="<?= $awal ?>-tanggal" name="babak[<?= $b['id'] ?>][tanggal]" class="<?= $kelasIsian(isset($g['tanggal'])) ?>"
                value="<?= esc($nilai('tanggal', (string) $b['tanggal']), 'attr') ?>"<?= $rentangTanggal ?> data-kotak="tanggal"<?= isset($g['tanggal']) ? ' aria-invalid="true" aria-describedby="' . $awal . '-tanggal-galat"' : '' ?>>
            <?php if (isset($g['tanggal'])) : ?><p id="<?= $awal ?>-tanggal-galat" class="mt-1 text-sm text-red-700"><?= esc($g['tanggal']) ?></p><?php endif ?>
        </div>
        <div>
            <label for="<?= $awal ?>-jam" class="mb-1 block text-sm font-semibold text-gray-900">Jam mulai</label>
            <input type="time" id="<?= $awal ?>-jam" name="babak[<?= $b['id'] ?>][jam_mulai]" class="<?= $kelasIsian(isset($g['jam_mulai'])) ?>"
                value="<?= esc($nilai('jam_mulai', (string) $b['jam']), 'attr') ?>" data-kotak="jam"<?= isset($g['jam_mulai']) ? ' aria-invalid="true" aria-describedby="' . $awal . '-jam-galat"' : '' ?>>
            <?php if (isset($g['jam_mulai'])) : ?><p id="<?= $awal ?>-jam-galat" class="mt-1 text-sm text-red-700"><?= esc($g['jam_mulai']) ?></p><?php endif ?>
        </div>
        <div>
            <label for="<?= $awal ?>-acara" class="mb-1 block text-sm font-semibold text-gray-900">Nomor acara</label>
            <input type="text" id="<?= $awal ?>-acara" name="babak[<?= $b['id'] ?>][nomor_acara]" class="<?= $kelasIsian(isset($g['nomor_acara'])) ?>"
                value="<?= esc($nilai('nomor_acara', (string) $b['nomor_acara']), 'attr') ?>" inputmode="numeric" maxlength="4" placeholder="Boleh kosong"<?= isset($g['nomor_acara']) ? ' aria-invalid="true" aria-describedby="' . $awal . '-acara-galat"' : '' ?>>
            <?php if (isset($g['nomor_acara'])) : ?><p id="<?= $awal ?>-acara-galat" class="mt-1 text-sm text-red-700"><?= esc($g['nomor_acara']) ?></p><?php endif ?>
        </div>
        <div class="col-span-2 sm:col-span-1">
            <label for="<?= $awal ?>-lokasi" class="mb-1 block text-sm font-semibold text-gray-900">Lokasi</label>
            <input type="text" id="<?= $awal ?>-lokasi" name="babak[<?= $b['id'] ?>][lokasi]" class="<?= $kelasIsian(isset($g['lokasi'])) ?>"
                value="<?= esc($nilai('lokasi', $b['lokasi']), 'attr') ?>" maxlength="<?= JadwalPertandingan::LOKASI_MAKSIMAL ?>" placeholder="Boleh kosong" data-kotak="lokasi"<?= isset($g['lokasi']) ? ' aria-invalid="true" aria-describedby="' . $awal . '-lokasi-galat"' : '' ?>>
            <?php if (isset($g['lokasi'])) : ?><p id="<?= $awal ?>-lokasi-galat" class="mt-1 text-sm text-red-700"><?= esc($g['lokasi']) ?></p><?php endif ?>
        </div>
    </div>
</li>
