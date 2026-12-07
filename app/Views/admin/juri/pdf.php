<?php
/**
 * Lembar juri satu babak untuk mPDF (F9-09; cara start F15-10, K272), A4
 * atau F4 tegak (`App\Libraries\Hasil\LembarJuri::pdf()`). Kepala kiri
 * "LEMBAR JURI" dan judulnya, kanan logo; kaki nama acara dan "hal : 1/2"
 * (F14-04, K241). Kode (F11-07, K240) di depan judul babak.
 *
 * - **Heat dan lintasan** (juga nomor yang cara startnya belum diatur): tiap
 *   heat satu tabel (lintasan, BIB, nama, sekolah, prestasi kosong).
 * - **Start bersama**: satu lembar per kelompok (atau satu daftar) tanpa
 *   lintasan: No, BIB, nama, sekolah, urutan tiba, dan waktu kosong. Tabel
 *   boleh berlanjut ke halaman berikut; kepala tabel diulang.
 * - **Lapangan**: satu daftar urutan tampil dengan kolom percobaan
 *   (sebanyak percobaan nomor itu) dan terbaik untuk nomor jarak, atau
 *   prestasi untuk nomor lain.
 *
 * Babak berperingkat gabungan (Final beberapa heat, start bersama beberapa
 * kelompok) diberi catatan di bawah judul.
 *
 * @var string                                                                                       $judul  nomor dan babak
 * @var array{babak: array<string, mixed>, seri: array<int, list<array<string, mixed>>>, lolos: string} $daftar satu butir `SeriLintasan::untukUnduhan()`
 * @var bool                                                                                         $logo   logo persegi ada (`var:logo`)
 */

use App\Libraries\HariLomba\PdfHariLomba;
use App\Libraries\Hasil\CaraStart;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\JenisHasil;
use App\Libraries\Hasil\LembarJuri;
use App\Libraries\Hasil\UnduhanSeri;

