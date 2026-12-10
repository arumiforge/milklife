<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Hasil\FotoLembarJuri;
use App\Libraries\Hasil\LembarJuri;
use App\Libraries\Hasil\SeriLintasan;
use App\Libraries\Hasil\SesiLomba;
use App\Libraries\Hasil\UnduhanSeri;
use App\Libraries\KertasPdf;
use App\Libraries\SesiAdmin;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\I18n\Time;
use DateTimeInterface;

/**
 * Lembar juri di panel (F9-09; foto lembar juri F13-02, K223): `admin/juri`.
 * Juri mengisi lembar kertas; di panel juri hanya melihat daftar heat,
 * mencetak lembar juri, dan mengunggah foto lembarnya per heat. Hasil diisi
 * admin atau wasit di Isian wasit (`WasitController`).
 *
 * - `index`: babak per hari jadwal, hari ini di atas, dengan saringan hari,
 *   sesi, kata cari, dan belum lengkap. Tanpa saringan di alamat, pada hari
 *   lomba daftar langsung tersaring hari ini, sesi yang sedang berjalan
 *   menurut jam WIB, dan belum lengkap (F15-34, K304 butir 1;
 *   `saringanBawaan()`); `?semua=1` menampilkan semua babak.
 * - `babak`: satu blok per heat: jam, peserta, foto lembar juri, unggah.
 *   Kembali ke daftar membawa saringan dari `?kembali=` (hanya alamat daftar
 *   panel ini, `kueriKembali()`), dan Babak berikutnya di sesi yang sama
 *   (`babakBerikutnya()`).
 * - `pdf`: lembar juri satu babak menurut cara start (`LembarJuri::pdf()`,
 *   F15-10): per heat dengan lintasan, per kelompok start bersama dengan
 *   urutan tiba dan waktu, atau satu daftar lapangan dengan percobaan.
 * - `unggah`, `ganti`, `hapusFoto`: foto per heat (`FotoLembarJuri`); juri
 *   hanya mengganti atau menghapus fotonya sendiri, admin semua foto.
 * - `foto`: menyajikan foto (`?ukuran=kecil` untuk gambar kecil) untuk
 *   admin, juri, dan wasit (`AdminFilter`).
 * - `simpan`: rute isian hasil lama dari ponsel, sekarang selalu ditolak
 *   dengan pesan yang menunjuk Isian wasit.
 */
class JuriController extends BaseController
{
    public const PESAN_ISIAN_DITUTUP = 'Hasil tidak lagi diisi di Lembar juri. Juri cukup mengunggah foto lembar juri per heat; hasil diisi admin atau wasit di halaman Isian wasit.';

    public function index(): string
    {
        (new FotoLembarJuri())->bersihkanYatim();

        return view('admin/juri/index', self::dataDaftar($this->request->getGet(), Time::now()));
    }

    public function babak(int $id): string
    {
        $heat = (new LembarJuri())->heat($id) ?? throw PageNotFoundException::forPageNotFound('Babak tidak ditemukan.');
        $buka = $this->request->getGet('seri');

        return view('admin/juri/babak', $heat + self::dataNavigasi($id, 'admin/juri', $this->request->getGet('kembali')) + [
            'buka'    => is_numeric($buka) ? (int) $buka : null,
            'peran'   => SesiAdmin::peran(),
            'adminId' => self::adminId(),
        ]);
    }

