<?php

namespace App\Libraries\Panel;

use App\Libraries\Jenjang;
use App\Libraries\Pendaftaran\Regu;
use CodeIgniter\Database\BaseConnection;
use InvalidArgumentException;

/**
 * Enam rekap panitia dan angka dasbor (F6-06; rencana Tahap 6 "Rekap").
 *
 *     $rekap = (new Rekap())->susun('sekolah', 'lunas', ['kabupaten' => 'Kudus']);
 *     $rekap['kolom'];  // kunci => ['judul' => …, 'jenis' => teks|angka|rupiah], bentuk `EksporExcel`
 *     $rekap['baris'];  // nilai siap tampil; rupiah tetap bilangan bulat
 *     $rekap['jumlah']; // baris jumlah (kolom pertama "Jumlah"), atau null
 *
 * Halaman, Excel, dan PDF memakai hasil yang sama, jadi angkanya selalu sama.
 *
 * - Saringan status (K60): `null` = semua, `lunas`, atau `menunggu`, menurut
 *   status pendaftaran tiap atlet. Rekap keuangan selalu memuat keduanya.
 * - Saringan lain (F12-07, K203) per jenis rekap, lihat `SARINGAN`:
 *   kabupaten, jenjang, kelompok umur (`ku`, id), nomor lomba (`nomor`, id),
 *   dan jenis kelamin (`L`/`P`). Nilai yang tidak sah diabaikan. Pencarian,
 *   urutan, dan halaman dikerjakan `TabelLarik` di atas hasil `susun()`;
 *   baris jumlahnya dihitung ulang dengan `jumlahUntuk()`.
 * - Atlet unik (K203): satu baris `atlet` = satu atlet (NISN unik, K06),
 *   dihitung sekali walau ikut beberapa nomor; entri nomor = baris
 *   `atlet_nomor`. Rekap `atlet-unik` per sekolah, kolom Entri Nomor Lomba di
 *   rekap per kelompok umur, dan `ringkasanAtlet()` untuk kartu dasbor dan
 *   halaman rekap.
 * - Satu tim = satu regu sekolah di satu nomor beregu (K105): anggota dari
 *   pendaftaran susulan ber-NPSN sama di regu yang sama ikut regu itu.
 *   Sekolah tanpa NPSN dihitung per pendaftaran. Rekap tim beregu menandai
 *   regu yang intinya kurang dari jumlah inti nomornya.
 * - Rekap keuangan punya bagian kedua `tim_tanpa_pembayar` (`kolom`,
 *   `baris`) dari `TimTanpaPembayar` (K68), ikut di halaman, Excel (lembar
 *   kedua), dan PDF; `ringkasan()['tim_tanpa_pembayar']` jumlahnya.
 */
final class Rekap
{
    /**
     * @var array<string, string> jenis (bagian alamat) => judul
     */
    public const JENIS = [
        'nomor-lomba'   => 'Peserta per Nomor Lomba',
        'atlet-unik'    => 'Atlet Unik',
        'tim-beregu'    => 'Tim Beregu',
        'sekolah'       => 'Per Sekolah',
        'kelompok-umur' => 'Per Kelompok Umur',
        'keuangan'      => 'Keuangan',
    ];

    /**
     * @var array<string, string> kode => label
     */
    public const STATUS = ['lunas' => 'Lunas', 'menunggu' => 'Menunggu'];

    /**
     * Saringan yang berlaku untuk tiap jenis rekap, selain status.
     *
     * @var array<string, list<string>>
     */
    public const SARINGAN = [
        'nomor-lomba'   => ['kabupaten', 'jenjang', 'ku', 'nomor', 'jenis_kelamin'],
        'atlet-unik'    => ['kabupaten', 'jenjang', 'ku', 'jenis_kelamin'],
        'tim-beregu'    => ['kabupaten', 'jenjang', 'ku', 'nomor'],
        'sekolah'       => ['kabupaten', 'jenjang'],
        'kelompok-umur' => ['kabupaten', 'jenjang'],
        'keuangan'      => ['kabupaten', 'jenjang'],
    ];

