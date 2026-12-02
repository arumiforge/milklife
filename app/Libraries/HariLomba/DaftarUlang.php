<?php

namespace App\Libraries\HariLomba;

use App\Libraries\DataPendaftaran;
use App\Libraries\Panel\RiwayatAdmin;
use App\Libraries\Pendaftaran\Regu;
use App\Models\NomorLombaModel;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\Exceptions\DatabaseException;
use Throwable;

/**
 * Daftar ulang seperti daftar hadir (F8-03, F12-01; K124, K129, K195): cari
 * pendaftaran dari kode QR bukti atau ID, catat ofisial hadir dan BIB
 * diambil, lalu verifikasi ulang tiap atlet Ikut atau Tidak ikut.
 *
 * - `cari()`: pendaftaran (bentuk `DataPendaftaran::cariId()`), catatan
 *   daftar ulangnya, dan daftar atlet dengan nomor atlet (BIB), nomor lomba,
 *   regu, dan keadaan verifikasi. ID lama yang sudah digabung (K109) memberi
 *   pendaftaran gabungannya.
 * - `ambilBib()` / `batalBib()`: satu baris `daftar_ulang` per pendaftaran.
 * - `tandaiIkut()` / `batalIkut()`: kolom `atlet.ikut`. Ikut juga mengisi
 *   tanda hadir lama (`hadir_pada`, dipakai peringatan batas peserta K176 dan
 *   "Hanya yang sudah hadir" di Seri); Tidak ikut dan batal mengosongkannya.
 *
 * Semua tindakan hanya untuk pendaftaran **Lunas** (K129), hanya mengubah
 * atlet milik pendaftaran itu, dan dicatat di riwayat admin
 * (`RiwayatAdmin`) dalam transaksi yang sama.
 *
 *     $daftarUlang = new DaftarUlang();
 *     $hasil = $daftarUlang->cari('MAC2A0000126');          // null bila tidak ada
 *     $hasil['daftar_ulang'];                               // null atau ['bib_diambil_pada' => '…', 'petugas' => '…', …]
 *     $hasil['atlet'][0]['keadaan'];                        // 'belum', 'ikut', atau 'tidak'
 *     $daftarUlang->ambilBib($id, 'Admin Satu', 'Bu Sari', null);   // 'dicatat', 'sudah', atau 'belum_lunas'
 *     $daftarUlang->tandaiIkut($id, null, true, 'Admin Satu');      // semua yang belum diverifikasi: Ikut
 */
final class DaftarUlang
{
    /**
     * Panjang paling banyak nama pengambil dan catatan.
     */
    public const PANJANG_NAMA    = 100;
    public const PANJANG_CATATAN = 255;

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * @return array{pendaftaran: array<string, mixed>, id: int, daftar_ulang: array<string, mixed>|null, atlet: list<array<string, mixed>>, digabung_dari: string|null}|null
     */
    public function cari(string $idPendaftaran): ?array
    {
        $pendaftaran = (new DataPendaftaran($this->db))->cariId($idPendaftaran);

        if ($pendaftaran === null) {
            return null;
        }

        $baris = $this->db->table('pendaftaran')->select('id')->where('id_pendaftaran', $pendaftaran['id_pendaftaran'])->get()->getRow();
        $id    = (int) ($baris->id ?? 0);

        return [
            'pendaftaran'   => $pendaftaran,
            'id'            => $id,
            'daftar_ulang'  => $this->catatan($id),
            'atlet'         => $this->atlet($id),
            'digabung_dari' => strcasecmp((string) $pendaftaran['id_pendaftaran'], trim($idPendaftaran)) !== 0 ? strtoupper(trim($idPendaftaran)) : null,
        ];
    }

