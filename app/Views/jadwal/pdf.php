<?php
/**
 * Jadwal pertandingan satu hari untuk mPDF (F9-07), A4 atau F4 tegak
 * (`App\Libraries\Hasil\UnduhanJadwal`). Gaya mono resmi (F15-26, K298):
 * kepala rata tengah "JADWAL PERTANDINGAN" dan hari-tanggalnya, kaki seperti
 * Buku Hasil (`PdfHariLomba::kepala()`), judul kolom bergaris titik, tanpa
 * garis sel dan warna. Kolom seperti `sumber/foto-acara/contohjadwal1.jpg`:
 * kode, waktu, nomor, putra/putri, kelompok umur, babak, lokasi; kolom yang
 * kosong di semua baris tidak ditampilkan (`PdfHariLomba::kolomTerisi()`).
 *
 * Baris judul sesi bernomor lintas hari (F13-04, K219), lalu baris urut jam:
 * babak, komponen Trilomba dengan kodenya (K221), serta UPP (jam tebal,
 * judul tebal dan isinya) dan ISHOMA (rata tengah, tebal) di tempat jamnya,
 * judulnya label laporan Istilah kelompok Jadwal (`judul_laporan`, K321).
 *
 * Istilah (F15-13): judul kolom Putra/Putri dan KU, isi putra/putri,
 * kelompok umur, nama babak, dan "Heat n" memakai label laporan Pengaturan >
 * Istilah. "Kode" dan "Waktu" (jam jadwal, bukan prestasi) tetap.
 *
 * @var string                     $hari "Rabu, 15 Juli 2026"
 * @var list<array<string, mixed>> $grup `SesiLomba::kelompokkan(JadwalPertandingan::barisHari(…))`
 */

use App\Libraries\HariLomba\PdfHariLomba;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\SesiLomba;
use App\Libraries\Istilah;

$heat  = Istilah::laporan('heat');
$baris = [];

// Isi sel tiap baris babak dan komponen ("sesi-baris" => sel); UPP dan ISHOMA ditulis sendiri.
foreach ($grup as $gi => $g) {
    foreach ($g['baris'] as $ri => $r) {
        $b = in_array($r['jenis'], ['upp', 'ishoma'], true) ? null : JadwalPertandingan::babakBaris($r);

        if ($b === null) {
            continue;
        }

        $baris[$gi . '-' . $ri] = [
            'kode'     => (string) ($r['nomor_acara'] ?? ''),
            'waktu'    => ($r['jam'] ?? null) === null ? '' : jam_id($r['jam']),
            'nomor'    => (string) ($r['jenis'] === 'komponen' ? $r['butir']['judul'] : $b['nomor']),
            'kategori' => (string) (in_array($b['kategori'] ?? '', ['putra', 'putri', 'mix'], true) ? Istilah::atau((string) $b['kategori'], (string) $b['jenis_kelamin'], 'laporan') : $b['jenis_kelamin']),
            'ku'       => Istilah::kelompokUmur((string) $b['kelompok_umur'], 'laporan'),
            'babak'    => Istilah::babak((string) $b['babak'], 'laporan'),
            'heat'     => count($b['jam_seri'] ?? []) > 1 ? implode(' · ', array_map(static fn (array $s): string => $heat . ' ' . $s['seri'] . ' ' . ($s['jam'] === null ? '–' : SesiLomba::tulisJam($s['jam'])), JadwalPertandingan::daftarSeri($b))) : '',
            'lokasi'   => (string) ($b['lokasi'] ?? ''),
        ];
    }
}