    /**
     * @var array<string, string> kode => label
     */
    public const JENIS_KELAMIN = ['L' => 'Putra', 'P' => 'Putri'];

    /**
     * Penjelasan atlet unik untuk halaman dan PDF rekap atlet unik.
     */
    public const CATATAN_ATLET_UNIK = 'Satu baris per sekolah. Satu atlet dihitung sekali walau ikut beberapa nomor lomba; '
        . 'kolom Entri Nomor Lomba menghitung semua nomor yang diikuti atlet sekolah itu.';

    /**
     * Kunci satu sekolah: NPSN, atau id pendaftaran bila tanpa NPSN.
     */
    private const SEKOLAH = "COALESCE(NULLIF(p.npsn, ''), CONCAT('#', p.id))";

    private BaseConnection $db;

    /**
     * Nilai pengikat rekap yang sedang disusun (`status`, `kabupaten`, …).
     *
     * @var array<string, string>
     */
    private array $ikat = [];

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * @param array<string, mixed> $saringan nama => nilai (lihat `SARINGAN`); yang tidak berlaku atau tidak sah diabaikan.
     *
     * @return array{kolom: array<string, array{judul: string, jenis: string}>, baris: list<array<string, mixed>>, jumlah: array<string, mixed>|null}
     */
    public function susun(string $jenis, ?string $status = null, array $saringan = []): array
    {
        if (! isset(self::JENIS[$jenis])) {
            throw new InvalidArgumentException("Jenis rekap tidak dikenal: {$jenis}.");
        }

        $status     = isset(self::STATUS[$status]) && $jenis !== 'keuangan' ? $status : null;
        $this->ikat = ($status === null ? [] : ['status' => $status]) + self::saringanSah($jenis, $saringan);

        try {
            return match ($jenis) {
                'nomor-lomba'   => $this->nomorLomba(),
                'atlet-unik'    => $this->atletUnik(),
                'tim-beregu'    => $this->timBeregu(),
                'sekolah'       => $this->sekolah(),
                'kelompok-umur' => $this->kelompokUmur(),
                default         => $this->keuangan(),
            };
        } finally {
            $this->ikat = [];
        }
    }

    /**
     * Saringan yang sah untuk satu jenis rekap, dari isian alamat.
     *
     * @param array<string, mixed> $masukan
     *
     * @return array<string, string>
     */
    public static function saringanSah(string $jenis, array $masukan): array
    {
        $hasil = [];

        foreach (self::SARINGAN[$jenis] ?? [] as $nama) {
            $nilai = $masukan[$nama] ?? null;
            $nilai = is_int($nilai) ? (string) $nilai : $nilai;

            if (! is_string($nilai) || ($nilai = trim($nilai)) === '' || mb_strlen($nilai) > 100) {
                continue;
            }

            $sah = match ($nama) {
                'ku', 'nomor'   => preg_match('/^[1-9]\d{0,8}$/D', $nilai) === 1,
                'jenis_kelamin' => isset(self::JENIS_KELAMIN[$nilai]),
                'jenjang'       => Jenjang::sah($nilai),
                default         => true,
            };

            if ($sah) {
                $hasil[$nama] = $nilai;
            }
        }

        return $hasil;
    }

    /**
     * Pilihan saringan untuk halaman: kabupaten yang ada di pendaftaran,
     * jenjang, kelompok umur, nomor lomba (beregu saja untuk rekap tim), dan
     * jenis kelamin; hanya yang berlaku untuk jenis ini.
     *
     * @return array<string, array<string, string>> nama saringan => nilai => label
     */
    public function pilihanSaringan(string $jenis): array
    {
        $hasil = [];

        foreach (self::SARINGAN[$jenis] ?? [] as $nama) {
            $hasil[$nama] = match ($nama) {
                'kabupaten' => array_column($this->baca(
                    "SELECT DISTINCT kabupaten FROM {pendaftaran} WHERE kabupaten IS NOT NULL AND kabupaten <> '' ORDER BY kabupaten",
                ), 'kabupaten', 'kabupaten'),
                'jenjang' => Jenjang::semua(),
                'ku'      => array_column($this->baca('SELECT id, nama FROM {kelompok_umur} ORDER BY urutan, id'), 'nama', 'id'),
                'nomor'   => array_column($this->baca(
                    "SELECT nl.id, CONCAT(ku.nama, ' · ', nl.nama, ' ', IF(nl.kategori = 'mix', 'mixed', nl.kategori)) AS label FROM {nomor_lomba} nl"
                    . ' JOIN {kelompok_umur} ku ON ku.id = nl.kelompok_umur_id'
                    . ($jenis === 'tim-beregu' ? " WHERE nl.jenis = 'beregu'" : '')
                    . ' ORDER BY ku.urutan, ku.id, nl.urutan, nl.id',
                ), 'label', 'id'),
                default => self::JENIS_KELAMIN,
            };
        }

        return array_map(static fn (array $p): array => array_combine(array_map('strval', array_keys($p)), array_map('strval', $p)), $hasil);
    }

