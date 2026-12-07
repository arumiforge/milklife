<?php
/**
 * Kop Buku Hasil (F15-15, K294): tiga baris tebal rata tengah (nama
 * kejuaraan, nama dokumen, tempat dan tanggal) dengan logo kiri dan kanan
 * dari Pengaturan > Buku (logo kosong tidak dicetak), lalu garis `====`.
 * Dicetak sekali, di halaman isi pertama.
 *
 * @var list<string> $baris `BukuHasil::barisKop()`
 * @var string|null  $kiri  jalur logo kiri di disk
 * @var string|null  $kanan jalur logo kanan di disk
 * @var string       $garis "====…" selebar isi
 */

$logo = static fn (?string $jalur): string => $jalur === null ? '' : '<img src="' . esc($jalur, 'attr') . '" style="max-height: 20mm; max-width: 24mm;" />';
?>
<div data-kop-buku-hasil>
<table class="kop">
    <tr>
        <td width="26mm" style="text-align: left;"><?= $logo($kiri) ?></td>
        <td style="text-align: center;">
            <?php foreach ($baris as $b) : ?>
                <?php if ($b !== '') : ?><div class="kop-baris"><?= esc($b) ?></div><?php endif ?>
            <?php endforeach ?>
        </td>
        <td width="26mm" style="text-align: right;"><?= $logo($kanan) ?></td>
    </tr>
</table>
<div class="garis"><?= $garis ?></div>
</div>
