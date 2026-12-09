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
 * @var string|null                $labelBelum sebutan babak yang tidak tercetak (Buku Lomba: "belum ada hasil", F17-32)
 * @var string|null                $tampilan   uraian pilihan tampilan (`TampilanHasil::uraian()`, F17-35)
 *
 * Buku Lomba (F17-32, K358): nomor membawa `hari`; tiap hari diawali baris
 * nama hari dengan Hal. halaman judul harinya.
 */

use App\Libraries\Hasil\BukuHasil;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Istilah;
?>
<div data-daftar-isi>
<div class="kop-baris"><?= esc(BukuHasil::JUDUL_DAFTAR) ?></div>
<?php if ($tanggal !== null) : ?><div class="tengah"><?= esc(JadwalPertandingan::namaHari($tanggal)) ?></div><?php endif ?>
<?php // Pilihan tampilan unduhan (F17-35, K361), misalnya "Final saja, gabungan saja". ?>
<?php if (($tampilan ?? '') !== '') : ?><div class="tengah" data-tampilan-buku><?= esc($tampilan) ?></div><?php endif ?>
<p></p>
<?php $labelBelum ??= BukuHasil::BELUM_TERBIT; $hariIni = null; ?>
<table class="daftar">
    <?php foreach ($event as $e) : ?>
        <?php if (isset($e['hari']) && $e['hari'] !== $hariIni) : ?>
            <?php $hariIni = $e['hari']; ?>
            <tr data-isi="<?= esc(BukuHasil::KUNCI_HARI . $e['hari'], 'attr') ?>" data-hari-daftar>
                <td colspan="2"><strong><?= esc(JadwalPertandingan::namaHari((string) $e['hari'])) ?></strong></td>
                <td width="16mm" class="hal" data-hal><?= $hal[BukuHasil::KUNCI_HARI . $e['hari']] ?? '' ?></td>
            </tr>
        <?php endif ?>
        <?php
        // Pilihan tampilan (F17-35): "final belum ada hasil", "belum berperingkat".
        $catatan = $e['babak'] === [] ? (string) ($e['keterangan'] ?? $labelBelum) : ($e['belum'] === [] ? '' : implode(', ', $e['belum']) . ' ' . $labelBelum);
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
