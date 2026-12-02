<?php

namespace App\Libraries\Hasil;

/**
 * Dua sesi per hari lomba dengan blok UPP (upacara penyerahan piala) di
 * antaranya (F12-11, K209).
 *
 * - Nama dan jam mulai kedua sesi diatur admin di halaman Jadwal pertandingan
 *   (pengaturan `SesiLomba.*`, bawaan "Sesi 1" 07.00 dan "Sesi 2" 13.00),
 *   sama untuk semua hari.
 * - Babak masuk sesi menurut jam mulainya: sebelum jam mulai sesi kedua =
 *   sesi pertama, mulai jam itu = sesi kedua. Babak tanpa jam masuk kelompok
 *   "Jam menyusul" di akhir hari.
 * - Blok UPP di antara kedua sesi otomatis mendaftar nomor lomba yang babak
 *   Finalnya ada di sesi pertama hari itu.
 *
 * Dipakai halaman publik `jadwal`, PDF jadwal, dan halaman admin Jadwal
 * pertandingan. Videotron (K173) tetap memakai bagian hari Pagi, Siang, dan
 * Sore dari jam mulai babak (`TampilanVideotron::bagianHari()`).
 *
 *     $sesi  = SesiLomba::pengaturan();          // ['sesi' => [['nama' => 'Sesi 1', 'jam' => '07:00'], …], 'jam_upp' => null]
 *     $grup  = SesiLomba::kelompokkan($babakSehari, $sesi);
 *     // [['jenis' => 'sesi', 'kunci' => 'sesi-1', 'nama' => 'Sesi 1', 'jam' => '07:00', 'babak' => […]],
 *     //  ['jenis' => 'upp', 'kunci' => 'upp', 'nama' => 'UPP (upacara penyerahan piala)', 'jam' => null, 'nomor' => […]],
 *     //  ['jenis' => 'sesi', 'kunci' => 'sesi-2', …], ['jenis' => 'sesi', 'kunci' => 'tanpa-jam', 'nama' => 'Jam menyusul', …]]
 */
final class SesiLomba
{
    public const NAMA_MAKSIMAL = 30;

    public const NAMA_UPP = 'UPP (upacara penyerahan piala)';

    /**
     * Pengaturan sesi tersimpan, atau bawaan bila belum diatur / tidak sah.
     *
     * @return array{sesi: array{0: array{nama: string, jam: string}, 1: array{nama: string, jam: string}}, jam_upp: string|null}
     */
    public static function pengaturan(): array
    {
        $baca = static fn (string $kunci, string $bawaan): string => is_string($nilai = setting('SesiLomba.' . $kunci)) && trim($nilai) !== '' ? trim($nilai) : $bawaan;
        $jam1 = self::uraiJam($baca('jam1', '07:00')) ?? '07:00';
        $jam2 = self::uraiJam($baca('jam2', '13:00')) ?? '13:00';

        if ($jam2 <= $jam1) {
            [$jam1, $jam2] = ['07:00', '13:00'];
        }

        return [
            'sesi' => [
                ['nama' => mb_substr($baca('nama1', 'Sesi 1'), 0, self::NAMA_MAKSIMAL), 'jam' => $jam1],
                ['nama' => mb_substr($baca('nama2', 'Sesi 2'), 0, self::NAMA_MAKSIMAL), 'jam' => $jam2],
            ],
            'jam_upp' => self::uraiJam($baca('jamUpp', '')),
        ];
    }

