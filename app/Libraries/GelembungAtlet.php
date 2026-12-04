<?php

namespace App\Libraries;

use App\Libraries\HariLomba\AtletIkut;
use App\Models\NomorLombaModel;
use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\Exceptions\DatabaseException;

/**
 * Data bagian "Our Athletes" halaman depan (`beranda/_tokoh.php`, F13-09,
 * K228; kartu mendatar F14-06, K245). Nama kelas tetap dari masa gelembung.
 *
 * - **Kartu atlet**: paling banyak `JUMLAH` atlet acak dari pendaftaran
 *   terverifikasi (status `lunas`) yang tidak bertanda Tidak ikut
 *   (`AtletIkut::saring()`). Tiap atlet hanya berisi nama, sekolah,
 *   kelompok umur, jenis kelamin (untuk avatar, K204), dan satu nomor lomba.
 *   NISN, tanggal lahir, foto, dan data ofisial tidak pernah dibaca.
 *   `bagiBaris()` membagi atlet itu menjadi dua baris kartu yang bergeser.
 * - **Angka ringkas**: banyak atlet dan sekolah (sama dengan
 *   `IsiHalamanDepan::angkaAcara()`) dan banyak nomor lomba yang punya peserta.
 *
 * Kumpulan `KUMPULAN` atlet acak dan angkanya disimpan di tembolok selama
 * `UMUR_TEMBOLOK` detik; setiap muat halaman memilih acak `JUMLAH` atlet dari
 * kumpulan itu. Saat uji (`ENVIRONMENT` testing) tembolok bawaan tidak
 * dipakai, supaya data antaruji tidak tercampur.
 *
 *     $data = (new GelembungAtlet())->data();
 *     // ['atlet' => [['nama' => 'Budi', 'sekolah' => 'SD …', 'kelompok_umur' => 'KU 10',
 *     //               'jenis_kelamin' => 'L', 'nomor' => 'Lari 60 m putra']],
 *     //  'jumlah' => ['atlet' => 221, 'sekolah' => 25, 'nomor' => 40]]
 */
final class GelembungAtlet
{
    /**
     * Banyak atlet yang dikirim ke halaman: dua baris masing-masing `PER_BARIS` (K245).
     */
    public const JUMLAH = 40;

    /**
     * Banyak kartu paling banyak per baris.
     */
    public const PER_BARIS = 20;

    /**
     * Kurang dari ini, atlet tampil dalam satu baris diam (tidak bergeser).
     */
    public const MINIMAL_BERGESER = 6;

    /**
     * Banyak atlet acak yang disimpan di tembolok, tempat memilih `JUMLAH` atlet per muat.
     */
    public const KUMPULAN = 80;

    public const UMUR_TEMBOLOK = 300;

    public const KUNCI_TEMBOLOK = 'beranda_gelembung_atlet';

    /**
     * Kunci yang boleh keluar per atlet. Uji memastikan tidak ada kunci lain.
     */
    public const KUNCI_GELEMBUNG = ['nama', 'sekolah', 'kelompok_umur', 'jenis_kelamin', 'nomor'];

    private BaseConnection $db;

    private ?CacheInterface $tembolok;

    /**
     * @param CacheInterface|false|null $tembolok null = tembolok bawaan (`cache()`, kecuali saat uji), false = tanpa tembolok
     */
    public function __construct(?BaseConnection $db = null, CacheInterface|false|null $tembolok = null)
    {
        $this->db       = $db ?? db_connect();
        $this->tembolok = match (true) {
            $tembolok === false                 => null,
            $tembolok instanceof CacheInterface => $tembolok,
            default                             => ENVIRONMENT === 'testing' ? null : cache(),
        };
    }

    /**
     * Atlet acak dan angka ringkas, atau `null` bila belum ada atlet terverifikasi.
     *
     * @return array{atlet: list<array{nama: string, sekolah: string, kelompok_umur: string, jenis_kelamin: string, nomor: string}>, jumlah: array{atlet: int, sekolah: int, nomor: int}}|null
     */
    public function data(): ?array
    {
        $kumpulan = $this->kumpulan();

        if ($kumpulan === null) {
            return null;
        }

        $atlet = $kumpulan['atlet'];
        shuffle($atlet);

        return ['atlet' => array_slice($atlet, 0, self::JUMLAH), 'jumlah' => $kumpulan['jumlah']];
    }

    /**
     * Bagi atlet menjadi baris kartu "Our Athletes" (K245): dua baris sama
     * banyak (baris pertama mendapat sisa bila ganjil), masing-masing paling
     * banyak `PER_BARIS`. Kurang dari `MINIMAL_BERGESER` atlet menjadi satu
     * baris (ditampilkan diam); tanpa atlet, tanpa baris.
     *
     *     GelembungAtlet::bagiBaris($atlet40); // [[20 atlet], [20 atlet]]
     *     GelembungAtlet::bagiBaris($atlet7);  // [[4 atlet], [3 atlet]]
     *     GelembungAtlet::bagiBaris($atlet5);  // [[5 atlet]]
     *
     * @template T
     *
     * @param list<T> $atlet
     *
     * @return list<list<T>>
     */
    public static function bagiBaris(array $atlet): array
    {
        $atlet = array_slice($atlet, 0, self::PER_BARIS * 2);
        $n     = count($atlet);

        if ($n === 0) {
            return [];
        }

        if ($n < self::MINIMAL_BERGESER) {
            return [$atlet];
        }

        $atas = (int) ceil($n / 2);

        return [array_slice($atlet, 0, $atas), array_slice($atlet, $atas)];
    }

