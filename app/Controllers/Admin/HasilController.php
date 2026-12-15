<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Flyer\FlyerDitolak;
use App\Libraries\Flyer\UnduhanFlyer;
use App\Libraries\Hasil\BukuHasil;
use App\Libraries\Hasil\GabunganNomor;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\IsianWasit;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\SemuaHasilBabak;
use App\Libraries\Hasil\SesiLomba;
use App\Libraries\Hasil\StatusNomor;
use App\Libraries\Hasil\TampilanHasil;
use App\Libraries\Hasil\UnduhanHasil;
use App\Libraries\Hasil\UrutPeringkat;
use App\Libraries\KertasPdf;
use App\Libraries\Panel\RiwayatAdmin;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Hasil lomba di panel admin (F8-04, K124): `admin/hasil`.
 *
 * - `index`: nomor lomba per kelompok umur dengan banyak babak, ada Final, dan tanda terbit.
 *   Saringan hari, keadaan (belum diisi, diisi belum terbit, terbit), dan cari
 *   nama nomor atau kode lewat kueri `hari`, `keadaan`, `cari`, dengan jumlah
 *   per keadaan (F15-34, K304 butir 3; `saringanNomor()`, `saringNomor()`).
 * - `nomor`: babak satu nomor beserta hasilnya, tambah babak, Terbitkan/Tarik kembali, unduh PDF/Excel.
 * - `babak`: isian hasil apa adanya (K197): peringkat, lintasan, urutan tiba, prestasi, dan keterangan; atur peserta; jadwal babak (F9-07); ubah dan hapus babak; kotak Alur isian (F13-05). Tombol Isi peringkat dari prestasi dan pemberitahuan peringkat berbeda (F15-27, K299).
 * - `semua`, `unduhSemua`, `terapkanGabungan`: semua hasil babak dari semua heat urut prestasi terbaik, PDF dan Excel terurut, dan tulis ulang peringkat gabungan babak berperingkat gabungan (F17-07, K336).
 * - `jpg`: flyer JPG hasil final (F14-07, K242), hanya untuk nomor yang sudah terbit.
 * - `buku`: Buku Hasil (F15-15, K294), hasil terbit semua nomor gaya contoh
 *   POPDA, semua hari atau `?hari=`, A4 atau F4. Disimpan di tembolok dan
 *   dibuat ulang bila ada hasil yang terbit, ditarik, atau diubah.
 * - `komponenGabungan`, `gabungkan`: hasil gabungan nomor multi-lomba dari
 *   nomor komponennya, misalnya Trilomba dari 60 m, Lompat Jauh, dan Tolak
 *   Peluru yang dilombakan sebagai nomor sendiri (F17-01, K330, `GabunganNomor`).
 * - Hapus babak (F13-05, K224 butir 2): babak apa pun namanya, dari halaman nomor atau babak; dialognya dari `HasilLomba::pesanHapus()`, dicatat di Riwayat.
 */
class HasilController extends BaseController
{
    /**
     * Batas waktu pembuatan Buku Hasil (detik), seperti Buku Acara.
     */
    public const BATAS_WAKTU_BUKU = 300;

    private HasilLomba $hasil;

    public function __construct()
    {
        $this->hasil = new HasilLomba();
    }

    /**
     * Keadaan hasil satu nomor untuk saringan Hasil lomba (F15-34).
     * `peringkat` (F17-30, K355) tidak menggantikan keadaan lain: nomor yang
     * punya babak dengan baris berprestasi tanpa peringkat, terbit atau belum.
     */
    public const KEADAAN_NOMOR = ['belum' => 'Belum diisi', 'diisi' => 'Diisi, belum terbit', 'terbit' => 'Terbit', 'peringkat' => 'Belum diperingkat'];

    public function index(): string
    {
        $ku       = $this->hasil->daftarNomor();
        // Trilomba gabungan ikut hari dan sesi komponen terakhirnya (F17-21, K346).
        $babak    = (new JadwalPertandingan())->semua(true);
        $sesi     = (new SesiLomba())->semua();
        $perHari  = [];

        foreach ($sesi as $s) {
            $perHari[$s['tanggal']][] = $s;
        }

        $saringan = self::saringanNomor($this->request->getGet(), $sesi);
        $saring   = self::saringNomor($ku, $babak, $saringan, $perHari);

        return view('admin/hasil/index', [
            'kelompokUmur' => $saring['ku'],
            'adaNomor'     => $ku !== [],
            'saringan'     => $saringan,
            'jumlah'       => $saring['jumlah'],
            // Tombol Buku Hasil per hari (F15-15), juga pilihan saringan Hari.
            'hari'      => JadwalPertandingan::hariJadwal($babak, []),
            // Pilihan saringan Sesi (Pagi, Sore) dari Jadwal pertandingan (F17-19, K344).
            'sesi'      => $sesi,
            'adaTerbit' => $this->hasil->adaTerbit(),
            // Peringatan batas peserta (F11-03).
            'peringatan' => (new StatusNomor())->peringatanNomor(array_merge(...array_column($ku, 'nomor'))),
        ]);
    }

