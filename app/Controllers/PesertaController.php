<?php

namespace App\Controllers;

use App\Libraries\IsiHalamanDepan;
use App\Libraries\PesertaPublik;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Halaman Peserta publik (`/peserta`, F9-12): siswa dan official memastikan
 * namanya terdaftar dan melihat nomor atlet serta nomor lombanya.
 *
 * - Alamat bersih (F15-41, K307 butir 4, K312): saringan sebagai segmen jalur
 *   `peserta[/<ku>[/<nomor lomba>]][/putra|putri][/<halaman>]`, misalnya
 *   `/peserta/ku-10/putri/2` atau `/peserta/ku-12/lari-60-m-putri`; teks cari
 *   `?cari=` hanya bila diisi. Alamat lama berkueri (`?q=&ku=&jk=&nomor=`,
 *   `?halaman=2`, juga yang tersebar di WhatsApp) dan formulir yang dikirim
 *   tanpa skrip dialihkan permanen (301) ke bentuk bersih; segmen yang tidak
 *   dikenal 404.
 *
 * - Hanya pendaftaran Lunas; data dari `App\Libraries\PesertaPublik`, yang
 *   tidak pernah membaca NISN, tanggal lahir, foto, atau data official.
 * - `index` merender halaman dengan saringan dari GET di server, jadi tetap
 *   bekerja tanpa JavaScript. Permintaan dari `aset/js/peserta.js` ke alamat
 *   yang sama (kepala `X-Requested-With: XMLHttpRequest`) hanya mendapat
 *   potongan HTML hasilnya (`peserta/_hasil`), supaya saringan berganti tanpa
 *   memuat ulang halaman (K244). `Vary` menjaga tembolok tidak mencampur
 *   keduanya.
 * - Dibatasi `throttler` per alamat IP, seperti Cek Pendaftaran.
 * - Selama sakelar `HalamanDepan.tampil_peserta` mati (bawaan), 404.
 * - Halaman memuat nama anak: mesin pencari diminta tidak mengindeksnya.
 */
class PesertaController extends BaseController
{
    /**
     * Batas permintaan (halaman dan potongan) per alamat IP per menit. Pencarian
     * langsung mengirim satu permintaan tiap jeda ketik, jadi lebih longgar
     * dari Cek Pendaftaran.
     */
    public const BATAS_PERMINTAAN = 60;

    public const PESAN_BATAS = 'Terlalu banyak pencarian dalam satu menit. Tunggu sebentar, lalu coba lagi.';

    /**
     * Sakelar tampil halaman Peserta dari Pengaturan > Halaman depan.
     */
    public static function tampil(): bool
    {
        return (bool) setting('HalamanDepan.tampil_peserta');
    }

    /**
     * Kunci kueri bentuk lama (sebelum F15-41) yang dialihkan ke alamat bersih.
     */
    public const KUERI_LAMA = ['q', 'ku', 'jk', 'nomor', 'halaman'];

    /**
     * @param string ...$segmen segmen jalur sesudah `peserta/`, misalnya `ku-10`, `putri`, `2`
     */
    public function index(string ...$segmen): ResponseInterface
    {
        $this->pastikanTampil();

        $peserta = new PesertaPublik();
        $pilihan = $peserta->pilihan();
        $peta    = PesertaPublik::peta($pilihan);
        $jalur   = PesertaPublik::dariSegmen(array_map(strtolower(...), $segmen), $peta);

        if ($jalur === null) {
            throw PageNotFoundException::forPageNotFound('Saringan peserta tidak dikenal.');
        }

        // Kueri (alamat lama atau formulir tanpa skrip) menimpa segmen jalur.
        $get    = $this->request->getGet();
        $saring = PesertaPublik::saringan(array_merge($jalur, array_intersect_key($get, array_flip([...self::KUERI_LAMA, 'cari']))));

        // Permintaan skrip tidak dialihkan: skrip selalu meminta alamat bersih.
        if (! $this->request->isAJAX() && $this->perluDialihkan($segmen, $get, $saring, $peta)) {
            return redirect()->to(PesertaPublik::alamat($saring, $peta, $saring['halaman']), 301);
        }

        $lolos = $this->lolosBatas();

        $this->response->setHeader('X-Robots-Tag', 'noindex')->setHeader('Vary', 'X-Requested-With');

        if (! $lolos) {
            $this->response->setStatusCode(429)->setHeader('Retry-After', '60');
        }

        $hasil = $lolos ? $peserta->cari($saring) : null;

        if ($this->request->isAJAX()) {
            return $this->response->setBody(view('peserta/_hasil', ['saring' => $saring, 'hasil' => $hasil, 'peta' => $peta]));
        }

        return $this->response->setBody(view('peserta/index', [
            'namaAcara' => (new IsiHalamanDepan())->acara()['nama'],
            'saring'    => $saring,
            'pilihan'   => $pilihan,
            'peta'      => $peta,
            'hasil'     => $hasil,
        ]));
    }

    /**
     * Alamat halaman ini bukan bentuk bersihnya (F15-41): ada kueri bentuk
     * lama (`q`, `ku`, `jk`, `nomor`, `halaman`, termasuk yang kosong dari
     * formulir tanpa skrip), `cari` kosong atau belum rapi, atau segmen jalur
     * yang ditulis lain (huruf besar, halaman 1, saringan yang tidak ada).
     *
     * @param list<string>                                                                      $segmen
     * @param array<string, mixed>                                                              $get
     * @param array{q: string, ku: int|null, nomor: int|null, jk: string|null, halaman: int} $saring
     * @param array{ku: array<int, string>, nomor: array<int, array{ku: int, penggal: string}>} $peta
     */
    private function perluDialihkan(array $segmen, array $get, array $saring, array $peta): bool
    {
        if (array_intersect_key($get, array_flip(self::KUERI_LAMA)) !== []) {
            return true;
        }

        if (array_key_exists('cari', $get) && $get['cari'] !== $saring['q']) {
            return true;
        }

        return implode('/', ['peserta', ...$segmen]) !== PesertaPublik::jalur($saring, $peta, $saring['halaman']);
    }

    private function pastikanTampil(): void
    {
        if (! self::tampil()) {
            throw PageNotFoundException::forPageNotFound();
        }
    }

    private function lolosBatas(): bool
    {
        return service('throttler')->check('peserta-' . hash('sha256', $this->request->getIPAddress()), self::BATAS_PERMINTAAN, MINUTE);
    }
}
