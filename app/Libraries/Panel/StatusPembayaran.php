<?php

namespace App\Libraries\Panel;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\I18n\Time;
use Throwable;

/**
 * Status pembayaran pendaftaran dan pemberian nomor dada (rancangan 6.9;
 * K11, K32, K59; rencana Tahap 6, "Nomor dada").
 *
 * - `tandaiLunas()`: status menjadi Lunas, `waktu_lunas` diisi, dan setiap
 *   atlet yang belum punya nomor dada mendapat nomor. Bila awalan satu
 *   kelompok umur saja tidak cukup, seluruh penandaan dibatalkan: status
 *   tetap Menunggu dan tidak ada nomor yang dibagikan.
 *   Setelah itu pendaftaran Lunas lain dengan NPSN sama digabung menjadi
 *   satu (`GabungPendaftaran`, K109).
 *   Bukti bayar yang belum diperiksa ikut ditandai sudah diperiksa (F8-02).
 * - `kembaliMenunggu()`: status kembali ke Menunggu, `waktu_lunas` dikosongkan.
 *   Nomor dada tidak dihapus; saat ditandai Lunas lagi nomornya tetap.
 *   Ditolak bila pendaftaran sudah dipakai lomba (hasil, heat terkunci, atau
 *   BIB diambil; K396, `PendaftaranDipakaiLomba`).
 * - `beriNomorDada()`: beri nomor kepada atlet satu pendaftaran yang belum
 *   punya, tanpa mengubah status. Dipakai `tandaiLunas()` dan F6-04 (K59:
 *   atlet baru di pendaftaran Lunas yang totalnya tetap). Pendaftaran
 *   susulan (K258) atau `$tanpaCadangan` selalu mendapat nomor baru, tanpa
 *   BIB cadangan.
 *
 * Pendaftaran susulan (F14-18, K258) selalu Lunas: `kembaliMenunggu()`
 * menolaknya, dan penggabungan NPSN sama melewatinya (`GabungPendaftaran`).
 *
 * Nomor dada tidak pernah dihapus atau dipakai ulang: `nomor_terakhir` awalan
 * hanya naik, dan nomor baru selalu di atas nomor tertinggi yang pernah
 * tersimpan dengan awalan yang sama.
 *
 * Kunci: baris `pendaftaran` (pada `tandaiLunas()`), baris `atlet` yang butuh
 * nomor, dan baris `awalan_nomor_dada` kelompok umurnya dikunci dengan
 * `SELECT … FOR UPDATE` dalam satu transaksi, berurutan menurut `id`, jadi
 * dua penandaan bersamaan menunggu giliran dan tidak pernah memberi nomor yang
 * sama. Keunikan `atlet.nomor_dada` juga dijaga basis data.
 *
 * Pemakaian:
 *
 *     $status = new StatusPembayaran();
 *     $hasil  = $status->tandaiLunas($id);
 *     // ['berhasil' => true, 'pesan' => null, 'nomor' => [atlet_id => '2001', …]]
 *     // ['berhasil' => false, 'pesan' => 'Pendaftaran belum ditandai Lunas karena …', 'nomor' => []]
 *
 *     $status->kembaliMenunggu($id);        // ['berhasil' => true, 'pesan' => null]
 *
 * F6-04, di dalam transaksinya sendiri (transaksi bersarang CodeIgniter hanya
 * menambah kedalaman, jadi kunci bertahan sampai transaksi luar selesai):
 *
 *     $db->transBegin();
 *     // … simpan atlet baru …
 *     $nomor = (new StatusPembayaran($db))->beriNomorDada($id);
 *     if ($nomor['penuh'] !== []) {
 *         $db->transRollback();               // tidak ada nomor yang ditulis; batalkan perubahan lain
 *         // tampilkan $nomor['pesan']
 *     }
 *     $db->transCommit();
 *
 * Galat basis data (misalnya menunggu kunci terlalu lama) dilempar setelah
 * transaksi dibatalkan.
 */
