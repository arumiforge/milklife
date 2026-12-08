<?php

namespace App\Controllers\Admin\Pengaturan;

use App\Controllers\BaseController;
use App\Libraries\Panel\JendelaPesan;
use App\Libraries\Panel\PilPengaturan;
use App\Libraries\Pendaftaran\Regu;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\I18n\Time;

/**
 * Halaman pengaturan Pendaftaran: `GET` dan `POST /admin/pengaturan/pendaftaran`.
 *
 * Menyimpan kunci `Pendaftaran.*` (rencana Tahap 2, "Kunci pengaturan"):
 * waktu buka dan tutup, buka manual beserta batasnya, tampilan usia, batas
 * penanggung jawab, batas nomor individu per atlet, dan batas atlet per
 * sekolah pada satu nomor individu (K51; kosong = tidak dibatasi).
 *
 * - Waktu diisi sebagai pasangan isian tanggal (`<kotak>_tanggal`, `Y-m-d`) dan
 *   isian jam 24 jam (`<kotak>_jam`, `07.00`/`07:00`/`0700`, K217), lalu
 *   disimpan `Y-m-d H:i:00`, teliti sampai menit (sama seperti sebelumnya).
 * - Tidak ada tanggal patokan usia (K37). Usia hanya keterangan, dihitung pada
 *   tanggal mulai acara; kelompok umur ditentukan tahun lahir (K36).
 * - Keadaan buka-tutup pendaftaran dihitung `BukaTutupPendaftaran` (F2-09),
 *   bukan di sini.
 * - Dua sakelar ganti atlet (K188) punya formulir sendiri:
 *   `POST /admin/pengaturan/pendaftaran/ganti-atlet` (`gantiAtlet`).
 * - Pil (F16-09, K325, `PIL`, `?tab=<kunci>`): Jadwal dan buka manual, Batas
 *   dan regu, Ganti atlet. Formulir membawa isian tersembunyi `tab`; isian pil
 *   lain diisi nilai tersimpan, hanya galat dan pengaturan pil itu yang
 *   dipakai. Kiriman tanpa `tab` menyimpan semua isian seperti sebelumnya.
 *   Simpan kembali ke pil yang sama; isian salah membuka pil tempat isian itu.
 */
class PendaftaranController extends BaseController
{
    private const ALAMAT = 'admin/pengaturan/pendaftaran';

    /**
     * Pil halaman: kunci => label, isian formulir, id bagian (jangkar tautan lama).
     *
     * @var array<string, array{label: string, isian?: list<string>, jangkar?: list<string>}>
     */
    public const PIL = [
        'jadwal' => [
            'label'   => 'Jadwal dan buka manual',
            'isian'   => ['mulai_tanggal', 'mulai_jam', 'akhir_tanggal', 'akhir_jam', 'buka_manual', 'buka_manual_sampai_tanggal', 'buka_manual_sampai_jam'],
            'jangkar' => ['jadwal-pendaftaran', 'buka-manual'],
        ],
        'batas' => [
            'label'   => 'Batas dan regu',
            'isian'   => ['penanggung_jawab_minimal', 'penanggung_jawab_maksimal', 'nomor_individu_maksimal', 'atlet_per_nomor_maksimal', 'nama_regu', 'awalan_regu', 'label_regu', 'tampilan_usia'],
            'jangkar' => ['batas-pendaftaran', 'nama-regu', 'tampilan-usia'],
        ],
        'ganti' => [
            'label'   => 'Ganti atlet',
            'isian'   => ['ganti_atlet', 'ganti_atlet_seri_dikunci'],
            'jangkar' => ['ganti-atlet'],
        ],
    ];

    /**
     * Pilihan tampilan usia: nilai tersimpan => label.
     */
    public const TAMPILAN_USIA = [
        'tahun'       => 'Tahun saja',
        'tahun_bulan' => 'Tahun dan bulan',
    ];

    /**
     * Batas atas yang masuk akal, supaya salah ketik tertangkap.
     */
    private const PENANGGUNG_JAWAB_PALING_BANYAK = 20;

    /**
     * Kotak waktu (pasangan tanggal dan jam) => kata di pesan galat.
     */
    private const WAKTU = [
        'mulai'              => 'buka',
        'akhir'              => 'tutup',
        'buka_manual_sampai' => 'batas buka manual',
    ];
    private const NOMOR_INDIVIDU_PALING_BANYAK   = 10;

