<?php

namespace App\Libraries\HariLomba;

use App\Libraries\Hasil\ButirJadwal;
use App\Libraries\Hasil\CaraStart;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\JenisHasil;
use App\Libraries\Hasil\SeriLintasan;
use App\Libraries\Hasil\SesiLomba;
use App\Libraries\Istilah;
use App\Libraries\KertasPdf;
use CodeIgniter\Database\BaseConnection;
use Mpdf\HTMLParserMode;
use Mpdf\Mpdf;

/**
 * Buku Acara (F15-18, K277, K283–K285, K294): buku resmi "Daftar start dan
 * pencatatan hasil" untuk panitia sebelum hasil ada, dan jadwal cetak
 * bergaya sama.
 *
 * Isi buku (`pdf()`), A4 atau F4 tegak, Courier New (K290):
 * 1. sampul Buku Acara dari Pengaturan > Buku bila diunggah (`BingkaiBuku`);
 * 2. **jadwal** semua hari (atau satu hari): per sesi kolom Mulai, Acara,
 *    Nomor lomba, Babak, **Hal.**; UPP baris tebal bergaris (Acara "UPP",
 *    Nomor lomba daftar nomornya, Hal. kosong), ISHOMA baris pemisah rata
 *    tengah, lalu ringkasan "Upacara Penghormatan Pemenang (UPP)" per hari
 *    (K283). Sebutan UPP dan ISHOMA dari label laporan Istilah kelompok
 *    Jadwal (`sebutanUpp()`, `judulUpp()`, `ishoma()`, K321). Hal. dihitung dua lintasan (`BingkaiBuku::denganHal()`);
 * 3. **daftar start** setiap acara urut hari, jam, lalu kode (K284), tiap
 *    acara mulai halaman baru. Babak dan komponen Trilomba masing-masing
 *    satu acara, seperti di jadwal. Isinya menurut Cara start (K272) dan
 *    pembagian yang ada: heat ("Heat 1 dari 2 · 18 atlet", kolom Lint.),
 *    kelompok atau satu daftar start bersama (Urut), atau satu daftar
 *    lapangan (Urut, Jarak). Hanya atlet Lunas dan bukan Tidak ikut (K195);
 *    atlet pengganti (K188) tampil sebagai atlet barunya karena baris
 *    hasilnya sudah dipindah. Nomor beregu satu baris per regu tanpa
 *    anggota (F17-33, K359); nama regu hanya ditulis bila sekolah
 *    itu punya lebih dari satu regu di nomor itu (K108, F17-05). Babak yang belum dibagi hanya kepala
 *    dan "Daftar start dicetak setelah pembagian." Di akhir acara: "Peserta
 *    tambahan / susulan", "Catatan petugas", paraf juri, paraf wasit (K294).
 *
 * Menu Buku Acara (F17-36, K362, `PilihanBukuAcara`): satu atau beberapa
 * hari; acara yang sudah ada hasilnya (F17-37, K363) dan acara belum dibagi
 * bisa dilewati, penutup tanpa susulan, catatan,
 * atau paraf; tanpa ketiganya acara bersambung di halaman yang sama.
 *
 * Nama putra/putri, KU, babak, judul heat atau kelompok, dan judul kolom
 * (Lint./Urut, BIB, Sekolah, Waktu, Jarak, Prestasi, Peringkat) memakai
 * label laporan Pengaturan > Istilah (F15-22, K273).
 *
 * Kop teks gaya panitia di setiap halaman (seperti Rekap UPP, K291); kaki
 * gaya contoh Hasil POPDA tanpa jumlah halaman (K294).
 *
 * Cetak A4 dan F4: skala huruf sama dengan Buku Hasil
 * (`BingkaiBuku::UKURAN_ISI` dan `UKURAN_KECIL`). Judul tidak tertinggal
 * sendiri di bawah halaman: tiap heat (judul dan tabelnya) dan penutup acara
 * satu blok yang pindah halaman utuh bila muat satu halaman; tabel yang lebih
 * panjang bersambung dengan judul kolom diulang. Di jadwal, baris sesi ikut
 * baris acara di bawahnya dan "Waktu dalam WIB." ikut baris terakhir tabel.
 *
 *     $buku = new BukuAcara();
 *     $data = $buku->data();                       // semua hari; $buku->data('2026-12-09') satu hari
 *     BukuAcara::pdf($data, 'f4')['pdf'];
 *     BukuAcara::pdf($buku->data(['2026-12-09', '2026-12-10']), 'a4', null, PilihanBukuAcara::ramping());
 *     BukuAcara::pdfJadwal($data['hari'], 'a4');   // jadwal cetak, tanpa kolom Hal.
 *     BukuAcara::pdfLembar($buku->acaraBabak(12), 'a4');
 */
