<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\KertasPdf;
use App\Libraries\Panel\EksporExcel;
use App\Libraries\Panel\RekapPdf;
use App\Libraries\Panel\RiwayatAdmin;
use App\Libraries\Panel\TabelSisiServer;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\HTTP\DownloadResponse;
use CodeIgniter\HTTP\ResponseInterface;
use DateTimeImmutable;

/**
 * Menu Riwayat (F12-07, K203): semua tindakan admin yang tercatat
 * (`riwayat_admin`, F8-01, K124) langsung tampil, terbaru di atas, termasuk
 * pendaftaran yang sudah dihapus atau digabung.
 *
 * - `index`: halaman dengan saringan admin, jenis tindakan, rentang tanggal,
 *   dan ID pendaftaran. Alamat lama `admin/riwayat?id=MAC…` (pencarian F8-01)
 *   mengisi saringan ID pendaftaran.
 * - `data`: JSON DataTables (`TabelSisiServer`); pencarian mencocokkan ID
 *   pendaftaran, nama sekolah, nama admin, dan ringkasan.
 * - `excel`, `pdf`: semua baris yang cocok dengan saringan, pencarian, dan
 *   urutan yang sama. PDF paling banyak `BATAS_PDF` baris.
 */
class RiwayatController extends BaseController
{
    /**
     * Baris PDF paling banyak; Excel tidak dibatasi.
     */
    public const BATAS_PDF = 1000;

    public function index(): string
    {
        $riwayat = new RiwayatAdmin();
        $id      = self::idSah($this->request->getGet('id'));

        return view('admin/riwayat/index', [
            'admin'    => $riwayat->daftarAdmin(),
            'tindakan' => $riwayat->daftarTindakan(),
            'id'       => $id ?? '',
            'angka'    => $this->angka(),
        ]);
    }

    public function data(): ResponseInterface
    {
        return $this->response->setJSON(self::tabel()->jawab(self::pembuat(...), $this->masukan()));
    }

    public function excel(): DownloadResponse
    {
        $baris = self::tabel()->semuaBaris(self::pembuat(...), $this->masukan());

        return (new EksporExcel('Riwayat', self::kolomUnduhan()))
            ->tambahBaris(array_map(self::barisUnduhan(...), $baris))
            ->unduh('Riwayat_Admin_' . date('Ymd_His'));
    }

