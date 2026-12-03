<?php

namespace App\Libraries\Panel;

use App\Libraries\Jenjang;
use App\Libraries\Pendaftaran\Kabupaten;
use App\Libraries\Pengunjung;
use CodeIgniter\Database\BaseConnection;
use Throwable;

/**
 * Analitik bagian "Pendaftaran dan peserta" (F13-13): tren pendaftaran dan
 * atlet, atlet per kelompok umur, jenjang, kabupaten, dan sekolah, entri per
 * nomor lomba, peta kelompok umur × nomor, banyak nomor per atlet, atlet
 * ditolak, jam mendaftar, dan pengunjung halaman publik. Grafik dasbor lama
 * (K102) pindah ke sini.
 *
 * Saringan kelompok umur dan putra/putri berlaku pada atlet; pendaftaran
 * dihitung bila punya atlet yang cocok. Kabupaten dari pendaftaran.
 */
final class AnalitikPendaftaran extends AnalitikBagian
{
    /**
     * Banyak hari grafik pengunjung.
     */
    public const HARI_PENGUNJUNG = 30;

    /**
     * Banyak nomor lomba di grafik entri bila tidak disaring per kelompok umur.
     */
    public const NOMOR_GRAFIK = 25;

    /**
     * Banyak sekolah di grafik sekolah teratas.
     */
    public const SEKOLAH_GRAFIK = 15;

    private const SEKOLAH = "COALESCE(NULLIF(p.npsn, ''), CONCAT('#', p.id))";

    private string $hariIni;

    public function __construct(?BaseConnection $db = null, ?string $hariIni = null)
    {
        parent::__construct($db);
        $this->hariIni = Pengunjung::tanggalSah($hariIni, date('Y-m-d'));
    }

    public function susun(AnalitikSaringan $s): array
    {
        $ku = $this->kelompokUmur($s);

        [$sa, $ia] = $s->sql(['ku' => 'a.kelompok_umur_id', 'jk' => 'a.jenis_kelamin', 'kabupaten' => 'p.kabupaten']);
        [$sp, $ip] = $s->sqlPendaftaran();

        $atlet = $this->baca(
            "SELECT COUNT(*) AS semua, SUM(a.jenis_kelamin = 'L') AS putra, SUM(a.jenis_kelamin = 'P') AS putri, SUM(p.status = 'lunas') AS lunas"
            . ' FROM {atlet} a JOIN {pendaftaran} p ON p.id = a.pendaftaran_id WHERE 1 = 1' . $sa,
            $ia,
        )[0];
        $daftar = $this->baca(
            "SELECT COUNT(*) AS semua, SUM(p.status = 'lunas') AS lunas, COUNT(DISTINCT " . self::SEKOLAH . ') AS sekolah FROM {pendaftaran} p WHERE 1 = 1' . $sp,
            $ip,
        )[0];
        $entri = (int) $this->baca(
            'SELECT COUNT(*) AS n FROM {atlet_nomor} an JOIN {atlet} a ON a.id = an.atlet_id JOIN {pendaftaran} p ON p.id = a.pendaftaran_id WHERE 1 = 1' . $sa,
            $ia,
        )[0]['n'];

        [$sr, $ir] = $s->sql(['ku' => 'nl.kelompok_umur_id', 'kategori' => 'nl.kategori', 'kabupaten' => 'p.kabupaten']);
        $regu      = (int) $this->baca(
            'SELECT COUNT(*) AS n FROM {pendaftaran_beregu} pb JOIN {nomor_lomba} nl ON nl.id = pb.nomor_lomba_id JOIN {pendaftaran} p ON p.id = pb.pendaftaran_id WHERE 1 = 1' . $sr,
            $ir,
        )[0]['n'];

        $ditolak    = $this->ditolak($s, $ku);
        $jumlahAtlet = (int) $atlet['semua'];

        $hasil = [
            'angka' => [
                self::angka('Pendaftaran', (int) $daftar['semua'], (int) $daftar['lunas'] . ' Lunas'),
                self::angka('Sekolah', (int) $daftar['sekolah']),
                self::angka('Atlet unik', $jumlahAtlet, (int) $atlet['lunas'] . ' dari pendaftaran Lunas'),
                self::angka('Putra', (int) $atlet['putra']),
                self::angka('Putri', (int) $atlet['putri']),
                self::angka('Entri nomor lomba', $entri, $jumlahAtlet > 0 ? 'rata-rata ' . number_format($entri / $jumlahAtlet, 1, ',', '.') . ' nomor per atlet' : ''),
                self::angka('Regu beregu', $regu),
                self::angka('Atlet ditolak', count($ditolak['tabel']['baris']), 'tidak ikut lomba'),
            ],
            'grafik' => [],
            'tabel'  => [],
        ];

        $this->tren($hasil, $s);
        $this->perKelompokUmur($hasil, $s, $ku);
        $this->perStatusDanJenjang($hasil, $s);
        $this->perKabupaten($hasil, $s);
        $this->perSekolah($hasil, $s);
        $this->perNomor($hasil, $s, $ku);
        $this->nomorPerAtlet($hasil, $s);

        $hasil['grafik']['ditolak'] = $ditolak['grafik'];
        $hasil['tabel']['ditolak']  = $ditolak['tabel'];

        $this->jam($hasil, $s);
        $this->pengunjung($hasil);

        return $hasil;
    }

