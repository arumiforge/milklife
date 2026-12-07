<?php
/**
 * Kepala halaman Buku Acara (F15-18, K291, K294): kop teks gaya panitia di
 * setiap halaman, rata tengah tebal: nama acara, seri dan tahun, judul bagian
 * ("JADWAL PERLOMBAAN" atau "DAFTAR START DAN PENCATATAN HASIL"), hari, lalu
 * garis tebal. Halaman acara menambah garis `====`, "Acara 102  Tolak Peluru
 * Putra · KU 12", dan "Final · 07.00 WIB" ("· Lanjutan" di halaman
 * sambungan). Definisi `<htmlpageheader>` bernama `$nama`.
 *
 * @var string                    $nama     nama kepala mPDF
 * @var list<string>              $acara    "MILKLIFE ATHLETICS CHALLENGE", "SERI 2 TAHUN 2026"
 * @var string                    $judul    judul bagian
 * @var string                    $hari     "Rabu, 9 Desember 2026"
 * @var array<string, mixed>|null $isi      acara (`BukuAcara::data()['acara']`), null untuk jadwal
 * @var bool                      $lanjutan halaman sambungan acara
 * @var string                    $garis    "====…" selebar isi
 * @var float                     $ukuran   ukuran huruf (pt)
 */

use App\Libraries\HariLomba\BukuAcara;

$huruf = 'font-family: couriernew; font-size: ' . $ukuran . 'pt; color: #000000;';
?>
<htmlpageheader name="<?= esc($nama, 'attr') ?>">
<div style="<?= $huruf ?> text-align: center; line-height: 1.25; border-bottom: 0.6mm solid #000000; padding-bottom: 1.5mm;">
    <?php foreach ($acara as $baris) : ?><div style="font-weight: bold;"><?= esc($baris) ?></div><?php endforeach ?>
    <div style="font-weight: bold; padding-top: 2.5mm;"><?= esc($judul) ?></div>
    <div><?= esc($hari) ?></div>
</div>
<?php if ($isi !== null) : ?>
<div style="<?= $huruf ?> padding-top: 2mm; line-height: 1.3;" data-kepala-acara="<?= esc((string) $isi['kunci'], 'attr') ?>">
    <div style="white-space: nowrap;"><?= $garis ?></div>
    <div style="font-weight: bold;"><?= esc(BukuAcara::judulAcara($isi)) ?></div>
    <div><?= esc(BukuAcara::babakAcara($isi, $lanjutan)) ?></div>
    <div style="white-space: nowrap;"><?= $garis ?></div>
</div>
<?php endif ?>
</htmlpageheader>
