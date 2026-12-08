<?php

namespace App\Controllers\Admin\Pengaturan;

use App\Controllers\BaseController;
use App\Filters\BatasUnggahFilter;
use App\Libraries\Panel\PilPengaturan;
use App\Libraries\Panel\RiwayatAdmin;
use App\Libraries\Pengumuman\JendelaKeputusan;
use App\Libraries\Pengumuman\JendelaPengumuman;
use App\Libraries\Pengumuman\TautanPengumuman;
use App\Libraries\Unggahan;
use CodeIgniter\HTTP\RedirectResponse;
use RuntimeException;

/**
 * Pengaturan > Pengumuman: `/admin/pengaturan/pengumuman` (F12-06, K202).
 *
 * Satu formulir untuk jendela pengumuman di tengah halaman publik: sakelar
 * (bawaan mati), judul, isi Markdown sederhana, satu jenis media, tombol
 * tindakan opsional, tempat tampil, dan "Tampilkan lagi". Kunci
 * `Pengumuman.*` (`Config\Pengumuman`), dibaca `JendelaPengumuman`.
 *
 * Media unggahan disimpan di `unggahan/pengumuman/` (`Unggahan`, ikut
 * cadangan panel): gambar dikecilkan ke WebP 1600 piksel (unggah sampai
 * 10 MB, hasil paling besar 2 MB), berkas unduhan PDF atau gambar sampai
 * 10 MB, dan video MP4 atau WEBM sampai 50 MB (dibatasi juga batas unggah
 * server). Berkas lama dihapus setelah penggantinya tersimpan, atau bila
 * jenis media diganti ke yang tanpa berkas.
 *
 * Di atas formulir ada daftar jendela pengunjung (F13-14, K235,
 * `daftarJendela()`): jendela keputusan panitia (`KeputusanPanitiaController`)
 * dan jendela pengumuman, masing-masing dengan sakelar Aktif/Nonaktif dan
 * tombol Ubah. `tampil` menyalakan atau mematikan jendela pengumuman. Simpan
 * dan sakelar dicatat di Riwayat (`RiwayatAdmin::JENDELA_*`).
 *
 * Pil (F16-09, K325, `PIL`): Jendela untuk pengunjung (daftar), Jendela
 * pengumuman (formulir), dan Pratinjau. Simpan dan isian salah membuka pil
 * Jendela pengumuman; sakelar kembali ke pil Jendela untuk pengunjung.
 */
class PengumumanController extends BaseController
{
    private const ALAMAT = 'admin/pengaturan/pengumuman';

    /**
     * Pil halaman (F16-09): kunci => label, isian formulir, id bagian (jangkar tautan lama).
     *
     * @var array<string, array{label: string, isian?: list<string>, jangkar?: list<string>}>
     */
    public const PIL = [
        'jendela' => [
            'label'   => 'Jendela untuk pengunjung',
            'jangkar' => ['jendela-pengunjung'],
        ],
        'pengumuman' => [
            'label'   => 'Jendela pengumuman',
            'isian'   => ['tampil', 'halaman', 'judul', 'isi_teks', 'media', 'berkas_media', 'sematan', 'keterangan_media', 'tombol_teks', 'tombol_tautan', 'tampilkan_lagi'],
            'jangkar' => ['formulir-pengumuman', 'judul'],
        ],
        'pratinjau' => [
            'label'   => 'Pratinjau',
            'jangkar' => ['pratinjau-pengumuman'],
        ],
    ];

    /**
     * Pil halaman ini (F16-09), juga untuk alamat kembali `KeputusanPanitiaController`.
     */
    public static function pil(): PilPengaturan
    {
        return new PilPengaturan(self::ALAMAT, self::PIL);
    }

    /**
     * Kotak unggah media di formulir.
     */
    private const KOTAK_BERKAS = 'berkas_media';

