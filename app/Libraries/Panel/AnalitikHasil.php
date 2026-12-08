<?php

namespace App\Libraries\Panel;

use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\JenisHasil;
use App\Libraries\Hasil\Peringkat;
use App\Libraries\Hasil\Prestasi;
use App\Libraries\Hasil\Rekor;
use App\Libraries\Pendaftaran\Kabupaten;
use Throwable;

/**
 * Analitik bagian "Hasil dan prestasi" (F13-13): keadaan hasil per nomor
 * (terbit atau belum), babak dan heat per jenis babak, DNS/DNF/DQ/NM per
 * nomor, sebaran prestasi per nomor (histogram dan kotak per babak), medali
 * per sekolah dan kabupaten, dan rekor kejuaraan baru (CR).
 *
 * Medali dihitung dari peringkat 1–3 babak Final nomor yang dilombakan,
 * termasuk yang belum terbit (sama dengan Klasemen admin). Saringan putra/
 * putri memakai kategori nomor (nomor mixed ikut keduanya); kabupaten dari
 * sekolah peserta.
 */
final class AnalitikHasil extends AnalitikBagian
{
    public const SEKOLAH_GRAFIK = 15;

    /**
     * Keadaan nomor lomba, urut seperti di grafik.
     */
    public const KEADAAN = [
        'terbit'      => 'Hasil terbit',
        'ada_hasil'   => 'Ada hasil, belum terbit',
        'ada_babak'   => 'Babak dibuat, belum ada hasil',
        'belum'       => 'Belum ada babak',
        'tidak'       => 'Tidak dilombakan',
    ];

    public const KETERANGAN = ['DNS', 'DNF', 'DQ', 'NM'];

    private const SEKOLAH = "COALESCE(NULLIF(p.npsn, ''), CONCAT('#', p.id))";

    /**
     * Gabungan hasil dengan babak, nomor, kelompok umur, dan pendaftaran
     * peserta (atlet untuk nomor individu, pendaftaran regu untuk beregu).
     */
    private const DARI_HASIL = ' FROM {hasil} h JOIN {babak} b ON b.id = h.babak_id JOIN {nomor_lomba} nl ON nl.id = b.nomor_lomba_id'
        . ' JOIN {kelompok_umur} ku ON ku.id = nl.kelompok_umur_id LEFT JOIN {atlet} a ON a.id = h.atlet_id'
        . ' JOIN {pendaftaran} p ON p.id = COALESCE(h.pendaftaran_id, a.pendaftaran_id)';

    public function susun(AnalitikSaringan $s): array
    {
        $nomor = $this->keadaanNomor($s);
        $babak = $this->babak($s);
        $hasil = ['angka' => [], 'grafik' => [], 'tabel' => [], 'catatan' => 'Putra/putri memakai kategori nomor; nomor mixed ikut keduanya.'];

        $hasil['grafik']['keadaan'] = $nomor['grafik'];
        $hasil['tabel']['keadaan']  = $nomor['tabel'];
        $hasil['grafik']['babak']   = $babak['grafik'];
        $hasil['tabel']['babak']    = $babak['tabel'];

        $keterangan = $this->keterangan($s, $hasil);
        $this->sebaran($s, $hasil);
        $medali = $this->medali($s, $hasil);
        $rekor  = $this->rekor($s, $hasil);

        $dilombakan = count(array_filter($nomor['tabel']['baris'], static fn (array $b): bool => $b['keadaan'] !== self::KEADAAN['tidak']));
        $terbit     = count(array_filter($nomor['tabel']['baris'], static fn (array $b): bool => $b['keadaan'] === self::KEADAAN['terbit']));

        $hasil['angka'] = [
            self::angka('Nomor dilombakan', $dilombakan),
            self::angka('Hasil terbit', $terbit, 'dari ' . $dilombakan . ' nomor'),
            self::angka('Babak', count($babak['tabel']['baris']), $babak['dikunci'] . ' heatnya sudah dikunci'),
            self::angka('Heat', array_sum(array_column($babak['tabel']['baris'], 'heat'))),
            self::angka('Hasil tercatat', array_sum(array_column($nomor['tabel']['baris'], 'tercatat')), 'baris hasil berisi prestasi atau keterangan'),
            self::angka('DNS, DNF, DQ, NM', $keterangan),
            self::angka('Medali emas', $medali, 'peringkat 1 babak Final'),
            self::angka('Rekor baru (CR)', $rekor),
        ];

        return $hasil;
    }