final class BukuAcara
{
    public const JUDUL_JADWAL = 'JADWAL PERLOMBAAN';
    public const JUDUL_ACARA  = 'DAFTAR START DAN PENCATATAN HASIL';
    /**
     * Judul ringkasan UPP dan baris ISHOMA selama Istilah masih bawaan;
     * yang tercetak dari `judulUpp()` dan `ishoma()` (K321).
     */
    public const JUDUL_UPP = 'UPACARA PENGHORMATAN PEMENANG (UPP)';

    public const ISHOMA       = 'ISHOMA — Istirahat, Sholat, dan Makan';
    public const BELUM_DIBAGI = 'Daftar start dicetak setelah pembagian.';
    public const LANJUTAN     = 'Lanjutan';

    /**
     * Ukuran huruf isi (pt), sama dengan Buku Hasil (`BingkaiBuku::UKURAN_ISI`).
     */
    public const UKURAN_HURUF = BingkaiBuku::UKURAN_ISI;

    /**
     * Margin atas halaman jadwal dan halaman acara (mm): kepala acara memuat
     * kop dan judul acara.
     */
    public const MARGIN_JADWAL = 37;

    public const MARGIN_ACARA = 57;

    private BaseConnection $db;
    private SeriLintasan $seri;
    private HasilLomba $hasil;

    /**
     * Tembolok per babak: `SeriLintasan::babak()` dan peserta tersaring.
     *
     * @var array<int, array{babak: array<string, mixed>, peserta: list<array<string, mixed>>}|null>
     */
    private array $babak = [];

    public function __construct(?BaseConnection $db = null)
    {
        $this->db    = $db ?? db_connect();
        $this->seri  = new SeriLintasan($this->db);
        $this->hasil = new HasilLomba($this->db);
    }

    /**
     * Hari jadwal (Y-m-d) urut, termasuk hari yang hanya berisi UPP atau
     * ISHOMA: pilihan hari menu Buku Acara (F17-36).
     *
     * @return list<string>
     */
    public function hari(): array
    {
        return JadwalPertandingan::hariJadwal((new JadwalPertandingan($this->db))->semua(), (new ButirJadwal($this->db))->semua());
    }

    /**
     * Data buku: jadwal per hari dan acara urut hari, jam, lalu kode.
     * `$tanggal` membatasi ke satu hari atau beberapa hari (F17-36).
     *
     * @param list<string>|string|null $tanggal
     *
     * @return array{hari: list<array<string, mixed>>, acara: list<array<string, mixed>>}
     */
    public function data(array|string|null $tanggal = null): array
    {
        $babak = (new JadwalPertandingan($this->db))->semua();
        $butir = (new ButirJadwal($this->db))->semua();
        $sesi  = (new SesiLomba($this->db))->perHari();
        $hari  = [];
        $acara = [];
        $pilih = is_string($tanggal) ? [$tanggal] : $tanggal;

        foreach (JadwalPertandingan::hariJadwal($babak, $butir) as $t) {
            if ($pilih !== null && ! in_array($t, $pilih, true)) {
                continue;
            }

            $baris = JadwalPertandingan::barisHari($t, $babak, $butir, true);
            $grup  = [];
            $upp   = [];

            foreach (SesiLomba::kelompokkan($baris, $sesi[$t] ?? []) as $g) {
                $isi = [];

                foreach ($g['baris'] as $r) {
                    if ($r['jenis'] === 'upp') {
                        $isi[] = ['jenis' => 'upp', 'jam' => $r['jam'], 'isi' => (string) $r['butir']['isi']];
                        $upp[] = ['jam' => $r['jam'], 'isi' => (string) $r['butir']['isi']];
                    } elseif ($r['jenis'] === 'ishoma') {
                        $isi[] = ['jenis' => 'ishoma', 'jam' => $r['jam'], 'isi' => (string) $r['butir']['isi']];
                    } elseif (($b = JadwalPertandingan::babakBaris($r)) !== null) {
                        $satu  = $this->acara($r, $b);
                        $isi[] = ['jenis' => 'acara', 'jam' => $r['jam'], 'kunci' => $satu['kunci'], 'kode' => $satu['kode'], 'nomor' => $satu['judul'], 'babak' => $satu['babak']];
                        $acara[] = $satu;
                    }
                }

                if ($isi !== []) {
                    $grup[] = ['judul' => mb_strtoupper(SesiLomba::judul($g)), 'baris' => $isi];
                }
            }

            $hari[] = ['tanggal' => $t, 'nama' => JadwalPertandingan::namaHari($t), 'grup' => $grup, 'upp' => $upp];
        }

        return ['hari' => $hari, 'acara' => $acara];
    }

