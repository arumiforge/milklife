<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Format Lompat Tinggi per nomor (F17-49, K377).
 *
 * - `nomor_lomba.jumlah_ketinggian`: banyak kolom ketinggian di lembar wasit
 *   dan laporan (3–10); kosong = 8.
 * - `nomor_lomba.percobaan_ketinggian`: banyak percobaan tiap ketinggian
 *   (1–5); kosong = 3.
 *
 * Hanya menambah kolom. Nomor selain Lompat Tinggi membiarkan keduanya kosong.
 */
class TambahAturanLompatTinggi extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('nomor_lomba', [
            'jumlah_ketinggian' => [
                'type'     => 'TINYINT',
                'unsigned' => true,
                'null'     => true,
                'after'    => 'jumlah_percobaan',
                'comment'  => 'Banyak ketinggian Lompat Tinggi; kosong = 8',
            ],
            'percobaan_ketinggian' => [
                'type'     => 'TINYINT',
                'unsigned' => true,
                'null'     => true,
                'after'    => 'jumlah_ketinggian',
                'comment'  => 'Percobaan tiap ketinggian Lompat Tinggi; kosong = 3',
            ],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropColumn('nomor_lomba', ['jumlah_ketinggian', 'percobaan_ketinggian']);
    }
}
