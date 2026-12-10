<?php

namespace App\Libraries\Hasil;

use App\Libraries\Panel\BerkasBuktiBayar;
use App\Libraries\Panel\RiwayatAdmin;
use App\Libraries\Unggahan;
use App\Models\AdminModel;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;
use GdImage;
use Imagick;
use RuntimeException;
use Throwable;

/**
 * Foto lembar juri per heat (F13-02, K223). Juri mengisi lembar kertas;
 * panel hanya menyimpan fotonya per babak dan seri, boleh beberapa foto.
 * Seri = heat, kelompok start bersama, atau satu daftar lapangan (seri 1;
 * F15-10, K272).
 *
 * - Diterima: JPG, PNG, atau WEBP, paling besar `BATAS_BITA` per foto;
 *   HEIC/HEIF (foto iPhone) diubah ke JPG bila server punya Imagick dengan
 *   dukungan HEIC, selain itu ditolak dengan pesan yang menyebut caranya.
 *   Jenis dibaca dari isi, bukan nama berkas.
 * - Disimpan ulang sebagai JPEG lewat GD: diputar sesuai EXIF, sisi
 *   terpanjang paling besar `SISI` piksel, berkas paling besar
 *   `BATAS_SIMPAN`. Data tambahan foto (lokasi kamera) ikut terbuang. Gambar
 *   kecil `SISI_KECIL` piksel untuk daftar disimpan di sampingnya
 *   (`<nama>_k.jpg`).
 * - Di luar folder publik: `writable/unggahan/lembar-juri/<32 heksa>.jpg`,
 *   folder dasar yang sama dengan bukti bayar, jadi ikut Cadangan lengkap
 *   (`CadanganLengkap::petaFolder()`). Hanya disajikan lewat
 *   `admin/juri/foto/<id>` (admin, juri, dan wasit).
 * - Diunggah akun juri (Lembar juri) atau wasit (Foto lembar hasil di Isian
 *   wasit, F17-45, K373). Juri dan wasit hanya mengganti atau menghapus foto
 *   unggahannya sendiri; admin semua foto (`bolehUbah()`).
 * - Unggah, ganti, dan hapus dicatat di riwayat admin (`RiwayatAdmin`).
 * - Babak dihapus: barisnya ikut terhapus (kunci asing), berkasnya dibuang
 *   `bersihkanYatim()` (dipanggil saat daftar Lembar juri atau Isian wasit
 *   dibuka).
 *
 *     $foto = new FotoLembarJuri();
 *     $foto->unggah(12, 2, $this->request->getFileMultiple('foto'));  // ['tersimpan' => 2, 'galat' => []]
 *     $foto->perSeri(12);         // [2 => [['id' => 5, 'berkas' => 'lembar-juri/….jpg', …]]]
 *     $foto->jalurPenuh('lembar-juri/….jpg', kecil: true);
 */
final class FotoLembarJuri
{
    public const FOLDER = 'lembar-juri';

    public const SISI = 2000;

    public const SISI_KECIL = 480;

    /**
     * Ukuran unggahan paling besar per foto. Foto ponsel biasanya 2–8 MB.
     */
    public const BATAS_BITA = 15 * 1024 * 1024;

    public const BATAS_SIMPAN = 2 * 1024 * 1024;

    /**
     * Paling banyak foto dalam satu kali unggah dan per seri.
     */
    public const SEKALI_UNGGAH = 10;

    public const PER_SERI = 30;

    /**
     * Berkas yang belum dirujuk tabel tidak dibuang sebelum berumur sekian
     * detik, supaya unggahan yang sedang berjalan tidak ikut terhapus.
     */
    private const UMUR_YATIM = 600;

    private const MUTU_KECIL = 75;

    private static ?string $folderDasar = null;

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Untuk uji: ganti folder dasar; `null` kembali mengikuti folder bukti bayar.
     */
    public static function gantiFolderDasar(?string $folder): void
    {
        self::$folderDasar = $folder === null ? null : rtrim($folder, '/\\') . DIRECTORY_SEPARATOR;
    }

    /**
     * Folder induk unggahan di luar `public/` (sama dengan bukti bayar),
     * diakhiri pemisah folder.
     */
    public static function folderDasar(): string
    {
        return self::$folderDasar ?? BerkasBuktiBayar::folderDasar();
    }

    /**
     * Jalur lengkap foto (atau gambar kecilnya), `null` bila bentuk jalurnya
     * tidak sah (mencegah jalur keluar dari folder foto).
     */
    public function jalurPenuh(?string $berkas, bool $kecil = false): ?string
    {
        if ($berkas === null || preg_match('#^' . self::FOLDER . '/([0-9a-f]{32})\.jpg$#D', $berkas, $cocok) !== 1) {
            return null;
        }

        return self::folderDasar() . self::FOLDER . DIRECTORY_SEPARATOR . $cocok[1] . ($kecil ? '_k' : '') . '.jpg';
    }

