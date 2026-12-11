<?php

namespace App\Libraries\Hasil;

use App\Libraries\Istilah;
use CodeIgniter\Database\BaseConnection;

/**
 * Rekap juara 1–3 per kelompok (F17-47, K375) untuk panel admin, halaman
 * publik, PDF, dan Excel.
 *
 * - Kelompok = kelompok klasemen (`MetodeKlasemen::susunan()`, K172): kelompok
 *   umur yang digabung dalam satu klasemen menjadi satu rekap. Di tampilan
 *   tidak disebut klasemen.
 * - Nama bawaan dari nama kelompok umurnya ("KU 8 dan KU 10"); admin boleh
 *   mengubahnya. Nama ubahan disimpan di `RekapJuara.nama` (JSON) berkunci id
 *   kelompok umur terurut ("1-2"), jadi nama tetap selama susunan gabungannya
 *   sama.
 * - Isi: juara dari `HasilLomba::juara()` (sama dengan klasemen, jadi rekap
 *   selalu cocok dengan medali klasemen): babak Final saja, Trilomba dari
 *   nomor gabungannya (nomor komponen dilewati), nomor tidak dilombakan
 *   dilewati, peringkat 1–3 (boleh sama). Nomor urut seperti halaman hasil.
 *   Nomor beregu: Nama dan BIB kosong; Sekolah berisi nama sekolah, ditambah
 *   nama regu bila sekolah itu punya lebih dari satu regu di nomor tersebut
 *   (`HasilLomba::namaRegu()`, K381).
 * - Panel: semua nomor yang punya juara di babak Final; publik: hanya nomor
 *   terbit.
 *
 *     $rekap = new RekapJuara();
 *     $data  = $rekap->data(true);              // daftar kelompok, publik
 *     RekapJuara::judul($data[0]);              // 'KU 8 dan KU 10' atau nama ubahan
 *     RekapJuara::teksPrestasi($data[0]['nomor'][0]['baris'][0]);   // '9,50' atau '2345 poin'
 */
final class RekapJuara
{
    /**
     * Peringkat terakhir yang masuk rekap.
     */
    public const PERINGKAT = 3;

    /**
     * Panjang nama kelompok paling banyak (huruf).
     */
    public const NAMA_MAKSIMAL = 80;

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Rekap semua kelompok. `$hanyaTerbit` untuk halaman publik.
     *
     * @return list<array{kunci: string, kunci_nama: string, label: string, nama_ubah: string|null, kelompok_umur_id: list<int>, nomor: list<array{id: int, nama: string, kelompok_umur: string, terbit: bool, baris: list<array<string, mixed>>}>}>
     */
    public function data(bool $hanyaTerbit = false): array
    {
        return self::susun(
            (new HasilLomba($this->db))->juara($hanyaTerbit, self::PERINGKAT),
            // Kelompok umur di luar klasemen tetap punya bagian (K402).
            MetodeKlasemen::susunanRekap($this->db),
            self::namaTersimpan(),
        );
    }

