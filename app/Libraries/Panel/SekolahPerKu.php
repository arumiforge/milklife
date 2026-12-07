<?php

namespace App\Libraries\Panel;

use App\Libraries\HariLomba\AtletIkut;
use App\Models\NomorLombaModel;
use CodeIgniter\Database\BaseConnection;

/**
 * Jumlah sekolah (tim) per kelompok umur, bukan jumlah atlet (F14-12, K249).
 *
 *     $data = (new SekolahPerKu())->susun();
 *     $data['ku'][3]['sekolah'];       // sekolah di KU id 3
 *     $data['jumlah']['sekolah'];      // sekolah unik semua KU
 *     $data['sekolah'][3];             // daftar sekolah KU id 3
 *     $data['nomor'][3];               // sekolah per nomor lomba KU id 3
 *
 * Aturan hitung:
 * - Sekolah = NPSN (`SEKOLAH`); sekolah tanpa NPSN dihitung per pendaftaran.
 *   Nama tidak dipakai, jadi dua sekolah bernama sama dengan NPSN berbeda
 *   tetap dua sekolah.
 * - Hanya pendaftaran Lunas, dan atlet yang ditandai Tidak ikut di daftar
 *   ulang tidak dihitung (`AtletIkut::syarat()`); yang belum diverifikasi
 *   tetap dihitung.
 * - Atlet terhitung di kelompok umurnya sendiri, dan anggota regu beregu
 *   juga di kelompok umur nomor regu itu.
 * - Satu sekolah dihitung sekali di setiap KU tempat atletnya ikut, berapa
 *   pun atletnya; baris Jumlah menghitung sekolah unik semua KU (sekolah di
 *   KU 10 dan KU 12 terhitung sekali), bukan penjumlahan baris.
 * - Sekolah putra/putri: sekolah yang punya atlet putra/putri di KU itu.
 *
 * Tanpa ketergantungan HTTP; pengendalinya `Admin\SekolahPerKuController`.
 */
final class SekolahPerKu
{
    /**
     * Identitas sekolah: NPSN, atau `#<id pendaftaran>` bila tanpa NPSN
     * (sama dengan `AnalitikPendaftaran`).
     */
    public const SEKOLAH = "COALESCE(NULLIF(p.npsn, ''), CONCAT('#', p.id))";

    /**
     * Kolom tabel ringkas per KU (judul Excel Title Case, K169).
     *
     * @var array<string, array{judul: string, jenis: string}>
     */
    public const KOLOM_RINGKAS = [
        'kelompok_umur' => ['judul' => 'Kelompok umur', 'jenis' => 'teks'],
        'sekolah'       => ['judul' => 'Sekolah', 'jenis' => 'angka'],
        'putra'         => ['judul' => 'Sekolah putra', 'jenis' => 'angka'],
        'putri'         => ['judul' => 'Sekolah putri', 'jenis' => 'angka'],
    ];

    /**
     * Kolom daftar sekolah satu KU.
     *
     * @var array<string, array{judul: string, jenis: string}>
     */
    public const KOLOM_SEKOLAH = [
        'no'        => ['judul' => 'No', 'jenis' => 'angka'],
        'nama'      => ['judul' => 'Sekolah', 'jenis' => 'teks'],
        'npsn'      => ['judul' => 'NPSN', 'jenis' => 'teks'],
        'kabupaten' => ['judul' => 'Kabupaten', 'jenis' => 'teks'],
        'putra'     => ['judul' => 'Atlet putra', 'jenis' => 'angka'],
        'putri'     => ['judul' => 'Atlet putri', 'jenis' => 'angka'],
        'atlet'     => ['judul' => 'Jumlah atlet', 'jenis' => 'angka'],
    ];