    /**
     * Acara satu babak untuk "Cetak lembar acara": babaknya sendiri, atau
     * komponen Trilombanya bila punya komponen. Kosong bila babak tidak ada.
     *
     * @return list<array<string, mixed>>
     */
    public function acaraBabak(int $babakId): array
    {
        $semua = array_values(array_filter((new JadwalPertandingan($this->db))->semua(), static fn (array $b): bool => $b['id'] === $babakId));

        if ($semua === []) {
            return [];
        }

        $komponen = array_values(array_filter((new ButirJadwal($this->db))->semua(), static fn (array $u): bool => $u['jenis'] === 'komponen' && $u['babak_id'] === $babakId));
        $acara    = [];

        if ($komponen === []) {
            return [$this->acara(['jenis' => 'babak', 'jam' => $semua[0]['jam'], 'nomor_acara' => $semua[0]['nomor_acara'], 'babak' => $semua[0], 'butir' => null, 'kunci' => 'babak-' . $babakId], $semua[0])];
        }

        usort($komponen, static fn (array $a, array $b): int => [$a['tanggal'], $a['jam'] ?? '99:99', $a['nomor_acara'] ?? 99999, $a['id']] <=> [$b['tanggal'], $b['jam'] ?? '99:99', $b['nomor_acara'] ?? 99999, $b['id']]);

        foreach ($komponen as $u) {
            $r       = ['jenis' => 'komponen', 'jam' => $u['jam'], 'nomor_acara' => $u['nomor_acara'], 'babak' => $semua[0], 'butir' => $u, 'kunci' => 'butir-' . $u['id']];
            $acara[] = $this->acara($r, (array) JadwalPertandingan::babakBaris($r));
        }

        return $acara;
    }

