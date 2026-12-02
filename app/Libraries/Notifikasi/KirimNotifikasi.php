<?php

namespace App\Libraries\Notifikasi;

use App\Libraries\Panel\RiwayatAdmin;
use Closure;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\I18n\Time;
use Config\Notifikasi;
use RuntimeException;

/**
 * Kirim notifikasi panitia ke semua langganan dan catat riwayatnya
 * (F12-05, K201), tabel `notifikasi_terkirim`.
 *
 *     $hasil = (new KirimNotifikasi())->kirim(['judul' => …, 'isi' => …, 'tautan' => …]);
 *     // ['id' => 3, 'terkirim' => 120, 'gagal' => 2, 'dihapus' => 5, 'lewat' => 0]
 *
 * Pengiriman berjalan langsung (tanpa antrean) karena pelanggannya sedikit:
 * langganan diambil per `POTONGAN` baris dan dikirim bersamaan. Sebelum tiap
 * potongan waktu yang terpakai diperiksa; bila sudah lewat
 * `Notifikasi::$batasWaktuTotal` detik, sisanya tidak dikirimi dan dicatat
 * sebagai `lewat`. Langganan yang dijawab 404/410 dihapus.
 *
 * Satu pengiriman pada satu waktu (`GET_LOCK`), supaya tombol yang ditekan
 * dua kali tidak mengirim dua kali bersamaan.
 */
final class KirimNotifikasi
{
    public const TABEL = 'notifikasi_terkirim';

    public const POTONGAN = 100;

    public const KUNCI = 'milklife-notifikasi-kirim';

    public const PESAN_SEDANG = 'Notifikasi lain sedang dikirim. Tunggu sebentar, lalu periksa riwayat kiriman sebelum mengirim lagi.';

    private BaseConnection $db;

    private Notifikasi $config;

    private PengirimPush $pengirim;

    /**
     * @var Closure(): float
     */
    private Closure $jam;

    /**
     * @param (Closure(): float)|null $jam detik sekarang; bawaan `microtime(true)`, diganti di uji
     */
    public function __construct(?BaseConnection $db = null, ?PengirimPush $pengirim = null, ?Notifikasi $config = null, ?Closure $jam = null)
    {
        $this->db       = $db ?? db_connect();
        $this->config   = $config ?? config(Notifikasi::class);
        $this->pengirim = $pengirim ?? service('pengirimPush');
        $this->jam      = $jam ?? static fn (): float => microtime(true);
    }

    /**
     * @param array{judul: string, isi: string, tautan: string|null} $data hasil `IsiNotifikasi::periksa()`
     * @param array{id: int|null, nama: string}|null                 $pelaku bawaan admin di sesi
     *
     * @return array{id: int, terkirim: int, gagal: int, dihapus: int, lewat: int}
     *
     * @throws RuntimeException Bila pengiriman lain sedang berjalan.
     */
    public function kirim(array $data, ?array $pelaku = null): array
    {
        $dikunci = (int) ($this->db->query('SELECT GET_LOCK(?, 0) AS k', [self::KUNCI])->getRow()->k ?? 0) === 1;

        if (! $dikunci) {
            throw new RuntimeException(self::PESAN_SEDANG);
        }

        try {
            return $this->kirimSemua($data, $pelaku ?? RiwayatAdmin::pelakuSesi());
        } finally {
            $this->db->query('SELECT RELEASE_LOCK(?)', [self::KUNCI]);
        }
    }

    /**
     * Riwayat kiriman, terbaru di atas.
     *
     * @return array{baris: list<array<string, mixed>>, jumlah: int, halaman: int, jumlahHalaman: int}
     */
    public function riwayat(int $halaman): array
    {
        $per     = max(1, $this->config->riwayatPerHalaman);
        $jumlah  = $this->db->table(self::TABEL)->countAllResults();
        $total   = max(1, (int) ceil($jumlah / $per));
        $halaman = min(max(1, $halaman), $total);

        $baris = $this->db->table(self::TABEL)
            ->orderBy('dikirim_pada', 'DESC')
            ->orderBy('id', 'DESC')
            ->limit($per, ($halaman - 1) * $per)
            ->get()
            ->getResultArray();

        return ['baris' => $baris, 'jumlah' => $jumlah, 'halaman' => $halaman, 'jumlahHalaman' => $total];
    }

    /**
     * @param array{judul: string, isi: string, tautan: string|null} $data
     * @param array{id: int|null, nama: string}                      $pelaku
     *
     * @return array{id: int, terkirim: int, gagal: int, dihapus: int, lewat: int}
     */
    private function kirimSemua(array $data, array $pelaku): array
    {
        perpanjang_batas_waktu($this->config->batasWaktuTotal + 60);

        $langganan = new LanggananNotifikasi($this->db, $this->config);
        $muatan    = IsiNotifikasi::muatan($data);
        $mulai     = ($this->jam)();
        $hitung    = ['terkirim' => 0, 'gagal' => 0, 'dihapus' => 0, 'lewat' => 0];
        $terakhir  = 0;

        while (($potongan = $langganan->potongan($terakhir, self::POTONGAN)) !== []) {
            if (($this->jam)() - $mulai >= $this->config->batasWaktuTotal) {
                $hitung['lewat'] = $langganan->jumlahSetelah($terakhir);

                break;
            }

            $hasil    = $this->pengirim->kirim($potongan, $muatan);
            $terakhir = end($potongan)['id'];
            $diterima = [];
            $habis    = [];

            foreach ($potongan as $baris) {
                match ($hasil[$baris['id']] ?? PengirimPush::GAGAL) {
                    PengirimPush::TERKIRIM    => $diterima[] = $baris['id'],
                    PengirimPush::KEDALUWARSA => $habis[]    = $baris['id'],
                    default                   => $hitung['gagal']++,
                };
            }

            $langganan->tandaiDipakai($diterima);
            $langganan->hapusId($habis);
            $hitung['terkirim'] += count($diterima);
            $hitung['dihapus'] += count($habis);
        }

        $this->db->table(self::TABEL)->insert([
            'judul'           => $data['judul'],
            'isi'             => $data['isi'],
            'tautan'          => $data['tautan'],
            'admin_id'        => $pelaku['id'],
            'nama_admin'      => mb_substr($pelaku['nama'], 0, 100),
            'jumlah_terkirim' => $hitung['terkirim'],
            'jumlah_gagal'    => $hitung['gagal'],
            'jumlah_dihapus'  => $hitung['dihapus'],
            'jumlah_lewat'    => $hitung['lewat'],
            'dikirim_pada'    => Time::now()->toDateTimeString(),
        ]);

        return ['id' => (int) $this->db->insertID()] + $hitung;
    }
}
