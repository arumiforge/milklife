<?php

namespace App\Libraries\Hasil;

use App\Libraries\Panel\RiwayatAdmin;
use App\Libraries\Pendaftaran\Regu;
use App\Models\NomorLombaModel;
use CodeIgniter\Database\BaseConnection;
use Throwable;

/**
 * Hasil lomba per nomor dan babak (F8-04, K124, asumsi 6–8 K125).
 *
 * - Babak diatur admin per nomor lomba; satu Final per nomor. Juara I–III
 *   diambil dari Final (dipakai klasemen).
 * - Peserta babak dipilih dari atlet pendaftaran Lunas di nomor itu (nomor
 *   individu) atau regu pendaftaran Lunas (nomor beregu). Babak baru bisa
 *   diisi semua peserta, kosong, atau peringkat teratas babak lain (yang lolos).
 * - Prestasi diurai `Prestasi`. Hasil lapangan diterima apa adanya (K197):
 *   peringkat, lintasan, dan urutan kedatangan (`urutan_tiba`) diisi juri
 *   atau admin per baris; sistem tidak menghitung peringkat, tidak memakai
 *   pemecah seri, dan tidak mengurutkan ulang. Tampilan diurut menurut
 *   peringkat isian, yang tanpa peringkat di akhir. Kolom lama
 *   `peringkat_manual` dibiarkan, tidak dipakai lagi.
 * - Nomor berjenis hasil `multi` (F9-10): admin mengisi prestasi tiap
 *   komponen, poinnya dicari di tabel skor nomor itu (`TabelSkor`), total
 *   poin disimpan di `prestasi` dan rinciannya di `rincian`. Poin tetap
 *   dihitung sebagai bantuan; peringkatnya diisi juri (K197).
 * - Nomor lompat/lempar (F9-09): prestasi tiap percobaan (`Percobaan`),
 *   prestasi = jarak sah terbaik. Lari: waktu boleh sampai seperseribu detik.
 * - Waktu tangan (F11-04, `waktu_tangan` di `nomor()`): prestasi dibulatkan ke
 *   atas ke 0,1 detik saat disimpan dan ditulis satu angka desimal; data lama
 *   yang belum bulat dibaca bulat tanpa ditulis ulang.
 * - Penyimpanan (halaman hasil dan isian wasit, K223) mengunci baris babaknya
 *   (`SELECT … FOR UPDATE`), jadi beberapa admin bisa mengisi babak berbeda
 *   bersamaan; baris yang sudah diubah admin lain sejak dibuka (`versi`)
 *   ditolak dengan `PESAN_BENTROK`.
 * - Terbitkan dan Tarik kembali per nomor (`nomor_lomba.hasil_terbit_pada`);
 *   halaman publik hanya memuat nomor yang terbit.
 *
 * Kunci peserta: `a:<id atlet>` untuk nomor individu, `r:<id pendaftaran>:<regu>`
 * untuk nomor beregu.
 *
 *     $hasil = new HasilLomba();
 *     $hasil->daftarNomor();                       // per kelompok umur, semua nomor
 *     $nomor = $hasil->nomor(10);                  // ['id' => 10, 'nama' => 'Lari 60 m putra', 'jenis_hasil' => 'waktu', …]
 *     $babak = $hasil->tambahBabak(10, 'Final', true, 'semua');   // ['id' => 3] atau ['galat' => […]]
 *     $hasil->simpanHasil(3, [55 => ['prestasi' => '9,87', 'keterangan' => '', 'peringkat' => '1', 'urutan_tiba' => '1', 'lintasan' => '4']]);
 *     $hasil->terbitkan(10, true);
 */
final class HasilLomba
{
    public const NAMA_BABAK_MAKSIMAL = 60;

    /**
     * Jenis babak yang dipakai lomba, berurutan (K208). Babak baru dari
     * Susun babak berikut hanya memakai nama ini; nama bebas lama tetap
     * terbaca (`jenisBabak()`).
     */
    public const JENIS_BABAK = ['Penyisihan', 'Semi final', 'Final'];

    /**
     * Peringkat dan urutan tiba isian juri paling besar (F12-02).
     */
    public const PERINGKAT_MAKSIMAL = 999;

    /**
     * Pesan bila baris yang disimpan sudah diubah admin lain sejak halamannya dibuka (F9-09).
     */
    public const PESAN_BENTROK = 'Baris ini baru saja diubah admin lain. Muat ulang halaman untuk melihat isian terbaru, lalu ubah lagi bila perlu.';

    /**
     * Kata yang harus diketik admin untuk menghapus babak yang sudah punya
     * hasil (K396 butir 3); babak tanpa hasil cukup konfirmasi biasa.
     */
    public const KATA_HAPUS = 'HAPUS';

    /**
     * Isi peserta babak baru.
     *
     * @var array<string, string>
     */
    public const ISI_BABAK = [
        'semua'  => 'Semua peserta nomor ini',
        'lolos'  => 'Peringkat teratas dari babak lain',
        // Kedatangan teratas tiap heat (Q) + waktu terbaik (q), Pengaturan > Aturan lolos (F17-58, K407).
        'aturan' => 'Menurut aturan lolos dari babak lain',
        'kosong' => 'Kosong, pilih peserta nanti',
    ];

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Kelompok umur berurutan beserta nomor lombanya. Kelompok umur tanpa nomor dilewati.
     *
     * `$hanyaTerbit` (halaman publik): nomor yang terbit, ditambah nomor yang
     * tidak dilombakan supaya keterangannya tampil (F11-03).
     *
     * @return list<array{id: int, nama: string, nomor: list<array{id: int, nama: string, jenis: string, jenis_hasil: string, cara_start: string|null, gabung_ke: int|null, terbit_pada: string|null, babak: int, final: bool, peserta: int, dilombakan: bool, keterangan: string, peserta_minimal: int|null}>}>
     */
    public function daftarNomor(bool $hanyaTerbit = false): array
    {
        $babak = [];

        foreach ($this->db->table('babak')->select('nomor_lomba_id, COUNT(*) AS jumlah, MAX(final) AS final')->groupBy('nomor_lomba_id')->get()->getResultArray() as $b) {
            $babak[(int) $b['nomor_lomba_id']] = ['jumlah' => (int) $b['jumlah'], 'final' => (int) $b['final'] === 1];
        }

        $peserta = array_column($this->db->table('babak b')
            ->select('b.nomor_lomba_id, COUNT(h.id) AS jumlah')
            ->join('hasil h', 'h.babak_id = b.id')
            ->where('b.final', 1)
            ->groupBy('b.nomor_lomba_id')
            ->get()->getResultArray(), 'jumlah', 'nomor_lomba_id');

        $kueri = $this->db->table('nomor_lomba')->select('id, kelompok_umur_id, nama, kategori, jenis, jenis_hasil, cara_start, gabung_ke, hasil_terbit_pada, tidak_dilombakan, alasan_tidak_dilombakan, peserta_minimal');
        // Nomor komponen hasil gabungan (F17-01, K330): hanya bila nomor gabungannya masih ada.
        $semuaId = array_flip(array_map('intval', array_column($this->db->table('nomor_lomba')->select('id')->get()->getResultArray(), 'id')));

        if ($hanyaTerbit) {
            $kueri->groupStart()->where('hasil_terbit_pada IS NOT NULL', null, false)->orWhere('tidak_dilombakan', 1)->groupEnd();
        }

        $nomor = [];

        foreach ($kueri->orderBy('urutan')->orderBy('id')->get()->getResultArray() as $n) {
            $id = (int) $n['id'];

            $nomor[(int) $n['kelompok_umur_id']][] = [
                'id'          => $id,
                'nama'        => NomorLombaModel::namaJudul($n),
                'kategori'    => (string) $n['kategori'],
                'jenis'       => (string) $n['jenis'],
                'jenis_hasil' => (string) $n['jenis_hasil'],
                // Cara start (F15-09, K272); null = belum diatur.
                'cara_start'  => CaraStart::dari($n['cara_start']),
                // Id nomor gabungan bila nomor ini komponennya (F17-01, K330).
                'gabung_ke'   => self::gabungKe($n['gabung_ke'] ?? null, $id, $semuaId),
                'terbit_pada' => $n['hasil_terbit_pada'],
                'babak'       => $babak[$id]['jumlah'] ?? 0,
                'final'       => $babak[$id]['final'] ?? false,
                'peserta'     => (int) ($peserta[$id] ?? 0),
            ] + self::status($n);
        }

        $hasil = [];

        foreach ($this->db->table('kelompok_umur')->select('id, nama')->orderBy('urutan')->orderBy('id')->get()->getResultArray() as $ku) {
            if (isset($nomor[(int) $ku['id']])) {
                $hasil[] = ['id' => (int) $ku['id'], 'nama' => (string) $ku['nama'], 'nomor' => $nomor[(int) $ku['id']]];
            }
        }

        return $hasil;
    }

    /**
     * Id nomor gabungan yang sah (F17-01, K330): ada, dan bukan nomor itu
     * sendiri; selain itu `null` (nomor biasa). Murni.
     *
     * @param array<int, mixed> $semuaId id nomor yang ada => apa saja
     */
    public static function gabungKe(mixed $gabungKe, int $id, array $semuaId): ?int
    {
        if (! is_numeric($gabungKe) || (int) $gabungKe === $id || ! isset($semuaId[(int) $gabungKe])) {
            return null;
        }

        return (int) $gabungKe;
    }

    /**
     * Id nomor gabungan bila nomor ini komponennya (F17-01, K330), selain
     * itu `null`. Dipakai halaman publik untuk mengalihkan nomor komponen ke
     * Trilomba gabungannya (F17-24, K349).
     */
    public function gabunganDari(int $id): ?int
    {
        $baris = $this->db->table('nomor_lomba')->select('gabung_ke')->where('id', $id)->get()->getRowArray();

        $gabung = $baris['gabung_ke'] ?? null;

        if (! is_numeric($gabung)) {
            return null;
        }

        $ada = $this->db->table('nomor_lomba')->where('id', (int) $gabung)->countAllResults() > 0;

        return self::gabungKe($gabung, $id, $ada ? [(int) $gabung => true] : []);
    }

    /**
     * Id semua nomor komponen yang sah (F17-01, K330): id => true. Nomor ini
     * tidak tampil di hasil publik; juaranya diumumkan lewat nomor gabungan
     * (F17-24, K349).
     *
     * @return array<int, true>
     */
    public function idKomponen(): array
    {
        $semua   = $this->db->table('nomor_lomba')->select('id, gabung_ke')->get()->getResultArray();
        $semuaId = array_flip(array_map('intval', array_column($semua, 'id')));
        $hasil   = [];

        foreach ($semua as $n) {
            if (self::gabungKe($n['gabung_ke'] ?? null, (int) $n['id'], $semuaId) !== null) {
                $hasil[(int) $n['id']] = true;
            }
        }

        return $hasil;
    }

    /**
     * `daftarNomor()` tanpa nomor komponen (F17-24, K349), murni; kelompok
     * umur yang menjadi kosong dilewati.
     *
     * @param list<array{id: int, nama: string, nomor: list<array<string, mixed>>}> $kelompokUmur
     *
     * @return list<array{id: int, nama: string, nomor: list<array<string, mixed>>}>
     */
    public static function tanpaKomponen(array $kelompokUmur): array
    {
        $hasil = [];

        foreach ($kelompokUmur as $ku) {
            $ku['nomor'] = array_values(array_filter($ku['nomor'], static fn (array $n): bool => ($n['gabung_ke'] ?? null) === null));

            if ($ku['nomor'] !== []) {
                $hasil[] = $ku;
            }
        }

        return $hasil;
    }

    /**
     * Ada nomor yang hasilnya sudah terbit? (tautan Hasil di halaman publik)
     */
    public function adaTerbit(): bool
    {
        return $this->db->table('nomor_lomba')->where('hasil_terbit_pada IS NOT NULL', null, false)->countAllResults() > 0;
    }

    /**
     * Strip Terbaru di halaman Hasil (F15-32, K303 butir 2), murni: paling
     * banyak `$batas` nomor terbit yang dilombakan, urut waktu terbit
     * (`nomor_lomba.hasil_terbit_pada`) dari yang paling baru, lalu id menurun.
     *
     * @param list<array{id: int, nama: string, nomor: list<array<string, mixed>>}> $kelompokUmur `daftarNomor(true)`
     *
     * @return list<array<string, mixed>> nomor `daftarNomor()` ditambah `kelompok_umur_id` dan `kelompok_umur`
     */
    public static function terbaru(array $kelompokUmur, int $batas = 6): array
    {
        $nomor = [];

        foreach ($kelompokUmur as $ku) {
            foreach ($ku['nomor'] as $n) {
                if (($n['dilombakan'] ?? true) && ($n['terbit_pada'] ?? null) !== null) {
                    $nomor[] = $n + ['kelompok_umur_id' => $ku['id'], 'kelompok_umur' => $ku['nama']];
                }
            }
        }

        usort($nomor, static fn (array $a, array $b): int => [(string) $b['terbit_pada'], $b['id']] <=> [(string) $a['terbit_pada'], $a['id']]);

        return array_slice($nomor, 0, max(0, $batas));
    }

