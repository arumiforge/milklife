<?php

namespace App\Libraries\Hasil;

use App\Libraries\Istilah;

/**
 * Cara start per nomor (F15-09, K272), murni tanpa basis data.
 *
 * - **Heat dan lintasan** (`lintasan`): lari 40–800 m, estafet, Kanga's
 *   Escape, Formula 1, dan komponen 60 m Trilomba. Peserta dibagi ke heat
 *   dengan satu lintasan per orang; batas 3 atlet satu sekolah per heat dan
 *   tanda lolos Q hanya berlaku di sini.
 * - **Start bersama** (`bersama`): 1000 m, 1500 m, dan Jalan Cepat. Satu
 *   daftar tanpa lintasan, urutan start urut BIB; admin boleh membaginya ke
 *   beberapa kelompok, peringkatnya gabungan semua kelompok.
 * - **Lapangan** (`lapangan`): lompat, lempar, Frog Jump, Turbo Throw. Satu
 *   daftar urutan tampil yang diacak, tanpa kelompok.
 *
 * Kosong (`null`) = belum diatur: nomor itu tidak bisa dibagi. Admin mengisi
 * semua nomor sendiri; tidak ada tebakan dari nama (K272 butir 2).
 *
 *     CaraStart::sah('bersama');                       // true
 *     CaraStart::kolom('bersama', 3);                  // ['seri' => 'Kelompok', 'tempat' => 'Urutan']
 *     CaraStart::kolom('lapangan', 1);                 // ['seri' => null, 'tempat' => 'Urutan']
 *     CaraStart::pakaiLintasan(null, 'waktu');         // true (data lama sebelum F15-09)
 */
final class CaraStart
{
    public const LINTASAN = 'lintasan';
    public const BERSAMA  = 'bersama';
    public const LAPANGAN = 'lapangan';

    /**
     * Kode => label.
     *
     * @var array<string, string>
     */
    public const LABEL = [
        self::LINTASAN => 'Heat dan lintasan',
        self::BERSAMA  => 'Start bersama',
        self::LAPANGAN => 'Lapangan',
    ];

    /**
     * Kode => penjelasan singkat untuk formulir.
     *
     * @var array<string, string>
     */
    public const KETERANGAN = [
        self::LINTASAN => 'Peserta dibagi ke heat, satu lintasan per orang. Paling banyak 3 atlet satu sekolah per heat.',
        self::BERSAMA  => 'Semua peserta start bersama dalam satu daftar tanpa lintasan, urut BIB. Bila perlu, admin membaginya ke beberapa kelompok saat membagi; peringkatnya digabung.',
        self::LAPANGAN => 'Satu daftar urutan tampil yang diacak, tanpa heat dan tanpa kelompok.',
    ];

    /**
     * Kode => contoh nomor.
     *
     * @var array<string, string>
     */
    public const CONTOH = [
        self::LINTASAN => 'Lari 40–800 m, estafet, Kanga\'s Escape, Formula 1, Trilomba (untuk 60 m)',
        self::BERSAMA  => 'Lari 1000 m, Lari 1500 m, Jalan Cepat',
        self::LAPANGAN => 'Lompat Jauh, Lompat Tinggi, Tolak Peluru, Lempar, Frog Jump, Turbo Throw',
    ];

    /**
     * Pesan untuk nomor yang belum diatur.
     */
    public const PESAN_BELUM = 'Cara start nomor ini belum diatur. Pilih Heat dan lintasan, Start bersama, atau Lapangan di Pengaturan > Nomor lomba, lalu bagi lagi.';

    public static function sah(mixed $cara): bool
    {
        return is_string($cara) && isset(self::LABEL[$cara]);
    }

    /**
     * Nilai kolom `nomor_lomba.cara_start` yang sah, atau `null` (belum diatur).
     */
    public static function dari(mixed $cara): ?string
    {
        return self::sah($cara) ? $cara : null;
    }

    /**
     * Pakai lintasan? Nomor yang belum diatur mengikuti aturan lama (semua
     * nomor waktu memakai lintasan), supaya pembagian lama tetap terbaca.
     */
    public static function pakaiLintasan(?string $cara, string $jenisHasil): bool
    {
        return $cara === null ? PembagiSeri::pakaiLintasan($jenisHasil) : $cara === self::LINTASAN;
    }

    /**
     * Judul kolom daftar start: `seri` = Heat, Kelompok, atau `null` (satu
     * daftar tanpa judul kelompok); `tempat` = Lintasan atau Urutan.
     * Start bersama dengan satu kelompok cukup kolom Urutan.
     *
     * @param int $jumlahSeri banyak heat atau kelompok babak itu
     *
     * @return array{seri: string|null, tempat: string}
     */
    public static function kolom(?string $cara, int $jumlahSeri, string $jenisHasil = JenisHasil::WAKTU): array
    {
        if (self::pakaiLintasan($cara, $jenisHasil)) {
            return ['seri' => 'Heat', 'tempat' => 'Lintasan'];
        }

        if ($cara === self::LAPANGAN || ($cara === self::BERSAMA && $jumlahSeri <= 1)) {
            return ['seri' => null, 'tempat' => 'Urutan'];
        }

        return ['seri' => 'Kelompok', 'tempat' => 'Urutan'];
    }