    public function index(): string
    {
        $p = JendelaPengumuman::pengaturan();

        return $this->tampilkan([
            'tampil'           => $p['tampil'],
            'judul'            => $p['judul'],
            'isi'              => $p['isi'],
            'media'            => $p['media'],
            'keterangan_media' => $p['keterangan_media'],
            'sematan'          => $p['sematan'],
            'tombol_teks'      => $p['tombol_teks'],
            'tombol_tautan'    => $p['tombol_tautan'],
            'halaman'          => $p['halaman'],
        ]);
    }

    /**
     * @return RedirectResponse|string
     */
    public function simpan()
    {
        $teks  = fn (string $kotak): string => is_string($nilai = $this->request->getPost($kotak)) ? $nilai : '';
        $satu  = static fn (string $nilai): string => trim((string) preg_replace('/\s+/u', ' ', $nilai));
        $media = $teks('media');
        $tempat = $teks('halaman');

        $isian = [
            'tampil'           => $this->request->getPost('tampil') === '1',
            'judul'            => $satu($teks('judul')),
            'isi'              => trim(str_replace("\r\n", "\n", $teks('isi_teks'))),
            'media'            => isset(JendelaPengumuman::MEDIA[$media]) ? $media : 'tanpa',
            'keterangan_media' => $satu($teks('keterangan_media')),
            'sematan'          => trim($teks('sematan')),
            'tombol_teks'      => $satu($teks('tombol_teks')),
            'tombol_tautan'    => trim($teks('tombol_tautan')),
            'halaman'          => isset(JendelaPengumuman::HALAMAN[$tempat]) ? $tempat : 'semua',
        ];
        $galat   = $this->periksaIsian($isian);
        $lama    = JendelaPengumuman::pengaturan();
        $berkas  = $this->request->getFile(self::KOTAK_BERKAS);
        $adaBaru = Unggahan::dipilih($berkas) && self::pakaiBerkas($isian['media']);
        $unggah  = new Unggahan();

        if ($adaBaru) {
            $pesan = $this->periksaBerkas($unggah, $isian['media']);

            if ($pesan !== null) {
                $galat[self::KOTAK_BERKAS] = $pesan;
            }
        } elseif (self::pakaiBerkas($isian['media']) && ($lama['media'] !== $isian['media'] || ! $unggah->ada($lama['jalur']))) {
            $galat[self::KOTAK_BERKAS] = match ($isian['media']) {
                'gambar' => 'Gambar belum dipilih. Pilih gambar JPG, PNG, atau WEBP.',
                'berkas' => 'Berkas belum dipilih. Pilih berkas PDF, JPG, atau PNG.',
                default  => 'Video belum dipilih. Pilih video MP4 atau WEBM.',
            };
        }

        if ($galat !== []) {
            return $this->tampilkan($isian, $galat, $adaBaru && ! isset($galat[self::KOTAK_BERKAS]), 'pengumuman');
        }

        // Berkas baru disimpan dulu; berkas lama dibuang setelah pengaturan berubah.
        $jalur = self::pakaiBerkas($isian['media']) ? $lama['jalur'] : '';

        if ($adaBaru) {
            try {
                $jalur = $this->simpanBerkas($unggah, $isian['media']);
            } catch (RuntimeException $e) {
                return $this->tampilkan($isian, [self::KOTAK_BERKAS => $e->getMessage()], false, 'pengumuman');
            }
        }

        foreach (['tampil', 'judul', 'isi', 'media', 'keterangan_media', 'tombol_teks', 'tombol_tautan', 'halaman'] as $kunci) {
            setting('Pengumuman.' . $kunci, $isian[$kunci]);
        }

        setting('Pengumuman.sematan', $isian['media'] === 'sematan' ? (string) JendelaPengumuman::alamatSematan($isian['sematan']) : '');
        setting('Pengumuman.jalur', $jalur);

        if ($lama['jalur'] !== '' && $lama['jalur'] !== $jalur) {
            $unggah->hapus($lama['jalur']);
        }

        if ($this->request->getPost('tampilkan_lagi') === '1') {
            setting('Pengumuman.putaran', max(time(), $lama['putaran'] + 1));
        }

        $catatan = 'Jendela pengumuman "' . $isian['judul'] . '" disimpan' . ($isian['tampil'] ? ', aktif' : ', nonaktif')
            . ($lama['tampil'] !== $isian['tampil'] ? ($isian['tampil'] ? ' (diaktifkan)' : ' (dinonaktifkan)') : '')
            . ($this->request->getPost('tampilkan_lagi') === '1' ? ', ditampilkan lagi untuk semua pengunjung' : '') . '.';
        (new RiwayatAdmin())->catat(null, RiwayatAdmin::TANPA_ID, RiwayatAdmin::JENDELA_UBAH, $catatan);

        return redirect()->to(self::pil()->alamat('pengumuman'))->with('pesan_jendela', pesan_jendela('Pengumuman disimpan', [], 'sukses', $isian['tampil']
                ? 'Pengumuman tersimpan dan tampil di ' . ($isian['halaman'] === 'depan' ? 'halaman depan' : 'semua halaman publik') . '. Setiap pengunjung melihatnya sekali.'
                : 'Pengumuman tersimpan. Jendela belum tampil untuk umum sampai sakelarnya dinyalakan.'));
    }

