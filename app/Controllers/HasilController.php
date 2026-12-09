<?php

namespace App\Controllers;

use App\Libraries\AlamatBersih;
use App\Libraries\Hasil\BukuHasil;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\Klasemen;
use App\Libraries\Hasil\LembarResmi;
use App\Libraries\Hasil\MetodeKlasemen;
use App\Libraries\Hasil\TampilanHasil;
use App\Libraries\Hasil\UnduhanHasil;
use App\Libraries\Hasil\UnduhanKlasemen;
use App\Libraries\IsiHalamanDepan;
use App\Libraries\KertasPdf;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\I18n\Time;
use DateTimeInterface;

/**
 * Halaman publik hasil lomba (F8-04, K124 butir 7, asumsi 8 K125): `hasil`
 * (nomor yang sudah terbit per kelompok umur), `hasil/<id>` (semua babak satu
 * nomor), unduhan PDF/Excel, dan klasemen sekolah `hasil/klasemen` (F8-05,
 * hanya nomor terbit). Nomor yang belum terbit tidak ditemukan.
 * Unduhan dibatasi per alamat IP supaya pembuatan PDF tidak dibanjiri.
 *
 * Lembar resmi (F15-16, K274 butir 6): `hasil/<id>` bawaannya bergaya Buku
 * Hasil (`LembarResmi::nomor()`), dan `hasil/lengkap` menampilkan semua nomor
 * terbit dengan daftar isi per hari serta unduhan Buku Hasil
 * `hasil/lengkap/pdf[?hari=&kertas=]` (PDF yang sama dengan panel, F15-15).
 *
 * Ringkas di ponsel (F15-32, K303 butir 1–3): Hasil Lengkap per hari dengan
 * alamat bersih `hasil/lengkap/<penggal hari>`, strip Terbaru di Hasil, dan
 * klasemen bertab dengan 10 baris pertama dan cari sekolah
 * (`aset/js/hasil-publik.js`).
 *
 * Alamat bersih (F15-41, K307 butir 4): satu kelompok umur di Hasil
 * `hasil/ku-10` dan tab klasemen `hasil/klasemen/ku-8-dan-ku-10`
 * (`penggalKu()`, `penggalKlasemen()`); penggal yang tidak ada 404. Chip
 * tetap tautan jangkar `#…` tanpa skrip; dengan skrip alamat peramban ditulis
 * dalam bentuk bersih, termasuk saat halaman dibuka dari jangkar lama.
 */
class HasilController extends BaseController
{
    /**
     * Unduhan PDF/Excel paling banyak per alamat IP per menit.
     */
    public const BATAS_UNDUHAN = 20;

    /**
     * Batas waktu membuat Buku Hasil (detik), sama dengan panel.
     */
    public const BATAS_WAKTU_BUKU = 300;

    /**
     * @param string|null $penggal kelompok umur dari alamat bersih, misalnya `ku-10`
     */
    public function index(?string $penggal = null): string
    {
        $hasil = new HasilLomba();
        $juara = [];

        foreach ($hasil->juara(true) as $j) {
            $juara[$j['nomor_id']][] = $j;
        }

        // Nomor komponen Trilomba tidak tampil; juaranya dari Trilomba gabungan (F17-24, K349).
        $kelompokUmur = HasilLomba::tanpaKomponen($hasil->daftarNomor(true));
        $jalurKu      = self::penggalKu($kelompokUmur);
        $tujuan       = $penggal === null ? null : array_search($penggal, $jalurKu, true);

        if ($tujuan === false) {
            throw PageNotFoundException::forPageNotFound('Belum ada hasil terbit untuk kelompok umur ini.');
        }

        return view('hasil/index', [
            'namaAcara'    => (new IsiHalamanDepan())->acara()['nama'],
            'kelompokUmur' => $kelompokUmur,
            'jalurKu'      => $jalurKu,
            'tujuan'       => $tujuan,
            'juara'        => $juara,
            // Strip Terbaru (F15-32, K303 butir 2): enam nomor yang terakhir terbit.
            'terbaru'      => HasilLomba::terbaru($kelompokUmur),
            'kini'         => Time::now(),
        ]);
    }

    public function nomor(int $id): string|ResponseInterface
    {
        $hasil  = new HasilLomba();
        $alihKe = $this->alihKomponen($hasil, $id);

        if ($alihKe !== null) {
            return redirect()->to(site_url('hasil/' . $alihKe));
        }

        $nomor = $hasil->nomor($id);

        // Nomor yang tidak dilombakan tampil dengan keterangannya saja (F11-03).
        if ($nomor === null || $nomor['dilombakan']) {
            $nomor = $this->cariTerbit($hasil, $id);
        }

        return view('hasil/nomor', [
            'namaAcara' => (new IsiHalamanDepan())->acara()['nama'],
            'nomor'     => $nomor,
            'babak'     => $nomor['dilombakan'] ? $hasil->semuaBabak($nomor) : [],
            'resmi'     => $nomor['dilombakan'] ? (new LembarResmi())->nomor($id) : null,
        ]);
    }

