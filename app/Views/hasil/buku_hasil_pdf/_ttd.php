<?php
/**
 * Pengesahan di akhir Buku Hasil (F15-15, K294 butir 3): kota dan tanggal,
 * "Mengetahui,", lalu sampai dua penanda tangan berdampingan (jabatan, gambar
 * tanda tangan bila diunggah atau ruang kosong untuk tanda tangan basah,
 * nama). Satu blok yang tidak dipotong halaman.
 *
 * @var string                                                          $kotaTanggal "Kudus, 12 Desember 2026"
 * @var list<array{jabatan: string, nama: string, gambar: string|null}> $penanda     `BukuHasil::penandaTangan()`
 */

$lebar = (int) floor(100 / max(1, count($penanda)));
?>
<div data-ttd style="margin-top: 6mm; page-break-inside: avoid;">
    <?php if ($kotaTanggal !== '') : ?><div class="kanan"><?= esc($kotaTanggal) ?></div><?php endif ?>
    <div class="tengah" style="margin-top: 3mm;">Mengetahui,</div>
    <table class="ttd">
        <tr>
            <?php foreach ($penanda as $p) : ?>
                <td width="<?= $lebar ?>%" data-penanda-tangan>
                    <div><?= esc($p['jabatan']) ?></div>
                    <?php if ($p['gambar'] !== null) : ?>
                        <div class="ruang-ttd" data-gambar-ttd><img src="<?= esc($p['gambar'], 'attr') ?>" style="max-height: 22mm; max-width: 60mm;" /></div>
                    <?php else : ?>
                        <div class="ruang-ttd" data-ttd-kosong>&nbsp;</div>
                    <?php endif ?>
                    <div class="tebal" style="text-decoration: underline;"><?= $p['nama'] === '' ? str_repeat('&nbsp;', 24) : esc($p['nama']) ?></div>
                </td>
            <?php endforeach ?>
        </tr>
    </table>
</div>
