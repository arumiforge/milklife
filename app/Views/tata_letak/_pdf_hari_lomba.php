<?php
/**
 * Kepala dan kaki PDF hari lomba untuk mPDF (F15-26, K298), dari
 * `PdfHariLomba::kepala()`. Gaya mono resmi seperti Rekap UPP dan Buku Hasil:
 * kepala rata tengah Courier New tebal (nama acara, seri dan tahun, judul
 * dokumen, lalu keterangan biasa) dengan garis tebal di bawahnya, tanpa logo
 * dan warna. Kaki sama dengan Buku Hasil: "n | N A M A  A C A R A"
 * (`BingkaiBuku::kaki()`). Kepala dan kaki diulang di setiap halaman; margin
 * atas tetap (`PdfHariLomba::mpdfBerkepala()`), jadi keterangan kepala dibuat
 * pendek, satu baris.
 *
 * `$ke` 0 memasang kepala dan kaki di halaman pertama; `$ke` lebih dari 0
 * memulai halaman baru dengan kepala baru (misalnya satu nomor lomba per
 * halaman di daftar peserta).
 *
 * @var list<string> $acara    `PdfHariLomba::barisAcara()`
 * @var string       $judul    judul dokumen, huruf besar
 * @var string       $subjudul baris keterangan, boleh kosong
 * @var int          $ke       urutan kepala di dokumen
 */

use App\Libraries\HariLomba\BingkaiBuku;
use App\Libraries\HariLomba\PdfHariLomba;

$nama = 'kepala' . $ke;
?>
<htmlpageheader name="<?= $nama ?>">
<div data-kepala-pdf style="text-align: center; font-family: <?= PdfHariLomba::HURUF_RESMI ?>; font-size: 10pt; line-height: 1.25; color: #000000; border-bottom: 0.6mm solid #000000; padding-bottom: 1.5mm;">
    <?php foreach ($acara as $baris) : ?><div style="font-weight: bold;"><?= esc($baris) ?></div><?php endforeach ?>
    <div style="font-weight: bold; padding-top: 2.5mm;"><?= esc($judul) ?></div>
    <?php if ($subjudul !== '') : ?><div style="font-size: 9pt;"><?= esc($subjudul) ?></div><?php endif ?>
</div>
</htmlpageheader>
<?php if ($ke === 0) : ?>
<?= BingkaiBuku::kaki() ?>
<sethtmlpageheader name="<?= $nama ?>" value="on" show-this-page="1" />
<sethtmlpagefooter name="kaki" value="on" />
<?php else : ?>
<pagebreak odd-header-name="html_<?= $nama ?>" odd-header-value="on" />
<?php endif ?>
