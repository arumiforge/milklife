<?php

namespace App\Libraries\Hasil;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;

/**
 * Sesi lomba bebas per hari, bernomor berurutan lintas hari (F13-04, K219;
 * menggantikan dua sesi tetap untuk semua hari dari F12-11, K209).
 *
 * - Tabel `sesi_lomba`: tanggal, keterangan bebas (misalnya Pagi, Sore), dan
 *   jam mulai. Tiap hari boleh punya sesi berapa saja.
 * - Nomor sesi tidak disimpan: Sesi 1, 2, 3 … diberi menurut tanggal lalu
 *   jam mulai, berlanjut dari hari pertama sampai hari terakhir
 *   (`beriNomor()`).
 * - Baris jadwal (babak, komponen Trilomba, UPP, ISHOMA) masuk sesi menurut
 *   jamnya: sesi terakhir hari itu yang mulai pada atau sebelum jam baris.
 *   Baris yang lebih awal dari sesi pertama ikut sesi pertama. ISHOMA tanpa
 *   jam tampil di akhir sesi pertama hari itu (di gambar panitia ISOMA ada di
 *   antara sesi pagi dan sore). Baris lain tanpa jam masuk "Jam menyusul".
 * - Hari tanpa sesi tetap tampil, tanpa judul sesi.
 *
 * Dipakai halaman publik `jadwal`, PDF jadwal, Excel jadwal, dan halaman admin
 * Jadwal pertandingan. Videotron (K173) tetap memakai bagian hari Pagi,
 * Siang, dan Sore dari jam mulai babak (`TampilanVideotron::bagianHari()`).
 *
 *     $sesi = new SesiLomba();
 *     $sesi->perHari();      // ['2026-12-09' => [['id' => 1, 'tanggal' => …, 'keterangan' => 'Pagi', 'jam' => '07:00', 'nomor' => 1], …], …]
 *     SesiLomba::kelompokkan($baris, $sesi->perHari()['2026-12-09'] ?? []);
 *     // [['jenis' => 'sesi', 'kunci' => 'sesi-1', 'nomor' => 1, 'nama' => 'Sesi 1', 'keterangan' => 'Pagi', 'jam' => '07:00', 'baris' => […]], …]
 */
final class SesiLomba
{
    public const KETERANGAN_MAKSIMAL = 30;

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Semua sesi bernomor, urut tanggal lalu jam mulai.
     *
     * @return list<array{id: int, tanggal: string, keterangan: string, jam: string, nomor: int}>
     */
    public function semua(): array
    {
        return self::beriNomor(array_map(static fn (array $s): array => [
            'id'         => (int) $s['id'],
            'tanggal'    => (string) $s['tanggal'],
            'keterangan' => (string) $s['keterangan'],
            'jam'        => substr((string) $s['jam_mulai'], 0, 5),
        ], $this->db->table('sesi_lomba')->orderBy('tanggal')->orderBy('jam_mulai')->orderBy('id')->get()->getResultArray()));
    }

    /**
     * Sesi per tanggal, urut jam mulai.
     *
     * @return array<string, list<array{id: int, tanggal: string, keterangan: string, jam: string, nomor: int}>>
     */
    public function perHari(): array
    {
        $hari = [];

        foreach ($this->semua() as $s) {
            $hari[$s['tanggal']][] = $s;
        }

        return $hari;
    }

    /**
     * Nomor sesi berurutan lintas hari (murni): urut tanggal, jam mulai, lalu
     * urutan semula; nomor 1 sampai jumlah sesi.
     *
     * @param list<array{tanggal: string, jam: string}> $sesi
     *
     * @return list<array<string, mixed>> sesi yang sama ditambah `nomor`, urut
     */
    public static function beriNomor(array $sesi): array
    {
        $urut = array_values($sesi);

        uksort($urut, static fn (int $a, int $b): int => [$urut[$a]['tanggal'], $urut[$a]['jam'], $a] <=> [$urut[$b]['tanggal'], $urut[$b]['jam'], $b]);

        $nomor = 0;
        $hasil = [];

        foreach ($urut as $s) {
            $hasil[] = $s + ['nomor' => ++$nomor];
        }

        return $hasil;
    }

    /**
     * "Sesi 3".
     *
     * @param array{nomor: int} $sesi
     */
    public static function nama(array $sesi): string
    {
        return 'Sesi ' . $sesi['nomor'];
    }

