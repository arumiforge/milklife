<?php

namespace App\Libraries\Panel;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\I18n\Time;
use Throwable;

/**
 * BIB cadangan per kelompok umur (F14-17, K256).
 *
 * Panitia mencetak BIB kosong untuk atlet yang baru datang sesudah BIB
 * dibagikan (atlet pengganti, atlet di pendaftaran yang baru Lunas). Nomornya
 * dipesan di sini supaya BIB cetak cocok dengan data:
 *
 * - `tambah()`: pesan `$jumlah` nomor berikutnya untuk satu KU lewat
 *   `NomorDada::bagikan()`, dengan kunci awalan yang sama seperti Lunas
 *   (`StatusPembayaran::kunciMilik()`): nomor terakhir = yang terbesar dari
 *   `nomor_terakhir` awalan, nomor tertinggi di `atlet`, dan nomor tertinggi
 *   di `bib_cadangan`; lanjut ke awalan berikutnya bila penuh. Lalu
 *   `nomor_terakhir` naik, jadi nomor itu tidak dipakai atlet lain. Awalan
 *   yang tidak cukup = tidak ada yang dipesan.
 * - `lepas()`: lepas cadangan yang **belum dipakai** dari nomor terbesar.
 *   `nomor_terakhir` hanya turun bila nomor yang dilepas memang nomor
 *   terakhir awalannya, jadi nomor atlet yang pernah dibagikan tidak pernah
 *   dipakai ulang (K11).
 * - Pemakaian cadangan oleh atlet: `StatusPembayaran::beriNomorDada()`.
 * - Urutkan ulang (`UrutkanNomorDada`) dan `nomor-dada:reset` mengatur
 *   cadangan sendiri.
 *
 * Semua tindakan dicatat di Riwayat admin (`RiwayatAdmin::BIB_CADANGAN`).
 *
 *     $bib = new BibCadangan();
 *     $bib->tambah($kuId, 5);   // ['berhasil' => true, 'pesan' => '5 BIB cadangan KU 10 dipesan: 2041–2045.', 'nomor' => ['2041', …]]
 *     $bib->lepas($kuId, 2);    // ['berhasil' => true, 'pesan' => '2 BIB cadangan KU 10 dilepas: 2044–2045. …', 'nomor' => ['2045', '2044']]
 *     $bib->ringkasan();        // [['id' => 2, 'nama' => 'KU 10', 'dipesan' => 3, 'dipakai' => 1, 'sisa' => 2, 'bisa_dipesan' => 950], …]
 */
final class BibCadangan
{
    /**
     * Paling banyak nomor sekali pesan atau lepas.
     */
    public const JUMLAH_MAKS = 200;

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Pesan `$jumlah` BIB cadangan untuk satu kelompok umur.
     *
     * @return array{berhasil: bool, pesan: string, nomor: list<string>}
     */
    public function tambah(int $kuId, int $jumlah): array
    {
        $namaKu = $this->namaKu($kuId);

        if ($namaKu === null) {
            return self::gagal('Kelompok umur ini tidak ditemukan. Muat ulang halaman, lalu coba lagi.');
        }

        if ($jumlah < 1 || $jumlah > self::JUMLAH_MAKS) {
            return self::gagal('Isi jumlah BIB cadangan 1 sampai ' . self::JUMLAH_MAKS . '.');
        }

        $this->mulai();

        try {
            [$awalan, $milik] = (new StatusPembayaran($this->db))->kunciMilik([$kuId]);
            $milik            = $milik[$kuId] ?? [];

            if ($milik === []) {
                $this->db->transRollback();

                return self::gagal($namaKu . ' belum punya awalan nomor atlet (BIB). Tambahkan awalan di Pengaturan > Kelompok umur, lalu pesan lagi.');
            }

            $hasil = NomorDada::bagikan($milik, $jumlah);

            if ($hasil === null) {
                $this->db->transRollback();
                $sisa = NomorDada::sisa($milik);

                return self::gagal('Belum ada BIB cadangan yang dipesan karena awalan nomor atlet (BIB) ' . $namaKu
                    . ' (' . implode(', ', array_column($awalan[$kuId], 'awalan')) . ') '
                    . ($sisa === 0 ? 'sudah penuh' : 'hanya cukup untuk ' . $sisa . ' nomor lagi')
                    . '. Tambahkan awalan baru di Pengaturan > Kelompok umur, atau kurangi jumlahnya.');
            }

            $sekarang = self::sekarang();
            $oleh     = mb_substr(RiwayatAdmin::pelakuSesi()['nama'], 0, 100);

            foreach ($hasil['nomor'] as $nomor) {
                $this->pastikan($this->db->table('bib_cadangan')->insert([
                    'kelompok_umur_id' => $kuId,
                    'nomor_dada'       => $nomor,
                    'dibuat_pada'      => $sekarang,
                    'dibuat_oleh'      => $oleh,
                ]));
            }

            foreach ($hasil['nomor_terakhir'] as $kode => $urut) {
                $this->pastikan($this->db->table('awalan_nomor_dada')->where('awalan', (string) $kode)->update([
                    'nomor_terakhir' => $urut,
                    'diubah_pada'    => $sekarang,
                ]));
            }

            $pesan = count($hasil['nomor']) . ' BIB cadangan ' . $namaKu . ' dipesan: ' . self::rentang($hasil['nomor']) . '.';
            (new RiwayatAdmin($this->db))->catat(null, RiwayatAdmin::TANPA_ID, RiwayatAdmin::BIB_CADANGAN, $pesan);

            $this->selesai();

            return ['berhasil' => true, 'pesan' => $pesan, 'nomor' => $hasil['nomor']];
        } catch (Throwable $e) {
            $this->batal();

            throw $e;
        }
    }

