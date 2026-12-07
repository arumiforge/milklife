<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Flyer\FlyerDitolak;
use App\Libraries\Flyer\UnduhanFlyer;
use App\Libraries\Hasil\BukuHasil;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\IsianWasit;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\StatusNomor;
use App\Libraries\Hasil\UnduhanHasil;
use App\Libraries\Hasil\UrutPeringkat;
use App\Libraries\KertasPdf;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Hasil lomba di panel admin (F8-04, K124): `admin/hasil`.
 *
 * - `index`: nomor lomba per kelompok umur dengan banyak babak, ada Final, dan tanda terbit.
 * - `nomor`: babak satu nomor beserta hasilnya, tambah babak, Terbitkan/Tarik kembali, unduh PDF/Excel.
 * - `babak`: isian hasil apa adanya (K197): peringkat, lintasan, urutan tiba, prestasi, dan keterangan; atur peserta; jadwal babak (F9-07); ubah dan hapus babak; kotak Alur isian (F13-05). Tombol Isi peringkat dari prestasi dan pemberitahuan peringkat berbeda (F15-27, K299).
 * - `jpg`: flyer JPG hasil final (F14-07, K242), hanya untuk nomor yang sudah terbit.
 * - `buku`: Buku Hasil (F15-15, K294), hasil terbit semua nomor gaya contoh
 *   POPDA, semua hari atau `?hari=`, A4 atau F4. Disimpan di tembolok dan
 *   dibuat ulang bila ada hasil yang terbit, ditarik, atau diubah.
 * - Hapus babak (F13-05, K224 butir 2): babak apa pun namanya, dari halaman nomor atau babak; dialognya dari `HasilLomba::pesanHapus()`, dicatat di Riwayat.
 */
class HasilController extends BaseController
{
    /**
     * Batas waktu pembuatan Buku Hasil (detik), seperti Buku Acara.
     */
    public const BATAS_WAKTU_BUKU = 300;

    private HasilLomba $hasil;

    public function __construct()
    {
        $this->hasil = new HasilLomba();
    }

    public function index(): string
    {
        $ku = $this->hasil->daftarNomor();

        return view('admin/hasil/index', [
            'kelompokUmur' => $ku,
            // Tombol Buku Hasil per hari (F15-15).
            'hari'      => JadwalPertandingan::hariJadwal((new JadwalPertandingan())->semua(), []),
            'adaTerbit' => $this->hasil->adaTerbit(),
            // Peringatan batas peserta (F11-03).
            'peringatan' => (new StatusNomor())->peringatanNomor(array_merge(...array_column($ku, 'nomor'))),
        ]);
    }

    public function nomor(int $id): string
    {
        $nomor = $this->cariNomor($id);

        return view('admin/hasil/nomor', [
            'nomor' => $nomor,
            'babak' => $this->hasil->semuaBabak($nomor),
            // Isi dialog Hapus per babak (F13-05).
            'infoHapus' => $this->hasil->infoHapus($nomor['id']),
            'calon' => count($this->hasil->calon($nomor)),
            'peringatan' => (new StatusNomor())->peringatanNomor([$nomor])[$nomor['id']] ?? null,
            'galat' => (array) (session('galat_babak') ?? []),
            'isian' => (array) (session('isian_babak') ?? []),
        ]);
    }

    public function tambahBabak(int $id): RedirectResponse
    {
        $nomor = $this->cariNomor($id);
        $isi   = (string) $this->request->getPost('isi');
        $dari  = $this->request->getPost('dari_babak');
        $lolos = trim((string) $this->request->getPost('jumlah_lolos'));
        // Jenis babak hanya Penyisihan, Semi final, atau Final; Final = babak penentu juara (K208).
        $nama  = (string) $this->request->getPost('nama');
        $final = $nama === 'Final';

        if (! in_array($nama, HasilLomba::JENIS_BABAK, true)) {
            return redirect()->to(site_url('admin/hasil/nomor/' . $id) . '#tambah-babak')
                ->with('galat_babak', ['nama' => 'Pilih jenis babak: Penyisihan, Semi final, atau Final.'])
                ->with('isian_babak', ['nama' => '', 'final' => false, 'isi' => $isi, 'dari_babak' => (string) $dari, 'jumlah_lolos' => $lolos])
                ->with('pesan_galat', 'Babak belum ditambahkan. Pilih jenis babaknya.');
        }

        $hasil = $this->hasil->tambahBabak(
            $id,
            $nama,
            $final,
            $isi,
            is_numeric($dari) ? (int) $dari : null,
            ctype_digit($lolos) ? (int) $lolos : null,
        );

        if (isset($hasil['galat'])) {
            return redirect()->to(site_url('admin/hasil/nomor/' . $id) . '#tambah-babak')
                ->with('galat_babak', $hasil['galat'])
                ->with('isian_babak', ['nama' => $nama, 'final' => $final, 'isi' => $isi, 'dari_babak' => (string) $dari, 'jumlah_lolos' => $lolos])
                ->with('pesan_galat', 'Babak belum ditambahkan. Periksa isian yang ditandai.');
        }

        return redirect()->to('admin/hasil/babak/' . $hasil['id'])
            ->with('pesan_sukses', 'Babak ' . HasilLomba::rapikanNama($nama) . ' untuk ' . $nomor['nama'] . ' ditambahkan. Langkah berikutnya ada di kotak Alur isian: bagi heat dan kunci.');
    }