    /**
     * Kolom sekolah per nomor lomba (semua KU dalam satu lembar).
     *
     * @var array<string, array{judul: string, jenis: string}>
     */
    public const KOLOM_NOMOR = [
        'kelompok_umur' => ['judul' => 'Kelompok umur', 'jenis' => 'teks'],
        'nama'          => ['judul' => 'Nomor lomba', 'jenis' => 'teks'],
        'kategori'      => ['judul' => 'Kategori', 'jenis' => 'teks'],
        'jenis'         => ['judul' => 'Jenis', 'jenis' => 'teks'],
        'sekolah'       => ['judul' => 'Sekolah', 'jenis' => 'angka'],
        'atlet'         => ['judul' => 'Atlet', 'jenis' => 'angka'],
        'regu'          => ['judul' => 'Regu', 'jenis' => 'angka'],
    ];

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Semua angka halaman Sekolah per KU.
     *
     * @return array{
     *     ku: array<int, array{id: int, nama: string, sekolah: int, putra: int, putri: int, atlet: int}>,
     *     jumlah: array{sekolah: int, putra: int, putri: int, atlet: int, ku: int},
     *     sekolah: array<int, list<array{kunci: string, nama: string, npsn: string, kabupaten: string, putra: int, putri: int, atlet: int}>>,
     *     nomor: array<int, list<array{id: int, nama: string, kategori: string, jenis: string, sekolah: int, atlet: int, regu: int|null}>>
     * }
     */
    public function susun(): array
    {
        $ku      = $this->kelompokUmur();
        $sekolah = [];
        $perKu   = [];
        $semua   = ['sekolah' => [], 'putra' => [], 'putri' => [], 'atlet' => []];

        foreach ($this->keikutsertaan() as $b) {
            $kuId  = (int) $b['ku'];
            $kunci = (string) $b['sekolah'];
            $jk    = $b['jenis_kelamin'] === 'P' ? 'putri' : 'putra';

            if (! isset($ku[$kuId])) {
                continue;
            }

            // Nama dan kabupaten dari pendaftaran terbaru sekolah itu.
            if (! isset($sekolah[$kunci]) || (int) $b['pendaftaran_id'] > $sekolah[$kunci]['pendaftaran_id']) {
                $sekolah[$kunci] = [
                    'pendaftaran_id' => (int) $b['pendaftaran_id'],
                    'nama'           => (string) $b['nama_sekolah'],
                    'npsn'           => (string) ($b['npsn'] ?? ''),
                    'kabupaten'      => (string) $b['kabupaten'],
                ];
            }

            $perKu[$kuId][$kunci][$jk][(int) $b['atlet_id']] = true;
            $semua['sekolah'][$kunci]             = true;
            $semua[$jk][$kunci]                   = true;
            $semua['atlet'][(int) $b['atlet_id']] = true;
        }

        $hasil = ['ku' => [], 'jumlah' => [], 'sekolah' => [], 'nomor' => $this->perNomor($ku)];

        foreach ($ku as $id => $nama) {
            $daftar = [];

            foreach ($perKu[$id] ?? [] as $kunci => $atlet) {
                $putra    = count($atlet['putra'] ?? []);
                $putri    = count($atlet['putri'] ?? []);
                $daftar[] = [
                    // Kunci larik PHP berupa NPSN angka menjadi int; kembalikan ke teks.
                    'kunci'     => (string) $kunci,
                    'nama'      => $sekolah[$kunci]['nama'],
                    'npsn'      => $sekolah[$kunci]['npsn'],
                    'kabupaten' => $sekolah[$kunci]['kabupaten'],
                    'putra'     => $putra,
                    'putri'     => $putri,
                    'atlet'     => $putra + $putri,
                ];
            }

            usort($daftar, static fn (array $a, array $b): int => strnatcasecmp($a['nama'], $b['nama'])
                ?: strnatcasecmp($a['kabupaten'], $b['kabupaten'])
                ?: strcmp($a['kunci'], $b['kunci']));

            $hasil['sekolah'][$id] = $daftar;
            $hasil['ku'][$id]      = [
                'id'      => $id,
                'nama'    => $nama,
                'sekolah' => count($daftar),
                'putra'   => count(array_filter($daftar, static fn (array $s): bool => $s['putra'] > 0)),
                'putri'   => count(array_filter($daftar, static fn (array $s): bool => $s['putri'] > 0)),
                'atlet'   => array_sum(array_column($daftar, 'atlet')),
            ];
        }

        $hasil['jumlah'] = [
            'sekolah' => count($semua['sekolah']),
            'putra'   => count($semua['putra']),
            'putri'   => count($semua['putri']),
            'atlet'   => count($semua['atlet']),
            'ku'      => count(array_filter($hasil['ku'], static fn (array $k): bool => $k['sekolah'] > 0)),
        ];

        return $hasil;
    }