    /**
     * Periksa isian satu sesi (murni). Tanggal `Y-m-d` atau `09/12/2026`,
     * harus salah satu hari lomba bila `$hariLomba` tidak kosong; jam 24 jam
     * wajib; keterangan boleh kosong.
     *
     * @param array<string, mixed> $isian     ['tanggal' => …, 'keterangan' => …, 'jam_mulai' => …]
     * @param list<string>         $hariLomba 'Y-m-d' (`JadwalPertandingan::hariLomba()`)
     *
     * @return array{data: array{tanggal: string|null, keterangan: string, jam_mulai: string|null}, galat: array<string, string>}
     */
    public static function periksa(array $isian, array $hariLomba = []): array
    {
        $teks  = static fn (string $kunci): string => is_string($isian[$kunci] ?? null) ? trim((string) preg_replace('/\s+/u', ' ', $isian[$kunci])) : '';
        $galat = [];
        $data  = ['tanggal' => null, 'keterangan' => $teks('keterangan'), 'jam_mulai' => null];

        $tanggal = JadwalPertandingan::periksaTanggal($teks('tanggal'), $hariLomba, true);
        $data['tanggal'] = $tanggal['tanggal'];

        if ($tanggal['galat'] !== null) {
            $galat['tanggal'] = $tanggal['galat'];
        }

        $jam = $teks('jam_mulai');

        if ($jam === '') {
            $galat['jam_mulai'] = 'Jam mulai sesi belum diisi. Tulis jamnya, misalnya 07.00.';
        } elseif (($urai = urai_jam($jam)) === null) {
            $galat['jam_mulai'] = pesan_jam_salah('Jam mulai sesi', $jam);
        } else {
            $data['jam_mulai'] = $urai . ':00';
        }

        if (mb_strlen($data['keterangan']) > self::KETERANGAN_MAKSIMAL) {
            $galat['keterangan'] = 'Keterangan terlalu panjang. Persingkat menjadi paling banyak ' . self::KETERANGAN_MAKSIMAL . ' huruf, misalnya Pagi.';
        }

        return ['data' => $data, 'galat' => $galat];
    }

    /**
     * Tambah (`$id` null) atau ubah satu sesi. Dua sesi di hari yang sama
     * tidak boleh mulai di jam yang sama. Hari baru atau yang diubah harus
     * salah satu `$hariLomba` (bila tidak kosong).
     *
     * @param array<string, mixed> $isian
     * @param list<string>         $hariLomba
     *
     * @return array<string, string> galat; kosong bila tersimpan
     *
     * @throws RuntimeException bila basis data gagal menyimpan
     */
    public function simpan(?int $id, array $isian, array $hariLomba = []): array
    {
        $periksa = self::periksa($isian);
        $lama    = $id === null ? null : $this->db->table('sesi_lomba')->select('tanggal')->where('id', $id)->get()->getRowArray();

        // Hari lomba hanya diperiksa bila hari diubah: sesi lama di luar hari lomba tetap bisa diubah jamnya.
        if (($lama['tanggal'] ?? null) !== $periksa['data']['tanggal'] && ($luar = JadwalPertandingan::pesanLuarHariLomba($periksa['data']['tanggal'], $hariLomba)) !== null) {
            $periksa['galat']['tanggal'] ??= $luar;
        }

        if ($periksa['galat'] !== []) {
            return $periksa['galat'];
        }

        $data    = $periksa['data'];
        $kembar  = $this->db->table('sesi_lomba')->where('tanggal', $data['tanggal'])->where('jam_mulai', $data['jam_mulai']);

        if ($id !== null) {
            $kembar->where('id !=', $id);
        }

        if ($kembar->countAllResults() > 0) {
            return ['jam_mulai' => 'Sudah ada sesi lain di ' . JadwalPertandingan::namaHari((string) $data['tanggal']) . ' yang mulai pukul ' . jam_id((string) $data['jam_mulai']) . '. Ubah jamnya, atau ubah sesi yang sudah ada.'];
        }

        $sekarang = date('Y-m-d H:i:s');
        $berhasil = $id === null
            ? $this->db->table('sesi_lomba')->insert($data + ['dibuat_pada' => $sekarang, 'diubah_pada' => $sekarang])
            : $this->db->table('sesi_lomba')->where('id', $id)->update($data + ['diubah_pada' => $sekarang]);

        if (! $berhasil) {
            throw new RuntimeException('Sesi gagal disimpan.');
        }

        return [];
    }

    public function ada(int $id): bool
    {
        return $this->db->table('sesi_lomba')->where('id', $id)->countAllResults() > 0;
    }

    public function hapus(int $id): bool
    {
        return $this->db->table('sesi_lomba')->where('id', $id)->delete() !== false && $this->db->affectedRows() > 0;
    }

    /**
     * Indeks sesi untuk satu jam di daftar sesi satu hari (murni, `$sesiHari`
     * urut jam): sesi terakhir yang mulai pada atau sebelum jam itu; sebelum
     * sesi pertama = sesi pertama. `null` bila jam kosong atau hari tanpa sesi.
     *
     * @param list<array{jam: string}> $sesiHari
     */
    public static function indeks(?string $jam, array $sesiHari): ?int
    {
        if ($jam === null || $jam === '' || $sesiHari === []) {
            return null;
        }

        $jam    = substr($jam, 0, 5);
        $indeks = 0;

        foreach (array_values($sesiHari) as $i => $s) {
            if ($s['jam'] <= $jam) {
                $indeks = $i;
            }
        }

        return $indeks;
    }

