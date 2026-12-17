<?php

namespace App\Libraries\Flyer;

use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\SesiLomba;
use App\Libraries\Istilah;

/**
 * Flyer jadwal pertandingan satu hari (F14-07, K242, K251), mengikuti
 * `design/references/flyer-jadwal-seri-1.jpg`: "JADWAL PERTANDINGAN" kuning,
 * nama acara dan seri, hari-tanggal | tempat, garis tipis, kepala tabel
 * gradien oranye ke merah muda (Kode, Waktu, Nomor lomba, Putra/Putri, KU,
 * Babak), lalu baris membulat biru. Putra/Putri, KU, dan nama babak memakai
 * label web Pengaturan > Istilah (F15-22). Latar `latar-jadwal.jpg` (1440 × 1808)
 * dikecilkan ke lebar 1080.
 *
 * - Kolom Kode hanya bila ada baris hari itu yang punya kode (seperti PDF).
 * - Judul sesi bernomor (F13-04, K219) sebagai baris tipis di antara baris.
 * - UPP dan ISHOMA tanpa ikon (K252): UPP oranye muda, sel Kode dan Waktu
 *   digabung berisi jam; ISHOMA hijau muda satu baris rata tengah
 *   "ISHOMA — Istirahat, Sholat, dan Makan" (jam di dalamnya bila ada).
 * - Baris yang tidak muat pindah ke gambar berikutnya (`halaman()`), dengan
 *   tanda "1/3" di pojok kanan bawah.
 *
 *     $baris = FlyerJadwal::baris($unduhanJadwal->grup());
 *     $jpg   = FlyerJadwal::gambar($baris, 'Rabu, 9 Desember 2026', IdentitasAcara::namaSeri(), IdentitasAcara::tempat());
 */
final class FlyerJadwal
{
    public const LATAR = 'latar-jadwal.jpg';

    /**
     * Tinggi bidang baris per gambar (piksel flyer), dari `ATAS` sampai catatan kaki.
     */
    public const TINGGI_BIDANG = 730;

    /**
     * Tinggi tiap jenis baris termasuk jaraknya.
     *
     * @var array<string, int>
     */
    public const TINGGI = [
        'babak'  => 70,
        'upp'    => 70,
        'ishoma' => 62,
        'sesi'   => 42,
    ];

    private const ATAS = 577;

    private const KIRI = 100;

    private const LEBAR = 880;

    private const KUNING = '#FDB515';

    private const PUTIH = '#FFFFFF';

    /**
     * Lebar kolom (piksel flyer), dengan dan tanpa Kode.
     *
     * @var array<string, array<string, int>>
     */
    private const KOLOM = [
        'kode'  => ['kode' => 84, 'waktu' => 112, 'nomor' => 274, 'jk' => 140, 'ku' => 100, 'babak' => 170],
        'tanpa' => ['waktu' => 132, 'nomor' => 312, 'jk' => 150, 'ku' => 110, 'babak' => 176],
    ];

    private const JUDUL_KOLOM = ['kode' => 'Kode', 'waktu' => 'Waktu', 'nomor' => 'Nomor lomba', 'jk' => 'Putra/Putri', 'ku' => 'KU', 'babak' => 'Babak'];

    /**
     * Judul kolom tabel: Putra/Putri dan KU memakai label web Pengaturan >
     * Istilah (F15-22); Kode, Waktu (jam jadwal), Nomor lomba, dan Babak tetap.
     */
    public static function judulKolom(string $kunci): string
    {
        return match ($kunci) {
            'jk'    => Istilah::web('putra') . '/' . Istilah::web('putri'),
            'ku'    => Istilah::web('ku'),
            default => self::JUDUL_KOLOM[$kunci],
        };
    }