    /**
     * Pendaftaran dan atlet per hari, harian dan bertambah (kumulatif).
     *
     * @param array<string, mixed> $hasil
     */
    private function tren(array &$hasil, AnalitikSaringan $s): void
    {
        [$sa, $ia] = $s->sql(['ku' => 'a.kelompok_umur_id', 'jk' => 'a.jenis_kelamin', 'kabupaten' => 'p.kabupaten']);
        [$sp, $ip] = $s->sqlPendaftaran();

        $hari = [];

        foreach ($this->baca('SELECT DATE(p.dibuat_pada) AS t, COUNT(*) AS n, COALESCE(SUM(p.total), 0) AS tagihan FROM {pendaftaran} p WHERE p.dibuat_pada IS NOT NULL' . $sp . ' GROUP BY DATE(p.dibuat_pada)', $ip) as $b) {
            $hari[$b['t']]['pendaftaran'] = (int) $b['n'];
        }

        foreach ($this->baca('SELECT DATE(a.dibuat_pada) AS t, COUNT(*) AS n FROM {atlet} a JOIN {pendaftaran} p ON p.id = a.pendaftaran_id WHERE a.dibuat_pada IS NOT NULL' . $sa . ' GROUP BY DATE(a.dibuat_pada)', $ia) as $b) {
            $hari[$b['t']]['atlet'] = (int) $b['n'];
        }

        ksort($hari);
        $baris = [];

        if ($hari !== []) {
            $tp = 0;
            $ta = 0;

            foreach (self::rentangTanggal((string) array_key_first($hari), (string) array_key_last($hari)) as $t) {
                $p = $hari[$t]['pendaftaran'] ?? 0;
                $a = $hari[$t]['atlet'] ?? 0;
                $tp += $p;
                $ta += $a;
                $baris[] = ['tanggal' => tanggal_id($t), 'label' => self::tanggalPendek($t), 'pendaftaran' => $p, 'atlet' => $a, 'pendaftaran_total' => $tp, 'atlet_total' => $ta];
            }
        }

        $label = array_column($baris, 'label');

        $hasil['grafik']['tren_kumulatif'] = self::grafik('garis', 'Pendaftaran dan atlet bertambah', 'Jumlah sampai hari itu', $label, [
            ['nama' => 'Atlet', 'data' => array_column($baris, 'atlet_total'), 'warna' => 'oranye'],
            ['nama' => 'Pendaftaran', 'data' => array_column($baris, 'pendaftaran_total'), 'warna' => 'biru'],
        ], ['lebar' => 'separuh', 'tabel' => 'per_hari']);
        $hasil['grafik']['tren_harian'] = self::grafik('kolom', 'Pendaftaran dan atlet per hari', 'Yang masuk setiap hari', $label, [
            ['nama' => 'Atlet', 'data' => array_column($baris, 'atlet'), 'warna' => 'oranye'],
            ['nama' => 'Pendaftaran', 'data' => array_column($baris, 'pendaftaran'), 'warna' => 'biru'],
        ], ['lebar' => 'separuh', 'tabel' => 'per_hari']);
        $hasil['tabel']['per_hari'] = self::tabel('Pendaftaran dan atlet per hari', [
            'tanggal'           => 'Tanggal',
            'pendaftaran'       => ['judul' => 'Pendaftaran', 'jenis' => 'angka'],
            'atlet'             => ['judul' => 'Atlet', 'jenis' => 'angka'],
            'pendaftaran_total' => ['judul' => 'Jumlah pendaftaran sampai hari itu', 'jenis' => 'angka'],
            'atlet_total'       => ['judul' => 'Jumlah atlet sampai hari itu', 'jenis' => 'angka'],
        ], $baris);
    }

