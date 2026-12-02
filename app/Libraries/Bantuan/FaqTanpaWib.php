<?php

namespace App\Libraries\Bantuan;

use CodeIgniter\Database\BaseConnection;

/**
 * Tulisan "WIB" dibuang dari kalimat bawaan tanya-jawab yang sudah tersimpan
 * di server (F13-03, K217: jam selalu `07.00` tanpa "WIB"), dijalankan
 * `php spark data:sesuaikan` sesudah `FaqTahap12`.
 *
 * Hanya kalimat bawaan yang masih persis sama (`GANTI`) yang diubah; bagian
 * lain jawaban, termasuk yang sudah disunting admin, tidak disentuh. Aman
 * dijalankan berkali-kali: kalimat yang sudah baru tidak cocok lagi.
 */
final class FaqTanpaWib
{
    /**
     * Kalimat bawaan lama (dengan "WIB") => kalimat bawaan baru.
     *
     * @var array<string, string>
     */
    public const GANTI = [
        'ditutup otomatis **{tutup_pendaftaran}** WIB.'    => 'ditutup otomatis **{tutup_pendaftaran}**.',
        'Pendaftaran ditutup **{tutup_pendaftaran}** WIB.' => 'Pendaftaran ditutup **{tutup_pendaftaran}**.',
        'pukul 14.30–17.00 WIB, **{tanggal_lomba}**'       => 'pukul 14.30–17.00, **{tanggal_lomba}**',
    ];

    /**
     * Jawaban dengan kalimat bawaan lama diganti kalimat baru.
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

        if ($diganti === []) {
            $hasil['dilewati'][] = 'Tanya-jawab tanpa "WIB": tidak ada kalimat bawaan lama yang menyebut WIB.';

            return;
        }

        $hasil['diubah'][] = 'Tanya-jawab tanpa "WIB": tulisan WIB dibuang dari kalimat bawaan (' . count($diganti) . '): ' . implode(' ', $diganti);
    }
}
