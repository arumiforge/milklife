<?php
/**
 * Isi PDF tabel data panel admin (A4 mendatar), diubah mPDF oleh
 * `App\Libraries\Panel\EksporPdf` (F12-08). CSS ditulis di sini karena mPDF
 * tidak memuat berkas tema; warnanya sama dengan rekap PDF.
 *
 * Tabel panjang ditulis per potongan (`$bagian`) karena mPDF menolak HTML
 * yang terlalu besar dalam satu kali tulis (pcre.backtrack_limit):
 * - `awal`: kepala dokumen, gaya, kepala acara, judul, dan keterangan;
 * - `tabel`: satu tabel berisi `$baris` dengan nomor mulai `$mulai + 1`;
 * - `semua`: keduanya sekaligus (untuk uji dan pratinjau).
 *
 * @var string                                              $bagian     'awal', 'tabel', atau 'semua'
 * @var int                                                 $mulai      nomor baris sebelum potongan ini
 * @var int                                                 $jumlah     jumlah semua baris
 * @var string                                              $judul      'Daftar Atlet'
 * @var array<string, array{judul: string, jenis: string}>  $kolom
 * @var list<array<string, mixed>>                          $baris
 * @var list<string>                                        $keterangan
 * @var string                                              $namaAcara  nama acara berhuruf besar
 * @var string                                              $seriTahun  'Seri 2 Tahun 2026'
 * @var bool                                                $logo       logo persegi ada (`var:logo`)
 */

$sel = static function (array $kolom, mixed $nilai): string {
    if ($nilai === null || $nilai === '') {
        return '<td></td>';
    }

    return match ($kolom['jenis']) {
        'rupiah' => '<td class="angka">' . esc(rupiah((int) $nilai)) . '</td>',
        'angka'  => is_numeric($nilai) ? '<td class="angka">' . number_format((float) $nilai, 0, ',', '.') . '</td>' : '<td class="angka">' . esc((string) $nilai) . '</td>',
        default  => '<td>' . esc(is_scalar($nilai) ? (string) $nilai : '') . '</td>',
    };
};
$bagian ??= 'semua';
$mulai  ??= 0;
$jumlah ??= count($baris);
?>
<?php if ($bagian !== 'tabel') : ?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    body { font-family: dejavusans; font-size: 8pt; color: #1b2433; }
    .kepala td { vertical-align: middle; }
    .judul { text-align: center; color: #021F7B; }
    .nama-acara { font-size: 15pt; font-weight: bold; }
    .seri-tahun { font-size: 10.5pt; font-weight: bold; color: #1b2433; }
    h1 { font-size: 12pt; color: #021F7B; margin: 4mm 0 1mm; }
    .keterangan { color: #5B6475; margin-bottom: 3mm; }
    table.data { width: 100%; border-collapse: collapse; }
    table.data th { background: #021F7B; color: #ffffff; text-align: left; padding: 1.2mm; }
    table.data td { border-bottom: 0.2mm solid #D6DEEA; padding: 1mm 1.2mm; vertical-align: top; }
    table.data .angka { text-align: right; white-space: nowrap; }
    table.data .no { text-align: right; color: #5B6475; }
    .kosong { color: #5B6475; text-align: center; padding: 8mm 0; }
</style>
</head>
<body>

<table class="kepala" width="100%">
    <tr>
        <td width="24mm"><?php if ($logo) : ?><img src="var:logo" height="18mm"><?php endif ?></td>
        <td class="judul">
            <div class="nama-acara"><?= esc($namaAcara) ?></div>
            <?php if ($seriTahun !== '') : ?><div class="seri-tahun"><?= esc($seriTahun) ?></div><?php endif ?>
        </td>
        <td width="24mm"></td>
    </tr>
</table>

<h1><?= esc($judul) ?></h1>
<div class="keterangan">
    <?php foreach ($keterangan as $teks) : ?><?= esc($teks) ?> · <?php endforeach ?>
    <?= $jumlah ?> baris · Dicetak <?= esc(tanggal_id(date('Y-m-d H:i:s'), true)) ?>
</div>

<?php if ($jumlah === 0) : ?>
    <div class="kosong">Tidak ada data yang cocok dengan saringan ini.</div>
<?php endif ?>
<?php endif ?>
<?php if ($bagian !== 'awal' && $baris !== []) : ?>
    <table class="data">
        <thead>
            <tr>
                <th class="no">No</th>
                <?php foreach ($kolom as $k) : ?>
                    <th<?= $k['jenis'] === 'teks' ? '' : ' class="angka"' ?>><?= esc($k['judul']) ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($baris as $no => $b) : ?>
                <tr>
                    <td class="no"><?= $mulai + $no + 1 ?></td>
                    <?php foreach ($kolom as $kunci => $k) : ?>
                        <?= $sel($k, $b[$kunci] ?? null) ?>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif ?>
<?php if ($bagian === 'semua') : ?>
</body>
</html>
<?php endif ?>
