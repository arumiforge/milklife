<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Notifikasi\IsiNotifikasi;
use App\Libraries\Notifikasi\KirimNotifikasi;
use App\Libraries\Notifikasi\KunciVapid;
use App\Libraries\Notifikasi\LanggananNotifikasi;
use CodeIgniter\HTTP\RedirectResponse;
use RuntimeException;
use Throwable;

/**
 * Konten > Notifikasi: `/admin/notifikasi` (F12-05, K201).
 *
 * - `index`: jumlah perangkat yang berlangganan, formulir judul (≤ 60
 *   huruf), isi (≤ 180), dan tautan opsional ke halaman situs ini dengan
 *   pratinjau (`aset/js/admin-notifikasi.js`), lalu riwayat kiriman
 *   berhalaman (`?halaman=`). Tanpa kunci VAPID halaman hanya menjelaskan
 *   cara menyalakannya.
 * - `kirim`: kirim ke semua langganan saat itu juga (`KirimNotifikasi`,
 *   dibatasi waktu), dengan konfirmasi `data-konfirmasi` di formulir.
 */
class NotifikasiController extends BaseController
{
    private const ALAMAT = 'admin/notifikasi';

    public function index(): string
    {
        return $this->tampilkan(['judul' => '', 'isi' => '', 'tautan' => '']);
    }

    public function kirim(): RedirectResponse|string
    {
        if (! KunciVapid::aktif()) {
            return redirect()->to(self::ALAMAT)->with('pesan_galat', 'Notifikasi belum dinyalakan di server ini, jadi belum bisa dikirim.');
        }

        $isian = [
            'judul'  => (string) $this->request->getPost('judul'),
            'isi'    => (string) $this->request->getPost('isi'),
            'tautan' => (string) $this->request->getPost('tautan'),
        ];
        [$data, $galat] = IsiNotifikasi::periksa($isian);

        if ($galat !== []) {
            return $this->tampilkan($isian, $galat);
        }

        if ((new LanggananNotifikasi())->jumlah() === 0) {
            return $this->tampilkan($isian, ['kirim' => 'Belum ada perangkat yang mengizinkan notifikasi, jadi belum ada yang bisa dikirimi.']);
        }

        try {
            $hasil = (new KirimNotifikasi())->kirim($data);
        } catch (RuntimeException $e) {
            return $this->tampilkan($isian, ['kirim' => $e->getMessage()]);
        } catch (Throwable $e) {
            log_message('error', 'Kirim notifikasi gagal: {pesan}', ['pesan' => $e->getMessage()]);

            return $this->tampilkan($isian, ['kirim' => 'Notifikasi belum terkirim karena server tidak bisa menghubungi layanan notifikasi. Coba lagi beberapa menit lagi.']);
        }

        return redirect()->to(self::ALAMAT . '#riwayat-notifikasi')->with('pesan_jendela', pesan_jendela(
            'Notifikasi dikirim',
            array_values(array_filter([
                $hasil['terkirim'] . ' perangkat menerima notifikasi',
                $hasil['gagal'] > 0 ? $hasil['gagal'] . ' perangkat belum bisa dikirimi' : '',
                $hasil['dihapus'] > 0 ? $hasil['dihapus'] . ' langganan lama dihapus' : '',
                $hasil['lewat'] > 0 ? $hasil['lewat'] . ' perangkat belum sempat dikirimi' : '',
            ])),
            $hasil['gagal'] + $hasil['lewat'] > 0 ? 'peringatan' : 'sukses',
            self::ringkasan($hasil),
        ));
    }

    /**
     * @param array{terkirim: int, gagal: int, dihapus: int, lewat: int} $hasil
     */
    public static function ringkasan(array $hasil): string
    {
        $kalimat = ['Notifikasi terkirim ke ' . $hasil['terkirim'] . ' perangkat.'];

        if ($hasil['gagal'] > 0) {
            $kalimat[] = $hasil['gagal'] . ' perangkat belum bisa dikirimi; langganannya tetap disimpan untuk kiriman berikutnya.';
        }

        if ($hasil['dihapus'] > 0) {
            $kalimat[] = $hasil['dihapus'] . ' langganan yang sudah tidak berlaku dihapus.';
        }

        if ($hasil['lewat'] > 0) {
            $kalimat[] = $hasil['lewat'] . ' perangkat belum sempat dikirimi karena waktu pengiriman habis.';
        }

        return implode(' ', $kalimat);
    }

    /**
     * @param array{judul: string, isi: string, tautan: string} $isian
     * @param array<string, string>                              $galat
     */
    private function tampilkan(array $isian, array $galat = []): string
    {
        $aktif = KunciVapid::aktif();

        return view('admin/notifikasi/index', [
            'aktif'     => $aktif,
            'pelanggan' => $aktif ? (new LanggananNotifikasi())->jumlah() : 0,
            'isian'     => $isian,
            'galat'     => $galat,
            'riwayat'   => (new KirimNotifikasi())->riwayat((int) $this->request->getGet('halaman')),
        ]);
    }
}