    public function pdf(int $id): ResponseInterface
    {
        $daftar = (new SeriLintasan())->untukUnduhan([$id]);

        if ($daftar === []) {
            throw PageNotFoundException::forPageNotFound('Babak ini belum dibagi ke heat, jadi lembar juri belum bisa dicetak.');
        }

        $babak = $daftar[0]['babak'];
        $nama  = str_replace('Daftar_Heat_', 'Lembar_Juri_', UnduhanSeri::namaBerkas($babak['nomor']['kelompok_umur'] . ' ' . $babak['nomor']['nama'] . ' ' . $babak['nama'], 'pdf'));

        return $this->response
            ->setContentType('application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $nama . '"')
            ->setBody(LembarJuri::pdf($daftar[0], KertasPdf::dariPermintaan()));
    }

    public function unggah(int $id): RedirectResponse
    {
        $heat = (new LembarJuri())->heat($id) ?? throw PageNotFoundException::forPageNotFound('Babak tidak ditemukan.');
        $seri = $this->request->getPost('seri');
        $seri = is_string($seri) && preg_match('/^\d{1,2}$/D', $seri) === 1 ? (int) $seri : -1;

        if (! isset($heat['seri'][$seri])) {
            return redirect()->to('admin/juri/babak/' . $id)->with('pesan_galat', 'Heat itu tidak ada lagi di babak ini. Muat ulang halaman, lalu pilih heat yang benar.');
        }

        $hasil  = (new FotoLembarJuri())->unggah($id, $seri, $this->request->getFileMultiple('foto') ?? []);
        $alamat = self::alamatSeri($id, $seri, self::kueriKembali($this->request->getPost('kembali'), 'admin/juri'));

        if ($hasil['tersimpan'] === 0) {
            return redirect()->to($alamat)->with('pesan_galat', 'Foto belum tersimpan. ' . implode(' ', $hasil['galat']));
        }

        $pesan = $hasil['tersimpan'] . ' foto tersimpan' . match (true) {
            $seri === 0                              => ' di peserta yang belum dibagi ke heat',
            LembarJuri::satuDaftar($heat['babak']) => '',
            default                                  => ' di ' . LembarJuri::namaSeri($heat['babak'], $seri),
        } . '.';

        if ($hasil['galat'] !== []) {
            return redirect()->to($alamat)->with('pesan_galat', $pesan . ' Foto lain belum tersimpan. ' . implode(' ', $hasil['galat']));
        }

        return redirect()->to($alamat)->with('pesan_sukses', $pesan);
    }

    public function ganti(int $id): RedirectResponse
    {
        [$foto, $tolak] = $this->fotoBolehUbah($id);

        if ($foto === null) {
            return $tolak;
        }

        // Ganti dari galeri (`foto`) atau kamera ponsel (`foto_kamera`, F17-34).
        $galeri = $this->request->getFile('foto');
        $berkas = $galeri !== null && $galeri->getError() !== UPLOAD_ERR_NO_FILE ? $galeri : ($this->request->getFile('foto_kamera') ?? $galeri);
        $pesan  = (new FotoLembarJuri())->ganti($foto, $berkas);

        return redirect()->to(self::alamatSeri($foto['babak_id'], $foto['seri']))
            ->with($pesan === null ? 'pesan_sukses' : 'pesan_galat', $pesan === null ? 'Foto sudah diganti.' : 'Foto belum diganti. ' . $pesan);
    }

    public function hapusFoto(int $id): RedirectResponse
    {
        [$foto, $tolak] = $this->fotoBolehUbah($id);

        if ($foto === null) {
            return $tolak;
        }

        (new FotoLembarJuri())->hapus($foto);

        return redirect()->to(self::alamatSeri($foto['babak_id'], $foto['seri']))->with('pesan_jendela', pesan_jendela('Foto dihapus', [], 'sukses', 'Foto sudah dihapus.'));
    }

    public function foto(int $id): ResponseInterface
    {
        $berkas = new FotoLembarJuri();
        $foto   = $berkas->cari($id) ?? throw PageNotFoundException::forPageNotFound('Foto tidak ditemukan.');
        $kecil  = $this->request->getGet('ukuran') === 'kecil';
        $penuh  = $berkas->jalurPenuh($foto['berkas'], $kecil);

        // Gambar kecil hilang: kirim foto besarnya.
        if ($kecil && ($penuh === null || ! is_file($penuh))) {
            $penuh = $berkas->jalurPenuh($foto['berkas']);
        }

        if ($penuh === null || ! is_file($penuh)) {
            throw PageNotFoundException::forPageNotFound('Berkas foto tidak ditemukan di server.');
        }

        return $this->response
            ->setContentType('image/jpeg', '')
            ->setHeader('Content-Disposition', 'inline; filename="lembar-juri-' . $id . ($kecil ? '-kecil' : '') . '.jpg"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody((string) file_get_contents($penuh));
    }

    /**
     * Rute simpan hasil per baris lama (F9-09): ditolak sejak K223.
     */
    public function simpan(int $babakId, int $hasilId): RedirectResponse|ResponseInterface
    {
        if ($this->request->isAJAX() || str_contains($this->request->getHeaderLine('Accept'), 'application/json')) {
            return $this->response->setStatusCode(410)->setJSON(['status' => 'ditolak', 'pesan' => self::PESAN_ISIAN_DITUTUP, 'csrf' => csrf_hash()]);
        }

        return redirect()->to('admin/juri/babak/' . $babakId)->with('pesan_galat', self::PESAN_ISIAN_DITUTUP);
    }

    /**
     * `[foto, null]`, atau `[null, pengalihan dengan pesan]` bila foto tidak
     * ada atau tidak boleh diubah akun ini.
     *
     * @return array{0: array<string, mixed>, 1: null}|array{0: null, 1: RedirectResponse}
     */
    private function fotoBolehUbah(int $id): array
    {
        $foto = (new FotoLembarJuri())->cari($id);

        if ($foto === null) {
            return [null, redirect()->to('admin/juri')->with('pesan_galat', 'Foto itu tidak ditemukan, mungkin sudah dihapus.')];
        }

        if (! FotoLembarJuri::bolehUbah($foto, SesiAdmin::peran(), self::adminId())) {
            return [null, redirect()->to(self::alamatSeri($foto['babak_id'], $foto['seri']))->with('pesan_galat', 'Foto ini diunggah ' . $foto['nama_pengunggah'] . '. Juri hanya bisa mengganti atau menghapus foto unggahannya sendiri. Minta admin panitia bila foto ini perlu diubah.')];
        }

        return [$foto, null];
    }

    /**
     * Saringan daftar babak dari kueri (`hari`, `sesi`, `cari`, `belum`).
     *
     * @param array<string, mixed> $kueri
     *
     * @return array{hari: string, sesi: string, cari: string, belum: bool}
     */
    public static function saringan(array $kueri): array
    {
        $hari = is_string($kueri['hari'] ?? null) && preg_match('/^(\d{4}-\d{2}-\d{2}|belum)$/D', $kueri['hari']) === 1 ? $kueri['hari'] : '';
        $sesi = is_string($kueri['sesi'] ?? null) && preg_match('/^(sesi-\d{1,3}|tanpa-jam)$/D', $kueri['sesi']) === 1 ? $kueri['sesi'] : '';

        return [
            'hari'  => $hari,
            'sesi'  => $sesi,
            'cari'  => is_string($kueri['cari'] ?? null) ? mb_substr(trim($kueri['cari']), 0, 60) : '',
            'belum' => ($kueri['belum'] ?? null) === '1',
        ];
    }

    /**
     * Data halaman daftar babak Lembar juri dan Isian wasit: daftar tersaring,
     * saringan aktif, apakah itu saringan bawaan (F15-34), dan kueri saringan
     * untuk tautan babak (`kembali`).
     *
     * @param array<string, mixed> $kueri
     *
     * @return array<string, mixed>
     */
    public static function dataDaftar(array $kueri, DateTimeInterface $kini): array
    {
        $daftar = (new LembarJuri())->daftar($kini);
        $sesi   = (new SesiLomba())->semua();
        $hariIni = $daftar['hari_ini'];
        $pilih  = self::saringanBawaan($kueri, $hariIni, array_values(array_filter($sesi, static fn (array $s): bool => $s['tanggal'] === $hariIni)), $kini);

        return [
            'hari'        => LembarJuri::saring($daftar['hari'], $pilih['saringan']),
            'semuaHari'   => array_keys($daftar['hari']),
            'hariIni'     => $hariIni,
            'saringan'    => $pilih['saringan'],
            'bawaan'      => $pilih['bawaan'],
            // Di luar hari lomba tanpa saringan: tautan babak tanpa `kembali` (daftar biasa sama saja).
            'kueriDaftar' => ($kueriSaring = self::kueriDaftar($pilih['saringan'])) === 'semua=1' && $hariIni === null ? '' : $kueriSaring,
            'sesi'        => $sesi,
            'adaBabak'    => $daftar['hari'] !== [],
        ];
    }

    /**
     * Saringan daftar babak dengan saringan bawaan hari lomba (murni, F15-34,
     * K304 butir 1). Bila kueri membawa salah satu saringan (`hari`, `sesi`,
     * `cari`, `belum`) atau `semua`, kueri itu dipakai apa adanya. Bila tidak
     * dan hari ini punya babak (`$hariIni`), saringannya hari ini, sesi yang
     * sedang berjalan menurut jam `$kini` (sesi terakhir yang sudah mulai;
     * sebelum sesi pertama: sesi pertama, yaitu sesi berikutnya), dan belum
     * lengkap. Di luar hari lomba tanpa saringan, seperti sebelumnya.
     *
     * @param array<string, mixed>                 $kueri
     * @param list<array{jam: string, nomor: int}> $sesiHari sesi hari ini, urut jam
     *
     * @return array{saringan: array{hari: string, sesi: string, cari: string, belum: bool}, bawaan: bool}
     */
    public static function saringanBawaan(array $kueri, ?string $hariIni, array $sesiHari, DateTimeInterface $kini): array
    {
        foreach (['hari', 'sesi', 'cari', 'belum', 'semua'] as $kunci) {
            if (array_key_exists($kunci, $kueri)) {
                return ['saringan' => self::saringan($kueri), 'bawaan' => false];
            }
        }

        if ($hariIni === null) {
            return ['saringan' => self::saringan([]), 'bawaan' => false];
        }

        $sesiHari = array_values($sesiHari);
        $indeks   = SesiLomba::indeks($kini->format('H:i'), $sesiHari);

        return [
            'saringan' => [
                'hari'  => $hariIni,
                'sesi'  => $indeks === null ? '' : 'sesi-' . $sesiHari[$indeks]['nomor'],
                'cari'  => '',
                'belum' => true,
            ],
            'bawaan' => true,
        ];
    }

    /**
     * Kueri alamat daftar untuk saringan ini (`hari=…&sesi=…&belum=1`);
     * tanpa saringan apa pun `semua=1`, supaya kembali ke daftar tidak
     * memasang saringan bawaan lagi.
     *
     * @param array{hari: string, sesi: string, cari: string, belum: bool} $saringan
     */
    public static function kueriDaftar(array $saringan): string
    {
        $kueri = array_filter([
            'hari'  => $saringan['hari'],
            'sesi'  => $saringan['sesi'],
            'cari'  => $saringan['cari'],
            'belum' => $saringan['belum'] ? '1' : '',
        ], static fn (string $nilai): bool => $nilai !== '');

        return $kueri === [] ? 'semua=1' : http_build_query($kueri, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * Kueri daftar dari isian `kembali` (murni, F15-34): hanya alamat daftar
     * panel ini sendiri (`$alamat`, misalnya `admin/wasit?hari=…`, boleh
     * diawali `/`). Saringannya dibaca ulang lewat `saringan()` lalu ditulis
     * ulang, jadi alamat luar, skema, atau isian asing tidak pernah ikut.
     * `''` bila `kembali` kosong atau ditolak (daftar dengan saringan bawaan).
     */
    public static function kueriKembali(mixed $kembali, string $alamat): string
    {
        if (! is_string($kembali) || $kembali === '' || strlen($kembali) > 300) {
            return '';
        }

        if (preg_match('#^/?' . preg_quote($alamat, '#') . '(?:\?([A-Za-z0-9_.~%&=+-]*))?$#D', $kembali, $cocok) !== 1) {
            return '';
        }

        parse_str($cocok[1] ?? '', $kueri);

        return self::kueriDaftar(self::saringan($kueri));
    }

    /**
     * Tautan Kembali ke daftar dan Babak berikutnya di halaman satu babak
     * (F15-34): `kueriDaftar` (kueri daftar yang sudah diperiksa, kosong bila
     * tanpa `kembali`), `alamatDaftar`, dan `berikutnya` (butir
     * `LembarJuri::daftar()` atau null).
     *
     * @return array{kueriDaftar: string, alamatDaftar: string, berikutnya: array<string, mixed>|null}
     */
    public static function dataNavigasi(int $id, string $alamat, mixed $kembali): array
    {
        $kueri = self::kueriKembali($kembali, $alamat);

        return [
            'kueriDaftar'  => $kueri,
            'alamatDaftar' => site_url($alamat) . ($kueri === '' ? '' : '?' . $kueri),
            'berikutnya'   => self::babakBerikutnya((new LembarJuri())->daftar(Time::now())['hari'], $id),
        ];
    }

    /**
     * Babak sesudah `$id` di hari dan sesi yang sama (murni, F15-34), menurut
     * urutan `LembarJuri::daftar()` (jam, lalu kode). `null` bila `$id`
     * babak terakhir sesinya atau tidak ada di daftar. Babak tanpa jam hanya
     * bersambung dengan babak tanpa jam di hari yang sama.
     *
     * @param array<string, list<array<string, mixed>>> $hari `LembarJuri::daftar()['hari']`
     *
     * @return array<string, mixed>|null
     */
    public static function babakBerikutnya(array $hari, int $id): ?array
    {
        foreach ($hari as $daftar) {
            $daftar = array_values($daftar);

            foreach ($daftar as $i => $b) {
                if ($b['id'] !== $id) {
                    continue;
                }

                $lanjut = $daftar[$i + 1] ?? null;

                return $lanjut !== null && ($lanjut['sesi'] ?? '') === ($b['sesi'] ?? '') ? $lanjut : null;
            }
        }

        return null;
    }

    /**
     * Alamat satu babak yang membawa saringan daftar (`?kembali=`), untuk
     * kartu babak di daftar dan tombol Babak berikutnya (F15-34).
     */
    public static function alamatBabak(string $alamat, int $id, string $kueriDaftar): string
    {
        return site_url($alamat . '/babak/' . $id) . ($kueriDaftar === '' ? '' : '?kembali=' . rawurlencode($alamat . '?' . $kueriDaftar));
    }

    public static function alamatSeri(int $babakId, int $seri, string $kueriDaftar = ''): string
    {
        $kembali = $kueriDaftar === '' ? '' : '&kembali=' . rawurlencode('admin/juri?' . $kueriDaftar);

        return site_url('admin/juri/babak/' . $babakId) . '?seri=' . $seri . $kembali . '#seri-' . $seri;
    }

    public static function adminId(): ?int
    {
        $id = session(SesiAdmin::KUNCI_ID);

        return is_int($id) && $id > 0 ? $id : null;
    }
}
