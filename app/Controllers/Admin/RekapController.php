<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\KertasPdf;
use App\Libraries\Panel\EksporExcel;
use App\Libraries\Panel\Rekap;
use App\Libraries\Panel\RekapPdf;
use App\Libraries\Panel\TabelLarik;
use CodeIgniter\HTTP\DownloadResponse;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Rekap panitia (F6-06): `admin/rekap/<jenis>` dengan saringan
 * `?status=lunas|menunggu` (K60), JSON (`…/data`), Excel (`…/excel`), dan PDF
 * (`…/pdf`). Semuanya memakai `Rekap::susun()` yang sama. Jenis yang sah
 * dibatasi rute. `admin/rekap/gabungan/excel` (K85) menggabungkan semuanya
 * dalam satu berkas, satu sheet per bagian.
 *
 * F12-07 (K203): tabel halaman diisi `…/tabel/data` (JSON DataTables lewat
 * `TabelLarik`: halaman, pencarian, urut per kolom) dengan saringan tambahan
 * per jenis (`Rekap::SARINGAN`); Excel dan PDF memakai saringan, pencarian
 * (`cari`), dan urutan (`urut`, `arah`) yang sama, tanpa batas halaman.
 */
class RekapController extends BaseController
{
    public function index(string $jenis = 'nomor-lomba'): string
    {
        $rekap = new Rekap();

        return view('admin/rekap/index', [
            'jenis'    => $jenis,
            'status'   => $this->status(),
            'rekap'    => $rekap->susun($jenis, $this->status()),
            'pilihan'  => $rekap->pilihanSaringan($jenis),
            'saringan' => Rekap::saringanSah($jenis, $this->masukan()),
            'atlet'    => $rekap->ringkasanAtlet($jenis === 'keuangan' ? null : $this->status()),
        ]);
    }

    public function data(string $jenis): ResponseInterface
    {
        return $this->response->setJSON($this->susun($jenis));
    }

    /**
     * JSON DataTables untuk tabel halaman rekap, ditambah `jumlah` (baris
     * jumlah semua baris yang cocok, bukan hanya halaman ini) atau null.
     */
    public function tabel(string $jenis): ResponseInterface
    {
        $rekap = $this->susun($jenis);
        $tabel = TabelLarik::dariKolom($rekap['kolom']);

        return $this->response->setJSON($tabel->jawab($rekap['baris'], $this->masukan()) + [
            'jumlah' => Rekap::jumlahUntuk($rekap, $tabel->semuaBaris($rekap['baris'], $this->masukan())),
        ]);
    }

    public function excel(string $jenis): DownloadResponse
    {
        $rekap = $this->tersaring($jenis);
        $excel = null;

        foreach (self::lembarRekap($jenis, $rekap) as $lembar) {
            $excel = $excel === null ? $lembar : $excel->tambahLembar($lembar);
        }

        return $excel->unduh((new RekapPdf($jenis, $this->status(), $rekap))->namaBerkas('xlsx'));
    }

    /**
     * Rekap gabungan (K85): satu berkas Excel berisi semua data, satu sheet
     * per bagian: Pendaftaran, Atlet, lalu tiap jenis rekap (dan Tim Tanpa
     * Pembayar). Tanpa saringan status; semua pendaftaran ikut.
     */
    public function semua(): DownloadResponse
    {
        $excel = PendaftaranController::lembarExcel()->tambahLembar(AtletController::lembarExcel());
        $data  = new Rekap();

        foreach (array_keys(Rekap::JENIS) as $jenis) {
            foreach (self::lembarRekap($jenis, $data->susun($jenis)) as $lembar) {
                $excel->tambahLembar($lembar);
            }
        }

        return $excel->unduh('Rekap_Gabungan_' . date('Ymd_His'));
    }

    /**
     * Lembar Excel satu jenis rekap: lembar utama (dengan baris jumlah bila
     * ada), lalu Tim Tanpa Pembayar bila rekap itu memilikinya.
     *
     * @param array<string, mixed> $rekap hasil `Rekap::susun()`
     *
     * @return list<EksporExcel>
     */
    private static function lembarRekap(string $jenis, array $rekap): array
    {
        $utama = (new EksporExcel(Rekap::JENIS[$jenis], $rekap['kolom']))->tambahBaris($rekap['baris']);

        if ($rekap['jumlah'] !== null) {
            $utama->tambahBaris([$rekap['jumlah']]);
        }

        $daftar = [$utama];

        if (isset($rekap['tim_tanpa_pembayar'])) {
            $daftar[] = (new EksporExcel('Tim Tanpa Pembayar', $rekap['tim_tanpa_pembayar']['kolom']))->tambahBaris($rekap['tim_tanpa_pembayar']['baris']);
        }

        return $daftar;
    }

    public function pdf(string $jenis): ResponseInterface
    {
        $pdf = new RekapPdf($jenis, $this->status(), $this->tersaring($jenis), $this->keteranganSaringan($jenis));

        return $this->response
            ->setContentType('application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $pdf->namaBerkas() . '"')
            ->setBody($pdf->pdf(KertasPdf::dariPermintaan()));
    }

    /**
     * Rekap dengan saringan status dan saringan lain dari alamat.
     *
     * @return array<string, mixed>
     */
    private function susun(string $jenis): array
    {
        return (new Rekap())->susun($jenis, $this->status(), $this->masukan());
    }

    /**
     * Rekap untuk unduhan: saringan, lalu pencarian dan urutan dari alamat;
     * baris jumlah dihitung ulang dari baris yang tersisa.
     *
     * @return array<string, mixed>
     */
    private function tersaring(string $jenis): array
    {
        $rekap           = $this->susun($jenis);
        $rekap['baris']  = TabelLarik::dariKolom($rekap['kolom'])->semuaBaris($rekap['baris'], $this->masukan());
        $rekap['jumlah'] = Rekap::jumlahUntuk($rekap, $rekap['baris']);

        return $rekap;
    }

    /**
     * Saringan dan pencarian aktif sebagai teks untuk kepala PDF.
     *
     * @return list<string>
     */
    private function keteranganSaringan(string $jenis): array
    {
        $pilihan = (new Rekap())->pilihanSaringan($jenis);
        $judul   = ['kabupaten' => 'Kabupaten', 'jenjang' => 'Jenjang', 'ku' => 'Kelompok umur', 'nomor' => 'Nomor lomba', 'jenis_kelamin' => 'Jenis kelamin'];
        $hasil   = [];

        foreach (Rekap::saringanSah($jenis, $this->masukan()) as $nama => $nilai) {
            $hasil[] = $judul[$nama] . ': ' . ($pilihan[$nama][$nilai] ?? $nilai);
        }

        $cari = TabelLarik::dariKolom([])->parameterUnduh($this->masukan())['cari'] ?? '';

        if ($cari !== '') {
            $hasil[] = 'Pencarian: "' . $cari . '"';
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

    /**
     * Saringan status dari alamat; selain `lunas`/`menunggu` berarti semua.
     */
    private function status(): ?string
    {
        $status = $this->request->getGet('status');

        return is_string($status) && isset(Rekap::STATUS[$status]) ? $status : null;
    }
}
