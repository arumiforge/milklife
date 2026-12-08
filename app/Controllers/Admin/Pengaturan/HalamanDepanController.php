<?php

namespace App\Controllers\Admin\Pengaturan;

use App\Controllers\BaseController;
use App\Libraries\CarouselHalamanDepan;
use App\Libraries\MenuPublik;
use App\Libraries\NomorWa;
use App\Libraries\Panel\JendelaPesan;
use App\Libraries\Panel\PilPengaturan;
use App\Libraries\PetaLokasi;
use App\Libraries\TombolMenuPublik;
use App\Libraries\Unggahan;
use App\Libraries\VarianFoto;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;

/**
 * Pengaturan isi halaman depan: `GET` dan `POST /admin/pengaturan/halaman-depan`.
 *
 * Menyimpan gambar kepala, tiga logo, judul, teks, footer, nomor WA tanya
 * admin, pesan tanya admin, pesan bagikan (kunci `HalamanDepan.*` di
 * rencana Tahap 2), dan sakelar tampil-tidaknya biaya di bagian lomba
 * (`HalamanDepan.tampilkan_biaya`), serta alamat embed dan tautan peta lokasi
 * (`HalamanDepan.peta_embed`, `HalamanDepan.peta_tautan`, F10-02), serta bagian
 * Tombol dan menu (F16-02, K319): tombol kanan kepala, tombol hero utama dan
 * kedua (`HalamanDepan.tombol_kepala`, `tombol_hero`, `tombol_hero_kedua`),
 * label penggantinya (`HalamanDepan.label_tombol_*`), dan tempat tiap butir
 * menu (`HalamanDepan.menu_<kunci>`). Centang Menu Lainnya lama
 * (`HalamanDepan.bilah_atas_<kunci>`) hanya dibaca sebagai pilihan awal
 * (`MenuPublik::pilihan()`) dan dihapus saat disimpan.
 *
 * Pil (F16-09, K325, `PIL`, alamat `?tab=<kunci>`): halaman hanya merender
 * pil yang dibuka. Formulir isi membawa isian tersembunyi `tab`; yang
 * diperiksa dan disimpan hanya isian pil itu, isian pil lain tidak berubah.
 * Kiriman tanpa `tab` (formulir lama) menyimpan semua isian seperti
 * sebelumnya. Simpan kembali ke pil yang sama; isian salah membuka pil
 * tempat isian itu. Carousel (`CarouselController`), Halaman Peserta, dan
 * Halaman Jadwal punya formulir sendiri dan kembali ke pilnya lewat `pil()`.
 *
 * - Semua isian boleh kosong; yang diisi harus benar.
 * - Nomor WA disimpan dalam bentuk baku `628…` (`NomorWa::normalkan()`).
 * - Gambar diunggah lewat `App\Libraries\Unggahan` (folder `halaman-depan`).
 *   Berkas lama dihapus setelah yang baru tersimpan, atau saat admin
 *   mencentang "Hapus gambar". Bila satu isian salah, tidak ada yang disimpan,
 *   termasuk gambar.
 */
class HalamanDepanController extends BaseController
{
    private const ALAMAT = 'admin/pengaturan/halaman-depan';

    /**
     * Pil halaman (F16-09): kunci => label, nama isian formulir isi di pil
     * itu, dan id bagian (jangkar tautan lama). Butir menu `menu_<kunci>`
     * ikut pil `tombol` walau tidak ditulis di sini (tidak pernah salah).
     *
     * @var array<string, array{label: string, isian?: list<string>, jangkar?: list<string>}>
     */
    public const PIL = [
        'gambar' => [
            'label'   => 'Gambar dan teks',
            'isian'   => ['gambar_kepala', 'logo_persegi', 'logo_persegi_panjang', 'logo_djarum', 'judul', 'teks', 'footer'],
            'jangkar' => ['gambar-logo', 'judul-teks'],
        ],
        'tombol' => [
            'label'   => 'Tombol dan menu',
            'isian'   => ['tombol_kepala', 'tombol_hero', 'tombol_hero_kedua', 'label_tombol_kepala', 'label_tombol_hero', 'label_tombol_hero_kedua', 'nomor_wa_tanya', 'pesan_tanya', 'pesan_bagikan'],
            'jangkar' => ['tombol-menu', 'tombol-wa'],
        ],
        'lomba' => [
            'label'   => 'Bagian lomba',
            'isian'   => ['tampilkan_biaya', 'hasil_di_atas'],
            'jangkar' => ['bagian-lomba'],
        ],
        'carousel' => [
            'label'   => 'Foto carousel',
            'jangkar' => ['carousel'],
        ],
        'peta' => [
            'label'   => 'Peta lokasi',
            'isian'   => ['peta_embed', 'peta_tautan'],
            'jangkar' => ['peta-lokasi'],
        ],
        'halaman' => [
            'label'   => 'Halaman Peserta dan Jadwal',
            'jangkar' => ['halaman-peserta', 'halaman-jadwal'],
        ],
    ];

