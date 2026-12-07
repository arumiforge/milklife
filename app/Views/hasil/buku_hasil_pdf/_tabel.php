<?php
/**
 * Satu tabel hasil di Buku Hasil (F15-15): heat, kelompok start bersama,
 * peringkat gabungan, daftar lapangan, atau rekap Trilomba.
 *
 * Individu: Peringkat (PL heat atau peringkat isian juri), BIB, Nama atlet,
 * Tahun lahir (YR), Sekolah, prestasi, tanda Q/q. Beregu: Peringkat, sekolah
 * + regu, prestasi, Q/q, dan anggota "1) Nama YR" dua per baris di bawahnya
 * (`anggota`). Trilomba: rincian komponen di bawah baris (`rincian`).
 * Nama dan sekolah utuh, turun baris bila panjang (K274 butir 2).
 *
 * @var list<array<string, mixed>> $baris    baris `BukuHasil` berkolom `pl`
 * @var bool                       $beregu
 * @var string                     $prestasi judul kolom prestasi
 * @var bool                       $tanda    kolom Q/q
 * @var bool                       $anggota  anggota regu di bawah barisnya
 * @var bool                       $rincian  rincian komponen Trilomba
 */

use App\Libraries\Istilah;

$kolom = $beregu ? 3 + ($tanda ? 1 : 0) : 6 + ($tanda ? 1 : 0);
?>
<table class="hasil" data-tabel-hasil>
    <thead>
        <tr>
            <th width="21mm"><?= esc(Istilah::laporan('peringkat')) ?></th>
            <?php if (! $beregu) : ?>
                <th width="14mm"><?= esc(Istilah::laporan('bib')) ?></th>
                <th width="46mm">Nama atlet</th>
                <th width="13mm"><?= esc(Istilah::laporan('tahun_lahir')) ?></th>
            <?php endif ?>
            <th><?= esc(Istilah::laporan('sekolah')) ?></th>
            <th width="24mm" class="kanan"><?= esc($prestasi) ?></th>
            <?php if ($tanda) : ?><th width="7mm"></th><?php endif ?>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($baris as $r) : ?>
            <tr<?= $r['juara'] ? ' class="juara"' : '' ?> data-baris="<?= esc($r['kunci'], 'attr') ?>">
                <td><?= $r['pl'] ?? '--' ?></td>
                <?php if (! $beregu) : ?>
                    <td><?= esc($r['bib']) ?></td>
                    <td><?= esc($r['nama']) ?></td>
                    <td><?= esc($r['yr']) ?></td>
                    <td><?= esc($r['sekolah']) ?></td>
                <?php else : ?>
                    <td><?= esc($r['nama']) ?></td>
                <?php endif ?>
                <td class="kanan"><?= esc($r['prestasi']) ?></td>
                <?php if ($tanda) : ?><td><?= esc($r['tanda']) ?></td><?php endif ?>
            </tr>
            <?php if ($anggota && $r['anggota'] !== []) : ?>
                <tr<?= $r['juara'] ? ' class="juara"' : '' ?>>
                    <td></td>
                    <td colspan="<?= $kolom - 1 ?>" class="anggota" data-anggota>
                        <table class="anggota">
                            <?php foreach (array_chunk($r['anggota'], 2, true) as $pasang) : ?>
                                <tr>
                                    <?php foreach ($pasang as $i => $m) : ?>
                                        <td width="50%"><?= $i + 1 ?>) <?= esc($m['nama']) ?><?= $m['yr'] === '' ? '' : ' ' . esc($m['yr']) ?></td>
                                    <?php endforeach ?>
                                    <?php if (count($pasang) === 1) : ?><td width="50%"></td><?php endif ?>
                                </tr>
                            <?php endforeach ?>
                        </table>
                    </td>
                </tr>
            <?php endif ?>
            <?php if ($rincian && $r['rincian_teks'] !== '') : ?>
                <tr>
                    <td></td>
                    <td colspan="<?= $kolom - 1 ?>" class="rincian kecil" data-rincian><?= esc($r['rincian_teks']) ?></td>
                </tr>
            <?php endif ?>
        <?php endforeach ?>
    </tbody>
</table>
