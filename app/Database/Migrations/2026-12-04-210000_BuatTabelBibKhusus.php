<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * BIB khusus (K268): BIB bernama buatan admin untuk permintaan khusus
 * panitia, di luar sistem pendaftaran.
 *
 * - `bib_khusus`: satu baris per BIB. Nomornya melanjutkan nomor terakhir
 *   kelompok umur yang dipilih (setelah atlet dan BIB cadangan) dan
 *   `awalan_nomor_dada.nomor_terakhir` ikut naik, jadi tidak dipakai atlet
 *   lain.
 * - Tidak terhubung ke `pendaftaran` atau `atlet`: tidak ikut biaya, rekap,
 *   heat, hasil, klasemen, daftar ulang, atau halaman Peserta.
 *
 * Hanya menambah tabel, jadi aman dipasang di produksi (K139).
 */
class BuatTabelBibKhusus extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'               => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'kelompok_umur_id' => ['type' => 'INT', 'unsigned' => true],
            'nomor_dada'       => ['type' => 'CHAR', 'constraint' => 4, 'comment' => 'Nomor atlet (BIB) khusus'],
            'nama'             => ['type' => 'VARCHAR', 'constraint' => 100],
            'sekolah'          => ['type' => 'VARCHAR', 'constraint' => 150, 'default' => ''],
            'dibuat_pada'      => ['type' => 'DATETIME'],
            'dibuat_oleh'      => ['type' => 'VARCHAR', 'constraint' => 100, 'default' => ''],
            'diubah_pada'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('nomor_dada', 'bib_khusus_nomor_dada');
        $this->forge->addKey('kelompok_umur_id', false, false, 'bib_khusus_ku');
        $this->forge->addForeignKey('kelompok_umur_id', 'kelompok_umur', 'id', 'RESTRICT', 'RESTRICT', 'bib_khusus_kelompok_umur');
        $this->forge->createTable('bib_khusus', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);
    }

    public function down(): void
    {
        $this->forge->dropTable('bib_khusus', true);
    }
}
