<?php

namespace App\Libraries\Asisten;

/**
 * Pengolah teks asisten (F14-16): menyamarkan data pribadi dan memecah teks
 * menjadi kata dasar untuk pencarian kata kunci.
 *
 *     TeksAsisten::samarkan('NISN 0123456789, WA 0812-3456-7890');
 *     // 'NISN [NISN disamarkan], WA [nomor WA disamarkan]'
 *     TeksAsisten::kata('Berapa biaya pendaftaran kelompok umur 10?');
 *     // ['bayar', 'daftar', 'ku', '10']
 */
final class TeksAsisten
{
    public const SAMAR_WA = '[nomor WA disamarkan]';

    public const SAMAR_NISN = '[NISN disamarkan]';

    /**
     * Kata yang tidak ikut dicari.
     */
    private const KATA_UMUM = [
        'yang', 'dan', 'di', 'ke', 'dari', 'untuk', 'apa', 'apakah', 'bagaimana', 'gimana', 'kapan', 'berapa',
        'ini', 'itu', 'ada', 'saya', 'aku', 'kami', 'kita', 'anda', 'kamu', 'bisa', 'dengan', 'atau', 'mau', 'ya',
        'tidak', 'tak', 'juga', 'saja', 'sudah', 'akan', 'mana', 'siapa', 'harus', 'boleh', 'pada', 'dalam',
        'oleh', 'jika', 'bila', 'kalau', 'agar', 'supaya', 'tolong', 'mohon', 'min', 'kak', 'pak', 'bu', 'dong',
        'sih', 'nih', 'tuh', 'lah', 'kah', 'pun', 'per', 'sebagai', 'tentang', 'para', 'nya', 'adalah', 'jadi',
        'the', 'a', 'an', 'of', 'to', 'is', 'and', 'in',
    ];

    /**
     * Kata tanya umum yang menunjuk jenis jawaban: kata => kata yang dicari.
     */
    private const KATA_TANYA = [
        'kapan' => 'jadwal',
    ];

    /**
     * Frasa yang disatukan sebelum dipecah (huruf kecil).
     */
    private const FRASA = [
        'kelompok umur'     => ' ku ',
        'kelompok usia'     => ' ku ',
        'nomor dada'        => ' bib ',
        'nomor atlet'       => ' bib ',
        'cek pendaftaran'   => ' cek ',
        'technical meeting' => ' tm ',
        'pertemuan teknik'  => ' tm ',
    ];

    /**
     * Sinonim kecil: kata (setelah dipotong) => kata yang ikut dicari.
     */
    private const SINONIM = [
        'biaya'     => 'bayar',
        'ongkos'    => 'bayar',
        'harga'     => 'bayar',
        'tarif'     => 'bayar',
        'transfer'  => 'bayar',
        'istirahat' => 'ishoma',
        'makan'     => 'ishoma',
        'umur'      => 'ku',
        'usia'      => 'ku',
        'nomordada' => 'bib',
        'juara'     => 'hasil',
        'pemenang'  => 'hasil',
        'menang'    => 'hasil',
        'lokasi'    => 'tempat',
        'venue'     => 'tempat',
        'alamat'    => 'tempat',
        'tanggal'   => 'jadwal',
        'jam'       => 'jadwal',
        'waktu'     => 'jadwal',
    ];

    /**
     * Nama bulan (Indonesia dan Inggris, lengkap dan singkat) untuk mengenali tanggal lengkap.
     */
    private const BULAN = 'januari|februari|pebruari|maret|april|mei|juni|juli|agustus|september|oktober|november|nopember|desember'
        . '|january|february|march|may|june|july|august|october|december'
        . '|jan|feb|mar|apr|jun|jul|agu|agt|aug|sep|sept|okt|oct|nov|des|dec';

    /**
     * Tanggal lahir dianggap lengkap bila tahunnya paling lambat sekian
     * tahun sebelum tahun ini (atlet SD sampai SMA), atau didahului kata
     * "lahir"/"TTL" dalam `JARAK_LAHIR` huruf.
     */
    public const UMUR_MINIMAL = 4;

    public const JARAK_LAHIR = 40;

    /**
     * Samarkan nomor WA dan NISN (10 angka), lalu ringkas tanggal lahir
     * lengkap menjadi tahunnya saja (K306), sebelum disimpan, dikirim ke
     * API, atau ditampilkan sebagai jawaban (`PembersihJawaban`).
     */
    public static function samarkan(string $teks): string
    {
        // Nomor HP/WA Indonesia, boleh dengan spasi, titik, atau tanda hubung.
        $teks = (string) preg_replace('/(?<![\d])(?:\+?62|0)\s?8(?:[\s.\-]?\d){7,12}(?![\d])/u', self::SAMAR_WA, $teks);
        // NISN 10 angka, dan deret angka panjang lain (10 angka atau lebih).
        $teks = (string) preg_replace('/(?<![\d])\d(?:[\s.\-]?\d){9,}(?![\d])/u', self::SAMAR_NISN, $teks);

        return self::samarkanTanggalLahir($teks);
    }