    /**
     * Satu acara dari baris jadwal babak atau komponen.
     *
     * @param array<string, mixed> $r baris `JadwalPertandingan::barisHari()`
     * @param array<string, mixed> $b `JadwalPertandingan::babakBaris()`
     *
     * @return array<string, mixed>
     */
    private function acara(array $r, array $b): array
    {
        $komponen = $r['jenis'] === 'komponen' ? (string) $r['butir']['komponen'] : null;
        // Istilah laporan (F15-22): putra/putri, KU, nama babak, dan judul kolom hasil.
        $kelamin  = Istilah::jenisKelamin((string) ($b['kategori'] ?? ''), (string) $b['jenis_kelamin'], 'laporan');
        $judul    = trim($b['nomor'] . ($komponen === null ? '' : ' - ' . $komponen) . ' ' . $kelamin) . ' · ' . Istilah::kelompokUmur((string) $b['kelompok_umur'], 'laporan');
        $data     = $this->babakDanPeserta((int) $b['id']);
        $acara    = [
            'kunci'   => (string) $r['kunci'],
            'kode'    => $r['nomor_acara'] === null ? null : (int) $r['nomor_acara'],
            'judul'   => $judul,
            'babak'   => Istilah::babak((string) $b['babak'], 'laporan'),
            'tanggal' => (string) $b['tanggal'],
            'hari'    => JadwalPertandingan::namaHari((string) $b['tanggal']),
            'jam'     => $r['jam'],
            'tata'    => CaraStart::LINTASAN,
            'beregu'  => false,
            'hasil'   => Istilah::laporan('waktu') . ' (d)',
            'dibagi'  => false,
            // Minimal satu hasil terisi (F17-37, K363): acara sudah berlangsung.
            'ada_hasil' => false,
            'seri'    => [],
        ];

        if ($data === null) {
            return $acara;
        }

        $babak  = $data['babak'];
        $nomor  = $babak['nomor'];
        $cara   = $babak['aturan']['cara_start'] ?? null;
        $jenis  = (string) $nomor['jenis_hasil'];
        $lapang = $komponen !== null && in_array($komponen, SeriLintasan::komponenLapangan($babak), true);

        if ($komponen !== null) {
            $jenis = $lapang ? JenisHasil::JARAK : JenisHasil::WAKTU;
        }

        $acara['beregu'] = $nomor['jenis'] === 'beregu';
        $acara['hasil']  = match ($jenis) {
            JenisHasil::WAKTU => Istilah::laporan('waktu') . ' (d)',
            JenisHasil::JARAK => Istilah::laporan('jarak') . ' (m)',
            default           => Istilah::laporan('prestasi'),
        };
        $acara['tata']   = $lapang ? CaraStart::LAPANGAN : ($cara === CaraStart::BERSAMA || $cara === CaraStart::LAPANGAN ? $cara : CaraStart::LINTASAN);
        $acara['dibagi'] = $babak['dibagi'] > 0;

        if (! $acara['dibagi']) {
            return $acara;
        }

        $acara['ada_hasil'] = self::adaHasil($data['peserta'], $komponen, $nomor);

        // Beregu: `nama` sudah nama sekolah saja bila sekolah itu hanya punya satu regu di nomor ini (K108, F17-05).
        $bentuk = static fn (array $p, ?int $tempat): array => [
            'tempat'  => $tempat,
            'bib'     => (string) ($p['nomor_dada'] ?? ''),
            'nama'    => (string) $p['nama'],
            'sekolah' => (string) $p['sekolah'],
            'anggota' => $p['anggota_rinci'] ?? [],
        ];

        if ($lapang) {
            // Komponen lapangan Trilomba: satu daftar urutan tampil dari heat dan lintasan 60 m.
            $urut    = SeriLintasan::urutanKomponenLapangan($data['peserta']);
            $peserta = array_values(array_filter($data['peserta'], static fn (array $p): bool => isset($urut[$p['kunci']])));
            usort($peserta, static fn (array $a, array $b): int => $urut[$a['kunci']] <=> $urut[$b['kunci']]);
            $acara['seri'] = [['judul' => '', 'peserta' => array_map(static fn (array $p): array => $bentuk($p, $urut[$p['kunci']]), $peserta)]];

            return $acara;
        }

        $perSeri = SeriLintasan::perSeri($data['peserta']);
        $jumlah  = count(array_filter(array_keys($perSeri), static fn (int $s): bool => $s > 0));
        $kolom   = CaraStart::kolom($cara, $jumlah, (string) $nomor['jenis_hasil']);

        foreach ($perSeri as $s => $peserta) {
            $judul = match (true) {
                $s === 0               => 'Belum dibagi',
                $kolom['seri'] === null => '',
                default                => CaraStart::label($kolom['seri'], 'laporan') . ' ' . $s . ' dari ' . $jumlah,
            };
            $acara['seri'][] = ['judul' => $judul, 'peserta' => array_map(static fn (array $p): array => $bentuk($p, $p['lintasan'] === null ? null : (int) $p['lintasan']), $peserta)];
        }

        return $acara;
    }

    /**
     * Acara sudah ada hasilnya (F17-37, K363): minimal satu peserta punya
     * prestasi atau keterangan (DNS, DNF, DQ), walau belum terbit. Komponen
     * Trilomba dilihat dari isian komponen itu saja.
     *
     * @param list<array<string, mixed>> $peserta `HasilLomba::hasilBabak()`
     * @param array<string, mixed>       $nomor
     */
    private static function adaHasil(array $peserta, ?string $komponen, array $nomor): bool
    {
        if ($komponen !== null) {
            $kode = null;

            foreach ((array) ($nomor['komponen'] ?? []) as $k) {
                if ((string) ($k['nama'] ?? '') === $komponen) {
                    $kode = (string) $k['kode'];
                }
            }

            foreach ($kode === null ? [] : $peserta as $p) {
                if (($p['rincian_isian'][$kode] ?? '') !== '') {
                    return true;
                }
            }

            return false;
        }

        foreach ($peserta as $p) {
            if ($p['prestasi'] !== null || $p['keterangan'] !== null) {
                return true;
            }
        }

        return false;
    }

