<?php

namespace App\Controllers\Admin\Pengaturan;

use App\Controllers\BaseController;
use App\Libraries\Hasil\CaraStart;
use App\Libraries\Hasil\DataTabelSkor;
use App\Libraries\Hasil\GantiCaraStart;
use App\Libraries\Hasil\JenisHasil;
use App\Libraries\Hasil\PembagiSeri;
use App\Libraries\Hasil\Percobaan;
use App\Libraries\Hasil\SeriLintasan;
use App\Libraries\Panel\RiwayatAdmin;
use App\Models\NomorLombaModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Pengaturan nomor lomba: `admin/pengaturan/nomor-lomba` (F2-04).
 *
 * - Satu tabel semua nomor urut kelompok umur (F13-07, K224), bisa disaring per kelompok umur
 *   (`?kelompok-umur=<id>`) dan yang belum lengkap saja (`?belum-lengkap=1`).
 * - Nomor beregu yang disimpan lewat formulir wajib lengkap; nomor beregu dari
 *   `data:awal` yang belum lengkap ditandai di daftar.
 * - Nomor yang sudah dipakai atlet atau tim tidak bisa dihapus, dan kelompok
 *   umur, jenis, kategori, dan isian timnya (selain biaya) tidak bisa diubah.
 * - Cara start (F15-09, K272): nomor tanpa cara start ditandai di daftar.
 *   Mengganti cara start ditolak bila ada daftar heat dikunci atau hasil;
 *   bila heat sudah dibagi, admin mencentang konfirmasi lalu pembagian lama
 *   dihapus. Aturannya di `GantiCaraStart`, dipakai juga pengisian banyak
 *   nomor sekaligus.
 * - Cara start banyak nomor sekaligus (F16-11, K326): saringan cara start
 *   (`?cara-start=belum|lintasan|bersama|lapangan`), kotak centang per baris,
 *   lalu POST `nomor-lomba/cara-start` (`caraStartMassal()`). Nomor yang
 *   terhalang dilewati dan disebut di ringkasan hasil (`ringkasan_cara_start`).
 *
 * Kelompok umur dibaca dengan pembangun kueri (`kelompok_umur` milik F2-03).
 */
class NomorLombaController extends BaseController
{
    private const ALAMAT = 'admin/pengaturan/nomor-lomba';

    private NomorLombaModel $model;

    public function __construct()
    {
        $this->model = model(NomorLombaModel::class);
    }

    public function index(): string
    {
        $kelompokUmur = $this->kelompokUmur();
        $semuaNomor   = $this->model->daftarLengkap();
        $idDipakai    = $this->model->idDipakai();

        $saringKu = (int) $this->request->getGet('kelompok-umur');
        if (! isset($kelompokUmur[$saringKu])) {
            $saringKu = 0;
        }
        $saringBelumLengkap = $this->request->getGet('belum-lengkap') === '1';
        $saringCara         = self::saringCara($this->request->getGet('cara-start'));

        $jumlahPerKu  = array_fill_keys(array_keys($kelompokUmur), 0);
        $jumlahBelum  = 0;
        $tanpaCara    = 0;
        $jumlahCara   = array_fill_keys(array_keys(CaraStart::LABEL), 0);
        $daftar       = [];

        // Urutan daftar: kelompok umur, lalu urutan nomor (`daftarLengkap()`).
        foreach ($semuaNomor as $nomor) {
            $kuId                = (int) $nomor['kelompok_umur_id'];
            $nomor['kekurangan'] = NomorLombaModel::kekuranganTim($nomor);
            $nomor['dipakai']    = isset($idDipakai[(int) $nomor['id']]);
            $jumlahPerKu[$kuId]  = ($jumlahPerKu[$kuId] ?? 0) + 1;

            if ($nomor['kekurangan'] !== []) {
                $jumlahBelum++;
            }

            // Cara start belum diatur (F15-09, K272); nomor tidak dilombakan tidak perlu.
            $cara                = CaraStart::dari($nomor['cara_start'] ?? null);
            $nomor['tanpa_cara'] = $cara === null && (int) ($nomor['tidak_dilombakan'] ?? 0) !== 1;

            if ($nomor['tanpa_cara']) {
                $tanpaCara++;
            } elseif ($cara !== null) {
                $jumlahCara[$cara]++;
            }

            if (($saringKu !== 0 && $kuId !== $saringKu) || ($saringBelumLengkap && $nomor['kekurangan'] === [])
                || ($saringCara === 'belum' && ! $nomor['tanpa_cara']) || ($saringCara !== '' && $saringCara !== 'belum' && $cara !== $saringCara)) {
                continue;
            }

            $daftar[] = $nomor;
        }

        return view('admin/pengaturan/nomor_lomba/index', [
            'kelompokUmur'       => $kelompokUmur,
            'daftar'             => $daftar,
            'jumlahSemua'        => count($semuaNomor),
            'jumlahPerKu'        => $jumlahPerKu,
            'jumlahBelum'        => $jumlahBelum,
            'tanpaCara'          => $tanpaCara,
            'jumlahCara'         => $jumlahCara,
            'saringKu'           => $saringKu,
            'saringBelumLengkap' => $saringBelumLengkap,
            'saringCara'         => $saringCara,
        ]);
    }