    /**
     * Kumpulan atlet acak dan angka, dari tembolok bila masih ada.
     *
     * @return array{atlet: list<array{nama: string, sekolah: string, kelompok_umur: string, jenis_kelamin: string, nomor: string}>, jumlah: array{atlet: int, sekolah: int, nomor: int}}|null
     */
    private function kumpulan(): ?array
    {
        $simpanan = $this->tembolok?->get(self::KUNCI_TEMBOLOK);

        if (is_array($simpanan) && array_key_exists('isi', $simpanan)) {
            return $simpanan['isi'];
        }

        try {
            $isi = $this->baca();
        } catch (DatabaseException $e) {
            log_message('error', 'Data halaman depan (Our Athletes) tidak terbaca: {pesan}', ['pesan' => $e->getMessage()]);

            return null;
        }

        $this->tembolok?->save(self::KUNCI_TEMBOLOK, ['isi' => $isi], self::UMUR_TEMBOLOK);

        return $isi;
    }

    /**
     * @return array{atlet: list<array{nama: string, sekolah: string, kelompok_umur: string, jenis_kelamin: string, nomor: string}>, jumlah: array{atlet: int, sekolah: int, nomor: int}}|null
     */
    private function baca(): ?array
    {
        $jumlah = $this->db->table('pendaftaran p')
            ->select("COUNT(DISTINCT a.id) AS atlet, COUNT(DISTINCT COALESCE(NULLIF(p.npsn, ''), CONCAT('p', p.id))) AS sekolah, COUNT(DISTINCT an.nomor_lomba_id) AS nomor", false)
            ->join('atlet a', 'a.pendaftaran_id = p.id')
            ->join('atlet_nomor an', 'an.atlet_id = a.id', 'left')
            ->where('p.status', 'lunas')
            ->get()->getRowArray();

        if ($jumlah === null || (int) $jumlah['atlet'] === 0) {
            return null;
        }

        $kueri = $this->db->table('atlet a')
            ->select('a.id, a.nama, a.jenis_kelamin, p.nama_sekolah, ku.nama AS kelompok_umur')
            ->join('pendaftaran p', 'p.id = a.pendaftaran_id')
            ->join('kelompok_umur ku', 'ku.id = a.kelompok_umur_id')
            ->where('p.status', 'lunas');

        $atlet = AtletIkut::saring($kueri, 'a')
            ->orderBy('a.id', 'RANDOM')
            ->limit(self::KUMPULAN)
            ->get()->getResultArray();

        $nomor = $this->satuNomor(array_map(static fn (array $a): int => (int) $a['id'], $atlet));
        $hasil = [];

        foreach ($atlet as $a) {
            $hasil[] = [
                'nama'          => trim((string) $a['nama']),
                'sekolah'       => trim((string) $a['nama_sekolah']),
                'kelompok_umur' => trim((string) $a['kelompok_umur']),
                'jenis_kelamin' => (string) $a['jenis_kelamin'],
                'nomor'         => $nomor[(int) $a['id']] ?? '',
            ];
        }

        return [
            'atlet'  => $hasil,
            'jumlah' => ['atlet' => (int) $jumlah['atlet'], 'sekolah' => (int) $jumlah['sekolah'], 'nomor' => (int) $jumlah['nomor']],
        ];
    }

    /**
     * Satu nomor lomba acak per atlet: nomor perorangan yang dilombakan lebih
     * dulu, lalu nomor lain. Nama beregu tanpa nama regu.
     *
     * @param list<int> $atletId
     *
     * @return array<int, string> id atlet => nama nomor
     */
    private function satuNomor(array $atletId): array
    {
        if ($atletId === []) {
            return [];
        }

        $baris = $this->db->table('atlet_nomor an')
            ->select('an.atlet_id, nl.nama, nl.kategori, nl.jenis, nl.tidak_dilombakan')
            ->join('nomor_lomba nl', 'nl.id = an.nomor_lomba_id')
            ->whereIn('an.atlet_id', $atletId)
            ->get()->getResultArray();

        $pilihan = [];

        foreach ($baris as $b) {
            $mutu = ($b['jenis'] === 'individu' ? 0 : 1) + ((int) ($b['tidak_dilombakan'] ?? 0) === 1 ? 2 : 0);

            $pilihan[(int) $b['atlet_id']][$mutu][] = NomorLombaModel::namaLengkap($b);
        }

        $hasil = [];

        foreach ($pilihan as $id => $perMutu) {
            ksort($perMutu);
            $terbaik    = reset($perMutu);
            $hasil[$id] = $terbaik[array_rand($terbaik)];
        }

        return $hasil;
    }
}
