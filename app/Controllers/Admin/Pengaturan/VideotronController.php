<?php

namespace App\Controllers\Admin\Pengaturan;

use App\Controllers\BaseController;
use App\Controllers\LayarController;
use App\Libraries\Hasil\PapanVideotron;
use App\Libraries\Panel\JendelaPesan;
use App\Libraries\Unggahan;
use CodeIgniter\HTTP\RedirectResponse;
use RuntimeException;

/**
 * Pengaturan > Videotron (F9-13, F11-09): sakelar semua alamat videotron
 * `/layar` (bawaan mati), gambar latar unggahan (K173, folder
 * `unggahan/videotron/`, disimpan WEBP; tanpa unggahan gradien bawaan
 * oranye/biru, K296 butir 2), rasio slide (K296 butir 5), lalu isi dan lama
 * tiap tampilan papan putar `/layar/putar`. Kunci `Videotron.*` (`Config\Videotron`);
 * pilihan latar bawaan lama (`Videotron.latar_bawaan`, K192) sudah dihapus.
 */
class VideotronController extends BaseController
{
    public const FOLDER_UNGGAHAN = 'videotron';

    /**
     * Sisi terpanjang gambar latar (layar 4K).
     */
    public const SISI_LATAR = 3840;

    public function index(): string
    {
        return $this->tampilkan(self::isianTersimpan());
    }

    /**
     * @return array{tampil: bool, lama: string, isi: list<string>, rasio: string}
     */
    private static function isianTersimpan(): array
    {
        return [
            'tampil' => PapanVideotron::tampil(),
            'lama'   => (string) PapanVideotron::pengaturan()['lama'],
            'isi'    => PapanVideotron::pengaturan()['isi'],
            'rasio'  => PapanVideotron::rasio(),
        ];
    }

    /**
     * Nilai tersimpan untuk rincian jendela pesan (F16-06, K322): isi ditulis labelnya.
     *
     * @return array<string, mixed>
     */
    private static function keadaan(): array
    {
        $isian = self::isianTersimpan();

        return [
            'tampil' => $isian['tampil'],
            'lama'   => $isian['lama'] . ' detik',
            'isi'    => array_map(static fn (string $kode): string => PapanVideotron::ISI[$kode] ?? $kode, $isian['isi']),
            'rasio'  => $isian['rasio'],
            'latar'  => (string) setting('Videotron.latar'),
        ];
    }

    /**
     * @return RedirectResponse|string
     */
    public function simpan()
    {
        $isi   = $this->request->getPost('isi');
        $rasio = (string) $this->request->getPost('rasio');
        $isian = [
            'tampil' => $this->request->getPost('tampil') === '1',
            'lama'   => trim((string) $this->request->getPost('lama')),
            'isi'    => PapanVideotron::rapikanIsi(is_array($isi) ? $isi : []),
            // Pilihan di luar daftar kembali ke 16:9, sama seperti saat dibaca.
            'rasio'  => isset(PapanVideotron::RASIO[$rasio]) ? $rasio : PapanVideotron::RASIO_BAWAAN,
        ];
        $galat = [];

        if (preg_match('/^\d{1,3}$/', $isian['lama']) !== 1 || (int) $isian['lama'] < PapanVideotron::LAMA_MIN || (int) $isian['lama'] > PapanVideotron::LAMA_MAKS) {
            $galat['lama'] = 'Lama tiap tampilan harus angka bulat ' . PapanVideotron::LAMA_MIN . ' sampai ' . PapanVideotron::LAMA_MAKS . ' detik, misalnya 12.';
        }

        if ($isian['isi'] === []) {
            $galat['isi'] = 'Pilih paling sedikit satu isi yang tampil, misalnya Hasil nomor yang baru terbit.';
        }

        $unggahan = new Unggahan();
        $berkas   = $this->request->getFile('latar');
        $adaBaru  = Unggahan::dipilih($berkas);

        if ($adaBaru) {
            $pesan = $unggahan->periksaGambar($berkas);

            if ($pesan !== null) {
                $galat['latar'] = 'Gambar latar: ' . $pesan;
            }
        }

        if ($galat !== []) {
            return $this->tampilkan($isian, $galat);
        }

        // Gambar baru disimpan dulu; berkas lama dibuang setelah pengaturan berubah.
        // Gambar baru mengalahkan centang "Hapus gambar latar".
        $sebelum = self::keadaan();
        $lama    = (string) setting('Videotron.latar');

        if ($adaBaru) {
            try {
                setting('Videotron.latar', $unggahan->simpanGambarWebp($berkas, self::FOLDER_UNGGAHAN, self::SISI_LATAR));
            } catch (RuntimeException $e) {
                return $this->tampilkan($isian, ['latar' => 'Gambar latar: ' . $e->getMessage()]);
            }
        } elseif ($this->request->getPost('hapus_latar') === '1') {
            setting('Videotron.latar', '');
        }

        if ((string) setting('Videotron.latar') !== $lama) {
            $unggahan->hapus($lama);
        }

        setting('Videotron.tampil', $isian['tampil']);
        setting('Videotron.lama', (int) $isian['lama']);
        setting('Videotron.isi', implode(',', $isian['isi']));
        setting('Videotron.rasio', $isian['rasio']);
        cache()->delete(LayarController::KUNCI_TEMBOLOK);
        cache()->delete(LayarController::KUNCI_TEMBOLOK_DAFTAR);
        // Latar dan isi ikut data tampilan tetap yang ditembolok.
        cache()->deleteMatching(LayarController::AWALAN_TEMBOLOK_TAMPILAN . '*');

        return redirect()->to('admin/pengaturan/videotron')->with('pesan_jendela', JendelaPesan::simpan(
            'Pengaturan videotron disimpan',
            JendelaPesan::perubahan($sebelum, self::keadaan(), [
                'tampil' => ['Tampilkan videotron', JendelaPesan::YA_TIDAK],
                'lama'   => 'Lama tiap tampilan',
                'isi'    => 'Isi yang tampil',
                'rasio'  => ['Rasio layar', PapanVideotron::RASIO],
                'latar'  => ['Gambar latar', 'ringkas'],
            ]),
            $isian['tampil'] ? 'Daftar tampilan videotron bisa dibuka di /layar.' : 'Videotron disembunyikan.',
        ));
    }

    /**
     * @param array{tampil: bool, lama: string, isi: list<string>, rasio: string} $isian
     * @param array<string, string> $galat
     */
    private function tampilkan(array $isian, array $galat = []): string
    {
        return view('admin/pengaturan/videotron', [
            'isian'        => $isian,
            'galat'        => $galat,
            'pilihanIsi'   => PapanVideotron::ISI,
            'pilihanRasio' => PapanVideotron::RASIO,
            'latar'        => PapanVideotron::latar(),
        ]);
    }
}
