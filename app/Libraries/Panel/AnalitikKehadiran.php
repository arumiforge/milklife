<?php

namespace App\Libraries\Panel;

use App\Libraries\Pendaftaran\Kabupaten;

/**
 * Analitik bagian "Daftar ulang dan kehadiran" (F13-13): pendaftaran Lunas
 * yang sudah atau belum mengambil BIB (tabel `daftar_ulang`, F12-01), dan
 * atlet Ikut, Tidak ikut, atau belum diverifikasi (`atlet.ikut`) per
 * kelompok umur, kabupaten, dan nomor, serta daftar ulang per jam.
 *
 * Hanya pendaftaran Lunas, sama dengan halaman Daftar ulang (K195).
 */
final class AnalitikKehadiran extends AnalitikBagian
{
    public const NOMOR_GRAFIK = 25;

    private const SEKOLAH = "COALESCE(NULLIF(p.npsn, ''), CONCAT('#', p.id))";

    private const IKUT = "SUM(a.ikut = 1) AS ikut, SUM(a.ikut = 0) AS tidak_ikut, SUM(a.ikut IS NULL) AS belum, COUNT(*) AS atlet";

    public function susun(AnalitikSaringan $s): array
    {
        [$sa, $ia] = $s->sql(['ku' => 'a.kelompok_umur_id', 'jk' => 'a.jenis_kelamin', 'kabupaten' => 'p.kabupaten']);
        [$sp, $ip] = $s->sqlPendaftaran();

        $atlet = $this->baca('SELECT ' . self::IKUT . " FROM {atlet} a JOIN {pendaftaran} p ON p.id = a.pendaftaran_id WHERE p.status = 'lunas'" . $sa, $ia)[0];
        $daftar = $this->baca(
            'SELECT COUNT(*) AS semua, SUM(EXISTS (SELECT 1 FROM {daftar_ulang} du WHERE du.pendaftaran_id = p.id AND du.bib_diambil_pada IS NOT NULL)) AS sudah'
            . " FROM {pendaftaran} p WHERE p.status = 'lunas'" . $sp,
            $ip,
        )[0];

        $semua  = (int) $daftar['semua'];
        $sudah  = (int) $daftar['sudah'];
        $jumlah = (int) $atlet['atlet'];

        $hasil = [
            'angka' => [
                self::angka('Pendaftaran Lunas', $semua),
                self::angka('Sudah daftar ulang', $sudah, 'BIB sudah diambil'),
                self::angka('Belum daftar ulang', $semua - $sudah),
                self::angka('Atlet Lunas', $jumlah),
                self::angka('Atlet Ikut', (int) $atlet['ikut']),
                self::angka('Atlet Tidak ikut', (int) $atlet['tidak_ikut'], 'tidak masuk pembagian heat'),
                self::angka('Belum diverifikasi', (int) $atlet['belum']),
            ],
            'grafik' => [
                'sekolah' => self::grafik('donat', 'Pendaftaran yang sudah daftar ulang', 'Pendaftaran Lunas yang BIB-nya sudah diambil', ['Sudah', 'Belum'], [
                    ['nama' => 'Pendaftaran', 'data' => [$sudah, $semua - $sudah]],
                ], ['lebar' => 'sepertiga', 'satuan' => 'pendaftaran', 'warna' => ['hijau', 'abu'], 'tabel' => 'per_sekolah']),
                'atlet' => self::grafik('donat', 'Verifikasi atlet', 'Atlet dari pendaftaran Lunas', ['Ikut', 'Tidak ikut', 'Belum diverifikasi'], [
                    ['nama' => 'Atlet', 'data' => [(int) $atlet['ikut'], (int) $atlet['tidak_ikut'], (int) $atlet['belum']]],
                ], ['lebar' => 'sepertiga', 'satuan' => 'atlet', 'warna' => ['hijau', 'merah', 'abu'], 'tabel' => 'per_ku']),
            ],
            'tabel' => [],
            'catatan' => 'Hanya pendaftaran Lunas.',
        ];

        $this->perKelompokUmur($hasil, $s);
        $this->perKabupaten($hasil, $s);
        $this->perSekolah($hasil, $s);
        $this->perNomor($hasil, $s);
        $this->perJam($hasil, $s);

        return $hasil;
    }

