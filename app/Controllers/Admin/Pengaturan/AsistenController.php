<?php

namespace App\Controllers\Admin\Pengaturan;

use App\Controllers\BaseController;
use App\Libraries\Asisten\Asisten;
use App\Libraries\Asisten\BatasPemakaian;
use App\Libraries\Asisten\PengaturanAsisten;
use App\Libraries\Asisten\RiwayatAsisten;
use CodeIgniter\HTTP\RedirectResponse;
use RuntimeException;

/**
 * Pengaturan > Asisten AI (F14-16, K255): asisten "Sobat MilkLife".
 *
 * - `GET  admin/pengaturan/asisten`: sakelar, penyedia, batas, sapaan, saran.
 * - `POST admin/pengaturan/asisten`: simpan. Kunci API kosong = kunci lama
 *   tetap; kunci baru dienkripsi (`PengaturanAsisten::simpanKunci()`) dan
 *   tidak pernah ditampilkan ulang.
 * - `POST admin/pengaturan/asisten/coba`: kirim satu pertanyaan uji dengan
 *   pengaturan tersimpan.
 * - `POST admin/pengaturan/asisten/hapus-kunci`: hapus kunci API.
 * - `GET  admin/pengaturan/asisten/pemakaian`: grafik 30 hari, mode, token,
 *   pertanyaan tersering, dan pertanyaan terbaru.
 * - `POST admin/pengaturan/asisten/pemakaian/hapus`: hapus semua riwayat.
 *
 * Seperti pengaturan lain, hanya akun admin (filter `admin` menolak juri dan wasit).
 */
class AsistenController extends BaseController
{
    public const ALAMAT = 'admin/pengaturan/asisten';

    public const POLA_MODEL = '/^[A-Za-z0-9._:\/@+-]{1,100}$/D';

    public const SAPAAN_MAKS = 400;

    public function index(): string
    {
        $atur = PengaturanAsisten::semua();

        return $this->tampilkan([
            'tampil'       => $atur['tampil'],
            'pakai_ai'     => $atur['pakai_ai'],
            'alamat_dasar' => $atur['alamat_dasar'],
            'model'        => $atur['model'],
            'suhu'         => str_replace('.', ',', (string) $atur['suhu']),
            'sapaan'       => trim((string) setting('Asisten.sapaan')),
            'saran'        => implode("\n", PengaturanAsisten::barisSaran((string) setting('Asisten.saran'))),
        ] + array_map('strval', array_intersect_key($atur, PengaturanAsisten::RENTANG)));
    }

