<?php
/**
 * Lembar juri satu babak untuk mPDF (F9-09; cara start F15-10, K272; lembar
 * resmi hemat kertas K286), A4 atau F4 tegak; Lompat Tinggi mendatar (K382)
 * (`LembarJuri::pdf()`).
 *
 * Hitam-putih, huruf Courier New (K290), garis tipis tanpa warna latar. Kepala
 * satu baris di setiap halaman: kode, nomor, KU, babak, jadwal, dan nomor
 * halaman. Tanpa logo, kaki, jumlah atlet, dan catatan: juri sudah tahu
 * tugasnya.
 *
 * - **Heat dan lintasan** (juga nomor yang cara startnya belum diatur): tiap
 *   heat satu tabel utuh; judul kolom hanya di tabel pertama. Kolom Lint.,
 *   BIB, Nama, Sekolah, Prestasi, Ket.
 * - **Start bersama**: satu lembar per kelompok (judul "Kelompok n" bila
 *   lebih dari satu): No, BIB, Nama, Sekolah, Tiba, Waktu, Ket.; tabel
 *   berlanjut ke halaman berikut dengan judul kolom diulang.
 * - **Lapangan**: satu daftar: Urut, BIB, Nama dan sekolah, percobaan 1..n
 *   dan Terbaik (nomor jarak dan komponen Trilomba jarak, F17-11; Terbaik
 *   berisi jaraknya, bukan poin) atau Prestasi, Ket.
 * - **Lompat Tinggi** (F17-49, K377), cara start apa pun: kolom pertama,
 *   BIB, Nama dan sekolah, lalu satu kelompok kolom per ketinggian
 *   (`jumlah_ketinggian` nomor, atau sebanyak ketinggian babak bila lebih):
 *   kepala berisi cm dari `babak.ketinggian` atau kosong untuk ditulis juri,
 *   di bawahnya `percobaan_ketinggian` kotak kosong; lalu Terbaik,
 *   Peringkat, dan Ket. Ketinggian yang tidak muat lebar kertas bersambung
 *   di tabel berikutnya ("Ketinggian 1–4", "Ketinggian 5–8"); Terbaik,
 *   Peringkat, dan Ket. hanya di tabel terakhir.
 *
 * Baris tanda tangan juri di akhir setiap lembar.
 *
 * Judul kolom (BIB, Sekolah, Lint./Urut, Waktu, Prestasi), kepala (nama
 * nomor, KU, babak), judul heat atau kelompok, dan kode Ket. memakai label
 * laporan Pengaturan > Istilah (F15-22, K273); "Lint." dan "Urut" tetap
 * selama labelnya paket Indonesia. Lebar kolom sempit mengikuti panjang
 * labelnya.
 *
 * @var string                                                                                       $kepala `LembarJuri::judulBabak(…, true)`
 * @var int|null                                                                                     $lebarIsi lebar isi kertas (mm), `LembarJuri::lebarIsi()`
 * @var array{babak: array<string, mixed>, seri: array<int, list<array<string, mixed>>>, lolos: string} $daftar satu butir `SeriLintasan::untukUnduhan()`
 */

use App\Libraries\Hasil\CaraStart;
use App\Libraries\Hasil\JenisHasil;
use App\Libraries\Hasil\LembarJuri;
use App\Libraries\Hasil\LompatTinggi;
use App\Libraries\Hasil\Percobaan;
use App\Libraries\Istilah;

