<?php

namespace App\Database\Migrations;

use App\Libraries\Pendaftaran\Pemeriksa\MasukanPeriksa;
use CodeIgniter\Database\Migration;

/**
 * Buang emoji dan simbol gambar (😍 ❤️ 👍🏽 🇮🇩 ★) dari nama yang sudah
 * tersimpan, sekali saat deploy (K401). Nama baru sudah dibersihkan
 * `MasukanPeriksa::rapikanSpasi()`.
 *
 * Gejala sama dengan K399: Courier New tidak punya huruf emoji, sehingga
 * mPDF mencetak kotak dan mengulang sebagian nama di Buku Acara.
 *
 * Semua baris dibaca lalu dirapikan dengan fungsi yang sama dengan isian
 * pendaftaran (juga sisa karakter tak terlihat); hanya baris yang berubah
 * dan tidak menjadi kosong yang ditulis. Tabelnya kecil (ribuan baris), jadi tidak perlu saringan
 * REGEXP MySQL yang dukungan sifat emojinya bergantung versi ICU.
 *
 * `down()` tidak mengubah apa pun: karakter yang dibuang tidak disimpan.
 */
class BuangEmojiNama extends Migration
{
    /**
     * Kolom nama yang diketik pendaftar atau admin (sama dengan K399).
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
                    ->where($kolom . ' IS NOT NULL', null, false)
                    ->get()->getResultArray();

                foreach ($baris as $b) {
                    $bersih = MasukanPeriksa::rapikanSpasi((string) $b[$kolom]);

                    // Nama yang isinya emoji saja dibiarkan supaya tidak menjadi kosong.
                    if ($bersih !== $b[$kolom] && $bersih !== '') {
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