    /**
     * Baris jumlah untuk sebagian baris rekap (setelah pencarian): kolom
     * angka dan rupiah dijumlahkan, kolom pertama "Jumlah". `null` bila
     * rekapnya tidak punya baris jumlah atau tidak ada baris.
     *
     * @param array{kolom: array<string, array{judul: string, jenis: string}>, jumlah: array<string, mixed>|null} $rekap
     * @param list<array<string, mixed>>                                                                         $baris
     *
     * @return array<string, mixed>|null
     */
    public static function jumlahUntuk(array $rekap, array $baris): ?array
    {
        return $rekap['jumlah'] === null ? null : self::barisJumlah($rekap['kolom'], $baris);
    }

    /**
     * Atlet unik dan entri nomor lomba untuk kartu dasbor dan halaman rekap
     * (K203), dengan saringan status K60 (`null` = semua). Kelompok umur
     * nonaktif tanpa atlet dilewati.
     *
     * @return array{atlet: int, putra: int, putri: int, entri: int, per_ku: list<array{nama: string, putra: int, putri: int, atlet: int, entri: int}>}
     */
    public function ringkasanAtlet(?string $status = null): array
    {
        $this->ikat = isset(self::STATUS[$status]) ? ['status' => (string) $status] : [];

        try {
            $baris = $this->baca(
                "SELECT ku.nama, ku.aktif, SUM(a.jenis_kelamin = 'L') AS putra, SUM(a.jenis_kelamin = 'P') AS putri, COUNT(a.id) AS atlet,"
                . ' COALESCE(SUM(en.n), 0) AS entri FROM {kelompok_umur} ku'
                . ' LEFT JOIN ({atlet} a JOIN {pendaftaran} p ON p.id = a.pendaftaran_id' . $this->saring() . ') ON a.kelompok_umur_id = ku.id'
                . ' LEFT JOIN (SELECT atlet_id, COUNT(*) AS n FROM {atlet_nomor} GROUP BY atlet_id) en ON en.atlet_id = a.id'
                . ' GROUP BY ku.id, ku.nama, ku.aktif, ku.urutan ORDER BY ku.urutan, ku.id',
            );
        } finally {
            $this->ikat = [];
        }

        $perKu = [];

        foreach ($baris as $b) {
            if ((int) $b['aktif'] !== 1 && (int) $b['atlet'] === 0) {
                continue;
            }

            $perKu[] = ['nama' => (string) $b['nama'], 'putra' => (int) $b['putra'], 'putri' => (int) $b['putri'], 'atlet' => (int) $b['atlet'], 'entri' => (int) $b['entri']];
        }

        return [
            'atlet'  => (int) array_sum(array_column($perKu, 'atlet')),
            'putra'  => (int) array_sum(array_column($perKu, 'putra')),
            'putri'  => (int) array_sum(array_column($perKu, 'putri')),
            'entri'  => (int) array_sum(array_column($perKu, 'entri')),
            'per_ku' => $perKu,
        ];
    }

