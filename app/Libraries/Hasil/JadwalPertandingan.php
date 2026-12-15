<?php

namespace App\Libraries\Hasil;

use App\Libraries\Istilah;
use App\Libraries\Panel\RiwayatAdmin;
use App\Models\NomorLombaModel;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\I18n\Time;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use RuntimeException;
use Throwable;

/**
 * Jadwal pertandingan per babak (F9-07, K140 butir 9).
 *
 * Satu baris jadwal = satu babak di panel hasil (`babak`), jadi jadwal selalu
 * sama dengan babak yang diisi juri. Babak diberi `tanggal`, `jam_mulai`
 * dan `lokasi`; babak tanpa tanggal belum dijadwalkan dan tidak tampil
 * di halaman publik.
 *
 * Sesi bebas per hari, butir UPP/ISHOMA, dan komponen Trilomba (F13-04,
 * K218–K221): `barisHari()` menyusun babak dan butir satu hari menurut jam
 * (komponen menggantikan babak Trilomba di halaman publik), `simpanJadwal()`
 * menyimpan babak dan butir sekaligus dengan pemeriksaan nomor acara kembar
 * (Pa/Pi boleh, `bolehBersama()`), dan `petunjuk()` mengisi kotak "Langkah
 * berikutnya" (termasuk "jam tidak urut", `jamTidakUrut()`).
 *
 * Status otomatis (`status()`, murni):
 * - **Selesai**: hasil nomornya sudah terbit dan babak itu punya prestasi
 *   atau keterangan (DNS/DNF/DQ).
 * - **Berlangsung**: belum selesai dan waktu mulainya sudah lewat.
 * - **Belum mulai**: selain itu.
 *
 * Dipakai halaman publik `jadwal`, unduhan PDF per hari, halaman admin
 * Jadwal pertandingan, dan isian jadwal di halaman babak. F9-08 (seri dan
 * lintasan) memakai `babak()` dan `semua()` yang sama.
 *
 *     $jadwal = new JadwalPertandingan();
 *     $hari   = $jadwal->perHari();                     // ['2026-12-05' => [babak, …], …]
 *     JadwalPertandingan::status($babak, new DateTimeImmutable());   // 'berlangsung'
 *     $jadwal->simpan(12, ['tanggal' => '05/12/2026', 'jam_mulai' => '07.30', 'lokasi' => 'Lintasan utama']);
 *
 * Kode (F11-07, K172 butir 7; disebut "Kode" sejak K240, dulu "nomor
 * acara"): `babak.nomor_acara` untuk pembawa acara, juri, dan lembar hasil.
 * `beriNomorAcara()` memberi kode berurutan menurut jadwal mulai kode awal
 * pengaturan `NomorAcara.awal`; admin bisa mengubahnya per babak lewat isian
 * `nomor_acara`. Babak tanpa kode tetap tampil, hanya tanpa label
 * (`labelAcara()` kosong). Nama kolom, metode, dan alamat tetap memakai
 * "acara"; hanya teks tampilan yang berubah.
 *
 *     $jadwal->beriNomorAcara(101);                    // 24 babak terjadwal diberi nomor 101–124
 *     JadwalPertandingan::labelAcara(101);             // 'Kode 101'
 *     JadwalPertandingan::awalanAcara(101) . 'Final';  // 'Kode 101 · Final'
 */
final class JadwalPertandingan
{
    public const LOKASI_MAKSIMAL = 100;

    /**
     * Nomor acara terbesar (kolom SMALLINT UNSIGNED).
     */
    public const NOMOR_ACARA_MAKSIMAL = 9999;

    /**
     * Kode status => label.
     *
     * @var array<string, string>
     */
    public const STATUS = [
        'belum'       => 'Belum mulai',
        'berlangsung' => 'Berlangsung',
        'selesai'     => 'Selesai',
    ];

    /**
     * Tab "Belum dijadwalkan" (babak tanpa tanggal) di halaman admin (F15-36).
     */
    public const HARI_BELUM = 'belum';

    /**
     * Kiriman tabel jadwal: sidik `versiHari()` saat halaman dibuka (F15-36).
     */
    public const KUNCI_VERSI = 'versi';

    /**
     * Kunci bernama MySQL simpanan tabel jadwal (`simpanHari()`) dan lama menunggunya (detik).
     */
    private const KUNCI_SIMPAN = 'jadwal_pertandingan_simpan';

    private const TUNGGU_KUNCI = 10;

    private const NAMA_HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Semua babak beserta jadwalnya. Urut: yang terjadwal menurut tanggal dan
     * jam (jam kosong di akhir harinya), lalu yang belum dijadwalkan; dalam
     * waktu yang sama menurut kode (K284, kode kosong di akhir), lalu
     * kelompok umur, nomor lomba, babak (Final paling akhir), dan id.
     *
     * Babak nomor gabungan Trilomba (K330) tidak ikut; `$ikutKomponen`
     * menyisipkannya dengan hari dan jam komponen terakhirnya
     * (`sisipGabungan()`, F17-21, K346).
     *
     * `jam_seri` (F12-11): jam mulai per seri dari Excel jadwal panitia
     * (nomor seri => 'HH:MM'); seri tanpa jam mengikuti `jam`.
     *
     * @return list<array{id: int, nomor_id: int, nomor: string, nomor_lengkap: string, kategori: string, jenis_kelamin: string, kelompok_umur_id: int, kelompok_umur: string, babak: string, final: bool, tanggal: string|null, jam: string|null, jam_seri: array<int, string>, jumlah_seri: int|null, lokasi: string, nomor_acara: int|null, terbit: bool, ada_hasil: bool, tanpa_peringkat: int, tanpa_prestasi: int, seri_dikunci: bool, gabungan: bool, ikut_komponen: bool}>
     */
    public function semua(bool $ikutKomponen = false): array
    {
        $adaHasil = array_flip(array_map('intval', array_column($this->db->table('hasil')
            ->select('babak_id')
            ->groupStart()->where('prestasi IS NOT NULL', null, false)->orWhere('keterangan IS NOT NULL', null, false)->groupEnd()
            ->groupBy('babak_id')
            ->get()->getResultArray(), 'babak_id')));

        // Baris berprestasi yang peringkatnya masih kosong (F17-30, K355); DNS, DNF, DQ,
        // dan NM memang tanpa peringkat, r tetap berperingkat (Peringkat::tanpaPeringkat()).
        $tanpaPeringkat = array_column($this->db->table('hasil')
            ->select('babak_id, COUNT(*) AS jumlah')
            ->where('prestasi IS NOT NULL', null, false)
            ->where('peringkat IS NULL', null, false)
            ->groupStart()->where('keterangan IS NULL', null, false)->orWhereIn('keterangan', Peringkat::TETAP_DINILAI)->groupEnd()
            ->groupBy('babak_id')
            ->get()->getResultArray(), 'jumlah', 'babak_id');

        // Baris tanpa prestasi dan tanpa keterangan (Buku Lomba, F17-32, K358).
        $tanpaPrestasi = array_column($this->db->table('hasil')
            ->select('babak_id, COUNT(*) AS jumlah')
            ->where('prestasi IS NULL', null, false)
            ->where('keterangan IS NULL', null, false)
            ->groupBy('babak_id')
            ->get()->getResultArray(), 'jumlah', 'babak_id');

        $baris = $this->db->table('babak b')
            ->select('b.id, b.nama AS babak, b.final, b.tanggal, b.jam_mulai, b.jam_seri, b.jumlah_seri, b.lokasi, b.nomor_acara, b.seri_dikunci_pada, b.acc_panitia_pada, nl.id AS nomor_id, nl.nama, nl.kategori, nl.hasil_terbit_pada, ku.id AS kelompok_umur_id, ku.nama AS kelompok_umur')
            // Nomor gabungan Trilomba (punya nomor komponen, K330) tidak punya jadwal sendiri (F17-21).
            ->select(self::sqlNomorGabungan($this->db) . ' AS gabungan', false)
            ->join('nomor_lomba nl', 'nl.id = b.nomor_lomba_id')
            ->join('kelompok_umur ku', 'ku.id = nl.kelompok_umur_id')
            // Nomor yang tidak dilombakan keluar dari jadwal, lembar juri, dan videotron (F11-03).
            ->where('nl.tidak_dilombakan', 0)
            ->orderBy('b.tanggal IS NULL', '', false)->orderBy('b.tanggal')
            ->orderBy('b.jam_mulai IS NULL', '', false)->orderBy('b.jam_mulai')
            // Jam sama: urut kode (K284), babak tanpa kode di akhir.
            ->orderBy('b.nomor_acara IS NULL', '', false)->orderBy('b.nomor_acara')
            ->orderBy('ku.urutan')->orderBy('ku.id')
            ->orderBy('nl.urutan')->orderBy('nl.id')
            ->orderBy('b.final')->orderBy('b.urutan')->orderBy('b.id')
            ->get()->getResultArray();

        $daftar = array_map(static fn (array $b): array => [
            'id'               => (int) $b['id'],
            'nomor_id'         => (int) $b['nomor_id'],
            'nomor'            => (string) $b['nama'],
            'nomor_lengkap'    => NomorLombaModel::namaJudul($b),
            'kategori'         => (string) $b['kategori'],
            'jenis_kelamin'    => NomorLombaModel::KATEGORI[$b['kategori']] ?? '',
            'kelompok_umur_id' => (int) $b['kelompok_umur_id'],
            'kelompok_umur'    => (string) $b['kelompok_umur'],
            'babak'            => (string) $b['babak'],
            'final'            => (int) $b['final'] === 1,
            'tanggal'          => $b['tanggal'] === null ? null : (string) $b['tanggal'],
            'jam'              => $b['jam_mulai'] === null ? null : substr((string) $b['jam_mulai'], 0, 5),
            'jam_seri'         => self::bacaJamSeri($b['jam_seri']),
            'jumlah_seri'      => $b['jumlah_seri'] === null ? null : (int) $b['jumlah_seri'],
            'lokasi'           => (string) ($b['lokasi'] ?? ''),
            'nomor_acara'      => $b['nomor_acara'] === null ? null : (int) $b['nomor_acara'],
            'terbit'           => $b['hasil_terbit_pada'] !== null,
            // ACC panitia hasil babak untuk videotron sebelum terbit (F17-42, K368).
            'acc'              => $b['acc_panitia_pada'] !== null,
            'ada_hasil'        => isset($adaHasil[(int) $b['id']]),
            'tanpa_peringkat'  => (int) ($tanpaPeringkat[$b['id']] ?? 0),
            'tanpa_prestasi'   => (int) ($tanpaPrestasi[$b['id']] ?? 0),
            // Daftar seri sudah dikunci (F9-08): tautan Daftar seri di halaman publik.
            'seri_dikunci'     => $b['seri_dikunci_pada'] !== null,
            'gabungan'         => (int) $b['gabungan'] === 1,
            'ikut_komponen'    => false,
        ], $baris);

        return self::sisipGabungan($daftar, $ikutKomponen ? $this->komponenNomor() : []);
    }

