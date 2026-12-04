<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tabel asisten "Sobat MilkLife" (F14-16, K255).
 *
 * - `asisten_riwayat`: pertanyaan (NISN dan nomor WA sudah disamarkan),
 *   jawaban, mode (`ai` atau `arahan`), tautan (JSON jalur relatif), token,
 *   dan waktu. Tanpa alamat IP, agen pengguna, atau sesi. Baris lebih dari
 *   30 hari dihapus otomatis saat ada tulisan baru (`RiwayatAsisten`).
 * - `asisten_pemakaian`: satu baris per tanggal (pesan, pesan AI, token)
 *   supaya batas pemakaian tetap benar setelah riwayat dihapus.
 *
 * Hanya menambah tabel; sakelarnya `Asisten.tampil` (bawaan mati).
 */
class BuatTabelAsisten extends Migration
{
    private const PILIHAN = [
        'ENGINE'          => 'InnoDB',
        'DEFAULT CHARSET' => 'utf8mb4',
        'COLLATE'         => 'utf8mb4_unicode_ci',
    ];

    public function up(): void
    {
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'pertanyaan'        => ['type' => 'VARCHAR', 'constraint' => 1000],
            'pertanyaan_normal' => ['type' => 'VARCHAR', 'constraint' => 255, 'default' => ''],
            'jawaban'           => ['type' => 'TEXT'],
            'mode'              => ['type' => 'VARCHAR', 'constraint' => 10],
            'tautan'            => ['type' => 'TEXT', 'null' => true],
            'token'             => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'dibuat_pada'       => ['type' => 'DATETIME'],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey('dibuat_pada');
        $this->forge->addKey('pertanyaan_normal');
        $this->forge->createTable('asisten_riwayat', false, self::PILIHAN);

        $this->forge->addField([
            'tanggal'  => ['type' => 'DATE'],
            'pesan'    => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'pesan_ai' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'token'    => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 0],
        ]);
        $this->forge->addPrimaryKey('tanggal');
        $this->forge->createTable('asisten_pemakaian', false, self::PILIHAN);
    }

    public function down(): void
    {
        $this->forge->dropTable('asisten_pemakaian', true);
        $this->forge->dropTable('asisten_riwayat', true);
    }
}
