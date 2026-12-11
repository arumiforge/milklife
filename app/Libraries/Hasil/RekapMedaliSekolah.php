<?php

namespace App\Libraries\Hasil;

use App\Libraries\Pendaftaran\Regu;
use CodeIgniter\Database\BaseConnection;

/**
 * Rekap perolehan medali per sekolah (F17-56, K385), tab **Per sekolah** di
 * menu Rekap juara panel admin, dengan PDF dan Excel. Hanya panel.
 *
 * - Kelompok sama dengan rekap juara per nomor (`RekapJuara`): kelompok
 *   klasemen (`MetodeKlasemen::susunan()`), nama ubahan admin dipakai
 *   bersama (`RekapJuara.nama`).
 * - Sekolah = kontingen klasemen (NPSN, atau pendaftaran bila tanpa NPSN).
 *   Semua sekolah yang punya atlet Lunas di nomor yang dilombakan di
 *   kelompok itu ikut, juga yang belum punya medali.
 * - Medali dari `HasilLomba::juara()` (babak Final, termasuk yang belum
 *   terbit), jadi angkanya sama dengan klasemen; urutan sekolah sama dengan
 *   klasemen (`Klasemen::urutkan()`, metode Medali atau Poin dari
 *   Pengaturan > Hasil). Sekolah tanpa medali (dan tanpa poin) di bawah
 *   dengan peringkat bersama.
 * - Tiap sekolah: daftar atlet peraih juara 1–3, urut juara lalu urutan
 *   nomor seperti halaman hasil. Regu: Nama berisi nama regu (bila sekolah
 *   punya lebih dari satu regu di nomor itu) dan anggota intinya.
 *
 *     $data = (new RekapMedaliSekolah())->data();
 *     $data[0]['sekolah'][0];   // ['peringkat' => 1, 'sekolah' => 'SD …', 'emas' => 3, …, 'atlet' => [['no' => 1, 'nomor' => 'Lari 60 m putra', 'juara' => 1, …], …]]
 */
final class RekapMedaliSekolah
{
    /**
     * Isi rekap: ringkasan dan daftar atlet, atau ringkasan saja.
     *
     * @var array<string, string>
     */
    public const ISI = [
        'lengkap'   => 'Ringkasan dan daftar atlet',
        'ringkasan' => 'Ringkasan saja',
    ];

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Rekap semua kelompok, termasuk nomor yang belum terbit.
     *
     * @return list<array<string, mixed>> lihat `susun()`
     */
    public function data(): array
    {
        return self::susun(
            (new HasilLomba($this->db))->juara(false, Klasemen::PERINGKAT_POIN),
            // Kelompok umur di luar klasemen tetap punya bagian (K402).
            MetodeKlasemen::susunanRekap($this->db),
            $this->sekolahPeserta(),
            MetodeKlasemen::metode() === Klasemen::POIN,
            MetodeKlasemen::poin(),
            RekapJuara::namaTersimpan(),
        );
    }

