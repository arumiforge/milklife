<?php

namespace App\Libraries\Pengumuman;

use App\Libraries\Bantuan\JawabanFaq;
use App\Libraries\BerkasUnduhan;
use App\Libraries\MarkdownSederhana;
use App\Libraries\Unggahan;

/**
 * Jendela pengumuman di tengah halaman publik (F12-06, K202), dari
 * pengaturan `Pengumuman.*` (`Config\Pengumuman`).
 *
 * - `pengaturan()`: nilai tersimpan yang sudah dirapikan (untuk formulir admin).
 * - `data()`: isi siap tampil (`tata_letak/_jendela_pengumuman`), atau `null`
 *   bila sakelar mati atau judul kosong. Media yang berkasnya hilang tidak tampil.
 * - `tampilDi()`: apakah jendela tampil di alamat ini (semua halaman publik
 *   atau hanya halaman depan).
 * - `versi()`: sidik isi. Pengunjung melihat jendela sekali per versi
 *   (`aset/js/jendela-pengumuman.js`, `localStorage`); versi berubah bila isi
 *   diubah atau admin memilih "Tampilkan lagi".
 * - `alamatSematan()`: alamat video YouTube atau Vimeo (atau kode `<iframe>`
 *   utuh) menjadi alamat sematan resmi yang diizinkan CSP `frame-src`.
 */
final class JendelaPengumuman
{
    /**
     * Jenis media => label di formulir admin.
     *
     * @var array<string, string>
     */
    public const MEDIA = [
        'tanpa'   => 'Tanpa media',
        'gambar'  => 'Gambar',
        'berkas'  => 'Berkas unduhan (PDF atau gambar)',
        'video'   => 'Video unggahan (MP4 atau WEBM)',
        'sematan' => 'Video YouTube atau Vimeo',
    ];

    /**
     * Tempat tampil => label di formulir admin.
     *
     * @var array<string, string>
     */
    public const HALAMAN = [
        'semua' => 'Semua halaman publik',
        'depan' => 'Hanya halaman depan',
    ];

    /**
     * Panjang terpanjang isian teks (huruf).
     *
     * @var array<string, int>
     */
    public const PANJANG = [
        'judul'            => 120,
        'isi'              => 3000,
        'keterangan_media' => 200,
        'sematan'          => 1000,
        'tombol_teks'      => 40,
        'tombol_tautan'    => TautanPengumuman::PANJANG,
    ];

    /**
     * Folder unggahan media (`Unggahan::FOLDER`).
     */
    public const FOLDER = 'pengumuman';

    /**
     * Sisi terpanjang gambar tersimpan (piksel). Jendela paling lebar sekitar
     * 640 piksel; 1600 cukup untuk layar rapat dan poster bertulisan.
     */
    public const SISI_GAMBAR = 1600;

    /**
     * Gambar boleh diunggah sampai 10 MB (foto ponsel), lalu dikecilkan ke
     * WebP; hasil simpan paling besar `Unggahan::BATAS_GAMBAR` (2 MB).
     */
    public const BATAS_UNGGAH_GAMBAR = 10 * 1024 * 1024;

    /**
     * Berkas unduhan jendela: PDF dan gambar saja.
     *
     * @var array<string, list<string>>
     */
    public const JENIS_BERKAS = [
        'pdf' => Unggahan::JENIS_BERKAS['pdf'],
        'jpg' => Unggahan::JENIS_BERKAS['jpg'],
        'png' => Unggahan::JENIS_BERKAS['png'],
    ];

    /**
     * Kunci `localStorage` tempat versi yang sudah dilihat pengunjung disimpan.
     */
    public const KUNCI_PENYIMPANAN = 'milklife-pengumuman-dilihat';

    /**
     * Nilai tersimpan, dirapikan: jenis media dan halaman di luar daftar
     * kembali ke bawaan.
     *
     * @return array{tampil: bool, judul: string, isi: string, media: string, jalur: string, keterangan_media: string, sematan: string, tombol_teks: string, tombol_tautan: string, halaman: string, putaran: int}
     */
    public static function pengaturan(): array
    {
        $media   = (string) setting('Pengumuman.media');
        $halaman = (string) setting('Pengumuman.halaman');

        return [
            'tampil'           => (bool) setting('Pengumuman.tampil'),
            'judul'            => (string) setting('Pengumuman.judul'),
            'isi'              => (string) setting('Pengumuman.isi'),
            'media'            => isset(self::MEDIA[$media]) ? $media : 'tanpa',
            'jalur'            => (string) setting('Pengumuman.jalur'),
            'keterangan_media' => (string) setting('Pengumuman.keterangan_media'),
            'sematan'          => (string) setting('Pengumuman.sematan'),
            'tombol_teks'      => (string) setting('Pengumuman.tombol_teks'),
            'tombol_tautan'    => (string) setting('Pengumuman.tombol_tautan'),
            'halaman'          => isset(self::HALAMAN[$halaman]) ? $halaman : 'semua',
            'putaran'          => (int) setting('Pengumuman.putaran'),
        ];
    }