    /**
     * @return array{grafik: array<string, mixed>, tabel: array<string, mixed>}
     */
    private function keadaanNomor(AnalitikSaringan $s): array
    {
        [$sn, $in] = $s->sql(['ku' => 'nl.kelompok_umur_id', 'kategori' => 'nl.kategori']);

        $daftar = $this->baca(
            'SELECT nl.id, nl.nama, nl.kategori, nl.jenis, nl.jenis_hasil, nl.tidak_dilombakan, nl.hasil_terbit_pada, ku.id AS ku_id, ku.nama AS ku,'
            . ' (SELECT COUNT(*) FROM {babak} b WHERE b.nomor_lomba_id = nl.id) AS babak,'
            . ' (SELECT COALESCE(SUM(b.jumlah_seri), 0) FROM {babak} b WHERE b.nomor_lomba_id = nl.id) AS heat,'
            . " (SELECT COUNT(*) FROM {hasil} h JOIN {babak} b ON b.id = h.babak_id WHERE b.nomor_lomba_id = nl.id AND (h.prestasi IS NOT NULL OR COALESCE(h.keterangan, '') <> '')) AS tercatat,"
            . ' (SELECT COUNT(*) FROM {atlet_nomor} an WHERE an.nomor_lomba_id = nl.id) AS entri'
            . ' FROM {nomor_lomba} nl JOIN {kelompok_umur} ku ON ku.id = nl.kelompok_umur_id WHERE nl.aktif = 1' . $sn
            . ' ORDER BY ku.urutan, ku.id, nl.urutan, nl.id',
            $in,
        );

        $baris = [];
        $perKu = [];

        foreach ($daftar as $n) {
            $kunci = match (true) {
                (int) $n['tidak_dilombakan'] === 1 => 'tidak',
                $n['hasil_terbit_pada'] !== null   => 'terbit',
                (int) $n['tercatat'] > 0           => 'ada_hasil',
                (int) $n['babak'] > 0              => 'ada_babak',
                default                            => 'belum',
            };
            $perKu[(string) $n['ku']][$kunci] = ($perKu[(string) $n['ku']][$kunci] ?? 0) + 1;
            $baris[] = [
                'kelompok_umur' => (string) $n['ku'],
                'nomor'         => trim($n['nama'] . ' ' . ($n['kategori'] === 'mix' ? 'mixed' : $n['kategori'])),
                'jenis_hasil'   => JenisHasil::LABEL[$n['jenis_hasil']] ?? (string) $n['jenis_hasil'],
                'entri'         => (int) $n['entri'],
                'babak'         => (int) $n['babak'],
                'heat'          => (int) $n['heat'],
                'tercatat'      => (int) $n['tercatat'],
                'keadaan'       => self::KEADAAN[$kunci],
                'terbit'        => $n['hasil_terbit_pada'] === null ? '' : tanggal_id((string) $n['hasil_terbit_pada'], true),
            ];
        }

        $warna = ['terbit' => 'hijau', 'ada_hasil' => 'kuning', 'ada_babak' => 'biruMuda', 'belum' => 'abu', 'tidak' => 'merah'];
        $seri  = [];

        foreach (self::KEADAAN as $kunci => $label) {
            $seri[] = ['nama' => $label, 'data' => array_map(static fn (array $k): int => $k[$kunci] ?? 0, array_values($perKu)), 'warna' => $warna[$kunci]];
        }

        return [
            'grafik' => self::grafik('kolom', 'Keadaan hasil per kelompok umur', 'Banyak nomor lomba menurut keadaan hasilnya', array_keys($perKu), $seri, [
                'tumpuk' => true, 'satuan' => 'nomor', 'lebar' => 'separuh', 'tabel' => 'keadaan',
            ]),
            'tabel' => self::tabel('Keadaan hasil per nomor lomba', [
                'kelompok_umur' => 'Kelompok umur',
                'nomor'         => 'Nomor lomba',
                'jenis_hasil'   => 'Jenis hasil',
                'entri'         => ['judul' => 'Entri', 'jenis' => 'angka'],
                'babak'         => ['judul' => 'Babak', 'jenis' => 'angka'],
                'heat'          => ['judul' => 'Heat', 'jenis' => 'angka'],
                'tercatat'      => ['judul' => 'Hasil tercatat', 'jenis' => 'angka'],
                'keadaan'       => 'Keadaan',
                'terbit'        => 'Terbit pada',
            ], $baris, true),
        ];
    }

