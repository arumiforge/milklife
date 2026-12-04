<?php

namespace App\Libraries\Panel;

use App\Libraries\Jenjang;
use App\Libraries\Pendaftaran\Kabupaten;

/**
 * Analitik bagian "Keuangan" (F13-13): tagihan, lunas, dan belum dibayar
 * (rupiah bulat, K60) per kabupaten, jenjang, kelompok umur, dan sekolah,
 * pembayaran per hari (`pendaftaran.waktu_lunas`), dan rata-rata per sekolah.
 *
 * Tagihan dihitung per pendaftaran (`pendaftaran.total`), jadi hanya
 * saringan kabupaten yang berlaku. Tagihan per kelompok umur dihitung dari
 * biaya tiap nomor individu (`atlet_nomor.biaya`) dan biaya regu
 * (`pendaftaran_beregu.biaya_tim`).
 *
 * Pendaftaran susulan (F14-18, K258) tidak dihitung sama sekali: biayanya 0
 * dan pembayarannya diurus panitia di luar sistem.
 */
final class AnalitikKeuangan extends AnalitikBagian
{
    private const SEKOLAH = "COALESCE(NULLIF(p.npsn, ''), CONCAT('#', p.id))";

    private const UANG = "COALESCE(SUM(p.total), 0) AS tagihan, COALESCE(SUM(CASE WHEN p.status = 'lunas' THEN p.total END), 0) AS lunas,"
        . " COALESCE(SUM(CASE WHEN p.status = 'lunas' THEN 0 ELSE p.total END), 0) AS belum, COUNT(*) AS pendaftaran";

    /**
     * Saringan kabupaten ditambah syarat tanpa pendaftaran susulan (K258).
     *
     * @return array{0: string, 1: list<mixed>}
     */
    private static function saringan(AnalitikSaringan $s): array
    {
        [$sk, $ik] = $s->sql(['kabupaten' => 'p.kabupaten']);

        return [$sk . ' AND p.susulan = 0', $ik];
    }

    public function susun(AnalitikSaringan $s): array
    {
        [$sk, $ik] = self::saringan($s);

        $t = $this->baca('SELECT ' . self::UANG . ', COUNT(DISTINCT ' . self::SEKOLAH . ') AS sekolah, SUM(p.status = \'lunas\') AS jumlah_lunas FROM {pendaftaran} p WHERE 1 = 1' . $sk, $ik)[0];
        $atlet = (int) $this->baca('SELECT COUNT(*) AS n FROM {atlet} a JOIN {pendaftaran} p ON p.id = a.pendaftaran_id WHERE 1 = 1' . $sk, $ik)[0]['n'];

        $tagihan = (int) $t['tagihan'];
        $sekolah = (int) $t['sekolah'];

        $hasil = [
            'angka' => [
                self::angka('Tagihan', $tagihan, (int) $t['pendaftaran'] . ' pendaftaran', 'rupiah'),
                self::angka('Lunas', (int) $t['lunas'], (int) $t['jumlah_lunas'] . ' pendaftaran' . ($tagihan > 0 ? ', ' . (int) round((int) $t['lunas'] / $tagihan * 100) . '% dari tagihan' : ''), 'rupiah'),
                self::angka('Belum dibayar', (int) $t['belum'], ((int) $t['pendaftaran'] - (int) $t['jumlah_lunas']) . ' pendaftaran', 'rupiah'),
                self::angka('Rata-rata per sekolah', $sekolah > 0 ? (int) round($tagihan / $sekolah) : 0, $sekolah . ' sekolah', 'rupiah'),
                self::angka('Rata-rata per atlet', $atlet > 0 ? (int) round($tagihan / $atlet) : 0, $atlet . ' atlet', 'rupiah'),
            ],
            'grafik' => [
                'status' => self::grafik('donat', 'Lunas dan belum dibayar', 'Rupiah dari semua tagihan', ['Lunas', 'Belum dibayar'], [
                    ['nama' => 'Rupiah', 'data' => [(int) $t['lunas'], (int) $t['belum']]],
                ], ['lebar' => 'sepertiga', 'satuan' => 'rupiah', 'warna' => ['hijau', 'oranye'], 'tabel' => 'per_kabupaten']),
            ],
            'tabel'   => [],
            'catatan' => 'Tagihan dihitung per pendaftaran, jadi hanya saringan kabupaten yang berlaku di Keuangan.',
        ];

        $this->perKabupatenDanJenjang($hasil, $s);
        $this->perKelompokUmur($hasil, $s);
        $this->perHari($hasil, $s);
        $this->perSekolah($hasil, $s);

        return $hasil;
    }

