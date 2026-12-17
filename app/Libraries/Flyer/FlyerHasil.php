<?php

namespace App\Libraries\Flyer;

use App\Libraries\Istilah;

/**
 * Flyer hasil final per nomor dan daftar start per heat (F14-07, K242),
 * mengikuti `design/references/flyer-hasil-seri-1-disamarkan.jpg`.
 *
 * - Kepala: tulisan kecil ("HASIL FINAL" atau "DAFTAR START · HEAT 1"), nama
 *   nomor besar ("LOMPAT TINGGI PUTRA KU 18"), garis tipis, lalu nama acara
 *   dan seri serta hari-tanggal | tempat.
 * - Baris: kotak kiri biru muda (peringkat "1.", atau lintasan/urutan
 *   berlabel kecil untuk daftar start), kotak biru tua berisi nomor BIB
 *   dengan tulisan kecil "BIB" (regu tanpa BIB), nama huruf besar dan
 *   sekolah (regu: anggota), dan kotak prestasi biru muda (hasil saja).
 * - Paling banyak `BARIS_PER_GAMBAR` baris per gambar; sisanya gambar
 *   berikutnya dengan tanda "1/3" di pojok kanan bawah.
 * - Latar biru untuk putra dan campuran, oranye untuk putri (`latar()`).
 * - Tulisan kecil di bawah nomor atlet memakai label web BIB Pengaturan >
 *   Istilah (F15-22).
 *
 *     $jpg = FlyerHasil::gambar(['kecil' => 'HASIL FINAL', 'judul' => 'LARI 60 M PUTRA KU 10', 'keterangan' => ['MilkLife …', 'Rabu, …'], 'kategori' => 'putra', 'label_kiri' => null, 'prestasi' => true], $baris);
 */
final class FlyerHasil
{
    public const BARIS_PER_GAMBAR = 8;

    public const LATAR_BIRU = 'latar-hasil-biru.jpg';

    public const LATAR_ORANYE = 'latar-hasil-oranye.jpg';

    private const BIRU_MUDA = '#A6D4F2';

    private const BIRU_TUA = '#213A7D';

    private const TULISAN_TUA = '#1F3575';

    private const PUTIH = '#FFFFFF';

    private const ABU = '#C9D6F0';

    /**
     * Baris pertama dan jaraknya (piksel flyer).
     */
    private const ATAS = 466;

    private const TINGGI = 95;

    private const LANGKAH = 104;

    /**
     * Berkas latar: oranye untuk kategori putri, selain itu biru.
     */
    public static function latar(string $kategori): string
    {
        return FCPATH . 'aset/gambar/flyer/' . ($kategori === 'putri' ? self::LATAR_ORANYE : self::LATAR_BIRU);
    }

    /**
     * Baris dibagi per gambar (murni).
     *
     * @template T
     *
     * @param list<T> $baris
     *
     * @return list<list<T>> paling sedikit satu gambar (kosong bila tanpa baris)
     */
    public static function halaman(array $baris): array
    {
        return $baris === [] ? [[]] : array_chunk($baris, self::BARIS_PER_GAMBAR);
    }

    /**
     * @param array{kecil: string, judul: string, keterangan: list<string>, kategori: string, label_kiri: string|null, prestasi: bool} $kepala
     * @param list<array{kiri: string, bib: string|null, nama: string, sekolah: string, prestasi?: string|null}>                     $baris
     *
     * @return list<string> isi JPG per gambar
     */
    public static function gambar(array $kepala, array $baris): array
    {
        $halaman = self::halaman($baris);
        $jumlah  = count($halaman);
        $jpg     = [];

        foreach ($halaman as $i => $isi) {
            $k = new Kanvas(self::latar($kepala['kategori']));
            self::kepala($k, $kepala);

            foreach ($isi as $n => $b) {
                self::baris($k, self::ATAS + $n * self::LANGKAH, $b, $kepala['label_kiri'], $kepala['prestasi']);
            }

            if ($isi === []) {
                $k->teks('Belum ada peserta.', Kanvas::LEBAR / 2, self::ATAS + 40, 30, self::PUTIH, 'tengah');
            }

            self::tandaHalaman($k, $i + 1, $jumlah);
            $jpg[] = $k->jpg();
        }

        return $jpg;
    }