final class StatusPembayaran
{
    /**
     * Lama menunggu kunci sekolah (`GET_LOCK`), dalam detik.
     */
    public const TUNGGU_KUNCI = 10;

    /**
     * Pesan bila pendaftaran susulan hendak dikembalikan ke Menunggu (K258).
     */
    public const PESAN_SUSULAN_LUNAS = 'Pendaftaran susulan selalu Lunas karena pembayarannya diurus panitia di luar sistem. Statusnya tidak bisa dikembalikan ke Menunggu.';

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Tandai Lunas dan beri nomor dada kepada atlet yang belum punya. Bila
     * sudah ada pendaftaran Lunas lain dengan NPSN sama, keduanya digabung
     * (`GabungPendaftaran`, K109) dalam transaksi yang sama.
     *
     * @return array{berhasil: bool, pesan: string|null, nomor: array<int, string>, gabung: array<string, mixed>|null}
     *         `nomor`: id atlet => nomor dada yang baru dibagikan.
     *         `gabung`: hasil `GabungPendaftaran::gabungNpsn()`, atau `null` bila tidak ada yang digabung.
     */
    public function tandaiLunas(int $pendaftaranId, bool $massal = false): array
    {
        // Kunci sekolah yang sama dengan wizard dan Ubah, supaya dua pendaftaran
        // ber-NPSN sama yang ditandai Lunas bersamaan tetap tergabung (K109).
        $npsn  = $this->npsn($pendaftaranId);
        $kunci = $npsn !== null ? 'milklife-pendaftaran-' . $npsn : null;

        if ($kunci !== null && $this->db->transDepth === 0) {
            $dapat = $this->db->query('SELECT GET_LOCK(?, ?) AS dapat', [$kunci, self::TUNGGU_KUNCI]);

            if (! is_object($dapat) || (int) ($dapat->getRowArray()['dapat'] ?? 0) !== 1) {
                return ['berhasil' => false, 'pesan' => 'Pendaftaran lain dari sekolah ini sedang disimpan. Tunggu beberapa detik, lalu coba lagi.', 'nomor' => [], 'gabung' => null];
            }
        } else {
            $kunci = null;
        }

        try {
            $hasil = $this->tandaiLunasTerkunci($pendaftaranId, $massal);
        } finally {
            if ($kunci !== null) {
                $this->db->query('SELECT RELEASE_LOCK(?)', [$kunci]);
            }
        }

        if ($hasil['gabung'] !== null && $hasil['gabung']['foto'] !== [] && $this->db->transDepth === 0) {
            (new GabungPendaftaran($this->db))->hapusFoto($hasil['gabung']['foto']);
        }

        return $hasil;
    }

