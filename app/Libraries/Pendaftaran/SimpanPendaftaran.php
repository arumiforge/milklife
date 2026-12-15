<?php

namespace App\Libraries\Pendaftaran;

use App\Libraries\BuktiPendaftaran;
use App\Libraries\DataPendaftaran;
use App\Libraries\Jenjang;
use App\Libraries\Panel\BerkasBuktiBayar;
use App\Libraries\Panel\RiwayatAdmin;
use App\Libraries\Panel\StatusPembayaran;
use App\Libraries\Panel\UsulanNamaSekolah;
use App\Models\BuktiBayarModel;
use App\Models\AtletModel;
use App\Models\AtletNomorModel;
use App\Models\PenanggungJawabModel;
use App\Models\PendaftaranBereguModel;
use App\Models\PendaftaranModel;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\I18n\Time;
use RuntimeException;
use Throwable;

/**
 * Satu-satunya jalan menulis pendaftaran baru (rencana Tahap 4, "Penyimpanan").
 *
 * 1. Kunci bernama MySQL per NPSN, supaya dua kiriman bersamaan dari sekolah
 *    yang sama tidak sama-sama membuat regu yang sama atau melewati
 *    kuota (6.6, K51).
 * 2. Data yang sudah ada dibaca ulang dan seluruh kiriman diperiksa
 *    (`PemeriksaPendaftaran`).
 * 3. Bukti transfer wajib (K90): `bukti_bayar` berupa data URL gambar. Tanpa
 *    bukti, pendaftaran tidak masuk sistem (galat langkah 5).
 * 4. Foto penanggung jawab dan bukti transfer disimpan di luar `public/`.
 * 5. Satu transaksi: pendaftaran (status menunggu), ID
 *    pendaftaran dari nomor baris (6.8), penanggung jawab, atlet, nomor atlet
 *    (biaya individu disalin; regu dan peran untuk beregu), regu beregu,
 *    inti lama yang diturunkan menjadi cadangan (K105), dan baris bukti bayar.
 * 6. Bila gagal, transaksi dibatalkan dan foto serta bukti dihapus. NISN yang ternyata
 *    terdaftar pada saat yang sama ditolak kunci unik basis data dan
 *    dilaporkan sebagai galat NISN biasa.
 *
 * Kirim ulang (K118, B2): wizard mengirim `kunci_kirim` acak yang sama untuk
 * satu isian sampai tersimpan. Bila kunci itu sudah dipakai pendaftaran yang
 * tersimpan, tidak ada yang ditulis; hasilnya pendaftaran yang sudah ada
 * (`ulang` bernilai `true`) dengan rincian yang dibaca dari basis data.
 * Kunci diperiksa sebelum kunci NPSN, lagi di dalamnya, dan sekali lagi bila
 * penulisan gagal (dua kiriman bersamaan tanpa NPSN ditahan kunci unik
 * `pendaftaran.kunci_kirim`).
 *
 * Pemeriksaan buka-tutup pendaftaran (6.1) dilakukan pengendali sebelum
 * memanggil kelas ini.
 *
 * Pendaftaran susulan buatan admin (F14-18, K258) lewat `simpanSusulan()`:
 * pemeriksaan dan penulisan sama, kecuali tanpa bukti transfer, tanpa
 * konfirmasi regu susulan (K57, seperti Ubah admin), semua biaya 0
 * (`BiayaPendaftaran::tanpaBiaya()`), status langsung Lunas dengan
 * `susulan` = 1 dan `dibuat_oleh`, nomor atlet dibagikan di transaksi yang
 * sama tanpa BIB cadangan (`StatusPembayaran::beriNomorDada()`), dan
 * Riwayat admin mencatat `RiwayatAdmin::SUSULAN`. Bila awalan nomor atlet
 * penuh, tidak ada yang disimpan. Tidak pernah digabung dengan pendaftaran
 * lain ber-NPSN sama (K109 tidak berlaku).
 *
 *     $hasil = (new SimpanPendaftaran())->simpan($kiriman);
 *
 *     $hasil['galat'];        // list galat seperti PemeriksaPendaftaran, [] bila tersimpan
 *     $hasil['pendaftaran'];  // ['id' => 1, 'id_pendaftaran' => 'MAC2A0000126'] atau null
 *     $hasil['rincian'];      // rincian biaya (PemeriksaPendaftaran) atau null
 *     $hasil['ulang'];        // true bila kunci_kirim sudah pernah tersimpan
 */
