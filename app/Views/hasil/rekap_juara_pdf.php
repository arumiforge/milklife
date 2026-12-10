<?php
/**
 * Rekap juara untuk mPDF (F17-47, K375), A4 atau F4 tegak, dari
 * `App\Libraries\Hasil\UnduhanRekapJuara`. Gaya mono resmi PDF hari lomba
 * (F15-26, K298): kepala rata tengah "REKAP JUARA" dengan nama kelompok,
 * satu kelompok per halaman, satu tabel per nomor lomba (No, BIB, Nama,
 * Sekolah, Hasil akhir terbaik, Juara), judul kolom bergaris titik, juara 1
 * tebal; kolom yang kosong di semua baris dibuang (BIB nomor beregu).
 *
 * @var list<array<string, mixed>> $kelompok `RekapJuara::data()`
 * @var bool                       $publik   hanya nomor terbit
 * @var array<string, string>      $kolom    `UnduhanRekapJuara::kolom()`
 */

use App\Libraries\HariLomba\PdfHariLomba;
use App\Libraries\Hasil\RekapJuara;
use App\Libraries\Hasil\UnduhanRekapJuara;

$lebar = ['no' => '10mm', 'bib' => '16mm', 'prestasi' => '44mm', 'juara' => '15mm'];
$keterangan = 'Juara 1 sampai 3 dari babak Final tiap nomor lomba' . ($publik ? ' yang hasilnya sudah diterbitkan.' : ', termasuk yang belum diterbitkan.');
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<?= PdfHariLomba::gaya(9.5) ?>
</head>
<body>
<?php if ($kelompok === []) : ?>
    <?= PdfHariLomba::kepala('REKAP JUARA') ?>
    <p class="kosong">Belum ada juara.</p>
<?php endif ?>
<?php foreach ($kelompok as $ke => $k) : ?>
    <?= PdfHariLomba::kepala('REKAP JUARA', RekapJuara::judul($k, 'laporan'), $ke) ?>
    <p class="keterangan"><?= esc($keterangan) ?></p>
    <?php if ($k['nomor'] === []) : ?>
        <p class="kosong">Belum ada juara.</p>
    <?php endif ?>
    <?php foreach ($k['nomor'] as $n) : ?>
        <?php $tampil = PdfHariLomba::kolomTerisi($kolom, $n['baris'], static fn (array $b, string $kunci): mixed => $kunci === 'prestasi' ? RekapJuara::teksPrestasi($b, 'laporan') : ($b[$kunci] ?? null)); ?>
        <h2><?= esc(UnduhanRekapJuara::judulNomor($n, 'laporan')) ?><?= $publik || $n['terbit'] ? '' : ' (belum terbit)' ?></h2>
        <table class="data">
            <thead>
                <tr>
                    <?php foreach ($tampil as $kunci => $judul) : ?>
                        <th<?= isset($lebar[$kunci]) ? ' width="' . $lebar[$kunci] . '"' : '' ?><?= in_array($kunci, ['no', 'juara'], true) ? ' class="tengah"' : '' ?>><?= esc($judul) ?></th>
                    <?php endforeach ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($n['baris'] as $b) : ?>
                    <tr<?= $b['juara'] === 1 ? ' class="juara"' : '' ?>>
                        <?php foreach (array_keys($tampil) as $kunci) : ?>
                            <td<?= in_array($kunci, ['no', 'juara'], true) ? ' class="tengah"' : '' ?>><?= esc($kunci === 'prestasi' ? RekapJuara::teksPrestasi($b, 'laporan') : (string) $b[$kunci]) ?></td>
                        <?php endforeach ?>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    <?php endforeach ?>
<?php endforeach ?>
</body>
</html>
