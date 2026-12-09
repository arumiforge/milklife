<?php

namespace App\Libraries\Asisten;

use App\Libraries\ModeArsip;
use CodeIgniter\Encryption\Exceptions\EncryptionException;
use RuntimeException;
use Throwable;

/**
 * Pengaturan asisten "Sobat MilkLife" (F14-16, K255) dari `Asisten.*`
 * (`Config\Asisten`), dirapikan: angka di luar rentang kembali ke bawaan.
 *
 * Kunci API dienkripsi dengan `service('encrypter')` (`encryption.key`),
 * seperti Secret Access Key `SalinanR2`, dan hanya dibuka di server saat
 * memanggil API. Tidak pernah dikirim ke peramban atau tampil di panel.
 *
 *     PengaturanAsisten::tampil();          // tombol dirender, rute hidup
 *     PengaturanAsisten::semua();           // nilai lain, tanpa kunci
 *     PengaturanAsisten::kunci();           // kunci terbuka, '' bila belum ada atau rusak
 */
final class PengaturanAsisten
{
    /**
     * Batas angka yang boleh diisi admin: kunci => [paling kecil, paling besar].
     */
    public const RENTANG = [
        'token_jawaban'    => [50, 4000],
        'batas_waktu'      => [3, 120],
        'batas_jam'        => [0, 1000],
        'batas_hari'       => [0, 10000],
        'batas_situs_hari' => [0, 1000000],
        'token_hari'       => [0, 100000000],
        'token_bulan'      => [0, 1000000000],
        'panjang_tanya'    => [20, 1000],
    ];

    public const SAPAAN_BAWAAN = 'Hai, aku Sobat MilkLife! Mau cek jadwal hari ini, hasil lomba, atau lokasi venue? Tanya aja, nanti aku tunjukkan halamannya.';

    /**
     * @var list<string>
     */
    public const SARAN_BAWAAN = [
        'Jadwal lomba hari ini apa saja?',
        'Lokasi venue lombanya di mana?',
        'Di mana lihat hasil lomba?',
        'Kapan upacara penyerahan piala?',
        'Sekolah mana yang memimpin klasemen?',
    ];

    /**
     * Sapaan bawaan saat mode arsip (F15-03): lomba sudah selesai.
     */
    public const SAPAAN_ARSIP = 'Hai, aku Sobat MilkLife! Lombanya sudah selesai. Mau lihat hasil lomba, klasemen sekolah, atau foto? Tanya aja, nanti aku tunjukkan halamannya.';

    /**
     * Saran bawaan saat mode arsip (F15-03), tanpa jadwal dan pendaftaran.
     *
     * @var list<string>
     */
    public const SARAN_ARSIP = [
        'Di mana lihat hasil lomba?',
        'Sekolah mana juara umumnya?',
        'Bagaimana klasemen sekolah?',
        'Ada foto lombanya?',
        'Di mana unduh bukti pendaftaran?',
    ];

    public const SARAN_MAKS = 5;

