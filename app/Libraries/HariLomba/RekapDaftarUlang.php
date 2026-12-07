<?php

namespace App\Libraries\HariLomba;

use App\Libraries\Istilah;
use App\Libraries\Panel\TabelSisiServer;
use App\Libraries\PesertaPublik;
use Closure;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\BaseConnection;

/**
 * Rekap kehadiran daftar ulang (F12-01, K195): kartu angka, tabel per
 * sekolah dan per atlet (`TabelSisiServer`, halaman/saringan/urut di basis
 * data), dan baris untuk Excel dan PDF.
 *
 * Hanya pendaftaran **Lunas** yang punya atlet. Sekolah = satu pendaftaran
 * (pendaftaran ber-NPSN sama sudah digabung, K109).
 *
 *     $rekap = new RekapDaftarUlang();
 *     $rekap->angka();   // ['sekolah' => 40, 'sudah' => 12, 'belum' => 28, 'ikut' => 80, 'tidak' => 3, 'belum_atlet' => 150, 'atlet' => 233]
 *     RekapDaftarUlang::tabelSekolah()->jawab(RekapDaftarUlang::pembuatSekolah(), $get);
 *     RekapDaftarUlang::tabelAtlet()->semuaBaris(RekapDaftarUlang::pembuatAtlet(), $get);
 */
final class RekapDaftarUlang
{
    /**
     * Saringan status daftar ulang sekolah.
     *
     * @var array<string, string>
     */
    public const STATUS_SEKOLAH = ['sudah' => 'Sudah daftar ulang', 'belum' => 'Belum daftar ulang'];

    /**
     * Kolom Excel/PDF per sekolah.
     *
     * @var array<string, string>
     */
    public const KOLOM_SEKOLAH = [
        'nama_sekolah'     => 'Sekolah',
        'npsn'             => 'NPSN',
        'id_pendaftaran'   => 'ID pendaftaran',
        'kabupaten'        => 'Kabupaten',
        'jumlah_atlet'     => 'Atlet',
        'jumlah_ikut'      => 'Ikut',
        'jumlah_tidak'     => 'Tidak ikut',
        'jumlah_belum'     => 'Belum diverifikasi',
        'status'           => 'Daftar ulang',
        'bib_diambil_pada' => 'BIB diambil',
        'nama_pengambil'   => 'Pengambil',
        'petugas'          => 'Petugas',
    ];

    /**
     * Kolom Excel/PDF per atlet.
     *
     * @var array<string, string>
     */
    public const KOLOM_ATLET = [
        'nomor_dada'     => 'BIB',
        'nama'           => 'Nama',
        'kelompok_umur'  => 'Kelompok umur',
        'jenis_kelamin'  => 'Putra/Putri',
        'nomor_lomba'    => 'Nomor lomba',
        'nama_sekolah'   => 'Sekolah',
        'npsn'           => 'NPSN',
        'id_pendaftaran' => 'ID pendaftaran',
        'keadaan'        => 'Verifikasi',
        'ikut_pada'      => 'Diverifikasi',
        'ikut_oleh'      => 'Oleh',
        'status'         => 'BIB sekolah',
    ];

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Angka kartu rekap.
     *
     * @return array{sekolah: int, sudah: int, belum: int, atlet: int, ikut: int, tidak: int, belum_atlet: int}
     */
    public function angka(): array
    {
        $sekolah = $this->db->query(
            'SELECT COUNT(*) AS sekolah, SUM(du.id IS NOT NULL) AS sudah FROM ' . $this->db->prefixTable('pendaftaran') . ' p'
            . ' LEFT JOIN ' . $this->db->prefixTable('daftar_ulang') . ' du ON du.pendaftaran_id = p.id'
            . " WHERE p.status = 'lunas' AND EXISTS (SELECT 1 FROM " . $this->db->prefixTable('atlet') . ' a0 WHERE a0.pendaftaran_id = p.id)',
        )->getRowArray();
        $atlet = $this->db->query(
            'SELECT COUNT(*) AS atlet, SUM(a.ikut = 1) AS ikut, SUM(a.ikut = 0) AS tidak FROM ' . $this->db->prefixTable('atlet') . ' a'
            . ' JOIN ' . $this->db->prefixTable('pendaftaran') . " p ON p.id = a.pendaftaran_id WHERE p.status = 'lunas'",
        )->getRowArray();

        $jumlahSekolah = (int) ($sekolah['sekolah'] ?? 0);
        $sudah         = (int) ($sekolah['sudah'] ?? 0);
        $jumlahAtlet   = (int) ($atlet['atlet'] ?? 0);
        $ikut          = (int) ($atlet['ikut'] ?? 0);
        $tidak         = (int) ($atlet['tidak'] ?? 0);

        return [
            'sekolah'     => $jumlahSekolah,
            'sudah'       => $sudah,
            'belum'       => $jumlahSekolah - $sudah,
            'atlet'       => $jumlahAtlet,
            'ikut'        => $ikut,
            'tidak'       => $tidak,
            'belum_atlet' => $jumlahAtlet - $ikut - $tidak,
        ];
    }

