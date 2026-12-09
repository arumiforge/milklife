<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Controllers\JadwalController;
use App\Libraries\Flyer\UnduhanFlyer;
use App\Libraries\Hasil\ButirJadwal;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\ImporJadwal;
use App\Libraries\Hasil\JadwalExcel;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\SesiLomba;
use App\Libraries\Hasil\UnduhanJadwal;
use App\Libraries\KertasPdf;
use App\Libraries\Unggahan;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\DownloadResponse;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\I18n\Time;
use DateTimeImmutable;
use Throwable;

/**
 * Jadwal pertandingan di panel admin (F9-07): `admin/jadwal-pertandingan`.
 *
 * - `index`: kotak "Langkah berikutnya" (`JadwalPertandingan::petunjuk()`),
 *   sakelar tampil, unduhan PDF per hari berlabel nama hari, Excel, nomor
 *   acara, sesi per hari, lalu tabel jadwal ringkas: satu babak satu baris
 *   (kartu ringkas di ponsel), urut jam per hari dan sesi, dengan baris
 *   komponen Trilomba, UPP, dan ISHOMA di tempat jamnya; alat "Isi
 *   berurutan" dengan kotak centang per baris, per sesi, per hari, dan
 *   "Centang semua".
 * - Tab hari (F15-36, K304 butir 5): `?hari=<Y-m-d>` atau `?hari=belum`
 *   (babak tanpa hari); tanpa pilihan hari ini selama lomba, selain itu hari
 *   pertama (`JadwalPertandingan::tabHari()`). Tabel jadwal dan tombol
 *   Simpan hanya berisi baris tab itu; bagian sesi, UPP, unduhan, dan
 *   sakelar tetap.
 * - `simpan`: simpan baris babak dan butir satu tab hari sekaligus
 *   (`simpanHari()`) dengan penjaga versi per hari; bila ada yang salah
 *   tidak ada yang tersimpan, dan pesannya menyebut baris yang perlu
 *   diperbaiki.
 * - `nomorAcara`: beri kode (dulu nomor acara, K240) berurutan menurut jadwal mulai nomor
 *   awal (F11-07; Pa/Pi bernomor sama, komponen Trilomba bernomor sendiri).
 * - `simpanBabak`: isian jadwal satu babak dari halaman hasil babak.
 * - `pdf`: jadwal satu hari, juga selama halaman publik belum dibuka.
 * - `jpg`: flyer JPG jadwal satu hari (F14-07, K242), juga selama halaman publik belum dibuka.
 * - Excel panitia (F12-11, K208): `excel` (jadwal satu baris per seri,
 *   ditambah lembar Sesi dan acara lain), `contoh` (berkas kosong), `unggah`
 *   (baca berkas lalu ke pratinjau), `pratinjau` (baris baru, berubah, sama,
 *   dan bermasalah), `simpanImpor`, dan `batalImpor`. Isi berkas yang sudah
 *   dibaca disimpan di sesi admin sampai disimpan atau dibatalkan; berkasnya
 *   sendiri tidak disimpan.
 * - Sesi per hari (F13-04, K219): `tambahSesi`, `ubahSesi`, `hapusSesi`.
 * - Butir UPP, ISHOMA, dan komponen Trilomba (K220, K221): `butirBaru`,
 *   `ubahButir` (formulir `butir.php`), `simpanButir`, `hapusButir`.
 */
class JadwalPertandinganController extends BaseController
{
    /**
     * Kunci sesi admin untuk isi Excel yang menunggu disimpan.
     */
    private const KUNCI_IMPOR = 'impor_jadwal';

