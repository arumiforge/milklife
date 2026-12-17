<?php

namespace App\Libraries\Flyer;

use App\Libraries\Istilah;

/**
 * Flyer juara umum (perolehan medali) satu klasemen kelompok umur (F14-07,
 * K242), mengikuti `design/references/flyer-medali-seri-1.jpg`:
 * "PEROLEHAN MEDALI", "JUARA UMUM KU 15", nama acara dan seri, kepala kolom
 * NO, SEKOLAH, lingkaran emas/perak/perunggu, dan TOTAL. Tiga teratas
 * berbaris kuning dengan kotak nomor dan total oranye; sisanya biru tua
 * dengan kotak biru muda. Paling banyak `BARIS_PER_GAMBAR` sekolah per
 * gambar, sisanya gambar berikutnya ("1/3" di pojok).
 *
 * Kolom total: jumlah medali (metode Medali) atau poin (metode Poin), dengan
 * judul kolom "TOTAL" atau "POIN".
 *
 * "PEROLEHAN MEDALI", "JUARA UMUM", KU, "SEKOLAH", dan "POIN" memakai label
 * web Pengaturan > Istilah (F15-22, K273); medali tetap lingkaran bernomor
 * 1–3 tanpa tulisan Emas, Perak, Perunggu.
 *
 *     $jpg = FlyerMedali::gambar('KU 15', $klasemen['baris'], false, IdentitasAcara::namaSeri());
 */
final class FlyerMedali
{
    public const BARIS_PER_GAMBAR = 8;

    public const LATAR = 'latar-medali.jpg';

    private const ATAS = 467;

    private const TINGGI = 95;

    private const LANGKAH = 104;

    private const KUNING = '#F5B120';

    private const ORANYE = '#E35F2C';

    private const BIRU_MUDA = '#A6D4F2';

    private const BIRU_TUA = '#213A7D';

    private const TULISAN_TUA = '#1F3575';

    private const PUTIH = '#FFFFFF';

    /**
     * Tengah kolom emas, perak, perunggu (piksel flyer).
     */
    private const KOLOM_MEDALI = [669, 768, 867];

    /**
     * Warna lingkaran medali: [luar, dalam, tulisan].
     */
    private const WARNA_MEDALI = [
        ['#E9A100', '#FFD02E', '#B56F00'],
        ['#A9ADB3', '#E3E5E8', '#7B7F86'],
        ['#A4532B', '#D9814F', '#7A3618'],
    ];

    /**
     * @param string                                                                                             $label  "KU 15" atau "KU 10 dan KU 12"
     * @param list<array{peringkat: int, sekolah: string, emas: int, perak: int, perunggu: int, jumlah: int, poin: int}> $baris  `Klasemen::hitung()[…]['baris']`
     * @param bool                                                                                               $poin   metode Poin: kolom total berisi poin
     * @param string                                                                                             $acara  nama acara dan seri (`IdentitasAcara::namaSeri()`)
     *
     * @return list<string> isi JPG per gambar
     */
    public static function gambar(string $label, array $baris, bool $poin, string $acara): array
    {
        $halaman = $baris === [] ? [[]] : array_chunk($baris, self::BARIS_PER_GAMBAR);
        $jumlah  = count($halaman);
        $jpg     = [];

        foreach ($halaman as $i => $isi) {
            $k = new Kanvas(FCPATH . 'aset/gambar/flyer/' . self::LATAR);
            self::kepala($k, $label, $poin, $acara);

            foreach ($isi as $n => $b) {
                self::baris($k, self::ATAS + $n * self::LANGKAH, $b, $poin);
            }

            if ($isi === []) {
                $k->teks('Belum ada juara.', Kanvas::LEBAR / 2, self::ATAS + 40, 30, self::PUTIH, 'tengah');
            }

            FlyerHasil::tandaHalaman($k, $i + 1, $jumlah);
            $jpg[] = $k->jpg();
        }

        return $jpg;
    }

    private static function kepala(Kanvas $k, string $label, bool $poin, string $acara): void
    {
        $tengah = Kanvas::LEBAR / 2;
        $k->teks(mb_strtoupper(Istilah::web('perolehan_medali')), $tengah, 237, 36, self::PUTIH, 'tengah', 1000, true, true);
        $k->teks(mb_strtoupper(Istilah::web('juara_umum') . ' ' . Istilah::kelompokUmur($label)), $tengah, 294, 72, self::PUTIH, 'tengah', 1000, true, true);
        $k->teks($acara, $tengah, 352, 28, self::PUTIH, 'tengah', 1000, true, true);

        // Kepala kolom.
        $k->teks('NO', 81, 431, 24, self::PUTIH, 'tengah');
        $k->teks(mb_strtoupper(Istilah::web('sekolah')), 377, 431, 24, self::PUTIH, 'tengah');

        foreach (self::KOLOM_MEDALI as $i => $x) {
            [$luar, $dalam, $tulisan] = self::WARNA_MEDALI[$i];
            $k->lingkaran($x, 431, 25, $luar);
            $k->lingkaran($x, 431, 20, $dalam);
            $k->teks((string) ($i + 1), $x, 431, 28, $tulisan, 'tengah');
        }

        $k->teks($poin ? mb_strtoupper(Istilah::web('poin')) : 'TOTAL', 973, 431, 24, self::PUTIH, 'tengah', 120);
    }

    /**
     * @param array{peringkat: int, sekolah: string, emas: int, perak: int, perunggu: int, jumlah: int, poin: int} $b
     */
    private static function baris(Kanvas $k, float $y, array $b, bool $poin): void
    {
        $atas    = (int) $b['peringkat'] <= 3;
        $tengahY = $y + self::TINGGI / 2;
        $kotak   = $atas ? self::ORANYE : self::BIRU_MUDA;
        $isiKotak = $atas ? self::PUTIH : self::TULISAN_TUA;
        $tulisan = $atas ? self::TULISAN_TUA : self::PUTIH;
        $garis   = $atas ? self::TULISAN_TUA : self::PUTIH;

        $k->kotak(44, $y, 74, self::TINGGI, 10, $kotak);
        $k->teks($b['peringkat'] . '.', 81, $tengahY, 36, $isiKotak, 'tengah', 66);

        $k->kotak(134, $y, 902, self::TINGGI, 10, $atas ? self::KUNING : self::BIRU_TUA);
        $k->teks(mb_strtoupper(trim($b['sekolah'])), 172, $tengahY, 26, $tulisan, 'kiri', 620 - 20 - 172);

        foreach ([620, 719, 818] as $x) {
            $k->garisTegak($x, $y + 8, self::TINGGI - 16, 2, $garis, $atas ? 30 : 50);
        }

        foreach (['emas', 'perak', 'perunggu'] as $i => $kunci) {
            $k->teks((string) $b[$kunci], self::KOLOM_MEDALI[$i], $tengahY, 32, $tulisan, 'tengah', 90);
        }

        $k->kotak(919, $y + 10, 109, self::TINGGI - 20, 8, $kotak);
        $k->teks((string) ($poin ? $b['poin'] : $b['jumlah']), 973.5, $tengahY, 32, $isiKotak, 'tengah', 96);
    }
}
