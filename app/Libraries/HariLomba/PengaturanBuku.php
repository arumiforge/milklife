<?php

namespace App\Libraries\HariLomba;

use App\Controllers\Admin\Pengaturan\AcaraController;
use App\Libraries\Unggahan;

/**
 * Pengaturan Buku Acara dan Buku Hasil (F15-18, K294): sampul tiap buku, teks
 * kaki, logo kop Buku Hasil, kota, dan sampai dua penanda tangan. Diisi di
 * Pengaturan > Buku (`BukuController`), kunci `Buku.*` (`Config\Buku`).
 * Buku Hasil (F15-15) hanya membaca lewat kelas ini.
 *
 * Gambar disimpan apa adanya (JPG atau PNG, tanpa diubah ke WebP supaya mPDF
 * bisa membacanya) di `unggahan/buku/`, jadi ikut cadangan lengkap; paket
 * pindah server membawanya lewat `untukPaket()` dan `dariPaket()`.
 *
 *     PengaturanBuku::teksKaki();              // 'MILKLIFE ATHLETICS CHALLENGE' bila kaki kosong
 *     PengaturanBuku::gambar('sampul_acara');  // jalur lengkap di disk, atau null
 *     PengaturanBuku::penandaTangan();         // [['jabatan' => 'Technical Delegate I', 'nama' => '…', 'gambar' => null], …]
 */
final class PengaturanBuku
{
    public const FOLDER = 'buku';

    /**
     * Gambar: kunci => [label, hanya PNG].
     *
     * @var array<string, array{0: string, 1: bool}>
     */
    public const GAMBAR = [
        'sampul_acara' => ['Sampul Buku Acara', false],
        'sampul_hasil' => ['Sampul Buku Hasil', false],
        // Buku Lomba per hari (F17-32, K358); kosong = sampul Buku Hasil.
        'sampul_lomba' => ['Sampul Buku Lomba', false],
        'logo_kiri'    => ['Logo kiri kop Buku Hasil', false],
        'logo_kanan'   => ['Logo kanan kop Buku Hasil', false],
        'ttd1_gambar'  => ['Gambar tanda tangan penanda tangan 1', true],
        'ttd2_gambar'  => ['Gambar tanda tangan penanda tangan 2', true],
    ];

    /**
     * Teks: kunci => [label, panjang paling banyak].
     *
     * @var array<string, array{0: string, 1: int}>
     */
    public const TEKS = [
        'kaki'         => ['Teks kaki buku', 60],
        'kota'         => ['Kota penandatanganan', 60],
        'ttd1_jabatan' => ['Jabatan penanda tangan 1', 80],
        'ttd1_nama'    => ['Nama penanda tangan 1', 80],
        'ttd2_jabatan' => ['Jabatan penanda tangan 2', 80],
        'ttd2_nama'    => ['Nama penanda tangan 2', 80],
    ];

    /**
     * Jenis gambar yang diterima: sampul dan logo JPG atau PNG, tanda tangan PNG.
     *
     * @var array<string, list<string>>
     */
    public const JENIS_GAMBAR = ['jpg' => ['image/jpeg', 'image/pjpeg'], 'png' => ['image/png']];

    /**
     * Ukuran gambar paling besar (bita). Sampul satu halaman penuh perlu
     * resolusi cetak, jadi lebih longgar dari gambar biasa.
     */
    public const BATAS_GAMBAR = 5 * 1024 * 1024;

    /**
     * Pola jalur gambar tersimpan yang sah.
     */
    public const POLA_JALUR = '#^unggahan/' . self::FOLDER . '/[0-9a-f]{32}\.(jpg|png)$#D';

    /**
     * Semua nilai tersimpan, dirapikan: teks dipotong, gambar kosong bila
     * jalurnya tidak sah.
     *
     * @return array<string, string>
     */
    public static function semua(): array
    {
        $nilai = [];

        foreach (self::TEKS as $kunci => [, $panjang]) {
            $nilai[$kunci] = self::rapikanTeks(setting('Buku.' . $kunci), $panjang);
        }

        foreach (array_keys(self::GAMBAR) as $kunci) {
            $jalur         = (string) setting('Buku.' . $kunci);
            $nilai[$kunci] = preg_match(self::POLA_JALUR, $jalur) === 1 ? $jalur : '';
        }

        return $nilai;
    }

