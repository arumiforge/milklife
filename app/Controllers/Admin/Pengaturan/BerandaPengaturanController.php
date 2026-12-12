<?php

namespace App\Controllers\Admin\Pengaturan;

use App\Controllers\BaseController;
use App\Libraries\DataKelengkapan;

/**
 * Halaman daftar pengaturan: `GET /admin/pengaturan`.
 *
 * Menampilkan semua halaman pengaturan dan halaman Akun sebagai kartu. Daftar
 * halaman ditulis sekali di `daftarHalaman()` dan dipakai juga oleh navigasi
 * pengaturan (`admin/pengaturan/_navigasi.php`). Tanda lengkap/belum (F2-09)
 * diisi di `index()` dari `KelengkapanPengaturan`, dicocokkan lewat `kunci`;
 * halaman tanpa butir kelengkapan (Halaman Depan, Agenda, Unduhan, Kontak,
 * Bantuan, Galeri, Akun) tidak diberi tanda.
 *
 * ## Pola halaman pengaturan (rencana Tahap 2, "Pola halaman")
 *
 * Contoh pengendali satu formulir, `App\Controllers\Admin\Pengaturan\AcaraController`
 * (rute `GET` → `index`, `POST` → `simpan`):
 *
 *     public function index(): string
 *     {
 *         // 1. Tampilkan formulir berisi nilai tersimpan.
 *         return $this->tampilkan(['nama' => setting('Acara.nama'), ...]);
 *     }
 *
 *     public function simpan(): ResponseInterface|string
 *     {
 *         $isian = [
 *             'nama' => trim((string) $this->request->getPost('nama')),
 *             ...
 *         ];
 *
 *         // 2. Isian salah: tampilkan ulang formulir (status 200, tanpa
 *         //    pengalihan) dengan isian yang diketik dan pesan per kotak.
 *         if (! $this->validateData($isian, ['nama' => [
 *             'rules'  => 'required|max_length[100]',
 *             'errors' => ['required' => 'Nama acara belum diisi. Tulis nama acara, misalnya MilkLife Athletics Challenge.'],
 *         ]])) {
 *             return $this->tampilkan($isian, $this->validator->getErrors());
 *         }
 *
 *         // 3. Berhasil: simpan, lalu alihkan dengan jendela pesan berisi yang berubah (F16-06, K322).
 *         $lama = ['nama' => (string) setting('Acara.nama')];
 *         setting('Acara.nama', $isian['nama']);
 *
 *         return redirect()->to('admin/pengaturan/acara')->with('pesan_jendela', JendelaPesan::simpan(
 *             'Data acara disimpan',
 *             JendelaPesan::perubahan($lama, ['nama' => $isian['nama']], ['nama' => 'Nama acara']),
 *         ));
 *     }
 *
 *     private function tampilkan(array $isian, array $galat = []): string
 *     {
 *         return view('admin/pengaturan/acara', ['isian' => $isian, 'galat' => $galat]);
 *     }
 *
 * Tampilannya:
 *
 *     <?= $this->extend('tata_letak/admin_tw') ?>
 *     <?= $this->section('judul') ?>Data acara<?= $this->endSection() ?>
 *     <?= $this->section('isi') ?>
 *     <div class="p-4 sm:p-6">
 *         <?= $this->include('admin/pengaturan/_navigasi') ?>
 *         <?= view('admin/_galat_isian_tw', ['galat' => $galat], ['saveData' => false]) ?>
 *         <form action="<?= site_url('admin/pengaturan/acara') ?>" method="post" novalidate> <?= csrf_field() ?> … </form>
 *     </div>
 *     <?= $this->endSection() ?>
 *
 * - Pesan kilat (`pesan_jendela`, `pesan_sukses`, `pesan_galat`) ditampilkan
 *   tata letak lewat `tata_letak/_pesan_tw.php`; halaman tidak menampilkannya
 *   sendiri. Simpan, impor, tindakan massal, dan hapus memakai `pesan_jendela`
 *   (`pesan_jendela()`, `App\Libraries\Panel\JendelaPesan`); `pesan_sukses`
 *   hanya untuk tindakan kecil berulang (naik/turun urutan, sakelar tampil).
 * - Gagal karena keadaan data (misalnya hapus yang tidak diizinkan): alihkan
 *   dengan `pesan_galat` yang menyebut sebab dan jalan keluarnya.
 * - Hapus: formulir `POST` dengan `csrf_field()` dan
 *   `data-konfirmasi="<kalimat>"`; skrip `aset/js/konfirmasi.js` dimuat di
 *   bagian `skrip`. Contoh di komentar kepala `public/aset/js/konfirmasi.js`.
 * - Uji: `Tests\Support\KirimFormulir` (contoh di komentar kelasnya) dan
 *   `tests/fitur/BerandaPengaturanPolaHalamanTest.php`.
 */