    /**
     * Hasil Lengkap per hari (F15-16; F15-32, K303 butir 1): tab hari dengan
     * alamat bersih `hasil/lengkap/<hari singkat>-<tanggal>-<bulan singkat>`
     * seperti Jadwal (K266). Tab = hari lomba di Buku Hasil ditambah hari yang
     * punya babak terbit; hari tanpa hasil terbit tetap punya tab (kosong).
     * `hasil/lengkap` (alamat lama, tetap jalan) membuka hari ini selama lomba,
     * selain itu hari terakhir yang punya hasil terbit (`hariBawaan()`).
     *
     * @param string|null $penggal hari dari alamat bersih, misalnya `rabu-9-des`
     */
    public function lengkap(?string $penggal = null): string
    {
        $data    = (new LembarResmi())->semua();
        $hari    = self::hariLengkap($data);
        $terbit  = self::hariTerbit($data['event']);
        $dipilih = $penggal === null ? self::hariBawaan($hari, $terbit, Time::now()) : JadwalPertandingan::hariDariPenggal($hari, $penggal);

        if ($penggal !== null && $dipilih === null) {
            throw PageNotFoundException::forPageNotFound('Tidak ada hari lomba di tanggal ini.');
        }

        // Semua babak terbit tanpa tanggal: tanpa tab, semuanya tampil.
        $event = $dipilih === null ? $data['event'] : self::eventHari($data['event'], $dipilih, $dipilih === ($hari[count($hari) - 1] ?? null));

        return view('hasil/lengkap', [
            'namaAcara' => (new IsiHalamanDepan())->acara()['nama'],
            'data'      => $data,
            'hari'      => $hari,
            'terbit'    => $terbit,
            'dipilih'   => $dipilih,
            'event'     => $event,
        ]);
    }

    /**
     * Hari tab Hasil Lengkap ('Y-m-d' urut): hari di Buku Hasil (`data['hari']`,
     * semua babak nomor yang dilombakan) dan hari babak yang terbit.
     *
     * @param array{hari: list<string>, event: list<array<string, mixed>>} $data `LembarResmi::semua()`
     *
     * @return list<string>
     */
    public static function hariLengkap(array $data): array
    {
        $hari = array_values(array_unique(array_merge($data['hari'], self::hariTerbit($data['event']))));
        sort($hari);

        return $hari;
    }

    /**
     * Hari ('Y-m-d' urut) yang punya babak terbit.
     *
     * @param list<array<string, mixed>> $event `LembarResmi::terbit()`
     *
     * @return list<string>
     */
    public static function hariTerbit(array $event): array
    {
        $hari = [];

        foreach ($event as $e) {
            foreach ($e['babak'] as $b) {
                if (is_string($b['tanggal'] ?? null) && $b['tanggal'] !== '') {
                    $hari[$b['tanggal']] = true;
                }
            }
        }

        $hari = array_keys($hari);
        sort($hari);

        return $hari;
    }

    /**
     * Hari yang dibuka `hasil/lengkap` tanpa hari: hari ini bila termasuk tab
     * (selama lomba), selain itu hari terakhir yang punya hasil terbit, lalu
     * hari pertama; `null` bila tidak ada tab.
     *
     * @param list<string> $hari   tab 'Y-m-d' urut
     * @param list<string> $terbit hari bertanggal yang punya babak terbit, urut
     */
    public static function hariBawaan(array $hari, array $terbit, DateTimeInterface $kini): ?string
    {
        $hariIni = $kini->format('Y-m-d');

        if (in_array($hariIni, $hari, true)) {
            return $hariIni;
        }

        return $terbit === [] ? ($hari[0] ?? null) : $terbit[count($terbit) - 1];
    }

    /**
     * Nomor dengan babak terbit di satu hari saja (urutan dan nomor "Event n"
     * tetap). Babak tanpa tanggal ikut hari terakhir (`$tanpaTanggal`).
     *
     * @param list<array<string, mixed>> $event `LembarResmi::terbit()`
     *
     * @return list<array<string, mixed>>
     */
    public static function eventHari(array $event, string $tanggal, bool $tanpaTanggal = false): array
    {
        $hasil = [];

        foreach ($event as $e) {
            $e['babak'] = array_values(array_filter($e['babak'], static fn (array $b): bool => ($b['tanggal'] ?? null) === $tanggal
                || ($tanpaTanggal && in_array($b['tanggal'] ?? null, [null, ''], true))));

            if ($e['babak'] !== []) {
                $hasil[] = $e;
            }
        }

        return $hasil;
    }

