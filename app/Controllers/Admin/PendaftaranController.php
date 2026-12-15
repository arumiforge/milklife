<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\AtletDitolak;
use App\Libraries\Jenjang;
use App\Models\PendaftaranModel;
use App\Models\UsulanNamaSekolahModel;
use App\Libraries\Panel\DataPanelPendaftaran;
use App\Libraries\Panel\EksporExcel;
use App\Libraries\Panel\EksporPdf;
use App\Libraries\Panel\GantiAtlet;
use App\Libraries\Panel\GabungPendaftaran;
use App\Libraries\Panel\AsalRincian;
use App\Libraries\Panel\HapusPendaftaran;
use App\Libraries\Panel\KirimanUbah;
use App\Libraries\Panel\PendaftaranDipakaiLomba;
use App\Libraries\Panel\RiwayatAdmin;
use App\Libraries\Panel\StatusPembayaran;
use App\Libraries\Panel\TimTanpaPembayar;
use App\Libraries\Panel\TolakAtlet;
use App\Libraries\Panel\UbahPendaftaran;
use App\Libraries\Pendaftaran\DataIndukPendaftaran;
use App\Libraries\Pendaftaran\Kabupaten;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\DownloadResponse;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Pendaftaran di panel admin: `admin/pendaftaran` (F6-02; rancangan 9).
 *
 * - `index`, `data`, `excel`: tabel semua pendaftaran (JSON untuk
 *   DataTables, Excel dengan saringan yang sama), lewat `DataPanelPendaftaran`.
 * - `rincian`: satu pendaftaran lengkap; `foto`: foto penanggung jawab, hanya
 *   untuk admin (rute dijaga filter admin).
 * - `lunas`, `menunggu`: status pembayaran dan nomor dada (`StatusPembayaran`).
 * - `hapus`: pendaftaran beserta berkasnya (`HapusPendaftaran`).
 * - `ekspor`: alamat lama tombol "Backup data" (K76), sekarang mengarah ke
 *   Pengaturan > Cadangan (F11-11, K174).
 * - `massal`: lunas, menunggu, atau hapus untuk pendaftaran yang dicentang di
 *   daftar (K76), satu per satu dengan aturan yang sama.
 * - Pendaftaran Lunas yang sudah dipakai lomba tidak bisa dihapus atau
 *   dikembalikan ke Menunggu (K396, `PendaftaranDipakaiLomba`); rincian
 *   mematikan kedua tombolnya dengan alasan satu baris.
 *
 * - Riwayat tindakan admin semua pendaftaran ada di `RiwayatController`
 *   (menu Riwayat, F12-07).
 *
 * `ubah` dan `perbarui` ditambahkan F6-04. Rincian, hapus, dan perbarui
 * menyebut tim tanpa pembayar (K68, `TimTanpaPembayar`).
 */
class PendaftaranController extends BaseController
{
    private const ALAMAT = 'admin/pendaftaran';

    /**
     * Paling banyak pendaftaran per tindakan massal (sama dengan baris per halaman terbesar).
     */
    public const MASSAL_MAKSIMAL = 100;

    private const PESAN_SIBUK = 'Data sedang dipakai admin lain pada saat yang sama. Tunggu beberapa detik, lalu coba lagi.';

    public function index(): string
    {
        return view('admin/pendaftaran/index', [
            'jenjang'   => Jenjang::semua(),
            'kabupaten' => Kabupaten::semua(),
        ]);
    }

    public function data(): ResponseInterface
    {
        $data = new DataPanelPendaftaran();

        return $this->response->setJSON($data->tabel()->jawab($data->pembuat(), $this->request->getGet()));
    }

    public function excel(): DownloadResponse
    {
        return self::lembarExcel($this->request->getGet())->unduh('Pendaftaran_' . date('Ymd_His') . '.xlsx');
    }

    /**
     * PDF daftar pendaftaran dengan saringan, pencarian, dan urutan yang sama
     * dengan Excel (F12-08); tanggal berformat `02/11/2026 10.22` seperti
     * Excel-nya (`EksporPdf`, K413).
     */
    public function pdf(): ResponseInterface
    {
        $masukan = $this->request->getGet();
        $excel   = self::lembarExcel($masukan);

        $keterangan = EksporPdf::teksSaringan((new DataPanelPendaftaran())->tabel()->parameter($masukan), [
            'status'    => ['Status', ['lunas' => 'Lunas', 'menunggu' => 'Menunggu']],
            'bukti'     => ['Bukti bayar', ['baru' => 'baru belum diperiksa', 'ada' => 'sudah ada']],
            'jenis'     => ['Jenis pendaftaran', DataPanelPendaftaran::JENIS],
            'jenjang'   => ['Jenjang', Jenjang::semua()],
            'kabupaten' => ['Kabupaten/kota', null],
        ]);

        return EksporPdf::dariExcel($excel, 'Daftar Pendaftaran', $keterangan)->unduh('Pendaftaran_' . date('Ymd_His'));
    }

