<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Pendaftaran susulan buatan admin (F14-18, K258).
 *
 * - `pendaftaran.susulan`: 1 untuk pendaftaran susulan (langsung Lunas, tanpa
 *   biaya, tidak pernah digabung dengan pendaftaran lain ber-NPSN sama, atlet
 *   selalu mendapat BIB baru tanpa BIB cadangan). Pendaftaran lama tetap 0.
 * - `pendaftaran.dibuat_oleh`: nama admin yang membuat pendaftaran susulan;
 *   kosong untuk pendaftaran lewat wizard.
 *
 * Hanya menambah kolom, jadi aman dipasang di produksi (K139). Kolom ikut
 * paket pindah server (K76) lewat `PaketPendaftaran` dan cadangan lengkap.
 */
class TambahPendaftaranSusulan extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('pendaftaran', [
            'susulan' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'unsigned'   => true,
                'default'    => 0,
                'null'       => false,
                'after'      => 'waktu_lunas',
                'comment'    => '1 = pendaftaran susulan buatan admin (K258)',
            ],
            'dibuat_oleh' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
                'after'      => 'susulan',
                'comment'    => 'Nama admin pembuat pendaftaran susulan',
            ],
        ]);
    }

    public function down(): void
    {
        foreach (['dibuat_oleh', 'susulan'] as $kolom) {
            if ($this->db->fieldExists($kolom, 'pendaftaran')) {
                $this->forge->dropColumn('pendaftaran', $kolom);
            }
        }
    }
}