    /**
     * @param array<string, mixed> $hasil
     * @param array<int, string>   $ku
     */
    private function perKelompokUmur(array &$hasil, AnalitikSaringan $s, array $ku): void
    {
        [$sa, $ia] = $s->sql(['jk' => 'a.jenis_kelamin', 'kabupaten' => 'p.kabupaten']);
        $isi       = [];

        foreach ($this->baca(
            "SELECT a.kelompok_umur_id AS ku, SUM(a.jenis_kelamin = 'L') AS putra, SUM(a.jenis_kelamin = 'P') AS putri, COUNT(*) AS atlet,"
            . " SUM(p.status = 'lunas') AS lunas, COALESCE(SUM(en.n), 0) AS entri, COUNT(DISTINCT " . self::SEKOLAH . ') AS sekolah'
            . ' FROM {atlet} a JOIN {pendaftaran} p ON p.id = a.pendaftaran_id'
            . ' LEFT JOIN (SELECT atlet_id, COUNT(*) AS n FROM {atlet_nomor} GROUP BY atlet_id) en ON en.atlet_id = a.id'
            . ' WHERE 1 = 1' . $sa . ' GROUP BY a.kelompok_umur_id',
            $ia,
        ) as $b) {
            $isi[(int) $b['ku']] = $b;
        }

        $baris = [];

        foreach ($ku as $id => $nama) {
            $b       = $isi[$id] ?? [];
            $baris[] = [
                'kelompok_umur' => $nama,
                'sekolah'       => (int) ($b['sekolah'] ?? 0),
                'putra'         => (int) ($b['putra'] ?? 0),
                'putri'         => (int) ($b['putri'] ?? 0),
                'atlet'         => (int) ($b['atlet'] ?? 0),
                'lunas'         => (int) ($b['lunas'] ?? 0),
                'entri'         => (int) ($b['entri'] ?? 0),
            ];
        }

        $hasil['grafik']['ku'] = self::grafik('kolom', 'Atlet per kelompok umur', 'Putra dan putri', array_column($baris, 'kelompok_umur'), [
            ['nama' => 'Putra', 'data' => array_column($baris, 'putra'), 'warna' => 'biru'],
            ['nama' => 'Putri', 'data' => array_column($baris, 'putri'), 'warna' => 'merahMuda'],
        ], ['tumpuk' => true, 'satuan' => 'atlet', 'tabel' => 'per_ku']);
        $hasil['tabel']['per_ku'] = self::tabel('Atlet per kelompok umur', [
            'kelompok_umur' => 'Kelompok umur',
            'sekolah'       => ['judul' => 'Sekolah', 'jenis' => 'angka'],
            'putra'         => ['judul' => 'Putra', 'jenis' => 'angka'],
            'putri'         => ['judul' => 'Putri', 'jenis' => 'angka'],
            'atlet'         => ['judul' => 'Atlet unik', 'jenis' => 'angka'],
            'lunas'         => ['judul' => 'Atlet Lunas', 'jenis' => 'angka'],
            'entri'         => ['judul' => 'Entri nomor lomba', 'jenis' => 'angka'],
        ], $baris, true, 'Kolom Sekolah menghitung sekolah yang punya atlet di kelompok umur itu.');
    }

    /**
     * @param array<string, mixed> $hasil
     */
    private function perStatusDanJenjang(array &$hasil, AnalitikSaringan $s): void
    {
        [$sp, $ip] = $s->sqlPendaftaran();
        [$sa, $ia] = $s->sql(['ku' => 'a.kelompok_umur_id', 'jk' => 'a.jenis_kelamin', 'kabupaten' => 'p.kabupaten']);

        $status = ['lunas' => ['pendaftaran' => 0, 'atlet' => 0], 'menunggu' => ['pendaftaran' => 0, 'atlet' => 0]];

        foreach ($this->baca('SELECT p.status, COUNT(*) AS n FROM {pendaftaran} p WHERE 1 = 1' . $sp . ' GROUP BY p.status', $ip) as $b) {
            $status[$b['status']]['pendaftaran'] = (int) $b['n'];
        }

        foreach ($this->baca('SELECT p.status, COUNT(*) AS n FROM {atlet} a JOIN {pendaftaran} p ON p.id = a.pendaftaran_id WHERE 1 = 1' . $sa . ' GROUP BY p.status', $ia) as $b) {
            $status[$b['status']]['atlet'] = (int) $b['n'];
        }

        $hasil['grafik']['status'] = self::grafik('donat', 'Status pembayaran', 'Banyak pendaftaran Lunas dan Menunggu', ['Lunas', 'Menunggu'], [
            ['nama' => 'Pendaftaran', 'data' => [$status['lunas']['pendaftaran'], $status['menunggu']['pendaftaran']]],
        ], ['lebar' => 'sepertiga', 'satuan' => 'pendaftaran', 'warna' => ['hijau', 'oranye'], 'tabel' => 'status']);
        $hasil['tabel']['status'] = self::tabel('Pendaftaran dan atlet menurut status', [
            'status'      => 'Status',
            'pendaftaran' => ['judul' => 'Pendaftaran', 'jenis' => 'angka'],
            'atlet'       => ['judul' => 'Atlet', 'jenis' => 'angka'],
        ], [
            ['status' => 'Lunas'] + $status['lunas'],
            ['status' => 'Menunggu'] + $status['menunggu'],
        ], true);

        $jenjang = array_fill_keys(Jenjang::kode(), ['pendaftaran' => 0, 'atlet' => 0, 'putra' => 0, 'putri' => 0]);

        foreach ($this->baca('SELECT p.jenjang, COUNT(*) AS n FROM {pendaftaran} p WHERE 1 = 1' . $sp . ' GROUP BY p.jenjang', $ip) as $b) {
            if (isset($jenjang[$b['jenjang']])) {
                $jenjang[$b['jenjang']]['pendaftaran'] = (int) $b['n'];
            }
        }

        foreach ($this->baca(
            "SELECT p.jenjang, COUNT(*) AS n, SUM(a.jenis_kelamin = 'L') AS putra, SUM(a.jenis_kelamin = 'P') AS putri FROM {atlet} a JOIN {pendaftaran} p ON p.id = a.pendaftaran_id WHERE 1 = 1" . $sa . ' GROUP BY p.jenjang',
            $ia,
        ) as $b) {
            if (isset($jenjang[$b['jenjang']])) {
                $jenjang[$b['jenjang']] = ['atlet' => (int) $b['n'], 'putra' => (int) $b['putra'], 'putri' => (int) $b['putri']] + $jenjang[$b['jenjang']];
            }
        }

        $baris = [];

        foreach ($jenjang as $kode => $j) {
            $baris[] = ['jenjang' => Jenjang::semua()[$kode] ?? $kode] + $j;
        }

        $hasil['grafik']['jenjang'] = self::grafik('donat', 'Atlet per jenjang', 'SD, SMP, dan SMA', array_column($baris, 'jenjang'), [
            ['nama' => 'Atlet', 'data' => array_column($baris, 'atlet')],
        ], ['lebar' => 'sepertiga', 'satuan' => 'atlet', 'warna' => ['toska', 'biru', 'ungu'], 'tabel' => 'per_jenjang']);
        $hasil['tabel']['per_jenjang'] = self::tabel('Pendaftaran dan atlet per jenjang', [
            'jenjang'     => 'Jenjang',
            'pendaftaran' => ['judul' => 'Pendaftaran', 'jenis' => 'angka'],
            'putra'       => ['judul' => 'Putra', 'jenis' => 'angka'],
            'putri'       => ['judul' => 'Putri', 'jenis' => 'angka'],
            'atlet'       => ['judul' => 'Atlet', 'jenis' => 'angka'],
        ], $baris, true);
    }