final class SimpanPendaftaran
{
    /**
     * Lama menunggu kunci per NPSN, dalam detik.
     */
    public const TUNGGU_KUNCI = 10;

    /**
     * Bentuk `kunci_kirim` yang diterima; selain itu kiriman diperlakukan
     * tanpa kunci (halaman wizard lama).
     */
    public const POLA_KUNCI_KIRIM = '/^[A-Za-z0-9_-]{16,64}$/D';

    public const PESAN_TANPA_BUKTI = 'Bukti transfer belum dipilih. Transfer dulu sejumlah total pembayaran, lalu pilih foto atau tangkapan layar bukti transfer (JPG, PNG, atau WEBP).';

    private BaseConnection $db;

    private DataIndukPendaftaran $data;

    private FotoPenanggungJawab $foto;

    public function __construct(?BaseConnection $db = null, ?DataIndukPendaftaran $data = null, ?FotoPenanggungJawab $foto = null)
    {
        $this->db   = $db ?? db_connect();
        $this->data = $data ?? new DataIndukPendaftaran();
        $this->foto = $foto ?? new FotoPenanggungJawab();
    }

    /**
     * @param array<string, mixed> $kiriman Lihat `PemeriksaPendaftaran`.
     * @param string|null          $hariIni `Y-m-d`; bawaan hari ini (zona waktu aplikasi).
     *
     * @return array{galat: list<array{langkah: int, jalur: string, pesan: string}>, pendaftaran: array{id: int, id_pendaftaran: string}|null, rincian: array<string, mixed>|null, ulang: bool}
     */
    public function simpan(array $kiriman, ?string $hariIni = null): array
    {
        return $this->simpanDenganKunci($kiriman, $hariIni ?? self::hariIni(), false);
    }

    /**
     * Simpan pendaftaran susulan buatan admin (K258); lihat komentar kelas.
     * Hasilnya seperti `simpan()`, ditambah `nomor_dada` (id atlet => nomor
     * atlet yang baru dibagikan; kosong untuk kiriman ulang).
     *
     * @param array<string, mixed> $kiriman Lihat `PemeriksaPendaftaran`; `konfirmasi_susulan` dan `bukti_bayar` diabaikan.
     *
     * @return array<string, mixed>
     */
    public function simpanSusulan(array $kiriman, ?string $hariIni = null): array
    {
        unset($kiriman[PemeriksaPendaftaran::KUNCI_KONFIRMASI], $kiriman['bukti_bayar']);

        return $this->simpanDenganKunci($kiriman, $hariIni ?? self::hariIni(), true) + ['nomor_dada' => []];
    }

    /**
     * Periksa kiriman pendaftaran susulan tanpa menulis apa pun (pratinjau
     * formulir admin): galat seperti wizard, dan data serta rincian bila sah.
     *
     * @param array<string, mixed> $kiriman
     *
     * @return array{galat: list<array{langkah: int, jalur: string, pesan: string}>, data: array<string, mixed>|null, rincian: array<string, mixed>|null}
     */
    public function periksaSusulan(array $kiriman, ?string $hariIni = null): array
    {
        unset($kiriman[PemeriksaPendaftaran::KUNCI_KONFIRMASI], $kiriman['bukti_bayar']);

        return $this->periksa($kiriman, $hariIni ?? self::hariIni());
    }

