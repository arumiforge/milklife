<?php

namespace App\Libraries\Bantuan;

use CodeIgniter\Database\BaseConnection;

/**
 * Kata "seri" untuk pembagian babak diganti "heat" di kalimat bawaan
 * tanya-jawab yang sudah tersimpan di server (F13-11: sebutan Heat di semua
 * tempat), dijalankan sekali oleh `php spark data:sesuaikan` sesudah
 * `FaqTanpaWib`.
 *
 * Hanya kalimat bawaan yang masih persis sama (`GANTI`) yang diubah; bagian
 * lain jawaban, termasuk yang sudah disunting admin, tidak disentuh. Penanda
 * `Bantuan.faqHeat` dinyalakan setelah langkah ini berjalan (atau saat
 * `faq:awal` memasang tanya-jawab baru), jadi kalimat yang sengaja ditulis
 * admin dengan kata seri tidak diganti lagi.
 */
final class FaqHeat
{
    /**
     * Kalimat bawaan lama (seri) => kalimat bawaan baru (heat).
     *
     * @var array<string, string>
     */
    public const GANTI = [
        'tempat atlet lama di seri, lalu mendapat nomor atlet' => 'tempat atlet lama di heat, lalu mendapat nomor atlet',
        'tertulis di jadwal, daftar seri, dan lembar hasil.'   => 'tertulis di jadwal, daftar heat, dan lembar hasil.',
    ];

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
        if ((bool) setting('Bantuan.faqHeat')) {
            $hasil['dilewati'][] = 'Tanya-jawab dengan kata heat: sudah pernah disesuaikan.';

            return;
        }

        $diganti = [];

        foreach ($db->table('faq')->select('id, pertanyaan, jawaban')->orderBy('id')->get()->getResultArray() as $b) {
            $jawaban = (string) $b['jawaban'];
            $baru    = self::bersihkan($jawaban);

            if ($baru === $jawaban) {
                continue;
            }

            if ($ubah) {
                $db->table('faq')->where('id', (int) $b['id'])->update(['jawaban' => $baru, 'diubah_pada' => $waktu]);
            }

            $diganti[] = trim((string) $b['pertanyaan']);
        }

        if ($ubah) {
            setting('Bantuan.faqHeat', true);
        }

        if ($diganti === []) {
            $hasil['dilewati'][] = 'Tanya-jawab dengan kata heat: tidak ada kalimat bawaan lama yang menyebut seri.';

            return;
        }

        $hasil['diubah'][] = 'Tanya-jawab dengan kata heat: kata seri diganti heat di kalimat bawaan (' . count($diganti) . '): ' . implode(' ', $diganti);
    }
}