    /**
     * Ganti cara start banyak nomor sekaligus (F16-11, K326): `nomor[]`
     * (id yang dicentang), `cara_start`, `hapus_pembagian`, dan
     * `lintasan_per_heat` (Heat dan lintasan saja, F17-04, K333), dan
     * `jumlah_percobaan` (nomor yang diisi per percobaan saja, F17-11). Aturan per
     * nomor sama dengan formulir satu nomor (`GantiCaraStart`); ringkasan
     * hasilnya tampil di atas daftar. Kembali ke daftar dengan saringan yang
     * sama (`saring_ku`, `saring_cara`, `saring_belum`).
     */
    public function caraStartMassal(): RedirectResponse
    {
        $kembali = $this->alamatSaringan();
        $nomor   = $this->request->getPost('nomor');
        $nomor   = is_array($nomor) ? array_values(array_filter($nomor, static fn ($n): bool => is_string($n) && ctype_digit($n))) : [];
        $cara    = $this->request->getPost('cara_start');

        if ($nomor === []) {
            return redirect()->to($kembali)->with('pesan_galat', 'Belum ada nomor yang dicentang. Centang nomornya di tabel, lalu terapkan lagi.');
        }

        if (! CaraStart::sah($cara)) {
            return redirect()->to($kembali)->with('pesan_galat', 'Cara start belum dipilih. Pilih Heat dan lintasan, Start bersama, atau Lapangan, lalu terapkan lagi.');
        }

        // Lintasan per heat (F17-04, K333): kosong = tidak diubah; hanya untuk Heat dan lintasan.
        $lintasan = trim((string) $this->request->getPost('lintasan_per_heat'));

        if ($lintasan !== '' && $cara === CaraStart::LINTASAN && (! ctype_digit($lintasan) || (int) $lintasan < 1 || (int) $lintasan > PembagiSeri::LINTASAN_MAKSIMAL)) {
            return redirect()->to($kembali)->with('pesan_galat', 'Lintasan per heat harus angka 1 sampai ' . PembagiSeri::LINTASAN_MAKSIMAL . ', misalnya 4 untuk Kanga\'s Escape. Kosongkan bila tidak ingin mengubahnya.');
        }

        // Banyak percobaan (F17-11): kosong = tidak diubah; hanya nomor yang diisi per percobaan.
        $percobaan = trim((string) $this->request->getPost('jumlah_percobaan'));

        if ($percobaan !== '' && (! ctype_digit($percobaan) || (int) $percobaan < 1 || (int) $percobaan > Percobaan::MAKSIMAL)) {
            return redirect()->to($kembali)->with('pesan_galat', 'Banyak percobaan harus angka 1 sampai ' . Percobaan::MAKSIMAL . ', misalnya 4 untuk Lompat Jauh dan Tolak Peluru atau 3 untuk komponen Trilomba. Kosongkan bila tidak ingin mengubahnya.');
        }

        $hasil = (new GantiCaraStart())->terapkan($nomor, $cara, $this->request->getPost('hapus_pembagian') === '1', $lintasan === '' ? null : (int) $lintasan, $percobaan === '' ? null : (int) $percobaan);

        // Ringkasan di jendela pesan (F16-06); data mentahnya tetap di kilat `ringkasan_cara_start`.
        return redirect()->to($kembali)->with('ringkasan_cara_start', $hasil)->with('pesan_jendela', GantiCaraStart::jendela($hasil));
    }

