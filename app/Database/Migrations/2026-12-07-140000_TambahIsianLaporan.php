<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Isian untuk laporan Buku Hasil (F15-14, K274 butir 3).
 *
 * - `babak.angin_seri`: angin per heat, JSON nomor heat => teks, misalnya
 *   `{"1":"+1.2","2":"NWI"}` (`Angin`).
 * - `babak.ketinggian`: daftar ketinggian Lompat Tinggi dalam sentimeter,
 *   naik, JSON misalnya `[110,115,120]` (`LompatTinggi`).
 * - `hasil.angin_percobaan`: angin tiap lompatan Lompat Jauh, sejajar
 *   `hasil.percobaan`, JSON misalnya `["+0.4",null,"-0.7"]`.
 * - `hasil.ketinggian`: tanda O/X/P per ketinggian Lompat Tinggi, JSON
 *   sentimeter => tanda, misalnya `{"110":"O","115":"XO"}`.
 *
 * Semua boleh kosong (tidak wajib); hanya menambah kolom.
 */
class TambahIsianLaporan extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('babak', [
            'angin_seri' => [
                'type'    => 'TEXT',
                'null'    => true,
                'after'   => 'seri_dikunci_pada',
                'comment' => 'Angin per heat (JSON heat => teks), F15-14',
            ],
            'ketinggian' => [
                'type'    => 'TEXT',
                'null'    => true,
                'after'   => 'angin_seri',
                'comment' => 'Daftar ketinggian Lompat Tinggi dalam cm (JSON), F15-14',
            ],
        ]);

        $this->forge->addColumn('hasil', [
            'angin_percobaan' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
                'after'      => 'percobaan',
                'comment'    => 'Angin tiap lompatan sejajar percobaan (JSON), F15-14',
            ],
            'ketinggian' => [
                'type'    => 'TEXT',
                'null'    => true,
                'after'   => 'seperseribu',
                'comment' => 'Tanda O/X/P per ketinggian Lompat Tinggi (JSON cm => tanda), F15-14',
            ],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropColumn('hasil', ['angin_percobaan', 'ketinggian']);
        $this->forge->dropColumn('babak', ['angin_seri', 'ketinggian']);
    }
}