    /**
     * @return array{berhasil: bool, pesan: string|null, nomor: array<int, string>, gabung: array<string, mixed>|null}
     */
    private function tandaiLunasTerkunci(int $pendaftaranId, bool $massal): array
    {
        $this->mulai();

        try {
            $baris = $this->kunciPendaftaran($pendaftaranId);

            if ($baris === null) {
                $this->db->transRollback();

                return ['berhasil' => false, 'pesan' => 'Pendaftaran ini tidak ditemukan. Mungkin sudah dihapus.', 'nomor' => [], 'gabung' => null];
            }

            if ($baris['status'] === 'lunas') {
                $this->db->transRollback();

                return ['berhasil' => false, 'pesan' => 'Pendaftaran ini sudah Lunas.', 'nomor' => [], 'gabung' => null];
            }

            $nomor = $this->beriNomorDada($pendaftaranId);

            if ($nomor['penuh'] !== []) {
                $this->db->transRollback();

                return ['berhasil' => false, 'pesan' => $nomor['pesan'], 'nomor' => [], 'gabung' => null];
            }

            $sekarang = self::sekarang();
            $this->pastikan($this->db->table('pendaftaran')->where('id', $pendaftaranId)->update([
                'status'      => 'lunas',
                'waktu_lunas' => $sekarang,
                'diubah_pada' => $sekarang,
            ]));

            // F8-02: bukti bayar yang belum diperiksa dianggap sudah diperiksa saat Lunas.
            $diperiksa = (new BuktiDiperiksa($this->db))->tandai($pendaftaranId);

            // F8-01: dicatat sebelum digabung, supaya catatannya ikut pindah ke pendaftaran tujuan.
            $nomorBaru = array_values($nomor['nomor']);
            sort($nomorBaru);
            (new RiwayatAdmin($this->db))->catat($pendaftaranId, (string) $baris['id_pendaftaran'], RiwayatAdmin::LUNAS, 'Ditandai Lunas' . ($massal ? ' (tindakan massal)' : '') . '. '
                . ($nomorBaru === [] ? 'Tidak ada nomor atlet (BIB) baru.' : count($nomorBaru) . ' atlet mendapat nomor atlet (BIB) baru: ' . implode(', ', $nomorBaru) . '.')
                . self::kalimatCadangan($nomor)
                . ($diperiksa > 0 ? ' ' . $diperiksa . ' bukti bayar baru ditandai sudah diperiksa.' : ''));

            // K109: pendaftaran Lunas lain dengan NPSN sama digabung menjadi satu.
            $gabung = (new GabungPendaftaran($this->db))->gabungNpsn($baris['npsn'] ?? null);

            $this->selesai();

            return ['berhasil' => true, 'pesan' => null, 'nomor' => $nomor['nomor'], 'gabung' => $gabung];
        } catch (Throwable $e) {
            $this->batal();

            throw $e;
        }
    }

    /**
     * Kembalikan status ke Menunggu Konfirmasi Pembayaran. Nomor dada tetap.
     * Ditolak bila pendaftaran sudah dipakai lomba (K396 butir 1,
     * `PendaftaranDipakaiLomba`); `dipakai` berisi alasan dan jumlahnya.
     *
     * @return array{berhasil: bool, pesan: string|null, dipakai?: array{atlet_hasil: int, regu_hasil: int, atlet_heat: int, regu_heat: int, bib_diambil: bool}}
     */
    public function kembaliMenunggu(int $pendaftaranId, bool $massal = false): array
    {
        $this->mulai();

        try {
            $baris = $this->kunciPendaftaran($pendaftaranId);

            if ($baris === null) {
                $this->db->transRollback();

                return ['berhasil' => false, 'pesan' => 'Pendaftaran ini tidak ditemukan. Mungkin sudah dihapus.'];
            }

            if ($baris['status'] !== 'lunas') {
                $this->db->transRollback();

                return ['berhasil' => false, 'pesan' => 'Pendaftaran ini memang masih Menunggu Konfirmasi Pembayaran.'];
            }

            // K258: pendaftaran susulan tanpa tagihan, jadi tidak pernah menunggu pembayaran.
            if (self::susulan($baris)) {
                $this->db->transRollback();

                return ['berhasil' => false, 'pesan' => self::PESAN_SUSULAN_LUNAS];
            }

            // K396 butir 1: pendaftaran yang sudah dipakai lomba tetap Lunas.
            $dipakai = (new PendaftaranDipakaiLomba($this->db))->periksa($pendaftaranId);

            if (PendaftaranDipakaiLomba::dipakai($dipakai)) {
                $this->db->transRollback();

                return ['berhasil' => false, 'pesan' => PendaftaranDipakaiLomba::pesan($dipakai, PendaftaranDipakaiLomba::MENUNGGU), 'dipakai' => $dipakai];
            }

            $this->pastikan($this->db->table('pendaftaran')->where('id', $pendaftaranId)->update([
                'status'      => 'menunggu',
                'waktu_lunas' => null,
                'diubah_pada' => self::sekarang(),
            ]));

            (new RiwayatAdmin($this->db))->catat($pendaftaranId, (string) $baris['id_pendaftaran'], RiwayatAdmin::MENUNGGU, 'Status kembali dari Lunas ke Menunggu'
                . ($massal ? ' (tindakan massal)' : '') . '. Nomor atlet (BIB) tetap.');

            $this->selesai();

            return ['berhasil' => true, 'pesan' => null];
        } catch (Throwable $e) {
            $this->batal();

            throw $e;
        }
    }