    /**
     * Judul satu heat atau kelompok di daftar start (F15-11): "Heat 2",
     * "Kelompok 1", "Urutan start" (start bersama satu daftar), "Urutan
     * tampil" (lapangan), atau "Belum dibagi" untuk seri 0.
     *
     * @param array{seri: string|null, tempat: string} $kolom `kolom()`
     */
    public static function judulSeri(?string $cara, array $kolom, int $seri, string $jenis = 'web'): string
    {
        if ($seri === 0) {
            return 'Belum dibagi';
        }

        if ($kolom['seri'] === null) {
            return $cara === self::LAPANGAN ? Istilah::label('urutan_tampil', $jenis) : Istilah::atau('urutan_tampil', 'Urutan start', $jenis);
        }

        return self::label($kolom['seri'], $jenis) . ' ' . $seri;
    }

    /**
     * Judul kolom singkat untuk tabel sempit (F15-11): Lintasan => "Lint.",
     * Urutan => "Urut", Kelompok => "Klp.", Heat tetap. Memakai istilah
     * (F15-13) bila labelnya bukan paket Indonesia.
     */
    public static function singkat(string $judul, string $jenis = 'web'): string
    {
        return self::label($judul, $jenis, true);
    }

    /**
     * Judul kolom `kolom()` (Heat, Kelompok, Lintasan, Urutan) dengan label
     * Pengaturan > Istilah (F15-13). Nilai `kolom()` sendiri tetap kata
     * Indonesia karena dipakai sebagai penanda; tampilan memakai fungsi ini.
     * Bentuk lama ("Kelompok", "Urutan", singkatan "Lint.") tetap dipakai
     * selama labelnya paket Indonesia.
     */
    public static function label(string $judul, string $jenis = 'web', bool $singkat = false): string
    {
        return match ($judul) {
            'Heat'     => Istilah::label('heat', $jenis),
            'Lintasan' => Istilah::atau('lintasan', $singkat ? 'Lint.' : 'Lintasan', $jenis),
            'Kelompok' => Istilah::atau('kelompok_start', $singkat ? 'Klp.' : 'Kelompok', $jenis),
            'Urutan'   => Istilah::atau('urutan_tampil', $singkat ? 'Urut' : 'Urutan', $jenis),
            default    => $judul,
        };
    }

    /**
     * Banyak heat atau kelompok yang berisi peserta di baris hasil.
     *
     * @param list<array<string, mixed>> $baris `HasilLomba::hasilBabak()`
     */
    public static function jumlahSeri(array $baris): int
    {
        return count(array_unique(array_filter(array_map(static fn (array $h): ?int => isset($h['seri']) ? (int) $h['seri'] : null, $baris), static fn (?int $s): bool => $s !== null)));
    }

    /**
     * Tampilan hasil satu babak menurut cara start nomornya (F15-11):
     * `kolom` judul kolom (`kolom()`), `gabungan` peringkat gabungan semua
     * heat atau kelompok, dan `sebutan` ("heat" atau "kelompok") untuk
     * catatan peringkat gabungan.
     *
     * @param array<string, mixed> $nomor `HasilLomba::nomor()`
     * @param array<string, mixed> $babak satu butir `HasilLomba::semuaBabak()`
     *
     * @return array{kolom: array{seri: string|null, tempat: string}, gabungan: bool, jumlah_seri: int, sebutan: string}
     */
    public static function tampilHasil(array $nomor, array $babak, string $jenis = 'web'): array
    {
        $cara   = self::dari($nomor['cara_start'] ?? null);
        $jumlah = self::jumlahSeri($babak['hasil'] ?? []);
        $kolom  = self::kolom($cara, $jumlah, (string) $nomor['jenis_hasil']);

        return [
            'kolom'       => $kolom,
            'gabungan'    => self::peringkatGabungan($cara, (bool) ($babak['final'] ?? false), $jumlah),
            'jumlah_seri' => $jumlah,
            'sebutan'     => mb_strtolower(self::label($cara === self::BERSAMA ? 'Kelompok' : 'Heat', $jenis)),
        ];
    }

    /**
     * Tempat satu baris hasil di lapangan (F15-11), misalnya "Heat 2 · Lint. 4",
     * "Kelompok 2 · Urut 5", atau "Urut 3"; heat atau kelompok hanya ditulis
     * bila kolomnya ada.
     *
     * @param array{seri: string|null, tempat: string} $kolom `kolom()`
     * @param array<string, mixed>                     $h     satu baris `HasilLomba::hasilBabak()`
     */
    public static function teksTempat(array $kolom, array $h, string $jenis = 'web'): string
    {
        return implode(' · ', array_filter([
            $kolom['seri'] === null || ($h['seri'] ?? null) === null ? '' : self::label($kolom['seri'], $jenis) . ' ' . $h['seri'],
            ($h['lintasan'] ?? null) === null ? '' : self::singkat($kolom['tempat'], $jenis) . ' ' . $h['lintasan'],
        ]));
    }

    /**
     * Peringkat babak ini gabungan semua heat atau kelompok? Heat dan
     * lintasan atau start bersama yang dibagi lebih dari satu heat atau
     * kelompok, babak apa pun: Penyisihan, Semi final, dan Final (K336,
     * menggantikan "Final saja" K272 butir 3). Peringkatnya dihitung sistem
     * dari prestasi semua heat (`PeringkatGabungan`), bukan diisi wasit;
     * peringkat di heat diturunkan dari urutannya. `$final` tetap diterima
     * supaya pemanggil lama tidak berubah.
     */
    public static function peringkatGabungan(?string $cara, bool $final, int $jumlahSeri): bool
    {
        return $jumlahSeri > 1 && ($cara === self::BERSAMA || $cara === self::LINTASAN);
    }
}
