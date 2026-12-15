<?php

namespace App\Libraries\Hasil;

use App\Libraries\HariLomba\BingkaiBuku;
use App\Libraries\HariLomba\PdfHariLomba;
use App\Libraries\HariLomba\PengaturanBuku;
use App\Libraries\Istilah;
use App\Libraries\KertasPdf;
use App\Libraries\Pendaftaran\Regu;
use App\Models\NomorLombaModel;
use CodeIgniter\Database\BaseConnection;
use DateTimeImmutable;
use Mpdf\HTMLParserMode;
use Mpdf\Mpdf;

/**
 * Buku Hasil (F15-15, K274, K285, K294): satu PDF hasil seluruh lomba bergaya
 * contoh Hasil POPDA Jateng 2026 dan Hasil Lengkap Jateng Open 2026 (keluaran
 * Hy-Tek), dengan tim berupa sekolah. Satu-satunya dokumen hasil; Buku Hasil
 * berbingkai Buku Acara (F15-21 lama) tidak dibuat.
 *
 * Isi (`pdf()`), A4 atau F4 tegak, Courier New 10 pt (K290):
 * 1. sampul Buku Hasil dari Pengaturan > Buku bila diunggah (`BingkaiBuku`);
 * 2. **daftar isi** per nomor dengan Hal. (dua lintasan,
 *    `BingkaiBuku::denganHal()`); babak yang belum terbit ditulis "belum
 *    terbit" di samping nomornya;
 * 3. **kop** tiga baris tebal rata tengah dengan logo kiri dan kanan dan
 *    garis `====`, sekali di halaman isi pertama;
 * 4. **hasil per nomor**, urut kelompok umur lalu urutan nomor (semua babak
 *    satu nomor berkumpul, bukan urut jam; K294, pengecualian K284 butir 2),
 *    bersambung dan dipisah garis `====`: "Event 3  KU 10 Putri Lari 60 m",
 *    lalu per babak yang terbit "Hasil – Penyisihan – Rabu 09/12/26 – Kode
 *    113". Isinya menurut Cara start (`tata`): heat dan lintasan (tabel per
 *    heat dengan angin, lalu peringkat gabungan; Q/q dan kalimat aturan
 *    lolos), start bersama (per kelompok lalu gabungan), lapangan (lalu seri
 *    percobaan dan angin per lompatan), Lompat Tinggi (tabel ketinggian
 *    O/X/P), regu (nama sekolah, "– Regu A" hanya bila sekolah itu punya
 *    dua regu, tanpa anggota; F17-23, K348),
 *    dan Trilomba utuh satu tabel sebaris per atlet (prestasi dan poin tiap
 *    komponen, lalu total; F17-21, K346); nomor komponen per komponen dengan
 *    poin, lalu rekap;
 * 5. **penutup**: perolehan medali per KU (urutan juknis: emas, perak,
 *    perunggu), kota dan tanggal, "Mengetahui", sampai dua penanda tangan
 *    dengan gambar tanda tangan bila diunggah.
 *
 * Cetak A4 dan F4: skala huruf sama dengan Buku Acara
 * (`BingkaiBuku::UKURAN_ISI` dan `UKURAN_KECIL`). Judul tidak tertinggal
 * sendiri di bawah halaman: judul nomor, judul babak, dan tabel pertamanya
 * satu blok; tiap heat, gabungan, seri percobaan, ketinggian, komponen, dan
 * KU perolehan medali satu blok dengan judulnya. Blok sampai `BARIS_UTUH`
 * baris pindah halaman utuh bila tidak muat; tabel yang lebih panjang
 * bersambung dengan judul kolom diulang dan judulnya tetap ikut baris
 * pertamanya. Tanda tangan satu blok.
 *
 * Babak dicetak bila nomornya terbit dan babaknya sudah berisi hasil. Juri
 * mengisi peringkat apa adanya (K197): peringkat gabungan = isian juri;
 * PL di tabel heat = urutan isian juri di heat itu. Prestasi ditulis gaya
 * contoh: titik desimal, jarak bersatuan m ("5.03m"). Label kolom dan kalimat
 * dari `Istilah::laporan()` (K273).
 *
 *     $buku = new BukuHasil();
 *     $data = $buku->data();                        // semua hari; $buku->data('2026-12-09') satu hari
 *     BukuHasil::pdf($data, 'f4')['pdf'];
 *     BukuHasil::pdfTersimpan($data, 'a4', null);   // memakai tembolok bila datanya sama
 */
final class BukuHasil
{
    public const BELUM_TERBIT = 'belum terbit';
    public const JUDUL_DAFTAR = 'DAFTAR ISI';
    public const JUDUL_MEDALI = 'PEROLEHAN MEDALI';
    public const KUNCI_MEDALI = 'medali';

    /**
     * Awalan kunci halaman judul hari di daftar isi Buku Lomba (F17-32).
     */
    public const KUNCI_HARI = 'hari-';
    public const KOSONG_NOMOR = 'Belum ada hasil.';

    /**
     * Nilai `?isi=` unduhan PDF "Hanya hasil terbaik" (F17-31, K357).
     */
    public const ISI_TERBAIK = 'terbaik';

    /**
     * Ukuran huruf isi (pt), seperti contoh; sama dengan Buku Acara
     * (`BingkaiBuku::UKURAN_ISI`).
     */
    public const UKURAN_HURUF = BingkaiBuku::UKURAN_ISI;

    /**
     * Margin atas halaman (mm): tanpa kepala berjalan, kop hanya sekali.
     */
    public const MARGIN_ATAS = 14;

    /**
     * Ruang paling sedikit (mm) di sisa halaman untuk memulai nomor baru,
     * babak baru, dan blok tanda tangan; kurang dari itu pindah halaman,
     * supaya judul tidak tertinggal sendirian dan kolom Hal. tepat.
     */
    public const RUANG_NOMOR = 50;

    public const RUANG_BABAK = 32;

    public const RUANG_TTD = 95;

    /**
     * Tabel sampai sekian baris cetak (baris hasil ditambah baris anggota
     * regu dan rincian Trilomba) dicetak utuh bersama judulnya: bila tidak
     * muat di sisa halaman, pindah ke halaman berikutnya. Tabel yang lebih
     * panjang bersambung dengan judul kolom diulang, supaya buku tidak banyak
     * ruang kosong.
     */
    public const BARIS_UTUH = 12;

    /**
     * Ketinggian Lompat Tinggi per baris tabel.
     */
    public const TINGGI_PER_BARIS = 8;

    /**
     * Versi tata letak; naikkan bila bentuk PDF berubah supaya tembolok lama tidak dipakai.
     */
    public const VERSI = 5;

    /**
     * Folder tembolok PDF.
     */
    public const FOLDER_TEMBOLOK = WRITEPATH . 'cache/buku-hasil/';

    /**
     * Nama hari pendek untuk judul babak dan kop.
     */
    private const NAMA_HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    /**
     * Jenis babak (`HasilLomba::JENIS_BABAK`) => kunci istilah.
     */