    /**
     * @param array<string, mixed> $kiriman
     *
     * @return array<string, mixed>
     */
    private function simpanDenganKunci(array $kiriman, string $hariIni, bool $susulan): array
    {
        $ulang = $this->tersimpan(self::kunciKirim($kiriman));

        if ($ulang !== null) {
            return $ulang;
        }

        $npsn  = PemeriksaPendaftaran::npsnKiriman($kiriman);
        $kunci = $npsn !== null ? 'milklife-pendaftaran-' . $npsn : null;

        if ($kunci !== null && ! $this->ambilKunci($kunci)) {
            return self::gagal([[
                'langkah' => 5,
                'jalur'   => 'kirim',
                'pesan'   => 'Pendaftaran lain dari sekolah ini sedang disimpan. Tunggu beberapa detik, lalu tekan Kirim pendaftaran lagi.',
            ]]);
        }

        try {
            return $this->simpanTerkunci($kiriman, $hariIni, $susulan);
        } finally {
            if ($kunci !== null) {
                $this->db->query('SELECT RELEASE_LOCK(?)', [$kunci]);
            }
        }
    }

    /**
     * @param array<string, mixed> $kiriman
     *
     * @return array{galat: list<array{langkah: int, jalur: string, pesan: string}>, pendaftaran: array{id: int, id_pendaftaran: string}|null, rincian: array<string, mixed>|null, ulang: bool}
     */
    private function simpanTerkunci(array $kiriman, string $hariIni, bool $susulan): array
    {
        $kunciKirim = self::kunciKirim($kiriman);
        $ulang      = $this->tersimpan($kunciKirim);

        if ($ulang !== null) {
            return $ulang;
        }

        $hasil = $this->periksa($kiriman, $hariIni);

        if ($hasil['galat'] !== []) {
            return self::gagal($hasil['galat']);
        }

        $berkasBukti = new BerkasBuktiBayar();
        $bukti       = null;

        // K258: pendaftaran susulan tanpa bukti transfer; pembayarannya diurus panitia di luar sistem.
        if (! $susulan) {
            $isiBukti = BerkasBuktiBayar::bacaDataUrl($kiriman['bukti_bayar'] ?? null);

            if ($isiBukti === null) {
                return self::gagal([['langkah' => 5, 'jalur' => 'bukti_bayar', 'pesan' => self::PESAN_TANPA_BUKTI]]);
            }

            try {
                $bukti = $berkasBukti->simpanIsi($isiBukti);
            } catch (RuntimeException $e) {
                return self::gagal([['langkah' => 5, 'jalur' => 'bukti_bayar', 'pesan' => $e->getMessage()]]);
            }
        }

        $data   = $susulan ? BiayaPendaftaran::tanpaBiaya($hasil['data']) : $hasil['data'];
        $foto   = [];
        $nomor  = [];
        $seri   = setting('Acara.seri');
        $tahun  = setting('Acara.tahun');
        $pelaku = RiwayatAdmin::pelakuSesi();

        if (! is_numeric($seri) || ! is_numeric($tahun)) {
            if ($bukti !== null) {
                $berkasBukti->hapus($bukti['berkas']);
            }

            throw new RuntimeException('Seri dan tahun acara belum diisi; ID pendaftaran tidak bisa dibuat.');
        }

        try {
            foreach ($data['penanggung_jawab'] as $i => $orang) {
                $foto[$i] = $this->foto->simpan((string) $orang['foto']);
            }

            // Penanda gagal transaksi CodeIgniter melekat dari kegagalan sebelumnya.
            $this->db->resetTransStatus();
            $this->db->transBegin();

            $pendaftaran = model(PendaftaranModel::class);
            $id          = $pendaftaran->insert([
                'jenjang'           => $data['sekolah']['jenjang'],
                'npsn'              => $data['sekolah']['npsn'],
                'nama_sekolah'      => $data['sekolah']['nama_sekolah'],
                'kabupaten'         => $data['sekolah']['kabupaten'],
                'subtotal_individu' => $data['subtotal_individu'],
                'subtotal_beregu'   => $data['subtotal_beregu'],
                'total'             => $data['total'],
                'status'            => $susulan ? 'lunas' : 'menunggu',
                'waktu_lunas'       => $susulan ? Time::now(config('App')->appTimezone)->format('Y-m-d H:i:s') : null,
                'susulan'           => $susulan ? 1 : 0,
                'dibuat_oleh'       => $susulan ? mb_substr($pelaku['nama'], 0, 100) : null,
                'kode_bukti'        => BuktiPendaftaran::kodeBaru(),
                'kunci_kirim'       => $kunciKirim,
            ], true);
            self::pastikan($id);

            $idPendaftaran = IdPendaftaran::buat((int) $seri, $data['sekolah']['jenjang'], (int) $id, (int) $tahun);
            self::pastikan($pendaftaran->update($id, ['id_pendaftaran' => $idPendaftaran]));

            // Usulan nama sekolah dari pendaftar (K99), diputuskan admin di menu Sekolah.
            if (($data['sekolah']['nama_usulan'] ?? null) !== null) {
                (new UsulanNamaSekolah($this->db))->catat(
                    (string) $data['sekolah']['npsn'],
                    (int) $id,
                    (string) $data['sekolah']['nama_resmi'],
                    (string) $data['sekolah']['nama_usulan'],
                );
            }

            foreach ($data['penanggung_jawab'] as $i => $orang) {
                self::pastikan(model(PenanggungJawabModel::class)->insert([
                    'pendaftaran_id' => $id,
                    'nama'           => $orang['nama'],
                    'nomor_wa'       => $orang['nomor_wa'],
                    'foto'           => $foto[$i],
                ]));
            }

            foreach ($data['atlet'] as $atlet) {
                $atletId = model(AtletModel::class)->insert([
                    'pendaftaran_id'   => $id,
                    'nama'             => $atlet['nama'],
                    'nisn'             => $atlet['nisn'],
                    'tanggal_lahir'    => $atlet['tanggal_lahir'],
                    'jenis_kelamin'    => $atlet['jenis_kelamin'],
                    'kelompok_umur_id' => $atlet['kelompok_umur_id'],
                ], true);
                self::pastikan($atletId);

                foreach ($atlet['nomor'] as $nomor) {
                    self::pastikan(model(AtletNomorModel::class)->insert([
                        'atlet_id'       => $atletId,
                        'nomor_lomba_id' => $nomor['nomor_lomba_id'],
                        'biaya'          => $nomor['biaya'],
                        'regu'           => $nomor['regu'] ?? null,
                        'peran'          => $nomor['peran'] ?? null,
                    ]));
                }
            }

            foreach ($data['beregu'] as $tim) {
                self::pastikan(model(PendaftaranBereguModel::class)->insert([
                    'pendaftaran_id' => $id,
                    'nomor_lomba_id' => $tim['nomor_lomba_id'],
                    'regu'           => $tim['regu'],
                    'biaya_tim'      => $tim['biaya_tim'],
                ]));
            }

            $this->turunkanInti($data['turun_cadangan'] ?? []);

            if ($bukti !== null) {
                self::pastikan(model(BuktiBayarModel::class)->insert(['pendaftaran_id' => $id] + $bukti));
            }

            if ($susulan) {
                $nomor = $this->beriNomorSusulan((int) $id, $idPendaftaran, $pelaku);

                if ($nomor === null) {
                    $penuh = $this->penuhSusulan;
                    $this->db->transRollback();

                    foreach ($foto as $jalur) {
                        $this->foto->hapus($jalur);
                    }

                    return self::gagal([['langkah' => 3, 'jalur' => 'simpan', 'pesan' => self::pesanSusulanPenuh($penuh)]]);
                }
            }

            if ($this->db->transStatus() === false) {
                throw new RuntimeException('Transaksi pendaftaran gagal.');
            }

            $this->db->transCommit();
        } catch (Throwable $e) {
            if ($this->db->transDepth > 0) {
                $this->db->transRollback();
            }

            foreach ($foto as $jalur) {
                $this->foto->hapus($jalur);
            }

            if ($bukti !== null) {
                $berkasBukti->hapus($bukti['berkas']);
            }

            // Kiriman yang sama (kunci kirim sama) baru saja tersimpan lebih dulu.
            $ulang = $this->tersimpan($kunciKirim);

            if ($ulang !== null) {
                return $ulang;
            }

            // Kiriman lain mungkin baru saja mendaftarkan NISN yang sama:
            // laporkan sebagai galat biasa bila pemeriksaan ulang menemukannya.
            $ulang = $this->periksa($kiriman, $hariIni);

            if ($ulang['galat'] !== []) {
                return self::gagal($ulang['galat']);
            }

            throw $e;
        }

        return [
            'galat'       => [],
            'pendaftaran' => ['id' => (int) $id, 'id_pendaftaran' => $idPendaftaran],
            'rincian'     => $susulan ? self::rincianTanpaBiaya($hasil['rincian']) : $hasil['rincian'],
            'ulang'       => false,
        ] + ($susulan ? ['nomor_dada' => $nomor] : []);
    }

