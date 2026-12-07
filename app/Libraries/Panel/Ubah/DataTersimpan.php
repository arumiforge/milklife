<?php

namespace App\Libraries\Panel\Ubah;

use App\Libraries\Pendaftaran\DataIndukPendaftaran;
use App\Libraries\Pendaftaran\FotoPenanggungJawab;
use App\Libraries\Pendaftaran\Regu;
use CodeIgniter\Database\BaseConnection;

/**
 * Data tersimpan satu pendaftaran untuk Ubah pendaftaran (bagian dari
 * `UbahPendaftaran`, F7-30): baris pendaftaran, penanggung jawab, atlet,
 * nomor, regu, dan biaya regu, ditambah induk dengan kelompok umur dan nomor
 * lomba nonaktif yang masih dipakai (K98).
 */
final class DataTersimpan
{
    public function __construct(
        private readonly BaseConnection $db,
        private readonly DataIndukPendaftaran $data,
        private readonly FotoPenanggungJawab $foto,
    ) {
    }

    /**
     * Data tersimpan satu pendaftaran, atau `null`.
     *
     * `regu`: atlet => nomor beregu => ['regu' => 'A', 'peran' => 'inti']; `beregu`: "nomor:regu" => biaya regu.
     *
     * @return array{pendaftaran: array<string, mixed>, penanggung_jawab: array<int, array<string, mixed>>, atlet: array<int, array<string, mixed>>, nomor: array<int, array<int, int|null>>, regu: array<int, array<int, array{regu: string|null, peran: string|null}>>, beregu: array<string, int>}|null
     */
    public function baca(int $id): ?array
    {
        $p = $this->db->table('pendaftaran')->where('id', $id)->get()->getRowArray();

        if (! is_array($p)) {
            return null;
        }

        $pj = [];

        foreach ($this->db->table('penanggung_jawab')->where('pendaftaran_id', $id)->orderBy('id')->get()->getResultArray() as $b) {
            $pj[(int) $b['id']] = $b;
        }

        $atlet = [];

        foreach ($this->db->table('atlet')->where('pendaftaran_id', $id)->orderBy('id')->get()->getResultArray() as $b) {
            $atlet[(int) $b['id']] = $b;
        }

        $nomor = [];
        $baris = $this->db->table('atlet_nomor an')
            ->select('an.atlet_id, an.nomor_lomba_id, an.biaya, an.regu, an.peran, nl.jenis')
            ->join('atlet a', 'a.id = an.atlet_id')
            ->join('nomor_lomba nl', 'nl.id = an.nomor_lomba_id')
            ->where('a.pendaftaran_id', $id)
            ->orderBy('an.atlet_id')->orderBy('nl.urutan')->orderBy('nl.id')
            ->get()->getResultArray();

        $regu = [];

        foreach ($baris as $b) {
            $nomor[(int) $b['atlet_id']][(int) $b['nomor_lomba_id']] = $b['biaya'] === null ? null : (int) $b['biaya'];

            if ($b['jenis'] === 'beregu') {
                $regu[(int) $b['atlet_id']][(int) $b['nomor_lomba_id']] = ['regu' => $b['regu'], 'peran' => $b['peran']];
            }
        }

        $beregu = [];

        foreach ($this->db->table('pendaftaran_beregu')->where('pendaftaran_id', $id)->orderBy('nomor_lomba_id')->orderBy('regu')->get()->getResultArray() as $b) {
            $beregu[Regu::kunci((int) $b['nomor_lomba_id'], (string) $b['regu'])] = (int) $b['biaya_tim'];
        }

        return ['pendaftaran' => $p, 'penanggung_jawab' => $pj, 'atlet' => $atlet, 'nomor' => $nomor, 'regu' => $regu, 'beregu' => $beregu];
    }

