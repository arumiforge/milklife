<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Flyer\FlyerDitolak;
use App\Libraries\Flyer\UnduhanFlyer;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\PembagiSeri;
use App\Libraries\Hasil\SeriLintasan;
use App\Libraries\Hasil\UnduhanHasil;
use App\Libraries\Hasil\StatusNomor;
use App\Libraries\Hasil\UnduhanSeri;
use App\Libraries\KertasPdf;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\DownloadResponse;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use DateTimeImmutable;

/**
 * Seri dan lintasan di panel admin (F9-08, K140 butir 8): `admin/seri`.
 *
 * - `index`: tabel ringkas semua babak (KU, nomor, babak, acara, jadwal,
 *   seri, keadaan, langkah berikutnya) bersaringan KU, hari, dan status;
 *   nomor tanpa babak dan nomor tidak dilombakan dikelompokkan sekali;
 *   sakelar tampil untuk umum dan unduhan daftar seri per hari (F13-07).
 * - `nomor`: cara start nomor itu (F15-09, K272; diatur di Pengaturan >
 *   Nomor lomba), aturan lintasan untuk Heat dan lintasan (lintasan per
 *   heat, urutan lintasan unggulan), daftar babak, bagan alur babak, dan
 *   unduhan daftar seri nomor itu.
 * - `babak`: bagi otomatis menurut cara start (Heat dan lintasan: babak
 *   pertama acak penuh dengan paling banyak 3 atlet satu sekolah per seri,
 *   peringatan bila tidak mungkin, K196; Start bersama: urut BIB, banyak
 *   kelompok pilihan admin; Lapangan: satu daftar urutan tampil diacak;
 *   nomor tanpa cara start ditolak), geser peserta, kunci daftar seri.
 * - `tambah`: satu atlet atau regu Lunas yang belum ada di babak (misalnya
 *   baru Lunas atau baru hadir setelah dibagi) langsung ke heat dan
 *   lintasan kosong tanpa membagi ulang (F17-02, K331).
 * - `susun`: susun babak berikut (K196): centang atlet yang lolos dari
 *   daftar urut peringkat isian juri, pilih babak tujuan (berikut, langsung
 *   Final, atau babak baru) dan banyak seri; sistem membagi seri dan
 *   lintasan, lalu panitia boleh menggeser sebelum dikunci.
 * - Unduhan PDF/Excel per nomor dan per hari, juga selama halaman publik belum dibuka.
 * - `jpg`: flyer JPG daftar start per heat untuk babak yang dikunci (F14-07, K242).
 */
class SeriController extends BaseController
{
    public function index(): string
    {
        $seri  = new SeriLintasan();
        $ku    = (new HasilLomba())->daftarNomor();
        $semua = $seri->semuaBabak();

        // Satu baris per babak (tabel), nomor tanpa babak dan nomor yang
        // tidak dilombakan dikelompokkan sekali per kelompok umur (F13-07).
        $baris     = [];
        $tanpa     = [];
        $tidak     = [];
        $tertinggal = [];
        $peringatan = (new StatusNomor())->peringatanNomor(array_merge(...array_column($ku, 'nomor')));

        // Babak Trilomba gabungan (F18-19, K397), dikenali sama dengan Jadwal
        // (`JadwalPertandingan::semua()`): tidak dibagi heat, hari dan jamnya
        // ikut babak komponen terakhir (K346).
        $gabungan = [];

        foreach ((new JadwalPertandingan())->semua(true) as $j) {
            if ($j['gabungan']) {
                $gabungan[$j['id']] = $j;
            }
        }

        foreach ($ku as $k) {
            foreach ($k['nomor'] as $n) {
                if (! $n['dilombakan']) {
                    $tidak[$k['nama']][] = $n;

                    continue;
                }

                $babak = $semua[$n['id']] ?? [];

                if ($babak === []) {
                    $tanpa[$k['nama']][] = $n;

                    continue;
                }

                foreach ($babak as $i => $b) {
                    $j = $gabungan[(int) $b['id']] ?? null;

                    if ($j !== null) {
                        $b = ['tanggal' => $j['tanggal'], 'jam' => $j['jam'], 'ikut_komponen' => true] + $b;
                    }

                    $baris[] = ['ku' => $k['nama'], 'nomor' => $n, 'babak' => $b, 'keadaan' => SeriLintasan::keadaan($b, $i === 0, $n['cara_start'] !== null, $j !== null), 'sebelum' => $babak[$i - 1] ?? null];

                    // Atlet Lunas yang belum masuk babak pertama yang sudah dibagi (F17-03, K332).
                    if ($j === null && $i === 0 && $b['peserta'] > 0 && ($jumlah = $seri->jumlahTertinggal($n, (int) $b['id'])) > 0) {
                        $tertinggal[(int) $b['id']] = $jumlah;
                    }
                }
            }
        }

        // Urut jadwal: tanggal, jam, nomor acara; yang belum terjadwal di akhir.
        $kunci = static fn (array $r): array => [$r['babak']['tanggal'] ?? '9999-12-31', $r['babak']['jam'] ?? '99:99', $r['babak']['nomor_acara'] ?? PHP_INT_MAX];
        $urut  = array_keys($baris);
        usort($urut, static fn (int $a, int $b): int => [$kunci($baris[$a]), $a] <=> [$kunci($baris[$b]), $b]);

        return view('admin/seri/index', [
            'baris'      => array_map(static fn (int $i): array => $baris[$i], $urut),
            'tanpaBabak' => $tanpa,
            'tidak'      => $tidak,
            'adaNomor'   => $ku !== [],
            'peringatan' => $peringatan,
            'tampil'     => SeriLintasan::tampil(),
            'hari'       => $seri->hariDibagi(),
            'tertinggal' => $tertinggal,
        ]);
    }