    /**
     * @param array<string, mixed> $hasil
     */
    private function perKabupaten(array &$hasil, AnalitikSaringan $s): void
    {
        [$sa, $ia] = $s->sql(['ku' => 'a.kelompok_umur_id', 'jk' => 'a.jenis_kelamin', 'kabupaten' => 'p.kabupaten']);
        $kosong    = ['sekolah' => 0, 'pendaftaran' => 0, 'putra' => 0, 'putri' => 0, 'atlet' => 0, 'entri' => 0];
        $isi       = $s->kabupaten === null ? array_fill_keys(Kabupaten::semua(), $kosong) : [];

        foreach ($this->baca(
            "SELECT COALESCE(NULLIF(p.kabupaten, ''), 'Lainnya') AS kabupaten, COUNT(DISTINCT " . self::SEKOLAH . ') AS sekolah, COUNT(DISTINCT p.id) AS pendaftaran,'
            . " SUM(a.jenis_kelamin = 'L') AS putra, SUM(a.jenis_kelamin = 'P') AS putri, COUNT(*) AS atlet, COALESCE(SUM(en.n), 0) AS entri"
            . ' FROM {atlet} a JOIN {pendaftaran} p ON p.id = a.pendaftaran_id'
            . ' LEFT JOIN (SELECT atlet_id, COUNT(*) AS n FROM {atlet_nomor} GROUP BY atlet_id) en ON en.atlet_id = a.id'
            . ' WHERE 1 = 1' . $sa . ' GROUP BY 1',
            $ia,
        ) as $b) {
            $nama = Kabupaten::baku($b['kabupaten']) ?? (string) $b['kabupaten'];
            $lama = $isi[$nama] ?? $kosong;

            foreach ($kosong as $k => $_) {
                $lama[$k] += (int) $b[$k];
            }

            $isi[$nama] = $lama;
        }

        $baris = [];

        foreach ($isi as $nama => $b) {
            $baris[] = ['kabupaten' => $nama] + $b;
        }

        $hasil['grafik']['kabupaten'] = self::grafik('batang', 'Atlet per kabupaten', 'Putra dan putri', array_column($baris, 'kabupaten'), [
            ['nama' => 'Putra', 'data' => array_column($baris, 'putra'), 'warna' => 'biru'],
            ['nama' => 'Putri', 'data' => array_column($baris, 'putri'), 'warna' => 'merahMuda'],
        ], ['tumpuk' => true, 'satuan' => 'atlet', 'tabel' => 'per_kabupaten']);
        $hasil['tabel']['per_kabupaten'] = self::tabel('Peserta per kabupaten', [
            'kabupaten'   => 'Kabupaten',
            'sekolah'     => ['judul' => 'Sekolah', 'jenis' => 'angka'],
            'pendaftaran' => ['judul' => 'Pendaftaran', 'jenis' => 'angka'],
            'putra'       => ['judul' => 'Putra', 'jenis' => 'angka'],
            'putri'       => ['judul' => 'Putri', 'jenis' => 'angka'],
            'atlet'       => ['judul' => 'Atlet', 'jenis' => 'angka'],
            'entri'       => ['judul' => 'Entri nomor lomba', 'jenis' => 'angka'],
        ], $baris, true, 'Sekolah dan pendaftaran dihitung bila punya atlet yang cocok dengan saringan.');
    }

