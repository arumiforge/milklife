<?php
/**
 * Daftar heat dan lintasan (*start list*) untuk mPDF (F9-08), A4 atau F4
 * tegak (`App\Libraries\Hasil\UnduhanSeri`), juga lembar juri. Kepala kiri
 * "HEAT DAN LINTASAN" atau "LEMBAR JURI" dan judulnya, kanan logo; kaki nama
 * acara dan "hal : 1/2" (F14-04, K241). Tiap babak satu bagian, tiap seri
 * satu tabel: lintasan (atau urutan), BIB (K248), nama, sekolah, dan kolom
 * prestasi kosong untuk juri. Kode (F11-07, K240) di depan judul babak.
 *
 * Cara start (F15-11, K272): kolom Heat dan Lint. hanya untuk Heat dan
 * lintasan; start bersama per kelompok berkolom Urut (judul "Kelompok n",
 * atau "Urutan start" bila satu daftar); lapangan satu daftar "Urutan
 * tampil" berkolom Urut. Babak berperingkat gabungan diberi catatan.
 *
 * Istilah (F15-13): judul kolom (Lint./Urut, BIB, Sekolah, Prestasi), judul
 * heat atau kelompok, nama nomor, kelompok umur, nama babak, dan Q memakai
 * label laporan Pengaturan > Istilah.
 *
 * @var string                     $dokumen judul kepala, `UnduhanSeri::HEAT` atau `LEMBAR_JURI`
 * @var string                     $judul   nomor, babak, atau hari
 * @var list<array<string, mixed>> $daftar  `SeriLintasan::untukUnduhan()`
 * @var bool                       $logo    logo persegi ada (`var:logo`)
 */

use App\Libraries\HariLomba\PdfHariLomba;
use App\Libraries\Hasil\CaraStart;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\SeriLintasan;
use App\Libraries\Hasil\UnduhanSeri;
use App\Libraries\Istilah;