$b        = $daftar['babak'];
$nomor    = $b['nomor'];
$cara     = $b['aturan']['cara_start'] ?? null;
$jenis    = (string) $nomor['jenis_hasil'];
$lintasan = $b['aturan']['lintasan'];
$beregu   = $nomor['jenis'] === 'beregu';
$jadwal   = UnduhanSeri::jadwal($b);
$lolos    = $daftar['lolos'];
$satuan   = $beregu ? 'regu' : 'atlet';
$sebutan  = LembarJuri::sebutanSeri($b);
// Tata letak menurut cara start; yang belum diatur tetap seperti dulu.
$tata     = $cara === CaraStart::BERSAMA || $cara === CaraStart::LAPANGAN ? $cara : CaraStart::LINTASAN;
$coba     = $tata === CaraStart::LAPANGAN && $jenis === JenisHasil::JARAK ? (int) ($nomor['jumlah_percobaan'] ?? 3) : 0;
$labelPrestasi = $jenis === JenisHasil::WAKTU ? 'Waktu' : 'Prestasi';
// Kolom tabel: [judul, lebar mm (null = sisa)].
$kolom = match ($tata) {
    CaraStart::BERSAMA  => array_filter([['No', 11], $beregu ? null : ['BIB', 17], [$beregu ? 'Regu' : 'Nama', null], ['Sekolah', 44], ['Urutan tiba', 24], [$labelPrestasi, 28]]),
    CaraStart::LAPANGAN => array_filter([['Urut', 11], $beregu ? null : ['BIB', 15], [$beregu ? 'Regu / sekolah' : 'Nama / sekolah', null], ...($coba > 0 ? [...array_map(static fn (int $i): array => [(string) $i, $coba > 4 ? 13 : 16], range(1, $coba)), ['Terbaik', 18]] : [[$labelPrestasi, 28]])]),
    default             => array_filter([[$lintasan ? 'Lintasan' : 'Urutan', 16], $beregu ? null : ['BIB', 20], [$beregu ? 'Regu' : 'Nama', $beregu ? null : 46], ['Sekolah', null], ['Prestasi', 28]]),
};
$kolom = array_values($kolom);
$lebar = count($kolom);
$info  = array_filter([
    $jadwal === '' ? 'Jadwal menyusul' : esc($jadwal),
    $lolos === '' ? '' : esc(ucfirst($lolos)),
    $b['dikunci'] ? '' : '<span class="belum">Belum dikunci, bisa berubah</span>',
]);
$kepalaBabak = esc(JadwalPertandingan::awalanAcara($b['nomor_acara'] ?? null)) . esc($nomor['nama']) . ' – ' . esc($nomor['kelompok_umur']) . ' · ' . esc($b['nama']);
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    body { font-family: dejavusans; font-size: 10pt; color: #1b2433; }
    table.data { width: 100%; border-collapse: collapse; margin-top: 2mm; }
    table.utuh { page-break-inside: avoid; }
    table.data td.babak { border: none; padding: 5mm 0 0; font-size: 12pt; font-weight: bold; color: #021F7B; }
    table.data td.info { border: none; padding: 0.5mm 0 0; color: #5B6475; font-size: 9pt; }
    table.data td.gabungan { border: none; padding: 1mm 0 0; color: #9A3412; font-size: 9pt; font-weight: bold; }
    table.data td.heat { border: none; padding: 2mm 0 1mm; font-size: 10.5pt; font-weight: bold; color: #C4461B; }
    .belum { color: #9A3412; font-weight: bold; }
    table.data th { background: #021F7B; color: #ffffff; text-align: left; padding: 1.6mm 2mm; }
    table.data th.tengah { text-align: center; }
    table.data td { border-bottom: 0.2mm solid #B9C3D3; padding: 2mm; vertical-align: top; }
    table.tulis td { padding: 2.8mm 2mm; }
    table.tulis td.kotak { border-left: 0.2mm solid #B9C3D3; }
    tr.genap td { background: #F3F6FB; }
    .lintasan { font-weight: bold; font-size: 12pt; text-align: center; color: #021F7B; }
    .tebal { font-weight: bold; }
    .anggota, .sekolah { color: #5B6475; font-size: 8pt; }
    .isian { border-bottom: 0.2mm solid #5B6475; }
    .catatan { color: #5B6475; font-size: 8pt; margin-top: 4mm; }
</style>
</head>
<body>
<?= PdfHariLomba::kepala('LEMBAR JURI', $judul, $logo) ?>

<?php $pertama = true ?>
<?php foreach ($daftar['seri'] as $seri => $peserta) : ?>
    <?php if (! $pertama && $tata === CaraStart::BERSAMA) : ?>
        <?php // Start bersama: satu lembar per kelompok. ?>
        <pagebreak />
    <?php endif ?>
    <?php $judulSeri = $seri === 0 ? 'Belum dibagi' : (LembarJuri::satuDaftar($b) ? null : LembarJuri::namaSeri($b, $seri)) ?>
    <?php // Judul babak dan heat di kepala tabel: tabel heat tidak tertinggal sendirian di dasar halaman, dan tabel panjang mengulang judulnya di halaman berikut. ?>
    <table class="data<?= $tata === CaraStart::LINTASAN ? ' utuh' : ' tulis' ?>" data-cara-start="<?= esc($tata, 'attr') ?>">
        <thead>
            <?php if ($pertama || $tata === CaraStart::BERSAMA) : ?>
                <tr><td class="babak" colspan="<?= $lebar ?>"><?= $kepalaBabak ?></td></tr>
                <tr><td class="info" colspan="<?= $lebar ?>"><?= implode(' · ', $info) ?></td></tr>
                <?php if ($b['peringkat_gabungan'] ?? false) : ?>
                    <tr><td class="gabungan" colspan="<?= $lebar ?>">Peringkat gabungan semua <?= esc($sebutan) ?>: babak ini dibagi <?= (int) $b['jumlah_seri'] ?> <?= esc($sebutan) ?>, peringkat diisi menurut <?= $jenis === JenisHasil::WAKTU ? 'waktu' : 'prestasi' ?> dari semua <?= esc($sebutan) ?> sekaligus.</td></tr>
                <?php endif ?>
            <?php endif ?>
            <tr><td class="heat" colspan="<?= $lebar ?>"><?= $judulSeri === null ? '' : esc($judulSeri) . ' ' ?>(<?= count($peserta) ?> <?= $satuan ?>)</td></tr>
            <tr>
                <?php foreach ($kolom as [$teks, $mm]) : ?>
                    <th<?= $mm === null ? '' : ' width="' . $mm . 'mm"' ?><?= ctype_digit($teks) || $teks === 'Urutan tiba' ? ' class="tengah"' : '' ?>><?= esc($teks) ?></th>
                <?php endforeach ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach (array_values($peserta) as $i => $p) : ?>
                <tr<?= $i % 2 === 1 ? ' class="genap"' : '' ?>>
                    <td class="lintasan"><?= $p['lintasan'] === null ? '–' : $p['lintasan'] ?></td>
                    <?php if (! $beregu) : ?><td class="tebal"><?= esc((string) ($p['nomor_dada'] ?? '–')) ?></td><?php endif ?>
                    <td>
                        <span class="tebal"><?= esc($p['nama']) ?></span>
                        <?php if ($p['anggota'] !== []) : ?><br><span class="anggota"><?= esc(implode(', ', $p['anggota'])) ?></span><?php endif ?>
                        <?php if ($tata === CaraStart::LAPANGAN) : ?><br><span class="sekolah"><?= esc($p['sekolah']) ?></span><?php endif ?>
                    </td>
                    <?php if ($tata !== CaraStart::LAPANGAN) : ?><td><?= esc($p['sekolah']) ?></td><?php endif ?>
                    <?php if ($tata === CaraStart::BERSAMA) : ?>
                        <td class="isian kotak lintasan"><?= $p['urutan_tiba'] === null ? '' : (int) $p['urutan_tiba'] ?></td>
                        <td class="isian kotak"><?= esc($p['prestasi_teks']) ?></td>
                    <?php elseif ($coba > 0) : ?>
                        <?php for ($k = 0; $k < $coba; $k++) : ?>
                            <td class="isian kotak lintasan"><?= esc((string) ($p['percobaan_teks'][$k] ?? '')) ?></td>
                        <?php endfor ?>
                        <td class="isian kotak"><?= esc($p['prestasi_teks']) ?></td>
                    <?php else : ?>
                        <td class="isian<?= $tata === CaraStart::LAPANGAN ? ' kotak' : '' ?>"><?= esc($p['prestasi_teks']) ?></td>
                    <?php endif ?>
                </tr>
            <?php endforeach ?>
        </tbody>
    </table>
    <?php $pertama = false ?>
<?php endforeach ?>

<div class="catatan">
    <?php if ($tata === CaraStart::BERSAMA) : ?>
        Start bersama tanpa lintasan; No adalah urutan start (urut BIB). Tulis urutan tiba dan waktu setiap atlet.
    <?php elseif ($tata === CaraStart::LAPANGAN) : ?>
        Urut adalah urutan tampil. <?= $coba > 0 ? 'Tulis jarak tiap percobaan dalam meter, X untuk percobaan gagal, dan jarak sah terjauh di kolom Terbaik.' : 'Tulis prestasi setiap atlet.' ?>
    <?php else : ?>
        Q berarti lolos ke babak berikutnya, dipilih panitia dari hasil lapangan.
    <?php endif ?>
    Daftar terbaru ada di panel admin dan halaman Jadwal situs pendaftaran.
</div>
</body>
</html>