    public function index(): string
    {
        $jadwal    = new JadwalPertandingan();
        $babak     = $jadwal->semua();
        $butir     = (new ButirJadwal())->semua();
        $sesi      = new SesiLomba();
        $perHari   = $sesi->perHari();
        $hariLomba = JadwalPertandingan::hariLomba();
        $hari      = JadwalPertandingan::hariJadwal($babak, $butir);
        $kini      = new DateTimeImmutable('now');
        $diminta   = $this->request->getGet('hari');
        $adaBelum  = array_filter($babak, static fn (array $b): bool => $b['tanggal'] === null) !== [];
        // Tab hari (F15-36, K304 butir 5): hari ini selama lomba, selain itu hari pertama.
        $tab = JadwalPertandingan::tabHari($hari, $adaBelum, is_string($diminta) && $diminta !== '' ? $diminta : null, $kini);
        // Tampilan ulang setelah galat atau penolakan: versi kiriman tetap dipakai supaya tab lama tetap tertolak.
        $ulang = $tab !== null && session('hari_jadwal') === $tab;

        return view('admin/jadwal_pertandingan/index', [
            'babak'     => $babak,
            'butir'     => $butir,
            'sesi'      => $sesi->semua(),
            'sesiHari'  => $perHari,
            'hariLomba' => $hariLomba,
            // UPP Trilomba gabungan diperiksa terhadap jadwal komponen terakhirnya (F17-21, K346).
            'petunjuk'  => JadwalPertandingan::petunjuk($jadwal->semua(true), $butir, $perHari, $hariLomba),
            'galatSesi' => (array) (session('galat_sesi') ?? []),
            'isianSesi' => (array) (session('isian_sesi') ?? []),
            'adaImpor'  => is_array(session(self::KUNCI_IMPOR)),
            'hari'      => $hari,
            'tab'       => $tab,
            'versi'     => $tab === null ? '' : ($ulang && is_string(session('versi_jadwal')) ? (string) session('versi_jadwal') : $jadwal->versiHari($tab)),
            'dibuka'    => $ulang && is_string(session('dibuka_jadwal')) ? (string) session('dibuka_jadwal') : Time::now(config('App')->appTimezone)->format('Y-m-d H:i:s'),
            'tampil'    => JadwalController::tampil(),
            'kini'      => $kini,
            'galat'     => (array) (session('galat_jadwal') ?? []),
            'galatButir' => (array) (session('galat_butir') ?? []),
            'isian'     => (array) (session('isian_jadwal') ?? []),
            'isianButir' => (array) (session('isian_butir') ?? []),
            // Nomor acara (F11-07).
            'acaraAwal' => (string) (session('isian_acara_awal') ?? setting('NomorAcara.awal') ?? 101),
        ]);
    }

    /**
     * Simpan tabel jadwal satu tab hari (F15-36): `hari`, `versi`, `dibuka`,
     * `babak[]`, dan `butir[]` (`JadwalPertandingan::simpanHari()`).
     * Kiriman tanpa `hari` (tab yang dibuka sebelum F15-36) atau dengan
     * `versi` yang tertinggal ditolak; isiannya ditampilkan lagi dengan versi
     * lama sampai halaman dimuat ulang.
     */
    public function simpan(): RedirectResponse
    {
        $teks       = fn (string $kunci): string => is_string($nilai = $this->request->getPost($kunci)) ? $nilai : '';
        $hari       = $teks('hari');
        $versi      = $teks(JadwalPertandingan::KUNCI_VERSI);
        $dibuka     = $teks('dibuka');
        $isian      = $this->request->getPost('babak');
        $isian      = is_array($isian) ? $isian : [];
        $isianButir = $this->request->getPost('butir');
        $isianButir = is_array($isianButir) ? $isianButir : [];
        $jadwal     = new JadwalPertandingan();
        $hasil      = $jadwal->simpanHari($hari, $versi, $isian, $isianButir, $dibuka === '' ? null : $dibuka);
        $sah        = JadwalPertandingan::hariSah($hari);
        $tab        = $sah ? JadwalPertandingan::tautanTab($hari) : site_url('admin/jadwal-pertandingan');
        $ulang      = static fn (RedirectResponse $r): RedirectResponse => $sah
            ? $r->with('hari_jadwal', $hari)->with('versi_jadwal', $versi)->with('dibuka_jadwal', $dibuka)->with('isian_jadwal', $isian)->with('isian_butir', $isianButir)
            : $r;

        if ($hasil['tolak'] !== null) {
            return $ulang(redirect()->to($tab)->with('pesan_galat', $hasil['tolak']));
        }

        if ($hasil['babak'] !== [] || $hasil['butir'] !== []) {
            $label   = self::labelBarisSalah($jadwal->semua(), (new ButirJadwal())->semua(), $hasil);
            $jangkar = $hasil['babak'] !== [] ? 'jadwal-babak-' . array_key_first($hasil['babak']) : 'jadwal-butir-' . array_key_first($hasil['butir']);

            return $ulang(redirect()->to($tab . '#' . $jangkar))
                ->with('galat_jadwal', $hasil['babak'])
                ->with('galat_butir', $hasil['butir'])
                // Galat isian per baris: tetap kotak di atas, bukan jendela (K322).
                ->with('pesan_singkat', true)
                ->with('pesan_galat', 'Jadwal belum tersimpan, tidak ada yang berubah. ' . count($label) . ' baris perlu diperbaiki: ' . implode('; ', array_slice($label, 0, 5)) . (count($label) > 5 ? '; dan lainnya' : '') . '. Perbaiki kotak yang ditandai merah, lalu tekan Simpan jadwal lagi.');
        }

        return redirect()->to($tab)->with('pesan_jendela', pesan_jendela('Jadwal pertandingan disimpan', [], 'sukses', $hasil['ringkasan'] ?? 'Tidak ada baris yang berubah.'));
    }