$lap = static fn (string $kunci): string => Istilah::laporan($kunci);
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    body { font-family: dejavusans; font-size: 10pt; color: #1b2433; }
    table.data { width: 100%; border-collapse: collapse; page-break-inside: avoid; margin-top: 2mm; }
    table.data td.babak { border: none; padding: 5mm 0 0; font-size: 12pt; font-weight: bold; color: #021F7B; }
    table.data td.info { border: none; padding: 0.5mm 0 0; color: #5B6475; font-size: 9pt; }
    table.data td.heat { border: none; padding: 2mm 0 1mm; font-size: 10.5pt; font-weight: bold; color: #C4461B; }
    .belum { color: #9A3412; font-weight: bold; }
    table.data th { background: #021F7B; color: #ffffff; text-align: left; padding: 1.6mm 2mm; }
    table.data td { border-bottom: 0.2mm solid #B9C3D3; padding: 2mm; vertical-align: top; }
    tr.genap td { background: #F3F6FB; }
    .lintasan { font-weight: bold; font-size: 12pt; text-align: center; color: #021F7B; }
    .tebal { font-weight: bold; }
    .anggota { color: #5B6475; font-size: 8pt; }
    .isian { border-bottom: 0.2mm solid #5B6475; }
    .kosong { color: #5B6475; text-align: center; padding: 6mm 0; }
    .catatan { color: #5B6475; font-size: 8pt; margin-top: 4mm; }
</style>
</head>
<body>
<?= PdfHariLomba::kepala($dokumen, $judul, $logo) ?>

<?php if ($daftar === []) : ?>
    <p class="kosong">Belum ada babak yang dibagi ke <?= esc(mb_strtolower($lap('heat'))) ?>.</p>
<?php endif ?>

<?php foreach ($daftar as $d) : ?>
    <?php
    $b        = $d['babak'];
    $nomor    = Istilah::nomor($b['nomor'], 'laporan');
    $cara     = $b['aturan']['cara_start'];
    $kolom    = $b['kolom'];
    $jadwal   = UnduhanSeri::jadwal($b);
    $lolos    = $d['lolos'];
    $beregu   = $b['nomor']['jenis'] === 'beregu';
    ?>
    <?php
    $pertama = true;
    $lebar   = $beregu ? 4 : 5;
    ?>
    <?php foreach ($d['seri'] as $seri => $peserta) : ?>
        <?php // Judul babak dan heat di dalam tabel heat, supaya tidak tertinggal sendirian di dasar halaman. ?>
        <table class="data">
            <tbody>
                <?php if ($pertama) : ?>
                    <tr><td class="babak" colspan="<?= $lebar ?>"><?= esc(JadwalPertandingan::awalanAcara($b['nomor_acara'] ?? null)) ?><?= esc($nomor['nama']) ?> – <?= esc($nomor['kelompok_umur']) ?> · <?= esc(Istilah::babak($b['nama'], 'laporan')) ?></td></tr>
                    <tr><td class="info" colspan="<?= $lebar ?>">
                        <?= $jadwal === '' ? 'Jadwal menyusul' : esc($jadwal) ?>
                        <?php if ($lolos !== '') : ?> · <?= esc(ucfirst($lolos)) ?><?php endif ?>
                        <?php if ($cara !== null && $cara !== CaraStart::LINTASAN) : ?> · <?= esc(CaraStart::LABEL[$cara]) ?>, tanpa lintasan<?php endif ?>
                        <?php if ($b['peringkat_gabungan']) : ?> · Peringkat gabungan semua <?= esc(mb_strtolower(CaraStart::label((string) $kolom['seri'], 'laporan'))) ?><?php endif ?>
                        <?php if (! $b['dikunci']) : ?> · <span class="belum">Belum dikunci, bisa berubah</span><?php endif ?>
                    </td></tr>
                <?php endif ?>
                <?php $pertama = false ?>
                <tr><td class="heat" colspan="<?= $lebar ?>"><?= esc(CaraStart::judulSeri($cara, $kolom, $seri, 'laporan')) ?> (<?= count($peserta) ?> <?= $beregu ? 'regu' : 'atlet' ?>)</td></tr>
                <tr>
                    <th width="16mm"><?= esc(CaraStart::singkat($kolom['tempat'], 'laporan')) ?></th>
                    <?php if (! $beregu) : ?><th width="20mm"><?= esc($lap('bib')) ?></th><?php endif ?>
                    <th<?= $beregu ? '' : ' width="46mm"' ?>><?= $beregu ? 'Regu' : 'Nama' ?></th>
                    <th><?= esc($lap('sekolah')) ?></th>
                    <th width="28mm"><?= esc($lap('prestasi')) ?></th>
                </tr>
                <?php foreach ($peserta as $i => $p) : ?>
                    <tr<?= $i % 2 === 1 ? ' class="genap"' : '' ?>>
                        <td class="lintasan"><?= $p['lintasan'] === null ? '–' : $p['lintasan'] ?></td>
                        <?php if (! $beregu) : ?><td class="tebal"><?= esc((string) ($p['nomor_dada'] ?? '–')) ?></td><?php endif ?>
                        <td>
                            <span class="tebal"><?= esc($p['nama']) ?></span>
                            <?php if ($p['anggota'] !== []) : ?><br><span class="anggota"><?= esc(implode(', ', $p['anggota'])) ?></span><?php endif ?>
                        </td>
                        <td><?= esc($p['sekolah']) ?></td>
                        <td class="isian"><?= esc($p['prestasi_teks']) ?></td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    <?php endforeach ?>
<?php endforeach ?>

<?php // Tanda Q hanya untuk Heat dan lintasan (K272 butir 5). ?>
<div class="catatan"><?= in_array('Heat', array_map(static fn (array $d): ?string => $d['babak']['kolom']['seri'], $daftar), true) ? esc(Istilah::kode('Q', 'laporan')) . ' berarti lolos ke babak berikutnya, dipilih panitia dari hasil lapangan. ' : '' ?>Daftar terbaru ada di panel admin dan halaman Jadwal situs pendaftaran.</div>
</body>
</html>
