<?php

namespace App\Libraries\HariLomba;

use Config\Services;

/**
 * Pilihan Buku Acara ramping (F17-36, K362; F17-37, K363): lima centang
 * terpisah di menu Buku Acara, semuanya dicentang bawaan di menu itu. Buku
 * Acara untuk sebelum acara berlangsung: daftar start yang hasilnya masih kosong.
 *
 * - `selesai=lewati`: acara yang sudah ada hasilnya (minimal satu hasil
 *   terisi, walau belum terbit) tidak dicetak (F17-37, K363).
 * - `lewati=belum`: acara yang belum dibagi (hanya kepala dan "Daftar start
 *   dicetak setelah pembagian.") tidak dicetak; jadwal tetap menulisnya,
 *   kolom Hal. kosong.
 * - `susulan=tanpa`: tanpa tabel "Peserta tambahan / susulan".
 * - `catatan=tanpa`: tanpa "Catatan petugas".
 * - `paraf=tanpa`: tanpa paraf juri dan paraf wasit.
 *
 * Bila penutup hilang semua (tanpa susulan, catatan, dan paraf), acara
 * berikutnya bersambung di halaman yang sama dengan garis `====` sebagai
 * pemisah (`bersambung()`); selain itu tiap acara mulai halaman baru seperti
 * Buku Acara lengkap. Tanpa parameter apa pun = Buku Acara lengkap, jadi
 * tombol Unduh Buku Acara di Jadwal pertandingan dan Hasil lomba tidak berubah.
 */
final class PilihanBukuAcara
{
    public const PARAM_SELESAI = 'selesai';
    public const PARAM_LEWATI  = 'lewati';
    public const PARAM_SUSULAN = 'susulan';
    public const PARAM_CATATAN = 'catatan';
    public const PARAM_PARAF   = 'paraf';

    public const NILAI_SELESAI = 'lewati';
    public const NILAI_LEWATI  = 'belum';
    public const NILAI_TANPA  = 'tanpa';

    /**
     * Label centang di menu Buku Acara, urut tampil: parameter => [nilai, label].
     */
    public const CENTANG = [
        self::PARAM_SELESAI => [self::NILAI_SELESAI, 'Lewati acara yang sudah ada hasilnya'],
        self::PARAM_LEWATI  => [self::NILAI_LEWATI, 'Lewati acara yang belum dibagi'],
        self::PARAM_PARAF   => [self::NILAI_TANPA, 'Tanpa paraf juri dan wasit'],
        self::PARAM_CATATAN => [self::NILAI_TANPA, 'Tanpa catatan petugas'],
        self::PARAM_SUSULAN => [self::NILAI_TANPA, 'Tanpa peserta tambahan / susulan'],
    ];

    public function __construct(
        public readonly bool $lewatiBelum = false,
        public readonly bool $tanpaSusulan = false,
        public readonly bool $tanpaCatatan = false,
        public readonly bool $tanpaParaf = false,
        public readonly bool $lewatiSelesai = false,
    ) {
    }

    /**
     * Semua pilihan dicentang: bawaan menu Buku Acara.
     */
    public static function ramping(): self
    {
        return new self(true, true, true, true, true);
    }

    /**
     * Dari isian GET; nilai lain diabaikan.
     *
     * @param array<string, mixed> $isian
     */
    public static function dari(array $isian): self
    {
        $cek = static fn (string $param): bool => ($isian[$param] ?? null) === self::CENTANG[$param][0];

        return new self($cek(self::PARAM_LEWATI), $cek(self::PARAM_SUSULAN), $cek(self::PARAM_CATATAN), $cek(self::PARAM_PARAF), $cek(self::PARAM_SELESAI));
    }

    public static function dariPermintaan(): self
    {
        $isian = Services::request()->getGet();

        return self::dari(is_array($isian) ? $isian : []);
    }

    /**
     * Parameter alamat pilihan ini (yang dicentang saja).
     *
     * @return array<string, string>
     */
    public function param(): array
    {
        $nyala = [
            self::PARAM_SELESAI => $this->lewatiSelesai,
            self::PARAM_LEWATI  => $this->lewatiBelum,
            self::PARAM_PARAF   => $this->tanpaParaf,
            self::PARAM_CATATAN => $this->tanpaCatatan,
            self::PARAM_SUSULAN => $this->tanpaSusulan,
        ];
        $param = [];

        foreach ($nyala as $kunci => $ya) {
            if ($ya) {
                $param[$kunci] = self::CENTANG[$kunci][0];
            }
        }

        return $param;
    }

    /**
     * Tanpa satu pun pilihan: Buku Acara lengkap.
     */
    public function lengkap(): bool
    {
        return ! ($this->lewatiSelesai || $this->lewatiBelum || $this->tanpaSusulan || $this->tanpaCatatan || $this->tanpaParaf);
    }

    /**
     * Penutup acara masih ada (susulan, catatan, atau paraf).
     */
    public function adaPenutup(): bool
    {
        return ! ($this->tanpaSusulan && $this->tanpaCatatan && $this->tanpaParaf);
    }

    /**
     * Acara bersambung di halaman yang sama: penutup hilang semua.
     */
    public function bersambung(): bool
    {
        return ! $this->adaPenutup();
    }

    /**
     * Acara yang dicetak: tanpa acara belum dibagi bila `lewatiBelum`, tanpa
     * acara yang sudah ada hasilnya bila `lewatiSelesai`.
     *
     * @param list<array<string, mixed>> $acara `BukuAcara::data()['acara']`
     *
     * @return list<array<string, mixed>>
     */
    public function saring(array $acara): array
    {
        return array_values(array_filter($acara, fn (array $a): bool => ! ($this->lewatiBelum && ! $a['dibagi']) && ! ($this->lewatiSelesai && ($a['ada_hasil'] ?? false))));
    }

    /**
     * Banyak acara yang dicetak menurut dua centang Lewati, untuk hitungan
     * "n acara akan dicetak, m dilewati" di menu Buku Acara (K390 butir 3,
     * K398 butir 1). Kunci dua angka: lewati yang sudah ada hasilnya, lalu
     * lewati yang belum dibagi (`'10'` = hanya Lewati yang sudah ada hasilnya).
     *
     * @param list<array<string, mixed>> $acara `BukuAcara::data()['acara']` satu hari
     *
     * @return array{'00': int, '01': int, '10': int, '11': int}
     */
    public static function jumlahCetak(array $acara): array
    {
        $jumlah = [];

        foreach (['00', '01', '10', '11'] as $kunci) {
            $jumlah[$kunci] = count((new self(lewatiBelum: $kunci[1] === '1', lewatiSelesai: $kunci[0] === '1'))->saring($acara));
        }

        return $jumlah;
    }

    /**
     * Hari yang dicentang bawaan di menu Buku Acara: hari yang semua acaranya
     * sudah ada hasilnya tidak (K398 butir 1, mengubah K362). Hari tanpa acara
     * tetap dicentang.
     *
     * @param list<array<string, mixed>> $acara `BukuAcara::data()['acara']` satu hari
     */
    public static function centangBawaan(array $acara): bool
    {
        return $acara === [] || in_array(false, array_map(static fn (array $a): bool => (bool) ($a['ada_hasil'] ?? false), $acara), true);
    }

    /**
     * Sisipan nama berkas: `_Ramping` bila ada pilihan, kosong bila lengkap.
     */
    public function akhiranBerkas(): string
    {
        return $this->lengkap() ? '' : '_Ramping';
    }
}
