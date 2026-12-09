<?php

namespace App\Controllers;

use App\Libraries\Flyer\UnduhanFlyer;
use App\Libraries\Hasil\ButirJadwal;
use App\Libraries\Hasil\DenahVenue;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\SeriLintasan;
use App\Libraries\Hasil\SesiLomba;
use App\Libraries\Hasil\UnduhanJadwal;
use App\Libraries\IsiHalamanDepan;
use App\Libraries\KertasPdf;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use DateTimeImmutable;

/**
 * Halaman publik Jadwal pertandingan (`/jadwal`, F9-07): babak terjadwal per
 * hari dengan status otomatis dan tautan ke hasil, serta unduhan PDF per hari
 * (`/jadwal/<Y-m-d>/pdf`).
 *
 * - Tab hari memakai tautan `?hari=<Y-m-d>`, jadi tetap bekerja tanpa
 *   JavaScript. Tanpa `hari`, yang dibuka hari ini atau hari terdekat berikutnya.
 * - Selama sakelar `HalamanDepan.tampil_jadwal` mati (bawaan), keduanya 404.
 * - Unduhan PDF dibatasi per alamat IP seperti unduhan hasil.
 * - Flyer JPG per hari (`/jadwal/<Y-m-d>/jpg?gambar=<n>`, F14-07, K251,
 *   F16-04, K320): pembuat flyer jadwal admin yang sama, satu JPG per
 *   permintaan (tidak pernah ZIP), disimpan sementara di
 *   `writable/cache/flyer/` (kunci = isi jadwal), dibatasi per alamat IP
 *   per gambar seperti PDF. Halaman menerima daftar gambar dan rentang
 *   kodenya (`gambarJpg`) untuk menu JPG.
 * - Baris sehari (babak, komponen Trilomba, UPP, ISHOMA) urut jam dan
 *   dikelompokkan per sesi bernomor lintas hari (F13-04, K219–K221,
 *   `JadwalPertandingan::barisHari()`, `SesiLomba::kelompokkan()`), di
 *   halaman dan di PDF. Denah venue (K222, `DenahVenue`) di bawah jadwal.
 * - Chip saring kelompok umur (F15-33, K303 butir 4): daftar KU yang punya
 *   acara di hari terpilih, kunci `kunciKu()` dipakai `data-ku` di view.
 */
class JadwalController extends BaseController
{
    /**
     * Unduhan PDF paling banyak per alamat IP per menit.
     */
    public const BATAS_UNDUHAN = 20;

    /**
     * Sakelar tampil halaman Jadwal pertandingan dari Pengaturan > Halaman depan.
     */
    public static function tampil(): bool
    {
        return (bool) setting('HalamanDepan.tampil_jadwal');
    }

    /**
     * @param string|null $penggal hari dari alamat bersih `jadwal/rabu-9-des` (K266)
     *
     * @return RedirectResponse|string
     */
    public function index(?string $penggal = null)
    {
        $this->pastikanTampil();

        $semua   = self::hasilKomponen((new JadwalPertandingan())->semua());
        $butir   = (new ButirJadwal())->semua();
        $hariAda = JadwalPertandingan::hariJadwal($semua, $butir);
        $kini    = new DateTimeImmutable('now');
        $diminta = null;

        if ($penggal !== null) {
            $diminta = JadwalPertandingan::hariDariPenggal($hariAda, $penggal);

            if ($diminta === null) {
                throw PageNotFoundException::forPageNotFound('Tidak ada jadwal pertandingan di hari ini.');
            }
        } else {
            // Alamat lama `jadwal?hari=Y-m-d` (sudah tersebar) dialihkan permanen ke alamat bersih.
            $lama = $this->request->getGet('hari');

            if (is_string($lama) && in_array($lama, $hariAda, true)) {
                return redirect()->to(site_url('jadwal/' . JadwalPertandingan::penggalHari($lama)), 301);
            }
        }

        $hari = JadwalPertandingan::pilihHari($hariAda, $diminta, $kini);

        // Tautan Daftar seri (F9-08): babak yang daftar serinya sudah dikunci,
        // selama sakelar `HalamanDepan.tampil_seri` menyala.
        if (SeriLintasan::tampil()) {
            $semua = array_map(static fn (array $b): array => $b + ['alamat_seri' => $b['seri_dikunci'] ? site_url('jadwal/' . $b['id']) : null], $semua);
        }

        $baris = $hari === null ? [] : JadwalPertandingan::barisHari($hari, $semua, $butir, true);

        // Chip saring kelompok umur (F15-33, K303 butir 4): KU yang punya acara hari itu, urut angka.
        $kelompokUmur = [];

        foreach ($baris as $r) {
            $b = JadwalPertandingan::babakBaris($r);

            if ($b !== null) {
                $kelompokUmur[self::kunciKu((string) $b['kelompok_umur'])] = (string) $b['kelompok_umur'];
            }
        }

        uasort($kelompokUmur, strnatcasecmp(...));

        return view('jadwal/index', [
            'namaAcara' => (new IsiHalamanDepan())->acara()['nama'],
            'hari'      => $hariAda,
            'dipilih'   => $hari,
            'baris'     => $baris,
            'grup'      => $hari === null ? [] : SesiLomba::kelompokkan($baris, (new SesiLomba())->perHari()[$hari] ?? []),
            'denah'     => DenahVenue::gambar(),
            'kini'      => $kini,
            'kelompokUmur' => $kelompokUmur,
            // Pilihan Gambar 1, 2, … tombol JPG (F16-04, K320).
            'gambarJpg'    => $hari === null ? [] : ((new UnduhanFlyer())->daftarGambarJadwal($hari) ?? []),
        ]);
    }