    /**
     * Babak (`SeriLintasan::babak()`) dan pesertanya yang Lunas dan bukan
     * Tidak ikut, urut seri lalu lintasan. Ditembolok per babak.
     *
     * @return array{babak: array<string, mixed>, peserta: list<array<string, mixed>>}|null
     */
    private function babakDanPeserta(int $id): ?array
    {
        if (array_key_exists($id, $this->babak)) {
            return $this->babak[$id];
        }

        $babak = $this->seri->babak($id);

        if ($babak === null) {
            return $this->babak[$id] = null;
        }

        $lunas   = $this->hasil->calon($babak['nomor']);
        $tidak   = AtletIkut::kunciTidakIkut($this->db, $babak['nomor']);
        $peserta = $babak['dibagi'] > 0 ? array_values(array_filter($this->seri->peserta($babak), static fn (array $p): bool => isset($lunas[$p['kunci']]) && ! isset($tidak[$p['kunci']]))) : [];

        return $this->babak[$id] = ['babak' => $babak, 'peserta' => $peserta];
    }

    // ---------- PDF ----------

    /**
     * PDF Buku Acara: sampul (bila diunggah), jadwal dengan Hal., lalu
     * daftar start tiap acara. `halaman` = kunci acara => halaman awalnya.
     *
     * `$pilihan` (F17-36, K362): acara belum dibagi dilewati (Hal. kosong di
     * jadwal), penutup acara tanpa susulan, catatan, atau paraf; bila penutup
     * hilang semua, acara bersambung (`tulisAcaraBersambung()`).
     *
     * @param array{hari: list<array<string, mixed>>, acara: list<array<string, mixed>>} $data `data()`
     *
     * @return array{pdf: string, halaman: array<string, int>}
     */
    public static function pdf(array $data, string $kertas = KertasPdf::A4, ?string $sampul = null, ?PilihanBukuAcara $pilihan = null): array
    {
        $sampul  ??= PengaturanBuku::gambar('sampul_acara');
        $pilihan ??= new PilihanBukuAcara();
        $acara     = $pilihan->saring($data['acara']);

        return BingkaiBuku::denganHal(static function (array $hal, array &$catat) use ($data, $acara, $kertas, $sampul, $pilihan): Mpdf {
            $ada  = false;
            $mpdf = self::mpdf($kertas, self::MARGIN_JADWAL, 'Buku Acara', $sampul, $ada);

            foreach ($data['hari'] as $i => $h) {
                self::tulisJadwal($mpdf, $h, $i, $hal, $kertas, $ada || $i > 0, $ada && $i === 0);
            }

            $hari = null;

            foreach ($acara as $i => $a) {
                $pertama   = $data['hari'] === [] && $i === 0 && ! $ada;
                $mulaiLagi = $data['hari'] === [] && $i === 0 && $ada;

                if ($pilihan->bersambung()) {
                    self::tulisAcaraBersambung($mpdf, $a, $i, $kertas, $catat, $pilihan, $a['hari'] !== $hari, $pertama, $mulaiLagi);
                    $hari = $a['hari'];
                } else {
                    self::tulisAcara($mpdf, $a, $i, $kertas, $catat, $pertama, $mulaiLagi, $pilihan);
                }
            }

            if ($data['hari'] === [] && $acara === []) {
                BingkaiBuku::tulis($mpdf, '<p>Belum ada jadwal.</p>');
            }

            return $mpdf;
        });
    }

