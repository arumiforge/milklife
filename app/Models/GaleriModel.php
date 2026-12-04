<?php

namespace App\Models;

use App\Libraries\Galeri\PenyimpananGaleri;
use App\Libraries\Unggahan;
use CodeIgniter\Model;
use RuntimeException;
use Throwable;

/**
 * Album galeri (tabel `galeri`). Dua jenis (`jenis`):
 *
 * - `tautan` (F9-06, K140 butir 11): sampul dan tautan ke album Instagram
 *   atau Google Drive panitia, dibuka di tab baru.
 * - `foto` (F15-01, K267): foto diunggah admin (`galeri_foto`, `GaleriFotoModel`)
 *   dan tampil di `/galeri/<slug>`. Sampulnya foto pilihan (`sampul_foto`)
 *   atau foto pertama yang tampil.
 *
 * - `tautan`: hanya `https://`; `NULL` = belum diisi. Album tanpa tautan
 *   tidak tampil di `/galeri` walaupun aktif.
 * - `sampul`: jalur `unggahan/galeri/<acak>.webp`, atau `NULL`.
 * - Urutan tampil: `urutan` kecil lebih dulu, lalu yang dibuat lebih dulu.
 * - `aktif` 0: disembunyikan dari `/galeri`, tetap tampil di panel admin.
 *
 * Isian diperiksa `periksa()`; pengendali admin
 * `App\Controllers\Admin\Pengaturan\GaleriController`.
 */
class GaleriModel extends Model
{
    /**
     * Folder unggahan sampul (`App\Libraries\Unggahan::FOLDER`).
     */
    public const FOLDER = 'galeri';

    /**
     * Sisi terpanjang sampul dalam piksel (kartu galeri paling lebar sekitar 600 piksel, layar rapat 2×).
     */
    public const SISI_SAMPUL = 1200;

    /**
     * Urutan terbesar yang bisa diketik admin.
     */
    public const URUTAN_MAKSIMAL = 9999;

    /**
     * Album paling banyak.
     */
    public const BATAS = 60;

    public const JENIS_TAUTAN = 'tautan';

    public const JENIS_FOTO = 'foto';

    /**
     * Alamat album foto: huruf kecil, angka, dan tanda hubung.
     */
    public const POLA_SLUG = '/^[a-z0-9]+(-[a-z0-9]+)*$/D';

    public const PANJANG_SLUG = 80;

    /**
     * Panjang terpanjang tiap kolom teks (huruf).
     *
     * @var array<string, int>
     */
    public const PANJANG = [
        'judul'      => 150,
        'keterangan' => 300,
        'tautan'     => 500,
    ];

    protected $table            = 'galeri';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['jenis', 'judul', 'slug', 'keterangan', 'tautan', 'sampul', 'sampul_foto', 'urutan', 'aktif'];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'dibuat_pada';
    protected $updatedField  = 'diubah_pada';
    protected $deletedField  = '';

    /**
     * Apakah tautan boleh dipakai: alamat `https://` lengkap dengan nama situs,
     * tanpa spasi dan tanpa nama pengguna/sandi di dalamnya.
     */
    public static function tautanSah(mixed $tautan): bool
    {
        if (! is_string($tautan) || mb_strlen($tautan) > self::PANJANG['tautan'] || preg_match('/\s/u', $tautan) === 1) {
            return false;
        }

        $bagian = parse_url($tautan);

        return is_array($bagian)
            && strtolower($bagian['scheme'] ?? '') === 'https'
            && preg_match('/^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)+$/i', $bagian['host'] ?? '') === 1
            && ! isset($bagian['user'])
            && ! isset($bagian['pass'])
            && str_starts_with(strtolower($tautan), 'https://');
    }