$b        = $daftar['babak'];
$nomor    = $b['nomor'];
$cara     = $b['aturan']['cara_start'] ?? null;
$jenis    = (string) $nomor['jenis_hasil'];
$lintasan = $b['aturan']['lintasan'];
$beregu   = $nomor['jenis'] === 'beregu';
$satu     = LembarJuri::satuDaftar($b);
// Tata letak menurut cara start; yang belum diatur seperti Heat dan lintasan.
$tata     = $cara === CaraStart::BERSAMA || $cara === CaraStart::LAPANGAN ? $cara : CaraStart::LINTASAN;
// Kolom percobaan: nomor jarak dan komponen Trilomba jarak (F17-11).
$coba     = $tata === CaraStart::LAPANGAN && Percobaan::dipakai($nomor) ? Percobaan::jumlahUntuk($nomor) : 0;
$kJarak   = Percobaan::komponenJarak($nomor);
$nama     = $beregu ? 'Regu' : 'Nama';
$lap      = static fn (string $kunci): string => Istilah::laporan($kunci);
$sekolah  = $lap('sekolah');
$prestasi = $lap('prestasi');
$urut     = CaraStart::singkat('Urutan', 'laporan');
// Kolom percobaan menyempit bila banyak (sampai 10, K376) supaya muat A4 tegak.
$lebarCoba = match (true) {
    $coba > 8 => 10,
    $coba > 6 => 11,
    $coba > 4 => 13,
    default   => 16,
};
// Lebar kolom (mm) yang memuat judulnya: Courier New 9,5 pt tebal 2 mm per huruf.
$muat = static fn (string $judul, int $minimal): int => max($minimal, mb_strlen($judul) * 2 + 3);
$bib  = $beregu ? null : [$lap('bib'), $muat($lap('bib'), 14), true];
// Kolom: [judul, lebar mm (null = sisa), rata tengah].
// Lompat Tinggi (F17-49, K377): kelompok kolom per ketinggian (kepala cm dari
// babak, atau kosong untuk ditulis juri) berisi kotak percobaan kosong, lalu
// Terbaik, TU (tanding ulang, K400), Peringkat, dan Ket.; ketinggian yang tidak muat lebar kertas
// bersambung di tabel berikutnya.
$tinggi = LompatTinggi::adalah($nomor);
$cobaT  = $tinggi ? LompatTinggi::percobaanKetinggian($nomor) : 0;
$daftarT = $tinggi ? array_values(array_map('intval', (array) ($b['ketinggian'] ?? []))) : [];
$potongT = [];