    /**
     * Babak dan heat per jenis babak.
     *
     * @return array{grafik: array<string, mixed>, tabel: array<string, mixed>, dikunci: int}
     */
    private function babak(AnalitikSaringan $s): array
    {
        [$sn, $in] = $s->sql(['ku' => 'nl.kelompok_umur_id', 'kategori' => 'nl.kategori']);

        $daftar = $this->baca(
            'SELECT b.id, b.nama, b.tanggal, b.jam_mulai, b.nomor_acara, b.jumlah_seri, b.seri_dikunci_pada, nl.nama AS nomor, nl.kategori, ku.nama AS ku,'
            . ' (SELECT COUNT(*) FROM {hasil} h WHERE h.babak_id = b.id) AS peserta,'
            . " (SELECT COUNT(*) FROM {hasil} h WHERE h.babak_id = b.id AND (h.prestasi IS NOT NULL OR COALESCE(h.keterangan, '') <> '')) AS tercatat"
            . ' FROM {babak} b JOIN {nomor_lomba} nl ON nl.id = b.nomor_lomba_id JOIN {kelompok_umur} ku ON ku.id = nl.kelompok_umur_id'
            . ' WHERE nl.aktif = 1' . $sn . ' ORDER BY b.tanggal IS NULL, b.tanggal, b.jam_mulai, ku.urutan, nl.urutan, b.urutan, b.id',
            $in,
        );

        $jenis = array_fill_keys([...HasilLomba::JENIS_BABAK, 'Lainnya'], ['babak' => 0, 'heat' => 0, 'dikunci' => 0, 'peserta' => 0]);
        $baris = [];

        foreach ($daftar as $b) {
            $j = HasilLomba::jenisBabak((string) $b['nama']) ?? 'Lainnya';
            $jenis[$j]['babak']++;
            $jenis[$j]['heat'] += (int) $b['jumlah_seri'];
            $jenis[$j]['dikunci'] += $b['seri_dikunci_pada'] === null ? 0 : 1;
            $jenis[$j]['peserta'] += (int) $b['peserta'];

            $baris[] = [
                'acara'         => $b['nomor_acara'] === null ? '' : (string) $b['nomor_acara'],
                'tanggal'       => $b['tanggal'] === null ? '' : tanggal_id((string) $b['tanggal']) . ($b['jam_mulai'] === null ? '' : ' ' . str_replace(':', '.', substr((string) $b['jam_mulai'], 0, 5))),
                'kelompok_umur' => (string) $b['ku'],
                'nomor'         => trim($b['nomor'] . ' ' . ($b['kategori'] === 'mix' ? 'mixed' : $b['kategori'])),
                'babak'         => (string) $b['nama'],
                'jenis'         => $j,
                'heat'          => (int) $b['jumlah_seri'],
                'dikunci'       => $b['seri_dikunci_pada'] === null ? 'Belum' : 'Sudah',
                'peserta'       => (int) $b['peserta'],
                'tercatat'      => (int) $b['tercatat'],
            ];
        }

        if ($jenis['Lainnya']['babak'] === 0) {
            unset($jenis['Lainnya']);
        }

        return [
            'grafik' => self::grafik('kolom', 'Heat per babak', 'Banyak babak dan heat menurut jenis babak', array_keys($jenis), [
                ['nama' => 'Babak', 'data' => array_column($jenis, 'babak'), 'warna' => 'biru'],
                ['nama' => 'Babak dikunci', 'data' => array_column($jenis, 'dikunci'), 'warna' => 'hijau'],
                ['nama' => 'Heat', 'data' => array_column($jenis, 'heat'), 'warna' => 'oranye'],
            ], ['lebar' => 'separuh', 'tabel' => 'babak']),
            'tabel' => self::tabel('Babak dan heat', [
                'acara'         => 'Kode',
                'tanggal'       => 'Jadwal',
                'kelompok_umur' => 'Kelompok umur',
                'nomor'         => 'Nomor lomba',
                'babak'         => 'Babak',
                'jenis'         => 'Jenis babak',
                'heat'          => ['judul' => 'Heat', 'jenis' => 'angka'],
                'dikunci'       => 'Heat dikunci',
                'peserta'       => ['judul' => 'Peserta', 'jenis' => 'angka'],
                'tercatat'      => ['judul' => 'Hasil tercatat', 'jenis' => 'angka'],
            ], $baris, true),
            'dikunci' => count(array_filter($daftar, static fn (array $b): bool => $b['seri_dikunci_pada'] !== null)),
        ];
    }

