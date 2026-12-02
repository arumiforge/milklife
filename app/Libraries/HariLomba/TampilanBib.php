<?php

namespace App\Libraries\HariLomba;

use App\Libraries\Unggahan;
use CodeIgniter\HTTP\Files\UploadedFile;
use RuntimeException;

/**
 * Tampilan nomor atlet (BIB) cetak (K137, K198, K206): latar penuh dan logo.
 * Dipakai bersama oleh PDF (`CetakBib`) dan gambar JPG (`GambarBib`), jadi
 * keduanya selalu sama.
 *
 * - Latar unggahan: satu latar untuk semua BIB, dipotong tengah supaya pas
 *   ukuran BIB (setengah A4 mendatar, 210 × 148,5 mm) lalu disimpan sebagai
 *   JPG 2480 × 1754 piksel (300 dpi) di `unggahan/bib/`. Latar resmi dari
 *   panitia ada di `data/bib/latar-bib-panitia-seri-2.jpg` dan diunggah admin
 *   seperti latar lain.
 * - Tanpa latar: BIB polos, bagian atas hitam dan bagian bawah putih
 *   (`GambarBib`).
 * - Tidak ada latar bawaan dan tidak ada pilihan warna tulisan (K206).
 *   Nilai lama `bawaan:<kunci>` (latar bawaan yang sudah dihapus) dan
 *   pengaturan `Bib.warna_teks` diabaikan.
 *
 *     $tampilan = TampilanBib::dariPengaturan();
 *     $tampilan->latarJpg();        // isi JPG latar atau null
 *     $tampilan->unggahan();        // latar unggahan dipakai
 *     TampilanBib::logoPng();       // logo MilkLife Athletics Challenge (PNG) atau null
 */
final class TampilanBib
{
    /**
     * Ukuran satu BIB dalam piksel pada 300 dpi (210 × 148,5 mm).
     */
    public const LEBAR = 2480;

    public const TINGGI = 1754;

    /**
     * Unggahan latar paling besar 5 MB (batas unggah server 10 MB).
     */
    public const BATAS_LATAR = 5 * 1024 * 1024;

    private const FOLDER = 'bib';

    /**
     * Awalan nilai lama `Bib.latar` untuk latar bawaan yang sudah dihapus.
     */
    private const AWALAN_LAMA = 'bawaan:';

    /**
     * Logo MilkLife Athletics Challenge resmi (salinan utuh
     * `sumber/logo/logo-milklife-athletics-challenge.webp`, 657 × 682 piksel,
     * cukup tajam untuk cetak pada 300 dpi) di `public/aset/gambar/bib/`.
     */
    public const LOGO = 'logo-milklife-athletics-challenge.webp';

    /**
     * Folder berkas logo; `null` = `public/aset/gambar/bib/`.
     * Hanya diganti uji supaya keadaan "berkas belum ada" bisa diperiksa.
     */
    public static ?string $folderLogo = null;

    private function __construct(
        public readonly ?string $latar,
    ) {
    }

    /**
     * Latar dari pengaturan `Bib.latar`: jalur unggahan yang berkasnya ada,
     * selain itu tanpa latar (kosong, nilai lama `bawaan:…`, atau berkas hilang).
     */
    public static function dariPengaturan(Unggahan $unggahan = new Unggahan()): self
    {
        $jalur = trim((string) setting('Bib.latar'));
        $sah   = $jalur !== '' && ! str_starts_with($jalur, self::AWALAN_LAMA) && $unggahan->ada($jalur);

        return new self($sah ? $jalur : null);
    }

    /**
     * `$latar`: jalur unggahan, atau `null` (tanpa latar).
     */
    public static function buat(?string $latar): self
    {
        return new self($latar);
    }

    /**
     * Isi berkas JPG latar, atau `null` bila tanpa latar.
     */
    public function latarJpg(Unggahan $unggahan = new Unggahan()): ?string
    {
        if ($this->latar === null) {
            return null;
        }

        $penuh = $unggahan->jalurPenuh($this->latar);
        $isi   = $penuh === null ? false : @file_get_contents($penuh);

        return $isi === false || $isi === '' ? null : $isi;
    }

    /**
     * Latar unggahan sedang dipakai.
     */
    public function unggahan(): bool
    {
        return $this->latar !== null;
    }