    /**
     * Catatan ofisial hadir dan BIB diambil satu pendaftaran, atau `null`.
     *
     * @return array{bib_diambil_pada: string, petugas: string, nama_pengambil: string|null, catatan: string|null}|null
     */
    public function catatan(int $pendaftaranId): ?array
    {
        $baris = $this->db->table('daftar_ulang')
            ->select('bib_diambil_pada, petugas, nama_pengambil, catatan')
            ->where('pendaftaran_id', $pendaftaranId)
            ->get()->getRowArray();

        return is_array($baris) ? [
            'bib_diambil_pada' => (string) $baris['bib_diambil_pada'],
            'petugas'          => (string) $baris['petugas'],
            'nama_pengambil'   => $baris['nama_pengambil'],
            'catatan'          => $baris['catatan'],
        ] : null;
    }

    /**
     * Atlet satu pendaftaran, urut nomor atlet (BIB; yang belum bernomor di
     * akhir) lalu nama. `nomor_lomba`: daftar teks, nomor beregu ditulis
     * dengan regunya dan "(cadangan)" bila cadangan. `keadaan`: `AtletIkut`.
     *
     * @return list<array{id: int, nama: string, nisn: string, jenis_kelamin: string, kelompok_umur: string, nomor_dada: string|null, hadir_pada: string|null, hadir_oleh: string|null, keadaan: string, ikut_pada: string|null, ikut_oleh: string|null, nomor_lomba: list<string>}>
     */
    public function atlet(int $pendaftaranId): array
    {
        $atlet = $this->db->table('atlet a')
            ->select('a.id, a.nama, a.nisn, a.jenis_kelamin, a.nomor_dada, a.hadir_pada, a.hadir_oleh, a.ikut, a.ikut_pada, a.ikut_oleh, ku.nama AS kelompok_umur')
            ->join('kelompok_umur ku', 'ku.id = a.kelompok_umur_id')
            ->where('a.pendaftaran_id', $pendaftaranId)
            ->orderBy('a.nomor_dada IS NULL', '', false)->orderBy('a.nomor_dada')->orderBy('a.nama')->orderBy('a.id')
            ->get()->getResultArray();

        if ($atlet === []) {
            return [];
        }

        $nomor = [];

        foreach ($this->db->table('atlet_nomor an')
            ->select('an.atlet_id, an.regu, an.peran, nl.nama, nl.kategori, nl.jenis')
            ->join('nomor_lomba nl', 'nl.id = an.nomor_lomba_id')
            ->whereIn('an.atlet_id', array_map(static fn (array $a): int => (int) $a['id'], $atlet))
            ->orderBy('nl.urutan')->orderBy('nl.id')
            ->get()->getResultArray() as $n) {
            $nama = NomorLombaModel::namaLengkap($n);

            if ($n['jenis'] === 'beregu') {
                $nama = Regu::nama($nama, (string) ($n['regu'] ?? 'A')) . ($n['peran'] === Regu::CADANGAN ? ' (cadangan)' : '');
            }

            $nomor[(int) $n['atlet_id']][] = $nama;
        }

        return array_map(static fn (array $a): array => [
            'id'            => (int) $a['id'],
            'nama'          => (string) $a['nama'],
            'nisn'          => (string) $a['nisn'],
            'jenis_kelamin' => (string) $a['jenis_kelamin'],
            'kelompok_umur' => (string) $a['kelompok_umur'],
            'nomor_dada'    => $a['nomor_dada'],
            'hadir_pada'    => $a['hadir_pada'],
            'hadir_oleh'    => $a['hadir_oleh'],
            'keadaan'       => AtletIkut::keadaan($a['ikut']),
            'ikut_pada'     => $a['ikut_pada'],
            'ikut_oleh'     => $a['ikut_oleh'],
            'nomor_lomba'   => $nomor[(int) $a['id']] ?? [],
        ], $atlet);
    }