    /**
     * Nilai saringan cara start yang sah: `belum`, kode cara start, atau ''.
     */
    private static function saringCara(mixed $nilai): string
    {
        return $nilai === 'belum' || CaraStart::sah($nilai) ? (string) $nilai : '';
    }

    /**
     * Alamat daftar dengan saringan dari formulir ubah banyak nomor.
     */
    private function alamatSaringan(): string
    {
        $kueri = array_filter([
            'kelompok-umur' => (string) (int) $this->request->getPost('saring_ku'),
            'cara-start'    => self::saringCara($this->request->getPost('saring_cara')),
            'belum-lengkap' => $this->request->getPost('saring_belum') === '1' ? '1' : '',
        ], static fn (string $n): bool => $n !== '' && $n !== '0');

        return site_url(self::ALAMAT) . ($kueri === [] ? '' : '?' . http_build_query($kueri)) . '#daftar-nomor-lomba';
    }

    public function tambah(): string
    {
        $kuDipilih = (string) (int) $this->request->getGet('kelompok-umur');

        return $this->tampilkanFormulir([
            'kelompok_umur_id' => $kuDipilih === '0' ? '' : $kuDipilih,
            'nama'             => '',
            'jenis'            => 'individu',
            'kategori'         => 'putra',
            'jenis_hasil'      => 'waktu',
            'cara_start'       => '',
            'tabel_skor_id'    => '',
            'komponen_skor'    => '',
            'jumlah_inti'      => '',
            'batas_anggota'    => '',
            'regu_maksimal'    => '',
            'jumlah_putra'     => '',
            'jumlah_putri'     => '',
            'biaya_beregu'     => '',
            'urutan'           => '',
            'aktif'            => '1',
            'jumlah_percobaan' => '',
            'pemecah_seri'     => '1',
            'jumlah_ketinggian'       => '',
            'percobaan_ketinggian'    => '',
            'tidak_dilombakan'        => '0',
            'alasan_tidak_dilombakan' => '',
            'peserta_minimal'         => '',
            'cara_waktu'              => 'elektronik',
            'berat_alat'              => '',
        ]);
    }

    public function buat(): ResponseInterface|string
    {
        $isian = NomorLombaModel::rapikanIsian($this->isianKiriman());
        $galat = $this->periksa($isian);

        if ($galat !== []) {
            return $this->tampilkanFormulir($isian, null, $galat);
        }

        $data = NomorLombaModel::untukDisimpan($isian, self::komponenTabel());
        $data['urutan'] ??= $this->model->urutanBerikutnya($data['kelompok_umur_id']);

        $id = (int) $this->model->insert($data);

        return $this->kembaliKeDaftar($data, $id, 'Nomor ' . $this->namaDiKu($data) . ' tersimpan.');
    }

    public function ubah(int $id): string
    {
        $nomor = $this->cari($id);

        return $this->tampilkanFormulir(NomorLombaModel::isianDariBaris($nomor), $nomor);
    }

