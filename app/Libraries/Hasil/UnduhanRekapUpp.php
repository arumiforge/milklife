<?php

namespace App\Libraries\Hasil;

use App\Libraries\HariLomba\PdfHariLomba;
use App\Libraries\KertasPdf;

/**
 * Unduhan Rekap UPP (F15-17, K276, K278): PDF per UPP dan PDF satu hari
 * (tiap UPP mulai halaman baru, nomor halaman mulai lagi), A4 atau F4
 * (`KertasPdf`). Word (.docx) ditunda (K291).
 *
 * Gaya lembar resmi mono (K290) seperti Buku Acara panitia Seri 2: Courier
 * New dari `font/` (`PdfHariLomba::opsiHurufResmi()`), hitam-putih, kepala
 * rata tengah "MILKLIFE ATHLETICS CHALLENGE / SERI 2 TAHUN 2026 / REKAP JUARA
 * UPP / Rabu, 9 Desember 2026 pukul 11.30 WIB" dengan garis tebal di
 * bawahnya, kaki "n dari N".
 *
 *     $rekap = (new RekapUpp())->rekap(12);
 *     UnduhanRekapUpp::pdf([$rekap], 'f4');
 *     UnduhanRekapUpp::namaBerkas($rekap['butir']);       // 'RekapUPP_20261209_1130_MilkLifeAthleticsChallenge_2026.pdf'
 *     UnduhanRekapUpp::namaBerkasHari('2026-12-09');         // 'RekapUPP_20261209_MilkLifeAthleticsChallenge_2026.pdf'
 */
final class UnduhanRekapUpp
{
    /**
     * Ukuran huruf isi (pt).
     */
    public const UKURAN_HURUF = 10;

    /**
     * Margin kiri dan kanan (mm).
     */
    public const MARGIN = 13;

    /**
     * Kolom tabel juara: judul => lebar mm (`null` = sisa). CR (tanpa judul)
     * dan Ket. hanya dalam `kolom()` bila nomor itu memakainya.
     *
     * @var array<string, int|null>
     */
    public const KOLOM = ['Juara' => 14, 'BIB' => 14, 'Nama' => null, 'Sekolah' => 52, 'Prestasi' => 25, 'Paraf' => 24];

    /**
     * Judul kolom CR (kosong, seperti Buku Hasil) dan kolom kode.
     */
    public const KOLOM_REKOR = '';

    public const KOLOM_KODE = 'Ket.';

    /**
     * Kolom tabel juara satu nomor (F15-25, K297): CR di kolom tanpa judul
     * tepat setelah Prestasi bila ada juara yang membuat rekor, lalu Ket.
     * bila ada kode di samping prestasi; Sekolah menyempit seperlunya.
     *
     * @param list<array<string, mixed>> $juara `RekapUpp::rekap()['nomor'][…]['juara']`
     *
     * @return array<string, int|null>
     */
    public static function kolom(array $juara): array
    {
        $rekor = in_array(true, array_column($juara, 'rekor'), true);
        $kode  = array_filter(array_column($juara, 'kode')) !== [];
        $kolom = self::KOLOM;
        unset($kolom['Paraf']);
        $kolom['Sekolah'] = (int) self::KOLOM['Sekolah'] - ($rekor ? 6 : 0) - ($kode ? 12 : 0);

        return $kolom
            + ($rekor ? [self::KOLOM_REKOR => 10] : [])
            + ($kode ? [self::KOLOM_KODE => 18] : [])
            + ['Paraf' => self::KOLOM['Paraf']];
    }

    /**
     * PDF satu UPP atau beberapa UPP (satu hari). Tiap UPP mulai halaman
     * baru dengan kepala dan nomor halamannya sendiri.
     *
     * @param list<array<string, mixed>> $rekap `RekapUpp::rekap()`
     */
    public static function pdf(array $rekap, string $kertas = KertasPdf::A4): string
    {
        $mpdf = PdfHariLomba::mpdf(KertasPdf::opsi($kertas) + [
            'margin_left'   => self::MARGIN,
            'margin_right'  => self::MARGIN,
            'margin_top'    => 34,
            'margin_header' => 9,
            'margin_bottom' => 16,
            'margin_footer' => 8,
        ] + PdfHariLomba::opsiHurufResmi());
        $mpdf->use_kwt = true;
        $mpdf->SetTitle(count($rekap) === 1 ? self::judulBerkas($rekap[0]) : 'Rekap juara UPP ' . (isset($rekap[0]) ? JadwalPertandingan::namaHari($rekap[0]['butir']['tanggal']) : ''));
        $mpdf->WriteHTML(self::html($rekap));

        return $mpdf->Output('', 'S');
    }

    /**
     * HTML untuk mPDF (`pdf()`).
     *
     * @param list<array<string, mixed>> $rekap
     */
    public static function html(array $rekap): string
    {
        return view('admin/rekap_upp/pdf', [
            'rekap' => $rekap,
            'acara' => self::kepalaAcara(),
        ], ['saveData' => false, 'debug' => false]);
    }

    /**
     * Dua baris kepala acara: "MILKLIFE ATHLETICS CHALLENGE", "SERI 2 TAHUN 2026".
     *
     * @return list<string>
     */
    public static function kepalaAcara(): array
    {
        return array_values(array_filter([PdfHariLomba::namaAcara(), mb_strtoupper(PdfHariLomba::seriTahun())], static fn (string $b): bool => $b !== ''));
    }

    /**
     * Kolom tabel juara umum: judul => lebar mm (`null` = sisa).
     *
     * @return array<string, int|null>
     */
    public static function kolomJuaraUmum(bool $poin): array
    {
        return ['Juara' => 16, 'Sekolah' => null, 'I' => 11, 'II' => 11, 'III' => 11] + ($poin ? ['Poin' => 14] : []) + ['Paraf' => 24];
    }

    /**
     * Isi satu baris juara umum, sejajar `kolomJuaraUmum()`.
     *
     * @param array<string, mixed> $baris baris `Klasemen::hitung()`
     *
     * @return list<string>
     */
    public static function barisJuaraUmum(array $baris, bool $poin): array
    {
        return [
            (string) $baris['juara_umum'],
            (string) $baris['sekolah'],
            (string) $baris['emas'],
            (string) $baris['perak'],
            (string) $baris['perunggu'],
            ...($poin ? [(string) $baris['poin']] : []),
            '',
        ];
    }

    /**
     * Nama berkas PDF satu UPP: `RekapUPP_20261209_1130_MilkLifeAthleticsChallenge_2026.pdf`.
     *
     * @param array{tanggal: string, jam: string|null} $butir
     */
    public static function namaBerkas(array $butir): string
    {
        $jam = $butir['jam'] === null ? '' : '_' . PdfHariLomba::rapat($butir['jam']);

        return 'RekapUPP_' . PdfHariLomba::rapat($butir['tanggal']) . $jam . PdfHariLomba::akhiranBerkas() . '.pdf';
    }

    /**
     * Nama berkas PDF satu hari: `RekapUPP_20261209_MilkLifeAthleticsChallenge_2026.pdf`.
     */
    public static function namaBerkasHari(string $tanggal): string
    {
        return 'RekapUPP_' . PdfHariLomba::rapat($tanggal) . PdfHariLomba::akhiranBerkas() . '.pdf';
    }

    /**
     * Judul berkas: "Rekap juara UPP Rabu, 9 Desember 2026 pukul 11.30".
     *
     * @param array<string, mixed> $rekap
     */
    private static function judulBerkas(array $rekap): string
    {
        return 'Rekap juara UPP ' . $rekap['waktu'];
    }
}