    /**
     * Jadwal cetak (K283): halaman jadwal bergaya buku, termasuk UPP dan
     * ISHOMA, tanpa kolom Hal. dan tanpa sampul.
     *
     * @param list<array<string, mixed>> $hari `data()['hari']`
     */
    public static function pdfJadwal(array $hari, string $kertas = KertasPdf::A4): string
    {
        $mpdf = self::mpdf($kertas, self::MARGIN_JADWAL, 'Jadwal perlombaan');

        foreach ($hari as $i => $h) {
            self::tulisJadwal($mpdf, $h, $i, null, $kertas, $i > 0, false);
        }

        if ($hari === []) {
            BingkaiBuku::tulis($mpdf, '<p>Belum ada jadwal.</p>');
        }

        return $mpdf->Output('', 'S');
    }

    /**
     * Lembar acara satu babak (atau komponennya), halaman sama dengan buku.
     *
     * @param list<array<string, mixed>> $acara `acaraBabak()`
     */
    public static function pdfLembar(array $acara, string $kertas = KertasPdf::A4): string
    {
        $mpdf  = self::mpdf($kertas, self::MARGIN_ACARA, 'Lembar acara');
        $catat = [];

        foreach ($acara as $i => $a) {
            self::tulisAcara($mpdf, $a, $i, $kertas, $catat, $i === 0, false);
        }

        return $mpdf->Output('', 'S');
    }

    /**
     * mPDF berisi gaya dan kaki; sampul (bila ada gambarnya) ditulis lebih
     * dulu supaya menjadi halaman 1.
     */
    private static function mpdf(string $kertas, int $marginAtas, string $judul, ?string $sampul = null, bool &$adaSampul = false): Mpdf
    {
        $mpdf = BingkaiBuku::mpdf($kertas, ['margin_top' => $marginAtas]);
        $mpdf->SetTitle($judul);
        $adaSampul = BingkaiBuku::tulisSampul($mpdf, $sampul);
        $mpdf->WriteHTML(view('admin/buku_acara_pdf/_gaya', ['ukuran' => self::UKURAN_HURUF, 'kecil' => BingkaiBuku::UKURAN_KECIL], ['saveData' => false, 'debug' => false]), HTMLParserMode::HEADER_CSS);
        BingkaiBuku::tulis($mpdf, BingkaiBuku::kaki());

        return $mpdf;
    }

    /**
     * Tulis halaman jadwal satu hari. `$hal` null = jadwal cetak tanpa kolom Hal.
     *
     * @param array<string, mixed>    $hari
     * @param array<string, int>|null $hal
     */
    private static function tulisJadwal(Mpdf $mpdf, array $hari, int $ke, ?array $hal, string $kertas, bool $halamanBaru, bool $mulaiLagi): void
    {
        $nama = 'jadwal' . $ke;
        BingkaiBuku::tulis($mpdf, self::kop($nama, self::JUDUL_JADWAL, $hari['nama']));
        BingkaiBuku::tulis($mpdf, $halamanBaru
            ? BingkaiBuku::pindahHalaman($nama, ['margin-top' => self::MARGIN_JADWAL, 'margin-header' => 9], $mulaiLagi)
            : '<sethtmlpageheader name="' . $nama . '" value="on" show-this-page="1" /><sethtmlpagefooter name="kaki" value="on" />');
        BingkaiBuku::tulis($mpdf, self::htmlJadwal($hari, $hal, $kertas));
    }

    /**
     * Tulis halaman satu acara, mulai halaman baru, dan catat halaman awalnya.
     *
     * @param array<string, mixed> $acara
     * @param array<string, mixed> $catat
     */
    private static function tulisAcara(Mpdf $mpdf, array $acara, int $ke, string $kertas, array &$catat, bool $pertama, bool $mulaiLagi, ?PilihanBukuAcara $pilihan = null): void
    {
        $nama = 'acara' . $ke;
        BingkaiBuku::tulis($mpdf, self::kop($nama, self::JUDUL_ACARA, $acara['hari'], $acara, false, $kertas));
        BingkaiBuku::tulis($mpdf, self::kop($nama . 'l', self::JUDUL_ACARA, $acara['hari'], $acara, true, $kertas));
        BingkaiBuku::tulis($mpdf, $pertama
            ? '<sethtmlpageheader name="' . $nama . '" value="on" show-this-page="1" /><sethtmlpagefooter name="kaki" value="on" />'
            : BingkaiBuku::pindahHalaman($nama, ['margin-top' => self::MARGIN_ACARA, 'margin-header' => 9], $mulaiLagi));
        BingkaiBuku::catatHalaman($mpdf, $catat, $acara['kunci']);
        // Halaman sambungan acara ini memakai kepala "Lanjutan".
        BingkaiBuku::tulis($mpdf, '<sethtmlpageheader name="' . $nama . 'l" value="on" />');
        BingkaiBuku::tulis($mpdf, self::htmlAcara($acara, $pilihan));
    }