    /**
     * @return RedirectResponse|string
     */
    public function simpan()
    {
        $isian = [
            'tampil'       => $this->request->getPost('tampil') === '1',
            'pakai_ai'     => $this->request->getPost('pakai_ai') === '1',
            'alamat_dasar' => rtrim(trim((string) $this->request->getPost('alamat_dasar')), '/'),
            'model'        => trim((string) $this->request->getPost('model')),
            'suhu'         => trim((string) $this->request->getPost('suhu')),
            'sapaan'       => trim((string) preg_replace('/\s+/u', ' ', (string) $this->request->getPost('sapaan'))),
            'saran'        => trim((string) $this->request->getPost('saran')),
        ];

        foreach (array_keys(PengaturanAsisten::RENTANG) as $kunci) {
            $isian[$kunci] = trim((string) $this->request->getPost($kunci));
        }

        $kunciBaru = trim((string) $this->request->getPost('kunci_api'));
        $adaKunci  = PengaturanAsisten::semua()['ada_kunci'];
        $galat     = [];

        if ($isian['alamat_dasar'] !== '' && ! PengaturanAsisten::alamatSah($isian['alamat_dasar'])) {
            $galat['alamat_dasar'] = 'Alamat dasar harus diawali https://, misalnya https://api.openai.com/v1.' . (ENVIRONMENT === 'production' ? '' : ' Di komputer pengembang boleh http://localhost atau http://127.0.0.1.');
        }

        if ($isian['model'] !== '' && preg_match(self::POLA_MODEL, $isian['model']) !== 1) {
            $galat['model'] = 'Nama model berupa huruf, angka, titik, atau tanda hubung tanpa spasi, misalnya gpt-4o-mini.';
        }

        if ($kunciBaru !== '' && (strlen($kunciBaru) > 500 || preg_match('/\s/', $kunciBaru) === 1)) {
            $galat['kunci_api'] = 'Kunci layanan berupa deretan huruf dan angka tanpa spasi. Salin ulang dari halaman penyedia.';
        }

        if ($isian['pakai_ai']) {
            if ($isian['alamat_dasar'] === '' && ! isset($galat['alamat_dasar'])) {
                $galat['alamat_dasar'] = 'Isi alamat dasar API supaya AI bisa dipakai, misalnya https://api.openai.com/v1.';
            }

            if ($isian['model'] === '' && ! isset($galat['model'])) {
                $galat['model'] = 'Isi nama model supaya jawaban lengkap bisa dipakai, misalnya gpt-4o-mini.';
            }

            if ($kunciBaru === '' && ! $adaKunci) {
                $galat['kunci_api'] = 'Isi kunci layanan supaya jawaban lengkap bisa dipakai, atau matikan Jawaban lengkap.';
            }
        }

        $suhu = str_replace(',', '.', $isian['suhu']);

        if (! is_numeric($suhu) || (float) $suhu < 0 || (float) $suhu > 2) {
            $galat['suhu'] = 'Suhu berupa angka 0 sampai 2, misalnya 0,3. Makin kecil, jawaban makin tetap.';
        }

        foreach (PengaturanAsisten::RENTANG as $kunci => [$min, $maks]) {
            if (preg_match('/^\d{1,10}$/', $isian[$kunci]) !== 1 || (int) $isian[$kunci] < $min || (int) $isian[$kunci] > $maks) {
                $galat[$kunci] = 'Isi angka bulat ' . number_format($min, 0, ',', '.') . ' sampai ' . number_format($maks, 0, ',', '.') . ($min === 0 ? ' (0 = tanpa batas).' : '.');
            }
        }

        if (mb_strlen($isian['sapaan']) > self::SAPAAN_MAKS) {
            $galat['sapaan'] = 'Sapaan paling banyak ' . self::SAPAAN_MAKS . ' huruf.';
        }

        $saran = array_values(array_filter(array_map('trim', preg_split('/\R/u', $isian['saran']) ?: []), static fn (string $b): bool => $b !== ''));

        if (count($saran) > PengaturanAsisten::SARAN_MAKS) {
            $galat['saran'] = 'Tulis paling banyak ' . PengaturanAsisten::SARAN_MAKS . ' saran, satu per baris.';
        } elseif (array_filter($saran, static fn (string $b): bool => mb_strlen($b) > 100) !== []) {
            $galat['saran'] = 'Setiap saran paling banyak 100 huruf.';
        }

        if ($galat !== []) {
            return $this->tampilkan($isian, $galat);
        }

        try {
            if ($kunciBaru !== '') {
                PengaturanAsisten::simpanKunci($kunciBaru);
            }
        } catch (RuntimeException $e) {
            return $this->tampilkan($isian, ['kunci_api' => $e->getMessage()]);
        }

        setting('Asisten.tampil', $isian['tampil']);
        setting('Asisten.pakai_ai', $isian['pakai_ai']);
        setting('Asisten.alamat_dasar', $isian['alamat_dasar']);
        setting('Asisten.model', $isian['model']);
        setting('Asisten.suhu', (string) round((float) $suhu, 2));
        setting('Asisten.sapaan', $isian['sapaan']);
        setting('Asisten.saran', implode("\n", $saran));

        foreach (array_keys(PengaturanAsisten::RENTANG) as $kunci) {
            setting('Asisten.' . $kunci, (int) $isian[$kunci]);
        }

        $pesan = match (true) {
            ! $isian['tampil']   => 'Pengaturan asisten tersimpan. Sobat MilkLife disembunyikan dari web.',
            ! $isian['pakai_ai'] => 'Pengaturan Sobat MilkLife tersimpan. Sobat tampil di web dan menunjukkan tautan halaman.',
            default              => 'Pengaturan Sobat MilkLife tersimpan. Sobat tampil di web dan menjawab lengkap. Tekan Coba sambungan untuk memastikan layanannya bisa dihubungi.',
        };

        return redirect()->to(self::ALAMAT)->with('pesan_sukses', $pesan);
    }