    /**
     * Angka dasbor: jumlah pendaftaran, atlet, tim, dan sekolah, serta
     * tagihan, lunas, dan belum dibayar (rupiah). Pendaftaran susulan (K258)
     * ikut dihitung sebagai pendaftaran, tetapi tidak menambah rupiah apa pun.
     *
     * @return array{pendaftaran: int, atlet: int, tim: int, sekolah: int, tagihan: int, lunas: int, belum: int, tim_tanpa_pembayar: int}
     */
    public function ringkasan(): array
    {
        $p = $this->baca(
            'SELECT COUNT(*) AS pendaftaran, COUNT(DISTINCT ' . self::SEKOLAH . ') AS sekolah, COALESCE(SUM(CASE WHEN p.susulan = 0 THEN p.total ELSE 0 END), 0) AS tagihan,'
            . " COALESCE(SUM(CASE WHEN p.status = 'lunas' AND p.susulan = 0 THEN p.total ELSE 0 END), 0) AS lunas FROM {pendaftaran} p",
        )[0];

        $atlet = $this->baca('SELECT COUNT(*) AS n FROM {atlet}')[0]['n'];
        $tim   = $this->baca(
            'SELECT COUNT(DISTINCT an.nomor_lomba_id, an.regu, ' . self::SEKOLAH . ') AS n FROM {atlet_nomor} an'
            . " JOIN {atlet} a ON a.id = an.atlet_id JOIN {pendaftaran} p ON p.id = a.pendaftaran_id JOIN {nomor_lomba} nl ON nl.id = an.nomor_lomba_id AND nl.jenis = 'beregu'",
        )[0]['n'];

        return [
            'pendaftaran' => (int) $p['pendaftaran'],
            'atlet'       => (int) $atlet,
            'tim'         => (int) $tim,
            'sekolah'     => (int) $p['sekolah'],
            'tagihan'     => (int) $p['tagihan'],
            'lunas'       => (int) $p['lunas'],
            'belum'       => (int) $p['tagihan'] - (int) $p['lunas'],

            'tim_tanpa_pembayar' => (new TimTanpaPembayar($this->db))->jumlah(),
        ];
    }

    private function nomorLomba(): array
    {
        $baris = $this->baca(
            'SELECT ku.nama AS kelompok_umur, CONCAT(nl.nama, \' \', IF(nl.kategori = \'mix\', \'mixed\', nl.kategori)) AS nomor_lomba, a.nomor_dada, a.nama, a.nisn,'
            . ' p.nama_sekolah, p.kabupaten, p.status'
            . ' FROM {atlet_nomor} an JOIN {atlet} a ON a.id = an.atlet_id JOIN {pendaftaran} p ON p.id = a.pendaftaran_id'
            . ' JOIN {nomor_lomba} nl ON nl.id = an.nomor_lomba_id JOIN {kelompok_umur} ku ON ku.id = nl.kelompok_umur_id'
            . $this->saring('WHERE')
            . ' ORDER BY ku.urutan, ku.id, nl.urutan, nl.id, a.nomor_dada IS NULL, a.nomor_dada, a.id',
        );

        return [
            'kolom' => self::kolom([
                'kelompok_umur' => 'Kelompok umur',
                'nomor_lomba'   => 'Nomor lomba',
                'nomor_dada'    => 'BIB',
                'nama'          => 'Nama',
                'nisn'          => 'NISN',
                'nama_sekolah'  => 'Sekolah',
                'kabupaten'     => 'Kabupaten',
                'status'        => 'Status',
            ]),
            'baris'  => array_map(self::labelStatus(...), $baris),
            'jumlah' => null,
        ];
    }