    public function tampil(): RedirectResponse
    {
        // Sakelar komponen mengirim 0 lalu 1 bila dicentang; ambil nilai terakhir.
        $tampil = $this->request->getPost('tampil_seri') === '1';
        setting('HalamanDepan.tampil_seri', $tampil);

        return redirect()->to(site_url('admin/seri') . '#sakelar-seri')
            ->with('pesan_sukses', $tampil ? 'Daftar heat yang sudah dikunci dan bagan alur babak sekarang tampil untuk umum.' : 'Daftar heat dan bagan disembunyikan dari umum.');
    }

    public function nomor(int $id): string
    {
        $nomor = $this->nomorAtau404($id);
        $seri  = new SeriLintasan();

        return view('admin/seri/nomor', [
            'nomor'  => $nomor,
            'peringatan' => (new StatusNomor())->peringatanNomor([$nomor])[$nomor['id']] ?? null,
            'aturan' => $seri->aturanNomor($nomor),
            'babak'  => $seri->daftarBabak($id),
            'bagan'  => $seri->bagan($id, false),
            'galat'  => (array) (session('galat_aturan_seri') ?? []),
            'isian'  => (array) (session('isian_aturan_seri') ?? []),
        ]);
    }

    public function simpanAturan(int $id): RedirectResponse
    {
        $this->nomorAtau404($id);

        $isian = [
            'tempat_per_seri' => $this->request->getPost('tempat_per_seri'),
            'urutan_lintasan' => $this->request->getPost('urutan_lintasan'),
        ];
        $galat = (new SeriLintasan())->simpanAturanNomor($id, $isian);

        if ($galat !== []) {
            return redirect()->to(site_url('admin/seri/nomor/' . $id) . '#aturan-seri')
                ->with('galat_aturan_seri', $galat)
                ->with('isian_aturan_seri', $isian)
                ->with('pesan_singkat', true)
                ->with('pesan_galat', 'Aturan heat belum tersimpan. ' . implode(' ', $galat));
        }

        return redirect()->to(site_url('admin/seri/nomor/' . $id) . '#aturan-seri')->with('pesan_jendela', pesan_jendela('Aturan heat disimpan', [], 'sukses', 'Aturan heat tersimpan. Berlaku untuk pembagian berikutnya.'));
    }