    private const FOLDER_UNGGAHAN = 'halaman-depan';

    /**
     * Kotak gambar: kunci pengaturan (sama dengan nama kotak unggah) => label,
     * rasio kotak pratinjau (`tata_letak/_tanpa_gambar`), dan saran ukuran.
     *
     * @var array<string, array{label: string, rasio: string, saran: string}>
     */
    public const GAMBAR = [
        'gambar_kepala' => [
            'label' => 'Gambar kepala',
            'rasio' => '21x9',
            'saran' => 'Tampil di bagian pembuka halaman depan hanya bila carousel belum berisi foto. Foto dipotong otomatis supaya memenuhi bingkainya, jadi letakkan atlet di tengah foto. Pilih foto mendatar tanpa tulisan, paling kecil 1600 × 900 piksel.',
        ],
        'logo_persegi' => [
            'label' => 'Logo persegi',
            'rasio' => '1x1',
            'saran' => 'Logo MilkLife berbentuk persegi, juga dipakai di bukti pendaftaran. Misalnya 500 × 500 piksel.',
        ],
        'logo_persegi_panjang' => [
            'label' => 'Logo persegi panjang',
            'rasio' => '16x9',
            'saran' => 'Logo MilkLife mendatar, misalnya 800 × 300 piksel.',
        ],
        'logo_djarum' => [
            'label' => 'Logo Bakti Olahraga Djarum Foundation',
            'rasio' => '16x9',
            'saran' => 'Logo penyelenggara, misalnya 800 × 300 piksel.',
        ],
    ];

    /**
     * Kotak teks: kunci pengaturan => panjang paling banyak.
     */
    /**
     * Label pengganti tombol: kunci pilihan => sebutan di pesan galat.
     */
    private const LABEL_TOMBOL = [
        'label_kepala'     => 'Label tombol kepala',
        'label_hero'       => 'Label tombol utama pembuka',
        'label_hero_kedua' => 'Label tombol kedua pembuka',
    ];

    private const BATAS_TEKS = [
        'judul'         => 150,
        'teks'          => 2000,
        'footer'        => 500,
        'pesan_tanya'   => 1000,
        'pesan_bagikan' => 1000,
    ];

    /**
     * Pil halaman ini (F16-09), juga untuk alamat kembali formulir lain di
     * halaman ini (carousel, Halaman Peserta, Halaman Jadwal).
     */
    public static function pil(): PilPengaturan
    {
        return new PilPengaturan(self::ALAMAT, self::PIL);
    }

    public function index(): string
    {
        return $this->tampilkan(self::isianTersimpan(), [], [], (bool) setting('HalamanDepan.tampilkan_biaya'), (bool) setting('HalamanDepan.hasil_di_atas'), MenuPublik::pilihan());
    }

