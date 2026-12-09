<?php

namespace App\Libraries\Hasil;

use CodeIgniter\HTTP\IncomingRequest;

/**
 * Pilihan tampilan unduhan hasil (F17-33, K359): bagian hasil mana yang
 * dicetak di Buku Hasil (panel dan Hasil Lengkap publik), Buku Lomba, dan
 * unduhan hasil satu nomor di halaman publik. Bawaan semuanya mati, jadi
 * unduhan tetap lengkap seperti sebelumnya.
 *
 * - **Babak** (`?tahap=final`): Final saja, yaitu babak bertanda final (nomor
 *   satu babak memang final). Nomor yang finalnya belum ada hasil atau belum
 *   dibuat tidak dicetak; daftar isi menulis "final belum ada hasil" (atau
 *   "final belum terbit"). Nomor yang finalnya di hari lain (buku per hari)
 *   dilewati.
 * - **Heat** (`?heat=gabungan`): Gabungan saja. Babak yang dibagi beberapa
 *   heat atau kelompok hanya dicetak tabel hasil gabungannya.
 * - **Baris** (`?baris=8` atau `?baris=3`): 8 besar atau Juara 1–3, menurut
 *   peringkat termasuk peringkat sama di batas; peserta tanpa peringkat
 *   (DNS, DNF, DQ, NM) tidak dicetak. Keduanya berarti Gabungan saja, dan
 *   Juara 1–3 juga berarti Final saja.
 * - **Tanpa tanda lolos** (`?lolos=tanpa`): kolom Q/q dan kalimat aturan
 *   lolos tidak dicetak.
 *
 * Nilai yang tidak dikenal diabaikan (dianggap bawaan).
 *
 *     $tampilan = TampilanHasil::dariPermintaan();
 *     $data     = $tampilan->terapkan($buku->data());   // BukuHasil::data()
 *     $tampilan->bagian();                               // ['final', 'gabungan'] untuk nama berkas dan tembolok
 */
final class TampilanHasil
{
    public const PARAM_TAHAP = 'tahap';
    public const PARAM_HEAT  = 'heat';
    public const PARAM_BARIS = 'baris';
    public const PARAM_LOLOS = 'lolos';

    public const TAHAP_FINAL   = 'final';
    public const HEAT_GABUNGAN = 'gabungan';
    public const BARIS_DELAPAN = '8';
    public const BARIS_JUARA   = '3';
    public const LOLOS_TANPA   = 'tanpa';

    /**
     * Catatan daftar isi nomor yang finalnya belum dibuat (Final saja).
     */
    public const FINAL_BELUM_ADA = 'final belum ada hasil';

    /**
     * Catatan daftar isi nomor yang babaknya ada tetapi belum ada peserta berperingkat (8 besar, Juara 1–3).
     */
    public const BELUM_BERPERINGKAT = 'belum berperingkat';

    public readonly bool $finalSaja;
    public readonly bool $gabunganSaja;

    /**
     * Batas peringkat (8 atau 3), `null` = semua peserta.
     */
    public readonly ?int $batas;

    public readonly bool $tanpaLolos;

    public function __construct(bool $finalSaja = false, bool $gabunganSaja = false, ?int $batas = null, bool $tanpaLolos = false)
    {
        $batas              = in_array($batas, [3, 8], true) ? $batas : null;
        $this->batas        = $batas;
        $this->finalSaja    = $finalSaja || $batas === 3;
        $this->gabunganSaja = $gabunganSaja || $batas !== null;
        $this->tanpaLolos   = $tanpaLolos;
    }

    /**
     * Dari isian `?tahap=&heat=&baris=&lolos=`.
     *
     * @param array<string, mixed> $isian
     */
    public static function dari(array $isian): self
    {
        $baris = $isian[self::PARAM_BARIS] ?? null;

        return new self(
            ($isian[self::PARAM_TAHAP] ?? null) === self::TAHAP_FINAL,
            ($isian[self::PARAM_HEAT] ?? null) === self::HEAT_GABUNGAN,
            match ($baris) {
                self::BARIS_DELAPAN => 8,
                self::BARIS_JUARA   => 3,
                default             => null,
            },
            ($isian[self::PARAM_LOLOS] ?? null) === self::LOLOS_TANPA,
        );
    }

