<?php

namespace App\Controllers;

use App\Libraries\BukaTutupPendaftaran;
use App\Libraries\DataPendaftaran;
use App\Libraries\IsiHalamanDepan;
use App\Libraries\Turnstile;
use App\Models\BuktiBayarModel;

/**
 * Cek pendaftaran lewat NPSN atau ID pendaftaran (`/cek-pendaftaran`,
 * rancangan 8).
 *
 * Formulir memakai GET (`?kode=`): tidak mengubah data, jadi hasilnya bisa
 * dibuka ulang. NPSN menampilkan semua pendaftaran sekolah itu berurutan
 * per pendaftaran (K49); ID menampilkan satu pendaftaran. ID lama dari
 * pendaftaran yang sudah digabung menampilkan pendaftaran gabungannya dengan
 * keterangan (K109). Hanya bisa dipakai bila pengaturan lengkap (rancangan
 * 6.1). Setiap pencarian dihitung oleh pembatas laju per alamat IP
 * (rancangan 13).
 *
 * Bila Cloudflare Turnstile aktif (K122), formulir memuat pemeriksaan
 * keamanan dan pencarian tanpa token yang sah ditolak dengan 403. Setelah
 * lolos sekali, pengunjung tidak diperiksa lagi selama `LAMA_LOLOS` detik
 * (izin di sesi, K128), supaya alamat `?kode=` setelah unggah bukti bayar dan
 * muat ulang halaman hasil tetap bisa dibuka; token Turnstile sekali pakai.
 * Izin itu terikat alamat IP saat lolos dan berlaku untuk paling banyak
 * `BATAS_PENCARIAN_IZIN` pencarian (K236): alamat IP lain atau pencarian
 * berikutnya diperiksa Turnstile lagi. Bila Turnstile mati, hanya pembatas
 * laju per alamat IP yang berlaku.
 */
class CekPendaftaranController extends BaseController
{
    /**
     * Batas pencarian per alamat IP dalam satu jendela waktu.
     */
    public const BATAS_PENCARIAN = 10;

    /**
     * Lama jendela pembatasan pencarian, dalam detik.
     */
    public const JENDELA_DETIK = 60;

    /**
     * Lama pengunjung tidak diperiksa Turnstile lagi setelah lolos, dalam detik.
     */
    public const LAMA_LOLOS = 1800;

    /**
     * Jumlah pencarian paling banyak dengan satu izin Turnstile (K236),
     * termasuk pencarian yang membuat izin itu.
     */
    public const BATAS_PENCARIAN_IZIN = 30;

    /**
     * Kunci sesi izin Turnstile: `['sampai' => waktu Unix, 'ip' => alamat IP
     * saat lolos, 'pencarian' => jumlah pencarian dengan izin ini]`.
     */
    public const KUNCI_LOLOS = 'cek_turnstile_izin';

    public const PESAN_BELUM = 'Pemeriksaan keamanan belum selesai. Tunggu sampai kotak di bawah isian bercentang hijau, lalu tekan Cari.';

