<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Panel\EksporExcel;
use App\Libraries\Panel\SekolahPerKu;
use CodeIgniter\HTTP\DownloadResponse;

/**
 * Sekolah per KU (F14-12, K249): jumlah sekolah (tim) di setiap kelompok
 * umur, bukan jumlah atlet. Angkanya dari `Panel\SekolahPerKu`.
 *
 * - `admin/sekolah-per-ku[?ku=<id>]`: kartu angka, tabel ringkas per KU, dan
 *   rincian satu KU (daftar sekolah dan sekolah per nomor lomba). KU dipilih
 *   lewat tab atau baris tabel ringkas; bawaannya KU pertama yang punya sekolah.
 * - `admin/sekolah-per-ku/excel`: satu berkas, lembar Ringkas, satu lembar per
 *   KU (daftar sekolah), dan lembar Per nomor lomba.
 *
 * Hanya akun admin; akun juri dan wasit ditolak `AdminFilter`.
 */
class SekolahPerKuController extends BaseController
{
    public function index(): string
    {
        $data  = (new SekolahPerKu())->susun();
        $minta = (int) $this->request->getGet('ku');
        $pilih = isset($data['ku'][$minta]) ? $minta : null;

        if ($pilih === null) {
            foreach ($data['ku'] as $id => $ku) {
                if ($ku['sekolah'] > 0) {
                    $pilih = $id;
                    break;
                }
            }
        }

        return view('admin/sekolah_per_ku/index', [
            'data'  => $data,
            'pilih' => $pilih ?? array_key_first($data['ku']),
        ]);
    }

    public function excel(): DownloadResponse
    {
        $data  = (new SekolahPerKu())->susun();
        $nama  = ['ringkas', 'per nomor lomba'];
        $excel = (new EksporExcel('Ringkas', SekolahPerKu::KOLOM_RINGKAS))->tambahBaris(SekolahPerKu::barisRingkas($data));

        foreach ($data['ku'] as $id => $ku) {
            $excel->tambahLembar(
                (new EksporExcel(self::judulLembar($ku['nama'], $nama), SekolahPerKu::KOLOM_SEKOLAH))
                    ->tambahBaris(SekolahPerKu::barisSekolah($data['sekolah'][$id] ?? [])),
            );
        }

        $excel->tambahLembar((new EksporExcel('Per nomor lomba', SekolahPerKu::KOLOM_NOMOR))->tambahBaris(SekolahPerKu::barisNomor($data)));

        return $excel->unduh('Sekolah_per_KU_' . date('Ymd_His'));
    }

    /**
     * Nama lembar KU: paling banyak 31 huruf, tanpa tanda yang dilarang
     * Excel, dan tidak kembar dengan lembar lain (huruf besar/kecil sama).
     *
     * @param list<string> $sudah nama lembar yang sudah dipakai, huruf kecil
     */
    private static function judulLembar(string $judul, array &$sudah): string
    {
        $dasar = trim(mb_substr((string) preg_replace('/[\\\\\/\?\*:\[\]]+/u', ' ', $judul), 0, 28));
        $dasar = $dasar === '' ? 'KU' : $dasar;
        $hasil = $dasar;

        for ($i = 2; in_array(mb_strtolower($hasil), $sudah, true); $i++) {
            $hasil = $dasar . ' ' . $i;
        }

        $sudah[] = mb_strtolower($hasil);

        return $hasil;
    }
}