    /**
     * Periksa isian pengaturan sesi (murni).
     *
     * @param array<string, mixed> $isian ['nama1' => …, 'jam1' => …, 'nama2' => …, 'jam2' => …, 'jam_upp' => …]
     *
     * @return array{data: array{nama1: string, jam1: string, nama2: string, jam2: string, jamUpp: string}, galat: array<string, string>}
     */
    public static function periksa(array $isian): array
    {
        $teks  = static fn (string $kunci): string => is_string($isian[$kunci] ?? null) ? trim((string) preg_replace('/\s+/u', ' ', $isian[$kunci])) : '';
        $galat = [];
        $data  = ['nama1' => $teks('nama1'), 'jam1' => '', 'nama2' => $teks('nama2'), 'jam2' => '', 'jamUpp' => ''];

        foreach (['1' => 'pertama', '2' => 'kedua'] as $n => $urutan) {
            if ($data['nama' . $n] === '') {
                $galat['nama' . $n] = 'Nama sesi ' . $urutan . ' belum diisi. Contoh: Sesi ' . $n . '.';
            } elseif (mb_strlen($data['nama' . $n]) > self::NAMA_MAKSIMAL) {
                $galat['nama' . $n] = 'Nama sesi ' . $urutan . ' terlalu panjang. Persingkat menjadi paling banyak ' . self::NAMA_MAKSIMAL . ' huruf.';
            }

            $jam = self::uraiJam($teks('jam' . $n));

            if ($jam === null) {
                $galat['jam' . $n] = 'Jam mulai sesi ' . $urutan . ' belum benar. Tulis seperti ' . ($n === '1' ? '07.00' : '13.00') . '.';
            } else {
                $data['jam' . $n] = $jam;
            }
        }

        if ($data['jam1'] !== '' && $data['jam2'] !== '' && $data['jam2'] <= $data['jam1']) {
            $galat['jam2'] = 'Sesi kedua harus mulai sesudah sesi pertama. Ubah jam mulainya.';
        }

        if ($data['nama1'] !== '' && mb_strtolower($data['nama1']) === mb_strtolower($data['nama2'])) {
            $galat['nama2'] = 'Nama kedua sesi sama. Beri nama yang berbeda, misalnya Sesi 1 dan Sesi 2.';
        }

        $upp = $teks('jam_upp');

        if ($upp !== '') {
            $jam = self::uraiJam($upp);

            if ($jam === null) {
                $galat['jam_upp'] = 'Jam UPP belum benar. Tulis seperti 12.00, atau kosongkan.';
            } else {
                $data['jamUpp'] = $jam;
            }
        }

        return ['data' => $data, 'galat' => $galat];
    }

    /**
     * Simpan pengaturan sesi yang sudah diperiksa.
     *
     * @param array{nama1: string, jam1: string, nama2: string, jam2: string, jamUpp: string} $data
     */
    public static function simpan(array $data): void
    {
        foreach ($data as $kunci => $nilai) {
            setting('SesiLomba.' . $kunci, $nilai);
        }
    }

    /**
     * Kunci sesi satu jam mulai (murni): `sesi-1`, `sesi-2`, atau `tanpa-jam`.
     *
     * @param array{sesi: array{0: array{nama: string, jam: string}, 1: array{nama: string, jam: string}}, jam_upp: string|null} $sesi
     */
    public static function kunci(?string $jam, array $sesi): string
    {
        if ($jam === null || $jam === '') {
            return 'tanpa-jam';
        }

        return substr($jam, 0, 5) >= $sesi['sesi'][1]['jam'] ? 'sesi-2' : 'sesi-1';
    }

