<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\DataKelengkapan;
use App\Libraries\HariLomba\AtletIkut;
use App\Libraries\HariLomba\DaftarUlang;
use App\Libraries\HariLomba\DaftarUlangPdf;
use App\Libraries\HariLomba\KodeDaftarUlang;
use App\Libraries\HariLomba\RekapDaftarUlang;
use App\Libraries\KertasPdf;
use App\Libraries\Panel\EksporExcel;
use App\Libraries\SesiAdmin;
use App\Models\KelompokUmurModel;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Menu Daftar ulang seperti daftar hadir (F8-03, F12-01; K124, K129, K195):
 * `admin/daftar-ulang`.
 *
 * Halaman pindai:
 * - `index`: pemindai kode QR bukti pendaftaran (`aset/js/daftar-ulang.js`:
 *   `BarcodeDetector`, selain itu jsQR lokal), isian untuk alat pindai
 *   USB/Bluetooth dan ketik ID. `?id=` boleh berisi ID pendaftaran atau
 *   alamat bukti lengkap hasil pindai. ID lama yang sudah digabung (K109)
 *   menampilkan pendaftaran gabungannya. Isian yang bukan ID dicari sebagai
 *   nama sekolah (F15-35, K304 butir 6; paling sedikit 3 huruf,
 *   `cariSekolah()`): satu cocok langsung terbuka, lebih dari satu tampil
 *   sebagai daftar pilihan (sekolah, ID, jumlah atlet, keadaan daftar ulang).
 * - `ambilBib` / `batalBib`: ofisial hadir dan BIB diambil (nama pengambil
 *   dan catatan boleh kosong), atau batalkan catatannya.
 * - `ikut`: tandai atlet yang dipilih (`atlet[]`) atau semua yang belum
 *   diverifikasi (`semua=1`) Ikut (`nilai=ikut`) atau Tidak ikut
 *   (`nilai=tidak`). `batalIkut`: kembalikan satu atlet ke belum diverifikasi.
 *
 * Semua tindakan hanya untuk pendaftaran Lunas, dicatat di riwayat admin,
 * lalu admin kembali ke pendaftaran yang sama dengan pesan. Batal dari Rekap
 * kehadiran (F13-06, K224 butir 1) mengirim `rekap` (sekolah | atlet) dan
 * `kueri` (saringan, urut, halaman tabel): admin kembali ke rekap yang sama
 * di baris yang sama (`#sekolah-<id>` / `#atlet-<id>`).
 *
 * Mode arsip (F15-03, `BukaTutupPendaftaran::daftarUlangTerbuka()`): halaman
 * pindai diganti keterangan tertutup dan semua tindakan ditolak dengan
 * `PESAN_ARSIP`; rekap kehadiran tetap bisa dibuka dan diunduh.
 *
 * Rekap kehadiran (`rekap`, `rekap/atlet`): kartu angka dan tabel sisi
 * server (`data`, termasuk tombol batal per baris dari
 * `RekapDaftarUlang::batal()`), Excel dan PDF dengan saringan yang sama, serta daftar
 * hadir PDF per sekolah dengan kolom tanda tangan (`daftar-hadir/pdf`).
 */
class DaftarUlangController extends BaseController
{
    private const ALAMAT = 'admin/daftar-ulang';

    /**
     * Pesan bila pendaftaran belum Lunas.
     */
    /**
     * Kueri alamat rekap yang dibawa kembali setelah batal dari rekap
     * (saringan dan keadaan tabel `tabel-admin.js`).
     */
    private const KUERI_REKAP = ['status', 'ikut', 'kelompok_umur', 'jenis_kelamin', 'kabupaten', 'cari', 'urut', 'arah', 'halaman', 'baris'];

    /**
     * Panjang paling sedikit isian cari nama sekolah (F15-35).
     */
    public const PANJANG_CARI_SEKOLAH = 3;

    /**
     * Pilihan pendaftaran paling banyak saat mencari nama sekolah.
     */
    public const BATAS_PILIHAN = 50;

    /**
     * Label keadaan daftar ulang di daftar pilihan sekolah.
     *
     * @var array<string, string>
     */
    public const KEADAAN_PILIHAN = ['belum' => 'Belum daftar ulang', 'sudah' => 'Sudah daftar ulang', 'menunggu' => 'Belum Lunas'];

    public const PESAN_ARSIP = 'Daftar ulang sudah ditutup karena Mode arsip menyala. Rekap kehadiran tetap bisa dibuka. Bila masih perlu mencatat, matikan Mode arsip di Pengaturan > Data acara.';

