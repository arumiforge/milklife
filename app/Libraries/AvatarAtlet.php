<?php

namespace App\Libraries;

/**
 * Avatar atlet menurut kelompok umur dan jenis kelamin (F12-09, K204).
 *
 * Daftar atlet tidak memakai foto asli. Setiap atlet mendapat avatar lingkaran:
 * gambar Codex G12-01 `public/aset/gambar/avatar/ku-<n>-<putra|putri>.webp`
 * bila berkasnya ada, selain itu lingkaran berwarna khas kelompok umur dengan
 * inisial nama. Tampilannya di `app/Views/komponen/avatar.php`.
 *
 *     AvatarAtlet::angkaKu('KU 10');            // 10
 *     AvatarAtlet::jenisKelamin('P');           // 'putri'
 *     AvatarAtlet::inisial('Budi Santoso');     // 'BS'
 *     AvatarAtlet::kunci('KU 10', 'L');         // 'ku-10-putra'
 *     AvatarAtlet::gambar('KU 10', 'L');        // 'avatar/ku-10-putra.webp'
 *
 * Kelas Tailwind ditulis utuh di berkas ini supaya ikut dibangun ke `tw.css`.
 */
final class AvatarAtlet
{
    /**
     * Warna lingkaran cadangan per angka KU (palet merek). Teks di atasnya
     * memenuhi kontras AA (paling rendah 4,95 : 1 untuk KU 8). Warna yang sama
     * dipakai latar lingkaran gambar G12-01.
     */
    public const WARNA = [
        8  => 'bg-oranye-600 text-white',
        10 => 'bg-magenta-600 text-white',
        12 => 'bg-primary-700 text-white',
        15 => 'bg-langit-300 text-primary-900',
        18 => 'bg-primary-900 text-white',
    ];

    /**
     * Warna untuk kelompok umur di luar daftar (nama tanpa angka atau angka lain).
     */
    public const WARNA_LAIN = 'bg-gray-600 text-white';

    /**
     * Cincin halus penanda putra dan putri.
     */
    public const CINCIN = [
        'putra' => 'ring-langit-300',
        'putri' => 'ring-magenta-500/50',
    ];

    /**
     * Ukuran lingkaran: kelas lebar-tinggi dan besar huruf inisial.
     */
    public const UKURAN = [
        'kecil'  => 'size-8 text-xs',
        'sedang' => 'size-10 text-sm',
        'besar'  => 'size-14 text-lg',
    ];

    /**
     * Angka kelompok umur dari nama (`KU 10` → 10) atau angka langsung; `null` bila tidak ada angka.
     */
    public static function angkaKu(int|string|null $ku): ?int
    {
        if (is_int($ku)) {
            return $ku > 0 ? $ku : null;
        }

        return preg_match('/(\d{1,2})\s*$/u', trim((string) $ku), $cocok) === 1 && (int) $cocok[1] > 0 ? (int) $cocok[1] : null;
    }

    /**
     * `putra` atau `putri` dari kode (`L`/`P`) atau label (Putra, Putri, Laki-laki, Perempuan); `null` bila tidak dikenal.
     */
    public static function jenisKelamin(?string $jenisKelamin): ?string
    {
        return match (strtolower(trim((string) $jenisKelamin))) {
            'l', 'putra', 'laki-laki' => 'putra',
            'p', 'putri', 'perempuan' => 'putri',
            default => null,
        };
    }

    /**
     * Inisial paling banyak dua huruf: huruf pertama kata pertama dan kata terakhir.
     * Tanda baca dan angka diabaikan (`M. Rizky` → `MR`); teks kosong bila tidak ada huruf.
     */
    public static function inisial(string $nama): string
    {
        $kata = [];

        foreach (preg_split('/\s+/u', trim($nama)) ?: [] as $bagian) {
            $huruf = (string) preg_replace('/[^\p{L}]+/u', '', $bagian);

            if ($huruf !== '') {
                $kata[] = mb_strtoupper(mb_substr($huruf, 0, 1));
            }
        }

        if ($kata === []) {
            return '';
        }

        return count($kata) === 1 ? $kata[0] : $kata[0] . $kata[count($kata) - 1];
    }

    /**
     * Kunci avatar untuk templat di peramban: `ku-<n>-<putra|putri>`,
     * `ku-lain` bila angka KU tidak ada, tanpa akhiran bila jenis kelamin tidak dikenal.
     */
    public static function kunci(int|string|null $ku, ?string $jenisKelamin): string
    {
        $angka = self::angkaKu($ku);
        $jk    = self::jenisKelamin($jenisKelamin);

        return 'ku-' . ($angka ?? 'lain') . ($jk === null ? '' : '-' . $jk);
    }

    /**
     * Jalur gambar G12-01 di `public/aset/gambar/` bila angka KU dan jenis kelamin dikenal
     * (berkasnya belum tentu ada; periksa dengan `GambarOpsional::ada()`).
     */
    public static function gambar(int|string|null $ku, ?string $jenisKelamin): ?string
    {
        $angka = self::angkaKu($ku);
        $jk    = self::jenisKelamin($jenisKelamin);

        return $angka === null || $jk === null ? null : 'avatar/ku-' . $angka . '-' . $jk . '.webp';
    }

    /**
     * Kelas warna lingkaran cadangan untuk kelompok umur.
     */
    public static function warna(int|string|null $ku): string
    {
        return self::WARNA[self::angkaKu($ku) ?? 0] ?? self::WARNA_LAIN;
    }

    /**
     * Pasangan kelompok umur dan jenis kelamin untuk templat avatar di peramban:
     * angka KU di `WARNA` ditambah angka dari nama KU yang diberikan, masing-masing
     * putra, putri, dan tanpa jenis kelamin, lalu cadangan tanpa angka KU.
     * Setiap kunci dari `kunci()` untuk KU berangka itu punya pasangan di sini.
     *
     *     AvatarAtlet::pasanganTemplat(['KU 9']);
     *     // [[8, 'L'], [8, 'P'], [8, null], [9, 'L'], …, [18, null], [null, 'L'], [null, 'P'], [null, null]]
     *
     * @param list<string> $namaKu
     *
     * @return list<array{0: int|null, 1: string|null}>
     */
    public static function pasanganTemplat(array $namaKu = []): array
    {
        $angka = array_keys(self::WARNA);

        foreach ($namaKu as $nama) {
            $angka[] = self::angkaKu($nama);
        }

        $angka = array_values(array_unique(array_filter($angka, static fn (?int $n): bool => $n !== null)));
        sort($angka);
        $angka[] = null;

        $hasil = [];

        foreach ($angka as $n) {
            foreach (['L', 'P', null] as $jk) {
                $hasil[] = [$n, $jk];
            }
        }

        return $hasil;
    }

    /**
     * Data avatar untuk JSON (dipasang `public/aset/js/peserta.js` lewat templat per kunci).
     *
     * @return array{kunci: string, inisial: string}
     */
    public static function data(string $nama, int|string|null $ku, ?string $jenisKelamin): array
    {
        return ['kunci' => self::kunci($ku, $jenisKelamin), 'inisial' => self::inisial($nama)];
    }
}
