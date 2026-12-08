<?php

namespace App\Controllers\Admin\Pengaturan;

use App\Controllers\BaseController;
use App\Libraries\Asisten\IndeksKonten;
use App\Libraries\ModeArsip;
use App\Libraries\Panel\JendelaPesan;
use App\Libraries\Panel\RiwayatAdmin;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Halaman Data Acara: `GET` dan `POST /admin/pengaturan/acara`.
 *
 * Menyimpan `Acara.nama`, `seri`, `tahun`, `tempat`, `tanggal_mulai`, dan
 * `tanggal_selesai` (rencana Tahap 2, "Kunci pengaturan"). Semua kotak wajib
 * diisi, karena semuanya dibutuhkan sebelum pendaftaran dibuka (rancangan 6.1).
 * Nama, seri, tahun, tempat, dan tanggal acara langsung dipakai tata letak dan
 * halaman depan.
 *
 * Mode arsip (F15-03, K260 butir 4): `POST /admin/pengaturan/acara/arsip`
 * (`arsip`) menyimpan sakelar `Arsip.aktif` dan ucapan terima kasih
 * `Arsip.ucapan` (Markdown sederhana, `ModeArsip`). Tombol Pratinjau
 * (`aksi=pratinjau`) hanya menampilkan ucapan yang diketik tanpa menyimpan.
 * Setiap perubahan dicatat di Riwayat (`RiwayatAdmin::MODE_ARSIP`). Tidak ada
 * penyalaan otomatis.
 */
class AcaraController extends BaseController
{
    private const ALAMAT = 'admin/pengaturan/acara';

    /**
     * Teks pengganti nama acara di tata letak dan halaman depan selama admin
     * belum mengisinya.
     */
    public const NAMA_PENGGANTI = 'Pendaftaran Lomba';

    /**
     * Batas tahun dan seri yang masuk akal, supaya salah ketik tertangkap.
     */
    private const TAHUN_PALING_AWAL  = 2000;
    private const TAHUN_PALING_AKHIR = 2100;
    private const SERI_PALING_BESAR  = 99;

    /**
     * Isian => label rincian jendela pesan setelah simpan (F16-06, K322).
     */
    private const LABEL = [
        'nama'            => 'Nama acara',
        'seri'            => 'Seri',
        'tahun'           => 'Tahun',
        'tempat'          => 'Tempat',
        'tanggal_mulai'   => ['Tanggal mulai', 'tanggal'],
        'tanggal_selesai' => ['Tanggal selesai', 'tanggal'],
    ];

    public function index(): string
    {
        return $this->tampilkan(self::isianTersimpan());
    }

    public function simpan(): ResponseInterface|string
    {
        $isian = [];

        foreach (['nama', 'seri', 'tahun', 'tempat', 'tanggal_mulai', 'tanggal_selesai'] as $kotak) {
            // Spasi berlebih dirapikan, supaya nama tidak tampil berjarak aneh.
            $isian[$kotak] = trim((string) preg_replace('/\s+/u', ' ', (string) $this->request->getPost($kotak)));
        }

        $galat = $this->periksa($isian);

        if ($galat !== []) {
            return $this->tampilkan($isian, $galat);
        }

        $lama = self::isianTersimpan();

        setting('Acara.nama', $isian['nama']);
        setting('Acara.seri', (int) $isian['seri']);
        setting('Acara.tahun', (int) $isian['tahun']);
        setting('Acara.tempat', $isian['tempat']);
        setting('Acara.tanggal_mulai', $isian['tanggal_mulai']);
        setting('Acara.tanggal_selesai', $isian['tanggal_selesai']);

        return redirect()->to(self::ALAMAT)->with('pesan_jendela', JendelaPesan::simpan('Data acara disimpan', JendelaPesan::perubahan($lama, self::isianTersimpan(), self::LABEL)));
    }

