<?php

namespace App\Libraries\Galeri;

use App\Libraries\Unggahan;
use Intervention\Image\Drivers\Gd\Driver as DriverGd;
use Intervention\Image\Drivers\Imagick\Driver as DriverImagick;
use Intervention\Image\ImageManager;
use RuntimeException;
use Throwable;

/**
 * Pemeriksa dan pengolah satu foto Galeri (F15-01, K267) dengan Intervention Image.
 *
 * - Berkas paling besar `BATAS` (2 MB, K260 butir 2). Peramban admin sudah
 *   mengecilkan foto besar sebelum dikirim; server tetap menolak yang lebih besar.
 * - Jenis dibaca dari isi berkas: JPG, PNG, WebP, dan HEIC/HEIF bila Imagick
 *   di server bisa membacanya.
 * - Arah foto dari EXIF kamera diterapkan, lalu dibuat dua WebP
 *   (`PenyimpananGaleri::UKURAN`). Metadata (EXIF, lokasi GPS, profil kamera)
 *   tidak ikut: GD tidak pernah menulisnya, Imagick diminta membuangnya.
 *
 *     $hasil = (new OlahFoto())->olah($jalurSementara, 'IMG_0012.JPG');
 *     // ['isi' => ['besar' => …, 'kecil' => …], 'lebar' => 1600, 'tinggi' => 1067]
 */
final class OlahFoto
{
    /**
     * Ukuran berkas paling besar dalam bita (K260 butir 2).
     */
    public const BATAS = 2 * 1024 * 1024;

    /**
     * Jumlah piksel paling banyak supaya memori server cukup (sekitar 40 MP).
     */
    public const PIKSEL_MAKSIMAL = 40_000_000;

    /**
     * Mutu WebP tiap ukuran (0–100).
     *
     * @var array<string, int>
     */
    public const MUTU = ['besar' => 82, 'kecil' => 72];

    /**
     * Jenis isi => sebutan.
     *
     * @var array<string, string>
     */
    private const JENIS = [
        'image/jpeg' => 'JPG',
        'image/pjpeg' => 'JPG',
        'image/png'  => 'PNG',
        'image/webp' => 'WebP',
    ];

    private const JENIS_HEIC = ['image/heic', 'image/heif', 'image/heic-sequence', 'image/heif-sequence'];