    public function simpan(): ResponseInterface|string
    {
        $pil   = self::pil();
        $kirim = $pil->dikirim();

        // Isian pil lain tidak ikut kiriman: tetap memakai nilai tersimpan dan tidak disimpan ulang.
        $ikut  = static fn (string $nama): bool => $kirim === null || in_array($nama, $pil->isian($kirim), true);
        $isian = self::isianTersimpan();
        $sebelum = self::keadaan();

        foreach ([
            'judul'          => static fn (string $t): string => trim($t),
            'teks'           => self::rapikanTeks(...),
            'footer'         => self::rapikanTeks(...),
            'nomor_wa_tanya' => static fn (string $t): string => trim($t),
            'pesan_tanya'    => self::rapikanTeks(...),
            'pesan_bagikan'  => self::rapikanTeks(...),
            'peta_embed'     => PetaLokasi::rapikanEmbed(...),
            'peta_tautan'    => static fn (string $t): string => trim($t),
        ] as $kunci => $rapikan) {
            if ($ikut($kunci)) {
                $isian[$kunci] = $rapikan((string) $this->request->getPost($kunci));
            }
        }

        // Kotak centang: tidak terkirim sama sekali bila tidak dicentang.
        $tampilkanBiaya = $ikut('tampilkan_biaya') ? $this->request->getPost('tampilkan_biaya') === '1' : (bool) setting('HalamanDepan.tampilkan_biaya');
        $hasilDiAtas    = $ikut('hasil_di_atas') ? $this->request->getPost('hasil_di_atas') === '1' : (bool) setting('HalamanDepan.hasil_di_atas');
        $pilihanMenu    = $ikut('tombol_kepala') ? $this->pilihanMenuDariIsian() : MenuPublik::pilihan();

        $sebutan = [
            'judul'         => 'Judul',
            'teks'          => 'Teks pengantar',
            'footer'        => 'Teks kaki halaman',
            'pesan_tanya'   => 'Pesan tanya admin',
            'pesan_bagikan' => 'Pesan bagikan',
        ];

        $aturan = [];
        foreach (self::BATAS_TEKS as $kunci => $batas) {
            if (! $ikut($kunci)) {
                continue;
            }

            $aturan[$kunci] = [
                'rules'  => 'permit_empty|max_length[' . $batas . ']',
                'errors' => ['max_length' => $sebutan[$kunci] . ' terlalu panjang. Persingkat menjadi paling banyak ' . number_format($batas, 0, ',', '.') . ' huruf.'],
            ];
        }

        $galat = $aturan === [] || $this->validateData($isian, $aturan) ? [] : $this->validator->getErrors();

        // Label pengganti tombol (F16-02): kosong = label bawaan.
        foreach (self::LABEL_TOMBOL as $kunci => $sebutanLabel) {
            if ($ikut('label_tombol_' . substr($kunci, 6)) && mb_strlen($pilihanMenu[$kunci]) > TombolMenuPublik::BATAS_LABEL) {
                $galat['label_tombol_' . substr($kunci, 6)] = $sebutanLabel . ' terlalu panjang. Persingkat menjadi paling banyak ' . TombolMenuPublik::BATAS_LABEL . ' huruf.';
            }
        }

        $nomorWa = '';
        if ($ikut('nomor_wa_tanya') && $isian['nomor_wa_tanya'] !== '') {
            $nomorWa = (string) NomorWa::normalkan($isian['nomor_wa_tanya']);

            if ($nomorWa === '') {
                $galat['nomor_wa_tanya'] = NomorWa::PESAN_GALAT;
            }
        }

        // Peta lokasi (F10-02): kosong boleh (bagian Lokasi atau tautannya tidak tampil).
        if ($ikut('peta_embed') && $isian['peta_embed'] !== '' && ! PetaLokasi::embedSah($isian['peta_embed'])) {
            $galat['peta_embed'] = PetaLokasi::GALAT_EMBED;
        }
        if ($ikut('peta_tautan') && $isian['peta_tautan'] !== '' && ! PetaLokasi::tautanSah($isian['peta_tautan'])) {
            $galat['peta_tautan'] = PetaLokasi::GALAT_TAUTAN;
        }

        $unggahan    = new Unggahan();
        $gambarBaru  = [];
        $dipilihSah  = [];

        foreach (array_keys(self::GAMBAR) as $kunci) {
            $berkas = $ikut($kunci) ? $this->request->getFile($kunci) : null;

            if (! Unggahan::dipilih($berkas)) {
                continue;
            }

            $pesan = $unggahan->periksaGambar($berkas);

            if ($pesan !== null) {
                $galat[$kunci] = self::GAMBAR[$kunci]['label'] . ': ' . $pesan;
            } else {
                $gambarBaru[$kunci] = $berkas;
                $dipilihSah[]       = self::GAMBAR[$kunci]['label'];
            }
        }

        if ($galat !== []) {
            return $this->tampilkan($isian, $galat, $dipilihSah, $tampilkanBiaya, $hasilDiAtas, $pilihanMenu, $pil->pilGalat($galat, $kirim));
        }

        // Simpan semua gambar baru dulu. Bila satu gagal, yang sudah tersimpan
        // dibuang lagi supaya tidak ada berkas yatim dan pengaturan tidak berubah.
        $jalurBaru = [];

        foreach ($gambarBaru as $kunci => $berkas) {
            try {
                $jalurBaru[$kunci] = $unggahan->simpanGambar($berkas, self::FOLDER_UNGGAHAN);
            } catch (RuntimeException $e) {
                foreach ($jalurBaru as $jalur) {
                    $unggahan->hapus($jalur);
                }

                return $this->tampilkan($isian, [$kunci => self::GAMBAR[$kunci]['label'] . ': ' . $e->getMessage()], [], $tampilkanBiaya, $hasilDiAtas, $pilihanMenu, 'gambar');
            }
        }

        foreach (array_keys(self::BATAS_TEKS) as $kunci) {
            if ($ikut($kunci)) {
                setting('HalamanDepan.' . $kunci, $isian[$kunci]);
            }
        }

        if ($ikut('nomor_wa_tanya')) {
            setting('HalamanDepan.nomor_wa_tanya', $nomorWa);
        }

        if ($ikut('tampilkan_biaya')) {
            setting('HalamanDepan.tampilkan_biaya', $tampilkanBiaya);
            setting('HalamanDepan.hasil_di_atas', $hasilDiAtas);
        }

        if ($ikut('peta_embed')) {
            setting('HalamanDepan.peta_embed', $isian['peta_embed']);
            setting('HalamanDepan.peta_tautan', $isian['peta_tautan']);
        }

        if ($ikut('tombol_kepala')) {
            $this->simpanTombolMenu($pilihanMenu);
        }

        // Berkas lama dibuang setelah yang baru tersimpan. Gambar baru
        // mengalahkan centang "Hapus gambar" pada kotak yang sama.
        foreach (array_keys(self::GAMBAR) as $kunci) {
            if (! $ikut($kunci)) {
                continue;
            }

            $lama = (string) setting('HalamanDepan.' . $kunci);

            if (isset($jalurBaru[$kunci])) {
                setting('HalamanDepan.' . $kunci, $jalurBaru[$kunci]);
                VarianFoto::hapus($lama);
                $unggahan->hapus($lama);
            } elseif ($this->request->getPost('hapus_' . $kunci) === '1' && $lama !== '') {
                setting('HalamanDepan.' . $kunci, '');
                VarianFoto::hapus($lama);
                $unggahan->hapus($lama);
            }
        }

        return redirect()->to($kirim === null ? self::ALAMAT : $pil->alamat($kirim))->with('pesan_jendela', JendelaPesan::simpan(
            'Isi halaman depan disimpan',
            JendelaPesan::perubahan($sebelum, self::keadaan(), self::labelPerubahan()),
        ));
    }