    public function nomorAcara(): RedirectResponse
    {
        $jadwal    = new JadwalPertandingan();
        $terjadwal = count(array_filter($jadwal->semua(), static fn (array $b): bool => $b['tanggal'] !== null)) + count(array_filter((new ButirJadwal())->semua(), static fn (array $b): bool => $b['jenis'] === 'komponen'));
        $isian     = $this->request->getPost('awal');
        $periksa   = JadwalPertandingan::periksaAwal($isian, $terjadwal);

        if ($periksa['awal'] === null) {
            return redirect()->to(site_url('admin/jadwal-pertandingan') . '#nomor-acara')
                ->with('isian_acara_awal', is_string($isian) ? $isian : '')
                ->with('pesan_galat', 'Kode belum diberi. ' . $periksa['galat']);
        }

        if ($terjadwal === 0) {
            return redirect()->to(site_url('admin/jadwal-pertandingan') . '#nomor-acara')
                ->with('pesan_galat', 'Belum ada babak yang punya tanggal. Isi tanggal babak dan simpan jadwal dulu, lalu beri kode.');
        }

        $jumlah = $jadwal->beriNomorAcara($periksa['awal']);

        return redirect()->to(site_url('admin/jadwal-pertandingan') . '#nomor-acara')
            ->with('pesan_jendela', pesan_jendela('Kode acara diberikan', [], 'sukses', 'Kode ' . $periksa['awal'] . ' sampai ' . ($periksa['awal'] + $jumlah - 1) . ' diberikan berurutan menurut jadwal (' . $jumlah . ' kode).'));
    }

    public function simpanBabak(int $id): RedirectResponse
    {
        if ((new HasilLomba())->babak($id) === null) {
            throw PageNotFoundException::forPageNotFound('Babak tidak ditemukan.');
        }

        $isian = [
            'tanggal'   => $this->request->getPost('tanggal'),
            'jam_mulai' => $this->request->getPost('jam_mulai'),
            'lokasi'    => $this->request->getPost('lokasi'),
        ];

        // Isian nomor acara (F11-07); formulir lama tanpa kotak ini tidak mengubahnya.
        if ($this->request->getPost('nomor_acara') !== null) {
            $isian['nomor_acara'] = $this->request->getPost('nomor_acara');
        }
        $galat = (new JadwalPertandingan())->simpan($id, $isian);

        if ($galat !== []) {
            return redirect()->to(site_url('admin/hasil/babak/' . $id) . '#jadwal-babak')
                ->with('galat_jadwal_babak', $galat)
                ->with('isian_jadwal_babak', $isian)
                ->with('pesan_singkat', true)
                ->with('pesan_galat', 'Jadwal babak belum tersimpan. ' . implode(' ', $galat));
        }

        return redirect()->to(site_url('admin/hasil/babak/' . $id) . '#jadwal-babak')->with('pesan_sukses', 'Jadwal babak tersimpan.');
    }

    /**
     * Excel jadwal berformat panitia: satu baris per seri, urut tanggal dan waktu.
     */
    public function excel(): DownloadResponse
    {
        return JadwalExcel::ekspor((new JadwalPertandingan())->semua(), (new SesiLomba())->semua(), (new ButirJadwal())->semua())->unduh('Jadwal_pertandingan_' . date('Ymd') . '.xlsx');
    }

    /**
     * Contoh berkas kosong dengan judul kolom yang sama dan lembar Petunjuk.
     */
    public function contoh(): DownloadResponse
    {
        return JadwalExcel::contoh()->unduh('Contoh_jadwal_pertandingan.xlsx');
    }

