<?php

namespace App\Libraries\Hasil;

use App\Libraries\HariLomba\PdfHariLomba;
use App\Libraries\HariLomba\PengaturanBuku;
use App\Libraries\KertasPdf;
use CodeIgniter\Database\BaseConnection;

/**
 * Buku Lomba (F17-32, K358): hasil lomba per hari untuk panitia, satu PDF
 * untuk satu hari atau beberapa hari sekaligus. Bentuknya Buku Hasil
 * (`BukuHasil::pdf()`): sampul sendiri (Pengaturan > Buku, bila kosong sampul
 * Buku Hasil), daftar isi per hari, kop "HASIL LOMBA", lalu tiap hari di
 * halaman baru berjudul nama hari, isinya urut KU lalu nomor (semua babak
 * nomor itu di hari itu), dan penutup perolehan medali sampai hari terakhir
 * yang dipilih dengan tanda tangan.
 *
 * Berbeda dari Buku Hasil:
 * - semua babak yang sudah ada hasilnya ikut, juga yang belum terbit;
 *   babak tanpa hasil disebut "belum ada hasil" di daftar isi;
 * - Trilomba hanya gabungannya (satu tabel), nomor komponennya tidak dicetak
 *   sendiri; regu hanya nama regu tanpa anggota (sama dengan K348);
 * - tanda CR tidak pernah dicetak;
 * - tiap babak yang belum siap diberi catatan di bawah judulnya (belum
 *   terbit, peserta belum ada prestasi, peserta belum berperingkat), dan
 *   halaman menu menampilkan daftar peringatannya sebelum diunduh.
 *
 *     $buku = new BukuLomba();
 *     $data = $buku->data(['2026-12-09', '2026-12-10']);
 *     $data['peringatan'];                        // per hari: babak yang belum siap
 *     BukuLomba::pdfTersimpan($data, 'a4');
 */
final class BukuLomba
{
    public const DOKUMEN = 'HASIL LOMBA';

    public const BELUM_ADA_HASIL = 'belum ada hasil';

    public const FOLDER_TEMBOLOK = WRITEPATH . 'cache/buku-lomba/';

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Hari yang punya babak di jadwal, urut tanggal.
     *
     * @return list<string>
     */
    public function hari(): array
    {
        return JadwalPertandingan::hariJadwal((new JadwalPertandingan($this->db))->semua(true), []);
    }

    /**
     * Hari pilihan yang sah (ada di jadwal), urut dan tanpa ganda; `null`
     * bila ada isian yang bukan hari jadwal.
     *
     * @param list<string> $tersedia `hari()`
     *
     * @return list<string>|null
     */
    public static function pilihHari(mixed $pilihan, array $tersedia): ?array
    {
        $pilihan = is_array($pilihan) ? $pilihan : (is_string($pilihan) && $pilihan !== '' ? [$pilihan] : []);
        $hasil   = [];

        foreach ($pilihan as $h) {
            if (! is_string($h) || ! in_array($h, $tersedia, true)) {
                return null;
            }

            $hasil[$h] = true;
        }

        $hasil = array_keys($hasil);
        sort($hasil);

        return $hasil;
    }

    /**
     * Data Buku Lomba hari-hari terpilih, bentuk `BukuHasil::data()` dengan
     * tambahan `peringatan` (per hari: babak yang belum siap beserta
     * catatannya), `dokumen`, `label_belum`, dan `medali_sampai`. Kunci nomor
     * diawali tanggal supaya nomor yang bertanding di dua hari punya dua
     * baris daftar isi.
     *
     * @param list<string> $hari `pilihHari()`
     *
     * @return array<string, mixed>
     */
    public function data(array $hari, bool $terbaik = false, ?TampilanHasil $tampilan = null): array
    {
        $buku   = new BukuHasil($this->db);
        $jadwal = array_column((new JadwalPertandingan($this->db))->semua(true), null, 'id');
        $event  = [];
        $cek    = [];

        foreach ($hari as $tanggal) {
            $cek[$tanggal] = [];

            foreach ($buku->data($tanggal, null, true, true)['event'] as $e) {
                foreach ($e['babak'] as $i => $b) {
                    $catatan                  = self::catatan((bool) $e['terbit'], $jadwal[(int) $b['id']] ?? []);
                    $e['babak'][$i]['catatan'] = implode('; ', $catatan);

                    if ($catatan !== []) {
                        $cek[$tanggal][] = ['id' => (int) $b['id'], 'nomor' => 'Event ' . $e['no'] . ' ' . $e['judul'], 'babak' => (string) $b['nama'], 'catatan' => $catatan];
                    }
                }

                foreach ($e['belum_babak'] as $b) {
                    $cek[$tanggal][] = ['id' => $b['id'], 'nomor' => 'Event ' . $e['no'] . ' ' . $e['judul'], 'babak' => $b['nama'], 'catatan' => [ucfirst(self::BELUM_ADA_HASIL)]];
                }

                $event[] = ['kunci' => 'h' . PdfHariLomba::rapat($tanggal) . '-' . $e['kunci'], 'hari' => $tanggal] + $e;
            }
        }

        $sampai = $hari === [] ? null : $hari[count($hari) - 1];
        $data   = [
            'tanggal'       => count($hari) === 1 ? $hari[0] : null,
            'hari'          => $hari,
            'event'         => $event,
            'medali'        => $sampai === null ? [] : $buku->data(null, null, true, true, $sampai)['medali'],
            'dokumen'       => self::DOKUMEN,
            'label_belum'   => self::BELUM_ADA_HASIL,
            'medali_sampai' => $sampai,
            'peringatan'    => $cek,
        ];

        // Tanda CR tidak dicetak di Buku Lomba; teks peringkat gabungan mengikuti pengaturan (K351).
        $data = DokumenHasil::bersihkan($data, false);

        $data = $terbaik ? BukuHasil::hanyaTerbaik($data) : $data;

        // Pilihan tampilan (F17-33, K359); peringatan tetap lengkap.
        return $tampilan === null ? $data : $tampilan->terapkan($data);
    }

