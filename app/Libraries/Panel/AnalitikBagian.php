<?php

namespace App\Libraries\Panel;

use CodeIgniter\Database\BaseConnection;

/**
 * Dasar satu bagian halaman Analitik (F13-13). Turunannya hanya membaca dan
 * mengelompokkan data; bentuk hasilnya sama untuk semua bagian supaya
 * `aset/js/analitik.js` bisa menggambar grafik dan tabel tanpa tahu isinya:
 *
 *     [
 *         'angka'   => [['label' => 'Pendaftaran', 'nilai' => 40, 'jenis' => 'angka', 'keterangan' => '…'], …],
 *         'grafik'  => ['kunci' => grafik(), …],   // lihat grafik()
 *         'tabel'   => ['kunci' => tabel(), …],    // lihat tabel()
 *         'catatan' => '…',                        // pilihan: keterangan saringan yang tidak berlaku
 *     ]
 */
abstract class AnalitikBagian
{
    /**
     * Warna seri yang dikenal `analitik.js` (palet merek, sama dengan grafik dasbor dulu).
     */
    public const WARNA = ['biru', 'biruTua', 'oranye', 'biruMuda', 'hijau', 'toska', 'ungu', 'merahMuda', 'kuning', 'merah', 'abu'];

    /**
     * Jenis grafik: kolom tegak, batang mendatar (label panjang), donat,
     * garis/area, peta panas, kotak (box plot), dan sebaran prestasi per nomor.
     */
    public const JENIS_GRAFIK = ['kolom', 'batang', 'donat', 'garis', 'peta', 'kotak', 'sebaran'];

    protected BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * @return array{angka: list<array<string, mixed>>, grafik: array<string, array<string, mixed>>, tabel: array<string, array<string, mixed>>, catatan?: string}
     */
    abstract public function susun(AnalitikSaringan $s): array;

    /**
     * Satu grafik.
     *
     * @param list<string>                                                    $kategori label sumbu/potongan
     * @param list<array{nama: string, data: list<int|float|null>, warna?: string, jenis?: string}> $seri
     * @param array<string, mixed>                                            $pilihan  `satuan` (kata setelah angka, atau `rupiah`), `tumpuk`, `lebar` (`penuh`, `separuh`, `sepertiga`), `tabel` (kunci tabel datanya), `kumulatif`
     *
     * @return array<string, mixed>
     */
    protected static function grafik(string $jenis, string $judul, string $keterangan, array $kategori, array $seri, array $pilihan = []): array
    {
        return [
            'jenis'      => $jenis,
            'judul'      => $judul,
            'keterangan' => $keterangan,
            'kategori'   => array_values(array_map('strval', $kategori)),
            'seri'       => array_values($seri),
        ] + $pilihan + ['satuan' => '', 'tumpuk' => false, 'lebar' => 'separuh', 'tabel' => null];
    }

    /**
     * Satu tabel data. Jenis kolom sama dengan `EksporExcel` (`teks`, `angka`,
     * `rupiah`), jadi tabel yang sama bisa diunduh sebagai Excel.
     *
     * @param array<string, array{judul: string, jenis?: string}|string> $kolom
     * @param list<array<string, mixed>>                                  $baris
     *
     * @return array{judul: string, keterangan: string, kolom: array<string, array{judul: string, jenis: string}>, baris: list<array<string, mixed>>, jumlah: array<string, mixed>|null}
     */
    protected static function tabel(string $judul, array $kolom, array $baris, bool $jumlah = false, string $keterangan = ''): array
    {
        $kolom = array_map(static fn (array|string $k): array => is_string($k) ? ['judul' => $k, 'jenis' => 'teks'] : $k + ['jenis' => 'teks'], $kolom);
        $baris = array_values(array_map(static function (array $b) use ($kolom): array {
            $isi = [];

            foreach ($kolom as $kunci => $k) {
                $nilai       = $b[$kunci] ?? null;
                $isi[$kunci] = $k['jenis'] === 'teks' || $nilai === null ? $nilai : (int) $nilai;
            }

            return $isi;
        }, $baris));

        return [
            'judul'      => $judul,
            'keterangan' => $keterangan,
            'kolom'      => $kolom,
            'baris'      => $baris,
            'jumlah'     => $jumlah ? self::barisJumlah($kolom, $baris) : null,
        ];
    }

