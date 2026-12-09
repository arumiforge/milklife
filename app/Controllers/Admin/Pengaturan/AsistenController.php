<?php

namespace App\Controllers\Admin\Pengaturan;

use App\Controllers\BaseController;
use App\Libraries\Asisten\Asisten;
use App\Libraries\Asisten\BatasPemakaian;
use App\Libraries\Asisten\PengaturanAsisten;
use App\Libraries\Asisten\RiwayatAsisten;
use App\Libraries\KunciSesi;
use App\Libraries\Panel\JendelaPesan;
use App\Libraries\Panel\PilPengaturan;
use CodeIgniter\HTTP\RedirectResponse;
use RuntimeException;

/**
 * Pengaturan > Asisten AI (F14-16, K255): asisten "Sobat MilkLife".
 *
 * - `GET  admin/pengaturan/asisten`: sakelar, penyedia, batas, sapaan, saran.
 * - `POST admin/pengaturan/asisten`: simpan. Kunci API kosong = kunci lama
 *   tetap; kunci baru dienkripsi (`PengaturanAsisten::simpanKunci()`) dan
 *   tidak pernah ditampilkan ulang.
 * - `POST admin/pengaturan/asisten/coba`: kirim satu pertanyaan uji dengan
 *   pengaturan tersimpan.
 * - `POST admin/pengaturan/asisten/hapus-kunci`: hapus kunci API.
 * - `GET  admin/pengaturan/asisten/pemakaian`: grafik 30 hari, mode, token,
 *   pertanyaan tersering, dan pertanyaan terbaru.
 * - `POST admin/pengaturan/asisten/pemakaian/hapus`: hapus semua riwayat.
 *
 * Seperti pengaturan lain, hanya akun admin (filter `admin` menolak juri dan wasit).
 *
 * Pil (F16-09, K325, `PIL`, `?tab=<kunci>`): Tampil dan batas, Panel obrolan,
 * Sambungan (pengaturan lanjutan dan Coba sambungan). Formulir membawa isian
 * tersembunyi `tab`; isian pil lain diisi nilai tersimpan, hanya galat dan
 * pengaturan pil itu yang dipakai. Menyalakan Jawaban lengkap selagi
 * sambungan belum lengkap ditolak dengan pesan di sakelar itu. Kiriman tanpa
 * `tab` menyimpan semua isian seperti sebelumnya. Coba sambungan dan Hapus
 * kunci kembali ke pil Sambungan.
 */
class AsistenController extends BaseController
{
    public const ALAMAT = 'admin/pengaturan/asisten';

    public const POLA_MODEL = '/^[A-Za-z0-9._:\/@+-]{1,100}$/D';

    public const SAPAAN_MAKS = 400;

    /**
     * Pil halaman: kunci => label, isian formulir, id bagian (jangkar tautan lama).
     *
     * @var array<string, array{label: string, isian?: list<string>, jangkar?: list<string>}>
     */
    public const PIL = [
        'tampil' => [
            'label'   => 'Tampil dan batas',
            'isian'   => ['tampil', 'pakai_ai', 'batas_jam', 'batas_hari', 'batas_situs_hari', 'panjang_tanya'],
            'jangkar' => ['tampil-asisten', 'batas-asisten'],
        ],
        'obrolan' => [
            'label'   => 'Panel obrolan',
            'isian'   => ['sapaan', 'saran'],
            'jangkar' => ['obrolan-asisten'],
        ],
        'sambungan' => [
            'label'   => 'Sambungan',
            'isian'   => ['alamat_dasar', 'model', 'model_pindai', 'kunci_api', 'suhu', 'token_jawaban', 'batas_waktu', 'token_hari', 'token_bulan'],
            'jangkar' => ['penyedia', 'coba-asisten'],
        ],
    ];

    /**
     * Isian => label rincian jendela pesan setelah simpan (F16-06, K322).
     * Kunci layanan tidak pernah ditulis, hanya "diganti".
     */
    private const LABEL = [
        'tampil'           => ['Tampilkan Sobat MilkLife di web', JendelaPesan::YA_TIDAK],
        'pakai_ai'         => ['Jawaban lengkap', JendelaPesan::YA_TIDAK],
        'batas_jam'        => 'Batas per pengunjung per jam',
        'batas_hari'       => 'Batas per pengunjung per hari',
        'batas_situs_hari' => 'Batas seluruh web per hari',
        'panjang_tanya'    => 'Panjang pertanyaan paling banyak',
        'sapaan'           => ['Pesan sapaan', 'ringkas'],
        'saran'            => ['Saran pertanyaan', 'ringkas'],
        'alamat_dasar'     => 'Alamat layanan',
        'model'            => 'Nama model',
        'model_pindai'     => 'Model pindai lembar wasit',
        'suhu'             => 'Suhu',
        'token_jawaban'    => 'Panjang jawaban paling banyak (token)',
        'batas_waktu'      => 'Batas waktu (detik)',
        'token_hari'       => 'Kuota per hari',
        'token_bulan'      => 'Kuota per bulan',
    ];