    /**
     * Seri Ikut, Tidak ikut, Belum untuk grafik bertumpuk.
     *
     * @param list<array<string, mixed>> $baris
     *
     * @return list<array{nama: string, data: list<int>, warna: string}>
     */
    private static function seriIkut(array $baris): array
    {
        return [
            ['nama' => 'Ikut', 'data' => array_map('intval', array_column($baris, 'ikut')), 'warna' => 'hijau'],
            ['nama' => 'Tidak ikut', 'data' => array_map('intval', array_column($baris, 'tidak_ikut')), 'warna' => 'merah'],
            ['nama' => 'Belum diverifikasi', 'data' => array_map('intval', array_column($baris, 'belum')), 'warna' => 'abu'],
        ];
    }

    /**
     * @return array<string, array{judul: string, jenis: string}>
     */
    private static function kolomIkut(): array
    {
        return [
            'atlet'      => ['judul' => 'Atlet Lunas', 'jenis' => 'angka'],
            'ikut'       => ['judul' => 'Ikut', 'jenis' => 'angka'],
            'tidak_ikut' => ['judul' => 'Tidak ikut', 'jenis' => 'angka'],
            'belum'      => ['judul' => 'Belum diverifikasi', 'jenis' => 'angka'],
        ];
    }

    /**
     * @param array<string, mixed> $hasil
     */
    private function perKelompokUmur(array &$hasil, AnalitikSaringan $s): void
    {
        [$sa, $ia] = $s->sql(['jk' => 'a.jenis_kelamin', 'kabupaten' => 'p.kabupaten']);
        $isi       = array_column($this->baca(
            'SELECT a.kelompok_umur_id AS ku, ' . self::IKUT . " FROM {atlet} a JOIN {pendaftaran} p ON p.id = a.pendaftaran_id WHERE p.status = 'lunas'" . $sa . ' GROUP BY a.kelompok_umur_id',
            $ia,
        ), null, 'ku');
        $baris = [];

        foreach ($this->kelompokUmur($s) as $id => $nama) {
            $baris[] = ['kelompok_umur' => $nama] + array_map('intval', array_intersect_key($isi[$id] ?? [], self::kolomIkut())) + ['atlet' => 0, 'ikut' => 0, 'tidak_ikut' => 0, 'belum' => 0];
        }

        $hasil['grafik']['ku'] = self::grafik('kolom', 'Verifikasi atlet per kelompok umur', 'Ikut, Tidak ikut, dan belum diverifikasi', array_column($baris, 'kelompok_umur'), self::seriIkut($baris), [
            'tumpuk' => true, 'satuan' => 'atlet', 'lebar' => 'sepertiga', 'tabel' => 'per_ku',
        ]);
        $hasil['tabel']['per_ku'] = self::tabel('Verifikasi atlet per kelompok umur', ['kelompok_umur' => 'Kelompok umur'] + self::kolomIkut(), $baris, true);
    }