    /**
     * Kabupaten pendaftaran Lunas, untuk saringan.
     *
     * @return list<string>
     */
    public function kabupaten(): array
    {
        return array_values(array_filter(array_map('strval', array_column($this->db->table('pendaftaran')
            ->select('kabupaten')->distinct()->where('status', 'lunas')->where('kabupaten IS NOT NULL', null, false)
            ->orderBy('kabupaten')->get()->getResultArray(), 'kabupaten')), static fn (string $k): bool => trim($k) !== ''));
    }

    // ---------- Per sekolah ----------

    public static function tabelSekolah(): TabelSisiServer
    {
        return (new TabelSisiServer(
            kolom: [
                'nama_sekolah'     => ['sql' => 'p.nama_sekolah', 'cari' => true],
                'npsn'             => ['sql' => 'p.npsn', 'cari' => true],
                'id_pendaftaran'   => ['sql' => 'p.id_pendaftaran', 'cari' => true],
                'kabupaten'        => ['sql' => 'p.kabupaten'],
                'jumlah_atlet'     => ['sql' => 'jumlah_atlet'],
                'jumlah_ikut'      => ['sql' => 'jumlah_ikut'],
                'jumlah_tidak'     => ['sql' => 'jumlah_tidak'],
                'jumlah_belum'     => ['sql' => 'jumlah_belum'],
                'status'           => ['sql' => 'du.id IS NULL'],
                'bib_diambil_pada' => ['sql' => 'du.bib_diambil_pada'],
                'nama_pengambil'   => ['sql' => 'du.nama_pengambil', 'cari' => true],
                'petugas'          => ['sql' => 'du.petugas'],
            ],
            saringan: [
                'status'        => static fn (BaseBuilder $b, string $nilai): BaseBuilder => match ($nilai) {
                    'sudah' => $b->where('du.id IS NOT NULL', null, false),
                    'belum' => $b->where('du.id IS NULL', null, false),
                    default => $b,
                },
                'kelompok_umur' => static fn (BaseBuilder $b, string $nilai): BaseBuilder => ctype_digit($nilai)
                    ? $b->where('EXISTS (SELECT 1 FROM ' . $b->db()->prefixTable('atlet') . ' a_ku WHERE a_ku.pendaftaran_id = p.id AND a_ku.kelompok_umur_id = ' . (int) $nilai . ')', null, false)
                    : $b,
                'kabupaten'     => 'p.kabupaten',
            ],
            urutBawaan: ['p.nama_sekolah' => 'asc', 'p.id' => 'asc'],
        ))->bentukBaris(static fn (array $b): array => [
            'pendaftaran_id'   => (int) $b['pendaftaran_id'],
            'npsn'             => (string) ($b['npsn'] ?? ''),
            'kabupaten'        => (string) ($b['kabupaten'] ?? ''),
            'jumlah_atlet'     => (int) $b['jumlah_atlet'],
            'jumlah_ikut'      => (int) $b['jumlah_ikut'],
            'jumlah_tidak'     => (int) $b['jumlah_tidak'],
            'jumlah_belum'     => (int) $b['jumlah_belum'],
            'status'           => $b['bib_diambil_pada'] === null ? 'belum' : 'sudah',
            'bib_diambil_pada' => $b['bib_diambil_pada'] === null ? '' : tanggal_id((string) $b['bib_diambil_pada'], true),
            'nama_pengambil'   => (string) ($b['nama_pengambil'] ?? ''),
            'petugas'          => (string) ($b['petugas'] ?? ''),
        ] + $b);
    }