    /**
     * Susun rekap per kelompok, murni.
     *
     * @param list<array<string, mixed>>                                                         $juara      `HasilLomba::juara(…, 8)`
     * @param list<array{kunci: string, label: string, kelompok_umur_id: list<int>}>             $susunan    `MetodeKlasemen::susunan()`
     * @param list<array{kelompok_umur_id: int, pendaftaran_id: int, npsn: string|null, sekolah: string}> $peserta `sekolahPeserta()`
     * @param list<int>                                                                          $poin       poin peringkat 1–8
     * @param array<string, string>                                                              $namaUbah   `RekapJuara::namaTersimpan()`
     *
     * @return list<array{kunci: string, kunci_nama: string, label: string, nama_ubah: string|null, kelompok_umur_id: list<int>, poin: bool, sekolah: list<array{peringkat: int, sekolah: string, npsn: string|null, emas: int, perak: int, perunggu: int, jumlah: int, poin: int, atlet: list<array<string, mixed>>}>}>
     */
    public static function susun(array $juara, array $susunan, array $peserta, bool $metodePoin, array $poin = Klasemen::POIN_BAWAAN, array $namaUbah = []): array
    {
        $poin     = array_values(array_map('intval', $poin));
        $grupKu   = [];
        $kontingen = [];

        foreach ($susunan as $i => $s) {
            foreach ($s['kelompok_umur_id'] as $id) {
                $grupKu[(int) $id] ??= $i;
            }
        }

        $baru = static fn (string $sekolah, ?string $npsn): array => ['sekolah' => $sekolah, 'npsn' => $npsn, 'emas' => 0, 'perak' => 0, 'perunggu' => 0, 'poin' => 0, 'atlet' => []];

        // Juara dulu supaya nama sekolah sama dengan klasemen (nama dari juara pertama).
        foreach (array_values($juara) as $urutan => $j) {
            $peringkat = (int) $j['peringkat'];
            $grup      = $grupKu[(int) $j['kelompok_umur_id']] ?? null;

            if ($grup === null || $peringkat < 1 || $peringkat > Klasemen::PERINGKAT_POIN) {
                continue;
            }

            $npsn  = self::npsn($j['npsn'] ?? null);
            $kunci = self::kunciKontingen($npsn, (int) $j['pendaftaran_id']);

            $kontingen[$grup][$kunci] ??= $baru((string) $j['sekolah'], $npsn);
            $kontingen[$grup][$kunci]['poin'] += max(0, $poin[$peringkat - 1] ?? 0);

            if ($peringkat > 3) {
                continue;
            }

            $kontingen[$grup][$kunci][Klasemen::NAMA_MEDALI[$peringkat]]++;
            $kontingen[$grup][$kunci]['atlet'][] = self::barisAtlet($j, $urutan);
        }

        foreach ($peserta as $p) {
            $grup = $grupKu[(int) $p['kelompok_umur_id']] ?? null;

            if ($grup === null) {
                continue;
            }

            $npsn = self::npsn($p['npsn'] ?? null);

            $kontingen[$grup][self::kunciKontingen($npsn, (int) $p['pendaftaran_id'])] ??= $baru((string) $p['sekolah'], $npsn);
        }

        $hasil = [];

        foreach ($susunan as $i => $s) {
            $sekolah = [];

            foreach ($kontingen[$i] ?? [] as $k) {
                usort($k['atlet'], static fn (array $x, array $y): int => [$x['juara'], $x['urutan']] <=> [$y['juara'], $y['urutan']]);

                foreach ($k['atlet'] as $n => $a) {
                    unset($k['atlet'][$n]['urutan']);
                    $k['atlet'][$n]['no'] = $n + 1;
                }

                $sekolah[] = $k + ['jumlah' => $k['emas'] + $k['perak'] + $k['perunggu']];
            }

            $kunciNama = RekapJuara::kunciNama($s['kelompok_umur_id']);
            $hasil[]   = [
                'kunci'            => $s['kunci'],
                'kunci_nama'       => $kunciNama,
                'label'            => $s['label'],
                'nama_ubah'        => $namaUbah[$kunciNama] ?? null,
                'kelompok_umur_id' => array_values(array_map('intval', $s['kelompok_umur_id'])),
                'poin'             => $metodePoin,
                'sekolah'          => array_map(static fn (array $k): array => [
                    'peringkat' => $k['peringkat'],
                    'sekolah'   => $k['sekolah'],
                    'npsn'      => $k['npsn'],
                    'emas'      => $k['emas'],
                    'perak'     => $k['perak'],
                    'perunggu'  => $k['perunggu'],
                    'jumlah'    => $k['jumlah'],
                    'poin'      => $k['poin'],
                    'atlet'     => $k['atlet'],
                ], Klasemen::urutkan($sekolah, $metodePoin)),
            ];
        }

        return $hasil;
    }

    /**
     * Isi rekap yang diminta (`?isi=`): `lengkap` (bawaan) atau `ringkasan`.
     */
    public static function isi(mixed $isi): string
    {
        return is_string($isi) && isset(self::ISI[$isi]) ? $isi : 'lengkap';
    }

    /**
     * Kelompok yang punya sekolah.
     *
     * @param list<array{sekolah: list<mixed>}> $data
     *
     * @return list<array<string, mixed>>
     */
    public static function berisi(array $data): array
    {
        return array_values(array_filter($data, static fn (array $k): bool => $k['sekolah'] !== []));
    }