    /**
     * Dari permintaan yang sedang berjalan.
     */
    public static function dariPermintaan(): self
    {
        $permintaan = service('request');

        if (! $permintaan instanceof IncomingRequest) {
            return new self();
        }

        $isian = [];

        foreach ([self::PARAM_TAHAP, self::PARAM_HEAT, self::PARAM_BARIS, self::PARAM_LOLOS] as $p) {
            $isian[$p] = $permintaan->getGet($p);
        }

        return self::dari($isian);
    }

    /**
     * Semua pilihan bawaan (tampilan lengkap)?
     */
    public function lengkap(): bool
    {
        return $this->bagian() === [];
    }

    /**
     * Bagian pilihan yang aktif, untuk nama berkas dan tembolok:
     * `juara` (Juara 1–3), `final`, `8besar` atau `gabungan`, `tanpa_lolos`.
     *
     * @return list<string>
     */
    public function bagian(): array
    {
        $bagian = [];

        if ($this->batas === 3) {
            $bagian[] = 'juara';
        } else {
            if ($this->finalSaja) {
                $bagian[] = 'final';
            }

            if ($this->batas === 8) {
                $bagian[] = '8besar';
            } elseif ($this->gabunganSaja) {
                $bagian[] = 'gabungan';
            }
        }

        if ($this->tanpaLolos) {
            $bagian[] = 'tanpa_lolos';
        }

        return $bagian;
    }

    /**
     * Akhiran nama berkas buku: `_Juara1-3`, `_FinalSaja_GabunganSaja`, `_8Besar_TanpaTandaLolos`.
     */
    public function akhiranBuku(): string
    {
        $nama = ['juara' => 'Juara1-3', 'final' => 'FinalSaja', '8besar' => '8Besar', 'gabungan' => 'GabunganSaja', 'tanpa_lolos' => 'TanpaTandaLolos'];

        return implode('', array_map(static fn (string $b): string => '_' . $nama[$b], $this->bagian()));
    }

    /**
     * Uraian pendek untuk daftar isi dan judul PDF: "Final saja, gabungan
     * saja, tanpa tanda lolos"; kosong bila lengkap.
     */
    public function uraian(): string
    {
        $nama = ['juara' => 'juara 1–3', 'final' => 'final saja', '8besar' => '8 besar', 'gabungan' => 'gabungan saja', 'tanpa_lolos' => 'tanpa tanda lolos'];
        $teks = implode(', ', array_map(static fn (string $b): string => $nama[$b], $this->bagian()));

        return $teks === '' ? '' : mb_strtoupper(mb_substr($teks, 0, 1)) . mb_substr($teks, 1);
    }

    /**
     * Babak unduhan satu nomor untuk Final saja: hanya babak final.
     *
     * @param list<array<string, mixed>> $babak `HasilLomba::semuaBabak()` (boleh sudah disaring)
     *
     * @return list<array<string, mixed>>
     */
    public function saringBabak(array $babak): array
    {
        if (! $this->finalSaja) {
            return $babak;
        }

        return array_values(array_filter($babak, static fn (array $b): bool => (bool) $b['final']));
    }

