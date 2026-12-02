<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Jam mulai per seri (heat) dari Excel jadwal panitia (F12-11, K208).
 *
 * - `babak.jam_seri`: JSON nomor seri => jam mulai, misalnya
 *   `{"1":"07:00","2":"07:05"}`. Kosong = semua seri mengikuti jam mulai
 *   babak. Jam mulai babak (`jam_mulai`) tetap menjadi jam seri paling awal,
 *   jadi urutan jadwal, sesi, dan videotron tidak berubah.
 *
 * Hanya menambah kolom, jadi aman dipasang di produksi (K139). Kolom ikut
 * paket pindah server (K76) lewat `PaketPendaftaran` dan cadangan lengkap.
 */
class TambahJamSeriBabak extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('babak', [
            'jam_seri' => [
                'type'    => 'TEXT',
                'null'    => true,
                'after'   => 'jam_mulai',
                'comment' => 'JSON nomor seri => jam mulai (HH:MM); kosong = ikut jam mulai babak',
            ],
        ]);
    }

    public function down(): void
    {
        if ($this->db->fieldExists('jam_seri', 'babak')) {
            $this->forge->dropColumn('babak', 'jam_seri');
        }
    }
}