$kolom = PdfHariLomba::kolomTerisi([
    'kode'     => ['Kode', '13mm'],
    'waktu'    => ['Waktu', '16mm'],
    'nomor'    => ['Nomor', ''],
    'kategori' => [Istilah::laporan('putra') . '/' . Istilah::laporan('putri'), '24mm'],
    'ku'       => [Istilah::laporan('ku'), '18mm'],
    'babak'    => ['Babak', ''],
    'lokasi'   => ['Lokasi', ''],
], array_values($baris), null, ['nomor', 'babak']);
// UPP: jam di sel Kode dan Waktu; tanpa keduanya jam ditulis di depan judul.
$jamUpp  = (int) isset($kolom['kode']) + (int) isset($kolom['waktu']);
$jumlah  = count($kolom);
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<?= PdfHariLomba::gaya(9.5) ?>
<style>
    table.data tr.sesi td { font-weight: bold; padding-top: 3mm; }
    table.data tr.upp td { padding-top: 2mm; padding-bottom: 2mm; }
    table.data tr.ishoma td { padding-top: 2mm; padding-bottom: 2mm; text-align: center; font-weight: bold; }
</style>
</head>
<body>
<?= PdfHariLomba::kepala('JADWAL PERTANDINGAN', $hari) ?>
<table class="data" data-jadwal-pdf>
    <thead>
        <tr>
            <?php foreach ($kolom as [$judul, $lebar]) : ?>
                <th<?= $lebar === '' ? '' : ' width="' . $lebar . '"' ?>><?= esc($judul) ?></th>
            <?php endforeach ?>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($grup as $gi => $g) : ?>
            <?php if ($g['nama'] !== '') : ?>
                <tr class="sesi"><td colspan="<?= $jumlah ?>"><?= esc(SesiLomba::judul($g)) ?></td></tr>
            <?php endif ?>
            <?php foreach ($g['baris'] as $ri => $r) : ?>
                <?php $jam = $r['jam'] === null ? '' : jam_id($r['jam']) ?>
                <?php if ($r['jenis'] === 'upp') : ?>
                    <tr class="upp">
                        <?php if ($jamUpp > 0) : ?><td<?= $jamUpp > 1 ? ' colspan="2"' : '' ?> class="tebal"><?= esc($jam) ?></td><?php endif ?>
                        <td colspan="<?= $jumlah - $jamUpp ?>"><b><?= $jamUpp === 0 && $jam !== '' ? esc($jam) . ' ' : '' ?><?= esc($r['butir']['judul_laporan'] ?? $r['butir']['judul']) ?></b><?php if ($r['butir']['isi'] !== '') : ?><br><?= esc($r['butir']['isi']) ?><?php endif ?></td>
                    </tr>
                    <?php continue ?>
                <?php endif ?>
                <?php if ($r['jenis'] === 'ishoma') : ?>
                    <tr class="ishoma"><td colspan="<?= $jumlah ?>" align="center"><?= esc($r['butir']['judul_laporan'] ?? $r['butir']['judul']) ?><?php if ($jam !== '') : ?><br><?= esc($jam) ?><?php endif ?><?php if ($r['butir']['isi'] !== '') : ?><br><span style="font-weight: normal;"><?= esc($r['butir']['isi']) ?></span><?php endif ?></td></tr>
                    <?php continue ?>
                <?php endif ?>
                <?php $isi = $baris[$gi . '-' . $ri] ?? null ?>
                <?php if ($isi === null) : ?><?php continue ?><?php endif ?>
                <tr>
                    <?php foreach (array_keys($kolom) as $k) : ?>
                        <?php if ($k === 'babak') : ?>
                            <td><?= esc($isi['babak']) ?><?php if ($isi['heat'] !== '') : ?><br><span class="kecil"><?= esc($isi['heat']) ?></span><?php endif ?></td>
                        <?php else : ?>
                            <td<?= in_array($k, ['kode', 'waktu', 'nomor'], true) ? ' class="tebal"' : '' ?>><?= esc($isi[$k]) ?></td>
                        <?php endif ?>
                    <?php endforeach ?>
                </tr>
            <?php endforeach ?>
        <?php endforeach ?>
        <?php if ($grup === [] || array_merge([], ...array_column($grup, 'baris')) === []) : ?>
            <tr><td colspan="<?= $jumlah ?>" class="kosong">Belum ada babak di hari ini.</td></tr>
        <?php endif ?>
    </tbody>
</table>
<div class="catatan">Jam bisa bergeser mengikuti jalannya lomba. Jadwal terbaru ada di halaman Jadwal situs pendaftaran.</div>
</body>
</html>
