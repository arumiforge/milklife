<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Cara start per nomor (F15-09, K272).
 *
 * - `nomor_lomba.cara_start`: `lintasan` (heat dan lintasan), `bersama`
 *   (start bersama, satu daftar atau beberapa kelompok tanpa lintasan), atau
 *   `lapangan` (satu daftar urutan tampil). Kosong = belum diatur: nomor itu
 *   tidak bisa dibagi sampai admin memilih cara start di Pengaturan > Nomor
 *   lomba. Tidak ada tebakan dari nama nomor (K272 butir 2).
 *
 * Hanya menambah kolom; pembagian heat yang sudah ada tidak diubah.
 */
class TambahCaraStartNomor extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('nomor_lomba', [
            'cara_start' => [
                'type'       => 'VARCHAR',
                'constraint' => 10,
                'null'       => true,
                'default'    => null,
                'after'      => 'komponen_skor',
                'comment'    => 'Cara start: lintasan, bersama, atau lapangan; kosong = belum diatur',
            ],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropColumn('nomor_lomba', ['cara_start']);
    }
}