    /**
     * Isian => label manusiawi untuk rincian jendela pesan setelah simpan
     * (F16-06, K322). Tanggal ditulis lengkap, sakelar Ya/Tidak.
     */
    private const LABEL = [
        'mulai_tanggal'              => ['Tanggal buka', 'tanggal'],
        'mulai_jam'                  => 'Jam buka',
        'akhir_tanggal'              => ['Tanggal tutup', 'tanggal'],
        'akhir_jam'                  => 'Jam tutup',
        'buka_manual'                => ['Buka pendaftaran sekarang', 'ya'],
        'buka_manual_sampai_tanggal' => ['Tanggal buka manual berakhir', 'tanggal'],
        'buka_manual_sampai_jam'     => 'Jam buka manual berakhir',
        'penanggung_jawab_minimal'   => 'Ofisial paling sedikit',
        'penanggung_jawab_maksimal'  => 'Ofisial paling banyak',
        'nomor_individu_maksimal'    => 'Nomor individu paling banyak per atlet',
        'atlet_per_nomor_maksimal'   => ['Batas atlet per sekolah pada satu nomor', 'batas'],
        'nama_regu'                  => ['Cara memberi nama regu', 'regu'],
        'awalan_regu'                => 'Awalan nama regu',
        'label_regu'                 => 'Daftar nama regu',
        'tampilan_usia'              => ['Tampilan usia', 'usia'],
        'ganti_atlet'                => ['Ganti atlet dibuka', 'ya'],
        'ganti_atlet_seri_dikunci'   => ['Boleh setelah heat dikunci', 'ya'],
    ];
    private const ATLET_PER_NOMOR_PALING_BANYAK  = 100;

    public static function pil(): PilPengaturan
    {
        return new PilPengaturan(self::ALAMAT, self::PIL);
    }

    public function index(): string
    {
        return $this->tampilkan(self::isianTersimpan());
    }

    /**
     * Nilai tersimpan formulir dalam bentuk isian (waktu dipisah tanggal dan jam).
     *
     * @return array<string, string>
     */
    private static function isianTersimpan(): array
    {
        $isian = [];

        foreach (array_keys(self::WAKTU) as $kotak) {
            $pisah                       = pisah_tanggal_jam(self::teksPengaturan(setting('Pendaftaran.' . $kotak)));
            $isian[$kotak . '_tanggal'] = $pisah['tanggal'];
            $isian[$kotak . '_jam']     = $pisah['jam'];
        }

        return $isian + [
            'buka_manual'               => (bool) setting('Pendaftaran.buka_manual') ? '1' : '',
            'tampilan_usia'             => (string) setting('Pendaftaran.tampilan_usia'),
            'penanggung_jawab_minimal'  => (string) setting('Pendaftaran.penanggung_jawab_minimal'),
            'penanggung_jawab_maksimal' => (string) setting('Pendaftaran.penanggung_jawab_maksimal'),
            'nomor_individu_maksimal'   => (string) setting('Pendaftaran.nomor_individu_maksimal'),
            'atlet_per_nomor_maksimal'  => (string) setting('Pendaftaran.atlet_per_nomor_maksimal'),
            'nama_regu'                 => Regu::pengaturan()['regu_mode'],
            'label_regu'                => implode(', ', Regu::pengaturan()['regu_label']),
            'awalan_regu'               => Regu::awalan(),
        ];
    }

    public function simpan(): ResponseInterface|string
    {
        $pil   = self::pil();
        $kirim = $pil->dikirim();

        // Isian pil lain tidak ikut kiriman: diisi nilai tersimpan supaya aturan yang
        // menyangkut beberapa isian tetap bisa diperiksa, tetapi tidak disimpan ulang.
        $ikut  = static fn (string $kotak): bool => $kirim === null || in_array($kotak, $pil->isian($kirim), true);
        $isian = self::isianTersimpan();

        foreach ([
            'mulai_tanggal', 'mulai_jam', 'akhir_tanggal', 'akhir_jam', 'buka_manual_sampai_tanggal', 'buka_manual_sampai_jam', 'tampilan_usia',
            'penanggung_jawab_minimal', 'penanggung_jawab_maksimal', 'nomor_individu_maksimal',
            'atlet_per_nomor_maksimal', 'nama_regu', 'label_regu', 'awalan_regu',
        ] as $kotak) {
            if ($ikut($kotak)) {
                $isian[$kotak] = trim((string) $this->request->getPost($kotak));
            }
        }

        if ($ikut('buka_manual')) {
            $isian['buka_manual'] = $this->request->getPost('buka_manual') === '1' ? '1' : '';
        }

        [$galat, $waktu] = $this->periksa($isian);
        $galat           = array_filter($galat, $ikut, ARRAY_FILTER_USE_KEY);

        if ($galat !== []) {
            return $this->tampilkan($isian, $galat, $pil->pilGalat($galat, $kirim));
        }

        $lama = self::isianTersimpan();

        if ($ikut('mulai_tanggal')) {
            setting('Pendaftaran.mulai', $waktu['mulai']);
            setting('Pendaftaran.akhir', $waktu['akhir']);
            setting('Pendaftaran.buka_manual', $isian['buka_manual'] === '1');
            setting('Pendaftaran.buka_manual_sampai', $waktu['buka_manual_sampai']);
        }

        if ($ikut('tampilan_usia')) {
            $this->simpanBatas($isian);
        }

        return redirect()->to($kirim === null ? self::ALAMAT : $pil->alamat($kirim))->with('pesan_jendela', JendelaPesan::simpan(
            'Pengaturan pendaftaran disimpan',
            JendelaPesan::perubahan($lama, self::isianTersimpan(), self::label()),
        ));
    }