    /**
     * Lepas `$jumlah` BIB cadangan yang belum dipakai dari nomor terbesar.
     *
     * @return array{berhasil: bool, pesan: string, nomor: list<string>}
     */
    public function lepas(int $kuId, int $jumlah): array
    {
        $namaKu = $this->namaKu($kuId);

        if ($namaKu === null) {
            return self::gagal('Kelompok umur ini tidak ditemukan. Muat ulang halaman, lalu coba lagi.');
        }

        if ($jumlah < 1 || $jumlah > self::JUMLAH_MAKS) {
            return self::gagal('Isi jumlah BIB cadangan yang dilepas 1 sampai ' . self::JUMLAH_MAKS . '.');
        }

        $this->mulai();

        try {
            // Kunci awalan dulu (urutan kunci sama dengan Lunas dan tambah()).
            $awalan = $this->baca('SELECT id, awalan, nomor_terakhir FROM awalan_nomor_dada WHERE kelompok_umur_id = ? ORDER BY id FOR UPDATE', [$kuId]);
            $bebas  = $this->baca('SELECT id, nomor_dada FROM bib_cadangan WHERE kelompok_umur_id = ? AND dipakai_pada IS NULL ORDER BY id DESC FOR UPDATE', [$kuId]);

            if ($bebas === []) {
                $this->db->transRollback();

                return self::gagal('Tidak ada BIB cadangan ' . $namaKu . ' yang belum dipakai, jadi tidak ada yang bisa dilepas.');
            }

            if ($jumlah > count($bebas)) {
                $this->db->transRollback();

                return self::gagal('Hanya ' . count($bebas) . ' BIB cadangan ' . $namaKu . ' yang belum dipakai. Isi jumlah paling banyak ' . count($bebas) . '.');
            }

            $lepas    = array_slice($bebas, 0, $jumlah);
            $nomor    = array_map(static fn (array $b): string => (string) $b['nomor_dada'], $lepas);
            $sekarang = self::sekarang();

            $this->pastikan($this->db->table('bib_cadangan')->whereIn('id', array_column($lepas, 'id'))->where('dipakai_pada', null)->delete());

            // nomor_terakhir turun hanya selama nomor teratasnya termasuk yang dilepas.
            $dilepas = [];

            foreach ($nomor as $n) {
                $dilepas[$n[0]][(int) substr($n, 1)] = true;
            }

            $turun = [];

            foreach ($awalan as $a) {
                $kode  = (string) $a['awalan'];
                $akhir = (int) $a['nomor_terakhir'];
                $awal  = $akhir;

                while ($akhir > 0 && isset($dilepas[$kode][$akhir])) {
                    $akhir--;
                }

                if ($akhir !== $awal) {
                    $this->pastikan($this->db->table('awalan_nomor_dada')->where('id', $a['id'])->update([
                        'nomor_terakhir' => $akhir,
                        'diubah_pada'    => $sekarang,
                    ]));
                    $turun[] = $akhir === 0 ? 'awalan ' . $kode . ' kembali ke awal' : 'nomor terakhir awalan ' . $kode . ' kembali ke ' . NomorDada::format($kode, $akhir);
                }
            }

            $pesan = count($nomor) . ' BIB cadangan ' . $namaKu . ' dilepas: ' . self::rentang($nomor) . '.'
                . ($turun === [] ? ' Nomor itu tidak dipakai lagi.' : ' ' . ucfirst(implode('; ', $turun)) . '.');
            (new RiwayatAdmin($this->db))->catat(null, RiwayatAdmin::TANPA_ID, RiwayatAdmin::BIB_CADANGAN, $pesan);

            $this->selesai();

            return ['berhasil' => true, 'pesan' => $pesan, 'nomor' => $nomor];
        } catch (Throwable $e) {
            $this->batal();

            throw $e;
        }
    }

