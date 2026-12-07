<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\RekapUpp;
use App\Libraries\Hasil\UnduhanRekapUpp;
use App\Libraries\KertasPdf;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;
use DateTimeImmutable;

/**
 * Rekap juara per UPP untuk panitia dan pembawa acara (F15-17, K276):
 * `admin/rekap-upp`. Hanya admin (akun juri dan wasit dibatasi `AdminFilter`);
 * tidak ada versi publik.
 *
 * - `index`: pilih hari (`?hari=Y-m-d`) dan UPP (`?upp=<id>`), lalu rekap
 *   UPP itu dalam tampilan besar bergaya mono yang mudah dibaca di ponsel.
 *   Tanpa pilihan: hari ini atau hari terdekat berikutnya, dan UPP hari ini
 *   yang jamnya belum lewat lebih dari 30 menit (selain itu UPP pertama
 *   hari itu).
 * - `pdf`: PDF satu UPP; `pdfHari`: PDF semua UPP satu hari; keduanya A4
 *   atau F4 (`?kertas=`). Word (.docx) ditunda (K291).
 */
class RekapUppController extends BaseController
{
    public function index(): string
    {
        $rekap   = new RekapUpp();
        $perHari = $rekap->perHari();
        $kini    = new DateTimeImmutable();
        $diminta = $rekap->satu((int) $this->request->getGet('upp'));
        $hari    = $diminta['tanggal'] ?? JadwalPertandingan::pilihHari(array_keys($perHari), self::teks($this->request->getGet('hari')), $kini);
        $dipilih = $diminta ?? ($hari === null ? null : self::uppAwal($perHari[$hari] ?? [], $hari === $kini->format('Y-m-d') ? $kini->modify('-30 minutes')->format('H:i') : null));

        return view('admin/rekap_upp/index', [
            'perHari' => $perHari,
            'hari'    => $hari,
            'rekap'   => $dipilih === null ? null : $rekap->rekap($dipilih['id']),
        ]);
    }

    public function pdf(int $id): ResponseInterface
    {
        $rekap = (new RekapUpp())->rekap($id) ?? throw PageNotFoundException::forPageNotFound('UPP tidak ditemukan.');

        return $this->unduh(UnduhanRekapUpp::pdf([$rekap], KertasPdf::dariPermintaan()), 'application/pdf', UnduhanRekapUpp::namaBerkas($rekap['butir']));
    }

    public function pdfHari(string $tanggal): ResponseInterface
    {
        $rekap = (new RekapUpp())->rekapHari($tanggal);

        if ($rekap === []) {
            throw PageNotFoundException::forPageNotFound('Belum ada UPP di tanggal ini.');
        }

        return $this->unduh(UnduhanRekapUpp::pdf($rekap, KertasPdf::dariPermintaan()), 'application/pdf', UnduhanRekapUpp::namaBerkasHari($tanggal));
    }

    /**
     * UPP yang dibuka lebih dulu: UPP pertama yang jamnya tidak sebelum
     * `$jamKini` (hanya untuk hari ini), selain itu UPP pertama hari itu.
     * Murni.
     *
     * @param list<array{id: int, jam: string|null}> $upp urut jam
     *
     * @return array{id: int, jam: string|null}|null
     */
    public static function uppAwal(array $upp, ?string $jamKini): ?array
    {
        if ($jamKini !== null) {
            foreach ($upp as $u) {
                if ($u['jam'] === null || $u['jam'] >= $jamKini) {
                    return $u;
                }
            }
        }

        return $upp[0] ?? null;
    }

    private function unduh(string $isi, string $jenis, string $nama): ResponseInterface
    {
        return $this->response
            ->setContentType($jenis)
            ->setHeader('Content-Disposition', 'attachment; filename="' . $nama . '"')
            ->setHeader('Cache-Control', 'no-store')
            ->setBody($isi);
    }

    private static function teks(mixed $nilai): ?string
    {
        return is_string($nilai) && $nilai !== '' ? $nilai : null;
    }
}