    /**
     * Tanggal lahir lengkap ("12 April 2017", "12-04-2017", "12/04/2017",
     * "2017-04-12") menjadi tahunnya saja ("2017"). Tahun lahir dan KU boleh
     * disebut (K306); tanggal acara (tahun ini atau beberapa tahun terakhir)
     * tanpa kata "lahir" di depannya dibiarkan.
     *
     *     TeksAsisten::samarkanTanggalLahir('Budi lahir 12 April 2017.');   // 'Budi lahir 2017.'
     *     TeksAsisten::samarkanTanggalLahir('Lomba 9 Desember 2026.');      // tetap
     */
    public static function samarkanTanggalLahir(string $teks, ?int $tahunIni = null): string
    {
        $tahunIni ??= (int) date('Y');
        $pola      = '/(?<![\p{L}\d])(?:'
            . '(?<d1>\d{1,2})[\s.\-\/]*(?:' . self::BULAN . ')\.?[\s.\-\/,]*(?<y1>(?:19|20)\d{2})'
            . '|(?<d2>\d{1,2})\s*[\-\/.]\s*(?<m2>\d{1,2})\s*[\-\/.]\s*(?<y2>(?:19|20)\d{2})'
            . '|(?<y3>(?:19|20)\d{2})\s*[\-\/.]\s*(?<m3>\d{1,2})\s*[\-\/.]\s*(?<d3>\d{1,2})'
            . ')(?![\p{L}\d])/iu';

        return (string) preg_replace_callback($pola, static function (array $m) use ($teks, $tahunIni): string {
            [$cocok, $posisi] = $m[0];
            $tahun            = (int) ($m['y1'][0] !== '' && $m['y1'][1] >= 0 ? $m['y1'][0] : ($m['y2'][0] !== '' && $m['y2'][1] >= 0 ? $m['y2'][0] : $m['y3'][0]));
            $sebelum          = substr($teks, max(0, $posisi - self::JARAK_LAHIR), min($posisi, self::JARAK_LAHIR));
            $lahir            = preg_match('/lahir|\blhr\b|\bttl\b/iu', $sebelum) === 1;

            return $lahir || $tahun <= $tahunIni - self::UMUR_MINIMAL ? (string) $tahun : $cocok;
        }, $teks, -1, $jumlah, PREG_OFFSET_CAPTURE);
    }

    /**
     * Huruf kecil, tanpa tanda baca, spasi dirapikan.
     */
    public static function normalkan(string $teks): string
    {
        $teks = mb_strtolower($teks);
        $teks = (string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $teks);

        return trim((string) preg_replace('/\s+/u', ' ', $teks));
    }

    /**
     * Kata dasar untuk pencarian (boleh berulang, urut seperti teks).
     *
     * @return list<string>
     */
    public static function kata(string $teks): array
    {
        $teks = ' ' . self::normalkan($teks) . ' ';
        $teks = strtr($teks, array_combine(
            array_map(static fn (string $f): string => ' ' . $f . ' ', array_keys(self::FRASA)),
            array_values(self::FRASA),
        ));
        // "KU10", "ku-10" → "ku 10".
        $teks  = (string) preg_replace('/\bku(\d{1,2})\b/u', 'ku $1', $teks);
        $hasil = [];

        foreach (preg_split('/\s+/u', trim($teks)) ?: [] as $kata) {
            // Kata tanya "kapan" tidak dicari sendiri, tetapi berarti jadwal (F15-39).
            if (isset(self::KATA_TANYA[$kata])) {
                $hasil[] = self::KATA_TANYA[$kata];

                continue;
            }

            if ($kata === '' || in_array($kata, self::KATA_UMUM, true)) {
                continue;
            }

            $dasar = self::dasar($kata);

            if ($dasar === '' || in_array($dasar, self::KATA_UMUM, true)) {
                continue;
            }

            $hasil[] = $dasar;

            if (isset(self::SINONIM[$dasar])) {
                $hasil[] = self::SINONIM[$dasar];
            }
        }

        return $hasil;
    }

    /**
     * Potong imbuhan umum bahasa Indonesia secara sederhana. Angka dan kata
     * pendek tidak diubah.
     */
    public static function dasar(string $kata): string
    {
        if (preg_match('/^\d+$/', $kata) === 1 || mb_strlen($kata) <= 4) {
            return $kata;
        }

        $kata = (string) preg_replace('/(lah|kah|nya|pun)$/u', '', $kata);

        if (mb_strlen($kata) > 6) {
            $kata = (string) preg_replace('/(kan|an)$/u', '', $kata);
        }

        foreach (['meng', 'meny', 'mem', 'men', 'me', 'peng', 'peny', 'pem', 'pen', 'pe', 'ber', 'ter', 'di', 'ke', 'se'] as $awalan) {
            if (str_starts_with($kata, $awalan) && mb_strlen($kata) - mb_strlen($awalan) >= 4) {
                return mb_substr($kata, mb_strlen($awalan));
            }
        }

        return $kata;
    }
}
