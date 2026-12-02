<?php

namespace Tests\Support;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\Fabricator;
use Throwable;

/**
 * Kelas dasar uji yang memakai basis data uji (grup `tests`, MySQL).
 *
 * Setiap uji mulai dari tabel kosong, termasuk tabel `settings` dari
 * `codeigniter4/settings`. Migrasi semua namespace (sama dengan
 * `php spark migrate --all`) hanya dijalankan sekali per proses; sebelum uji
 * berikutnya tabel yang berisi dikosongkan dengan `TRUNCATE`
 * (`kosongkanTabel()`), jauh lebih cepat daripada gulung balik dan migrasi
 * ulang. Bila struktur basis data berubah (uji migrasi, `forge`, tabel
 * dihapus), sidik skema (`sidikSkema()`) berbeda dan uji berikutnya kembali
 * menggulung balik lalu menjalankan semua migrasi.
 *
 * Pemakaian:
 *
 *     final class SekolahModelTest extends UjiBasisData
 *     {
 *         public function testCariNpsn(): void { ... $this->db ... }
 *     }
 *
 * Kelas turunan boleh mengisi `$seed` untuk menjalankan seeder.
 *
 * Pengaturan (`setting()`) dibaca dari tabel `settings` yang kosong di awal
 * setiap uji, tanpa sisa dari uji sebelumnya (`PengaturanBersih`). Untuk
 * mengirim formulir admin, tambahkan `use KirimFormulir;` (sudah termasuk
 * `FeatureTestTrait`).
 *
 * Sesi admin (`UjiHalaman::SESI_ADMIN`) diterima tanpa akun sungguhan lewat
 * tiruan `SesiAdminUji`; uji yang memeriksa sidik kata sandi sungguhan
 * memanggil `pakaiSesiAdminAsli()`.
 */