    /**
     * Angka per kelompok umur (semua KU, urutan Pengaturan): cadangan
     * dipesan, sudah dipakai, sisa belum dipakai, nomor cadangan berikutnya
     * bila dipesan sekarang, dan banyak nomor yang masih bisa dipesan.
     *
     * @return list<array{id: int, nama: string, awalan: string, dipesan: int, dipakai: int, sisa: int, berikutnya: string|null, bisa_dipesan: int}>
     */
    public function ringkasan(): array
    {
        $hitung = [];

        foreach ($this->baca('SELECT kelompok_umur_id, COUNT(*) AS dipesan, SUM(dipakai_pada IS NOT NULL) AS dipakai FROM bib_cadangan GROUP BY kelompok_umur_id', []) as $b) {
            $hitung[(int) $b['kelompok_umur_id']] = [(int) $b['dipesan'], (int) $b['dipakai']];
        }

        $awalan = [];

        foreach ($this->baca('SELECT kelompok_umur_id, awalan, nomor_terakhir FROM awalan_nomor_dada ORDER BY urutan, id', []) as $a) {
            $awalan[(int) $a['kelompok_umur_id']][] = $a;
        }

        $tertinggi = [];

        foreach ($this->baca("SELECT LEFT(nomor_dada, 1) AS awalan, MAX(nomor_dada) AS tertinggi FROM (SELECT nomor_dada FROM atlet WHERE nomor_dada IS NOT NULL UNION ALL SELECT nomor_dada FROM bib_cadangan) n GROUP BY LEFT(nomor_dada, 1)", []) as $t) {
            $tertinggi[(string) $t['awalan']] = (int) substr((string) $t['tertinggi'], 1);
        }

        $hasil = [];

        foreach ($this->baca('SELECT id, nama FROM kelompok_umur ORDER BY urutan, id', []) as $ku) {
            $id    = (int) $ku['id'];
            $milik = array_map(static fn (array $a): array => [
                'awalan'         => (string) $a['awalan'],
                'nomor_terakhir' => max((int) $a['nomor_terakhir'], $tertinggi[(string) $a['awalan']] ?? 0),
            ], $awalan[$id] ?? []);
            [$dipesan, $dipakai] = $hitung[$id] ?? [0, 0];
            $berikut = $milik === [] ? null : NomorDada::bagikan($milik, 1);

            $hasil[] = [
                'id'           => $id,
                'nama'         => (string) $ku['nama'],
                'awalan'       => implode(', ', array_column($milik, 'awalan')),
                'dipesan'      => $dipesan,
                'dipakai'      => $dipakai,
                'sisa'         => $dipesan - $dipakai,
                'berikutnya'   => $berikut['nomor'][0] ?? null,
                'bisa_dipesan' => NomorDada::sisa($milik),
            ];
        }

        return $hasil;
    }

    /**
     * Daftar nomor ringkas: nomor berurutan dalam satu awalan digabung,
     * misalnya `['2011', '2012', '2013', '2020']` menjadi "2011–2013, 2020".
     *
     * @param list<string> $nomor
     */
    public static function rentang(array $nomor): string
    {
        $nomor = array_values(array_unique($nomor));
        sort($nomor);

        $bagian = [];
        $awal   = null;
        $akhir  = null;

        foreach ($nomor as $n) {
            if ($akhir !== null && $n[0] === $akhir[0] && (int) $n === (int) $akhir + 1) {
                $akhir = $n;

                continue;
            }

            if ($awal !== null) {
                $bagian[] = $awal === $akhir ? $awal : $awal . '–' . $akhir;
            }

            $awal  = $n;
            $akhir = $n;
        }

        if ($awal !== null) {
            $bagian[] = $awal === $akhir ? $awal : $awal . '–' . $akhir;
        }

        return implode(', ', $bagian);
    }

    private function namaKu(int $kuId): ?string
    {
        $baris = $this->baca('SELECT nama FROM kelompok_umur WHERE id = ?', [$kuId]);

        return $baris === [] ? null : (string) $baris[0]['nama'];
    }

    /**
     * @return array{berhasil: false, pesan: string, nomor: list<string>}
     */
    private static function gagal(string $pesan): array
    {
        return ['berhasil' => false, 'pesan' => $pesan, 'nomor' => []];
    }

    private function mulai(): void
    {
        if ($this->db->transDepth === 0) {
            $this->db->resetTransStatus();
        }

        if (! $this->db->transBegin()) {
            throw $this->galat('Transaksi BIB cadangan tidak bisa dimulai');
        }
    }

    private function selesai(): void
    {
        if ($this->db->transStatus() === false) {
            throw $this->galat('Transaksi BIB cadangan gagal');
        }

        $this->db->transCommit();
    }

    private function batal(): void
    {
        if ($this->db->transDepth > 0) {
            $this->db->transRollback();
        }
    }

    /**
     * @param list<int|string> $ikat
     *
     * @return list<array<string, mixed>>
     */
    private function baca(string $sql, array $ikat): array
    {
        $hasil = $this->db->query($sql, $ikat);

        if (! is_object($hasil)) {
            throw $this->galat('Data BIB cadangan gagal dibaca');
        }

        return $hasil->getResultArray();
    }

    private function pastikan(mixed $hasil): void
    {
        if ($hasil === false) {
            throw $this->galat('Data BIB cadangan gagal ditulis');
        }
    }

    private function galat(string $awal): DatabaseException
    {
        $galat = $this->db->error();

        return new DatabaseException($awal . ': ' . (string) ($galat['message'] ?? 'tanpa keterangan') . '.', (int) ($galat['code'] ?? 0));
    }

    private static function sekarang(): string
    {
        return Time::now(config('App')->appTimezone)->format('Y-m-d H:i:s');
    }
}
