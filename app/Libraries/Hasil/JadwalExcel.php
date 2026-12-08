<?php

namespace App\Libraries\Hasil;

use App\Libraries\Panel\EksporExcel;
use DateTimeImmutable;
use DateTimeInterface;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\IReader;
use PhpOffice\PhpSpreadsheet\Shared\Date as TanggalExcel;
use Throwable;

/**
 * Excel jadwal berformat panitia (F12-11, K208): satu baris per seri (heat).
 *
 * Kolom (lembar "Jadwal", urut tanggal lalu waktu):
 *
 * | Tanggal    | Nomor seri | Waktu mulai | Nomor lomba | Putra/Putri | KU    | Babak      |
 * |------------|------------|-------------|-------------|-------------|-------|------------|
 * | 09/12/2026 | 1          | 07.00       | Lari 40 m   | Putri       | KU 8  | Penyisihan |
 *
 * Jadwal dikelompokkan per tanggal lewat kolom Tanggal di satu lembar (bukan
 * satu lembar per hari), supaya berkas mudah disaring, diurutkan, dan diunggah
 * lagi tanpa bergantung pada nama lembar.
 *
 * Pembacaan dibuat pemaaf karena berkas diisi panitia dengan tangan:
 * - judul kolom dikenali tanpa memandang huruf besar, spasi, dan tanda baca,
 *   termasuk sebutan lain ("Waktu", "Jam", "Kategori" untuk nomor lomba,
 *   "Jenis kelamin" untuk putra/putri), dan baris judul boleh tidak di baris 1;
 * - semua lembar yang punya baris judul dibaca; lembar lain (misalnya
 *   "Petunjuk") dilewati;
 * - tanggal: sel tanggal Excel, `09/12/2026`, `2026-12-09`, `Rabu, 9 Desember 2026`,
 *   atau `9 Des` (tahun acara); tanggal kosong mengikuti baris di atasnya,
 *   dan tanpa kolom Tanggal dipakai nama lembar (misalnya "9 Des");
 * - waktu: sel jam Excel, `07.00`, `07:00`, `7.00 WIB`, `0700`, atau angka 7,3 (07.30);
 * - babak: `Semi Final`, `semifinal`, `SF`, `FINAL`, dan seterusnya;
 * - putra/putri: Putra, Putri, Mixed, juga PA/PI, L/P, dan Campuran;
 * - nomor seri kosong = seri 1; "Seri 2" atau "Heat 2" dibaca 2.
 *
 * Kecocokan nomor lomba dan KU dengan data web diperiksa `ImporJadwal`.
 *
 *     $excel = JadwalExcel::ekspor((new JadwalPertandingan())->semua(), (new SesiLomba())->semua(), (new ButirJadwal())->semua());
 *     $excel->unduh('Jadwal_pertandingan.xlsx');
 *     $baca  = JadwalExcel::bacaBerkas($jalur, 2026);   // ['baris' => […], 'galat' => null]
 */
final class JadwalExcel
{
    /**
     * Kunci => judul kolom, berurutan seperti di berkas.
     *
     * @var array<string, string>
     */
    public const KOLOM = [
        'tanggal'  => 'Tanggal',
        'seri'     => 'Nomor heat',
        'jam'      => 'Waktu mulai',
        'nomor'    => 'Nomor lomba',
        'kategori' => 'Putra/Putri',
        'ku'       => 'KU',
        'babak'    => 'Babak',
    ];

    public const UKURAN_MAKSIMAL = 2 * 1024 * 1024;

    /**
     * @var list<string>
     */
    public const EKSTENSI = ['xlsx', 'xls', 'csv'];

    /**
     * Baris data paling banyak per unggahan (jadwal empat hari cukup beberapa ratus).
     */
    public const BARIS_MAKSIMAL = 1500;

    public const SERI_MAKSIMAL = 99;

    /**
     * Kolom yang wajib ada di baris judul.
     */
    private const WAJIB = ['jam', 'nomor', 'kategori', 'ku', 'babak'];