    /**
     * DNS, DNF, DQ, dan NM per nomor. Mengembalikan jumlah semuanya.
     *
     * @param array<string, mixed> $hasil
     */
    private function keterangan(AnalitikSaringan $s, array &$hasil): int
    {
        [$sh, $ih] = $s->sql(['ku' => 'nl.kelompok_umur_id', 'kategori' => 'nl.kategori', 'kabupaten' => 'p.kabupaten']);

        $baris = array_map(static fn (array $b): array => [
            'kelompok_umur' => (string) $b['ku'],
            'nama'          => trim($b['nama'] . ' ' . ($b['kategori'] === 'mix' ? 'mixed' : $b['kategori'])),
            'nomor'         => self::labelNomor((string) $b['ku'], (string) $b['nama'], (string) $b['kategori']),
            'peserta'       => (int) $b['peserta'],
            'prestasi'      => (int) $b['prestasi'],
            'DNS'           => (int) $b['dns'],
            'DNF'           => (int) $b['dnf'],
            'DQ'            => (int) $b['dq'],
            'NM'            => (int) $b['nm'],
        ], $this->baca(
            "SELECT nl.nama, nl.kategori, ku.nama AS ku, COUNT(*) AS peserta, SUM(h.prestasi IS NOT NULL) AS prestasi,"
            . " SUM(h.keterangan = 'DNS') AS dns, SUM(h.keterangan = 'DNF') AS dnf, SUM(h.keterangan = 'DQ') AS dq, SUM(h.keterangan = 'NM') AS nm"
            . self::DARI_HASIL . ' WHERE 1 = 1' . $sh
            . ' GROUP BY nl.id, nl.nama, nl.kategori, ku.nama, ku.urutan, ku.id, nl.urutan ORDER BY ku.urutan, ku.id, nl.urutan, nl.id',
            $ih,
        ));

        $ada = array_values(array_filter($baris, static fn (array $b): bool => $b['DNS'] + $b['DNF'] + $b['DQ'] + $b['NM'] > 0));
        usort($ada, static fn (array $a, array $b): int => ($b['DNS'] + $b['DNF'] + $b['DQ'] + $b['NM']) <=> ($a['DNS'] + $a['DNF'] + $a['DQ'] + $a['NM']));
        $ada = array_slice($ada, 0, 25);

        $warna = ['DNS' => 'abu', 'DNF' => 'kuning', 'DQ' => 'merah', 'NM' => 'ungu'];
        $seri  = [];

        foreach (self::KETERANGAN as $k) {
            $seri[] = ['nama' => $k . ' (' . mb_strtolower(Peringkat::KETERANGAN[$k]) . ')', 'data' => array_column($ada, $k), 'warna' => $warna[$k]];
        }

        $hasil['grafik']['keterangan'] = self::grafik('batang', 'DNS, DNF, DQ, dan NM per nomor', 'Nomor dengan keterangan terbanyak (paling banyak 25). Semua babak dihitung.', array_column($ada, 'nomor'), $seri, [
            'tumpuk' => true, 'satuan' => 'peserta', 'lebar' => 'penuh', 'tabel' => 'keterangan',
        ]);
        $hasil['tabel']['keterangan'] = self::tabel('Peserta dan keterangan per nomor', [
            'kelompok_umur' => 'Kelompok umur',
            'nama'          => 'Nomor lomba',
            'peserta'       => ['judul' => 'Baris hasil', 'jenis' => 'angka'],
            'prestasi'      => ['judul' => 'Berprestasi', 'jenis' => 'angka'],
            'DNS'           => ['judul' => 'DNS', 'jenis' => 'angka'],
            'DNF'           => ['judul' => 'DNF', 'jenis' => 'angka'],
            'DQ'            => ['judul' => 'DQ', 'jenis' => 'angka'],
            'NM'            => ['judul' => 'NM', 'jenis' => 'angka'],
        ], $baris, true, 'Satu baris hasil = satu peserta di satu babak.');

        return (int) array_sum(array_map(static fn (array $b): int => $b['DNS'] + $b['DNF'] + $b['DQ'] + $b['NM'], $baris));
    }

