<?php

namespace App\Libraries\HariLomba;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\BaseConnection;

/**
 * Verifikasi ulang peserta saat daftar ulang (F12-01, K195): atlet Ikut,
 * Tidak ikut, atau belum diverifikasi (`atlet.ikut` 1, 0, kosong).
 *
 * Satu penyaring bersama untuk semua daftar yang dipakai di lapangan
 * (pembagian heat `Hasil\SeriLintasan`, daftar peserta `DaftarPeserta`):
 * atlet **Tidak ikut keluar**, yang belum diverifikasi tetap ikut. Datanya
 * tidak dihapus.
 *
 *     AtletIkut::saring($db->table('atlet a')->...);    // tambah syarat pada alias `a`
 *     AtletIkut::syarat('a');                           // '(a.ikut IS NULL OR a.ikut <> 0)'
 *     AtletIkut::kunciTidakIkut($db, $nomor);           // ['a:12' => true, 'r:3:A' => true]
 *     AtletIkut::keadaan('0');                          // 'tidak'
 *
 * Regu beregu keluar bila **semua** anggotanya Tidak ikut; regu yang masih
 * punya anggota Ikut atau belum diverifikasi tetap ikut (sejalan dengan
 * "regu hadir bila ada anggotanya yang hadir" di `SeriLintasan`).
 */
final class AtletIkut
{
    public const IKUT       = 'ikut';
    public const TIDAK_IKUT = 'tidak';
    public const BELUM      = 'belum';

    /**
     * Label keadaan untuk tampilan dan ekspor.
     *
     * @var array<string, string>
     */
    public const LABEL = [
        self::IKUT       => 'Ikut',
        self::TIDAK_IKUT => 'Tidak ikut',
        self::BELUM      => 'Belum diverifikasi',
    ];

    /**
     * Syarat SQL "bukan Tidak ikut" untuk alias tabel atlet `$alias`.
     */
    public static function syarat(string $alias = 'a'): string
    {
        $kolom = preg_replace('/[^A-Za-z0-9_]/', '', $alias) . '.ikut';

        return "({$kolom} IS NULL OR {$kolom} <> 0)";
    }

    /**
     * Tambah syarat "bukan Tidak ikut" pada kueri yang memuat tabel atlet beralias `$alias`.
     */
    public static function saring(BaseBuilder $kueri, string $alias = 'a'): BaseBuilder
    {
        return $kueri->where(self::syarat($alias), null, false);
    }

    /**
     * Kunci peserta satu nomor lomba yang Tidak ikut, dalam bentuk kunci
     * `HasilLomba::calon()`: `a:<id atlet>` untuk individu, `r:<id
     * pendaftaran>:<regu>` untuk regu yang semua anggotanya Tidak ikut.
     *
     * @param array{id: int|string, jenis: string} $nomor
     *
     * @return array<string, true>
     */
    public static function kunciTidakIkut(BaseConnection $db, array $nomor): array
    {
        $kueri = $db->table('atlet_nomor an')
            ->join('atlet a', 'a.id = an.atlet_id')
            ->where('an.nomor_lomba_id', (int) $nomor['id']);
        $kunci = [];

        if ($nomor['jenis'] === 'beregu') {
            $baris = $kueri->select('a.pendaftaran_id, an.regu')
                ->where('an.regu IS NOT NULL', null, false)
                ->groupBy('a.pendaftaran_id, an.regu')
                ->having('SUM(' . self::syarat('a') . ') = 0', null, false)
                ->get()->getResultArray();

            foreach ($baris as $r) {
                $kunci['r:' . $r['pendaftaran_id'] . ':' . $r['regu']] = true;
            }

            return $kunci;
        }

        foreach ($kueri->select('a.id')->where('a.ikut', 0)->get()->getResultArray() as $a) {
            $kunci['a:' . $a['id']] = true;
        }

        return $kunci;
    }

    /**
     * Keadaan dari nilai kolom `atlet.ikut`.
     */
    public static function keadaan(mixed $ikut): string
    {
        if ($ikut === null || $ikut === '') {
            return self::BELUM;
        }

        return (int) $ikut === 1 ? self::IKUT : self::TIDAK_IKUT;
    }
}