    /**
     * Satu nomor lomba, atau `null` bila tidak ada.
     *
     * `komponen` hanya terisi untuk jenis hasil `multi`: komponen tabel skor
     * yang dipakai nomor itu.
     *
     * `jumlah_percobaan` dan `pemecah_seri` (F9-09): aturan nomor lompat/lempar
     * (berlaku untuk jenis hasil jarak).
     *
     * `jumlah_ketinggian` dan `percobaan_ketinggian` (F17-49, K377): format
     * Lompat Tinggi, sudah diganti bawaan bila kosong (8 dan 3).
     *
     * `dilombakan`, `keterangan`, `peserta_minimal` (F11-03): status nomor dan batas peserta.
     *
     * `waktu_tangan` (F11-04): cara pencatatan waktu tangan.
     *
     * `cara_start` (F15-09, K272): `CaraStart` atau `null` bila belum diatur.
     *
     * @return array{id: int, nama: string, nama_kalimat: string, jenis: string, kategori: string, jenis_hasil: string, cara_start: string|null, terbit_pada: string|null, kelompok_umur_id: int, kelompok_umur: string, tabel_skor_id: int|null, komponen: list<array{kode: string, nama: string, jenis: string}>, jumlah_percobaan: int, jumlah_ketinggian: int, percobaan_ketinggian: int, pemecah_seri: bool, dilombakan: bool, keterangan: string, peserta_minimal: int|null, waktu_tangan: bool}|null
     */
    public function nomor(int $id): ?array
    {
        $n = $this->db->table('nomor_lomba nl')
            ->select('nl.id, nl.nama, nl.kategori, nl.jenis, nl.jenis_hasil, nl.cara_start, nl.tabel_skor_id, nl.komponen_skor, nl.hasil_terbit_pada, nl.kelompok_umur_id, nl.jumlah_percobaan, nl.jumlah_ketinggian, nl.percobaan_ketinggian, nl.pemecah_seri, nl.tidak_dilombakan, nl.alasan_tidak_dilombakan, nl.peserta_minimal, nl.cara_waktu, ku.nama AS kelompok_umur')
            ->join('kelompok_umur ku', 'ku.id = nl.kelompok_umur_id')
            ->where('nl.id', $id)
            ->get()->getRowArray();

        if (! is_array($n)) {
            return null;
        }

        $jenisHasil = JenisHasil::sah($n['jenis_hasil']) ? (string) $n['jenis_hasil'] : JenisHasil::WAKTU;
        $tabelSkor  = $n['tabel_skor_id'] === null ? null : (int) $n['tabel_skor_id'];
        $komponen   = $jenisHasil === JenisHasil::MULTI ? (new DataTabelSkor($this->db))->komponenNomor($tabelSkor, $n['komponen_skor']) : [];

        return [
            'id'               => (int) $n['id'],
            // Judul dan tabel memakai `nama` ("Lari 60 m Putri"), kalimat `nama_kalimat` (K398 butir 8).
            'nama'             => NomorLombaModel::namaJudul($n),
            'nama_kalimat'     => NomorLombaModel::namaLengkap($n),
            'jenis'            => (string) $n['jenis'],
            'kategori'         => (string) $n['kategori'],
            'jenis_hasil'      => $jenisHasil,
            // Cara start (F15-09, K272); null = belum diatur.
            'cara_start'       => CaraStart::dari($n['cara_start']),
            'terbit_pada'      => $n['hasil_terbit_pada'],
            'kelompok_umur_id' => (int) $n['kelompok_umur_id'],
            'kelompok_umur'    => (string) $n['kelompok_umur'],
            'tabel_skor_id'    => $tabelSkor,
            'komponen'         => $komponen,
            // Aturan nomor (F9-09); kosong = bawaan menurut nomor (K376).
            'jumlah_percobaan' => Percobaan::jumlahUntuk(['jenis_hasil' => $jenisHasil, 'komponen' => $komponen, 'jumlah_percobaan' => $n['jumlah_percobaan']]),
            // Format Lompat Tinggi (F17-49, K377); kosong = 8 ketinggian, 3 percobaan.
            'jumlah_ketinggian'    => LompatTinggi::jumlahKetinggian($n),
            'percobaan_ketinggian' => LompatTinggi::percobaanKetinggian($n),
            'pemecah_seri'     => (int) ($n['pemecah_seri'] ?? 1) === 1,
            // Cara pencatatan waktu (F11-04).
            'waktu_tangan'     => NomorLombaModel::waktuTangan(['cara_waktu' => $n['cara_waktu'], 'jenis_hasil' => $jenisHasil]),
        ] + self::status($n);
    }

    /**
     * Status nomor dan batas peserta dari baris `nomor_lomba` (F11-03).
     *
     * @param array<string, mixed> $n
     *
     * @return array{dilombakan: bool, keterangan: string, peserta_minimal: int|null}
     */
    private static function status(array $n): array
    {
        $dilombakan = (int) ($n['tidak_dilombakan'] ?? 0) !== 1;

        return [
            'dilombakan'      => $dilombakan,
            'keterangan'      => $dilombakan ? '' : StatusNomor::keterangan($n['alasan_tidak_dilombakan'] ?? null),
            'peserta_minimal' => ($n['peserta_minimal'] ?? null) === null ? null : (int) $n['peserta_minimal'],
        ];
    }

    /**
     * Satu babak beserta nomornya, atau `null`.
     *
     * `nomor_acara` (F11-07): nomor acara babak, `null` bila belum diberi.
     * `jumlah_seri` dan `seri_dikunci` (F9-08): seri sudah dibagi dan dikunci.
     *
     * `angin_seri` dan `ketinggian` (F15-14): angin per heat (heat => teks) dan
     * daftar ketinggian Lompat Tinggi (sentimeter, naik).
     *
     * @return array{id: int, nama: string, final: bool, urutan: int, nomor_acara: int|null, jumlah_seri: int|null, seri_dikunci: bool, angin_seri: array<int, string>, ketinggian: list<int>, nomor: array<string, mixed>}|null
     */
    public function babak(int $id): ?array
    {
        $b = $this->db->table('babak')->where('id', $id)->get()->getRowArray();

        if (! is_array($b)) {
            return null;
        }

        $nomor = $this->nomor((int) $b['nomor_lomba_id']);

        return $nomor === null ? null : [
            'id' => (int) $b['id'], 'nama' => (string) $b['nama'], 'final' => (int) $b['final'] === 1, 'urutan' => (int) $b['urutan'], 'nomor_acara' => self::nomorAcara($b),
            // Keadaan seri untuk kotak Alur isian (F13-05).
            'jumlah_seri' => isset($b['jumlah_seri']) ? (int) $b['jumlah_seri'] : null, 'seri_dikunci' => ($b['seri_dikunci_pada'] ?? null) !== null,
            // Isian laporan (F15-14): angin per heat dan daftar ketinggian Lompat Tinggi.
            'angin_seri' => Angin::bacaSeri($b['angin_seri'] ?? null), 'ketinggian' => LompatTinggi::bacaDaftar($b['ketinggian'] ?? null),
            'nomor' => $nomor,
        ];
    }

    /**
     * Semua babak satu nomor (urutan, Final paling akhir) beserta hasilnya.
     *
     * @param array<string, mixed> $nomor hasil `nomor()`
     *
     * @return list<array{id: int, nama: string, final: bool, urutan: int, nomor_acara: int|null, acc_pada: string|null, hasil: list<array<string, mixed>>}>
     */
    public function semuaBabak(array $nomor): array
    {
        $daftar = [];

        foreach ($this->db->table('babak')->where('nomor_lomba_id', $nomor['id'])->orderBy('final')->orderBy('urutan')->orderBy('id')->get()->getResultArray() as $b) {
            $daftar[] = ['id' => (int) $b['id'], 'nama' => (string) $b['nama'], 'final' => (int) $b['final'] === 1, 'urutan' => (int) $b['urutan'], 'nomor_acara' => self::nomorAcara($b), 'acc_pada' => $b['acc_panitia_pada'] ?? null, 'hasil' => $this->hasilBabak((int) $b['id'], $nomor)];
        }

        return $daftar;
    }

    /**
     * Nomor acara satu baris `babak` (F11-07); `null` bila belum diberi.
     *
     * @param array<string, mixed> $b
     */
    private static function nomorAcara(array $b): ?int
    {
        return isset($b['nomor_acara']) ? (int) $b['nomor_acara'] : null;
    }