    public static function pil(): PilPengaturan
    {
        return new PilPengaturan(self::ALAMAT, self::PIL);
    }

    public function index(): string
    {
        return $this->tampilkan(self::isianTersimpan());
    }

    /**
     * Nilai tersimpan dalam bentuk isian formulir (kunci API tidak pernah ikut).
     *
     * @return array<string, mixed>
     */
    private static function isianTersimpan(): array
    {
        $atur = PengaturanAsisten::semua();

        return [
            'tampil'       => $atur['tampil'],
            'pakai_ai'     => $atur['pakai_ai'],
            'alamat_dasar' => $atur['alamat_dasar'],
            'model'        => $atur['model'],
            'model_pindai' => $atur['model_pindai'],
            'suhu'         => str_replace('.', ',', (string) $atur['suhu']),
            'sapaan'       => trim((string) setting('Asisten.sapaan')),
            'saran'        => implode("\n", PengaturanAsisten::barisSaran((string) setting('Asisten.saran'))),
        ] + array_map('strval', array_intersect_key($atur, PengaturanAsisten::RENTANG));
    }

    /**
     * @return RedirectResponse|string
     */
    public function simpan()
    {
        $pil   = self::pil();
        $kirim = $pil->dikirim();
        $ikut  = static fn (string $kunci): bool => $kirim === null || in_array($kunci, $pil->isian($kirim), true);
        $kirimanBaru = [
            'tampil'       => fn (): bool => $this->request->getPost('tampil') === '1',
            'pakai_ai'     => fn (): bool => $this->request->getPost('pakai_ai') === '1',
            'alamat_dasar' => fn (): string => rtrim(trim((string) $this->request->getPost('alamat_dasar')), '/'),
            'model'        => fn (): string => trim((string) $this->request->getPost('model')),
            'model_pindai' => fn (): string => trim((string) $this->request->getPost('model_pindai')),
            'suhu'         => fn (): string => trim((string) $this->request->getPost('suhu')),
            'sapaan'       => fn (): string => trim((string) preg_replace('/\s+/u', ' ', (string) $this->request->getPost('sapaan'))),
            'saran'        => fn (): string => trim((string) $this->request->getPost('saran')),
        ];

        foreach (array_keys(PengaturanAsisten::RENTANG) as $kunci) {
            $kirimanBaru[$kunci] = fn (): string => trim((string) $this->request->getPost($kunci));
        }

        // Isian pil lain tidak ikut kiriman: diisi nilai tersimpan supaya aturan yang
        // menyangkut beberapa isian tetap bisa diperiksa, tetapi tidak disimpan ulang.
        $isian = self::isianTersimpan();

        foreach ($kirimanBaru as $kunci => $baca) {
            if ($ikut($kunci)) {
                $isian[$kunci] = $baca();
            }
        }

        $kunciBaru = $ikut('kunci_api') ? trim((string) $this->request->getPost('kunci_api')) : '';
        $adaKunci  = PengaturanAsisten::semua()['ada_kunci'];
        $galat     = [];

        if ($isian['alamat_dasar'] !== '' && ! PengaturanAsisten::alamatSah($isian['alamat_dasar'])) {
            $galat['alamat_dasar'] = 'Alamat dasar harus diawali https://, misalnya https://api.openai.com/v1.' . (ENVIRONMENT === 'production' ? '' : ' Di komputer pengembang boleh http://localhost atau http://127.0.0.1.');
        }

        if ($isian['model'] !== '' && preg_match(self::POLA_MODEL, $isian['model']) !== 1) {
            $galat['model'] = 'Nama model berupa huruf, angka, titik, atau tanda hubung tanpa spasi, misalnya gpt-4o-mini.';
        }

        if ($isian['model_pindai'] !== '' && preg_match(self::POLA_MODEL, $isian['model_pindai']) !== 1) {
            $galat['model_pindai'] = 'Nama model berupa huruf, angka, titik, atau tanda hubung tanpa spasi, misalnya gpt-4o-mini.';
        }

        if ($kunciBaru !== '' && (strlen($kunciBaru) > 500 || preg_match('/\s/', $kunciBaru) === 1)) {
            $galat['kunci_api'] = 'Kunci layanan berupa deretan huruf dan angka tanpa spasi. Salin ulang dari halaman penyedia.';
        }

        if ($isian['pakai_ai']) {
            if ($isian['alamat_dasar'] === '' && ! isset($galat['alamat_dasar'])) {
                $galat['alamat_dasar'] = 'Isi alamat dasar API supaya AI bisa dipakai, misalnya https://api.openai.com/v1.';
            }

            if ($isian['model'] === '' && ! isset($galat['model'])) {
                $galat['model'] = 'Isi nama model supaya jawaban lengkap bisa dipakai, misalnya gpt-4o-mini.';
            }

            if ($kunciBaru === '' && ! $adaKunci) {
                $galat['kunci_api'] = 'Isi kunci layanan supaya jawaban lengkap bisa dipakai, atau matikan Jawaban lengkap.';
            }
        }

        $suhu = str_replace(',', '.', $isian['suhu']);

        if (! is_numeric($suhu) || (float) $suhu < 0 || (float) $suhu > 2) {
            $galat['suhu'] = 'Suhu berupa angka 0 sampai 2, misalnya 0,3. Makin kecil, jawaban makin tetap.';
        }

        foreach (PengaturanAsisten::RENTANG as $kunci => [$min, $maks]) {
            if (preg_match('/^\d{1,10}$/', $isian[$kunci]) !== 1 || (int) $isian[$kunci] < $min || (int) $isian[$kunci] > $maks) {
                $galat[$kunci] = 'Isi angka bulat ' . number_format($min, 0, ',', '.') . ' sampai ' . number_format($maks, 0, ',', '.') . ($min === 0 ? ' (0 = tanpa batas).' : '.');
            }
        }

        if (mb_strlen($isian['sapaan']) > self::SAPAAN_MAKS) {
            $galat['sapaan'] = 'Sapaan paling banyak ' . self::SAPAAN_MAKS . ' huruf.';
        }

        $saran = array_values(array_filter(array_map('trim', preg_split('/\R/u', $isian['saran']) ?: []), static fn (string $b): bool => $b !== ''));

        if (count($saran) > PengaturanAsisten::SARAN_MAKS) {
            $galat['saran'] = 'Tulis paling banyak ' . PengaturanAsisten::SARAN_MAKS . ' saran, satu per baris.';
        } elseif (array_filter($saran, static fn (string $b): bool => mb_strlen($b) > 100) !== []) {
            $galat['saran'] = 'Setiap saran paling banyak 100 huruf.';
        }

        // Jawaban lengkap dinyalakan di pil Tampil dan batas, tetapi sambungannya
        // (pil Sambungan) belum lengkap: pesannya di sakelar, bukan di pil lain.
        if ($kirim === 'tampil' && $isian['pakai_ai'] && array_intersect_key($galat, array_flip(['alamat_dasar', 'model', 'kunci_api'])) !== []) {
            $galat['pakai_ai'] = 'Jawaban lengkap belum bisa dinyalakan karena sambungannya belum lengkap. Isi alamat layanan, nama model, dan kunci di pil Sambungan dulu, atau biarkan Jawaban lengkap mati.';
        }

        $galat = array_filter($galat, $ikut, ARRAY_FILTER_USE_KEY);

        if ($galat !== []) {
            return $this->tampilkan($isian, $galat, $pil->pilGalat($galat, $kirim));
        }

        $lama = self::isianTersimpan();

        try {
            if ($kunciBaru !== '') {
                PengaturanAsisten::simpanKunci($kunciBaru);
            }
        } catch (RuntimeException $e) {
            return $this->tampilkan($isian, ['kunci_api' => $e->getMessage()], 'sambungan');
        }

        foreach (['tampil', 'pakai_ai', 'alamat_dasar', 'model', 'model_pindai', 'sapaan'] as $kunci) {
            if ($ikut($kunci)) {
                setting('Asisten.' . $kunci, $isian[$kunci]);
            }
        }

        if ($ikut('suhu')) {
            setting('Asisten.suhu', (string) round((float) $suhu, 2));
        }

        if ($ikut('saran')) {
            setting('Asisten.saran', implode("\n", $saran));
        }

        foreach (array_keys(PengaturanAsisten::RENTANG) as $kunci) {
            if ($ikut($kunci)) {
                setting('Asisten.' . $kunci, (int) $isian[$kunci]);
            }
        }

        $pesan = match (true) {
            ! $isian['tampil']   => 'Sobat MilkLife disembunyikan dari web.',
            ! $isian['pakai_ai'] => 'Sobat tampil di web dan menunjukkan tautan halaman.',
            default              => 'Sobat tampil di web dan menjawab lengkap. Tekan Coba sambungan untuk memastikan layanannya bisa dihubungi.',
        };

        $rincian = JendelaPesan::perubahan($lama, self::isianTersimpan(), self::LABEL);

        if ($kunciBaru !== '') {
            $rincian[] = 'Kunci layanan diganti';
        }

        return redirect()->to($kirim === null ? self::ALAMAT : $pil->alamat($kirim))->with('pesan_jendela', JendelaPesan::simpan('Pengaturan Sobat MilkLife disimpan', $rincian, $pesan));
    }