    /**
     * @param array<string, mixed> $hasil
     */
    private function perKabupaten(array &$hasil, AnalitikSaringan $s): void
    {
        [$sa, $ia] = $s->sql(['ku' => 'a.kelompok_umur_id', 'jk' => 'a.jenis_kelamin', 'kabupaten' => 'p.kabupaten']);
        [$sp, $ip] = $s->sqlPendaftaran();
        $kosong    = ['pendaftaran' => 0, 'sudah' => 0, 'belum_ambil' => 0, 'atlet' => 0, 'ikut' => 0, 'tidak_ikut' => 0, 'belum' => 0];
        $isi       = $s->kabupaten === null ? array_fill_keys(Kabupaten::semua(), $kosong) : [];

        $tambah = static function (string $kab, array $nilai) use (&$isi, $kosong): void {
            $nama       = Kabupaten::baku($kab) ?? ($kab === '' ? 'Lainnya' : $kab);
            $isi[$nama] ??= $kosong;

            foreach ($nilai as $k => $n) {
                $isi[$nama][$k] += (int) $n;
            }
        };

        foreach ($this->baca(
            "SELECT COALESCE(p.kabupaten, '') AS kabupaten, " . self::IKUT . " FROM {atlet} a JOIN {pendaftaran} p ON p.id = a.pendaftaran_id WHERE p.status = 'lunas'" . $sa . ' GROUP BY 1',
            $ia,
        ) as $b) {
            $tambah((string) $b['kabupaten'], ['atlet' => $b['atlet'], 'ikut' => $b['ikut'], 'tidak_ikut' => $b['tidak_ikut'], 'belum' => $b['belum']]);
        }

        foreach ($this->baca(
            "SELECT COALESCE(p.kabupaten, '') AS kabupaten, COUNT(*) AS pendaftaran,"
            . ' SUM(EXISTS (SELECT 1 FROM {daftar_ulang} du WHERE du.pendaftaran_id = p.id AND du.bib_diambil_pada IS NOT NULL)) AS sudah'
            . " FROM {pendaftaran} p WHERE p.status = 'lunas'" . $sp . ' GROUP BY 1',
            $ip,
        ) as $b) {
            $tambah((string) $b['kabupaten'], ['pendaftaran' => $b['pendaftaran'], 'sudah' => $b['sudah'], 'belum_ambil' => (int) $b['pendaftaran'] - (int) $b['sudah']]);
        }

        $baris = [];

        foreach ($isi as $nama => $b) {
            $baris[] = ['kabupaten' => $nama] + $b;
        }

        $hasil['grafik']['kabupaten_sekolah'] = self::grafik('batang', 'Daftar ulang per kabupaten', 'Pendaftaran Lunas yang sudah dan belum mengambil BIB', array_column($baris, 'kabupaten'), [
            ['nama' => 'Sudah', 'data' => array_column($baris, 'sudah'), 'warna' => 'hijau'],
            ['nama' => 'Belum', 'data' => array_column($baris, 'belum_ambil'), 'warna' => 'abu'],
        ], ['tumpuk' => true, 'satuan' => 'pendaftaran', 'tabel' => 'per_kabupaten']);
        $hasil['grafik']['kabupaten'] = self::grafik('batang', 'Verifikasi atlet per kabupaten', 'Ikut, Tidak ikut, dan belum diverifikasi', array_column($baris, 'kabupaten'), self::seriIkut($baris), [
            'tumpuk' => true, 'satuan' => 'atlet', 'tabel' => 'per_kabupaten',
        ]);
        $hasil['tabel']['per_kabupaten'] = self::tabel('Daftar ulang dan verifikasi per kabupaten', [
            'kabupaten'   => 'Kabupaten',
            'pendaftaran' => ['judul' => 'Pendaftaran Lunas', 'jenis' => 'angka'],
            'sudah'       => ['judul' => 'Sudah daftar ulang', 'jenis' => 'angka'],
            'belum_ambil' => ['judul' => 'Belum daftar ulang', 'jenis' => 'angka'],
        ] + self::kolomIkut(), $baris, true);
    }

    /**
     * Satu baris per pendaftaran Lunas.
     *
     * @param array<string, mixed> $hasil
     */
    private function perSekolah(array &$hasil, AnalitikSaringan $s): void
    {
        [$sa, $ia] = $s->sql(['ku' => 'a.kelompok_umur_id', 'jk' => 'a.jenis_kelamin']);
        [$sp, $ip] = $s->sqlPendaftaran();

        $baris = array_map(static fn (array $b): array => [
            'id_pendaftaran' => (string) $b['id_pendaftaran'],
            'sekolah'        => (string) $b['nama_sekolah'],
            'kabupaten'      => Kabupaten::baku($b['kabupaten']) ?? (string) $b['kabupaten'],
            'daftar_ulang'   => $b['bib_diambil_pada'] === null ? 'Belum' : 'Sudah',
            'waktu'          => $b['bib_diambil_pada'] === null ? '' : tanggal_id((string) $b['bib_diambil_pada'], true),
            'atlet'          => (int) $b['atlet'],
            'ikut'           => (int) $b['ikut'],
            'tidak_ikut'     => (int) $b['tidak_ikut'],
            'belum'          => (int) $b['belum'],
        ], $this->baca(
            'SELECT p.id_pendaftaran, p.nama_sekolah, p.kabupaten, du.bib_diambil_pada,'
            . ' COALESCE(x.atlet, 0) AS atlet, COALESCE(x.ikut, 0) AS ikut, COALESCE(x.tidak_ikut, 0) AS tidak_ikut, COALESCE(x.belum, 0) AS belum'
            . ' FROM {pendaftaran} p'
            . ' LEFT JOIN (SELECT pendaftaran_id, MIN(bib_diambil_pada) AS bib_diambil_pada FROM {daftar_ulang} WHERE bib_diambil_pada IS NOT NULL GROUP BY pendaftaran_id) du ON du.pendaftaran_id = p.id'
            . ' LEFT JOIN (SELECT a.pendaftaran_id, ' . self::IKUT . ' FROM {atlet} a WHERE 1 = 1' . $sa . ' GROUP BY a.pendaftaran_id) x ON x.pendaftaran_id = p.id'
            . " WHERE p.status = 'lunas'" . $sp . ' ORDER BY du.bib_diambil_pada IS NULL DESC, p.nama_sekolah, p.id',
            array_merge($ia, $ip),
        ));

        $hasil['tabel']['per_sekolah'] = self::tabel('Daftar ulang per pendaftaran', [
            'id_pendaftaran' => 'ID pendaftaran',
            'sekolah'        => 'Sekolah',
            'kabupaten'      => 'Kabupaten',
            'daftar_ulang'   => 'Daftar ulang',
            'waktu'          => 'BIB diambil',
        ] + self::kolomIkut(), $baris, true, 'Yang belum daftar ulang tampil paling atas.');
    }