    /**
     * Semua nilai tersimpan halaman ini, untuk rincian jendela pesan (F16-06, K322).
     *
     * @return array<string, mixed>
     */
    private static function keadaan(): array
    {
        $keadaan = self::isianTersimpan() + [
            'tampilkan_biaya' => (bool) setting('HalamanDepan.tampilkan_biaya'),
            'hasil_di_atas'   => (bool) setting('HalamanDepan.hasil_di_atas'),
            'tombol_menu'     => (string) json_encode(MenuPublik::pilihan()),
        ];

        foreach (array_keys(self::GAMBAR) as $kunci) {
            $keadaan[$kunci] = (string) setting('HalamanDepan.' . $kunci);
        }

        return $keadaan;
    }

    /**
     * @return array<string, string|array{0: string, 1: array<string, string>|string}>
     */
    private static function labelPerubahan(): array
    {
        $label = [];

        foreach (self::GAMBAR as $kunci => $gambar) {
            $label[$kunci] = [$gambar['label'], 'ringkas'];
        }

        return $label + [
            'judul'           => 'Judul',
            'teks'            => ['Teks pengantar', 'ringkas'],
            'footer'          => ['Teks kaki halaman', 'ringkas'],
            'tombol_menu'     => ['Tombol dan menu', 'ringkas'],
            'nomor_wa_tanya'  => 'Nomor WhatsApp tanya admin',
            'pesan_tanya'     => ['Pesan tanya admin', 'ringkas'],
            'pesan_bagikan'   => ['Pesan bagikan', 'ringkas'],
            'tampilkan_biaya' => ['Tampilkan biaya di halaman depan', JendelaPesan::YA_TIDAK],
            'hasil_di_atas'   => ['Tampilkan hasil di atas', JendelaPesan::YA_TIDAK],
            'peta_embed'      => ['Peta lokasi', 'ringkas'],
            'peta_tautan'     => ['Tautan peta', 'ringkas'],
        ];
    }

