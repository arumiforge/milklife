<?php

namespace App\Models;

use App\Libraries\Unggahan;
use CodeIgniter\Model;
use RuntimeException;
use Throwable;

/**
 * Sponsor acara (tabel `sponsor`, F15-40) untuk bagian "Didukung oleh" di
 * atas kaki halaman publik (`tata_letak/_sponsor`).
 *
 * - `nama`: paling panjang `PANJANG['nama']` huruf; juga teks alternatif logo.
 * - `logo`: jalur unggahan `unggahan/sponsor/…` (PNG, JPG, WEBP, atau SVG
 *   aman, paling besar 1 MB, `JENIS_LOGO`, `BATAS_LOGO`).
 * - `tautan`: alamat `https://` situs sponsor, `NULL` = tanpa tautan.
 * - Urutan tampil: `urutan` kecil lebih dulu, lalu yang dibuat lebih dulu.
 * - `tampil` 0: disembunyikan dari halaman publik, tetap ada di panel.
 *
 * Pengendali admin `App\Controllers\Admin\Pengaturan\SponsorController`.
 */
class SponsorModel extends Model
{
    /**
     * Sponsor paling banyak.
     */
    public const BATAS = 48;

    /**
     * Folder unggahan logo (`Unggahan::FOLDER`).
     */
    public const FOLDER = 'sponsor';

    /**
     * Ukuran logo paling besar (bita).
     */
    public const BATAS_LOGO = 1024 * 1024;

    /**
     * Sisi terpanjang logo raster tersimpan (piksel).
     */
    public const SISI_LOGO = 800;

    /**
     * Logo: ekstensi tersimpan => jenis isi (MIME). SVG kadang dikenali sebagai
     * teks atau XML; isinya diperiksa `SvgAman` sebelum disimpan.
     *
     * @var array<string, list<string>>
     */
    public const JENIS_LOGO = Unggahan::JENIS_GAMBAR + [
        'svg' => ['image/svg+xml', 'image/svg', 'text/xml', 'application/xml', 'text/plain', 'text/html'],
    ];

    /**
     * Panjang terpanjang tiap kolom teks (huruf).
     *
     * @var array<string, int>
     */
    public const PANJANG = [
        'nama'   => 100,
        'tautan' => 500,
    ];

    protected $table            = 'sponsor';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['nama', 'logo', 'tautan', 'urutan', 'tampil'];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'dibuat_pada';
    protected $updatedField  = 'diubah_pada';
    protected $deletedField  = '';

    /**
     * Semua sponsor (tampil dan tidak) menurut urutan tampil.
     *
     * @return list<array<string, mixed>>
     */
    public function semua(): array
    {
        return $this->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')->findAll();
    }

    /**
     * Sponsor untuk halaman publik: tampil, berlogo, menurut urutan.
     *
     * @return list<array{id: int, nama: string, logo: string, tautan: string|null}>
     */
    public function publik(): array
    {
        $hasil = [];

        foreach ($this->where('tampil', 1)->where('logo !=', '')->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')->findAll(self::BATAS) as $baris) {
            $tautan  = (string) $baris['tautan'];
            $hasil[] = [
                'id'     => (int) $baris['id'],
                'nama'   => (string) $baris['nama'],
                'logo'   => (string) $baris['logo'],
                'tautan' => self::tautanSah($tautan) ? $tautan : null,
            ];
        }

        return $hasil;
    }

    /**
     * Sponsor publik untuk tata letak; `[]` bila tabel belum ada atau gagal dibaca.
     *
     * @return list<array{id: int, nama: string, logo: string, tautan: string|null}>
     */
    public static function untukTataLetak(): array
    {
        try {
            return model(self::class)->publik();
        } catch (Throwable $e) {
            log_message('warning', 'Sponsor tidak bisa dibaca: {pesan}', ['pesan' => $e->getMessage()]);

            return [];
        }
    }

    /**
     * Urutan untuk sponsor baru supaya tampil paling akhir.
     */
    public function urutanBerikutnya(): int
    {
        $baris = $this->builder()->selectMax('urutan', 'terbesar')->get()->getRowArray();

        return min(GaleriModel::URUTAN_MAKSIMAL, (int) ($baris['terbesar'] ?? 0) + 1);
    }

    /**
     * Tukar posisi satu sponsor dengan tetangganya (`naik` atau `turun`).
     * Urutan semua sponsor ditulis ulang menjadi 1, 2, 3, …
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
                    throw new RuntimeException('Urutan sponsor gagal disimpan.');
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
     * Apakah tautan sponsor sah: alamat `https://` lengkap tanpa spasi.
     */
    public static function tautanSah(string $tautan): bool
    {
        return $tautan !== ''
            && mb_strlen($tautan) <= self::PANJANG['tautan']
            && preg_match('/[\s\x00-\x1F\x7F<>"\'`\\\\]/u', $tautan) !== 1
            && str_starts_with(strtolower($tautan), 'https://')
            && filter_var($tautan, FILTER_VALIDATE_URL) !== false;
    }

    /**
     * Periksa isian formulir (tanpa logo). Hasilnya data siap simpan (tanpa
     * `logo` dan `urutan`) dan pesan galat per kotak.
     *
     * @param array<string, string> $isian nama, tautan, tampil (`1` atau kosong)
     *
     * @return array{0: array{nama: string, tautan: string|null, tampil: int}, 1: array<string, string>}
     */
    public static function periksa(array $isian): array
    {
        $galat = [];
        $nama  = trim((string) preg_replace('/\s+/u', ' ', $isian['nama'] ?? ''));

        if ($nama === '') {
            $galat['nama'] = 'Nama sponsor belum diisi. Nama ini juga dibaca pembaca layar sebagai pengganti logo.';
        } elseif (mb_strlen($nama) > self::PANJANG['nama']) {
            $galat['nama'] = 'Nama terlalu panjang (' . mb_strlen($nama) . ' huruf). Persingkat menjadi paling banyak ' . self::PANJANG['nama'] . ' huruf.';
        }

        $tautan = trim($isian['tautan'] ?? '');

        if ($tautan !== '' && ! self::tautanSah($tautan)) {
            $galat['tautan'] = 'Alamat situs belum benar. Tulis alamat lengkap yang diawali https://, misalnya https://contoh.co.id, atau kosongkan.';
        }

        return [[
            'nama'   => $nama,
            'tautan' => $tautan === '' ? null : $tautan,
            'tampil' => ($isian['tampil'] ?? '') === '1' ? 1 : 0,
        ], $galat];
    }
}
