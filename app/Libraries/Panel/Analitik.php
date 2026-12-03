<?php

namespace App\Libraries\Panel;

use App\Libraries\Pendaftaran\Kabupaten;
use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\I18n\Time;

/**
 * Halaman Analitik admin (F13-13): empat bagian grafik dan tabel lengkap,
 * terpisah dari Dasbor yang kini hanya berisi kartu ringkasan.
 *
 *     $analitik = new Analitik();
 *     $pilihan  = $analitik->pilihan();                                  // isi saringan
 *     $s        = AnalitikSaringan::dari($this->request->getGet(), $pilihan);
 *     $analitik->data('pendaftaran', $s);                                 // JSON untuk analitik.js
 *     $analitik->tabel('keuangan', 'per_sekolah', $s);                    // satu tabel untuk Excel
 *
 * Hasil tiap bagian disimpan di tembolok `UMUR_TEMBOLOK` detik per bagian
 * dan saringan, karena kuerinya cukup banyak; `segar` melewati tembolok
 * (tombol Muat ulang data). Saat uji tanpa tembolok.
 */
final class Analitik
{
    /**
     * @var array<string, string> kode => judul tab
     */
    public const BAGIAN = [
        'pendaftaran' => 'Pendaftaran dan peserta',
        'kehadiran'   => 'Daftar ulang dan kehadiran',
        'hasil'       => 'Hasil dan prestasi',
        'keuangan'    => 'Keuangan',
    ];

    public const UMUR_TEMBOLOK = 60;

    private BaseConnection $db;

    private ?CacheInterface $tembolok;

    private ?string $hariIni;

    /**
     * @param CacheInterface|false|null $tembolok null = tembolok bawaan (`cache()`, kecuali saat uji), false = tanpa tembolok
     * @param string|null               $hariIni  Y-m-d untuk uji (grafik pengunjung)
     */
    public function __construct(?BaseConnection $db = null, CacheInterface|false|null $tembolok = null, ?string $hariIni = null)
    {
        $this->db       = $db ?? db_connect();
        $this->hariIni  = $hariIni;
        $this->tembolok = match (true) {
            $tembolok === false                 => null,
            $tembolok instanceof CacheInterface => $tembolok,
            default                             => ENVIRONMENT === 'testing' ? null : cache(),
        };
    }

    public static function bagianSah(string $bagian): bool
    {
        return isset(self::BAGIAN[$bagian]);
    }

    /**
     * Pilihan saringan: kelompok umur, putra/putri, dan kabupaten (lima
     * kabupaten peserta ditambah isian lain yang ada di pendaftaran).
     *
     * @return array{ku: array<string, string>, jk: array<string, string>, kabupaten: array<string, string>}
     */
    public function pilihan(): array
    {
        $ku = $this->db->table('kelompok_umur')->select('id, nama')->orderBy('urutan')->orderBy('id')->get()->getResultArray();

        $kabupaten = array_combine(Kabupaten::semua(), Kabupaten::semua());

        foreach ($this->db->table('pendaftaran')->distinct()->select('kabupaten')->where('kabupaten IS NOT NULL')->where('kabupaten <>', '')->orderBy('kabupaten')->get()->getResultArray() as $b) {
            $kabupaten[(string) $b['kabupaten']] ??= (string) $b['kabupaten'];
        }

        return [
            'ku'        => array_combine(array_map(static fn (array $b): string => (string) $b['id'], $ku), array_map(static fn (array $b): string => (string) $b['nama'], $ku)),
            'jk'        => AnalitikSaringan::JENIS_KELAMIN,
            'kabupaten' => $kabupaten,
        ];
    }

    /**
     * Data satu bagian untuk `analitik.js`, ditambah waktu dibuat dan
     * keterangan saringan.
     *
     * @return array<string, mixed>
     */
    public function data(string $bagian, AnalitikSaringan $s, bool $segar = false): array
    {
        $kunci = 'analitik_' . $bagian . '_' . md5((string) json_encode($s->kueri()));

        if (! $segar && $this->tembolok !== null) {
            $simpan = $this->tembolok->get($kunci);

            if (is_array($simpan)) {
                return $simpan;
            }
        }

        $data = $this->susun($bagian, $s) + [
            'bagian'     => $bagian,
            'judul'      => self::BAGIAN[$bagian],
            'diperbarui' => Time::now(config('App')->appTimezone)->format('H.i'),
            'saringan'   => $s->teks($this->pilihan()),
        ];

        $this->tembolok?->save($kunci, $data, self::UMUR_TEMBOLOK);

        return $data;
    }

    /**
     * Satu tabel bagian, atau `null` bila kuncinya tidak ada.
     *
     * @return array{judul: string, keterangan: string, kolom: array<string, array{judul: string, jenis: string}>, baris: list<array<string, mixed>>, jumlah: array<string, mixed>|null}|null
     */
    public function tabel(string $bagian, string $kunci, AnalitikSaringan $s): ?array
    {
        return $this->data($bagian, $s)['tabel'][$kunci] ?? null;
    }

    /**
     * @return array<string, mixed>
     */
    private function susun(string $bagian, AnalitikSaringan $s): array
    {
        return match ($bagian) {
            'pendaftaran' => (new AnalitikPendaftaran($this->db, $this->hariIni))->susun($s),
            'kehadiran'   => (new AnalitikKehadiran($this->db))->susun($s),
            'hasil'       => (new AnalitikHasil($this->db))->susun($s),
            default       => (new AnalitikKeuangan($this->db))->susun($s),
        };
    }
}
