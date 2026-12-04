<?php

namespace App\Controllers;

use App\Libraries\Galeri\AlbumFoto;
use App\Libraries\Galeri\PenyimpananGaleri;
use App\Libraries\IsiHalamanDepan;
use App\Models\GaleriFotoModel;
use App\Models\GaleriModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Halaman Galeri publik.
 *
 * - `/galeri` (F9-06, K140 butir 11): kartu bersampul. Album tautan membuka
 *   Instagram atau Google Drive panitia di tab baru; album foto (F15-01,
 *   K267) membuka halaman albumnya.
 * - `/galeri/<slug>[/<id foto>]`: penampil foto di dalam halaman (foto besar,
 *   keterangan, sebelumnya/berikutnya, daftar pratinjau di kanan, putar
 *   otomatis, layar penuh, unduh, bagikan). Alamat ber-id foto membuka foto
 *   itu dan memberi pratinjau tautan bergambar foto itu.
 * - `/galeri/<slug>/<id foto>/unduh`: foto ukuran besar sebagai lampiran.
 * - Hanya album dan foto yang aktif. Selama sakelar `Galeri.tampil` mati
 *   (bawaan), semuanya 404 dan butir Galeri di menu tidak tampil
 *   (`App\Libraries\MenuPublik::bilahAtas()`).
 */
class GaleriController extends BaseController
{
    /**
     * Sakelar tampil halaman Galeri dari Pengaturan > Galeri.
     */
    public static function tampil(): bool
    {
        return (bool) setting('Galeri.tampil');
    }

    public function index(): string
    {
        $this->pastikanTampil();
        $this->izinkanGambarR2();

        return view('galeri/index', [
            'namaAcara' => (new IsiHalamanDepan())->acara()['nama'],
            'album'     => model(GaleriModel::class)->publik(),
        ]);
    }

    public function album(string $slug, ?string $idFoto = null): ResponseInterface|string
    {
        $this->pastikanTampil();

        $album = model(GaleriModel::class)->albumFotoPublik($slug);
        $foto  = $album === null ? [] : (new AlbumFoto())->untukPenampil($album);

        if ($album === null || $foto === []) {
            throw PageNotFoundException::forPageNotFound();
        }

        $indeks = 0;

        if ($idFoto !== null) {
            $cari = array_search((int) $idFoto, array_column($foto, 'id'), true);

            if ($cari === false) {
                // Foto sudah dihapus atau disembunyikan: buka awal album.
                return redirect()->to(site_url('galeri/' . $album['slug']), 302);
            }

            $indeks = (int) $cari;
        }

        $this->izinkanGambarR2();

        return view('galeri/album', [
            'namaAcara' => (new IsiHalamanDepan())->acara()['nama'],
            'album'     => $album,
            'foto'      => $foto,
            'indeks'    => $indeks,
            'dipilih'   => $idFoto !== null,
        ]);
    }

    public function unduh(string $slug, string $idFoto): ResponseInterface
    {
        $this->pastikanTampil();

        $album = model(GaleriModel::class)->albumFotoPublik($slug);
        $baris = $album === null ? null : model(GaleriFotoModel::class)->milik((int) $album['id'], (int) $idFoto);

        if ($album === null || $baris === null || (int) $baris['aktif'] !== 1) {
            throw PageNotFoundException::forPageNotFound();
        }

        $isi = PenyimpananGaleri::baca((string) $baris['penyimpanan'], (string) $baris['kunci'], 'besar');

        if ($isi === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $nomor = array_search((int) $baris['id'], array_column((new AlbumFoto())->untukPenampil($album), 'id'), true);
        $nama  = $album['slug'] . '-' . str_pad((string) (($nomor === false ? 0 : $nomor) + 1), 3, '0', STR_PAD_LEFT) . '.webp';

        return $this->response
            ->setHeader('Content-Type', 'image/webp')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $nama . '"')
            ->setHeader('Cache-Control', 'public, max-age=86400')
            ->setHeader('X-Robots-Tag', 'noindex')
            ->setBody($isi);
    }

    private function pastikanTampil(): void
    {
        if (! self::tampil()) {
            throw PageNotFoundException::forPageNotFound();
        }
    }

    /**
     * Foto di Cloudflare R2 berasal dari domain foto, jadi domain itu
     * diizinkan untuk gambar di Content Security Policy halaman ini.
     */
    private function izinkanGambarR2(): void
    {
        $asal = PenyimpananGaleri::asalR2();

        if ($asal !== null) {
            $this->response->getCSP()->addImageSrc($asal);
        }
    }
}
