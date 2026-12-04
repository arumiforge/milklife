<?php

namespace App\Models;

use App\Libraries\Galeri\PenyimpananGaleri;
use CodeIgniter\Model;
use RuntimeException;
use Throwable;

/**
 * Foto di album foto Galeri (tabel `galeri_foto`, F15-01, K267).
 *
 * - `penyimpanan` + `kunci`: letak berkas (`PenyimpananGaleri`).
 * - `urutan` kecil tampil lebih dulu, lalu `id`; foto baru di akhir.
 * - `aktif` 0: disembunyikan dari halaman publik, tetap tampil di panel.
 *
 * Berkas diurus `App\Libraries\Galeri\AlbumFoto`; model ini hanya barisnya.
 */
class GaleriFotoModel extends Model
{
    /**
     * Foto paling banyak per album.
     */
    public const BATAS = 300;

    /**
     * Panjang keterangan paling banyak (huruf).
     */
    public const PANJANG_KETERANGAN = 500;

    protected $table            = 'galeri_foto';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['galeri_id', 'penyimpanan', 'kunci', 'nama_asli', 'lebar', 'tinggi', 'ukuran', 'keterangan', 'urutan', 'aktif'];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'dibuat_pada';
    protected $updatedField  = 'diubah_pada';
    protected $deletedField  = '';

    /**
     * Semua foto satu album (aktif dan tidak) menurut urutan.
     *
     * @return list<array<string, mixed>>
     */
    public function untukAlbum(int $albumId, bool $hanyaAktif = false): array
    {
        $pembangun = $this->where('galeri_id', $albumId);

        if ($hanyaAktif) {
            $pembangun->where('aktif', 1);
        }

        return $pembangun->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')->findAll();
    }

    /**
     * Satu foto milik album itu, atau `null`.
     *
     * @return array<string, mixed>|null
     */
    public function milik(int $albumId, int $id): ?array
    {
        $baris = $this->where('galeri_id', $albumId)->where('id', $id)->first();

        return is_array($baris) ? $baris : null;
    }

    public function jumlah(int $albumId, bool $hanyaAktif = false): int
    {
        $pembangun = $this->builder()->where('galeri_id', $albumId);

        if ($hanyaAktif) {
            $pembangun->where('aktif', 1);
        }

        return $pembangun->countAllResults();
    }

    /**
     * Jumlah foto tampil per album.
     *
     * @return array<int, int> id album => jumlah
     */
    public function jumlahAktifPerAlbum(): array
    {
        $hasil = [];

        foreach ($this->builder()->select('galeri_id, COUNT(*) AS jumlah')->where('aktif', 1)->groupBy('galeri_id')->get()->getResultArray() as $baris) {
            $hasil[(int) $baris['galeri_id']] = (int) $baris['jumlah'];
        }

        return $hasil;
    }

    public function urutanBerikutnya(int $albumId): int
    {
        $baris = $this->builder()->selectMax('urutan', 'terbesar')->where('galeri_id', $albumId)->get()->getRowArray();

        return (int) ($baris['terbesar'] ?? 0) + 1;
    }

    /**
     * Tukar posisi satu foto dengan tetangganya di album (`naik`/`turun`).
     * Urutan album ditulis ulang 1, 2, 3, ….
     *
     * @throws RuntimeException Bila penyimpanan gagal; tidak ada yang berubah.
     */
    public function pindah(int $albumId, int $id, string $arah): bool
    {
        if (! in_array($arah, ['naik', 'turun'], true)) {
            return false;
        }

        $daftar = array_map('intval', array_column($this->select('id')->where('galeri_id', $albumId)->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')->findAll(), 'id'));
        $posisi = array_search($id, $daftar, true);

        if ($posisi === false) {
            return false;
        }

        $tujuan = $arah === 'naik' ? $posisi - 1 : $posisi + 1;

        if (! isset($daftar[$tujuan])) {
            return false;
        }

        [$daftar[$posisi], $daftar[$tujuan]] = [$daftar[$tujuan], $daftar[$posisi]];
        $this->tulisUrutan($daftar);

        return true;
    }

    /**
     * Urutkan ulang album menurut nama berkas asli (A ke Z).
     *
     * @throws RuntimeException
     */
    public function urutkanNama(int $albumId): void
    {
        $baris = $this->select('id, nama_asli')->where('galeri_id', $albumId)->orderBy('id', 'ASC')->findAll();
        usort($baris, static fn (array $a, array $b): int => strnatcasecmp((string) $a['nama_asli'], (string) $b['nama_asli']) ?: ((int) $a['id'] <=> (int) $b['id']));
        $this->tulisUrutan(array_map(static fn (array $b): int => (int) $b['id'], $baris));
    }

    /**
     * Alamat publik satu ukuran foto dari barisnya.
     *
     * @param array<string, mixed> $baris
     */
    public static function alamat(array $baris, string $ukuran): ?string
    {
        return PenyimpananGaleri::alamat((string) $baris['penyimpanan'], (string) $baris['kunci'], $ukuran);
    }

    /**
     * @param list<int> $daftar id menurut urutan baru
     *
     * @throws RuntimeException
     */
    private function tulisUrutan(array $daftar): void
    {
        $this->db->transBegin();

        try {
            foreach ($daftar as $indeks => $idBaris) {
                if (! $this->builder()->where('id', $idBaris)->update(['urutan' => $indeks + 1])) {
                    throw new RuntimeException('Urutan foto gagal disimpan.');
                }
            }

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }
}
