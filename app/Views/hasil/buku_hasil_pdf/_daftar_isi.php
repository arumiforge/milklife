<?php
/**
 * Daftar isi Buku Hasil (F15-15, K294): satu baris per nomor dengan Hal.
 * halaman awalnya (dua lintasan, `BingkaiBuku::denganHal()`). Nomor tanpa
 * babak terbit ditulis "belum terbit" tanpa Hal.; babak yang belum terbit
 * disebut di samping nomornya. Lebar kolom Hal. tetap, jadi lintasan kedua
 * tidak menggeser halaman.
 *
 * @var list<array<string, mixed>> $event   `BukuHasil::data()['event']`
 * @var array<string, int>         $hal     kunci => halaman (kosong di lintasan pertama)
 * @var bool                       $medali  ada halaman perolehan medali
 * @var string|null                $tanggal buku satu hari
 */

use App\Libraries\Hasil\BukuHasil;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Istilah;
?>
<div data-daftar-isi>
<div class="kop-baris"><?= esc(BukuHasil::JUDUL_DAFTAR) ?></div>
<?php if ($tanggal !== null) : ?><div class="tengah"><?= esc(JadwalPertandingan::namaHari($tanggal)) ?></div><?php endif ?>
<p></p>
<table class="daftar">
    <?php foreach ($event as $e) : ?>
        <?php
        $catatan = $e['babak'] === [] ? BukuHasil::BELUM_TERBIT : ($e['belum'] === [] ? '' : implode(', ', $e['belum']) . ' ' . BukuHasil::BELUM_TERBIT);
        ?>
        <tr data-isi="<?= esc($e['kunci'], 'attr') ?>">
            <td width="22mm" style="white-space: nowrap;">Event <?= $e['no'] ?></td>
            <td><?= esc($e['judul']) ?><?php if ($catatan !== '') : ?> <span data-belum-terbit>(<?= esc($catatan) ?>)</span><?php endif ?></td>
            <td width="16mm" class="hal" data-hal><?= $e['babak'] === [] ? '' : ($hal[$e['kunci']] ?? '') ?></td>
        </tr>
    <?php endforeach ?>
    <?php if ($medali) : ?>
        <tr data-isi="<?= BukuHasil::KUNCI_MEDALI ?>">
            <td></td>
            <td><?= esc(Istilah::laporan('perolehan_medali')) ?></td>
            <td class="hal" data-hal><?= $hal[BukuHasil::KUNCI_MEDALI] ?? '' ?></td>
        </tr>
    <?php endif ?>
    <?php if ($event === []) : ?>
        <tr><td colspan="3">Belum ada nomor lomba yang dijadwalkan.</td></tr>
    <?php endif ?>
</table>
</div>