    /**
     * Sakelar jendela pengumuman dari daftar jendela pengunjung.
     */
    public function tampil(): RedirectResponse
    {
        $tampil = $this->request->getPost('tampil') === '1';
        $p      = JendelaPengumuman::pengaturan();
        $daftar = self::pil()->alamat('jendela');

        if ($tampil && trim($p['judul']) === '') {
            return redirect()->to(self::pil()->alamat('pengumuman', 'judul'))->with('pesan_galat', 'Pengumuman belum punya judul. Isi judulnya di sini, simpan, lalu aktifkan.');
        }

        if ($tampil === $p['tampil']) {
            return redirect()->to($daftar)->with('pesan_sukses', $tampil ? 'Jendela pengumuman sudah aktif.' : 'Jendela pengumuman sudah nonaktif.');
        }

        setting('Pengumuman.tampil', $tampil);
        (new RiwayatAdmin())->catat(null, RiwayatAdmin::TANPA_ID, RiwayatAdmin::JENDELA_TAMPIL, 'Jendela pengumuman "' . $p['judul'] . '" ' . ($tampil ? 'diaktifkan.' : 'dinonaktifkan.'));

        return redirect()->to($daftar)->with('pesan_sukses', $tampil
            ? 'Jendela pengumuman aktif di ' . ($p['halaman'] === 'depan' ? 'halaman depan' : 'semua halaman publik') . '. Setiap pengunjung melihatnya sekali.'
            : 'Jendela pengumuman dinonaktifkan. Isinya tetap tersimpan.');
    }

    /**
     * Daftar jendela untuk pengunjung (F13-14, K235), urut seperti di panel.
     *
     * @return list<array{kunci: string, nama: string, judul: string, aktif: bool, bisa_aktif: bool, aturan: string, catatan: string, ubah: string, sakelar: string}>
     */
    public static function daftarJendela(): array
    {
        $k = JendelaKeputusan::pengaturan();
        $p = JendelaPengumuman::pengaturan();

        return [
            [
                'kunci'      => 'keputusan',
                'nama'       => 'Keputusan resmi panitia',
                'judul'      => $k['judul'],
                'aktif'      => $k['tampil'],
                'bisa_aktif' => true,
                'aturan'     => 'Halaman depan: sekali per jam per pengunjung. Cek Pendaftaran: setiap hasil cek.',
                'catatan'    => ($k['disunting'] ? 'Teks sudah diubah admin.' : 'Teks bawaan.') . ' Teks tetapnya selalu tampil di Cek Pendaftaran dan Bantuan.',
                'ubah'       => site_url(KeputusanPanitiaController::ALAMAT),
                'sakelar'    => site_url(KeputusanPanitiaController::ALAMAT . '/tampil'),
            ],
            [
                'kunci'      => 'pengumuman',
                'nama'       => 'Pengumuman',
                'judul'      => trim($p['judul']),
                'aktif'      => $p['tampil'] && trim($p['judul']) !== '',
                'bisa_aktif' => trim($p['judul']) !== '',
                'aturan'     => ($p['halaman'] === 'depan' ? 'Hanya halaman depan' : 'Semua halaman publik') . ': sekali per versi per pengunjung, tidak bersamaan dengan jendela keputusan.',
                'catatan'    => trim($p['judul']) === '' ? 'Belum ada judul. Isi dulu di pil Jendela pengumuman.' : '',
                'ubah'       => self::pil()->alamat('pengumuman'),
                'sakelar'    => site_url(self::ALAMAT . '/tampil'),
            ],
        ];
    }