    /**
     * @return array<string, array{judul: string, jenis: string}>
     */
    private static function kolomUang(): array
    {
        return [
            'pendaftaran' => ['judul' => 'Pendaftaran', 'jenis' => 'angka'],
            'tagihan'     => ['judul' => 'Tagihan', 'jenis' => 'rupiah'],
            'lunas'       => ['judul' => 'Lunas', 'jenis' => 'rupiah'],
            'belum'       => ['judul' => 'Belum dibayar', 'jenis' => 'rupiah'],
            'rata'        => ['judul' => 'Rata-rata per pendaftaran', 'jenis' => 'rupiah'],
        ];
    }

    /**
     * @param array<string, mixed> $b
     *
     * @return array<string, int>
     */
    private static function uang(array $b): array
    {
        $n = (int) ($b['pendaftaran'] ?? 0);

        return [
            'pendaftaran' => $n,
            'tagihan'     => (int) ($b['tagihan'] ?? 0),
            'lunas'       => (int) ($b['lunas'] ?? 0),
            'belum'       => (int) ($b['belum'] ?? 0),
            'rata'        => $n > 0 ? (int) round((int) $b['tagihan'] / $n) : 0,
        ];
    }

    /**
     * @param list<array<string, mixed>> $baris
     *
     * @return list<array{nama: string, data: list<int>, warna: string}>
     */
    private static function seriUang(array $baris): array
    {
        return [
            ['nama' => 'Lunas', 'data' => array_column($baris, 'lunas'), 'warna' => 'hijau'],
            ['nama' => 'Belum dibayar', 'data' => array_column($baris, 'belum'), 'warna' => 'oranye'],
        ];
    }

    /**
     * @param array<string, mixed> $hasil
     */
    private function perKabupatenDanJenjang(array &$hasil, AnalitikSaringan $s): void
    {
        [$sk, $ik] = self::saringan($s);
        $isi       = $s->kabupaten === null ? array_fill_keys(Kabupaten::semua(), self::uang([])) : [];

        foreach ($this->baca("SELECT COALESCE(NULLIF(p.kabupaten, ''), 'Lainnya') AS kabupaten, " . self::UANG . ' FROM {pendaftaran} p WHERE 1 = 1' . $sk . ' GROUP BY 1', $ik) as $b) {
            $nama = Kabupaten::baku($b['kabupaten']) ?? (string) $b['kabupaten'];
            $lama = $isi[$nama] ?? self::uang([]);
            $isi[$nama] = self::uang([
                'pendaftaran' => $lama['pendaftaran'] + (int) $b['pendaftaran'],
                'tagihan'     => $lama['tagihan'] + (int) $b['tagihan'],
                'lunas'       => $lama['lunas'] + (int) $b['lunas'],
                'belum'       => $lama['belum'] + (int) $b['belum'],
            ]);
        }

        $baris = [];

        foreach ($isi as $nama => $u) {
            $baris[] = ['kabupaten' => $nama] + $u;
        }

        $hasil['grafik']['kabupaten'] = self::grafik('batang', 'Tagihan per kabupaten', 'Lunas dan belum dibayar', array_column($baris, 'kabupaten'), self::seriUang($baris), [
            'tumpuk' => true, 'satuan' => 'rupiah', 'lebar' => 'separuh', 'tabel' => 'per_kabupaten',
        ]);
        $hasil['tabel']['per_kabupaten'] = self::tabel('Keuangan per kabupaten', ['kabupaten' => 'Kabupaten'] + self::kolomUang(), $baris, true);

        $jenjang = array_fill_keys(Jenjang::kode(), self::uang([]));

        foreach ($this->baca('SELECT p.jenjang, ' . self::UANG . ' FROM {pendaftaran} p WHERE 1 = 1' . $sk . ' GROUP BY p.jenjang', $ik) as $b) {
            if (isset($jenjang[$b['jenjang']])) {
                $jenjang[$b['jenjang']] = self::uang($b);
            }
        }

        $baris = [];

        foreach ($jenjang as $kode => $u) {
            $baris[] = ['jenjang' => Jenjang::semua()[$kode] ?? $kode] + $u;
        }

        $hasil['grafik']['jenjang'] = self::grafik('kolom', 'Tagihan per jenjang', 'Lunas dan belum dibayar', array_column($baris, 'jenjang'), self::seriUang($baris), [
            'tumpuk' => true, 'satuan' => 'rupiah', 'lebar' => 'sepertiga', 'tabel' => 'per_jenjang',
        ]);
        $hasil['tabel']['per_jenjang'] = self::tabel('Keuangan per jenjang', ['jenjang' => 'Jenjang'] + self::kolomUang(), $baris, true);
    }

