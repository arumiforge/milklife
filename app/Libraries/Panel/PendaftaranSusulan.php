<?php

namespace App\Libraries\Panel;

use App\Libraries\Panel\Ubah\DataTersimpan;
use App\Libraries\Panel\Ubah\IsianUbah;
use App\Libraries\Pendaftaran\DataIndukPendaftaran;
use App\Libraries\Pendaftaran\FotoPenanggungJawab;
use App\Libraries\Pendaftaran\SimpanPendaftaran;
use CodeIgniter\Database\BaseConnection;

/**
 * Pendaftaran susulan buatan admin (F14-18, K258): daftar, isian formulir,
 * dan kiriman formulir.
 *
 * Formulirnya halaman Ubah pendaftaran dalam mode "baru" (isian dari
 * `IsianUbah` dengan data tersimpan kosong), jadi nama isiannya sama dengan
 * kiriman wizard. Pemeriksaan dan penulisan lewat `SimpanPendaftaran`
 * (`periksaSusulan()` dan `simpanSusulan()`), sama dengan wizard kecuali
 * tanggal tutup pendaftaran dan pembayaran.
 */
final class PendaftaranSusulan
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Semua pendaftaran susulan, terbaru dulu.
     *
     * @return list<array{id: int, id_pendaftaran: string, nama_sekolah: string, npsn: string|null, kabupaten: string, jumlah_atlet: int, dibuat_oleh: string, dibuat_pada: string|null}>
     */
    public function daftar(): array
    {
        $baris = $this->db->query(
            'SELECT p.id, p.id_pendaftaran, p.nama_sekolah, p.npsn, p.kabupaten, p.dibuat_oleh, p.dibuat_pada,
                    (SELECT COUNT(*) FROM atlet a WHERE a.pendaftaran_id = p.id) AS jumlah_atlet
             FROM pendaftaran p
             WHERE p.susulan = 1
             ORDER BY p.id DESC',
        )->getResultArray();

        return array_map(static fn (array $b): array => [
            'id'             => (int) $b['id'],
            'id_pendaftaran' => (string) $b['id_pendaftaran'],
            'nama_sekolah'   => (string) $b['nama_sekolah'],
            'npsn'           => $b['npsn'] === null || $b['npsn'] === '' ? null : (string) $b['npsn'],
            'kabupaten'      => (string) $b['kabupaten'],
            'jumlah_atlet'   => (int) $b['jumlah_atlet'],
            'dibuat_oleh'    => (string) ($b['dibuat_oleh'] ?? ''),
            'dibuat_pada'    => $b['dibuat_pada'] === null ? null : (string) $b['dibuat_pada'],
        ], $baris);
    }

    /**
     * Isian formulir dalam bentuk `UbahPendaftaran::isian()`.
     *
     * Tanpa kiriman: satu kartu ofisial dan satu kartu atlet kosong. Dengan
     * `$dari` (id pendaftaran lain), data sekolahnya diisikan, supaya admin
     * tidak mengetik ulang sekolah yang sudah terdaftar.
     *
     * @param array<string, mixed>|null $kiriman Kiriman yang ditampilkan ulang.
     *
     * @return array<string, mixed>
     */
    public function isian(?array $kiriman = null, ?int $dari = null): array
    {
        if ($kiriman === null) {
            $sekolah = $dari !== null ? $this->sekolahDari($dari) : null;
            $kiriman = [
                'sekolah'          => $sekolah ?? ['jenjang' => '', 'kabupaten' => '', 'npsn' => '', 'nama' => ''],
                'penanggung_jawab' => [['id' => '', 'nama' => '', 'nomor_wa' => '', 'foto' => '']],
                'atlet'            => [['id' => '', 'nama' => '', 'nisn' => '', 'tanggal_lahir' => '', 'jenis_kelamin' => '', 'nomor' => [], 'regu' => []]],
            ];
        }

        $lama = [
            'pendaftaran' => [
                'id'                => 0,
                'id_pendaftaran'    => '',
                'status'            => 'lunas',
                'susulan'           => 1,
                'subtotal_individu' => 0,
                'subtotal_beregu'   => 0,
                'total'             => 0,
                'jenjang'           => '',
                'kabupaten'         => '',
                'npsn'              => null,
                'nama_sekolah'      => '',
            ],
            'penanggung_jawab' => [],
            'atlet'            => [],
            'nomor'            => [],
            'regu'             => [],
            'beregu'           => [],
        ];

        $foto  = new FotoPenanggungJawab();
        $isian = (new IsianUbah($this->db, new DataTersimpan($this->db, new DataIndukPendaftaran(), $foto)))->susun(0, $lama, $kiriman);

        $isian['pendaftaran']['susulan'] = true;
        $isian['kunci_kirim']            = SimpanPendaftaran::kunciKirim($kiriman) ?? bin2hex(random_bytes(16));

        return $isian;
    }

    /**
     * Kiriman formulir dalam bentuk kiriman wizard (`PemeriksaPendaftaran`).
     *
     * @param array<string, mixed> $post
     *
     * @return array<string, mixed>
     */
    public static function kiriman(array $post): array
    {
        return [
            'sekolah'          => is_array($post['sekolah'] ?? null) ? $post['sekolah'] : [],
            'penanggung_jawab' => is_array($post['penanggung_jawab'] ?? null) ? $post['penanggung_jawab'] : [],
            'atlet'            => is_array($post['atlet'] ?? null) ? $post['atlet'] : [],
            'kunci_kirim'      => is_string($post['kunci_kirim'] ?? null) ? $post['kunci_kirim'] : '',
        ];
    }

    /**
     * Data sekolah pendaftaran lain untuk mengisi formulir, atau `null`.
     *
     * @return array{jenjang: string, kabupaten: string, npsn: string, nama: string}|null
     */
    private function sekolahDari(int $id): ?array
    {
        $p = $this->db->query('SELECT jenjang, kabupaten, npsn, nama_sekolah FROM pendaftaran WHERE id = ?', [$id])->getRowArray();

        if (! is_array($p)) {
            return null;
        }

        return [
            'jenjang'   => (string) $p['jenjang'],
            'kabupaten' => (string) $p['kabupaten'],
            'npsn'      => (string) ($p['npsn'] ?? ''),
            'nama'      => (string) $p['nama_sekolah'],
        ];
    }
}
