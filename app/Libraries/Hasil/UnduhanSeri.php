<?php

namespace App\Libraries\Hasil;

use App\Libraries\HariLomba\DaftarPeserta;
use App\Libraries\HariLomba\PdfHariLomba;
use App\Libraries\Istilah;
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
 * - Cara start (F15-11, K272): kolom Heat dan Lintasan hanya untuk Heat dan
 *   lintasan; start bersama berkolom Kelompok (bila lebih dari satu) dan
 *   Urutan; lapangan hanya Urutan. Kepala PDF yang semua babaknya tanpa
 *   lintasan berjudul "DAFTAR START".
 * - Istilah (F15-13): judul kolom, kepala "HEAT DAN LINTASAN", nama nomor,
 *   kelompok umur, dan nama babak memakai label laporan Pengaturan >
 *   Istilah. Konstanta `HEAT` tetap penanda jenis dokumen.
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
     * Judul kepala PDF daftar heat bila semua babaknya tanpa lintasan (start
     * bersama atau lapangan, F15-11).
     */
    public const DAFTAR_START = 'DAFTAR START';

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

    public function html(): string
    {
        return view('seri/pdf', [
            'dokumen' => $this->kepala(),
            'judul'   => $this->judul,
            'daftar'  => $this->daftar,
            // Kode acak di daftar heat untuk panitia, tidak di lembar juri (F17-03, K332).
            'kodeAcak' => $this->dokumen !== self::LEMBAR_JURI,
        ], ['saveData' => false]);
    }

    public function pdf(string $kertas = KertasPdf::A4): string
    {
        return PdfHariLomba::pdf(($this->dokumen === self::LEMBAR_JURI ? 'Lembar juri ' : 'Daftar heat ') . $this->judul, $this->html(...), $kertas);
    }

    /**
     * Judul kepala PDF: "DAFTAR START" bila semua babak tanpa lintasan.
     * Kepala daftar heat memakai label laporan Heat dan Lintasan (F15-13).
     */
    private function kepala(): string
    {
        if ($this->dokumen !== self::HEAT) {
            return $this->dokumen;
        }

        if ($this->daftar === []) {
            return self::judulHeat();
        }

        foreach ($this->daftar as $d) {
            if (($d['babak']['kolom'] ?? CaraStart::kolom(null, 0))['seri'] === 'Heat') {
                return self::judulHeat();
            }
        }

        return self::DAFTAR_START;
    }

    /**
     * "HEAT DAN LINTASAN" dengan label laporan (F15-13); sama dengan `HEAT`
     * selama istilahnya paket Indonesia.
     */
    public static function judulHeat(): string
    {
        return mb_strtoupper(Istilah::laporan('heat') . ' dan ' . CaraStart::label('Lintasan', 'laporan'));
    }

    /**
     * Kolom Excel satu babak menurut cara startnya (F15-11). Judul kolom
     * memakai label laporan (F15-13); kunci kolom tetap.
     *
     * @param array{seri: string|null, tempat: string} $tempat `CaraStart::kolom()`
     *
     * @return array<string, array{judul: string, jenis?: string}|string>
     */
    public static function kolomExcel(array $tempat, bool $acara): array
    {
        $kolom = ($acara ? ['acara' => ['judul' => 'Kode', 'jenis' => 'angka']] : []) + [
            'nomor'      => 'Nomor',
            'babak'      => 'Babak',
            'jadwal'     => 'Jadwal',
        ];

        if ($tempat['seri'] !== null) {
            $kolom['seri'] = ['judul' => CaraStart::label($tempat['seri'], 'laporan'), 'jenis' => 'angka'];
        }

        return $kolom + [
            'lintasan'   => ['judul' => CaraStart::label($tempat['tempat'], 'laporan'), 'jenis' => 'angka'],
            'nomor_dada' => Istilah::laporan('bib'),
            'nama'       => 'Nama/Regu',
            'anggota'    => 'Anggota',
            'sekolah'    => Istilah::laporan('sekolah'),
            'prestasi'   => Istilah::laporan('prestasi'),
        ];
    }

    public function excel(): EksporExcel
    {
        // Nomor acara babak (F11-07), hanya bila ada babak yang punya nomor.
        $acara = array_filter(array_map(static fn (array $d): ?int => $d['babak']['nomor_acara'] ?? null, $this->daftar)) !== [];
        $pakai = [];
        $utama = null;

        foreach ($this->daftar as $d) {
            $b      = $d['babak'];
            $nomor  = Istilah::nomor($b['nomor'], 'laporan');
            $babak  = Istilah::babak($b['nama'], 'laporan');
            $kolom  = self::kolomExcel($b['kolom'] ?? CaraStart::kolom(null, 0), $acara);
            $jadwal = self::jadwal($b);
            $baris  = [];

            foreach ($d['seri'] as $seri => $peserta) {
                foreach ($peserta as $p) {
                    $baris[] = [
                        'acara'      => $b['nomor_acara'] ?? null,
                        'nomor'      => $nomor['nama'] . ' – ' . $nomor['kelompok_umur'],
                        'babak'      => $babak,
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

            $lembar = (new EksporExcel(DaftarPeserta::judulLembar($nomor['kelompok_umur'] . ' ' . $nomor['nama'] . ' ' . $babak, $pakai), $kolom))->tambahBaris($baris);

            if ($utama === null) {
                $utama = $lembar;
            } else {
                $utama->tambahLembar($lembar);
            }
        }

        return $utama ?? new EksporExcel('Daftar heat', self::kolomExcel(CaraStart::kolom(null, 0), false));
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
