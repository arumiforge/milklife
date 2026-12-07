<?php
/**
 * Perolehan medali per KU di penutup Buku Hasil (F15-15, K294 butir 3):
 * sekolah, Emas, Perak, Perunggu, Total; urutan juknis (emas, lalu perak,
 * lalu perunggu; masih sama = peringkat bersama). Hanya Final yang tercetak
 * di buku ini.
 *
 * @var list<array{label: string, baris: list<array<string, mixed>>}> $medali `BukuHasil::data()['medali']`
 */

use App\Libraries\Istilah;
?>
<div data-medali>
<?php foreach ($medali as $ku) : ?>
    <h4 class="gabungan"><?= esc($ku['label']) ?></h4>
    <table class="hasil" data-medali-ku="<?= esc($ku['label'], 'attr') ?>">
        <thead>
            <tr>
                <th width="21mm"><?= esc(Istilah::laporan('peringkat')) ?></th>
                <th><?= esc(Istilah::laporan('sekolah')) ?></th>
                <th width="18mm" class="kanan"><?= esc(Istilah::laporan('emas')) ?></th>
                <th width="18mm" class="kanan"><?= esc(Istilah::laporan('perak')) ?></th>
                <th width="20mm" class="kanan"><?= esc(Istilah::laporan('perunggu')) ?></th>
                <th width="16mm" class="kanan">Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($ku['baris'] as $r) : ?>
                <tr>
                    <td><?= $r['peringkat'] ?></td>
                    <td><?= esc($r['sekolah']) ?></td>
                    <td class="kanan"><?= $r['emas'] ?></td>
                    <td class="kanan"><?= $r['perak'] ?></td>
                    <td class="kanan"><?= $r['perunggu'] ?></td>
                    <td class="kanan"><?= $r['jumlah'] ?></td>
                </tr>
            <?php endforeach ?>
        </tbody>
    </table>
<?php endforeach ?>
<?php if ($medali === []) : ?>
    <p>Belum ada juara dari Final yang terbit.</p>
<?php endif ?>
</div>