    /**
     * Sebaran prestasi per nomor: nilai untuk histogram dan ringkasan kotak per babak.
     *
     * @param array<string, mixed> $hasil
     */
    private function sebaran(AnalitikSaringan $s, array &$hasil): void
    {
        [$sh, $ih] = $s->sql(['ku' => 'nl.kelompok_umur_id', 'kategori' => 'nl.kategori', 'kabupaten' => 'p.kabupaten']);

        $nomor = [];

        foreach ($this->baca(
            'SELECT nl.id, nl.nama, nl.kategori, nl.jenis_hasil, nl.cara_waktu, ku.nama AS ku, b.id AS babak_id, b.nama AS babak, h.prestasi'
            . self::DARI_HASIL . ' WHERE h.prestasi IS NOT NULL' . $sh . ' ORDER BY ku.urutan, ku.id, nl.urutan, nl.id, b.urutan, b.id',
            $ih,
        ) as $b) {
            $id = (int) $b['id'];
            $nomor[$id] ??= [
                'label'  => self::labelNomor((string) $b['ku'], (string) $b['nama'], (string) $b['kategori']),
                'ku'     => (string) $b['ku'],
                'nama'   => trim($b['nama'] . ' ' . ($b['kategori'] === 'mix' ? 'mixed' : $b['kategori'])),
                'jenis'  => (string) $b['jenis_hasil'],
                'tangan' => $b['cara_waktu'] === 'tangan',
                'babak'  => [],
            ];
            $nomor[$id]['babak'][(string) $b['babak']][] = (int) $b['prestasi'];
        }

        $grafik = [];
        $baris  = [];

        foreach ($nomor as $n) {
            $semua = array_merge(...array_values($n['babak']));
            $besar = JenisHasil::besarLebihBaik($n['jenis']);
            $bagi  = in_array($n['jenis'], [JenisHasil::WAKTU, JenisHasil::JARAK], true) ? 100 : 1;
            $tulis = static fn (float $v): string => Prestasi::tulis((int) round($v), $n['jenis'], $n['tangan']);
            $r     = self::ringkas($semua);

            $grafik[] = [
                'label'  => $n['label'],
                'satuan' => match ($n['jenis']) {
                    JenisHasil::WAKTU => 'detik',
                    JenisHasil::JARAK => 'meter',
                    default           => 'poin',
                },
                'besar_lebih_baik' => $besar,
                'nilai'            => array_map(static fn (int $v): float => $v / $bagi, $semua),
                'babak'            => array_map(static fn (string $nama, array $nilai): array => [
                    'nama'  => $nama,
                    'n'     => count($nilai),
                    'kotak' => array_map(static fn (float $v): float => round($v / $bagi, 2), array_slice(array_values(self::ringkas($nilai)), 0, 5)),
                ], array_keys($n['babak']), array_values($n['babak'])),
            ];
            $baris[] = [
                'kelompok_umur' => $n['ku'],
                'nomor'         => $n['nama'],
                'jenis_hasil'   => JenisHasil::LABEL[$n['jenis']] ?? $n['jenis'],
                'n'             => count($semua),
                'terbaik'       => $tulis($besar ? $r['maks'] : $r['min']),
                'median'        => $tulis($r['median']),
                'rata'          => $tulis($r['rata']),
                'terlemah'      => $tulis($besar ? $r['min'] : $r['maks']),
            ];
        }

        $hasil['grafik']['sebaran'] = self::grafik('sebaran', 'Sebaran prestasi per nomor', 'Pilih nomor. Histogram semua prestasi, lalu kotak per babak (garis tengah = median).', [], [], [
            'lebar' => 'penuh', 'tabel' => 'sebaran', 'nomor' => $grafik,
        ]);
        $hasil['tabel']['sebaran'] = self::tabel('Sebaran prestasi per nomor', [
            'kelompok_umur' => 'Kelompok umur',
            'nomor'         => 'Nomor lomba',
            'jenis_hasil'   => 'Jenis hasil',
            'n'             => ['judul' => 'Prestasi tercatat', 'jenis' => 'angka'],
            'terbaik'       => 'Terbaik',
            'median'        => 'Median',
            'rata'          => 'Rata-rata',
            'terlemah'      => 'Terlemah',
        ], $baris, false, 'Waktu dalam detik (menit\'detik"perseratus bila satu menit atau lebih, misalnya 03\'38"25), jarak dalam meter. Semua babak.');
    }

