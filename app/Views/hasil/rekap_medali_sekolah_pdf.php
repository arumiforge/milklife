<?php
/**
 * Rekap perolehan medali per sekolah untuk mPDF (F17-56, K385), A4 atau F4
 * tegak, dari `App\Libraries\Hasil\UnduhanRekapMedaliSekolah`. Gaya mono
 * resmi PDF hari lomba (K298): kepala "REKAP PEROLEHAN MEDALI" dengan nama
 * kelompok, satu kelompok per halaman. Ringkasan: semua sekolah urut
 * klasemen (Per., Sekolah, Juara I–III, Jumlah, Poin bila metode Poin).
 * Lengkap: setelah ringkasan, satu tabel atlet per sekolah bermedali (No,
 * Nomor lomba, BIB, Nama, Prestasi, Juara); kolom yang kosong di semua baris
 * dibuang. Dokumen tidak menyebut keadaan terbit (seperti K381).
 *
 * @var list<array<string, mixed>> $kelompok `RekapMedaliSekolah::data()`
 * @var bool                       $lengkap  dengan daftar atlet
 */

use App\Libraries\HariLomba\PdfHariLomba;
use App\Libraries\Hasil\RekapJuara;
use App\Libraries\Hasil\RekapMedaliSekolah;
use App\Libraries\Hasil\UnduhanRekapMedaliSekolah;

$kolomAtlet = UnduhanRekapMedaliSekolah::kolomAtlet();
$lebarAtlet = ['no' => '10mm', 'bib' => '16mm', 'prestasi' => '30mm', 'juara' => '15mm'];
$isiAtlet   = static fn (array $a, string $kunci): mixed => match ($kunci) {
    'nomor'    => UnduhanRekapMedaliSekolah::judulNomor($a, 'laporan'),
    'prestasi' => RekapJuara::teksPrestasi($a, 'laporan'),
    default    => $a[$kunci] ?? null,
};
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<?= PdfHariLomba::gaya(9.5) ?>
</head>
<body>
<?php if ($kelompok === []) : ?>
    <?= PdfHariLomba::kepala('REKAP PEROLEHAN MEDALI') ?>
    <p class="kosong">Belum ada sekolah peserta.</p>
<?php endif ?>
<?php foreach ($kelompok as $ke => $k) : ?>
    <?php $kolom = UnduhanRekapMedaliSekolah::kolomRingkasan($k['poin']); ?>
    <?= PdfHariLomba::kepala('REKAP PEROLEHAN MEDALI', RekapJuara::judul($k, 'laporan'), $ke) ?>
    <p class="keterangan">Perolehan medali tiap sekolah dari babak Final semua nomor lomba, diurutkan seperti klasemen.</p>
    <?php if ($k['sekolah'] === []) : ?>
        <p class="kosong">Belum ada sekolah peserta.</p>
    <?php else : ?>
        <table class="data">
            <thead>
                <tr>
                    <th width="<?= max(12, mb_strlen($kolom['peringkat']) * 2 + 3) ?>mm"><?= esc($kolom['peringkat']) ?></th>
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
                    <tr>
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
        <?php if ($lengkap) : ?>
            <?php foreach (RekapMedaliSekolah::bermedali($k['sekolah']) as $s) : ?>
                <?php $tampil = PdfHariLomba::kolomTerisi($kolomAtlet, $s['atlet'], $isiAtlet); ?>
                <h2><?= (int) $s['peringkat'] ?>. <?= esc($s['sekolah']) ?></h2>
                <p class="kecil"><?= esc($kolom['emas'] . ' ' . $s['emas'] . ', ' . $kolom['perak'] . ' ' . $s['perak'] . ', ' . $kolom['perunggu'] . ' ' . $s['perunggu'] . ', jumlah ' . $s['jumlah'] . (isset($kolom['poin']) ? ', ' . mb_strtolower($kolom['poin']) . ' ' . $s['poin'] : '')) ?></p>
                <table class="data">
                    <thead>
                        <tr>
                            <?php foreach ($tampil as $kunci => $judul) : ?>
                                <th<?= isset($lebarAtlet[$kunci]) ? ' width="' . $lebarAtlet[$kunci] . '"' : '' ?><?= in_array($kunci, ['no', 'juara'], true) ? ' class="tengah"' : '' ?>><?= esc($judul) ?></th>
                            <?php endforeach ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($s['atlet'] as $a) : ?>
                            <tr<?= $a['juara'] === 1 ? ' class="juara"' : '' ?>>
                                <?php foreach (array_keys($tampil) as $kunci) : ?>
                                    <td<?= in_array($kunci, ['no', 'juara'], true) ? ' class="tengah"' : '' ?>><?= esc((string) $isiAtlet($a, $kunci)) ?></td>
                                <?php endforeach ?>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            <?php endforeach ?>
        <?php endif ?>
    <?php endif ?>
<?php endforeach ?>
</body>
</html>
