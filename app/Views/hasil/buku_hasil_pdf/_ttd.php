<?php
/**
 * Pengesahan di akhir Buku Hasil (F15-15, K294 butir 3): kota dan tanggal,
 * "Mengetahui,", lalu sampai dua penanda tangan berdampingan (jabatan, gambar
 * tanda tangan bila diunggah atau ruang kosong untuk tanda tangan basah,
 * nama). Satu blok yang tidak dipotong halaman. Jarak lega (F15-26, K298
 * butir 5): "Mengetahui," ke jabatan, ruang tanda tangan 30 mm, lalu nama
 * dengan jarak sendiri, supaya garis nama tidak mepet ke teks di atasnya.
 *
 * @var string                                                          $kotaTanggal "Kudus, 12 Desember 2026"
 * @var list<array{jabatan: string, nama: string, gambar: string|null}> $penanda     `BukuHasil::penandaTangan()`
 */

$lebar = (int) floor(100 / max(1, count($penanda)));
?>
<div data-ttd style="margin-top: 10mm; page-break-inside: avoid;">
    <?php if ($kotaTanggal !== '') : ?><div class="kanan"><?= esc($kotaTanggal) ?></div><?php endif ?>
    <div class="tengah" style="margin-top: 6mm;">Mengetahui,</div>
    <?php // Tiga baris tabel: tinggi div di dalam sel diabaikan mPDF, tinggi sel tidak. ?>
    <table class="ttd">
        <tr>
            <?php foreach ($penanda as $p) : ?>
                <td width="<?= $lebar ?>%" class="jabatan-ttd" data-penanda-tangan><?= esc($p['jabatan']) ?></td>
            <?php endforeach ?>
        </tr>
        <tr>
            <?php foreach ($penanda as $p) : ?>
                <?php if ($p['gambar'] !== null) : ?>
                    <td class="ruang-ttd" height="30mm" data-gambar-ttd><img src="<?= esc($p['gambar'], 'attr') ?>" style="max-height: 28mm; max-width: 60mm;" /></td>
                <?php else : ?>
                    <td class="ruang-ttd" height="30mm" data-ttd-kosong>&nbsp;</td>
                <?php endif ?>
            <?php endforeach ?>
        </tr>
        <tr>
            <?php foreach ($penanda as $p) : ?>
                <td class="nama-ttd tebal"><span style="text-decoration: underline;"><?= $p['nama'] === '' ? str_repeat('&nbsp;', 24) : esc($p['nama']) ?></span></td>
            <?php endforeach ?>
        </tr>
    </table>
</div>
