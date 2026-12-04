<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Album foto Galeri yang diunggah admin (F15-01, K267).
 *
 * - `galeri.jenis`: `tautan` (album lama ke Instagram atau Google Drive, F9-06)
 *   atau `foto` (foto diunggah ke web). Album lama tetap `tautan`.
 * - `galeri.slug`: alamat album foto `/galeri/<slug>`; `NULL` untuk album tautan.
 * - `galeri.sampul_foto`: `galeri_foto.id` pilihan admin untuk sampul album
 *   foto; `NULL` = foto pertama yang tampil.
 * - Tabel `galeri_foto`: satu baris per foto. `penyimpanan` `r2` (bucket
 *   Cloudflare R2 bertautan domain publik) atau `lokal` (`public/unggahan/galeri/`).
 *   `kunci` = awal nama objek; berkasnya `<kunci>-besar.webp` dan
 *   `<kunci>-kecil.webp`.
 * - Tabel `galeri_r2`: satu baris pengaturan bucket galeri (nama bucket,
 *   domain publik, folder). Kunci akses memakai `salinan_r2` (Pengaturan >
 *   Cadangan). Tidak ikut cadangan panel, sama seperti `salinan_r2` (K187).
 *
 * Hanya menambah kolom dan tabel, jadi aman dipasang di produksi (K139).
 */
class TambahAlbumFotoGaleri extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('galeri', [
            'jenis' => [
                'type'       => 'VARCHAR',
                'constraint' => 10,
                'default'    => 'tautan',
                'null'       => false,
                'after'      => 'id',
                'comment'    => 'tautan = album luar, foto = foto diunggah ke web (K267)',
            ],
            'slug' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
                'null'       => true,
                'after'      => 'judul',
                'comment'    => 'Alamat /galeri/<slug> album foto',
            ],
            'sampul_foto' => [
                'type'     => 'INT',
                'unsigned' => true,
                'null'     => true,
                'after'    => 'sampul',
                'comment'  => 'galeri_foto.id sampul album foto; NULL = foto pertama',
            ],
        ]);
        $this->db->query('CREATE UNIQUE INDEX galeri_slug ON ' . $this->db->prefixTable('galeri') . ' (slug)');

        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'galeri_id' => [
                'type'     => 'INT',
                'unsigned' => true,
            ],
            'penyimpanan' => [
                'type'       => 'VARCHAR',
                'constraint' => 10,
                'comment'    => 'r2 atau lokal',
            ],
            'kunci' => [
                'type'       => 'VARCHAR',
                'constraint' => 200,
                'comment'    => 'Awal nama objek; berkas <kunci>-besar.webp dan <kunci>-kecil.webp',
            ],
            'nama_asli' => [
                'type'       => 'VARCHAR',
                'constraint' => 200,
                'default'    => '',
            ],
            'lebar' => [
                'type'     => 'SMALLINT',
                'unsigned' => true,
            ],
            'tinggi' => [
                'type'     => 'SMALLINT',
                'unsigned' => true,
            ],
            'ukuran' => [
                'type'     => 'INT',
                'unsigned' => true,
                'default'  => 0,
                'comment'  => 'Bita berkas besar',
            ],
            'keterangan' => [
                'type'       => 'VARCHAR',
                'constraint' => 500,
                'default'    => '',
            ],
            'urutan' => [
                'type'     => 'INT',
                'unsigned' => true,
                'default'  => 0,
            ],
            'aktif' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'unsigned'   => true,
                'default'    => 1,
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
        $this->forge->addKey(['galeri_id', 'urutan']);
        $this->forge->createTable('galeri_foto', false, [
            'ENGINE'          => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
            'COLLATE'         => 'utf8mb4_unicode_ci',
        ]);

        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'bucket' => [
                'type'       => 'VARCHAR',
                'constraint' => 63,
            ],
            'domain' => [
                'type'       => 'VARCHAR',
                'constraint' => 253,
                'comment'    => 'Domain publik bucket, tanpa https://',
            ],
            'folder' => [
                'type'       => 'VARCHAR',
                'constraint' => 63,
            ],
            'diubah_pada' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->createTable('galeri_r2', false, [
            'ENGINE'          => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
            'COLLATE'         => 'utf8mb4_unicode_ci',
        ]);
    }

    public function down(): void
    {
        $this->forge->dropTable('galeri_r2', true);
        $this->forge->dropTable('galeri_foto', true);

        if ($this->db->fieldExists('slug', 'galeri')) {
            $this->db->query('DROP INDEX galeri_slug ON ' . $this->db->prefixTable('galeri'));
        }

        foreach (['sampul_foto', 'slug', 'jenis'] as $kolom) {
            if ($this->db->fieldExists($kolom, 'galeri')) {
                $this->forge->dropColumn('galeri', $kolom);
            }
        }
    }
}