    /**
     * Catat ofisial hadir dan BIB diambil.
     *
     * @return string `dicatat`, `sudah` (sudah tercatat, tidak diubah), `belum_lunas`, atau `tidak_ada`
     */
    public function ambilBib(int $pendaftaranId, string $petugas, ?string $namaPengambil, ?string $catatan): string
    {
        return $this->transaksi(function () use ($pendaftaranId, $petugas, $namaPengambil, $catatan): string {
            $status = $this->status($pendaftaranId);

            if ($status !== 'lunas') {
                return $status === null ? 'tidak_ada' : 'belum_lunas';
            }

            if ($this->catatan($pendaftaranId) !== null) {
                return 'sudah';
            }

            $sekarang = date('Y-m-d H:i:s');
            $nama     = self::rapikan($namaPengambil, self::PANJANG_NAMA);
            $catatan  = self::rapikan($catatan, self::PANJANG_CATATAN);

            $this->pastikan($this->db->table('daftar_ulang')->insert([
                'pendaftaran_id'   => $pendaftaranId,
                'bib_diambil_pada' => $sekarang,
                'petugas'          => mb_substr(trim($petugas) === '' ? 'Admin' : trim($petugas), 0, self::PANJANG_NAMA),
                'nama_pengambil'   => $nama,
                'catatan'          => $catatan,
                'dibuat_pada'      => $sekarang,
                'diubah_pada'      => $sekarang,
            ]));

            (new RiwayatAdmin($this->db))->catatUntuk($pendaftaranId, RiwayatAdmin::DAFTAR_ULANG, 'Ofisial hadir, BIB diambil.'
                . ($nama !== null ? ' Pengambil: ' . $nama . '.' : '')
                . ($catatan !== null ? ' Catatan: ' . $catatan : ''));

            return 'dicatat';
        });
    }

    /**
     * Batalkan catatan BIB diambil (salah tekan atau salah sekolah).
     */
    public function batalBib(int $pendaftaranId): bool
    {
        return $this->transaksi(function () use ($pendaftaranId): bool {
            $lama = $this->catatan($pendaftaranId);

            if ($lama === null) {
                return false;
            }

            $this->pastikan($this->db->table('daftar_ulang')->where('pendaftaran_id', $pendaftaranId)->delete());
            (new RiwayatAdmin($this->db))->catatUntuk($pendaftaranId, RiwayatAdmin::BATAL_DAFTAR_ULANG, 'Catatan ofisial hadir dan BIB diambil (' . tanggal_id($lama['bib_diambil_pada'], true) . ') dibatalkan.');

            return true;
        });
    }

    /**
     * Tandai atlet pendaftaran ini Ikut (`$ikut` true) atau Tidak ikut.
     * `$atletId` kosong (`null`) berarti semua atlet yang **belum
     * diverifikasi**; atlet yang sudah bertanda lain tidak diubah. Atlet yang
     * sudah bertanda sama dilewati, jadi waktunya tetap.
     *
     * @param list<int>|null $atletId
     *
     * @return int banyak atlet yang tandanya berubah; 0 juga bila pendaftaran belum Lunas
     */
    public function tandaiIkut(int $pendaftaranId, ?array $atletId, bool $ikut, string $oleh): int
    {
        if ($atletId === [] || $this->status($pendaftaranId) !== 'lunas') {
            return 0;
        }

        return $this->transaksi(function () use ($pendaftaranId, $atletId, $ikut, $oleh): int {
            $kueri = $this->db->table('atlet')->select('id, nama, nomor_dada')->where('pendaftaran_id', $pendaftaranId);

            if ($atletId === null) {
                $kueri->where('ikut', null);
            } else {
                $kueri->whereIn('id', $atletId)->groupStart()->where('ikut', null)->orWhere('ikut', $ikut ? 0 : 1)->groupEnd();
            }

            $ubah = $kueri->orderBy('nomor_dada')->orderBy('nama')->get()->getResultArray();

            if ($ubah === []) {
                return 0;
            }

            $sekarang = date('Y-m-d H:i:s');
            $oleh     = mb_substr(trim($oleh) === '' ? 'Admin' : trim($oleh), 0, self::PANJANG_NAMA);
            $id       = array_map(static fn (array $a): int => (int) $a['id'], $ubah);

            $this->pastikan($this->db->table('atlet')->whereIn('id', $id)->update(['ikut' => $ikut ? 1 : 0, 'ikut_pada' => $sekarang, 'ikut_oleh' => $oleh]));

            if ($ikut) {
                // Tanda hadir lama: waktu pertama kali ditandai tetap.
                $this->pastikan($this->db->table('atlet')->whereIn('id', $id)->where('hadir_pada', null)->update(['hadir_pada' => $sekarang, 'hadir_oleh' => $oleh]));
            } else {
                $this->pastikan($this->db->table('atlet')->whereIn('id', $id)->update(['hadir_pada' => null, 'hadir_oleh' => null]));
            }

            (new RiwayatAdmin($this->db))->catatUntuk($pendaftaranId, RiwayatAdmin::VERIFIKASI_ATLET, ($ikut ? 'Ikut' : 'Tidak ikut') . ': ' . self::daftarNama($ubah) . '.');

            return count($ubah);
        });
    }