    /**
     * Satu foto, atau `null`.
     *
     * @return array<string, mixed>|null
     */
    public function cari(int $id): ?array
    {
        $baris = $id < 1 ? null : $this->db->table('foto_lembar_juri')->where('id', $id)->get()->getRowArray();

        return is_array($baris) ? self::bentuk($baris) : null;
    }

    /**
     * Foto satu babak per seri, urut waktu unggah.
     *
     * @return array<int, list<array<string, mixed>>> seri => foto
     */
    public function perSeri(int $babakId): array
    {
        $hasil = [];

        foreach ($this->db->table('foto_lembar_juri')->where('babak_id', $babakId)->orderBy('seri')->orderBy('id')->get()->getResultArray() as $b) {
            $hasil[(int) $b['seri']][] = self::bentuk($b);
        }

        return $hasil;
    }

    /**
     * Jumlah foto per babak (untuk daftar babak).
     *
     * @return array<int, int> babak => jumlah foto
     */
    public function jumlahPerBabak(): array
    {
        $hasil = [];

        foreach ($this->db->table('foto_lembar_juri')->select('babak_id, COUNT(*) AS jumlah')->groupBy('babak_id')->get()->getResultArray() as $b) {
            $hasil[(int) $b['babak_id']] = (int) $b['jumlah'];
        }

        return $hasil;
    }

    /**
     * Apakah akun sesi ini boleh mengganti atau menghapus foto ini: admin
     * semua foto, juri dan wasit hanya unggahannya sendiri (K373).
     *
     * @param array<string, mixed> $foto `cari()`
     */
    public static function bolehUbah(array $foto, string $peran, ?int $adminId): bool
    {
        return match ($peran) {
            AdminModel::PERAN_ADMIN                         => true,
            AdminModel::PERAN_JURI, AdminModel::PERAN_WASIT => $adminId !== null && $foto['admin_id'] === $adminId,
            default                                         => false,
        };
    }

    /**
     * Periksa satu unggahan. `null` bila sah; selain itu pesan ramah.
     */
    public function periksa(?UploadedFile $unggahan): ?string
    {
        if ($unggahan === null || $unggahan->getError() === UPLOAD_ERR_NO_FILE) {
            return 'Belum ada foto yang dipilih. Pilih atau ambil foto lembar juri.';
        }

        $nama = $unggahan->getClientName();
        $kode = $unggahan->getError();

        if ($kode === UPLOAD_ERR_INI_SIZE || $kode === UPLOAD_ERR_FORM_SIZE) {
            return self::dengan($nama, 'Foto terlalu besar. Ukuran paling besar ' . self::BATAS_BITA / 1024 / 1024 . ' MB.');
        }

        $sumber = $unggahan->getTempName();

        if ($kode !== UPLOAD_ERR_OK || $sumber === '' || ! is_file($sumber) || ! (is_uploaded_file($sumber) || self::$folderDasar !== null)) {
            return self::dengan($nama, 'Foto gagal diterima. Coba unggah sekali lagi.');
        }

        $ukuran = (int) filesize($sumber);

        if ($ukuran === 0) {
            return self::dengan($nama, 'Berkas yang dipilih kosong. Pilih foto lain.');
        }

        if ($ukuran > self::BATAS_BITA) {
            return self::dengan($nama, 'Foto terlalu besar. Ukuran paling besar ' . self::BATAS_BITA / 1024 / 1024 . ' MB.');
        }

        return null;
    }