    /**
     * @param array<string, mixed> $hasil
     */
    private function perNomor(array &$hasil, AnalitikSaringan $s): void
    {
        [$sn, $in] = $s->sql(['ku' => 'nl.kelompok_umur_id', 'kategori' => 'nl.kategori']);
        [$sa, $ia] = $s->sql(['jk' => 'a.jenis_kelamin', 'kabupaten' => 'p.kabupaten']);

        $baris = array_map(static fn (array $b): array => [
            'kelompok_umur' => (string) $b['ku'],
            'nama'          => trim($b['nama'] . ' ' . ($b['kategori'] === 'mix' ? 'mixed' : $b['kategori'])),
            'nomor'         => self::labelNomor((string) $b['ku'], (string) $b['nama'], (string) $b['kategori']),
            'atlet'         => (int) $b['atlet'],
            'ikut'          => (int) $b['ikut'],
            'tidak_ikut'    => (int) $b['tidak_ikut'],
            'belum'         => (int) $b['belum'],
        ], $this->baca(
            'SELECT nl.nama, nl.kategori, ku.nama AS ku, ' . self::IKUT
            . ' FROM {atlet_nomor} an JOIN {atlet} a ON a.id = an.atlet_id JOIN {pendaftaran} p ON p.id = a.pendaftaran_id'
            . ' JOIN {nomor_lomba} nl ON nl.id = an.nomor_lomba_id JOIN {kelompok_umur} ku ON ku.id = nl.kelompok_umur_id'
            . " WHERE p.status = 'lunas'" . $sa . $sn
            . ' GROUP BY nl.id, nl.nama, nl.kategori, ku.nama, ku.urutan, ku.id, nl.urutan ORDER BY ku.urutan, ku.id, nl.urutan, nl.id',
            array_merge($ia, $in),
        ));

        $grafik = $baris;
        $ket    = 'Entri atlet Lunas per nomor';

        if ($s->ku === null && count($grafik) > self::NOMOR_GRAFIK) {
            usort($grafik, static fn (array $a, array $b): int => [$b['tidak_ikut'] + $b['belum'], $b['atlet']] <=> [$a['tidak_ikut'] + $a['belum'], $a['atlet']]);
            $grafik = array_slice($grafik, 0, self::NOMOR_GRAFIK);
            $ket    = self::NOMOR_GRAFIK . ' nomor dengan atlet Tidak ikut dan belum diverifikasi terbanyak. Pilih kelompok umur untuk melihat semua nomornya.';
        }

        $hasil['grafik']['nomor'] = self::grafik('batang', 'Verifikasi atlet per nomor lomba', $ket, array_column($grafik, 'nomor'), self::seriIkut($grafik), [
            'tumpuk' => true, 'satuan' => 'atlet', 'lebar' => 'penuh', 'tabel' => 'per_nomor',
        ]);
        $hasil['tabel']['per_nomor'] = self::tabel('Verifikasi atlet per nomor lomba', [
            'kelompok_umur' => 'Kelompok umur',
            'nama'          => 'Nomor lomba',
            'atlet'         => ['judul' => 'Entri Lunas', 'jenis' => 'angka'],
        ] + array_slice(self::kolomIkut(), 1, null, true), $baris, true);
    }