    public function unggah(): RedirectResponse
    {
        $kembali = site_url('admin/jadwal-pertandingan') . '#excel-jadwal';
        $berkas  = $this->request->getFile('berkas');

        // Berkas sementara dari PHP; hanya dibaca, tidak disimpan.
        if (! $berkas instanceof UploadedFile || ! Unggahan::dipilih($berkas) || $berkas->getError() !== UPLOAD_ERR_OK || ! is_file($berkas->getTempName())) {
            return redirect()->to($kembali)->with('pesan_galat', 'Berkas Excel belum dipilih. Pilih berkas jadwal (.xlsx), lalu tekan Unggah dan periksa.');
        }

        if (! in_array(strtolower($berkas->getClientExtension()), JadwalExcel::EKSTENSI, true) || $berkas->getSize() > JadwalExcel::UKURAN_MAKSIMAL) {
            return redirect()->to($kembali)->with('pesan_galat', 'Berkas harus Excel (.xlsx atau .xls) atau .csv, paling besar 2 MB.');
        }

        $baca = JadwalExcel::bacaBerkas($berkas->getTempName(), self::tahunAcara());

        if ($baca['galat'] !== null) {
            return redirect()->to($kembali)->with('pesan_galat', 'Jadwal belum dibaca. ' . $baca['galat']);
        }

        session()->set(self::KUNCI_IMPOR, [
            'nama'  => mb_substr($berkas->getClientName(), 0, 120),
            'baris' => $baca['baris'],
        ]);

        return redirect()->to('admin/jadwal-pertandingan/impor');
    }

    public function pratinjau(): RedirectResponse|string
    {
        $impor = session(self::KUNCI_IMPOR);

        if (! is_array($impor) || ! is_array($impor['baris'] ?? null)) {
            return redirect()->to(site_url('admin/jadwal-pertandingan') . '#excel-jadwal')->with('pesan_galat', 'Belum ada berkas Excel yang menunggu disimpan. Unggah berkas jadwal dulu.');
        }

        $rencana = (new ImporJadwal())->rencana($impor['baris']);

        return view('admin/jadwal_pertandingan/impor', [
            'nama'      => (string) ($impor['nama'] ?? ''),
            'baris'     => $rencana['baris'],
            'ringkasan' => $rencana['ringkasan'],
            'babakBaru' => count(array_filter($rencana['babak'], static fn (array $b): bool => $b['babak_id'] === null)),
        ]);
    }

    public function simpanImpor(): RedirectResponse
    {
        $impor = session(self::KUNCI_IMPOR);

        if (! is_array($impor) || ! is_array($impor['baris'] ?? null)) {
            return redirect()->to(site_url('admin/jadwal-pertandingan') . '#excel-jadwal')->with('pesan_galat', 'Belum ada berkas Excel yang menunggu disimpan. Unggah berkas jadwal dulu.');
        }

        try {
            $jumlah = (new ImporJadwal())->simpan($impor['baris']);
        } catch (Throwable $e) {
            log_message('error', 'Impor jadwal gagal: ' . $e->getMessage());

            return redirect()->to('admin/jadwal-pertandingan/impor')->with('pesan_galat', 'Jadwal belum tersimpan dan tidak ada yang berubah. Coba simpan lagi. Bila masih gagal, muat ulang halaman lalu unggah berkasnya lagi.');
        }

        session()->remove(self::KUNCI_IMPOR);

        $rincian = array_values(array_filter([
            $jumlah['baris'] > 0 ? $jumlah['baris'] . ' baris jadwal diperbarui' : '',
            $jumlah['babak_baru'] > 0 ? $jumlah['babak_baru'] . ' babak baru dibuat' : '',
            $jumlah['dilewati'] > 0 ? $jumlah['dilewati'] . ' baris bermasalah dilewati' : '',
        ]));

        if ($jumlah['baris'] === 0) {
            return redirect()->to('admin/jadwal-pertandingan')->with('pesan_jendela', pesan_jendela('Jadwal dari Excel diperiksa', $rincian, 'sukses', 'Tidak ada yang diubah: semua baris sudah sama dengan jadwal web' . ($jumlah['dilewati'] > 0 ? ' atau bermasalah.' : '.')));
        }

        return redirect()->to('admin/jadwal-pertandingan')->with('pesan_jendela', pesan_jendela(
            'Jadwal dari Excel disimpan',
            $rincian,
            $jumlah['dilewati'] > 0 ? 'peringatan' : 'sukses',
            $jumlah['dilewati'] > 0 ? 'Baris yang dilewati tidak mengubah jadwal web. Perbaiki di Excel lalu unggah lagi bila perlu.' : '',
        ));
    }