    /**
     * Kelompok umur yang awalan nomor atletnya penuh pada `beriNomorSusulan()` terakhir.
     *
     * @var list<string>
     */
    private array $penuhSusulan = [];

    /**
     * Bagikan nomor atlet pendaftaran susulan di transaksi yang sedang
     * berjalan (K258: selalu nomor baru, tanpa BIB cadangan) dan catat
     * Riwayat. `null` bila awalan sebuah kelompok umur penuh.
     *
     * @param array{id: int|null, nama: string} $pelaku
     *
     * @return array<int, string>|null id atlet => nomor atlet
     */
    private function beriNomorSusulan(int $id, string $idPendaftaran, array $pelaku): ?array
    {
        $beri               = (new StatusPembayaran($this->db))->beriNomorDada($id, true);
        $this->penuhSusulan = $beri['penuh'];

        if ($beri['penuh'] !== []) {
            return null;
        }

        $nomorBaru = array_values($beri['nomor']);
        sort($nomorBaru);

        (new RiwayatAdmin($this->db, $pelaku))->catat($id, $idPendaftaran, RiwayatAdmin::SUSULAN, 'Pendaftaran susulan dibuat oleh ' . $pelaku['nama']
            . '. Langsung Lunas tanpa biaya; pembayaran diurus panitia di luar sistem. '
            . ($nomorBaru === [] ? 'Belum ada nomor atlet (BIB) baru.' : count($nomorBaru) . ' atlet mendapat nomor atlet (BIB) baru: ' . implode(', ', $nomorBaru) . '.'));

        return $beri['nomor'];
    }

