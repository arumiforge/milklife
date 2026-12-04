<?php

namespace App\Libraries\Hasil;

use App\Libraries\HariLomba\DaftarPeserta;
use App\Libraries\HariLomba\PdfHariLomba;
use App\Libraries\KertasPdf;
use App\Libraries\Panel\EksporExcel;

/**
 * Unduhan daftar seri dan lintasan (*start list*, F9-08) untuk pertemuan
 * teknik dan juri: satu nomor (semua babak yang sudah dibagi) atau satu hari
 * (babak terjadwal hari itu, urut jam).
 *
 * - PDF A4 atau F4 tegak berkepala "HEAT DAN LINTASAN" (lembar juri: "LEMBAR
 *   JURI") dan judulnya (F14-04, K241): tiap babak satu bagian, tiap seri
 *   satu tabel (lintasan, BIB, nama, sekolah) dengan kolom Prestasi kosong
 *   untuk juri. Babak yang belum dikunci diberi tanda "Belum dikunci".
 * - Excel: satu lembar per babak, kolom seri dan lintasan.
 * - Nomor acara babak (F11-07) di kepala tiap babak dan kolom Acara Excel.
 *
 *     $unduhan = new UnduhanSeri('Lari 60 m putra – KU 10', $seri->untukUnduhan([12, 13]));
 *     $unduhan->pdf('f4');
 *     (new UnduhanSeri($judul, $daftar, UnduhanSeri::LEMBAR_JURI))->pdf();
 *     $unduhan->excel()->unduh(UnduhanSeri::namaBerkas('Lari 60 m putra KU 10', 'xlsx'));
 */
final class UnduhanSeri
{
    /**
     * Judul kepala PDF daftar heat.
     */
    public const HEAT = 'HEAT DAN LINTASAN';

    /**
     * Judul kepala PDF lembar juri (`admin/juri/babak/<id>/pdf`).
     */
    public const LEMBAR_JURI = 'LEMBAR JURI';

    /**
     * @param string                     $judul    keterangan di bawah judul kepala, misalnya nama nomor, babak, atau hari
     * @param list<array<string, mixed>> $daftar   `SeriLintasan::untukUnduhan()`
     * @param string                     $dokumen  judul kepala: `HEAT` atau `LEMBAR_JURI`
     */
    public function __construct(private readonly string $judul, private readonly array $daftar, private readonly string $dokumen = self::HEAT)
    {
    }

    public static function namaBerkas(string $judul, string $akhiran): string
    {
        return 'Daftar_Heat_' . PdfHariLomba::rapat($judul) . PdfHariLomba::akhiranBerkas() . '.' . $akhiran;
    }

    public function html(bool $logo): string
    {
        return view('seri/pdf', [
            'dokumen' => $this->dokumen,
            'judul'   => $this->judul,
            'daftar'  => $this->daftar,
            'logo'    => $logo,
        ], ['saveData' => false]);
    }

    public function pdf(string $kertas = KertasPdf::A4): string
    {
        return PdfHariLomba::pdf(($this->dokumen === self::LEMBAR_JURI ? 'Lembar juri ' : 'Daftar heat ') . $this->judul, $this->html(...), $kertas);
    }

    public function excel(): EksporExcel
    {
        $kolom = [
            'nomor'      => 'Nomor',
            'babak'      => 'Babak',
            'jadwal'     => 'Jadwal',
            'seri'       => ['judul' => 'Heat', 'jenis' => 'angka'],
            'lintasan'   => ['judul' => 'Lintasan/Urutan', 'jenis' => 'angka'],
            'nomor_dada' => 'No. Atlet',
            'nama'       => 'Nama/Regu',
            'anggota'    => 'Anggota',
            'sekolah'    => 'Sekolah',
            'prestasi'   => 'Prestasi',
        ];

        // Nomor acara babak (F11-07), hanya bila ada babak yang punya nomor.
        if (array_filter(array_map(static fn (array $d): ?int => $d['babak']['nomor_acara'] ?? null, $this->daftar)) !== []) {
            $kolom = ['acara' => ['judul' => 'Kode', 'jenis' => 'angka']] + $kolom;
        }

        $pakai = [];
        $utama = null;

        foreach ($this->daftar as $d) {
            $b      = $d['babak'];
            $jadwal = self::jadwal($b);
            $baris  = [];

            foreach ($d['seri'] as $seri => $peserta) {
                foreach ($peserta as $p) {
                    $baris[] = [
                        'acara'      => $b['nomor_acara'] ?? null,
                        'nomor'      => $b['nomor']['nama'] . ' – ' . $b['nomor']['kelompok_umur'],
                        'babak'      => $b['nama'],
                        'jadwal'     => $jadwal,
                        'seri'       => $seri === 0 ? null : $seri,
                        'lintasan'   => $p['lintasan'],
                        'nomor_dada' => $p['nomor_dada'],
                        'nama'       => $p['nama'],
                        'anggota'    => implode(', ', $p['anggota']),
                        'sekolah'    => $p['sekolah'],
                        'prestasi'   => $p['prestasi_teks'],
                    ];
                }
            }

            $lembar = (new EksporExcel(DaftarPeserta::judulLembar($b['nomor']['kelompok_umur'] . ' ' . $b['nomor']['nama'] . ' ' . $b['nama'], $pakai), $kolom))->tambahBaris($baris);

            if ($utama === null) {
                $utama = $lembar;
            } else {
                $utama->tambahLembar($lembar);
            }
        }

        return $utama ?? new EksporExcel('Daftar heat', $kolom);
    }

    /**
     * "Sabtu, 5 Desember 2026 07.30 · Lintasan utama" (jam 24 jam, K217),
     * kosong bila belum dijadwalkan.
     *
     * @param array<string, mixed> $babak `SeriLintasan::babak()`
     */
    public static function jadwal(array $babak): string
    {
        if ($babak['tanggal'] === null) {
            return '';
        }

        $teks = JadwalPertandingan::namaHari($babak['tanggal']) . ($babak['jam'] === null ? '' : ' ' . jam_id($babak['jam']));

        return $babak['lokasi'] === '' ? $teks : $teks . ' · ' . $babak['lokasi'];
    }
}