    /**
     * Satu baris per pendaftaran Lunas yang punya atlet; jumlah atlet lewat subkueri.
     *
     * @return Closure(): BaseBuilder
     */
    public static function pembuatSekolah(): Closure
    {
        return static function (): BaseBuilder {
            $db    = db_connect();
            $atlet = $db->prefixTable('atlet');
            $hitung = static fn (string $syarat): string => "(SELECT COUNT(*) FROM {$atlet} a WHERE a.pendaftaran_id = p.id{$syarat})";

            return $db->table('pendaftaran p')
                ->select('p.id AS pendaftaran_id, p.id_pendaftaran, p.nama_sekolah, p.npsn, p.kabupaten')
                ->select($hitung('') . ' AS jumlah_atlet', false)
                ->select($hitung(' AND a.ikut = 1') . ' AS jumlah_ikut', false)
                ->select($hitung(' AND a.ikut = 0') . ' AS jumlah_tidak', false)
                ->select($hitung(' AND a.ikut IS NULL') . ' AS jumlah_belum', false)
                ->select('du.bib_diambil_pada, du.nama_pengambil, du.petugas')
                ->join('daftar_ulang du', 'du.pendaftaran_id = p.id', 'left')
                ->where('p.status', 'lunas')
                ->where("EXISTS (SELECT 1 FROM {$atlet} a0 WHERE a0.pendaftaran_id = p.id)", null, false);
        };
    }

    // ---------- Per atlet ----------

    public static function tabelAtlet(): TabelSisiServer
    {
        return (new TabelSisiServer(
            kolom: [
                'nomor_dada'     => ['sql' => 'a.nomor_dada', 'cari' => true],
                'nama'           => ['sql' => 'a.nama', 'cari' => true],
                'kelompok_umur'  => ['sql' => 'ku.urutan'],
                'jenis_kelamin'  => ['sql' => 'a.jenis_kelamin'],
                'nomor_lomba'    => ['urut' => false],
                'nama_sekolah'   => ['sql' => 'p.nama_sekolah', 'cari' => true],
                'npsn'           => ['sql' => 'p.npsn', 'cari' => true],
                'id_pendaftaran' => ['sql' => 'p.id_pendaftaran', 'cari' => true],
                'keadaan'        => ['sql' => 'COALESCE(a.ikut, 2)'],
                'ikut_pada'      => ['sql' => 'a.ikut_pada'],
                'ikut_oleh'      => ['sql' => 'a.ikut_oleh'],
                'status'         => ['sql' => 'du.id IS NULL'],
            ],
            saringan: [
                'ikut'          => static fn (BaseBuilder $b, string $nilai): BaseBuilder => match ($nilai) {
                    AtletIkut::IKUT       => $b->where('a.ikut', 1),
                    AtletIkut::TIDAK_IKUT => $b->where('a.ikut', 0),
                    AtletIkut::BELUM      => $b->where('a.ikut', null),
                    default               => $b,
                },
                'status'        => static fn (BaseBuilder $b, string $nilai): BaseBuilder => match ($nilai) {
                    'sudah' => $b->where('du.id IS NOT NULL', null, false),
                    'belum' => $b->where('du.id IS NULL', null, false),
                    default => $b,
                },
                'kelompok_umur' => static fn (BaseBuilder $b, string $nilai): BaseBuilder => ctype_digit($nilai) ? $b->where('a.kelompok_umur_id', (int) $nilai) : $b,
                'jenis_kelamin' => ['sql' => 'a.jenis_kelamin', 'nilai' => ['L', 'P']],
                'kabupaten'     => 'p.kabupaten',
            ],
            urutBawaan: ['p.nama_sekolah' => 'asc', 'p.id' => 'asc', 'a.nomor_dada' => 'asc', 'a.id' => 'asc'],
        ))->bentukBaris(static fn (array $b): array => [
            'pendaftaran_id' => (int) $b['pendaftaran_id'],
            'nomor_dada'     => (string) ($b['nomor_dada'] ?? ''),
            'npsn'           => (string) ($b['npsn'] ?? ''),
            'jenis_kelamin'  => PesertaPublik::JENIS_KELAMIN[$b['jenis_kelamin']] ?? (string) $b['jenis_kelamin'],
            'nomor_lomba'    => (string) ($b['nomor_lomba'] ?? ''),
            'keadaan'        => AtletIkut::keadaan($b['ikut']),
            'ikut_pada'      => $b['ikut_pada'] === null ? '' : tanggal_id((string) $b['ikut_pada'], true),
            'ikut_oleh'      => (string) ($b['ikut_oleh'] ?? ''),
            'status'         => $b['bib_diambil_pada'] === null ? 'belum' : 'sudah',
        ] + $b);
    }

