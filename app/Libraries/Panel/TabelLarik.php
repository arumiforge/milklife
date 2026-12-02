<?php

namespace App\Libraries\Panel;

/**
 * Tabel admin sisi server untuk data yang sudah tersusun sebagai larik
 * (F12-07, K203): rekap panitia dihitung dengan kueri berkelompok, lalu
 * pencarian, urutan, dan pembagian halamannya dikerjakan di sini. Bentuk
 * permintaan dan jawabannya sama dengan `TabelSisiServer` (DataTables lewat
 * `aset/js/tabel-admin.js`, dan bentuk pendek `cari`, `urut`, `arah` untuk
 * alamat Excel/PDF), jadi halaman memakai `<table data-tabel-admin>` biasa.
 *
 *     $tabel = new TabelLarik([
 *         'nama_sekolah' => ['jenis' => 'teks', 'cari' => true],
 *         'jumlah_atlet' => ['jenis' => 'angka'],
 *     ]);
 *     $tabel->jawab($baris, $this->request->getGet()); // JSON DataTables
 *     $tabel->semuaBaris($baris, $masukan);            // Excel/PDF: tercari dan terurut
 *
 * Kunci urut dari permintaan hanya dipakai bila terdaftar; kolom `angka`
 * dan `rupiah` diurutkan sebagai bilangan, kolom teks secara alami tanpa
 * membedakan huruf besar-kecil, dan nilai kosong selalu di belakang. Tanpa
 * pilihan urut, urutan asli larik dipertahankan.
 */
final class TabelLarik
{
    /**
     * @var array<string, array{jenis: string, cari: bool}>
     */
    private array $kolom = [];

    private TabelSisiServer $pengurai;

    /**
     * @param array<string, array{jenis?: string, cari?: bool}> $kolom Kunci data => jenis (`teks`, `angka`, `rupiah`) dan apakah ikut dicari.
     */
    public function __construct(array $kolom)
    {
        $definisi = [];

        foreach ($kolom as $kunci => $k) {
            $this->kolom[$kunci] = ['jenis' => $k['jenis'] ?? 'teks', 'cari' => (bool) ($k['cari'] ?? false)];
            // Pengurai parameter TabelSisiServer dipakai ulang; "sql"-nya hanya kunci kolom.
            $definisi[$kunci] = ['sql' => $kunci, 'cari' => (bool) ($k['cari'] ?? false)];
        }

        $this->pengurai = new TabelSisiServer($definisi);
    }

    /**
     * Kolom dari bentuk `Rekap::susun()['kolom']`; kolom teks ikut dicari.
     *
     * @param array<string, array{judul: string, jenis: string}> $kolom
     */
    public static function dariKolom(array $kolom): self
    {
        return new self(array_map(static fn (array $k): array => ['jenis' => $k['jenis'], 'cari' => $k['jenis'] === 'teks'], $kolom));
    }

    /**
     * Jawaban JSON DataTables: `{draw, recordsTotal, recordsFiltered, data}`.
     *
     * @param list<array<string, mixed>> $baris
     * @param array<string, mixed>       $masukan
     *
     * @return array{draw: int, recordsTotal: int, recordsFiltered: int, data: list<array<string, mixed>>}
     */
    public function jawab(array $baris, array $masukan): array
    {
        $parameter = $this->pengurai->parameter($masukan);
        $tersaring = $this->semuaBaris($baris, $masukan);

        return [
            'draw'            => $parameter['draw'],
            'recordsTotal'    => count($baris),
            'recordsFiltered' => count($tersaring),
            'data'            => array_slice($tersaring, $parameter['mulai'], $parameter['panjang']),
        ];
    }

    /**
     * Semua baris yang cocok dengan pencarian, berurutan, tanpa batas halaman.
     *
     * @param list<array<string, mixed>> $baris
     * @param array<string, mixed>       $masukan
     *
     * @return list<array<string, mixed>>
     */
    public function semuaBaris(array $baris, array $masukan): array
    {
        $parameter = $this->pengurai->parameter($masukan);

        return $this->urutkan($this->cari($baris, $parameter['cari']), $parameter['urut'][0] ?? null);
    }

    /**
     * Pencarian, urutan, dan saringan aktif dalam bentuk pendek untuk alamat unduhan.
     *
     * @param array<string, mixed> $masukan
     *
     * @return array<string, string>
     */
    public function parameterUnduh(array $masukan): array
    {
        return $this->pengurai->parameterExcel($masukan);
    }

    /**
     * @param list<array<string, mixed>> $baris
     *
     * @return list<array<string, mixed>>
     */
    private function cari(array $baris, string $kata): array
    {
        $dicari = array_keys(array_filter($this->kolom, static fn (array $k): bool => $k['cari']));

        if ($kata === '' || $dicari === []) {
            return $baris;
        }

        return array_values(array_filter($baris, static function (array $b) use ($dicari, $kata): bool {
            foreach ($dicari as $kunci) {
                if (is_scalar($b[$kunci] ?? null) && mb_stripos((string) $b[$kunci], $kata) !== false) {
                    return true;
                }
            }

            return false;
        }));
    }

    /**
     * @param list<array<string, mixed>>   $baris
     * @param array{0: string, 1: string}|null $urut kunci kolom dan `ASC`/`DESC`
     *
     * @return list<array<string, mixed>>
     */
    private function urutkan(array $baris, ?array $urut): array
    {
        if ($urut === null || ! isset($this->kolom[$urut[0]])) {
            return $baris;
        }

        [$kunci, $arah] = $urut;
        $bilangan       = $this->kolom[$kunci]['jenis'] !== 'teks';
        $kali           = $arah === 'DESC' ? -1 : 1;

        // usort PHP 8 stabil: baris bernilai sama tetap dalam urutan asli.
        usort($baris, static function (array $a, array $b) use ($kunci, $bilangan, $kali): int {
            $x = $a[$kunci] ?? null;
            $y = $b[$kunci] ?? null;
            $xKosong = $x === null || $x === '';
            $yKosong = $y === null || $y === '';

            if ($xKosong || $yKosong) {
                return $xKosong <=> $yKosong;
            }

            return $kali * ($bilangan ? ((float) $x <=> (float) $y) : strnatcasecmp((string) $x, (string) $y));
        });

        return $baris;
    }
}