    /**
     * Kalimat bila awalan nomor atlet tidak cukup untuk pendaftaran susulan.
     *
     * @param list<string> $kelompokUmur nama kelompok umur yang penuh
     */
    public static function pesanSusulanPenuh(array $kelompokUmur): string
    {
        return 'Pendaftaran susulan belum disimpan karena nomor atlet (BIB) ' . implode(', ', $kelompokUmur)
            . ' sudah habis. Tambahkan awalan nomor atlet di Pengaturan > Kelompok umur, lalu simpan lagi.';
    }

    /**
     * Rincian `PemeriksaPendaftaran` dengan semua biaya 0 (pendaftaran susulan).
     *
     * @param array<string, mixed>|null $rincian
     *
     * @return array<string, mixed>|null
     */
    public static function rincianTanpaBiaya(?array $rincian): ?array
    {
        if ($rincian === null) {
            return null;
        }

        foreach (['individu', 'beregu'] as $kunci) {
            foreach ($rincian[$kunci] ?? [] as $i => $baris) {
                if (is_array($baris) && array_key_exists('biaya', $baris)) {
                    $rincian[$kunci][$i]['biaya'] = 0;
                }
            }
        }

        return array_merge($rincian, ['subtotal_individu' => 0, 'subtotal_beregu' => 0, 'total' => 0]);
    }