    public function coba(): RedirectResponse
    {
        try {
            // Lepas kunci sesi selama menunggu layanan supaya halaman admin lain tidak ikut menunggu.
            $hasil = KunciSesi::selama(static fn (): array => (new Asisten())->cobaSambungan());
        } catch (RuntimeException $e) {
            return redirect()->to(self::pil()->alamat('sambungan'))->with('pesan_galat', 'Sambungan gagal. ' . $e->getMessage());
        }

        return redirect()->to(self::pil()->alamat('sambungan'))->with('pesan_jendela', pesan_jendela('Sambungan berhasil', [], 'sukses', sprintf(
            'Jawaban uji: "%s" (%s token%s).',
            mb_strimwidth(trim($hasil['teks']), 0, 160, '…'),
            number_format($hasil['token'], 0, ',', '.'),
            $hasil['token_perkiraan'] ? ', perkiraan' : '',
        )));
    }

    public function hapusKunci(): RedirectResponse
    {
        PengaturanAsisten::simpanKunci('');

        return redirect()->to(self::pil()->alamat('sambungan'))->with('pesan_jendela', pesan_jendela('Kunci layanan dihapus', [], 'sukses', 'Selama belum diisi lagi, Sobat MilkLife hanya menunjukkan tautan halaman.'));
    }

