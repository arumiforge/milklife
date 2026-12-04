<?php

namespace App\Libraries\Galeri;

use App\Libraries\Cadangan\SalinanR2;
use App\Libraries\Unggahan;
use App\Models\GaleriModel;
use AsyncAws\S3\S3Client;
use League\Flysystem\AsyncAwsS3\AsyncAwsS3Adapter;
use League\Flysystem\Filesystem;
use League\Flysystem\FilesystemException;
use League\Flysystem\FilesystemOperator;
use League\Flysystem\Local\LocalFilesystemAdapter;
use RuntimeException;

/**
 * Tempat berkas foto Galeri (F15-01, K267), lewat Flysystem.
 *
 * - `r2`: bucket Cloudflare R2 dari `PengaturanR2Galeri` dengan kunci akses
 *   Pengaturan > Cadangan. Objek `<folder>/galeri/<acak>-besar.webp` dan
 *   `…-kecil.webp`; pengunjung mengambilnya dari `https://<domain>/<objek>`.
 * - `lokal`: bila R2 belum diatur, berkas di `public/unggahan/galeri/<acak>-besar.webp`
 *   (ikut cadangan lengkap seperti unggahan lain).
 *
 * Setiap foto punya dua ukuran WebP (`UKURAN`): `besar` untuk penampil dan
 * unduhan, `kecil` untuk kisi dan daftar pratinjau. Kunci acak tidak pernah
 * dipakai ulang, jadi berkas boleh disimpan tembolok selamanya.
 *
 * Uji mengganti sistem berkas dengan `gantiUntukUji()` (misalnya
 * `InMemoryFilesystemAdapter`) supaya tidak menyentuh R2 atau disk.
 */
final class PenyimpananGaleri
{
    public const LOKAL = 'lokal';

    public const R2 = 'r2';

    /**
     * Sisi terpanjang tiap ukuran dalam piksel.
     *
     * @var array<string, int>
     */
    public const UKURAN = ['besar' => 1600, 'kecil' => 480];

    /**
     * Berkas uji sambungan bucket, di dalam folder.
     */
    public const BERKAS_UJI = 'uji-galeri.txt';

    /**
     * Tembolok peramban dan CDN untuk berkas foto (namanya acak, tidak pernah berubah).
     */
    public const TEMBOLOK = 'public, max-age=31536000, immutable';

    /**
     * Pengganti sistem berkas untuk uji, per penyimpanan.
     *
     * @var array<string, FilesystemOperator>
     */
    private static array $penggantiUji = [];

    /**
     * Pembaca alamat publik pengganti untuk uji: `fn (string $url): ?string`.
     *
     * @var (callable(string): ?string)|null
     */
    private static $pembacaUji;

    /**
     * @var array<string, FilesystemOperator>
     */
    private static array $tembolok = [];

    /**
     * Ganti sistem berkas satu penyimpanan (uji). `null` kembali ke yang asli.
     */
    public static function gantiUntukUji(string $penyimpanan, ?FilesystemOperator $sistem): void
    {
        if ($sistem === null) {
            unset(self::$penggantiUji[$penyimpanan]);
        } else {
            self::$penggantiUji[$penyimpanan] = $sistem;
        }

        self::$tembolok = [];
    }

    /**
     * Ganti pembaca alamat publik (uji uji sambungan). `null` kembali ke cURL.
     *
     * @param (callable(string): ?string)|null $pembaca
     */
    public static function gantiPembacaUji(?callable $pembaca): void
    {
        self::$pembacaUji = $pembaca;
    }

    /**
     * Penyimpanan untuk foto baru: `r2` bila bucket galeri dan kunci akses
     * Cadangan sudah diatur, selain itu `lokal`.
     */
    public static function aktif(): string
    {
        return PengaturanR2Galeri::aktif() ? self::R2 : self::LOKAL;
    }

    /**
     * Kunci acak untuk foto baru di penyimpanan itu.
     *
     * @throws RuntimeException Bila R2 dipilih tetapi belum diatur.
     */
    public static function kunciBaru(string $penyimpanan): string
    {
        $acak = bin2hex(random_bytes(16));

        if ($penyimpanan === self::LOKAL) {
            return $acak;
        }

        return self::pengaturanR2()['folder'] . '/' . GaleriModel::FOLDER . '/' . $acak;
    }

