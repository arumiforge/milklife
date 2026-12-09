<?php
/**
 * Daftar heat dan lintasan (*start list*) untuk mPDF (F9-08), A4 atau F4
 * tegak (`App\Libraries\Hasil\UnduhanSeri`). Gaya mono resmi (F15-26, K298):
 * kepala rata tengah "HEAT DAN LINTASAN" (atau "DAFTAR START") dan judulnya,
 * kaki seperti Buku Hasil, judul kolom bergaris titik, tanpa garis sel dan
 * warna. Tiap babak satu bagian, tiap seri satu tabel: lintasan (atau
 * urutan), BIB (K248), nama, sekolah, dan prestasi; kolom yang kosong di
 * semua heat babak itu tidak ditampilkan. Kode (F11-07, K240) di depan judul
 * babak.
 *
 * Cara start (F15-11, K272): start bersama per kelompok (judul "Kelompok n",
 * atau "Urutan start" bila satu daftar); lapangan satu daftar "Urutan
 * tampil". Babak berperingkat gabungan diberi catatan.
 *
 * Istilah (F15-13): judul kolom (Lint./Urut, BIB, Sekolah, Prestasi), judul
 * heat atau kelompok, nama nomor, kelompok umur, dan nama babak memakai
 * label laporan Pengaturan > Istilah.
 *
 * @var string                     $dokumen judul kepala, `UnduhanSeri::HEAT` atau `LEMBAR_JURI`
 * @var string                     $judul   nomor, babak, atau hari
 * @var list<array<string, mixed>> $daftar  `SeriLintasan::untukUnduhan()`
 * @var bool|null                  $kodeAcak tulis kode acak tiap babak (daftar heat, bukan lembar juri; F17-03)
 */

use App\Libraries\HariLomba\PdfHariLomba;
use App\Libraries\Hasil\CaraStart;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\UnduhanSeri;
use App\Libraries\Istilah;

$lap = static fn (string $kunci): string => Istilah::laporan($kunci);
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<?= PdfHariLomba::gaya(9.5) ?>
<style>
    table.data { page-break-inside: avoid; margin-top: 1mm; }
    table.data td.babak { padding: 4mm 0 0; font-weight: bold; }
    table.data td.info { padding: 0.5mm 0 0; }
    table.data td.heat { padding: 2mm 0 0.5mm; font-weight: bold; }
</style>
</head>
<body>
<?= PdfHariLomba::kepala($dokumen, $judul) ?>

<?php if ($daftar === []) : ?>
    <p class="kosong">Belum ada babak yang dibagi ke <?= esc(mb_strtolower($lap('heat'))) ?>.</p>
<?php endif ?>

<?php foreach ($daftar as $d) : ?>
    <?php
    $b        = $d['babak'];
    $nomor    = Istilah::nomor($b['nomor'], 'laporan');
    $cara     = $b['aturan']['cara_start'];
    $kolom    = $b['kolom'];
    $jadwal   = UnduhanSeri::jadwal($b);
    $lolos    = $d['lolos'];
    $beregu   = $b['nomor']['jenis'] === 'beregu';
    $pertama  = true;
    // Kolom yang kosong di semua heat babak ini tidak ditampilkan (K298).
    $tampil = PdfHariLomba::kolomTerisi([
        'lintasan'      => [CaraStart::singkat($kolom['tempat'], 'laporan'), '14mm'],
        'nomor_dada'    => [$lap('bib'), '16mm'],
        'nama'          => [$beregu ? 'Regu' : 'Nama', $beregu ? '' : '58mm'],
        'sekolah'       => [$lap('sekolah'), ''],
        'prestasi_teks' => [$lap('prestasi'), '26mm'],
    ], array_merge([], ...array_values($d['seri'])), null, ['nama']);
    if ($beregu) {
        unset($tampil['nomor_dada']);
    }
    $lebar = count($tampil);
    ?>
    <?php foreach ($d['seri'] as $seri => $peserta) : ?>
        <?php // Judul babak dan heat di dalam tabel heat, supaya tidak tertinggal sendirian di dasar halaman. ?>
        <table class="data">
            <tbody>
                <?php if ($pertama) : ?>
                    <tr><td class="babak" colspan="<?= $lebar ?>"><?= esc(JadwalPertandingan::awalanAcara($b['nomor_acara'] ?? null)) ?><?= esc($nomor['nama']) ?> – <?= esc($nomor['kelompok_umur']) ?> · <?= esc(Istilah::babak($b['nama'], 'laporan')) ?></td></tr>
                    <tr><td class="info" colspan="<?= $lebar ?>">
                        <?= $jadwal === '' ? 'Jadwal menyusul' : esc($jadwal) ?>
                        <?php if ($lolos !== '') : ?> · <?= esc(ucfirst($lolos)) ?><?php endif ?>
                        <?php if ($cara !== null && $cara !== CaraStart::LINTASAN) : ?> · <?= esc(CaraStart::LABEL[$cara]) ?>, tanpa lintasan<?php endif ?>
                        <?php if ($b['peringkat_gabungan'] && App\Libraries\Hasil\DokumenHasil::teksGabungan()) : ?> · Peringkat gabungan semua <?= esc(mb_strtolower(CaraStart::label((string) $kolom['seri'], 'laporan'))) ?><?php endif ?>
                        <?php if (($kodeAcak ?? false) && ($b['kode_acak'] ?? null) !== null) : ?> · Kode acak <?= esc($b['kode_acak']) ?><?php endif ?>
                        <?php if (! $b['dikunci']) : ?> · <b>Belum dikunci, bisa berubah</b><?php endif ?>
                    </td></tr>
                <?php endif ?>
                <?php $pertama = false ?>
                <tr><td class="heat" colspan="<?= $lebar ?>"><?= esc(CaraStart::judulSeri($cara, $kolom, $seri, 'laporan')) ?> (<?= count($peserta) ?> <?= $beregu ? 'regu' : 'atlet' ?>)</td></tr>
                <tr>
                    <?php foreach ($tampil as [$teks, $mm]) : ?>
                        <th<?= $mm === '' ? '' : ' width="' . $mm . '"' ?>><?= esc($teks) ?></th>
                    <?php endforeach ?>
                </tr>
                <?php foreach ($peserta as $p) : ?>
                    <tr>
                        <?php foreach (array_keys($tampil) as $k) : ?>
                            <?php if ($k === 'nama') : ?>
                                <?php $anggota = HasilLomba::teksAnggota($p); ?>
                                <td><?= esc($p['nama']) ?><?php if ($anggota !== '') : ?><br><span class="kecil"><?= esc($anggota) ?></span><?php endif ?></td>
                            <?php else : ?>
                                <td<?= $k === 'lintasan' || $k === 'nomor_dada' ? ' class="tebal"' : '' ?>><?= esc((string) ($p[$k] ?? '')) ?></td>
                            <?php endif ?>
                        <?php endforeach ?>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    <?php endforeach ?>
<?php endforeach ?>
</body>
</html>