    /**
     * Beri nomor dada kepada atlet satu pendaftaran yang belum punya, menurut
     * urutan simpan (`atlet.id`), dari awalan kelompok umur masing-masing.
     * Status pendaftaran tidak diubah.
     *
     * BIB cadangan kelompok umur itu yang belum dipakai (K256, `BibCadangan`)
     * diambil lebih dulu menurut urutan pesannya (nomor terkecil dulu) dan
     * ditandai dipakai; bila cadangan habis, atlet berikutnya mendapat nomor
     * baru setelah nomor terakhir. Bila transaksinya dibatalkan (misalnya
     * awalan KU lain penuh), cadangan itu tetap belum dipakai.
     *
     * Tanpa cadangan (`$tanpaCadangan`, atau pendaftaran susulan K258): BIB
     * cadangan tidak diambil dan tidak berubah; semua atlet mendapat nomor
     * baru setelah nomor terakhir KU-nya (terbesar dari `nomor_terakhir`
     * awalan, `atlet`, `bib_cadangan`, dan `bib_khusus`, lihat `kunciMilik()`).
     *
     * Bila ada kelompok umur yang awalannya tidak cukup, tidak ada nomor yang
     * ditulis; `penuh` menyebut kelompok umurnya dan `pesan` kalimat untuk
     * admin. Pemanggil yang punya transaksi sendiri membatalkannya.
     *
     * @return array{nomor: array<int, string>, cadangan: list<int>, penuh: list<string>, pesan: string|null}
     *         `nomor`: id atlet => nomor dada baru. `cadangan`: id atlet yang nomornya dari BIB cadangan.
     */
    public function beriNomorDada(int $pendaftaranId, bool $tanpaCadangan = false): array
    {
        $this->mulai();

        try {
            $tanpaCadangan = $tanpaCadangan || self::susulan($this->baca('SELECT susulan FROM pendaftaran WHERE id = ?', [$pendaftaranId])[0] ?? []);

            $atlet = $this->baca(
                'SELECT id, kelompok_umur_id FROM atlet WHERE pendaftaran_id = ? AND nomor_dada IS NULL ORDER BY id FOR UPDATE',
                [$pendaftaranId],
            );

            if ($atlet === []) {
                $this->selesai();

                return ['nomor' => [], 'cadangan' => [], 'penuh' => [], 'pesan' => null];
            }

            $perKu = [];

            foreach ($atlet as $baris) {
                $perKu[(int) $baris['kelompok_umur_id']][] = (int) $baris['id'];
            }

            [$awalan, $milikKu] = $this->kunciMilik(array_keys($perKu));

            // K256: BIB cadangan KU ini yang belum dipakai diambil lebih dulu,
            // urut pesan (nomor terkecil dulu); sisanya nomor baru seperti biasa.
            // K258: pendaftaran susulan selalu nomor baru, cadangan tidak disentuh.
            $cadangan = $tanpaCadangan ? [] : $this->kunciCadangan(array_keys($perKu));

            $nomor    = [];
            $dariCad  = [];
            $terakhir = [];
            $penuh    = [];

            foreach ($perKu as $kuId => $daftarAtlet) {
                $pakai = array_slice($cadangan[$kuId] ?? [], 0, count($daftarAtlet));

                foreach ($pakai as $i => $c) {
                    $nomor[$daftarAtlet[$i]]   = (string) $c['nomor_dada'];
                    $dariCad[$daftarAtlet[$i]] = (int) $c['id'];
                }

                $sisaAtlet = array_slice($daftarAtlet, count($pakai));
                $hasil     = NomorDada::bagikan($milikKu[$kuId] ?? [], count($sisaAtlet));

                if ($hasil === null) {
                    $penuh[$kuId] = $awalan[$kuId] ?? [];

                    continue;
                }

                foreach ($sisaAtlet as $i => $atletId) {
                    $nomor[$atletId] = $hasil['nomor'][$i];
                }

                $terakhir += $hasil['nomor_terakhir'];
            }

            if ($penuh !== []) {
                $this->db->transRollback();

                $nama = $this->namaKelompokUmur(array_keys($penuh));

                return [
                    'nomor'    => [],
                    'cadangan' => [],
                    'penuh'    => array_values($nama),
                    'pesan'    => self::pesanPenuh($penuh, $nama),
                ];
            }

            $sekarang = self::sekarang();

            foreach ($nomor as $atletId => $nomorDada) {
                $this->pastikan($this->db->table('atlet')->where('id', $atletId)->where('nomor_dada', null)->update([
                    'nomor_dada'  => $nomorDada,
                    'diubah_pada' => $sekarang,
                ]));
            }

            foreach ($dariCad as $atletId => $cadanganId) {
                $this->pastikan($this->db->table('bib_cadangan')->where('id', $cadanganId)->where('dipakai_pada', null)->update([
                    'atlet_id'     => $atletId,
                    'dipakai_pada' => $sekarang,
                ]));
            }

            foreach ($terakhir as $kode => $urut) {
                $this->pastikan($this->db->table('awalan_nomor_dada')->where('awalan', (string) $kode)->update([
                    'nomor_terakhir' => $urut,
                    'diubah_pada'    => $sekarang,
                ]));
            }

            $this->selesai();

            ksort($nomor);
            $dariCadangan = array_keys($dariCad);
            sort($dariCadangan);

            return ['nomor' => $nomor, 'cadangan' => $dariCadangan, 'penuh' => [], 'pesan' => null];
        } catch (Throwable $e) {
            $this->batal();

            throw $e;
        }
    }