    /**
     * Teks satu baris tanpa spasi ganda, paling banyak `$panjang` huruf.
     */
    public static function rapikanTeks(mixed $teks, int $panjang): string
    {
        return mb_substr(trim((string) preg_replace('/\s+/u', ' ', is_scalar($teks) ? (string) $teks : '')), 0, $panjang);
    }

    /**
     * Teks kaki kedua buku: isian admin, bawaan nama acara (huruf besar).
     */
    public static function teksKaki(): string
    {
        $kaki = self::semua()['kaki'];

        return mb_strtoupper($kaki !== '' ? $kaki : AcaraController::namaTampil());
    }

    /**
     * Jalur lengkap gambar di disk, atau `null` bila belum diunggah atau berkasnya hilang.
     */
    public static function gambar(string $kunci, Unggahan $unggahan = new Unggahan()): ?string
    {
        $jalur = self::semua()[$kunci] ?? '';
        $penuh = $jalur === '' ? null : $unggahan->jalurPenuh($jalur);

        return $penuh !== null && is_file($penuh) ? $penuh : null;
    }

    /**
     * Penanda tangan Buku Hasil yang terisi (jabatan atau nama), urut 1 lalu 2.
     *
     * @return list<array{jabatan: string, nama: string, gambar: string|null}>
     */
    public static function penandaTangan(): array
    {
        $nilai = self::semua();
        $daftar = [];

        foreach ([1, 2] as $i) {
            if ($nilai['ttd' . $i . '_jabatan'] !== '' || $nilai['ttd' . $i . '_nama'] !== '') {
                $daftar[] = ['jabatan' => $nilai['ttd' . $i . '_jabatan'], 'nama' => $nilai['ttd' . $i . '_nama'], 'gambar' => self::gambar('ttd' . $i . '_gambar')];
            }
        }

        return $daftar;
    }

    /**
     * Isi paket pindah server (`PaketPendaftaran`): nilai pengaturan dan
     * berkas gambar (nama di zip => jalur lengkap di disk).
     *
     * @return array{0: array<string, string>, 1: array<string, string>}
     */
    public static function untukPaket(Unggahan $unggahan = new Unggahan()): array
    {
        $nilai  = self::semua();
        $berkas = [];

        foreach (array_keys(self::GAMBAR) as $kunci) {
            $penuh = $nilai[$kunci] === '' ? null : $unggahan->jalurPenuh($nilai[$kunci]);

            if ($penuh !== null && is_file($penuh)) {
                $berkas[self::FOLDER . '/' . basename($nilai[$kunci])] = $penuh;
            } else {
                $nilai[$kunci] = '';
            }
        }

        return [$nilai, $berkas];
    }

    /**
     * Pulihkan pengaturan dari paket. `$ambil` mengembalikan isi berkas zip
     * (nama di zip) atau `false`. Gambar disalin dengan nama baru; gambar
     * lama server ini dihapus setelah pengaturan berubah. Kunci yang tidak
     * dikenal diabaikan; gambar yang tidak ada di zip dikosongkan.
     *
     * @param array<mixed, mixed>               $isi   `buku` dari `data.json`
     * @param callable(string): (string|false) $ambil
     *
     * @return int banyak gambar yang disalin
     */
    public static function dariPaket(array $isi, callable $ambil, Unggahan $unggahan = new Unggahan()): int
    {
        $lama    = self::semua();
        $folder  = Unggahan::folderDasar() . self::FOLDER;
        $salinan = 0;

        foreach (self::TEKS as $kunci => [, $panjang]) {
            setting('Buku.' . $kunci, self::rapikanTeks($isi[$kunci] ?? '', $panjang));
        }

        foreach (array_keys(self::GAMBAR) as $kunci) {
            $jalur = is_string($isi[$kunci] ?? null) ? $isi[$kunci] : '';
            $data  = preg_match(self::POLA_JALUR, $jalur) === 1 ? $ambil(self::FOLDER . '/' . basename($jalur)) : false;
            $baru  = '';

            if (is_string($data) && $data !== '' && (is_dir($folder) || @mkdir($folder, 0755, true))) {
                $baru = 'unggahan/' . self::FOLDER . '/' . bin2hex(random_bytes(16)) . '.' . pathinfo($jalur, PATHINFO_EXTENSION);

                if (@file_put_contents((string) $unggahan->jalurPenuh($baru), $data) === false) {
                    $baru = '';
                } else {
                    $salinan++;
                }
            }

            setting('Buku.' . $kunci, $baru);

            if ($lama[$kunci] !== '') {
                $unggahan->hapus($lama[$kunci]);
            }
        }

        return $salinan;
    }
}