    /**
     * Logo MilkLife Athletics Challenge sebagai PNG (bagian transparan tetap
     * transparan; mPDF mengubah WEBP menjadi JPG tanpa transparansi). Bila
     * berkas logo BIB tidak ada, logo persegi dari Pengaturan > Halaman Depan.
     */
    public static function logoPng(): ?string
    {
        $berkas = (self::$folderLogo ?? FCPATH . 'aset' . DIRECTORY_SEPARATOR . 'gambar' . DIRECTORY_SEPARATOR . 'bib' . DIRECTORY_SEPARATOR) . self::LOGO;
        $gambar = is_file($berkas) ? @imagecreatefromstring((string) file_get_contents($berkas)) : false;

        if ($gambar === false) {
            return PdfHariLomba::logoPng();
        }

        imagesavealpha($gambar, true);
        ob_start();
        imagepng($gambar);
        imagedestroy($gambar);

        return (string) ob_get_clean();
    }

    /**
     * Simpan latar dari formulir halaman Cetak BIB: unggah latar baru
     * (menggantikan yang lama), atau hapus latar (kembali ke BIB polos).
     * Latar unggahan lama dihapus setelah yang baru tersimpan.
     *
     * @throws RuntimeException Dengan pesan ramah bila gambar ditolak; tidak ada yang disimpan.
     */
    public static function simpan(?UploadedFile $berkas, bool $hapusLatar, Unggahan $unggahan = new Unggahan()): void
    {
        $lama = trim((string) setting('Bib.latar'));
        $baru = null;

        if (Unggahan::dipilih($berkas)) {
            $pesan = $unggahan->periksaGambar($berkas, self::BATAS_LATAR);

            if ($pesan !== null) {
                throw new RuntimeException($pesan);
            }

            $baru = $unggahan->simpanJpg(self::potong((string) $berkas->getTempName()), self::FOLDER, 90);
        } elseif (! $hapusLatar) {
            return;
        }

        setting('Bib.latar', $baru ?? '');

        // Nilai lama `bawaan:…` bukan berkas unggahan; tidak ada yang dihapus.
        if ($lama !== '' && $lama !== $baru && ! str_starts_with($lama, self::AWALAN_LAMA)) {
            $unggahan->hapus($lama);
        }
    }

    /**
     * Gambar dipotong tengah (seperti `object-fit: cover`) supaya pas
     * `LEBAR` × `TINGGI`. Arah foto kamera (EXIF) diterapkan, dan bagian
     * transparan PNG/WEBP menjadi putih.
     *
     * @throws RuntimeException Bila gambar tidak bisa dibaca.
     */
    public static function potong(string $sumber): \GdImage
    {
        $info = @getimagesize($sumber);

        if ($info === false) {
            throw new RuntimeException('Gambar latar tidak bisa dibaca. Simpan ulang sebagai JPG atau PNG, lalu unggah lagi.');
        }

        Unggahan::cukupkanMemori(($info[0] * $info[1] + self::LEBAR * self::TINGGI) * 5);
        $asli = @imagecreatefromstring((string) file_get_contents($sumber));

        if ($asli === false) {
            throw new RuntimeException('Gambar latar tidak bisa dibaca. Simpan ulang sebagai JPG atau PNG, lalu unggah lagi.');
        }

        if ($info[2] === IMAGETYPE_JPEG) {
            $asli = Unggahan::putarSesuaiExif($asli, $sumber);
        }

        $lebar  = imagesx($asli);
        $tinggi = imagesy($asli);
        $skala  = max(self::LEBAR / $lebar, self::TINGGI / $tinggi);
        $ambilL = (int) round(self::LEBAR / $skala);
        $ambilT = (int) round(self::TINGGI / $skala);

        $hasil = imagecreatetruecolor(self::LEBAR, self::TINGGI);
        imagefill($hasil, 0, 0, imagecolorallocate($hasil, 255, 255, 255));
        imagecopyresampled($hasil, $asli, 0, 0, (int) (($lebar - $ambilL) / 2), (int) (($tinggi - $ambilT) / 2), self::LEBAR, self::TINGGI, $ambilL, $ambilT);
        imagedestroy($asli);

        return $hasil;
    }
}