    /**
     * @param array<string, mixed> $hasil
     */
    private function perSekolah(array &$hasil, AnalitikSaringan $s): void
    {
        [$sa, $ia] = $s->sql(['ku' => 'a.kelompok_umur_id', 'jk' => 'a.jenis_kelamin', 'kabupaten' => 'p.kabupaten']);

        $baris = array_map(static fn (array $b): array => [
            'sekolah'     => (string) $b['sekolah'],
            'npsn'        => (string) $b['npsn'],
            'kabupaten'   => Kabupaten::baku($b['kabupaten']) ?? (string) $b['kabupaten'],
            'jenjang'     => Jenjang::semua()[$b['jenjang']] ?? (string) $b['jenjang'],
            'status'      => match (true) {
                (int) $b['lunas'] === (int) $b['pendaftaran'] => 'Lunas',
                (int) $b['lunas'] === 0                       => 'Menunggu',
                default                                       => 'Sebagian Lunas',
            },
            'pendaftaran' => (int) $b['pendaftaran'],
            'putra'       => (int) $b['putra'],
            'putri'       => (int) $b['putri'],
            'atlet'       => (int) $b['atlet'],
            'entri'       => (int) $b['entri'],
        ], $this->baca(
            'SELECT ' . self::SEKOLAH . " AS kunci, MAX(p.nama_sekolah) AS sekolah, MAX(COALESCE(p.npsn, '')) AS npsn, MAX(p.kabupaten) AS kabupaten, MAX(p.jenjang) AS jenjang,"
            . " COUNT(DISTINCT p.id) AS pendaftaran, COUNT(DISTINCT CASE WHEN p.status = 'lunas' THEN p.id END) AS lunas,"
            . " SUM(a.jenis_kelamin = 'L') AS putra, SUM(a.jenis_kelamin = 'P') AS putri, COUNT(*) AS atlet, COALESCE(SUM(en.n), 0) AS entri"
            . ' FROM {atlet} a JOIN {pendaftaran} p ON p.id = a.pendaftaran_id'
            . ' LEFT JOIN (SELECT atlet_id, COUNT(*) AS n FROM {atlet_nomor} GROUP BY atlet_id) en ON en.atlet_id = a.id'
            . ' WHERE 1 = 1' . $sa . ' GROUP BY 1 ORDER BY atlet DESC, sekolah',
            $ia,
        ));

        $teratas = array_slice($baris, 0, self::SEKOLAH_GRAFIK);

        $hasil['grafik']['sekolah'] = self::grafik('batang', 'Sekolah dengan atlet terbanyak', self::SEKOLAH_GRAFIK . ' sekolah teratas. Semua sekolah ada di tabelnya.', array_column($teratas, 'sekolah'), [
            ['nama' => 'Putra', 'data' => array_column($teratas, 'putra'), 'warna' => 'biru'],
            ['nama' => 'Putri', 'data' => array_column($teratas, 'putri'), 'warna' => 'merahMuda'],
        ], ['tumpuk' => true, 'satuan' => 'atlet', 'lebar' => 'penuh', 'tabel' => 'per_sekolah']);
        $hasil['tabel']['per_sekolah'] = self::tabel('Peserta per sekolah', [
            'sekolah'     => 'Sekolah',
            'npsn'        => 'NPSN',
            'kabupaten'   => 'Kabupaten',
            'jenjang'     => 'Jenjang',
            'status'      => 'Status',
            'pendaftaran' => ['judul' => 'Pendaftaran', 'jenis' => 'angka'],
            'putra'       => ['judul' => 'Putra', 'jenis' => 'angka'],
            'putri'       => ['judul' => 'Putri', 'jenis' => 'angka'],
            'atlet'       => ['judul' => 'Atlet', 'jenis' => 'angka'],
            'entri'       => ['judul' => 'Entri nomor lomba', 'jenis' => 'angka'],
        ], $baris, true);
    }