    /**
     * Kunci chip saring kelompok umur di halaman Jadwal (F15-33): "KU 10" → "ku-10".
     */
    public static function kunciKu(string $kelompokUmur): string
    {
        $kunci = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($kelompokUmur)), '-');

        return $kunci === '' ? 'ku' : $kunci;
    }

    public function pdf(string $tanggal): ResponseInterface
    {
        $this->pastikanTampil();

        $unduhan = UnduhanJadwal::untukHari($tanggal);

        if ($unduhan === null) {
            throw PageNotFoundException::forPageNotFound('Belum ada jadwal pertandingan di tanggal ini.');
        }

        $pembatas = service('throttler');

        if (! $pembatas->check('jadwal-' . hash('sha256', $this->request->getIPAddress()), self::BATAS_UNDUHAN, MINUTE)) {
            return $this->response->setStatusCode(429)->setHeader('Retry-After', (string) max(1, $pembatas->getTokenTime()))
                ->setBody('Terlalu banyak unduhan dalam satu menit. Tunggu sebentar, lalu coba lagi.');
        }

        return $this->response
            ->setContentType('application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . UnduhanJadwal::namaBerkas($tanggal) . '"')
            ->setBody($unduhan->pdf(KertasPdf::dariPermintaan()));
    }

    /**
     * Flyer JPG jadwal satu hari (K251, K320): selalu satu gambar JPG, tidak
     * pernah ZIP. `?gambar=<n>` memilih gambar ke-n (tanpa `gambar` = gambar
     * 1); nomor di luar rentang 404. Batas unduhan berlaku per gambar.
     */
    public function jpg(string $tanggal): ResponseInterface
    {
        $this->pastikanTampil();

        if (UnduhanJadwal::untukHari($tanggal) === null) {
            throw PageNotFoundException::forPageNotFound('Belum ada jadwal pertandingan di tanggal ini.');
        }

        $gambar = $this->request->getGet('gambar') ?? '1';

        if (! is_string($gambar) || preg_match('/^[1-9]\d{0,2}$/', $gambar) !== 1) {
            throw PageNotFoundException::forPageNotFound('Gambar jadwal ini tidak ada.');
        }

        $pembatas = service('throttler');

        if (! $pembatas->check('jadwal-jpg-' . hash('sha256', $this->request->getIPAddress()), self::BATAS_UNDUHAN, MINUTE)) {
            return $this->response->setStatusCode(429)->setHeader('Retry-After', (string) max(1, $pembatas->getTokenTime()))
                ->setBody('Terlalu banyak unduhan dalam satu menit. Tunggu sebentar, lalu coba lagi.');
        }

        $berkas = (new UnduhanFlyer())->gambarJadwalPublik($tanggal, (int) $gambar);

        if ($berkas === null) {
            throw PageNotFoundException::forPageNotFound('Gambar jadwal ini tidak ada.');
        }

        return $berkas->tanggapan($this->response, 'public, max-age=60');
    }

    private function pastikanTampil(): void
    {
        if (! self::tampil()) {
            throw PageNotFoundException::forPageNotFound();
        }
    }

    /**
     * Babak nomor komponen Trilomba (F17-24, K349): hasilnya tidak punya
     * halaman publik sendiri, jadi Lihat hasil menaut ke Trilomba gabungannya
     * dan baru tampil setelah Trilomba itu terbit.
     *
     * @param list<array<string, mixed>> $semua `JadwalPertandingan::semua()`
     *
     * @return list<array<string, mixed>>
     */
    private static function hasilKomponen(array $semua): array
    {
        $hasil    = new HasilLomba();
        $komponen = $hasil->idKomponen();

        if ($komponen === []) {
            return $semua;
        }

        $gabungan = [];

        foreach ($semua as $i => $b) {
            if (isset($komponen[$b['nomor_id']])) {
                $ke = $gabungan[$b['nomor_id']] ??= $hasil->gabunganDari((int) $b['nomor_id']);
                $semua[$i]['hasil_nomor_id'] = $ke;
                $semua[$i]['hasil_tampil']   = $ke !== null && ($hasil->nomor($ke)['terbit_pada'] ?? null) !== null;
            }
        }

        return $semua;
    }
}