    /**
     * Apakah baris pendaftaran (berkolom `susulan`) adalah pendaftaran susulan (K258).
     *
     * @param array<string, mixed> $baris
     */
    public static function susulan(array $baris): bool
    {
        return (int) ($baris['susulan'] ?? 0) === 1;
    }

    /**
     * Keterangan riwayat untuk nomor yang berasal dari BIB cadangan (K256),
     * misalnya " Nomor 2011, 2012 dari BIB cadangan.", atau kosong.
     *
     * @param array{nomor: array<int, string>, cadangan?: list<int>} $hasil hasil `beriNomorDada()`
     */
    public static function kalimatCadangan(array $hasil): string
    {
        $nomor = array_map(static fn (int $id): string => $hasil['nomor'][$id] ?? '', $hasil['cadangan'] ?? []);
        $nomor = array_values(array_filter($nomor, static fn (string $n): bool => $n !== ''));
        sort($nomor);

        return $nomor === [] ? '' : ' Nomor ' . implode(', ', $nomor) . ' dari BIB cadangan.';
    }

    /**
     * Kalimat untuk admin bila awalan tidak cukup. Menyebut kelompok umur
     * yang perlu ditambah awalannya dan tempat menambahkannya.
     *
     * @param array<int, list<array<string, mixed>>> $penuh id kelompok umur => awalannya
     * @param array<int, string>                     $nama  id kelompok umur => nama
     */
    public static function pesanPenuh(array $penuh, array $nama): string
    {
        $bagian = [];

        foreach ($penuh as $kuId => $awalan) {
            $namaKu   = $nama[$kuId] ?? 'kelompok umur ini';
            $bagian[] = $awalan === []
                ? $namaKu . ' belum punya awalan nomor atlet (BIB)'
                : 'awalan nomor atlet (BIB) ' . $namaKu . ' (' . implode(', ', array_column($awalan, 'awalan')) . ') sudah penuh';
        }

        $semuaNama = array_map(static fn (int $kuId): string => $nama[$kuId] ?? 'kelompok umur ini', array_keys($penuh));

        return 'Pendaftaran belum ditandai Lunas dan belum ada nomor atlet (BIB) yang dibuat karena ' . self::gabung($bagian) . '. '
            . 'Tambahkan awalan baru untuk ' . self::gabung($semuaNama) . ' di Pengaturan > Kelompok umur, lalu tandai Lunas lagi.';
    }