    /**
     * Judul kolom yang dikenali (huruf kecil dan angka saja).
     *
     * @var array<string, list<string>>
     */
    private const JUDUL = [
        'tanggal'  => ['tanggal', 'tgl', 'hari', 'haritanggal', 'haritgl', 'tanggallomba', 'date'],
        'seri'     => ['nomorseri', 'noseri', 'nmrseri', 'seri', 'heat', 'nomorheat', 'noheat', 'seriheat', 'serike', 'heatke'],
        'jam'      => ['waktumulai', 'waktu', 'jam', 'jammulai', 'mulai', 'pukul', 'waktuwib', 'jamwib', 'time'],
        'nomor'    => ['nomorlomba', 'nolomba', 'nmrlomba', 'lomba', 'kategori', 'kategorilomba', 'matalomba', 'nomor', 'event', 'cabang'],
        'kategori' => ['putraputri', 'jeniskelamin', 'kelamin', 'gender', 'papi', 'jk', 'lp', 'putraputrimixed', 'putraputricampuran'],
        'ku'       => ['ku', 'kelompokumur', 'kelompokusia', 'umur', 'kelompok', 'kategoriumur'],
        'babak'    => ['babak', 'jenisbabak', 'round', 'tahap', 'tahapan'],
    ];

    /**
     * Isian putra/putri (huruf kecil saja) => kode kategori nomor lomba.
     *
     * @var array<string, string>
     */
    private const KATEGORI = [
        'putra' => 'putra', 'pa' => 'putra', 'l' => 'putra', 'laki' => 'putra', 'lakilaki' => 'putra', 'pria' => 'putra', 'male' => 'putra', 'boys' => 'putra', 'men' => 'putra',
        'putri' => 'putri', 'pi' => 'putri', 'p' => 'putri', 'perempuan' => 'putri', 'wanita' => 'putri', 'female' => 'putri', 'girls' => 'putri', 'women' => 'putri',
        'mixed' => 'mix', 'mix' => 'mix', 'campuran' => 'mix', 'gabungan' => 'mix', 'putraputri' => 'mix', 'putradanputri' => 'mix', 'papi' => 'mix', 'lp' => 'mix',
    ];

    private const BULAN = [
        'jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4, 'mei' => 5, 'may' => 5, 'jun' => 6, 'jul' => 7,
        'agu' => 8, 'agt' => 8, 'aug' => 8, 'ags' => 8, 'sep' => 9, 'okt' => 10, 'oct' => 10, 'nov' => 11, 'nop' => 11, 'des' => 12, 'dec' => 12,
    ];

    // ---------- Unduh ----------

    /**
     * Excel jadwal semua babak terjadwal, satu baris per seri, ditambah
     * lembar "Sesi dan acara lain" (sesi, UPP, ISHOMA, komponen Trilomba;
     * F13-04) bila ada.
     *
     * @param list<array<string, mixed>> $babak `JadwalPertandingan::semua()`
     * @param list<array<string, mixed>> $sesi  `SesiLomba::semua()`
     * @param list<array<string, mixed>> $butir `ButirJadwal::semua()`
     */
    public static function ekspor(array $babak, array $sesi = [], array $butir = []): EksporExcel
    {
        $excel = self::lembarJadwal()->tambahBaris(self::barisEkspor($babak));

        if ($sesi !== [] || $butir !== []) {
            $excel->tambahLembar((new EksporExcel('Sesi dan acara lain', [
                'tanggal' => 'Tanggal',
                'jam'     => 'Jam',
                'jenis'   => 'Jenis',
                'acara'   => 'Kode',
                'isi'     => 'Isi',
            ]))->tambahBaris(self::barisSesiButir($sesi, $butir)));
        }

        return $excel->tambahLembar(self::lembarPetunjuk());
    }