    /**
     * Batas ukuran unggah per jenis media (bita), sudah dibatasi batas unggah server.
     *
     * @return array<string, int>
     */
    public static function batasUnggah(): array
    {
        $server = self::batasServer();
        $batas  = [
            'gambar' => JendelaPengumuman::BATAS_UNGGAH_GAMBAR,
            'berkas' => Unggahan::BATAS_BERKAS,
            'video'  => Unggahan::BATAS_VIDEO,
        ];

        return $server > 0 ? array_map(static fn (int $b): int => min($b, $server), $batas) : $batas;
    }

    /**
     * Batas unggah server (bita): yang terkecil dari `upload_max_filesize`
     * dan `post_max_size`; 0 = tanpa batas.
     */
    private static function batasServer(): int
    {
        $angka = array_filter([
            BatasUnggahFilter::bitaDariIni((string) ini_get('upload_max_filesize')),
            BatasUnggahFilter::bitaDariIni((string) ini_get('post_max_size')),
        ], static fn (int $b): bool => $b > 0);

        return $angka === [] ? 0 : min($angka);
    }

    private static function pakaiBerkas(string $media): bool
    {
        return in_array($media, ['gambar', 'berkas', 'video'], true);
    }

    /**
     * @param array<string, mixed> $isian
     *
     * @return array<string, string>
     */
    private function periksaIsian(array $isian): array
    {
        $galat   = [];
        $panjang = JendelaPengumuman::PANJANG;

        if ($isian['judul'] === '' && ($isian['tampil'] || $isian['isi'] !== '')) {
            $galat['judul'] = 'Judul belum diisi. Tulis judul singkat, misalnya "Jadwal pengambilan nomor atlet (BIB)".';
        } elseif (mb_strlen($isian['judul']) > $panjang['judul']) {
            $galat['judul'] = 'Judul terlalu panjang. Persingkat menjadi paling banyak ' . $panjang['judul'] . ' huruf.';
        }

        if (mb_strlen($isian['isi']) > $panjang['isi']) {
            $galat['isi_teks'] = 'Isi terlalu panjang (' . mb_strlen($isian['isi']) . ' huruf). Persingkat menjadi paling banyak ' . $panjang['isi'] . ' huruf, atau lampirkan berkas unduhan.';
        }

        if (mb_strlen($isian['keterangan_media']) > $panjang['keterangan_media']) {
            $galat['keterangan_media'] = 'Keterangan media terlalu panjang. Persingkat menjadi paling banyak ' . $panjang['keterangan_media'] . ' huruf.';
        }

        if ($isian['media'] === 'sematan') {
            if ($isian['sematan'] === '') {
                $galat['sematan'] = 'Alamat video belum diisi. Salin alamat video dari YouTube atau Vimeo, diawali https://.';
            } elseif (JendelaPengumuman::alamatSematan($isian['sematan']) === null) {
                $galat['sematan'] = str_starts_with(strtolower($isian['sematan']), 'http://')
                    ? 'Alamat video harus diawali https:// (dengan huruf s).'
                    : 'Alamat video belum dikenali. Pakai alamat video YouTube (misalnya https://www.youtube.com/watch?v=…) atau Vimeo (misalnya https://vimeo.com/…).';
            }
        }

        if ($isian['tombol_teks'] !== '' || $isian['tombol_tautan'] !== '') {
            if ($isian['tombol_teks'] === '') {
                $galat['tombol_teks'] = 'Teks tombol belum diisi. Tulis ajakan singkat, misalnya "Lihat jadwal". Kosongkan tautannya bila tidak perlu tombol.';
            } elseif (mb_strlen($isian['tombol_teks']) > $panjang['tombol_teks']) {
                $galat['tombol_teks'] = 'Teks tombol terlalu panjang. Persingkat menjadi paling banyak ' . $panjang['tombol_teks'] . ' huruf.';
            }

            if ($isian['tombol_tautan'] === '') {
                $galat['tombol_tautan'] = 'Tautan tombol belum diisi. Tulis alamat halaman, misalnya /jadwal. Kosongkan teks tombol bila tidak perlu tombol.';
            } elseif (! TautanPengumuman::sah($isian['tombol_tautan'])) {
                $galat['tombol_tautan'] = TautanPengumuman::pesanGalat($isian['tombol_tautan']);
            }
        }

        return $galat;
    }

