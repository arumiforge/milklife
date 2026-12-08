<?php

namespace App\Libraries\Panel;

/**
 * Jendela pesan panel admin (F16-06, K322).
 *
 * Simpan pengaturan, impor, tindakan massal, hapus, dan galat yang bukan
 * galat isian per kolom tampil sebagai jendela di tengah layar: judul
 * tindakan, ikon keadaan, kalimat isi, dan daftar yang berubah. Pengendali
 * mengirimnya sebagai pesan kilat `pesan_jendela`:
 *
 *     return redirect()->to($alamat)->with('pesan_jendela', pesan_jendela(
 *         'Pengaturan pendaftaran disimpan',
 *         JendelaPesan::perubahan($lama, $baru, self::LABEL),
 *     ));
 *
 * Tata letak `admin_tw` merender jendela lewat `tata_letak/_pesan_tw`.
 * Tanpa JavaScript jendela tampil sebagai kotak di atas isi halaman.
 *
 * Tindakan kecil berulang (Ikut/Tidak ikut, daftar ulang, isi hasil per
 * baris, naik/turun urutan) tetap memakai `pesan_sukses` (pesan singkat yang
 * hilang sendiri). `pesan_galat` di panel admin otomatis tampil sebagai
 * jendela "Belum berhasil", kecuali pengendali menambahkan kilat
 * `pesan_singkat` (galat tindakan hari lomba tetap kotak singkat).
 */
final class JendelaPesan
{
    public const KUNCI = 'pesan_jendela';

    /**
     * Jenis jendela => ikon.
     */
    public const JENIS = [
        'sukses'     => 'circle-check',
        'peringatan' => 'triangle-alert',
        'galat'      => 'circle-alert',
    ];

    /**
     * Judul jendela untuk `pesan_galat` biasa.
     */
    public const JUDUL_GALAT = 'Belum berhasil';

    /**
     * Isi yang dipakai bila simpan tidak mengubah apa pun.
     */
    public const TANPA_PERUBAHAN = 'Tidak ada isian yang berubah.';

    /**
     * Format sakelar untuk `perubahan()`.
     */
    public const YA_TIDAK = ['1' => 'Ya', '' => 'Tidak'];

    /**
     * Teks lebih panjang dari ini tidak ditulis utuh di rincian, cukup "diubah".
     */
    public const PANJANG_NILAI = 60;

    /**
     * Data jendela untuk pesan kilat `pesan_jendela`.
     *
     * @param list<string> $rincian daftar yang berubah, satu kalimat pendek per butir
     * @param string       $isi     kalimat di atas daftar
     * @param string       $catatan kalimat di bawah daftar, misalnya langkah berikutnya
     *
     * @return array{judul: string, isi: string, rincian: list<string>, jenis: string, catatan: string}
     */
    public static function buat(string $judul, array $rincian = [], string $jenis = 'sukses', string $isi = '', string $catatan = ''): array
    {
        return [
            'judul'   => trim($judul),
            'isi'     => trim($isi),
            'rincian' => array_values(array_filter(array_map(static fn ($b): string => trim((string) $b), $rincian), static fn (string $b): bool => $b !== '')),
            'jenis'   => isset(self::JENIS[$jenis]) ? $jenis : 'sukses',
            'catatan' => trim($catatan),
        ];
    }

    /**
     * Jendela simpan pengaturan: daftar yang berubah, atau kalimat
     * "Tidak ada isian yang berubah." bila nilainya sama semua.
     *
     * @param list<string> $rincian
     *
     * @return array{judul: string, isi: string, rincian: list<string>, jenis: string, catatan: string}
     */
    public static function simpan(string $judul, array $rincian, string $isi = ''): array
    {
        return self::buat($judul, $rincian, 'sukses', $rincian === [] && $isi === '' ? self::TANPA_PERUBAHAN : $isi);
    }

    /**
     * Bandingkan nilai lama dan baru menjadi rincian berlabel manusiawi,
     * misalnya "Batas atlet per sekolah: 20 → 25" (tanpa nama kunci
     * teknis, K265). Hanya kunci di `$label` yang dibandingkan, berurutan
     * seperti `$label`.
     *
     * Label berupa teks, atau `[label, format]` dengan format salah satu:
     * - array nilai => teks (misalnya `['1' => 'Ya', '' => 'Tidak']`);
     * - `callable(string): string` untuk menulis nilai;
     * - `'tanggal'` untuk tanggal `Y-m-d` (ditulis "9 Desember 2026");
     * - `'ringkas'` untuk teks panjang yang cukup ditulis "diubah".
     *
     * Nilai kosong ditulis "kosong". Teks panjang atau bergaris baru ditulis
     * "<label> diubah" tanpa nilainya.
     *
     * @param array<string, mixed>                                              $lama
     * @param array<string, mixed>                                              $baru
     * @param array<string, string|array{0: string, 1: array<string, string>|callable|string}> $label
     *
     * @return list<string>
     */
    public static function perubahan(array $lama, array $baru, array $label): array
    {
        $rincian = [];

        foreach ($label as $kunci => $sebutan) {
            $format = null;

            if (is_array($sebutan)) {
                [$sebutan, $format] = $sebutan;
            }

            $a = self::teks($lama[$kunci] ?? null);
            $b = self::teks($baru[$kunci] ?? null);

            if ($a === $b) {
                continue;
            }

            if ($format === 'ringkas' || self::panjang($a) || self::panjang($b)) {
                $rincian[] = $sebutan . ' diubah';

                continue;
            }

            $rincian[] = $sebutan . ': ' . self::tulis($a, $format) . ' → ' . self::tulis($b, $format);
        }

        return $rincian;
    }

    /**
     * Pesan kilat jendela dari sesi, atau `null` bila tidak ada atau tidak sah.
     *
     * @return array{judul: string, isi: string, rincian: list<string>, jenis: string, catatan: string}|null
     */
    public static function dariSesi(mixed $data): ?array
    {
        if (! is_array($data) || ! is_string($data['judul'] ?? null) || trim($data['judul']) === '') {
            return null;
        }

        return self::buat(
            $data['judul'],
            is_array($data['rincian'] ?? null) ? array_values(array_filter($data['rincian'], 'is_scalar')) : [],
            is_string($data['jenis'] ?? null) ? $data['jenis'] : 'sukses',
            is_string($data['isi'] ?? null) ? $data['isi'] : '',
            is_string($data['catatan'] ?? null) ? $data['catatan'] : '',
        );
    }

    private static function teks(mixed $nilai): string
    {
        return match (true) {
            $nilai === true  => '1',
            $nilai === false, $nilai === null => '',
            is_array($nilai) => implode(', ', array_map(static fn ($n): string => is_scalar($n) ? (string) $n : '', $nilai)),
            is_scalar($nilai) => trim(str_replace("\r\n", "\n", (string) $nilai)),
            default          => '',
        };
    }

    private static function panjang(string $teks): bool
    {
        return mb_strlen($teks) > self::PANJANG_NILAI || str_contains($teks, "\n");
    }

    /**
     * @param array<string, string>|callable|string|null $format
     */
    private static function tulis(string $nilai, array|callable|string|null $format): string
    {
        if (is_array($format)) {
            $nilai = $format[$nilai] ?? $nilai;
        } elseif ($format === 'tanggal') {
            $nilai = tanggal_id($nilai) ?: $nilai;
        } elseif (is_callable($format)) {
            $nilai = trim((string) $format($nilai));
        }

        return $nilai === '' ? 'kosong' : $nilai;
    }
}