    /**
     * Sekolah yang punya medali (untuk daftar atlet).
     *
     * @param list<array{jumlah: int}> $sekolah
     *
     * @return list<array<string, mixed>>
     */
    public static function bermedali(array $sekolah): array
    {
        return array_values(array_filter($sekolah, static fn (array $s): bool => $s['jumlah'] > 0));
    }

    /**
     * Sekolah per kelompok umur: pendaftaran Lunas yang punya atlet di nomor
     * yang dilombakan di kelompok umur itu.
     *
     * @return list<array{kelompok_umur_id: int, pendaftaran_id: int, npsn: string|null, sekolah: string}>
     */
    public function sekolahPeserta(): array
    {
        return array_map(static fn (array $b): array => [
            'kelompok_umur_id' => (int) $b['kelompok_umur_id'],
            'pendaftaran_id'   => (int) $b['pendaftaran_id'],
            'npsn'             => $b['npsn'] === null ? null : (string) $b['npsn'],
            'sekolah'          => (string) $b['nama_sekolah'],
        ], $this->db->table('atlet_nomor an')
            ->select('nl.kelompok_umur_id, p.id AS pendaftaran_id, p.npsn, p.nama_sekolah')
            ->join('atlet a', 'a.id = an.atlet_id')
            ->join('pendaftaran p', 'p.id = a.pendaftaran_id')
            ->join('nomor_lomba nl', 'nl.id = an.nomor_lomba_id')
            ->where('p.status', 'lunas')
            ->where('COALESCE(nl.tidak_dilombakan, 0) !=', 1, false)
            ->groupBy('nl.kelompok_umur_id, p.id, p.npsn, p.nama_sekolah')
            ->orderBy('p.id')
            ->get()->getResultArray());
    }

    /**
     * Satu baris atlet peraih juara. Regu: BIB kosong, Nama = nama regu
     * (bila sekolah punya lebih dari satu regu) dan anggota inti.
     *
     * @param array<string, mixed> $j satu baris `HasilLomba::juara()`
     *
     * @return array<string, mixed>
     */
    private static function barisAtlet(array $j, int $urutan): array
    {
        $beregu = (bool) ($j['beregu'] ?? false);
        $nama   = (string) $j['nama'];

        if ($beregu) {
            // `HasilLomba::namaRegu()`: "Sekolah – Regu B" bila lebih dari satu regu.
            $awal    = (string) $j['sekolah'] . ' – ';
            $regu    = str_starts_with($nama, $awal) ? mb_substr($nama, mb_strlen($awal)) : '';
            $anggota = implode(', ', array_map('strval', (array) ($j['anggota'] ?? [])));
            $nama    = match (true) {
                $regu !== '' && $anggota !== '' => $regu . ': ' . $anggota,
                $regu !== ''                    => $regu,
                $anggota !== ''                 => $anggota,
                default                         => Regu::awalan(),
            };
        }

        return [
            'no'            => 0,
            'urutan'        => $urutan,
            'nomor_id'      => (int) $j['nomor_id'],
            'nomor'         => (string) $j['nomor'],
            'kelompok_umur' => (string) $j['kelompok_umur'],
            'terbit'        => (bool) ($j['terbit'] ?? true),
            'juara'         => (int) $j['peringkat'],
            'beregu'        => $beregu,
            'bib'           => $beregu ? '' : (string) ($j['nomor_dada'] ?? ''),
            'nama'          => $nama,
            'prestasi_teks' => (string) ($j['prestasi_teks'] ?? ''),
            'prestasi_poin' => (bool) ($j['prestasi_poin'] ?? false),
            'keterangan'    => $j['keterangan'] ?? null,
            'pasal'         => $j['pasal'] ?? null,
        ];
    }

    private static function npsn(mixed $npsn): ?string
    {
        return is_string($npsn) && $npsn !== '' ? $npsn : null;
    }

    private static function kunciKontingen(?string $npsn, int $pendaftaranId): string
    {
        return $npsn !== null ? 'n' . $npsn : 'p' . $pendaftaranId;
    }
}
