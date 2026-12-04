<?php
/**
 * Kepala dan kaki PDF hari lomba untuk mPDF (F14-04, K241), dari
 * `PdfHariLomba::kepala()`. Kepala: kiri judul dokumen besar dan tebal
 * (misalnya "JADWAL PERTANDINGAN") dengan keterangan di bawahnya (misalnya
 * "Rabu, 9 Desember 2026"), kanan logo persegi. Kaki: kiri nama acara, seri,
 * dan tahun; kanan "hal : 1/2"; tanpa garis mendatar. Kepala dan kaki diulang
 * di setiap halaman; margin atas tetap (`PdfHariLomba::mpdfBerkepala()`), jadi
 * keterangan kepala dibuat pendek, satu baris.
 *
 * `$ke` 0 memasang kepala dan kaki di halaman pertama; `$ke` lebih dari 0
 * memulai halaman baru dengan kepala baru (misalnya satu nomor lomba per
 * halaman di daftar peserta).
 *
 * @var string $judul    judul kiri, huruf besar
 * @var string $subjudul baris kedua, boleh kosong
 * @var bool   $logo     logo persegi ada (`var:logo`)
 * @var string $kaki     teks kaki kiri (`PdfHariLomba::teksKaki()`)
 * @var int    $ke       urutan kepala di dokumen
 */
$nama = 'kepala' . $ke;
?>
<htmlpageheader name="<?= $nama ?>">
<table width="100%" style="border-collapse: collapse; font-family: dejavusans;">
    <tr>
        <td style="vertical-align: middle; padding: 0;">
            <div style="font-size: 18pt; font-weight: bold; color: #021F7B;"><?= esc($judul) ?></div>
            <?php if ($subjudul !== '') : ?><div style="font-size: 11.5pt; font-weight: bold; color: #C4461B; padding-top: 1mm;"><?= esc($subjudul) ?></div><?php endif ?>
        </td>
        <td width="24mm" style="vertical-align: middle; text-align: right; padding: 0;"><?php if ($logo) : ?><img src="var:logo" height="19mm"><?php endif ?></td>
    </tr>
</table>
</htmlpageheader>
<?php if ($ke === 0) : ?>
<htmlpagefooter name="kaki">
<table width="100%" style="border-collapse: collapse; font-family: dejavusans; font-size: 8pt; color: #1b2433;">
    <tr>
        <td style="padding: 0;"><?= esc($kaki) ?></td>
        <td width="30mm" style="padding: 0; text-align: right; white-space: nowrap;">hal : {PAGENO}/{nbpg}</td>
    </tr>
</table>
</htmlpagefooter>
<sethtmlpageheader name="<?= $nama ?>" value="on" show-this-page="1" />
<sethtmlpagefooter name="kaki" value="on" />
<?php else : ?>
<pagebreak odd-header-name="html_<?= $nama ?>" odd-header-value="on" />
<?php endif ?>