    /**
     * Simpan isian pil Batas dan regu.
     *
     * @param array<string, string> $isian
     */
    private function simpanBatas(array $isian): void
    {
        setting('Pendaftaran.tampilan_usia', $isian['tampilan_usia']);
        setting('Pendaftaran.penanggung_jawab_minimal', (int) $isian['penanggung_jawab_minimal']);
        setting('Pendaftaran.penanggung_jawab_maksimal', (int) $isian['penanggung_jawab_maksimal']);
        setting('Pendaftaran.nomor_individu_maksimal', (int) $isian['nomor_individu_maksimal']);
        setting('Pendaftaran.atlet_per_nomor_maksimal', $isian['atlet_per_nomor_maksimal'] === '' ? null : (int) $isian['atlet_per_nomor_maksimal']);
        setting('Pendaftaran.nama_regu', $isian['nama_regu']);
        // Awalan disimpan dulu supaya daftar nama regu dirapikan dengan awalan baru.
        setting('Pendaftaran.awalan_regu', Regu::rapikanAwalan($isian['awalan_regu']));
        // Daftar nama regu disimpan rapi; kosong berarti huruf A, B, C, … (K107).
        setting('Pendaftaran.label_regu', implode(', ', Regu::daftarLabel($isian['label_regu'])));
    }

    /**
     * Simpan sakelar ganti atlet (K188): dibuka, dan boleh setelah seri dikunci.
     */
    public function gantiAtlet(): ResponseInterface
    {
        $dibuka  = $this->request->getPost('ganti_atlet') === '1';
        $dikunci = $this->request->getPost('ganti_atlet_seri_dikunci') === '1';
        $lama    = ['ganti_atlet' => (bool) setting('Pendaftaran.ganti_atlet'), 'ganti_atlet_seri_dikunci' => (bool) setting('Pendaftaran.ganti_atlet_seri_dikunci')];

        setting('Pendaftaran.ganti_atlet', $dibuka);
        setting('Pendaftaran.ganti_atlet_seri_dikunci', $dikunci);

        $pesan = ! $dibuka
            ? 'Ganti atlet ditutup. Formulir ganti atlet tidak bisa dipakai sampai sakelarnya dinyalakan lagi.'
            : ($dikunci
                ? 'Ganti atlet dibuka, juga untuk babak yang seri-nya sudah dikunci.'
                : 'Ganti atlet dibuka sampai heat babak atlet itu dikunci.');

        return redirect()->to(self::pil()->alamat('ganti'))->with('pesan_jendela', pesan_jendela(
            'Pengaturan ganti atlet disimpan',
            JendelaPesan::perubahan($lama, ['ganti_atlet' => $dibuka, 'ganti_atlet_seri_dikunci' => $dikunci], self::label()),
            'sukses',
            $pesan,
        ));
    }

    /**
     * Label rincian jendela pesan dengan cara menulis nilainya.
     *
     * @return array<string, string|array{0: string, 1: array<string, string>|string}>
     */
    private static function label(): array
    {
        $format = [
            'tanggal' => 'tanggal',
            'ya'      => JendelaPesan::YA_TIDAK,
            'batas'   => ['' => 'tidak dibatasi'],
            'regu'    => Regu::MODE,
            'usia'    => self::TAMPILAN_USIA,
        ];

        return array_map(static fn (array|string $label): array|string => is_array($label) ? [$label[0], $format[$label[1]]] : $label, self::LABEL);
    }