    /**
     * Minimum, kuartil, median, maksimum, dan rata-rata.
     *
     * @param list<int> $nilai
     *
     * @return array{min: float, q1: float, median: float, q3: float, maks: float, rata: float}
     */
    public static function ringkas(array $nilai): array
    {
        if ($nilai === []) {
            return ['min' => 0.0, 'q1' => 0.0, 'median' => 0.0, 'q3' => 0.0, 'maks' => 0.0, 'rata' => 0.0];
        }

        sort($nilai);
        $kuantil = static function (float $q) use ($nilai): float {
            $pos   = ($q * (count($nilai) - 1));
            $bawah = (int) floor($pos);
            $atas  = (int) ceil($pos);

            return $nilai[$bawah] + ($nilai[$atas] - $nilai[$bawah]) * ($pos - $bawah);
        };

        return [
            'min'    => (float) $nilai[0],
            'q1'     => $kuantil(0.25),
            'median' => $kuantil(0.5),
            'q3'     => $kuantil(0.75),
            'maks'   => (float) $nilai[count($nilai) - 1],
            'rata'   => (float) (array_sum($nilai) / count($nilai)),
        ];
    }

    /**
     * Medali per sekolah dan kabupaten. Mengembalikan jumlah emas.
     *
     * @param array<string, mixed> $hasil
     */
    private function medali(AnalitikSaringan $s, array &$hasil): int
    {
        [$sh, $ih] = $s->sql(['ku' => 'nl.kelompok_umur_id', 'kategori' => 'nl.kategori', 'kabupaten' => 'p.kabupaten']);

        $baris = array_map(static fn (array $b): array => [
            'sekolah'   => (string) $b['sekolah'],
            'kabupaten' => Kabupaten::baku($b['kabupaten']) ?? (string) $b['kabupaten'],
            'emas'      => (int) $b['emas'],
            'perak'     => (int) $b['perak'],
            'perunggu'  => (int) $b['perunggu'],
            'jumlah'    => (int) $b['emas'] + (int) $b['perak'] + (int) $b['perunggu'],
            'terbit'    => (int) $b['terbit'],
        ], $this->baca(
            'SELECT ' . self::SEKOLAH . ' AS kunci, MAX(p.nama_sekolah) AS sekolah, MAX(p.kabupaten) AS kabupaten,'
            . ' SUM(h.peringkat = 1) AS emas, SUM(h.peringkat = 2) AS perak, SUM(h.peringkat = 3) AS perunggu, SUM(nl.hasil_terbit_pada IS NOT NULL) AS terbit'
            . self::DARI_HASIL . ' WHERE b.final = 1 AND nl.aktif = 1 AND nl.tidak_dilombakan = 0 AND h.peringkat BETWEEN 1 AND 3'
            // Nomor komponen tidak dihitung; medalinya dari nomor gabungan (F17-01, K330).
            . ' AND NOT EXISTS (SELECT 1 FROM {nomor_lomba} g WHERE g.id = nl.gabung_ke AND g.id <> nl.id)' . $sh
            . ' GROUP BY 1 ORDER BY emas DESC, perak DESC, perunggu DESC, sekolah',
            $ih,
        ));

        $teratas = array_slice($baris, 0, self::SEKOLAH_GRAFIK);
        $seri    = static fn (array $b): array => [
            ['nama' => 'Emas', 'data' => array_column($b, 'emas'), 'warna' => 'kuning'],
            ['nama' => 'Perak', 'data' => array_column($b, 'perak'), 'warna' => 'abu'],
            ['nama' => 'Perunggu', 'data' => array_column($b, 'perunggu'), 'warna' => 'oranye'],
        ];
        $kolom = [
            'emas'     => ['judul' => 'Emas', 'jenis' => 'angka'],
            'perak'    => ['judul' => 'Perak', 'jenis' => 'angka'],
            'perunggu' => ['judul' => 'Perunggu', 'jenis' => 'angka'],
            'jumlah'   => ['judul' => 'Jumlah', 'jenis' => 'angka'],
            'terbit'   => ['judul' => 'Dari hasil terbit', 'jenis' => 'angka'],
        ];

        $hasil['grafik']['medali_sekolah'] = self::grafik('batang', 'Medali per sekolah', self::SEKOLAH_GRAFIK . ' sekolah teratas menurut emas, perak, lalu perunggu. Termasuk hasil yang belum terbit.', array_column($teratas, 'sekolah'), $seri($teratas), [
            'tumpuk' => true, 'satuan' => 'medali', 'lebar' => 'penuh', 'tabel' => 'medali_sekolah',
        ]);
        $hasil['tabel']['medali_sekolah'] = self::tabel('Medali per sekolah', ['sekolah' => 'Sekolah', 'kabupaten' => 'Kabupaten'] + $kolom, $baris, true, 'Peringkat 1–3 babak Final semua kelompok umur.');

        $kab = $s->kabupaten === null ? array_fill_keys(Kabupaten::semua(), ['emas' => 0, 'perak' => 0, 'perunggu' => 0, 'jumlah' => 0, 'terbit' => 0, 'sekolah' => 0]) : [];

        foreach ($baris as $b) {
            $k = $b['kabupaten'] === '' ? 'Lainnya' : $b['kabupaten'];
            $kab[$k] ??= ['emas' => 0, 'perak' => 0, 'perunggu' => 0, 'jumlah' => 0, 'terbit' => 0, 'sekolah' => 0];

            foreach (['emas', 'perak', 'perunggu', 'jumlah', 'terbit'] as $m) {
                $kab[$k][$m] += $b[$m];
            }

            $kab[$k]['sekolah']++;
        }

        uasort($kab, static fn (array $a, array $b): int => [$b['emas'], $b['perak'], $b['perunggu']] <=> [$a['emas'], $a['perak'], $a['perunggu']]);
        $barisKab = [];

        foreach ($kab as $nama => $k) {
            $barisKab[] = ['kabupaten' => (string) $nama] + $k;
        }

        $hasil['grafik']['medali_kabupaten'] = self::grafik('batang', 'Medali per kabupaten', 'Emas, perak, dan perunggu', array_column($barisKab, 'kabupaten'), $seri($barisKab), [
            'tumpuk' => true, 'satuan' => 'medali', 'lebar' => 'separuh', 'tabel' => 'medali_kabupaten',
        ]);
        $hasil['tabel']['medali_kabupaten'] = self::tabel('Medali per kabupaten', ['kabupaten' => 'Kabupaten', 'sekolah' => ['judul' => 'Sekolah bermedali', 'jenis' => 'angka']] + $kolom, $barisKab, true);

        return (int) array_sum(array_column($baris, 'emas'));
    }