class BerandaPengaturanController extends BaseController
{
    public function index(): string
    {
        $kelengkapan = (new DataKelengkapan())->kelengkapan();
        $halaman     = array_map(static function (array $butir) use ($kelengkapan): array {
            $nilai = $kelengkapan->untukHalaman($butir['kunci']);

            if ($nilai !== null) {
                $butir['lengkap']                = $nilai['lengkap'];
                $butir['keterangan_kelengkapan'] = $nilai['lengkap'] ? '' : $nilai['keterangan'];
            }

            return $butir;
        }, self::daftarHalaman());

        return view('admin/pengaturan/index', [
            'kelompok' => self::kelompokkan($halaman),
        ]);
    }

    /**
     * Semua halaman pengaturan dan halaman Akun, berurutan seperti tampil di
     * daftar dan navigasi.
     *
     * - `kunci`: nama pendek yang tetap, untuk dicocokkan (F2-09, uji).
     * - `label`: judul kartu dan butir navigasi.
     * - `ikon`: nama ikon Lucide (`ikon()`, Tahap 9).
     * - `alamat`: jalur untuk `site_url()`.
     * - `keterangan`: satu kalimat pendek tentang isinya.
     * - `kelompok`: judul kelompok kartu di halaman daftar.
     * - `lengkap`: `null` (tanpa butir kelengkapan), `true`, atau `false`; diisi `index()`.
     * - `keterangan_kelengkapan`: kalimat apa yang belum lengkap; diisi `index()`.
     *
     * @return list<array{kunci: string, label: string, ikon: string, alamat: string, keterangan: string, kelompok: string, lengkap: bool|null, keterangan_kelengkapan: string}>
     */
    public static function daftarHalaman(): array
    {
        $wajib  = 'Wajib diisi sebelum pendaftaran dibuka';
        $depan  = 'Isi halaman depan';
        $sendiri = 'Akun Anda';

        $daftar = [
            ['acara', 'Data acara', 'calendar-days', 'admin/pengaturan/acara', 'Nama, seri, tahun, tempat, dan tanggal acara.', $wajib],
            ['pendaftaran', 'Pendaftaran', 'door-open', 'admin/pengaturan/pendaftaran', 'Jadwal buka dan tutup, buka manual, tampilan usia, dan batas-batas pendaftaran.', $wajib],
            ['kelompok-umur', 'Kelompok umur', 'users', 'admin/pengaturan/kelompok-umur', 'Batas tahun lahir, jenjang sekolah yang boleh ikut, biaya, dan awalan nomor atlet (BIB).', $wajib],
            ['nomor-lomba', 'Nomor lomba', 'trophy', 'admin/pengaturan/nomor-lomba', 'Nomor individu dan beregu tiap kelompok umur, beserta biaya beregu.', $wajib],
            ['pembayaran', 'Pembayaran', 'landmark', 'admin/pengaturan/pembayaran', 'Rekening, nomor WA konfirmasi, dan isi pesan pembayaran.', $wajib],
            ['halaman-depan', 'Halaman depan', 'app-window', 'admin/pengaturan/halaman-depan', 'Gambar kepala, logo, judul, teks, dan pesan WA.', $depan],
            ['jadwal', 'Agenda', 'clock', 'admin/pengaturan/jadwal', 'Sosialisasi, pertemuan teknik (technical meeting), dan agenda lain.', $depan],
            ['unduhan', 'Unduhan', 'download', 'admin/pengaturan/unduhan', 'Flyer, juknis, dan berkas lain untuk diunduh sekolah.', $depan],
            ['kontak', 'Kontak', 'phone', 'admin/pengaturan/kontak', 'Narahubung dan media sosial.', $depan],
            ['bantuan', 'Bantuan', 'circle-help', 'admin/pengaturan/bantuan', 'Tanya-jawab di halaman Bantuan dan di formulir pendaftaran.', $depan],
            ['galeri', 'Galeri', 'images', 'admin/pengaturan/galeri', 'Album foto lomba yang diunggah panitia, atau tautan ke Instagram dan Google Drive.', $depan],
            ['teks-berjalan', 'Teks berjalan', 'megaphone', 'admin/pengaturan/teks-berjalan', 'Satu baris pengumuman singkat yang bergerak di atas halaman publik.', $depan],
            ['sponsor', 'Sponsor', 'handshake', 'admin/pengaturan/sponsor', 'Logo sponsor di bagian "Didukung oleh" di atas kaki halaman publik.', $depan],
            ['pengumuman', 'Pengumuman', 'message-square-text', 'admin/pengaturan/pengumuman', 'Jendela untuk pengunjung: keputusan resmi panitia dan pengumuman (teks, gambar, berkas, atau video).', $depan],
            ['asisten', 'Sobat MilkLife', 'bot', 'admin/pengaturan/asisten', 'Tombol tanya-jawab di web: sapaan, saran pertanyaan, batas, dan riwayat pertanyaan.', $depan],
            ['tabel-skor', 'Tabel skor', 'table', 'admin/pengaturan/tabel-skor', 'Tabel prestasi ke poin untuk Trilomba dan nomor multi-lomba lain.', 'Hasil lomba'],
            ['hasil', 'Aturan klasemen', 'award', 'admin/pengaturan/hasil', 'Metode klasemen juara umum: medali atau poin per peringkat, serta tanda CR dan teks peringkat gabungan di dokumen.', 'Hasil lomba'],
            ['aturan-bagi', 'Aturan bagi babak', 'split', 'admin/pengaturan/aturan-bagi', 'Cara peserta Semi final dan Final dibagi ke heat dan lintasan menurut peringkat babak sebelumnya.', 'Hasil lomba'],
            ['aturan-lolos', 'Aturan lolos', 'list-filter', 'admin/pengaturan/aturan-lolos', 'Siapa yang lolos ke Final dari babak beberapa heat: kedatangan teratas tiap heat (Q) dan waktu terbaik (q).', 'Hasil lomba'],
            ['videotron', 'Videotron', 'monitor', 'admin/pengaturan/videotron', 'Alamat videotron untuk operator: tampil atau tidak, gambar latar, dan papan putar.', 'Hasil lomba'],
            ['buku', 'Buku', 'book-open', 'admin/pengaturan/buku', 'Sampul, kaki halaman, logo, dan tanda tangan Buku Acara dan Buku Hasil.', 'Hasil lomba'],
            ['akun-juri', 'Akun juri dan wasit', 'clipboard-pen', 'admin/pengaturan/akun-juri', 'Satu akun per juri (foto lembar juri) atau per wasit (isian hasil).', 'Hasil lomba'],
            ['tautan-masuk', 'Tautan masuk', 'link', 'admin/pengaturan/tautan-masuk', 'Tautan sekali ketuk untuk masuk ke panel tanpa kata sandi, untuk admin, juri, atau wasit.', 'Hasil lomba'],
            ['istilah', 'Istilah', 'languages', 'admin/pengaturan/istilah', 'Sebutan sistem di web dan laporan resmi, misalnya BIB atau COMP, Sekolah atau TEAM.', 'Hasil lomba'],
            ['tahap-dasbor', 'Tahap dasbor', 'list-checks', 'admin/pengaturan/tahap-dasbor', 'Langkah panitia di kartu Tahap berikutnya di dasbor: urutan, tanggal, dan tanda selesai.', 'Hasil lomba'],
            ['cadangan', 'Cadangan', 'database-backup', 'admin/pengaturan/cadangan', 'Unduh semua data, pengaturan, dan berkas unggahan, atau pulihkan dari berkas cadangan.', 'Data'],
            ['akun', 'Akun', 'user-cog', 'admin/akun', 'Ganti nama, nama pengguna, dan kata sandi Anda.', $sendiri],
        ];

        return array_map(static fn (array $butir): array => [
            'kunci'                  => $butir[0],
            'label'                  => $butir[1],
            'ikon'                   => $butir[2],
            'alamat'                 => $butir[3],
            'keterangan'             => $butir[4],
            'kelompok'               => $butir[5],
            'lengkap'                => null,
            'keterangan_kelengkapan' => '',
        ], $daftar);
    }

    /**
     * Kelompokkan butir menurut `kelompok`, urutan tetap seperti daftarnya.
     *
     * @param list<array<string, mixed>> $halaman
     *
     * @return array<string, list<array<string, mixed>>>
     */
    private static function kelompokkan(array $halaman): array
    {
        $kelompok = [];

        foreach ($halaman as $butir) {
            $kelompok[$butir['kelompok']][] = $butir;
        }

        return $kelompok;
    }
}