    public function batalImpor(): RedirectResponse
    {
        session()->remove(self::KUNCI_IMPOR);

        return redirect()->to(site_url('admin/jadwal-pertandingan') . '#excel-jadwal')->with('pesan_sukses', 'Unggahan Excel dibatalkan. Jadwal tidak berubah.');
    }

    // ---------- Sesi per hari (F13-04, K219) ----------

    public function tambahSesi(): RedirectResponse
    {
        return $this->simpanSesi(null);
    }

    public function ubahSesi(int $id): RedirectResponse
    {
        if (! (new SesiLomba())->ada($id)) {
            throw PageNotFoundException::forPageNotFound('Sesi tidak ditemukan.');
        }

        return $this->simpanSesi($id);
    }

    public function hapusSesi(int $id): RedirectResponse
    {
        if (! (new SesiLomba())->hapus($id)) {
            throw PageNotFoundException::forPageNotFound('Sesi tidak ditemukan.');
        }

        return redirect()->to(site_url('admin/jadwal-pertandingan') . '#sesi-lomba')->with('pesan_jendela', pesan_jendela('Sesi dihapus', [], 'sukses', 'Sesi dihapus. Nomor sesi lain diurutkan ulang sendiri. Babak di jam itu kini ikut sesi sebelumnya.'));
    }

    // ---------- Butir UPP, ISHOMA, komponen Trilomba (K220, K221) ----------

    public function butirBaru(): string
    {
        $jenis = (string) $this->request->getGet('jenis');

        return $this->formulirButir(null, ['jenis' => isset(ButirJadwal::JENIS[$jenis]) ? $jenis : 'upp', 'tanggal' => (string) $this->request->getGet('tanggal')]);
    }

    public function ubahButir(int $id): string
    {
        $butir = (new ButirJadwal())->satu($id);

        if ($butir === null) {
            throw PageNotFoundException::forPageNotFound('Butir jadwal tidak ditemukan.');
        }

        return $this->formulirButir($butir, []);
    }

    public function simpanButir(?int $id = null): RedirectResponse|string
    {
        $butir = new ButirJadwal();

        if ($id !== null && $butir->satu($id) === null) {
            throw PageNotFoundException::forPageNotFound('Butir jadwal tidak ditemukan.');
        }

        $isian = [];

        foreach (['jenis', 'tanggal', 'jam', 'nomor_acara', 'babak_id', 'komponen', 'teks'] as $kunci) {
            $nilai         = $this->request->getPost($kunci);
            $isian[$kunci] = is_string($nilai) ? $nilai : '';
        }

        $nomor          = $this->request->getPost('nomor');
        $isian['nomor'] = is_array($nomor) ? array_values(array_filter($nomor, 'is_string')) : [];
        $hasil          = $butir->simpan($id, $isian);

        if ($hasil['galat'] !== []) {
            session()->setFlashdata('pesan_galat', 'Butir jadwal belum tersimpan. Perbaiki isian yang ditandai merah, lalu tekan Simpan lagi.');

            return $this->formulirButir($id === null ? null : $butir->satu($id), $isian, $hasil['galat']);
        }

        $simpan = $butir->satu((int) $hasil['id']);

        return redirect()->to(JadwalPertandingan::tautanTab((string) ($simpan['tanggal'] ?? ''), 'jadwal-butir-' . $hasil['id']))
            ->with('pesan_jendela', pesan_jendela('Butir jadwal disimpan', [], 'sukses', ($simpan['judul'] ?? 'Butir jadwal') . ' tersimpan di ' . JadwalPertandingan::namaHari((string) ($simpan['tanggal'] ?? '')) . '.'));
    }

    public function hapusButir(int $id): RedirectResponse
    {
        if (! (new ButirJadwal())->hapus($id)) {
            throw PageNotFoundException::forPageNotFound('Butir jadwal tidak ditemukan.');
        }

        return redirect()->to(site_url('admin/jadwal-pertandingan') . '#butir-jadwal')->with('pesan_jendela', pesan_jendela('Butir jadwal dihapus', [], 'sukses', 'Butir jadwal dihapus.'));
    }