    /**
     * Entri per nomor lomba dan peta kelompok umur × nomor.
     *
     * @param array<string, mixed> $hasil
     * @param array<int, string>   $ku
     */
    private function perNomor(array &$hasil, AnalitikSaringan $s, array $ku): void
    {
        [$sn, $in] = $s->sql(['ku' => 'nl.kelompok_umur_id', 'kategori' => 'nl.kategori']);
        [$sa, $ia] = $s->sql(['jk' => 'a.jenis_kelamin', 'kabupaten' => 'p.kabupaten']);

        $baris = array_map(static fn (array $b): array => [
            'id'            => (int) $b['id'],
            'kelompok_umur' => (string) $b['ku'],
            'ku_id'         => (int) $b['ku_id'],
            'nama'          => trim($b['nama'] . ' ' . ($b['kategori'] === 'mix' ? 'mixed' : $b['kategori'])),
            'nomor'         => self::labelNomor((string) $b['ku'], (string) $b['nama'], (string) $b['kategori']),
            'jenis'         => $b['jenis'] === 'beregu' ? 'Beregu' : 'Individu',
            'entri'         => (int) $b['entri'],
            'lunas'         => (int) $b['lunas'],
            'regu'          => (int) $b['regu'],
            'sekolah'       => (int) $b['sekolah'],
        ], $this->baca(
            'SELECT nl.id, nl.nama, nl.kategori, nl.jenis, ku.id AS ku_id, ku.nama AS ku,'
            . " COUNT(x.id) AS entri, SUM(x.status = 'lunas') AS lunas, COUNT(DISTINCT CASE WHEN nl.jenis = 'beregu' THEN CONCAT(x.pendaftaran_id, ':', COALESCE(x.regu, '')) END) AS regu,"
            . ' COUNT(DISTINCT x.sekolah) AS sekolah'
            . ' FROM {nomor_lomba} nl JOIN {kelompok_umur} ku ON ku.id = nl.kelompok_umur_id'
            . ' LEFT JOIN (SELECT an.id, an.nomor_lomba_id, an.regu, p.id AS pendaftaran_id, p.status, ' . self::SEKOLAH . ' AS sekolah'
            . ' FROM {atlet_nomor} an JOIN {atlet} a ON a.id = an.atlet_id JOIN {pendaftaran} p ON p.id = a.pendaftaran_id WHERE 1 = 1' . $sa . ') x ON x.nomor_lomba_id = nl.id'
            . ' WHERE (nl.aktif = 1 OR x.id IS NOT NULL)' . $sn
            . ' GROUP BY nl.id, nl.nama, nl.kategori, nl.jenis, ku.id, ku.nama, ku.urutan, nl.urutan ORDER BY ku.urutan, ku.id, nl.urutan, nl.id',
            array_merge($ia, $in),
        ));

        $berisi = array_values(array_filter($baris, static fn (array $b): bool => $b['entri'] > 0));
        $grafik = $berisi;
        $ket    = 'Entri setiap nomor; regu beregu dihitung per anggota.';

        if ($s->ku === null && count($grafik) > self::NOMOR_GRAFIK) {
            usort($grafik, static fn (array $a, array $b): int => $b['entri'] <=> $a['entri']);
            $grafik = array_slice($grafik, 0, self::NOMOR_GRAFIK);
            $ket    = self::NOMOR_GRAFIK . ' nomor dengan entri terbanyak. Pilih kelompok umur di saringan untuk melihat semua nomornya.';
        }

        $hasil['grafik']['nomor'] = self::grafik('batang', 'Entri per nomor lomba', $ket, array_column($grafik, 'nomor'), [
            ['nama' => 'Individu', 'data' => array_map(static fn (array $b): int => $b['jenis'] === 'Individu' ? $b['entri'] : 0, $grafik), 'warna' => 'biru'],
            ['nama' => 'Beregu (anggota)', 'data' => array_map(static fn (array $b): int => $b['jenis'] === 'Beregu' ? $b['entri'] : 0, $grafik), 'warna' => 'toska'],
        ], ['tumpuk' => true, 'satuan' => 'entri', 'lebar' => 'penuh', 'tabel' => 'per_nomor']);
        $hasil['tabel']['per_nomor'] = self::tabel('Entri per nomor lomba', [
            'kelompok_umur' => 'Kelompok umur',
            'nama'          => 'Nomor lomba',
            'jenis'         => 'Jenis',
            'entri'         => ['judul' => 'Entri', 'jenis' => 'angka'],
            'lunas'         => ['judul' => 'Entri Lunas', 'jenis' => 'angka'],
            'regu'          => ['judul' => 'Regu', 'jenis' => 'angka'],
            'sekolah'       => ['judul' => 'Sekolah', 'jenis' => 'angka'],
        ], $baris, true, 'Nomor beregu: Entri menghitung anggota, Regu menghitung regunya.');

        // Peta panas: baris nama nomor (tanpa kelompok umur), kolom kelompok umur.
        $peta  = [];
        $urut  = [];

        foreach ($baris as $b) {
            $peta[$b['nama']][$b['ku_id']] = ($peta[$b['nama']][$b['ku_id']] ?? 0) + $b['entri'];
            $urut[$b['nama']] ??= count($urut);
        }

        $peta = array_filter($peta, static fn (array $p): bool => array_sum($p) > 0);
        $ku   = array_filter($ku, static fn (int $id): bool => array_sum(array_map(static fn (array $p): int => $p[$id] ?? 0, $peta)) > 0, ARRAY_FILTER_USE_KEY);
        $seri = [];
        $tab  = [];

        foreach ($peta as $nama => $p) {
            $seri[] = ['nama' => (string) $nama, 'data' => array_map(static fn (int $id): int => $p[$id] ?? 0, array_keys($ku))];
            $tab[]  = ['nomor' => (string) $nama] + array_combine(array_map(static fn (int $id): string => 'ku_' . $id, array_keys($ku)), array_map(static fn (int $id): int => $p[$id] ?? 0, array_keys($ku))) + ['jumlah' => array_sum($p)];
        }

        $hasil['grafik']['peta'] = self::grafik('peta', 'Peta entri kelompok umur × nomor', 'Makin gelap makin banyak entri. Kotak kosong berarti nomor itu tidak ada atau belum berpeserta.', array_values($ku), $seri, [
            'lebar' => 'penuh', 'satuan' => 'entri', 'tabel' => 'peta',
        ]);
        $kolom = ['nomor' => 'Nomor lomba'];

        foreach ($ku as $id => $nama) {
            $kolom['ku_' . $id] = ['judul' => $nama, 'jenis' => 'angka'];
        }

        $hasil['tabel']['peta'] = self::tabel('Entri kelompok umur × nomor', $kolom + ['jumlah' => ['judul' => 'Jumlah', 'jenis' => 'angka']], $tab, true);
    }

