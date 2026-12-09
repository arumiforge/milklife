<?php

namespace App\Libraries\Hasil;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Database\BaseConnection;

/**
 * Hasil bergaya lembar resmi di web (F15-16, K274 butir 6, K290): memakai
 * ulang data Buku Hasil (`BukuHasil::data()`, F15-15) supaya susunan halaman
 * sama dengan PDF-nya. Dipakai halaman hasil per nomor (`hasil/<id>`, bawaan
 * lembar resmi dengan tombol Tampilan biasa) dan halaman Hasil Lengkap
 * (`hasil/lengkap`, semua nomor terbit per hari dengan daftar isi).
 *
 * Hanya babak yang terbit dan berisi hasil yang tampil; nomor tanpa babak
 * terbit tidak masuk halaman Hasil Lengkap (`terbit()`). Nomor komponen
 * Trilomba tidak tampil dan tidak dihitung di nomor Event (F17-24, K349);
 * poinnya ada di tabel Trilomba gabungan.
 *
 *     $lembar = new LembarResmi();
 *     $data   = $lembar->semua();          // tembolok singkat, kecuali saat uji
 *     $lembar->nomor(12);                  // satu nomor, `null` bila tidak ada babak terbit
 */
final class LembarResmi
{
    /**
     * Umur tembolok data halaman Hasil Lengkap (detik): halaman ini dibuka
     * banyak pengunjung saat lomba, sedangkan datanya dibaca per nomor.
     */
    public const UMUR_TEMBOLOK = 30;

    public const KUNCI_TEMBOLOK = 'hasil_lengkap_web_2';

    /**
     * Panjang garis `====` di web; dipotong selebar lembar oleh CSS.
     */
    public const PANJANG_GARIS = 160;

    /**
     * Kunci `localStorage` pilihan tampilan hasil per nomor.
     */
    public const KUNCI_PILIHAN = 'milklife-tampilan-hasil';

    private BaseConnection $db;
    private ?CacheInterface $tembolok;

    /**
     * @param CacheInterface|false|null $tembolok null = tembolok bawaan (`cache()`, kecuali saat uji), false = tanpa tembolok
     */
    public function __construct(?BaseConnection $db = null, CacheInterface|false|null $tembolok = null)
    {
        $this->db       = $db ?? db_connect();
        $this->tembolok = match (true) {
            $tembolok === false                 => null,
            $tembolok instanceof CacheInterface => $tembolok,
            default                             => ENVIRONMENT === 'testing' ? null : cache(),
        };
    }

    /**
     * Data Buku Hasil semua hari, hanya nomor yang punya babak terbit.
     *
     * @return array{tanggal: string|null, hari: list<string>, event: list<array<string, mixed>>, medali: list<array<string, mixed>>}
     */
    public function semua(): array
    {
        $ambil = function (): array {
            $data          = (new BukuHasil($this->db))->data(null, null, false, true);
            $data['event'] = self::terbit($data['event']);

            return $data;
        };

        if ($this->tembolok === null) {
            return $ambil();
        }

        $data = $this->tembolok->get(self::KUNCI_TEMBOLOK);

        if (! is_array($data)) {
            $data = $ambil();
            $this->tembolok->save(self::KUNCI_TEMBOLOK, $data, self::UMUR_TEMBOLOK);
        }

        return $data;
    }

    /**
     * Satu nomor siap tampil (`BukuHasil::data()['event'][…]`), atau `null`
     * bila belum ada babaknya yang terbit dan berisi hasil.
     *
     * @return array<string, mixed>|null
     */
    public function nomor(int $id): ?array
    {
        return self::terbit((new BukuHasil($this->db))->data(null, $id, false, true)['event'])[0] ?? null;
    }

    /**
     * Nomor yang punya babak terbit saja.
     *
     * @param list<array<string, mixed>> $event `BukuHasil::data()['event']`
     *
     * @return list<array<string, mixed>>
     */
    public static function terbit(array $event): array
    {
        return array_values(array_filter($event, static fn (array $e): bool => $e['babak'] !== []));
    }

    /**
     * Garis `====` gaya contoh; CSS memotongnya selebar lembar.
     */
    public static function garis(): string
    {
        return str_repeat('=', self::PANJANG_GARIS);
    }
}