    public static function tampil(): bool
    {
        try {
            return (bool) setting('Asisten.tampil');
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * @return array{tampil: bool, pakai_ai: bool, alamat_dasar: string, model: string, model_pindai: string, ada_kunci: bool, suhu: float, token_jawaban: int, batas_waktu: int, batas_jam: int, batas_hari: int, batas_situs_hari: int, token_hari: int, token_bulan: int, panjang_tanya: int, sapaan: string, saran: list<string>}
     */
    public static function semua(): array
    {
        $hasil = [
            'tampil'       => (bool) setting('Asisten.tampil'),
            'pakai_ai'     => (bool) setting('Asisten.pakai_ai'),
            'alamat_dasar' => rtrim(trim((string) setting('Asisten.alamat_dasar')), '/'),
            'model'        => trim((string) setting('Asisten.model')),
            'model_pindai' => trim((string) setting('Asisten.model_pindai')),
            'ada_kunci'    => trim((string) setting('Asisten.kunci_api')) !== '',
            'suhu'         => self::suhu((string) setting('Asisten.suhu')),
        ];

        $bawaan = config('Asisten');

        foreach (self::RENTANG as $kunci => [$min, $maks]) {
            $nilai         = setting('Asisten.' . $kunci);
            $nilai         = is_numeric($nilai) ? (int) $nilai : (int) $bawaan->{$kunci};
            $hasil[$kunci] = $nilai < $min || $nilai > $maks ? (int) $bawaan->{$kunci} : $nilai;
        }

        // Sapaan dan saran isian admin tetap dipakai; bawaannya mengikuti mode arsip (F15-03).
        $arsip           = ModeArsip::aktif();
        $sapaan          = trim((string) setting('Asisten.sapaan'));
        $hasil['sapaan'] = $sapaan === '' ? ($arsip ? self::SAPAAN_ARSIP : self::SAPAAN_BAWAAN) : $sapaan;
        $saran           = self::barisSaran((string) setting('Asisten.saran'));
        $hasil['saran']  = $saran === [] ? ($arsip ? self::SARAN_ARSIP : self::SARAN_BAWAAN) : $saran;

        return $hasil;
    }

    /**
     * Suhu 0–2; teks yang tidak sah kembali ke 0,3.
     */
    public static function suhu(string $teks): float
    {
        $teks = str_replace(',', '.', trim($teks));

        if (! is_numeric($teks) || (float) $teks < 0 || (float) $teks > 2) {
            return 0.3;
        }

        return round((float) $teks, 2);
    }

    /**
     * Saran pertanyaan dari teks satu per baris, paling banyak `SARAN_MAKS`.
     *
     * @return list<string>
     */
    public static function barisSaran(string $teks): array
    {
        $baris = array_values(array_filter(array_map(
            static fn (string $b): string => mb_substr(trim((string) preg_replace('/\s+/u', ' ', $b)), 0, 100),
            preg_split('/\R/u', $teks) ?: [],
        ), static fn (string $b): bool => $b !== ''));

        return array_slice($baris, 0, self::SARAN_MAKS);
    }

    /**
     * Alamat dasar yang boleh dipakai: `https://`, atau `http://localhost` /
     * `http://127.0.0.1` di luar produksi.
     */
    public static function alamatSah(string $alamat): bool
    {
        if ($alamat === '' || strlen($alamat) > 255 || filter_var($alamat, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $skema = strtolower((string) parse_url($alamat, PHP_URL_SCHEME));
        $host  = strtolower((string) parse_url($alamat, PHP_URL_HOST));

        if ($skema === 'https') {
            return $host !== '';
        }

        return $skema === 'http' && ENVIRONMENT !== 'production' && in_array($host, ['localhost', '127.0.0.1'], true);
    }

    /**
     * Simpan kunci API terenkripsi. Kosong = hapus kunci.
     *
     * @throws RuntimeException Bila `encryption.key` belum diisi.
     */
    public static function simpanKunci(string $kunci): void
    {
        if ($kunci === '') {
            setting('Asisten.kunci_api', '');

            return;
        }

        try {
            $tertutup = base64_encode(service('encrypter')->encrypt($kunci));
        } catch (EncryptionException) {
            throw new RuntimeException('Kunci enkripsi web belum diisi, jadi kunci API tidak bisa disimpan dengan aman. Minta pengelola teknis mengisinya, lalu simpan lagi.');
        }

        setting('Asisten.kunci_api', $tertutup);
    }

    /**
     * Kunci API terbuka, atau '' bila belum diisi atau tidak bisa dibuka
     * (misalnya `encryption.key` berubah).
     */
    public static function kunci(): string
    {
        $tertutup = trim((string) setting('Asisten.kunci_api'));

        if ($tertutup === '') {
            return '';
        }

        $mentah = base64_decode($tertutup, true);

        try {
            return $mentah === false || $mentah === '' ? '' : (string) service('encrypter')->decrypt($mentah);
        } catch (EncryptionException) {
            log_message('error', 'Asisten: kunci API tersimpan tidak bisa dibuka (encryption.key berubah?).');

            return '';
        }
    }
}
