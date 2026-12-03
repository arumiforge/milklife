<?php

namespace App\Libraries\Hasil;

use App\Libraries\HariLomba\PdfHariLomba;

/**
 * Unduhan PDF jadwal pertandingan satu hari (F9-07), A4 tegak: waktu, nomor,
 * putra/putri, kelompok umur, babak, dan lokasi, seperti tabel di halaman
 * publik `jadwal` (tanpa status, karena PDF dicetak sebelum lomba).
 *
 * Baris urut jam per sesi bernomor (F13-04, K219), dengan baris UPP, ISHOMA,
 * dan komponen Trilomba (K220, K221) di tempat jamnya
 * (`JadwalPertandingan::barisHari()`, `SesiLomba::kelompokkan()`).
 *
 *     $unduhan = UnduhanJadwal::untukHari('2026-12-09');   // null bila hari itu kosong
 *     $unduhan->pdf();
 *     UnduhanJadwal::namaBerkas('2026-12-05');   // 'Jadwal_20261205_MilkLifeAthleticsChallenge_2026.pdf'
 */
final class UnduhanJadwal
{
    /**
     * @param string                          $tanggal  'Y-m-d'
     * @param list<array<string, mixed>>      $babak    babak hari itu (`JadwalPertandingan::perHari()`) atau semua babak (`semua()`)
     * @param list<array<string, mixed>>|null $butir    `ButirJadwal::semua()`; `null` = dibaca dari basis data
     * @param list<array<string, mixed>>|null $sesiHari sesi hari itu; `null` = dibaca dari basis data
     */
    public function __construct(
        private readonly string $tanggal,
        private readonly array $babak,
        private ?array $butir = null,
        private ?array $sesiHari = null,
    ) {
    }

    /**
     * Unduhan satu hari dari basis data, atau `null` bila hari itu tidak punya
     * babak maupun butir jadwal.
     */
    public static function untukHari(string $tanggal): ?self
    {
        $babak = (new JadwalPertandingan())->semua();
        $butir = (new ButirJadwal())->semua();

        return in_array($tanggal, JadwalPertandingan::hariJadwal($babak, $butir), true) ? new self($tanggal, $babak, $butir) : null;
    }

    public static function namaBerkas(string $tanggal): string
    {
        return 'Jadwal_' . PdfHariLomba::rapat($tanggal) . PdfHariLomba::akhiranBerkas() . '.pdf';
    }

    /**
     * Baris hari itu dikelompokkan per sesi.
     *
     * @return list<array<string, mixed>>
     */
    public function grup(): array
    {
        $this->butir ??= (new ButirJadwal())->semua();
        $this->sesiHari ??= (new SesiLomba())->perHari()[$this->tanggal] ?? [];
        $babak = $this->babak;

        // Babak pemilik komponen di hari lain tetap dikenali.
        $ada = array_column($babak, 'id');

        foreach ($this->butir as $u) {
            if ($u['jenis'] === 'komponen' && $u['tanggal'] === $this->tanggal && $u['babak_id'] !== null && ! in_array($u['babak_id'], $ada, true)) {
                $babak = (new JadwalPertandingan())->semua();

                break;
            }
        }

        return SesiLomba::kelompokkan(JadwalPertandingan::barisHari($this->tanggal, $babak, $this->butir, true), $this->sesiHari);
    }

    public function html(bool $logo): string
    {
        return view('jadwal/pdf', [
            'hari'      => JadwalPertandingan::namaHari($this->tanggal),
            'grup'      => $this->grup(),
            'namaAcara' => PdfHariLomba::namaAcara(),
            'seriTahun' => PdfHariLomba::seriTahun(),
            'logo'      => $logo,
        ], ['saveData' => false]);
    }

    public function pdf(): string
    {
        $mpdf = PdfHariLomba::mpdf(['format' => 'A4']);
        $logo = PdfHariLomba::logoPng();

        if ($logo !== null) {
            $mpdf->imageVars['logo'] = $logo;
        }

        $mpdf->SetTitle('Jadwal pertandingan ' . JadwalPertandingan::namaHari($this->tanggal));
        $mpdf->SetFooter('{PAGENO} / {nbpg}');
        $mpdf->WriteHTML($this->html($logo !== null));

        return $mpdf->Output('', 'S');
    }
}