if ($tinggi) {
    $coba       = 0;
    $peringkat  = $lap('peringkat');
    $awalT      = $tata === CaraStart::BERSAMA ? ['No', 10] : ($tata === CaraStart::LINTASAN && $lintasan ? [CaraStart::singkat('Lintasan', 'laporan'), $muat(CaraStart::singkat('Lintasan', 'laporan'), 13)] : [$urut, $muat($urut, 11)]);
    // TU = urutan tanding ulang untuk prestasi sama di peringkat 1–3 (K400), ditulis
    // tangan; judul pendek supaya banyak ketinggian sebaris tetap (catatan di bawah tabel).
    $akhirT     = [['Terbaik', 18], ['TU', 9], [$peringkat, $muat($peringkat, 12)], ['Ket.', 12]];
    // Kotak percobaan 6 mm; nama paling sempit 42 mm; lebar isi dari kertasnya (mendatar 277 mm untuk A4, K382).
    $sisaT      = ($lebarIsi ?? LembarJuri::LEBAR_ISI_MM) - $awalT[1] - ($bib[1] ?? 0) - 42 - array_sum(array_column($akhirT, 1));
    $perPotong  = max(1, intdiv($sisaT, $cobaT * LembarJuri::KOTAK_TINGGI_MM));
    $potongT    = array_chunk(range(0, max(LompatTinggi::jumlahKetinggian($nomor), count($daftarT)) - 1), $perPotong);
}
$kolom = array_values(array_filter(match ($tata) {
    CaraStart::BERSAMA  => [['No', 10, true], $bib, [$nama, null, false], [$sekolah, 52, false], ['Tiba', 14, true], [$jenis === JenisHasil::WAKTU ? $lap('waktu') : $prestasi, 26, true], ['Ket.', 14, true]],
    CaraStart::LAPANGAN => [[$urut, $muat($urut, 11), true], $bib, [$nama . ' / ' . $sekolah, null, false], ...($coba > 0 ? [...array_map(static fn (int $i): array => [(string) $i, $lebarCoba, true], range(1, $coba)), ['Terbaik', 18, true]] : [[$prestasi, 26, true]]), ['Ket.', 12, true]],
    default             => [[$lintasan ? CaraStart::singkat('Lintasan', 'laporan') : $urut, $muat($lintasan ? CaraStart::singkat('Lintasan', 'laporan') : $urut, 13), true], $bib, [$nama, null, false], [$sekolah, 56, false], [$prestasi, 26, true], ['Ket.', 14, true]],
}));
$lebar = count($kolom);
// Lebar kolom juga di sel isi: tabel heat tanpa judul kolom tetap sejajar dengan tabel pertama.
$mm = static fn (int $i): string => $kolom[$i][1] === null ? '' : ' width="' . $kolom[$i][1] . 'mm"';
$ttd   = '<table class="ttd"><tr><td width="50%">Juri: ______________________</td><td>Tanda tangan: ______________________</td></tr></table>';
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    body { font-family: couriernew; font-size: 9.5pt; color: #000000; }
    table.data { width: 100%; border-collapse: collapse; margin-top: 3mm; }
    table.utuh { page-break-inside: avoid; }
    table.data th { border-top: 0.4mm solid #000000; border-bottom: 0.4mm solid #000000; padding: 1.2mm 1.5mm; text-align: left; font-weight: bold; }
    table.data td { border-bottom: 0.15mm solid #000000; padding: 1.6mm 1.5mm; vertical-align: top; }
    table.tulis td { padding: 2mm 1.5mm; }
    table.data td.seri { border-bottom: none; padding: 1mm 0 0.5mm; font-weight: bold; font-size: 10.5pt; }
    table.data .tengah { text-align: center; }
    td.kotak, th.kotak { border-left: 0.15mm solid #000000; }
    table.data th.tinggi { padding: 2.5mm 0.5mm; border-bottom: 0.15mm solid #000000; }
    table.data td[data-kotak-tinggi] { padding: 2mm 0.5mm; }
    .tebal { font-weight: bold; }
    .kecil { font-size: 8pt; }
    table.ttd { width: 100%; margin-top: 12mm; }
    table.ttd td { padding: 0; }
</style>
</head>
<body>
<htmlpageheader name="kepala">
<div style="border-bottom: 0.4mm solid #000000; padding-bottom: 1mm;">
<table width="100%" style="border-collapse: collapse; font-family: couriernew; font-size: 10pt;">
    <tr>
        <td style="padding: 0; font-weight: bold;"><?= esc($kepala) ?></td>
        <td width="22mm" style="padding: 0; text-align: right; white-space: nowrap;">{PAGENO}/{nbpg}</td>
    </tr>
</table>
</div>
</htmlpageheader>
<sethtmlpageheader name="kepala" value="on" show-this-page="1" />

<?php $pertama = true ?>
<?php foreach ($daftar['seri'] as $seri => $peserta) : ?>
    <?php if (! $pertama && $tata === CaraStart::BERSAMA) : ?>
        <?= $ttd ?>
        <pagebreak />
    <?php endif ?>
    <?php $judulSeri = $seri === 0 ? 'Belum dibagi' : ($satu ? null : LembarJuri::namaSeri($b, $seri, 'laporan')) ?>
    <?php if ($tinggi) : ?>
        <?php foreach ($potongT as $ke => $kolomT) : ?>
            <?php
            $akhir  = $ke === count($potongT) - 1;
            $bagian = count($potongT) > 1 ? 'Ketinggian ' . ($kolomT[0] + 1) . '–' . ($kolomT[count($kolomT) - 1] + 1) : null;
            $judulT = implode(' · ', array_filter([$judulSeri, $bagian], static fn (?string $t): bool => $t !== null));
            $lebarT = 2 + ($beregu ? 0 : 1) + count($kolomT) * $cobaT + ($akhir ? count($akhirT) : 0);
            ?>
            <table class="data tulis" data-cara-start="<?= esc($tata, 'attr') ?>" data-lompat-tinggi="<?= $ke ?>">
                <thead>
                    <?php if ($judulT !== '') : ?><tr><td class="seri" colspan="<?= $lebarT ?>"><?= esc($judulT) ?></td></tr><?php endif ?>
                    <tr>
                        <th rowspan="2" width="<?= $awalT[1] ?>mm" class="tengah"><?= esc($awalT[0]) ?></th>
                        <?php if ($bib !== null) : ?><th rowspan="2" width="<?= $bib[1] ?>mm" class="tengah"><?= esc($bib[0]) ?></th><?php endif ?>
                        <th rowspan="2"><?= esc($nama . ' / ' . $sekolah) ?></th>
                        <?php foreach ($kolomT as $c) : ?>
                            <th colspan="<?= $cobaT ?>" class="tengah kotak tinggi" data-kepala-tinggi="<?= $c ?>"><?= isset($daftarT[$c]) ? $daftarT[$c] : '' ?></th>
                        <?php endforeach ?>
                        <?php if ($akhir) : ?>
                            <?php foreach ($akhirT as [$teks, $lebarMm]) : ?><th rowspan="2" width="<?= $lebarMm ?>mm" class="tengah kotak"><?= esc($teks) ?></th><?php endforeach ?>
                        <?php endif ?>
                    </tr>
                    <tr>
                        <?php foreach ($kolomT as $c) : ?>
                            <?php for ($k = 1; $k <= $cobaT; $k++) : ?><th width="<?= LembarJuri::KOTAK_TINGGI_MM ?>mm" class="tengah kecil<?= $k === 1 ? ' kotak' : '' ?>"><?= $k ?></th><?php endfor ?>
                        <?php endforeach ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (array_values($peserta) as $p) : ?>
                        <tr>
                            <td class="tengah tebal"><?= $p['lintasan'] === null ? '–' : $p['lintasan'] ?></td>
                            <?php if ($bib !== null) : ?><td class="tengah"><?= esc((string) ($p['nomor_dada'] ?? '–')) ?></td><?php endif ?>
                            <td>
                                <span class="tebal"><?= esc($p['nama']) ?></span>
                                <?php if ($p['anggota'] !== []) : ?><br><span class="kecil"><?= esc(implode(', ', $p['anggota'])) ?></span><?php endif ?>
                                <br><span class="kecil"><?= esc($p['sekolah']) ?></span>
                            </td>
                            <?php foreach ($kolomT as $c) : ?>
                                <?php // Tanda yang sudah tersimpan ikut tercetak; selain itu kotak kosong. ?>
                                <?php foreach (array_slice(LompatTinggi::sel(isset($daftarT[$c]) && is_array($p['ketinggian'] ?? null) ? ($p['ketinggian'][$daftarT[$c]] ?? null) : null, $cobaT), 0, $cobaT) as $t) : ?>
                                    <td class="kotak tengah" data-kotak-tinggi><?= esc($t) ?></td>
                                <?php endforeach ?>
                            <?php endforeach ?>
                            <?php if ($akhir) : ?>
                                <td class="kotak tengah"><?= esc((string) $p['prestasi_teks']) ?></td>
                                <td class="kotak tengah" data-tanding-ulang><?= ($p['tanding_ulang'] ?? null) === null ? '' : (int) $p['tanding_ulang'] ?></td>
                                <td class="kotak tengah"><?= $p['peringkat'] === null ? '' : (int) $p['peringkat'] ?></td>
                                <td class="kotak tengah"><?= esc(Istilah::kode((string) ($p['keterangan'] ?? ''), 'laporan')) ?></td>
                            <?php endif ?>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        <?php endforeach ?>
        <p class="kecil" data-catatan-tanding-ulang>TU = urutan tanding ulang (1 terbaik, lalu 2, 3), hanya bila prestasi sama di peringkat 1–3.</p>
        <?php $pertama = false ?>
        <?php continue ?>
    <?php endif ?>
    <table class="data <?= $tata === CaraStart::LINTASAN ? 'utuh' : 'tulis' ?>" data-cara-start="<?= esc($tata, 'attr') ?>">
        <?php // Heat lintasan: judul kolom hanya sekali; kelompok dan lapangan: diulang bila tabel berlanjut ke halaman berikut. ?>
        <?php if ($pertama || $tata !== CaraStart::LINTASAN) : ?>
            <thead>
                <?php if ($judulSeri !== null) : ?><tr><td class="seri" colspan="<?= $lebar ?>"><?= esc($judulSeri) ?></td></tr><?php endif ?>
                <tr>
                    <?php foreach ($kolom as [$teks, $lebarMm, $tengah]) : ?>
                        <th<?= $lebarMm === null ? '' : ' width="' . $lebarMm . 'mm"' ?><?= $tengah ? ' class="tengah"' : '' ?>><?= esc($teks) ?></th>
                    <?php endforeach ?>
                </tr>
            </thead>
        <?php elseif ($judulSeri !== null) : ?>
            <thead><tr><td class="seri" colspan="<?= $lebar ?>"><?= esc($judulSeri) ?></td></tr></thead>
        <?php endif ?>
        <tbody>
            <?php foreach (array_values($peserta) as $p) : ?>
                <?php $c = 0 ?>
                <tr>
                    <td<?= $mm($c++) ?> class="tengah tebal"><?= $p['lintasan'] === null ? '–' : $p['lintasan'] ?></td>
                    <?php if (! $beregu) : ?><td<?= $mm($c++) ?> class="tengah"><?= esc((string) ($p['nomor_dada'] ?? '–')) ?></td><?php endif ?>
                    <td<?= $mm($c++) ?>>
                        <span class="tebal"><?= esc($p['nama']) ?></span>
                        <?php if ($p['anggota'] !== []) : ?><br><span class="kecil"><?= esc(implode(', ', $p['anggota'])) ?></span><?php endif ?>
                        <?php if ($tata === CaraStart::LAPANGAN) : ?><br><span class="kecil"><?= esc($p['sekolah']) ?></span><?php endif ?>
                    </td>
                    <?php if ($tata !== CaraStart::LAPANGAN) : ?><td<?= $mm($c++) ?> class="kecil"><?= esc($p['sekolah']) ?></td><?php endif ?>
                    <?php if ($tata === CaraStart::BERSAMA) : ?>
                        <td<?= $mm($c++) ?> class="kotak tengah"><?= $p['urutan_tiba'] === null ? '' : (int) $p['urutan_tiba'] ?></td>
                    <?php endif ?>
                    <?php for ($k = 0; $k < $coba; $k++) : ?>
                        <td<?= $mm($c++) ?> class="kotak tengah"><?= esc((string) ($p['percobaan_teks'][$k] ?? '')) ?></td>
                    <?php endfor ?>
                    <?php // Komponen Trilomba jarak: Terbaik berisi jarak komponennya, bukan poin (F17-11). ?>
                    <td<?= $mm($c++) ?> class="kotak tengah"><?= esc($kJarak !== null && $coba > 0 ? (string) ($p['rincian_isian'][$kJarak['kode']] ?? '') : $p['prestasi_teks']) ?></td>
                    <td<?= $mm($c++) ?> class="kotak tengah"><?= esc(Istilah::kode((string) ($p['keterangan'] ?? ''), 'laporan')) ?></td>
                </tr>
            <?php endforeach ?>
        </tbody>
    </table>
    <?php $pertama = false ?>
<?php endforeach ?>
<?= $ttd ?>
</body>
</html>