    /**
     * @return array<string, mixed>|null
     */
    private function kunciPendaftaran(int $pendaftaranId): ?array
    {
        return $this->baca('SELECT id, id_pendaftaran, status, npsn, susulan FROM pendaftaran WHERE id = ? FOR UPDATE', [$pendaftaranId])[0] ?? null;
    }

    /**
     * NPSN pendaftaran (tanpa kunci), atau `null` bila kosong atau tidak ditemukan.
     */
    private function npsn(int $pendaftaranId): ?string
    {
        $npsn = trim((string) ($this->baca('SELECT npsn FROM pendaftaran WHERE id = ?', [$pendaftaranId])[0]['npsn'] ?? ''));

        return $npsn === '' ? null : $npsn;
    }

    /**
     * Kunci awalan kelompok umur ini (berurutan menurut `id` supaya dua
     * transaksi tidak saling menunggu), lalu kelompokkan menurut `urutan`.
     *
     * @param list<int> $kelompokUmurId
     *
     * @return array<int, list<array<string, mixed>>> id kelompok umur => awalan berurutan
     */
    private function kunciAwalan(array $kelompokUmurId): array
    {
        $tanda = implode(', ', array_fill(0, count($kelompokUmurId), '?'));
        $baris = $this->baca(
            "SELECT id, kelompok_umur_id, awalan, urutan, nomor_terakhir FROM awalan_nomor_dada WHERE kelompok_umur_id IN ({$tanda}) ORDER BY id FOR UPDATE",
            $kelompokUmurId,
        );

        usort($baris, static fn (array $a, array $b): int => [(int) $a['urutan'], (int) $a['id']] <=> [(int) $b['urutan'], (int) $b['id']]);

        $hasil = [];

        foreach ($baris as $satu) {
            $hasil[(int) $satu['kelompok_umur_id']][] = $satu;
        }

        return $hasil;
    }

    /**
     * Kunci awalan kelompok umur ini (`kunciAwalan()`), lalu susun awalan
     * yang siap dibagikan `NomorDada::bagikan()`: `nomor_terakhir` = yang
     * terbesar dari `nomor_terakhir` awalan dan nomor tertinggi di `atlet`,
     * `bib_cadangan`, dan `bib_khusus`. Dipakai juga `BibCadangan::tambah()`
     * dan `BibKhusus` (K268) di dalam transaksinya, jadi pemesanan cadangan,
     * BIB khusus, dan Lunas menunggu kunci yang sama.
     *
     * @param list<int> $kelompokUmurId
     *
     * @return array{0: array<int, list<array<string, mixed>>>, 1: array<int, list<array{awalan: string, nomor_terakhir: int}>>}
     *         [baris awalan terkunci per KU, awalan siap dibagikan per KU]
     */
    public function kunciMilik(array $kelompokUmurId): array
    {
        $awalan    = $this->kunciAwalan($kelompokUmurId);
        $tertinggi = $this->urutTertinggi(array_merge([], ...array_values(array_map(
            static fn (array $daftar): array => array_column($daftar, 'awalan'),
            $awalan,
        ))));

        $milik = [];

        foreach ($awalan as $kuId => $daftar) {
            $milik[$kuId] = array_map(static fn (array $a): array => [
                'awalan'         => (string) $a['awalan'],
                'nomor_terakhir' => max((int) $a['nomor_terakhir'], $tertinggi[(string) $a['awalan']] ?? 0),
            ], $daftar);
        }

        return [$awalan, $milik];
    }

    /**
     * BIB cadangan yang belum dipakai per kelompok umur, dikunci `FOR UPDATE`
     * dan urut pesan (`id`, sama dengan urutan nomornya).
     *
     * @param list<int> $kelompokUmurId
     *
     * @return array<int, list<array{id: int|string, nomor_dada: string}>>
     */
    private function kunciCadangan(array $kelompokUmurId): array
    {
        $tanda = implode(', ', array_fill(0, count($kelompokUmurId), '?'));
        $hasil = [];

        foreach ($this->baca(
            "SELECT id, kelompok_umur_id, nomor_dada FROM bib_cadangan WHERE kelompok_umur_id IN ({$tanda}) AND dipakai_pada IS NULL ORDER BY id FOR UPDATE",
            $kelompokUmurId,
        ) as $baris) {
            $hasil[(int) $baris['kelompok_umur_id']][] = ['id' => $baris['id'], 'nomor_dada' => (string) $baris['nomor_dada']];
        }

        return $hasil;
    }

