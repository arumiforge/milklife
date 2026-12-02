<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Daftar ulang seperti daftar hadir (F12-01, K195, K129).
 *
 * Kolom baru di `atlet` (verifikasi ulang peserta saat ofisial mengambil BIB):
 * - `ikut`: kosong = belum diverifikasi, 1 = Ikut, 0 = Tidak ikut. Atlet
 *   Tidak ikut keluar dari pembagian heat dan daftar peserta
 *   (`HariLomba\AtletIkut`), datanya tetap.
 * - `ikut_pada`, `ikut_oleh`: waktu dan nama admin yang memverifikasi.
 *
 * Tanda hadir lama (`hadir_pada`, F8-03) tetap dipakai sebagai "Ikut" untuk
 * peringatan batas peserta (K176) dan "Hanya yang sudah hadir" di Seri:
 * Ikut mengisi `hadir_pada`, Tidak ikut dan batal mengosongkannya. Atlet
 * yang sudah ditandai hadir sebelum migrasi ini dibaca sebagai Ikut.
 *
 * Tabel baru `daftar_ulang`: satu baris per pendaftaran saat ofisial hadir
 * dan BIB diambil (waktu, petugas, nama pengambil boleh kosong, catatan).
 * Baris ikut terhapus bersama pendaftarannya dan pindah saat digabung (K109).
 */
class TambahDaftarUlangHadir extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('atlet', [
            'ikut' => [
                'type'       => 'TINYINT',
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'hadir_oleh',
                'comment'    => 'Verifikasi daftar ulang: kosong = belum, 1 = Ikut, 0 = Tidak ikut',
            ],
            'ikut_pada' => [
                'type'    => 'DATETIME',
                'null'    => true,
                'after'   => 'ikut',
                'comment' => 'Waktu verifikasi Ikut atau Tidak ikut',
            ],
            'ikut_oleh' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
                'after'      => 'ikut_pada',
                'comment'    => 'Nama admin yang memverifikasi',
            ],
        ]);

        // Tanda hadir lama dibaca sebagai Ikut.
        $this->db->query('UPDATE ' . $this->db->prefixTable('atlet') . ' SET ikut = 1, ikut_pada = hadir_pada, ikut_oleh = hadir_oleh WHERE hadir_pada IS NOT NULL');

        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'pendaftaran_id' => [
                'type'     => 'INT',
                'unsigned' => true,
            ],
            'bib_diambil_pada' => [
                'type'    => 'DATETIME',
                'comment' => 'Waktu ofisial hadir dan BIB diambil',
            ],
            'petugas' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'comment'    => 'Nama admin yang mencatat',
            ],
            'nama_pengambil' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
                'comment'    => 'Nama ofisial yang mengambil BIB; boleh kosong',
            ],
            'catatan' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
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
        $this->forge->addUniqueKey('pendaftaran_id', 'daftar_ulang_pendaftaran_unik');
        $this->forge->addForeignKey('pendaftaran_id', 'pendaftaran', 'id', 'CASCADE', 'CASCADE', 'daftar_ulang_pendaftaran');

        $this->forge->createTable('daftar_ulang', false, [
            'ENGINE'  => 'InnoDB',
            'CHARSET' => 'utf8mb4',
            'COLLATE' => 'utf8mb4_unicode_ci',
        ]);
    }

    public function down(): void
    {
        $this->forge->dropTable('daftar_ulang', true);

        if ($this->db->fieldExists('ikut', 'atlet')) {
            $this->forge->dropColumn('atlet', ['ikut', 'ikut_pada', 'ikut_oleh']);
        }
    }
}