    public function coba(): RedirectResponse
    {
        try {
            $hasil = (new Asisten())->cobaSambungan();
        } catch (RuntimeException $e) {
            return redirect()->to(self::ALAMAT . '#penyedia')->with('lanjutan_asisten', 1)->with('pesan_galat', 'Sambungan gagal. ' . $e->getMessage());
        }

        return redirect()->to(self::ALAMAT . '#penyedia')->with('lanjutan_asisten', 1)->with('pesan_sukses', sprintf(
            'Sambungan berhasil. Jawaban uji: "%s" (%s token%s).',
            mb_strimwidth(trim($hasil['teks']), 0, 160, '…'),
            number_format($hasil['token'], 0, ',', '.'),
            $hasil['token_perkiraan'] ? ', perkiraan' : '',
        ));
    }

    public function hapusKunci(): RedirectResponse
    {
        PengaturanAsisten::simpanKunci('');

        return redirect()->to(self::ALAMAT . '#penyedia')->with('lanjutan_asisten', 1)->with('pesan_sukses', 'Kunci layanan dihapus. Selama belum diisi lagi, Sobat MilkLife hanya menunjukkan tautan halaman.');
    }

    public function pemakaian(): string
    {
        $batas   = new BatasPemakaian();
        $riwayat = new RiwayatAsisten();
        $perHari = $batas->perHari(30);

        return view('admin/pengaturan/asisten_pemakaian', [
            'perHari'      => $perHari,
            'jumlah'       => [
                'pesan'    => array_sum(array_column($perHari, 'pesan')),
                'pesan_ai' => array_sum(array_column($perHari, 'pesan_ai')),
            ],
            'tokenHari'    => $batas->hari(date('Y-m-d'))['token'],
            'tokenBulan'   => $batas->tokenBulan(date('Y-m')),
            'atur'         => PengaturanAsisten::semua(),
            'palingSering' => $riwayat->palingSering(20),
            'terbaru'      => $riwayat->terbaru(50),
            'adaRiwayat'   => $riwayat->jumlah() > 0,
        ]);
    }

    public function hapusRiwayat(): RedirectResponse
    {
        (new RiwayatAsisten())->hapusSemua();

        return redirect()->to(self::ALAMAT . '/pemakaian')->with('pesan_sukses', 'Semua riwayat pertanyaan dihapus. Angka pemakaian harian tetap disimpan supaya batas pemakaian tetap benar.');
    }

    /**
     * @param array<string, mixed>  $isian
     * @param array<string, string> $galat
     */
    private function tampilkan(array $isian, array $galat = []): string
    {
        $atur = PengaturanAsisten::semua();

        return view('admin/pengaturan/asisten', [
            'isian'    => $isian,
            'galat'    => $galat,
            'adaKunci' => $atur['ada_kunci'],
            'siapAi'   => $atur['pakai_ai'] && $atur['ada_kunci'] && $atur['model'] !== '' && PengaturanAsisten::alamatSah($atur['alamat_dasar']),
            'bawaan'   => ['sapaan' => PengaturanAsisten::SAPAAN_BAWAAN, 'saran' => PengaturanAsisten::SARAN_BAWAAN],
            'hariIni'  => (new BatasPemakaian())->hari(date('Y-m-d')),
        ]);
    }
}