    /**
     * BIB diambil dan atlet diverifikasi per jam, setiap tanggal yang berisi.
     *
     * @param array<string, mixed> $hasil
     */
    private function perJam(array &$hasil, AnalitikSaringan $s): void
    {
        [$sa, $ia] = $s->sql(['ku' => 'a.kelompok_umur_id', 'jk' => 'a.jenis_kelamin', 'kabupaten' => 'p.kabupaten']);
        [$sp, $ip] = $s->sqlPendaftaran();
        $isi       = [];

        foreach ($this->baca(
            'SELECT DATE(du.bib_diambil_pada) AS t, HOUR(du.bib_diambil_pada) AS j, COUNT(DISTINCT du.pendaftaran_id) AS n FROM {daftar_ulang} du JOIN {pendaftaran} p ON p.id = du.pendaftaran_id'
            . " WHERE du.bib_diambil_pada IS NOT NULL AND p.status = 'lunas'" . $sp . ' GROUP BY 1, 2',
            $ip,
        ) as $b) {
            $isi[$b['t']][(int) $b['j']]['bib'] = (int) $b['n'];
        }

        foreach ($this->baca(
            "SELECT DATE(a.ikut_pada) AS t, HOUR(a.ikut_pada) AS j, SUM(a.ikut = 1) AS ikut, SUM(a.ikut = 0) AS tidak_ikut FROM {atlet} a JOIN {pendaftaran} p ON p.id = a.pendaftaran_id"
            . " WHERE a.ikut_pada IS NOT NULL AND a.ikut IS NOT NULL AND p.status = 'lunas'" . $sa . ' GROUP BY 1, 2',
            $ia,
        ) as $b) {
            $isi[$b['t']][(int) $b['j']]['ikut']       = (int) $b['ikut'];
            $isi[$b['t']][(int) $b['j']]['tidak_ikut'] = (int) $b['tidak_ikut'];
        }

        ksort($isi);
        $baris = [];

        foreach ($isi as $tanggal => $jam) {
            for ($j = min(array_keys($jam)); $j <= max(array_keys($jam)); $j++) {
                $baris[] = [
                    'label'      => self::tanggalPendek((string) $tanggal) . ' ' . sprintf('%02d.00', $j),
                    'tanggal'    => tanggal_id((string) $tanggal),
                    'jam'        => sprintf('%02d.00–%02d.59', $j, $j),
                    'bib'        => $jam[$j]['bib'] ?? 0,
                    'ikut'       => $jam[$j]['ikut'] ?? 0,
                    'tidak_ikut' => $jam[$j]['tidak_ikut'] ?? 0,
                ];
            }
        }

        $hasil['grafik']['per_jam'] = self::grafik('kolom', 'Daftar ulang per jam', 'Pendaftaran yang mengambil BIB dan atlet yang diverifikasi, per jam (WIB)', array_column($baris, 'label'), [
            ['nama' => 'BIB diambil (pendaftaran)', 'data' => array_column($baris, 'bib'), 'warna' => 'biru'],
            ['nama' => 'Atlet Ikut', 'data' => array_column($baris, 'ikut'), 'warna' => 'hijau'],
            ['nama' => 'Atlet Tidak ikut', 'data' => array_column($baris, 'tidak_ikut'), 'warna' => 'merah'],
        ], ['lebar' => 'penuh', 'tabel' => 'per_jam']);
        $hasil['tabel']['per_jam'] = self::tabel('Daftar ulang per jam', [
            'tanggal'    => 'Tanggal',
            'jam'        => 'Jam',
            'bib'        => ['judul' => 'BIB diambil (pendaftaran)', 'jenis' => 'angka'],
            'ikut'       => ['judul' => 'Atlet Ikut', 'jenis' => 'angka'],
            'tidak_ikut' => ['judul' => 'Atlet Tidak ikut', 'jenis' => 'angka'],
        ], $baris, true);
    }
}