    /**
     * Buku Hasil PDF untuk pengunjung, semua hari atau `?hari=`; hanya babak
     * terbit seperti di panel. Tidak ditemukan bila belum ada hasil terbit
     * (di hari itu).
     */
    public function unduhLengkap(): ResponseInterface
    {
        $hari = $this->request->getGet('hari');
        $hari = $hari === null || $hari === '' ? null : $hari;

        if ($hari !== null && (! is_string($hari) || preg_match('/^\d{4}-\d{2}-\d{2}$/D', $hari) !== 1)) {
            throw PageNotFoundException::forPageNotFound('Hari tidak dikenal.');
        }

        $batas = $this->batasUnduhan();

        if ($batas !== null) {
            return $batas;
        }

        // Tanpa nomor komponen Trilomba, seperti Hasil Lengkap (F17-24, K349).
        $data    = (new BukuHasil())->data($hari, null, false, true);
        $terbaik = BukuHasil::pilihTerbaik($this->request->getGet('isi'));
        // Final saja, gabungan saja, 8 besar, Juara 1–3, tanpa tanda lolos (`?tahap=&heat=&baris=&lolos=`, F17-33).
        $tampilan = TampilanHasil::dariPermintaan();

        if (LembarResmi::terbit($data['event']) === []) {
            throw PageNotFoundException::forPageNotFound('Belum ada hasil yang terbit.');
        }

        perpanjang_batas_waktu(self::BATAS_WAKTU_BUKU);

        return $this->response
            ->setContentType('application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . BukuHasil::namaBerkas($hari, $terbaik, $tampilan) . '"')
            // Hanya hasil terbaik (`?isi=terbaik`, F17-31, K357) dan pilihan tampilan (F17-33, K359).
            ->setBody(BukuHasil::pdfTersimpan($tampilan->terapkan($terbaik ? BukuHasil::hanyaTerbaik($data) : $data), KertasPdf::dariPermintaan(), $hari, true, $terbaik, $tampilan));
    }

    /**
     * Penggal alamat bersih tiap kelompok umur di Hasil (F15-41): id => `ku-10`.
     *
     * @param list<array{id: int, nama: string}> $kelompokUmur
     *
     * @return array<int, string>
     */
    public static function penggalKu(array $kelompokUmur): array
    {
        $hasil = [];

        foreach ($kelompokUmur as $ku) {
            $penggal                = AlamatBersih::kelompokUmur((string) $ku['nama']);
            $hasil[(int) $ku['id']] = in_array($penggal, $hasil, true) ? $penggal . '-' . $ku['id'] : $penggal;
        }

        return $hasil;
    }

    /**
     * Penggal alamat bersih tiap tab klasemen (F15-41): kunci klasemen =>
     * penggal dari labelnya, misalnya `ku-1-2` => `ku-8-dan-ku-10`.
     *
     * @param array<string, array{kunci: string, label: string}> $klasemen
     *
     * @return array<string, string>
     */
    public static function penggalKlasemen(array $klasemen): array
    {
        $hasil = [];

        foreach ($klasemen as $kunci => $jenjang) {
            $penggal       = AlamatBersih::kelompokUmur((string) $jenjang['label']);
            $hasil[$kunci] = in_array($penggal, $hasil, true) ? $penggal . '-' . AlamatBersih::penggal((string) $kunci) : $penggal;
        }

        return $hasil;
    }

    /**
     * @param string|null $penggal tab klasemen dari alamat bersih, misalnya `ku-12`
     */
    public function klasemen(?string $penggal = null): string
    {
        $klasemen = (new HasilLomba())->klasemen(true);
        $jalur    = self::penggalKlasemen($klasemen);
        $dipilih  = $penggal === null ? null : array_search($penggal, $jalur, true);

        if ($dipilih === false) {
            throw PageNotFoundException::forPageNotFound('Klasemen kelompok umur ini belum ada.');
        }

        return view('hasil/klasemen', [
            'namaAcara' => (new IsiHalamanDepan())->acara()['nama'],
            'klasemen'   => $klasemen,
            'jalur'      => $jalur,
            'dipilih'    => $dipilih,
            'metode'     => MetodeKlasemen::metode(),
            'keterangan' => Klasemen::teksSusunan(MetodeKlasemen::susunan()) . ' ' . Klasemen::keterangan(MetodeKlasemen::metode(), MetodeKlasemen::poin()),
        ]);
    }

    public function unduhKlasemen(string $jenis): ResponseInterface
    {
        $batas = $this->batasUnduhan();

        if ($batas !== null) {
            return $batas;
        }

        $unduhan = new UnduhanKlasemen((new HasilLomba())->klasemen(true), true);

        if ($jenis === 'excel') {
            return $unduhan->excel()->unduh(UnduhanKlasemen::namaBerkas('xlsx'));
        }

        return $this->response
            ->setContentType('application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . UnduhanKlasemen::namaBerkas('pdf') . '"')
            ->setBody($unduhan->pdf(KertasPdf::dariPermintaan()));
    }

    public function unduh(int $id, string $jenis): ResponseInterface
    {
        $hasil  = new HasilLomba();
        $alihKe = $this->alihKomponen($hasil, $id);

        if ($alihKe !== null) {
            $kueri = $this->request->getUri()->getQuery();

            return redirect()->to(site_url('hasil/' . $alihKe . '/' . $jenis) . ($kueri === '' ? '' : '?' . $kueri));
        }

        $nomor = $this->cariTerbit($hasil, $id);
        $batas = $this->batasUnduhan();

        if ($batas !== null) {
            return $batas;
        }

        // Satu babak saja bila dipilih (`?babak=`, F17-28, K353).
        $pilihan = $this->request->getGet('babak');
        $babak   = UnduhanHasil::pilihBabak($hasil->semuaBabak($nomor), $pilihan) ?? throw PageNotFoundException::forPageNotFound('Babak tidak ditemukan di nomor ini.');
        $satu    = $pilihan === null || $pilihan === '' ? null : (string) $babak[0]['nama'];
        // PDF hanya hasil terbaik (`?isi=terbaik`, F17-31, K357).
        $terbaik = BukuHasil::pilihTerbaik($this->request->getGet('isi')) && BukuHasil::adaPercobaan($nomor);
        // Gabungan saja, 8 besar, Juara 1–3 (hanya final), tanpa tanda lolos (F17-33, K359).
        $tampilan = TampilanHasil::dariPermintaan();
        $babak    = $tampilan->saringBabak($babak);
        $unduhan  = new UnduhanHasil($nomor, $babak, $tampilan->gabunganSaja, false, $satu, $terbaik, $tampilan);

        if ($jenis === 'excel') {
            return $unduhan->excel()->unduh(UnduhanHasil::namaBerkas($nomor, 'xlsx', false, false, $satu, false, $tampilan));
        }

        return $this->response
            ->setContentType('application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . UnduhanHasil::namaBerkas($nomor, 'pdf', false, false, $satu, $terbaik, $tampilan) . '"')
            ->setBody($unduhan->pdf(KertasPdf::dariPermintaan()));
    }

    /**
     * Jawaban 429 bila alamat IP ini terlalu sering mengunduh, selain itu `null`.
     */
    private function batasUnduhan(): ?ResponseInterface
    {
        $pembatas = service('throttler');

        if ($pembatas->check('hasil-' . hash('sha256', $this->request->getIPAddress()), self::BATAS_UNDUHAN, MINUTE)) {
            return null;
        }

        return $this->response->setStatusCode(429)->setHeader('Retry-After', (string) max(1, $pembatas->getTokenTime()))
            ->setBody('Terlalu banyak unduhan dalam satu menit. Tunggu sebentar, lalu coba lagi.');
    }

    /**
     * @return array<string, mixed>
     */
    /**
     * Nomor komponen Trilomba (F17-24, K349) tidak punya halaman hasil
     * publik: id Trilomba gabungannya bila sudah terbit (alamat lama dan
     * tautan Jadwal dialihkan ke sana), `null` bila bukan nomor komponen.
     * Selama Trilomba gabungan belum terbit, halaman tidak ditemukan.
     */
    private function alihKomponen(HasilLomba $hasil, int $id): ?int
    {
        $gabungan = $hasil->gabunganDari($id);

        if ($gabungan === null) {
            return null;
        }

        if (($hasil->nomor($gabungan)['terbit_pada'] ?? null) === null) {
            throw PageNotFoundException::forPageNotFound('Hasil nomor ini diumumkan bersama Trilomba setelah semua komponennya selesai.');
        }

        return $gabungan;
    }

    private function cariTerbit(HasilLomba $hasil, int $id): array
    {
        $nomor = $hasil->nomor($id);

        if ($nomor === null || $nomor['terbit_pada'] === null) {
            throw PageNotFoundException::forPageNotFound('Hasil nomor lomba ini belum diterbitkan.');
        }

        return $nomor;
    }
}
