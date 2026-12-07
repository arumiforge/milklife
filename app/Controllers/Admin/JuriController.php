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
use DateTimeImmutable;

/**
 * Lembar juri di panel (F9-09; foto lembar juri F13-02, K223): `admin/juri`.
 * Juri mengisi lembar kertas; di panel juri hanya melihat daftar heat,
 * mencetak lembar juri, dan mengunggah foto lembarnya per heat. Hasil diisi
 * admin atau wasit di Isian wasit (`WasitController`).
 *
 * - `index`: babak per hari jadwal, hari ini di atas, dengan saringan hari,
 *   sesi, kata cari, dan belum lengkap.
 * - `babak`: satu blok per heat: jam, peserta, foto lembar juri, unggah.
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

        $daftar   = (new LembarJuri())->daftar(new DateTimeImmutable());
        $saringan = self::saringan($this->request->getGet());

        return view('admin/juri/index', [
            'hari'      => LembarJuri::saring($daftar['hari'], $saringan),
            'semuaHari' => array_keys($daftar['hari']),
            'hariIni'   => $daftar['hari_ini'],
            'saringan'  => $saringan,
            'sesi'      => (new SesiLomba())->semua(),
            'adaBabak'  => $daftar['hari'] !== [],
        ]);
    }

    public function babak(int $id): string
    {
        $heat = (new LembarJuri())->heat($id) ?? throw PageNotFoundException::forPageNotFound('Babak tidak ditemukan.');
        $buka = $this->request->getGet('seri');

        return view('admin/juri/babak', $heat + [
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
        $alamat = self::alamatSeri($id, $seri);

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

        $pesan = (new FotoLembarJuri())->ganti($foto, $this->request->getFile('foto'));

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

        return redirect()->to(self::alamatSeri($foto['babak_id'], $foto['seri']))->with('pesan_sukses', 'Foto sudah dihapus.');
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

    public static function alamatSeri(int $babakId, int $seri): string
    {
        return site_url('admin/juri/babak/' . $babakId) . '?seri=' . $seri . '#seri-' . $seri;
    }

    public static function adminId(): ?int
    {
        $id = session(SesiAdmin::KUNCI_ID);

        return is_int($id) && $id > 0 ? $id : null;
    }
}
