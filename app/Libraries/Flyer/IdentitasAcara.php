<?php

namespace App\Libraries\Flyer;

use App\Controllers\Admin\Pengaturan\AcaraController;
use App\Libraries\HariLomba\PdfHariLomba;
use App\Libraries\Hasil\JadwalPertandingan;

/**
 * Tulisan acara di kepala flyer (F14-07, K242), dari Pengaturan > Acara:
 *
 *     IdentitasAcara::namaSeri();                 // 'MilkLife Athletics Challenge Seri 2 - 2026'
 *     IdentitasAcara::hariTempat('2026-12-09');   // 'Rabu, 9 Desember 2026 | Supersoccer Arena, Kudus'
 *     IdentitasAcara::namaBerkas('Jadwal', '20261209', 'jpg');   // 'Flyer_Jadwal_20261209_MilkLifeAthleticsChallenge_2026.jpg'
 */
final class IdentitasAcara
{
    /**
     * "MilkLife Athletics Challenge Seri 2 - 2026"; bagian kosong dilewati.
     */
    public static function namaSeri(): string
    {
        $seri  = trim((string) setting('Acara.seri'));
        $tahun = trim((string) setting('Acara.tahun'));

        return trim(AcaraController::namaTampil() . ($seri !== '' ? ' Seri ' . $seri : '') . ($tahun !== '' ? ' - ' . $tahun : ''));
    }

    public static function tempat(): string
    {
        return trim((string) setting('Acara.tempat'));
    }

    /**
     * Hari-tanggal dan tempat dipisah " | "; tanpa tanggal, rentang tanggal acara.
     *
     * @return list<string> bagian yang ada: [hari-tanggal, tempat]
     */
    public static function bagianHariTempat(?string $tanggal): array
    {
        $hari = $tanggal !== null && $tanggal !== ''
            ? JadwalPertandingan::namaHari($tanggal)
            : trim((string) rentang_tanggal_id(setting('Acara.tanggal_mulai'), setting('Acara.tanggal_selesai')));

        return array_values(array_filter([$hari, self::tempat()], static fn (string $b): bool => $b !== ''));
    }

    public static function hariTempat(?string $tanggal): string
    {
        return implode(' | ', self::bagianHariTempat($tanggal));
    }

    /**
     * Nama berkas unduhan: `Flyer_<jenis>_<bagian>_MilkLifeAthleticsChallenge_2026.<akhiran>`.
     */
    public static function namaBerkas(string $jenis, string $bagian, string $akhiran): string
    {
        $bagian = PdfHariLomba::rapat($bagian);

        return 'Flyer_' . $jenis . ($bagian === '' ? '' : '_' . $bagian) . PdfHariLomba::akhiranBerkas() . '.' . $akhiran;
    }
}
