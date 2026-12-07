<?php
/**
 * Jadwal pertandingan satu hari untuk mPDF (F9-07), A4 atau F4 tegak
 * (`App\Libraries\Hasil\UnduhanJadwal`), berkepala "JADWAL PERTANDINGAN" dan
 * hari-tanggalnya, kanan logo; kaki nama acara dan "hal : 1/2" (F14-04,
 * K241, `PdfHariLomba::kepala()`). Kolom seperti `sumber/foto-acara/contohjadwal1.jpg`:
 * waktu, nomor, putra/putri, kelompok umur, babak; ditambah lokasi, dan kode
 * (F11-07, K240) bila ada baris hari itu yang punya kode.
 *
 * Baris judul sesi bernomor lintas hari (F13-04, K219), lalu baris urut jam:
 * babak, komponen Trilomba dengan kodenya (K221), serta UPP dan
 * ISHOMA (K220) tanpa ikon dan berwarna sendiri seperti Jadwal publik (K252):
 * UPP oranye muda dengan jam di sel Kode dan Waktu yang digabung, ISHOMA
 * hijau muda satu sel rata tengah selebar tabel dengan jam di bawahnya.
 *
 * Istilah (F15-13): judul kolom Putra/Putri dan KU, isi putra/putri,
 * kelompok umur, nama babak, dan "Heat n" memakai label laporan Pengaturan >
 * Istilah. "Kode" dan "Waktu" (jam jadwal, bukan prestasi) tetap.
 *
 * @var string                     $hari      "Rabu, 15 Juli 2026"
 * @var list<array<string, mixed>> $grup      `SesiLomba::kelompokkan(JadwalPertandingan::barisHari(…))`
 * @var bool                       $logo      logo persegi ada (`var:logo`)
 */

use App\Libraries\HariLomba\PdfHariLomba;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\SesiLomba;
use App\Libraries\Istilah;

