<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tanding ulang Lompat Tinggi (K400): `hasil.tanding_ulang` menyimpan urutan
 * hasil tanding ulang (1 = terbaik) bagi atlet yang hitung mundurnya sama di
 * peringkat 1–3. Kosong untuk semua hasil lain.
 *
 * Hanya menambah kolom.
 */
class TambahTandingUlang extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('hasil', [
            'tanding_ulang' => [
                'type'     => 'TINYINT',
                'unsigned' => true,
                'null'     => true,
                'after'    => 'ketinggian',
                'comment'  => 'Urutan tanding ulang Lompat Tinggi, 1 = terbaik',
            ],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropColumn('hasil', 'tanding_ulang');
    }
}