    public function index(): string
    {
        // Hasil cek memuat data siswa dan alamat bukti rahasia: jangan disimpan
        // tembolok peramban, proksi, atau Cloudflare.
        $this->response->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $this->response->setHeader('Pragma', 'no-cache');

        $isi  = new IsiHalamanDepan();
        $data = [
            'namaAcara' => $isi->acara()['nama'],
            'siap'      => $isi->bukaTutup()->keadaan() !== BukaTutupPendaftaran::DISIAPKAN,
            'kode'      => '',
            'galat'     => null,
            'info'      => null,
            'hasil'     => [],
            // Tombol tanya panitia untuk atlet yang ditolak (K116).
            'waTanya'   => $isi->waTanya(),
            // Tombol WA di keputusan resmi panitia (K200, F12-04).
            'waPanitia' => $isi->waPanitia(),
            'turnstile' => null,
        ];

        $turnstile = new Turnstile();
        $alamatIp  = $this->request->getIPAddress();
        $izin      = $turnstile->aktif() ? self::izinBerlaku(session()->get(self::KUNCI_LOLOS), $alamatIp) : null;
        $lolos     = ! $turnstile->aktif() || $izin !== null;

        if (! $lolos) {
            $data['turnstile'] = $turnstile->untukHalaman(Turnstile::AKSI_CEK);
        }

        $masukan = $this->request->getGet('kode');

        if (! $data['siap'] || $masukan === null) {
            return view('cek_pendaftaran', $data);
        }

        $kode         = strtoupper((string) preg_replace('/\s+/u', '', is_string($masukan) ? $masukan : ''));
        $data['kode'] = mb_substr($kode, 0, 30);

        if ($kode === '') {
            $data['galat'] = 'NPSN atau ID pendaftaran belum diisi. Tulis 8 angka NPSN sekolah, atau ID pendaftaran seperti MAC2A0000126.';

            return view('cek_pendaftaran', $data);
        }

        $pembatas = service('throttler');
        if (! $pembatas->check('cek-' . hash('sha256', $alamatIp), self::BATAS_PENCARIAN, self::JENDELA_DETIK)) {
            $detik = max(1, $pembatas->getTokenTime());

            $this->response->setStatusCode(429);
            $this->response->setHeader('Retry-After', (string) $detik);
            $data['galat'] = 'Terlalu banyak pencarian dalam waktu singkat. Tunggu ' . $detik . ' detik, lalu cari lagi.';

            return view('cek_pendaftaran', $data);
        }

        if (! $lolos) {
            $token = $this->request->getGet(Turnstile::NAMA_ISIAN);
            $galat = $token === null || $token === '' ? self::PESAN_BELUM : $turnstile->periksa($token, Turnstile::AKSI_CEK, $alamatIp);

            if ($galat !== null) {
                $this->response->setStatusCode(403);
                $data['galat'] = $galat;

                return view('cek_pendaftaran', $data);
            }

            $izin              = ['sampai' => time() + self::LAMA_LOLOS, 'ip' => $alamatIp, 'pencarian' => 0];
            $data['turnstile'] = null;
        }

        if ($izin !== null) {
            $izin['pencarian']++;
            session()->set(self::KUNCI_LOLOS, $izin);

            // Izin habis dipakai: formulir di halaman hasil langsung memuat
            // pemeriksaan lagi, supaya pencarian berikutnya tidak ditolak.
            if ($izin['pencarian'] >= self::BATAS_PENCARIAN_IZIN) {
                $data['turnstile'] = $turnstile->untukHalaman(Turnstile::AKSI_CEK);
            }
        }

        $baca = new DataPendaftaran();

        if (preg_match('/^\d{8}$/', $kode) === 1) {
            $data['hasil'] = $baca->cariNpsn($kode);
            $data['galat'] = $data['hasil'] === [] ? 'Belum ada pendaftaran dengan NPSN ' . $kode . '. Periksa lagi 8 angka NPSN sekolah. Bila sekolah mendaftar tanpa NPSN, cari dengan ID pendaftaran.' : null;
        } elseif (preg_match('/^MAC[0-9A-Z]{1,17}$/', $kode) === 1) {
            $satu          = $baca->cariId($kode);
            $data['hasil'] = $satu === null ? [] : [$satu];
            $data['galat'] = $satu === null ? 'Pendaftaran dengan ID ' . $kode . ' tidak ditemukan. Cocokkan lagi dengan ID di bukti pendaftaran atau pesan konfirmasi WhatsApp, misalnya MAC2A0000126.' : null;

            // ID lama dari pendaftaran yang sudah digabung (K109).
            if ($satu !== null && $satu['id_pendaftaran'] !== $kode) {
                $data['info'] = 'Pendaftaran ' . $kode . ' sudah digabung ke ' . $satu['id_pendaftaran'] . ' bersama pendaftaran lain dari sekolah yang sama. '
                    . 'Mulai sekarang, pakai ID ' . $satu['id_pendaftaran'] . ' dan cetak ulang bukti pendaftarannya.';
            }
        } else {
            $data['galat'] = 'Isian belum sesuai. Tulis 8 angka NPSN sekolah (contoh 20300001), atau ID pendaftaran yang diawali MAC (contoh MAC2A0000126).';
        }

        // Jumlah bukti bayar yang sudah diunggah, untuk kotak unggah di kartu (K83).
        foreach ($data['hasil'] as &$p) {
            $p['jumlah_bukti_bayar'] = model(BuktiBayarModel::class)->jumlahMilik((int) $p['id']);
        }
        unset($p);

        return view('cek_pendaftaran', $data);
    }

    /**
     * Izin Turnstile dari sesi bila masih berlaku untuk alamat IP ini: belum
     * lewat waktunya, alamat IP sama, dan belum `BATAS_PENCARIAN_IZIN`
     * pencarian. Izin bentuk lama (hanya waktu) tidak berlaku lagi.
     *
     * @return array{sampai: int, ip: string, pencarian: int}|null
     */
    public static function izinBerlaku(mixed $izin, string $alamatIp): ?array
    {
        if (! is_array($izin) || ! isset($izin['sampai'], $izin['ip'], $izin['pencarian'])) {
            return null;
        }

        $izin = ['sampai' => (int) $izin['sampai'], 'ip' => (string) $izin['ip'], 'pencarian' => (int) $izin['pencarian']];

        if ($izin['sampai'] <= time() || ! hash_equals($izin['ip'], $alamatIp) || $izin['pencarian'] >= self::BATAS_PENCARIAN_IZIN) {
            return null;
        }

        return $izin;
    }
}
