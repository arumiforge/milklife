<?php

namespace App\Libraries\Panel;

/**
 * Saringan halaman Analitik (F13-13): kelompok umur, putra/putri, dan
 * kabupaten. Nilai dari alamat (`?ku=3&jk=P&kabupaten=Kudus`) dibaca
 * `dari()`; yang tidak sah diabaikan.
 *
 *     $s = AnalitikSaringan::dari($this->request->getGet(), $pilihan);
 *     [$sql, $ikat] = $s->sql(['ku' => 'a.kelompok_umur_id', 'jk' => 'a.jenis_kelamin', 'kabupaten' => 'p.kabupaten']);
 *     // $sql: " AND a.kelompok_umur_id = ? AND …" (kosong bila tanpa saringan)
 *
 * `kategori` memetakan putra/putri ke kolom `nomor_lomba.kategori`
 * (`putra`/`putri`; nomor mixed ikut keduanya).
 */
final class AnalitikSaringan
{
    public const JENIS_KELAMIN = ['L' => 'Putra', 'P' => 'Putri'];

    public function __construct(
        public readonly ?int $ku = null,
        public readonly ?string $jk = null,
        public readonly ?string $kabupaten = null,
    ) {
    }

    /**
     * Saringan dari masukan alamat. `$pilihan` (dari `Analitik::pilihan()`)
     * membatasi nilai yang sah; tanpa `$pilihan` semua nilai berbentuk benar diterima.
     *
     * @param array<string, mixed>                       $masukan
     * @param array<string, array<string, string>>|null $pilihan
     */
    public static function dari(array $masukan, ?array $pilihan = null): self
    {
        $ku  = is_string($masukan['ku'] ?? null) && ctype_digit($masukan['ku']) ? (int) $masukan['ku'] : null;
        $jk  = is_string($masukan['jk'] ?? null) && isset(self::JENIS_KELAMIN[$masukan['jk']]) ? $masukan['jk'] : null;
        $kab = is_string($masukan['kabupaten'] ?? null) ? trim($masukan['kabupaten']) : '';
        $kab = $kab === '' || mb_strlen($kab) > 50 ? null : $kab;

        if ($pilihan !== null) {
            $ku  = $ku !== null && isset($pilihan['ku'][(string) $ku]) ? $ku : null;
            $kab = $kab !== null && isset($pilihan['kabupaten'][$kab]) ? $kab : null;
        }

        return new self($ku, $jk, $kab);
    }

    public function kosong(): bool
    {
        return $this->ku === null && $this->jk === null && $this->kabupaten === null;
    }

    /**
     * Nilai untuk alamat dan kunci tembolok.
     *
     * @return array<string, string>
     */
    public function kueri(): array
    {
        return array_filter([
            'ku'        => $this->ku === null ? null : (string) $this->ku,
            'jk'        => $this->jk,
            'kabupaten' => $this->kabupaten,
        ], static fn (?string $v): bool => $v !== null);
    }

    /**
     * Potongan SQL `AND …` beserta nilai ikatnya, hanya untuk saringan yang
     * kolomnya disebut. Kunci `kolom`: `ku`, `jk` (kolom `L`/`P`),
     * `kategori` (kolom `putra`/`putri`/`mix`), `kabupaten`.
     *
     * @param array<string, string> $kolom
     *
     * @return array{0: string, 1: list<int|string>}
     */
    public function sql(array $kolom, string $awalan = 'AND'): array
    {
        $syarat = [];
        $ikat   = [];

        if ($this->ku !== null && isset($kolom['ku'])) {
            $syarat[] = $kolom['ku'] . ' = ?';
            $ikat[]   = $this->ku;
        }

        if ($this->jk !== null && isset($kolom['jk'])) {
            $syarat[] = $kolom['jk'] . ' = ?';
            $ikat[]   = $this->jk;
        }

        if ($this->jk !== null && isset($kolom['kategori'])) {
            $syarat[] = $kolom['kategori'] . " IN (?, 'mix')";
            $ikat[]   = $this->jk === 'L' ? 'putra' : 'putri';
        }

        if ($this->kabupaten !== null && isset($kolom['kabupaten'])) {
            $syarat[] = $kolom['kabupaten'] . ' = ?';
            $ikat[]   = $this->kabupaten;
        }

        return [$syarat === [] ? '' : ' ' . $awalan . ' ' . implode(' AND ', $syarat), $ikat];
    }

    /**
     * Syarat pendaftaran: kabupaten langsung, kelompok umur dan putra/putri
     * lewat "punya atlet yang cocok".
     *
     * @return array{0: string, 1: list<int|string>}
     */
    public function sqlPendaftaran(string $p = 'p', string $awalan = 'AND'): array
    {
        [$sql, $ikat] = $this->sql(['kabupaten' => $p . '.kabupaten'], $awalan);

        if ($this->ku !== null || $this->jk !== null) {
            [$atlet, $ikatAtlet] = $this->sql(['ku' => 's.kelompok_umur_id', 'jk' => 's.jenis_kelamin']);
            $sql .= ($sql === '' ? ' ' . $awalan . ' ' : ' AND ')
                . 'EXISTS (SELECT 1 FROM {atlet} s WHERE s.pendaftaran_id = ' . $p . '.id' . $atlet . ')';
            $ikat = array_merge($ikat, $ikatAtlet);
        }

        return [$sql, $ikat];
    }

    /**
     * Saringan aktif sebagai teks, misalnya untuk keterangan Excel.
     *
     * @param array<string, array<string, string>> $pilihan
     *
     * @return list<string>
     */
    public function teks(array $pilihan): array
    {
        $hasil = [];

        if ($this->ku !== null) {
            $hasil[] = 'Kelompok umur: ' . ($pilihan['ku'][(string) $this->ku] ?? $this->ku);
        }

        if ($this->jk !== null) {
            $hasil[] = self::JENIS_KELAMIN[$this->jk];
        }

        if ($this->kabupaten !== null) {
            $hasil[] = 'Kabupaten: ' . $this->kabupaten;
        }

        return $hasil;
    }
}