    /**
     * Baris lembar Ringkas: satu per KU lalu baris Jumlah (sekolah unik).
     *
     * @param array{ku: array<int, array<string, mixed>>, jumlah: array<string, int>} $data hasil `susun()`
     *
     * @return list<array<string, int|string>>
     */
    public static function barisRingkas(array $data): array
    {
        $baris = [];

        foreach ($data['ku'] as $ku) {
            $baris[] = ['kelompok_umur' => $ku['nama'], 'sekolah' => $ku['sekolah'], 'putra' => $ku['putra'], 'putri' => $ku['putri']];
        }

        $baris[] = ['kelompok_umur' => 'Jumlah', 'sekolah' => $data['jumlah']['sekolah'], 'putra' => $data['jumlah']['putra'], 'putri' => $data['jumlah']['putri']];

        return $baris;
    }

    /**
     * Baris daftar sekolah satu KU untuk Excel: bernomor, NPSN kosong untuk
     * sekolah tanpa NPSN.
     *
     * @param list<array<string, mixed>> $daftar
     *
     * @return list<array<string, mixed>>
     */
    public static function barisSekolah(array $daftar): array
    {
        $baris = [];

        foreach ($daftar as $i => $s) {
            $baris[] = ['no' => $i + 1] + $s;
        }

        return $baris;
    }

    /**
     * Baris lembar Per nomor lomba: semua KU berurutan.
     *
     * @param array{ku: array<int, array<string, mixed>>, nomor: array<int, list<array<string, mixed>>>} $data hasil `susun()`
     *
     * @return list<array<string, mixed>>
     */
    public static function barisNomor(array $data): array
    {
        $baris = [];

        foreach ($data['ku'] as $id => $ku) {
            foreach ($data['nomor'][$id] ?? [] as $n) {
                $baris[] = ['kelompok_umur' => $ku['nama']] + $n;
            }
        }

        return $baris;
    }

    /**
     * Pasangan (atlet, KU) yang dihitung, tanpa kembar: KU atlet sendiri dan
     * KU setiap nomor beregu yang diikutinya.
     *
     * @return list<array<string, mixed>>
     */
    private function keikutsertaan(): array
    {
        $pilih = 'SELECT a.id AS atlet_id, %s AS ku, a.jenis_kelamin, p.id AS pendaftaran_id, p.npsn, p.nama_sekolah, p.kabupaten, ' . self::SEKOLAH . ' AS sekolah';
        $syarat = " WHERE p.status = 'lunas' AND " . AtletIkut::syarat('a');

        return $this->baca(
            sprintf($pilih, 'a.kelompok_umur_id') . ' FROM {atlet} a JOIN {pendaftaran} p ON p.id = a.pendaftaran_id' . $syarat
            . ' UNION '
            . sprintf($pilih, 'nl.kelompok_umur_id') . ' FROM {atlet_nomor} an JOIN {atlet} a ON a.id = an.atlet_id JOIN {pendaftaran} p ON p.id = a.pendaftaran_id'
            . " JOIN {nomor_lomba} nl ON nl.id = an.nomor_lomba_id AND nl.jenis = 'beregu'" . $syarat,
        );
    }

