<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Kode acak berpola per babak (F17-03, K332).
 *
 * - `babak.kode_acak`: kode pembagian terakhir yang dibaca admin, misalnya
 *   `112-2` (kode acara, tanda minus, nomor acakan). `babak.benih` tetap
 *   menyimpan angka yang dipakai pengacak, diturunkan dari kode ini.
 *   Kosong = belum dibagi, atau dibagi sebelum ada kode berpola (tampil
 *   angka `benih` lama).
 */
class TambahKodeAcakBabak extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('babak', [
            'kode_acak' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
                'default'    => null,
                'after'      => 'benih',
                'comment'    => 'Kode acak pembagian terakhir, misalnya 112-2; kosong = belum ada',
            ],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropColumn('babak', ['kode_acak']);
    }
}
