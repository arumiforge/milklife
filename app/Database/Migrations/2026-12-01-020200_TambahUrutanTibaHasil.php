<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Hasil lapangan apa adanya (F12-02, K197).
 *
 * - `hasil.urutan_tiba`: urutan kedatangan (finis) yang diisi juri per
 *   seri, misalnya 1 untuk yang pertama tiba. Disimpan dan ditampilkan apa
 *   adanya; sistem tidak menghitungnya.
 * - `hasil.peringkat` kini isian juri, bukan hitungan. Kolom
 *   `peringkat_manual`, `babak.lolos_q`, dan `babak.lolos_q_kecil` dibiarkan
 *   supaya data lama tetap terbaca, tetapi tidak dipakai alur lagi (K196).
 *
 * Hanya menambah kolom (K139). Hasil lama tanpa urutan tiba terbaca sama.
 */
class TambahUrutanTibaHasil extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('hasil', [
            'urutan_tiba' => [
                'type'     => 'SMALLINT',
                'unsigned' => true,
                'null'     => true,
                'after'    => 'peringkat',
                'comment'  => 'Urutan kedatangan isian juri (K197)',
            ],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropColumn('hasil', 'urutan_tiba');
    }
}
