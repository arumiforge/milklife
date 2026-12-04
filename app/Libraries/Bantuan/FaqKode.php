<?php

namespace App\Libraries\Bantuan;

use CodeIgniter\Database\BaseConnection;

/**
 * Sebutan "nomor acara" dan "Acara 101" di tanya-jawab bawaan yang sudah
 * tersimpan di server diganti "Kode" (F14-02, K240), dijalankan sekali oleh
 * `php spark data:sesuaikan` sesudah `FaqHeat`.
 *
 * Hanya pertanyaan dan kalimat bawaan yang masih persis sama (`PERTANYAAN`,
 * `GANTI`) yang diubah; bagian lain jawaban, termasuk yang sudah disunting
 * admin, tidak disentuh. Penanda `Bantuan.faqKode` dinyalakan setelah
 * langkah ini berjalan (atau saat `faq:awal` memasang tanya-jawab baru),
 * jadi teks yang sengaja ditulis admin dengan sebutan lama tidak diganti
 * lagi.
 */
final class FaqKode
{
    /**
     * Pertanyaan bawaan lama => pertanyaan bawaan baru.
     *
     * @var array<string, string>
     */
    public const PERTANYAAN = [
        'Apa itu nomor acara, misalnya Acara 101?' => 'Apa itu Kode, misalnya Kode 101?',
    ];

    /**
     * Kalimat bawaan lama (nomor acara) => kalimat bawaan baru (Kode).
     *
     * @var array<string, string>
     */
    public const GANTI = [
        'Nomor acara adalah nomor urut setiap babak di jadwal lomba, misalnya **Acara 101**.' => 'Kode adalah nomor urut setiap babak di jadwal lomba, misalnya **Kode 101**.',
        'Pembawa acara memakai nomor ini saat memanggil atlet. Nomor yang sama tertulis di jadwal,' => 'Pembawa acara memakai kode ini saat memanggil atlet. Kode yang sama tertulis di jadwal,',
        'Lihat nomor acara di halaman **Jadwal** setelah panitia mengumumkannya.' => 'Lihat kode setiap babak di halaman **Jadwal** setelah panitia mengumumkannya.',
    ];

    /**
     * Pertanyaan bawaan lama diganti pertanyaan baru (murni).
     */
    public static function pertanyaan(string $pertanyaan): string
    {
        return self::PERTANYAAN[trim($pertanyaan)] ?? $pertanyaan;
    }

    /**
     * Jawaban dengan kalimat bawaan lama diganti kalimat baru (murni).
     */
    public static function bersihkan(string $jawaban): string
    {
        return strtr($jawaban, self::GANTI);
    }

    /**
     * Dengan `$ubah` false tidak ada yang ditulis; `diubah` lalu berisi apa
     * yang akan diubah (dipakai `pembaruan:periksa`).
     *
     * @param array{diubah: list<string>, dilewati: list<string>} $hasil
     */
    public static function terapkan(BaseConnection $db, string $waktu, array &$hasil, bool $ubah = true): void
    {
        if ((bool) setting('Bantuan.faqKode')) {
            $hasil['dilewati'][] = 'Tanya-jawab dengan sebutan Kode: sudah pernah disesuaikan.';

            return;
        }

        $diganti = [];

        foreach ($db->table('faq')->select('id, pertanyaan, jawaban')->orderBy('id')->get()->getResultArray() as $b) {
            $pertanyaan = (string) $b['pertanyaan'];
            $jawaban    = (string) $b['jawaban'];
            $ubahan     = array_filter([
                'pertanyaan' => self::pertanyaan($pertanyaan),
                'jawaban'    => self::bersihkan($jawaban),
            ], static fn (string $baru, string $kunci): bool => $baru !== ($kunci === 'pertanyaan' ? $pertanyaan : $jawaban), ARRAY_FILTER_USE_BOTH);

            if ($ubahan === []) {
                continue;
            }

            if ($ubah) {
                $db->table('faq')->where('id', (int) $b['id'])->update($ubahan + ['diubah_pada' => $waktu]);
            }

            $diganti[] = trim($ubahan['pertanyaan'] ?? $pertanyaan);
        }

        if ($ubah) {
            setting('Bantuan.faqKode', true);
        }

        if ($diganti === []) {
            $hasil['dilewati'][] = 'Tanya-jawab dengan sebutan Kode: tidak ada teks bawaan lama yang menyebut nomor acara.';

            return;
        }

        $hasil['diubah'][] = 'Tanya-jawab dengan sebutan Kode: "nomor acara" diganti "Kode" di teks bawaan (' . count($diganti) . '): ' . implode(' ', $diganti);
    }
}
