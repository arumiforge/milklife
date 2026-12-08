<?php

namespace App\Models;

use App\Libraries\Panel\TahapBerikutnya;
use CodeIgniter\Model;
use RuntimeException;
use Throwable;

/**
 * Langkah kartu "Tahap berikutnya" di dasbor admin (tabel `langkah_dasbor`,
 * F16-07, K323). Aturan selesai dan pemicu ada di
 * `App\Libraries\Panel\TahapBerikutnya`.
 *
 * - `semua()`: langkah menurut urutan. Saat tabel pertama kali dibaca dan
 *   masih kosong, langkah lama F12-07 ditulis sebagai isi awal
 *   (`TahapBerikutnya::isiAwal()`), sekali saja: penanda
 *   `TahapDasbor.terisi` mencegah isi awal kembali setelah admin menghapus
 *   semua langkah.
 * - `periksa()`: isian formulir Pengaturan > Tahap dasbor; tautan hanya
 *   jalur panel `admin/...` (`tautanSah()`).
 * - `pindah()`: tombol Naik/Turun.
 *
 * Pengendali: `Admin\Pengaturan\TahapDasborController` (atur langkah) dan
 * `Admin\DasborController::langkah()` (Tandai selesai / Batalkan).
 */
class LangkahDasborModel extends Model
{
    /**
     * Langkah paling banyak.
     */
    public const BATAS = 30;

    /**
     * Penanda di tabel pengaturan bahwa isi awal sudah ditulis.
     */
    public const PENANDA_ISI_AWAL = 'TahapDasbor.terisi';

    /**
     * Panjang terpanjang kolom teks (huruf).
     *
     * @var array<string, int>
     */
    public const PANJANG = [
        'judul'      => 120,
        'keterangan' => 300,
        'tautan'     => 255,
    ];

    protected $table            = 'langkah_dasbor';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['judul', 'keterangan', 'tanggal', 'tautan', 'pemicu', 'keadaan', 'urutan'];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'dibuat_pada';
    protected $updatedField  = 'diubah_pada';
    protected $deletedField  = '';

    /**
     * Semua langkah menurut urutan; isi awal ditulis bila perlu.
     *
     * @return list<array<string, mixed>>
     */
    public function semua(?TahapBerikutnya $tahap = null): array
    {
        $this->isiAwalBilaPerlu($tahap);

        return $this->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')->findAll();
    }

    /**
     * Tulis isi awal sekali: hanya bila penandanya belum ada dan tabelnya kosong.
     *
     * @return bool `true` bila isi awal baru saja ditulis.
     */
    public function isiAwalBilaPerlu(?TahapBerikutnya $tahap = null): bool
    {
        if ((bool) setting(self::PENANDA_ISI_AWAL)) {
            return false;
        }

        $ditulis = false;

        if ($this->builder()->countAllResults() === 0) {
            $this->insertBatch(($tahap ?? new TahapBerikutnya())->isiAwal());
            $ditulis = true;
        }

        setting(self::PENANDA_ISI_AWAL, true);

        return $ditulis;
    }

    /**
     * Urutan untuk langkah baru supaya tampil paling akhir.
     */
    public function urutanBerikutnya(): int
    {
        $baris = $this->builder()->selectMax('urutan', 'terbesar')->get()->getRowArray();

        return min(GaleriModel::URUTAN_MAKSIMAL, (int) ($baris['terbesar'] ?? 0) + 1);
    }

