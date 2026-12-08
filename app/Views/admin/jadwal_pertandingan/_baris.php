<?php
/**
 * Satu baris di tabel Jadwal pertandingan admin (F9-07, ringkas sejak
 * F13-04): babak, komponen Trilomba, UPP, atau ISHOMA
 * (`JadwalPertandingan::barisHari()`).
 *
 * Layar lebar: satu baris kisi [centang | Kode | Jam | Nomor | Hari |
 * Lokasi] sejajar dengan kepala kolom di `index.php`. Ponsel: kartu ringkas
 * dengan nama di atas lalu Kode, Jam, dan Hari sebaris, Lokasi di bawahnya.
 * Label kotak tampil kecil di ponsel dan hanya untuk pembaca layar di layar
 * lebar. Kotak centang (Isi berurutan) tersembunyi sampai skrip berjalan.
 * UPP dan ISHOMA tanpa ikon, berlatar oranye muda dan hijau muda seperti
 * Jadwal publik (K252); kotak Jam dan Hari tetap ada agar bisa diubah.
 * Baris UPP bertautan "Rekap juara" ke Rekap UPP (F15-17, K276).
 *
 * Putra/putri, KU, nama babak, dan "Heat n" memakai label web Pengaturan >
 * Istilah (F15-22).
 *
 * @var array<string, mixed>  $r          baris `barisHari()`
 * @var array<string, string> $g          galat baris ini
 * @var array<string, mixed>  $isianBaris isian yang dikembalikan saat ada galat
 * @var list<string>          $tanda      tanda dari `petunjuk()` (jam tidak urut, kode kembar)
 * @var DateTimeInterface     $kini
 * @var Closure               $isianHari  fn (string $nama, string $id, string $nilai, bool $salah, bool $bolehKosong): string
 */

use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\SesiLomba;
use App\Libraries\Istilah;

$kelasLabel = 'mb-0.5 block text-xs font-semibold text-gray-700 lg:sr-only';
$nilai      = static fn (string $kotak, string $asal): string => is_string($isianBaris[$kotak] ?? null) ? $isianBaris[$kotak] : $asal;
$galatTeks  = static fn (string $id, string $kotak): string => isset($g[$kotak]) ? '<p id="' . $id . '-galat" class="mt-1 text-sm text-red-700">' . esc($g[$kotak]) . '</p>' : '';
$tandaSalah = static fn (string $id, string $kotak): string => isset($g[$kotak]) ? ' aria-invalid="true" aria-describedby="' . $id . '-galat"' : '';

// ikon-sprite: clock circle-play circle-check pencil triangle-alert award
$warnaStatus = ['belum' => 'abu', 'berlangsung' => 'kuning', 'selesai' => 'hijau'];
$ikonStatus  = ['belum' => 'clock', 'berlangsung' => 'circle-play', 'selesai' => 'circle-check'];

$jenis    = $r['jenis'];
$butir    = $r['butir'];
$babak    = $r['babak'];
$acara    = in_array($jenis, ['babak', 'komponen'], true);
$id       = $jenis === 'babak' ? (int) $babak['id'] : (int) $butir['id'];
$awal     = $jenis === 'babak' ? 'babak-' . $id : 'butir-' . $id;
$nama     = $jenis === 'babak' ? 'babak[' . $id . ']' : 'butir[' . $id . ']';
$kunciJam = $jenis === 'babak' ? 'jam_mulai' : 'jam';
$tanggal  = $jenis === 'babak' ? (string) $babak['tanggal'] : (string) $butir['tanggal'];
$sebutan  = $jenis === 'babak'
    ? trim($babak['nomor'] . ' ' . $babak['jenis_kelamin'] . ' ' . $babak['kelompok_umur'] . ' ' . $babak['babak'])
    : ($jenis === 'komponen' && $babak !== null ? trim($butir['judul'] . ' ' . $babak['jenis_kelamin'] . ' ' . $babak['kelompok_umur']) : $butir['judul']);

$jamSeri = [];

if ($jenis === 'babak' && $babak['jam_seri'] !== []) {
    $jamSeri = JadwalPertandingan::daftarSeri($babak);
    $jamSeri = count($jamSeri) > 1 ? $jamSeri : [];
}

