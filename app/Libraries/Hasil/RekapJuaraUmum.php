<?php

namespace App\Libraries\Hasil;

use CodeIgniter\Database\BaseConnection;

/**
 * Rekap juara umum (K405), tab **Juara umum** di menu Rekap juara panel
 * admin, dengan PDF dan Excel. Hanya panel.
 *
 * - Satu bagian per klasemen (`MetodeKlasemen::susunan()`); kelompok umur
 *   yang tidak masuk klasemen (K402) tidak punya bagian karena tidak punya
 *   juara umum. Nama bagian sama dengan rekap juara (`RekapJuara.nama`).
 * - Isi hanya sekolah peringkat 1–3 dari klasemen panel
 *   (`HasilLomba::klasemen()`, termasuk hasil Final yang belum terbit),
 *   jadi angka dan urutannya sama dengan menu Klasemen dan juara umum di
 *   Rekap UPP. Peringkat sama ikut semua (misalnya dua sekolah peringkat 3).
 * - Selama klasemen masih sementara (K337, K354), tiga besar tetap tampil
 *   dengan tanda sementara dan banyak nomor yang belum selesai.
 *
 *     $data = (new RekapJuaraUmum())->data();
 *     $data[0]['sekolah'][0];   // ['peringkat' => 1, 'sekolah' => 'SD …', 'emas' => 3, …, 'belum_terbit' => 0]
 */
final class RekapJuaraUmum
{
    /**
     * Peringkat terakhir yang masuk rekap.
     */
    public const BATAS = 3;

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Rekap semua klasemen, termasuk nomor yang belum terbit.
     *
     * @return list<array<string, mixed>> lihat `susun()`
     */
    public function data(): array
    {
        return self::susun(
            (new HasilLomba($this->db))->klasemen(),
            MetodeKlasemen::susunan($this->db),
            MetodeKlasemen::metode() === Klasemen::POIN,
            RekapJuara::namaTersimpan(),
        );
    }

    /**
     * Susun tiga besar tiap klasemen, murni.
     *
     * @param array<string, array<string, mixed>>                                $klasemen `HasilLomba::klasemen()`
     * @param list<array{kunci: string, label: string, kelompok_umur_id: list<int>}> $susunan  `MetodeKlasemen::susunan()`
     * @param array<string, string>                                              $namaUbah `RekapJuara::namaTersimpan()`
     *
     * @return list<array{kunci: string, kunci_nama: string, label: string, nama_ubah: string|null, kelompok_umur_id: list<int>, poin: bool, sementara: bool, belum: int, sekolah: list<array{peringkat: int, sekolah: string, npsn: string|null, emas: int, perak: int, perunggu: int, jumlah: int, poin: int, belum_terbit: int}>}>
     */
    public static function susun(array $klasemen, array $susunan, bool $metodePoin, array $namaUbah = []): array
    {
        $hasil = [];

        foreach ($susunan as $s) {
            $k         = $klasemen[$s['kunci']] ?? null;
            $baris     = array_values(array_filter((array) ($k['baris'] ?? []), static fn (array $b): bool => (int) $b['peringkat'] <= self::BATAS));
            $kunciNama = RekapJuara::kunciNama($s['kelompok_umur_id']);

            $hasil[] = [
                'kunci'            => $s['kunci'],
                'kunci_nama'       => $kunciNama,
                'label'            => $s['label'],
                'nama_ubah'        => $namaUbah[$kunciNama] ?? null,
                'kelompok_umur_id' => array_values(array_map('intval', $s['kelompok_umur_id'])),
                'poin'             => $metodePoin,
                'sementara'        => (bool) ($k['sementara'] ?? false),
                'belum'            => (int) ($k['belum'] ?? 0),
                'sekolah'          => array_map(static fn (array $b): array => [
                    'peringkat'    => (int) $b['peringkat'],
                    'sekolah'      => (string) $b['sekolah'],
                    'npsn'         => $b['npsn'] ?? null,
                    'emas'         => (int) $b['emas'],
                    'perak'        => (int) $b['perak'],
                    'perunggu'     => (int) $b['perunggu'],
                    'jumlah'       => (int) $b['jumlah'],
                    'poin'         => (int) $b['poin'],
                    'belum_terbit' => count(array_filter((array) ($b['piala'] ?? []), static fn (array $p): bool => ! ($p['terbit'] ?? true))),
                ], $baris),
            ];
        }

        return $hasil;
    }

    /**
     * Klasemen yang sudah punya sekolah juara.
     *
     * @param list<array{sekolah: list<mixed>}> $data
     *
     * @return list<array<string, mixed>>
     */
    public static function berisi(array $data): array
    {
        return array_values(array_filter($data, static fn (array $k): bool => $k['sekolah'] !== []));
    }
}