    /**
     * Tukar posisi satu langkah dengan tetangganya (`naik` atau `turun`).
     * Urutan semua langkah ditulis ulang menjadi 1, 2, 3, …
     *
     * @return bool `false` bila sudah paling atas/bawah atau tidak ditemukan.
     *
     * @throws RuntimeException Bila penyimpanan gagal; tidak ada yang berubah.
     */
    public function pindah(int $id, string $arah): bool
    {
        if (! in_array($arah, ['naik', 'turun'], true)) {
            return false;
        }

        $daftar = array_map('intval', array_column($this->select('id')->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')->findAll(), 'id'));
        $posisi = array_search($id, $daftar, true);

        if ($posisi === false) {
            return false;
        }

        $tujuan = $arah === 'naik' ? $posisi - 1 : $posisi + 1;

        if (! isset($daftar[$tujuan])) {
            return false;
        }

        [$daftar[$posisi], $daftar[$tujuan]] = [$daftar[$tujuan], $daftar[$posisi]];

        $this->db->transBegin();

        try {
            foreach ($daftar as $indeks => $idBaris) {
                if (! $this->builder()->where('id', $idBaris)->update(['urutan' => min(GaleriModel::URUTAN_MAKSIMAL, $indeks + 1)])) {
                    throw new RuntimeException('Urutan langkah dasbor gagal disimpan.');
                }
            }

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        return true;
    }

    /**
     * Jalur panel yang sah untuk kolom `tautan`, dirapikan (tanpa `/` di
     * depan), atau null. Hanya halaman panel `admin` dan di bawahnya, boleh
     * dengan kueri dan jangkar; tidak boleh alamat luar, `//`, atau `..`.
     */
    public static function tautanSah(string $tautan): ?string
    {
        $tautan = ltrim(trim($tautan), '/');

        if ($tautan === '' || strlen($tautan) > self::PANJANG['tautan'] || str_contains($tautan, '..')) {
            return null;
        }

        $pola = '#\Aadmin(/[A-Za-z0-9_~-]+(?:\.[A-Za-z0-9_~-]+)*)*/?(\?[A-Za-z0-9._~=&%+-]*)?(\#[A-Za-z0-9._~-]*)?\z#';

        return preg_match($pola, $tautan) === 1 ? $tautan : null;
    }

    /**
     * Periksa isian formulir. Hasilnya data siap simpan (tanpa `urutan`) dan
     * pesan galat per kotak (kosong bila semua benar).
     *
     * @param array<string, string> $isian judul, keterangan, tanggal, tautan, pemicu, keadaan
     *
     * @return array{0: array{judul: string, keterangan: string, tanggal: string|null, tautan: string|null, pemicu: string|null, keadaan: string}, 1: array<string, string>}
     */
    public static function periksa(array $isian): array
    {
        $galat = [];
        $rapi  = static fn (string $kunci): string => trim((string) preg_replace('/\s+/u', ' ', $isian[$kunci] ?? ''));

        $judul = $rapi('judul');

        if ($judul === '') {
            $galat['judul'] = 'Judul langkah belum diisi. Tulis langkahnya singkat, misalnya "Kirim undangan ke sekolah".';
        } elseif (mb_strlen($judul) > self::PANJANG['judul']) {
            $galat['judul'] = 'Judul terlalu panjang (' . mb_strlen($judul) . ' huruf). Persingkat menjadi paling banyak ' . self::PANJANG['judul'] . ' huruf.';
        }

        $keterangan = $rapi('keterangan');

        if (mb_strlen($keterangan) > self::PANJANG['keterangan']) {
            $galat['keterangan'] = 'Keterangan terlalu panjang (' . mb_strlen($keterangan) . ' huruf). Persingkat menjadi paling banyak ' . self::PANJANG['keterangan'] . ' huruf.';
        }

        $tanggal = trim($isian['tanggal'] ?? '');

        if ($tanggal !== '' && TahapBerikutnya::hari($tanggal) !== $tanggal) {
            $galat['tanggal'] = 'Tanggal tidak terbaca. Pilih tanggal dari kalender, atau kosongkan bila langkah ini tidak bertanggal.';
        }

        $tautanMentah = trim($isian['tautan'] ?? '');
        $tautan       = $tautanMentah === '' ? null : self::tautanSah($tautanMentah);

        if ($tautanMentah !== '' && $tautan === null) {
            $galat['tautan'] = 'Tautan harus halaman panel admin yang diawali admin/, misalnya admin/hasil atau admin/pengaturan/jadwal. Kosongkan bila tidak perlu tautan.';
        }

        $pemicu = trim($isian['pemicu'] ?? '');

        if ($pemicu !== '' && ! isset(TahapBerikutnya::PEMICU[$pemicu])) {
            $galat['pemicu'] = 'Pemicu tidak dikenal. Pilih dari daftar.';
        }

        $keadaan = trim($isian['keadaan'] ?? '');

        if (! isset(TahapBerikutnya::KEADAAN[$keadaan])) {
            $galat['keadaan'] = 'Pilih keadaan langkah: Otomatis, Selesai, atau Belum.';
        }

        return [[
            'judul'      => $judul,
            'keterangan' => $keterangan,
            'tanggal'    => $tanggal === '' ? null : $tanggal,
            'tautan'     => $tautan,
            'pemicu'     => $pemicu === '' ? null : $pemicu,
            'keadaan'    => $keadaan,
        ], $galat];
    }
}
