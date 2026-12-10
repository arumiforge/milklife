<?php
/**
 * Satu tabel hasil di Buku Hasil (F15-15): heat, kelompok start bersama,
 * peringkat gabungan, daftar lapangan, atau rekap Trilomba.
 *
 * Individu: Peringkat (PL heat atau peringkat isian juri), BIB, Nama atlet,
 * Tahun lahir (YR), Sekolah, prestasi, CR, tanda Q/q. Angka rata kiri; CR di
 * kolom sendiri tanpa judul, hanya bila tabel itu punya rekor (K295). Lebar
 * kolom Peringkat dan Tahun lahir mengikuti panjang labelnya
 * (`BukuHasil::lebarKolom()`). Beregu: Peringkat, sekolah
 * + regu, prestasi, Q/q, dan anggota "1) Nama YR" dua per baris di bawahnya
 * (`anggota`). Trilomba: rincian komponen di bawah baris (`rincian`).
 * Nama dan sekolah utuh, turun baris bila panjang (K274 butir 2). BIB dan
 * Tahun lahir yang kosong di semua baris tabel tidak ditampilkan (K298).
 *
 * @var list<array<string, mixed>> $baris    baris `BukuHasil` berkolom `pl`
 * @var bool                       $beregu
 * @var string                     $prestasi judul kolom prestasi
 * @var bool                       $tanda    kolom Q/q
 * @var bool                       $anggota  anggota regu di bawah barisnya
 * @var bool                       $rincian  rincian komponen Trilomba
 */

use App\Libraries\Hasil\BukuHasil;
use App\Libraries\Istilah;

$adaRekor  = array_filter(array_column($baris, 'rekor')) !== [];
$peringkat = Istilah::laporan('peringkat');
$tahun     = Istilah::laporan('tahun_lahir');
$adaBib    = array_filter(array_column($baris, 'bib'), static fn (string $v): bool => $v !== '') !== [];
$adaYr     = array_filter(array_column($baris, 'yr'), static fn (string $v): bool => $v !== '') !== [];
$kolom     = ($beregu ? 3 : 4 + ($adaBib ? 1 : 0) + ($adaYr ? 1 : 0)) + ($tanda ? 1 : 0) + ($adaRekor ? 1 : 0);
?>
<table class="hasil" data-tabel-hasil>
    <thead>
        <tr>
            <th width="<?= BukuHasil::lebarKolom($peringkat, 10) ?>mm"><?= esc($peringkat) ?></th>
            <?php if (! $beregu) : ?>
                <?php if ($adaBib) : ?><th width="14mm"><?= esc(Istilah::laporan('bib')) ?></th><?php endif ?>
                <th width="46mm" class="lentur">Nama atlet</th>
                <?php if ($adaYr) : ?><th width="<?= BukuHasil::lebarKolom($tahun, 9) ?>mm"><?= esc($tahun) ?></th><?php endif ?>
            <?php endif ?>
            <th class="lentur"><?= esc(Istilah::laporan('sekolah')) ?></th>
            <th width="<?= BukuHasil::lebarKolom($prestasi, 18) ?>mm"><?= esc($prestasi) ?></th>
            <?php if ($adaRekor) : ?><th width="9mm"></th><?php endif ?>
            <?php if ($tanda) : ?><th width="7mm"></th><?php endif ?>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($baris as $r) : ?>
            <tr<?= $r['juara'] ? ' class="juara"' : '' ?> data-baris="<?= esc($r['kunci'], 'attr') ?>">
                <td><?= $r['pl'] ?? '--' ?></td>
                <?php if (! $beregu) : ?>
                    <?php if ($adaBib) : ?><td><?= esc($r['bib']) ?></td><?php endif ?>
                    <td class="lentur"><?= esc($r['nama']) ?></td>
                    <?php if ($adaYr) : ?><td><?= esc($r['yr']) ?></td><?php endif ?>
                    <td class="lentur"><?= esc($r['sekolah']) ?></td>
                <?php else : ?>
                    <td class="lentur"><?= esc($r['nama']) ?></td>
                <?php endif ?>
                <td><?= esc($r['prestasi']) ?></td>
                <?php if ($adaRekor) : ?><td data-rekor><?= esc($r['rekor']) ?></td><?php endif ?>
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