    /**
     * Sidik isi jendela (16 huruf heksadesimal). Tempat tampil dan sakelar
     * tidak ikut, jadi menyalakan ulang tidak membuat jendela tampil lagi.
     *
     * @param array<string, mixed> $p `pengaturan()`
     */
    public static function versi(array $p): string
    {
        $bagian = [];

        foreach (['judul', 'isi', 'media', 'jalur', 'keterangan_media', 'sematan', 'tombol_teks', 'tombol_tautan', 'putaran'] as $kunci) {
            $bagian[] = (string) ($p[$kunci] ?? '');
        }

        return substr(hash('sha256', implode("\x1F", $bagian)), 0, 16);
    }

    /**
     * Isi jendela siap tampil, atau `null` bila tidak tampil. `$pratinjau`
     * true mengabaikan sakelar (pratinjau di panel admin).
     *
     * @return array{judul: string, isi_html: string, media: string, gambar: string|null, keterangan_media: string, berkas: array{alamat: string, jenis: string, ukuran: string, nama: string, nama_simpan: string, lihat: bool}|null, video: array{alamat: string, jenis: string}|null, sematan: string|null, penyedia: string, tombol: array{teks: string, alamat: string, luar: bool}|null, halaman: string, versi: string}|null
     */
    public static function data(bool $pratinjau = false, ?Unggahan $unggahan = null): ?array
    {
        $p = self::pengaturan();

        if ((! $p['tampil'] && ! $pratinjau) || trim($p['judul']) === '') {
            return null;
        }

        $unggahan ??= new Unggahan();
        $adaBerkas = in_array($p['media'], ['gambar', 'berkas', 'video'], true) && $unggahan->ada($p['jalur']);
        $jenis     = $adaBerkas ? $unggahan->jenis($p['jalur']) : '';
        $media     = $p['media'];

        if (in_array($media, ['gambar', 'berkas', 'video'], true) && ! $adaBerkas) {
            $media = 'tanpa';
        }

        $sematan = $media === 'sematan' ? self::alamatSematan($p['sematan']) : null;

        if ($media === 'sematan' && $sematan === null) {
            $media = 'tanpa';
        }

        $berkas = null;

        if ($media === 'berkas') {
            $nama   = trim($p['keterangan_media']) !== '' ? trim($p['keterangan_media']) : 'Berkas pengumuman';
            $berkas = [
                'alamat'      => base_url($p['jalur']),
                'jenis'       => $jenis,
                'ukuran'      => Unggahan::ukuranTeks((int) $unggahan->ukuran($p['jalur'])),
                'nama'        => $nama,
                'nama_simpan' => self::namaSimpan($nama, $jenis),
                'lihat'       => BerkasUnduhan::pratinjau($jenis) !== null,
            ];
        }

        $tombol = null;

        if (trim($p['tombol_teks']) !== '' && TautanPengumuman::sah($p['tombol_tautan'])) {
            $tombol = [
                'teks'   => trim($p['tombol_teks']),
                'alamat' => TautanPengumuman::alamat($p['tombol_tautan']),
                'luar'   => TautanPengumuman::luar($p['tombol_tautan']),
            ];
        }

        return [
            'judul'            => trim($p['judul']),
            'isi_html'         => trim($p['isi']) === '' ? '' : JawabanFaq::rapikanTautan(MarkdownSederhana::html($p['isi'])),
            'media'            => $media,
            'gambar'           => $media === 'gambar' ? base_url($p['jalur']) : null,
            'keterangan_media' => trim($p['keterangan_media']),
            'berkas'           => $berkas,
            'video'            => $media === 'video' ? ['alamat' => base_url($p['jalur']), 'jenis' => $jenis === 'WEBM' ? 'video/webm' : 'video/mp4'] : null,
            'sematan'          => $sematan,
            'penyedia'         => $sematan === null ? '' : (str_contains($sematan, 'vimeo') ? 'Vimeo' : 'YouTube'),
            'tombol'           => $tombol,
            'halaman'          => $p['halaman'],
            'versi'            => self::versi($p),
        ];
    }

