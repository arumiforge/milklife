<?php

namespace App\Libraries\Flyer;

use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;
use ZipArchive;

/**
 * Berkas unduhan flyer (F14-07, K242): satu gambar langsung JPG, lebih dari
 * satu gambar dikemas ZIP (`<nama>_1.jpg`, `<nama>_2.jpg`, … atau nama
 * bagian sendiri, misalnya per heat).
 *
 *     $berkas = BerkasFlyer::dariGambar('Flyer_Jadwal_20261209_MilkLifeAthleticsChallenge_2026', $jpg);
 *     $berkas->nama;    // '…_2026.jpg' atau '…_2026.zip'
 *     return $berkas->tanggapan($this->response);
 */
final class BerkasFlyer
{
    public const JPG = 'image/jpeg';

    public const ZIP = 'application/zip';

    public function __construct(
        public readonly string $nama,
        public readonly string $jenis,
        public readonly string $isi,
    ) {
    }

    /**
     * @param string        $dasar  nama berkas tanpa akhiran
     * @param list<string>  $jpg    isi JPG per gambar, paling sedikit satu
     * @param list<string>  $bagian akhiran nama tiap gambar di ZIP; kosong = 1, 2, 3, …
     */
    public static function dariGambar(string $dasar, array $jpg, array $bagian = []): self
    {
        if ($jpg === []) {
            throw new RuntimeException('Tidak ada gambar flyer.');
        }

        if (count($jpg) === 1) {
            return new self($dasar . '.jpg', self::JPG, $jpg[0]);
        }

        $sementara = tempnam(WRITEPATH . 'cache', 'flyer-');

        if ($sementara === false) {
            throw new RuntimeException('Folder writable/cache tidak bisa ditulisi.');
        }

        try {
            $zip = new ZipArchive();

            if ($zip->open($sementara, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Berkas ZIP flyer tidak bisa dibuat.');
            }

            foreach (array_values($jpg) as $i => $isi) {
                $nama = $dasar . '_' . ($bagian[$i] ?? (string) ($i + 1)) . '.jpg';
                $zip->addFromString($nama, $isi);
                // JPG sudah dimampatkan; disimpan apa adanya supaya cepat.
                $zip->setCompressionName($nama, ZipArchive::CM_STORE);
            }

            $zip->close();

            return new self($dasar . '.zip', self::ZIP, (string) file_get_contents($sementara));
        } finally {
            @unlink($sementara);
        }
    }

    public function tanggapan(ResponseInterface $tanggapan, string $cache = 'no-store'): ResponseInterface
    {
        return $tanggapan
            ->setContentType($this->jenis, '')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $this->nama . '"')
            ->setHeader('Cache-Control', $cache)
            ->setBody($this->isi);
    }
}