    public function babak(int $id): string
    {
        $seri  = new SeriLintasan();
        $babak = $seri->babak($id) ?? throw PageNotFoundException::forPageNotFound('Babak tidak ditemukan.');

        $peserta = $seri->peserta($babak);

        return view('admin/seri/babak', [
            'babak'       => $babak,
            'peringatan'  => (new StatusNomor())->peringatanNomor([$babak['nomor']])[$babak['nomor']['id']] ?? null,
            'peserta'     => $peserta,
            'perSeri'     => SeriLintasan::perSeri($peserta),
            'tanda'       => $seri->lolosDari($babak),
            // Peringkat dan hasil babak sebelumnya, hanya di web admin (F17-26, K352).
            'asal'        => $seri->hasilSebelum($babak),
            'ke'          => $seri->babakLolos($babak),
            'pelanggaran' => SeriLintasan::pelanggaranSekolah($babak, $peserta),
            'daftarUlang' => $seri->daftarUlangDipakai(),
            'galat'       => (array) (session('galat_geser') ?? []),
            'isian'       => (array) (session('isian_geser') ?? []),
            // Tambah peserta ke heat yang sudah dibagi (F17-02, K331).
            'tambah'      => $seri->calonTambah($babak),
            // Calon Lunas yang belum masuk babak pertama, dan kode acak berikutnya (F17-03, K332).
            'tertinggal'  => $seri->tertinggal($babak),
            'kodeBerikut' => SeriLintasan::kodeBerikut($babak),
            'saran'       => SeriLintasan::tempatKosong($babak, $peserta),
            'galatTambah' => (array) (session('galat_tambah') ?? []),
            'isianTambah' => (array) (session('isian_tambah') ?? []),
        ]);
    }

    public function bagi(int $id): RedirectResponse
    {
        $jumlah = trim((string) $this->request->getPost('jumlah_seri'));
        $kode   = trim((string) $this->request->getPost('kode_acak'));

        if ($jumlah !== '' && preg_match('/^\d{1,2}$/D', $jumlah) !== 1) {
            return redirect()->to(site_url('admin/seri/babak/' . $id) . '#bagi-otomatis')
                ->with('pesan_galat', 'Banyak heat harus berupa angka. Kosongkan bila ingin dipilih otomatis.');
        }

        // Kode acak berpola (F17-03, K332): 112-3, atau angka kode lama.
        if ($kode !== '' && PembagiSeri::rapikanKode($kode) === null) {
            return redirect()->to(site_url('admin/seri/babak/' . $id) . '#bagi-otomatis')
                ->with('pesan_galat', 'Kode acak ditulis seperti 112-3: kode acara, tanda minus, lalu nomor acakan. Kosongkan supaya dipakai kode berikutnya.');
        }

        $hasil = (new SeriLintasan())->bagiOtomatis($id, [
            'hanya_hadir' => $this->request->getPost('hanya_hadir') === '1',
            'jumlah_seri' => $jumlah === '' ? null : (int) $jumlah,
            'kode'        => $kode === '' ? null : $kode,
        ]);

        if (isset($hasil['galat'])) {
            return redirect()->to(site_url('admin/seri/babak/' . $id) . '#bagi-otomatis')->with('pesan_galat', $hasil['galat']);
        }

        $rincian = [];

        if (($hasil['kode'] ?? null) !== null) {
            $rincian[] = 'Kode acak: ' . $hasil['kode'] . '. Isi kode ini lagi untuk mengulang pembagian yang persis sama.';
        }

        // Calon Lunas yang belum masuk, misalnya belum hadir (F17-03, K332).
        if (($hasil['tertinggal'] ?? 0) > 0) {
            $rincian[] = $hasil['tertinggal'] . ' atlet Lunas nomor ini belum masuk heat. Namanya ada di kotak kuning di atas daftar heat.';
        }

        $alih = redirect()->to(site_url('admin/seri/babak/' . $id) . '#daftar-seri')
            ->with('pesan_jendela', pesan_jendela('Heat dibagi', $rincian, ($hasil['tertinggal'] ?? 0) > 0 ? 'peringatan' : 'sukses', SeriLintasan::teksHasilBagi($hasil) . ' Periksa dan geser bila perlu, lalu kunci daftarnya.'));

        // Batas sekolah per seri tidak mungkin dipenuhi (K196).
        if (($hasil['peringatan'] ?? []) !== []) {
            $alih->with('pesan_galat', 'Batas 3 atlet satu sekolah per heat tidak bisa dipenuhi, jadi dibagi serata mungkin: ' . SeriLintasan::teksPelanggaran($hasil['peringatan']) . '. Tambah banyak heat bila perlu.');
        }

        return $alih;
    }