    private static function hariIni(): string
    {
        return Time::now(config('App')->appTimezone)->format('Y-m-d');
    }

    /**
     * Hasil `simpan()` untuk kiriman yang `kunci_kirim`-nya sudah tersimpan,
     * atau `null`. Hanya membaca; dipakai pengendali supaya kirim ulang tetap
     * dijawab walaupun pendaftaran baru saja ditutup.
     *
     * @param array<string, mixed> $kiriman
     *
     * @return array{galat: list<never>, pendaftaran: array{id: int, id_pendaftaran: string}, rincian: array<string, mixed>, ulang: true}|null
     */
    public function sudahTersimpan(array $kiriman): ?array
    {
        return $this->tersimpan(self::kunciKirim($kiriman));
    }

    /**
     * `kunci_kirim` dari kiriman, atau `null` bila tidak ada atau bentuknya salah.
     *
     * @param array<string, mixed> $kiriman
     */
    public static function kunciKirim(array $kiriman): ?string
    {
        $kunci = $kiriman['kunci_kirim'] ?? null;

        return is_string($kunci) && preg_match(self::POLA_KUNCI_KIRIM, $kunci) === 1 ? $kunci : null;
    }

    /**
     * Pendaftaran yang sudah tersimpan dengan kunci kirim ini, dalam bentuk
     * hasil `simpan()`, atau `null`. Hanya membaca.
     *
     * Rinciannya dibaca dari basis data (nilai tersimpan, rancangan 6.7) dalam
     * bentuk rincian `PemeriksaPendaftaran` yang dipakai wizard: `sekolah`,
     * `individu` (nama, nisn, kelompok_umur, nomor, biaya), `beregu` (nomor,
     * regu, regu_tunggal, biaya, anggota), dan subtotal serta total.
     *
     * @return array{galat: list<never>, pendaftaran: array{id: int, id_pendaftaran: string}, rincian: array<string, mixed>, ulang: true}|null
     */
    private function tersimpan(?string $kunciKirim): ?array
    {
        if ($kunciKirim === null) {
            return null;
        }

        $baris = $this->db->table('pendaftaran')->select('id, id_pendaftaran')->where('kunci_kirim', $kunciKirim)->get()->getRowArray();

        if (! is_array($baris) || (string) ($baris['id_pendaftaran'] ?? '') === '') {
            return null;
        }

        $p = (new DataPendaftaran($this->db))->cariId((string) $baris['id_pendaftaran']);

        if ($p === null) {
            return null;
        }

        return [
            'galat'       => [],
            'pendaftaran' => ['id' => (int) $baris['id'], 'id_pendaftaran' => (string) $baris['id_pendaftaran']],
            'rincian'     => [
                'sekolah' => [
                    'nama'          => (string) $p['nama_sekolah'],
                    'nama_resmi'    => (string) $p['nama_sekolah'],
                    'npsn'          => $p['npsn'],
                    'kabupaten'     => (string) $p['kabupaten'],
                    'jenjang'       => (string) $p['jenjang'],
                    'jenjang_label' => (string) Jenjang::label((string) $p['jenjang']),
                ],
                'individu' => array_map(static fn (array $b): array => [
                    'nama'          => (string) $b['nama'],
                    'nisn'          => (string) $b['nisn'],
                    'kelompok_umur' => (string) $b['kelompok_umur'],
                    'nomor'         => (string) $b['nama_kalimat'],
                    'biaya'         => (int) $b['biaya'],
                ], $p['individu']),
                'beregu' => array_map(static fn (array $t): array => [
                    'nomor'        => (string) $t['nama_kalimat'],
                    'regu'         => (string) $t['regu'],
                    'regu_tunggal' => (bool) $t['regu_tunggal'],
                    'biaya'        => (int) ($t['biaya_tim'] ?? 0),
                    'susulan'      => $t['biaya_tim'] === null,
                    'anggota'      => array_map(static fn (array $a): array => ['nama' => (string) $a['nama'], 'peran' => $a['peran'] ?? null], $t['anggota']),
                ], $p['beregu']),
                'subtotal_individu' => (int) $p['subtotal_individu'],
                'subtotal_beregu'   => (int) $p['subtotal_beregu'],
                'total'             => (int) $p['total'],
            ],
            'ulang' => true,
        ];
    }

