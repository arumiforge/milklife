<?php
/**
 * Trilomba utuh satu tabel di Buku Hasil (F17-21, K346): satu baris per
 * atlet urut peringkat, berisi Peringkat, BIB, Nama atlet, Tahun lahir (YR),
 * Sekolah, lalu prestasi dan poin tiap komponen (judul komponen di atas dua
 * kolomnya), total poin, dan CR. Komponen tanpa prestasi ditulis "--" dengan
 * 0 poin (K143). BIB dan YR yang kosong di semua baris tidak ditampilkan.
 *
 * @var array<string, mixed> $b satu babak `BukuHasil::data()['event'][…]['babak']` bertata `multi` dan `satu_tabel`
 */

use App\Libraries\Hasil\BukuHasil;
use App\Libraries\Istilah;

$baris     = $b['baris'];
$komponen  = $b['kolom_komponen'];
$peringkat = Istilah::laporan('peringkat');
$tahun     = Istilah::laporan('tahun_lahir');
$poin      = Istilah::laporan('poin');
$adaBib    = array_filter(array_column($baris, 'bib'), static fn (string $v): bool => $v !== '') !== [];
$adaYr     = array_filter(array_column($baris, 'yr'), static fn (string $v): bool => $v !== '') !== [];
$adaRekor  = array_filter(array_column($baris, 'rekor')) !== [];
$atas      = 'rowspan="2"';
?>
<table class="hasil trilomba" data-tabel-trilomba>
    <thead>
        <tr>
            <th <?= $atas ?> width="<?= BukuHasil::lebarKolom($peringkat, 9) ?>mm"><?= esc($peringkat) ?></th>
            <?php if ($adaBib) : ?><th <?= $atas ?> width="11mm"><?= esc(Istilah::laporan('bib')) ?></th><?php endif ?>
            <th <?= $atas ?> width="36mm" class="lentur">Nama atlet</th>
            <?php if ($adaYr) : ?><th <?= $atas ?> width="<?= BukuHasil::lebarKolom($tahun, 7) ?>mm"><?= esc($tahun) ?></th><?php endif ?>
            <th <?= $atas ?> class="lentur"><?= esc(Istilah::laporan('sekolah')) ?></th>
            <?php foreach ($komponen as $k) : ?>
                <th colspan="2" class="komponen" data-judul-komponen><?= esc($k['nama']) ?></th>
            <?php endforeach ?>
            <th <?= $atas ?> width="<?= BukuHasil::lebarKolom('Total', 12) ?>mm">Total</th>
            <?php if ($adaRekor) : ?><th <?= $atas ?> width="9mm"></th><?php endif ?>
        </tr>
        <tr>
            <?php foreach ($komponen as $k) : ?>
                <th width="<?= BukuHasil::lebarKolom($k['label'], 14) ?>mm"><?= esc($k['label']) ?></th>
                <th width="<?= BukuHasil::lebarKolom($poin, 10) ?>mm"><?= esc($poin) ?></th>
            <?php endforeach ?>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($baris as $r) : ?>
            <tr<?= $r['juara'] ? ' class="juara"' : '' ?> data-baris="<?= esc($r['kunci'], 'attr') ?>">
                <td><?= $r['pl'] ?? '--' ?></td>
                <?php if ($adaBib) : ?><td><?= esc($r['bib']) ?></td><?php endif ?>
                <td class="lentur"><?= esc($r['nama']) ?></td>
                <?php if ($adaYr) : ?><td><?= esc($r['yr']) ?></td><?php endif ?>
                <td class="lentur"><?= esc($r['sekolah']) ?></td>
                <?php foreach (array_keys($komponen) as $i) : ?>
                    <?php $k = $r['rincian_kolom'][$i] ?? ['nilai' => '--', 'poin' => 0]; ?>
                    <td data-komponen-nilai><?= esc($k['nilai']) ?></td>
                    <td data-komponen-poin><?= $k['poin'] ?></td>
                <?php endforeach ?>
                <td data-total><?= esc($r['prestasi']) ?></td>
                <?php if ($adaRekor) : ?><td data-rekor><?= esc($r['rekor']) ?></td><?php endif ?>
            </tr>
        <?php endforeach ?>
    </tbody>
</table>