    /**
     * Hasil satu babak, urut peringkat isian juri (K197); yang tanpa peringkat
     * di akhir, urut seri lalu urutan tiba, lalu nomor atlet.
     *
     * @param array<string, mixed> $nomor hasil `nomor()`
     *
     * `rincian`: prestasi dan poin per komponen untuk nomor `multi` (kosong
     * untuk jenis hasil lain); `rincian_isian` kode komponen => teks prestasi.
     *
     * `seri` dan `lintasan` (F9-08): seri dan lintasan atau urutan tampil;
     * `null` bila babak belum dibagi.
     *
     * F9-09: `percobaan` prestasi tiap percobaan (nomor jarak dan komponen
     * Trilomba jarak, F17-11; `null` bila tidak dicatat), `percobaan_teks` teksnya sepanjang jumlah percobaan
     * nomor, `seperseribu` waktu dalam seperseribu detik, `prestasi_isian`
     * teks untuk kotak isian (dengan seperseribu bila ada), `versi` penanda
     * perubahan baris.
     *
     * F15-14: `angin_percobaan` angin tiap lompatan (Lompat Jauh, `null` bila
     * tidak diisi), `angin_teks` teksnya sepanjang percobaan, `ketinggian`
     * tanda O/X/P per ketinggian (Lompat Tinggi, sentimeter => tanda).
     *
     * `peringkat` dan `urutan_tiba` (F12-02, K197): isian juri apa adanya.
     *
     * `rekor` (F11-06): hasil ini membuat rekor kejuaraan (tanda CR).
     *
     * @return list<array{id: int, kunci: string, nama: string, sekolah: string, npsn: string|null, jenjang: string, pendaftaran_id: int, nomor_dada: string|null, anggota: list<string>, anggota_rinci: list<array{bib: string, nama: string, cadangan: bool}>, prestasi: int|null, prestasi_teks: string, rincian: list<array{nama: string, prestasi: string, poin: int, luar: string|null}>, rincian_isian: array<string, string>, keterangan: string|null, pasal: string|null, peringkat: int|null, urutan_tiba: int|null, seri: int|null, lintasan: int|null, percobaan: list<int|string|null>|null, percobaan_teks: list<string>, angin_percobaan: list<string|null>|null, angin_teks: list<string>, ketinggian: array<int, string>|null, seperseribu: int|null, prestasi_isian: string, versi: int, rekor: bool}>
     */
    public function hasilBabak(int $babakId, array $nomor): array
    {
        $baris = $nomor['jenis'] === 'beregu'
            ? $this->db->table('hasil h')
                ->select('h.*, p.nama_sekolah, p.npsn, p.jenjang, NULL AS nomor_dada, NULL AS nama_atlet', false)
                ->join('pendaftaran p', 'p.id = h.pendaftaran_id')
                ->where('h.babak_id', $babakId)
                ->get()->getResultArray()
            : $this->db->table('hasil h')
                ->select('h.*, a.nama AS nama_atlet, a.nomor_dada, a.pendaftaran_id AS pendaftaran_atlet, p.nama_sekolah, p.npsn, p.jenjang')
                ->join('atlet a', 'a.id = h.atlet_id')
                ->join('pendaftaran p', 'p.id = a.pendaftaran_id')
                ->where('h.babak_id', $babakId)
                ->get()->getResultArray();

        $reguSekolah = $nomor['jenis'] === 'beregu' ? $this->jumlahReguSekolah((int) $nomor['id']) : [];
        $anggota     = $nomor['jenis'] === 'beregu' ? $this->anggotaRegu((int) $nomor['id']) : ['nama' => [], 'rinci' => []];
        $hasil       = [];
        $komponen    = $nomor['jenis_hasil'] === JenisHasil::MULTI ? (array) ($nomor['komponen'] ?? []) : [];

        $jenisHasil = (string) $nomor['jenis_hasil'];
        $tinggi     = LompatTinggi::adalah($nomor);
        // Percobaan: nomor jarak dan komponen Trilomba jarak (F17-11); Lompat Tinggi per ketinggian (K377).
        $jarak      = Percobaan::dipakai($nomor) && ! $tinggi;
        $jumlahP    = Percobaan::jumlahUntuk($nomor);
        $tangan     = $jenisHasil === JenisHasil::WAKTU && ($nomor['waktu_tangan'] ?? false) === true;
        $anginCoba  = Angin::perLompatan($nomor);

        foreach ($baris as $b) {
            $prestasi  = $b['prestasi'] === null ? null : (int) $b['prestasi'];
            $percobaan = $jarak ? Percobaan::baca($b['percobaan'] ?? null) : null;
            $ribu      = $jenisHasil === JenisHasil::WAKTU && ! $tangan && isset($b['seperseribu']) ? (int) $b['seperseribu'] : null;
            // Waktu tangan (F11-04): data lama yang belum bulat dibaca sebagai 0,1 detik ke atas.
            $prestasi  = $tangan && $prestasi !== null ? Prestasi::bulatTangan($prestasi) : $prestasi;
            $teks      = Prestasi::tulis($prestasi, $jenisHasil, $tangan);
            $rincian  = $komponen === [] ? [] : TabelSkor::bacaRincian($b['rincian'] ?? null);
            $isianK   = [];

            foreach ($komponen as $k) {
                $isianK[$k['kode']] = Prestasi::tulis($rincian[$k['kode']]['prestasi'] ?? null, $k['jenis']);
            }

            if ($nomor['jenis'] === 'beregu') {
                $pid   = (int) $b['pendaftaran_id'];
                $regu  = (string) $b['regu'];
                $kunci = 'r:' . $pid . ':' . $regu;
                $nama  = self::namaRegu((string) $b['nama_sekolah'], $regu, ($reguSekolah[self::kunciSekolah($b['npsn'], $pid)] ?? 1) <= 1);
            } else {
                $pid   = (int) $b['pendaftaran_atlet'];
                $kunci = 'a:' . (int) $b['atlet_id'];
                $nama  = (string) $b['nama_atlet'];
            }

            $hasil[] = [
                'id'             => (int) $b['id'],
                'kunci'          => $kunci,
                'nama'           => $nama,
                'sekolah'        => (string) $b['nama_sekolah'],
                'npsn'           => $b['npsn'] === null || $b['npsn'] === '' ? null : (string) $b['npsn'],
                'jenjang'        => (string) $b['jenjang'],
                'pendaftaran_id' => $pid,
                'nomor_dada'     => $b['nomor_dada'],
                'anggota'        => $anggota['nama'][$kunci] ?? [],
                // Anggota dengan BIB, inti lalu cadangan (F17-05, K334): daftar heat, publik, videotron.
                'anggota_rinci'  => $anggota['rinci'][$kunci] ?? [],
                'prestasi'       => $prestasi,
                'prestasi_teks'  => $teks,
                'rincian'        => $komponen === [] || $rincian === [] ? [] : TabelSkor::rincianTampil($komponen, $rincian),
                'rincian_isian'  => $isianK,
                'keterangan'     => Peringkat::keterangan($b['keterangan']),
                // Pasal diskualifikasi (F11-05), hanya untuk DQ.
                'pasal'          => Peringkat::keterangan($b['keterangan']) === 'DQ' && ($b['pasal'] ?? null) !== null ? (string) $b['pasal'] : null,
                'peringkat'      => $b['peringkat'] === null ? null : (int) $b['peringkat'],
                // Urutan kedatangan isian juri (F12-02, K197).
                'urutan_tiba'    => isset($b['urutan_tiba']) ? (int) $b['urutan_tiba'] : null,
                // Seri dan lintasan (F9-08).
                'seri'           => isset($b['seri']) ? (int) $b['seri'] : null,
                'lintasan'       => isset($b['lintasan']) ? (int) $b['lintasan'] : null,
                // Aturan nomor: percobaan lompat/lempar dan seperseribu (F9-09).
                'percobaan'      => $percobaan,
                'percobaan_teks' => $jarak ? Percobaan::teks($percobaan, max($jumlahP, count($percobaan ?? []))) : [],
                // Isian laporan (F15-14): angin tiap lompatan (Lompat Jauh) dan tanda O/X/P (Lompat Tinggi).
                'angin_percobaan' => $anginCoba ? Angin::bacaPercobaan($b['angin_percobaan'] ?? null) : null,
                'angin_teks'      => $anginCoba ? Angin::teks(Angin::bacaPercobaan($b['angin_percobaan'] ?? null), max($jumlahP, count($percobaan ?? []))) : [],
                'ketinggian'      => $tinggi ? LompatTinggi::baca($b['ketinggian'] ?? null) : null,
                // Urutan tanding ulang Lompat Tinggi untuk prestasi sama di peringkat 1–3 (K400).
                'tanding_ulang'   => $tinggi && isset($b['tanding_ulang']) ? (int) $b['tanding_ulang'] : null,
                'seperseribu'    => $ribu,
                'prestasi_isian' => $ribu !== null ? Prestasi::tulisSeperseribu($ribu) : $teks,
                'versi'          => (int) ($b['versi'] ?? 0),
            ];
        }

        // Rekor kejuaraan (F11-06): tanda CR pada hasil yang membuat rekor.
        $rekor = (new Rekor($this->db))->penanda(array_column($hasil, 'id'));

        foreach ($hasil as $i => $h) {
            $hasil[$i]['rekor'] = isset($rekor[$h['id']]);
        }

        // Urut peringkat isian juri apa adanya (K197), tanpa membandingkan prestasi.
        usort($hasil, static fn (array $x, array $y): int => [$x['peringkat'] ?? PHP_INT_MAX, $x['seri'] ?? PHP_INT_MAX, $x['urutan_tiba'] ?? PHP_INT_MAX, $x['keterangan'] ?? '', (string) $x['nomor_dada'], $x['nama']]
            <=> [$y['peringkat'] ?? PHP_INT_MAX, $y['seri'] ?? PHP_INT_MAX, $y['urutan_tiba'] ?? PHP_INT_MAX, $y['keterangan'] ?? '', (string) $y['nomor_dada'], $y['nama']]);

        return $hasil;
    }

    /**
     * Calon peserta satu nomor: atlet Lunas (individu) atau regu Lunas (beregu),
     * urut nomor atlet atau nama sekolah.
     *
     * @param array<string, mixed> $nomor hasil `nomor()`
     *
     * @return array<string, array{kunci: string, nama: string, sekolah: string, nomor_dada: string|null}> kunci => calon
     */
    public function calon(array $nomor): array
    {
        $calon = [];

        if ($nomor['jenis'] !== 'beregu') {
            $baris = $this->db->table('atlet_nomor an')
                ->select('a.id, a.nama, a.nomor_dada, p.nama_sekolah')
                ->join('atlet a', 'a.id = an.atlet_id')
                ->join('pendaftaran p', 'p.id = a.pendaftaran_id')
                ->where('an.nomor_lomba_id', $nomor['id'])
                ->where('p.status', 'lunas')
                ->orderBy('a.nomor_dada IS NULL', '', false)->orderBy('a.nomor_dada')->orderBy('a.nama')
                ->get()->getResultArray();

            foreach ($baris as $b) {
                $calon['a:' . $b['id']] = ['kunci' => 'a:' . $b['id'], 'nama' => (string) $b['nama'], 'sekolah' => (string) $b['nama_sekolah'], 'nomor_dada' => $b['nomor_dada']];
            }

            return $calon;
        }

        $reguSekolah = $this->jumlahReguSekolah((int) $nomor['id']);

        foreach ($this->reguLunas((int) $nomor['id']) as $r) {
            $kunci         = 'r:' . $r['pendaftaran_id'] . ':' . $r['regu'];
            $calon[$kunci] = [
                'kunci'      => $kunci,
                'nama'       => self::namaRegu((string) $r['nama_sekolah'], (string) $r['regu'], ($reguSekolah[self::kunciSekolah($r['npsn'], (int) $r['pendaftaran_id'])] ?? 1) <= 1),
                'sekolah'    => (string) $r['nama_sekolah'],
                'nomor_dada' => null,
            ];
        }

        return $calon;
    }

    /**
     * Tambah babak. `$isi`: `semua`, `kosong`, atau `lolos` (peringkat 1 sampai
     * `$jumlahLolos` dari `$dariBabak`, termasuk peringkat sama).
     *
     * @return array{id?: int, galat?: array<string, string>}
     */
    public function tambahBabak(int $nomorId, string $nama, bool $final, string $isi, ?int $dariBabak = null, ?int $jumlahLolos = null): array
    {
        $nomor = $this->nomor($nomorId);

        if ($nomor === null) {
            return ['galat' => ['nama' => 'Nomor lomba tidak ditemukan. Muat ulang halaman.']];
        }

        $nama  = self::rapikanNama($nama);
        $galat = $this->periksaBabak($nomor, $nama, $final, null);

        if (! isset(self::ISI_BABAK[$isi])) {
            $galat['isi'] = 'Pilih cara mengisi peserta babak.';
        }

        $lolos = [];

        if ($isi === 'lolos' || $isi === 'aturan') {
            $pilih = $this->pesertaLolos($nomor, $dariBabak, $jumlahLolos, [], $isi === 'aturan' ? ($final ? 'Final' : self::jenisBabak($nama)) : null);
            $lolos = $pilih['lolos'];
            $galat += $pilih['galat'];
        }

        if ($galat !== []) {
            return ['galat' => $galat];
        }

        $sekarang = date('Y-m-d H:i:s');
        $urutan   = (int) ($this->db->table('babak')->selectMax('urutan', 'terbesar')->where('nomor_lomba_id', $nomorId)->get()->getRow()->terbesar ?? 0) + 1;

        $id = $this->transaksi(function () use ($nomorId, $nama, $final, $urutan, $sekarang, $nomor, $isi, $lolos): int {
            $this->db->table('babak')->insert(['nomor_lomba_id' => $nomorId, 'nama' => $nama, 'final' => $final ? 1 : 0, 'urutan' => $urutan, 'dibuat_pada' => $sekarang, 'diubah_pada' => $sekarang]);
            $id = (int) $this->db->insertID();
            $this->tulisPeserta($id, $nomor, $isi === 'semua' ? array_keys($this->calon($nomor)) : $lolos, $sekarang);

            return $id;
        });

        return ['id' => $id];
    }

    /**
     * Peserta yang lolos dari babak asal: peringkat 1 sampai `$jumlahLolos`,
     * termasuk peringkat sama di batas. Babak asal beberapa heat atau
     * kelompok memakai peringkat gabungan semua heat yang dihitung dari
     * prestasi (F17-07, K336), sama dengan Susun babak berikut, juga untuk
     * hasil yang diisi sebelum aturan itu.
     *
     * Dengan `$jenisTujuan` (F17-58, K407): yang lolos menurut aturan lolos
     * babak asal ke babak berjenis itu (`AturanLolos`, K406), tanpa
     * `$jumlahLolos`. Ditolak bila nomor tidak punya aturan untuk banyak heat
     * babak asal, ada peserta babak asal yang belum punya hasil, atau ada
     * prestasi sama di batas (panitia memutuskan di Susun babak berikut).
     *
     * @param array<string, mixed> $nomor       `nomor()`
     * @param list<int>            $boleh       id babak asal yang boleh; kosong = semua babak nomor ini
     * @param string|null          $jenisTujuan jenis babak tujuan untuk aturan lolos; null = peringkat teratas
     *
     * @return array{lolos: list<string>, galat: array<string, string>, aturan?: array<string, mixed>}
     */
    private function pesertaLolos(array $nomor, ?int $dariBabak, ?int $jumlahLolos, array $boleh = [], ?string $jenisTujuan = null): array
    {
        $sumber = $dariBabak === null ? null : $this->babak($dariBabak);

        if ($sumber === null || $sumber['nomor']['id'] !== $nomor['id'] || ($boleh !== [] && ! in_array($sumber['id'], $boleh, true))) {
            return ['lolos' => [], 'galat' => ['dari_babak' => 'Pilih babak asal peserta yang lolos.']];
        }

        if ($jenisTujuan !== null) {
            return $this->pesertaLolosAturan($nomor, $sumber, $jenisTujuan);
        }

        if ($jumlahLolos === null || $jumlahLolos < 1 || $jumlahLolos > 999) {
            return ['lolos' => [], 'galat' => ['jumlah_lolos' => 'Tulis berapa peringkat teratas yang lolos, misalnya 8.']];
        }

        $baris    = $this->hasilBabak($sumber['id'], $nomor);
        $gabungan = PeringkatGabungan::berlaku($nomor['cara_start'], CaraStart::jumlahSeri($baris))
            ? PeringkatGabungan::hitung($baris, (string) $nomor['jenis_hasil'])
            : null;
        $lolos = [];

        foreach ($baris as $h) {
            $peringkat = $gabungan === null ? $h['peringkat'] : ($gabungan[(int) $h['id']] ?? null);

            if ($peringkat !== null && $peringkat <= $jumlahLolos) {
                $lolos[] = $h['kunci'];
            }
        }

        if ($lolos === []) {
            return ['lolos' => [], 'galat' => ['jumlah_lolos' => 'Babak ' . $sumber['nama'] . ' belum punya peringkat. Isi prestasinya dulu, atau pilih isi peserta yang lain.']];
        }

        return ['lolos' => $lolos, 'galat' => []];
    }