    /**
     * Lembar Excel pendaftaran dengan saringan tabel; dipakai juga rekap gabungan (K85).
     *
     * @param array<string, mixed> $saringan
     */
    public static function lembarExcel(array $saringan = []): EksporExcel
    {
        $data = new DataPanelPendaftaran();

        return (new EksporExcel('Pendaftaran', DataPanelPendaftaran::KOLOM_EXCEL))
            ->tambahBaris($data->tabel()->semuaBaris($data->pembuat(), $saringan));
    }

    /**
     * Alamat lama tombol "Backup data" (K76): cadangan sekarang di
     * Pengaturan > Cadangan (F11-11, K174).
     */
    public function ekspor(): ResponseInterface
    {
        return redirect()->to('admin/pengaturan/cadangan');
    }

    public function rincian(int $id): string
    {
        $pendaftaran = (new DataPanelPendaftaran())->rincian($id);

        if ($pendaftaran === null) {
            throw PageNotFoundException::forPageNotFound('Pendaftaran tidak ditemukan. Mungkin sudah dihapus.');
        }

        $tim       = new TimTanpaPembayar();
        $kecocokan = array_column((new TolakAtlet())->formulir($id)['atlet'] ?? [], null, 'id');

        return view('admin/pendaftaran/rincian', [
            'p'                => $pendaftaran,
            // Asal halaman untuk jejak navigasi dan menu aktif (K117).
            'asal'             => AsalRincian::catat($id, $this->request->getGet('dari')),
            // K116: kelompok umur yang tidak cocok lagi dengan pengaturan, dan atlet yang sudah ditolak.
            'kecocokan'        => $kecocokan,
            'atletDitolak'     => (new AtletDitolak())->untukPendaftaran([$id], semua: true)[$id] ?? [],
            // F11-01: atlet yang diganti admin di pendaftaran Lunas.
            'atletDiganti'     => (new GantiAtlet())->riwayat($id),
            'timTanpaPembayar' => $tim->untukPendaftaran($id),
            'kalimatTimHapus'  => TimTanpaPembayar::kalimatDitinggalkan($tim->ditinggalkan($id)),
            // Usulan nama sekolah dari pendaftaran ini yang belum diputuskan (K99).
            'usulanNama'       => model(UsulanNamaSekolahModel::class)
                ->where('pendaftaran_id', $id)->where('status', UsulanNamaSekolahModel::MENUNGGU)->first(),
            // Riwayat tindakan admin (F8-01).
            'riwayat'          => (new RiwayatAdmin())->untukPendaftaran($id),
            // K396: alasan tombol Kembalikan ke Menunggu dan Hapus dimatikan; kosong bila boleh.
            'alasanDipakai'    => $pendaftaran['status'] === 'lunas'
                ? PendaftaranDipakaiLomba::alasan((new PendaftaranDipakaiLomba())->periksa($id)) : '',
        ]);
    }