    /**
     * @param array<string, mixed> $hasil
     */
    private function nomorPerAtlet(array &$hasil, AnalitikSaringan $s): void
    {
        [$sa, $ia] = $s->sql(['ku' => 'a.kelompok_umur_id', 'jk' => 'a.jenis_kelamin', 'kabupaten' => 'p.kabupaten']);
        $isi       = [];

        foreach ($this->baca(
            "SELECT LEAST(COALESCE(en.n, 0), 4) AS n, COUNT(*) AS atlet, SUM(a.jenis_kelamin = 'L') AS putra, SUM(a.jenis_kelamin = 'P') AS putri"
            . ' FROM {atlet} a JOIN {pendaftaran} p ON p.id = a.pendaftaran_id'
            . ' LEFT JOIN (SELECT atlet_id, COUNT(*) AS n FROM {atlet_nomor} GROUP BY atlet_id) en ON en.atlet_id = a.id'
            . ' WHERE 1 = 1' . $sa . ' GROUP BY 1 ORDER BY 1',
            $ia,
        ) as $b) {
            $isi[(int) $b['n']] = $b;
        }

        $baris = [];

        foreach ([1, 2, 3, 4] as $n) {
            $baris[] = [
                'banyak' => $n === 4 ? '4 nomor atau lebih' : $n . ' nomor',
                'putra'  => (int) ($isi[$n]['putra'] ?? 0),
                'putri'  => (int) ($isi[$n]['putri'] ?? 0),
                'atlet'  => (int) ($isi[$n]['atlet'] ?? 0),
            ];
        }

        if (isset($isi[0])) {
            array_unshift($baris, ['banyak' => 'Tanpa nomor', 'putra' => (int) $isi[0]['putra'], 'putri' => (int) $isi[0]['putri'], 'atlet' => (int) $isi[0]['atlet']]);
        }

        $hasil['grafik']['nomor_per_atlet'] = self::grafik('kolom', 'Banyak nomor per atlet', 'Atlet yang ikut satu, dua, atau lebih nomor', array_column($baris, 'banyak'), [
            ['nama' => 'Putra', 'data' => array_column($baris, 'putra'), 'warna' => 'biru'],
            ['nama' => 'Putri', 'data' => array_column($baris, 'putri'), 'warna' => 'merahMuda'],
        ], ['tumpuk' => true, 'satuan' => 'atlet', 'lebar' => 'sepertiga', 'tabel' => 'nomor_per_atlet']);
        $hasil['tabel']['nomor_per_atlet'] = self::tabel('Banyak nomor per atlet', [
            'banyak' => 'Banyak nomor',
            'putra'  => ['judul' => 'Putra', 'jenis' => 'angka'],
            'putri'  => ['judul' => 'Putri', 'jenis' => 'angka'],
            'atlet'  => ['judul' => 'Atlet', 'jenis' => 'angka'],
        ], $baris, true);
    }