    /**
     * Rekor kejuaraan baru dari hasil lomba ini (`rekor.hasil_id` terisi). Mengembalikan banyaknya.
     *
     * @param array<string, mixed> $hasil
     */
    private function rekor(AnalitikSaringan $s, array &$hasil): int
    {
        try {
            $daftar = array_merge(...array_column((new Rekor($this->db))->daftar(), 'rekor'));
        } catch (Throwable) {
            $daftar = [];
        }

        $namaKu = $s->ku === null ? null : (string) ($this->kelompokUmur($s)[$s->ku] ?? '');
        $daftar = array_values(array_filter($daftar, static fn (array $r): bool => $r['otomatis']
            && ($namaKu === null || $r['kelompok_umur'] === $namaKu)
            && ($s->jk === null || in_array($r['kategori'], [$s->jk === 'L' ? 'putra' : 'putri', 'mix'], true))));

        $perKu = [];

        foreach ($daftar as $r) {
            $perKu[$r['kelompok_umur']] = ($perKu[$r['kelompok_umur']] ?? 0) + 1;
        }

        $hasil['grafik']['rekor'] = self::grafik('kolom', 'Rekor baru per kelompok umur', 'Rekor kejuaraan (CR) dari hasil terbit lomba ini', array_keys($perKu), [
            ['nama' => 'Rekor baru', 'data' => array_values($perKu), 'warna' => 'ungu'],
        ], ['satuan' => 'rekor', 'lebar' => 'separuh', 'tabel' => 'rekor']);
        $hasil['tabel']['rekor'] = self::tabel('Rekor baru (CR)', [
            'kelompok_umur' => 'Kelompok umur',
            'nomor'         => 'Nomor lomba',
            'prestasi'      => 'Prestasi',
            'atlet'         => 'Atlet',
            'sekolah'       => 'Sekolah',
            'tanggal'       => 'Tanggal',
            'berlaku'       => 'Masih berlaku',
        ], array_map(static fn (array $r): array => [
            'kelompok_umur' => $r['kelompok_umur'],
            'nomor'         => trim($r['nomor'] . ' ' . ($r['kategori'] === 'mix' ? 'mixed' : $r['kategori'])),
            'prestasi'      => $r['teks'],
            'atlet'         => $r['atlet'],
            'sekolah'       => $r['sekolah'],
            'tanggal'       => $r['tanggal'] === null ? '' : tanggal_id((string) $r['tanggal']),
            'berlaku'       => $r['berlaku'] ? 'Ya' : 'Tidak, sudah dipecahkan',
        ], $daftar), false, 'Rekor yang dicatat otomatis saat hasil diterbitkan. Saringan kabupaten tidak berlaku.');

        return count($daftar);
    }
}