    /**
     * Baris lembar "Sesi dan acara lain" (murni): sesi, UPP, ISHOMA, dan
     * komponen Trilomba, urut tanggal lalu jam; kolom Jenis memakai sebutan
     * lengkap, misalnya "ISHOMA — Istirahat, Sholat, dan Makan" (K252),
     * dari label laporan Istilah kelompok Jadwal (`ButirJadwal::sebutan()`, K321).
     * Lembar ini hanya untuk dibaca; saat diunggah, lembar tanpa judul kolom
     * Nomor lomba, KU, dan Babak dilewati (`bacaSel()`).
     *
     * @param list<array<string, mixed>> $sesi  `SesiLomba::semua()`
     * @param list<array<string, mixed>> $butir `ButirJadwal::semua()`
     *
     * @return list<array{tanggal: string, jam: string, jenis: string, acara: string, isi: string}>
     */
    public static function barisSesiButir(array $sesi, array $butir): array
    {
        $baris = [];

        foreach ($sesi as $s) {
            $baris[] = ['urut' => $s['tanggal'] . ' ' . $s['jam'] . ' 0', 'tanggal' => self::tulisTanggal($s['tanggal']), 'jam' => SesiLomba::tulisJam($s['jam']), 'jenis' => SesiLomba::nama($s), 'acara' => '', 'isi' => (string) $s['keterangan']];
        }

        $sebutan = ButirJadwal::sebutan('laporan');

        foreach ($butir as $u) {
            $baris[] = [
                'urut'    => $u['tanggal'] . ' ' . ($u['jam'] ?? '99:99') . ' 1 ' . sprintf('%05d %010d', $u['nomor_acara'] ?? 99999, $u['id'] ?? 0),
                'tanggal' => self::tulisTanggal($u['tanggal']),
                'jam'     => $u['jam'] === null ? '' : SesiLomba::tulisJam($u['jam']),
                'jenis'   => $sebutan[$u['jenis']] ?? strtoupper($u['jenis']),
                'acara'   => $u['nomor_acara'] === null ? '' : (string) $u['nomor_acara'],
                'isi'     => $u['jenis'] === 'komponen' ? trim($u['judul'] . ' · ' . $u['isi']) : $u['isi'],
            ];
        }

        usort($baris, static fn (array $a, array $b): int => strcmp($a['urut'], $b['urut']));

        return array_map(static function (array $b): array {
            unset($b['urut']);

            return $b;
        }, $baris);
    }

    /**
     * Contoh berkas kosong: judul kolom yang sama, ditambah lembar Petunjuk.
     */
    public static function contoh(): EksporExcel
    {
        return self::lembarJadwal()->tambahLembar(self::lembarPetunjuk());
    }

    /**
     * Baris Excel dari babak terjadwal (murni), urut tanggal, waktu, lalu
     * urutan jadwal dan nomor seri. Babak tanpa tanggal tidak ikut.
     *
     * @param list<array<string, mixed>> $babak `JadwalPertandingan::semua()`
     *
     * @return list<array{tanggal: string, seri: int, jam: string, nomor: string, kategori: string, ku: string, babak: string}>
     */
    public static function barisEkspor(array $babak): array
    {
        $baris = [];

        foreach (array_values($babak) as $urutan => $b) {
            if ($b['tanggal'] === null) {
                continue;
            }

            foreach (JadwalPertandingan::daftarSeri($b) as $s) {
                $baris[] = [
                    'kunci'    => $b['tanggal'] . ' ' . ($s['jam'] ?? '99:99') . ' ' . sprintf('%05d %03d', $urutan, $s['seri']),
                    'tanggal'  => self::tulisTanggal($b['tanggal']),
                    'seri'     => $s['seri'],
                    'jam'      => $s['jam'] === null ? '' : SesiLomba::tulisJam($s['jam']),
                    'nomor'    => (string) $b['nomor'],
                    'kategori' => (string) $b['jenis_kelamin'],
                    'ku'       => (string) $b['kelompok_umur'],
                    'babak'    => HasilLomba::jenisBabak((string) $b['babak']) ?? (string) $b['babak'],
                ];
            }
        }

        usort($baris, static fn (array $a, array $b): int => strcmp($a['kunci'], $b['kunci']));

        return array_map(static function (array $b): array {
            unset($b['kunci']);

            return $b;
        }, $baris);
    }