    /**
     * Baris jumlah: kolom pertama "Jumlah", kolom angka dan rupiah dijumlahkan.
     *
     * @param array<string, array{judul: string, jenis: string}> $kolom
     * @param list<array<string, mixed>>                          $baris
     *
     * @return array<string, mixed>|null
     */
    public static function barisJumlah(array $kolom, array $baris): ?array
    {
        if ($baris === []) {
            return null;
        }

        $jumlah = [];

        foreach ($kolom as $kunci => $k) {
            $jumlah[$kunci] = $k['jenis'] === 'teks' ? '' : array_sum(array_map(static fn (array $b): int => (int) ($b[$kunci] ?? 0), $baris));
        }

        $jumlah[(string) array_key_first($kolom)] = 'Jumlah';

        return $jumlah;
    }

    /**
     * Kartu angka di atas bagian.
     *
     * @return array{label: string, nilai: int, jenis: string, keterangan: string}
     */
    protected static function angka(string $label, int $nilai, string $keterangan = '', string $jenis = 'angka'): array
    {
        return ['label' => $label, 'nilai' => $nilai, 'jenis' => $jenis, 'keterangan' => $keterangan];
    }

    /**
     * Kelompok umur aktif (atau yang punya data), urut seperti Pengaturan.
     *
     * @return array<int, string> id => nama
     */
    protected function kelompokUmur(AnalitikSaringan $s): array
    {
        [$sql, $ikat] = $s->sql(['ku' => 'ku.id'], 'AND');

        return array_column($this->baca(
            'SELECT ku.id, ku.nama FROM {kelompok_umur} ku WHERE (ku.aktif = 1 OR EXISTS (SELECT 1 FROM {atlet} a WHERE a.kelompok_umur_id = ku.id))'
            . $sql . ' ORDER BY ku.urutan, ku.id',
            $ikat,
        ), 'nama', 'id');
    }

    /**
     * Label nomor lomba: "KU 10 · Lari 60 m putra".
     */
    protected static function labelNomor(string $ku, string $nama, string $kategori): string
    {
        return $ku . ' · ' . trim($nama . ' ' . ($kategori === 'mix' ? 'mixed' : $kategori));
    }

    /**
     * Tanggal pendek Indonesia: "8 Des".
     */
    protected static function tanggalPendek(string $tanggal): string
    {
        $bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $b     = explode('-', $tanggal);

        return count($b) === 3 ? (int) $b[2] . ' ' . $bulan[(int) $b[1] - 1] : $tanggal;
    }

    /**
     * Daftar tanggal dari `$dari` sampai `$sampai` (Y-m-d), paling banyak 400 hari.
     *
     * @return list<string>
     */
    protected static function rentangTanggal(string $dari, string $sampai): array
    {
        $hasil = [];
        $t     = strtotime($dari . ' 12:00:00');
        $akhir = strtotime($sampai . ' 12:00:00');

        while ($t !== false && $akhir !== false && $t <= $akhir && count($hasil) < 400) {
            $hasil[] = date('Y-m-d', $t);
            $t += 86400;
        }

        return $hasil;
    }

    /**
     * @param list<int|string> $ikat
     *
     * @return list<array<string, mixed>>
     */
    protected function baca(string $sql, array $ikat = []): array
    {
        $sql = (string) preg_replace_callback('/\{(\w+)\}/', fn (array $m): string => $this->db->prefixTable($m[1]), $sql);

        return $this->db->query($sql, $ikat)->getResultArray();
    }
}
