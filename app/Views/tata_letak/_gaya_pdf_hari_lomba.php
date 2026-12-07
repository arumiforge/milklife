<?php
/**
 * CSS mono resmi PDF hari lomba (F15-26, K298, K290), dari
 * `PdfHariLomba::gaya()`: seperti Buku Hasil dan Rekap UPP, Courier New
 * hitam-putih, tanpa garis sel dan warna latar. Judul kolom tebal bergaris
 * titik; baris juara tebal; `.isian` kolom isian tangan bergaris titik.
 *
 * @var float|int $ukuran ukuran huruf isi (pt)
 */

use App\Libraries\HariLomba\PdfHariLomba;

$huruf = PdfHariLomba::HURUF_RESMI;
?>
<style>
    body { font-family: <?= $huruf ?>; font-size: <?= $ukuran ?>pt; color: #000000; }
    p { margin: 0 0 1.5mm; }
    h2 { font-family: <?= $huruf ?>; font-size: <?= $ukuran ?>pt; font-weight: bold; margin: 4mm 0 1mm; }
    h3 { font-family: <?= $huruf ?>; font-size: <?= $ukuran ?>pt; font-weight: normal; margin: 2.5mm 0 0.8mm; }
    table.data { width: 100%; border-collapse: collapse; }
    table.data th { border-bottom: 0.3mm dotted #000000; padding: 1mm 1.5mm; text-align: left; font-weight: bold; vertical-align: bottom; }
    table.data td { padding: 1mm 1.5mm; vertical-align: top; }
    table.data tr.juara td { font-weight: bold; }
    table.data td.isian { border-bottom: 0.2mm dotted #000000; }
    .tebal { font-weight: bold; }
    .tengah { text-align: center; }
    .kanan { text-align: right; }
    .kecil { font-size: <?= $ukuran - 1.5 ?>pt; }
    .keterangan { margin: 0 0 2mm; }
    .catatan { margin-top: 4mm; font-size: <?= $ukuran - 1 ?>pt; }
    .kosong { text-align: center; padding: 6mm 0; }
    /* Tanda centang dan kotak tidak ada di Courier New. */
    .simbol { font-family: dejavusans; }
</style>