    /**
     * Atlet unik per sekolah (K203): satu atlet dihitung sekali walau ikut
     * beberapa nomor, dirinci putra/putri dan kelompok umur, ditambah jumlah
     * entri nomor lombanya. Saringan kelompok umur memakai kelompok umur atlet.
     */
    private function atletUnik(): array
    {
        $daftarKu = array_values(array_filter(
            $this->baca('SELECT ku.id, ku.nama, ku.aktif, (SELECT COUNT(*) FROM {atlet} a WHERE a.kelompok_umur_id = ku.id) AS n FROM {kelompok_umur} ku ORDER BY ku.urutan, ku.id'),
            static fn (array $k): bool => (int) $k['aktif'] === 1 || (int) $k['n'] > 0,
        ));

        $perKu = '';
        $kunci = ['atlet', 'putra', 'putri', 'entri_nomor'];

        foreach ($daftarKu as $k) {
            // Id dari basis data, dibulatkan ke bilangan bulat, aman ditulis di SQL.
            $perKu .= ', SUM(a.kelompok_umur_id = ' . (int) $k['id'] . ') AS ku_' . (int) $k['id'];
            $kunci[] = 'ku_' . (int) $k['id'];
        }

        $baris = array_map(static function (array $b) use ($kunci): array {
            foreach ($kunci as $k) {
                $b[$k] = (int) $b[$k];
            }

            unset($b['kunci']);
            $b['jenjang'] = Jenjang::label($b['jenjang']) ?? $b['jenjang'];

            return $b;
        }, $this->baca(
            'SELECT ' . self::SEKOLAH . ' AS kunci, MAX(p.npsn) AS npsn, MAX(p.nama_sekolah) AS nama_sekolah, MAX(p.jenjang) AS jenjang, MAX(p.kabupaten) AS kabupaten,'
            . " COUNT(a.id) AS atlet, SUM(a.jenis_kelamin = 'L') AS putra, SUM(a.jenis_kelamin = 'P') AS putri" . $perKu . ', COALESCE(SUM(en.n), 0) AS entri_nomor'
            . ' FROM {atlet} a JOIN {pendaftaran} p ON p.id = a.pendaftaran_id'
            . ' LEFT JOIN (SELECT atlet_id, COUNT(*) AS n FROM {atlet_nomor} GROUP BY atlet_id) en ON en.atlet_id = a.id'
            . $this->saring('WHERE', 'a')
            . ' GROUP BY kunci ORDER BY nama_sekolah, MIN(p.id)',
        ));

        $kolom = [
            'npsn'         => 'NPSN',
            'nama_sekolah' => 'Sekolah',
            'jenjang'      => 'Jenjang',
            'kabupaten'    => 'Kabupaten',
            'atlet'        => ['judul' => 'Atlet unik', 'jenis' => 'angka'],
            'putra'        => ['judul' => 'Putra', 'jenis' => 'angka'],
            'putri'        => ['judul' => 'Putri', 'jenis' => 'angka'],
        ];

        foreach ($daftarKu as $k) {
            $kolom['ku_' . (int) $k['id']] = ['judul' => (string) $k['nama'], 'jenis' => 'angka'];
        }

        $kolom['entri_nomor'] = ['judul' => 'Entri nomor lomba', 'jenis' => 'angka'];
        $kolom                = self::kolom($kolom);

        return [
            'kolom'  => $kolom,
            'baris'  => $baris,
            'jumlah' => self::barisJumlah($kolom, $baris),
            // Keterangan di bawah judul PDF.
            'catatan' => self::CATATAN_ATLET_UNIK,
        ];
    }