    /**
     * Sidik (SHA-256, 64 huruf heksadesimal) data tersimpan yang bisa diubah
     * lewat formulir Ubah pendaftaran, untuk penjaga versi (F15-06, K270
     * butir 2). Dihitung dari data, bukan dari `pendaftaran.diubah_pada`,
     * jadi perubahan dari jalur lain (Tandai Lunas, ganti atlet K188, gabung
     * K109, regu susulan) ikut terjaga.
     *
     * Kolom yang masuk sidik:
     *
     * - `pendaftaran`: `id_pendaftaran`, `jenjang`, `npsn`, `nama_sekolah`,
     *   `kabupaten`, `status`, `subtotal_individu`, `subtotal_beregu`, `total`;
     * - `penanggung_jawab`: `id`, `nama`, `nomor_wa`, `foto`;
     * - `atlet`: `id`, `nama`, `nisn`, `tanggal_lahir`, `jenis_kelamin`,
     *   `kelompok_umur_id`;
     * - `atlet_nomor`: `atlet_id`, `nomor_lomba_id`, dan untuk nomor beregu
     *   `regu` dan `peran`;
     * - `pendaftaran_beregu`: `nomor_lomba_id`, `regu`, `biaya_tim`.
     *
     * Yang sengaja tidak masuk, karena tidak bisa diubah lewat formulir ini
     * dan tidak bertabrakan dengannya: nomor atlet (`atlet.nomor_dada`,
     * dipertahankan saat simpan), daftar ulang dan verifikasi (`hadir_*`,
     * `ikut*`), `waktu_lunas`, `kode_bukti`, `kunci_kirim`, `susulan`,
     * `dibuat_oleh`, biaya per baris `atlet_nomor.biaya` (sudah terwakili
     * total), bukti bayar, hasil lomba, catatan juri, dan semua kolom
     * `dibuat_pada` / `diubah_pada`.
     *
     * @param array<string, mixed> $lama Hasil `baca()`.
     */
    public static function sidik(array $lama): string
    {
        $p    = $lama['pendaftaran'];
        $data = [
            'pendaftaran' => [
                (string) $p['id_pendaftaran'],
                (string) $p['jenjang'],
                (string) ($p['npsn'] ?? ''),
                (string) $p['nama_sekolah'],
                (string) $p['kabupaten'],
                (string) $p['status'],
                (int) $p['subtotal_individu'],
                (int) $p['subtotal_beregu'],
                (int) $p['total'],
            ],
            'penanggung_jawab' => [],
            'atlet'            => [],
            'beregu'           => [],
        ];

        foreach ($lama['penanggung_jawab'] as $id => $o) {
            $data['penanggung_jawab'][(int) $id] = [(string) $o['nama'], (string) $o['nomor_wa'], (string) ($o['foto'] ?? '')];
        }

        foreach ($lama['atlet'] as $id => $a) {
            $id    = (int) $id;
            $nomor = [];

            foreach (array_keys($lama['nomor'][$id] ?? []) as $nomorId) {
                $regu                  = $lama['regu'][$id][(int) $nomorId] ?? null;
                $nomor[(int) $nomorId] = $regu === null ? null : [(string) $regu['regu'], (string) $regu['peran']];
            }

            ksort($nomor);
            $data['atlet'][$id] = [
                (string) $a['nama'],
                (string) $a['nisn'],
                (string) $a['tanggal_lahir'],
                (string) $a['jenis_kelamin'],
                (int) $a['kelompok_umur_id'],
                $nomor,
            ];
        }

        foreach ($lama['beregu'] as $kunci => $biaya) {
            $data['beregu'][(string) $kunci] = (int) $biaya;
        }

        ksort($data['penanggung_jawab']);
        ksort($data['atlet']);
        ksort($data['beregu']);

        return hash('sha256', json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    }

    /**
     * Induk aktif ditambah kelompok umur dan nomor lomba nonaktif yang masih
     * dipakai pendaftaran ini, serta peta atlet tersimpan untuk
     * `PemeriksaPendaftaran` (K98).
     *
     * @param array<string, mixed> $lama
     *
     * @return array{0: array<string, mixed>, 1: array<int, array{kelompok_umur_id: int, nomor: list<int>}>}
     */
    public function indukDenganSimpanan(array $lama): array
    {
        $simpanan = [];

        foreach ($lama['atlet'] as $id => $atlet) {
            $simpanan[(int) $id] = [
                'kelompok_umur_id' => (int) $atlet['kelompok_umur_id'],
                'nomor'            => array_map('intval', array_keys($lama['nomor'][(int) $id] ?? [])),
            ];
        }

        $nonaktif = $this->data->nonaktif(
            array_values(array_unique(array_column($simpanan, 'kelompok_umur_id'))),
            array_values(array_unique(array_merge([], ...array_column($simpanan, 'nomor')))),
        );

        return [$this->data->induk() + [
            'kelompok_umur_nonaktif' => $nonaktif['kelompok_umur'],
            'nomor_lomba_nonaktif'   => $nonaktif['nomor_lomba'],
        ], $simpanan];
    }

    /**
     * Data sekolah untuk `PemeriksaPendaftaran` tanpa pendaftaran ini (`DataIndukPendaftaran::dataSekolah()`).
     *
     * @return array<string, mixed>
     */
    public function dataSekolah(?string $npsn, int $pendaftaranId): array
    {
        return $this->data->dataSekolah($npsn, $pendaftaranId);
    }

    /**
     * NISN kiriman yang sudah dipakai pendaftaran lain.
     *
     * @param list<string> $nisn
     *
     * @return list<string>
     */
    public function nisnLain(int $pendaftaranId, array $nisn): array
    {
        if ($nisn === []) {
            return [];
        }

        $baris = $this->db->table('atlet')->select('nisn')
            ->whereIn('nisn', $nisn)
            ->where('pendaftaran_id !=', $pendaftaranId)
            ->get()->getResultArray();

        return array_map(static fn (array $b): string => (string) $b['nisn'], $baris);
    }

    /**
     * Apakah berkas foto penanggung jawab tersimpan ada di disk.
     */
    public function adaFoto(mixed $jalur): bool
    {
        $penuh = $this->foto->jalurPenuh(is_string($jalur) ? $jalur : null);

        return $penuh !== null && is_file($penuh);
    }
}
