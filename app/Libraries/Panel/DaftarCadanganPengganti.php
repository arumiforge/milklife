<?php

namespace App\Libraries\Panel;

use App\Libraries\HariLomba\AtletIkut;
use App\Libraries\Pendaftaran\Regu;
use App\Models\NomorLombaModel;
use CodeIgniter\Database\BaseConnection;

/**
 * Tiga daftar halaman "Cadangan dan pengganti" (F14-17, K256), dipakai
 * tabel halaman dan unduhan Excel yang sama:
 *
 * - `bib()`: semua BIB cadangan, urut KU lalu nomor: keadaan Belum
 *   dipakai/Dipakai, atlet pemakai dan sekolahnya (pemegang nomor itu di
 *   `atlet`; bila atletnya sudah diganti lagi, dari `atlet_diganti`),
 *   siapa yang digantikan (`atlet_diganti.pengganti_nomor_dada`), dan waktu
 *   dipakai.
 * - `regu()`: anggota berperan `cadangan` di nomor lomba beregu, hanya
 *   pendaftaran Lunas, dengan keadaan daftar ulang (Ikut/Tidak ikut/Belum
 *   diverifikasi, `AtletIkut`).
 * - `gantiAtlet()`: riwayat ganti atlet dari `atlet_diganti`, terbaru di
 *   atas, dengan tanda BIB baru dari cadangan.
 *
 * `KOLOM_*` adalah kolom Excel (`EksporExcel`) dari kunci baris yang sama.
 * Kolom `susulan` ("Ya" atau kosong) menandai atlet dari pendaftaran
 * susulan buatan admin (F14-18, K258).
 */
final class DaftarCadanganPengganti
{
    public const BELUM_DIPAKAI = 'Belum dipakai';

    public const DIPAKAI = 'Dipakai';

    public const KOLOM_BIB = [
        'nomor_dada'   => 'BIB',
        'ku'           => 'Kelompok umur',
        'keadaan'      => 'Keadaan',
        'atlet'        => 'Atlet',
        'sekolah'      => 'Sekolah',
        'menggantikan' => 'Menggantikan',
        'dipakai_pada' => 'Waktu dipakai',
        'dibuat_pada'  => 'Waktu dipesan',
    ];

    public const KOLOM_REGU = [
        'nomor_lomba' => 'Nomor lomba',
        'ku'          => 'Kelompok umur',
        'regu'        => 'Regu',
        'nama'        => 'Nama',
        'nisn'        => 'NISN',
        'sekolah'     => 'Sekolah',
        'nomor_dada'  => 'BIB',
        'keadaan'     => 'Keadaan',
        'susulan'     => 'Susulan',
    ];

    public const KOLOM_GANTI = [
        'waktu'          => 'Waktu',
        'id_pendaftaran' => 'ID pendaftaran',
        'sekolah'        => 'Sekolah',
        'ku'             => 'Kelompok umur',
        'atlet_lama'     => 'Atlet lama',
        'bib_lama'       => 'BIB lama',
        'atlet_baru'     => 'Atlet baru',
        'bib_baru'       => 'BIB baru',
        'dari_cadangan'  => 'BIB baru dari cadangan',
        'alasan'         => 'Alasan',
        'admin'          => 'Admin',
        'susulan'        => 'Susulan',
    ];

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * @return list<array{id: int, nomor_dada: string, ku: string, ku_id: int, dipakai: bool, keadaan: string, atlet: string, diganti_lagi: bool, sekolah: string, pendaftaran_id: int|null, menggantikan: string, dipakai_pada: string, dibuat_pada: string}>
     */
    public function bib(): array
    {
        $baris = $this->db->query(
            'SELECT bc.id, bc.nomor_dada, bc.kelompok_umur_id, bc.dipakai_pada, bc.dibuat_pada, ku.nama AS ku,
                    a.nama AS atlet, p.id AS pendaftaran_id, p.nama_sekolah,
                    dl.nama AS atlet_diganti, dl.pengganti_nama, pdl.id AS pendaftaran_diganti_id, pdl.nama_sekolah AS sekolah_diganti,
                    dg.nama AS menggantikan, dg.nomor_dada AS bib_digantikan
             FROM bib_cadangan bc
             JOIN kelompok_umur ku ON ku.id = bc.kelompok_umur_id
             LEFT JOIN atlet a ON a.nomor_dada = bc.nomor_dada
             LEFT JOIN pendaftaran p ON p.id = a.pendaftaran_id
             LEFT JOIN atlet_diganti dl ON a.id IS NULL AND dl.nomor_dada = bc.nomor_dada
             LEFT JOIN pendaftaran pdl ON pdl.id = dl.pendaftaran_id
             LEFT JOIN atlet_diganti dg ON dg.pengganti_nomor_dada = bc.nomor_dada
             ORDER BY ku.urutan, ku.id, bc.id',
        )->getResultArray();

        $hasil = [];

        foreach ($baris as $b) {
            $dipakai = $b['dipakai_pada'] !== null;
            $lagi    = $dipakai && $b['atlet'] === null && $b['atlet_diganti'] !== null;
            $atlet   = $dipakai ? (string) ($b['atlet'] ?? $b['atlet_diganti'] ?? '') : '';

            $hasil[(int) $b['id']] ??= [
                'id'             => (int) $b['id'],
                'nomor_dada'     => (string) $b['nomor_dada'],
                'ku'             => (string) $b['ku'],
                'ku_id'          => (int) $b['kelompok_umur_id'],
                'dipakai'        => $dipakai,
                'keadaan'        => $dipakai ? self::DIPAKAI : self::BELUM_DIPAKAI,
                'atlet'          => $dipakai && $atlet === '' ? 'Atlet sudah dihapus' : $atlet,
                'diganti_lagi'   => $lagi,
                'sekolah'        => $dipakai ? (string) ($b['nama_sekolah'] ?? $b['sekolah_diganti'] ?? '') : '',
                'pendaftaran_id' => $dipakai && ($b['pendaftaran_id'] ?? $b['pendaftaran_diganti_id']) !== null ? (int) ($b['pendaftaran_id'] ?? $b['pendaftaran_diganti_id']) : null,
                'menggantikan'   => $b['menggantikan'] === null ? '' : $b['menggantikan'] . ($b['bib_digantikan'] === null ? '' : ' (BIB ' . $b['bib_digantikan'] . ')'),
                'dipakai_pada'   => $dipakai ? tanggal_id((string) $b['dipakai_pada'], true) : '',
                'dibuat_pada'    => tanggal_id((string) $b['dibuat_pada'], true),
            ];
        }

        return array_values($hasil);
    }