    /**
     * Nomor gabungan Trilomba (K330) tidak punya jadwal sendiri (F17-21,
     * K346): babaknya keluar dari daftar. Bila `$komponen` diisi, babak itu
     * kembali dengan hari, jam, dan sesi babak komponen terakhirnya, tepat
     * sesudah babak komponen itu (`ikut_komponen`), untuk Buku Hasil per hari,
     * videotron, saringan Hari dan Sesi, dan pengecekan UPP. Babak gabungan
     * yang komponennya belum dijadwalkan ikut di akhir tanpa tanggal. Murni.
     *
     * @param list<array<string, mixed>> $babak    `semua()` sebelum disisipi
     * @param array<int, int>            $komponen id nomor komponen => id nomor gabungannya
     *
     * @return list<array<string, mixed>>
     */
    public static function sisipGabungan(array $babak, array $komponen): array
    {
        $biasa    = [];
        $gabungan = [];

        foreach ($babak as $b) {
            if (empty($b['gabungan'])) {
                $biasa[] = $b;
            } elseif ($komponen !== []) {
                $gabungan[(int) $b['nomor_id']][] = $b;
            }
        }

        if ($gabungan === []) {
            return $biasa;
        }

        // Babak komponen terakhir per nomor gabungan (urutan daftar = urutan waktu).
        $terakhir = [];

        foreach ($biasa as $i => $b) {
            $induk = $komponen[(int) $b['nomor_id']] ?? null;

            if ($induk !== null && isset($gabungan[$induk]) && $b['tanggal'] !== null) {
                $terakhir[$induk] = $i;
            }
        }

        $sisip = [];

        foreach ($gabungan as $induk => $daftar) {
            $acuan = isset($terakhir[$induk]) ? $biasa[$terakhir[$induk]] : null;

            foreach ($daftar as $b) {
                $b = ['tanggal' => $acuan['tanggal'] ?? null, 'jam' => $acuan['jam'] ?? null, 'jam_seri' => [], 'lokasi' => '', 'ikut_komponen' => true] + $b;
                $sisip[$terakhir[$induk] ?? -1][] = $b;
            }
        }

        $hasil = [];

        foreach ($biasa as $i => $b) {
            $hasil[] = $b;
            array_push($hasil, ...($sisip[$i] ?? []));
        }

        return array_merge($hasil, $sisip[-1] ?? []);
    }

    /**
     * Syarat SQL "nomor ini nomor gabungan Trilomba": ada nomor lain yang
     * `gabung_ke`-nya nomor ini (K330). Babak nomor gabungan tidak punya
     * jadwal sendiri (K346) dan tidak dihitung sebagai babak yang perlu dibagi,
     * dikunci, atau dijadwalkan (K397). Satu pengenal untuk `semua()`, Dasbor,
     * Tahap berikutnya, dan Heat dan lintasan (F18-19).
     *
     *     ->where('NOT ' . JadwalPertandingan::sqlNomorGabungan($db, 'nl'), null, false)
     *
     * @param string $alias alias tabel `nomor_lomba` di kueri luar
     */
    public static function sqlNomorGabungan(BaseConnection $db, string $alias = 'nl'): string
    {
        return 'EXISTS (SELECT 1 FROM ' . $db->prefixTable('nomor_lomba') . " komp WHERE komp.gabung_ke = {$alias}.id AND komp.id <> {$alias}.id)";
    }

    /**
     * Id nomor komponen => id nomor gabungannya (K330).
     *
     * @return array<int, int>
     */
    private function komponenNomor(): array
    {
        $peta = [];

        foreach ($this->db->table('nomor_lomba')->select('id, gabung_ke')->where('gabung_ke IS NOT NULL', null, false)->get()->getResultArray() as $n) {
            if ((int) $n['gabung_ke'] !== (int) $n['id']) {
                $peta[(int) $n['id']] = (int) $n['gabung_ke'];
            }
        }

        return $peta;
    }

    /**
     * Babak terjadwal dikelompokkan per tanggal, urut tanggal.
     *
     * @return array<string, list<array<string, mixed>>> 'Y-m-d' => babak (`semua()`)
     */
    public function perHari(bool $ikutKomponen = false): array
    {
        $hari = [];

        foreach ($this->semua($ikutKomponen) as $b) {
            if ($b['tanggal'] !== null) {
                $hari[$b['tanggal']][] = $b;
            }
        }

        return $hari;
    }

    /**
     * Jadwal satu babak, atau `null` bila babak tidak ada.
     *
     * @return array{tanggal: string|null, jam: string|null, lokasi: string, nomor_acara: int|null}|null
     */
    public function babak(int $id): ?array
    {
        $b = $this->db->table('babak')->select('tanggal, jam_mulai, lokasi, nomor_acara')->where('id', $id)->get()->getRowArray();

        return is_array($b) ? [
            'tanggal'     => $b['tanggal'] === null ? null : (string) $b['tanggal'],
            'jam'         => $b['jam_mulai'] === null ? null : substr((string) $b['jam_mulai'], 0, 5),
            'lokasi'      => (string) ($b['lokasi'] ?? ''),
            'nomor_acara' => $b['nomor_acara'] === null ? null : (int) $b['nomor_acara'],
        ] : null;
    }

    /**
     * Jam mulai per seri dari kolom `babak.jam_seri` (JSON), urut nomor seri;
     * isian rusak diabaikan.
     *
     * @return array<int, string> nomor seri => 'HH:MM'
     */
    public static function bacaJamSeri(mixed $json): array
    {
        $data = is_string($json) && $json !== '' ? json_decode($json, true) : null;
        $jam  = [];

        foreach (is_array($data) ? $data : [] as $seri => $nilai) {
            if (is_numeric($seri) && (int) $seri >= 1 && (int) $seri <= 99 && is_string($nilai) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D', $nilai) === 1) {
                $jam[(int) $seri] = $nilai;
            }
        }

        ksort($jam);

        return $jam;
    }

    /**
     * Isi kolom `babak.jam_seri` dari nomor seri => 'HH:MM'; `null` bila kosong.
     *
     * @param array<int, string> $jam
     */
    public static function tulisJamSeri(array $jam): ?string
    {
        ksort($jam);

        return $jam === [] ? null : json_encode(array_combine(array_map('strval', array_keys($jam)), array_values($jam)), JSON_THROW_ON_ERROR);
    }

    /**
     * Seri satu babak untuk jadwal per seri (Excel panitia, F12-11): seri 1
     * sampai jumlah seri terbanyak dari pembagian atau jam per seri (paling
     * sedikit satu), tiap seri dengan jamnya atau jam mulai babak.
     *
     * @param array{jam: string|null, jam_seri: array<int, string>, jumlah_seri: int|null} $babak `semua()`
     *
     * @return list<array{seri: int, jam: string|null}>
     */
    public static function daftarSeri(array $babak): array
    {
        $jumlah = max(1, (int) ($babak['jumlah_seri'] ?? 0), $babak['jam_seri'] === [] ? 0 : max(array_keys($babak['jam_seri'])));
        $daftar = [];

        for ($seri = 1; $seri <= $jumlah; $seri++) {
            $daftar[] = ['seri' => $seri, 'jam' => $babak['jam_seri'][$seri] ?? $babak['jam']];
        }

        return $daftar;
    }

    /**
     * Status otomatis satu babak pada waktu `$kini` (WIB).
     *
     * @param array{tanggal: string|null, jam: string|null, terbit: bool, ada_hasil: bool} $babak
     *
     * @return 'belum'|'berlangsung'|'selesai'
     */
    public static function status(array $babak, DateTimeInterface $kini): string
    {
        if ($babak['terbit'] && $babak['ada_hasil']) {
            return 'selesai';
        }

        if ($babak['tanggal'] === null) {
            return 'belum';
        }

        $mulai = $babak['tanggal'] . ' ' . ($babak['jam'] ?? '00:00');

        return $kini->format('Y-m-d H:i') >= $mulai ? 'berlangsung' : 'belum';
    }

    /**
     * Penggal alamat halaman Jadwal untuk satu hari (K266): "rabu-9-des" dari
     * "2026-12-09", dipakai di `jadwal/<penggal>`. Tanpa tahun karena hari
     * lomba satu seri tidak pernah berulang tanggal dan bulannya.
     */
    public static function penggalHari(string $tanggal): string
    {
        $waktu = DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal);

        if ($waktu === false) {
            return $tanggal;
        }

        $bulan = ['jan', 'feb', 'mar', 'apr', 'mei', 'jun', 'jul', 'agu', 'sep', 'okt', 'nov', 'des'][(int) $waktu->format('n') - 1];