    public function pdf(): ResponseInterface
    {
        $baris   = self::tabel()->semuaBaris(self::pembuat(...), $this->masukan());
        $catatan = count($baris) > self::BATAS_PDF
            ? 'Hanya ' . number_format(self::BATAS_PDF, 0, ',', '.') . ' dari ' . number_format(count($baris), 0, ',', '.') . ' catatan yang dicetak. Persempit saringan, atau unduh Excel untuk semuanya.'
            : '';

        $pdf = RekapPdf::tabel('Riwayat Tindakan Admin', 'RiwayatAdmin', [
            'kolom'   => self::kolomUnduhan(),
            'baris'   => array_map(self::barisUnduhan(...), array_slice($baris, 0, self::BATAS_PDF)),
            'jumlah'  => null,
            'catatan' => $catatan,
        ], $this->keteranganSaringan());

        return $this->response
            ->setContentType('application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $pdf->namaBerkas() . '"')
            ->setBody($pdf->pdf(KertasPdf::dariPermintaan()));
    }

    /**
     * Definisi tabel: kolom, saringan, dan urutan bawaan (terbaru di atas).
     */
    private static function tabel(): TabelSisiServer
    {
        return (new TabelSisiServer(
            kolom: [
                'waktu'          => ['sql' => 'r.dibuat_pada'],
                'tindakan'       => ['sql' => 'r.tindakan'],
                'id_pendaftaran' => ['sql' => 'r.id_pendaftaran', 'cari' => true],
                'nama_sekolah'   => ['sql' => 'p.nama_sekolah', 'cari' => true],
                'nama_admin'     => ['sql' => 'r.nama_admin', 'cari' => true],
                'ringkasan'      => ['sql' => 'r.ringkasan', 'cari' => true, 'urut' => false],
            ],
            saringan: [
                'admin'    => 'r.nama_admin',
                'tindakan' => 'r.tindakan',
                'dari'     => static fn (BaseBuilder $b, string $nilai) => ($t = self::tanggalSah($nilai)) === null ? $b : $b->where('r.dibuat_pada >=', $t . ' 00:00:00'),
                'sampai'   => static fn (BaseBuilder $b, string $nilai) => ($t = self::tanggalSah($nilai)) === null ? $b
                    : $b->where('r.dibuat_pada <', (new DateTimeImmutable($t))->modify('+1 day')->format('Y-m-d') . ' 00:00:00'),
                'id' => static fn (BaseBuilder $b, string $nilai) => ($id = self::idSah($nilai)) === null ? $b : $b->like('r.id_pendaftaran', $id),
            ],
            urutBawaan: ['r.dibuat_pada' => 'desc', 'r.id' => 'desc'],
        ))->bentukBaris(RiwayatAdmin::barisTabel(...));
    }

    private static function pembuat(): BaseBuilder
    {
        return db_connect()->table('riwayat_admin r')
            ->select('r.id, r.pendaftaran_id, r.id_pendaftaran, r.nama_admin, r.tindakan, r.ringkasan, r.dibuat_pada, p.nama_sekolah')
            ->join('pendaftaran p', 'p.id = r.pendaftaran_id', 'left');
    }

    /**
     * @return array<string, array{judul: string, jenis: string}>
     */
    private static function kolomUnduhan(): array
    {
        return [
            'waktu'          => ['judul' => 'Waktu', 'jenis' => 'teks'],
            'tindakan'       => ['judul' => 'Tindakan', 'jenis' => 'teks'],
            'id_pendaftaran' => ['judul' => 'ID Pendaftaran', 'jenis' => 'teks'],
            'nama_sekolah'   => ['judul' => 'Sekolah', 'jenis' => 'teks'],
            'nama_admin'     => ['judul' => 'Admin', 'jenis' => 'teks'],
            'ringkasan'      => ['judul' => 'Ringkasan', 'jenis' => 'teks'],
        ];
    }

    /**
     * @param array<string, mixed> $b hasil `bentuk()`
     *
     * @return array<string, string>
     */
    private static function barisUnduhan(array $b): array
    {
        return [
            'waktu'          => tanggal_id($b['waktu_mentah'], true),
            'tindakan'       => $b['label'],
            'id_pendaftaran' => $b['id_teks'] . ($b['dihapus'] ? ' (sudah dihapus)' : ''),
            'nama_sekolah'   => $b['nama_sekolah'],
            'nama_admin'     => $b['nama_admin'],
            'ringkasan'      => $b['ringkasan'],
        ];
    }

    /**
     * Angka ringkas di atas tabel: semua catatan, catatan hari ini, dan
     * catatan terakhir.
     *
     * @return array{semua: int, hari_ini: int, terakhir: string|null}
     */
    private function angka(): array
    {
        $hariIni = date('Y-m-d');
        $baris   = db_connect()->table('riwayat_admin')
            ->select('COUNT(*) AS semua, SUM(dibuat_pada >= ' . db_connect()->escape($hariIni . ' 00:00:00') . ') AS hari_ini, MAX(dibuat_pada) AS terakhir', false)
            ->get()->getRowArray();

        return [
            'semua'    => (int) ($baris['semua'] ?? 0),
            'hari_ini' => (int) ($baris['hari_ini'] ?? 0),
            'terakhir' => $baris['terakhir'] ?? null,
        ];
    }

    /**
     * Saringan dan pencarian aktif sebagai teks untuk kepala PDF.
     *
     * @return list<string>
     */
    private function keteranganSaringan(): array
    {
        $p     = self::tabel()->parameter($this->masukan());
        $label = (new RiwayatAdmin())->daftarTindakan();
        $hasil = [];

        foreach ($p['saringan'] as $nama => $nilai) {
            $hasil[] = match ($nama) {
                'admin'    => 'Admin: ' . $nilai,
                'tindakan' => 'Tindakan: ' . ($label[$nilai] ?? $nilai),
                'dari'     => 'Dari ' . tanggal_id($nilai),
                'sampai'   => 'Sampai ' . tanggal_id($nilai),
                default    => 'ID pendaftaran: ' . $nilai,
            };
        }

        if ($p['cari'] !== '') {
            $hasil[] = 'Pencarian: "' . $p['cari'] . '"';
        }

        return $hasil;
    }

    /**
     * @return array<string, mixed>
     */
    private function masukan(): array
    {
        $masukan = $this->request->getGet();

        return is_array($masukan) ? $masukan : [];
    }

    private static function tanggalSah(string $nilai): ?string
    {
        $t = DateTimeImmutable::createFromFormat('!Y-m-d', $nilai);

        return $t !== false && $t->format('Y-m-d') === $nilai ? $nilai : null;
    }

    /**
     * ID pendaftaran (boleh sebagian) tanpa tanda baca, huruf besar; null bila kosong.
     */
    private static function idSah(mixed $nilai): ?string
    {
        $id = is_string($nilai) ? strtoupper(mb_substr((string) preg_replace('/[^0-9A-Za-z]/', '', $nilai), 0, 20)) : '';

        return $id === '' ? null : $id;
    }
}
