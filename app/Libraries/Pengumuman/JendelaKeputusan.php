<?php

namespace App\Libraries\Pengumuman;

use App\Libraries\InfoPeserta;

/**
 * Jendela "Keputusan resmi panitia" (K200, K226, K235), dari pengaturan
 * `KeputusanPanitia.*` (`Config\KeputusanPanitia`).
 *
 * - `bawaan()`: teks awal dari `InfoPeserta`, dipakai selama admin belum menyunting.
 * - `pengaturan()`: nilai tersimpan, teks kosong diganti bawaan (formulir admin).
 * - `isi()`: judul, paragraf, tombol, dan versi siap tampil, tanpa melihat
 *   sakelar. Dipakai jendela (`tata_letak/_jendela_keputusan`) dan teks tetap
 *   di Cek Pendaftaran dan Bantuan.
 * - `aktif()`: sakelar jendela di halaman depan dan Cek Pendaftaran.
 * - `versi()`: sidik judul dan isi. Halaman depan menyimpan versi ini di
 *   `localStorage` bersama waktu tampil, jadi isi baru tampil lagi tanpa
 *   menunggu satu jam (`aset/js/jendela-keputusan.js`).
 *
 * Isi teks biasa tanpa HTML atau Markdown: satu paragraf per baris, paragraf
 * pertama ditulis tebal.
 */
final class JendelaKeputusan
{
    /**
     * Panjang terpanjang isian (huruf).
     *
     * @var array<string, int>
     */
    public const PANJANG = [
        'judul'  => 80,
        'isi'    => 1500,
        'tombol' => 30,
    ];

    /**
     * Paragraf terbanyak di isi.
     */
    public const PARAGRAF_MAKS = 8;

    public const TOMBOL_BAWAAN = 'Saya mengerti';

    /**
     * @return array{judul: string, isi: string, tombol: string}
     */
    public static function bawaan(): array
    {
        return [
            'judul'  => InfoPeserta::KEPUTUSAN_JUDUL,
            'isi'    => implode("\n", InfoPeserta::KEPUTUSAN),
            'tombol' => self::TOMBOL_BAWAAN,
        ];
    }

    /**
     * @return array{tampil: bool, judul: string, isi: string, tombol: string, disunting: bool}
     */
    public static function pengaturan(): array
    {
        $bawaan = self::bawaan();
        $hasil  = ['tampil' => (bool) setting('KeputusanPanitia.tampil')];
        $sunting = false;

        foreach (['judul', 'isi', 'tombol'] as $kunci) {
            $nilai = trim((string) setting('KeputusanPanitia.' . $kunci));

            if ($kunci === 'isi') {
                $nilai = implode("\n", self::paragraf($nilai));
            }

            if ($nilai !== '' && $nilai !== $bawaan[$kunci]) {
                $sunting = true;
            }

            $hasil[$kunci] = $nilai === '' ? $bawaan[$kunci] : $nilai;
        }

        $hasil['disunting'] = $sunting;

        return $hasil;
    }

    public static function aktif(): bool
    {
        return (bool) setting('KeputusanPanitia.tampil');
    }

    /**
     * Isi siap tampil (tanpa melihat sakelar).
     *
     * @return array{judul: string, paragraf: list<string>, ringkas: string, tombol: string, versi: string}
     */
    public static function isi(): array
    {
        $p        = self::pengaturan();
        $paragraf = self::paragraf($p['isi']);

        return [
            'judul'    => $p['judul'],
            'paragraf' => $paragraf,
            'ringkas'  => implode(' ', $paragraf),
            'tombol'   => $p['tombol'],
            'versi'    => self::versi($p),
        ];
    }

    /**
     * Sidik judul dan isi (16 huruf heksadesimal). Tulisan tombol dan
     * sakelar tidak ikut.
     *
     * @param array{judul: string, isi: string} $p
     */
    public static function versi(array $p): string
    {
        return substr(hash('sha256', trim($p['judul']) . "\x1F" . implode("\n", self::paragraf($p['isi']))), 0, 16);
    }

    /**
     * Teks isi menjadi paragraf: satu per baris, spasi dirapikan, baris kosong dilewati.
     *
     * @return list<string>
     */
    public static function paragraf(string $isi): array
    {
        $hasil = [];

        foreach (preg_split('/\R/u', $isi) ?: [] as $baris) {
            $baris = trim((string) preg_replace('/\s+/u', ' ', $baris));

            if ($baris !== '') {
                $hasil[] = $baris;
            }
        }

        return $hasil;
    }
}
