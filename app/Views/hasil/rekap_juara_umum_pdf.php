<?php
/**
 * Rekap juara umum untuk mPDF (K405), A4 atau F4 tegak, dari
 * `App\Libraries\Hasil\UnduhanRekapJuaraUmum`. Gaya mono resmi PDF hari
 * lomba (K298): satu kepala "REKAP JUARA UMUM", lalu tiap klasemen berupa
 * judul dan tabel tiga besar (Juara umum, Sekolah, Juara I–III, Jumlah,
 * Poin bila metode Poin). Klasemen sementara diberi keterangan. Dokumen
 * tidak menyebut keadaan terbit (seperti K381).
 *
 * @var list<array<string, mixed>> $kelompok `RekapJuaraUmum::data()`
 */

use App\Libraries\HariLomba\PdfHariLomba;
use App\Libraries\Hasil\RekapJuara;
use App\Libraries\Hasil\UnduhanRekapJuaraUmum;

?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<?= PdfHariLomba::gaya(10) ?>
</head>
<body>
<?= PdfHariLomba::kepala('REKAP JUARA UMUM', count($kelompok) === 1 ? RekapJuara::judul($kelompok[0], 'laporan') : '') ?>
<p class="keterangan">Tiga sekolah teratas tiap klasemen dari babak Final semua nomor lomba, sama dengan klasemen sekolah.</p>
<?php if ($kelompok === []) : ?>
    <p class="kosong">Belum ada juara umum.</p>
<?php endif ?>
<?php foreach ($kelompok as $k) : ?>
    <?php $kolom = UnduhanRekapJuaraUmum::kolom($k['poin']); $sementara = UnduhanRekapJuaraUmum::teksSementara($k); ?>
    <?php if (count($kelompok) > 1) : ?><h2><?= esc(RekapJuara::judul($k, 'laporan')) ?><?= $k['sementara'] ? ' (sementara)' : '' ?></h2><?php endif ?>
    <?php if ($sementara !== '') : ?><p class="kecil"><?= esc($sementara) ?></p><?php endif ?>
    <?php if ($k['sekolah'] === []) : ?>
        <p>Belum ada juara.</p>
    <?php else : ?>
        <table class="data">
            <thead>
                <tr>
                    <th width="<?= max(16, (int) ceil(mb_strlen($kolom['peringkat']) * 2.2 + 3)) ?>mm"><?= esc($kolom['peringkat']) ?></th>
                    <th><?= esc($kolom['sekolah']) ?></th>
                    <?php foreach (['emas', 'perak', 'perunggu'] as $m) : ?>
                        <th width="<?= max(20, (int) ceil(mb_strlen($kolom[$m]) * 2.2 + 4)) ?>mm" class="tengah"><?= esc($kolom[$m]) ?></th>
                    <?php endforeach ?>
                    <th width="18mm" class="tengah"><?= esc($kolom['jumlah']) ?></th>
                    <?php if (isset($kolom['poin'])) : ?><th width="18mm" class="tengah"><?= esc($kolom['poin']) ?></th><?php endif ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($k['sekolah'] as $s) : ?>
                    <tr<?= $s['peringkat'] === 1 ? ' class="juara"' : '' ?>>
                        <td><?= (int) $s['peringkat'] ?></td>
                        <td><?= esc($s['sekolah']) ?></td>
                        <td class="tengah"><?= (int) $s['emas'] ?></td>
                        <td class="tengah"><?= (int) $s['perak'] ?></td>
                        <td class="tengah"><?= (int) $s['perunggu'] ?></td>
                        <td class="tengah"><?= (int) $s['jumlah'] ?></td>
                        <?php if (isset($kolom['poin'])) : ?><td class="tengah"><?= (int) $s['poin'] ?></td><?php endif ?>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    <?php endif ?>
<?php endforeach ?>
</body>
</html>
