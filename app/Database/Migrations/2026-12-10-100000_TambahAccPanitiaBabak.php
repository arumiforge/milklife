<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * ACC panitia hasil babak untuk videotron (F17-42, K368).
 *
 * - `babak.acc_panitia_pada`: waktu panitia menyetujui hasil babak untuk
 *   videotron sebelum nomornya terbit. Kosong = belum di-ACC. Hasil nomor
 *   yang sudah terbit selalu dianggap ACC tanpa mengisi kolom ini.
 */
class TambahAccPanitiaBabak extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('babak', [
            'acc_panitia_pada' => [
                'type'    => 'DATETIME',
                'null'    => true,
                'default' => null,
                'after'   => 'ketinggian',
                'comment' => 'Waktu ACC panitia hasil babak untuk videotron; kosong = belum',
            ],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropColumn('babak', ['acc_panitia_pada']);
    }
}