    /**
     * Baris flyer dari kelompok sesi satu hari (murni).
     *
     * @param list<array<string, mixed>> $grup `SesiLomba::kelompokkan(JadwalPertandingan::barisHari(…, true), …)`
     *
     * @return list<array{jenis: string, teks?: string, kode?: string, waktu?: string, nomor?: string, jk?: string, ku?: string, babak?: string, judul?: string, isi?: string}>
     */
    public static function baris(array $grup): array
    {
        $hasil = [];

        foreach ($grup as $g) {
            if (($g['nama'] ?? '') !== '') {
                $hasil[] = ['jenis' => 'sesi', 'teks' => SesiLomba::judul($g)];
            }

            foreach ($g['baris'] as $r) {
                $jam = $r['jam'] === null ? '' : jam_id($r['jam']);

                if ($r['jenis'] === 'upp') {
                    $hasil[] = ['jenis' => 'upp', 'waktu' => $jam, 'judul' => (string) $r['butir']['judul'], 'isi' => (string) $r['butir']['isi']];

                    continue;
                }

                if ($r['jenis'] === 'ishoma') {
                    $hasil[] = ['jenis' => 'ishoma', 'teks' => (string) $r['butir']['judul'] . ($jam === '' ? '' : ' · ' . $jam)];

                    continue;
                }

                $b = JadwalPertandingan::babakBaris($r);

                if ($b === null) {
                    continue;
                }

                $hasil[] = [
                    'jenis' => 'babak',
                    'kode'  => $r['nomor_acara'] === null ? '' : (string) $r['nomor_acara'],
                    'waktu' => $jam === '' ? '–' : $jam,
                    'nomor' => $r['jenis'] === 'komponen' ? (string) $r['butir']['judul'] : (string) $b['nomor'],
                    'jk'    => Istilah::jenisKelamin((string) ($b['kategori'] ?? ''), (string) $b['jenis_kelamin']),
                    'ku'    => Istilah::kelompokUmur((string) $b['kelompok_umur']),
                    'babak' => Istilah::babak((string) $b['babak']),
                ];
            }
        }

        return $hasil;
    }

    /**
     * Baris dibagi per gambar menurut tingginya (murni). Judul sesi tidak
     * dibiarkan sendirian di akhir gambar.
     *
     * @param list<array{jenis: string}> $baris
     *
     * @return list<list<array{jenis: string}>> paling sedikit satu gambar
     */
    public static function halaman(array $baris): array
    {
        $halaman = [[]];
        $pakai   = 0;

        foreach ($baris as $b) {
            $tinggi = self::TINGGI[$b['jenis']] ?? self::TINGGI['babak'];
            $ke     = count($halaman) - 1;

            if ($pakai + $tinggi > self::TINGGI_BIDANG && $halaman[$ke] !== []) {
                $pindah = [];

                // Judul sesi di akhir gambar ikut pindah bersama barisnya.
                while ($halaman[$ke] !== [] && end($halaman[$ke])['jenis'] === 'sesi' && count($halaman[$ke]) > 1) {
                    array_unshift($pindah, array_pop($halaman[$ke]));
                }

                $halaman[] = $pindah;
                $pakai     = array_sum(array_map(static fn (array $p): int => self::TINGGI[$p['jenis']], $pindah));
            }

            $halaman[count($halaman) - 1][] = $b;
            $pakai += $tinggi;
        }

        return $halaman;
    }

    /**
     * @param list<array<string, string>> $baris `baris()`
     *
     * @return list<string> isi JPG per gambar
     */
    public static function gambar(array $baris, string $hari, string $acara, string $tempat): array
    {
        $kolom   = self::KOLOM[in_array(true, array_map(static fn (array $b): bool => ($b['kode'] ?? '') !== '', $baris), true) ? 'kode' : 'tanpa'];
        $halaman = self::halaman($baris);
        $jumlah  = count($halaman);
        $jpg     = [];

        foreach ($halaman as $i => $isi) {
            $k = new Kanvas(FCPATH . 'aset/gambar/flyer/' . self::LATAR);
            self::kepala($k, $kolom, $hari, $acara, $tempat);
            $y = self::ATAS;

            foreach ($isi as $b) {
                self::satuBaris($k, $y, $b, $kolom);
                $y += self::TINGGI[$b['jenis']] ?? self::TINGGI['babak'];
            }

            if ($isi === []) {
                $k->teks('Belum ada jadwal di hari ini.', Kanvas::LEBAR / 2, self::ATAS + 40, 30, self::PUTIH, 'tengah');
            }

            $k->teks('Jam bisa bergeser mengikuti jalannya lomba.', Kanvas::LEBAR / 2, Kanvas::TINGGI - 24, 20, self::PUTIH, 'tengah', 700, false);
            FlyerHasil::tandaHalaman($k, $i + 1, $jumlah);
            $jpg[] = $k->jpg();
        }

        return $jpg;
    }