    /**
     * Foto penanggung jawab. Hanya untuk admin; `AdminFilter` melarang
     * penyimpanan di tembolok.
     */
    public function foto(int $id, int $penanggungJawabId): ResponseInterface
    {
        $jalur = (new DataPanelPendaftaran())->jalurFoto($id, $penanggungJawabId);

        if ($jalur === null) {
            throw PageNotFoundException::forPageNotFound('Foto ofisial tidak ditemukan.');
        }

        return $this->response
            ->setContentType('image/jpeg')
            ->setHeader('Content-Disposition', 'inline; filename="penanggung-jawab-' . $penanggungJawabId . '.jpg"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody((string) file_get_contents($jalur));
    }

    public function lunas(int $id): RedirectResponse
    {
        $alamat = self::ALAMAT . '/' . $id;

        try {
            $hasil = (new StatusPembayaran())->tandaiLunas($id);
        } catch (DatabaseException $e) {
            log_message('error', 'Tandai Lunas pendaftaran {id} gagal: {pesan}', ['id' => $id, 'pesan' => $e->getMessage()]);

            return redirect()->to($alamat)->with('pesan_galat', 'Pendaftaran belum ditandai Lunas. ' . self::PESAN_SIBUK);
        }

        if (! $hasil['berhasil']) {
            return redirect()->to($alamat)->with('pesan_galat', (string) $hasil['pesan']);
        }

        $jumlah = count($hasil['nomor']);
        $pesan  = 'Pendaftaran ditandai Lunas. ' . ($jumlah > 0
            ? $jumlah . ' atlet mendapat nomor atlet (BIB) baru.'
            : 'Semua atlet sudah punya nomor atlet (BIB).');

        // K109: pendaftaran ini mungkin sudah pindah ke pendaftaran gabungan.
        if ($hasil['gabung'] !== null) {
            $pesan .= ' ' . GabungPendaftaran::kalimat($hasil['gabung']);
            $alamat = self::ALAMAT . '/' . $hasil['gabung']['tujuan']['id'];
        }

        return redirect()->to($alamat)->with('pesan_jendela', pesan_jendela('Pendaftaran ditandai Lunas', [], 'sukses', $pesan));
    }

    public function menunggu(int $id): RedirectResponse
    {
        $alamat = self::ALAMAT . '/' . $id;

        try {
            $hasil = (new StatusPembayaran())->kembaliMenunggu($id);
        } catch (DatabaseException $e) {
            log_message('error', 'Kembali ke Menunggu pendaftaran {id} gagal: {pesan}', ['id' => $id, 'pesan' => $e->getMessage()]);

            return redirect()->to($alamat)->with('pesan_galat', 'Status belum diubah. ' . self::PESAN_SIBUK);
        }

        if (! $hasil['berhasil']) {
            return redirect()->to($alamat)->with('pesan_galat', (string) $hasil['pesan']);
        }

        return redirect()->to($alamat)->with('pesan_jendela', pesan_jendela('Status pembayaran dikembalikan', [], 'sukses', 'Status kembali menjadi Menunggu Konfirmasi Pembayaran. Nomor atlet (BIB) tetap.'));
    }

    public function hapus(int $id): RedirectResponse
    {
        try {
            $tinggal = (new TimTanpaPembayar())->ditinggalkan($id);
            $hasil   = (new HapusPendaftaran())->hapus($id);
        } catch (DatabaseException $e) {
            log_message('error', 'Hapus pendaftaran {id} gagal: {pesan}', ['id' => $id, 'pesan' => $e->getMessage()]);

            return redirect()->to(self::ALAMAT . '/' . $id)->with('pesan_galat', 'Pendaftaran belum dihapus. ' . self::PESAN_SIBUK);
        }

        if ($hasil === null) {
            return redirect()->to(self::ALAMAT)->with('pesan_galat', 'Pendaftaran ini tidak ditemukan. Mungkin sudah dihapus.');
        }

        // K396: pendaftaran Lunas yang sudah dipakai lomba.
        if (isset($hasil['ditolak'])) {
            return redirect()->to(self::ALAMAT . '/' . $id)->with('pesan_galat', $hasil['ditolak']);
        }

        return redirect()->to(self::ALAMAT)->with('pesan_jendela', pesan_jendela('Pendaftaran dihapus', [], 'sukses', 'Pendaftaran ' . $hasil['id_pendaftaran'] . ' (' . $hasil['nama_sekolah'] . ') sudah dihapus beserta '
            . $hasil['jumlah_atlet'] . ' atlet. NISN atletnya bisa didaftarkan lagi.'
            . ($tinggal === [] ? '' : ' ' . TimTanpaPembayar::kalimatSesudah($tinggal))));
    }

    /**
     * Tindakan untuk pendaftaran yang dicentang di daftar (K76): `lunas`,
     * `menunggu`, atau `hapus`. Tiap pendaftaran diproses sendiri dengan aturan
     * yang sama seperti tombol di rinciannya; yang gagal disebut dengan ID-nya,
     * yang lain tetap diproses.
     */
    public function massal(): RedirectResponse
    {
        $tindakan = (string) $this->request->getPost('tindakan');
        $id       = array_values(array_unique(array_filter(
            array_map('intval', (array) ($this->request->getPost('id') ?? [])),
            static fn (int $id): bool => $id > 0,
        )));

        if (! in_array($tindakan, ['lunas', 'menunggu', 'hapus'], true)) {
            return redirect()->to(self::ALAMAT)->with('pesan_galat', 'Tindakan tidak dikenal. Pilih Tandai Lunas, Kembalikan ke Menunggu, atau Hapus.');
        }

        if ($id === []) {
            return redirect()->to(self::ALAMAT)->with('pesan_galat', 'Belum ada pendaftaran yang dicentang. Centang pendaftarannya dulu, lalu pilih tindakan.');
        }

        if (count($id) > self::MASSAL_MAKSIMAL) {
            return redirect()->to(self::ALAMAT)->with('pesan_galat', 'Paling banyak ' . self::MASSAL_MAKSIMAL . ' pendaftaran sekaligus. Kurangi centangnya, lalu coba lagi.');
        }

        $kode = array_column(model(PendaftaranModel::class)->select('id, id_pendaftaran')->whereIn('id', $id)->findAll(), 'id_pendaftaran', 'id');

        $status   = new StatusPembayaran();
        $berhasil = 0;
        $nomor    = 0;
        $gagal    = [];
        $tinggal  = [];
        $gabung   = [];
        $dipakai  = false;

        foreach ($id as $satu) {
            if (! isset($kode[$satu])) {
                $gagal[] = 'satu pendaftaran tidak ditemukan (mungkin sudah dihapus)';

                continue;
            }

            try {
                if ($tindakan === 'hapus') {
                    $tim   = (new TimTanpaPembayar())->ditinggalkan($satu);
                    $hasil = (new HapusPendaftaran())->hapus($satu, true);

                    if ($hasil === null) {
                        $gagal[] = $kode[$satu] . ': tidak ditemukan';

                        continue;
                    }

                    if (isset($hasil['dipakai'])) {
                        $gagal[] = $kode[$satu] . ': ' . PendaftaranDipakaiLomba::pesanMassal($hasil['dipakai']);
                        $dipakai = true;

                        continue;
                    }

                    $tinggal = array_merge($tinggal, $tim);
                    $berhasil++;

                    continue;
                }

                $hasil = $tindakan === 'lunas' ? $status->tandaiLunas($satu, true) : $status->kembaliMenunggu($satu, true);
            } catch (DatabaseException $e) {
                log_message('error', 'Tindakan massal {tindakan} pendaftaran {id} gagal: {pesan}', ['tindakan' => $tindakan, 'id' => $satu, 'pesan' => $e->getMessage()]);
                $gagal[] = $kode[$satu] . ': data sedang dipakai, coba lagi';

                continue;
            }

            if (! $hasil['berhasil']) {
                if (isset($hasil['dipakai'])) {
                    $gagal[] = $kode[$satu] . ': ' . PendaftaranDipakaiLomba::pesanMassal($hasil['dipakai']);
                    $dipakai = true;

                    continue;
                }

                $gagal[] = $kode[$satu] . ': ' . rtrim((string) $hasil['pesan'], '.');

                continue;
            }

            $berhasil++;
            $nomor += count($hasil['nomor'] ?? []);

            if (($hasil['gabung'] ?? null) !== null) {
                $gabung[] = GabungPendaftaran::kalimat($hasil['gabung']);
            }
        }

        $pesan = match ($tindakan) {
            'lunas'    => $berhasil . ' pendaftaran ditandai Lunas.' . ($nomor > 0 ? ' ' . $nomor . ' atlet mendapat nomor atlet (BIB) baru.' : '')
                . ($gabung === [] ? '' : ' ' . implode(' ', $gabung)),
            'menunggu' => $berhasil . ' pendaftaran kembali menjadi Menunggu Konfirmasi Pembayaran. Nomor atlet (BIB) tetap.',
            default    => $berhasil . ' pendaftaran dihapus beserta atlet dan berkasnya. NISN atletnya bisa didaftarkan lagi.'
                . ($tinggal === [] ? '' : ' ' . TimTanpaPembayar::kalimatSesudah($tinggal)),
        };

        $alihkan = redirect()->to(self::ALAMAT);
        $judul   = ['lunas' => 'Pendaftaran ditandai Lunas', 'menunggu' => 'Status pembayaran dikembalikan'][$tindakan] ?? 'Pendaftaran dihapus';

        // K396: saran untuk pendaftaran yang sudah dipakai lomba, sekali saja.
        $saran = $dipakai ? ' ' . PendaftaranDipakaiLomba::SARAN : '';

        // Tindakan massal: satu jendela berisi yang berhasil dan yang tidak diubah (K322).
        if ($berhasil > 0) {
            $alihkan->with('pesan_jendela', pesan_jendela(
                $judul,
                $gagal,
                $gagal === [] ? 'sukses' : 'peringatan',
                $pesan . ($gagal === [] ? '' : ' ' . count($gagal) . ' pendaftaran tidak diubah:'),
                ltrim($saran),
            ));
        }

        if ($gagal !== [] && $berhasil === 0) {
            $alihkan->with('pesan_galat', count($gagal) . ' pendaftaran tidak diubah: ' . implode('; ', $gagal) . '.' . $saran);
        }

        return $alihkan;
    }

    /**
     * Formulir ubah pendaftaran (F6-04), atau formulir yang ditampilkan ulang
     * dengan galat dari `perbarui()`.
     *
     * @param array<string, mixed>|null                  $kiriman Isian yang ditampilkan ulang.
     * @param list<array{jalur: string, pesan: string}> $galat
     */
    public function ubah(int $id, ?array $kiriman = null, array $galat = []): string
    {
        $ubah  = new UbahPendaftaran();
        $isian = $ubah->isian($id, $kiriman);

        if ($isian === null) {
            throw PageNotFoundException::forPageNotFound('Pendaftaran tidak ditemukan. Mungkin sudah dihapus.');
        }

        return view('admin/pendaftaran/ubah', [
            'isian'       => $isian,
            'induk'       => (new DataIndukPendaftaran())->untukWizard(),
            'nonaktif'    => $ubah->nonaktifTerpakai($id),
            'galat'       => $galat,
            // Mode baru hanya untuk formulir pendaftaran susulan (F14-18).
            'susulanBaru' => false,
        ]);
    }

    /**
     * Simpan perubahan pendaftaran (F6-04; `UbahPendaftaran`).
     *
     * Dengan `pratinjau=1` (dikirim `aset/js/admin-ubah-pendaftaran.js`
     * sebelum jendela konfirmasi) tidak ada yang ditulis: jawabannya JSON
     * berisi galat atau kalimat konfirmasi (K32, K59) dan token CSRF baru.
     * Kiriman dengan `versi` yang tertinggal (pendaftaran sudah berubah sejak
     * halaman dibuka, F15-06) ditolak di keduanya dengan galat biasa.
     *
     * Skrip mengirim pratinjau dan simpan sebagai badan JSON (F15-07,
     * `KirimanUbah`). Simpan JSON yang berhasil menjawab `{alamat}` dan pesan
     * kilat disimpan di sesi; yang gagal menjawab `{galat, csrf}` (422) supaya
     * skrip menampilkannya tanpa memuat ulang halaman. Kiriman formulir biasa
     * (masa peralihan): berhasil dialihkan ke rincian dengan pesan kilat, galat
     * menampilkan ulang formulir.
     */
    public function perbarui(int $id): RedirectResponse|ResponseInterface|string
    {
        $json = KirimanUbah::json($this->request);
        $post = KirimanUbah::baca($this->request);

        if ($post === null) {
            return $this->jawabJson(400, ['status' => 'tidak_sah', 'pesan' => KirimanUbah::PESAN_TIDAK_TERBACA]);
        }

        $pratinjau = ($post['pratinjau'] ?? '') === '1';
        $kiriman   = [
            'sekolah'          => is_array($post['sekolah'] ?? null) ? $post['sekolah'] : [],
            'penanggung_jawab' => is_array($post['penanggung_jawab'] ?? null) ? $post['penanggung_jawab'] : [],
            'atlet'            => is_array($post['atlet'] ?? null) ? $post['atlet'] : [],
            UbahPendaftaran::KUNCI_BEBANKAN => is_array($post[UbahPendaftaran::KUNCI_BEBANKAN] ?? null) ? $post[UbahPendaftaran::KUNCI_BEBANKAN] : [],
            // F15-05: kartu tersimpan yang ditekan Hapus.
            UbahPendaftaran::KUNCI_HAPUS_ATLET => is_array($post[UbahPendaftaran::KUNCI_HAPUS_ATLET] ?? null) ? $post[UbahPendaftaran::KUNCI_HAPUS_ATLET] : [],
            UbahPendaftaran::KUNCI_HAPUS_PJ    => is_array($post[UbahPendaftaran::KUNCI_HAPUS_PJ] ?? null) ? $post[UbahPendaftaran::KUNCI_HAPUS_PJ] : [],
            // F15-06: penjaga versi; selalu dikirim, kosong pun, supaya tab lama tanpa versi ikut ditolak.
            UbahPendaftaran::KUNCI_VERSI => is_string($post[UbahPendaftaran::KUNCI_VERSI] ?? null) ? $post[UbahPendaftaran::KUNCI_VERSI] : '',
        ];
        $ubah = new UbahPendaftaran();

        try {
            $hasil = $pratinjau
                ? $ubah->periksa($id, $kiriman)
                : $ubah->simpan($id, $kiriman, ($post['setuju_menunggu'] ?? '') === '1');
        } catch (DatabaseException $e) {
            log_message('error', 'Ubah pendaftaran {id} gagal: {pesan}', ['id' => $id, 'pesan' => $e->getMessage()]);

            $hasil = ['galat' => [['jalur' => 'simpan', 'pesan' => 'Perubahan belum disimpan. ' . self::PESAN_SIBUK]]];
        }

        if ($hasil === null) {
            return $pratinjau || $json
                ? $this->jawabJson(404, ['galat' => [['jalur' => 'simpan', 'pesan' => 'Pendaftaran ini tidak ditemukan. Mungkin sudah dihapus.']], 'csrf' => csrf_hash()])
                : redirect()->to(self::ALAMAT)->with('pesan_galat', 'Pendaftaran ini tidak ditemukan. Mungkin sudah dihapus.');
        }

        $idPendaftaran = (string) ($hasil['id_pendaftaran'] ?? '');

        if ($pratinjau) {
            return $this->jawabJson(200, [
                'galat'            => $hasil['galat'],
                'kembali_menunggu' => $hasil['kembali_menunggu'] ?? false,
                'total_lama'       => $hasil['total_lama'] ?? null,
                'total'            => $hasil['total'] ?? null,
                'judul'            => match (true) {
                    $hasil['kembali_menunggu'] ?? false   => 'Status akan kembali ke Menunggu',
                    ($hasil['tim_ditinggalkan'] ?? []) !== [] => 'Regu akan kehilangan pembayar',
                    default                                 => 'Simpan perubahan?',
                },
                'kalimat'          => $hasil['galat'] === [] ? UbahPendaftaran::kalimatKonfirmasi($hasil) : null,
                'csrf'             => csrf_hash(),
            ]);
        }

        if ($hasil['galat'] !== []) {
            return $json
                ? $this->jawabJson(422, ['galat' => $hasil['galat'], 'csrf' => csrf_hash()])
                : $this->ubah($id, $kiriman, $hasil['galat']);
        }

        $pesan = 'Perubahan pendaftaran ' . $idPendaftaran . ' tersimpan. Total sekarang ' . rupiah($hasil['total']) . '.';

        if ($hasil['kembali_menunggu']) {
            $pesan .= ' Status kembali menjadi Menunggu Konfirmasi Pembayaran. Tandai Lunas lagi setelah selisihnya diurus.';
        }

        if ($hasil['nomor_dada'] !== []) {
            $pesan .= ' ' . count($hasil['nomor_dada']) . ' atlet baru mendapat nomor atlet (BIB).';
        }

        if ($hasil['tim_dibebankan'] !== []) {
            $pesan .= ' Biaya ' . count($hasil['tim_dibebankan']) . ' regu tanpa pembayar kini dibebankan ke pendaftaran ini.';
        }

        if ($hasil['tim_ditinggalkan'] !== []) {
            $pesan .= ' ' . TimTanpaPembayar::kalimatSesudah($hasil['tim_ditinggalkan']);
        }

        // K109: pendaftaran ini mungkin sudah pindah ke pendaftaran gabungan.
        if (($hasil['gabung'] ?? null) !== null) {
            $pesan .= ' ' . GabungPendaftaran::kalimat($hasil['gabung']);
            $id = $hasil['gabung']['tujuan']['id'];
        }

        if ($json) {
            session()->setFlashdata('pesan_jendela', pesan_jendela('Perubahan pendaftaran disimpan', [], 'sukses', $pesan));

            return $this->jawabJson(200, ['alamat' => site_url(self::ALAMAT . '/' . $id)]);
        }

        return redirect()->to(self::ALAMAT . '/' . $id)->with('pesan_jendela', pesan_jendela('Perubahan pendaftaran disimpan', [], 'sukses', $pesan));
    }

    /**
     * Jawaban JSON halaman ubah yang tidak boleh disimpan tembolok.
     *
     * @param array<string, mixed> $isi
     */
    private function jawabJson(int $status, array $isi): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setHeader('Cache-Control', 'no-store')->setJSON($isi);
    }
}
