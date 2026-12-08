<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Nomor komponen hasil gabungan (F17-01, K330).
 *
 * - `nomor_lomba.gabung_ke`: id nomor gabungan (misalnya "Trilomba" Putra
 *   KU 12) bila nomor ini satu komponennya (misalnya "Trilomba - Lompat
 *   Jauh" Putra KU 12). Kosong = nomor biasa. Nomor komponen tidak memberi
 *   juara di klasemen; juaranya dari nomor gabungan.
 *
 * Tanpa kunci asing supaya pulih cadangan tidak bergantung urutan baris;
 * id yang tidak ada lagi dianggap kosong.
 */
class TambahGabungNomor extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('nomor_lomba', [
            'gabung_ke' => [
                'type'       => 'INT',
                'unsigned'   => true,
                'null'       => true,
                'default'    => null,
                'after'      => 'cara_start',
                'comment'    => 'Id nomor gabungan bila nomor ini komponennya; kosong = nomor biasa',
            ],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropColumn('nomor_lomba', ['gabung_ke']);
    }
}