    // ---------- Unggah ----------

    /**
     * Baca berkas unggahan (.xlsx, .xls, atau .csv). Isi berkas hanya dibaca,
     * tidak pernah disimpan.
     *
     * @param int $tahun tahun untuk tanggal tanpa tahun ("9 Des")
     *
     * @return array{baris: list<array<string, mixed>>, galat: string|null}
     */
    public static function bacaBerkas(string $jalur, int $tahun): array
    {
        try {
            $buku = IOFactory::load($jalur, IReader::READ_DATA_ONLY, [IOFactory::READER_XLSX, IOFactory::READER_XLS, IOFactory::READER_CSV]);
        } catch (Throwable) {
            return ['baris' => [], 'galat' => 'Berkas tidak bisa dibaca sebagai Excel. Buka berkasnya di Excel, simpan ulang sebagai .xlsx, lalu unggah lagi.'];
        }

        $lembar = [];

        try {
            foreach ($buku->getWorksheetIterator() as $ws) {
                $lembar[] = ['judul' => $ws->getTitle(), 'sel' => $ws->toArray(null, true, false, false)];
            }
        } catch (Throwable) {
            return ['baris' => [], 'galat' => 'Isi berkas tidak bisa dibaca. Simpan ulang sebagai .xlsx tanpa rumus yang rusak, lalu unggah lagi.'];
        } finally {
            $buku->disconnectWorksheets();
        }

        return self::bacaSel($lembar, $tahun);
    }

    /**
     * Baca isi lembar (murni): cari baris judul di 15 baris pertama tiap
     * lembar, lalu urai baris di bawahnya. Baris yang semua kolomnya kosong
     * dilewati.
     *
     * @param list<array{judul: string, sel: array<int, array<int|string, mixed>>}> $lembar
     *
     * @return array{baris: list<array<string, mixed>>, galat: string|null}
     */
    public static function bacaSel(array $lembar, int $tahun): array
    {
        $baris    = [];
        $adaJudul = false;

        foreach ($lembar as $l) {
            $sel   = array_values(array_map(static fn (array $b): array => array_values($b), $l['sel']));
            $judul = self::cariJudul($sel);

            if ($judul === null) {
                continue;
            }

            $adaJudul      = true;
            $tanggalLembar = self::uraiTanggal($l['judul'], $tahun);
            $tanggalAtas   = null;

            for ($i = $judul['baris'] + 1, $n = count($sel); $i < $n; $i++) {
                $mentah = [];

                foreach ($judul['kolom'] as $kunci => $kolom) {
                    $mentah[$kunci] = $sel[$i][$kolom] ?? null;
                }

                if (array_filter($mentah, static fn (mixed $v): bool => self::teks($v) !== '') === []) {
                    continue;
                }

                if (count($baris) >= self::BARIS_MAKSIMAL) {
                    return ['baris' => [], 'galat' => 'Berkas berisi lebih dari ' . self::BARIS_MAKSIMAL . ' baris jadwal. Bagi menjadi beberapa berkas, misalnya satu berkas per hari.'];
                }

                $satu = self::uraiBaris($mentah, $tahun, $tanggalAtas ?? $tanggalLembar);
                // Asal tanggal untuk pratinjau: sel sendiri, baris di atasnya, atau nama lembar.
                $dari = $satu['asli']['tanggal'] !== '' ? 'sel' : ($tanggalAtas !== null ? 'atas' : 'lembar');
                $satu = ['lembar' => $l['judul'], 'baris' => $i + 1, 'tanggal_dari' => $dari] + $satu;

                if ($dari === 'sel' && $satu['tanggal'] !== null) {
                    $tanggalAtas = $satu['tanggal'];
                }

                $baris[] = $satu;
            }
        }

        if (! $adaJudul) {
            return ['baris' => [], 'galat' => 'Judul kolom tidak ditemukan. Baris judul harus berisi Waktu mulai, Nomor lomba, Putra/Putri, KU, dan Babak. Unduh contoh berkas di halaman ini, lalu salin jadwal ke dalamnya.'];
        }

        if ($baris === []) {
            return ['baris' => [], 'galat' => 'Berkas belum berisi baris jadwal di bawah judul kolom. Isi satu baris per heat, lalu unggah lagi.'];
        }

        return ['baris' => $baris, 'galat' => null];
    }

