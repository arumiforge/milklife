<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Notifikasi web push (F12-05, K201).
 *
 * - `langganan_notifikasi`: satu baris per peramban yang mengizinkan
 *   notifikasi. `sidik` (SHA-256 alamat langganan) unik, karena alamatnya
 *   bisa lebih panjang dari batas indeks MySQL. `perangkat` berisi nama
 *   peramban dan sistem singkat untuk panel, bukan user agent lengkap.
 *   `dipakai_pada` = kiriman terakhir yang diterima layanan push. Tabel ini
 *   tidak ikut cadangan panel dan tidak diubah impor
 *   (`CadanganLengkap::TABEL_DILEWATI`): langganan terikat pada kunci VAPID
 *   server ini.
 * - `notifikasi_terkirim`: riwayat kiriman panitia dengan jumlah terkirim,
 *   gagal, langganan kedaluwarsa yang dihapus, dan yang belum sempat
 *   dikirimi karena batas waktu.
 *
 * Hanya menambah tabel.
 */
class BuatTabelNotifikasi extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'sidik' => [
                'type'       => 'CHAR',
                'constraint' => 64,
                'comment'    => 'SHA-256 heksa dari endpoint',
            ],
            'endpoint' => [
                'type'       => 'VARCHAR',
                'constraint' => 1000,
            ],
            'p256dh' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
            ],
            'auth' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
            ],
            'perangkat' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'default'    => '',
            ],
            'dibuat_pada' => [
                'type' => 'DATETIME',
            ],
            'dipakai_pada' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('sidik');
        $this->forge->createTable('langganan_notifikasi', true);

        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'judul' => [
                'type'       => 'VARCHAR',
                'constraint' => 60,
            ],
            'isi' => [
                'type'       => 'VARCHAR',
                'constraint' => 180,
            ],
            'tautan' => [
                'type'       => 'VARCHAR',
                'constraint' => 500,
                'null'       => true,
            ],
            'admin_id' => [
                'type'     => 'INT',
                'unsigned' => true,
                'null'     => true,
            ],
            'nama_admin' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'jumlah_terkirim' => [
                'type'     => 'INT',
                'unsigned' => true,
                'default'  => 0,
            ],
            'jumlah_gagal' => [
                'type'     => 'INT',
                'unsigned' => true,
                'default'  => 0,
            ],
            'jumlah_dihapus' => [
                'type'     => 'INT',
                'unsigned' => true,
                'default'  => 0,
                'comment'  => 'Langganan kedaluwarsa (404/410) yang dihapus',
            ],
            'jumlah_lewat' => [
                'type'     => 'INT',
                'unsigned' => true,
                'default'  => 0,
                'comment'  => 'Belum sempat dikirimi karena batas waktu',
            ],
            'dikirim_pada' => [
                'type' => 'DATETIME',
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('dikirim_pada');
        $this->forge->createTable('notifikasi_terkirim', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('notifikasi_terkirim', true);
        $this->forge->dropTable('langganan_notifikasi', true);
    }
}