    /**
     * Aturan lolos (K406) dari babak `$asalId` ke babak berjenis
     * `$jenisTujuan`, dengan banyak heat babak asal (`heat`), atau `null`.
     * Untuk keterangan di Isi ulang dan Tambah babak (F17-58, K407).
     *
     * @param array<string, mixed> $nomor `nomor()`
     *
     * @return array<string, mixed>|null
     */
    public function aturanLolos(array $nomor, int $asalId, string $jenisTujuan): ?array
    {
        $heat   = CaraStart::jumlahSeri($this->hasilBabak($asalId, $nomor));
        $aturan = AturanLolos::pilih($nomor, $jenisTujuan, $heat);

        return $aturan === null ? null : $aturan + ['heat' => $heat];
    }

    /**
     * Yang lolos dari babak `$sumber` ke babak berjenis `$jenisTujuan`
     * menurut aturan lolos (K406, K407), urut peringkat gabungan.
     *
     * @param array<string, mixed> $nomor  `nomor()`
     * @param array<string, mixed> $sumber `babak()`
     *
     * @return array{lolos: list<string>, galat: array<string, string>, aturan?: array<string, mixed>}
     */
    private function pesertaLolosAturan(array $nomor, array $sumber, string $jenisTujuan): array
    {
        $baris  = $this->hasilBabak($sumber['id'], $nomor);
        $heat   = CaraStart::jumlahSeri($baris);
        $aturan = AturanLolos::pilih($nomor, $jenisTujuan, $heat);

        if ($aturan === null) {
            return ['lolos' => [], 'galat' => ['aturan' => 'Tidak ada aturan lolos dari ' . $sumber['nama'] . ' (' . $heat . ' heat) ke ' . $jenisTujuan . ' untuk nomor ini. Pilih Peringkat teratas, atau tambah aturannya di Pengaturan > Aturan lolos.']];
        }

        $calon = PeringkatGabungan::urut($baris, (string) $nomor['jenis_hasil']);
        $usul  = AturanLolos::tentukan($calon, $aturan);

        if ($usul['belum'] > 0) {
            return ['lolos' => [], 'galat' => ['aturan' => $usul['belum'] . ' peserta ' . $sumber['nama'] . ' belum punya hasil. Isi prestasi atau keterangannya (DNS, DNF, DQ) dulu.']];
        }

        if ($usul['sama'] !== []) {
            $nama = [];

            foreach ($calon as $c) {
                if (in_array($c['kunci'], $usul['sama'], true)) {
                    $nama[] = trim((($c['nomor_dada'] ?? '') !== '' ? $c['nomor_dada'] . ' ' : '') . $c['nama']);
                }
            }

            return ['lolos' => [], 'galat' => ['aturan' => 'Prestasi sama di batas lolos: ' . implode(', ', $nama) . '. Tentukan siapa yang lolos di Susun babak berikut, lalu centang sendiri.']];
        }

        $masuk = array_flip([...$usul['Q'], ...$usul['q']]);
        $lolos = array_values(array_filter(array_column($calon, 'kunci'), static fn (string $k): bool => isset($masuk[$k])));

        if ($lolos === []) {
            return ['lolos' => [], 'galat' => ['aturan' => 'Babak ' . $sumber['nama'] . ' belum punya peringkat. Isi prestasinya dulu.']];
        }

        return ['lolos' => $lolos, 'galat' => [], 'aturan' => $aturan + ['jumlah_q_besar' => count($usul['Q']), 'jumlah_q_kecil' => count($usul['q'])]];
    }

    /**
     * Babak sebelum `$babak` di nomor yang sama (urutan babak, Final paling
     * akhir) yang punya peserta: pilihan babak asal Isi ulang (F17-15, K341).
     *
     * @param array<string, mixed> $babak `babak()`
     *
     * @return list<array{id: int, nama: string, peserta: int}>
     */
    public function babakSebelum(array $babak): array
    {
        $daftar = [];

        foreach ($this->db->table('babak b')
            ->select('b.id, b.nama, (SELECT COUNT(*) FROM hasil h WHERE h.babak_id = b.id) AS peserta', false)
            ->where('b.nomor_lomba_id', $babak['nomor']['id'])
            ->orderBy('b.final')->orderBy('b.urutan')->orderBy('b.id')
            ->get()->getResultArray() as $b) {
            if ((int) $b['id'] === $babak['id']) {
                break;
            }

            if ((int) $b['peserta'] > 0) {
                $daftar[] = ['id' => (int) $b['id'], 'nama' => (string) $b['nama'], 'peserta' => (int) $b['peserta']];
            }
        }

        return $daftar;
    }

    /**
     * Kosongkan satu babak (F17-15, K341): semua peserta beserta prestasi,
     * peringkat, heat, dan lintasannya dihapus; banyak heat, benih, kode
     * acak, angin per heat, dan kunci daftar heat dikosongkan. Nama, jenis,
     * jadwal, dan daftar ketinggian babak tetap; foto lembar juri tetap.
     * Rekor dari babak ini dihitung ulang dan tindakan dicatat di Riwayat.
     *
     * @return array{nama: string, nomor: string, hasil: int, berhasil: int, terbit: bool}|null `null` bila babak tidak ditemukan
     */
    public function kosongkanBabak(int $babakId): ?array
    {
        $babak = $this->babak($babakId);

        if ($babak === null) {
            return null;
        }

        return $this->transaksi(function () use ($babakId, $babak): array {
            $this->kunciBabak($babakId);
            $ringkasan = $this->hapusIsiBabak($babak);
            (new RiwayatAdmin($this->db))->catat(null, RiwayatAdmin::TANPA_ID, RiwayatAdmin::KOSONGKAN_BABAK, 'Babak ' . $ringkasan['nama'] . ' ' . $ringkasan['nomor'] . ' dikosongkan: ' . $ringkasan['hasil'] . ' peserta dikeluarkan' . ($ringkasan['berhasil'] > 0 ? ', ' . $ringkasan['berhasil'] . ' di antaranya sudah berhasil' : '') . '.');

            return $ringkasan;
        });
    }

    /**
     * Isi ulang peserta satu babak dari peringkat teratas babak sebelumnya
     * (F17-15, K341): isi babak dihapus seperti `kosongkanBabak()`, lalu
     * diisi peringkat 1 sampai `$jumlahLolos` babak asal (peringkat gabungan
     * semua heat, termasuk peringkat sama di batas, `pesertaLolos()`).
     * Babak asal harus sebelum babak ini. Bila ada galat, tidak ada yang
     * berubah. Dengan `$aturan` (F17-58, K407) yang lolos dihitung dari
     * aturan lolos babak asal ke jenis babak ini, tanpa `$jumlahLolos`.
     *
     * @return array{galat?: array<string, string>, nama?: string, nomor?: string, asal?: string, cara?: string, hapus?: int, isi?: int, terbit?: bool}
     */
    public function isiUlangBabak(int $babakId, ?int $dariBabak, ?int $jumlahLolos, bool $aturan = false): array
    {
        $babak = $this->babak($babakId);

        if ($babak === null) {
            return ['galat' => ['dari_babak' => 'Babak tidak ditemukan. Muat ulang halaman.']];
        }

        $sebelum = array_column($this->babakSebelum($babak), 'id');

        if ($sebelum === []) {
            return ['galat' => ['dari_babak' => 'Belum ada babak sebelum ' . $babak['nama'] . ' yang punya peserta.']];
        }

        $pilih = $this->pesertaLolos($babak['nomor'], $dariBabak, $jumlahLolos, $sebelum, $aturan ? ($babak['final'] ? 'Final' : self::jenisBabak($babak['nama'])) : null);

        if ($pilih['galat'] !== []) {
            return ['galat' => $pilih['galat']];
        }

        $asal = (string) ($this->babak((int) $dariBabak)['nama'] ?? '');
        // Cara lolos untuk pesan dan Riwayat: "3 Q + 2 q menurut aturan lolos" atau "8 peringkat teratas".
        $cara = isset($pilih['aturan'])
            ? $pilih['aturan']['jumlah_q_besar'] . ' Q + ' . $pilih['aturan']['jumlah_q_kecil'] . ' q menurut aturan lolos'
            : $jumlahLolos . ' peringkat teratas';

        return $this->transaksi(function () use ($babakId, $babak, $pilih, $asal, $cara): array {
            $this->kunciBabak($babakId);
            $ringkasan = $this->hapusIsiBabak($babak);
            $this->tulisPeserta($babakId, $babak['nomor'], $pilih['lolos'], date('Y-m-d H:i:s'));
            $isi = count($pilih['lolos']);
            (new RiwayatAdmin($this->db))->catat(null, RiwayatAdmin::TANPA_ID, RiwayatAdmin::KOSONGKAN_BABAK, 'Babak ' . $ringkasan['nama'] . ' ' . $ringkasan['nomor'] . ' diisi ulang dari ' . $cara . ' ' . $asal . ': ' . $ringkasan['hasil'] . ' peserta lama dikeluarkan, ' . $isi . ' peserta dimasukkan.');

            return ['nama' => $ringkasan['nama'], 'nomor' => $ringkasan['nomor'], 'asal' => $asal, 'cara' => $cara, 'hapus' => $ringkasan['hasil'], 'isi' => $isi, 'terbit' => $ringkasan['terbit']];
        });
    }

    /**
     * Hapus isi satu babak di dalam transaksi pemanggil (F17-15).
     *
     * @param array<string, mixed> $babak `babak()`
     *
     * @return array{nama: string, nomor: string, hasil: int, berhasil: int, terbit: bool}
     */
    private function hapusIsiBabak(array $babak): array
    {
        $babakId = (int) $babak['id'];
        $nomor   = $babak['nomor'];
        $info    = $this->infoHapus((int) $nomor['id'])[$babakId] ?? ['peserta' => 0, 'berhasil' => 0];
        $rekor   = new Rekor($this->db);

        $rekor->lepasHasil(array_map('intval', array_column($this->db->table('hasil')->select('id')->where('babak_id', $babakId)->get()->getResultArray(), 'id')));
        $this->db->table('hasil')->where('babak_id', $babakId)->delete();
        $this->db->table('babak')->where('id', $babakId)->update(['jumlah_seri' => null, 'benih' => null, 'kode_acak' => null, 'seri_dikunci_pada' => null, 'angin_seri' => null, 'diubah_pada' => date('Y-m-d H:i:s')]);
        $rekor->perbarui((int) $nomor['id']);

        return [
            'nama'     => (string) $babak['nama'],
            'nomor'    => trim($nomor['nama_kalimat'] . ' ' . $nomor['kelompok_umur']),
            'hasil'    => $info['peserta'],
            'berhasil' => $info['berhasil'],
            'terbit'   => $nomor['terbit_pada'] !== null,
        ];
    }

    /**
     * Ganti nama atau tanda Final satu babak.
     *
     * @return array<string, string> galat; kosong bila tersimpan
     */
    public function ubahBabak(int $babakId, string $nama, bool $final): array
    {
        $babak = $this->babak($babakId);

        if ($babak === null) {
            return ['nama' => 'Babak tidak ditemukan. Muat ulang halaman.'];
        }

        $nama  = self::rapikanNama($nama);
        $galat = $this->periksaBabak($babak['nomor'], $nama, $final, $babakId);

        if ($galat !== []) {
            return $galat;
        }

        // Peringkat isian juri tetap apa adanya (K197).
        $this->db->table('babak')->where('id', $babakId)->update(['nama' => $nama, 'final' => $final ? 1 : 0, 'diubah_pada' => date('Y-m-d H:i:s')]);

        // Rekor kejuaraan (F11-06) hanya dari babak Final.
        (new Rekor($this->db))->perbarui($babak['nomor']['id']);

        return [];
    }

