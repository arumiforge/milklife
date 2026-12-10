<?php

namespace App\Database\Migrations;

use App\Libraries\Hasil\DataTabelSkor;
use App\Libraries\Hasil\JenisHasil;
use App\Libraries\Hasil\Percobaan;
use App\Libraries\Hasil\TabelSkor;
use CodeIgniter\Database\Migration;

/**
 * Banyak percobaan komponen Trilomba jarak dari 2 menjadi 3 (F17-48, K376
 * butir 3), sekali saat deploy.
 *
 * Komponen Trilomba jarak = nomor multi-lomba yang memakai tepat satu
 * komponen berjenis jarak (`Percobaan::komponenJarak()`): komponennya dibaca
 * dari tabel skor nomor itu dan saringan `komponen_skor`, seperti
 * `DataTabelSkor::komponenNomor()`. Hanya yang tersimpan 2 yang diubah;
 * angka lain dan kolom kosong (bawaan 3) tidak disentuh.
 *
 * `down()` tidak mengubah apa pun: nomor yang dulu 2 tidak bisa dibedakan
 * dari yang sengaja diisi 3 setelah deploy.
 */
class UbahPercobaanTrilomba extends Migration
{
    public function up(): void
    {
        $tabel = [];

        foreach ($this->db->table('tabel_skor')->select('id, komponen')->get()->getResultArray() as $t) {
            $tabel[(int) $t['id']] = TabelSkor::bacaKomponen($t['komponen']);
        }

        $ubah = [];

        foreach ($this->db->table('nomor_lomba')->select('id, tabel_skor_id, komponen_skor')->where('jenis_hasil', JenisHasil::MULTI)->where('jumlah_percobaan', 2)->get()->getResultArray() as $n) {
            $komponen = $n['tabel_skor_id'] === null ? [] : DataTabelSkor::pilihKomponen($tabel[(int) $n['tabel_skor_id']] ?? [], $n['komponen_skor']);

            if (Percobaan::komponenJarak(['jenis_hasil' => JenisHasil::MULTI, 'komponen' => $komponen]) !== null) {
                $ubah[] = (int) $n['id'];
            }
        }

        if ($ubah !== []) {
            $this->db->table('nomor_lomba')->whereIn('id', $ubah)->update(['jumlah_percobaan' => Percobaan::BAWAAN_TRILOMBA]);
        }
    }

    public function down(): void
    {
        // Sengaja kosong: lihat keterangan kelas.
    }
}