    /**
     * @param array<string, string> $isian
     *
     * @return array{0: array<string, string>, 1: array<string, string|null>} pesan per kotak, dan waktu siap simpan (`Y-m-d H:i:s` atau `null`)
     */
    private function periksa(array $isian): array
    {
        $galat = [];
        $waktu = [];

        foreach (self::WAKTU as $kotak => $nama) {
            $periksa       = periksa_tanggal_jam($isian[$kotak . '_tanggal'], $isian[$kotak . '_jam'], $nama);
            $waktu[$kotak] = $periksa['waktu'];

            foreach ($periksa['galat'] as $bagian => $pesan) {
                $galat[$kotak . '_' . $bagian] = $pesan;
            }
        }

        $kosong = static fn (string $kotak): bool => $isian[$kotak . '_tanggal'] === '' && $isian[$kotak . '_jam'] === '';

        if ($kosong('mulai')) {
            $galat['mulai_tanggal'] = 'Waktu buka belum diisi. Pilih tanggal pendaftaran mulai dibuka dan tulis jamnya, misalnya 00.00.';
        }

        if ($kosong('akhir')) {
            $galat['akhir_tanggal'] = 'Waktu tutup belum diisi. Pilih tanggal pendaftaran ditutup dan tulis jamnya, misalnya 30 November jam 23.59.';
        }

        // Teks `Y-m-d H:i:s` yang sah bisa dibandingkan langsung sebagai teks.
        if ($waktu['mulai'] !== null && $waktu['akhir'] !== null && $waktu['akhir'] <= $waktu['mulai']) {
            $galat['akhir_tanggal'] = 'Waktu tutup harus setelah waktu buka (' . tanggal_id($waktu['mulai'], true) . '). Periksa lagi kedua waktu.';
        }

        $galatManual = isset($galat['buka_manual_sampai_tanggal']) || isset($galat['buka_manual_sampai_jam']);

        if ($isian['buka_manual'] === '1' && ! $galatManual) {
            if ($waktu['buka_manual_sampai'] === null) {
                $galat['buka_manual_sampai_tanggal'] = 'Batas buka manual belum diisi. Pilih sampai kapan pendaftaran dibuka manual, atau hilangkan centang "Buka pendaftaran sekarang".';
            } elseif ($waktu['buka_manual_sampai'] <= Time::now()->format('Y-m-d H:i:s')) {
                $galat['buka_manual_sampai_tanggal'] = 'Batas buka manual sudah lewat. Pilih waktu yang belum lewat, atau hilangkan centang "Buka pendaftaran sekarang".';
            }
        }

        if (! array_key_exists($isian['tampilan_usia'], self::TAMPILAN_USIA)) {
            $galat['tampilan_usia'] = 'Tampilan usia belum dipilih. Pilih "Tahun saja" atau "Tahun dan bulan".';
        }

        $minimal  = self::bilangan($isian['penanggung_jawab_minimal']);
        $maksimal = self::bilangan($isian['penanggung_jawab_maksimal']);
        $batasPj  = self::PENANGGUNG_JAWAB_PALING_BANYAK;

        if ($minimal === null || $minimal < 1 || $minimal > $batasPj) {
            $galat['penanggung_jawab_minimal'] = "Jumlah ofisial paling sedikit harus angka 1 sampai {$batasPj}, misalnya 1.";
        }

        if ($maksimal === null || $maksimal < 1 || $maksimal > $batasPj) {
            $galat['penanggung_jawab_maksimal'] = "Jumlah ofisial paling banyak harus angka 1 sampai {$batasPj}, misalnya 5.";
        } elseif (! isset($galat['penanggung_jawab_minimal']) && $maksimal < $minimal) {
            $galat['penanggung_jawab_maksimal'] = "Jumlah paling banyak tidak boleh lebih kecil dari jumlah paling sedikit ({$minimal}). Naikkan jumlah paling banyak atau turunkan jumlah paling sedikit.";
        }

        $nomor      = self::bilangan($isian['nomor_individu_maksimal']);
        $batasNomor = self::NOMOR_INDIVIDU_PALING_BANYAK;

        if ($nomor === null || $nomor < 1 || $nomor > $batasNomor) {
            $galat['nomor_individu_maksimal'] = "Batas nomor individu harus angka 1 sampai {$batasNomor}, misalnya 2.";
        }

        if ($isian['atlet_per_nomor_maksimal'] !== '') {
            $kuota      = self::bilangan($isian['atlet_per_nomor_maksimal']);
            $batasKuota = self::ATLET_PER_NOMOR_PALING_BANYAK;

            if ($kuota === null || $kuota < 1 || $kuota > $batasKuota) {
                $galat['atlet_per_nomor_maksimal'] = "Batas atlet per sekolah harus angka 1 sampai {$batasKuota}, misalnya 2. Kosongkan bila tidak dibatasi.";
            }
        }

        // Nama regu beregu (K106).
        if (! isset(Regu::MODE[$isian['nama_regu']])) {
            $galat['nama_regu'] = 'Cara memberi nama regu belum dipilih. Pilih "Ketentuan admin" atau "Bebas".';
        }

        $galatLabel = self::periksaLabelRegu($isian['label_regu']);

        if ($galatLabel !== null) {
            $galat['label_regu'] = $galatLabel;
        }

        if (! Regu::awalanSah(Regu::rapikanAwalan($isian['awalan_regu']))) {
            $galat['awalan_regu'] = 'Awalan nama regu harus 2 sampai ' . Regu::AWALAN_PANJANG_MAKSIMAL
                . ' huruf, diawali huruf, misalnya Regu atau Tim. Pakai huruf, angka, spasi, atau titik.';
        }

        // Urutkan pesan seperti urutan kotak di formulir, supaya ringkasan mudah diikuti.
        $urutan = array_flip([
            'mulai_tanggal', 'mulai_jam', 'akhir_tanggal', 'akhir_jam', 'buka_manual_sampai_tanggal', 'buka_manual_sampai_jam',
            'penanggung_jawab_minimal', 'penanggung_jawab_maksimal', 'nomor_individu_maksimal',
            'atlet_per_nomor_maksimal', 'nama_regu', 'awalan_regu', 'label_regu', 'tampilan_usia',
        ]);
        uksort($galat, static fn (string $a, string $b): int => $urutan[$a] <=> $urutan[$b]);

        return [$galat, $waktu];
    }