    public const PESAN_BELUM_LUNAS = 'Pendaftaran %s belum Lunas. Daftar ulang belum bisa dicatat. Periksa pembayarannya dulu di menu Pendaftaran.';

    public function index(): string
    {
        if (! self::terbuka()) {
            return view('admin/hari_lomba/daftar_ulang_tertutup');
        }

        $masukan = trim((string) $this->request->getGet('id'));
        $hasil   = null;
        $galat   = null;
        $pilihan = null;

        if ($masukan !== '') {
            $id = KodeDaftarUlang::idDari($masukan);

            if ($id !== null) {
                $hasil = (new DaftarUlang())->cari($id);
                $galat = $hasil === null ? 'Pendaftaran ' . $id . ' tidak ditemukan. Periksa lagi ID-nya, atau ketik nama sekolahnya.' : null;
            } elseif (mb_strlen($masukan) < self::PANJANG_CARI_SEKOLAH) {
                $galat = 'Ketik paling sedikit ' . self::PANJANG_CARI_SEKOLAH . ' huruf nama sekolah, ID pendaftaran yang diawali MAC (misalnya MAC2A0000126), atau pindai kode QR di bukti pendaftaran.';
            } else {
                // Cari nama sekolah (F15-35, K304 butir 6): satu cocok langsung terbuka, lebih dari satu dipilih dulu.
                $cocok = self::cariSekolah($masukan);

                if ($cocok === []) {
                    $galat = 'Tidak ada pendaftaran dengan nama sekolah "' . $masukan . '". Periksa ejaannya, coba sebagian nama saja, atau pindai kode QR di bukti pendaftaran.';
                } elseif (count($cocok) === 1) {
                    $hasil = (new DaftarUlang())->cari($cocok[0]['id_pendaftaran']);
                } else {
                    $pilihan = $cocok;
                }
            }
        }

        return view('admin/hari_lomba/daftar_ulang', [
            'masukan' => $hasil === null ? $masukan : '',
            'hasil'   => $hasil,
            'galat'   => $galat,
            'pilihan' => $pilihan,
        ]);
    }