    /**
     * Atlet yang ditolak panitia (K117), per kelompok umur dan daftarnya.
     *
     * @param array<int, string> $ku
     *
     * @return array{grafik: array<string, mixed>, tabel: array<string, mixed>}
     */
    private function ditolak(AnalitikSaringan $s, array $ku): array
    {
        [$sd, $id] = $s->sql(['jk' => 'ad.jenis_kelamin', 'kabupaten' => 'p.kabupaten']);

        if ($s->ku !== null) {
            $sd .= ' AND ad.kelompok_umur = ?';
            $id[] = $ku[$s->ku] ?? '';
        }

        try {
            $daftar = $this->baca(
                'SELECT ad.nama, ad.jenis_kelamin, ad.kelompok_umur, ad.nomor_lomba, ad.alasan, ad.biaya_individu, ad.dibuat_pada, p.nama_sekolah, p.kabupaten'
                . ' FROM {atlet_ditolak} ad JOIN {pendaftaran} p ON p.id = ad.pendaftaran_id WHERE 1 = 1' . $sd . ' ORDER BY ad.dibuat_pada, ad.id',
                $id,
            );
        } catch (Throwable) {
            $daftar = [];
        }

        $perKu = [];

        foreach ($daftar as $d) {
            $perKu[(string) $d['kelompok_umur']] = ($perKu[(string) $d['kelompok_umur']] ?? 0) + 1;
        }

        return [
            'grafik' => self::grafik('kolom', 'Atlet ditolak per kelompok umur', 'Ditolak panitia, tidak ikut lomba', array_keys($perKu), [
                ['nama' => 'Atlet ditolak', 'data' => array_values($perKu), 'warna' => 'merah'],
            ], ['satuan' => 'atlet', 'lebar' => 'sepertiga', 'tabel' => 'ditolak']),
            'tabel' => self::tabel('Atlet ditolak', [
                'nama'          => 'Nama',
                'jenis_kelamin' => 'Putra/putri',
                'kelompok_umur' => 'Kelompok umur',
                'sekolah'       => 'Sekolah',
                'kabupaten'     => 'Kabupaten',
                'nomor_lomba'   => 'Nomor lomba',
                'alasan'        => 'Alasan',
                'biaya'         => ['judul' => 'Biaya dikurangi', 'jenis' => 'rupiah'],
                'tanggal'       => 'Tanggal',
            ], array_map(static fn (array $d): array => [
                'nama'          => (string) $d['nama'],
                'jenis_kelamin' => AnalitikSaringan::JENIS_KELAMIN[$d['jenis_kelamin']] ?? (string) $d['jenis_kelamin'],
                'kelompok_umur' => (string) $d['kelompok_umur'],
                'sekolah'       => (string) $d['nama_sekolah'],
                'kabupaten'     => (string) $d['kabupaten'],
                'nomor_lomba'   => (string) $d['nomor_lomba'],
                'alasan'        => (string) $d['alasan'],
                'biaya'         => (int) $d['biaya_individu'],
                'tanggal'       => tanggal_id((string) $d['dibuat_pada']),
            ], $daftar)),
        ];
    }

    /**
     * @param array<string, mixed> $hasil
     */
    private function jam(array &$hasil, AnalitikSaringan $s): void
    {
        [$sp, $ip] = $s->sqlPendaftaran();
        $jam       = array_fill(0, 24, 0);

        foreach ($this->baca('SELECT HOUR(p.dibuat_pada) AS j, COUNT(*) AS n FROM {pendaftaran} p WHERE p.dibuat_pada IS NOT NULL' . $sp . ' GROUP BY HOUR(p.dibuat_pada)', $ip) as $b) {
            $jam[(int) $b['j']] = (int) $b['n'];
        }

        $label = array_map(static fn (int $j): string => sprintf('%02d.00', $j), range(0, 23));

        $hasil['grafik']['jam'] = self::grafik('kolom', 'Jam mendaftar', 'Jam berapa sekolah mengirim pendaftaran (WIB, semua hari)', $label, [
            ['nama' => 'Pendaftaran', 'data' => $jam, 'warna' => 'oranye'],
        ], ['satuan' => 'pendaftaran', 'lebar' => 'separuh', 'tabel' => 'jam']);
        $hasil['tabel']['jam'] = self::tabel('Pendaftaran per jam', [
            'jam'         => 'Jam',
            'pendaftaran' => ['judul' => 'Pendaftaran', 'jenis' => 'angka'],
        ], array_map(static fn (string $l, int $n): array => ['jam' => $l . '–' . substr($l, 0, 2) . '.59', 'pendaftaran' => $n], $label, $jam), true);
    }

    /**
     * Pengunjung halaman publik; tidak ikut saringan.
     *
     * @param array<string, mixed> $hasil
     */
    private function pengunjung(array &$hasil): void
    {
        try {
            $hari = (new Pengunjung($this->db))->perHari(Pengunjung::geser($this->hariIni, -(self::HARI_PENGUNJUNG - 1)), $this->hariIni);
        } catch (Throwable) {
            $hari = [];
        }

        $hasil['grafik']['pengunjung'] = self::grafik('garis', 'Pengunjung halaman publik', 'Pengunjung dan halaman dibuka per hari, ' . self::HARI_PENGUNJUNG . ' hari terakhir. Tidak ikut saringan.', array_map(self::tanggalPendek(...), array_column($hari, 'tanggal')), [
            ['nama' => 'Pengunjung', 'data' => array_column($hari, 'unik'), 'warna' => 'toska', 'jenis' => 'kolom'],
            ['nama' => 'Halaman dibuka', 'data' => array_column($hari, 'kunjungan'), 'warna' => 'ungu'],
        ], ['lebar' => 'separuh', 'tabel' => 'pengunjung']);
        $hasil['tabel']['pengunjung'] = self::tabel('Pengunjung halaman publik per hari', [
            'tanggal'   => 'Tanggal',
            'unik'      => ['judul' => 'Pengunjung', 'jenis' => 'angka'],
            'kunjungan' => ['judul' => 'Halaman dibuka', 'jenis' => 'angka'],
        ], array_map(static fn (array $h): array => ['tanggal' => tanggal_id($h['tanggal'])] + $h, $hari), true);
    }
}