    /**
     * Pesan salah daftar nama regu, atau `null` bila benar. Boleh kosong:
     * official memilih huruf A, B, C, … berurutan (K107).
     */
    private static function periksaLabelRegu(string $teks): ?string
    {
        $bagian = array_values(array_filter(array_map('trim', explode(',', $teks)), static fn (string $b): bool => $b !== ''));

        if ($bagian === []) {
            return null;
        }

        $sudah = [];

        foreach ($bagian as $b) {
            $nama = Regu::rapikan($b);

            if ($nama === '' || ! Regu::sah($nama)) {
                return "Nama regu \"{$b}\" belum benar. Pakai huruf, angka, spasi, titik, garis miring, atau tanda hubung, paling banyak "
                    . Regu::PANJANG_MAKSIMAL . ' huruf per nama, dan pisahkan dengan koma.';
            }

            if (isset($sudah[mb_strtolower($nama)])) {
                return "Nama regu \"{$nama}\" tertulis lebih dari sekali. Hapus salah satunya.";
            }

            $sudah[mb_strtolower($nama)] = true;
        }

        if (count($sudah) > Regu::PALING_BANYAK) {
            return 'Daftar nama regu paling banyak ' . Regu::PALING_BANYAK . ' nama. Kurangi daftarnya.';
        }

        return null;
    }

    /**
     * Nilai pengaturan waktu tersimpan (`Y-m-d H:i:s`) sebagai teks, atau `null`.
     */
    private static function teksPengaturan(mixed $nilai): ?string
    {
        return is_scalar($nilai) && trim((string) $nilai) !== '' ? trim((string) $nilai) : null;
    }

    /**
     * Isian angka bulat positif (tanpa tanda lain), atau `null`.
     */
    private static function bilangan(string $isian): ?int
    {
        return preg_match('/^\d{1,3}$/', $isian) === 1 ? (int) $isian : null;
    }

    /**
     * @param array<string, string> $isian
     * @param array<string, string> $galat
     * @param string|null           $pilAktif pil yang dibuka; `null` = dari `?tab=`
     */
    private function tampilkan(array $isian, array $galat = [], ?string $pilAktif = null): string
    {
        $pil = self::pil();

        return view('admin/pengaturan/pendaftaran', [
            'pil'               => $pil,
            'pilAktif'          => $pil->aktif($pilAktif),
            'isian'             => $isian,
            'galat'             => $galat,
            'pilihanUsia'       => self::TAMPILAN_USIA,
            'pilihanRegu'       => Regu::MODE,
            'tanggalMulaiAcara' => tanggal_id(setting('Acara.tanggal_mulai')),
            'gantiAtlet'        => (bool) setting('Pendaftaran.ganti_atlet'),
            'gantiAtletDikunci' => (bool) setting('Pendaftaran.ganti_atlet_seri_dikunci'),
        ]);
    }
}