    /**
     * Kunci sesi satu baris jadwal (murni) untuk saringan Lembar juri dan
     * Isian wasit: `sesi-<nomor>` (nomor lintas hari, `indeks()`),
     * `tanpa-jam` bila hari atau jam kosong, atau `tanpa-sesi` bila harinya
     * belum punya sesi.
     *
     * @param array<string, list<array{jam: string, nomor: int}>> $perHari `perHari()`
     */
    public static function kunciBaris(?string $tanggal, ?string $jam, array $perHari): string
    {
        if ($tanggal === null || $tanggal === '' || $jam === null || $jam === '') {
            return 'tanpa-jam';
        }

        $sesiHari = array_values($perHari[$tanggal] ?? []);
        $indeks   = self::indeks($jam, $sesiHari);

        return $indeks === null ? 'tanpa-sesi' : 'sesi-' . $sesiHari[$indeks]['nomor'];
    }

    /**
     * Kelompokkan baris jadwal satu hari (`JadwalPertandingan::barisHari()`,
     * sudah urut) per sesi (murni). Kelompok kosong dilewati; urutan baris di
     * dalam kelompok tetap. Hari tanpa sesi menjadi satu kelompok `semua`
     * tanpa judul. ISHOMA tanpa jam ditaruh di akhir sesi pertama; baris lain
     * tanpa jam di kelompok "Jam menyusul".
     *
     * @param list<array<string, mixed>>                                                        $baris    tiap baris punya `jenis` dan `jam` ('HH:MM'|null)
     * @param list<array{id: int, tanggal: string, keterangan: string, jam: string, nomor: int}> $sesiHari urut jam
     *
     * @return list<array{jenis: 'sesi', kunci: string, nomor: int|null, nama: string, keterangan: string, jam: string|null, baris: list<array<string, mixed>>}>
     */
    public static function kelompokkan(array $baris, array $sesiHari): array
    {
        $sesiHari = array_values($sesiHari);
        $isi      = array_fill(0, max(1, count($sesiHari)), []);
        $akhir    = [];
        $tanpaJam = [];

        foreach ($baris as $b) {
            $jam = is_string($b['jam'] ?? null) && $b['jam'] !== '' ? $b['jam'] : null;

            if ($jam === null) {
                if (($b['jenis'] ?? '') === 'ishoma') {
                    $akhir[] = $b;
                } else {
                    $tanpaJam[] = $b;
                }

                continue;
            }

            $isi[self::indeks($jam, $sesiHari) ?? 0][] = $b;
        }

        $isi[0] = array_merge($isi[0], $akhir);
        $grup   = [];

        if ($sesiHari === []) {
            if ($isi[0] !== []) {
                $grup[] = ['jenis' => 'sesi', 'kunci' => 'semua', 'nomor' => null, 'nama' => '', 'keterangan' => '', 'jam' => null, 'baris' => $isi[0]];
            }
        } else {
            foreach ($sesiHari as $i => $s) {
                if ($isi[$i] !== []) {
                    $grup[] = ['jenis' => 'sesi', 'kunci' => 'sesi-' . $s['nomor'], 'nomor' => $s['nomor'], 'nama' => self::nama($s), 'keterangan' => $s['keterangan'], 'jam' => $s['jam'], 'baris' => $isi[$i]];
                }
            }
        }

        if ($tanpaJam !== []) {
            $grup[] = ['jenis' => 'sesi', 'kunci' => 'tanpa-jam', 'nomor' => null, 'nama' => 'Jam menyusul', 'keterangan' => '', 'jam' => null, 'baris' => $tanpaJam];
        }

        return $grup;
    }

    /**
     * Judul kelompok: "Sesi 3 (Pagi) · mulai 07.00", "Sesi 4 · mulai 14.00",
     * "Jam menyusul", atau kosong untuk hari tanpa sesi.
     *
     * @param array{nama: string, keterangan?: string, jam: string|null} $grup
     */
    public static function judul(array $grup): string
    {
        $nama = $grup['nama'] . (($grup['keterangan'] ?? '') !== '' ? ' (' . $grup['keterangan'] . ')' : '');

        return $grup['jam'] === null || $nama === '' ? $nama : $nama . ' · mulai ' . self::tulisJam($grup['jam']);
    }

    /**
     * "07.00" dari "07:00" atau "07:00:00" (`jam_id()`, K217).
     */
    public static function tulisJam(string $jam): string
    {
        return jam_id($jam);
    }

    /**
     * Jam `HH:MM` dari "07.00", "7:00", "0700", atau "07:00:00"; `null` bila
     * tidak sah (`urai_jam()`, K217).
     */
    public static function uraiJam(string $teks): ?string
    {
        return urai_jam($teks);
    }
}