    /**
     * Simpan isi foto (bita JPG, PNG, WEBP, atau HEIC) sebagai JPEG beserta
     * gambar kecilnya.
     *
     * @return array{berkas: string, ukuran: int, lebar: int, tinggi: int}
     *
     * @throws RuntimeException Bila foto tidak sah atau gagal disimpan; pesannya ramah.
     */
    public function simpanIsi(string $isi): array
    {
        $gambar = self::bacaGambar($isi);
        $folder = self::folderDasar() . self::FOLDER;
        $nama   = bin2hex(random_bytes(16));
        $jalur  = self::FOLDER . '/' . $nama . '.jpg';
        $penuh  = (string) $this->jalurPenuh($jalur);
        $kecil  = (string) $this->jalurPenuh($jalur, true);

        try {
            if (! is_dir($folder) && ! @mkdir($folder, 0775, true) && ! is_dir($folder)) {
                throw new RuntimeException('Foto gagal disimpan karena folder unggahan tidak bisa dibuat. Coba lagi.');
            }

            $besar = self::perkecil($gambar, self::SISI);

            if (@file_put_contents($penuh, BerkasBuktiBayar::jpegPalingBesar($besar, self::BATAS_SIMPAN)) === false) {
                throw new RuntimeException('Foto gagal disimpan. Pastikan ruang penyimpanan masih cukup, lalu coba lagi.');
            }

            $lebar  = imagesx($besar);
            $tinggi = imagesy($besar);
            $mini   = self::perkecil($besar, self::SISI_KECIL);

            if (! @imagejpeg($mini, $kecil, self::MUTU_KECIL)) {
                @unlink($penuh);

                throw new RuntimeException('Foto gagal disimpan. Pastikan ruang penyimpanan masih cukup, lalu coba lagi.');
            }
        } finally {
            imagedestroy($gambar);
        }

        clearstatcache(true, $penuh);

        return ['berkas' => $jalur, 'ukuran' => (int) filesize($penuh), 'lebar' => $lebar, 'tinggi' => $tinggi];
    }

    /**
     * Foto untuk Pindai lembar wasit (F17-08), tanpa disimpan: diputar
     * sesuai EXIF, sisi terpanjang paling besar `SISI`, JPEG paling besar
     * `BATAS_SIMPAN`, tanpa data tambahan foto.
     *
     * @throws RuntimeException Bila foto tidak sah; pesannya ramah.
     */
    public function jpegSementara(string $isi): string
    {
        $gambar = self::bacaGambar($isi);

        try {
            return BerkasBuktiBayar::jpegPalingBesar(self::perkecil($gambar, self::SISI), self::BATAS_SIMPAN);
        } finally {
            imagedestroy($gambar);
        }
    }

    /**
     * Isi foto (JPG, PNG, WEBP, atau HEIC) menjadi gambar GD yang sudah diputar sesuai EXIF.
     *
     * @throws RuntimeException
     */
    private static function bacaGambar(string $isi): GdImage
    {
        if (self::heic($isi)) {
            $isi = self::dariHeic($isi);
        }

        $info = $isi === '' ? false : @getimagesizefromstring($isi);

        if ($info === false || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) || $info[0] < 1 || $info[1] < 1) {
            throw new RuntimeException('Berkas ini bukan foto yang bisa dipakai. Unggah foto JPG, PNG, atau WEBP.');
        }

        if ($info[0] * $info[1] > 60_000_000) {
            throw new RuntimeException('Ukuran foto terlalu besar. Ambil ulang dengan resolusi kamera biasa, lalu unggah lagi.');
        }

        Unggahan::cukupkanMemori((int) ($info[0] * $info[1] * 5) + 48 * 1024 * 1024);

        $gambar = @imagecreatefromstring($isi);

        if (! $gambar instanceof GdImage) {
            throw new RuntimeException('Foto tidak bisa dibaca. Pilih foto lain.');
        }