    /**
     * Nilai tersimpan formulir isi (teks, nomor WA dalam bentuk tampilan, peta).
     *
     * @return array<string, string>
     */
    private static function isianTersimpan(): array
    {
        $isian = [];

        foreach (array_keys(self::BATAS_TEKS) as $kunci) {
            $isian[$kunci] = (string) setting('HalamanDepan.' . $kunci);
        }

        $nomorWa                 = (string) setting('HalamanDepan.nomor_wa_tanya');
        $isian['nomor_wa_tanya'] = $nomorWa === '' ? '' : NomorWa::tampilan($nomorWa);
        $isian['peta_embed']     = (string) setting('HalamanDepan.peta_embed');
        $isian['peta_tautan']    = (string) setting('HalamanDepan.peta_tautan');

        return $isian;
    }

    /**
     * Simpan bagian Tombol dan menu (F16-02). Centang Menu Lainnya lama tidak dipakai lagi.
     *
     * @param array{tombol_kepala: string, tombol_hero: string, tombol_hero_kedua: string, label_kepala: string, label_hero: string, label_hero_kedua: string, menu: array<string, string>} $pilihanMenu
     */
    private function simpanTombolMenu(array $pilihanMenu): void
    {
        setting('HalamanDepan.tombol_kepala', $pilihanMenu['tombol_kepala']);
        setting('HalamanDepan.tombol_hero', $pilihanMenu['tombol_hero']);
        setting('HalamanDepan.tombol_hero_kedua', $pilihanMenu['tombol_hero_kedua']);
        setting('HalamanDepan.label_tombol_kepala', $pilihanMenu['label_kepala']);
        setting('HalamanDepan.label_tombol_hero', $pilihanMenu['label_hero']);
        setting('HalamanDepan.label_tombol_hero_kedua', $pilihanMenu['label_hero_kedua']);

        foreach ($pilihanMenu['menu'] as $kunci => $tempat) {
            setting('HalamanDepan.menu_' . $kunci, $tempat);
        }

        foreach (MenuPublik::BILAH_ATAS_LAMA as $kunci) {
            service('settings')->forget('HalamanDepan.bilah_atas_' . $kunci);
        }
    }

    /**
     * Pilihan bagian Tombol dan menu dari isian formulir; pilihan yang tidak
     * dikenal menjadi Otomatis.
     *
     * @return array{tombol_kepala: string, tombol_hero: string, tombol_hero_kedua: string, label_kepala: string, label_hero: string, label_hero_kedua: string, menu: array<string, string>}
     */
    private function pilihanMenuDariIsian(): array
    {
        $pilihan = [
            'tombol_kepala'     => TombolMenuPublik::rapikanTombol($this->request->getPost('tombol_kepala')),
            'tombol_hero'       => TombolMenuPublik::rapikanTombol($this->request->getPost('tombol_hero')),
            'tombol_hero_kedua' => TombolMenuPublik::rapikanTombol($this->request->getPost('tombol_hero_kedua')),
            'label_kepala'      => trim((string) $this->request->getPost('label_tombol_kepala')),
            'label_hero'        => trim((string) $this->request->getPost('label_tombol_hero')),
            'label_hero_kedua'  => trim((string) $this->request->getPost('label_tombol_hero_kedua')),
            'menu'              => [],
        ];

        foreach (array_keys(TombolMenuPublik::MENU) as $kunci) {
            $pilihan['menu'][$kunci] = TombolMenuPublik::rapikanTempat($kunci, $this->request->getPost('menu_' . $kunci));
        }

        return $pilihan;
    }