    /**
     * Simpan atau pratinjau mode arsip (F15-03).
     */
    public function arsip(): ResponseInterface|string
    {
        $aktif  = $this->request->getPost('arsip_aktif') === '1';
        $ucapan = is_string($nilai = $this->request->getPost('ucapan')) ? trim(str_replace("\r\n", "\n", $nilai)) : '';
        $arsip  = ['aktif' => $aktif, 'ucapan' => $ucapan, 'pratinjau' => false];

        if (mb_strlen($ucapan) > ModeArsip::PANJANG_UCAPAN) {
            return $this->tampilkan(self::isianTersimpan(), [], $arsip, ['ucapan' => 'Ucapan terlalu panjang. Persingkat menjadi paling banyak ' . ModeArsip::PANJANG_UCAPAN . ' huruf.']);
        }

        if ($this->request->getPost('aksi') === 'pratinjau') {
            return $this->tampilkan(self::isianTersimpan(), [], ['pratinjau' => true] + $arsip);
        }

        $lamaAktif  = ModeArsip::aktif();
        $lamaUcapan = ModeArsip::ucapanTersimpan();

        setting('Arsip.aktif', $aktif);
        setting('Arsip.ucapan', $ucapan);

        $berubah = [];

        if ($lamaAktif !== $aktif) {
            $berubah[] = $aktif ? 'Mode arsip dinyalakan' : 'Mode arsip dimatikan';
        }

        if ($lamaUcapan !== $ucapan) {
            $berubah[] = $ucapan === '' ? 'ucapan terima kasih kembali ke bawaan' : 'ucapan terima kasih diubah';
        }

        if ($berubah !== []) {
            (new RiwayatAdmin())->catat(null, RiwayatAdmin::TANPA_ID, RiwayatAdmin::MODE_ARSIP, ucfirst(implode(', ', $berubah)) . '.');
            // Jawaban Sobat mengikuti konten yang tampil.
            IndeksKonten::lupakan();
        }

        $pesan = match (true) {
            $aktif && ! $lamaAktif => 'Mode arsip menyala. Pendaftaran dan daftar ulang tertutup, dan halaman depan menampilkan ucapan terima kasih, juara umum, dan tautan hasil.',
            ! $aktif && $lamaAktif => 'Mode arsip dimatikan. Web kembali seperti sebelumnya.',
            default                => 'Pengaturan mode arsip tersimpan.',
        };

        return redirect()->to(self::ALAMAT . '#mode-arsip')->with('pesan_jendela', JendelaPesan::simpan('Mode arsip disimpan', array_map(ucfirst(...), $berubah), $pesan));
    }

    /**
     * Nilai Data acara yang tersimpan, untuk kotak formulir.
     *
     * @return array<string, string>
     */
    private static function isianTersimpan(): array
    {
        return [
            'nama'            => (string) setting('Acara.nama'),
            'seri'            => self::teks(setting('Acara.seri')),
            'tahun'           => self::teks(setting('Acara.tahun')),
            'tempat'          => (string) setting('Acara.tempat'),
            'tanggal_mulai'   => self::teks(setting('Acara.tanggal_mulai')),
            'tanggal_selesai' => self::teks(setting('Acara.tanggal_selesai')),
        ];
    }