    /**
     * Tulis satu acara bersambung (F17-36, K362): penutup hilang semua, jadi
     * acara mengikuti acara sebelumnya di halaman yang sama. Hari baru mulai
     * halaman baru dengan kop hari itu (tanpa kepala acara); judul acara
     * (garis `====`, "Acara 102 …", "Final · 07.00 WIB") ditulis di isi,
     * satu blok dengan heat pertamanya, dan halamannya dicatat dari penanda
     * di judul itu.
     *
     * @param array<string, mixed> $acara
     * @param array<string, mixed> $catat
     */
    private static function tulisAcaraBersambung(Mpdf $mpdf, array $acara, int $ke, string $kertas, array &$catat, PilihanBukuAcara $pilihan, bool $hariBaru, bool $pertama, bool $mulaiLagi): void
    {
        if ($hariBaru) {
            $nama = 'sambung' . $ke;
            BingkaiBuku::tulis($mpdf, self::kop($nama, self::JUDUL_ACARA, $acara['hari']));
            BingkaiBuku::tulis($mpdf, $pertama
                ? '<sethtmlpageheader name="' . $nama . '" value="on" show-this-page="1" /><sethtmlpagefooter name="kaki" value="on" />'
                : BingkaiBuku::pindahHalaman($nama, ['margin-top' => self::MARGIN_JADWAL, 'margin-header' => 9], $mulaiLagi));
        }

        BingkaiBuku::tulis($mpdf, self::htmlAcara($acara, $pilihan, str_repeat('=', BingkaiBuku::lebarGaris($kertas, self::UKURAN_HURUF))));
        BingkaiBuku::catatTanda($mpdf, $catat, (string) $acara['kunci']);
    }

    /**
     * Definisi kepala halaman bernama `$nama`: kop panitia (nama acara, seri
     * dan tahun, judul bagian, hari) dan garis tebal; untuk acara ditambah
     * garis `====`, "Acara 102  Tolak Peluru Putra · KU 12", dan "Final ·
     * 07.00 WIB" (+ "· Lanjutan").
     *
     * @param array<string, mixed>|null $acara
     */
    public static function kop(string $nama, string $judul, string $hari, ?array $acara = null, bool $lanjutan = false, string $kertas = KertasPdf::A4): string
    {
        return view('admin/buku_acara_pdf/_kepala', [
            'nama'     => $nama,
            'acara'    => array_values(array_filter([PdfHariLomba::namaAcara(), mb_strtoupper(PdfHariLomba::seriTahun())], static fn (string $b): bool => $b !== '')),
            'judul'    => $judul,
            'hari'     => $hari,
            'isi'      => $acara,
            'lanjutan' => $lanjutan,
            'garis'    => str_repeat('=', BingkaiBuku::lebarGaris($kertas, self::UKURAN_HURUF)),
            'ukuran'   => self::UKURAN_HURUF,
        ], ['saveData' => false, 'debug' => false]);
    }

    /**
     * "Acara 102  Tolak Peluru Putra · KU 12" (tanpa kode: judul saja).
     *
     * @param array{kode: int|null, judul: string} $acara
     */
    public static function judulAcara(array $acara): string
    {
        return ($acara['kode'] === null ? '' : 'Acara ' . $acara['kode'] . '  ') . $acara['judul'];
    }

    /**
     * "Final · 07.00 WIB", ditambah "· Lanjutan" untuk halaman sambungan.
     *
     * @param array{babak: string, jam: string|null} $acara
     */
    public static function babakAcara(array $acara, bool $lanjutan = false): string
    {
        return implode(' · ', array_filter([$acara['babak'], $acara['jam'] === null ? '' : jam_id($acara['jam']) . ' WIB', $lanjutan ? self::LANJUTAN : '']));
    }