    /**
     * Hapus satu babak beserta semua hasilnya, apa pun namanya (termasuk nama
     * lama seperti "Heat 1", K224 butir 2). Seri, lintasan, dan jadwal babak
     * ikut hilang karena tersimpan di baris `babak` dan `hasil` (FK
     * `hasil_babak` ON DELETE CASCADE). Rekor kejuaraan (F11-06) dari babak
     * ini dilepas lalu dihitung ulang, dan penghapusan dicatat di Riwayat
     * admin (`RiwayatAdmin::HAPUS_BABAK`). Semuanya dalam satu transaksi.
     *
     * @return array{nama: string, nomor: string, hasil: int, berhasil: int, terbit: bool, berikut: array{nama: string, peserta: int}|null}|null
     *         ringkasan yang dihapus; `null` bila babak tidak ditemukan
     */
    public function hapusBabak(int $babakId): ?array
    {
        $babak = $this->babak($babakId);

        if ($babak === null) {
            return null;
        }

        $nomor = $babak['nomor'];

        return $this->transaksi(function () use ($babakId, $babak, $nomor): ?array {
            $this->kunciBabak($babakId);

            if ($this->db->table('babak')->where('id', $babakId)->countAllResults() === 0) {
                return null;
            }

            $info  = $this->infoHapus($nomor['id'])[$babakId] ?? ['peserta' => 0, 'berhasil' => 0, 'berikut' => null];
            $rekor = new Rekor($this->db);

            // Rekor kejuaraan (F11-06) dari babak ini dilepas lebih dulu, lalu dihitung ulang.
            $rekor->lepasHasil(array_map('intval', array_column($this->db->table('hasil')->select('id')->where('babak_id', $babakId)->get()->getResultArray(), 'id')));
            $this->db->table('babak')->where('id', $babakId)->delete();
            $rekor->perbarui($nomor['id']);

            $ringkasan = [
                'nama'     => $babak['nama'],
                'nomor'    => trim($nomor['nama_kalimat'] . ' ' . $nomor['kelompok_umur']),
                'hasil'    => $info['peserta'],
                'berhasil' => $info['berhasil'],
                'terbit'   => $nomor['terbit_pada'] !== null,
                'berikut'  => $info['berikut'],
            ];

            (new RiwayatAdmin($this->db))->catat(null, RiwayatAdmin::TANPA_ID, RiwayatAdmin::HAPUS_BABAK, self::kalimatRiwayatHapus($ringkasan));

            return $ringkasan;
        });
    }

    /**
     * Keterangan sebelum babak satu nomor dihapus (F13-05, K224 butir 2), per
     * id babak: banyak hasil (peserta), yang sudah berisi prestasi,
     * peringkat, atau keterangan, dan babak sesudahnya yang sudah berisi
     * peserta (babak itu dipakai menyusun babak berikut, sama dengan
     * `SeriLintasan::babakLolos()`). Urutan babak: Final paling akhir.
     *
     * @return array<int, array{peserta: int, berhasil: int, berikut: array{nama: string, peserta: int}|null}>
     */
    public function infoHapus(int $nomorId): array
    {
        $hitung = [];

        foreach ($this->db->table('hasil h')
            ->select('h.babak_id, COUNT(*) AS peserta, SUM(h.prestasi IS NOT NULL OR h.keterangan IS NOT NULL OR h.peringkat IS NOT NULL) AS berhasil', false)
            ->join('babak b', 'b.id = h.babak_id')
            ->where('b.nomor_lomba_id', $nomorId)
            ->groupBy('h.babak_id')
            ->get()->getResultArray() as $h) {
            $hitung[(int) $h['babak_id']] = ['peserta' => (int) $h['peserta'], 'berhasil' => (int) $h['berhasil']];
        }

        $daftar = [];

        foreach ($this->db->table('babak')->select('id, nama')->where('nomor_lomba_id', $nomorId)->orderBy('final')->orderBy('urutan')->orderBy('id')->get()->getResultArray() as $b) {
            $daftar[] = ['id' => (int) $b['id'], 'nama' => (string) $b['nama']] + ($hitung[(int) $b['id']] ?? ['peserta' => 0, 'berhasil' => 0]);
        }

        $info = [];

        foreach ($daftar as $i => $b) {
            $berikut = null;

            foreach (array_slice($daftar, $i + 1) as $sesudah) {
                if ($sesudah['peserta'] > 0) {
                    $berikut = ['nama' => $sesudah['nama'], 'peserta' => $sesudah['peserta']];

                    break;
                }
            }

            $info[$b['id']] = ['peserta' => $b['peserta'], 'berhasil' => $b['berhasil'], 'berikut' => $berikut];
        }

        return $info;
    }

    /**
     * Isi dialog konfirmasi hapus babak (F13-05, K224 butir 2): menyebut
     * babak dan nomornya, banyak hasil yang ikut terhapus, dan memperingatkan
     * bila hasil nomor itu sudah terbit (sarankan Tarik kembali dulu) atau
     * babak sudah dipakai menyusun babak berikut. Aturan murni.
     *
     * @param array{peserta: int, berhasil: int, berikut: array{nama: string, peserta: int}|null} $info `infoHapus()`
     *
     * @return array{judul: string, isi: string, tombol: string, peringatan: list<string>, ketik: string|null}
     *         `peringatan`: `terbit` dan/atau `berikut`; `ketik`: kata yang harus diketik, atau null
     */
    public static function pesanHapus(string $namaBabak, string $namaNomor, array $info, bool $terbit): array
    {
        $isi = 'Babak ' . $namaBabak . ' ' . $namaNomor . ' akan dihapus'
            . ($info['peserta'] > 0
                ? ' beserta ' . $info['peserta'] . ' hasil peserta' . ($info['berhasil'] > 0 ? ' (' . $info['berhasil'] . ' sudah diisi)' : '') . ', heat, lintasan, dan jadwalnya.'
                : ' beserta heat dan jadwalnya. Babak ini belum punya peserta.');
        $peringatan = [];

        if ($terbit) {
            $peringatan[] = 'terbit';
            $isi .= ' Hasil nomor ini sudah terbit, jadi babak ini langsung hilang dari halaman publik. Sebaiknya Tarik kembali dulu, atau tetap hapus bila babak ini memang salah dibuat.';
        }

        if ($info['berikut'] !== null) {
            $peringatan[] = 'berikut';
            $isi .= ' Babak ini sudah dipakai menyusun ' . $info['berikut']['nama'] . ' (' . $info['berikut']['peserta'] . ' peserta). ' . $info['berikut']['nama']
                . ' tidak ikut terhapus, tetapi tanda lolos (Q) dari babak ini hilang.';
        }

        return [
            'judul'      => $peringatan === [] ? 'Hapus babak ' . $namaBabak . '?' : 'Tetap hapus babak ' . $namaBabak . '?',
            'isi'        => $isi . ' Tindakan ini tidak bisa dibatalkan.',
            'tombol'     => $peringatan === [] ? 'Hapus babak' : 'Tetap hapus',
            'peringatan' => $peringatan,
            // Babak yang sudah punya hasil: admin mengetik HAPUS (K396 butir 3).
            'ketik'      => self::perluKetikHapus($info) ? self::KATA_HAPUS : null,
        ];
    }

    /**
     * Babak yang sudah punya hasil (prestasi, keterangan, atau peringkat)
     * hanya boleh dihapus setelah admin mengetik `KATA_HAPUS` (K396 butir 3).
     * Aturan murni.
     *
     * @param array{berhasil: int} $info `infoHapus()`
     */
    public static function perluKetikHapus(array $info): bool
    {
        return ($info['berhasil'] ?? 0) > 0;
    }

    /**
     * Isian ketik konfirmasi sah bila sama dengan `KATA_HAPUS` (spasi di
     * tepi dan huruf kecil diabaikan). Aturan murni.
     */
    public static function ketikHapusSah(mixed $isian): bool
    {
        return is_string($isian) && mb_strtoupper(trim($isian)) === self::KATA_HAPUS;
    }

    /**
     * Kalimat Riwayat admin untuk babak yang dihapus. Aturan murni.
     *
     * @param array{nama: string, nomor: string, hasil: int, berhasil: int, terbit: bool, berikut: array{nama: string, peserta: int}|null} $r
     */
    public static function kalimatRiwayatHapus(array $r): string
    {
        return 'Babak ' . $r['nama'] . ' ' . $r['nomor'] . ' dihapus beserta ' . $r['hasil'] . ' hasil'
            . ($r['berhasil'] > 0 ? ' (' . $r['berhasil'] . ' sudah diisi)' : '') . '.'
            . ($r['terbit'] ? ' Hasil nomor ini sedang terbit.' : '')
            . ($r['berikut'] !== null ? ' Babak sesudahnya, ' . $r['berikut']['nama'] . ', tetap ada.' : '');
    }

    /**
     * Samakan peserta babak dengan daftar kunci yang dicentang: yang baru
     * ditambah, yang tidak dicentang dihapus beserta prestasinya. Kunci yang
     * bukan calon nomor itu diabaikan.
     *
     * @param list<string> $kunci
     *
     * @return array{tambah: int, hapus: int}
     */
    public function aturPeserta(int $babakId, array $kunci): array
    {
        $babak = $this->babak($babakId);

        if ($babak === null) {
            return ['tambah' => 0, 'hapus' => 0];
        }

        $calon = $this->calon($babak['nomor']);
        $ada   = [];

        foreach ($this->hasilBabak($babakId, $babak['nomor']) as $h) {
            $ada[$h['kunci']] = $h['id'];
        }

        $dipilih = array_values(array_filter(array_unique($kunci), static fn (string $k): bool => isset($calon[$k]) || isset($ada[$k])));
        $baru    = array_values(array_diff($dipilih, array_keys($ada)));
        $buang   = array_values(array_diff_key($ada, array_flip($dipilih)));

        $this->transaksi(function () use ($buang, $babakId, $babak, $baru): void {
            if ($buang !== []) {
                (new Rekor($this->db))->lepasHasil(array_map('intval', $buang));
                $this->db->table('hasil')->whereIn('id', $buang)->delete();
            }

            $this->tulisPeserta($babakId, $babak['nomor'], $baru, date('Y-m-d H:i:s'));
        });

        (new Rekor($this->db))->perbarui($babak['nomor']['id']);

        return ['tambah' => count($baru), 'hapus' => count($buang)];
    }