    /**
     * Susun juara per kelompok, murni.
     *
     * @param list<array<string, mixed>>                                             $juara    `HasilLomba::juara()`
     * @param list<array{kunci: string, label: string, kelompok_umur_id: list<int>}> $susunan  `MetodeKlasemen::susunan()`
     * @param array<string, string>                                                  $namaUbah `namaTersimpan()`
     *
     * @return list<array{kunci: string, kunci_nama: string, label: string, nama_ubah: string|null, kelompok_umur_id: list<int>, nomor: list<array{id: int, nama: string, kelompok_umur: string, terbit: bool, baris: list<array<string, mixed>>}>}>
     */
    public static function susun(array $juara, array $susunan, array $namaUbah = []): array
    {
        $kelompok = [];
        $grupKu   = [];

        foreach ($susunan as $i => $s) {
            $kunciNama  = self::kunciNama($s['kelompok_umur_id']);
            $kelompok[] = [
                'kunci'            => $s['kunci'],
                'kunci_nama'       => $kunciNama,
                'label'            => $s['label'],
                'nama_ubah'        => $namaUbah[$kunciNama] ?? null,
                'kelompok_umur_id' => array_values(array_map('intval', $s['kelompok_umur_id'])),
                'nomor'            => [],
            ];

            foreach ($s['kelompok_umur_id'] as $id) {
                $grupKu[(int) $id] ??= $i;
            }
        }

        // Nomor urut kemunculan di `juara()` (kelompok umur lalu urutan nomor, seperti halaman hasil).
        $nomor = [];

        foreach ($juara as $j) {
            $peringkat = (int) $j['peringkat'];
            $grup      = $grupKu[(int) $j['kelompok_umur_id']] ?? null;

            if ($grup === null || $peringkat < 1 || $peringkat > self::PERINGKAT) {
                continue;
            }

            $id = (int) $j['nomor_id'];

            $nomor[$grup][$id] ??= [
                'id'            => $id,
                'nama'          => (string) $j['nomor'],
                'kelompok_umur' => (string) $j['kelompok_umur'],
                'terbit'        => (bool) ($j['terbit'] ?? true),
                'baris'         => [],
            ];

            $beregu = (bool) ($j['beregu'] ?? false);

            $nomor[$grup][$id]['baris'][] = [
                'no'            => count($nomor[$grup][$id]['baris']) + 1,
                // Regu tidak punya BIB sendiri.
                'bib'           => $beregu ? '' : (string) ($j['nomor_dada'] ?? ''),
                // Nomor beregu (K381): Nama kosong, Sekolah berisi nama sekolah
                // (dan regu bila lebih dari satu) dari `hasilBabak()`, supaya
                // nama sekolah tidak tertulis dua kali.
                'nama'          => $beregu ? '' : (string) $j['nama'],
                'sekolah'       => $beregu ? (string) $j['nama'] : (string) $j['sekolah'],
                'juara'         => $peringkat,
                'beregu'        => $beregu,
                'prestasi_teks' => (string) ($j['prestasi_teks'] ?? ''),
                'prestasi_poin' => (bool) ($j['prestasi_poin'] ?? false),
                'keterangan'    => $j['keterangan'] ?? null,
                'pasal'         => $j['pasal'] ?? null,
            ];
        }

        foreach ($nomor as $grup => $daftar) {
            $kelompok[$grup]['nomor'] = array_values($daftar);
        }

        return $kelompok;
    }

    /**
     * Kunci nama tersimpan: id kelompok umur terurut, dipisah tanda hubung. Murni.
     *
     *     RekapJuara::kunciNama([2, 1]);   // '1-2'
     *
     * @param list<int|string> $id
     */
    public static function kunciNama(array $id): string
    {
        $id = array_values(array_unique(array_map('intval', $id)));
        sort($id);

        return implode('-', $id);
    }

    /**
     * Nama kelompok: nama ubahan admin, atau nama kelompok umurnya dengan
     * istilah web atau laporan.
     *
     * @param array{label: string, nama_ubah: string|null} $kelompok
     */
    public static function judul(array $kelompok, string $jenis = 'web'): string
    {
        return $kelompok['nama_ubah'] ?? Istilah::kelompokUmur($kelompok['label'], $jenis);
    }

    /**
     * Kolom Prestasi: prestasi terbaik seperti di halaman hasil (ditambah
     * "poin" untuk multi-lomba) lalu kode keterangan bila ada. Tanda r
     * (mundur, tetap dinilai) tidak ditulis di rekap (K381).
     *
     * @param array{prestasi_teks: string, prestasi_poin: bool, keterangan?: string|null, pasal?: string|null} $baris
     */
    public static function teksPrestasi(array $baris, string $jenis = 'web'): string
    {
        $teks = $baris['prestasi_teks'] . ($baris['prestasi_poin'] && $baris['prestasi_teks'] !== '' ? ' poin' : '');

        $keterangan = $baris['keterangan'] ?? null;

        if (in_array($keterangan, Peringkat::TETAP_DINILAI, true)) {
            $keterangan = null;
        }

        return Peringkat::prestasiKode($teks, $keterangan, $baris['pasal'] ?? null, $jenis);
    }