    public function terbitkan(int $id): RedirectResponse
    {
        $nomor = $this->cariNomor($id);
        $this->hasil->terbitkan($id, true);

        return redirect()->to('admin/hasil/nomor/' . $id)
            ->with('pesan_sukses', 'Hasil ' . $nomor['nama'] . ' ' . $nomor['kelompok_umur'] . ' terbit di halaman Hasil dan dihitung di klasemen publik.');
    }

    public function tarik(int $id): RedirectResponse
    {
        $nomor = $this->cariNomor($id);
        $this->hasil->terbitkan($id, false);

        return redirect()->to('admin/hasil/nomor/' . $id)
            ->with('pesan_sukses', 'Hasil ' . $nomor['nama'] . ' ' . $nomor['kelompok_umur'] . ' ditarik dari halaman publik.');
    }

    public function unduh(int $id, string $jenis): ResponseInterface
    {
        $nomor   = $this->cariNomor($id);
        $unduhan = new UnduhanHasil($nomor, $this->hasil->semuaBabak($nomor));

        if ($jenis === 'excel') {
            return $unduhan->excel()->unduh(UnduhanHasil::namaBerkas($nomor, 'xlsx'));
        }

        return $this->response
            ->setContentType('application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . UnduhanHasil::namaBerkas($nomor, 'pdf') . '"')
            ->setHeader('Cache-Control', 'no-store')
            ->setBody($unduhan->pdf(KertasPdf::dariPermintaan()));
    }

    /**
     * Flyer JPG hasil final nomor ini (F14-07, K242): satu JPG, atau ZIP bila
     * lebih dari 8 baris. Nomor yang belum terbit ditolak.
     */
    public function jpg(int $id): RedirectResponse|ResponseInterface
    {
        $this->cariNomor($id);

        try {
            return (new UnduhanFlyer())->hasil($id)->tanggapan($this->response);
        } catch (FlyerDitolak $e) {
            return redirect()->to('admin/hasil/nomor/' . $id)->with('pesan_galat', $e->getMessage());
        }
    }

    public function babak(int $id): string
    {
        $babak = $this->cariBabak($id);
        $hasil = $this->hasil->hasilBabak($id, $babak['nomor']);

        // Isian urut seri lalu lintasan seperti daftar start, bukan urut peringkat (K197).
        usort($hasil, static fn (array $a, array $b): int => [$a['seri'] ?? PHP_INT_MAX, $a['lintasan'] ?? PHP_INT_MAX, (string) $a['nomor_dada'], $a['nama']]
            <=> [$b['seri'] ?? PHP_INT_MAX, $b['lintasan'] ?? PHP_INT_MAX, (string) $b['nomor_dada'], $b['nama']]);

        return view('admin/hasil/babak', [
            'babak'      => $babak,
            'hasil'      => $hasil,
            'calon'      => $this->hasil->calon($babak['nomor']),
            // Dialog Hapus babak dan kotak Alur isian (F13-05).
            'infoHapus'  => $this->hasil->infoHapus($babak['nomor']['id'])[$id] ?? ['peserta' => 0, 'berhasil' => 0, 'berikut' => null],
            'galat'      => (array) (session('galat_hasil') ?? []),
            'isian'      => (array) (session('isian_hasil') ?? []),
            'galatBabak' => (array) (session('galat_ubah_babak') ?? []),
            // Jadwal babak (F9-07), disimpan `JadwalPertandinganController::simpanBabak()`.
            'jadwal'      => (new JadwalPertandingan())->babak($id),
            'galatJadwal' => (array) (session('galat_jadwal_babak') ?? []),
            'isianJadwal' => (array) (session('isian_jadwal_babak') ?? []),
        ]);
    }

    public function simpanHasil(int $id): RedirectResponse
    {
        $this->cariBabak($id);
        $isian = $this->request->getPost('hasil');
        $isian = is_array($isian) ? $isian : [];
        $galat = $this->hasil->simpanHasil($id, $isian);

        if ($galat !== []) {
            return redirect()->to('admin/hasil/babak/' . $id)
                ->with('galat_hasil', $galat)
                ->with('isian_hasil', $isian)
                ->with('pesan_galat', 'Hasil belum tersimpan: ' . count($galat) . ' isian belum benar. Perbaiki yang ditandai merah, lalu simpan lagi.');
        }

        $alih = redirect()->to('admin/hasil/babak/' . $id)->with('pesan_sukses', 'Hasil tersimpan apa adanya.');

        // Peringkat berbeda dari urutan prestasi (F15-27, K299): tetap tersimpan,
        // diberitahukan kecuali sudah dijawab Tetap simpan di dialog.
        if ($this->request->getPost('tetap_simpan') !== '1') {
            $babak = $this->cariBabak($id);
            $beda  = UrutPeringkat::bedaBabak($this->hasil->hasilBabak($id, $babak['nomor']), $babak['nomor']['jenis_hasil'], IsianWasit::gabungan($babak));
            $pesan = UrutPeringkat::pesan($beda);

            if ($pesan !== null) {
                $alih->with('pesan_peringatan', $pesan);
            }
        }

        return $alih;
    }

    public function peserta(int $id): RedirectResponse
    {
        $this->cariBabak($id);
        $kunci  = $this->request->getPost('peserta');
        $kunci  = is_array($kunci) ? array_values(array_filter($kunci, 'is_string')) : [];
        $jumlah = $this->hasil->aturPeserta($id, $kunci);

        return redirect()->to('admin/hasil/babak/' . $id)
            ->with('pesan_sukses', 'Peserta babak tersimpan: ' . $jumlah['tambah'] . ' ditambah, ' . $jumlah['hapus'] . ' dikeluarkan.');
    }

    public function ubahBabak(int $id): RedirectResponse
    {
        $babak = $this->cariBabak($id);
        $nama  = (string) $this->request->getPost('nama');

        // Jenis babak tetap (K208); nama bebas lama boleh dipertahankan dengan tanda Final lamanya.
        if (in_array($nama, HasilLomba::JENIS_BABAK, true)) {
            $galat = $this->hasil->ubahBabak($id, $nama, $nama === 'Final');
        } elseif ($nama === $babak['nama']) {
            $galat = [];
        } else {
            $galat = ['nama' => 'Pilih jenis babak: Penyisihan, Semi final, atau Final.'];
        }

        if ($galat !== []) {
            return redirect()->to(site_url('admin/hasil/babak/' . $id) . '#ubah-babak')
                ->with('galat_ubah_babak', $galat)
                ->with('pesan_galat', 'Babak belum diubah. ' . implode(' ', $galat));
        }

        return redirect()->to('admin/hasil/babak/' . $id)->with('pesan_sukses', 'Babak diubah.');
    }

    public function hapusBabak(int $id): RedirectResponse
    {
        $babak = $this->cariBabak($id);
        $hapus = $this->hasil->hapusBabak($id);
        $ke    = 'admin/hasil/nomor/' . $babak['nomor']['id'];

        if ($hapus === null) {
            return redirect()->to($ke)->with('pesan_galat', 'Babak ' . $babak['nama'] . ' sudah tidak ada. Mungkin baru saja dihapus admin lain.');
        }

        return redirect()->to($ke)->with('pesan_sukses', 'Babak ' . $hapus['nama'] . ' beserta ' . $hapus['hasil'] . ' hasil dihapus dan dicatat di Riwayat.'
            . ($hapus['terbit'] ? ' Hasil nomor ini masih terbit di halaman publik, kini tanpa babak itu.' : ''));
    }

    /**
     * Unduh Buku Hasil (F15-15): semua hari atau `?hari=Y-m-d`, `?kertas=`.
     */
    public function buku(): ResponseInterface
    {
        $hari = $this->request->getGet('hari');
        $hari = $hari === null || $hari === '' ? null : $hari;

        if ($hari !== null && (! is_string($hari) || preg_match('/^\d{4}-\d{2}-\d{2}$/D', $hari) !== 1)) {
            throw PageNotFoundException::forPageNotFound('Hari tidak dikenal.');
        }

        $data = (new BukuHasil())->data($hari);

        if ($data['event'] === []) {
            throw PageNotFoundException::forPageNotFound($hari === null ? 'Belum ada babak lomba.' : 'Belum ada babak lomba di tanggal ini.');
        }

        perpanjang_batas_waktu(self::BATAS_WAKTU_BUKU);

        return $this->response
            ->setContentType('application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . BukuHasil::namaBerkas($hari) . '"')
            ->setHeader('Cache-Control', 'no-store')
            ->setBody(BukuHasil::pdfTersimpan($data, KertasPdf::dariPermintaan(), $hari));
    }

    /**
     * @return array<string, mixed>
     */
    private function cariNomor(int $id): array
    {
        return $this->hasil->nomor($id) ?? throw PageNotFoundException::forPageNotFound('Nomor lomba tidak ditemukan.');
    }

    /**
     * @return array{id: int, nama: string, final: bool, urutan: int, nomor: array<string, mixed>}
     */
    private function cariBabak(int $id): array
    {
        return $this->hasil->babak($id) ?? throw PageNotFoundException::forPageNotFound('Babak tidak ditemukan.');
    }
}