    /**
     * Simpan isian hasil apa adanya (K197). Bila ada isian salah tidak ada
     * yang tersimpan. Sistem tidak menghitung peringkat dan tidak mengisi
     * babak berikutnya; yang lolos dipilih panitia (K196).
     *
     * Kunci tiap baris (semua boleh tidak ada):
     * - `prestasi`: teks prestasi. Waktu boleh memuat seperseribu detik
     *   (`12,345`, F9-09).
     * - `percobaan`: daftar teks tiap percobaan (nomor jarak, F9-09); bila ada,
     *   prestasi = jarak sah terbaik dan `prestasi` diabaikan. Tanpa
     *   `percobaan`, percobaan tersimpan dipertahankan selama prestasinya
     *   tidak diubah.
     * - `komponen`: kode komponen => teks prestasi (poin multi-lomba, F9-10).
     *   Komponen Trilomba jarak (F17-11): bila `percobaan` dikirim, prestasi
     *   komponennya jarak sah terbaik dan `komponen` diabaikan; tanpa
     *   `percobaan`, percobaan tersimpan dipertahankan selama prestasi
     *   komponennya tidak diubah.
     * - `keterangan`: DNS, DNF, DQ, NM, r, atau kosong. NM dan r hanya untuk
     *   nomor jarak dan komponen Trilomba jarak (F11-05, F17-11). NM dipilih otomatis bila semua percobaan X dan
     *   dibuang bila ada percobaan sah; NM dengan prestasi tanpa percobaan
     *   ditolak.
     * - `pasal`: pasal diskualifikasi, misalnya TR16.8 (F11-05); disimpan
     *   hanya bila keterangan DQ. Tidak dikirim (isian wasit, K239): pasal
     *   tersimpan tetap selama keterangannya tetap DQ.
     * - `peringkat`, `urutan_tiba`, `lintasan` (F12-02): angka isian juri,
     *   kosong = tidak ada. Peringkat sama boleh. Peringkat dikosongkan
     *   sendiri bila keterangan DNS, DNF, DQ, atau NM. Kunci yang tidak
     *   dikirim mempertahankan isian tersimpan.
     * - `angin`: daftar teks angin tiap lompatan, sejajar `percobaan` (Lompat
     *   Jauh, F15-14); tidak dikirim = angin tersimpan tetap.
     * - `ketinggian`: sentimeter => tanda O/X/P (Lompat Tinggi, F15-14), hanya
     *   ketinggian di daftar babak; tidak dikirim = tanda tersimpan tetap.
     *   Bila ada tanda, prestasi = best dari tanda (isian prestasi
     *   diabaikan), gagal semua = NM, dan peringkat kosong diisi dengan
     *   hitung mundur (K377); tanpa tanda, prestasi isian lama tetap dipakai.
     * - `versi`: `hasilBabak()['versi']` saat isian dibuka; bila baris sudah
     *   diubah sejak itu, simpanan ditolak dengan `PESAN_BENTROK`.
     *
     * Baris yang isinya sama dengan yang tersimpan dilewati. Penyimpanan
     * mengunci baris babak (`SELECT … FOR UPDATE`), jadi admin lain di babak
     * yang sama menunggu sebentar; babak lain tidak terpengaruh.
     *
     * @param array<int|string, mixed> $isian id hasil => isian baris
     *
     * @return array<int, string> id hasil => pesan galat; kosong bila tersimpan
     */
    public function simpanHasil(int $babakId, array $isian): array
    {
        $babak = $this->babak($babakId);

        if ($babak === null) {
            return [0 => 'Babak tidak ditemukan. Muat ulang halaman.'];
        }

        $nomor = $babak['nomor'];
        $jenis = $nomor['jenis_hasil'];
        $ada   = array_column($this->db->table('hasil')->select('id')->where('babak_id', $babakId)->get()->getResultArray(), 'id', 'id');
        $galat = [];
        $siap  = [];
        $multi = $jenis === JenisHasil::MULTI;

        if ($multi && $nomor['komponen'] === []) {
            return [0 => 'Nomor ini belum punya tabel skor. Pilih tabel skor dan komponennya di Pengaturan > Nomor lomba.'];
        }

        $barisSkor = $multi ? (new DataTabelSkor($this->db))->barisKomponen((int) $nomor['tabel_skor_id'], $nomor['komponen'], $nomor['kategori']) : [];
        $otomatis  = self::peringkatOtomatis($babak);

        foreach ($isian as $id => $baris) {
            $id = (int) $id;

            if (! isset($ada[$id]) || ! is_array($baris)) {
                continue;
            }

            $urai = $this->uraiBaris($nomor, $barisSkor, $baris, $babak['ketinggian']);

            if (isset($urai['galat'])) {
                $galat[$id] = $urai['galat'];

                continue;
            }

            $angka = self::uraiAngkaLapangan($baris, PembagiSeri::pakaiLintasan($jenis));

            if (isset($angka['galat'])) {
                $galat[$id] = $angka['galat'];

                continue;
            }

            $data = $urai['data'] + $angka['data'];

            // Tanpa peringkat untuk DNS, DNF, DQ, dan NM (F11-05).
            if (Peringkat::tanpaPeringkat($data['keterangan'])) {
                $data['peringkat'] = null;
            }

            // Babak berperingkat gabungan (F17-07, K336): peringkat dihitung dari prestasi semua heat sesudah simpan.
            if ($otomatis) {
                unset($data['peringkat']);
            }

            $siap[$id] = [
                'data'      => $data,
                'percobaan' => $urai['percobaan'],
                'versi'     => is_numeric($baris['versi'] ?? null) ? (int) $baris['versi'] : null,
            ];
        }

        if ($galat !== []) {
            return $galat;
        }

        $sekarang = date('Y-m-d H:i:s');

        $tangan = $jenis === JenisHasil::WAKTU && $nomor['waktu_tangan'];

        $kodeJarak = Percobaan::komponenJarak($nomor)['kode'] ?? null;
        $lompat    = LompatTinggi::adalah($nomor);

        $galat = $this->transaksi(function () use ($siap, $sekarang, $babakId, $tangan, $otomatis, $nomor, $kodeJarak, $lompat): array {
            $this->kunciBabak($babakId);

            $kini    = [];
            $ubah    = [];
            $bentrok = [];
            // Tanding ulang Lompat Tinggi yang berubah (K400): peringkat kelompok samanya dihitung ulang.
            $ulang = false;

            foreach ($this->db->table('hasil')->select('id, prestasi, rincian, percobaan, angin_percobaan, seperseribu, ketinggian, tanding_ulang, keterangan, pasal, peringkat, urutan_tiba, lintasan, versi')->where('babak_id', $babakId)->get()->getResultArray() as $h) {
                $kini[(int) $h['id']] = $h;
            }

            foreach ($siap as $id => $s) {
                if (! isset($kini[$id])) {
                    continue;
                }

                $lama = $kini[$id];
                $data = $s['data'];

                // Lompat Tinggi (K377): tanda tersimpan tetap menentukan prestasi bila tandanya tidak dikirim.
                if ($lompat && ! array_key_exists('ketinggian', $data)) {
                    $best = LompatTinggi::terbaik(LompatTinggi::baca($lama['ketinggian']));

                    if ($best !== null && ! Peringkat::tanpaPeringkat($data['keterangan'])) {
                        $data['prestasi'] = $best;
                    }
                }

                // Prestasi tidak diubah di halaman hasil: percobaan tersimpan tetap,
                // juga percobaan tanpa lompatan sah (NM, F11-05). Komponen
                // Trilomba jarak (F17-11) membandingkan prestasi komponennya, bukan poin.
                $sama = $kodeJarak !== null
                    ? (TabelSkor::bacaRincian($lama['rincian'])[$kodeJarak]['prestasi'] ?? null) === (TabelSkor::bacaRincian($data['rincian'])[$kodeJarak]['prestasi'] ?? null)
                    : ($data['prestasi'] === null ? $lama['prestasi'] === null : $lama['prestasi'] !== null && (int) $lama['prestasi'] === $data['prestasi']);

                if (! $s['percobaan'] && $lama['percobaan'] !== null && $sama) {
                    $data['percobaan'] = $lama['percobaan'];
                }

                // Waktu tangan (F11-04): prestasi lama yang tampil sama tidak ditulis ulang.
                if ($tangan && $lama['prestasi'] !== null && $data['prestasi'] === Prestasi::bulatTangan((int) $lama['prestasi'])) {
                    $data['prestasi']    = (int) $lama['prestasi'];
                    $data['seperseribu'] = $lama['seperseribu'] === null ? null : (int) $lama['seperseribu'];
                }

                if (! self::berubah($lama, $data)) {
                    continue;
                }

                if ($s['versi'] !== null && $s['versi'] !== (int) $lama['versi']) {
                    $bentrok[$id] = self::PESAN_BENTROK;

                    continue;
                }

                $ubah[$id] = $data + ['versi' => (int) $lama['versi'] + 1];
                $ulang     = $ulang || (array_key_exists('tanding_ulang', $data) && self::berubah($lama, ['tanding_ulang' => $data['tanding_ulang']]));
            }

            if ($bentrok !== []) {
                return $bentrok;
            }

            foreach ($ubah as $id => $data) {
                $this->db->table('hasil')->where('id', $id)->update($data + ['diubah_pada' => $sekarang]);
            }

            if ($otomatis) {
                $this->tulisPeringkatGabungan($babakId, $nomor);
            } elseif ($lompat) {
                $this->isiPeringkatTinggi($babakId, $nomor, array_keys($siap), $ulang);
            }

            return [];
        });

        if ($galat !== []) {
            return $galat;
        }

        // Rekor kejuaraan (F11-06): hasil terbit yang diubah dihitung ulang.
        (new Rekor($this->db))->perbarui($nomor['id']);

        return [];
    }

    /**
     * Peringkat babak ini dihitung sistem dari prestasi semua heat atau
     * kelompok (F17-07, K336)? Babak berperingkat gabungan
     * (`CaraStart::peringkatGabungan()`): Heat dan lintasan atau Start
     * bersama yang dibagi lebih dari satu heat atau kelompok, babak apa pun.
     * Kotak peringkatnya hanya dibaca; isian peringkat diabaikan.
     *
     * @param array<string, mixed> $babak `babak()`
     */
    public static function peringkatOtomatis(array $babak): bool
    {
        return CaraStart::peringkatGabungan($babak['nomor']['cara_start'] ?? null, (bool) $babak['final'], (int) ($babak['jumlah_seri'] ?? 0));
    }

    /**
     * Tulis ulang peringkat gabungan babak berperingkat otomatis dari
     * prestasi yang tersimpan (F17-07, K336), misalnya hasil yang diisi
     * sebelum aturan ini berlaku.
     *
     * @return int banyak baris yang peringkatnya berubah
     */
    public function terapkanPeringkatGabungan(int $babakId): int
    {
        $babak = $this->babak($babakId);

        if ($babak === null || ! self::peringkatOtomatis($babak)) {
            return 0;
        }

        return (int) $this->transaksi(function () use ($babakId, $babak): int {
            $this->kunciBabak($babakId);

            return $this->tulisPeringkatGabungan($babakId, $babak['nomor']);
        });
    }

    /**
     * Babak berperingkat gabungan yang peringkat tersimpannya belum sama
     * dengan urutan prestasi semua heat (F17-07, K336), misalnya Penyisihan
     * yang diisi peringkat per heat sebelum aturan ini. Dipakai
     * `php spark hasil:peringkat-gabungan` dan `pembaruan:periksa`.
     *
     * @return list<array{id: int, judul: string, beda: int}>
     */
    public function babakPeringkatBeda(): array
    {
        $daftar = [];
        $babak  = $this->db->table('babak b')
            ->select('b.id')
            ->join('nomor_lomba nl', 'nl.id = b.nomor_lomba_id')
            ->where('b.jumlah_seri >', 1)
            ->whereIn('nl.cara_start', [CaraStart::LINTASAN, CaraStart::BERSAMA])
            ->orderBy('b.id')
            ->get()->getResultArray();

        foreach ($babak as $b) {
            $data = $this->babak((int) $b['id']);

            if ($data === null || ! self::peringkatOtomatis($data)) {
                continue;
            }

            $baris  = $this->hasilBabak($data['id'], $data['nomor']);
            $hitung = PeringkatGabungan::hitung($baris, (string) $data['nomor']['jenis_hasil']);
            $beda   = count(array_filter($baris, static fn (array $h): bool => ($hitung[$h['id']] ?? null) !== $h['peringkat']));

            if ($beda > 0) {
                $daftar[] = ['id' => $data['id'], 'judul' => $data['nomor']['nama'] . ' ' . $data['nomor']['kelompok_umur'] . ' · ' . $data['nama'], 'beda' => $beda];
            }
        }

        return $daftar;
    }

    /**
     * Peringkat gabungan dari prestasi ke kolom `peringkat` (dalam transaksi
     * pemanggil). Versi baris tidak dinaikkan: isian wasit heat lain tidak
     * bentrok, karena peringkatnya tidak ikut dikirim.
     *
     * @param array<string, mixed> $nomor `nomor()`
     */
    private function tulisPeringkatGabungan(int $babakId, array $nomor): int
    {
        $baris  = $this->hasilBabak($babakId, $nomor);
        $hitung = PeringkatGabungan::hitung($baris, (string) $nomor['jenis_hasil']);
        $ubah   = 0;

        foreach ($baris as $h) {
            $baru = $hitung[$h['id']] ?? null;

            if ($baru !== $h['peringkat']) {
                $this->db->table('hasil')->where('id', $h['id'])->update(['peringkat' => $baru]);
                $ubah++;
            }
        }

        return $ubah;
    }

    /**
     * Lompat Tinggi (K377): peringkat kosong di baris yang baru disimpan diisi
     * dari hitung mundur per heat (`UrutPeringkat::usul()`: best, lalu gagal
     * paling sedikit di best, lalu total gagal paling sedikit). Peringkat yang
     * diisi wasit tetap (K299). Tanpa lompatan berhasil, DNS, dan NM tanpa
     * peringkat.
     *
     * Tanding ulang (K400): bila urutan tanding ulang berubah (`$ulang`),
     * peringkat semua baris yang sama di peringkat 1–3 ditulis ulang dari
     * hitung mundur dan tanding ulang. Tanding ulang di baris yang tidak lagi
     * sama di 1–3 dikosongkan.
     *
     * @param array<string, mixed> $nomor `nomor()`
     * @param list<int>            $ids   id hasil yang disimpan
     */
    private function isiPeringkatTinggi(int $babakId, array $nomor, array $ids, bool $ulang = false): void
    {
        $disimpan = array_flip($ids);
        $kelompok = [];

        foreach ($this->hasilBabak($babakId, $nomor) as $h) {
            $kelompok[(int) ($h['seri'] ?? 0)][$h['id']] = $h;
        }

        foreach ($kelompok as $baris) {
            $hitung = UrutPeringkat::usul($baris, JenisHasil::JARAK);
            $usul   = $hitung['peringkat'];
            $boleh  = array_flip($hitung['ulang']);

            foreach ($baris as $id => $h) {
                $data = [];

                if (! isset($boleh[$id]) && $h['tanding_ulang'] !== null) {
                    $data['tanding_ulang'] = null;
                }

                $tulis = (isset($disimpan[$id]) && $h['peringkat'] === null) || ($ulang && isset($boleh[$id]));

                if ($tulis && ($usul[$id] ?? null) !== null && $usul[$id] !== $h['peringkat']) {
                    $data['peringkat'] = $usul[$id];
                }

                if ($data !== []) {
                    $this->db->table('hasil')->where('id', $id)->set('versi', 'versi + 1', false)->update($data);
                }
            }
        }
    }

    /**
     * Urai peringkat, urutan tiba, dan lintasan isian juri (F12-02, K197).
     * Hanya kunci yang dikirim yang diurai; kosong = `null`.
     *
     * @param array<string, mixed> $baris
     *
     * @return array{data: array<string, int|null>}|array{galat: string}
     */
    public static function uraiAngkaLapangan(array $baris, bool $lintasan): array
    {
        $kotak = [
            'peringkat'   => ['Peringkat', self::PERINGKAT_MAKSIMAL],
            'urutan_tiba' => ['Urutan tiba', self::PERINGKAT_MAKSIMAL],
            'lintasan'    => [$lintasan ? 'Lintasan' : 'Urutan tampil', PembagiSeri::KELOMPOK_MAKSIMAL],
        ];
        $data = [];

        foreach ($kotak as $kunci => [$label, $batas]) {
            if (! array_key_exists($kunci, $baris)) {
                continue;
            }

            $teks = is_scalar($baris[$kunci]) ? trim((string) $baris[$kunci]) : '';

            if ($teks === '') {
                $data[$kunci] = null;

                continue;
            }

            if (preg_match('/^\d{1,3}$/D', $teks) !== 1 || (int) $teks < 1 || (int) $teks > $batas) {
                return ['galat' => $label . ' "' . $teks . '" belum benar. Tulis angka 1 sampai ' . $batas . ', atau kosongkan.'];
            }

            $data[$kunci] = (int) $teks;
        }

        return ['data' => $data];
    }