    /**
     * Urut tertinggi yang sudah tersimpan di `atlet.nomor_dada`,
     * `bib_cadangan.nomor_dada`, dan `bib_khusus.nomor_dada` (K268) per
     * awalan. Pengaman bila `nomor_terakhir` tertinggal dari data yang ada,
     * supaya nomor tidak pernah dipakai dua kali.
     *
     * @param list<int|string> $awalan
     *
     * @return array<string, int>
     */
    private function urutTertinggi(array $awalan): array
    {
        $hasil = [];

        foreach (array_unique(array_map('strval', $awalan)) as $kode) {
            foreach (['atlet', 'bib_cadangan', 'bib_khusus'] as $tabel) {
                $baris = $this->baca("SELECT MAX(nomor_dada) AS tertinggi FROM {$tabel} WHERE nomor_dada LIKE ?", [$kode . '___']);

                $tertinggi = (string) ($baris[0]['tertinggi'] ?? '');

                if (preg_match('/^\d{4}$/D', $tertinggi) === 1) {
                    $hasil[$kode] = max($hasil[$kode] ?? 0, (int) substr($tertinggi, 1));
                }
            }
        }

        return $hasil;
    }

    /**
     * @param list<int> $kelompokUmurId
     *
     * @return array<int, string>
     */
    private function namaKelompokUmur(array $kelompokUmurId): array
    {
        $nama = [];

        $tanda = implode(', ', array_fill(0, count($kelompokUmurId), '?'));

        foreach ($this->baca("SELECT id, nama FROM kelompok_umur WHERE id IN ({$tanda})", $kelompokUmurId) as $baris) {
            $nama[(int) $baris['id']] = (string) $baris['nama'];
        }

        $hasil = [];

        foreach ($kelompokUmurId as $id) {
            $hasil[$id] = $nama[$id] ?? 'kelompok umur ini';
        }

        return $hasil;
    }

    /**
     * Gabung daftar menjadi kalimat: "A", "A dan B", "A, B, dan C".
     *
     * @param list<string> $daftar
     */
    private static function gabung(array $daftar): string
    {
        $daftar = array_values(array_unique($daftar));

        if (count($daftar) <= 2) {
            return implode(' dan ', $daftar);
        }

        $akhir = array_pop($daftar);

        return implode(', ', $daftar) . ', dan ' . $akhir;
    }

    private function mulai(): void
    {
        if ($this->db->transDepth === 0) {
            // Penanda gagal transaksi CodeIgniter melekat dari kegagalan sebelumnya.
            $this->db->resetTransStatus();
        }

        if (! $this->db->transBegin()) {
            throw $this->galat('Transaksi status pembayaran tidak bisa dimulai');
        }
    }

    private function selesai(): void
    {
        if ($this->db->transStatus() === false) {
            throw $this->galat('Transaksi status pembayaran gagal');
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
     * Jalankan kueri baca. Di dalam transaksi, CodeIgniter mengembalikan
     * `false` alih-alih melempar galat (misalnya menunggu kunci terlalu lama);
     * di sini selalu menjadi `DatabaseException`.
     *
     * @param list<int|string> $ikat
     *
     * @return list<array<string, mixed>>
     */
    private function baca(string $sql, array $ikat): array
    {
        $hasil = $this->db->query($sql, $ikat);

        if (! is_object($hasil)) {
            throw $this->galat('Data status pembayaran gagal dibaca');
        }

        return $hasil->getResultArray();
    }

    private function pastikan(mixed $hasil): void
    {
        if ($hasil === false) {
            throw $this->galat('Data status pembayaran gagal ditulis');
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
