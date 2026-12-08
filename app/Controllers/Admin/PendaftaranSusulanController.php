<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Panel\KirimanUbah;
use App\Libraries\Panel\PendaftaranSusulan;
use App\Libraries\Pendaftaran\DataIndukPendaftaran;
use App\Libraries\Pendaftaran\SimpanPendaftaran;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Pendaftaran susulan buatan admin (F14-18, K258): `admin/pendaftaran-susulan`.
 *
 * - `index`: daftar pendaftaran susulan dan tombol Buat pendaftaran susulan.
 * - `buat`: formulir (halaman Ubah pendaftaran dalam mode baru); `?dari=<id>`
 *   mengisikan data sekolah pendaftaran itu.
 * - `simpan`: dengan `pratinjau=1` (dari `aset/js/admin-ubah-pendaftaran.js`)
 *   hanya memeriksa dan menjawab JSON seperti `PendaftaranController::perbarui()`;
 *   tanpa itu menyimpan (`SimpanPendaftaran::simpanSusulan()`). Skrip
 *   mengirim keduanya sebagai badan JSON (F15-07, `KirimanUbah`): simpan
 *   yang berhasil menjawab `{alamat}` rincian pendaftaran baru (pesan kilat
 *   di sesi), yang gagal `{galat, csrf}` (422). Kiriman formulir biasa (masa
 *   peralihan) dialihkan ke rincian, atau formulir ditampilkan ulang dengan
 *   galat.
 *
 * Hanya peran admin: akun juri dan wasit ditolak `AdminFilter` seperti
 * halaman admin lain.
 */
class PendaftaranSusulanController extends BaseController
{
    public const ALAMAT = 'admin/pendaftaran-susulan';

    public const PESAN_KOSONG = 'Belum ada pendaftaran susulan. Tekan Buat pendaftaran susulan untuk menambahkan atlet setelah pendaftaran tutup.';

    private const PESAN_SIBUK = 'Data sedang dipakai admin lain pada saat yang sama. Tunggu beberapa detik, lalu coba lagi.';

    public function index(): string
    {
        return view('admin/pendaftaran_susulan/index', [
            'daftar' => (new PendaftaranSusulan())->daftar(),
        ]);
    }

    public function buat(): string
    {
        $dari = $this->request->getGet('dari');

        return $this->formulir(null, [], is_string($dari) && ctype_digit($dari) ? (int) $dari : null);
    }

    public function simpan(): RedirectResponse|ResponseInterface|string
    {
        $json = KirimanUbah::json($this->request);
        $post = KirimanUbah::baca($this->request);

        if ($post === null) {
            return $this->jawabJson(400, ['status' => 'tidak_sah', 'pesan' => KirimanUbah::PESAN_TIDAK_TERBACA]);
        }

        $pratinjau = ($post['pratinjau'] ?? '') === '1';
        $kiriman   = PendaftaranSusulan::kiriman($post);
        $simpan    = new SimpanPendaftaran();

        try {
            $hasil = $pratinjau ? $simpan->periksaSusulan($kiriman) : $simpan->simpanSusulan($kiriman);
        } catch (DatabaseException $e) {
            log_message('error', 'Pendaftaran susulan gagal: {pesan}', ['pesan' => $e->getMessage()]);

            $hasil = ['galat' => [['langkah' => 5, 'jalur' => 'simpan', 'pesan' => 'Pendaftaran susulan belum disimpan. ' . self::PESAN_SIBUK]]];
        }

        $galat = array_map(static fn (array $g): array => ['jalur' => (string) $g['jalur'], 'pesan' => (string) $g['pesan']], $hasil['galat']);

        if ($pratinjau) {
            $jumlah = count(is_array($kiriman['atlet']) ? $kiriman['atlet'] : []);

            return $this->jawabJson(200, [
                'galat'            => $galat,
                'kembali_menunggu' => false,
                'total_lama'       => 0,
                'total'            => 0,
                'judul'            => 'Simpan pendaftaran susulan?',
                'kalimat'          => $galat === [] ? 'Pendaftaran susulan untuk ' . $jumlah . ' atlet akan disimpan dengan status Lunas tanpa biaya. '
                    . 'Setiap atlet langsung mendapat nomor atlet (BIB) baru setelah nomor terakhir kelompok umurnya. BIB cadangan tidak dipakai.' : null,
                'tombol'           => 'Simpan pendaftaran susulan',
                'csrf'             => csrf_hash(),
            ]);
        }

        if ($galat !== []) {
            return $json
                ? $this->jawabJson(422, ['galat' => $galat, 'csrf' => csrf_hash()])
                : $this->formulir($kiriman, $galat);
        }

        $p     = $hasil['pendaftaran'];
        $nomor = array_values($hasil['nomor_dada'] ?? []);
        sort($nomor);
        $pesan = $hasil['ulang']
            ? 'Pendaftaran susulan ' . $p['id_pendaftaran'] . ' sudah tersimpan sebelumnya.'
            : 'Pendaftaran susulan ' . $p['id_pendaftaran'] . ' tersimpan dengan status Lunas.'
                . ($nomor === [] ? '' : ' ' . count($nomor) . ' atlet mendapat nomor atlet (BIB): ' . implode(', ', $nomor) . '.');
        $alamat = 'admin/pendaftaran/' . (int) $p['id'] . '?dari=susulan';

        if ($json) {
            session()->setFlashdata('pesan_jendela', pesan_jendela('Pendaftaran susulan dibuat', [], 'sukses', $pesan));

            return $this->jawabJson(200, ['alamat' => site_url($alamat)]);
        }

        return redirect()->to($alamat)->with('pesan_jendela', pesan_jendela('Pendaftaran susulan dibuat', [], 'sukses', $pesan));
    }

    /**
     * Jawaban JSON yang tidak boleh disimpan tembolok.
     *
     * @param array<string, mixed> $isi
     */
    private function jawabJson(int $status, array $isi): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setHeader('Cache-Control', 'no-store')->setJSON($isi);
    }

    /**
     * @param array<string, mixed>|null                 $kiriman
     * @param list<array{jalur: string, pesan: string}> $galat
     */
    private function formulir(?array $kiriman, array $galat = [], ?int $dari = null): string
    {
        return view('admin/pendaftaran/ubah', [
            'isian'       => (new PendaftaranSusulan())->isian($kiriman, $dari),
            'induk'       => (new DataIndukPendaftaran())->untukWizard(),
            'nonaktif'    => ['nomor_lomba' => [], 'kelompok_umur' => []],
            'galat'       => $galat,
            'susulanBaru' => true,
        ]);
    }
}