    /**
     * Kelompokkan babak satu hari (urut jadwal, dari `JadwalPertandingan::perHari()`)
     * per sesi, dengan blok UPP di antara kedua sesi bila ada nomor yang
     * babak Finalnya di sesi pertama. Kelompok kosong dilewati. Urutan babak
     * di dalam kelompok tetap.
     *
     * @param list<array<string, mixed>>                                                                                        $babak
     * @param array{sesi: array{0: array{nama: string, jam: string}, 1: array{nama: string, jam: string}}, jam_upp: string|null} $sesi
     *
     * @return list<array{jenis: 'sesi', kunci: string, nama: string, jam: string|null, babak: list<array<string, mixed>>}|array{jenis: 'upp', kunci: 'upp', nama: string, jam: string|null, nomor: list<array{nomor_id: int, label: string, selesai: bool}>}>
     */
    public static function kelompokkan(array $babak, array $sesi): array
    {
        $isi = ['sesi-1' => [], 'sesi-2' => [], 'tanpa-jam' => []];

        foreach ($babak as $b) {
            $isi[self::kunci(is_string($b['jam'] ?? null) ? $b['jam'] : null, $sesi)][] = $b;
        }

        $upp = self::daftarUpp($isi['sesi-1']);
        $grup = [];

        foreach ([0 => 'sesi-1', 1 => 'sesi-2'] as $i => $kunci) {
            if ($kunci === 'sesi-2' && $upp !== [] && $isi['sesi-2'] !== []) {
                $grup[] = ['jenis' => 'upp', 'kunci' => 'upp', 'nama' => self::NAMA_UPP, 'jam' => $sesi['jam_upp'], 'nomor' => $upp];
            }

            if ($isi[$kunci] !== []) {
                $grup[] = ['jenis' => 'sesi', 'kunci' => $kunci, 'nama' => $sesi['sesi'][$i]['nama'], 'jam' => $sesi['sesi'][$i]['jam'], 'babak' => $isi[$kunci]];
            }
        }

        if ($isi['tanpa-jam'] !== []) {
            $grup[] = ['jenis' => 'sesi', 'kunci' => 'tanpa-jam', 'nama' => 'Jam menyusul', 'jam' => null, 'babak' => $isi['tanpa-jam']];
        }

        return $grup;
    }

    /**
     * Nomor lomba yang babak Finalnya ada di daftar babak (murni), urut
     * jadwal, tanpa kembar. `selesai` bila hasil nomornya sudah terbit dan
     * Final itu sudah berisi prestasi.
     *
     * @param list<array<string, mixed>> $babak
     *
     * @return list<array{nomor_id: int, label: string, selesai: bool}>
     */
    public static function daftarUpp(array $babak): array
    {
        $daftar = [];

        foreach ($babak as $b) {
            $final = ($b['final'] ?? false) === true || HasilLomba::jenisBabak((string) ($b['babak'] ?? '')) === 'Final';

            if (! $final || isset($daftar[(int) $b['nomor_id']])) {
                continue;
            }

            $daftar[(int) $b['nomor_id']] = [
                'nomor_id' => (int) $b['nomor_id'],
                'label'    => trim($b['nomor'] . ' ' . $b['jenis_kelamin'] . ' ' . $b['kelompok_umur']),
                'selesai'  => ($b['terbit'] ?? false) === true && ($b['ada_hasil'] ?? false) === true,
            ];
        }

        return array_values($daftar);
    }

    /**
     * "Sesi 1 · mulai 07.00" untuk judul kelompok.
     *
     * @param array{jenis: string, nama: string, jam: string|null} $grup
     */
    public static function judul(array $grup): string
    {
        if ($grup['jam'] === null) {
            return $grup['nama'];
        }

        return $grup['nama'] . ' · ' . ($grup['jenis'] === 'upp' ? 'pukul ' : 'mulai ') . self::tulisJam($grup['jam']);
    }

    /**
     * "07.00" dari "07:00" atau "07:00:00".
     */
    public static function tulisJam(string $jam): string
    {
        return str_replace(':', '.', substr($jam, 0, 5));
    }

    /**
     * Jam `HH:MM` dari "07.00", "7:00", atau "07:00:00"; `null` bila tidak sah.
     */
    public static function uraiJam(string $teks): ?string
    {
        if (preg_match('/^([01]?\d|2[0-3])[:.]([0-5]\d)(?:[:.]00)?$/D', trim($teks), $c) !== 1) {
            return null;
        }

        return sprintf('%02d:%s', (int) $c[1], $c[2]);
    }
}