    /**
     * Urai satu baris mentah (murni). `$tanggalAtas` dipakai bila sel tanggal
     * kosong (tanggal baris di atasnya atau nama lembar).
     *
     * @param array<string, mixed> $mentah kunci `KOLOM` => nilai sel
     *
     * @return array{asli: array<string, string>, tanggal: string|null, seri: int|null, jam: string|null, nomor: string, kategori: string|null, ku: string, babak: string|null, galat: list<string>}
     */
    public static function uraiBaris(array $mentah, int $tahun, ?string $tanggalAtas = null): array
    {
        $asli  = [];
        $galat = [];

        foreach (array_keys(self::KOLOM) as $kunci) {
            $asli[$kunci] = self::teksTampil($kunci, $mentah[$kunci] ?? null);
        }

        $tanggal = null;

        if ($asli['tanggal'] === '') {
            $tanggal = $tanggalAtas;

            if ($tanggal === null) {
                $galat[] = 'Tanggal belum diisi. Tulis tanggalnya, misalnya 09/12/2026.';
            }
        } else {
            $tanggal = self::uraiTanggal($mentah['tanggal'], $tahun);

            if ($tanggal === null) {
                $galat[] = 'Tanggal "' . $asli['tanggal'] . '" belum terbaca. Tulis seperti 09/12/2026.';
            }
        }

        $seri = self::uraiSeri($mentah['seri'] ?? null);

        if ($seri === null) {
            $galat[] = 'Nomor heat "' . $asli['seri'] . '" belum benar. Tulis angka 1 sampai ' . self::SERI_MAKSIMAL . '.';
        }

        $jam = null;

        if ($asli['jam'] === '') {
            $galat[] = 'Waktu mulai belum diisi. Tulis jamnya, misalnya 07.00.';
        } else {
            $jam = self::uraiJam($mentah['jam']);

            if ($jam === null) {
                $galat[] = 'Waktu mulai "' . $asli['jam'] . '" belum terbaca. Tulis seperti 07.00.';
            }
        }

        $nomor = trim((string) preg_replace('/\s+/u', ' ', $asli['nomor']));

        if ($nomor === '') {
            $galat[] = 'Nomor lomba belum diisi. Tulis seperti Lari 60 m.';
        }

        $kategori = null;

        if ($asli['kategori'] === '') {
            $galat[] = 'Putra/Putri belum diisi. Tulis Putra, Putri, atau Mixed.';
        } else {
            $kategori = self::uraiKategori($asli['kategori']);

            if ($kategori === null) {
                $galat[] = 'Putra/Putri "' . $asli['kategori'] . '" belum terbaca. Tulis Putra, Putri, atau Mixed.';
            }
        }

        $ku = trim((string) preg_replace('/\s+/u', ' ', $asli['ku']));

        if ($ku === '') {
            $galat[] = 'KU belum diisi. Tulis seperti KU 8.';
        }

        $babak = null;

        if ($asli['babak'] === '') {
            $galat[] = 'Babak belum diisi. Tulis Penyisihan, Semi final, atau Final.';
        } else {
            $babak = self::uraiBabak($asli['babak']);

            if ($babak === null) {
                $galat[] = 'Babak "' . $asli['babak'] . '" belum terbaca. Tulis Penyisihan, Semi final, atau Final.';
            }
        }

        return [
            'asli'     => $asli,
            'tanggal'  => $tanggal,
            'seri'     => $seri,
            'jam'      => $jam,
            'nomor'    => $nomor,
            'kategori' => $kategori,
            'ku'       => $ku,
            'babak'    => $babak,
            'galat'    => $galat,
        ];
    }