    /**
     * Nama objek atau berkas satu ukuran.
     */
    public static function namaBerkas(string $kunci, string $ukuran): string
    {
        return $kunci . '-' . $ukuran . '.webp';
    }

    /**
     * Alamat publik satu ukuran foto, atau `null` bila R2 tidak diatur lagi.
     */
    public static function alamat(string $penyimpanan, string $kunci, string $ukuran): ?string
    {
        $nama = self::namaBerkas($kunci, $ukuran);

        if ($penyimpanan === self::LOKAL) {
            return base_url('unggahan/' . GaleriModel::FOLDER . '/' . rawurlencode($nama));
        }

        $pengaturan = PengaturanR2Galeri::pengaturan();

        if ($pengaturan === null) {
            return null;
        }

        return 'https://' . $pengaturan['domain'] . '/' . implode('/', array_map('rawurlencode', explode('/', $nama)));
    }

    /**
     * Asal (`https://domain`) foto R2 untuk Content Security Policy, atau `null`.
     */
    public static function asalR2(): ?string
    {
        $pengaturan = PengaturanR2Galeri::pengaturan();

        return $pengaturan === null ? null : 'https://' . $pengaturan['domain'];
    }

    /**
     * Tulis semua ukuran satu foto.
     *
     * @param array<string, string> $isi ukuran => isi WebP
     *
     * @throws RuntimeException Bila penyimpanan gagal; ukuran yang sudah tertulis dihapus lagi.
     */
    public static function tulis(string $penyimpanan, string $kunci, array $isi): void
    {
        $sistem   = self::sistem($penyimpanan);
        $tertulis = [];

        try {
            foreach ($isi as $ukuran => $data) {
                $sistem->write(self::namaBerkas($kunci, $ukuran), $data, [
                    'ContentType'  => 'image/webp',
                    'CacheControl' => self::TEMBOLOK,
                ]);
                $tertulis[] = $ukuran;
            }
        } catch (FilesystemException $e) {
            log_message('error', 'Foto galeri gagal ditulis ke ' . $penyimpanan . ': ' . $e->getMessage());

            foreach ($tertulis as $ukuran) {
                self::hapusSatu($sistem, self::namaBerkas($kunci, $ukuran));
            }

            throw new RuntimeException($penyimpanan === self::R2
                ? 'Foto gagal dikirim ke Cloudflare R2. Periksa sambungan di Pengaturan > Galeri, lalu unggah lagi.'
                : 'Foto gagal disimpan di server. Coba unggah lagi.');
        }
    }

    /**
     * Hapus semua ukuran satu foto. Kegagalan hanya dicatat di log.
     *
     * Di R2 hanya objek di folder server ini yang dihapus, jadi server lain
     * yang mengimpor data dari sini (misalnya staging) tidak bisa menghapus
     * foto produksi di bucket yang sama.
     */
    public static function hapus(string $penyimpanan, string $kunci): void
    {
        if ($penyimpanan === self::R2) {
            $pengaturan = PengaturanR2Galeri::pengaturan();

            if ($pengaturan === null || ! str_starts_with($kunci, $pengaturan['folder'] . '/')) {
                return;
            }
        }

        try {
            $sistem = self::sistem($penyimpanan);
        } catch (RuntimeException $e) {
            log_message('warning', 'Foto galeri tidak dihapus dari ' . $penyimpanan . ': ' . $e->getMessage());

            return;
        }

        foreach (array_keys(self::UKURAN) as $ukuran) {
            self::hapusSatu($sistem, self::namaBerkas($kunci, $ukuran));
        }
    }

    /**
     * Isi satu ukuran foto (untuk tombol Unduh), atau `null` bila tidak ada.
     */
    public static function baca(string $penyimpanan, string $kunci, string $ukuran): ?string
    {
        try {
            return self::sistem($penyimpanan)->read(self::namaBerkas($kunci, $ukuran));
        } catch (FilesystemException|RuntimeException $e) {
            log_message('warning', 'Foto galeri tidak terbaca: ' . $e->getMessage());

            return null;
        }
    }