    /**
     * Kelompok yang punya juara.
     *
     * @param list<array{nomor: list<mixed>}> $data
     *
     * @return list<array<string, mixed>>
     */
    public static function berisi(array $data): array
    {
        return array_values(array_filter($data, static fn (array $k): bool => $k['nomor'] !== []));
    }

    /**
     * Satu kelompok menurut kuncinya (`ku-1-2`), dalam larik satu butir;
     * `null` bila tidak ada. Tanpa kunci: semua kelompok.
     *
     * @param list<array{kunci: string}> $data
     *
     * @return list<array<string, mixed>>|null
     */
    public static function pilih(array $data, mixed $kunci): ?array
    {
        if ($kunci === null || $kunci === '') {
            return $data;
        }

        foreach ($data as $k) {
            if ($k['kunci'] === $kunci) {
                return [$k];
            }
        }

        return null;
    }

    /**
     * Nama ubahan tersimpan: kunci nama => nama. Isian rusak diabaikan.
     *
     * @return array<string, string>
     */
    public static function namaTersimpan(): array
    {
        return self::uraiNama((string) setting('RekapJuara.nama'));
    }

    /**
     * Urai JSON nama ubahan, murni.
     *
     * @return array<string, string>
     */
    public static function uraiNama(string $json): array
    {
        $data = json_decode($json, true);

        if (! is_array($data)) {
            return [];
        }

        $nama = [];

        foreach ($data as $kunci => $isi) {
            if (is_string($isi) && preg_match('/^\d+(-\d+)*$/D', (string) $kunci) === 1 && trim($isi) !== '') {
                $nama[(string) $kunci] = trim($isi);
            }
        }

        return $nama;
    }

    /**
     * Periksa isian nama per kelompok, murni. `$isian` berkunci kunci
     * kelompok (`ku-1-2`). Kosong atau sama dengan nama bawaan = kembali ke
     * nama bawaan. Nama tersimpan untuk susunan lain tetap disimpan.
     *
     * @param array<array-key, mixed>                                                $isian
     * @param list<array{kunci: string, label: string, kelompok_umur_id: list<int>}> $susunan
     * @param array<string, string>                                                  $lama    `namaTersimpan()`
     *
     * @return array{galat: array<string, string>, nama: array<string, string>, berubah: list<string>}
     */
    public static function periksaNama(array $isian, array $susunan, array $lama): array
    {
        $galat   = [];
        $nama    = $lama;
        $berubah = [];

        foreach ($susunan as $s) {
            if (! array_key_exists($s['kunci'], $isian)) {
                continue;
            }

            $nilai = $isian[$s['kunci']];
            $teks  = is_string($nilai) ? trim((string) preg_replace('/\s+/u', ' ', $nilai)) : '';
            $kunci = self::kunciNama($s['kelompok_umur_id']);

            if (mb_strlen($teks) > self::NAMA_MAKSIMAL) {
                $galat[$s['kunci']] = 'Nama ' . $s['label'] . ' paling banyak ' . self::NAMA_MAKSIMAL . ' huruf.';

                continue;
            }

            $baru = $teks === '' || $teks === $s['label'] ? null : $teks;

            if ($baru !== ($lama[$kunci] ?? null)) {
                $berubah[] = $s['label'];
            }

            if ($baru === null) {
                unset($nama[$kunci]);
            } else {
                $nama[$kunci] = $baru;
            }
        }

        return ['galat' => $galat, 'nama' => $galat === [] ? $nama : $lama, 'berubah' => $galat === [] ? $berubah : []];
    }

    /**
     * @param array<string, string> $nama hasil `periksaNama()`
     */
    public static function simpanNama(array $nama): void
    {
        setting('RekapJuara.nama', $nama === [] ? '{}' : (string) json_encode($nama, JSON_UNESCAPED_UNICODE));
    }
}
