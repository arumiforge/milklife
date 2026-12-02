<?php
/**
 * PDF daftar ulang untuk mPDF (F12-01), A4 mendatar
 * (`App\Libraries\HariLomba\DaftarUlangPdf`): rekap per sekolah, rekap per
 * atlet, atau daftar hadir pengambilan BIB dengan kolom tanda tangan.
 *
 * @var string                     $jenis      sekolah | atlet | hadir
 * @var string                     $judul
 * @var list<array<string, mixed>> $baris      `RekapDaftarUlang::barisEkspor()`
 * @var string                     $keterangan saringan yang dipakai, boleh kosong
 * @var string                     $namaAcara
 * @var string                     $seriTahun
 * @var bool                       $logo       logo persegi ada (`var:logo`)
 * @var string                     $dicetak    waktu cetak
 */

$kolom = [
    'sekolah' => ['No' => '8mm', 'Sekolah' => '', 'NPSN' => '20mm', 'ID Pendaftaran' => '30mm', 'Kabupaten' => '28mm', 'Atlet' => '12mm', 'Ikut' => '12mm', 'Tidak ikut' => '14mm', 'Belum' => '13mm', 'BIB diambil' => '38mm', 'Pengambil' => '32mm'],
    'atlet'   => ['No' => '8mm', 'BIB' => '13mm', 'Nama' => '', 'KU' => '16mm', 'Putra/Putri' => '17mm', 'Nomor lomba' => '58mm', 'Sekolah' => '52mm', 'Verifikasi' => '26mm', 'BIB sekolah' => '18mm'],
    'hadir'   => ['No' => '8mm', 'Sekolah' => '', 'NPSN' => '20mm', 'ID Pendaftaran' => '29mm', 'Atlet' => '12mm', 'Nama pengambil' => '50mm', 'Waktu' => '30mm', 'Tanda tangan' => '40mm'],
][$jenis] ?? [];
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    body { font-family: dejavusans; font-size: 8.5pt; color: #1b2433; }
    .kepala td { vertical-align: middle; }
    .judul { text-align: center; color: #021F7B; }
    .nama-acara { font-size: 14pt; font-weight: bold; }
    .seri-tahun { font-size: 10pt; font-weight: bold; color: #1b2433; }
    h1 { font-size: 13pt; color: #021F7B; margin: 4mm 0 1mm; }
    .keterangan { color: #5B6475; margin-bottom: 3mm; }
    table.data { width: 100%; border-collapse: collapse; }
    table.data th { background: #021F7B; color: #ffffff; text-align: left; padding: 1.5mm; }
    table.data td { border: 0.2mm solid #B9C3D3; padding: 1.5mm; vertical-align: top; }
    table.hadir td { padding: 4mm 1.5mm; }
    .tengah { text-align: center; }
    .bib { font-weight: bold; white-space: nowrap; }
    .sudah { color: #166534; font-weight: bold; }
    .tidak { color: #991B1B; font-weight: bold; }
    .kosong { color: #5B6475; text-align: center; padding: 8mm 0; }
</style>
</head>
<body>
<table class="kepala" width="100%">
    <tr>
        <td width="20mm"><?php if ($logo) : ?><img src="var:logo" height="16mm"><?php endif ?></td>
        <td class="judul">
            <div class="nama-acara"><?= esc($namaAcara) ?></div>
            <?php if ($seriTahun !== '') : ?><div class="seri-tahun"><?= esc($seriTahun) ?></div><?php endif ?>
        </td>
        <td width="20mm"></td>
    </tr>
</table>
<h1><?= esc($judul) ?></h1>
<div class="keterangan">
    <?= count($baris) ?> <?= $jenis === 'atlet' ? 'atlet' : 'sekolah' ?> dari pendaftaran Lunas<?= $keterangan !== '' ? ' · ' . esc($keterangan) : '' ?>. Dicetak <?= esc($dicetak) ?>.
</div>
<table class="data<?= $jenis === 'hadir' ? ' hadir' : '' ?>">
    <thead>
        <tr>
            <?php foreach ($kolom as $label => $lebar) : ?>
                <th<?= $lebar !== '' ? ' width="' . $lebar . '"' : '' ?>><?= esc($label) ?></th>
            <?php endforeach ?>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($baris as $i => $b) : ?>
            <tr>
                <td class="tengah"><?= $i + 1 ?></td>
                <?php if ($jenis === 'sekolah') : ?>
                    <td><?= esc($b['nama_sekolah']) ?></td>
                    <td><?= esc($b['npsn']) ?></td>
                    <td><?= esc($b['id_pendaftaran']) ?></td>
                    <td><?= esc($b['kabupaten']) ?></td>
                    <td class="tengah"><?= (int) $b['jumlah_atlet'] ?></td>
                    <td class="tengah"><?= (int) $b['jumlah_ikut'] ?></td>
                    <td class="tengah"><?= (int) $b['jumlah_tidak'] ?></td>
                    <td class="tengah"><?= (int) $b['jumlah_belum'] ?></td>
                    <td><?= $b['bib_diambil_pada'] !== '' ? '<span class="sudah">' . esc($b['bib_diambil_pada']) . '</span>' : 'Belum' ?></td>
                    <td><?= esc($b['nama_pengambil']) ?></td>
                <?php elseif ($jenis === 'atlet') : ?>
                    <td class="bib"><?= esc($b['nomor_dada']) ?></td>
                    <td><?= esc($b['nama']) ?></td>
                    <td><?= esc($b['kelompok_umur']) ?></td>
                    <td><?= esc($b['jenis_kelamin']) ?></td>
                    <td><?= esc($b['nomor_lomba']) ?></td>
                    <td><?= esc($b['nama_sekolah']) ?></td>
                    <td class="<?= ['Ikut' => 'sudah', 'Tidak ikut' => 'tidak'][$b['keadaan']] ?? '' ?>"><?= esc($b['keadaan']) ?></td>
                    <td><?= str_starts_with((string) $b['status'], 'Sudah') ? 'Sudah' : 'Belum' ?></td>
                <?php else : ?>
                    <td><?= esc($b['nama_sekolah']) ?></td>
                    <td><?= esc($b['npsn']) ?></td>
                    <td><?= esc($b['id_pendaftaran']) ?></td>
                    <td class="tengah"><?= (int) $b['jumlah_atlet'] ?></td>
                    <td><?= esc($b['nama_pengambil']) ?></td>
                    <td><?= esc($b['bib_diambil_pada']) ?></td>
                    <td></td>
                <?php endif ?>
            </tr>
        <?php endforeach ?>
        <?php if ($baris === []) : ?>
            <tr><td colspan="<?= count($kolom) ?>" class="kosong">Tidak ada data yang cocok dengan saringan.</td></tr>
        <?php endif ?>
    </tbody>
</table>
</body>
</html>