    /**
     * Terbitkan (`true`) atau tarik kembali (`false`) hasil satu nomor.
     *
     * Rekor kejuaraan (F11-06): terbit mencatat rekor baru dari babak Final,
     * tarik kembali menghapusnya sehingga rekor lama berlaku lagi.
     */
    public function terbitkan(int $nomorId, bool $terbit): void
    {
        $this->db->table('nomor_lomba')->where('id', $nomorId)->update(['hasil_terbit_pada' => $terbit ? date('Y-m-d H:i:s') : null]);
        (new Rekor($this->db))->perbarui($nomorId);
    }

    /**
     * ACC panitia hasil satu babak untuk videotron, atau batalkan (F17-42,
     * K368). Hasil babak yang di-ACC tayang di videotron walau nomornya belum
     * terbit; web publik dan klasemen tetap menunggu Terbitkan.
     */
    public function accPanitia(int $babakId, bool $acc): void
    {
        $this->db->table('babak')->where('id', $babakId)->update(['acc_panitia_pada' => $acc ? date('Y-m-d H:i:s') : null]);
    }

    /**
     * Juara I–III (atau peringkat 1 sampai `$sampai`) dari babak Final semua
     * nomor (atau yang terbit saja), untuk klasemen (F8-05); metode poin (F9-11)
     * memakai `$sampai` 8. Rekap juara (F17-47, K375) memakai hasil yang sama.
     *
     * @return list<array{nomor_id: int, nomor: string, kelompok_umur_id: int, kelompok_umur: string, terbit: bool, peringkat: int, nama: string, sekolah: string, npsn: string|null, pendaftaran_id: int, jenjang: string, beregu: bool, nomor_dada: string|null, anggota: list<string>, prestasi_teks: string, prestasi_poin: bool, keterangan: string|null, pasal: string|null}>
     */
    public function juara(bool $hanyaTerbit = false, int $sampai = 3): array
    {
        $juara = [];

        foreach ($this->daftarNomor($hanyaTerbit) as $ku) {
            foreach ($ku['nomor'] as $n) {
                // Nomor yang tidak dilombakan keluar dari klasemen (F11-03); nomor
                // komponen juga, juaranya dari nomor gabungan (F17-01, K330).
                if (! $n['final'] || ! $n['dilombakan'] || $n['gabung_ke'] !== null) {
                    continue;
                }

                $nomor = $this->nomor($n['id']);
                $final = $this->db->table('babak')->select('id')->where('nomor_lomba_id', $n['id'])->where('final', 1)->get()->getRow();

                if ($nomor === null || $final === null) {
                    continue;
                }

                foreach ($this->hasilBabak((int) $final->id, $nomor) as $h) {
                    if ($h['peringkat'] !== null && $h['peringkat'] <= $sampai) {
                        $juara[] = [
                            'nomor_id'       => $n['id'],
                            'nomor'          => $n['nama'],
                            'kelompok_umur_id' => $ku['id'],
                            'kelompok_umur'  => $ku['nama'],
                            'terbit'         => $n['terbit_pada'] !== null,
                            'peringkat'      => $h['peringkat'],
                            'nama'           => $h['nama'],
                            'sekolah'        => $h['sekolah'],
                            'npsn'           => $h['npsn'],
                            'pendaftaran_id' => $h['pendaftaran_id'],
                            'jenjang'        => $h['jenjang'],
                            // Rekap juara (F17-47, K375): BIB dan prestasi seperti halaman hasil.
                            'beregu'         => $n['jenis'] === 'beregu',
                            'nomor_dada'     => $h['nomor_dada'],
                            // Rekap perolehan medali per sekolah (F17-56, K385): anggota inti regu.
                            'anggota'        => $h['anggota'],
                            'prestasi_teks'  => $h['prestasi_teks'],
                            'prestasi_poin'  => $h['rincian'] !== [],
                            'keterangan'     => $h['keterangan'],
                            'pasal'          => $h['pasal'],
                        ];
                    }
                }
            }
        }

        return $juara;
    }

    /**
     * Klasemen sekolah per kelompok umur memakai metode, poin, dan gabungan
     * kelompok umur dari Pengaturan > Hasil (F9-11, F11-02): `Klasemen::hitung()`
     * atas peringkat 1–8 babak Final. Kelompok umur di luar klasemen (K402)
     * tidak dihitung dan nomornya tidak menahan klasemen sementara.
     * Dipakai halaman klasemen admin dan publik, unduhan, dan videotron.
     *
     * @return array<string, array<string, mixed>>
     */
    public function klasemen(bool $hanyaTerbit = false): array
    {
        $susunan = MetodeKlasemen::susunan($this->db);
        $luar    = MetodeKlasemen::luar();

        // Klasemen sementara sampai semua nomornya selesai, tanpa juara umum (F17-10, K337).
        return Klasemen::tandaiStatus(
            Klasemen::hitung(Klasemen::tanpaLuar($this->juara($hanyaTerbit, Klasemen::PERINGKAT_POIN), $luar), MetodeKlasemen::metode(), MetodeKlasemen::poin(), $susunan),
            $susunan,
            Klasemen::tanpaLuar($this->nomorBelumSelesai(), $luar),
            MetodeKlasemen::status(),
        );
    }

    /**
     * Nomor klasemen yang belum selesai (F17-10, K337): dilombakan, bukan nomor
     * komponen, sudah punya babak, tetapi belum punya babak Final atau hasilnya
     * belum terbit. Nomor tanpa babak sama sekali tidak dihitung.
     *
     * @return list<array{id: int, nama: string, kelompok_umur_id: int, kelompok_umur: string}>
     */
    public function nomorBelumSelesai(): array
    {
        $belum = [];

        foreach ($this->daftarNomor() as $ku) {
            foreach ($ku['nomor'] as $n) {
                if (! $n['dilombakan'] || $n['gabung_ke'] !== null || $n['babak'] === 0) {
                    continue;
                }

                if (! $n['final'] || $n['terbit_pada'] === null) {
                    $belum[] = ['id' => $n['id'], 'nama' => $n['nama'], 'kelompok_umur_id' => $ku['id'], 'kelompok_umur' => $ku['nama']];
                }
            }
        }

        return $belum;
    }

    /**
     * Nama peserta regu: nama sekolah, ditambah nama regu bila sekolah itu
     * punya lebih dari satu regu di nomor tersebut (K108).
     */
    public static function namaRegu(string $sekolah, string $regu, bool $tunggal): string
    {
        return $tunggal ? $sekolah : $sekolah . ' – ' . Regu::label($regu);
    }

    /**
     * Anggota regu satu baris untuk daftar heat (F17-05, K334): BIB dan nama,
     * inti dulu lalu cadangan, misalnya "2104 Ani, 2105 Budi, 2108 Cici
     * (cadangan)". Baris tanpa rincian memakai nama anggota inti.
     *
     * @param array<string, mixed> $p satu baris `hasilBabak()`
     */
    public static function teksAnggota(array $p): string
    {
        $rinci = $p['anggota_rinci'] ?? [];

        if ($rinci === []) {
            return implode(', ', $p['anggota'] ?? []);
        }

        return implode(', ', array_map(static fn (array $a): string => trim($a['bib'] . ' ' . $a['nama']) . ($a['cadangan'] ? ' (cadangan)' : ''), $rinci));
    }