    /**
     * Catatan satu babak yang tercetak: belum terbit, peserta tanpa prestasi,
     * peserta berprestasi tanpa peringkat (`JadwalPertandingan::semua()`).
     *
     * @param array<string, mixed> $jadwal satu babak `JadwalPertandingan::semua()`
     *
     * @return list<string>
     */
    public static function catatan(bool $terbit, array $jadwal): array
    {
        $catatan = [];

        if (! $terbit) {
            $catatan[] = 'Belum terbit';
        }

        if ((int) ($jadwal['tanpa_prestasi'] ?? 0) > 0) {
            $catatan[] = $jadwal['tanpa_prestasi'] . ' peserta belum ada prestasi';
        }

        if ((int) ($jadwal['tanpa_peringkat'] ?? 0) > 0) {
            $catatan[] = $jadwal['tanpa_peringkat'] . ' peserta belum berperingkat';
        }

        return $catatan;
    }

    /**
     * PDF Buku Lomba dengan sampulnya sendiri.
     *
     * @param array<string, mixed> $data `data()`
     */
    public static function pdf(array $data, string $kertas = KertasPdf::A4): string
    {
        return BukuHasil::pdf(self::tanpaPeringatan($data), $kertas, self::sampul())['pdf'];
    }

    /**
     * Sampul Buku Lomba, atau sampul Buku Hasil bila belum diunggah.
     */
    public static function sampul(): ?string
    {
        return PengaturanBuku::gambar('sampul_lomba') ?? PengaturanBuku::gambar('sampul_hasil');
    }

    /**
     * PDF dari tembolok bila data, pengaturan, dan kertasnya sama (seperti
     * `BukuHasil::pdfTersimpan()`); berkas lama pilihan yang sama dihapus.
     *
     * @param array<string, mixed> $data `data()`
     */
    public static function pdfTersimpan(array $data, string $kertas, bool $terbaik = false, ?TampilanHasil $tampilan = null): string
    {
        $kertas = KertasPdf::sah($kertas);
        $awalan = 'buku-lomba' . ($terbaik ? '-terbaik' : '') . BukuHasil::awalanTampilan($tampilan) . '_' . implode('-', array_map(PdfHariLomba::rapat(...), $data['hari'])) . '_' . $kertas . '_';
        $berkas = self::FOLDER_TEMBOLOK . $awalan . sha1(BukuHasil::kunciTembolok(self::tanpaPeringatan($data), $kertas) . '|' . (string) self::sampul() . '|' . @filemtime(__FILE__)) . '.pdf';

        if (is_file($berkas)) {
            $isi = @file_get_contents($berkas);

            if (is_string($isi) && str_starts_with($isi, '%PDF')) {
                return $isi;
            }
        }

        $pdf = self::pdf($data, $kertas);

        if (is_dir(self::FOLDER_TEMBOLOK) || @mkdir(self::FOLDER_TEMBOLOK, 0755, true)) {
            foreach (glob(self::FOLDER_TEMBOLOK . $awalan . '*.pdf') ?: [] as $lama) {
                @unlink($lama);
            }

            $sementara = $berkas . '.' . bin2hex(random_bytes(4)) . '.tmp';

            if (@file_put_contents($sementara, $pdf) !== false) {
                @rename($sementara, $berkas);
            }
        }

        return $pdf;
    }

    /**
     * `BukuLomba_20261209_MilkLife…pdf`, beberapa hari `BukuLomba_20261209-20261210_…`.
     *
     * @param list<string> $hari
     */
    public static function namaBerkas(array $hari, bool $terbaik = false, ?TampilanHasil $tampilan = null): string
    {
        return 'BukuLomba' . ($terbaik ? '_HasilTerbaik' : '') . ($tampilan?->akhiranBuku() ?? '') . '_' . implode('-', array_map(PdfHariLomba::rapat(...), $hari)) . PdfHariLomba::akhiranBerkas() . '.pdf';
    }

    /**
     * Jumlah babak yang belum siap di semua hari terpilih.
     *
     * @param array<string, mixed> $data `data()`
     */
    public static function jumlahPeringatan(array $data): int
    {
        return array_sum(array_map('count', (array) $data['peringatan']));
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private static function tanpaPeringatan(array $data): array
    {
        unset($data['peringatan']);

        return $data;
    }
}