    /**
     * Satu baris per atlet pendaftaran Lunas; nomor lomba digabung lewat subkueri.
     *
     * @return Closure(): BaseBuilder
     */
    public static function pembuatAtlet(): Closure
    {
        return static function (): BaseBuilder {
            $db = db_connect();

            $nomor = '(SELECT GROUP_CONCAT(CONCAT(nl.nama, \' \', IF(nl.kategori = \'mix\', \'mixed\', nl.kategori),'
                . ' IF(an.regu IS NULL, \'\', CONCAT(\' Regu \', an.regu, IF(an.peran = \'cadangan\', \' (cadangan)\', \'\'))))'
                . ' ORDER BY nl.urutan, nl.id SEPARATOR \', \')'
                . ' FROM ' . $db->prefixTable('atlet_nomor') . ' an'
                . ' JOIN ' . $db->prefixTable('nomor_lomba') . ' nl ON nl.id = an.nomor_lomba_id'
                . ' WHERE an.atlet_id = a.id)';

            return $db->table('atlet a')
                ->select('a.id, a.nomor_dada, a.nama, a.jenis_kelamin, a.ikut, a.ikut_pada, a.ikut_oleh')
                ->select('ku.nama AS kelompok_umur')
                ->select($nomor . ' AS nomor_lomba', false)
                ->select('p.id AS pendaftaran_id, p.id_pendaftaran, p.nama_sekolah, p.npsn, p.kabupaten')
                ->select('du.bib_diambil_pada')
                ->join('pendaftaran p', 'p.id = a.pendaftaran_id')
                ->join('kelompok_umur ku', 'ku.id = a.kelompok_umur_id')
                ->join('daftar_ulang du', 'du.pendaftaran_id = p.id', 'left')
                ->where('p.status', 'lunas');
        };
    }