    private function timBeregu(): array
    {
        $baris = $this->baca(
            'SELECT MAX(ku.nama) AS kelompok_umur, MAX(CONCAT(nl.nama, \' \', IF(nl.kategori = \'mix\', \'mixed\', nl.kategori))) AS nomor_lomba, an.regu,'
            . ' MAX(p.nama_sekolah) AS nama_sekolah, MAX(p.kabupaten) AS kabupaten, COUNT(*) AS jumlah_anggota,'
            . " SUM(an.peran = 'inti') AS jumlah_inti, MAX(nl.jumlah_inti) AS inti_wajib,"
            . " GROUP_CONCAT(CONCAT(CONCAT_WS(' ', a.nomor_dada, a.nama), IF(an.peran = 'inti', '', ' (cadangan)'))"
            . " ORDER BY an.peran = 'inti' DESC, a.nomor_dada IS NULL, a.nomor_dada, a.id SEPARATOR ', ') AS anggota"
            . ' FROM {atlet_nomor} an JOIN {atlet} a ON a.id = an.atlet_id JOIN {pendaftaran} p ON p.id = a.pendaftaran_id'
            . " JOIN {nomor_lomba} nl ON nl.id = an.nomor_lomba_id AND nl.jenis = 'beregu' JOIN {kelompok_umur} ku ON ku.id = nl.kelompok_umur_id"
            . $this->saring('WHERE')
            . ' GROUP BY nl.id, an.regu, ' . self::SEKOLAH
            . ' ORDER BY MAX(ku.urutan), MAX(ku.id), MAX(nl.urutan), nl.id, nama_sekolah, an.regu',
        );

        $baris = array_map(static function (array $b): array {
            $kurang = (int) $b['jumlah_inti'] < (int) $b['inti_wajib'];
            unset($b['inti_wajib']);

            return ['regu' => Regu::label((string) $b['regu']), 'jumlah_inti' => (int) $b['jumlah_inti'], 'keterangan' => $kurang ? 'Inti kurang' : ''] + $b;
        }, $baris);

        return [
            'kolom' => self::kolom([
                'kelompok_umur'  => 'Kelompok umur',
                'nomor_lomba'    => 'Nomor lomba',
                'regu'           => Regu::awalan(),
                'nama_sekolah'   => 'Sekolah',
                'kabupaten'      => 'Kabupaten',
                'jumlah_inti'    => ['judul' => 'Inti', 'jenis' => 'angka'],
                'jumlah_anggota' => ['judul' => 'Jumlah anggota', 'jenis' => 'angka'],
                'anggota'        => 'Anggota',
                'keterangan'     => 'Keterangan',
            ]),
            'baris'  => $baris,
            'jumlah' => null,
        ];
    }

    private function sekolah(): array
    {
        $baris = $this->baca(
            'SELECT ' . self::SEKOLAH . ' AS kunci, MAX(p.npsn) AS npsn, MAX(p.nama_sekolah) AS nama_sekolah, MAX(p.jenjang) AS jenjang,'
            . ' MAX(p.kabupaten) AS kabupaten, COUNT(*) AS jumlah_pendaftaran, COALESCE(SUM(ja.n), 0) AS jumlah_atlet, SUM(p.total) AS tagihan'
            . ' FROM {pendaftaran} p LEFT JOIN (SELECT pendaftaran_id, COUNT(*) AS n FROM {atlet} GROUP BY pendaftaran_id) ja ON ja.pendaftaran_id = p.id'
            . $this->saring('WHERE')
            . ' GROUP BY kunci ORDER BY nama_sekolah, MIN(p.id)',
        );

        $tim = array_column($this->baca(
            'SELECT ' . self::SEKOLAH . ' AS kunci, COUNT(DISTINCT an.nomor_lomba_id, an.regu) AS n FROM {atlet_nomor} an'
            . ' JOIN {atlet} a ON a.id = an.atlet_id JOIN {pendaftaran} p ON p.id = a.pendaftaran_id'
            . " JOIN {nomor_lomba} nl ON nl.id = an.nomor_lomba_id AND nl.jenis = 'beregu'"
            . $this->saring('WHERE') . ' GROUP BY kunci',
        ), 'n', 'kunci');

        $baris = array_map(static fn (array $b): array => [
            'jenjang'   => Jenjang::label($b['jenjang']) ?? $b['jenjang'],
            'jumlah_tim' => (int) ($tim[$b['kunci']] ?? 0),
        ] + $b, $baris);

        $kolom = self::kolom([
            'npsn'               => 'NPSN',
            'nama_sekolah'       => 'Sekolah',
            'jenjang'            => 'Jenjang',
            'kabupaten'          => 'Kabupaten',
            'jumlah_pendaftaran' => ['judul' => 'Pendaftaran', 'jenis' => 'angka'],
            'jumlah_atlet'       => ['judul' => 'Atlet', 'jenis' => 'angka'],
            'jumlah_tim'         => ['judul' => 'Tim', 'jenis' => 'angka'],
            'tagihan'            => ['judul' => 'Tagihan', 'jenis' => 'rupiah'],
        ]);

        return [
            'kolom'  => $kolom,
            'baris'  => $baris,
            'jumlah' => self::barisJumlah($kolom, $baris),
        ];
    }