    public function perbarui(int $id): ResponseInterface|string
    {
        $nomor = $this->cari($id);
        $isian = NomorLombaModel::rapikanIsian($this->isianKiriman());

        if ($isian['jenis_hasil'] === '') {
            $isian['jenis_hasil'] = (string) $nomor['jenis_hasil'];
        }

        // Cara start tidak dikirim (pilihan radio tidak bisa dikosongkan): tetap yang lama (F15-09).
        if ($isian['cara_start'] === '') {
            $isian['cara_start'] = (string) ($nomor['cara_start'] ?? '');
        }

        $galat = $this->periksa($isian, $nomor);

        if ($galat !== []) {
            return $this->tampilkanFormulir($isian, $nomor, $galat);
        }

        $data = NomorLombaModel::untukDisimpan($isian, self::komponenTabel());

        // Urutan kosong: tetap di tempatnya, atau paling akhir bila pindah kelompok umur.
        if ($data['urutan'] === null) {
            $data['urutan'] = $data['kelompok_umur_id'] === (int) $nomor['kelompok_umur_id']
                ? (int) $nomor['urutan']
                : $this->model->urutanBerikutnya($data['kelompok_umur_id']);
        }

        // Cara start diganti (F15-09): pembagian heat lama dihapus (sudah dikonfirmasi di `periksa()`).
        $gantiCara = $data['cara_start'] !== CaraStart::dari($nomor['cara_start'] ?? null);
        $seri      = new SeriLintasan();
        $hapusBagi = $gantiCara && $seri->pembagianNomor($id)['dibagi'];

        $this->model->update($id, $data);

        if ($hapusBagi) {
            $seri->hapusPembagianNomor($id);
        }

        // Riwayat admin seperti pengisian massal F16-11 (F17-51).
        if ($gantiCara && $data['cara_start'] !== null) {
            (new RiwayatAdmin())->catat(null, RiwayatAdmin::TANPA_ID, RiwayatAdmin::CARA_START, GantiCaraStart::teksRiwayat(
                $this->namaDiKu($data),
                CaraStart::dari($nomor['cara_start'] ?? null),
                $data['cara_start'],
                $hapusBagi,
            ));
        }

        return $this->kembaliKeDaftar($data, $id, 'Perubahan nomor ' . $this->namaDiKu($data) . ' tersimpan.'
            . ($hapusBagi ? ' Pembagian heat lama dihapus karena cara startnya diganti. Bagi lagi di menu Heat dan lintasan.' : ''));
    }

    public function hapus(int $id): RedirectResponse
    {
        $nomor = $this->model->find($id);

        if ($nomor === null) {
            return redirect()->to(self::ALAMAT)->with('pesan_galat', 'Nomor lomba itu tidak ditemukan, mungkin sudah dihapus. Periksa daftar di bawah.');
        }

        $nama = $this->namaDiKu($nomor);

        if ($this->model->dipakai($id)) {
            return redirect()->to(self::ALAMAT)->with(
                'pesan_galat',
                "Nomor {$nama} sudah dipakai atlet atau tim, jadi tidak bisa dihapus. Matikan saja supaya tidak muncul di pendaftaran.",
            );
        }

        $this->model->delete($id);

        return redirect()->to(site_url(self::ALAMAT) . '?kelompok-umur=' . (int) $nomor['kelompok_umur_id'])
            ->with('pesan_jendela', pesan_jendela('Nomor lomba dihapus', [], 'sukses', "Nomor {$nama} sudah dihapus."));
    }