    /**
     * Nama tempat album untuk label tombol: `Instagram`, `Google Drive`, atau `''`.
     */
    public static function tempat(?string $tautan): string
    {
        $host = strtolower((string) parse_url((string) $tautan, PHP_URL_HOST));

        return match (true) {
            $host === 'instagram.com' || str_ends_with($host, '.instagram.com') || $host === 'instagr.am' => 'Instagram',
            $host === 'drive.google.com' || $host === 'photos.google.com' || $host === 'photos.app.goo.gl' => 'Google Drive',
            default => '',
        };
    }

    /**
     * Semua album (aktif dan tidak) menurut urutan tampil.
     *
     * @return list<array<string, mixed>>
     */
    public function semua(): array
    {
        return $this->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')->findAll();
    }

    /**
     * Album yang tampil di `/galeri`, menurut urutan:
     *
     * - album tautan yang aktif dan bertautan sah (`luar` = true, tab baru);
     * - album foto yang aktif dan punya paling sedikit satu foto tampil
     *   (`tautan` = `/galeri/<slug>`, `jumlah` foto tampil).
     *
     * `gambar` = alamat sampul lengkap, `srcset` untuk album foto; `null` bila
     * tidak ada (kartu memakai latar pengganti).
     *
     * @return list<array{id: int, jenis: string, judul: string, keterangan: string, tautan: string, luar: bool, sampul: string|null, gambar: string|null, srcset: string|null, tempat: string, jumlah: int}>
     */
    public function publik(?Unggahan $unggahan = null): array
    {
        $unggahan ??= new Unggahan();
        $foto   = model(GaleriFotoModel::class);
        $jumlah = $foto->jumlahAktifPerAlbum();
        $hasil  = [];

        foreach ($this->where('aktif', 1)->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')->findAll() as $baris) {
            $id = (int) $baris['id'];

            if (($baris['jenis'] ?? self::JENIS_TAUTAN) === self::JENIS_FOTO) {
                $sampul = $this->fotoSampul($baris);

                if (($jumlah[$id] ?? 0) === 0 || ! is_string($baris['slug']) || $baris['slug'] === '' || $sampul === null) {
                    continue;
                }

                $kecil   = GaleriFotoModel::alamat($sampul, 'kecil');
                $besar   = GaleriFotoModel::alamat($sampul, 'besar');
                $hasil[] = [
                    'id'         => $id,
                    'jenis'      => self::JENIS_FOTO,
                    'judul'      => (string) $baris['judul'],
                    'keterangan' => (string) $baris['keterangan'],
                    'tautan'     => site_url('galeri/' . $baris['slug']),
                    'luar'       => false,
                    'sampul'     => null,
                    'gambar'     => $besar,
                    'srcset'     => $kecil !== null && $besar !== null
                        ? $kecil . ' ' . PenyimpananGaleri::UKURAN['kecil'] . 'w, ' . $besar . ' ' . PenyimpananGaleri::UKURAN['besar'] . 'w'
                        : null,
                    'tempat' => '',
                    'jumlah' => $jumlah[$id],
                ];

                continue;
            }

            if (! self::tautanSah($baris['tautan'])) {
                continue;
            }

            $sampul  = is_string($baris['sampul']) && $unggahan->ada($baris['sampul']) ? $baris['sampul'] : null;
            $hasil[] = [
                'id'         => $id,
                'jenis'      => self::JENIS_TAUTAN,
                'judul'      => (string) $baris['judul'],
                'keterangan' => (string) $baris['keterangan'],
                'tautan'     => (string) $baris['tautan'],
                'luar'       => true,
                'sampul'     => $sampul,
                'gambar'     => $sampul === null ? null : base_url($sampul),
                'srcset'     => null,
                'tempat'     => self::tempat($baris['tautan']),
                'jumlah'     => 0,
            ];
        }

        return $hasil;
    }