    /**
     * Pendaftaran yang nama sekolahnya memuat setiap kata `$teks` (urut nama
     * sekolah lalu ID, paling banyak `BATAS_PILIHAN`), dengan jumlah atlet dan
     * keadaan daftar ulang (F15-35): `menunggu` (belum Lunas), `sudah` (BIB
     * diambil), atau `belum`.
     *
     * @return list<array{id: int, id_pendaftaran: string, nama_sekolah: string, kabupaten: string, jumlah_atlet: int, keadaan: string}>
     */
    public static function cariSekolah(string $teks): array
    {
        $db    = db_connect();
        $kueri = $db->table('pendaftaran p')
            ->select('p.id, p.id_pendaftaran, p.nama_sekolah, p.kabupaten, p.status, du.pendaftaran_id AS sudah')
            ->select('(SELECT COUNT(*) FROM ' . $db->prefixTable('atlet') . ' a WHERE a.pendaftaran_id = p.id) AS jumlah_atlet', false)
            ->join('daftar_ulang du', 'du.pendaftaran_id = p.id', 'left')
            ->where('p.id_pendaftaran IS NOT NULL', null, false);

        foreach (array_slice(preg_split('/\s+/u', trim($teks), -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 8) as $kata) {
            // Tanda % dan _ dicari apa adanya, bukan karakter pengganti.
            $kueri->where("p.nama_sekolah LIKE '%" . $db->escapeLikeString($kata) . "%' ESCAPE '" . $db->likeEscapeChar . "'", null, false);
        }

        return array_map(static fn (array $b): array => [
            'id'             => (int) $b['id'],
            'id_pendaftaran' => (string) $b['id_pendaftaran'],
            'nama_sekolah'   => (string) $b['nama_sekolah'],
            'kabupaten'      => (string) ($b['kabupaten'] ?? ''),
            'jumlah_atlet'   => (int) $b['jumlah_atlet'],
            'keadaan'        => match (true) {
                $b['status'] !== 'lunas' => 'menunggu',
                $b['sudah'] !== null     => 'sudah',
                default                  => 'belum',
            },
        ], $kueri->orderBy('p.nama_sekolah')->orderBy('p.id_pendaftaran')->limit(self::BATAS_PILIHAN)->get()->getResultArray());
    }

    public function ambilBib(int $id): RedirectResponse
    {
        if (! self::terbuka()) {
            return $this->tolakArsip();
        }

        $pendaftaran = $this->pendaftaran($id);

        if ($pendaftaran === null) {
            return $this->tidakAda();
        }

        $kembali = $this->kembali($pendaftaran['id_pendaftaran'], 'kartu-bib');
        $hasil   = (new DaftarUlang())->ambilBib($id, $this->namaAdmin(), $this->request->getPost('nama_pengambil'), $this->request->getPost('catatan'));

        return match ($hasil) {
            'dicatat'     => redirect()->to($kembali)->with('pesan_sukses', 'Ofisial hadir dan BIB diambil sudah dicatat. Lanjutkan verifikasi atlet di bawah.'),
            'sudah'       => redirect()->to($kembali)->with('pesan_galat', 'BIB sekolah ini sudah tercatat diambil sebelumnya. Batalkan dulu bila perlu dicatat ulang.'),
            'belum_lunas' => redirect()->to($kembali)->with('pesan_galat', sprintf(self::PESAN_BELUM_LUNAS, $pendaftaran['id_pendaftaran'])),
            default       => $this->tidakAda(),
        };
    }

    public function batalBib(int $id): RedirectResponse
    {
        if (! self::terbuka()) {
            return $this->tolakArsip();
        }

        $pendaftaran = $this->pendaftaran($id);

        if ($pendaftaran === null) {
            return $this->tidakAda();
        }

        $berhasil = (new DaftarUlang())->batalBib($id);
        $rekap    = $this->kembaliRekap('sekolah-' . $id);

        if ($rekap !== null) {
            return redirect()->to($rekap)->with(
                $berhasil ? 'pesan_sukses' : 'pesan_galat',
                $berhasil
                    ? 'Catatan BIB diambil untuk ' . $pendaftaran['nama_sekolah'] . ' dibatalkan. Sekolah ini kembali belum daftar ulang.'
                    : 'BIB ' . $pendaftaran['nama_sekolah'] . ' belum tercatat diambil. Mungkin sudah dibatalkan sebelumnya.',
            );
        }

        return redirect()->to($this->kembali($pendaftaran['id_pendaftaran'], 'kartu-bib'))->with(
            $berhasil ? 'pesan_sukses' : 'pesan_galat',
            $berhasil ? 'Catatan BIB diambil dibatalkan.' : 'BIB sekolah ini belum tercatat diambil.',
        );
    }

    public function ikut(int $id): RedirectResponse
    {
        if (! self::terbuka()) {
            return $this->tolakArsip();
        }

        $pendaftaran = $this->pendaftaran($id);

        if ($pendaftaran === null) {
            return $this->tidakAda();
        }

        $semua   = $this->request->getPost('semua') === '1';
        $pilih   = array_values(array_filter(array_map('intval', (array) ($this->request->getPost('atlet') ?? [])), static fn (int $i): bool => $i > 0));
        $kembali = $this->kembali($pendaftaran['id_pendaftaran'], ! $semua && count($pilih) === 1 ? 'atlet-' . $pilih[0] : 'daftar-atlet');
        $nilai   = (string) $this->request->getPost('nilai');

        if ($pendaftaran['status'] !== 'lunas') {
            return redirect()->to($kembali)->with('pesan_galat', sprintf(self::PESAN_BELUM_LUNAS, $pendaftaran['id_pendaftaran']));
        }

        if (! in_array($nilai, [AtletIkut::IKUT, AtletIkut::TIDAK_IKUT], true) || ($semua && $nilai !== AtletIkut::IKUT)) {
            return redirect()->to($kembali)->with('pesan_galat', 'Pilih Ikut atau Tidak ikut.');
        }

        if (! $semua && $pilih === []) {
            return redirect()->to($kembali)->with('pesan_galat', 'Belum ada atlet yang dipilih.');
        }

        $label  = AtletIkut::LABEL[$nilai];
        $jumlah = (new DaftarUlang())->tandaiIkut($id, $semua ? null : $pilih, $nilai === AtletIkut::IKUT, $this->namaAdmin());

        return redirect()->to($kembali)->with('pesan_sukses', $jumlah === 0
            ? 'Atlet yang dipilih sudah bertanda ' . $label . ' sebelumnya.'
            : $jumlah . ' atlet ditandai ' . $label . '.');
    }

    public function batalIkut(int $id): RedirectResponse
    {
        if (! self::terbuka()) {
            return $this->tolakArsip();
        }

        $pendaftaran = $this->pendaftaran($id);

        if ($pendaftaran === null) {
            return $this->tidakAda();
        }

        $atlet    = (int) $this->request->getPost('atlet');
        $nama     = db_connect()->table('atlet')->select('nama')->where('id', $atlet)->where('pendaftaran_id', $id)->get()->getRow('nama');
        $berhasil = (new DaftarUlang())->batalIkut($id, $atlet);
        $rekap    = $this->kembaliRekap('atlet-' . $atlet);

        if ($rekap !== null) {
            $nama = is_string($nama) && $nama !== '' ? $nama : 'Atlet itu';

            return redirect()->to($rekap)->with(
                $berhasil ? 'pesan_sukses' : 'pesan_galat',
                $berhasil
                    ? 'Verifikasi ' . $nama . ' dibatalkan. Atlet kembali belum diverifikasi.'
                    : $nama . ' belum diverifikasi. Mungkin sudah dibatalkan sebelumnya.',
            );
        }

        return redirect()->to($this->kembali($pendaftaran['id_pendaftaran'], 'atlet-' . $atlet))->with(
            $berhasil ? 'pesan_sukses' : 'pesan_galat',
            $berhasil ? 'Verifikasi atlet dibatalkan. Atlet kembali belum diverifikasi.' : 'Atlet itu belum diverifikasi.',
        );
    }

    // ---------- Rekap kehadiran ----------

    public function rekap(string $jenis = 'sekolah'): string
    {
        $rekap = new RekapDaftarUlang();

        return view('admin/hari_lomba/daftar_ulang_rekap', [
            'jenis'        => $jenis,
            'angka'        => $rekap->angka(),
            'kabupaten'    => $rekap->kabupaten(),
            'kelompokUmur' => model(KelompokUmurModel::class)->select('id, nama')->orderBy('urutan')->orderBy('id')->findAll(),
        ]);
    }

    public function data(string $jenis): ResponseInterface
    {
        [$tabel, $pembuat] = self::tabel($jenis);
        $jawaban           = $tabel->jawab($pembuat, $this->request->getGet());

        // ID pendaftaran menaut ke halaman pindai pendaftaran itu; `batal`
        // berisi tombol batal baris ini (F13-06) atau null.
        $jawaban['data'] = array_map(static fn (array $b): array => ['id_pendaftaran' => [
            'alamat' => site_url(self::ALAMAT) . '?id=' . rawurlencode((string) $b['id_pendaftaran']),
            'teks'   => $b['id_pendaftaran'],
        ], 'batal' => RekapDaftarUlang::batal($jenis, $b)] + $b, $jawaban['data']);

        return $this->response->setJSON($jawaban);
    }

    public function excel(string $jenis): ResponseInterface
    {
        [$tabel, $pembuat] = self::tabel($jenis);
        $kolom             = RekapDaftarUlang::kolomEkspor($jenis === 'atlet' ? 'atlet' : 'sekolah');

        if ($jenis === 'sekolah') {
            foreach (['jumlah_atlet', 'jumlah_ikut', 'jumlah_tidak', 'jumlah_belum'] as $angka) {
                $kolom[$angka] = ['judul' => $kolom[$angka], 'jenis' => 'angka'];
            }
        }

        $excel = new EksporExcel($jenis === 'atlet' ? 'Daftar ulang atlet' : 'Daftar ulang sekolah', $kolom);
        $excel->tambahBaris(RekapDaftarUlang::barisEkspor($tabel->semuaBaris($pembuat, $this->request->getGet())));

        return $excel->unduh(DaftarUlangPdf::namaBerkas($jenis, 'xlsx'));
    }

    public function pdf(string $jenis): ResponseInterface
    {
        [$tabel, $pembuat] = self::tabel($jenis === 'atlet' ? 'atlet' : 'sekolah');
        $baris             = RekapDaftarUlang::barisEkspor($tabel->semuaBaris($pembuat, $this->request->getGet()));
        $pdf               = new DaftarUlangPdf($jenis, $baris, $this->keteranganSaringan());

        return $this->response
            ->setContentType('application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . DaftarUlangPdf::namaBerkas($jenis, 'pdf') . '"')
            ->setHeader('Cache-Control', 'no-store')
            ->setBody($pdf->pdf(KertasPdf::dariPermintaan()));
    }

    /**
     * @return array{0: \App\Libraries\Panel\TabelSisiServer, 1: \Closure}
     */
    private static function tabel(string $jenis): array
    {
        return $jenis === 'atlet'
            ? [RekapDaftarUlang::tabelAtlet(), RekapDaftarUlang::pembuatAtlet()]
            : [RekapDaftarUlang::tabelSekolah(), RekapDaftarUlang::pembuatSekolah()];
    }

    /**
     * Saringan yang dipakai, untuk keterangan PDF.
     */
    private function keteranganSaringan(): string
    {
        $bagian = [];
        $get    = $this->request->getGet();

        if (isset(RekapDaftarUlang::STATUS_SEKOLAH[$get['status'] ?? ''])) {
            $bagian[] = RekapDaftarUlang::STATUS_SEKOLAH[$get['status']];
        }

        if (isset(AtletIkut::LABEL[$get['ikut'] ?? ''])) {
            $bagian[] = AtletIkut::LABEL[$get['ikut']];
        }

        if (is_string($get['kelompok_umur'] ?? null) && ctype_digit($get['kelompok_umur'])) {
            $ku = model(KelompokUmurModel::class)->select('nama')->find((int) $get['kelompok_umur']);

            if (is_array($ku)) {
                $bagian[] = (string) $ku['nama'];
            }
        }

        foreach (['kabupaten' => '', 'cari' => 'cari: '] as $kunci => $awal) {
            if (is_string($get[$kunci] ?? null) && trim($get[$kunci]) !== '') {
                $bagian[] = $awal . mb_substr(trim($get[$kunci]), 0, 60);
            }
        }

        return implode(', ', $bagian);
    }

    // ---------- Pembantu ----------

    /**
     * @return array{id_pendaftaran: string, status: string, nama_sekolah: string}|null
     */
    private function pendaftaran(int $id): ?array
    {
        $baris = db_connect()->table('pendaftaran')->select('id_pendaftaran, status, nama_sekolah')->where('id', $id)->get()->getRowArray();

        return is_array($baris) ? ['id_pendaftaran' => (string) $baris['id_pendaftaran'], 'status' => (string) $baris['status'], 'nama_sekolah' => (string) $baris['nama_sekolah']] : null;
    }

    /**
     * Daftar ulang boleh dicatat: tertutup hanya saat mode arsip (F15-03).
     */
    private static function terbuka(): bool
    {
        return (new DataKelengkapan())->bukaTutup()->daftarUlangTerbuka();
    }

    private function tolakArsip(): RedirectResponse
    {
        return redirect()->to(self::ALAMAT)->with('pesan_galat', self::PESAN_ARSIP);
    }

    private function tidakAda(): RedirectResponse
    {
        $rekap = $this->kembaliRekap('tabel-daftar-ulang');

        return redirect()->to($rekap ?? self::ALAMAT)->with('pesan_galat', 'Pendaftaran tidak ditemukan. Mungkin pendaftaran itu sudah dihapus atau digabung. Pindai lagi kode QR-nya.');
    }

    private function kembali(string $idPendaftaran, string $jangkar): string
    {
        return site_url(self::ALAMAT) . '?id=' . rawurlencode($idPendaftaran) . '#' . $jangkar;
    }

    /**
     * Alamat rekap asal bila tindakan dikirim dari Rekap kehadiran (`rekap` =
     * sekolah | atlet), dengan kueri saringan/urut/halaman yang dikenal saja
     * dan jangkar baris; selain itu null (kembali ke halaman pindai).
     */
    private function kembaliRekap(string $jangkar): ?string
    {
        $jenis = $this->request->getPost('rekap');

        if (! in_array($jenis, ['sekolah', 'atlet'], true)) {
            return null;
        }

        parse_str(ltrim((string) $this->request->getPost('kueri'), '?'), $kueri);
        $kueri = array_filter(
            array_intersect_key($kueri, array_flip(self::KUERI_REKAP)),
            static fn (mixed $nilai): bool => is_string($nilai) && trim($nilai) !== '' && mb_strlen($nilai) <= 100,
        );
        $kueri = $kueri === [] ? '' : '?' . http_build_query($kueri);

        return site_url(self::ALAMAT . '/rekap' . ($jenis === 'atlet' ? '/atlet' : '')) . $kueri . '#' . $jangkar;
    }

    private function namaAdmin(): string
    {
        return (string) (session(SesiAdmin::KUNCI_NAMA) ?? 'Admin');
    }
}