    /**
     * Apakah server bisa membaca foto HEIC iPhone (Imagick dengan HEIC).
     */
    public static function bisaHeic(): bool
    {
        if (! extension_loaded('imagick') || ! class_exists(\Imagick::class)) {
            return false;
        }

        try {
            return \Imagick::queryFormats('HEIC') !== [];
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Teks jenis yang diterima, misalnya "JPG, PNG, atau WebP".
     */
    public static function teksJenis(): string
    {
        return self::bisaHeic() ? 'JPG, PNG, WebP, atau HEIC' : 'JPG, PNG, atau WebP';
    }

    /**
     * Periksa berkas tanpa mengolahnya. `null` bila boleh; selain itu pesan
     * yang menyebut nama berkas dan cara memperbaikinya.
     */
    public function periksa(string $jalur, string $nama, ?int $kodeGalat = UPLOAD_ERR_OK): ?string
    {
        $nama = self::namaTampil($nama);

        if ($kodeGalat === UPLOAD_ERR_INI_SIZE || $kodeGalat === UPLOAD_ERR_FORM_SIZE) {
            return $nama . ' lebih dari ' . Unggahan::ukuranTeks(self::BATAS) . '. Perkecil fotonya dulu, lalu unggah lagi.';
        }

        if ($kodeGalat !== UPLOAD_ERR_OK || $jalur === '' || ! is_file($jalur)) {
            return $nama . ' gagal diterima. Periksa sambungan internet, lalu unggah sekali lagi.';
        }

        $ukuran = (int) filesize($jalur);

        if ($ukuran === 0) {
            return $nama . ' kosong. Pilih foto lain.';
        }

        if ($ukuran > self::BATAS) {
            return $nama . ' berukuran ' . Unggahan::ukuranTeks($ukuran) . ', lebih dari batas ' . Unggahan::ukuranTeks(self::BATAS) . ' per foto. Perkecil fotonya dulu, lalu unggah lagi.';
        }

        $mime = self::jenisIsi($jalur);

        if (in_array($mime, self::JENIS_HEIC, true)) {
            return self::bisaHeic()
                ? null
                : $nama . ' berformat HEIC dan belum bisa dibaca server. Unggah dari peramban yang bisa mengubahnya otomatis, atau simpan fotonya sebagai JPG dulu.';
        }

        if (! isset(self::JENIS[$mime])) {
            return $nama . ' bukan foto yang bisa dipakai. Unggah foto ' . self::teksJenis() . '.';
        }

        $info = @getimagesize($jalur);

        if ($info === false || $info[0] < 1 || $info[1] < 1) {
            return $nama . ' tidak bisa dibaca sebagai foto. Mungkin berkasnya rusak; pilih foto lain.';
        }

        if ($info[0] * $info[1] > self::PIKSEL_MAKSIMAL) {
            return $nama . ' berukuran ' . $info[0] . ' × ' . $info[1] . ' piksel, terlalu besar untuk diolah. Perkecil fotonya dulu, lalu unggah lagi.';
        }

        return null;
    }

    /**
     * Periksa lalu olah menjadi WebP tiap ukuran.
     *
     * @return array{isi: array<string, string>, lebar: int, tinggi: int}
     *
     * @throws RuntimeException Dengan pesan yang menyebut nama berkas.
     */
    public function olah(string $jalur, string $nama, ?int $kodeGalat = UPLOAD_ERR_OK): array
    {
        $pesan = $this->periksa($jalur, $nama, $kodeGalat);

        if ($pesan !== null) {
            throw new RuntimeException($pesan);
        }

        $info = @getimagesize($jalur);
        Unggahan::cukupkanMemori(is_array($info) ? $info[0] * $info[1] * 5 * 2 : self::BATAS * 20);

        try {
            $manajer = self::manajer(in_array(self::jenisIsi($jalur), self::JENIS_HEIC, true));
            $isi     = [];
            $lebar   = 0;
            $tinggi  = 0;

            foreach (PenyimpananGaleri::UKURAN as $ukuran => $sisi) {
                // Dibaca ulang per ukuran supaya ukuran kecil tidak dibuat dari hasil yang sudah dikompres.
                $gambar = $manajer->read($jalur);
                $gambar->scaleDown($sisi, $sisi);

                if ($ukuran === 'besar') {
                    $lebar  = $gambar->width();
                    $tinggi = $gambar->height();
                }

                $isi[$ukuran] = $gambar->toWebp(quality: self::MUTU[$ukuran])->toString();
                unset($gambar);
            }
        } catch (Throwable $e) {
            log_message('warning', 'Foto galeri gagal diolah (' . $nama . '): ' . $e->getMessage());

            throw new RuntimeException(self::namaTampil($nama) . ' gagal diolah. Mungkin berkasnya rusak; coba foto lain atau simpan ulang sebagai JPG.');
        }

        return ['isi' => $isi, 'lebar' => $lebar, 'tinggi' => $tinggi];
    }

    /**
     * Nama berkas untuk pesan: tanpa folder, paling panjang 80 huruf.
     */
    public static function namaTampil(string $nama): string
    {
        $nama = trim(basename(str_replace('\\', '/', $nama)));
        $nama = $nama === '' ? 'Foto' : $nama;

        return '"' . (mb_strlen($nama) > 80 ? mb_substr($nama, 0, 77) . '…' : $nama) . '"';
    }

    private static function manajer(bool $heic): ImageManager
    {
        // Imagick untuk HEIC; GD untuk yang lain (selalu ada di image Docker).
        $opsi = ['autoOrientation' => true, 'decodeAnimation' => false, 'strip' => true];

        return $heic ? new ImageManager(new DriverImagick(), ...$opsi) : new ImageManager(new DriverGd(), ...$opsi);
    }

    private static function jenisIsi(string $jalur): string
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($jalur);

        return is_string($mime) ? strtolower($mime) : '';
    }
}