    /**
     * Tanda "1/3" di pojok kanan bawah bila lebih dari satu gambar.
     */
    public static function tandaHalaman(Kanvas $k, int $ke, int $jumlah): void
    {
        if ($jumlah > 1) {
            $k->teks($ke . '/' . $jumlah, Kanvas::LEBAR - 44, Kanvas::TINGGI - 24, 24, self::PUTIH, 'kanan', null, true, true);
        }
    }

    /**
     * @param array{kecil: string, judul: string, keterangan: list<string>} $kepala
     */
    private static function kepala(Kanvas $k, array $kepala): void
    {
        $tengah = Kanvas::LEBAR / 2;
        $k->teks(mb_strtoupper($kepala['kecil']), $tengah, 243, 36, self::PUTIH, 'tengah', 1000, true, true);
        $k->teks(mb_strtoupper($kepala['judul']), $tengah, 292, 56, self::PUTIH, 'tengah', 1000, true, true);
        $k->garisPudar(44, 332, 992, 2, '#CFE4F7');

        foreach (array_slice($kepala['keterangan'], 0, 2) as $i => $teks) {
            $k->teks($teks, $tengah, 367 + $i * 36, 28, self::PUTIH, 'tengah', 1000, true, true);
        }
    }

    /**
     * @param array{kiri: string, bib: string|null, nama: string, sekolah: string, prestasi?: string|null} $b
     */
    private static function baris(Kanvas $k, float $y, array $b, ?string $labelKiri, bool $prestasi): void
    {
        $tengahY = $y + self::TINGGI / 2;

        // Kotak kiri: peringkat, atau lintasan/urutan berlabel kecil.
        $k->kotak(44, $y, 74, self::TINGGI, 10, self::BIRU_MUDA);

        if ($labelKiri === null) {
            $k->teks($b['kiri'], 81, $tengahY, 36, self::TULISAN_TUA, 'tengah', 66);
        } else {
            $k->teks($b['kiri'], 81, $y + 40, 38, self::TULISAN_TUA, 'tengah', 66);
            $k->teks(mb_strtoupper($labelKiri), 81, $y + 76, 11, self::TULISAN_TUA, 'tengah', 66);
        }

        $k->kotak(134, $y, 902, self::TINGGI, 10, self::BIRU_TUA);
        $xNama = 160;

        if ($b['bib'] !== null) {
            $k->teks($b['bib'], 221, $y + 37, 36, self::PUTIH, 'tengah', 160);
            $k->teks(Istilah::web('bib'), 221, $y + 69, 18, self::PUTIH, 'tengah', 160);
            $k->garisTegak(308, $y + 8, self::TINGGI - 16, 2, self::PUTIH, 60);
            $xNama = 334;
        }

        $kanan = 1036 - 24;

        if ($prestasi) {
            $k->kotak(834, $y + 10, 194, self::TINGGI - 20, 8, self::BIRU_MUDA);
            $teks = trim((string) ($b['prestasi'] ?? ''));
            $k->teks($teks === '' ? '–' : $teks, 931, $tengahY, 30, self::TULISAN_TUA, 'tengah', 178);
            $kanan = 834 - 20;
        }

        $nama    = mb_strtoupper(trim($b['nama']));
        $sekolah = trim($b['sekolah']);

        if ($sekolah === '') {
            $k->teks($nama, $xNama, $tengahY, 30, self::PUTIH, 'kiri', $kanan - $xNama);
        } else {
            $k->teks($nama, $xNama, $y + 35, 30, self::PUTIH, 'kiri', $kanan - $xNama);
            $k->teks($sekolah, $xNama, $y + 68, 22, self::ABU, 'kiri', $kanan - $xNama, false);
        }
    }
}