// UPP dan ISHOMA berlatar abu-abu muda, bukan oranye/hijau (K305 butir 4).
$latar = match ($jenis) {
    'upp', 'ishoma' => 'bg-gray-50 text-gray-800',
    default         => '',
};
?>
<li id="jadwal-<?= $awal ?>" class="grid grid-cols-[1.25rem_minmax(0,1fr)] gap-x-3 gap-y-2 px-4 py-3 sm:px-6 lg:grid-cols-[1.25rem_5rem_6rem_minmax(0,1fr)_10rem_11rem] lg:items-center lg:py-1.5 <?= $latar ?>" data-baris-jadwal="<?= $jenis === 'babak' ? $id : 'b' . $id ?>" data-jenis="<?= $jenis ?>">
    <div class="col-start-1 row-start-1 pt-0.5 lg:order-1 lg:col-start-auto lg:row-start-auto lg:pt-0">
        <?php if ($acara) : ?>
            <input type="checkbox" class="invisible size-5 rounded border-gray-300 text-primary-700 focus:ring-primary-300" aria-label="<?= esc('Centang ' . $sebutan, 'attr') ?>" data-centang-babak>
        <?php endif ?>
    </div>

    <div class="col-start-2 row-start-1 min-w-0 lg:order-4 lg:col-start-auto lg:row-start-auto">
        <?php if ($jenis === 'upp' || $jenis === 'ishoma') : ?>
            <p class="font-bold"><?= esc($butir['judul']) ?></p>
            <?php if ($butir['isi'] !== '') : ?><p class="text-sm break-words"><?= esc($butir['isi']) ?></p><?php elseif ($jenis === 'upp') : ?><p class="text-sm font-semibold text-red-700">Belum berisi nomor lomba.</p><?php endif ?>
            <p class="flex flex-wrap gap-x-4">
                <a href="<?= site_url('admin/jadwal-pertandingan/butir/' . $id) ?>" class="inline-flex min-h-8 items-center gap-1 text-sm font-semibold text-primary-700 underline"><?= ikon('pencil', 'size-3.5') ?>Ubah isi<span class="sr-only"> <?= esc($butir['judul']) ?></span></a>
                <?php if ($jenis === 'upp') : ?>
                    <?php // Rekap juara UPP ini untuk panitia dan pembawa acara (F15-17, K276). ?>
                    <a href="<?= site_url('admin/rekap-upp?upp=' . $id) ?>" class="inline-flex min-h-8 items-center gap-1 text-sm font-semibold text-primary-700 underline" data-rekap-upp><?= ikon('award', 'size-3.5') ?>Rekap juara<span class="sr-only"> <?= esc($butir['judul']) ?> <?= esc((string) $butir['jam']) ?></span></a>
                <?php endif ?>
            </p>
        <?php else : ?>
            <?php $b = JadwalPertandingan::babakBaris($r) ?? ['tanggal' => null, 'jam' => null, 'terbit' => false, 'ada_hasil' => false]; $status = JadwalPertandingan::status($b, $kini); ?>
            <p class="leading-snug text-gray-900">
                <span class="font-bold break-words"><?= esc($jenis === 'komponen' ? $butir['judul'] : $babak['nomor']) ?></span>
                <?php if ($babak !== null) : ?><span class="text-sm text-gray-600"><?= esc(Istilah::jenisKelamin($babak['kategori'], $babak['jenis_kelamin'])) ?> · <?= esc(Istilah::kelompokUmur($babak['kelompok_umur'])) ?></span><?php endif ?>
            </p>
            <p class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-gray-700">
                <?php if ($babak !== null) : ?><a href="<?= site_url('admin/hasil/babak/' . $babak['id']) ?>" class="font-semibold text-primary-700 underline"><?= esc(Istilah::babak($babak['babak'])) ?></a><?php endif ?>
                <?php if ($jenis === 'komponen') : ?><a href="<?= site_url('admin/jadwal-pertandingan/butir/' . $id) ?>" class="inline-flex items-center gap-1 font-semibold text-primary-700 underline"><?= ikon('pencil', 'size-3.5') ?>Ubah<span class="sr-only"> <?= esc($sebutan) ?></span></a><?php endif ?>
                <?php if ($status !== 'belum') : ?><?= komponen('lencana', ['label' => JadwalPertandingan::STATUS[$status], 'warna' => $warnaStatus[$status], 'ikon' => $ikonStatus[$status]]) ?><?php endif ?>
            </p>
            <?php if ($jamSeri !== []) : ?>
                <p class="text-xs text-gray-600" data-jam-seri><?= esc(implode(' · ', array_map(static fn (array $s): string => Istilah::web('heat') . ' ' . $s['seri'] . ' ' . ($s['jam'] === null ? '–' : SesiLomba::tulisJam($s['jam'])), $jamSeri))) ?></p>
            <?php endif ?>
        <?php endif ?>
        <?php foreach ($tanda as $t) : ?>
            <p class="flex items-center gap-1 text-sm font-semibold text-yellow-800" data-tanda-baris><?= ikon('triangle-alert', 'size-3.5 shrink-0') ?><?= esc($t) ?></p>
        <?php endforeach ?>
    </div>

    <div class="col-span-2 grid grid-cols-[4.5rem_5.5rem_minmax(0,1fr)] gap-2 lg:contents">
        <div class="lg:order-2">
            <?php if ($acara) : ?>
                <label for="<?= $awal ?>-acara" class="<?= $kelasLabel ?>">Kode<span class="sr-only"> <?= esc($sebutan) ?></span></label>
                <input type="text" id="<?= $awal ?>-acara" name="<?= $nama ?>[nomor_acara]" class="<?= kelas_isian(isset($g['nomor_acara']), 'tabular-nums') ?>"
                    value="<?= esc($nilai('nomor_acara', (string) $r['nomor_acara']), 'attr') ?>" inputmode="numeric" maxlength="4" placeholder="–" data-kotak="acara"<?= $tandaSalah($awal . '-acara', 'nomor_acara') ?>>
            <?php endif ?>
        </div>
        <div class="lg:order-3">
            <?= komponen('isian_jam', [
                'label'      => 'Jam',
                'nama'       => $nama . '[' . $kunciJam . ']',
                'id'         => $awal . '-jam',
                'nilai'      => $nilai($kunciJam, (string) $r['jam']),
                'bantuan'    => false,
                'galat'      => $g[$kunciJam] ?? null,
                'pesanGalat' => false,
                'kelasLabel' => $kelasLabel,
                'atribut'    => ['data-kotak' => 'jam', 'title' => 'Jam ' . $sebutan],
            ]) ?>
        </div>
        <div class="min-w-0 lg:order-5">
            <label for="<?= $awal ?>-tanggal" class="<?= $kelasLabel ?>">Hari<span class="sr-only"> <?= esc($sebutan) ?></span></label>
            <?= $isianHari($nama . '[tanggal]', $awal . '-tanggal', $nilai('tanggal', $tanggal), isset($g['tanggal']), $jenis === 'babak') ?>
        </div>
    </div>

    <div class="col-span-2 lg:order-6 lg:col-span-1">
        <?php if ($jenis === 'babak') : ?>
            <label for="<?= $awal ?>-lokasi" class="<?= $kelasLabel ?>">Lokasi<span class="sr-only"> <?= esc($sebutan) ?></span></label>
            <input type="text" id="<?= $awal ?>-lokasi" name="<?= $nama ?>[lokasi]" class="<?= kelas_isian(isset($g['lokasi']), 'tabular-nums') ?>"
                value="<?= esc($nilai('lokasi', $babak['lokasi']), 'attr') ?>" maxlength="<?= JadwalPertandingan::LOKASI_MAKSIMAL ?>" placeholder="Boleh kosong" data-kotak="lokasi"<?= $tandaSalah($awal . '-lokasi', 'lokasi') ?>>
        <?php endif ?>
    </div>

    <?php if ($g !== []) : ?>
        <div class="col-span-2 lg:order-7 lg:col-span-5 lg:col-start-2">
            <?php foreach (['nomor_acara' => 'acara', $kunciJam => 'jam', 'tanggal' => 'tanggal', 'lokasi' => 'lokasi'] as $kotak => $akhiran) : ?>
                <?= $galatTeks($awal . '-' . $akhiran, $kotak) ?>
            <?php endforeach ?>
        </div>
    <?php endif ?>
</li>
