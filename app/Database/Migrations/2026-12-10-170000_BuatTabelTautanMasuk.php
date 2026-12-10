<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tautan masuk panel (K383): tautan sekali klik buatan admin untuk satu akun
 * (admin, juri, atau wasit), tanpa mengetik nama pengguna dan kata sandi.
 *
 * - Token tidak disimpan, hanya hash SHA-256-nya (`token_hash`); tautannya
 *   hanya tampil sekali saat dibuat.
 * - `sidik`: sidik kata sandi akun saat tautan dibuat (`SesiAdmin::sidik()`);
 *   mengganti kata sandi akun membatalkan tautannya, sama seperti sesi (K67).
 * - Akun dihapus = tautannya ikut terhapus (kunci asing berantai).
 * - Tidak ikut cadangan lengkap, sama dengan tabel `admin`
 *   (`CadanganLengkap::TABEL_DILEWATI`).
 *
 * Hanya menambah tabel, jadi aman dipasang di produksi (K139).
 */
class BuatTabelTautanMasuk extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'admin_id'       => ['type' => 'INT', 'unsigned' => true, 'comment' => 'Akun yang dimasuki lewat tautan ini'],
            'token_hash'     => ['type' => 'CHAR', 'constraint' => 64, 'comment' => 'SHA-256 token; token sendiri tidak disimpan'],
            'sidik'          => ['type' => 'CHAR', 'constraint' => 16, 'comment' => 'Sidik kata sandi akun saat dibuat'],
            'sekali_pakai'   => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 1],
            'berlaku_sampai' => ['type' => 'DATETIME'],
            'dibuat_pada'    => ['type' => 'DATETIME'],
            'dibuat_oleh_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'dibuat_oleh'    => ['type' => 'VARCHAR', 'constraint' => 100, 'default' => ''],
            'jumlah_pakai'   => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'dipakai_pada'   => ['type' => 'DATETIME', 'null' => true, 'comment' => 'Terakhir dipakai'],
            'ip_terakhir'    => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'dicabut_pada'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('token_hash', 'tautan_masuk_token');
        $this->forge->addKey('admin_id', false, false, 'tautan_masuk_admin');
        $this->forge->addForeignKey('admin_id', 'admin', 'id', 'CASCADE', 'CASCADE', 'tautan_masuk_akun');
        $this->forge->createTable('tautan_masuk', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);
    }

    public function down(): void
    {
        $this->forge->dropTable('tautan_masuk', true);
    }
}