    /**
     * Terapkan pilihan ke data buku (`BukuHasil::data()`, juga Buku Lomba
     * dan unduhan satu nomor). Nomor yang tidak punya babak tercetak lagi
     * membawa `keterangan` untuk daftar isi.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    public function terapkan(array $data): array
    {
        if ($this->lengkap()) {
            return $data;
        }

        $label = (string) ($data['label_belum'] ?? BukuHasil::BELUM_TERBIT);
        $event = [];

        foreach ((array) ($data['event'] ?? []) as $e) {
            if ($this->finalSaja) {
                $e = $this->hanyaFinal($e, $label);

                if ($e === null) {
                    continue;
                }
            }

            $ada = $e['babak'] !== [];

            foreach ($e['babak'] as $i => $b) {
                $e['babak'][$i] = $this->babak($b);
            }

            // 8 besar dan Juara 1–3: babak tanpa peserta berperingkat tidak dicetak.
            $e['babak'] = array_values(array_filter($e['babak'], static fn (array $b): bool => $b['baris'] !== []));

            if ($ada && $e['babak'] === []) {
                $e['keterangan'] = self::BELUM_BERPERINGKAT;
            }

            $event[] = $e;
        }

        $data['event']    = $event;
        $data['tampilan'] = $this->uraian();

        return $data;
    }

    /**
     * Final saja untuk satu nomor buku; `null` bila finalnya di hari lain.
     *
     * @param array<string, mixed> $e
     *
     * @return array<string, mixed>|null
     */
    private function hanyaFinal(array $e, string $label): ?array
    {
        $final = array_values(array_filter($e['babak'], static fn (array $b): bool => (bool) $b['final']));

        if ($final !== []) {
            $e['babak'] = $final;
            $e['belum'] = [];

            return $e;
        }

        $e['babak'] = [];
        $e['belum'] = [];

        foreach ((array) ($e['belum_babak'] ?? []) as $b) {
            if (! empty($b['final'])) {
                $e['keterangan'] = mb_strtolower((string) $b['nama']) . ' ' . $label;

                return $e;
            }
        }

        // Final belum dibuat: tetap di daftar isi. Final di hari lain: dilewati.
        if (empty($e['ada_final'])) {
            $e['keterangan'] = self::FINAL_BELUM_ADA;

            return $e;
        }

        return null;
    }

    /**
     * Gabungan saja, tanpa tanda lolos, dan batas peringkat untuk satu babak.
     *
     * @param array<string, mixed> $b
     *
     * @return array<string, mixed>
     */
    private function babak(array $b): array
    {
        if ($this->gabunganSaja) {
            $b['heat'] = [];
        }

        if ($this->tanpaLolos) {
            $b['aturan'] = '';
            $b['baris']  = self::tanpaTanda((array) $b['baris']);

            foreach ((array) ($b['heat'] ?? []) as $i => $h) {
                $b['heat'][$i]['baris'] = self::tanpaTanda((array) $h['baris']);
            }
        }

        if ($this->batas !== null) {
            $batas      = $this->batas;
            $b['baris'] = array_values(array_filter((array) $b['baris'], static fn (array $r): bool => isset($r['pl']) && (int) $r['pl'] >= 1 && (int) $r['pl'] <= $batas));
            $kunci      = array_flip(array_map('strval', array_column($b['baris'], 'kunci')));

            // Tabel komponen Trilomba hanya atlet yang tercetak.
            foreach ((array) ($b['komponen'] ?? []) as $i => $k) {
                $b['komponen'][$i]['baris'] = array_values(array_filter((array) $k['baris'], static fn (array $r): bool => isset($kunci[(string) $r['kunci']])));
            }
        }

        return $b;
    }

    /**
     * @param list<array<string, mixed>> $baris
     *
     * @return list<array<string, mixed>>
     */
    private static function tanpaTanda(array $baris): array
    {
        return array_map(static fn (array $r): array => ['tanda' => ''] + $r, $baris);
    }

    /**
     * Baris Excel unduhan nomor yang tercetak menurut batas peringkat.
     *
     * @param list<array<string, mixed>> $hasil baris berkolom `peringkat`
     *
     * @return list<array<string, mixed>>
     */
    public function saringBaris(array $hasil): array
    {
        if ($this->batas === null) {
            return $hasil;
        }

        $batas = $this->batas;

        return array_values(array_filter($hasil, static fn (array $h): bool => isset($h['peringkat']) && (int) $h['peringkat'] >= 1 && (int) $h['peringkat'] <= $batas));
    }
}
