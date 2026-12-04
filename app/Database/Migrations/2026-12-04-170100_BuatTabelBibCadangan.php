<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * BIB cadangan per kelompok umur (F14-17, K256).
 *
 * - `bib_cadangan`: satu baris per nomor atlet (BIB) yang dipesan admin
 *   sebagai cadangan. Nomornya melanjutkan nomor terakhir KU itu dan
 *   `awalan_nomor_dada.nomor_terakhir` ikut naik, jadi tidak dipakai atlet lain.
 * - `dipakai_pada` kosong = belum dipakai. Saat atlet pengganti atau atlet
 *   yang baru Lunas memakai nomor ini, `atlet_id` dan `dipakai_pada` diisi
 *   (`StatusPembayaran::beriNomorDada()`).
 * - `atlet_id` menjadi kosong bila atletnya dihapus (misalnya diganti lagi),
 *   tetapi `dipakai_pada` tetap: nomor yang sudah dipakai tidak dipakai
 *   ulang (K11). Siapa pemakainya dibaca dari `atlet.nomor_dada` atau
 *   `atlet_diganti.nomor_dada`.
 *
 * Hanya menambah tabel, jadi aman dipasang di produksi (K139).
 */
class BuatTabelBibCadangan extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'               => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'kelompok_umur_id' => ['type' => 'INT', 'unsigned' => true],
            'nomor_dada'       => ['type' => 'CHAR', 'constraint' => 4, 'comment' => 'Nomor atlet (BIB) cadangan'],
            'atlet_id'         => ['type' => 'INT', 'unsigned' => true, 'null' => true, 'comment' => 'Atlet pemakai; kosong bila belum dipakai atau atletnya dihapus'],
            'dipakai_pada'     => ['type' => 'DATETIME', 'null' => true, 'comment' => 'Kosong = belum dipakai'],
            'dibuat_pada'      => ['type' => 'DATETIME'],
            'dibuat_oleh'      => ['type' => 'VARCHAR', 'constraint' => 100, 'default' => ''],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('nomor_dada', 'bib_cadangan_nomor_dada');
        $this->forge->addKey(['kelompok_umur_id', 'dipakai_pada'], false, false, 'bib_cadangan_ku_dipakai');
        $this->forge->addForeignKey('kelompok_umur_id', 'kelompok_umur', 'id', 'RESTRICT', 'RESTRICT', 'bib_cadangan_kelompok_umur');
        $this->forge->addForeignKey('atlet_id', 'atlet', 'id', 'RESTRICT', 'SET NULL', 'bib_cadangan_atlet');
        $this->forge->createTable('bib_cadangan', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);
    }

    public function down(): void
    {
        $this->forge->dropTable('bib_cadangan', true);
    }
}