    /**
     * Halaman Susun babak berikut (K196) dari babak `$id`.
     */
    public function susun(int $id): string
    {
        $seri  = new SeriLintasan();
        $babak = $seri->babak($id) ?? throw PageNotFoundException::forPageNotFound('Babak tidak ditemukan.');

        $calon = $seri->calonSusun($babak);

        return view('admin/seri/susun', [
            'babak'  => $babak,
            'calon'  => $calon,
            // Usulan centang dari aturan lolos per jenis babak tujuan (K406).
            'usul'   => $seri->usulLolos($babak, $calon),
            'tujuan' => $seri->tujuanSusun($babak),
            // Jenis babak baru yang boleh dibuat (K208).
            'baru'   => $seri->babakBaruSusun($babak),
            'tanda'  => $seri->lolosDari($babak),
            'galat'  => (array) (session('galat_susun') ?? []),
            'isian'  => (array) (session('isian_susun') ?? []),
        ]);
    }

    public function simpanSusun(int $id): RedirectResponse
    {
        $jumlah = trim((string) $this->request->getPost('jumlah_seri'));
        $kunci  = $this->request->getPost('lolos');
        $isian  = [
            'tujuan'      => (string) $this->request->getPost('tujuan'),
            'nama_baru'   => (string) $this->request->getPost('nama_baru'),
            'kunci'       => is_array($kunci) ? array_values(array_filter($kunci, 'is_string')) : [],
            'jumlah_seri' => $jumlah,
        ];

        // Pilihan babak baru berjenis tetap dikirim sebagai "baru:<jenis>" (K208).
        if (str_starts_with($isian['tujuan'], 'baru:')) {
            $isian['nama_baru'] = substr($isian['tujuan'], 5);
            $isian['tujuan']    = 'baru';
        }

        if ($jumlah !== '' && preg_match('/^\d{1,2}$/D', $jumlah) !== 1) {
            $hasil = ['galat' => ['jumlah_seri' => 'Banyak heat harus berupa angka. Kosongkan supaya dipilih otomatis.']];
        } else {
            $hasil = (new SeriLintasan())->susun($id, ['jumlah_seri' => $jumlah === '' ? null : (int) $jumlah] + $isian);
        }

        if (isset($hasil['galat'])) {
            return redirect()->to(site_url('admin/seri/babak/' . $id . '/susun'))
                ->with('galat_susun', $hasil['galat'])
                ->with('isian_susun', $isian)
                ->with('pesan_singkat', true)
                ->with('pesan_galat', 'Babak berikut belum disusun. ' . implode(' ', $hasil['galat']));
        }

        return redirect()->to(site_url('admin/seri/babak/' . $hasil['babak']) . '#daftar-seri')
            ->with('pesan_jendela', pesan_jendela('Babak berikut disusun', [], 'sukses', ($hasil['mode'] === 'unggulan' ? $hasil['jumlah'] . ' atlet yang lolos dibagi ke ' . $hasil['seri'] . ' heat.' : 'Yang lolos sudah disusun. ' . SeriLintasan::teksHasilBagi($hasil)) . ' Periksa dan geser bila perlu, lalu kunci daftarnya.'));
    }

    public function geser(int $id): RedirectResponse
    {
        $isian = $this->request->getPost('posisi');
        $isian = is_array($isian) ? $isian : [];
        $galat = (new SeriLintasan())->geser($id, $isian);

        if ($galat !== []) {
            $umum = $galat[0] ?? null;
            unset($galat[0]);

            return redirect()->to(site_url('admin/seri/babak/' . $id) . '#daftar-seri')
                ->with('galat_geser', $galat)
                ->with('isian_geser', $isian)
                // Galat isian per baris tetap kotak singkat, bukan jendela (K322).
                ->with('pesan_singkat', true)
                ->with('pesan_galat', $umum ?? 'Heat dan lintasan belum tersimpan: ' . count($galat) . ' peserta isiannya belum benar. Perbaiki yang ditandai merah, lalu simpan lagi.');
        }

        return redirect()->to(site_url('admin/seri/babak/' . $id) . '#daftar-seri')->with('pesan_sukses', 'Heat dan lintasan tersimpan.');
    }

