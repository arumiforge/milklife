<?php

namespace App\Libraries\Hasil;

use App\Libraries\Panel\RiwayatAdmin;
use CodeIgniter\Database\BaseConnection;

/**
 * Isian wasit per heat (F13-02, K223): hasil satu seri dari lembar wasit
 * disimpan sekaligus lewat `HasilLomba::simpanHasil()` (bertransaksi: bila
 * satu baris salah, tidak ada yang tersimpan; versi baris menolak baris yang
 * sudah diubah orang lain sejak halaman dibuka; hasil apa adanya, K197).
 *
 * Pesan galat menyebut barisnya (BIB dan nama), supaya wasit langsung tahu
 * kartu mana yang perlu dibetulkan. Simpanan yang mengubah baris dicatat di
 * riwayat admin.
 *
 * Kotak isian per jenis nomor (K239, `kotakLapangan()`): hanya kotak yang
 * tampil di kartu yang dibaca dari kiriman. Pasal DQ tidak lagi diisi wasit;
 * pasal tersimpan tetap (`HasilLomba::simpanHasil()`). Urutan tiba disebut
 * "Kedatangan" di isian dan pesan galat. Start bersama dan lapangan tanpa
 * kotak lintasan; pesan menyebut heat, kelompok, atau daftar menurut cara
 * start (F15-10, K272).
 *
 *     $hasil = (new IsianWasit())->simpanSeri(12, 2, [41 => ['peringkat' => '1', 'prestasi' => '9,87', 'versi' => '0'], …]);
 *     // ['status' => 'tersimpan', 'pesan' => 'Seri 2 tersimpan. 3 baris berubah.', 'galat' => [], 'baris' => [41 => [...]], 'berubah' => 3]
 */
final class IsianWasit
{
    /**
     * Kunci kiriman per baris selain kotak lapangan.
     */
    private const KUNCI_ISIAN = ['prestasi', 'percobaan', 'komponen', 'keterangan', 'versi'];