    /**
     * Sekolah per nomor lomba di setiap KU, urut seperti Pengaturan: nomor
     * aktif, atau yang punya peserta. Regu dihitung untuk nomor beregu saja
     * (regu yang semua anggotanya Tidak ikut tidak dihitung, sejalan dengan
     * `AtletIkut::kunciTidakIkut()`).
     *
     * @param array<int, string> $ku
     *
     * @return array<int, list<array{id: int, nama: string, kategori: string, jenis: string, sekolah: int, atlet: int, regu: int|null}>>
     */
    private function perNomor(array $ku): array
    {
        $hasil = [];

        foreach ($this->baca(
            'SELECT nl.id, nl.kelompok_umur_id, nl.nama, nl.kategori, nl.jenis, nl.aktif,'
            . ' COUNT(DISTINCT ' . self::SEKOLAH . ') AS sekolah, COUNT(DISTINCT a.id) AS atlet,'
            // Regu satu sekolah bisa diisi dari beberapa pendaftaran (susulan), jadi kuncinya sekolah + label regu.
            . ' COUNT(DISTINCT ' . self::SEKOLAH . ', an.regu) AS regu'
            . ' FROM {nomor_lomba} nl'
            . ' LEFT JOIN ({atlet_nomor} an JOIN {atlet} a ON a.id = an.atlet_id AND ' . AtletIkut::syarat('a')
            . " JOIN {pendaftaran} p ON p.id = a.pendaftaran_id AND p.status = 'lunas') ON an.nomor_lomba_id = nl.id"
            . ' GROUP BY nl.id, nl.kelompok_umur_id, nl.nama, nl.kategori, nl.jenis, nl.aktif, nl.urutan'
            . ' ORDER BY nl.urutan, nl.id',
        ) as $b) {
            $kuId = (int) $b['kelompok_umur_id'];

            if (! isset($ku[$kuId]) || ((int) $b['aktif'] !== 1 && (int) $b['atlet'] === 0)) {
                continue;
            }

            $beregu         = $b['jenis'] === 'beregu';
            $hasil[$kuId][] = [
                'id'       => (int) $b['id'],
                'nama'     => (string) $b['nama'],
                'kategori' => NomorLombaModel::KATEGORI[$b['kategori']] ?? (string) $b['kategori'],
                'jenis'    => NomorLombaModel::JENIS[$b['jenis']] ?? (string) $b['jenis'],
                'sekolah'  => (int) $b['sekolah'],
                'atlet'    => (int) $b['atlet'],
                'regu'     => $beregu ? (int) $b['regu'] : null,
            ];
        }

        return $hasil;
    }

    /**
     * Kelompok umur aktif atau yang punya atlet, urut seperti Pengaturan.
     *
     * @return array<int, string> id => nama
     */
    private function kelompokUmur(): array
    {
        $hasil = [];

        foreach ($this->baca(
            'SELECT ku.id, ku.nama FROM {kelompok_umur} ku'
            . ' WHERE ku.aktif = 1 OR EXISTS (SELECT 1 FROM {atlet} a WHERE a.kelompok_umur_id = ku.id)'
            . ' OR EXISTS (SELECT 1 FROM {nomor_lomba} nl JOIN {atlet_nomor} an ON an.nomor_lomba_id = nl.id WHERE nl.kelompok_umur_id = ku.id)'
            . ' ORDER BY ku.urutan, ku.id',
        ) as $b) {
            $hasil[(int) $b['id']] = (string) $b['nama'];
        }

        return $hasil;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function baca(string $sql): array
    {
        $sql = (string) preg_replace_callback('/\{(\w+)\}/', fn (array $m): string => $this->db->prefixTable($m[1]), $sql);

        return $this->db->query($sql)->getResultArray();
    }
}