    /**
     * Album foto yang tampil untuk umum menurut alamatnya, atau `null`.
     *
     * @return array<string, mixed>|null
     */
    public function albumFotoPublik(string $slug): ?array
    {
        if (preg_match(self::POLA_SLUG, $slug) !== 1) {
            return null;
        }

        $baris = $this->where('jenis', self::JENIS_FOTO)->where('slug', $slug)->where('aktif', 1)->first();

        return is_array($baris) ? $baris : null;
    }

    /**
     * Foto sampul album foto: pilihan admin bila masih tampil, selain itu
     * foto pertama yang tampil. `null` bila album belum punya foto tampil.
     *
     * @param array<string, mixed> $album
     *
     * @return array<string, mixed>|null
     */
    public function fotoSampul(array $album): ?array
    {
        $foto = model(GaleriFotoModel::class);

        if ($album['sampul_foto'] !== null) {
            $pilihan = $foto->milik((int) $album['id'], (int) $album['sampul_foto']);

            if ($pilihan !== null && (int) $pilihan['aktif'] === 1) {
                return $pilihan;
            }
        }

        $pertama = $foto->where('galeri_id', (int) $album['id'])->where('aktif', 1)->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')->first();

        return is_array($pertama) ? $pertama : null;
    }

    /**
     * Alamat album dari judul: huruf kecil tanpa tanda baca, dipisah tanda
     * hubung, misalnya "Hari 1 – Lari 60 m" menjadi `hari-1-lari-60-m`.
     */
    public static function slugDari(string $judul): string
    {
        $ascii = function_exists('iconv') ? (string) @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $judul) : $judul;
        $slug  = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($ascii)), '-');
        $slug  = rtrim(mb_substr($slug, 0, self::PANJANG_SLUG - 4), '-');

        return $slug === '' ? 'album' : $slug;
    }

    /**
     * Alamat yang belum dipakai album lain: `slug`, lalu `slug-2`, `slug-3`, ….
     */
    public function slugUnik(string $slug, ?int $kecuali = null): string
    {
        $calon = $slug;

        for ($i = 2; $this->slugDipakai($calon, $kecuali); $i++) {
            $calon = $slug . '-' . $i;
        }

        return $calon;
    }

    public function slugDipakai(string $slug, ?int $kecuali = null): bool
    {
        $pembangun = $this->builder()->where('slug', $slug);

        if ($kecuali !== null) {
            $pembangun->where('id !=', $kecuali);
        }

        return $pembangun->countAllResults() > 0;
    }

    /**
     * Urutan untuk album baru supaya tampil paling akhir: urutan terbesar
     * ditambah satu (paling besar `URUTAN_MAKSIMAL`), atau 1 bila masih kosong.
     *
     * @param int|null $kecuali `id` yang tidak ikut dihitung (yang sedang diubah).
     */
    public function urutanBerikutnya(?int $kecuali = null): int
    {
        $pembangun = $this->builder()->selectMax('urutan', 'terbesar');

        if ($kecuali !== null) {
            $pembangun->where('id !=', $kecuali);
        }

        $baris = $pembangun->get()->getRowArray();

        return min(self::URUTAN_MAKSIMAL, (int) ($baris['terbesar'] ?? 0) + 1);
    }

    /**
     * Tukar posisi satu album dengan tetangganya (`naik` = ke atas, `turun` =
     * ke bawah). Urutan semua album ditulis ulang menjadi 1, 2, 3, … supaya
     * angka kembar tidak membuat tombol diam.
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

        // transBegin/transCommit seperti FaqModel::pindah() (mode ketat CodeIgniter).
        $this->db->transBegin();

        try {
            foreach ($daftar as $indeks => $idBaris) {
                if (! $this->builder()->where('id', $idBaris)->update(['urutan' => min(self::URUTAN_MAKSIMAL, $indeks + 1)])) {
                    throw new RuntimeException('Urutan album gagal disimpan.');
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
     * Periksa isian formulir (tanpa sampul). Hasilnya data siap simpan dan
     * pesan galat per kotak (kosong bila semua benar).
     *
     * @param array<string, string> $isian jenis (`tautan`/`foto`), judul, slug, keterangan, tautan, urutan, aktif (`1` atau kosong)
     * @param int|null              $id    Yang sedang diubah, `null` untuk yang baru.
     *
     * @return array{0: array<string, mixed>, 1: array<string, string>}
     */
    public function periksa(array $isian, ?int $id = null): array
    {
        $galat = [];
        $judul = self::rapikanBaris($isian['judul'] ?? '');

        if ($judul === '') {
            $galat['judul'] = 'Judul album belum diisi. Tulis nama singkat, misalnya "Seri 1 – 2025".';
        } elseif (mb_strlen($judul) > self::PANJANG['judul']) {
            $galat['judul'] = 'Judul album terlalu panjang. Persingkat menjadi paling banyak ' . self::PANJANG['judul'] . ' huruf.';
        }

        $keterangan = self::rapikanBaris($isian['keterangan'] ?? '');

        if (mb_strlen($keterangan) > self::PANJANG['keterangan']) {
            $galat['keterangan'] = 'Keterangan terlalu panjang. Persingkat menjadi paling banyak ' . self::PANJANG['keterangan'] . ' huruf.';
        }

        $jenis  = ($isian['jenis'] ?? '') === self::JENIS_FOTO ? self::JENIS_FOTO : self::JENIS_TAUTAN;
        $tautan = $jenis === self::JENIS_FOTO ? '' : trim($isian['tautan'] ?? '');

        if ($tautan !== '' && ! self::tautanSah($tautan)) {
            $galat['tautan'] = str_starts_with(strtolower($tautan), 'http://')
                ? 'Tautan harus diawali https:// (dengan huruf s). Buka albumnya di peramban, lalu salin alamat lengkapnya dari kotak alamat.'
                : 'Tautan belum benar. Salin alamat lengkap album dari kotak alamat peramban, diawali https://, misalnya https://www.instagram.com/… atau https://drive.google.com/….';
        }

        $slug = null;

        if ($jenis === self::JENIS_FOTO) {
            $slug = strtolower(trim($isian['slug'] ?? ''));

            if ($slug === '') {
                $slug = $judul === '' ? '' : $this->slugUnik(self::slugDari($judul), $id);
            } elseif (mb_strlen($slug) > self::PANJANG_SLUG || preg_match(self::POLA_SLUG, $slug) !== 1) {
                $galat['slug'] = 'Alamat album belum benar. Pakai huruf kecil, angka, dan tanda hubung tanpa spasi, misalnya hari-1-lari-60-m.';
            } elseif ($this->slugDipakai($slug, $id)) {
                $galat['slug'] = 'Alamat /galeri/' . $slug . ' sudah dipakai album lain. Pilih alamat lain, misalnya ' . $this->slugUnik($slug, $id) . '.';
            }
        }

        $urutan  = null;
        $isianUr = trim($isian['urutan'] ?? '');

        if ($isianUr === '') {
            $urutan = $this->urutanBerikutnya($id);
        } elseif (preg_match('/^\d{1,4}$/', $isianUr) === 1) {
            $urutan = (int) $isianUr;
        } else {
            $galat['urutan'] = 'Urutan belum benar. Tulis angka 0 sampai ' . self::URUTAN_MAKSIMAL . '. Angka kecil tampil lebih dulu.';
        }

        return [[
            'jenis'      => $jenis,
            'judul'      => $judul,
            'slug'       => $slug === '' ? null : $slug,
            'keterangan' => $keterangan,
            'tautan'     => $tautan === '' ? null : $tautan,
            'urutan'     => $urutan,
            'aktif'      => ($isian['aktif'] ?? '') === '1' ? 1 : 0,
        ], $galat];
    }

    /**
     * Satu baris: spasi berlebih dan baris baru dirapikan menjadi satu spasi.
     */
    private static function rapikanBaris(string $teks): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $teks));
    }
}
