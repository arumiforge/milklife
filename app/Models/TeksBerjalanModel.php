<?php

namespace App\Models;

use App\Libraries\Pengumuman\TautanPengumuman;
use CodeIgniter\Model;
use RuntimeException;
use Throwable;

/**
 * Butir teks berjalan (tabel `teks_berjalan`, F12-06, K202).
 *
 * - `teks`: satu baris, paling panjang `PANJANG['teks']` huruf.
 * - `tautan`: alamat web ini atau `https://` (`TautanPengumuman`); `NULL` = tanpa tautan.
 * - Urutan tampil: `urutan` kecil lebih dulu, lalu yang dibuat lebih dulu.
 * - `aktif` 0: disembunyikan dari halaman publik, tetap tampil di panel admin.
 *
 * Isian diperiksa `periksa()`; pengendali admin
 * `App\Controllers\Admin\Pengaturan\TeksBerjalanController`. Butir yang
 * tampil dibaca tata letak publik lewat `publik()`.
 */
class TeksBerjalanModel extends Model
{
    /**
     * Butir paling banyak.
     */
    public const BATAS = 30;

    /**
     * Panjang terpanjang tiap kolom teks (huruf).
     *
     * @var array<string, int>
     */
    public const PANJANG = [
        'teks'   => 200,
        'tautan' => TautanPengumuman::PANJANG,
    ];

    protected $table            = 'teks_berjalan';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['teks', 'tautan', 'urutan', 'aktif'];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'dibuat_pada';
    protected $updatedField  = 'diubah_pada';
    protected $deletedField  = '';

    /**
     * Apakah teks berjalan dinyalakan admin (`TeksBerjalan.tampil`, bawaan mati).
     */
    public static function tampil(): bool
    {
        return (bool) setting('TeksBerjalan.tampil');
    }

    /**
     * Semua butir (aktif dan tidak) menurut urutan tampil.
     *
     * @return list<array<string, mixed>>
     */
    public function semua(): array
    {
        return $this->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')->findAll();
    }

    /**
     * Butir yang tampil di halaman publik: aktif, menurut urutan. Tautan yang
     * tidak sah dilepas, teksnya tetap tampil.
     *
     * @return list<array{id: int, teks: string, alamat: string, luar: bool}>
     */
    public function publik(): array
    {
        $hasil = [];

        foreach ($this->where('aktif', 1)->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')->findAll(self::BATAS) as $baris) {
            $teks = trim((string) $baris['teks']);

            if ($teks === '') {
                continue;
            }

            $tautan  = (string) $baris['tautan'];
            $hasil[] = [
                'id'     => (int) $baris['id'],
                'teks'   => $teks,
                'alamat' => TautanPengumuman::alamat($tautan),
                'luar'   => TautanPengumuman::luar($tautan),
            ];
        }

        return $hasil;
    }

    /**
     * Urutan untuk butir baru supaya tampil paling akhir.
     */
    public function urutanBerikutnya(): int
    {
        $baris = $this->builder()->selectMax('urutan', 'terbesar')->get()->getRowArray();

        return min(GaleriModel::URUTAN_MAKSIMAL, (int) ($baris['terbesar'] ?? 0) + 1);
    }

    /**
     * Tukar posisi satu butir dengan tetangganya (`naik` atau `turun`).
     * Urutan semua butir ditulis ulang menjadi 1, 2, 3, …
     *
     * @return bool `false` bila sudah paling atas/bawah atau tidak ditemukan.
     *
     * @throws RuntimeException Bila penyimpanan gagal; tidak ada yang berubah.
     */
    public function pindah(int $id, string $arah): bool
    {
        if (! in_array($arah, ['naik', 'turun'], true)) {
            return false;
        }

        $daftar = array_map('intval', array_column($this->select('id')->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')->findAll(), 'id'));
        $posisi = array_search($id, $daftar, true);

        if ($posisi === false) {
            return false;
        }

        $tujuan = $arah === 'naik' ? $posisi - 1 : $posisi + 1;

        if (! isset($daftar[$tujuan])) {
            return false;
        }

        [$daftar[$posisi], $daftar[$tujuan]] = [$daftar[$tujuan], $daftar[$posisi]];

        $this->db->transBegin();

        try {
            foreach ($daftar as $indeks => $idBaris) {
                if (! $this->builder()->where('id', $idBaris)->update(['urutan' => min(GaleriModel::URUTAN_MAKSIMAL, $indeks + 1)])) {
                    throw new RuntimeException('Urutan teks berjalan gagal disimpan.');
                }
            }

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        return true;
    }

    /**
     * Periksa isian formulir. Hasilnya data siap simpan (tanpa `urutan`) dan
     * pesan galat per kotak (kosong bila semua benar).
     *
     * @param array<string, string> $isian teks, tautan, aktif (`1` atau kosong)
     *
     * @return array{0: array{teks: string, tautan: string|null, aktif: int}, 1: array<string, string>}
     */
    public static function periksa(array $isian): array
    {
        $galat = [];
        $teks  = trim((string) preg_replace('/\s+/u', ' ', $isian['teks'] ?? ''));

        if ($teks === '') {
            $galat['teks'] = 'Teks belum diisi. Tulis satu kalimat pendek, misalnya "Pertemuan teknik hari Sabtu pukul 09.00 di GOR Djarum".';
        } elseif (mb_strlen($teks) > self::PANJANG['teks']) {
            $galat['teks'] = 'Teks terlalu panjang (' . mb_strlen($teks) . ' huruf). Persingkat menjadi paling banyak ' . self::PANJANG['teks'] . ' huruf.';
        }

        $tautan = trim($isian['tautan'] ?? '');

        if ($tautan !== '' && ! TautanPengumuman::sah($tautan)) {
            $galat['tautan'] = TautanPengumuman::pesanGalat($tautan);
        }

        return [[
            'teks'   => $teks,
            'tautan' => $tautan === '' ? null : $tautan,
            'aktif'  => ($isian['aktif'] ?? '') === '1' ? 1 : 0,
        ], $galat];
    }
}