    /**
     * Apakah jendela tampil di alamat `$uri` (`uri_string()`): semua halaman,
     * atau hanya halaman depan.
     *
     * @param array{halaman: string} $data `data()`
     */
    public static function tampilDi(array $data, string $uri): bool
    {
        return $data['halaman'] !== 'depan' || trim($uri, '/') === '';
    }

    /**
     * Alamat sematan resmi dari alamat video YouTube atau Vimeo, atau dari
     * kode `<iframe>` utuh. Hanya `https://`. `null` bila bukan video YouTube
     * atau Vimeo yang dikenali.
     *
     *     alamatSematan('https://youtu.be/dQw4w9WgXcQ');       // https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ
     *     alamatSematan('https://vimeo.com/76979871');         // https://player.vimeo.com/video/76979871
     *     alamatSematan('https://vimeo.com/76979871/abc123de'); // https://player.vimeo.com/video/76979871?h=abc123de
     */
    public static function alamatSematan(string $isian): ?string
    {
        $isian = trim($isian);

        if (stripos($isian, '<iframe') !== false) {
            if (preg_match('/\ssrc\s*=\s*("([^"]*)"|\'([^\']*)\')/i', $isian, $cocok) !== 1) {
                return null;
            }

            $isian = html_entity_decode(($cocok[2] ?? '') !== '' ? $cocok[2] : ($cocok[3] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        if ($isian === '' || mb_strlen($isian) > self::PANJANG['sematan'] || preg_match('/\s/u', $isian) === 1 || ! str_starts_with(strtolower($isian), 'https://')) {
            return null;
        }

        $bagian = parse_url($isian);

        if (! is_array($bagian) || isset($bagian['user']) || isset($bagian['pass']) || isset($bagian['port'])) {
            return null;
        }

        $host  = (string) preg_replace('/^(www|m)\./', '', strtolower($bagian['host'] ?? ''));
        $jalur = trim($bagian['path'] ?? '', '/');
        parse_str($bagian['query'] ?? '', $kueri);

        if (in_array($host, ['youtube.com', 'youtube-nocookie.com', 'youtu.be', 'music.youtube.com'], true)) {
            $id = null;

            if ($host === 'youtu.be') {
                $id = explode('/', $jalur)[0];
            } elseif ($jalur === 'watch') {
                $id = is_string($kueri['v'] ?? null) ? $kueri['v'] : null;
            } elseif (preg_match('#^(embed|shorts|live|v)/([^/]+)$#', $jalur, $cocok) === 1) {
                $id = $cocok[2];
            }

            return is_string($id) && preg_match('/^[A-Za-z0-9_-]{11}$/', $id) === 1
                ? 'https://www.youtube-nocookie.com/embed/' . $id
                : null;
        }

        if ($host === 'vimeo.com' || $host === 'player.vimeo.com') {
            $pola = $host === 'player.vimeo.com'
                ? '#^video/(\d{1,12})$#'
                : '#^(?:(?:channels/[\w-]+|groups/[\w-]+/videos|album/\d+/video|showcase/\d+/video)/)?(\d{1,12})(?:/([a-f0-9]{6,20}))?$#i';

            if (preg_match($pola, $jalur, $cocok) !== 1) {
                return null;
            }

            $kunci = $cocok[2] ?? '';

            if ($kunci === '' && is_string($kueri['h'] ?? null) && preg_match('/^[a-f0-9]{6,20}$/i', $kueri['h']) === 1) {
                $kunci = $kueri['h'];
            }

            return 'https://player.vimeo.com/video/' . $cocok[1] . ($kunci === '' ? '' : '?h=' . strtolower($kunci));
        }

        return null;
    }

    /**
     * Nama berkas saat diunduh: dari nama yang ditulis admin, huruf kecil
     * bersambung tanda hubung, ditambah ekstensi.
     */
    private static function namaSimpan(string $nama, string $jenis): string
    {
        $dasar = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($nama)), '-');

        return ($dasar === '' ? 'pengumuman' : mb_substr($dasar, 0, 80)) . '.' . strtolower($jenis);
    }
}