    /**
     * Tombol batal untuk satu baris tabel rekap (F13-06, K224 butir 1):
     * per sekolah "Batalkan BIB diambil" bila BIB sudah diambil, per atlet
     * "Batalkan Ikut"/"Batalkan Tidak ikut" bila atlet sudah diverifikasi.
     * Berisi alamat rute `batal-bib`/`batal-ikut` yang sudah ada dan kalimat
     * dialog konfirmasi (`konfirmasi.js`) yang menyebut sekolah/atlet serta
     * akibatnya. `null` bila tidak ada yang bisa dibatalkan.
     *
     * @param 'atlet'|'sekolah'    $jenis
     * @param array<string, mixed> $baris baris `tabelSekolah()`/`tabelAtlet()`
     *
     * @return array{alamat: string, atlet: int|null, label: string, judul: string, pesan: string, tombol: string}|null
     */
    public static function batal(string $jenis, array $baris): ?array
    {
        $sekolah = (string) ($baris['nama_sekolah'] ?? '');

        if ($jenis === 'sekolah') {
            return ($baris['status'] ?? '') !== 'sudah' ? null : [
                'alamat' => site_url('admin/daftar-ulang/' . (int) $baris['pendaftaran_id'] . '/batal-bib'),
                'atlet'  => null,
                'label'  => 'Batalkan BIB diambil',
                'judul'  => 'Batalkan BIB diambil?',
                'pesan'  => 'Catatan BIB diambil untuk ' . $sekolah . ' akan dihapus. Sekolah ini kembali tercatat belum daftar ulang. Tanda Ikut dan Tidak ikut atletnya tidak berubah.',
                'tombol' => 'Ya, batalkan',
            ];
        }

        $keadaan = (string) ($baris['keadaan'] ?? AtletIkut::BELUM);

        if (! in_array($keadaan, [AtletIkut::IKUT, AtletIkut::TIDAK_IKUT], true)) {
            return null;
        }

        $label  = AtletIkut::LABEL[$keadaan];
        $nomor  = trim((string) ($baris['nomor_dada'] ?? ''));
        $siapa  = (string) ($baris['nama'] ?? '') . ' (' . ($nomor === '' ? '' : 'BIB ' . $nomor . ', ') . $sekolah . ')';
        $akibat = $keadaan === AtletIkut::IKUT
            ? 'Atlet kembali belum diverifikasi dan tidak lagi dihitung hadir.'
            : 'Atlet kembali belum diverifikasi dan masuk lagi ke pembagian heat dan daftar peserta.';

        return [
            'alamat' => site_url('admin/daftar-ulang/' . (int) $baris['pendaftaran_id'] . '/batal-ikut'),
            'atlet'  => (int) $baris['id'],
            'label'  => 'Batalkan ' . $label,
            'judul'  => 'Batalkan ' . $label . '?',
            'pesan'  => 'Tanda ' . $label . ' untuk ' . $siapa . ' akan dihapus. ' . $akibat,
            'tombol' => 'Ya, batalkan',
        ];
    }

    /**
     * Baris untuk Excel/PDF: label status dan keadaan diganti teks.
     *
     * @param list<array<string, mixed>> $baris
     *
     * @return list<array<string, mixed>>
     */
    public static function barisEkspor(array $baris): array
    {
        return array_map(static fn (array $b): array => [
            'status'  => self::STATUS_SEKOLAH[$b['status']] ?? $b['status'],
            'keadaan' => isset($b['keadaan']) ? (AtletIkut::LABEL[$b['keadaan']] ?? $b['keadaan']) : null,
            // Label laporan Istilah (F15-22): "KU 10" dan "Putra" seperti paket yang dipakai.
            ...(isset($b['kelompok_umur']) ? ['kelompok_umur' => Istilah::kelompokUmur((string) $b['kelompok_umur'], 'laporan')] : []),
            ...(isset($b['jenis_kelamin']) ? ['jenis_kelamin' => Istilah::jenisKelamin(mb_strtolower((string) $b['jenis_kelamin']), (string) $b['jenis_kelamin'], 'laporan')] : []),
        ] + $b, $baris);
    }

    /**
     * Kolom Excel per sekolah atau per atlet (`KOLOM_SEKOLAH`, `KOLOM_ATLET`)
     * dengan judul BIB, Sekolah, Kelompok umur, dan Putra/Putri dari label
     * laporan Pengaturan > Istilah (F15-22).
     *
     * @return array<string, string>
     */
    public static function kolomEkspor(string $jenis): array
    {
        $bib   = Istilah::laporan('bib');
        $ganti = [
            'nomor_dada'       => $bib,
            'nama_sekolah'     => Istilah::laporan('sekolah'),
            'kelompok_umur'    => Istilah::laporan('kelompok_umur'),
            'jenis_kelamin'    => Istilah::laporan('putra') . '/' . Istilah::laporan('putri'),
            'bib_diambil_pada' => $bib . ' diambil',
        ];
        $kolom = self::KOLOM_SEKOLAH;

        if ($jenis === 'atlet') {
            $kolom           = self::KOLOM_ATLET;
            $ganti['status'] = $bib . ' sekolah';
        }

        return array_merge($kolom, array_intersect_key($ganti, $kolom));
    }
}