    private function kelompokUmur(): array
    {
        $atlet = 'SELECT COUNT(*) FROM {atlet} a JOIN {pendaftaran} p ON p.id = a.pendaftaran_id WHERE a.kelompok_umur_id = ku.id';

        $baris = $this->baca(
            "SELECT ku.nama, ({$atlet} AND a.jenis_kelamin = 'L'" . $this->saring() . ') AS putra,'
            . " ({$atlet} AND a.jenis_kelamin = 'P'" . $this->saring() . ') AS putri,'
            . ' (SELECT COUNT(*) FROM {atlet_nomor} an JOIN {atlet} a ON a.id = an.atlet_id JOIN {pendaftaran} p ON p.id = a.pendaftaran_id'
            . ' WHERE a.kelompok_umur_id = ku.id' . $this->saring() . ') AS entri_nomor,'
            . ' (SELECT COUNT(DISTINCT an.nomor_lomba_id, an.regu, ' . self::SEKOLAH . ') FROM {atlet_nomor} an'
            . ' JOIN {atlet} a ON a.id = an.atlet_id JOIN {pendaftaran} p ON p.id = a.pendaftaran_id'
            . " JOIN {nomor_lomba} nl ON nl.id = an.nomor_lomba_id AND nl.jenis = 'beregu'"
            . ' WHERE nl.kelompok_umur_id = ku.id' . $this->saring() . ') AS tim'
            . ' FROM {kelompok_umur} ku ORDER BY ku.urutan, ku.id',
        );

        $baris = array_map(static fn (array $b): array => ['jumlah_atlet' => (int) $b['putra'] + (int) $b['putri']] + $b, $baris);

        $kolom = self::kolom([
            'nama'         => 'Kelompok umur',
            'putra'        => ['judul' => 'Atlet putra', 'jenis' => 'angka'],
            'putri'        => ['judul' => 'Atlet putri', 'jenis' => 'angka'],
            'jumlah_atlet' => ['judul' => 'Atlet unik', 'jenis' => 'angka'],
            'entri_nomor'  => ['judul' => 'Entri nomor lomba', 'jenis' => 'angka'],
            'tim'          => ['judul' => 'Tim', 'jenis' => 'angka'],
        ]);

        return [
            'kolom'  => $kolom,
            'baris'  => $baris,
            'jumlah' => self::barisJumlah($kolom, $baris),
        ];
    }

    private function keuangan(): array
    {
        $baris = array_map(static fn (array $b): array => [
            'tanggal' => tanggal_id((string) $b['dibuat_pada']),
            'lunas'   => $b['status'] === 'lunas' ? (int) $b['total'] : 0,
            'belum'   => $b['status'] === 'lunas' ? 0 : (int) $b['total'],
        ] + self::labelStatus($b), $this->baca(
            'SELECT p.id_pendaftaran, p.nama_sekolah, p.kabupaten, p.dibuat_pada, p.subtotal_individu, p.subtotal_beregu, p.total, p.status'
            // Pendaftaran susulan (K258) tanpa biaya; pembayarannya diurus panitia di luar sistem.
            . ' FROM {pendaftaran} p WHERE p.susulan = 0' . $this->saring('AND') . ' ORDER BY p.id',
        ));

        $kolom = self::kolom([
            'id_pendaftaran'    => 'ID pendaftaran',
            'nama_sekolah'      => 'Sekolah',
            'kabupaten'         => 'Kabupaten',
            'tanggal'           => 'Tanggal daftar',
            'subtotal_individu' => ['judul' => 'Individu', 'jenis' => 'rupiah'],
            'subtotal_beregu'   => ['judul' => 'Beregu', 'jenis' => 'rupiah'],
            'total'             => ['judul' => 'Tagihan', 'jenis' => 'rupiah'],
            'status'            => 'Status',
            'lunas'             => ['judul' => 'Lunas', 'jenis' => 'rupiah'],
            'belum'             => ['judul' => 'Belum dibayar', 'jenis' => 'rupiah'],
        ]);

        return [
            'kolom'  => $kolom,
            'baris'  => $baris,
            'jumlah' => self::barisJumlah($kolom, $baris),

            'tim_tanpa_pembayar' => [
                'kolom' => self::kolom([
                    'kelompok_umur'  => 'Kelompok umur',
                    'nomor_lomba'    => 'Nomor lomba',
                    'nama_sekolah'   => 'Sekolah',
                    'kabupaten'      => 'Kabupaten',
                    'jumlah_anggota' => ['judul' => 'Anggota', 'jenis' => 'angka'],
                    'tarif'          => ['judul' => 'Biaya regu belum ditagih', 'jenis' => 'rupiah'],
                    'pendaftaran'    => 'Pendaftaran anggota',
                ]),
                'baris' => array_map(static fn (array $t): array => [
                    'pendaftaran' => implode('; ', array_map(static fn (array $p): string => $p['id_pendaftaran']
                        . ' (' . (self::STATUS[$p['status']] ?? $p['status']) . ', ' . $p['jumlah_anggota'] . ' anggota)', $t['pendaftaran'])),
                ] + $t, (new TimTanpaPembayar($this->db))->daftar()),
            ],
        ];
    }