    /**
     * @param array<string, mixed> $hasil
     */
    private function perKelompokUmur(array &$hasil, AnalitikSaringan $s): void
    {
        [$sk, $ik] = self::saringan($s);
        $isi       = [];

        foreach ($this->baca(
            "SELECT a.kelompok_umur_id AS ku, COALESCE(SUM(an.biaya), 0) AS rupiah, COALESCE(SUM(CASE WHEN p.status = 'lunas' THEN an.biaya END), 0) AS lunas"
            . ' FROM {atlet_nomor} an JOIN {atlet} a ON a.id = an.atlet_id JOIN {pendaftaran} p ON p.id = a.pendaftaran_id'
            . ' WHERE an.biaya IS NOT NULL' . $sk . ' GROUP BY a.kelompok_umur_id',
            $ik,
        ) as $b) {
            $isi[(int) $b['ku']]['individu'] = (int) $b['rupiah'];
            $isi[(int) $b['ku']]['lunas']    = (int) $b['lunas'];
        }

        foreach ($this->baca(
            "SELECT nl.kelompok_umur_id AS ku, COALESCE(SUM(pb.biaya_tim), 0) AS rupiah, COALESCE(SUM(CASE WHEN p.status = 'lunas' THEN pb.biaya_tim END), 0) AS lunas"
            . ' FROM {pendaftaran_beregu} pb JOIN {nomor_lomba} nl ON nl.id = pb.nomor_lomba_id JOIN {pendaftaran} p ON p.id = pb.pendaftaran_id'
            . ' WHERE 1 = 1' . $sk . ' GROUP BY nl.kelompok_umur_id',
            $ik,
        ) as $b) {
            $isi[(int) $b['ku']]['beregu'] = (int) $b['rupiah'];
            $isi[(int) $b['ku']]['lunas']  = ($isi[(int) $b['ku']]['lunas'] ?? 0) + (int) $b['lunas'];
        }

        $baris = [];

        foreach ($this->kelompokUmur(new AnalitikSaringan()) as $id => $nama) {
            $individu = $isi[$id]['individu'] ?? 0;
            $beregu   = $isi[$id]['beregu'] ?? 0;
            $baris[]  = [
                'kelompok_umur' => $nama,
                'individu'      => $individu,
                'beregu'        => $beregu,
                'jumlah'        => $individu + $beregu,
                'lunas'         => $isi[$id]['lunas'] ?? 0,
                'belum'         => $individu + $beregu - ($isi[$id]['lunas'] ?? 0),
            ];
        }

        $hasil['grafik']['ku'] = self::grafik('kolom', 'Tagihan per kelompok umur', 'Biaya nomor individu dan biaya regu', array_column($baris, 'kelompok_umur'), [
            ['nama' => 'Individu', 'data' => array_column($baris, 'individu'), 'warna' => 'biru'],
            ['nama' => 'Beregu', 'data' => array_column($baris, 'beregu'), 'warna' => 'toska'],
        ], ['tumpuk' => true, 'satuan' => 'rupiah', 'lebar' => 'separuh', 'tabel' => 'per_ku']);
        $hasil['tabel']['per_ku'] = self::tabel('Tagihan per kelompok umur', [
            'kelompok_umur' => 'Kelompok umur',
            'individu'      => ['judul' => 'Biaya individu', 'jenis' => 'rupiah'],
            'beregu'        => ['judul' => 'Biaya regu', 'jenis' => 'rupiah'],
            'jumlah'        => ['judul' => 'Jumlah', 'jenis' => 'rupiah'],
            'lunas'         => ['judul' => 'Lunas', 'jenis' => 'rupiah'],
            'belum'         => ['judul' => 'Belum dibayar', 'jenis' => 'rupiah'],
        ], $baris, true, 'Dihitung dari biaya tiap nomor saat didaftarkan. Bila tagihan pernah diubah admin, jumlahnya bisa sedikit berbeda dari tagihan pendaftaran.');
    }