        return strtolower(self::NAMA_HARI[(int) $waktu->format('w')]) . '-' . $waktu->format('j') . '-' . $bulan;
    }

    /**
     * Tanggal 'Y-m-d' dari penggal alamat (K266), dicari di hari yang ada di
     * jadwal; `null` bila tidak ada.
     *
     * @param list<string> $hari 'Y-m-d'
     */
    public static function hariDariPenggal(array $hari, string $penggal): ?string
    {
        foreach ($hari as $h) {
            if (self::penggalHari($h) === strtolower($penggal)) {
                return $h;
            }
        }

        return null;
    }

    /**
     * Hari yang dibuka: yang diminta bila ada di jadwal, selain itu hari ini,
     * lalu hari terdekat berikutnya, lalu hari terakhir. `null` bila jadwal kosong.
     *
     * @param list<string> $hari 'Y-m-d' urut
     */
    public static function pilihHari(array $hari, ?string $diminta, DateTimeInterface $kini): ?string
    {
        if ($hari === []) {
            return null;
        }

        if ($diminta !== null && in_array($diminta, $hari, true)) {
            return $diminta;
        }

        $hariIni = $kini->format('Y-m-d');

        foreach ($hari as $h) {
            if ($h >= $hariIni) {
                return $h;
            }
        }

        return $hari[count($hari) - 1];
    }

    /**
     * "Rabu, 15 Juli 2026" dari 'Y-m-d'.
     */
    public static function namaHari(string $tanggal): string
    {
        $waktu = DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal);

        return $waktu === false ? $tanggal : self::NAMA_HARI[(int) $waktu->format('w')] . ', ' . tanggal_id($waktu);
    }

    /**
     * Atribut `min` dan `max` isian tanggal jadwal (`<input type="date">`,
     * ditampilkan `pilih-tanggal.js` sebagai pilihan Tanggal, Bulan, Tahun,
     * K89): setahun ke belakang sampai dua tahun ke depan dari `$kini`.
     */
    public static function rentangIsian(?DateTimeInterface $kini = null): string
    {
        $tahun = (int) ($kini ?? new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y');

        return ' min="' . ($tahun - 1) . '-01-01" max="' . ($tahun + 2) . '-12-31"';
    }

    /**
     * Periksa isian jadwal satu babak (murni). Tanggal boleh `05/12/2026`,
     * `5-12-2026`, atau `2026-12-05`; jam 24 jam `07.30`, `07:30`, atau `0730`
     * (`urai_jam()`, K217). Semua kosong =
     * belum dijadwalkan. `nomor_acara` (F11-07) hanya diperiksa bila kuncinya
     * ada di isian; kosong = tanpa nomor acara.
     *
     * @param array<string, mixed> $isian ['tanggal' => …, 'jam_mulai' => …, 'lokasi' => …, 'nomor_acara' => …]
     *
     * @return array{data: array{tanggal: string|null, jam_mulai: string|null, lokasi: string|null, nomor_acara?: int|null}, galat: array<string, string>}
     */
    public static function periksa(array $isian, array $hariLomba = []): array
    {
        $teks    = static fn (string $kunci): string => is_string($isian[$kunci] ?? null) ? trim($isian[$kunci]) : '';
        $tanggal = $teks('tanggal');
        $jam     = $teks('jam_mulai');
        $lokasi  = trim((string) preg_replace('/\s+/u', ' ', $teks('lokasi')));
        $galat   = [];
        $data    = ['tanggal' => null, 'jam_mulai' => null, 'lokasi' => $lokasi === '' ? null : $lokasi];

        $cek             = self::periksaTanggal($tanggal, $hariLomba, false);
        $data['tanggal'] = $cek['tanggal'];

        if ($cek['galat'] !== null) {
            $galat['tanggal'] = $cek['galat'];
        }

        if ($jam !== '') {
            $urai = urai_jam($jam);

            if ($urai !== null) {
                $data['jam_mulai'] = $urai . ':00';
            } else {
                $galat['jam_mulai'] = pesan_jam_salah('Jam mulai', $jam);
            }

            if ($tanggal === '') {
                $galat['tanggal'] = 'Isi tanggalnya juga, atau kosongkan jam mulai.';
            }
        }

        if (mb_strlen($lokasi) > self::LOKASI_MAKSIMAL) {
            $galat['lokasi'] = 'Lokasi terlalu panjang. Persingkat menjadi paling banyak ' . self::LOKASI_MAKSIMAL . ' huruf.';
        }

        if (array_key_exists('nomor_acara', $isian)) {
            $acara               = self::periksaNomorAcara($teks('nomor_acara'));
            $data['nomor_acara'] = $acara['nomor'];

            if ($acara['galat'] !== null) {
                $galat['nomor_acara'] = $acara['galat'];
            }
        }

        return ['data' => $data, 'galat' => $galat];
    }

    /**
     * Simpan jadwal satu babak.
     *
     * @param array<string, mixed> $isian
     *
     * @return array<string, string> galat; kosong bila tersimpan
     */
    public function simpan(int $babakId, array $isian): array
    {
        $galat = $this->simpanBanyak([$babakId => $isian]);

        return $galat[$babakId] ?? [];
    }

    /**
     * Simpan jadwal banyak babak sekaligus (babak saja; lihat `simpanJadwal()`).
     *
     * @param array<int|string, mixed> $isian id babak => ['tanggal' => …, 'jam_mulai' => …, 'lokasi' => …, 'nomor_acara' => …]
     *
     * @return array<int, array<string, string>> id babak => galat per kotak; kosong bila tersimpan
     *
     * @throws RuntimeException bila basis data gagal menyimpan; tidak ada yang berubah
     */
    public function simpanBanyak(array $isian): array
    {
        return $this->simpanJadwal($isian)['babak'];
    }

    /**
     * Simpan jadwal banyak babak dan butir sekaligus (halaman Jadwal
     * pertandingan, F13-04). Bila ada isian yang salah tidak ada yang
     * tersimpan. Babak dan butir yang tidak ada diabaikan.
     *
     * - Babak: tanggal, jam mulai, lokasi, dan nomor acara (bila kuncinya
     *   ada). Dengan `$periksaHariLomba` (halaman admin), tanggal yang diubah
     *   harus salah satu hari lomba bila tanggal acara diatur; tanggal lama
     *   di luar hari lomba tetap boleh dan ditandai `petunjuk()`.
     * - Butir: tanggal (wajib), jam (wajib kecuali ISHOMA), dan nomor acara
     *   untuk komponen Trilomba.
     * - Nomor acara tidak boleh kembar (`bolehBersama()`), kecuali babak putra
     *   dan putri bernomor sama yang disengaja (Pa/Pi, K218) dan babak
     *   Trilomba dengan salah satu komponennya.
     *
     * @param array<int|string, mixed> $isianBabak id babak => isian
     * @param array<int|string, mixed> $isianButir id butir => ['tanggal' => …, 'jam' => …, 'nomor_acara' => …]
     * @param bool                     $periksaHariLomba
     * @param callable|null            $dalamTransaksi   fn (array $ubahBabak, array $ubahButir): void, dipanggil
     *                                                   sebelum commit bila ada yang berubah (Riwayat, `simpanHari()`)
     *
     * @return array{babak: array<int, array<string, string>>, butir: array<int, array<string, string>>} galat; keduanya kosong bila tersimpan
     *
     * @throws RuntimeException bila basis data gagal menyimpan; tidak ada yang berubah
     */
    public function simpanJadwal(array $isianBabak, array $isianButir = [], bool $periksaHariLomba = false, ?callable $dalamTransaksi = null): array
    {
        $hasil     = ['babak' => [], 'butir' => []];
        $hariLomba = $periksaHariLomba ? self::hariLomba() : [];
        $idBabak   = array_values(array_filter(array_map('intval', array_keys($isianBabak)), static fn (int $i): bool => $i > 0));
        $idButir   = array_values(array_filter(array_map('intval', array_keys($isianButir)), static fn (int $i): bool => $i > 0));
        $ubahBabak = [];
        $ubahButir = [];

        $ada = [];

        if ($idBabak !== []) {
            foreach ($this->db->table('babak')->select('id, tanggal, jam_mulai, jam_seri, lokasi, nomor_acara')->whereIn('id', $idBabak)->get()->getResultArray() as $b) {
                $ada[(int) $b['id']] = $b;
            }
        }

        foreach ($isianBabak as $babakId => $baris) {
            $babakId = (int) $babakId;

            if (! isset($ada[$babakId]) || ! is_array($baris)) {
                continue;
            }

            $lama    = $ada[$babakId];
            $periksa = self::periksa($baris);
            $luar    = $periksa['data']['tanggal'] === $lama['tanggal'] ? null : self::pesanLuarHariLomba($periksa['data']['tanggal'], $hariLomba);

            if ($luar !== null) {
                $periksa['galat']['tanggal'] ??= $luar;
            }

            if ($periksa['galat'] !== []) {
                $hasil['babak'][$babakId] = $periksa['galat'];

                continue;
            }

            $sama = ['tanggal' => $lama['tanggal'], 'jam_mulai' => $lama['jam_mulai'], 'lokasi' => $lama['lokasi']];

            if (array_key_exists('nomor_acara', $periksa['data'])) {
                $sama['nomor_acara'] = $lama['nomor_acara'] === null ? null : (int) $lama['nomor_acara'];
            }

            if ($periksa['data'] !== $sama) {
                $ubahBabak[$babakId] = $periksa['data'] + self::geserJamSeri($lama, $periksa['data']['jam_mulai']);
            }
        }

        $adaButir = [];

        if ($idButir !== []) {
            foreach ($this->db->table('butir_jadwal')->select('id, jenis, tanggal, jam, nomor_acara')->whereIn('id', $idButir)->get()->getResultArray() as $b) {
                $adaButir[(int) $b['id']] = $b;
            }
        }

        foreach ($isianButir as $butirId => $baris) {
            $butirId = (int) $butirId;

            if (! isset($adaButir[$butirId]) || ! is_array($baris)) {
                continue;
            }

            $lama    = $adaButir[$butirId];
            $periksa = self::periksaButir($baris, (string) $lama['jenis']);
            $luar    = $periksa['data']['tanggal'] === $lama['tanggal'] ? null : self::pesanLuarHariLomba($periksa['data']['tanggal'], $hariLomba);

            if ($luar !== null) {
                $periksa['galat']['tanggal'] ??= $luar;
            }

            if ($periksa['galat'] !== []) {
                $hasil['butir'][$butirId] = $periksa['galat'];

                continue;
            }

            $sama = ['tanggal' => $lama['tanggal'], 'jam' => $lama['jam']];

            if (array_key_exists('nomor_acara', $periksa['data'])) {
                $sama['nomor_acara'] = $lama['nomor_acara'] === null ? null : (int) $lama['nomor_acara'];
            }

            if ($periksa['data'] !== $sama) {
                $ubahButir[$butirId] = $periksa['data'];
            }
        }

        foreach ($this->periksaAcaraKembar($ubahBabak, $ubahButir) as $kunci => $pesan) {
            [$jenis, $id] = explode('-', $kunci, 2);
            $hasil[$jenis][(int) $id]['nomor_acara'] ??= $pesan;
        }

        if ($hasil['babak'] !== [] || $hasil['butir'] !== [] || ($ubahBabak === [] && $ubahButir === [])) {
            return $hasil;
        }

        $sekarang = date('Y-m-d H:i:s');

        // transBegin/transCommit, bukan transStart/transComplete: dalam mode
        // ketat status gagal transaksi lain di koneksi yang sama tidak ikut
        // membatalkan penyimpanan ini (lihat FaqModel::pindah(), #129).
        $this->db->transBegin();

        try {
            foreach ($ubahBabak as $babakId => $data) {
                if (! $this->db->table('babak')->where('id', $babakId)->update($data + ['diubah_pada' => $sekarang])) {
                    throw new RuntimeException('Jadwal babak gagal disimpan.');
                }
            }

            foreach ($ubahButir as $butirId => $data) {
                if (! $this->db->table('butir_jadwal')->where('id', $butirId)->update($data + ['diubah_pada' => $sekarang])) {
                    throw new RuntimeException('Jadwal butir gagal disimpan.');
                }
            }

            if ($dalamTransaksi !== null) {
                $dalamTransaksi($ubahBabak, $ubahButir);
            }

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        return $hasil;
    }

    /**
     * Tab hari halaman admin (F15-36, K304 butir 5): yang diminta bila ada
     * (tanggal di `$hari`, atau `HARI_BELUM` bila ada babak tanpa hari),
     * selain itu hari ini bila ada di jadwal (selama lomba), selain itu hari
     * pertama, lalu "Belum dijadwalkan". `null` bila tidak ada tab. Murni.
     *
     * @param list<string> $hari 'Y-m-d' urut
     */
    public static function tabHari(array $hari, bool $adaBelum, ?string $diminta, DateTimeInterface $kini): ?string
    {
        if ($diminta !== null && (in_array($diminta, $hari, true) || ($adaBelum && $diminta === self::HARI_BELUM))) {
            return $diminta;
        }

        $hariIni = $kini->format('Y-m-d');

        if (in_array($hariIni, $hari, true)) {
            return $hariIni;
        }

        return $hari[0] ?? ($adaBelum ? self::HARI_BELUM : null);
    }

    /**
     * Sebutan satu tab hari: "Rabu, 9 Desember 2026", atau "Belum dijadwalkan".
     */
    public static function sebutanHari(string $hari): string
    {
        return $hari === self::HARI_BELUM ? 'Belum dijadwalkan' : self::namaHari($hari);
    }

    /**
     * Penjaga versi satu hari (F15-36, K304 butir 5, pola F15-06/K270): sidik
     * SHA-256 jadwal tersimpan hari itu, yaitu kolom jadwal semua babak di
     * tanggal itu (`HARI_BELUM`: babak tanpa tanggal) dan butir jadwal di
     * tanggal itu. Dihitung dari data, jadi perubahan dari jalur mana pun
     * (tabel ini, halaman babak, Beri kode, impor Excel, `jadwal:awal
     * --timpa`, butir baru atau dihapus, babak dipindah ke atau dari hari
     * itu) mengubah versinya. Daftar heat, hasil, dan isi UPP tidak termasuk.
     */
    public function versiHari(string $hari): string
    {
        return self::sidik($this->dataHari($hari));
    }

    /**
     * Simpan tabel jadwal satu tab hari (F15-36, K304 butir 5).
     *
     * - Ditolak tanpa menulis apa pun bila `$versi` berbeda dengan
     *   `versiHari($hari)` sekarang (jadwal hari itu sudah diubah sejak
     *   halaman dibuka) atau `$hari` tidak sah (tab lama tanpa `hari`).
     *   Pesannya menyebut admin dan jam perubahan terakhir hari itu dari
     *   Riwayat bila tercatat sejak `$dibuka` (`pesanVersi()`).
     * - Hanya babak dan butir yang sekarang ada di hari itu yang dibaca;
     *   baris hari lain di kiriman diabaikan, jadi simpanan satu hari tidak
     *   pernah mengubah hari lain. Baris hari itu boleh dipindah ke hari lain.
     * - Pemeriksaan dan penulisan seperti `simpanJadwal()`, di bawah kunci
     *   bernama supaya dua simpanan tidak lolos pemeriksaan versi bersamaan.
     * - Bila ada yang berubah, Riwayat `RiwayatAdmin::UBAH_JADWAL` dicatat di
     *   transaksi yang sama (`ringkasanRiwayat()`).
     *
     * @param array<int|string, mixed> $isianBabak
     * @param array<int|string, mixed> $isianButir
     * @param string|null              $dibuka     'Y-m-d H:i:s' saat halaman dibuka
     *
     * @return array{babak: array<int, array<string, string>>, butir: array<int, array<string, string>>, tolak: string|null, ringkasan: string|null} `ringkasan` = kalimat Riwayat bila ada yang berubah (untuk jendela pesan, F16-06)
     *
     * @throws RuntimeException bila basis data gagal menyimpan; tidak ada yang berubah
     */
    public function simpanHari(string $hari, string $versi, array $isianBabak, array $isianButir, ?string $dibuka = null): array
    {
        $hasil = ['babak' => [], 'butir' => [], 'tolak' => null, 'ringkasan' => null];

        if (! self::hariSah($hari)) {
            return ['tolak' => $this->pesanVersi($hari, null)] + $hasil;
        }

        $kunci = $this->db->query('SELECT GET_LOCK(?, ?) AS dapat', [self::KUNCI_SIMPAN, self::TUNGGU_KUNCI])->getRowArray();

        if ((int) ($kunci['dapat'] ?? 0) !== 1) {
            return ['tolak' => 'Jadwal sedang disimpan admin lain. Tunggu sebentar, lalu tekan Simpan jadwal lagi.'] + $hasil;
        }

        try {
            $data = $this->dataHari($hari);

            if (! hash_equals(self::sidik($data), $versi)) {
                return ['tolak' => $this->pesanVersi($hari, $dibuka)] + $hasil;
            }

            $galat = $this->simpanJadwal(
                array_intersect_key($isianBabak, $data['babak']),
                array_intersect_key($isianButir, $data['butir']),
                true,
                function (array $ubahBabak, array $ubahButir) use ($hari, &$hasil): void {
                    $hasil['ringkasan'] = self::ringkasanRiwayat($hari, $ubahBabak, $ubahButir);
                    (new RiwayatAdmin($this->db))->catat(null, RiwayatAdmin::TANPA_ID, RiwayatAdmin::UBAH_JADWAL, $hasil['ringkasan']);
                },
            );
        } finally {
            $this->db->query('SELECT RELEASE_LOCK(?)', [self::KUNCI_SIMPAN]);
        }

        return $galat + $hasil;
    }

    /**
     * Ringkasan Riwayat simpanan satu hari, misalnya "Jadwal Rabu, 9
     * Desember 2026: 3 babak dan 1 butir diubah. Pindah hari: 1 baris ke
     * Kamis, 10 Desember 2026." Hari tujuan pindah ikut disebut supaya
     * penjaga versi hari itu juga menemukan admin-nya. Murni.
     *
     * @param array<int, array<string, mixed>> $ubahBabak
     * @param array<int, array<string, mixed>> $ubahButir
     */
    public static function ringkasanRiwayat(string $hari, array $ubahBabak, array $ubahButir): string
    {
        $bagian = [];

        if ($ubahBabak !== []) {
            $bagian[] = count($ubahBabak) . ' babak';
        }

        if ($ubahButir !== []) {
            $bagian[] = count($ubahButir) . ' butir';
        }

        $pindah = [];

        foreach (array_merge(array_values($ubahBabak), array_values($ubahButir)) as $data) {
            $tujuan = $data['tanggal'] ?? null;
            $tujuan = $tujuan === null ? self::HARI_BELUM : (string) $tujuan;

            if ($tujuan !== $hari) {
                $pindah[$tujuan] = ($pindah[$tujuan] ?? 0) + 1;
            }
        }

        ksort($pindah);
        $teks = 'Jadwal ' . self::sebutanHari($hari) . ': ' . implode(' dan ', $bagian) . ' diubah.';

        if ($pindah !== []) {
            $teks .= ' Pindah hari: ' . implode(', ', array_map(static fn (string $h, int $n): string => $n . ' baris ke ' . self::sebutanHari($h), array_keys($pindah), $pindah)) . '.';
        }

        return $teks;
    }

    /**
     * Alamat satu baris di tab hari halaman admin Jadwal pertandingan
     * (F15-36): `admin/jadwal-pertandingan?hari=<hari>#<jangkar>`.
     */
    public static function tautanTab(string $hari, string $jangkar = ''): string
    {
        return site_url('admin/jadwal-pertandingan') . '?hari=' . rawurlencode($hari) . ($jangkar === '' ? '' : '#' . $jangkar);
    }

    /**
     * `HARI_BELUM` atau tanggal 'Y-m-d' yang sah.
     */
    public static function hariSah(string $hari): bool
    {
        if ($hari === self::HARI_BELUM) {
            return true;
        }

        $waktu = DateTimeImmutable::createFromFormat('!Y-m-d', $hari);

        return $waktu !== false && $waktu->format('Y-m-d') === $hari;
    }

    /**
     * @param array{babak: array<int, array<string, string|null>>, butir: array<int, array<string, string|null>>} $data `dataHari()`
     */
    private static function sidik(array $data): string
    {
        return hash('sha256', (string) json_encode([array_values($data['babak']), array_values($data['butir'])]));
    }

    /**
     * Kolom jadwal babak dan butir satu hari, berkunci id, urut id.
     *
     * @return array{babak: array<int, array<string, string|null>>, butir: array<int, array<string, string|null>>}
     */
    private function dataHari(string $hari): array
    {
        $teks  = static fn (array $baris): array => array_map(static fn (mixed $n): ?string => $n === null ? null : (string) $n, $baris);
        $babak = $this->db->table('babak')->select('id, tanggal, jam_mulai, jam_seri, lokasi, nomor_acara');
        $hasil = ['babak' => [], 'butir' => []];

        if ($hari === self::HARI_BELUM) {
            $babak->where('tanggal IS NULL', null, false);
        } else {
            $babak->where('tanggal', $hari);
        }

        foreach ($babak->orderBy('id')->get()->getResultArray() as $b) {
            $hasil['babak'][(int) $b['id']] = $teks($b);
        }

        if ($hari !== self::HARI_BELUM) {
            foreach ($this->db->table('butir_jadwal')->select('id, jenis, tanggal, jam, nomor_acara')->where('tanggal', $hari)->orderBy('id')->get()->getResultArray() as $u) {
                $hasil['butir'][(int) $u['id']] = $teks($u);
            }
        }

        return $hasil;
    }

    /**
     * Pesan penolakan penjaga versi satu hari, dengan nama admin dan jam dari
     * Riwayat terakhir hari itu (simpanan tabel yang menyebut hari itu, atau
     * `jadwal:awal --timpa`) yang tercatat sejak halaman dibuka. Jam dari
     * hari lain ditambah tanggal. Tanpa Riwayat yang cocok (misalnya impor
     * Excel atau Beri kode), keterangan dalam kurung dihilangkan.
     */
    private function pesanVersi(string $hari, ?string $dibuka): string
    {
        $oleh = '';

        if ($dibuka !== null && DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $dibuka) !== false && self::hariSah($hari)) {
            $riwayat = $this->db->table('riwayat_admin')
                ->groupStart()
                ->groupStart()->where('tindakan', RiwayatAdmin::UBAH_JADWAL)->like('ringkasan', self::sebutanHari($hari))->groupEnd()
                ->orWhere('tindakan', RiwayatAdmin::TIMPA_JADWAL)
                ->groupEnd()
                ->where('dibuat_pada >=', $dibuka)
                ->orderBy('dibuat_pada', 'DESC')->orderBy('id', 'DESC')
                ->limit(1)->get()->getRowArray();

            if (is_array($riwayat) && $riwayat['dibuat_pada'] !== null && jam_id((string) $riwayat['dibuat_pada']) !== '') {
                $tanggal = substr((string) $riwayat['dibuat_pada'], 0, 10);
                $oleh    = ' (oleh ' . $riwayat['nama_admin']
                    . ($tanggal === Time::now(config('App')->appTimezone)->format('Y-m-d') ? ' pukul ' . jam_id((string) $riwayat['dibuat_pada']) : ' pada ' . tanggal_id((string) $riwayat['dibuat_pada'], true))
                    . ' WIB)';
            }
        }

        return ($hari === self::HARI_BELUM ? 'Daftar babak yang belum dijadwalkan' : 'Jadwal hari ini') . ' sudah diubah sejak halaman ini dibuka' . $oleh . '. Muat ulang halaman, lalu ubah lagi.';
    }

    /**
     * Periksa isian tanggal, jam, dan nomor acara satu butir dari tabel
     * jadwal (murni). Tanggal wajib; jam wajib kecuali ISHOMA; nomor acara
     * hanya untuk komponen dan hanya bila kuncinya ada.
     *
     * @param array<string, mixed> $isian
     * @param list<string>         $hariLomba
     *
     * @return array{data: array{tanggal: string|null, jam: string|null, nomor_acara?: int|null}, galat: array<string, string>}
     */
    public static function periksaButir(array $isian, string $jenis, array $hariLomba = []): array
    {
        $teks  = static fn (string $kunci): string => is_string($isian[$kunci] ?? null) ? trim($isian[$kunci]) : '';
        $galat = [];
        $cek   = self::periksaTanggal($teks('tanggal'), $hariLomba, true);
        $data  = ['tanggal' => $cek['tanggal'], 'jam' => null];

        if ($cek['galat'] !== null) {
            $galat['tanggal'] = $cek['galat'];
        }

        $jam = $teks('jam');

        if ($jam === '') {
            if ($jenis !== 'ishoma') {
                $galat['jam'] = 'Jam belum diisi. Tulis jamnya, misalnya 11.30.';
            }
        } elseif (($urai = urai_jam($jam)) === null) {
            $galat['jam'] = pesan_jam_salah('Jam', $jam);
        } else {
            $data['jam'] = $urai . ':00';
        }

        if ($jenis === 'komponen' && array_key_exists('nomor_acara', $isian)) {
            $acara               = self::periksaNomorAcara($teks('nomor_acara'));
            $data['nomor_acara'] = $acara['nomor'];

            if ($acara['galat'] !== null) {
                $galat['nomor_acara'] = $acara['galat'];
            }
        }

        return ['data' => $data, 'galat' => $galat];
    }

    /**
     * Beri nomor acara berurutan menurut jadwal mulai `$awal`: tiap hari urut
     * jam seperti tabel jadwal (`barisHari()`), babak Trilomba diganti baris
     * komponennya. Babak putra dan putri berpasangan (Pa/Pi: nomor, KU, babak,
     * tanggal, dan jam sama) mendapat nomor yang sama; babak Trilomba
     * mendapat nomor komponen pertamanya. Babak yang belum punya tanggal
     * dikosongkan nomornya. Nomor awal disimpan di pengaturan `NomorAcara.awal`.
     *
     * @return int banyak nomor acara yang dipakai
     *
     * @throws RuntimeException bila basis data gagal menyimpan; tidak ada yang berubah
     */
    public function beriNomorAcara(int $awal): int
    {
        $babak    = $this->semua();
        $butir    = (new ButirJadwal($this->db))->semua();
        $sekarang = date('Y-m-d H:i:s');
        $nomor    = $awal - 1;
        $babakAda = [];
        $hari     = array_unique(array_merge(array_filter(array_column($babak, 'tanggal')), array_column(array_filter($butir, static fn (array $b): bool => $b['jenis'] === 'komponen'), 'tanggal')));
        sort($hari);

        $this->db->transBegin();

        try {
            // Kosongkan dulu supaya nomor lama tidak bertabrakan selama diisi ulang.
            $this->db->table('babak')->set('nomor_acara', null)->where('nomor_acara IS NOT NULL', null, false)->update();
            $this->db->table('butir_jadwal')->set('nomor_acara', null)->where('nomor_acara IS NOT NULL', null, false)->update();

            foreach ($hari as $tanggal) {
                $pasangan = [];

                foreach (self::barisHari($tanggal, $babak, $butir, true) as $baris) {
                    if ($baris['jenis'] === 'babak') {
                        $b     = $baris['babak'];
                        $kunci = $b['jam'] === null ? 'babak-' . $b['id'] : self::kunciPasangan($b) . '|' . $b['jam'];
                        $kini  = $pasangan[$kunci] ?? ++$nomor;

                        $pasangan[$kunci] = $kini;

                        if (! $this->db->table('babak')->where('id', $b['id'])->update(['nomor_acara' => $kini, 'diubah_pada' => $sekarang])) {
                            throw new RuntimeException('Kode gagal disimpan.');
                        }

                        $babakAda[$b['id']] = true;
                    } elseif ($baris['jenis'] === 'komponen') {
                        $kini = ++$nomor;

                        if (! $this->db->table('butir_jadwal')->where('id', $baris['butir']['id'])->update(['nomor_acara' => $kini, 'diubah_pada' => $sekarang])) {
                            throw new RuntimeException('Kode gagal disimpan.');
                        }

                        $pemilik = $baris['butir']['babak_id'];

                        if ($pemilik !== null && ! isset($babakAda[$pemilik])) {
                            $this->db->table('babak')->where('id', $pemilik)->update(['nomor_acara' => $kini, 'diubah_pada' => $sekarang]);
                            $babakAda[$pemilik] = true;
                        }
                    }
                }
            }

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        setting('NomorAcara.awal', $awal);

        return $nomor - $awal + 1;
    }

    /**
     * Periksa kode awal isian "Beri kode" (murni): bilangan 1 sampai
     * batas, dan cukup untuk `$jumlah` babak.
     *
     * @return array{awal: int|null, galat: string|null}
     */
    public static function periksaAwal(mixed $isian, int $jumlah): array
    {
        $teks = is_string($isian) ? trim($isian) : '';

        if (preg_match('/^\d{1,4}$/D', $teks) !== 1 || (int) $teks < 1) {
            return ['awal' => null, 'galat' => 'Kode awal "' . $teks . '" belum benar. Tulis angka, misalnya 101.'];
        }

        if ((int) $teks + max(0, $jumlah - 1) > self::NOMOR_ACARA_MAKSIMAL) {
            return ['awal' => null, 'galat' => 'Kode awal terlalu besar untuk ' . $jumlah . ' babak. Kode paling besar ' . self::NOMOR_ACARA_MAKSIMAL . '.'];
        }

        return ['awal' => (int) $teks, 'galat' => null];
    }

    /**
     * "Kode 101" (K240), atau kosong bila babak belum diberi kode.
     */
    public static function labelAcara(?int $nomor): string
    {
        return $nomor === null ? '' : 'Kode ' . $nomor;
    }

    /**
     * "Kode 101 · " untuk diletakkan di depan nama babak, atau kosong.
     */
    public static function awalanAcara(?int $nomor): string
    {
        return $nomor === null ? '' : self::labelAcara($nomor) . ' · ';
    }

    /**
     * Ada babak yang sudah punya tanggal?
     */
    public function adaTerjadwal(): bool
    {
        return $this->db->table('babak')->where('tanggal IS NOT NULL', null, false)->countAllResults() > 0;
    }

    /**
     * Galat nomor acara yang kembar setelah perubahan diterapkan: sesama
     * isian atau dengan babak dan komponen lain yang tidak ikut diubah.
     * Kembar yang boleh: `bolehBersama()`.
     *
     * @param array<int, array<string, mixed>> $ubahBabak id babak => data
     * @param array<int, array<string, mixed>> $ubahButir id butir => data
     *
     * @return array<string, string> 'babak-<id>'|'butir-<id>' => pesan
     */
    private function periksaAcaraKembar(array $ubahBabak, array $ubahButir): array
    {
        $diubah = [];

        foreach (['babak' => $ubahBabak, 'butir' => $ubahButir] as $jenis => $ubah) {
            foreach ($ubah as $id => $data) {
                $diubah[$jenis . '-' . $id] = $data;
            }
        }

        if ($diubah === []) {
            return [];
        }

        $grup = [];

        foreach ($this->pemakaiAcara() as $p) {
            if (isset($diubah[$p['kunci']])) {
                $data = $diubah[$p['kunci']];

                if (array_key_exists('nomor_acara', $data)) {
                    $p['nomor'] = $data['nomor_acara'];
                }

                $tanggal    = $data['tanggal'] ?? null;
                $jam        = $data['jam_mulai'] ?? $data['jam'] ?? null;
                $p['waktu'] = $tanggal . ' ' . ($jam === null ? '' : substr((string) $jam, 0, 5));
            }

            if ($p['nomor'] !== null) {
                $grup[$p['nomor']][] = $p;
            }
        }

        $galat = [];

        foreach ($grup as $nomor => $anggota) {
            if (count($anggota) < 2 || self::bolehBersama($anggota)) {
                continue;
            }

            foreach ($anggota as $p) {
                if (! isset($diubah[$p['kunci']])) {
                    continue;
                }

                $lain = array_values(array_filter($anggota, static fn (array $a): bool => $a['kunci'] !== $p['kunci']))[0];
                $papi = $p['jenis'] === 'babak' && $lain['jenis'] === 'babak' && $p['pasangan'] === $lain['pasangan'] && $p['kategori'] !== $lain['kategori'];

                $galat[$p['kunci']] = 'Kode ' . $nomor . ' sudah dipakai ' . $lain['label'] . '. '
                    . ($papi ? 'Babak putra dan putri boleh berkode sama hanya bila hari dan jamnya sama. Samakan jamnya, atau pilih kode lain.' : 'Pilih kode lain.');
            }
        }

        return $galat;
    }

    /**
     * Nama pemakai lain nomor acara `$nomor` (babak atau komponen), atau
     * `null` bila belum dipakai. Dipakai formulir butir (`ButirJadwal::simpan()`).
     *
     * @param array{babak?: list<int>, butir?: list<int>} $kecuali
     * @param int|null                                    $pemilik babak pemilik komponen (boleh bernomor sama)
     */
    public function pemakaiNomorAcara(int $nomor, array $kecuali = [], ?int $pemilik = null): ?string
    {
        foreach ($this->pemakaiAcara() as $p) {
            [$jenis, $id] = explode('-', $p['kunci'], 2);

            if ($p['nomor'] === $nomor && ! in_array((int) $id, $kecuali[$jenis] ?? [], true) && ! ($jenis === 'babak' && (int) $id === $pemilik)) {
                return $p['label'];
            }
        }

        return null;
    }

    /**
     * Semua babak dan komponen Trilomba beserta nomor acaranya.
     *
     * @return list<array{kunci: string, jenis: string, nomor: int|null, label: string, pemilik: int|null, pasangan: string, kategori: string, waktu: string}>
     */
    private function pemakaiAcara(): array
    {
        $daftar = [];
        $nama   = [];

        foreach ($this->db->table('babak b')
            ->select('b.id, b.nama AS babak, b.nomor_acara, b.tanggal, b.jam_mulai, nl.nama, nl.kategori, ku.id AS ku_id, ku.nama AS kelompok_umur')
            ->join('nomor_lomba nl', 'nl.id = b.nomor_lomba_id')
            ->join('kelompok_umur ku', 'ku.id = nl.kelompok_umur_id')
            ->orderBy('b.id')
            ->get()->getResultArray() as $b) {
            $id        = (int) $b['id'];
            $nama[$id] = NomorLombaModel::namaLengkap($b) . ' ' . $b['kelompok_umur'];
            $daftar[]  = [
                'kunci'    => 'babak-' . $id,
                'jenis'    => 'babak',
                'nomor'    => $b['nomor_acara'] === null ? null : (int) $b['nomor_acara'],
                'label'    => $nama[$id] . ' ' . $b['babak'],
                'pemilik'  => $id,
                'pasangan' => self::kunciPasangan(['nomor' => $b['nama'], 'kelompok_umur' => $b['kelompok_umur'], 'babak' => $b['babak']]),
                'kategori' => (string) $b['kategori'],
                'waktu'    => $b['tanggal'] . ' ' . ($b['jam_mulai'] === null ? '' : substr((string) $b['jam_mulai'], 0, 5)),
            ];
        }

        foreach ($this->db->table('butir_jadwal')->where('jenis', 'komponen')->orderBy('id')->get()->getResultArray() as $b) {
            $pemilik  = $b['babak_id'] === null ? null : (int) $b['babak_id'];
            $daftar[] = [
                'kunci'    => 'butir-' . $b['id'],
                'jenis'    => 'komponen',
                'nomor'    => $b['nomor_acara'] === null ? null : (int) $b['nomor_acara'],
                'label'    => trim(($nama[$pemilik] ?? 'Trilomba') . ' (' . $b['komponen'] . ')'),
                'pemilik'  => $pemilik,
                'pasangan' => '',
                'kategori' => '',
                'waktu'    => $b['tanggal'] . ' ' . ($b['jam'] === null ? '' : substr((string) $b['jam'], 0, 5)),
            ];
        }

        return $daftar;
    }

    /**
     * Boleh beberapa pemakai bernomor acara sama (murni)? Ya untuk dua babak
     * putra dan putri dengan nomor lomba, KU, babak, tanggal, dan jam yang
     * sama (baris Pa/Pi, K218), dan untuk babak Trilomba dengan satu
     * komponennya (K221).
     *
     * @param list<array{jenis: string, pemilik: int|null, pasangan: string, kategori: string, waktu: string}> $anggota
     */
    public static function bolehBersama(array $anggota): bool
    {
        $babak    = array_values(array_filter($anggota, static fn (array $a): bool => $a['jenis'] === 'babak'));
        $komponen = array_values(array_filter($anggota, static fn (array $a): bool => $a['jenis'] !== 'babak'));

        if (count($anggota) < 2) {
            return true;
        }

        if (count($komponen) === 1) {
            return count($babak) === 1 && $babak[0]['pemilik'] === $komponen[0]['pemilik'];
        }

        if ($komponen !== [] || count($babak) !== 2) {
            return false;
        }

        $kategori = [$babak[0]['kategori'], $babak[1]['kategori']];
        sort($kategori);

        // Tanpa jam belum bisa dipastikan sengaja Pa/Pi (waktu berakhir spasi).
        return $kategori === ['putra', 'putri'] && $babak[0]['pasangan'] === $babak[1]['pasangan']
            && $babak[0]['waktu'] === $babak[1]['waktu'] && ! str_ends_with($babak[0]['waktu'], ' ');
    }

    /**
     * Kunci pasangan Pa/Pi satu babak (murni): nomor lomba, KU, dan babak.
     *
     * @param array{nomor: string, kelompok_umur: string, babak: string} $babak
     */
    public static function kunciPasangan(array $babak): string
    {
        return mb_strtolower($babak['nomor'] . '|' . $babak['kelompok_umur'] . '|' . (HasilLomba::jenisBabak($babak['babak']) ?? $babak['babak']));
    }

    /**
     * Hari lomba dari Pengaturan > Acara (tanggal mulai sampai selesai,
     * paling banyak 31 hari), atau kosong bila belum diatur.
     *
     * @return list<string> 'Y-m-d'
     */
    public static function hariLomba(): array
    {
        $mulai   = DateTimeImmutable::createFromFormat('!Y-m-d', (string) setting('Acara.tanggal_mulai'));
        $selesai = DateTimeImmutable::createFromFormat('!Y-m-d', (string) setting('Acara.tanggal_selesai'));

        if ($mulai === false || $selesai === false || $selesai < $mulai || $mulai->diff($selesai)->days > 30) {
            return [];
        }

        $hari = [];

        for ($h = $mulai; $h <= $selesai; $h = $h->modify('+1 day')) {
            $hari[] = $h->format('Y-m-d');
        }

        return $hari;
    }

    /**
     * Periksa isian tanggal jadwal (murni): `Y-m-d`, `09/12/2026`, atau
     * `9-12-2026`; bila `$hariLomba` tidak kosong harus salah satunya.
     *
     * @param list<string> $hariLomba
     *
     * @return array{tanggal: string|null, galat: string|null}
     */
    public static function periksaTanggal(string $teks, array $hariLomba = [], bool $wajib = false): array
    {
        $teks = trim($teks);

        if ($teks === '') {
            return ['tanggal' => null, 'galat' => $wajib ? 'Hari belum dipilih. Pilih hari lombanya.' : null];
        }

        $tanggal = self::uraiTanggal($teks);

        if ($tanggal === null) {
            return ['tanggal' => null, 'galat' => 'Tanggal "' . $teks . '" belum benar. Pilih tanggal, bulan, dan tahunnya lagi.'];
        }

        $luar = self::pesanLuarHariLomba($tanggal, $hariLomba);

        return $luar === null ? ['tanggal' => $tanggal, 'galat' => null] : ['tanggal' => null, 'galat' => $luar];
    }

    /**
     * Pesan bila `$tanggal` di luar hari lomba (murni); `null` bila di dalam,
     * kosong, atau hari lomba belum diatur.
     *
     * @param list<string> $hariLomba
     */
    public static function pesanLuarHariLomba(?string $tanggal, array $hariLomba): ?string
    {
        if ($tanggal === null || $hariLomba === [] || in_array($tanggal, $hariLomba, true)) {
            return null;
        }

        return 'Tanggal ' . self::namaHari($tanggal) . ' di luar hari lomba (' . self::namaHari($hariLomba[0]) . ' sampai ' . self::namaHari($hariLomba[count($hariLomba) - 1]) . '). Pilih salah satu hari lomba, atau ubah tanggal acara di Pengaturan > Acara.';
    }

    /**
     * Periksa isian nomor acara (murni): kosong = tanpa nomor.
     *
     * @return array{nomor: int|null, galat: string|null}
     */
    public static function periksaNomorAcara(string $teks): array
    {
        $teks = trim($teks);

        if ($teks === '') {
            return ['nomor' => null, 'galat' => null];
        }

        if (preg_match('/^\d{1,4}$/D', $teks) === 1 && (int) $teks >= 1) {
            return ['nomor' => (int) $teks, 'galat' => null];
        }

        return ['nomor' => null, 'galat' => 'Kode "' . $teks . '" belum benar. Tulis angka 1 sampai ' . self::NOMOR_ACARA_MAKSIMAL . ', misalnya 101.'];
    }

    /**
     * Semua tanggal yang punya babak atau butir jadwal, urut (murni).
     *
     * @param list<array{tanggal: string|null}> $babak `semua()`
     * @param list<array{tanggal: string}>      $butir `ButirJadwal::semua()`
     *
     * @return list<string>
     */
    public static function hariJadwal(array $babak, array $butir): array
    {
        $hari = array_values(array_unique(array_filter(array_merge(array_column($babak, 'tanggal'), array_column($butir, 'tanggal')), static fn ($t): bool => is_string($t) && $t !== '')));
        sort($hari);

        return $hari;
    }

    /**
     * Baris jadwal satu hari (murni): babak, komponen Trilomba, UPP, dan
     * ISHOMA, urut jam (kosong di akhir), nomor acara, lalu urutan semula.
     * Dengan `$pecahKomponen` (halaman publik, PDF, Excel) babak yang punya
     * komponen diganti baris komponennya (K221); di admin babak itu tetap ada.
     *
     * @param list<array<string, mixed>> $babak `semua()`
     * @param list<array<string, mixed>> $butir `ButirJadwal::semua()`
     *
     * @return list<array{jenis: string, kunci: string, jam: string|null, nomor_acara: int|null, babak: array<string, mixed>|null, butir: array<string, mixed>|null}>
     */
    public static function barisHari(string $tanggal, array $babak, array $butir, bool $pecahKomponen): array
    {
        $perId       = [];
        $berKomponen = [];

        foreach ($babak as $b) {
            $perId[$b['id']] = $b;
        }

        foreach ($butir as $u) {
            if ($u['jenis'] === 'komponen' && $u['babak_id'] !== null) {
                $berKomponen[$u['babak_id']] = true;
            }
        }

        $baris = [];

        foreach ($babak as $b) {
            if ($b['tanggal'] === $tanggal && ! ($pecahKomponen && isset($berKomponen[$b['id']]))) {
                $baris[] = ['jenis' => 'babak', 'kunci' => 'babak-' . $b['id'], 'jam' => $b['jam'], 'nomor_acara' => $b['nomor_acara'], 'babak' => $b, 'butir' => null];
            }
        }

        foreach ($butir as $u) {
            if ($u['tanggal'] === $tanggal) {
                $baris[] = ['jenis' => $u['jenis'], 'kunci' => 'butir-' . $u['id'], 'jam' => $u['jam'], 'nomor_acara' => $u['nomor_acara'], 'babak' => $perId[$u['babak_id']] ?? null, 'butir' => $u];
            }
        }

        $urutan = array_keys($baris);
        usort($urutan, static fn (int $a, int $c): int => [$baris[$a]['jam'] ?? '99:99', $baris[$a]['nomor_acara'] ?? 99999, $a] <=> [$baris[$c]['jam'] ?? '99:99', $baris[$c]['nomor_acara'] ?? 99999, $c]);

        return array_map(static fn (int $i): array => $baris[$i], $urutan);
    }

    /**
     * Data babak untuk satu baris jadwal (murni): baris babak apa adanya;
     * baris komponen memakai babak pemiliknya dengan tanggal, jam, dan nomor
     * acara komponen, supaya status dan tautan hasil tetap jalan.
     *
     * @param array{jenis: string, babak: array<string, mixed>|null, butir: array<string, mixed>|null} $baris
     *
     * @return array<string, mixed>|null
     */
    public static function babakBaris(array $baris): ?array
    {
        if ($baris['jenis'] === 'babak') {
            return $baris['babak'];
        }

        if ($baris['jenis'] !== 'komponen' || $baris['babak'] === null) {
            return null;
        }

        return ['tanggal' => $baris['butir']['tanggal'], 'jam' => $baris['butir']['jam'], 'nomor_acara' => $baris['butir']['nomor_acara'], 'jam_seri' => [], 'komponen' => $baris['butir']['komponen']] + $baris['babak'];
    }

    /**
     * "Kode 109 · Lari 40 m Putri KU 8 Penyisihan" untuk pesan (murni).
     *
     * @param array{jenis: string, nomor_acara: int|null, babak: array<string, mixed>|null, butir: array<string, mixed>|null} $baris
     */
    public static function labelBaris(array $baris): string
    {
        if ($baris['jenis'] === 'babak') {
            $b    = $baris['babak'];
            $nama = trim($b['nomor'] . ' ' . $b['jenis_kelamin'] . ' ' . $b['kelompok_umur'] . ' ' . $b['babak']);
        } elseif ($baris['jenis'] === 'komponen') {
            $b    = $baris['babak'];
            $nama = $b === null ? $baris['butir']['judul'] : trim($b['nomor'] . ' ' . $b['jenis_kelamin'] . ' ' . $b['kelompok_umur'] . ' (' . $baris['butir']['komponen'] . ')');
        } else {
            $nama = $baris['butir']['judul'] . ($baris['jam'] === null ? '' : ' pukul ' . jam_id($baris['jam']));
        }

        return self::awalanAcara($baris['nomor_acara']) . $nama;
    }

    /**
     * Baris yang jamnya lebih awal dari baris bernomor acara sebelumnya di
     * hari yang sama (murni). Jadwal bawaan selalu urut jam dan kodenya ikut
     * jam (K284), jadi tanda "jam tidak urut" hanya muncul bila kode atau jam
     * diubah tangan tanpa sejalan. Baris bernomor sama (Pa/Pi) tidak dibandingkan.
     *
     * @param list<array{kunci: string, jam: string|null, nomor_acara: int|null}> $baris satu hari
     *
     * @return list<array{kunci: string, nomor: int, jam: string, nomor_sebelum: int, jam_sebelum: string}>
     */
    public static function jamTidakUrut(array $baris): array
    {
        $acara = array_values(array_filter($baris, static fn (array $b): bool => $b['nomor_acara'] !== null && $b['jam'] !== null && in_array($b['jenis'] ?? 'babak', ['babak', 'komponen'], true)));
        $urut  = array_keys($acara);
        usort($urut, static fn (int $a, int $c): int => [$acara[$a]['nomor_acara'], $a] <=> [$acara[$c]['nomor_acara'], $c]);

        $hasil   = [];
        $sebelum = null;

        foreach ($urut as $i) {
            $b = $acara[$i];

            if ($sebelum !== null && $b['nomor_acara'] !== $sebelum['nomor_acara'] && $b['jam'] < $sebelum['jam']) {
                $hasil[] = ['kunci' => $b['kunci'], 'nomor' => $b['nomor_acara'], 'jam' => $b['jam'], 'nomor_sebelum' => $sebelum['nomor_acara'], 'jam_sebelum' => $sebelum['jam']];
            }

            $sebelum = $b;
        }

        return $hasil;
    }

    /**
     * Petunjuk "Langkah berikutnya" di halaman admin (murni): babak tanpa
     * hari atau jam, babak di luar hari lomba, hari tanpa sesi, jam tidak
     * urut, nomor acara kembar, babak tanpa nomor acara, UPP tanpa isi, dan
     * UPP sebelum lomba nomornya selesai (K289), dan nomor yang masuk dua UPP
     * (K293).
     *
     * @param list<array<string, mixed>>                $babak     `semua()`
     * @param list<array<string, mixed>>                $butir     `ButirJadwal::semua()`
     * @param array<string, list<array<string, mixed>>> $sesi      `SesiLomba::perHari()`
     * @param list<string>                              $hariLomba
     *
     * @return array{daftar: list<array{pesan: string, tautan: string|null}>, baris: array<string, list<string>>}
     */
    public static function petunjuk(array $babak, array $butir, array $sesi, array $hariLomba): array
    {
        $daftar = [];
        $tanda  = [];
        // Trilomba gabungan (`semua(true)`) hanya untuk pengecekan UPP (F17-21, K346).
        $lengkap = $babak;
        $babak   = array_values(array_filter($babak, static fn (array $b): bool => empty($b['ikut_komponen'])));

        $tanpaHari = array_values(array_filter($babak, static fn (array $b): bool => $b['tanggal'] === null));

        if ($tanpaHari !== []) {
            $daftar[] = ['pesan' => count($tanpaHari) . ' babak belum punya hari, jadi belum tampil di halaman Jadwal. Pilih harinya di kelompok "Belum dijadwalkan", lalu tekan Simpan jadwal.', 'tautan' => self::tautanTab(self::HARI_BELUM, 'belum-dijadwalkan')];
        }

        $tanpaJam = array_values(array_filter($babak, static fn (array $b): bool => $b['tanggal'] !== null && $b['jam'] === null));

        if ($tanpaJam !== []) {
            $daftar[] = ['pesan' => count($tanpaJam) . ' babak sudah punya hari tetapi belum punya jam, misalnya ' . self::labelBaris(['jenis' => 'babak', 'nomor_acara' => $tanpaJam[0]['nomor_acara'], 'babak' => $tanpaJam[0], 'butir' => null]) . '. Isi jamnya.', 'tautan' => self::tautanTab((string) $tanpaJam[0]['tanggal'], 'jadwal-babak-' . $tanpaJam[0]['id'])];
        }

        if ($hariLomba !== []) {
            $luar = array_values(array_filter($babak, static fn (array $b): bool => $b['tanggal'] !== null && ! in_array($b['tanggal'], $hariLomba, true)));

            if ($luar !== []) {
                $daftar[] = ['pesan' => count($luar) . ' babak dijadwalkan di luar hari lomba, misalnya ' . self::namaHari((string) $luar[0]['tanggal']) . '. Pilih salah satu hari lomba, atau ubah tanggal acara di Pengaturan > Acara.', 'tautan' => self::tautanTab((string) $luar[0]['tanggal'], 'jadwal-babak-' . $luar[0]['id'])];
            }

            foreach ($luar as $b) {
                $tanda['babak-' . $b['id']][] = 'Di luar hari lomba.';
            }

            foreach ($butir as $u) {
                if (! in_array($u['tanggal'], $hariLomba, true)) {
                    $tanda['butir-' . $u['id']][] = 'Di luar hari lomba.';
                }
            }
        }

        $berKomponen = array_flip(array_filter(array_column(array_filter($butir, static fn (array $u): bool => $u['jenis'] === 'komponen'), 'babak_id')));
        $tanpaAcara  = array_values(array_filter($babak, static fn (array $b): bool => $b['tanggal'] !== null && $b['nomor_acara'] === null && ! isset($berKomponen[$b['id']])));

        if ($tanpaAcara !== [] && count($tanpaAcara) < count(array_filter($babak, static fn (array $b): bool => $b['tanggal'] !== null))) {
            $daftar[] = ['pesan' => count($tanpaAcara) . ' babak terjadwal belum punya kode, misalnya ' . self::labelBaris(['jenis' => 'babak', 'nomor_acara' => null, 'babak' => $tanpaAcara[0], 'butir' => null]) . '. Isi kodenya di kolom Kode.', 'tautan' => self::tautanTab((string) $tanpaAcara[0]['tanggal'], 'jadwal-babak-' . $tanpaAcara[0]['id'])];
        }

        $pemakai = [];

        foreach (self::hariJadwal($babak, $butir) as $tanggal) {
            if (! isset($sesi[$tanggal])) {
                $daftar[] = ['pesan' => self::namaHari($tanggal) . ' belum punya sesi. Tambah sesinya (misalnya Pagi dan Sore) di bagian Sesi lomba.', 'tautan' => '#sesi-lomba'];
            }

            $baris = self::barisHari($tanggal, $babak, $butir, true);

            foreach (self::jamTidakUrut($baris) as $t) {
                $tanda[$t['kunci']][] = 'Jam tidak urut: lebih awal dari Kode ' . $t['nomor_sebelum'] . ' pukul ' . jam_id($t['jam_sebelum']) . '.';
                $daftar[]             = ['pesan' => 'Jam tidak urut di ' . self::namaHari($tanggal) . ': Kode ' . $t['nomor'] . ' pukul ' . jam_id($t['jam']) . ', padahal Kode ' . $t['nomor_sebelum'] . ' sebelumnya pukul ' . jam_id($t['jam_sebelum']) . '. Periksa jamnya. Biarkan bila memang begitu.', 'tautan' => self::tautanTab($tanggal, 'jadwal-' . $t['kunci'])];
            }

            foreach (self::barisHari($tanggal, $babak, $butir, false) as $b) {
                if ($b['nomor_acara'] !== null && in_array($b['jenis'], ['babak', 'komponen'], true)) {
                    $pemakai[$b['nomor_acara']][] = $b;
                }
            }
        }

        foreach ($pemakai as $nomor => $anggota) {
            if (count($anggota) < 2) {
                continue;
            }

            $ringkas = array_map(static fn (array $b): array => $b['jenis'] === 'babak'
                ? ['jenis' => 'babak', 'pemilik' => $b['babak']['id'], 'pasangan' => self::kunciPasangan($b['babak']), 'kategori' => $b['babak']['kategori'], 'waktu' => $b['babak']['tanggal'] . ' ' . $b['jam']]
                : ['jenis' => 'komponen', 'pemilik' => $b['butir']['babak_id'], 'pasangan' => '', 'kategori' => '', 'waktu' => ''], $anggota);

            if (! self::bolehBersama($ringkas)) {
                foreach ($anggota as $b) {
                    $tanda[$b['kunci']][] = 'Kode ' . $nomor . ' kembar.';
                }

                $daftar[] = ['pesan' => 'Kode ' . $nomor . ' dipakai ' . count($anggota) . ' baris: ' . implode('; ', array_map(self::labelBaris(...), $anggota)) . '. Beri kode lain pada salah satunya.', 'tautan' => self::tautanTab((string) ($anggota[0]['jenis'] === 'babak' ? $anggota[0]['babak']['tanggal'] : $anggota[0]['butir']['tanggal']), 'jadwal-' . $anggota[0]['kunci'])];
            }
        }

        // UPP sebelum lomba terakhir nomornya, misalnya karena babaknya dipindah (K289).
        // Trilomba gabungan memakai jadwal komponen terakhirnya (F17-21, K346).
        $lomba    = ButirJadwal::jadwalLomba($lengkap, $butir);
        $terakhir = ButirJadwal::lombaTerakhir($lomba['jadwal']);

        foreach ($butir as $u) {
            if ($u['jenis'] !== 'upp') {
                continue;
            }

            foreach (ButirJadwal::nomorBelumDilombakan($u, $terakhir) as $l) {
                $tanda['butir-' . $u['id']][] = Istilah::web('upp') . ' sebelum lomba ' . ($lomba['nama'][$l['nomor_id']] ?? '') . '.';
                $daftar[] = ['pesan' => ButirJadwal::pesanBelumDilombakan($u, $lomba['nama'][$l['nomor_id']] ?? 'nomor ini', $l), 'tautan' => site_url('admin/jadwal-pertandingan/butir/' . $u['id'])];
            }
        }

        // Satu nomor hanya di satu UPP (K293): UPP sesudahnya yang memuat nomor yang sama ditandai.
        $pemilik = [];

        foreach ($butir as $u) {
            if ($u['jenis'] !== 'upp') {
                continue;
            }

            foreach (ButirJadwal::nomorGanda($u, $pemilik) as $g) {
                $nama = $lomba['nama'][$g['nomor_id']] ?? 'Nomor ini';
                $tanda['butir-' . $u['id']][] = $nama . ' juga di ' . ButirJadwal::labelUpp($g['upp']) . '.';
                $tanda['butir-' . $g['upp']['id']][] = $nama . ' juga di ' . ButirJadwal::labelUpp($u) . '.';
                $daftar[] = ['pesan' => ButirJadwal::labelUpp($u) . ': ' . ButirJadwal::pesanGanda($nama, $g['upp']), 'tautan' => site_url('admin/jadwal-pertandingan/butir/' . $u['id'])];
            }

            $pemilik += ButirJadwal::pemilikUpp([$u]);
        }

        foreach ($butir as $u) {
            if ($u['jenis'] === 'upp' && $u['nomor'] === [] && trim($u['teks']) === '') {
                $daftar[] = ['pesan' => ButirJadwal::labelUpp($u) . ' belum berisi. Pilih nomor lomba yang menerima piala.', 'tautan' => site_url('admin/jadwal-pertandingan/butir/' . $u['id'])];
            }
        }

        return ['daftar' => $daftar, 'baris' => $tanda];
    }

    /**
     * Jam per seri ikut bergeser bila jam mulai babak diubah dari halaman
     * jadwal, supaya jarak antarseri tetap; jam babak dikosongkan = jam per
     * seri ikut dikosongkan.
     *
     * @param array<string, mixed> $lama baris `babak` (jam_mulai, jam_seri)
     *
     * @return array{jam_seri?: string|null}
     */
    private static function geserJamSeri(array $lama, ?string $jamBaru): array
    {
        $jamSeri = self::bacaJamSeri($lama['jam_seri'] ?? null);

        if ($jamSeri === [] || $jamBaru === $lama['jam_mulai']) {
            return [];
        }

        if ($jamBaru === null || $lama['jam_mulai'] === null) {
            return ['jam_seri' => null];
        }

        $menit = static fn (string $jam): int => (int) substr($jam, 0, 2) * 60 + (int) substr($jam, 3, 2);
        $geser = $menit($jamBaru) - $menit((string) $lama['jam_mulai']);

        foreach ($jamSeri as $seri => $jam) {
            $baru           = max(0, min(23 * 60 + 59, $menit($jam) + $geser));
            $jamSeri[$seri] = sprintf('%02d:%02d', intdiv($baru, 60), $baru % 60);
        }

        return ['jam_seri' => self::tulisJamSeri($jamSeri)];
    }

    private static function uraiTanggal(string $teks): ?string
    {
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/D', $teks, $c) === 1) {
            [$t, $b, $h] = [(int) $c[1], (int) $c[2], (int) $c[3]];
        } elseif (preg_match('#^(\d{1,2})[/.-](\d{1,2})[/.-](\d{4})$#D', $teks, $c) === 1) {
            [$h, $b, $t] = [(int) $c[1], (int) $c[2], (int) $c[3]];
        } else {
            return null;
        }

        return $t >= 2000 && $t <= 2100 && checkdate($b, $h, $t) ? sprintf('%04d-%02d-%02d', $t, $b, $h) : null;
    }
}