    /**
     * Potongan SQL saringan rekap yang sedang disusun; nilainya diikat
     * `baca()` (`:status:`, `:kabupaten:`, …).
     *
     * @param string $awalan `WHERE` atau `AND` sebelum syarat pertama.
     * @param string $kuDari Alias tabel yang `kelompok_umur_id`-nya disaring: `nl` (nomor lomba) atau `a` (atlet).
     */
    private function saring(string $awalan = 'AND', string $kuDari = 'nl'): string
    {
        $syarat = array_map(static fn (string $nama): string => match ($nama) {
            'status'        => 'p.status = :status:',
            'kabupaten'     => 'p.kabupaten = :kabupaten:',
            'jenjang'       => 'p.jenjang = :jenjang:',
            'ku'            => $kuDari . '.kelompok_umur_id = :ku:',
            'nomor'         => 'nl.id = :nomor:',
            default         => 'a.jenis_kelamin = :jenis_kelamin:',
        }, array_keys($this->ikat));

        return $syarat === [] ? '' : " {$awalan} " . implode(' AND ', $syarat);
    }

    /**
     * @param array<string, array{judul: string, jenis?: string}|string> $kolom
     *
     * @return array<string, array{judul: string, jenis: string}>
     */
    private static function kolom(array $kolom): array
    {
        return array_map(static fn (array|string $k): array => is_string($k) ? ['judul' => $k, 'jenis' => 'teks'] : $k + ['jenis' => 'teks'], $kolom);
    }

    /**
     * Baris jumlah: kolom pertama "Jumlah", kolom angka dan rupiah
     * dijumlahkan; `null` bila tidak ada baris.
     *
     * @param array<string, array{judul: string, jenis: string}> $kolom
     * @param list<array<string, mixed>>                          $baris
     *
     * @return array<string, mixed>|null
     */
    private static function barisJumlah(array $kolom, array $baris): ?array
    {
        if ($baris === []) {
            return null;
        }

        $jumlah = [(string) array_key_first($kolom) => 'Jumlah'];

        foreach ($kolom as $kunci => $k) {
            if ($k['jenis'] !== 'teks') {
                $jumlah[$kunci] = array_sum(array_map('intval', array_column($baris, $kunci)));
            }
        }

        return $jumlah;
    }

    /**
     * @param array<string, mixed> $baris
     *
     * @return array<string, mixed>
     */
    private static function labelStatus(array $baris): array
    {
        return ['status' => self::STATUS[$baris['status']] ?? $baris['status']] + $baris;
    }

    /**
     * Jalankan kueri; `{tabel}` diganti nama tabel berawalan, dan nilai
     * saringan yang dipakai kueri ini diikat.
     *
     * @return list<array<string, mixed>>
     */
    private function baca(string $sql): array
    {
        $sql  = (string) preg_replace_callback('/\{(\w+)\}/', fn (array $m): string => $this->db->prefixTable($m[1]), $sql);
        $ikat = array_filter($this->ikat, static fn (string $nama): bool => str_contains($sql, ':' . $nama . ':'), ARRAY_FILTER_USE_KEY);

        return $this->db->query($sql, $ikat === [] ? null : $ikat)->getResultArray();
    }
}