    public static function rapikanNama(string $nama): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $nama));
    }

    /**
     * Jenis babak (`JENIS_BABAK`, K208) dari nama babak, termasuk nama lama
     * seperti "Penyisihan seri 1" atau "Semifinal"; `null` bila tidak dikenali.
     *
     *     HasilLomba::jenisBabak('Semifinal');   // 'Semi final'
     */
    public static function jenisBabak(string $nama): ?string
    {
        $rapat = (string) preg_replace('/[\s\-]+/u', '', mb_strtolower($nama));

        foreach (array_reverse(self::JENIS_BABAK) as $jenis) {
            if (str_starts_with($rapat, str_replace(' ', '', mb_strtolower($jenis)))) {
                return $jenis;
            }
        }

        return null;
    }

    /**
     * Urai isian satu baris menjadi kolom `hasil` (tanpa peringkat).
     *
     * @param array<string, mixed>                      $nomor     `nomor()`
     * @param array<string, list<array{0: int, 1: int}>> $barisSkor baris tabel skor (multi)
     * @param array<string, mixed>                      $baris     isian baris
     * @param list<int>                                 $tinggi    daftar ketinggian babak (Lompat Tinggi, F15-14)
     *
     * @return array{data: array{prestasi: int|null, rincian: string|null, percobaan: string|null, seperseribu: int|null, keterangan: string|null, pasal?: string|null, angin_percobaan?: string|null, ketinggian?: string|null, tanding_ulang?: int|null}, percobaan: bool}|array{galat: string}
     */
    private function uraiBaris(array $nomor, array $barisSkor, array $baris, array $tinggi = []): array
    {
        $jenis     = $nomor['jenis_hasil'];
        $rincian   = null;
        $percobaan = null;
        $ribu      = null;
        $lompat    = LompatTinggi::adalah($nomor);
        $adaCoba   = ! $lompat && Percobaan::dipakai($nomor) && is_array($baris['percobaan'] ?? null);
        $nm        = false;
        $tanda     = null;

        // Lompat Tinggi (K377): tanda O/X tiap ketinggian; prestasi = best, dihitung di sini.
        if ($lompat && is_array($baris['ketinggian'] ?? null)) {
            $uraiT = LompatTinggi::urai($baris['ketinggian'], $tinggi, LompatTinggi::percobaanKetinggian($nomor));

            if ($uraiT['galat'] !== null) {
                return ['galat' => $uraiT['galat']];
            }

            $tanda = $uraiT['ketinggian'] ?? [];
        }

        $adaTanda = $tanda !== null && $tanda !== [];

        if ($jenis === JenisHasil::MULTI) {
            $isianK = is_array($baris['komponen'] ?? null) ? $baris['komponen'] : [];

            // Komponen Trilomba jarak (F17-11): prestasi komponen = jarak sah terbaik dari percobaan.
            if ($adaCoba) {
                $coba = Percobaan::urai($baris['percobaan'], Percobaan::jumlahUntuk($nomor));

                if ($coba['galat'] !== null) {
                    return ['galat' => $coba['galat']];
                }

                $kode      = Percobaan::komponenJarak($nomor)['kode'] ?? '';
                $isianK    = [$kode => Prestasi::tulis($coba['percobaan'] === null ? null : Percobaan::terbaik($coba['percobaan']), JenisHasil::JARAK)];
                $percobaan = Percobaan::tulis($coba['percobaan']);
                $nm        = Percobaan::semuaGagal($coba['percobaan'], Percobaan::jumlahUntuk($nomor));
            }

            $hitung   = TabelSkor::hitung($nomor['komponen'], $barisSkor, $isianK);
            $prestasi = ['nilai' => $hitung['total'], 'galat' => $hitung['galat'] === [] ? null : implode(' ', $hitung['galat'])];
            $rincian  = $hitung['total'] === null ? null : TabelSkor::tulisRincian($hitung['rincian']);
        } elseif ($adaCoba) {
            $coba      = Percobaan::urai($baris['percobaan'], Percobaan::jumlahUntuk($nomor));
            $prestasi  = ['nilai' => $coba['percobaan'] === null ? null : Percobaan::terbaik($coba['percobaan']), 'galat' => $coba['galat']];
            $percobaan = Percobaan::tulis($coba['percobaan']);
            $nm        = Percobaan::semuaGagal($coba['percobaan'], Percobaan::jumlahUntuk($nomor));
        } elseif ($adaTanda) {
            // Prestasi isian diabaikan: best dari tanda; gagal semua = NM.
            $prestasi = ['nilai' => LompatTinggi::terbaik($tanda), 'galat' => null];
            $nm       = LompatTinggi::semuaGagal($tanda, LompatTinggi::percobaanKetinggian($nomor));
        } elseif ($jenis === JenisHasil::WAKTU) {
            $prestasi = Prestasi::uraiWaktuRinci(is_string($baris['prestasi'] ?? null) ? $baris['prestasi'] : '');
            $ribu     = $prestasi['seperseribu'];

            // Waktu tangan (F11-04, TR 19): ke atas ke 0,1 detik, tanpa seperseribu.
            if (($nomor['waktu_tangan'] ?? false) === true && $prestasi['nilai'] !== null) {
                $prestasi['nilai'] = Prestasi::bulatTangan($prestasi['nilai']);
                $ribu              = null;
            }
        } else {
            $prestasi = Prestasi::urai(is_string($baris['prestasi'] ?? null) ? $baris['prestasi'] : '', $jenis);
        }

        if ($prestasi['galat'] !== null) {
            return ['galat' => $prestasi['galat']];
        }

        // NM, r, dan pasal DQ (F11-05, CR 25).
        $keterangan = Peringkat::keterangan($baris['keterangan'] ?? null);
        $pasal      = Peringkat::pasal($baris['pasal'] ?? null);

        if ($keterangan !== null && Peringkat::jenisKeterangan($nomor) !== JenisHasil::JARAK && in_array($keterangan, Peringkat::HANYA_JARAK, true)) {
            return ['galat' => 'Keterangan ' . $keterangan . ' hanya untuk nomor lompat dan lempar. Pilih DNS, DNF, atau DQ.'];
        }

        if ($keterangan === 'NM' && $prestasi['nilai'] !== null) {
            if (! $adaCoba && ! $adaTanda) {
                return ['galat' => 'NM berarti tidak ada lompatan atau lemparan sah. Kosongkan prestasinya, atau pilih keterangan lain.'];
            }

            // Ada percobaan sah: NM tidak berlaku lagi.
            $keterangan = null;
        }

        if ($keterangan === null && $nm) {
            $keterangan = 'NM';
        }

        if ($keterangan === 'DQ' && $pasal === false) {
            return ['galat' => 'Pasal "' . trim((string) $baris['pasal']) . '" belum benar. Tulis pendek, paling banyak ' . Peringkat::PANJANG_PASAL . ' huruf, misalnya TR16.8.'];
        }

        $data = [
            'prestasi'    => $prestasi['nilai'],
            'rincian'     => $rincian,
            'percobaan'   => $percobaan,
            'seperseribu' => $ribu,
            'keterangan'  => $keterangan,
            'pasal'       => $keterangan === 'DQ' && is_string($pasal) ? $pasal : null,
        ];

        // Pasal tidak dikirim (isian wasit, K239): pasal DQ tersimpan tidak disentuh.
        if ($keterangan === 'DQ' && ! array_key_exists('pasal', $baris)) {
            unset($data['pasal']);
        }

        // Isian laporan (F15-14), hanya bila dikirim: angin tiap lompatan dan tanda O/X/P.
        if (is_array($baris['angin'] ?? null) && Angin::perLompatan($nomor)) {
            $angin = Angin::uraiPercobaan($baris['angin'], Percobaan::jumlahUntuk($nomor));

            if ($angin['galat'] !== null) {
                return ['galat' => $angin['galat']];
            }

            $data['angin_percobaan'] = Angin::tulisPercobaan($angin['angin']);
        }

        if ($tanda !== null) {
            $data['ketinggian'] = LompatTinggi::tulis($tanda);
        }

        // Tanding ulang Lompat Tinggi (K400), hanya bila dikirim: urutan 1 = terbaik.
        if ($lompat && array_key_exists('tanding_ulang', $baris)) {
            $teks = is_scalar($baris['tanding_ulang']) ? trim((string) $baris['tanding_ulang']) : '';

            if ($teks !== '' && preg_match('/^[1-9]$/D', $teks) !== 1) {
                return ['galat' => 'Tanding ulang "' . $teks . '" belum benar. Tulis urutan hasil tanding ulang: 1 untuk yang terbaik, lalu 2, 3.'];
            }

            $data['tanding_ulang'] = $teks === '' || Peringkat::tanpaPeringkat($keterangan) ? null : (int) $teks;
        }

        return ['data' => $data, 'percobaan' => $adaCoba];
    }

    /**
     * Isi baris berbeda dari yang tersimpan?
     *
     * @param array<string, mixed> $lama baris `hasil`
     * @param array<string, mixed> $baru kolom yang akan disimpan
     */
    private static function berubah(array $lama, array $baru): bool
    {
        foreach ($baru as $kolom => $nilai) {
            $tersimpan = $lama[$kolom] ?? null;

            if (($tersimpan === null) !== ($nilai === null) || ($nilai !== null && (string) $tersimpan !== (string) $nilai)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Kunci baris babak sampai transaksi selesai (F9-09): penyimpanan hasil
     * babak yang sama berjalan bergantian, babak lain tidak tertahan.
     */
    private function kunciBabak(int $babakId): void
    {
        $this->db->query('SELECT id FROM ' . $this->db->prefixTable('babak') . ' WHERE id = ? FOR UPDATE', [$babakId]);
    }

    /**
     * Jalankan `$kerja` dalam satu transaksi: semua tersimpan atau tidak ada.
     *
     * transBegin/transCommit dalam try/catch, bukan transStart/transComplete:
     * dalam mode ketat status gagal transaksi lain di koneksi yang sama tidak
     * ikut membatalkan penyimpanan ini (lihat `FaqModel::pindah()`, #129).
     *
     * @template T
     *
     * @param callable(): T $kerja
     *
     * @return T
     */
    private function transaksi(callable $kerja): mixed
    {
        $this->db->transBegin();

        try {
            $hasil = $kerja();
            $this->db->transCommit();

            return $hasil;
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }

    /**
     * Trilomba utuh (multi-lomba lebih dari satu komponen) hanya punya satu
     * babak, yaitu Final: hasilnya dari Gabungkan hasil atau isian langsung,
     * tanpa Penyisihan dan Semi final (F17-21, K346). Murni.
     *
     * @param array<string, mixed> $nomor `nomor()`
     */
    public static function hanyaFinal(array $nomor): bool
    {
        return GabunganNomor::bisaGabungan($nomor, null);
    }

    /**
     * @param array<string, mixed> $nomor `nomor()`
     *
     * @return array<string, string>
     */
    private function periksaBabak(array $nomor, string $nama, bool $final, ?int $kecuali): array
    {
        $nomorId = (int) $nomor['id'];
        $galat   = [];

        if (self::hanyaFinal($nomor) && ! $final) {
            $galat['final'] = 'Trilomba hanya punya satu babak, yaitu Final. Hasilnya diisi lewat Gabungkan hasil dari nomor komponennya.';
        }

        if ($nama === '') {
            $galat['nama'] = 'Nama babak belum diisi. Contoh: Penyisihan heat 1, Semifinal, atau Final.';
        } elseif (mb_strlen($nama) > self::NAMA_BABAK_MAKSIMAL) {
            $galat['nama'] = 'Nama babak terlalu panjang. Persingkat menjadi paling banyak ' . self::NAMA_BABAK_MAKSIMAL . ' huruf.';
        } else {
            $kembar = $this->db->table('babak')->where('nomor_lomba_id', $nomorId)->where('LOWER(nama)', mb_strtolower($nama));

            if ($kecuali !== null) {
                $kembar->where('id !=', $kecuali);
            }

            if ($kembar->countAllResults() > 0) {
                $galat['nama'] = 'Babak ' . $nama . ' sudah ada di nomor ini. Pakai nama lain, misalnya tambahkan nomor heat-nya.';
            }
        }

        if ($final) {
            $ada = $this->db->table('babak')->where('nomor_lomba_id', $nomorId)->where('final', 1);

            if ($kecuali !== null) {
                $ada->where('id !=', $kecuali);
            }

            if ($ada->countAllResults() > 0) {
                $galat['final'] = 'Nomor ini sudah punya babak Final. Satu nomor hanya boleh punya satu Final. Hapus dulu tanda Final di babak lain.';
            }
        }

        return $galat;
    }

    /**
     * @param array<string, mixed> $nomor
     * @param list<string>         $kunci
     */
    private function tulisPeserta(int $babakId, array $nomor, array $kunci, string $sekarang): void
    {
        $baris = [];

        foreach ($kunci as $k) {
            if ($nomor['jenis'] === 'beregu' && preg_match('/^r:(\d+):(.+)$/uD', $k, $m) === 1) {
                $baris[] = ['babak_id' => $babakId, 'atlet_id' => null, 'pendaftaran_id' => (int) $m[1], 'regu' => $m[2], 'dibuat_pada' => $sekarang, 'diubah_pada' => $sekarang];
            } elseif ($nomor['jenis'] !== 'beregu' && preg_match('/^a:(\d+)$/D', $k, $m) === 1) {
                $baris[] = ['babak_id' => $babakId, 'atlet_id' => (int) $m[1], 'pendaftaran_id' => null, 'regu' => null, 'dibuat_pada' => $sekarang, 'diubah_pada' => $sekarang];
            }
        }

        if ($baris !== []) {
            $this->db->table('hasil')->insertBatch($baris);
        }
    }

    /**
     * Regu pendaftaran Lunas di satu nomor (unik per pendaftaran dan regu).
     *
     * @return list<array{pendaftaran_id: int, regu: string, nama_sekolah: string, npsn: string|null}>
     */
    private function reguLunas(int $nomorId): array
    {
        return array_map(static fn (array $r): array => [
            'pendaftaran_id' => (int) $r['pendaftaran_id'],
            'regu'           => (string) $r['regu'],
            'nama_sekolah'   => (string) $r['nama_sekolah'],
            'npsn'           => $r['npsn'],
        ], $this->db->table('atlet_nomor an')
            ->select('a.pendaftaran_id, an.regu, p.nama_sekolah, p.npsn')
            ->join('atlet a', 'a.id = an.atlet_id')
            ->join('pendaftaran p', 'p.id = a.pendaftaran_id')
            ->where('an.nomor_lomba_id', $nomorId)
            ->where('p.status', 'lunas')
            ->where('an.regu IS NOT NULL', null, false)
            ->groupBy('a.pendaftaran_id, an.regu, p.nama_sekolah, p.npsn')
            ->orderBy('p.nama_sekolah')->orderBy('an.regu')
            ->get()->getResultArray());
    }

    /**
     * Banyak regu per sekolah (NPSN, atau pendaftaran bila tanpa NPSN) di satu
     * nomor: label regu yang berbeda (K108). Regu A yang anggotanya juga dari
     * pendaftaran susulan ber-NPSN sama tetap satu regu (K105, F17-05).
     *
     * @return array<string, int>
     */
    private function jumlahReguSekolah(int $nomorId): array
    {
        $regu = [];

        foreach ($this->db->table('atlet_nomor an')
            ->select('a.pendaftaran_id, an.regu, p.npsn')
            ->join('atlet a', 'a.id = an.atlet_id')
            ->join('pendaftaran p', 'p.id = a.pendaftaran_id')
            ->where('an.nomor_lomba_id', $nomorId)
            ->where('an.regu IS NOT NULL', null, false)
            ->groupBy('a.pendaftaran_id, an.regu, p.npsn')
            ->get()->getResultArray() as $r) {
            $regu[self::kunciSekolah($r['npsn'], (int) $r['pendaftaran_id'])][(string) $r['regu']] = true;
        }

        return array_map('count', $regu);
    }

    /**
     * Anggota tiap regu satu nomor: `nama` = nama anggota inti urut nomor
     * atlet (dipakai banyak keluaran), `rinci` = semua anggota dengan BIB,
     * inti dulu lalu cadangan (daftar heat, F17-05, K334).
     *
     * @return array{nama: array<string, list<string>>, rinci: array<string, list<array{bib: string, nama: string, cadangan: bool}>>} kunci peserta => anggota
     */
    private function anggotaRegu(int $nomorId): array
    {
        $nama  = [];
        $rinci = [];

        foreach ($this->db->table('atlet_nomor an')
            ->select('a.pendaftaran_id, a.nama, a.nomor_dada, an.regu, an.peran')
            ->join('atlet a', 'a.id = an.atlet_id')
            ->where('an.nomor_lomba_id', $nomorId)
            ->where('an.regu IS NOT NULL', null, false)
            ->orderBy('an.peran = ' . $this->db->escape(Regu::INTI) . ' DESC', '', false)
            ->orderBy('a.nomor_dada IS NULL', '', false)->orderBy('a.nomor_dada')->orderBy('a.nama')
            ->get()->getResultArray() as $a) {
            $kunci    = 'r:' . $a['pendaftaran_id'] . ':' . $a['regu'];
            $cadangan = $a['peran'] !== Regu::INTI;

            if (! $cadangan) {
                $nama[$kunci][] = (string) $a['nama'];
            }

            $rinci[$kunci][] = ['bib' => (string) ($a['nomor_dada'] ?? ''), 'nama' => (string) $a['nama'], 'cadangan' => $cadangan];
        }

        return ['nama' => $nama, 'rinci' => $rinci];
    }

    private static function kunciSekolah(mixed $npsn, int $pendaftaranId): string
    {
        return is_string($npsn) && $npsn !== '' ? 'n' . $npsn : 'p' . $pendaftaranId;
    }
}
