<?php
/**
 * Klasemen sekolah untuk mPDF (F8-05), A4 atau F4 tegak, satu tabel per
 * klasemen kelompok umur (`App\Libraries\Hasil\UnduhanKlasemen`). Kepala kiri
 * "KLASEMEN SEKOLAH", kanan logo; kaki nama acara dan "hal : 1/2" (F14-04, K241).
 *
 * @var array<string, array<string, mixed>> $klasemen   `Klasemen::hitung()`
 * @var bool                                $publik     hanya nomor terbit
 * @var string                              $keterangan `Klasemen::teksSusunan()` dan `Klasemen::keterangan()`
 * @var bool                                $logo      logo persegi ada (`var:logo`)
 */

use App\Libraries\HariLomba\PdfHariLomba;
use App\Libraries\Istilah;

// Judul kolom dan juara umum memakai label laporan Pengaturan > Istilah (F15-13);
// "Per." dan "Juara I–III" tetap selama labelnya paket Indonesia.
$judul = [
    'peringkat' => Istilah::atau('peringkat', 'Per.', 'laporan'),
    'emas'      => Istilah::atau('emas', 'Juara I', 'laporan'),
    'perak'     => Istilah::atau('perak', 'Juara II', 'laporan'),
    'perunggu'  => Istilah::atau('perunggu', 'Juara III', 'laporan'),
];
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    body { font-family: dejavusans; font-size: 9pt; color: #1b2433; }
    h2 { font-size: 11pt; color: #021F7B; margin: 5mm 0 1.5mm; }
    .keterangan { color: #5B6475; margin-bottom: 2mm; }
    table.data { width: 100%; border-collapse: collapse; }
    table.data th { background: #021F7B; color: #ffffff; text-align: left; padding: 1.5mm; }
    table.data td { border: 0.2mm solid #B9C3D3; padding: 1.8mm 1.5mm; }
    tr.juara td { background: #FFF4E5; font-weight: bold; }
    .tengah { text-align: center; }
    .kosong { color: #5B6475; text-align: center; padding: 6mm 0; }
</style>
</head>
<body>
<?= PdfHariLomba::kepala('KLASEMEN SEKOLAH', Istilah::laporan('juara_umum') . ' per kelompok umur', $logo) ?>
<div class="keterangan">
    <?= esc($keterangan) ?> Dihitung dari babak Final<?= $publik ? ' nomor yang hasilnya sudah diterbitkan' : ' semua nomor, termasuk yang belum diterbitkan' ?>.
</div>
<?php if ($klasemen === []) : ?>
    <div class="kosong">Belum ada juara.</div>
<?php endif ?>
<?php foreach ($klasemen as $jenjang) : ?>
    <h2><?= esc(Istilah::kelompokUmur($jenjang['label'], 'laporan')) ?></h2>
    <table class="data">
        <thead>
            <tr>
                <th width="<?= max(12, mb_strlen($judul['peringkat']) * 2 + 3) ?>mm"><?= esc($judul['peringkat']) ?></th>
                <th><?= esc(Istilah::laporan('sekolah')) ?></th>
                <th width="18mm" class="tengah"><?= esc($judul['emas']) ?></th>
                <th width="18mm" class="tengah"><?= esc($judul['perak']) ?></th>
                <th width="18mm" class="tengah"><?= esc($judul['perunggu']) ?></th>
                <th width="18mm" class="tengah">Jumlah</th>
                <th width="18mm" class="tengah"><?= esc(Istilah::laporan('poin')) ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($jenjang['baris'] as $b) : ?>
                <tr<?= $b['juara_umum'] !== null ? ' class="juara"' : '' ?>>
                    <td class="tengah"><?= $b['peringkat'] ?></td>
                    <td><?= esc($b['sekolah']) ?><?= $b['juara_umum'] !== null ? ' (' . esc(Istilah::laporan('juara_umum')) . ' ' . str_repeat('I', $b['juara_umum']) . ')' : '' ?></td>
                    <td class="tengah"><?= $b['emas'] ?></td>
                    <td class="tengah"><?= $b['perak'] ?></td>
                    <td class="tengah"><?= $b['perunggu'] ?></td>
                    <td class="tengah"><?= $b['jumlah'] ?></td>
                    <td class="tengah"><?= $b['poin'] ?></td>
                </tr>
            <?php endforeach ?>
        </tbody>
    </table>
<?php endforeach ?>
</body>
</html>
