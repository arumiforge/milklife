<?php

namespace App\Libraries\Galeri;

use App\Libraries\Cadangan\SalinanR2;
use CodeIgniter\Database\BaseConnection;
use League\Flysystem\FilesystemException;
use RuntimeException;

/**
 * Bucket Cloudflare R2 untuk foto Galeri (F15-01, K267), diatur admin di
 * Pengaturan > Galeri.
 *
 * Kunci akses (ID akun, Access Key ID, Secret Access Key) memakai yang sudah
 * tersimpan di Pengaturan > Cadangan (`SalinanR2::kredensial()`); di sini hanya
 * nama bucket, domain publik bucket, dan folder. Tabel `galeri_r2` (satu
 * baris) tidak ikut cadangan panel, sama seperti `salinan_r2`.
 *
 * Bucket harus terhubung ke domain publik di dasbor Cloudflare (Custom
 * Domain, misalnya `foto.mac2026.web.id`), karena pengunjung mengambil foto
 * langsung dari sana lewat CDN Cloudflare, bukan lewat server web ini.
 *
 *     PengaturanR2Galeri::pengaturan(); // ['bucket' => …, 'domain' => …, 'folder' => …] atau null
 *     PengaturanR2Galeri::aktif();      // bucket diatur dan kunci akses Cadangan ada
 */
final class PengaturanR2Galeri
{
    public const TABEL = 'galeri_r2';

    public const POLA_DOMAIN = '/^(?=.{4,253}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/D';

    /**
     * Pengaturan tersimpan, atau `null` bila belum diatur.
     *
     * @return array{bucket: string, domain: string, folder: string, diubah_pada: string|null}|null
     */
    public static function pengaturan(?BaseConnection $db = null): ?array
    {
        $baris = ($db ?? db_connect())->table(self::TABEL)->where('id', 1)->get()->getRowArray();

        if (! is_array($baris)) {
            return null;
        }

        return [
            'bucket'      => (string) $baris['bucket'],
            'domain'      => (string) $baris['domain'],
            'folder'      => (string) $baris['folder'],
            'diubah_pada' => $baris['diubah_pada'] === null ? null : (string) $baris['diubah_pada'],
        ];
    }

    /**
     * Foto baru disimpan ke R2: bucket galeri diatur dan kunci akses Cadangan ada.
     */
    public static function aktif(): bool
    {
        return self::pengaturan() !== null && SalinanR2::pengaturan() !== null;
    }

    /**
     * Domain dari isian admin: `https://`, garis miring, dan spasi dibuang,
     * huruf kecil.
     */
    public static function rapikanDomain(string $isian): string
    {
        $isian = strtolower(trim($isian));
        $isian = (string) preg_replace('#^https?://#', '', $isian);

        return rtrim($isian, '/');
    }

    /**
     * Periksa isian. Hasilnya data rapi dan pesan galat per kotak.
     *
     * @param array{bucket?: string, domain?: string, folder?: string} $isian
     *
     * @return array{0: array{bucket: string, domain: string, folder: string}, 1: array<string, string>}
     */
    public static function periksaIsian(array $isian): array
    {
        $bucket = strtolower(trim($isian['bucket'] ?? ''));
        $domain = self::rapikanDomain($isian['domain'] ?? '');
        $folder = strtolower(trim($isian['folder'] ?? '', " /\t"));
        $folder = $folder === '' ? SalinanR2::folderBawaan() : $folder;
        $galat  = [];

        if (preg_match(SalinanR2::POLA_BUCKET, $bucket) !== 1) {
            $galat['bucket'] = 'Nama bucket belum benar. Salin namanya dari dasbor Cloudflare R2: huruf kecil, angka, dan tanda hubung, 3 sampai 63 huruf.';
        }

        if (preg_match(self::POLA_DOMAIN, $domain) !== 1 || str_ends_with($domain, '.r2.cloudflarestorage.com')) {
            $galat['domain'] = 'Domain foto belum benar. Tulis domain publik bucket yang sudah dihubungkan di dasbor Cloudflare, misalnya foto.mac2026.web.id.';
        }

        if (preg_match(SalinanR2::POLA_FOLDER, $folder) !== 1) {
            $galat['folder'] = 'Folder belum benar. Pakai huruf kecil, angka, titik, atau tanda hubung tanpa spasi, misalnya mac2026.web.id.';
        }

        return [['bucket' => $bucket, 'domain' => $domain, 'folder' => $folder], $galat];
    }

    /**
     * @param array{bucket: string, domain: string, folder: string} $data Sudah diperiksa.
     */
    public static function simpan(array $data): void
    {
        $db   = db_connect();
        $baru = ['bucket' => $data['bucket'], 'domain' => $data['domain'], 'folder' => $data['folder'], 'diubah_pada' => date('Y-m-d H:i:s')];

        if (self::pengaturan($db) === null) {
            $db->table(self::TABEL)->insert(['id' => 1] + $baru);
        } else {
            $db->table(self::TABEL)->where('id', 1)->update($baru);
        }
    }

    public static function hapus(): void
    {
        db_connect()->table(self::TABEL)->where('id', 1)->delete();
    }

    /**
     * Coba isian sebelum disimpan: tulis berkas uji ke `<folder>/uji-galeri.txt`
     * di bucket, lalu baca lagi lewat domain publik.
     *
     * @param array{bucket: string, domain: string, folder: string} $data
     *
     * @return string|null `null` bila domain publik juga terbaca; selain itu
     *                     peringatan (bucket bisa ditulis, tetapi domain belum
     *                     menyajikan berkasnya).
     *
     * @throws RuntimeException Bila bucket tidak bisa ditulis.
     */
    public static function periksaSambungan(array $data): ?string
    {
        $kunci = $data['folder'] . '/' . PenyimpananGaleri::BERKAS_UJI;
        $isi   = 'Uji sambungan Galeri MilkLife ' . date('Y-m-d H:i:s') . "\n";

        $sistem = PenyimpananGaleri::sistemR2($data);

        try {
            $sistem->write($kunci, $isi, ['ContentType' => 'text/plain; charset=utf-8']);
        } catch (FilesystemException $e) {
            log_message('warning', 'Uji tulis bucket Galeri gagal: ' . $e->getMessage());

            throw new RuntimeException('Bucket "' . $data['bucket'] . '" tidak bisa ditulis. Pastikan nama bucket benar dan token di Pengaturan > Cadangan punya izin Object Read & Write untuk bucket ini.');
        }

        $terbaca = PenyimpananGaleri::bacaAlamat('https://' . $data['domain'] . '/' . $kunci);

        if ($terbaca === null || trim($terbaca) !== trim($isi)) {
            return 'Bucket bisa ditulis, tetapi berkas uji belum terbaca dari https://' . $data['domain'] . '. Periksa apakah domain ini sudah dihubungkan ke bucket "' . $data['bucket'] . '" di dasbor Cloudflare (R2 > bucket > Settings > Custom Domains) dan statusnya Active. Foto baru tetap disimpan ke R2, tetapi belum tampil sampai domainnya aktif.';
        }

        return null;
    }
}