    /**
     * Tambah satu peserta ke babak yang sudah dibagi (F17-02, K331).
     */
    public function tambah(int $id): RedirectResponse
    {
        $isian = [
            'kunci'    => (string) $this->request->getPost('kunci'),
            'seri'     => (string) $this->request->getPost('seri'),
            'lintasan' => (string) $this->request->getPost('lintasan'),
        ];
        $hasil = (new SeriLintasan())->tambahPeserta($id, $isian);

        if (isset($hasil['galat'])) {
            $umum = $hasil['galat']['umum'] ?? null;

            return redirect()->to(site_url('admin/seri/babak/' . $id) . '#tambah-peserta')
                ->with('galat_tambah', $hasil['galat'])
                ->with('isian_tambah', $isian)
                ->with('pesan_singkat', true)
                ->with('pesan_galat', $umum ?? 'Peserta belum ditambahkan. ' . implode(' ', $hasil['galat']));
        }

        return redirect()->to(site_url('admin/seri/babak/' . $id) . '#daftar-seri')
            ->with('pesan_jendela', pesan_jendela('Peserta ditambahkan', [], 'sukses', $hasil['nama'] . ' masuk ' . $hasil['tempat'] . '. Peserta lain tidak berubah. Kunci lagi daftarnya, lalu cetak ulang lembar juri heat itu bila sudah dicetak.'));
    }

    public function kunci(int $id, string $aksi): RedirectResponse
    {
        $galat = (new SeriLintasan())->kunci($id, $aksi === 'kunci');

        if ($galat !== null) {
            return redirect()->to(site_url('admin/seri/babak/' . $id) . '#kunci-seri')->with('pesan_galat', $galat);
        }

        return redirect()->to(site_url('admin/seri/babak/' . $id) . '#kunci-seri')
            ->with('pesan_jendela', pesan_jendela($aksi === 'kunci' ? 'Daftar heat dikunci' : 'Kunci daftar heat dibuka', [], 'sukses', $aksi === 'kunci' ? 'Daftar heat dikunci. Daftar ini yang dicetak dan tampil untuk umum.' : 'Kunci dibuka. Peserta bisa dibagi ulang atau digeser lagi.'));
    }

    public function unduhNomor(int $id, string $jenis): DownloadResponse|ResponseInterface
    {
        $nomor  = $this->nomorAtau404($id);
        $seri   = new SeriLintasan();
        $judul  = $nomor['nama'] . ' – ' . $nomor['kelompok_umur'];
        // Satu babak saja bila dipilih (`?babak=`, F17-28, K353).
        $babak  = UnduhanHasil::pilihBabak($seri->daftarBabak($id), $this->request->getGet('babak')) ?? throw PageNotFoundException::forPageNotFound('Babak tidak ditemukan di nomor ini.');
        $satu   = count($babak) === 1 && (string) $this->request->getGet('babak') !== '' ? ' ' . $babak[0]['nama'] : '';
        $daftar = $seri->untukUnduhan(array_column($babak, 'id'));

        return $this->unduh(new UnduhanSeri($judul . $satu, $daftar), $nomor['kelompok_umur'] . ' ' . $nomor['nama'] . $satu, $jenis);
    }

    public function unduhHari(string $tanggal, string $jenis): DownloadResponse|ResponseInterface
    {
        $seri  = new SeriLintasan();
        $babak = $seri->babakHari($tanggal);

        if ($babak === []) {
            throw PageNotFoundException::forPageNotFound('Belum ada babak yang dibagi ke heat di tanggal ini.');
        }

        return $this->unduh(new UnduhanSeri(JadwalPertandingan::namaHari($tanggal), $seri->untukUnduhan($babak)), (new DateTimeImmutable($tanggal))->format('Ymd'), $jenis);
    }

    /**
     * Flyer JPG daftar start babak ini, satu gambar per heat (F14-07, K242).
     */
    public function jpg(int $id): RedirectResponse|ResponseInterface
    {
        try {
            return (new UnduhanFlyer())->heat($id)->tanggapan($this->response);
        } catch (FlyerDitolak $e) {
            return redirect()->to('admin/seri/babak/' . $id)->with('pesan_galat', $e->getMessage());
        }
    }

    private function unduh(UnduhanSeri $unduhan, string $nama, string $jenis): DownloadResponse|ResponseInterface
    {
        if ($jenis === 'excel') {
            return $unduhan->excel()->unduh(UnduhanSeri::namaBerkas($nama, 'xlsx'));
        }

        return $this->response
            ->setContentType('application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . UnduhanSeri::namaBerkas($nama, 'pdf') . '"')
            ->setHeader('Cache-Control', 'no-store')
            ->setBody($unduhan->pdf(KertasPdf::dariPermintaan()));
    }

    /**
     * @return array<string, mixed>
     */
    private function nomorAtau404(int $id): array
    {
        return (new HasilLomba())->nomor($id) ?? throw PageNotFoundException::forPageNotFound('Nomor lomba tidak ditemukan.');
    }
}