    public function pemakaian(): string
    {
        $batas   = new BatasPemakaian();
        $riwayat = new RiwayatAsisten();
        $perHari = $batas->perHari(30);

        return view('admin/pengaturan/asisten_pemakaian', [
            'perHari'      => $perHari,
            'jumlah'       => [
                'pesan'    => array_sum(array_column($perHari, 'pesan')),
                'pesan_ai' => array_sum(array_column($perHari, 'pesan_ai')),
            ],
            'tokenHari'    => $batas->hari(date('Y-m-d'))['token'],
            'tokenBulan'   => $batas->tokenBulan(date('Y-m')),
            'atur'         => PengaturanAsisten::semua(),
            'palingSering' => $riwayat->palingSering(20),
            'terbaru'      => $riwayat->terbaru(50),
            'adaRiwayat'   => $riwayat->jumlah() > 0,
        ]);
    }

    public function hapusRiwayat(): RedirectResponse
    {
        (new RiwayatAsisten())->hapusSemua();

        return redirect()->to(self::ALAMAT . '/pemakaian')->with('pesan_jendela', pesan_jendela('Riwayat pertanyaan dihapus', [], 'sukses', 'Semua riwayat pertanyaan dihapus. Angka pemakaian harian tetap disimpan supaya batas pemakaian tetap benar.'));
    }

    /**
     * @param array<string, mixed>  $isian
     * @param array<string, string> $galat
     * @param string|null           $pilAktif pil yang dibuka; `null` = dari `?tab=`
     */
    private function tampilkan(array $isian, array $galat = [], ?string $pilAktif = null): string
    {
        $atur = PengaturanAsisten::semua();
        $pil  = self::pil();

        return view('admin/pengaturan/asisten', [
            'pil'      => $pil,
            'pilAktif' => $pil->aktif($pilAktif),
            'isian'    => $isian,
            'galat'    => $galat,
            'adaKunci' => $atur['ada_kunci'],
            'siapAi'   => $atur['pakai_ai'] && $atur['ada_kunci'] && $atur['model'] !== '' && PengaturanAsisten::alamatSah($atur['alamat_dasar']),
            'bawaan'   => ['sapaan' => PengaturanAsisten::SAPAAN_BAWAAN, 'saran' => PengaturanAsisten::SARAN_BAWAAN],
            'hariIni'  => (new BatasPemakaian())->hari(date('Y-m-d')),
        ]);
    }
}