    /**
     * @param array<string, string> $isian
     *
     * @return array<string, string> kotak => pesan
     */
    private function periksa(array $isian): array
    {
        $aturan = [
            'nama' => [
                'rules'  => 'required|max_length[100]',
                'errors' => [
                    'required'   => 'Nama acara belum diisi. Tulis nama acara, misalnya MilkLife Athletics Challenge.',
                    'max_length' => 'Nama acara terlalu panjang. Persingkat menjadi paling banyak 100 huruf.',
                ],
            ],
            'seri' => [
                'rules'  => 'required|is_natural_no_zero|less_than_equal_to[' . self::SERI_PALING_BESAR . ']',
                'errors' => [
                    'required'           => 'Seri belum diisi. Tulis nomor serinya saja, misalnya 2.',
                    'is_natural_no_zero' => 'Seri harus berupa angka, misalnya 2. Tulis angkanya saja tanpa kata "Seri".',
                    'less_than_equal_to' => 'Seri terlalu besar. Tulis nomor seri acara ini, misalnya 2.',
                ],
            ],
            'tahun' => [
                'rules'  => 'required|is_natural|greater_than_equal_to[' . self::TAHUN_PALING_AWAL . ']|less_than_equal_to[' . self::TAHUN_PALING_AKHIR . ']',
                'errors' => [
                    'required'              => 'Tahun belum diisi. Tulis tahun acara dengan empat angka, misalnya 2026.',
                    'is_natural'            => 'Tahun harus berupa empat angka, misalnya 2026.',
                    'greater_than_equal_to' => 'Tahun belum benar. Tulis tahun acara dengan empat angka, misalnya 2026.',
                    'less_than_equal_to'    => 'Tahun belum benar. Tulis tahun acara dengan empat angka, misalnya 2026.',
                ],
            ],
            'tempat' => [
                'rules'  => 'required|max_length[150]',
                'errors' => [
                    'required'   => 'Tempat belum diisi. Tulis tempat dan kotanya, misalnya Supersoccer Arena, Kudus.',
                    'max_length' => 'Tempat terlalu panjang. Persingkat menjadi paling banyak 150 huruf.',
                ],
            ],
            'tanggal_mulai' => [
                'rules'  => 'required|valid_date[Y-m-d]',
                'errors' => [
                    'required'   => 'Tanggal mulai belum diisi. Pilih tanggal hari pertama acara.',
                    'valid_date' => 'Tanggal mulai belum benar. Pilih tanggal dari kalender.',
                ],
            ],
            'tanggal_selesai' => [
                'rules'  => 'required|valid_date[Y-m-d]',
                'errors' => [
                    'required'   => 'Tanggal selesai belum diisi. Pilih tanggal hari terakhir acara. Bila acara hanya sehari, pilih tanggal yang sama dengan tanggal mulai.',
                    'valid_date' => 'Tanggal selesai belum benar. Pilih tanggal dari kalender.',
                ],
            ],
        ];

        $galat = $this->validateData($isian, $aturan) ? [] : $this->validator->getErrors();

        // Teks `Y-m-d` yang sah bisa dibandingkan langsung sebagai teks.
        if (! isset($galat['tanggal_mulai'])
            && ! isset($galat['tanggal_selesai'])
            && $isian['tanggal_selesai'] < $isian['tanggal_mulai']
        ) {
            $galat['tanggal_selesai'] = 'Tanggal selesai tidak boleh sebelum tanggal mulai (' . tanggal_id($isian['tanggal_mulai']) . '). Periksa lagi kedua tanggal.';
        }

        return $galat;
    }

    /**
     * Nama acara untuk ditampilkan: `Acara.nama`, atau `NAMA_PENGGANTI` bila
     * belum diisi. Dipakai tata letak (`tata_letak/_merek`, kaki publik) dan
     * halaman depan.
     */
    public static function namaTampil(): string
    {
        $nama = trim((string) setting('Acara.nama'));

        return $nama !== '' ? $nama : self::NAMA_PENGGANTI;
    }

    /**
     * Nilai pengaturan (angka atau teks, boleh `null`) sebagai isi kotak.
     */
    private static function teks(mixed $nilai): string
    {
        return $nilai === null ? '' : trim((string) $nilai);
    }

    /**
     * @param array<string, string>                                     $isian
     * @param array<string, string>                                     $galat
     * @param array{aktif?: bool, ucapan?: string, pratinjau?: bool}|null $arsip      isian mode arsip yang tadi dikirim; null = nilai tersimpan
     * @param array<string, string>                                     $galatArsip
     */
    private function tampilkan(array $isian, array $galat = [], ?array $arsip = null, array $galatArsip = []): string
    {
        $arsip ??= ['aktif' => ModeArsip::aktif(), 'ucapan' => ModeArsip::ucapanTersimpan(), 'pratinjau' => false];

        return view('admin/pengaturan/acara', [
            'isian'      => $isian,
            'galat'      => $galat,
            'arsip'      => $arsip + ['tersimpan' => ModeArsip::aktif(), 'bawaan' => ModeArsip::ucapanBawaan(), 'judul' => ModeArsip::judul()],
            'pratinjau'  => ModeArsip::ucapanHtml($arsip['ucapan'] === '' ? ModeArsip::ucapanBawaan() : $arsip['ucapan']),
            'galatArsip' => $galatArsip,
        ]);
    }
}