    /**
     * Tanggal 'Y-m-d' dari sel (murni); `null` bila tidak terbaca.
     */
    public static function uraiTanggal(mixed $nilai, int $tahun): ?string
    {
        if ($nilai instanceof DateTimeInterface) {
            return $nilai->format('Y-m-d');
        }

        if (is_int($nilai) || is_float($nilai)) {
            // Nomor seri tanggal Excel: 36526 = 1 Januari 2000.
            if ($nilai < 36526 || $nilai > 73415) {
                return null;
            }

            try {
                return TanggalExcel::excelToDateTimeObject((float) floor($nilai))->format('Y-m-d');
            } catch (Throwable) {
                return null;
            }
        }

        $teks = mb_strtolower(self::teks($nilai));
        // Buang nama hari dan kata sambung: "Rabu, 9 Desember 2026", "Hari Rabu tanggal 9 Des".
        $teks = trim((string) preg_replace('/\b(hari|tanggal|tgl|senin|selasa|rabu|kamis|jumat|jum\'at|sabtu|minggu|ahad)\b\.?/u', ' ', $teks));
        $teks = trim((string) preg_replace('/[\s,]+/u', ' ', $teks));

        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/D', $teks, $c) === 1) {
            [$t, $b, $h] = [(int) $c[1], (int) $c[2], (int) $c[3]];
        } elseif (preg_match('#^(\d{1,2})\s*[/.-]\s*(\d{1,2})(?:\s*[/.-]\s*(\d{2}|\d{4}))?$#D', $teks, $c) === 1) {
            [$h, $b, $t] = [(int) $c[1], (int) $c[2], isset($c[3]) ? (int) $c[3] : $tahun];
        } elseif (preg_match('/^(\d{1,2})\s*[-\s]\s*([a-z]{3,})\.?(?:\s*[-\s]\s*(\d{2}|\d{4}))?$/D', $teks, $c) === 1 && isset(self::BULAN[substr($c[2], 0, 3)])) {
            [$h, $b, $t] = [(int) $c[1], self::BULAN[substr($c[2], 0, 3)], isset($c[3]) ? (int) $c[3] : $tahun];
        } else {
            return null;
        }

        $t = $t < 100 ? 2000 + $t : $t;