    private function periksaBerkas(Unggahan $unggah, string $media): ?string
    {
        $berkas = $this->request->getFile(self::KOTAK_BERKAS);
        $batas  = self::batasUnggah()[$media];

        return match ($media) {
            'gambar' => $unggah->periksaGambar($berkas, $batas),
            'berkas' => $unggah->periksaDengan($berkas, JendelaPengumuman::JENIS_BERKAS, $batas, 'berkas'),
            default  => $unggah->periksaDengan($berkas, Unggahan::JENIS_VIDEO, $batas, 'video'),
        };
    }

    /**
     * @throws RuntimeException
     */
    private function simpanBerkas(Unggahan $unggah, string $media): string
    {
        $berkas = $this->request->getFile(self::KOTAK_BERKAS);
        $batas  = self::batasUnggah()[$media];

        if ($media === 'gambar') {
            $jalur  = $unggah->simpanGambarWebp($berkas, JendelaPengumuman::FOLDER, JendelaPengumuman::SISI_GAMBAR, $batas);
            $ukuran = (int) $unggah->ukuran($jalur);

            if ($ukuran > Unggahan::BATAS_GAMBAR) {
                $unggah->hapus($jalur);

                throw new RuntimeException('Gambar masih ' . Unggahan::ukuranTeks($ukuran) . ' setelah dikecilkan, lebih dari ' . Unggahan::ukuranTeks(Unggahan::BATAS_GAMBAR) . '. Pilih gambar yang lebih sederhana atau lebih kecil.');
            }

            return $jalur;
        }

        return $media === 'berkas'
            ? $unggah->simpanDengan($berkas, JendelaPengumuman::FOLDER, JendelaPengumuman::JENIS_BERKAS, $batas, 'berkas')
            : $unggah->simpanDengan($berkas, JendelaPengumuman::FOLDER, Unggahan::JENIS_VIDEO, $batas, 'video');
    }

    /**
     * @param array<string, mixed>  $isian
     * @param array<string, string> $galat
     * @param string|null           $pilAktif pil yang dibuka; `null` = dari `?tab=`
     */
    private function tampilkan(array $isian, array $galat = [], bool $pilihUlang = false, ?string $pilAktif = null): string
    {
        $p        = JendelaPengumuman::pengaturan();
        $unggahan = new Unggahan();
        $pil      = self::pil();

        return view('admin/pengaturan/pengumuman', [
            'pil'        => $pil,
            'pilAktif'   => $pil->aktif($pilAktif),
            'isian'      => $isian,
            'galat'      => $galat,
            'pilihUlang' => $pilihUlang,
            'tersimpan'  => [
                'media' => $p['media'],
                'jalur' => $unggahan->ada($p['jalur']) ? $p['jalur'] : '',
                'jenis' => $unggahan->jenis($p['jalur']),
            ],
            'batas'      => self::batasUnggah(),
            'pratinjau'  => JendelaPengumuman::data(true, $unggahan),
            'jendela'    => self::daftarJendela(),
            'riwayat'    => (new RiwayatAdmin())->untukJendela(),
        ]);
    }
}
