<?php
/**
 * Klasemen sekolah untuk mPDF (F8-05), A4 atau F4 tegak, satu tabel per
 * klasemen kelompok umur (`App\Libraries\Hasil\UnduhanKlasemen`). Gaya mono
 * resmi (F15-26, K298): kepala rata tengah "KLASEMEN SEKOLAH", kaki seperti
 * Buku Hasil, judul kolom bergaris titik, tanpa garis sel dan warna; juara
 * umum cukup ditebalkan.
 *
 * @var array<string, array<string, mixed>> $klasemen   `Klasemen::hitung()`
 * @var bool                                $publik     hanya nomor terbit
 * @var string                              $keterangan `Klasemen::teksSusunan()` dan `Klasemen::keterangan()`
 * @var bool                                $poin       kolom poin, hanya metode Poin (F17-16, K342)
 */

use App\Libraries\HariLomba\PdfHariLomba;
use App\Libraries\Istilah;

// Judul kolom dan juara umum memakai label laporan Pengaturan > Istilah (F15-13);
// "Per." dan "Juara I–III" tetap selama labelnya paket Indonesia.
$poin ??= false;
$judul = [
    'peringkat' => Istilah::atau('peringkat', 'Per.', 'laporan'),
    'emas'      => Istilah::atau('emas', 'Juara I', 'laporan'),
    'perak'     => Istilah::atau('perak', 'Juara II', 'laporan'),
    'perunggu'  => Istilah::atau('perunggu', 'Juara III', 'laporan'),
];
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<?= PdfHariLomba::gaya(9.5) ?>
</head>
<body>
<?= PdfHariLomba::kepala(App\Libraries\Hasil\Klasemen::adaSementara($klasemen) ? 'KLASEMEN SEMENTARA' : 'KLASEMEN SEKOLAH', Istilah::laporan('juara_umum') . ' per kelompok umur') ?>
<p class="keterangan"><?= esc($keterangan) ?> Dihitung dari babak Final<?= $publik ? ' nomor yang hasilnya sudah diterbitkan' : ' semua nomor, termasuk yang belum diterbitkan' ?>.</p>
<?php if ($klasemen === []) : ?>
    <p class="kosong">Belum ada juara.</p>
<?php endif ?>
<?php foreach ($klasemen as $jenjang) : ?>
    <h2><?= esc(Istilah::kelompokUmur($jenjang['label'], 'laporan')) ?></h2>
    <?php if (! empty($jenjang['sementara'])) : ?><p class="keterangan" data-klasemen-sementara><?= esc(App\Libraries\Hasil\Klasemen::teksSementara($jenjang, 'laporan')) ?></p><?php endif ?>
    <table class="data">
        <thead>
            <tr>
                <th width="<?= max(12, mb_strlen($judul['peringkat']) * 2 + 3) ?>mm"><?= esc($judul['peringkat']) ?></th>
                <th><?= esc(Istilah::laporan('sekolah')) ?></th>
                <th width="<?= max(20, (int) ceil(mb_strlen($judul['emas']) * 2.2 + 4)) ?>mm" class="tengah"><?= esc($judul['emas']) ?></th>
                <th width="<?= max(20, (int) ceil(mb_strlen($judul['perak']) * 2.2 + 4)) ?>mm" class="tengah"><?= esc($judul['perak']) ?></th>
                <th width="<?= max(20, (int) ceil(mb_strlen($judul['perunggu']) * 2.2 + 4)) ?>mm" class="tengah"><?= esc($judul['perunggu']) ?></th>
                <th width="18mm" class="tengah">Jumlah</th>
                <?php if ($poin) : ?><th width="18mm" class="tengah"><?= esc(Istilah::laporan('poin')) ?></th><?php endif ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($jenjang['baris'] as $b) : ?>
                <tr<?= $b['juara_umum'] !== null ? ' class="juara"' : '' ?>>
                    <td><?= $b['peringkat'] ?></td>
                    <td><?= esc($b['sekolah']) ?><?= $b['juara_umum'] !== null ? ' (' . esc(Istilah::laporan('juara_umum')) . ' ' . str_repeat('I', $b['juara_umum']) . ')' : '' ?></td>
                    <td class="tengah"><?= $b['emas'] ?></td>
                    <td class="tengah"><?= $b['perak'] ?></td>
                    <td class="tengah"><?= $b['perunggu'] ?></td>
                    <td class="tengah"><?= $b['jumlah'] ?></td>
                    <?php if ($poin) : ?><td class="tengah"><?= $b['poin'] ?></td><?php endif ?>
                </tr>
            <?php endforeach ?>
        </tbody>
    </table>
<?php endforeach ?>
</body>
</html>