    /**
     * Sebutan di pesan galat `HasilLomba::uraiAngkaLapangan()` yang berbeda di isian wasit.
     */
    private const SEBUTAN = ['Urutan tiba "' => 'Kedatangan "'];

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Simpan isian beberapa baris satu seri.
     *
     * @param array<int|string, mixed> $isian id hasil => isian baris (`LembarJuri::isianBaris()`)
     *
     * @return array{status: 'tersimpan'|'galat'|'bentrok'|'hilang', pesan: string, galat: array<int, string>, baris: array<int, array<string, mixed>>, berubah: int}
     */
    public function simpanSeri(int $babakId, int $seri, array $isian): array
    {
        $hasil = new HasilLomba($this->db);
        $babak = $hasil->babak($babakId);
        $kosong = ['galat' => [], 'baris' => [], 'berubah' => 0];

        if ($babak === null) {
            return ['status' => 'hilang', 'pesan' => 'Babak ini sudah tidak ada. Mungkin admin menghapusnya. Kembali ke daftar babak.'] + $kosong;
        }

        $nomor  = $babak['nomor'];
        $ada    = [];
        $diSini = 'di ' . LembarJuri::sebutanSeri($babak) . ' ini';

        foreach ($hasil->hasilBabak($babakId, $nomor) as $h) {
            $ada[$h['id']] = $h;
        }

        $baris = [];

        foreach ($isian as $id => $isi) {
            $id = (int) $id;

            if (! is_array($isi)) {
                continue;
            }

            if (! isset($ada[$id])) {
                return ['status' => 'hilang', 'pesan' => 'Ada peserta yang sudah dikeluarkan dari babak ini sejak halaman dibuka. Muat ulang halaman, lalu isi lagi. Tidak ada yang tersimpan.'] + $kosong;
            }

            // Hanya kotak yang tampil di kartu (K239); pasal DQ tidak dibaca.
            $isi        = array_intersect_key($isi, array_flip([...self::kotakLapangan($nomor['jenis_hasil'], $nomor['cara_start'] ?? null), ...self::KUNCI_ISIAN]));
            $baris[$id] = LembarJuri::isianBaris($nomor, $isi, $ada[$id]['percobaan'] !== null);
        }

        if ($baris === []) {
            return ['status' => 'galat', 'pesan' => 'Tidak ada baris yang dikirim. Muat ulang halaman, lalu isi lagi.'] + $kosong;
        }

        $galat = $hasil->simpanHasil($babakId, $baris);

        if ($galat !== []) {
            $pesan = [];
            $bentrok = false;

            foreach ($galat as $id => $teks) {
                $bentrok = $bentrok || $teks === HasilLomba::PESAN_BENTROK;
                $teks             = strtr($teks, self::SEBUTAN);
                $pesan[(int) $id] = isset($ada[$id]) ? self::namaBaris($ada[$id]) . ': ' . $teks : $teks;
            }

            $jumlah = count($pesan);

            return [
                'status'  => $bentrok ? 'bentrok' : 'galat',
                'pesan'   => ($jumlah === 1 ? reset($pesan) : $jumlah . ' baris perlu dibetulkan: ' . implode(' ', $pesan)) . ' Tidak ada yang tersimpan ' . $diSini . '.',
                'galat'   => $pesan,
                'baris'   => [],
                'berubah' => 0,
            ];
        }

        $kini    = [];
        $berubah = 0;

        foreach ($hasil->hasilBabak($babakId, $nomor) as $h) {
            if (isset($baris[$h['id']])) {
                $kini[$h['id']] = LembarJuri::ringkas($h);
                $berubah += $h['versi'] !== $ada[$h['id']]['versi'] ? 1 : 0;
            }
        }

        $namaSeri = $seri === 0 ? 'Peserta yang belum dibagi' : LembarJuri::namaSeri($babak, $seri);
        // Satu daftar (lapangan, start bersama satu kelompok) tanpa sebutan pembungkus (F15-10).
        $judul = $seri !== 0 && LembarJuri::satuDaftar($babak) ? 'Isian' : $namaSeri;

        if ($berubah > 0) {
            (new RiwayatAdmin($this->db))->catat(null, RiwayatAdmin::TANPA_ID, RiwayatAdmin::ISIAN_WASIT, 'Isian wasit disimpan: '
                . $nomor['nama'] . ' ' . $nomor['kelompok_umur'] . ' · ' . $babak['nama'] . ' · ' . $namaSeri . ', ' . $berubah . ' baris berubah.');
        }

        return [
            'status'  => 'tersimpan',
            'pesan'   => $judul . ' tersimpan. ' . ($berubah === 0 ? 'Tidak ada yang berubah.' : $berubah . ' baris berubah.'),
            'galat'   => [],
            'baris'   => $kini,
            'berubah' => $berubah,
        ];
    }

    /**
     * Kotak angka lapangan di kartu wasit menurut jenis hasil nomor (K239)
     * dan cara start (F15-10, K272): nomor waktu (lari, jalan cepat,
     * estafet) memakai peringkat dan kedatangan (`urutan_tiba`), ditambah
     * lintasan hanya untuk Heat dan lintasan (atau cara start yang belum
     * diatur); nomor jarak, poin, dan multi-lomba hanya peringkat (urutan
     * tampil diatur di Heat dan lintasan).
     *
     * @return list<'lintasan'|'peringkat'|'urutan_tiba'>
     */
    public static function kotakLapangan(string $jenisHasil, ?string $caraStart = null): array
    {
        if (! PembagiSeri::pakaiLintasan($jenisHasil)) {
            return ['peringkat'];
        }

        return CaraStart::pakaiLintasan($caraStart, $jenisHasil) ? ['lintasan', 'peringkat', 'urutan_tiba'] : ['peringkat', 'urutan_tiba'];
    }

    /**
     * "BIB 0123 Budi Santoso" atau nama regu, untuk pesan galat.
     *
     * @param array<string, mixed> $h `HasilLomba::hasilBabak()`
     */
    public static function namaBaris(array $h): string
    {
        $bib = (string) ($h['nomor_dada'] ?? '');

        return ($bib === '' ? '' : 'BIB ' . $bib . ' ') . $h['nama'];
    }
}