    /**
     * Kelompok umur yang ada, berurutan seperti di halaman kelompok umur.
     *
     * @return array<int, array{id: int, nama: string, aktif: bool}>
     */
    private function kelompokUmur(): array
    {
        $hasil = [];

        $baris = db_connect()->table('kelompok_umur')
            ->select('id, nama, aktif')
            ->orderBy('urutan', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($baris as $ku) {
            $hasil[(int) $ku['id']] = ['id' => (int) $ku['id'], 'nama' => (string) $ku['nama'], 'aktif' => (int) $ku['aktif'] === 1];
        }

        return $hasil;
    }

    /**
     * @return array<string, mixed>
     */
    private function isianKiriman(): array
    {
        $kiriman = [];

        foreach (['kelompok_umur_id', 'nama', 'jenis', 'kategori', 'jenis_hasil', 'cara_start', 'jumlah_inti', 'batas_anggota', 'regu_maksimal', 'jumlah_putra', 'jumlah_putri', 'biaya_beregu', 'urutan', 'aktif', 'jumlah_percobaan', 'pemecah_seri', 'jumlah_ketinggian', 'percobaan_ketinggian', 'tidak_dilombakan', 'alasan_tidak_dilombakan', 'peserta_minimal', 'cara_waktu', 'berat_alat'] as $kotak) {
            $kiriman[$kotak] = $this->request->getPost($kotak);
        }

        // Poin multi-lomba (F9-10): komponen dicentang per tabel, `komponen_skor[<id tabel>][]`.
        $tabel                    = $this->request->getPost('tabel_skor_id');
        $komponen                 = $this->request->getPost('komponen_skor');
        $kiriman['tabel_skor_id'] = $tabel;
        $kiriman['komponen_skor'] = is_scalar($tabel) && is_array($komponen) && is_array($komponen[(string) $tabel] ?? null)
            ? implode(',', array_filter($komponen[(string) $tabel], 'is_string'))
            : '';

        return $kiriman;
    }

    /**
     * Komponen tiap tabel skor: id tabel => komponennya (`DataTabelSkor::pilihan()`).
     *
     * @return array<int, list<array{kode: string, nama: string, jenis: string}>>
     */
    private static function komponenTabel(): array
    {
        return array_map(static fn (array $t): array => $t['komponen'], (new DataTabelSkor())->pilihan());
    }

    /**
     * Pemeriksaan isian ditambah aturan yang butuh basis data: nama kembar dan
     * nomor yang sudah dipakai.
     *
     * @param array<string, string>     $isian
     * @param array<string, mixed>|null $lama  Baris yang diubah, `null` untuk nomor baru.
     *
     * @return array<string, string>
     */
    private function periksa(array $isian, ?array $lama = null): array
    {
        $kelompokUmur = $this->kelompokUmur();
        $komponen     = self::komponenTabel();
        $tabelSkor    = array_map(static fn (array $k): array => array_column($k, 'kode'), $komponen);
        $galat        = NomorLombaModel::periksaIsian($isian, array_keys($kelompokUmur), $tabelSkor, $komponen);

        if ($lama !== null && $this->model->dipakai((int) $lama['id'])) {
            $sebab = 'Nomor ini sudah dipakai atlet atau tim, jadi ';

            foreach (NomorLombaModel::TERKUNCI_BILA_DIPAKAI as $kolom => $alasan) {
                $nilaiLama = (string) ($lama[$kolom] ?? '');

                // Isian tim yang masih kosong (data awal) boleh dilengkapi.
                if ($nilaiLama !== '' && $isian[$kolom] !== $nilaiLama) {
                    $galat[$kolom] = $sebab . sprintf($alasan, $nilaiLama);
                }
            }
        }

        // Prestasi yang sudah dicatat memakai satuan jenis hasil lama (F8-04).
        if ($lama !== null && ! isset($galat['jenis_hasil']) && $isian['jenis_hasil'] !== (string) $lama['jenis_hasil'] && $this->model->adaPrestasi((int) $lama['id'])) {
            $galat['jenis_hasil'] = 'Nomor ini sudah punya prestasi di hasil lomba, jadi jenis hasilnya tetap ' . mb_strtolower(JenisHasil::LABEL[$lama['jenis_hasil']] ?? (string) $lama['jenis_hasil']) . '. Kosongkan prestasinya dulu bila memang perlu diganti.';
        }

        // Tabel skor dan komponennya menentukan arti rincian yang tersimpan (F9-10).
        if ($lama !== null && $galat === [] && $isian['jenis_hasil'] === JenisHasil::MULTI && (string) $lama['jenis_hasil'] === JenisHasil::MULTI
            && ((string) $lama['tabel_skor_id'] !== $isian['tabel_skor_id'] || (string) $lama['komponen_skor'] !== $isian['komponen_skor'])
            && $this->model->adaPrestasi((int) $lama['id'])) {
            $galat['tabel_skor_id'] = 'Nomor ini sudah punya prestasi di hasil lomba, jadi tabel skor dan komponennya tidak bisa diganti. Baris tabelnya tetap bisa diubah di Pengaturan > Tabel skor.';
        }

        // Mengganti cara start (F15-09, K272): ditolak bila ada daftar dikunci
        // atau hasil; bila heat sudah dibagi, wajib dikonfirmasi.
        if ($lama !== null && ! isset($galat['cara_start']) && CaraStart::dari($isian['cara_start']) !== CaraStart::dari($lama['cara_start'] ?? null)) {
            // Aturan bersama dengan pengisian banyak nomor sekaligus (F16-11).
            $halangan = GantiCaraStart::halangan((new SeriLintasan())->pembagianNomor((int) $lama['id']), $this->request->getPost('hapus_pembagian') === '1');

            if ($halangan === GantiCaraStart::ADA_HASIL) {
                $galat['cara_start'] = 'Cara start tidak bisa diganti karena nomor ini sudah punya hasil. Kosongkan hasilnya dan buka kunci daftar heat-nya dulu bila memang perlu diganti.';
            } elseif ($halangan === GantiCaraStart::DIKUNCI) {
                $galat['cara_start'] = 'Cara start tidak bisa diganti karena ada daftar heat yang sudah dikunci. Buka kunci daftar heat-nya di menu Heat dan lintasan dulu bila memang perlu diganti.';
            } elseif ($halangan === GantiCaraStart::DIBAGI) {
                $galat['cara_start'] = 'Nomor ini sudah dibagi ke heat. Centang "Hapus pembagian heat lama" supaya cara start bisa diganti, lalu simpan lagi.';
            }
        }

        if (array_intersect_key($galat, array_flip(['kelompok_umur_id', 'nama', 'kategori'])) === []
            && $this->model->adaKembar((int) $isian['kelompok_umur_id'], $isian['nama'], $isian['kategori'], $lama === null ? null : (int) $lama['id'])) {
            $ku            = $kelompokUmur[(int) $isian['kelompok_umur_id']]['nama'];
            $galat['nama'] = 'Nomor ' . NomorLombaModel::namaLengkap($isian) . " sudah ada di {$ku}. Ganti nama atau kategorinya, atau ubah nomor yang sudah ada.";
        }

        return $galat;
    }

    /**
     * @param array<string, string>     $isian
     * @param array<string, mixed>|null $nomor Baris yang diubah, `null` untuk nomor baru.
     * @param array<string, string>     $galat
     */
    private function tampilkanFormulir(array $isian, ?array $nomor = null, array $galat = []): string
    {
        return view('admin/pengaturan/nomor_lomba/formulir', [
            'isian'        => $isian,
            'nomor'        => $nomor,
            'dipakai'      => $nomor !== null && $this->model->dipakai((int) $nomor['id']),
            'kekurangan'   => $nomor !== null ? NomorLombaModel::kekuranganTim($nomor) : [],
            'kelompokUmur' => $this->kelompokUmur(),
            'tabelSkor'    => (new DataTabelSkor())->pilihan(),
            // Keadaan pembagian heat untuk mengganti cara start (F15-09).
            'pembagian'    => $nomor !== null ? (new SeriLintasan())->pembagianNomor((int) $nomor['id']) : ['dikunci' => false, 'ada_hasil' => false, 'dibagi' => false],
            'galat'        => $galat,
            // Nomor gabungan Trilomba (F17-01, K330) yang bertanda Tidak dilombakan keluar dari klasemen (F17-07).
            'komponenGabungan' => $nomor !== null ? array_column(db_connect()->table('nomor_lomba')->select('nama')->where('gabung_ke', (int) $nomor['id'])->orderBy('urutan')->get()->getResultArray(), 'nama') : [],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function cari(int $id): array
    {
        $nomor = $this->model->find($id);

        if ($nomor === null) {
            throw PageNotFoundException::forPageNotFound('Nomor lomba tidak ditemukan.');
        }

        return $nomor;
    }

    /**
     * Kembali ke daftar, disaring ke kelompok umur nomor itu dan digulir ke barisnya.
     *
     * @param array<string, mixed> $data
     */
    private function kembaliKeDaftar(array $data, int $id, string $pesan): RedirectResponse
    {
        return redirect()->to(site_url(self::ALAMAT) . '?kelompok-umur=' . (int) $data['kelompok_umur_id'] . '#nomor-' . $id)
            ->with('pesan_jendela', pesan_jendela('Nomor lomba disimpan', [], 'sukses', $pesan));
    }

    /**
     * "Lari 60 m putra di KU 10".
     *
     * @param array<string, mixed> $data
     */
    private function namaDiKu(array $data): string
    {
        $ku = $this->kelompokUmur()[(int) $data['kelompok_umur_id']]['nama'] ?? '';

        return NomorLombaModel::namaLengkap($data) . ($ku !== '' ? ' di ' . $ku : '');
    }
}