    /**
     * @param array<string, mixed> $kiriman
     *
     * @return array{galat: list<array{langkah: int, jalur: string, pesan: string}>, data: array<string, mixed>|null, rincian: array<string, mixed>|null}
     */
    private function periksa(array $kiriman, string $hariIni): array
    {
        $ada = $this->data->ada(PemeriksaPendaftaran::npsnKiriman($kiriman), PemeriksaPendaftaran::nisnKiriman($kiriman));

        return (new PemeriksaPendaftaran($this->data->induk(), $ada, $hariIni))->periksa($kiriman);
    }

    /**
     * Inti lama di pendaftaran lain menjadi cadangan karena atlet susulan
     * menjadi inti (K105). Waktu ubah pendaftaran pemiliknya ikut diperbarui,
     * supaya admin yang sedang membuka halaman ubahnya diminta memuat ulang.
     *
     * @param list<array{atlet_id: int, nomor_lomba_id: int}> $turun
     */
    private function turunkanInti(array $turun): void
    {
        if ($turun === []) {
            return;
        }

        $sekarang    = Time::now(config('App')->appTimezone)->format('Y-m-d H:i:s');
        $pendaftaran = [];

        foreach ($turun as $t) {
            self::pastikan($this->db->table('atlet_nomor')
                ->where('atlet_id', $t['atlet_id'])->where('nomor_lomba_id', $t['nomor_lomba_id'])->where('peran', Regu::INTI)
                ->update(['peran' => Regu::CADANGAN, 'diubah_pada' => $sekarang]));

            if ($this->db->affectedRows() !== 1) {
                throw new RuntimeException('Inti lama yang diturunkan menjadi cadangan tidak ditemukan.');
            }

            $pendaftaran[] = (int) ($this->db->table('atlet')->select('pendaftaran_id')->where('id', $t['atlet_id'])->get()->getRowArray()['pendaftaran_id'] ?? 0);
        }

        self::pastikan($this->db->table('pendaftaran')->whereIn('id', array_values(array_unique($pendaftaran)))->update(['diubah_pada' => $sekarang]));
    }

    private function ambilKunci(string $kunci): bool
    {
        $baris = $this->db->query('SELECT GET_LOCK(?, ?) AS dapat', [$kunci, self::TUNGGU_KUNCI])->getRowArray();

        return (int) ($baris['dapat'] ?? 0) === 1;
    }

    private static function pastikan(mixed $hasil): void
    {
        if ($hasil === false) {
            throw new RuntimeException('Data pendaftaran gagal ditulis.');
        }
    }

    /**
     * @param list<array{langkah: int, jalur: string, pesan: string}> $galat
     *
     * @return array{galat: list<array{langkah: int, jalur: string, pesan: string}>, pendaftaran: null, rincian: null, ulang: false}
     */
    private static function gagal(array $galat): array
    {
        return ['galat' => $galat, 'pendaftaran' => null, 'rincian' => null, 'ulang' => false];
    }
}