abstract class UjiBasisData extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use PengaturanBersih;
    use TampilanBersih;
    use GambarCodexKosong;
    use SesiAdminUji;

    /**
     * Grup sambungan di `app/Config/Database.php`.
     *
     * @var string
     */
    protected $DBGroup = 'tests';

    /**
     * Jalankan migrasi sebelum uji.
     *
     * @var bool
     */
    protected $migrate = true;

    /**
     * Ulangi migrasi untuk setiap uji, supaya data antar-uji tidak tercampur.
     *
     * @var bool
     */
    protected $migrateOnce = false;

    /**
     * Gulung balik semua migrasi dulu sebelum menjalankannya lagi.
     *
     * @var bool
     */
    protected $refresh = true;

    /**
     * null = semua namespace (aplikasi dan pustaka), seperti `migrate --all`.
     *
     * @var list<string>|string|null
     */
    protected $namespace;

    /**
     * Sidik skema setelah migrasi penuh terakhir; null = belum ada atau
     * skema bukan hasil migrasi semua namespace.
     */
    private static ?string $sidikSkemaTerakhir = null;

    /**
     * Migrasi penuh hanya bila skema belum siap atau berubah sejak migrasi
     * terakhir; selain itu cukup kosongkan tabel (lihat dokumen kelas).
     *
     * @return void
     */
    protected function setUpMigrate()
    {
        if ($this->migrate === false) {
            return;
        }

        $bisaDipakaiUlang = $this->refresh === true
            && $this->namespace === null
            && self::$sidikSkemaTerakhir !== null
            && self::$sidikSkemaTerakhir === $this->sidikSkema();

        if ($bisaDipakaiUlang) {
            $this->kosongkanTabel();
            Fabricator::resetCounts();

            return;
        }

        if ($this->refresh === true) {
            $this->regressDatabase();
            Fabricator::resetCounts();
        }

        $this->migrateDatabase();
        self::$sidikSkemaTerakhir = $this->namespace === null ? $this->sidikSkema() : null;
    }

    /**
     * Sidik struktur basis data uji: kolom, indeks, dan isi tabel `migrations`.
     */
    private function sidikSkema(): string
    {
        $baris = $this->db->query(
            'SELECT'
            . " (SELECT CONCAT(COUNT(*), ':', COALESCE(SUM(CRC32(CONCAT_WS('|', TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA, ORDINAL_POSITION))), 0))"
            . '  FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()) AS kolom,'
            . " (SELECT CONCAT(COUNT(*), ':', COALESCE(SUM(CRC32(CONCAT_WS('|', TABLE_NAME, INDEX_NAME, COLUMN_NAME, SEQ_IN_INDEX, NON_UNIQUE))), 0))"
            . '  FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE()) AS indeks',
        )->getRowArray();

        try {
            $migrasi = $this->db->query("SELECT CONCAT(COUNT(*), ':', COALESCE(SUM(CRC32(CONCAT_WS('|', version, class, `group`, namespace, batch))), 0)) AS m FROM migrations")->getRowArray();
        } catch (Throwable) {
            $migrasi = ['m' => 'tanpa'];
        }

        return $baris['kolom'] . '/' . $baris['indeks'] . '/' . $migrasi['m'];
    }

    /**
     * Kosongkan tabel yang berisi atau yang nomor otomatisnya sudah maju,
     * sehingga id kembali mulai dari 1 seperti setelah migrasi baru.
     */
    private function kosongkanTabel(): void
    {
        $this->db->query('SET SESSION information_schema_stats_expiry = 0');
        $tabel = $this->db->query(
            "SELECT TABLE_NAME AS nama, AUTO_INCREMENT AS otomatis FROM information_schema.TABLES"
            . " WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE' AND TABLE_NAME <> 'migrations'",
        )->getResultArray();

        if ($tabel === []) {
            return;
        }

        $periksa = [];

        foreach ($tabel as $t) {
            $periksa[] = 'EXISTS(SELECT 1 FROM `' . $t['nama'] . '`) AS `' . $t['nama'] . '`';
        }
        $berisi = $this->db->query('SELECT ' . implode(', ', $periksa))->getRowArray();

        $kosongkan = [];

        foreach ($tabel as $t) {
            if ((int) ($berisi[$t['nama']] ?? 0) === 1 || ($t['otomatis'] !== null && (int) $t['otomatis'] > 1)) {
                $kosongkan[] = $t['nama'];
            }
        }

        if ($kosongkan === []) {
            return;
        }

        $this->db->query('SET FOREIGN_KEY_CHECKS = 0');

        try {
            foreach ($kosongkan as $nama) {
                $this->db->query('TRUNCATE TABLE `' . $nama . '`');
            }
        } finally {
            $this->db->query('SET FOREIGN_KEY_CHECKS = 1');
        }
    }

    /**
     * Seragamkan baris `information_schema.COLUMNS` MySQL 8 dan MariaDB,
     * supaya uji struktur tabel lulus di keduanya:
     *
     * - `tipe`: lebar tampilan bilangan bulat dibuang (`int(10) unsigned` →
     *   `int unsigned`), kecuali `tinyint(1)` tanpa `unsigned`, yang juga
     *   ditulis MySQL 8.
     * - `awal`: MariaDB menulis nilai awal kosong sebagai teks `NULL`, teks
     *   bertanda kutip (`'menunggu'`), dan `current_timestamp()`; diubah
     *   menjadi null, `menunggu`, dan `CURRENT_TIMESTAMP` seperti MySQL 8.
     *
     * @param list<array<string, mixed>> $baris
     *
     * @return list<array<string, mixed>>
     */
    protected static function bakukanKolom(array $baris): array
    {
        foreach ($baris as $i => $b) {
            if (isset($b['tipe'])) {
                $baris[$i]['tipe'] = preg_replace_callback(
                    '/^(tinyint|smallint|mediumint|int|bigint)\((\d+)\)(.*)$/s',
                    static fn (array $m): string => $m[1] === 'tinyint' && $m[2] === '1' && ! str_contains($m[3], 'unsigned') ? $m[0] : $m[1] . $m[3],
                    (string) $b['tipe'],
                );
            }

            if (array_key_exists('awal', $b) && is_string($b['awal'])) {
                $awal = $b['awal'];

                if ($awal === 'NULL') {
                    $awal = null;
                } elseif (preg_match("/^'(.*)'\$/s", $awal, $m) === 1) {
                    $awal = str_replace("''", "'", $m[1]);
                } elseif (strtolower($awal) === 'current_timestamp()') {
                    $awal = 'CURRENT_TIMESTAMP';
                }

                $baris[$i]['awal'] = $awal;
            }
        }

        return $baris;
    }

    /**
     * Tinggalkan status transaksi gagal di koneksi bersama, seperti sisa
     * kegagalan uji lain atau permintaan sebelumnya di proses yang sama:
     * dalam mode ketat CodeIgniter tidak mengembalikannya saat transaksi baru
     * dimulai, sehingga `transStart()`/`transComplete()` ikut membatalkan
     * (#129). Kode yang memakai `transBegin()`/`transCommit()` tetap menyimpan.
     */
    protected function tinggalkanStatusTransaksiGagal(): void
    {
        $this->db->transStart();

        try {
            $this->db->query('SELECT * FROM tabel_yang_tidak_ada');
        } catch (Throwable) {
            // Kueri gagal memang disengaja.
        }

        $this->db->transComplete();
        $this->assertFalse($this->db->transStatus(), 'Prasyarat: status transaksi gagal tertinggal.');
    }
}
