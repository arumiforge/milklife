<?php
/**
 * Perolehan medali per KU di penutup Buku Hasil (F15-15, K294 butir 3):
 * sekolah, Emas, Perak, Perunggu, Total; urutan juknis (emas, lalu perak,
 * lalu perunggu; masih sama = peringkat bersama). Hanya Final yang tercetak
 * di buku ini. Angka rata kiri seperti tabel hasil (K295).
 *
 * Judul bagian (`$awal`) satu blok dengan KU pertama; tiap KU satu blok
 * dengan judulnya, utuh sampai `BukuHasil::BARIS_UTUH` baris.
 *
 * @var list<array{label: string, baris: list<array<string, mixed>>}> $medali `BukuHasil::data()['medali']`
 * @var string|null                                                   $awal   HTML judul bagian
 */

use App\Libraries\Hasil\BukuHasil;
use App\Libraries\Istilah;

$peringkat = Istilah::laporan('peringkat');
?>
<div data-medali>
<?php foreach ($medali as $i => $ku) : ?>
    <div<?= count($ku['baris']) <= BukuHasil::BARIS_UTUH ? ' class="utuh"' : '' ?>>
    <?= $i === 0 ? ($awal ?? '') : '' ?>
    <h4 class="gabungan"><?= esc($ku['label']) ?></h4>
    <table class="hasil" data-medali-ku="<?= esc($ku['label'], 'attr') ?>">
        <thead>
            <tr>
                <th width="<?= BukuHasil::lebarKolom($peringkat, 10) ?>mm"><?= esc($peringkat) ?></th>
                <th class="lentur"><?= esc(Istilah::laporan('sekolah')) ?></th>
                <th width="<?= BukuHasil::lebarKolom(Istilah::laporan('emas'), 14) ?>mm"><?= esc(Istilah::laporan('emas')) ?></th>
                <th width="<?= BukuHasil::lebarKolom(Istilah::laporan('perak'), 14) ?>mm"><?= esc(Istilah::laporan('perak')) ?></th>
                <th width="<?= BukuHasil::lebarKolom(Istilah::laporan('perunggu'), 14) ?>mm"><?= esc(Istilah::laporan('perunggu')) ?></th>
                <th width="14mm">Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($ku['baris'] as $r) : ?>
                <tr>
                    <td><?= $r['peringkat'] ?></td>
                    <td class="lentur"><?= esc($r['sekolah']) ?></td>
                    <td><?= $r['emas'] ?></td>
                    <td><?= $r['perak'] ?></td>
                    <td><?= $r['perunggu'] ?></td>
                    <td><?= $r['jumlah'] ?></td>
                </tr>
            <?php endforeach ?>
        </tbody>
    </table>
    </div>
<?php endforeach ?>
<?php if ($medali === []) : ?>
    <?= $awal ?? '' ?>
    <p>Belum ada juara dari Final yang terbit.</p>
<?php endif ?>
</div>