        return BerkasBuktiBayar::putarSesuaiExif($gambar, $isi);
    }

    /**
     * Unggah beberapa foto untuk satu heat. Foto yang salah dilewati dengan
     * pesan; yang benar tetap tersimpan. Dicatat di riwayat.
     *
     * @param list<UploadedFile|null> $unggahan
     *
     * @return array{tersimpan: int, galat: list<string>}
     */
    public function unggah(int $babakId, int $seri, array $unggahan): array
    {
        $unggahan = array_values(array_filter($unggahan, static fn (?UploadedFile $f): bool => $f !== null && $f->getError() !== UPLOAD_ERR_NO_FILE));

        if ($unggahan === []) {
            return ['tersimpan' => 0, 'galat' => ['Belum ada foto yang dipilih. Pilih atau ambil foto lembar juri, lalu tekan Unggah foto.']];
        }

        if (count($unggahan) > self::SEKALI_UNGGAH) {
            return ['tersimpan' => 0, 'galat' => ['Terlalu banyak foto sekaligus. Pilih paling banyak ' . self::SEKALI_UNGGAH . ' foto, lalu unggah sisanya sesudahnya.']];
        }

        $ada = $this->db->table('foto_lembar_juri')->where('babak_id', $babakId)->where('seri', $seri)->countAllResults();

        if ($ada + count($unggahan) > self::PER_SERI) {
            return ['tersimpan' => 0, 'galat' => [ucfirst($this->sebutan($babakId, $seri)) . ' ini sudah punya ' . $ada . ' foto; paling banyak ' . self::PER_SERI . '. Hapus foto yang tidak terpakai dulu.']];
        }

        $pelaku = RiwayatAdmin::pelakuSesi();
        $galat  = [];
        $baru   = 0;

        foreach ($unggahan as $f) {
            $pesan = $this->periksa($f);

            if ($pesan === null) {
                try {
                    $data = $this->simpanIsi((string) file_get_contents($f->getTempName()));
                } catch (RuntimeException $e) {
                    $pesan = self::dengan($f->getClientName(), $e->getMessage());
                }
            }

            if ($pesan !== null) {
                $galat[] = $pesan;

                continue;
            }

            try {
                $this->db->table('foto_lembar_juri')->insert($data + [
                    'babak_id'        => $babakId,
                    'seri'            => $seri,
                    'admin_id'        => $pelaku['id'],
                    'nama_pengunggah' => mb_substr($pelaku['nama'], 0, 100),
                    'diunggah_pada'   => date('Y-m-d H:i:s'),
                ]);
            } catch (Throwable $e) {
                $this->hapusBerkas($data['berkas']);

                throw $e;
            }

            $baru++;
        }

        if ($baru > 0) {
            (new RiwayatAdmin($this->db))->catat(null, RiwayatAdmin::TANPA_ID, RiwayatAdmin::UNGGAH_FOTO_JURI, $baru . ' foto lembar juri diunggah: ' . $this->namaHeat($babakId, $seri) . '.');
        }

        return ['tersimpan' => $baru, 'galat' => $galat];
    }

    /**
     * Ganti berkas satu foto. `null` bila berhasil; selain itu pesan ramah.
     *
     * @param array<string, mixed> $foto `cari()`
     */
    public function ganti(array $foto, ?UploadedFile $unggahan): ?string
    {
        $pesan = $this->periksa($unggahan);

        if ($pesan !== null) {
            return $pesan;
        }

        try {
            $data = $this->simpanIsi((string) file_get_contents($unggahan->getTempName()));
        } catch (RuntimeException $e) {
            return $e->getMessage();
        }

        $pelaku = RiwayatAdmin::pelakuSesi();
        $this->db->table('foto_lembar_juri')->where('id', $foto['id'])->update($data + [
            'nama_pengunggah' => mb_substr($pelaku['nama'], 0, 100),
            'diunggah_pada'   => date('Y-m-d H:i:s'),
        ]);
        $this->hapusBerkas($foto['berkas']);

        (new RiwayatAdmin($this->db))->catat(null, RiwayatAdmin::TANPA_ID, RiwayatAdmin::UNGGAH_FOTO_JURI, 'Foto lembar juri diganti: ' . $this->namaHeat($foto['babak_id'], $foto['seri']) . '.');

        return null;
    }

    /**
     * Hapus satu foto beserta berkasnya, dicatat di riwayat.
     *
     * @param array<string, mixed> $foto `cari()`
     */
    public function hapus(array $foto): void
    {
        $this->db->table('foto_lembar_juri')->where('id', $foto['id'])->delete();
        $this->hapusBerkas($foto['berkas']);

        (new RiwayatAdmin($this->db))->catat(null, RiwayatAdmin::TANPA_ID, RiwayatAdmin::HAPUS_FOTO_JURI, 'Foto lembar juri dihapus: ' . $this->namaHeat($foto['babak_id'], $foto['seri']) . ' (unggahan ' . $foto['nama_pengunggah'] . ').');
    }

    /**
     * Buang berkas foto yang tidak dirujuk tabel lagi (misalnya babaknya
     * sudah dihapus) dan sudah berumur lebih dari `UMUR_YATIM` detik.
     * Hasilnya jumlah berkas yang dibuang.
     */
    public function bersihkanYatim(): int
    {
        $folder = self::folderDasar() . self::FOLDER;

        if (! is_dir($folder)) {
            return 0;
        }

        $dipakai = [];

        foreach ($this->db->table('foto_lembar_juri')->select('berkas')->get()->getResultArray() as $b) {
            $dipakai[basename((string) $b['berkas'], '.jpg')] = true;
        }

        $batas  = time() - self::UMUR_YATIM;
        $jumlah = 0;

        foreach (glob($folder . DIRECTORY_SEPARATOR . '*.jpg') ?: [] as $penuh) {
            $nama = preg_replace('/_k$/', '', basename($penuh, '.jpg'));

            if (! isset($dipakai[$nama]) && (int) @filemtime($penuh) < $batas && @unlink($penuh)) {
                $jumlah++;
            }
        }

        return $jumlah;
    }

    /**
     * "Lari 60 m putra KU 10 · Penyisihan · Heat 2" untuk riwayat; sebutan
     * pembungkus menurut cara start (Kelompok 2, Urutan start, Urutan
     * tampil; F15-10, K272).
     */
    public function namaHeat(int $babakId, int $seri): string
    {
        $babak = (new HasilLomba($this->db))->babak($babakId);
        $nama  = $babak === null ? 'Babak ' . $babakId : $babak['nomor']['nama'] . ' ' . $babak['nomor']['kelompok_umur'] . ' · ' . $babak['nama'];

        return $nama . ' · ' . ($seri === 0 ? 'belum dibagi ke heat' : ($babak === null ? 'Heat ' . $seri : LembarJuri::namaSeri($babak, $seri)));
    }

    /**
     * "heat", "kelompok", atau "daftar" untuk pesan; "heat" bila babak tidak ada.
     */
    private function sebutan(int $babakId, int $seri): string
    {
        $babak = $seri === 0 ? null : (new HasilLomba($this->db))->babak($babakId);

        return $babak === null ? 'heat' : LembarJuri::sebutanSeri($babak);
    }

    private function hapusBerkas(string $berkas): void
    {
        foreach ([false, true] as $kecil) {
            $penuh = $this->jalurPenuh($berkas, $kecil);

            if ($penuh !== null && is_file($penuh)) {
                @unlink($penuh);
            }
        }
    }

    /**
     * @param array<string, mixed> $b baris `foto_lembar_juri`
     *
     * @return array{id: int, babak_id: int, seri: int, berkas: string, ukuran: int, lebar: int, tinggi: int, admin_id: int|null, nama_pengunggah: string, diunggah_pada: string}
     */
    private static function bentuk(array $b): array
    {
        return [
            'id'              => (int) $b['id'],
            'babak_id'        => (int) $b['babak_id'],
            'seri'            => (int) $b['seri'],
            'berkas'          => (string) $b['berkas'],
            'ukuran'          => (int) $b['ukuran'],
            'lebar'           => (int) $b['lebar'],
            'tinggi'          => (int) $b['tinggi'],
            'admin_id'        => $b['admin_id'] === null ? null : (int) $b['admin_id'],
            'nama_pengunggah' => (string) $b['nama_pengunggah'],
            'diunggah_pada'   => (string) $b['diunggah_pada'],
        ];
    }

    private static function dengan(string $nama, string $pesan): string
    {
        return $nama === '' ? $pesan : '"' . mb_substr($nama, 0, 60) . '": ' . $pesan;
    }

    /**
     * Gambar baru dengan sisi terpanjang paling besar `$sisi`, berlatar putih.
     * Gambar asal tidak dibuang.
     */
    private static function perkecil(GdImage $gambar, int $sisi): GdImage
    {
        $lebar  = imagesx($gambar);
        $tinggi = imagesy($gambar);
        $skala  = min(1, $sisi / max($lebar, $tinggi));
        $l      = max(1, (int) round($lebar * $skala));
        $t      = max(1, (int) round($tinggi * $skala));

        $hasil = imagecreatetruecolor($l, $t);
        imagefill($hasil, 0, 0, (int) imagecolorallocate($hasil, 255, 255, 255));
        imagecopyresampled($hasil, $gambar, 0, 0, 0, 0, $l, $t, $lebar, $tinggi);

        return $hasil;
    }

    /**
     * Apakah isi berkas ini HEIC/HEIF (foto iPhone).
     */
    public static function heic(string $isi): bool
    {
        return strlen($isi) > 12 && substr($isi, 4, 4) === 'ftyp' && in_array(substr($isi, 8, 4), ['heic', 'heix', 'hevc', 'hevx', 'heim', 'heis', 'mif1', 'msf1'], true);
    }

    /**
     * Ubah HEIC ke JPEG dengan Imagick bila server mendukungnya.
     *
     * @throws RuntimeException Bila tidak bisa; pesannya menyebut caranya.
     */
    private static function dariHeic(string $isi): string
    {
        $pesan = 'Foto HEIC (iPhone) belum bisa dibaca server ini. Di iPhone, buka Pengaturan > Kamera > Format, pilih "Paling Kompatibel", lalu foto ulang. Bisa juga kirim tangkapan layar fotonya.';

        if (! class_exists(Imagick::class) || Imagick::queryFormats('HEIC') === []) {
            throw new RuntimeException($pesan);
        }

        try {
            $gambar = new Imagick();
            $gambar->readImageBlob($isi);
            $gambar->setImageFormat('jpeg');
            $hasil = $gambar->getImageBlob();
            $gambar->clear();

            return $hasil;
        } catch (Throwable) {
            throw new RuntimeException($pesan);
        }
    }
}