        return $t >= 2000 && $t <= 2100 && checkdate($b, $h, $t) ? sprintf('%04d-%02d-%02d', $t, $b, $h) : null;
    }

    /**
     * Jam 'HH:MM' dari sel (murni); `null` bila tidak terbaca.
     */
    public static function uraiJam(mixed $nilai): ?string
    {
        if ($nilai instanceof DateTimeInterface) {
            return $nilai->format('H:i');
        }

        if (is_int($nilai) || is_float($nilai)) {
            if ($nilai >= 0 && $nilai < 1) {
                // Sel jam Excel: bagian dari sehari.
                $menit = (int) round($nilai * 1440);
            } elseif ($nilai >= 1 && $nilai < 24) {
                // Angka 7,3 dari ketikan "07.30" yang dibaca Excel sebagai bilangan.
                $jam   = (int) floor($nilai);
                $sisa  = (int) round(($nilai - $jam) * 100);
                $menit = $sisa > 59 ? -1 : $jam * 60 + $sisa;
            } elseif ($nilai >= 36526 && $nilai < 73416) {
                // Sel tanggal dan jam: ambil jamnya.
                $menit = (int) round(($nilai - floor($nilai)) * 1440);
            } else {
                return null;
            }

            return $menit >= 0 && $menit < 1440 ? sprintf('%02d:%02d', intdiv($menit, 60), $menit % 60) : null;
        }

        $teks = mb_strtolower(self::teks($nilai));
        $teks = trim((string) preg_replace('/\b(wib|pukul|pkl|jam)\b\.?/u', ' ', $teks));
        // "07.00 - 07.30" atau "07.00 s.d. 08.00": ambil jam pertama.
        $teks = trim((string) preg_split('/\s*(?:–|—|-|s\.?\s*d\.?|sampai|hingga)\s*/u', $teks)[0]);

        if (preg_match('/^(\d{1,2})(?:\s*[.:,h]\s*(\d{1,2}))?(?:[.:]\d{2})?$/D', $teks, $c) === 1) {
            $jam   = (int) $c[1];
            $menit = isset($c[2]) ? (strlen($c[2]) === 1 ? (int) $c[2] * 10 : (int) $c[2]) : 0;
        } elseif (preg_match('/^(\d{1,2})(\d{2})$/D', $teks, $c) === 1) {
            [$jam, $menit] = [(int) $c[1], (int) $c[2]];
        } else {
            return null;
        }

        return $jam <= 23 && $menit <= 59 ? sprintf('%02d:%02d', $jam, $menit) : null;
    }

    /**
     * Nomor seri dari sel (murni): kosong = 1, "Seri 2" atau "Heat 2" = 2;
     * `null` bila bukan angka 1 sampai `SERI_MAKSIMAL`.
     */
    public static function uraiSeri(mixed $nilai): ?int
    {
        if (is_int($nilai) || is_float($nilai)) {
            $seri = (int) $nilai;

            return (float) $seri === (float) $nilai && $seri >= 1 && $seri <= self::SERI_MAKSIMAL ? $seri : null;
        }

        $teks = self::teks($nilai);

        if ($teks === '') {
            return 1;
        }

        if (preg_match('/^(?:(?:nomor|no\.?)?\s*(?:seri|heat)\s*(?:ke)?[-\s]*)?(\d{1,2})$/Di', $teks, $c) !== 1) {
            return null;
        }

        $seri = (int) $c[1];

        return $seri >= 1 && $seri <= self::SERI_MAKSIMAL ? $seri : null;
    }

    /**
     * Kode kategori nomor lomba (`putra`, `putri`, `mix`) dari isian (murni).
     */
    public static function uraiKategori(mixed $nilai): ?string
    {
        $rapat = (string) preg_replace('/[^a-z]/', '', strtolower(self::teks($nilai)));

        return self::KATEGORI[$rapat] ?? null;
    }

    /**
     * Jenis babak (`HasilLomba::JENIS_BABAK`) dari isian (murni): "Semi Final",
     * "semifinal", "SF", "FINAL", "Babak penyisihan", "Kualifikasi", dan seterusnya.
     */
    public static function uraiBabak(mixed $nilai): ?string
    {
        $rapat = (string) preg_replace('/[^a-z]/', '', strtolower(self::teks($nilai)));
        $rapat = (string) preg_replace('/^babak/', '', $rapat);

        return match (true) {
            $rapat === '' => null,
            str_starts_with($rapat, 'semi') || $rapat === 'sf' => 'Semi final',
            str_starts_with($rapat, 'final') => 'Final',
            str_starts_with($rapat, 'penyisihan') || str_starts_with($rapat, 'kualifikasi') || in_array($rapat, ['heat', 'heats', 'prelim', 'preliminary', 'penyisihn'], true) => 'Penyisihan',
            default => null,
        };
    }

    /**
     * "09/12/2026" dari '2026-12-09'.
     */
    public static function tulisTanggal(string $tanggal): string
    {
        $waktu = DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal);

        return $waktu === false ? $tanggal : $waktu->format('d/m/Y');
    }

    /**
     * Teks satu sel, tanpa spasi di tepi.
     */
    public static function teks(mixed $nilai): string
    {
        if ($nilai === null || is_bool($nilai)) {
            return '';
        }

        if ($nilai instanceof DateTimeInterface) {
            return $nilai->format('Y-m-d H:i');
        }

        if (is_float($nilai)) {
            return rtrim(rtrim(number_format($nilai, 6, '.', ''), '0'), '.');
        }

        return is_scalar($nilai) ? trim((string) preg_replace('/[\x{00A0}\s]+/u', ' ', (string) $nilai)) : '';
    }

    /**
     * Isian sel untuk ditampilkan di pratinjau: sel jam dan tanggal Excel
     * ditulis seperti di Excel, bukan sebagai bilangan.
     */
    private static function teksTampil(string $kunci, mixed $nilai): string
    {
        if (($kunci === 'jam' || $kunci === 'tanggal') && (is_int($nilai) || is_float($nilai))) {
            $urai = $kunci === 'jam' ? self::uraiJam($nilai) : self::uraiTanggal($nilai, 2000);

            if ($urai !== null) {
                return $kunci === 'jam' ? SesiLomba::tulisJam($urai) : self::tulisTanggal($urai);
            }
        }

        return mb_substr(self::teks($nilai), 0, 100);
    }

    /**
     * Baris judul di 15 baris pertama: indeks baris dan kolom tiap kunci,
     * atau `null` bila tidak ada baris yang memuat semua kolom wajib.
     *
     * @param list<list<mixed>> $sel
     *
     * @return array{baris: int, kolom: array<string, int>}|null
     */
    private static function cariJudul(array $sel): ?array
    {
        foreach (array_slice($sel, 0, 15) as $i => $baris) {
            $kolom = [];

            foreach ($baris as $k => $nilai) {
                $rapat = (string) preg_replace('/[^a-z0-9]/', '', strtolower(self::teks($nilai)));

                foreach (self::JUDUL as $kunci => $sebutan) {
                    if (! isset($kolom[$kunci]) && in_array($rapat, $sebutan, true)) {
                        $kolom[$kunci] = $k;

                        break;
                    }
                }
            }

            if (array_diff(self::WAJIB, array_keys($kolom)) === []) {
                return ['baris' => $i, 'kolom' => $kolom];
            }
        }

        return null;
    }

    private static function lembarJadwal(): EksporExcel
    {
        return new EksporExcel('Jadwal', [
            'tanggal'  => self::KOLOM['tanggal'],
            'seri'     => ['judul' => self::KOLOM['seri'], 'jenis' => 'angka'],
            'jam'      => self::KOLOM['jam'],
            'nomor'    => self::KOLOM['nomor'],
            'kategori' => self::KOLOM['kategori'],
            'ku'       => self::KOLOM['ku'],
            'babak'    => self::KOLOM['babak'],
        ]);
    }

    private static function lembarPetunjuk(): EksporExcel
    {
        $isi = [
            'Isi lembar Jadwal: satu baris untuk satu heat. Babak dengan 3 heat ditulis 3 baris.',
            'Tanggal: tanggal lomba, misalnya 09/12/2026. Boleh dikosongkan bila sama dengan baris di atasnya.',
            'Nomor heat: 1, 2, 3, dan seterusnya di dalam babak itu. Kosong dianggap heat 1.',
            'Waktu mulai: jam mulai heat dalam 24 jam, misalnya 07.00 atau 13.30.',
            'Nomor lomba: nama nomor seperti di web, misalnya Lari 60 m atau Frog Jump.',
            'Putra/Putri: Putra, Putri, atau Mixed.',
            'KU: kelompok umur, misalnya KU 8 atau KU 12.',
            'Babak: Penyisihan, Semi final, atau Final.',
            'Babak yang belum ada di web dibuat otomatis. Hasil yang sudah diisi juri tidak diubah atau dihapus.',
            'Baris yang tidak ada di berkas tidak dihapus dari jadwal web.',
        ];

        return (new EksporExcel('Petunjuk', ['isi' => 'Petunjuk']))->tambahBaris(array_map(static fn (string $t): array => ['isi' => $t], $isi));
    }
}
