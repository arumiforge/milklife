<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Foto lembar juri per heat (F13-02, K223).
 *
 * - `foto_lembar_juri`: satu baris per foto. Juri tetap mengisi lembar
 *   kertas; panel hanya menyimpan fotonya per babak dan seri (heat), boleh
 *   beberapa foto per seri. `seri` 0 = peserta yang belum dibagi ke seri.
 * - `berkas`: jalur relatif di `writable/unggahan/`, misalnya
 *   `lembar-juri/<32 heksa>.jpg` (tidak di folder publik; disajikan
 *   `Admin\JuriController::foto()` dengan pemeriksaan peran). Gambar kecil
 *   untuk daftar memakai nama yang sama berakhiran `_k.jpg`.
 * - `admin_id` dan `nama_pengunggah`: akun yang mengunggah. Tanpa kunci asing
 *   ke `admin`, karena tabel `admin` tidak ikut cadangan (K176 butir 10).
 * - Baris ikut terhapus bila babaknya dihapus (kunci asing); berkasnya
 *   dibersihkan `FotoLembarJuri::bersihkanYatim()`.
 *
 * Hanya menambah tabel, jadi aman dipasang di produksi (K139).
 */
class BuatTabelFotoLembarJuri extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'babak_id'        => ['type' => 'INT', 'unsigned' => true],
            'seri'            => ['type' => 'SMALLINT', 'unsigned' => true, 'default' => 0, 'comment' => 'Nomor seri (heat); 0 = belum dibagi'],
            'berkas'          => ['type' => 'VARCHAR', 'constraint' => 80, 'comment' => 'Jalur relatif di writable/unggahan, misalnya lembar-juri/<heksa>.jpg'],
            'ukuran'          => ['type' => 'INT', 'unsigned' => true, 'default' => 0, 'comment' => 'Bita berkas tersimpan'],
            'lebar'           => ['type' => 'SMALLINT', 'unsigned' => true, 'default' => 0],
            'tinggi'          => ['type' => 'SMALLINT', 'unsigned' => true, 'default' => 0],
            'admin_id'        => ['type' => 'INT', 'unsigned' => true, 'null' => true, 'comment' => 'Akun pengunggah, tanpa kunci asing'],
            'nama_pengunggah' => ['type' => 'VARCHAR', 'constraint' => 100, 'default' => ''],
            'diunggah_pada'   => ['type' => 'DATETIME'],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['babak_id', 'seri']);
        $this->forge->addForeignKey('babak_id', 'babak', 'id', 'RESTRICT', 'CASCADE', 'foto_lembar_juri_babak');
        $this->forge->createTable('foto_lembar_juri', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);
    }

    public function down(): void
    {
        $this->forge->dropTable('foto_lembar_juri', true);
    }
}