    public function pdf(string $tanggal): ResponseInterface
    {
        $unduhan = UnduhanJadwal::untukHari($tanggal);

        if ($unduhan === null) {
            throw PageNotFoundException::forPageNotFound('Belum ada babak di tanggal ini.');
        }

        return $this->response
            ->setContentType('application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . UnduhanJadwal::namaBerkas($tanggal) . '"')
            ->setHeader('Cache-Control', 'no-store')
            ->setBody($unduhan->pdf(KertasPdf::dariPermintaan()));
    }

    /**
     * Flyer JPG jadwal satu hari (F14-07, K242): JPG, atau ZIP bila lebih dari satu gambar.
     */
    public function jpg(string $tanggal): ResponseInterface
    {
        $berkas = (new UnduhanFlyer())->jadwal($tanggal);

        if ($berkas === null) {
            throw PageNotFoundException::forPageNotFound('Belum ada babak di tanggal ini.');
        }

        return $berkas->tanggapan($this->response);
    }

    /**
     * Label baris yang galat untuk pesan ringkas, urut seperti di tabel.
     *
     * @param list<array<string, mixed>>                                                                         $babak
     * @param list<array<string, mixed>>                                                                         $butir
     * @param array{babak: array<int, array<string, string>>, butir: array<int, array<string, string>>} $galat
     *
     * @return list<string>
     */
    private static function labelBarisSalah(array $babak, array $butir, array $galat): array
    {
        $label = [];

        foreach ($babak as $b) {
            if (isset($galat['babak'][$b['id']])) {
                $label[] = JadwalPertandingan::labelBaris(['jenis' => 'babak', 'nomor_acara' => $b['nomor_acara'], 'babak' => $b, 'butir' => null]);
            }
        }

        foreach ($butir as $u) {
            if (isset($galat['butir'][$u['id']])) {
                $label[] = $u['judul'] . ' ' . JadwalPertandingan::namaHari($u['tanggal']);
            }
        }

        return $label;
    }

    private function simpanSesi(?int $id): RedirectResponse
    {
        $isian = [];

        foreach (['tanggal', 'keterangan', 'jam_mulai'] as $kunci) {
            $nilai         = $this->request->getPost($kunci);
            $isian[$kunci] = is_string($nilai) ? $nilai : '';
        }

        $galat = (new SesiLomba())->simpan($id, $isian, JadwalPertandingan::hariLomba());
        $kunci = $id === null ? 'baru' : (string) $id;

        if ($galat !== []) {
            return redirect()->to(site_url('admin/jadwal-pertandingan') . '#sesi-' . $kunci)
                ->with('galat_sesi', [$kunci => $galat])
                ->with('isian_sesi', [$kunci => $isian])
                ->with('pesan_singkat', true)
                ->with('pesan_galat', 'Sesi belum tersimpan. ' . implode(' ', $galat));
        }

        return redirect()->to(site_url('admin/jadwal-pertandingan') . '#sesi-lomba')
            ->with('pesan_jendela', pesan_jendela($id === null ? 'Sesi ditambahkan' : 'Sesi diubah', [], 'sukses', $id === null ? 'Sesi ditambahkan. Nomor sesi diurutkan sendiri menurut hari dan jam mulai.' : 'Sesi tersimpan.'));
    }

    /**
     * @param array<string, mixed>|null $butir  butir yang diubah, `null` untuk butir baru
     * @param array<string, mixed>      $isian  isian yang dikembalikan
     * @param array<string, string>     $galat
     */
    private function formulirButir(?array $butir, array $isian, array $galat = []): string
    {
        $daftar = new ButirJadwal();
        $semua  = $daftar->semua();

        return view('admin/jadwal_pertandingan/butir', [
            'butir'      => $butir,
            'isian'      => $isian,
            'galat'      => $galat,
            'hariLomba'  => JadwalPertandingan::hariLomba(),
            'hari'       => JadwalPertandingan::hariJadwal((new JadwalPertandingan())->semua(), $semua),
            'nomor'      => $daftar->daftarNomor(),
            'pemilik'    => ButirJadwal::pemilikUpp($semua, $butir === null ? null : (int) $butir['id']),
            'babakMulti' => $daftar->pilihanBabakKomponen(),
            'kini'       => new DateTimeImmutable('now'),
        ]);
    }

    /**
     * Tahun untuk tanggal Excel tanpa tahun ("9 Des"): tahun mulai acara, atau tahun ini.
     */
    private static function tahunAcara(): int
    {
        $mulai = setting('Acara.tanggal_mulai');

        return is_string($mulai) && preg_match('/^(\d{4})-/', $mulai, $c) === 1 ? (int) $c[1] : (int) date('Y');
    }
}