    /**
     * Tagihan masuk (tanggal daftar) dan pelunasan (tanggal ditandai Lunas) per hari.
     *
     * @param array<string, mixed> $hasil
     */
    private function perHari(array &$hasil, AnalitikSaringan $s): void
    {
        [$sk, $ik] = self::saringan($s);
        $hari      = [];

        foreach ($this->baca('SELECT DATE(p.dibuat_pada) AS t, COALESCE(SUM(p.total), 0) AS n FROM {pendaftaran} p WHERE p.dibuat_pada IS NOT NULL' . $sk . ' GROUP BY 1', $ik) as $b) {
            $hari[$b['t']]['tagihan'] = (int) $b['n'];
        }

        foreach ($this->baca("SELECT DATE(p.waktu_lunas) AS t, COALESCE(SUM(p.total), 0) AS n, COUNT(*) AS jumlah FROM {pendaftaran} p WHERE p.status = 'lunas' AND p.waktu_lunas IS NOT NULL" . $sk . ' GROUP BY 1', $ik) as $b) {
            $hari[$b['t']]['lunas']         = (int) $b['n'];
            $hari[$b['t']]['jumlah_lunas']  = (int) $b['jumlah'];
        }

        ksort($hari);
        $baris = [];

        if ($hari !== []) {
            $tt = 0;
            $tl = 0;

            foreach (self::rentangTanggal((string) array_key_first($hari), (string) array_key_last($hari)) as $t) {
                $tt += $hari[$t]['tagihan'] ?? 0;
                $tl += $hari[$t]['lunas'] ?? 0;
                $baris[] = [
                    'tanggal'       => tanggal_id($t),
                    'label'         => self::tanggalPendek($t),
                    'tagihan'       => $hari[$t]['tagihan'] ?? 0,
                    'lunas'         => $hari[$t]['lunas'] ?? 0,
                    'jumlah_lunas'  => $hari[$t]['jumlah_lunas'] ?? 0,
                    'tagihan_total' => $tt,
                    'lunas_total'   => $tl,
                ];
            }
        }

        $label = array_column($baris, 'label');

        $hasil['grafik']['kumulatif'] = self::grafik('garis', 'Tagihan dan pelunasan bertambah', 'Jumlah sampai hari itu. Pelunasan menurut tanggal pendaftaran ditandai Lunas.', $label, [
            ['nama' => 'Tagihan', 'data' => array_column($baris, 'tagihan_total'), 'warna' => 'oranye'],
            ['nama' => 'Lunas', 'data' => array_column($baris, 'lunas_total'), 'warna' => 'hijau'],
        ], ['satuan' => 'rupiah', 'lebar' => 'penuh', 'tabel' => 'per_hari']);
        $hasil['grafik']['harian'] = self::grafik('kolom', 'Tagihan dan pelunasan per hari', 'Tagihan dari pendaftaran baru dan rupiah yang ditandai Lunas hari itu', $label, [
            ['nama' => 'Tagihan baru', 'data' => array_column($baris, 'tagihan'), 'warna' => 'oranye'],
            ['nama' => 'Ditandai Lunas', 'data' => array_column($baris, 'lunas'), 'warna' => 'hijau'],
        ], ['satuan' => 'rupiah', 'lebar' => 'penuh', 'tabel' => 'per_hari']);
        $hasil['tabel']['per_hari'] = self::tabel('Tagihan dan pelunasan per hari', [
            'tanggal'       => 'Tanggal',
            'tagihan'       => ['judul' => 'Tagihan baru', 'jenis' => 'rupiah'],
            'lunas'         => ['judul' => 'Ditandai Lunas', 'jenis' => 'rupiah'],
            'jumlah_lunas'  => ['judul' => 'Pendaftaran ditandai Lunas', 'jenis' => 'angka'],
            'tagihan_total' => ['judul' => 'Tagihan sampai hari itu', 'jenis' => 'rupiah'],
            'lunas_total'   => ['judul' => 'Lunas sampai hari itu', 'jenis' => 'rupiah'],
        ], $baris, false);
    }

    /**
     * @param array<string, mixed> $hasil
     */
    private function perSekolah(array &$hasil, AnalitikSaringan $s): void
    {
        [$sk, $ik] = self::saringan($s);

        $baris = array_map(static fn (array $b): array => [
            'sekolah'   => (string) $b['sekolah'],
            'kabupaten' => Kabupaten::baku($b['kabupaten']) ?? (string) $b['kabupaten'],
            'jenjang'   => Jenjang::semua()[$b['jenjang']] ?? (string) $b['jenjang'],
            'atlet'     => (int) $b['atlet'],
        ] + self::uang($b), $this->baca(
            'SELECT ' . self::SEKOLAH . ' AS kunci, MAX(p.nama_sekolah) AS sekolah, MAX(p.kabupaten) AS kabupaten, MAX(p.jenjang) AS jenjang, ' . self::UANG . ','
            . ' COALESCE(SUM((SELECT COUNT(*) FROM {atlet} a WHERE a.pendaftaran_id = p.id)), 0) AS atlet'
            . ' FROM {pendaftaran} p WHERE 1 = 1' . $sk . ' GROUP BY 1 ORDER BY belum DESC, tagihan DESC, sekolah',
            $ik,
        ));

        $hasil['tabel']['per_sekolah'] = self::tabel('Keuangan per sekolah', [
            'sekolah'   => 'Sekolah',
            'kabupaten' => 'Kabupaten',
            'jenjang'   => 'Jenjang',
            'atlet'     => ['judul' => 'Atlet', 'jenis' => 'angka'],
        ] + self::kolomUang(), $baris, true, 'Sekolah dengan sisa tagihan terbesar tampil paling atas.');
    }
}