    /**
     * @return list<array{nomor_lomba_id: int, nomor_lomba: string, ku: string, regu: string, nama: string, nisn: string, sekolah: string, pendaftaran_id: int, nomor_dada: string, keadaan: string, kunci_keadaan: string}>
     */
    public function regu(): array
    {
        $baris = $this->db->table('atlet_nomor an')
            ->select('an.nomor_lomba_id, an.regu, nl.nama AS nomor, nl.kategori, ku.nama AS ku, a.nama, a.nisn, a.nomor_dada, a.ikut, p.id AS pendaftaran_id, p.nama_sekolah, p.susulan')
            ->join('atlet a', 'a.id = an.atlet_id')
            ->join('pendaftaran p', 'p.id = a.pendaftaran_id')
            ->join('nomor_lomba nl', 'nl.id = an.nomor_lomba_id')
            ->join('kelompok_umur ku', 'ku.id = nl.kelompok_umur_id')
            ->where('an.peran', 'cadangan')
            ->where('nl.jenis', 'beregu')
            ->where('p.status', 'lunas')
            ->orderBy('ku.urutan')->orderBy('ku.id')->orderBy('nl.urutan')->orderBy('nl.id')
            ->orderBy('p.nama_sekolah')->orderBy('an.regu')->orderBy('a.id')
            ->get()->getResultArray();

        return array_map(static function (array $b): array {
            $keadaan = AtletIkut::keadaan($b['ikut']);

            return [
                'nomor_lomba_id' => (int) $b['nomor_lomba_id'],
                'nomor_lomba'    => NomorLombaModel::namaLengkap(['nama' => $b['nomor'], 'kategori' => $b['kategori']]),
                'ku'             => (string) $b['ku'],
                'regu'           => Regu::label((string) $b['regu']),
                'nama'           => (string) $b['nama'],
                'nisn'           => (string) $b['nisn'],
                'sekolah'        => (string) $b['nama_sekolah'],
                'pendaftaran_id' => (int) $b['pendaftaran_id'],
                'nomor_dada'     => (string) ($b['nomor_dada'] ?? ''),
                'keadaan'        => AtletIkut::LABEL[$keadaan],
                'kunci_keadaan'  => $keadaan,
                // Pendaftaran susulan buatan admin (F14-18, K258): "Ya" atau kosong.
                'susulan'        => (int) $b['susulan'] === 1 ? 'Ya' : '',
            ];
        }, $baris);
    }

    /**
     * @return list<array{id: int, waktu: string, waktu_urut: string, id_pendaftaran: string, pendaftaran_id: int, sekolah: string, ku: string, atlet_lama: string, bib_lama: string, atlet_baru: string, bib_baru: string, cadangan: bool, dari_cadangan: string, alasan: string, admin: string}>
     */
    public function gantiAtlet(): array
    {
        $baris = $this->db->query(
            'SELECT g.id, g.dibuat_pada, g.nama, g.nomor_dada, g.kelompok_umur, g.pengganti_nama, g.pengganti_nomor_dada, g.alasan, g.diganti_oleh,
                    p.id AS pendaftaran_id, p.id_pendaftaran, p.nama_sekolah, p.susulan, bc.id AS cadangan_id
             FROM atlet_diganti g
             JOIN pendaftaran p ON p.id = g.pendaftaran_id
             LEFT JOIN bib_cadangan bc ON bc.nomor_dada = g.pengganti_nomor_dada
             ORDER BY g.dibuat_pada DESC, g.id DESC',
        )->getResultArray();

        return array_map(static fn (array $b): array => [
            'id'             => (int) $b['id'],
            'waktu'          => tanggal_id((string) $b['dibuat_pada'], true),
            'waktu_urut'     => (string) $b['dibuat_pada'],
            'id_pendaftaran' => (string) $b['id_pendaftaran'],
            'pendaftaran_id' => (int) $b['pendaftaran_id'],
            'sekolah'        => (string) $b['nama_sekolah'],
            'ku'             => (string) $b['kelompok_umur'],
            'atlet_lama'     => (string) $b['nama'],
            'bib_lama'       => (string) ($b['nomor_dada'] ?? ''),
            'atlet_baru'     => (string) $b['pengganti_nama'],
            'bib_baru'       => (string) ($b['pengganti_nomor_dada'] ?? ''),
            'cadangan'       => $b['cadangan_id'] !== null,
            'dari_cadangan'  => $b['cadangan_id'] !== null ? 'Ya' : 'Tidak',
            'alasan'         => (string) $b['alasan'],
            'admin'          => (string) $b['diganti_oleh'],
            'susulan'        => (int) $b['susulan'] === 1 ? 'Ya' : '',
        ], $baris);
    }
}