    /**
     * Ringkasan "Yang tampil sekarang" di bagian Tombol dan menu: hasil
     * pilihan tersimpan untuk keadaan saat ini.
     *
     * @return array{keadaan: string, kepala: list<string>, hero: list<string>, utama: list<string>, lainnya: list<string>, bawah: string}
     */
    private static function ringkasanTombolMenu(TombolMenuPublik $aturan): array
    {
        $bawah = MenuPublik::bawah($aturan);

        return [
            'keadaan' => TombolMenuPublik::KEADAAN[$aturan->keadaan()],
            'kepala'  => array_column(MenuPublik::tombol($aturan), 'label'),
            'hero'    => array_column($aturan->tombolHero(), 'label'),
            'utama'   => array_column(MenuPublik::utama($aturan), 'label'),
            'lainnya' => [
                ...array_column(MenuPublik::lainnya($aturan), 'label'),
                ...array_map(static fn (string $k): string => TombolMenuPublik::MENU[$k]['label'], MenuPublik::tombolLainnya($aturan)),
            ],
            'bawah' => $bawah[1]['label'] === 'Cek' ? 'Cek Pendaftaran' : $bawah[1]['label'],
        ];
    }

    /**
     * Akhir baris dibakukan menjadi `\n`, spasi di awal dan akhir dibuang.
     */
    private static function rapikanTeks(string $teks): string
    {
        return trim(str_replace(["\r\n", "\r"], "\n", $teks));
    }

    /**
     * @param array<string, string> $isian
     * @param array<string, string> $galat
     * @param list<string>          $gambarPerluDipilihLagi label gambar sah yang belum tersimpan karena isian lain salah
     * @param bool                  $tampilkanBiaya         keadaan sakelar biaya di bagian lomba
     * @param bool                  $hasilDiAtas            keadaan sakelar hasil di atas (hari lomba, K143)
     * @param array<string, mixed>  $pilihanMenu            pilihan bagian Tombol dan menu (F16-02, `MenuPublik::pilihan()`)
     * @param string|null           $pilAktif               pil yang dibuka; `null` = dari `?tab=`
     */
    private function tampilkan(array $isian, array $galat = [], array $gambarPerluDipilihLagi = [], bool $tampilkanBiaya = true, bool $hasilDiAtas = false, array $pilihanMenu = [], ?string $pilAktif = null): string
    {
        $pil      = self::pil();
        $pilAktif = $pil->aktif($pilAktif);

        // Ringkasan dan keterangan halaman mati dari pilihan tersimpan (bukan isian yang belum tersimpan).
        $aturanMenu = MenuPublik::aturan();

        $unggahan = new Unggahan();
        $gambar   = [];

        foreach (self::GAMBAR as $kunci => $keterangan) {
            $jalur          = (string) setting('HalamanDepan.' . $kunci);
            $gambar[$kunci] = $keterangan + ['jalur' => $unggahan->ada($jalur) ? $jalur : ''];
        }

        // Foto carousel (F9-03, `CarouselController`); foto yang berkasnya hilang tetap tampil supaya bisa dihapus.
        $carousel = array_map(
            static fn (array $butir): array => $butir + ['ada' => $unggahan->ada($butir['berkas'])],
            CarouselHalamanDepan::tersimpan() ?? [],
        );

        return view('admin/pengaturan/halaman_depan', [
            'pil'                    => $pil,
            'pilAktif'               => $pilAktif,
            'carousel'               => $carousel,
            'isian'                  => $isian,
            'galat'                  => $galat,
            'gambar'                 => $gambar,
            'gambarPerluDipilihLagi' => $gambarPerluDipilihLagi,
            'tampilkanBiaya'         => $tampilkanBiaya,
            'hasilDiAtas'            => $hasilDiAtas,
            'pilihanMenu'            => $pilihanMenu + MenuPublik::pilihan(),
            'aturanMenu'             => $aturanMenu,
            'ringkasanMenu'          => self::ringkasanTombolMenu($aturanMenu),
        ]);
    }
}