    /**
     * @param array<string, int> $kolom
     */
    private static function kepala(Kanvas $k, array $kolom, string $hari, string $acara, string $tempat): void
    {
        $tengah = Kanvas::LEBAR / 2;
        $k->teks('JADWAL PERTANDINGAN', $tengah, 368, 68, self::KUNING, 'tengah', 960, true, true);
        $k->teks($acara, $tengah, 416, 30, self::PUTIH, 'tengah', 960, true, true);

        // "Hari | Tempat" dengan garis tegak kuning seperti flyer Seri 1.
        $bagian = array_values(array_filter([$hari, $tempat], static fn (string $b): bool => $b !== ''));

        if (count($bagian) === 2) {
            $ukuran = 30;
            $jarak  = 18;

            while ($ukuran > 20 && Kanvas::lebar($bagian[0], $ukuran) + Kanvas::lebar($bagian[1], $ukuran) + 2 * $jarak > 960) {
                $ukuran--;
            }

            $kiri  = Kanvas::lebar($bagian[0], $ukuran);
            $kanan = min(960 - $kiri - 2 * $jarak, Kanvas::lebar($bagian[1], $ukuran));
            $x     = $tengah - ($kiri + 2 * $jarak + $kanan) / 2;
            $k->teks($bagian[0], $x, 452, $ukuran, self::PUTIH, 'kiri', null, true, true);
            $k->garisTegak($x + $kiri + $jarak, 452 - $ukuran * 0.45, $ukuran * 0.9, 3, self::KUNING);
            $k->teks($bagian[1], $x + $kiri + 2 * $jarak, 452, $ukuran, self::PUTIH, 'kiri', $kanan + 1, true, true);
        } elseif ($bagian !== []) {
            $k->teks($bagian[0], $tengah, 452, 30, self::PUTIH, 'tengah', 960, true, true);
        }

        $k->garisPudar(115, 492, 850, 2, '#FFFFFF', 30);

        // Kepala tabel bergradien.
        $k->pilGradien(self::KIRI, 515, self::LEBAR, 48, 24, ['#FFA51B', '#FF5A2E', '#FF1E62', '#FF0A8C']);
        $x = self::KIRI;

        foreach ($kolom as $kunci => $lebar) {
            if ($x > self::KIRI) {
                $k->garisTegak($x, 525, 28, 2, '#7A1F3A', 70);
            }

            $k->teks(self::judulKolom($kunci), $x + $lebar / 2, 539, 22, self::PUTIH, 'tengah', $lebar - 12);
            $x += $lebar;
        }
    }

    /**
     * @param array<string, string> $b
     * @param array<string, int>    $kolom
     */
    private static function satuBaris(Kanvas $k, float $y, array $b, array $kolom): void
    {
        $jenis = $b['jenis'];

        if ($jenis === 'sesi') {
            $k->teks(mb_strtoupper($b['teks']), self::KIRI + 14, $y + 17, 22, self::KUNING, 'kiri', self::LEBAR - 28, true, true);

            return;
        }

        if ($jenis === 'ishoma') {
            $k->kotak(self::KIRI, $y, self::LEBAR, 54, 22, '#D3F5E3');
            $k->teks($b['teks'], self::KIRI + self::LEBAR / 2, $y + 27, 24, '#065F46', 'tengah', self::LEBAR - 40);

            return;
        }

        $tinggi  = 62;
        $tengahY = $y + $tinggi / 2;

        if ($jenis === 'upp') {
            $gabung = ($kolom['kode'] ?? 0) + $kolom['waktu'];
            $k->kotak(self::KIRI, $y, self::LEBAR, $tinggi, 22, '#FDE3D3');
            $k->teks($b['waktu'], self::KIRI + $gabung / 2, $tengahY, 26, '#8A3512', 'tengah', $gabung - 16);
            $k->garisTegak(self::KIRI + $gabung, $y + 12, $tinggi - 24, 2, '#8A3512', 80);
            $x     = self::KIRI + $gabung + 18;
            $lebar = self::LEBAR - $gabung - 36;

            if ($b['isi'] === '') {
                $k->teks($b['judul'], $x, $tengahY, 24, '#8A3512', 'kiri', $lebar);
            } else {
                $k->teks($b['judul'], $x, $y + 20, 22, '#8A3512', 'kiri', $lebar);
                $k->teks($b['isi'], $x, $y + 44, 19, '#8A3512', 'kiri', $lebar, false);
            }

            return;
        }

        $k->kotak(self::KIRI, $y, self::LEBAR, $tinggi, 22, '#0B2F80', 45);
        $x = self::KIRI;

        foreach ($kolom as $kunci => $lebar) {
            if ($x > self::KIRI) {
                $k->garisTegak($x, $y + 12, $tinggi - 24, 2, self::KUNING, 60);
            }

            $warna = in_array($kunci, ['waktu', 'kode'], true) ? self::KUNING : self::PUTIH;
            $k->teks($b[$kunci] ?? '', $x + $lebar / 2, $tengahY, 25, $warna, 'tengah', $lebar - 16);
            $x += $lebar;
        }
    }
}