    /**
     * HTML jadwal satu hari. `$hal` null = tanpa kolom Hal.
     *
     * @param array<string, mixed>    $hari
     * @param array<string, int>|null $hal
     */
    public static function htmlJadwal(array $hari, ?array $hal, string $kertas = KertasPdf::A4): string
    {
        return view('admin/buku_acara_pdf/_jadwal', ['hari' => $hari, 'hal' => $hal, 'upp' => self::sebutanUpp(), 'ishoma' => self::ishoma(), 'judulUpp' => self::judulUpp()], ['saveData' => false, 'debug' => false]);
    }

    /**
     * Singkatan UPP di kolom Acara (label laporan Istilah, K321).
     */
    public static function sebutanUpp(): string
    {
        return Istilah::laporan('upp');
    }

    /**
     * Judul ringkasan UPP: "UPACARA PENGHORMATAN PEMENANG (UPP)" selama
     * kepanjangan UPP masih bawaan (sebutan buku panitia), selain itu
     * kepanjangan dan singkatan dari Istilah, huruf besar (K321).
     */
    public static function judulUpp(): string
    {
        $singkat = Istilah::laporan('upp');
        $panjang = Istilah::atau('upp_panjang', 'Upacara penghormatan pemenang', 'laporan');

        return mb_strtoupper(mb_strtolower($panjang) === mb_strtolower($singkat) ? $singkat : $panjang . ' (' . $singkat . ')');
    }

    /**
     * Baris ISHOMA: "ISHOMA — Istirahat, Sholat, dan Makan" (label laporan
     * Istilah, K321).
     */
    public static function ishoma(): string
    {
        return ButirJadwal::judul(['jenis' => 'ishoma'], '', 'laporan');
    }

    /**
     * HTML isi satu acara (kepala acara ada di kepala halaman). `$garis`
     * diisi untuk acara bersambung: judul acara ditulis di isi (F17-36).
     *
     * @param array<string, mixed> $acara
     */
    public static function htmlAcara(array $acara, ?PilihanBukuAcara $pilihan = null, ?string $garis = null): string
    {
        return view('admin/buku_acara_pdf/_acara', ['a' => $acara, 'belum' => self::BELUM_DIBAGI, 'pilihan' => $pilihan ?? new PilihanBukuAcara(), 'garis' => $garis], ['saveData' => false, 'debug' => false]);
    }

    // ---------- Nama berkas ----------

    /**
     * `BukuAcara_MilkLifeAthleticsChallenge_2026.pdf`, satu hari
     * `BukuAcara_20261209_…`, beberapa hari `BukuAcara_20261209-20261210_…`;
     * dengan pilihan ramping `BukuAcara_Ramping_20261209_…` (F17-36).
     *
     * @param list<string>|string|null $tanggal
     */
    public static function namaBerkas(array|string|null $tanggal = null, ?PilihanBukuAcara $pilihan = null): string
    {
        $hari = $tanggal === null ? [] : (array) $tanggal;

        return 'BukuAcara' . ($pilihan?->akhiranBerkas() ?? '') . ($hari === [] ? '' : '_' . implode('-', array_map(PdfHariLomba::rapat(...), $hari))) . PdfHariLomba::akhiranBerkas() . '.pdf';
    }

    /**
     * `JadwalCetak_MilkLifeAthleticsChallenge_2026.pdf`, satu hari `JadwalCetak_20261209_…`.
     */
    public static function namaBerkasJadwal(?string $tanggal = null): string
    {
        return 'JadwalCetak' . ($tanggal === null ? '' : '_' . PdfHariLomba::rapat($tanggal)) . PdfHariLomba::akhiranBerkas() . '.pdf';
    }

    /**
     * `LembarAcara_102_MilkLifeAthleticsChallenge_2026.pdf` (kode acara pertama, atau id babak).
     *
     * @param list<array<string, mixed>> $acara
     */
    public static function namaBerkasLembar(array $acara, int $babakId): string
    {
        $kode = $acara[0]['kode'] ?? null;

        return 'LembarAcara_' . ($kode === null ? 'Babak' . $babakId : (string) $kode) . PdfHariLomba::akhiranBerkas() . '.pdf';
    }
}
