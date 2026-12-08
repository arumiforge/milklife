<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Sponsor acara (F15-40): satu baris per sponsor untuk bagian "Didukung oleh"
 * di atas kaki semua halaman publik.
 *
 * - `nama`: nama sponsor, juga teks alternatif logonya.
 * - `logo`: jalur unggahan `unggahan/sponsor/<acak>.<png|jpg|webp|svg>`.
 * - `tautan`: alamat situs sponsor (`https://`), `NULL` = tanpa tautan.
 * - `urutan`: kecil tampil lebih dulu; `tampil` 0 = disembunyikan.
 *
 * Hanya menambah tabel, jadi aman dipasang di produksi (K139). Logo merek
 * diunggah admin di Pengaturan > Sponsor; repo tidak membawa logo sponsor.
 */
class BuatTabelSponsor extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'nama'        => ['type' => 'VARCHAR', 'constraint' => 100],
            'logo'        => ['type' => 'VARCHAR', 'constraint' => 255, 'default' => ''],
            'tautan'      => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'urutan'      => ['type' => 'SMALLINT', 'unsigned' => true, 'default' => 0],
            'tampil'      => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 1],
            'dibuat_pada' => ['type' => 'DATETIME', 'null' => true],
            'diubah_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['tampil', 'urutan'], false, false, 'sponsor_tampil_urutan');
        $this->forge->createTable('sponsor', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);
    }

    public function down(): void
    {
        $this->forge->dropTable('sponsor', true);
    }
}