$semuaBaris = array_merge([], ...array_column($grup, 'baris'));
$babakBaris = array_values(array_filter(array_map(JadwalPertandingan::babakBaris(...), $semuaBaris)));
$adaLokasi  = in_array(true, array_map(static fn (array $b): bool => ($b['lokasi'] ?? '') !== '', $babakBaris), true);
$adaAcara   = in_array(true, array_map(static fn (array $b): bool => ($b['nomor_acara'] ?? null) !== null, $semuaBaris), true);
$kolom      = 5 + ($adaLokasi ? 1 : 0) + ($adaAcara ? 1 : 0);
$i          = 0;
$heat       = Istilah::laporan('heat');
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    body { font-family: dejavusans; font-size: 10pt; color: #1b2433; }
    table.data { width: 100%; border-collapse: collapse; }
    table.data th { background: #021F7B; color: #ffffff; text-align: left; padding: 2mm; }
    table.data td { border-bottom: 0.2mm solid #B9C3D3; padding: 2.2mm 2mm; vertical-align: top; }
    tr.genap td { background: #F3F6FB; }
    .waktu { font-weight: bold; color: #C4461B; white-space: nowrap; }
    .tebal { font-weight: bold; }
    .kosong { color: #5B6475; text-align: center; padding: 6mm 0; }
    tr.sesi td { background: #E6EBF5; color: #021F7B; font-weight: bold; padding: 2mm; }
    .seri { color: #5B6475; font-size: 8pt; }
    tr.upp td { background-color: #FDF4F1; color: #963714; padding: 2.5mm 2mm; }
    tr.ishoma td { background-color: #ECFDF5; color: #065F46; padding: 2.5mm 2mm; text-align: center; }
    .catatan { color: #5B6475; font-size: 8pt; margin-top: 4mm; }
</style>
</head>
<body>
<?= PdfHariLomba::kepala('JADWAL PERTANDINGAN', $hari, $logo) ?>
<table class="data">
    <thead>
        <tr>
            <?php if ($adaAcara) : ?><th width="15mm">Kode</th><?php endif ?>
            <th width="22mm">Waktu</th>
            <th>Nomor</th>
            <th width="22mm"><?= esc(Istilah::laporan('putra') . '/' . Istilah::laporan('putri')) ?></th>
            <th width="22mm"><?= esc(Istilah::laporan('ku')) ?></th>
            <th>Babak</th>
            <?php if ($adaLokasi) : ?><th>Lokasi</th><?php endif ?>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($grup as $g) : ?>
            <?php if ($g['nama'] !== '') : ?>
                <tr class="sesi"><td colspan="<?= $kolom ?>"><?= esc(SesiLomba::judul($g)) ?></td></tr>
            <?php endif ?>
            <?php foreach ($g['baris'] as $r) : ?>
                <?php if ($r['jenis'] === 'upp') : ?>
                    <tr class="upp"><td<?= $adaAcara ? ' colspan="2"' : '' ?> class="tebal"><?= $r['jam'] === null ? '' : esc(jam_id($r['jam'])) ?></td><td colspan="<?= $kolom - ($adaAcara ? 2 : 1) ?>"><b><?= esc($r['butir']['judul']) ?></b><?php if ($r['butir']['isi'] !== '') : ?><br><?= esc($r['butir']['isi']) ?><?php endif ?></td></tr>
                    <?php continue ?>
                <?php endif ?>
                <?php if ($r['jenis'] === 'ishoma') : ?>
                    <tr class="ishoma"><td colspan="<?= $kolom ?>" align="center"><b><?= esc($r['butir']['judul']) ?></b><?php if ($r['jam'] !== null) : ?><br><b><?= esc(jam_id($r['jam'])) ?></b><?php endif ?><?php if ($r['butir']['isi'] !== '') : ?><br><?= esc($r['butir']['isi']) ?><?php endif ?></td></tr>
                    <?php continue ?>
                <?php endif ?>
                <?php $b = JadwalPertandingan::babakBaris($r); ?>
                <?php if ($b === null) : ?><?php continue ?><?php endif ?>
                <tr<?= $i++ % 2 === 1 ? ' class="genap"' : '' ?>>
                    <?php if ($adaAcara) : ?><td class="tebal"><?= $r['nomor_acara'] ?? '–' ?></td><?php endif ?>
                    <td class="waktu"><?= $r['jam'] === null ? '–' : esc(jam_id($r['jam'])) ?></td>
                    <td class="tebal"><?= esc($r['jenis'] === 'komponen' ? $r['butir']['judul'] : $b['nomor']) ?></td>
                    <td><?= esc(in_array($b['kategori'] ?? '', ['putra', 'putri', 'mix'], true) ? Istilah::atau((string) $b['kategori'], (string) $b['jenis_kelamin'], 'laporan') : $b['jenis_kelamin']) ?></td>
                    <td><?= esc(Istilah::kelompokUmur((string) $b['kelompok_umur'], 'laporan')) ?></td>
                    <td><?= esc(Istilah::babak((string) $b['babak'], 'laporan')) ?><?php if (count($b['jam_seri'] ?? []) > 1) : ?><br><span class="seri"><?= esc(implode(' · ', array_map(static fn (array $s): string => $heat . ' ' . $s['seri'] . ' ' . ($s['jam'] === null ? '–' : SesiLomba::tulisJam($s['jam'])), JadwalPertandingan::daftarSeri($b)))) ?></span><?php endif ?></td>
                    <?php if ($adaLokasi) : ?><td><?= esc($b['lokasi']) ?></td><?php endif ?>
                </tr>
            <?php endforeach ?>
        <?php endforeach ?>
        <?php if ($semuaBaris === []) : ?>
            <tr><td colspan="<?= $kolom ?>" class="kosong">Belum ada babak di hari ini.</td></tr>
        <?php endif ?>
    </tbody>
</table>
<div class="catatan">Jam bisa bergeser mengikuti jalannya lomba. Jadwal terbaru ada di halaman Jadwal situs pendaftaran.</div>
</body>
</html>