    /**
     * Batalkan verifikasi satu atlet: kembali belum diverifikasi.
     */
    public function batalIkut(int $pendaftaranId, int $atletId): bool
    {
        return $this->transaksi(function () use ($pendaftaranId, $atletId): bool {
            $atlet = $this->db->table('atlet')->select('id, nama, nomor_dada')
                ->where('pendaftaran_id', $pendaftaranId)->where('id', $atletId)->where('ikut IS NOT NULL', null, false)
                ->get()->getResultArray();

            if ($atlet === []) {
                return false;
            }

            $this->pastikan($this->db->table('atlet')->where('id', $atletId)->update([
                'ikut' => null, 'ikut_pada' => null, 'ikut_oleh' => null, 'hadir_pada' => null, 'hadir_oleh' => null,
            ]));
            (new RiwayatAdmin($this->db))->catatUntuk($pendaftaranId, RiwayatAdmin::VERIFIKASI_ATLET, 'Verifikasi dibatalkan: ' . self::daftarNama($atlet) . '.');

            return true;
        });
    }

    /**
     * Pindahkan catatan daftar ulang saat pendaftaran digabung (K109). Bila
     * tujuan sudah punya catatan, catatan sumber dibuang.
     *
     * @throws DatabaseException Bila gagal ditulis.
     */
    public static function pindahkan(BaseConnection $db, int $dari, int $ke): void
    {
        $ada  = $db->table('daftar_ulang')->where('pendaftaran_id', $ke)->countAllResults() > 0;
        $kerja = $ada
            ? $db->table('daftar_ulang')->where('pendaftaran_id', $dari)->delete()
            : $db->table('daftar_ulang')->where('pendaftaran_id', $dari)->update(['pendaftaran_id' => $ke]);

        if ($kerja === false) {
            throw new DatabaseException('Catatan daftar ulang gagal dipindahkan.');
        }
    }

    /**
     * Teks isian pilihan: spasi dirapikan, dipotong, `null` bila kosong.
     */
    public static function rapikan(mixed $teks, int $panjang): ?string
    {
        if (! is_string($teks)) {
            return null;
        }

        $teks = trim((string) preg_replace('/\s+/u', ' ', $teks));

        return $teks === '' ? null : mb_substr($teks, 0, $panjang);
    }

    /**
     * "Nama Satu (2001), Nama Dua (2002)".
     *
     * @param list<array<string, mixed>> $atlet
     */
    private static function daftarNama(array $atlet): string
    {
        return implode(', ', array_map(static fn (array $a): string => $a['nama'] . ($a['nomor_dada'] !== null ? ' (' . $a['nomor_dada'] . ')' : ''), $atlet));
    }

    private function status(int $pendaftaranId): ?string
    {
        $baris = $this->db->table('pendaftaran')->select('status')->where('id', $pendaftaranId)->get()->getRowArray();

        return is_array($baris) ? (string) $baris['status'] : null;
    }

    private function pastikan(mixed $hasil): void
    {
        if ($hasil === false) {
            $galat = $this->db->error();

            throw new DatabaseException('Daftar ulang gagal disimpan: ' . (string) ($galat['message'] ?? 'tanpa keterangan') . '.');
        }
    }

    /**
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
}
