<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Langkah kartu "Tahap berikutnya" di dasbor admin (F16-07, K323): satu baris
 * per langkah yang diatur admin di Pengaturan > Tahap dasbor.
 *
 * - `judul`, `keterangan` (boleh kosong).
 * - `tanggal`: DATE, boleh kosong; langkah Otomatis selesai setelah hari itu lewat.
 * - `tautan`: jalur panel `admin/...`, `NULL` = tanpa tautan.
 * - `pemicu`: kunci pemicu data lama (`TahapBerikutnya::PEMICU`), `NULL` = tanpa pemicu.
 * - `keadaan`: `otomatis`, `selesai`, atau `belum`.
 * - `urutan`: kecil tampil lebih dulu.
 *
 * Hanya menambah tabel, jadi aman dipasang di produksi (K139). Isi awalnya
 * (langkah lama F12-07) ditulis `LangkahDasborModel` saat tabel pertama kali
 * dibaca, supaya tanggalnya dihitung dari Agenda dan Data acara yang ada.
 */
class BuatTabelLangkahDasbor extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'judul'       => ['type' => 'VARCHAR', 'constraint' => 120],
            'keterangan'  => ['type' => 'VARCHAR', 'constraint' => 300, 'default' => ''],
            'tanggal'     => ['type' => 'DATE', 'null' => true],
            'tautan'      => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'pemicu'      => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'keadaan'     => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'otomatis'],
            'urutan'      => ['type' => 'SMALLINT', 'unsigned' => true, 'default' => 0],
            'dibuat_pada' => ['type' => 'DATETIME', 'null' => true],
            'diubah_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey('urutan', false, false, 'langkah_dasbor_urutan');
        $this->forge->createTable('langkah_dasbor', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);
    }

    public function down(): void
    {
        $this->forge->dropTable('langkah_dasbor', true);
    }
}
