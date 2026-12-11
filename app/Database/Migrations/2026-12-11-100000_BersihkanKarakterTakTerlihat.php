<?php

namespace App\Database\Migrations;

use App\Libraries\Pendaftaran\Pemeriksa\MasukanPeriksa;
use CodeIgniter\Database\Migration;

/**
 * Buang karakter tak terlihat (word joiner U+2060, zero-width space, BOM,
 * soft hyphen, karakter kendali) dari nama yang sudah tersimpan, sekali saat
 * deploy. Nama baru sudah dibersihkan `MasukanPeriksa::rapikanSpasi()`.
 *
 * Gejala: nama atlet yang disalin dari WhatsApp tercetak di Buku Acara
 * dengan kotak di depannya dan sebagian nama terulang
 * ("□ZAHRA NOVIANA PUTRIZAHRA / NOVIANA PUTRI").
 *
 * Hanya baris yang memuat karakter itu yang diubah (saringan REGEXP MySQL 8),
 * dan isinya dirapikan dengan fungsi yang sama dengan isian pendaftaran.
 *
 * `down()` tidak mengubah apa pun: karakter yang dibuang tidak disimpan.
 */
class BersihkanKarakterTakTerlihat extends Migration
{
    /**
     * Kolom nama yang diketik pendaftar atau admin.
     *
     * @var array<string, list<string>>
     */
    public const KOLOM = [
        'atlet'               => ['nama'],
        'atlet_diganti'       => ['nama', 'pengganti_nama'],
        'penanggung_jawab'    => ['nama'],
        'pendaftaran'         => ['nama_sekolah'],
        'sekolah'             => ['nama'],
        'usulan_nama_sekolah' => ['nama_lama', 'nama_usulan', 'nama_disetujui'],
    ];

    public function up(): void
    {
        foreach (self::KOLOM as $tabel => $daftar) {
            foreach ($daftar as $kolom) {
                $baris = $this->db->table($tabel)
                    ->select('id, ' . $kolom)
                    ->where($kolom . " REGEXP '[[:cntrl:]]|\\\\p{Cf}'", null, false)
                    ->get()->getResultArray();

                foreach ($baris as $b) {
                    $bersih = MasukanPeriksa::rapikanSpasi((string) $b[$kolom]);

                    if ($bersih !== $b[$kolom]) {
                        $this->db->table($tabel)->where('id', $b['id'])->update([$kolom => $bersih]);
                    }
                }
            }
        }
    }

    public function down(): void
    {
        // Sengaja kosong: lihat keterangan kelas.
    }
}
