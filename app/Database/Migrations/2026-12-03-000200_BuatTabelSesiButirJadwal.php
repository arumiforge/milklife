<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Sesi lomba bebas per hari dan butir jadwal UPP, ISHOMA, dan komponen
 * Trilomba (F13-04, K219, K220, K221).
 *
 * - Tabel `sesi_lomba`: satu baris satu sesi di satu hari (tanggal,
 *   keterangan bebas seperti Pagi atau Sore, jam mulai). Jumlahnya bebas per
 *   hari; nomor Sesi 1, 2, 3 … tidak disimpan, tetapi dihitung dari urutan
 *   tanggal lalu jam mulai (`Hasil\SesiLomba::semua()`), jadi selalu
 *   berurutan lintas hari.
 * - Tabel `butir_jadwal`: baris jadwal yang bukan babak.
 *   - `upp`: upacara penyerahan piala, berisi daftar bebas id nomor lomba
 *     (`nomor`, JSON, dari hari mana pun) dan teks bebas (`teks`, misalnya
 *     "Juara Umum KU10,12,15,18").
 *   - `ishoma`: istirahat, salat, makan; jam boleh kosong.
 *   - `komponen`: satu komponen Trilomba (`komponen`, misalnya "60 m") milik
 *     babak Final Trilomba (`babak_id`) dengan nomor acara dan jam sendiri.
 *     Ikut terhapus bila babaknya dihapus.
 *
 * Pengaturan lama dua sesi untuk semua hari (`SesiLomba.*`, K209) tidak
 * dipindah; nilainya tidak dipakai lagi. UPP otomatis K209 diganti butir UPP.
 *
 * Hanya menambah tabel, jadi aman dipasang di produksi (K139). Kedua tabel
 * ikut cadangan lengkap (`Cadangan\CadanganLengkap`) dengan sendirinya.
 */
class BuatTabelSesiButirJadwal extends Migration
{
    public function up(): void
    {
        $tabel = ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'];

        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'tanggal' => [
                'type' => 'DATE',
            ],
            'keterangan' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'default'    => '',
                'comment'    => 'Misalnya Pagi atau Sore',
            ],
            'jam_mulai' => [
                'type' => 'TIME',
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
        $this->forge->addUniqueKey(['tanggal', 'jam_mulai'], 'sesi_lomba_tanggal_jam');
        $this->forge->createTable('sesi_lomba', false, $tabel);

        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'jenis' => [
                'type'       => 'ENUM',
                'constraint' => ['upp', 'ishoma', 'komponen'],
            ],
            'tanggal' => [
                'type' => 'DATE',
            ],
            'jam' => [
                'type' => 'TIME',
                'null' => true,
            ],
            'nomor_acara' => [
                'type'     => 'SMALLINT',
                'unsigned' => true,
                'null'     => true,
                'comment'  => 'Hanya komponen Trilomba',
            ],
            'babak_id' => [
                'type'     => 'INT',
                'unsigned' => true,
                'null'     => true,
                'comment'  => 'Babak Trilomba pemilik komponen',
            ],
            'komponen' => [
                'type'       => 'VARCHAR',
                'constraint' => 60,
                'null'       => true,
                'comment'    => 'Nama komponen, misalnya 60 m',
            ],
            'teks' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'nomor' => [
                'type'    => 'TEXT',
                'null'    => true,
                'comment' => 'UPP: JSON daftar id nomor lomba',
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
        $this->forge->addKey(['tanggal', 'jam']);
        $this->forge->addForeignKey('babak_id', 'babak', 'id', 'RESTRICT', 'CASCADE', 'butir_jadwal_babak');
        $this->forge->createTable('butir_jadwal', false, $tabel);
    }

    public function down(): void
    {
        $this->forge->dropTable('butir_jadwal', true);
        $this->forge->dropTable('sesi_lomba', true);
    }
}