    private BaseConnection $db;
    private HasilLomba $hasil;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db    = $db ?? db_connect();
        $this->hasil = new HasilLomba($this->db);
    }

    // ---------- Data ----------

    /**
     * Data buku: nomor ("event") dengan babak yang terbit, babak yang belum
     * terbit, perolehan medali per KU, dan hari yang tercakup. `$tanggal`
     * membatasi ke babak di satu hari, `$nomorId` ke satu nomor (halaman
     * hasil per nomor di web, F15-16). Nomor event tetap sama di buku satu
     * hari, satu nomor, dan semua hari. `$belumTerbit` ikut mencetak babak
     * berisi dari nomor yang belum terbit (PDF hasil satu nomor di panel,
     * F15-26). `$tanpaKomponen` (hasil publik, F17-24, K349) melewati nomor
     * komponen Trilomba, termasuk dari penomoran Event; poinnya tetap di
     * tabel Trilomba gabungan. `$sampai` (Buku Lomba, F17-32, K358): juara
     * di perolehan medali hanya dari Final sampai tanggal itu.
     *
     * Tiap nomor juga membawa `terbit` dan `belum_babak` (id, nama, dan
     * final babak tanpa hasil) untuk pemeriksaan Buku Lomba, serta
     * `ada_final` untuk pilihan tampilan (`TampilanHasil`).
     *
     * @return array{tanggal: string|null, hari: list<string>, event: list<array<string, mixed>>, medali: list<array{label: string, baris: list<array<string, mixed>>}>}
     */
    public function data(?string $tanggal = null, ?int $nomorId = null, bool $belumTerbit = false, bool $tanpaKomponen = false, ?string $sampai = null): array
    {
        $jadwal = [];

        foreach ((new JadwalPertandingan($this->db))->semua(true) as $b) {
            // Trilomba gabungan ikut hari komponen terakhirnya (F17-21, K346).
            $jadwal[$b['id']] = $b;
        }

        $komponen = [];

        foreach ((new ButirJadwal($this->db))->semua() as $u) {
            if ($u['jenis'] === 'komponen' && $u['babak_id'] !== null) {
                $komponen[$u['babak_id']][mb_strtolower($u['komponen'])] = $u['nomor_acara'];
            }
        }

        $event = [];
        $hari  = [];
        $juara = [];
        $no    = 0;

        foreach ($this->hasil->daftarNomor() as $ku) {
            foreach ($ku['nomor'] as $n) {
                if (! $n['dilombakan'] || $n['babak'] === 0 || ($tanpaKomponen && $n['gabung_ke'] !== null)) {
                    continue;
                }

                $no++;

                if ($nomorId !== null && $n['id'] !== $nomorId) {
                    continue;
                }

                $nomor = $this->hasil->nomor($n['id']);

                if ($nomor === null) {
                    continue;
                }

                $semua = $this->hasil->semuaBabak($nomor);
                $cetak = [];
                $belum = [];
                $kosong = [];
                $tahun = null;

                foreach ($semua as $b) {
                    $j   = $jadwal[$b['id']] ?? null;
                    $tgl = $j['tanggal'] ?? null;

                    if ($tanggal !== null && $tgl !== $tanggal) {
                        continue;
                    }

                    if ($tgl !== null) {
                        $hari[$tgl] = true;
                    }

                    if (($nomor['terbit_pada'] === null && ! $belumTerbit) || ! self::adaIsi($b['hasil'])) {
                        $belum[]  = self::namaBabak($b['nama']);
                        $kosong[] = ['id' => (int) $b['id'], 'nama' => self::namaBabak($b['nama']), 'final' => (bool) $b['final']];

                        continue;
                    }

                    $tahun ??= $this->tahunLahir($nomor);
                    $babak   = $this->babak($nomor, $b, $semua, $tgl, $komponen[$b['id']] ?? [], $tahun) + ['jam' => $j['jam'] ?? null];
                    $cetak[] = $babak;

                    // Nomor komponen tidak ikut tabel medali; juaranya dari nomor gabungan (F17-01, K330).
                    if ($b['final'] && $n['gabung_ke'] === null && ($sampai === null || ($tgl !== null && $tgl <= $sampai))) {
                        foreach ($b['hasil'] as $h) {
                            if ($h['peringkat'] !== null && $h['peringkat'] >= 1 && $h['peringkat'] <= 3) {
                                $juara[] = ['peringkat' => $h['peringkat'], 'kelompok_umur_id' => $ku['id'], 'kelompok_umur' => $ku['nama'], 'sekolah' => $h['sekolah'], 'npsn' => $h['npsn'], 'pendaftaran_id' => $h['pendaftaran_id']];
                            }
                        }
                    }
                }

                if ($cetak === [] && $belum === []) {
                    continue;
                }

                $event[] = [
                    'kunci' => 'nomor-' . $nomor['id'],
                    'id'    => (int) $nomor['id'],
                    'no'    => $no,
                    'judul' => self::judulNomor($nomor),
                    'babak' => $cetak,
                    'belum' => $belum,
                    'terbit' => $nomor['terbit_pada'] !== null,
                    'belum_babak' => $kosong,
                    // Untuk pilihan Final saja (F17-35): nomor ini punya babak final (di hari mana pun).
                    'ada_final' => in_array(true, array_column($semua, 'final'), true),
                ];
            }
        }

        $medali = [];

        foreach (Klasemen::hitung($juara, Klasemen::MEDALI) as $k) {
            $medali[] = ['label' => $k['label'], 'baris' => array_map(static fn (array $r): array => [
                'peringkat' => $r['peringkat'], 'sekolah' => $r['sekolah'], 'emas' => $r['emas'], 'perak' => $r['perak'], 'perunggu' => $r['perunggu'], 'jumlah' => $r['jumlah'],
            ], $k['baris'])];
        }

        $hari = array_keys($hari);
        sort($hari);

        return ['tanggal' => $tanggal, 'hari' => $hari, 'event' => $event, 'medali' => $medali];
    }

    /**
     * Ada baris berprestasi atau berketerangan (DNS, DNF, …)?
     *
     * @param list<array<string, mixed>> $hasil
     */
    private static function adaIsi(array $hasil): bool
    {
        foreach ($hasil as $h) {
            if ($h['prestasi'] !== null || $h['keterangan'] !== null) {
                return true;
            }
        }

        return false;
    }

    /**
     * Satu babak siap cetak.
     *
     * @param array<string, mixed>       $nomor    `HasilLomba::nomor()`
     * @param array<string, mixed>       $b        satu babak `HasilLomba::semuaBabak()`
     * @param list<array<string, mixed>> $semua    semua babak nomor itu
     * @param array<string, int|null>    $komponen nama komponen (huruf kecil) => kode jadwal
     * @param array<string, mixed>       $tahun    `tahunLahir()`
     *
     * @return array<string, mixed>
     */
    private function babak(array $nomor, array $b, array $semua, ?string $tanggal, array $komponen, array $tahun): array
    {
        $detail = $this->hasil->babak($b['id']);
        $cara   = CaraStart::dari($nomor['cara_start'] ?? null);
        $jenis  = (string) $nomor['jenis_hasil'];
        $beregu = $nomor['jenis'] === 'beregu';
        $tata   = match (true) {
            $jenis === JenisHasil::MULTI                => 'multi',
            LompatTinggi::adalah($nomor)                => 'tinggi',
            CaraStart::pakaiLintasan($cara, $jenis)     => CaraStart::LINTASAN,
            $cara === CaraStart::BERSAMA                => CaraStart::BERSAMA,
            default                                     => CaraStart::LAPANGAN,
        };
        $baris = array_map(fn (array $h): array => $this->baris($h, $nomor, $tahun, $b['final']), $b['hasil']);

        $babak = [
            'id'        => $b['id'],
            'judul'     => self::judulBabak($b['nama'], $tanggal, $b['nomor_acara']),
            'nama'      => self::namaBabak($b['nama']),
            'tanggal'   => $tanggal,
            'kode'      => $b['nomor_acara'],
            'final'     => $b['final'],
            'tata'      => $tata,
            'beregu'    => $beregu,
            'prestasi'  => $tata === 'tinggi' ? Istilah::laporan('tinggi') : self::labelPrestasi($jenis),
            'baris'     => $baris,
            'heat'      => [],
            'sebutan'   => $tata === CaraStart::BERSAMA ? Istilah::laporan('kelompok_start') : Istilah::laporan('heat'),
            'gabungan'  => '',
            'aturan'    => '',
            'angin'     => '',
            'percobaan' => 0,
            'ketinggian' => [],
            'komponen'  => [],
            // Trilomba utuh satu tabel: prestasi dan poin tiap komponen sebaris, lalu total (F17-21, K346).
            'satu_tabel' => false,
            'kolom_komponen' => [],
            // Catatan pemeriksaan di bawah judul babak (Buku Lomba, F17-32, K358).
            'catatan' => '',
        ];

        if ($tata === CaraStart::LINTASAN || $tata === CaraStart::BERSAMA) {
            $anginHeat = $tata === CaraStart::LINTASAN && Angin::perHeat($nomor) ? ($detail['angin_seri'] ?? []) : [];
            $tujuan    = $tata === CaraStart::LINTASAN && ! $b['final'] ? self::babakTujuan($b, $semua) : null;
            $tanda     = $tujuan === null ? [] : array_fill_keys(array_column($tujuan['hasil'], 'kunci'), true);
            $perSeri   = [];

            foreach ($baris as $r) {
                $perSeri[$r['seri'] ?? 0][] = $r;
            }

            ksort($perSeri);
            $heat = array_filter(array_keys($perSeri), static fn (int $s): bool => $s > 0);

            if (count($heat) <= 1) {
                $babak['angin'] = (string) ($anginHeat[$heat === [] ? 1 : reset($heat)] ?? '');
                $babak['baris'] = self::pasangTanda([array_map(static fn (array $r): array => ['pl' => $r['peringkat']] + $r, $baris)], $tanda, $babak['aturan'])[0];
            } else {
                $kelompok = [];

                foreach ($perSeri as $s => $isi) {
                    $kelompok[$s] = self::plHeat($isi);
                }

                // Aturan lolos Q kedatangan + q waktu (K406); tanpa aturan semua q (K371).
                $lolos    = $tujuan === null ? null : AturanLolos::pilih($nomor, $tujuan['final'] ? 'Final' : HasilLomba::jenisBabak($tujuan['nama']), count($heat));
                $kelompok = self::pasangTanda($kelompok, $tanda, $babak['aturan'], (int) ($lolos['juara'] ?? 0));

                foreach ($kelompok as $s => $isi) {
                    $babak['heat'][] = ['judul' => $s === 0 ? 'Tanpa ' . mb_strtolower($babak['sebutan']) : $babak['sebutan'] . ' ' . $s, 'angin' => (string) ($anginHeat[$s] ?? ''), 'baris' => $isi];
                }

                // Peringkat gabungan semua heat: isian juri (K197) dengan tanda lolos yang sama.
                $tandaKunci = [];

                foreach ($kelompok as $isi) {
                    foreach ($isi as $r) {
                        $tandaKunci[$r['kunci']] = $r['tanda'];
                    }
                }

                $babak['baris']    = array_map(static fn (array $r): array => ['pl' => $r['peringkat'], 'tanda' => $tandaKunci[$r['kunci']] ?? ''] + $r, $baris);
                $babak['gabungan'] = $b['final'] || $tata === CaraStart::BERSAMA ? Istilah::laporan('hasil_gabungan') : DokumenHasil::AWAL_GABUNGAN . mb_strtolower($babak['sebutan']);
            }
        } elseif ($tata === 'multi') {
            $babak['baris']    = array_map(static fn (array $r): array => ['pl' => $r['peringkat']] + $r, $baris);
            $babak['komponen'] = self::komponen($nomor, $baris, $komponen);

            if (HasilLomba::hanyaFinal($nomor)) {
                $babak['satu_tabel']     = true;
                $babak['kolom_komponen'] = array_map(static fn (array $k): array => ['nama' => (string) $k['nama'], 'label' => self::labelPrestasi((string) $k['jenis'])], array_values((array) $nomor['komponen']));
            }
        } else {
            $babak['baris'] = array_map(static fn (array $r): array => ['pl' => $r['peringkat']] + $r, $baris);

            if ($tata === 'tinggi') {
                $babak['ketinggian'] = array_values(array_filter($detail['ketinggian'] ?? [], static function (int $cm) use ($baris): bool {
                    foreach ($baris as $r) {
                        if (($r['tinggi'][$cm] ?? '') !== '') {
                            return true;
                        }
                    }

                    return false;
                }));
            } elseif ($jenis === JenisHasil::JARAK) {
                $ada = false;

                foreach ($baris as $r) {
                    $ada = $ada || implode('', $r['percobaan']) !== '';
                }

                $babak['percobaan'] = $ada ? max(array_map(static fn (array $r): int => count($r['percobaan']), $baris)) : 0;
            }
        }

        return $babak;
    }

    /**
     * Satu baris hasil siap cetak.
     *
     * @param array<string, mixed> $h     satu baris `HasilLomba::hasilBabak()`
     * @param array<string, mixed> $nomor `HasilLomba::nomor()`
     * @param array<string, mixed> $tahun `tahunLahir()`
     *
     * @return array<string, mixed>
     */
    private function baris(array $h, array $nomor, array $tahun, bool $final): array
    {
        $jenis  = (string) $nomor['jenis_hasil'];
        $kode   = $h['keterangan'];
        $beregu = $nomor['jenis'] === 'beregu';

        // Kode di sel prestasi, DQ dengan pasalnya: "DQ (TR16.8)", "5.20m r" (K298).
        $teksKode = Peringkat::teks($kode, $h['pasal'] ?? null, 'laporan');

        if ($kode !== null && Peringkat::tanpaPeringkat($kode)) {
            $prestasi = $teksKode;
        } else {
            $prestasi = self::tulisPrestasi((string) $h['prestasi_teks'], $jenis) . ($teksKode === '' ? '' : ' ' . $teksKode);
        }

        $komponen = (array) ($nomor['komponen'] ?? []);
        $rincian  = [];
        $kolom    = [];

        foreach ($h['rincian'] ?? [] as $i => $k) {
            $nilai     = $k['prestasi'] === '' ? '--' : self::tulisPrestasi($k['prestasi'], (string) ($komponen[$i]['jenis'] ?? JenisHasil::POIN));
            $rincian[] = $k['nama'] . ' ' . $nilai . ' (' . $k['poin'] . ')';
            $kolom[$i] = ['nilai' => $nilai, 'poin' => (int) $k['poin']];
        }

        return [
            'kunci'     => (string) $h['kunci'],
            'peringkat' => $h['peringkat'],
            'seri'      => $h['seri'],
            'juara'     => $final && $h['peringkat'] !== null && $h['peringkat'] >= 1 && $h['peringkat'] <= 3,
            'bib'       => (string) ($h['nomor_dada'] ?? ''),
            // Regu: nama sekolah, "– Regu A" hanya bila sekolah itu punya dua regu (`HasilLomba::namaRegu()`, F17-23, K348).
            'nama'      => (string) $h['nama'],
            'yr'        => $beregu ? '' : (string) ($tahun['atlet'][$h['kunci']] ?? ''),
            'sekolah'   => (string) $h['sekolah'],
            'prestasi'  => trim($prestasi),
            // Rekor kejuaraan di kolom sendiri tanpa judul, supaya prestasi tetap lurus (K295).
            'rekor'     => empty($h['rekor']) ? '' : Istilah::laporan('rekor'),
            'tanda'     => '',
            // Hasil regu tanpa nama anggota (F17-23, K348).
            'anggota'   => [],
            'percobaan' => array_map(static fn (string $p): string => self::tulisPrestasi($p, JenisHasil::POIN), $h['percobaan_teks'] ?? []),
            'angin'     => array_map('strval', $h['angin_teks'] ?? []),
            'tinggi'    => $h['ketinggian'] ?? [],
            // Urutan tanding ulang Lompat Tinggi (K400), kosong bila tidak ada.
            'ulang'     => ($h['tanding_ulang'] ?? null) === null ? '' : (string) $h['tanding_ulang'],
            'rincian'   => $h['rincian'] ?? [],
            // Trilomba: "Lari 60 m 9.87 (512) · Lompat Jauh 3.45m (400)".
            'rincian_teks' => implode(' · ', $rincian),
            // Kolom per komponen tabel satu baris Trilomba (F17-21), berkunci indeks komponen.
            'rincian_kolom' => $kolom,
        ];
    }

    /**
     * PL tiap baris satu heat: urutan isian juri di heat itu (peringkat sama
     * = PL sama); tanpa peringkat = kosong.
     *
     * @param list<array<string, mixed>> $baris urut peringkat isian
     *
     * @return list<array<string, mixed>>
     */
    public static function plHeat(array $baris): array
    {
        $ke    = 0;
        $akhir = null;
        $pl    = null;

        foreach ($baris as $i => $r) {
            if ($r['peringkat'] === null) {
                $baris[$i]['pl'] = null;

                continue;
            }

            $ke++;

            if ($r['peringkat'] !== $akhir) {
                $pl    = $ke;
                $akhir = $r['peringkat'];
            }

            $baris[$i]['pl'] = $pl;
        }

        return $baris;
    }

    /**
     * Tanda lolos dari yang dipilih panitia (K196). Babak satu heat: n =
     * banyak peringkat teratas berurutan yang lolos, bertanda Q; yang lolos
     * lainnya bertanda q (m orang); kalimat aturan lolos diisi n dan m.
     * Babak beberapa heat berperingkat gabungan (K336): yang lolos diambil
     * dari prestasi gabungan semua heat, bukan terbaik tiap heat, jadi
     * semuanya bertanda q dan kalimatnya "m prestasi terbaik gabungan semua
     * heat (q)" (K371). Bila nomor punya aturan lolos dengan kedatangan
     * teratas tiap heat (`$juara` > 0, K406), yang lolos dengan kedatangan
     * 1 sampai `$juara` di heatnya bertanda Q, sisanya q, dan kalimatnya
     * "n terbaik tiap heat (Q) dan m prestasi terbaik berikutnya (q)".
     *
     * @param array<int, list<array<string, mixed>>> $kelompok heat => baris berkolom `pl`
     * @param array<string, true>                    $lolos    kunci yang lolos
     * @param int                                    $juara    kedatangan teratas tiap heat yang Q menurut aturan lolos (`AturanLolos`), 0 = tanpa
     *
     * @return array<int, list<array<string, mixed>>>
     */
    public static function pasangTanda(array $kelompok, array $lolos, string &$aturan, int $juara = 0): array
    {
        foreach ($kelompok as $s => $isi) {
            foreach ($isi as $i => $r) {
                $kelompok[$s][$i]['tanda'] = '';
            }
        }

        if ($lolos === []) {
            return $kelompok;
        }

        $heat = array_filter(array_keys($kelompok), static fn (int $s): bool => $s > 0);

        if (count($heat) > 1) {
            $m = 0;

            foreach ($kelompok as $s => $isi) {
                foreach ($isi as $i => $r) {
                    if (isset($lolos[$r['kunci']])) {
                        $q                         = $juara > 0 && $s > 0 && $r['pl'] !== null && $r['pl'] <= $juara;
                        $kelompok[$s][$i]['tanda'] = Istilah::laporan($q ? 'lolos_peringkat' : 'lolos_waktu');
                        $m += $q ? 0 : 1;
                    }
                }
            }

            $aturan = $juara > 0 ? Istilah::laporan('aturan_lolos', ['n' => $juara, 'm' => $m]) : Istilah::laporan('aturan_lolos_gabungan', ['m' => $m]);

            return $kelompok;
        }

        $n = null;

        foreach ($kelompok as $isi) {
            $urut = array_values(array_filter($isi, static fn (array $r): bool => $r['pl'] !== null));
            usort($urut, static fn (array $a, array $b): int => $a['pl'] <=> $b['pl']);
            $k = 0;

            while (isset($urut[$k]) && isset($lolos[$urut[$k]['kunci']])) {
                $k++;
            }

            if ($urut !== []) {
                $n = $n === null ? $k : min($n, $k);
            }
        }

        $n ??= 0;
        $m = 0;

        foreach ($kelompok as $s => $isi) {
            foreach ($isi as $i => $r) {
                if (! isset($lolos[$r['kunci']])) {
                    continue;
                }

                $q                         = $r['pl'] !== null && $r['pl'] <= $n;
                $kelompok[$s][$i]['tanda'] = $q ? Istilah::laporan('lolos_peringkat') : Istilah::laporan('lolos_waktu');
                $m += $q ? 0 : 1;
            }
        }

        $aturan = Istilah::laporan('aturan_lolos', ['n' => $n, 'm' => $m]);

        return $kelompok;
    }

    /**
     * Tanda lolos (Q/q) yang tercetak di `data()`, untuk kolom Lolos Excel
     * hasil (F17-59, K408): id babak => kunci peserta => tanda. Hanya baris
     * bertanda; sumbernya sama dengan PDF, jadi ikut aturan lolos (K406),
     * label Istilah, dan pilihan tanpa tanda lolos.
     *
     * @param array<string, mixed> $data `data()`
     *
     * @return array<int, array<string, string>>
     */
    public static function tandaLolos(array $data): array
    {
        $tanda = [];

        foreach ((array) ($data['event'] ?? []) as $e) {
            foreach ((array) $e['babak'] as $b) {
                $semua = [(array) $b['baris']];

                foreach ((array) ($b['heat'] ?? []) as $h) {
                    $semua[] = (array) $h['baris'];
                }

                foreach ($semua as $baris) {
                    foreach ($baris as $r) {
                        if ((string) ($r['tanda'] ?? '') !== '') {
                            $tanda[(int) $b['id']][(string) $r['kunci']] = (string) $r['tanda'];
                        }
                    }
                }
            }
        }

        return $tanda;
    }

    /**
     * Babak sesudah babak ini yang pertama berpeserta, tempat yang lolos
     * masuk (seperti `SeriLintasan::lolosDari()`, K196), atau `null`.
     *
     * @param array<string, mixed>       $babak
     * @param list<array<string, mixed>> $semua `HasilLomba::semuaBabak()`
     *
     * @return array<string, mixed>|null
     */
    private static function babakTujuan(array $babak, array $semua): ?array
    {
        $lewat = false;

        foreach ($semua as $b) {
            if ($lewat && $b['hasil'] !== []) {
                return $b;
            }

            $lewat = $lewat || $b['id'] === $babak['id'];
        }

        return null;
    }

    /**
     * Tabel tiap komponen Trilomba: prestasi dan poin per atlet, urut poin
     * terbanyak (tanpa peringkat, K197), dan kode jadwal komponen bila ada.
     *
     * @param array<string, mixed>       $nomor
     * @param list<array<string, mixed>> $baris
     * @param array<string, int|null>    $kode  nama komponen (huruf kecil) => kode jadwal
     *
     * @return list<array{nama: string, kode: int|null, label: string, baris: list<array<string, mixed>>}>
     */
    private static function komponen(array $nomor, array $baris, array $kode): array
    {
        $hasil = [];

        foreach ((array) ($nomor['komponen'] ?? []) as $i => $k) {
            $isi = [];

            foreach ($baris as $r) {
                $rinci = $r['rincian'][$i] ?? null;

                if ($rinci === null) {
                    continue;
                }

                $isi[] = ['nilai' => $rinci['prestasi'] === '' ? '--' : self::tulisPrestasi($rinci['prestasi'], $k['jenis']), 'poin' => (int) $rinci['poin']] + $r;
            }

            usort($isi, static fn (array $a, array $b): int => $b['poin'] <=> $a['poin']);
            $hasil[] = ['nama' => (string) $k['nama'], 'kode' => $kode[mb_strtolower((string) $k['nama'])] ?? null, 'label' => self::labelPrestasi((string) $k['jenis']), 'baris' => $isi];
        }

        return $hasil;
    }

    /**
     * Tahun lahir dua angka (YR) atlet nomor individu, dan anggota inti tiap
     * regu nomor beregu ("Nama", YR), urut BIB lalu nama. Regu tanpa anggota
     * inti memakai semua anggotanya.
     *
     * @param array<string, mixed> $nomor
     *
     * @return array{atlet: array<string, string>, anggota: array<string, list<array{nama: string, yr: string}>>}
     */
    private function tahunLahir(array $nomor): array
    {
        $atlet   = [];
        $anggota = [];
        $semua   = [];

        foreach ($this->db->table('atlet_nomor an')
            ->select('a.id, a.pendaftaran_id, a.nama, a.tanggal_lahir, an.regu, an.peran')
            ->join('atlet a', 'a.id = an.atlet_id')
            ->where('an.nomor_lomba_id', $nomor['id'])
            ->orderBy('a.nomor_dada IS NULL', '', false)->orderBy('a.nomor_dada')->orderBy('a.nama')
            ->get()->getResultArray() as $a) {
            $yr = $a['tanggal_lahir'] === null ? '' : substr((string) $a['tanggal_lahir'], 2, 2);

            if ($a['regu'] === null) {
                $atlet['a:' . $a['id']] = $yr;

                continue;
            }

            $kunci           = 'r:' . $a['pendaftaran_id'] . ':' . $a['regu'];
            $satu            = ['nama' => (string) $a['nama'], 'yr' => $yr];
            $semua[$kunci][] = $satu;

            if ($a['peran'] === Regu::INTI) {
                $anggota[$kunci][] = $satu;
            }
        }

        foreach ($semua as $kunci => $isi) {
            $anggota[$kunci] ??= $isi;
        }

        // Atlet yang tidak lagi terdaftar di nomor ini (misalnya diganti) tetap punya tahun lahir.
        if ($nomor['jenis'] !== 'beregu') {
            foreach ($this->db->table('hasil h')->select('a.id, a.tanggal_lahir')->join('babak b', 'b.id = h.babak_id')->join('atlet a', 'a.id = h.atlet_id')
                ->where('b.nomor_lomba_id', $nomor['id'])->get()->getResultArray() as $a) {
                $atlet['a:' . $a['id']] ??= $a['tanggal_lahir'] === null ? '' : substr((string) $a['tanggal_lahir'], 2, 2);
            }
        }

        return ['atlet' => $atlet, 'anggota' => $anggota];
    }

    // ---------- Teks ----------

    /**
     * Prestasi gaya contoh: titik desimal, jarak bersatuan m. "5,03" => "5.03m",
     * "1:05,20" => "1:05.20". Waktu gaya panitia ("01'05"20", K296) kembali ke
     * format lama dulu, sehingga Buku Hasil dan lembar resmi tidak berubah.
     * Teks lain (X, -, poin) tetap.
     */
    public static function tulisPrestasi(string $teks, string $jenis): string
    {
        if ($teks === '') {
            return '';
        }

        $teks = str_replace(',', '.', Prestasi::keResmi($teks));

        return $jenis === JenisHasil::JARAK && preg_match('/^\d/', $teks) === 1 ? $teks . 'm' : $teks;
    }

    /**
     * Judul kolom prestasi menurut jenis hasil (Pengaturan > Istilah).
     */
    public static function labelPrestasi(string $jenis): string
    {
        return Istilah::laporan(match ($jenis) {
            JenisHasil::WAKTU => 'waktu',
            JenisHasil::JARAK => 'jarak',
            JenisHasil::POIN, JenisHasil::MULTI => 'poin',
            default           => 'prestasi',
        });
    }

    /**
     * Lebar kolom (mm) yang memuat judulnya tanpa turun baris, paling sedikit
     * `$minimal`: Courier New `UKURAN_HURUF` pt selebar 0,6 em per huruf,
     * ditambah padding sel. Judul kolom dari Pengaturan > Istilah bisa
     * pendek (RANK, YR) atau panjang (Peringkat, Tahun lahir), K295.
     */
    public static function lebarKolom(string $judul, int $minimal): int
    {
        $huruf = self::UKURAN_HURUF * 0.6 * 25.4 / 72;

        return max($minimal, (int) ceil(mb_strlen($judul) * $huruf + 2.5));
    }

    /**
     * "KU 12 Putri Lari 60 m" (kelompok umur, kategori, nama nomor).
     *
     * @param array<string, mixed> $nomor `HasilLomba::nomor()`
     */
    public static function judulNomor(array $nomor): string
    {
        $kategori = (string) ($nomor['kategori'] ?? '');
        $akhiran  = $kategori === 'mix' ? 'mixed' : $kategori;
        $nama     = $akhiran === '' ? (string) $nomor['nama'] : (string) preg_replace('/\s+' . preg_quote($akhiran, '/') . '$/iu', '', (string) $nomor['nama']);
        // Bentuk judul sama dengan halaman lain: Putra, Putri, Mixed, atau label Istilah (K398 butir 8).
        $label    = in_array($kategori, ['putra', 'putri', 'mix'], true) ? Istilah::jenisKelamin($kategori, NomorLombaModel::KATEGORI[$kategori], 'laporan') : '';

        return trim(preg_replace('/\s+/u', ' ', $nomor['kelompok_umur'] . ' ' . $label . ' ' . $nama) ?? '');
    }

    /**
     * Nama babak dengan istilah laporan (Penyisihan, Semi final, Final).
     */
    public static function namaBabak(string $nama): string
    {
        return Istilah::babak($nama, 'laporan');
    }

    /**
     * "Hasil – Penyisihan – Rabu 09/12/26 – Kode 113" (K274 butir 1, K294);
     * tanggal dan kode dilewati bila kosong.
     */
    public static function judulBabak(string $nama, ?string $tanggal, ?int $kode): string
    {
        return implode(' – ', array_filter(['Hasil', self::namaBabak($nama), $tanggal === null ? '' : self::hariPendek($tanggal), $kode === null ? '' : 'Kode ' . $kode], static fn (string $b): bool => $b !== ''));
    }

    /**
     * "Rabu 09/12/26".
     */
    public static function hariPendek(string $tanggal): string
    {
        $waktu = DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal);

        return $waktu === false ? $tanggal : self::NAMA_HARI[(int) $waktu->format('w')] . ' ' . $waktu->format('d/m/y');
    }

    /**
     * Tiga baris kop: nama kejuaraan, nama dokumen, tempat dan tanggal.
     *
     * @param list<string> $hari    hari buku, untuk tanggal bila tanggal acara belum diatur
     * @param string       $dokumen nama dokumen baris kedua (Buku Lomba: "HASIL LOMBA", F17-32)
     *
     * @return list<string>
     */
    public static function barisKop(array $hari = [], string $dokumen = 'HASIL LENGKAP'): array
    {
        $mulai   = trim((string) setting('Acara.tanggal_mulai'));
        $selesai = trim((string) setting('Acara.tanggal_selesai'));
        $mulai   = preg_match('/^\d{4}-\d{2}-\d{2}$/D', $mulai) === 1 ? $mulai : ($hari[0] ?? '');
        $selesai = preg_match('/^\d{4}-\d{2}-\d{2}$/D', $selesai) === 1 ? $selesai : ($hari === [] ? $mulai : $hari[count($hari) - 1]);
        $tanggal = $mulai === '' ? '' : self::hariPendek($mulai) . ($selesai !== '' && $selesai !== $mulai ? ' s.d. ' . self::hariPendek($selesai) : '');
        $tempat  = mb_strtoupper(trim((string) setting('Acara.tempat')));

        return [
            PdfHariLomba::namaAcara(),
            trim($dokumen . ' ' . mb_strtoupper(PdfHariLomba::seriTahun())),
            implode(' - ', array_filter([$tempat, $tanggal], static fn (string $b): bool => $b !== '')),
        ];
    }

    /**
     * Kota dan tanggal penutup: "Kudus, 12 Desember 2026" (hari terakhir buku,
     * atau tanggal selesai acara).
     *
     * @param list<string> $hari
     */
    public static function kotaTanggal(array $hari): string
    {
        $selesai = $hari === [] ? trim((string) setting('Acara.tanggal_selesai')) : $hari[count($hari) - 1];

        return implode(', ', array_filter([PengaturanBuku::semua()['kota'], tanggal_id($selesai === '' ? null : $selesai)], static fn (string $b): bool => $b !== ''));
    }

    /**
     * Penanda tangan penutup; tanpa isian satu Technical Delegate kosong.
     *
     * @return list<array{jabatan: string, nama: string, gambar: string|null}>
     */
    public static function penandaTangan(): array
    {
        return PengaturanBuku::penandaTangan() ?: [['jabatan' => Istilah::laporan('technical_delegate'), 'nama' => '', 'gambar' => null]];
    }

    // ---------- PDF ----------

    /**
     * PDF Buku Hasil. `halaman` = kunci nomor (dan `medali`) => halaman awalnya.
     *
     * @param array<string, mixed> $data `data()`
     *
     * @return array{pdf: string, halaman: array<string, int>}
     */
    public static function pdf(array $data, string $kertas = KertasPdf::A4, ?string $sampul = null): array
    {
        $kertas = KertasPdf::sah($kertas);
        $sampul ??= PengaturanBuku::gambar('sampul_hasil');
        $garis  = self::garis($kertas);
        $kop    = self::kop($data, $kertas);
        $penutup = $data['medali'] !== [] || $data['event'] !== [];

        return BingkaiBuku::denganHal(static function (array $hal, array &$catat) use ($data, $kertas, $sampul, $garis, $kop, $penutup): Mpdf {
            $mpdf = BingkaiBuku::mpdf($kertas, ['margin_top' => self::MARGIN_ATAS, 'margin_header' => 0]);
            $mpdf->SetTitle('Buku Hasil');
            $ada = BingkaiBuku::tulisSampul($mpdf, $sampul);
            $mpdf->WriteHTML(self::view('_gaya', ['ukuran' => self::UKURAN_HURUF, 'kecil' => BingkaiBuku::UKURAN_KECIL]), HTMLParserMode::HEADER_CSS);
            BingkaiBuku::tulis($mpdf, BingkaiBuku::kaki() . '<htmlpageheader name="kosong"></htmlpageheader>');

            // Daftar isi, mulai halaman 1 setelah sampul.
            BingkaiBuku::tulis($mpdf, $ada ? self::pindah(true) : '<sethtmlpagefooter name="kaki" value="on" />');
            BingkaiBuku::tulis($mpdf, self::view('_daftar_isi', ['event' => $data['event'], 'hal' => $hal, 'medali' => $penutup, 'tanggal' => $data['tanggal'], 'labelBelum' => (string) ($data['label_belum'] ?? self::BELUM_TERBIT), 'tampilan' => (string) ($data['tampilan'] ?? '')]));

            // Isi: kop sekali, lalu nomor bersambung.
            BingkaiBuku::tulis($mpdf, self::pindah());
            // Judul nomor ditulis bersama tabel pertamanya, jadi halamannya dibaca dari penanda di judul.
            self::isi($data, $kop, $garis, 'Belum ada hasil yang terbit.', self::penulis($mpdf), static function (string $kunci) use ($mpdf, &$catat): void {
                BingkaiBuku::catatTanda($mpdf, $catat, $kunci);
            });

            if ($penutup) {
                self::ruang($mpdf, self::RUANG_NOMOR);
                // Judul perolehan medali satu blok dengan tabel KU pertama (`_medali.php`).
                $judul = '<div class="garis">' . $garis . '</div><div class="judul-nomor">' . BingkaiBuku::tanda(self::KUNCI_MEDALI) . esc(mb_strtoupper(Istilah::laporan('perolehan_medali'))) . '</div>'
                    // Buku Lomba: perolehan sampai hari terakhir yang dipilih (F17-32, K358).
                    . (empty($data['medali_sampai']) ? '' : '<div data-medali-sampai>Sampai ' . esc(JadwalPertandingan::namaHari((string) $data['medali_sampai'])) . '</div>');
                BingkaiBuku::tulis($mpdf, self::view('_medali', ['medali' => $data['medali'], 'awal' => $judul]));
                BingkaiBuku::catatTanda($mpdf, $catat, self::KUNCI_MEDALI);
                self::ruang($mpdf, self::RUANG_TTD);
                BingkaiBuku::tulis($mpdf, self::view('_ttd', ['kotaTanggal' => self::kotaTanggal($data['hari']), 'penanda' => self::penandaTangan()]));
            }

            return $mpdf;
        });
    }

    /**
     * PDF hasil satu nomor (F15-26, K298): isi dan gaya halaman Buku Hasil
     * untuk nomor itu saja (kop, judul "Event n", tabel per babak dan heat,
     * CR, kode di sel prestasi, angin, Q/q, percobaan, ketinggian,
     * Trilomba), tanpa sampul, daftar isi, perolehan medali, dan tanda
     * tangan; kaki sama dengan Buku Hasil.
     *
     * @param array<string, mixed> $data `data(null, $nomorId, …)`
     */
    public static function pdfNomor(array $data, string $kertas = KertasPdf::A4, string $judul = 'Hasil'): string
    {
        $kertas = KertasPdf::sah($kertas);
        $mpdf   = BingkaiBuku::mpdf($kertas, ['margin_top' => self::MARGIN_ATAS, 'margin_header' => 0]);
        $mpdf->SetTitle($judul);
        $mpdf->WriteHTML(self::view('_gaya', ['ukuran' => self::UKURAN_HURUF, 'kecil' => BingkaiBuku::UKURAN_KECIL]), HTMLParserMode::HEADER_CSS);
        BingkaiBuku::tulis($mpdf, BingkaiBuku::kaki() . '<sethtmlpagefooter name="kaki" value="on" />');
        self::isi($data, self::kop($data, $kertas), self::garis($kertas), self::KOSONG_NOMOR, self::penulis($mpdf), static function (string $kunci): void {});

        return $mpdf->Output('', 'S');
    }

    /**
     * HTML isi PDF hasil satu nomor (`pdfNomor()`) tanpa pindah halaman;
     * untuk pemeriksaan.
     *
     * @param array<string, mixed> $data
     */
    public static function htmlNomor(array $data, string $kertas = KertasPdf::A4): string
    {
        $html = '';
        self::isi($data, self::kop($data, KertasPdf::sah($kertas)), self::garis(KertasPdf::sah($kertas)), self::KOSONG_NOMOR, static function (string $bagian) use (&$html): void {
            $html .= $bagian;
        }, static function (string $kunci): void {});

        return $html;
    }

    /**
     * Kop, lalu tiap nomor yang punya babak tercetak: garis `====` (kecuali
     * nomor pertama), judul "Event n", dan babaknya. Garis dan judul nomor
     * ditulis di dalam babak pertama, satu blok dengan judul babak dan tabel
     * pertamanya (`hasil/buku_hasil_pdf`, `$awal`), supaya judul tidak
     * tertinggal sendiri di bawah halaman. `$tulis` menerima HTML dan ruang
     * (mm) yang dibutuhkan sebelum bagian itu; `$catat` menerima kunci nomor
     * setelah babak pertamanya ditulis (judul membawa `BingkaiBuku::tanda()`).
     *
     * @param array<string, mixed>       $data
     * @param callable(string, int): void $tulis
     * @param callable(string): void     $catat
     */
    private static function isi(array $data, string $kop, string $garis, string $kosong, callable $tulis, callable $catat): void
    {
        // Tanda CR dan teks peringkat gabungan bisa dimatikan di dokumen (F17-27, K351).
        $data = DokumenHasil::bersihkan($data);
        $tulis($kop, 0);
        $pertama = true;
        $hari    = null;

        foreach ($data['event'] as $e) {
            // Nomor tanpa babak tercetak hanya ada di daftar isi.
            if ($e['babak'] === []) {
                continue;
            }

            // Buku Lomba (F17-32, K358): tiap hari mulai di halaman baru dengan judul hari.
            if (isset($e['hari']) && $e['hari'] !== $hari) {
                $tulis(($pertama ? '' : self::pindah()) . '<div class="kop-baris" data-judul-hari="' . esc((string) $e['hari'], 'attr') . '">' . esc(mb_strtoupper(JadwalPertandingan::namaHari((string) $e['hari']))) . '</div><p></p>', 0);
                $catat(self::KUNCI_HARI . $e['hari']);
                $hari    = $e['hari'];
                $pertama = true;
            }

            $judul   = ($pertama ? '' : '<div class="garis">' . $garis . '</div>') . self::view('_event', ['e' => $e]);
            $pertama = false;

            foreach (array_values($e['babak']) as $i => $b) {
                $tulis(view('hasil/buku_hasil_pdf', ['b' => $b, 'perBaris' => self::TINGGI_PER_BARIS, 'awal' => $i === 0 ? $judul : ''], ['saveData' => false, 'debug' => false]), $i === 0 ? self::RUANG_NOMOR : self::RUANG_BABAK);

                if ($i === 0) {
                    $catat($e['kunci']);
                }
            }
        }

        if ($pertama) {
            $tulis('<p>' . esc($kosong) . '</p>', 0);
        }
    }

    /**
     * Penulis ke mPDF: pindah halaman bila sisa halaman kurang dari ruang
     * yang dibutuhkan, lalu tulis.
     *
     * @return callable(string, int): void
     */
    private static function penulis(Mpdf $mpdf): callable
    {
        return static function (string $html, int $ruang) use ($mpdf): void {
            if ($ruang > 0) {
                self::ruang($mpdf, $ruang);
            }

            BingkaiBuku::tulis($mpdf, $html);
        };
    }

    /**
     * Banyak baris cetak satu tabel: baris hasil, ditambah baris anggota regu
     * (dua per baris) dan rincian Trilomba bila dicetak. Dibandingkan dengan
     * `BARIS_UTUH`.
     *
     * @param list<array<string, mixed>> $baris
     */
    public static function barisCetak(array $baris, bool $anggota = false, bool $rincian = false): int
    {
        $jumlah = 0;

        foreach ($baris as $r) {
            $jumlah += 1
                + ($anggota ? (int) ceil(count((array) ($r['anggota'] ?? [])) / 2) : 0)
                + ($rincian && (string) ($r['rincian_teks'] ?? '') !== '' ? 1 : 0);
        }

        return $jumlah;
    }

    /**
     * Garis `====` selebar isi halaman.
     */
    private static function garis(string $kertas): string
    {
        return str_repeat('=', BingkaiBuku::lebarGaris($kertas, self::UKURAN_HURUF));
    }

    /**
     * Kop tiga baris berlogo dengan garis `====` di bawahnya.
     *
     * @param array<string, mixed> $data
     */
    private static function kop(array $data, string $kertas): string
    {
        return self::view('_kop', ['baris' => self::barisKop($data['hari'], (string) ($data['dokumen'] ?? 'HASIL LENGKAP')), 'kiri' => PengaturanBuku::gambar('logo_kiri'), 'kanan' => PengaturanBuku::gambar('logo_kanan'), 'garis' => self::garis($kertas)]);
    }

    /**
     * PDF dari tembolok bila data, pengaturan, dan kertasnya sama; selain itu
     * dibuat lalu disimpan. Hasil yang terbit, ditarik, atau diubah membuat
     * kunci baru, jadi buku dibuat ulang; berkas lama dengan pilihan hari dan
     * kertas yang sama dihapus.
     *
     * @param array<string, mixed> $data `data()`
     */
    public static function pdfTersimpan(array $data, string $kertas, ?string $tanggal, bool $publik = false, bool $terbaik = false, ?TampilanHasil $tampilan = null): string
    {
        $kertas = KertasPdf::sah($kertas);
        // Buku Hasil publik tanpa nomor komponen (F17-24), Hanya hasil terbaik (F17-31), dan
        // pilihan tampilan (F17-35) punya tembolok sendiri supaya tidak saling hapus.
        $awalan = 'buku-hasil' . ($publik ? '-publik' : '') . ($terbaik ? '-terbaik' : '') . self::awalanTampilan($tampilan) . '_' . ($tanggal === null ? 'semua' : PdfHariLomba::rapat($tanggal)) . '_' . $kertas . '_';
        $berkas = self::FOLDER_TEMBOLOK . $awalan . self::kunciTembolok($data, $kertas) . '.pdf';

        if (is_file($berkas)) {
            $isi = @file_get_contents($berkas);

            if (is_string($isi) && str_starts_with($isi, '%PDF')) {
                return $isi;
            }
        }

        $pdf = self::pdf($data, $kertas)['pdf'];

        if (is_dir(self::FOLDER_TEMBOLOK) || @mkdir(self::FOLDER_TEMBOLOK, 0755, true)) {
            foreach (glob(self::FOLDER_TEMBOLOK . $awalan . '*.pdf') ?: [] as $lama) {
                @unlink($lama);
            }

            $sementara = $berkas . '.' . bin2hex(random_bytes(4)) . '.tmp';

            if (@file_put_contents($sementara, $pdf) !== false) {
                @rename($sementara, $berkas);
            }
        }

        return $pdf;
    }

    /**
     * Kunci tembolok: data buku, pengaturan buku dan istilah, nama acara,
     * sakelar dokumen hasil (F17-27), kertas, dan versi tata letak (berkas
     * kode dan view).
     *
     * @param array<string, mixed> $data
     */
    public static function kunciTembolok(array $data, string $kertas): string
    {
        $berkas = [__FILE__, APPPATH . 'Views/hasil/buku_hasil_pdf.php', ...(glob(APPPATH . 'Views/hasil/buku_hasil_pdf/*.php') ?: []), APPPATH . 'Libraries/HariLomba/BingkaiBuku.php'];
        $waktu  = array_map(static fn (string $b): int => (int) @filemtime($b), $berkas);

        return sha1(serialize([self::VERSI, $data, $kertas, PengaturanBuku::semua(), Istilah::labelSekarang(), self::barisKop($data['hari'], (string) ($data['dokumen'] ?? 'HASIL LENGKAP')), self::kotaTanggal($data['hari']), PdfHariLomba::teksKaki(), DokumenHasil::tandaRekor(), DokumenHasil::teksGabungan(), DokumenHasil::tandaLolos(), $waktu]));
    }

    /**
     * Pindah halaman bila sisa halaman kurang dari `$mm`.
     */
    private static function ruang(Mpdf $mpdf, int $mm): void
    {
        if ($mpdf->y + $mm > $mpdf->PageBreakTrigger) {
            BingkaiBuku::tulis($mpdf, self::pindah());
        }
    }

    /**
     * `<pagebreak>` halaman isi: tanpa kepala, dengan kaki.
     */
    private static function pindah(bool $mulaiLagi = false): string
    {
        return BingkaiBuku::pindahHalaman('kosong', ['margin-top' => self::MARGIN_ATAS, 'margin-header' => 0], $mulaiLagi);
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function view(string $nama, array $data): string
    {
        return view('hasil/buku_hasil_pdf/' . $nama, $data, ['saveData' => false, 'debug' => false]);
    }

    /**
     * Awalan tembolok pilihan tampilan: `-final-gabungan` (F17-35); kosong bila lengkap.
     */
    public static function awalanTampilan(?TampilanHasil $tampilan): string
    {
        return $tampilan === null || $tampilan->lengkap() ? '' : '-' . implode('-', $tampilan->bagian());
    }

    /**
     * Pilihan "Hanya hasil terbaik" dari isian `?isi=` (F17-31, K357).
     */
    public static function pilihTerbaik(mixed $isi): bool
    {
        return $isi === self::ISI_TERBAIK;
    }

    /**
     * Hanya hasil terbaik (F17-31, K357): tanpa seri percobaan lompat dan
     * lempar dan tanpa tabel ketinggian O/X/P Lompat Tinggi; prestasi tiap
     * atlet (hasil terbaiknya) tetap.
     *
     * @param array<string, mixed> $data `data()`
     *
     * @return array<string, mixed>
     */
    public static function hanyaTerbaik(array $data): array
    {
        foreach ((array) ($data['event'] ?? []) as $i => $e) {
            foreach ((array) ($e['babak'] ?? []) as $j => $b) {
                $data['event'][$i]['babak'][$j]['percobaan']  = 0;
                $data['event'][$i]['babak'][$j]['ketinggian'] = [];
            }
        }

        return $data;
    }

    /**
     * Nomor ini punya percobaan di dokumen (lompat dan lempar berjenis jarak,
     * atau Lompat Tinggi), jadi pilihan "Hanya hasil terbaik" berarti
     * (F17-31, K357).
     *
     * @param array<string, mixed> $nomor
     */
    public static function adaPercobaan(array $nomor): bool
    {
        return (string) ($nomor['jenis_hasil'] ?? '') === JenisHasil::JARAK || LompatTinggi::adalah($nomor);
    }

    // ---------- Nama berkas ----------

    /**
     * `BukuHasil_MilkLifeAthleticsChallenge_2026.pdf`, satu hari `BukuHasil_20261209_…`,
     * hanya hasil terbaik `BukuHasil_HasilTerbaik_…` (F17-31), pilihan tampilan
     * `BukuHasil_FinalSaja_GabunganSaja_…` (F17-35).
     */
    public static function namaBerkas(?string $tanggal = null, bool $terbaik = false, ?TampilanHasil $tampilan = null): string
    {
        return 'BukuHasil' . ($terbaik ? '_HasilTerbaik' : '') . ($tampilan?->akhiranBuku() ?? '') . ($tanggal === null ? '' : '_' . PdfHariLomba::rapat($tanggal)) . PdfHariLomba::akhiranBerkas() . '.pdf';
    }
}