    /**
     * Saringan daftar nomor Hasil lomba dari kueri (`hari`, `sesi`, `keadaan`,
     * `cari`). Sesi (F17-19, K344) berbentuk `sesi-<nomor>` dan harus ada di
     * `$sesi`; bila hari juga dipilih, sesinya harus di hari itu.
     *
     * @param array<string, mixed>                               $kueri
     * @param list<array{tanggal: string, nomor: int}>           $sesi  `SesiLomba::semua()`
     *
     * @return array{hari: string, sesi: string, keadaan: string, cari: string}
     */
    public static function saringanNomor(array $kueri, array $sesi = []): array
    {
        $hari    = $kueri['hari'] ?? null;
        $keadaan = $kueri['keadaan'] ?? null;
        $hari    = is_string($hari) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $hari) === 1 ? $hari : '';
        $kunci   = is_string($kueri['sesi'] ?? null) ? $kueri['sesi'] : '';
        $pilih   = '';

        foreach ($sesi as $s) {
            if ($kunci === 'sesi-' . $s['nomor'] && ($hari === '' || $hari === $s['tanggal'])) {
                $pilih = $kunci;
            }
        }

        return [
            'hari'    => $hari,
            'sesi'    => $pilih,
            'keadaan' => is_string($keadaan) && isset(self::KEADAAN_NOMOR[$keadaan]) ? $keadaan : '',
            'cari'    => is_string($kueri['cari'] ?? null) ? mb_substr(trim($kueri['cari']), 0, 60) : '',
        ];
    }

    /**
     * Saring nomor per KU (murni, F15-34). Keadaan nomor: `terbit` (hasil
     * terbit), `diisi` (ada babak yang barisnya terisi, belum terbit), atau
     * `belum`; nomor tidak dilombakan tanpa keadaan (hilang bila keadaan
     * dipilih). Hari: nomor yang punya babak di tanggal itu. Sesi (F17-19,
     * K344): nomor yang punya babak di sesi itu menurut jam mulainya
     * (`SesiLomba::kunciBaris()`, sama dengan halaman Jadwal); nomor dengan
     * babak di dua sesi muncul di keduanya. Cari: sebagian
     * nama nomor, KU, atau kode babak. `jumlah` per keadaan dihitung dari
     * nomor yang lolos saringan hari dan cari, `semua` termasuk.
     *
     * Belum diperingkat (F17-30, K355): nomor yang punya babak dengan baris
     * berprestasi tanpa peringkat (`tanpa_peringkat` > 0), di hari dan sesi
     * terpilih bila disaring; tiap nomor mendapat `tanpa_peringkat` (bool)
     * untuk lencananya, dan `jumlah['peringkat']` dihitung terpisah.
     *
     * @param list<array{id: int, nama: string, nomor: list<array<string, mixed>>}> $ku    `HasilLomba::daftarNomor()`
     * @param list<array<string, mixed>>                                         $babak `JadwalPertandingan::semua()`
     * @param array{hari: string, sesi?: string, keadaan: string, cari: string}  $saringan
     * @param array<string, list<array{jam: string, nomor: int}>>                $perHari sesi per tanggal (`SesiLomba::perHari()`)
     *
     * @return array{ku: list<array{id: int, nama: string, nomor: list<array<string, mixed>>}>, jumlah: array{semua: int, belum: int, diisi: int, terbit: int, peringkat: int}}
     */
    public static function saringNomor(array $ku, array $babak, array $saringan, array $perHari = []): array
    {
        $perNomor = [];
        $sesi     = (string) ($saringan['sesi'] ?? '');

        foreach ($babak as $b) {
            $perNomor[$b['nomor_id']]['hari'][(string) $b['tanggal']] = true;
            $perNomor[$b['nomor_id']]['sesi'][SesiLomba::kunciBaris($b['tanggal'], $b['jam'] ?? null, $perHari)] = true;
            $perNomor[$b['nomor_id']]['kode'][] = $b['nomor_acara'] === null ? '' : (string) $b['nomor_acara'];
            $perNomor[$b['nomor_id']]['diisi'] = ($perNomor[$b['nomor_id']]['diisi'] ?? false) || $b['ada_hasil'];

            $hariCocok = $saringan['hari'] === '' || (string) $b['tanggal'] === $saringan['hari'];
            $sesiCocok = $sesi === '' || SesiLomba::kunciBaris($b['tanggal'], $b['jam'] ?? null, $perHari) === $sesi;

            if ((int) ($b['tanpa_peringkat'] ?? 0) > 0 && $hariCocok && $sesiCocok) {
                $perNomor[$b['nomor_id']]['tanpa'] = true;
            }
        }

        $cari   = mb_strtolower($saringan['cari']);
        $jumlah = ['semua' => 0, 'belum' => 0, 'diisi' => 0, 'terbit' => 0, 'peringkat' => 0];
        $hasil  = [];

        foreach ($ku as $k) {
            $nomor = [];

            foreach ($k['nomor'] as $n) {
                $info    = ($perNomor[$n['id']] ?? []) + ['hari' => [], 'sesi' => [], 'kode' => [], 'diisi' => false, 'tanpa' => false];
                $tanpa   = $n['dilombakan'] && $info['tanpa'];
                $keadaan = match (true) {
                    ! $n['dilombakan']         => null,
                    $n['terbit_pada'] !== null => 'terbit',
                    $info['diisi']             => 'diisi',
                    default                    => 'belum',
                };

                if ($saringan['hari'] !== '' && ! isset($info['hari'][$saringan['hari']])) {
                    continue;
                }

                if ($sesi !== '' && ! isset($info['sesi'][$sesi])) {
                    continue;
                }

                if ($cari !== '' && ! str_contains(mb_strtolower($n['nama'] . ' ' . $k['nama'] . ' ' . implode(' ', $info['kode'])), $cari)) {
                    continue;
                }

                $jumlah['semua']++;

                if ($keadaan !== null) {
                    $jumlah[$keadaan]++;
                }

                if ($tanpa) {
                    $jumlah['peringkat']++;
                }

                if ($saringan['keadaan'] === 'peringkat' ? ! $tanpa : ($saringan['keadaan'] !== '' && $saringan['keadaan'] !== $keadaan)) {
                    continue;
                }

                $nomor[] = $n + ['keadaan' => $keadaan, 'tanpa_peringkat' => $tanpa];
            }

            if ($nomor !== []) {
                $hasil[] = ['nomor' => $nomor] + $k;
            }
        }

        return ['ku' => $hasil, 'jumlah' => $jumlah];
    }

    public function nomor(int $id): string
    {
        $nomor    = $this->cariNomor($id);
        $gabungan = new GabunganNomor();
        $induk    = $gabungan->gabungKe($id);
        $bisa     = GabunganNomor::bisaGabungan($nomor, $induk);
        $calonG   = $bisa ? $gabungan->calon($nomor) : [];

        return view('admin/hasil/nomor', [
            // Hasil gabungan (F17-01, K330): nomor gabungan pemilik nomor komponen ini, atau
            // calon komponen dan keadaannya bila nomor ini bisa menjadi nomor gabungan.
            'induk'    => $induk === null ? null : $this->hasil->nomor($induk),
            'gabungan' => $calonG === [] ? null : ['calon' => $calonG, 'keadaan' => $gabungan->keadaan($nomor)],
            'nomor' => $nomor,
            'babak' => $semua = $this->hasil->semuaBabak($nomor),
            // Aturan lolos yang berlaku untuk Tambah babak (F17-58, K407).
            'aturanTambah' => $this->aturanTambah($nomor, $semua),
            // Isi dialog Hapus per babak (F13-05).
            'infoHapus' => $this->hasil->infoHapus($nomor['id']),
            'calon' => count($this->hasil->calon($nomor)),
            'peringatan' => (new StatusNomor())->peringatanNomor([$nomor])[$nomor['id']] ?? null,
            'galat' => (array) (session('galat_babak') ?? []),
            'isian' => (array) (session('isian_babak') ?? []),
        ]);
    }

    /**
     * Aturan lolos dari tiap babak berpeserta ke Semi final dan Final, untuk
     * keterangan isian Menurut aturan lolos di Tambah babak (K407).
     *
     * @param array<string, mixed>       $nomor
     * @param list<array<string, mixed>> $babak `HasilLomba::semuaBabak()`
     *
     * @return list<array{asal: string, jenis: string, aturan: array<string, mixed>}>
     */
    private function aturanTambah(array $nomor, array $babak): array
    {
        $daftar = [];

        foreach ($babak as $b) {
            if ($b['hasil'] === []) {
                continue;
            }

            foreach (['Semi final', 'Final'] as $jenis) {
                $aturan = $this->hasil->aturanLolos($nomor, $b['id'], $jenis);

                if ($aturan !== null) {
                    $daftar[] = ['asal' => $b['nama'], 'jenis' => $jenis, 'aturan' => $aturan];
                }
            }
        }

        return $daftar;
    }

    public function tambahBabak(int $id): RedirectResponse
    {
        $nomor = $this->cariNomor($id);
        $isi   = (string) $this->request->getPost('isi');
        $dari  = $this->request->getPost('dari_babak');
        $lolos = trim((string) $this->request->getPost('jumlah_lolos'));
        // Jenis babak hanya Penyisihan, Semi final, atau Final; Final = babak penentu juara (K208).
        $nama  = (string) $this->request->getPost('nama');
        $final = $nama === 'Final';

        if (! in_array($nama, HasilLomba::JENIS_BABAK, true)) {
            return redirect()->to(site_url('admin/hasil/nomor/' . $id) . '#tambah-babak')
                ->with('galat_babak', ['nama' => 'Pilih jenis babak: Penyisihan, Semi final, atau Final.'])
                ->with('isian_babak', ['nama' => '', 'final' => false, 'isi' => $isi, 'dari_babak' => (string) $dari, 'jumlah_lolos' => $lolos])
                ->with('pesan_singkat', true)
                ->with('pesan_galat', 'Babak belum ditambahkan. Pilih jenis babaknya.');
        }

        $hasil = $this->hasil->tambahBabak(
            $id,
            $nama,
            $final,
            $isi,
            is_numeric($dari) ? (int) $dari : null,
            ctype_digit($lolos) ? (int) $lolos : null,
        );

        if (isset($hasil['galat'])) {
            return redirect()->to(site_url('admin/hasil/nomor/' . $id) . '#tambah-babak')
                ->with('galat_babak', $hasil['galat'])
                ->with('isian_babak', ['nama' => $nama, 'final' => $final, 'isi' => $isi, 'dari_babak' => (string) $dari, 'jumlah_lolos' => $lolos])
                ->with('pesan_singkat', true)
                ->with('pesan_galat', 'Babak belum ditambahkan. Periksa isian yang ditandai.');
        }

        return redirect()->to('admin/hasil/babak/' . $hasil['id'])
            ->with('pesan_jendela', pesan_jendela('Babak ditambahkan', [], 'sukses', 'Babak ' . HasilLomba::rapikanNama($nama) . ' untuk ' . $nomor['nama_kalimat'] . ' ditambahkan. Langkah berikutnya ada di kotak Alur isian: bagi heat dan kunci.'));
    }

    /**
     * Simpan nomor komponen hasil gabungan (F17-01, K330): `komponen[]` id nomor.
     */
    public function komponenGabungan(int $id): RedirectResponse
    {
        $nomor    = $this->cariNomor($id);
        $gabungan = new GabunganNomor();
        $kembali  = site_url('admin/hasil/nomor/' . $id) . '#gabungan';

        if (! GabunganNomor::bisaGabungan($nomor, $gabungan->gabungKe($id))) {
            return redirect()->to($kembali)->with('pesan_singkat', true)->with('pesan_galat', 'Nomor ini tidak bisa menjadi nomor gabungan. Hanya nomor individu multi-lomba yang bukan komponen nomor lain.');
        }

        $kiriman = $this->request->getPost('komponen');
        $dipilih = array_values(array_map('intval', array_filter(is_array($kiriman) ? $kiriman : [], static fn (mixed $v): bool => is_string($v) && ctype_digit($v))));
        $galat   = $gabungan->simpanKomponen($nomor, $dipilih);

        if ($galat !== null) {
            return redirect()->to($kembali)->with('pesan_singkat', true)->with('pesan_galat', $galat);
        }

        return redirect()->to($kembali)->with('pesan_jendela', pesan_jendela('Komponen tersimpan', [], 'sukses', $dipilih === []
            ? 'Tidak ada lagi nomor komponen untuk ' . $nomor['nama_kalimat'] . ' ' . $nomor['kelompok_umur'] . '. Nomor yang dilepas kembali dihitung di klasemen.'
            : count($dipilih) . ' nomor menjadi komponen ' . $nomor['nama_kalimat'] . ' ' . $nomor['kelompok_umur'] . '. Juaranya tidak lagi dihitung di klasemen; juara diambil dari nomor ini. Tekan Gabungkan hasil setelah semua komponen punya hasil.'));
    }

    /**
     * Gabungkan hasil nomor komponen ke babak Final nomor ini (F17-01, K330).
     */
    public function gabungkan(int $id): RedirectResponse
    {
        $nomor    = $this->cariNomor($id);
        $gabungan = new GabunganNomor();
        $kembali  = site_url('admin/hasil/nomor/' . $id) . '#gabungan';

        if (! GabunganNomor::bisaGabungan($nomor, $gabungan->gabungKe($id))) {
            return redirect()->to($kembali)->with('pesan_singkat', true)->with('pesan_galat', 'Nomor ini tidak bisa menjadi nomor gabungan.');
        }

        $hasil = $gabungan->gabungkan($nomor);

        if (isset($hasil['galat'])) {
            return redirect()->to($kembali)->with('pesan_singkat', true)->with('pesan_galat', $hasil['galat']);
        }

        $isi = 'Prestasi dan poin ' . $hasil['atlet'] . ' atlet ' . $nomor['nama_kalimat'] . ' ' . $nomor['kelompok_umur'] . ' sudah dihitung dari komponennya.'
            . ($hasil['belum'] === [] ? '' : ' Komponen yang belum berhasil dihitung 0 poin:');

        return redirect()->to(site_url('admin/hasil/babak/' . $hasil['babak_id']))
            ->with('pesan_jendela', pesan_jendela('Hasil digabung', $hasil['belum'], $hasil['belum'] === [] ? 'sukses' : 'peringatan', $isi, 'Peringkat belum diubah. Tekan Isi peringkat dari prestasi, periksa, simpan, lalu terbitkan.'));
    }

    public function terbitkan(int $id): RedirectResponse
    {
        $nomor = $this->cariNomor($id);
        $this->hasil->terbitkan($id, true);

        return redirect()->to('admin/hasil/nomor/' . $id)
            ->with('pesan_jendela', pesan_jendela('Hasil diterbitkan', [], 'sukses', 'Hasil ' . $nomor['nama_kalimat'] . ' ' . $nomor['kelompok_umur'] . ' terbit di halaman Hasil dan dihitung di klasemen publik.'));
    }

    public function tarik(int $id): RedirectResponse
    {
        $nomor = $this->cariNomor($id);
        $this->hasil->terbitkan($id, false);

        return redirect()->to('admin/hasil/nomor/' . $id)
            ->with('pesan_jendela', pesan_jendela('Hasil ditarik', [], 'sukses', 'Hasil ' . $nomor['nama_kalimat'] . ' ' . $nomor['kelompok_umur'] . ' ditarik dari halaman publik.'));
    }

    public function unduh(int $id, string $jenis, bool $gabungan = false, bool $satuTabel = false): ResponseInterface
    {
        $nomor = $this->cariNomor($id);

        if ($satuTabel && ! UnduhanHasil::adaSatuTabel($nomor)) {
            throw PageNotFoundException::forPageNotFound('Unduhan satu tabel hanya untuk Trilomba.');
        }

        // Satu babak saja bila dipilih (`?babak=`, F17-28, K353).
        $pilihan = $this->request->getGet('babak');
        $babak   = UnduhanHasil::pilihBabak($this->hasil->semuaBabak($nomor), $pilihan) ?? throw PageNotFoundException::forPageNotFound('Babak tidak ditemukan di nomor ini.');
        $satu    = $pilihan === null || $pilihan === '' ? null : (string) $babak[0]['nama'];
        // PDF hanya hasil terbaik, tanpa seri percobaan (`?isi=terbaik`, F17-31, K357); Excel memang tanpa percobaan.
        $terbaik = BukuHasil::pilihTerbaik($this->request->getGet('isi')) && BukuHasil::adaPercobaan($nomor);
        $unduhan = new UnduhanHasil($nomor, $babak, $gabungan, $satuTabel, $satu, $terbaik);

        if ($jenis === 'excel') {
            return $unduhan->excel()->unduh(UnduhanHasil::namaBerkas($nomor, 'xlsx', $gabungan, $satuTabel, $satu));
        }

        return $this->response
            ->setContentType('application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . UnduhanHasil::namaBerkas($nomor, 'pdf', $gabungan, $satuTabel, $satu, $terbaik) . '"')
            ->setHeader('Cache-Control', 'no-store')
            ->setBody($unduhan->pdf(KertasPdf::dariPermintaan()));
    }

    /**
     * Unduhan hanya hasil gabungan semua heat urut terbaik (F17-18, K343).
     */
    public function unduhGabungan(int $id, string $jenis): ResponseInterface
    {
        return $this->unduh($id, $jenis, true);
    }

    /**
     * Unduhan Trilomba satu tabel: prestasi dan poin tiap komponen sebaris
     * per atlet, lalu total (F17-21, K346).
     */
    public function unduhSatuTabel(int $id, string $jenis): ResponseInterface
    {
        return $this->unduh($id, $jenis, false, true);
    }

    /**
     * Flyer JPG hasil final nomor ini (F14-07, K242): satu JPG, atau ZIP bila
     * lebih dari 8 baris. Nomor yang belum terbit ditolak.
     */
    public function jpg(int $id): RedirectResponse|ResponseInterface
    {
        $this->cariNomor($id);

        try {
            return (new UnduhanFlyer())->hasil($id)->tanggapan($this->response);
        } catch (FlyerDitolak $e) {
            return redirect()->to('admin/hasil/nomor/' . $id)->with('pesan_galat', $e->getMessage());
        }
    }

    public function babak(int $id): string
    {
        $babak = $this->cariBabak($id);
        $hasil = $this->hasil->hasilBabak($id, $babak['nomor']);

        // Isian urut seri lalu lintasan seperti daftar start, bukan urut peringkat (K197).
        usort($hasil, static fn (array $a, array $b): int => [$a['seri'] ?? PHP_INT_MAX, $a['lintasan'] ?? PHP_INT_MAX, (string) $a['nomor_dada'], $a['nama']]
            <=> [$b['seri'] ?? PHP_INT_MAX, $b['lintasan'] ?? PHP_INT_MAX, (string) $b['nomor_dada'], $b['nama']]);

        // Trilomba gabungan tanpa jadwal sendiri: hari dan jam komponen terakhirnya (F17-21, K346).
        $ikutKomponen = null;

        foreach ((new JadwalPertandingan())->semua(true) as $b) {
            if ($b['id'] === $id && $b['ikut_komponen']) {
                $ikutKomponen = $b;
            }
        }

        return view('admin/hasil/babak', [
            'babak'      => $babak,
            'hasil'      => $hasil,
            'calon'      => $this->hasil->calon($babak['nomor']),
            // Dialog Hapus babak dan kotak Alur isian (F13-05).
            'infoHapus'  => $this->hasil->infoHapus($babak['nomor']['id'])[$id] ?? ['peserta' => 0, 'berhasil' => 0, 'berikut' => null],
            'galat'      => (array) (session('galat_hasil') ?? []),
            'isian'      => (array) (session('isian_hasil') ?? []),
            'galatBabak' => (array) (session('galat_ubah_babak') ?? []),
            // Kosongkan dan Isi ulang dari babak sebelumnya (F17-15, K341).
            'sebelum'      => $sebelum = $this->hasil->babakSebelum($babak),
            // Aturan lolos tiap babak asal ke jenis babak ini (F17-58, K407): id babak asal => aturan.
            'aturanIsiUlang' => array_filter(array_combine(
                array_column($sebelum, 'id'),
                array_map(fn (array $b): ?array => $this->hasil->aturanLolos($babak['nomor'], $b['id'], $babak['final'] ? 'Final' : HasilLomba::jenisBabak($babak['nama'])), $sebelum),
            )),
            'galatIsiUlang' => (array) (session('galat_isi_ulang') ?? []),
            'isianIsiUlang' => (array) (session('isian_isi_ulang') ?? []),
            // Jadwal babak (F9-07), disimpan `JadwalPertandinganController::simpanBabak()`.
            'jadwal'      => (new JadwalPertandingan())->babak($id),
            'ikutKomponen' => $ikutKomponen,
            'galatJadwal' => (array) (session('galat_jadwal_babak') ?? []),
            'isianJadwal' => (array) (session('isian_jadwal_babak') ?? []),
        ]);
    }

    /**
     * Semua hasil babak dari semua heat, urut prestasi terbaik (F17-07, K336).
     */
    public function semua(int $id): string
    {
        $this->cariBabak($id);
        $semua = SemuaHasilBabak::dari($id, $this->hasil) ?? throw PageNotFoundException::forPageNotFound('Babak tidak ditemukan.');

        return view('admin/hasil/semua', ['data' => $semua->data(), 'judul' => $semua->judul()]);
    }

    public function unduhSemua(int $id, string $jenis): ResponseInterface
    {
        $this->cariBabak($id);
        $semua = SemuaHasilBabak::dari($id, $this->hasil) ?? throw PageNotFoundException::forPageNotFound('Babak tidak ditemukan.');
        $data  = $semua->data();

        if ($jenis === 'excel') {
            return $semua->excel()->unduh(SemuaHasilBabak::namaBerkas($data, 'xlsx'));
        }

        return $this->response
            ->setContentType('application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . SemuaHasilBabak::namaBerkas($data, 'pdf') . '"')
            ->setHeader('Cache-Control', 'no-store')
            ->setBody($semua->pdf(KertasPdf::dariPermintaan()));
    }

    /**
     * Tulis peringkat gabungan dari prestasi ke babak berperingkat gabungan,
     * misalnya hasil yang diisi sebelum aturan K336.
     */
    public function terapkanGabungan(int $id): RedirectResponse
    {
        $babak = $this->cariBabak($id);
        $ubah  = $this->hasil->terapkanPeringkatGabungan($id);

        if ($ubah > 0) {
            (new RiwayatAdmin())->catat(null, RiwayatAdmin::TANPA_ID, RiwayatAdmin::ISIAN_WASIT, 'Peringkat gabungan diterapkan: ' . $babak['nomor']['nama'] . ' ' . $babak['nomor']['kelompok_umur'] . ' · ' . $babak['nama'] . ', ' . $ubah . ' baris berubah.');
        }

        return redirect()->to('admin/hasil/babak/' . $id . '/semua')
            ->with('pesan_jendela', pesan_jendela('Peringkat gabungan diterapkan', [], 'sukses', $ubah === 0 ? 'Peringkat tersimpan sudah sama dengan urutan prestasi.' : $ubah . ' peringkat diperbarui dari prestasi semua heat.'));
    }

    public function simpanHasil(int $id): RedirectResponse
    {
        $this->cariBabak($id);
        $isian = $this->request->getPost('hasil');
        $isian = is_array($isian) ? $isian : [];
        $galat = $this->hasil->simpanHasil($id, $isian);

        if ($galat !== []) {
            return redirect()->to('admin/hasil/babak/' . $id)
                ->with('galat_hasil', $galat)
                ->with('isian_hasil', $isian)
                ->with('pesan_singkat', true)
                ->with('pesan_galat', 'Hasil belum tersimpan: ' . count($galat) . ' isian belum benar. Perbaiki yang ditandai merah, lalu simpan lagi.');
        }

        $alih = redirect()->to('admin/hasil/babak/' . $id)->with('pesan_sukses', 'Hasil tersimpan apa adanya.');

        // Peringkat berbeda dari urutan prestasi (F15-27, K299): tetap tersimpan,
        // diberitahukan kecuali sudah dijawab Tetap simpan di dialog.
        if ($this->request->getPost('tetap_simpan') !== '1') {
            $babak = $this->cariBabak($id);
            $beda  = UrutPeringkat::bedaBabak($this->hasil->hasilBabak($id, $babak['nomor']), $babak['nomor']['jenis_hasil'], IsianWasit::gabungan($babak));
            $pesan = UrutPeringkat::pesan($beda);

            if ($pesan !== null) {
                $alih->with('pesan_peringatan', $pesan);
            }
        }

        return $alih;
    }

    public function peserta(int $id): RedirectResponse
    {
        $this->cariBabak($id);
        $kunci  = $this->request->getPost('peserta');
        $kunci  = is_array($kunci) ? array_values(array_filter($kunci, 'is_string')) : [];
        $jumlah = $this->hasil->aturPeserta($id, $kunci);

        return redirect()->to('admin/hasil/babak/' . $id)
            ->with('pesan_jendela', pesan_jendela('Peserta babak disimpan', [], 'sukses', 'Peserta babak tersimpan: ' . $jumlah['tambah'] . ' ditambah, ' . $jumlah['hapus'] . ' dikeluarkan.'));
    }

    /**
     * Kosongkan babak (F17-15, K341): semua peserta, prestasi, dan heat dihapus.
     */
    public function kosongkanBabak(int $id): RedirectResponse
    {
        $hasil = $this->hasil->kosongkanBabak($this->cariBabak($id)['id']);

        if ($hasil === null) {
            return redirect()->to('admin/hasil')->with('pesan_galat', 'Babak sudah tidak ada. Mungkin baru saja dihapus admin lain.');
        }

        return redirect()->to(site_url('admin/hasil/babak/' . $id) . '#peserta')
            ->with('pesan_jendela', pesan_jendela('Babak dikosongkan', [], 'sukses', 'Babak ' . $hasil['nama'] . ' ' . $hasil['nomor'] . ' dikosongkan: ' . $hasil['hasil'] . ' peserta dikeluarkan beserta prestasi dan heat-nya. Isi lagi lewat Isi ulang dari babak sebelumnya, Susun babak berikut, atau centang peserta.'));
    }

    /**
     * Isi ulang peserta babak dari peringkat teratas babak sebelumnya (F17-15, K341).
     */
    public function isiUlangBabak(int $id): RedirectResponse
    {
        $this->cariBabak($id);
        $dari  = trim((string) $this->request->getPost('dari_babak'));
        $lolos = trim((string) $this->request->getPost('jumlah_lolos'));
        // Cara lolos (F17-58, K407): `aturan` = menurut aturan lolos, selain itu peringkat teratas.
        $cara  = $this->request->getPost('cara') === 'aturan' ? 'aturan' : 'teratas';
        $hasil = $this->hasil->isiUlangBabak($id, ctype_digit($dari) ? (int) $dari : null, ctype_digit($lolos) ? (int) $lolos : null, $cara === 'aturan');

        if (isset($hasil['galat'])) {
            return redirect()->to(site_url('admin/hasil/babak/' . $id) . '#isi-ulang')
                ->with('galat_isi_ulang', $hasil['galat'])
                ->with('isian_isi_ulang', ['dari_babak' => $dari, 'jumlah_lolos' => $lolos, 'cara' => $cara])
                ->with('pesan_singkat', true)
                ->with('pesan_galat', 'Babak belum diisi ulang. ' . implode(' ', $hasil['galat']));
        }

        return redirect()->to(site_url('admin/hasil/babak/' . $id) . '#peserta')
            ->with('pesan_jendela', pesan_jendela('Babak diisi ulang', [], 'sukses', 'Babak ' . $hasil['nama'] . ' ' . $hasil['nomor'] . ' diisi ulang dari ' . $hasil['cara'] . ' ' . $hasil['asal'] . ': ' . $hasil['hapus'] . ' peserta lama dikeluarkan, ' . $hasil['isi'] . ' peserta dimasukkan. Langkah berikutnya: bagi heat dan kunci di Heat dan lintasan.'
                . ($hasil['terbit'] ? ' Hasil nomor ini sudah terbit, jadi perubahan langsung tampil untuk umum.' : '')));
    }

    public function ubahBabak(int $id): RedirectResponse
    {
        $babak = $this->cariBabak($id);
        $nama  = (string) $this->request->getPost('nama');

        // Jenis babak tetap (K208); nama bebas lama boleh dipertahankan dengan tanda Final lamanya.
        if (in_array($nama, HasilLomba::JENIS_BABAK, true)) {
            $galat = $this->hasil->ubahBabak($id, $nama, $nama === 'Final');
        } elseif ($nama === $babak['nama']) {
            $galat = [];
        } else {
            $galat = ['nama' => 'Pilih jenis babak: Penyisihan, Semi final, atau Final.'];
        }

        if ($galat !== []) {
            return redirect()->to(site_url('admin/hasil/babak/' . $id) . '#ubah-babak')
                ->with('galat_ubah_babak', $galat)
                ->with('pesan_singkat', true)
                ->with('pesan_galat', 'Babak belum diubah. ' . implode(' ', $galat));
        }

        return redirect()->to('admin/hasil/babak/' . $id)->with('pesan_jendela', pesan_jendela('Babak diubah', [], 'sukses', 'Babak diubah.'));
    }

    /**
     * ACC panitia hasil babak untuk videotron, atau batalkan (`acc` = 1 atau 0,
     * F17-42, K368). Hasilnya tayang di videotron walau nomornya belum terbit;
     * halaman Hasil dan klasemen publik tetap menunggu Terbitkan.
     */
    public function accPanitia(int $id): RedirectResponse
    {
        $babak = $this->cariBabak($id);
        $acc   = $this->request->getPost('acc') === '1';
        $this->hasil->accPanitia($id, $acc);
        $nama = $babak['nama'] . ' ' . $babak['nomor']['nama'] . ' ' . $babak['nomor']['kelompok_umur'];

        return redirect()->to('admin/hasil/nomor/' . $babak['nomor']['id'] . '#babak-' . $id)
            ->with('pesan_jendela', $acc
                ? pesan_jendela('Hasil di-ACC panitia', [], 'sukses', 'Hasil ' . $nama . ' tayang di videotron dan bertanda ACC panitia di daftar videotron. Halaman Hasil publik tetap menunggu Terbitkan.')
                : pesan_jendela('ACC dibatalkan', [], 'sukses', 'Hasil ' . $nama . ' tidak lagi tayang di videotron sampai di-ACC lagi atau nomornya terbit.'));
    }

    public function hapusBabak(int $id): RedirectResponse
    {
        $babak = $this->cariBabak($id);
        $info  = $this->hasil->infoHapus($babak['nomor']['id'])[$id] ?? ['peserta' => 0, 'berhasil' => 0, 'berikut' => null];

        // Babak yang sudah punya hasil: kata HAPUS harus diketik (K396 butir 3).
        if (HasilLomba::perluKetikHapus($info) && ! HasilLomba::ketikHapusSah($this->request->getPost('ketik_konfirmasi'))) {
            return redirect()->to('admin/hasil/babak/' . $id)->with('pesan_galat', 'Babak ' . $babak['nama'] . ' belum dihapus. Babak ini sudah punya ' . $info['berhasil']
                . ' hasil, jadi ketik ' . HasilLomba::KATA_HAPUS . ' di kotak konfirmasi untuk menghapusnya.');
        }

        $hapus = $this->hasil->hapusBabak($id);
        $ke    = 'admin/hasil/nomor/' . $babak['nomor']['id'];

        if ($hapus === null) {
            return redirect()->to($ke)->with('pesan_galat', 'Babak ' . $babak['nama'] . ' sudah tidak ada. Mungkin baru saja dihapus admin lain.');
        }

        return redirect()->to($ke)->with('pesan_jendela', pesan_jendela('Babak dihapus', [], 'sukses', 'Babak ' . $hapus['nama'] . ' beserta ' . $hapus['hasil'] . ' hasil dihapus dan dicatat di Riwayat.'
            . ($hapus['terbit'] ? ' Hasil nomor ini masih terbit di halaman publik, kini tanpa babak itu.' : '')));
    }

    /**
     * Unduh Buku Hasil (F15-15): semua hari atau `?hari=Y-m-d`, `?kertas=`,
     * `?isi=terbaik` tanpa seri percobaan (F17-31).
     */
    public function buku(): ResponseInterface
    {
        $hari = $this->request->getGet('hari');
        $hari = $hari === null || $hari === '' ? null : $hari;

        if ($hari !== null && (! is_string($hari) || preg_match('/^\d{4}-\d{2}-\d{2}$/D', $hari) !== 1)) {
            throw PageNotFoundException::forPageNotFound('Hari tidak dikenal.');
        }

        $data    = (new BukuHasil())->data($hari);
        $terbaik = BukuHasil::pilihTerbaik($this->request->getGet('isi'));
        // Final saja, gabungan saja, 8 besar, Juara 1–3, tanpa tanda lolos (`?tahap=&heat=&baris=&lolos=`, F17-35).
        $tampilan = TampilanHasil::dariPermintaan();

        if ($data['event'] === []) {
            throw PageNotFoundException::forPageNotFound($hari === null ? 'Belum ada babak lomba.' : 'Belum ada babak lomba di tanggal ini.');
        }

        perpanjang_batas_waktu(self::BATAS_WAKTU_BUKU);

        return $this->response
            ->setContentType('application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . BukuHasil::namaBerkas($hari, $terbaik, $tampilan) . '"')
            ->setHeader('Cache-Control', 'no-store')
            // Hanya hasil terbaik (`?isi=terbaik`, F17-31, K357) dan pilihan tampilan (F17-35, K361).
            ->setBody(BukuHasil::pdfTersimpan($tampilan->terapkan($terbaik ? BukuHasil::hanyaTerbaik($data) : $data), KertasPdf::dariPermintaan(), $hari, false, $terbaik, $tampilan));
    }

    /**
     * @return array<string, mixed>
     */
    private function cariNomor(int $id): array
    {
        return $this->hasil->nomor($id) ?? throw PageNotFoundException::forPageNotFound('Nomor lomba tidak ditemukan.');
    }

    /**
     * @return array{id: int, nama: string, final: bool, urutan: int, nomor: array<string, mixed>}
     */
    private function cariBabak(int $id): array
    {
        return $this->hasil->babak($id) ?? throw PageNotFoundException::forPageNotFound('Babak tidak ditemukan.');
    }
}