    /**
     * Apakah satu ukuran foto ada (uji dan pemeriksaan).
     */
    public static function ada(string $penyimpanan, string $kunci, string $ukuran): bool
    {
        try {
            return self::sistem($penyimpanan)->fileExists(self::namaBerkas($kunci, $ukuran));
        } catch (FilesystemException|RuntimeException) {
            return false;
        }
    }

    /**
     * Sistem berkas satu penyimpanan.
     *
     * @throws RuntimeException Bila R2 belum diatur.
     */
    public static function sistem(string $penyimpanan): FilesystemOperator
    {
        if (isset(self::$penggantiUji[$penyimpanan])) {
            return self::$penggantiUji[$penyimpanan];
        }

        if ($penyimpanan === self::LOKAL) {
            $akar = Unggahan::folderDasar() . GaleriModel::FOLDER;

            return self::$tembolok['lokal:' . $akar] ??= new Filesystem(new LocalFilesystemAdapter($akar));
        }

        return self::sistemR2(self::pengaturanR2());
    }

    /**
     * Sistem berkas bucket R2 dari pengaturan (tersimpan atau isian yang sedang diperiksa).
     *
     * @param array{bucket: string, domain: string, folder: string} $pengaturan
     *
     * @throws RuntimeException Bila kunci akses Cadangan belum diatur atau tidak bisa dibuka.
     */
    public static function sistemR2(array $pengaturan): FilesystemOperator
    {
        if (isset(self::$penggantiUji[self::R2])) {
            return self::$penggantiUji[self::R2];
        }

        $kredensial = SalinanR2::kredensial();

        if ($kredensial === null) {
            throw new RuntimeException('Kunci akses Cloudflare R2 belum diatur. Isi dulu di Pengaturan > Cadangan, bagian Salinan ke Cloudflare R2.');
        }

        $kunci = 'r2:' . $kredensial['id_akun'] . ':' . $kredensial['kunci_id'] . ':' . $pengaturan['bucket'];

        return self::$tembolok[$kunci] ??= new Filesystem(new AsyncAwsS3Adapter(
            new S3Client([
                'endpoint'          => 'https://' . $kredensial['id_akun'] . '.r2.cloudflarestorage.com',
                'region'            => 'auto',
                'accessKeyId'       => $kredensial['kunci_id'],
                'accessKeySecret'   => $kredensial['rahasia'],
                'pathStyleEndpoint' => true,
                'sendChunkedBody'   => false,
            ]),
            $pengaturan['bucket'],
        ));
    }

    /**
     * Baca alamat `https://` (uji domain publik), `null` bila gagal.
     */
    public static function bacaAlamat(string $url): ?string
    {
        if (self::$pembacaUji !== null) {
            return (self::$pembacaUji)($url);
        }

        $curl = curl_init($url);

        if ($curl === false) {
            return null;
        }

        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_PROTOCOLS      => CURLPROTO_HTTPS,
            CURLOPT_HTTPHEADER     => ['Cache-Control: no-cache'],
        ]);
        $isi    = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);

        return is_string($isi) && $status === 200 ? $isi : null;
    }

    /**
     * @return array{bucket: string, domain: string, folder: string}
     *
     * @throws RuntimeException
     */
    private static function pengaturanR2(): array
    {
        $pengaturan = PengaturanR2Galeri::pengaturan();

        if ($pengaturan === null) {
            throw new RuntimeException('Bucket foto Galeri di Cloudflare R2 belum diatur. Isi di Pengaturan > Galeri, bagian Penyimpanan foto.');
        }

        return $pengaturan;
    }

    private static function hapusSatu(FilesystemOperator $sistem, string $nama): void
    {
        try {
            $sistem->delete($nama);
        } catch (FilesystemException $e) {
            log_message('warning', 'Berkas foto galeri ' . $nama . ' gagal dihapus: ' . $e->getMessage());
        }
    }
}
