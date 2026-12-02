<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tabel `teks_berjalan`: butir teks berjalan satu baris di atas halaman
 * publik (F12-06, K202), dikelola admin di Pengaturan > Teks berjalan.
 *
 * - `teks`: satu baris, paling panjang 200 huruf.
 * - `tautan`: alamat di web ini (`/jadwal`) atau alamat `https://`; `NULL` = tanpa tautan.
 * - `urutan`: kecil tampil lebih dulu; `aktif` 0 = disembunyikan.
 *
 * Hanya menambah tabel; sakelar tampilnya `TeksBerjalan.tampil` (bawaan mati).
 */
class BuatTabelTeksBerjalan extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'teks' => [
                'type'       => 'VARCHAR',
                'constraint' => 200,
            ],
            'tautan' => [
                'type'       => 'VARCHAR',
                'constraint' => 500,
                'null'       => true,
            ],
            'urutan' => [
                'type'     => 'SMALLINT',
                'unsigned' => true,
                'default'  => 0,
            ],
            'aktif' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'unsigned'   => true,
                'default'    => 1,
            ],
            'dibuat_pada' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'diubah_pada' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey('urutan');
        $this->forge->createTable('teks_berjalan', false, [
            'ENGINE'          => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
            'COLLATE'         => 'utf8mb4_unicode_ci',
        ]);
    }

    public function down(): void
    {
        $this->forge->dropTable('teks_berjalan', true);
    }
}
