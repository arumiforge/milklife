<?php

namespace App\Libraries\Hasil;

use App\Libraries\HariLomba\DaftarPeserta;
use App\Libraries\HariLomba\PdfHariLomba;
use App\Libraries\Istilah;
use App\Libraries\KertasPdf;
use App\Libraries\Panel\EksporExcel;

/**
 * Unduhan PDF dan Excel hasil satu nomor lomba, semua babak (F8-04, K124 butir 8).
 *
 * PDF A4 atau F4 tegak = halaman Buku Hasil untuk nomor itu saja (F15-26,
 * K298, `BukuHasil::pdfNomor()`): kop, "Event n", tabel per babak dan heat
 * bergaya Hy-Tek, tanpa sampul, daftar isi, medali, dan tanda tangan. Di
 * panel babak yang belum terbit ikut tercetak supaya bisa diperiksa dulu.
 *
 * Excel satu lembar per babak. Cara start (F15-11, K272): kolom Heat dan
 * Lintasan hanya untuk Heat dan lintasan; start bersama berkolom Kelompok
 * (bila lebih dari satu) dan Urutan; lapangan hanya Urutan. Judul kolom,
 * nama lembar babak, dan kode memakai label laporan Pengaturan > Istilah
 * (F15-13, K273); nama berkas tetap. Sel prestasi berisi prestasi lalu kode
 * dan pasal bila ada; CR di kolom tanpa judul tepat setelah prestasi, hanya
 * di lembar babak yang punya rekor (F15-25, K297, K298). Lompat Tinggi
 * (F17-49, K377): satu kolom per ketinggian (judul cm, isi tanda O/X)
 * sebelum prestasi terbaik, kecuali unduhan hasil terbaik; kolom Tanding
 * ulang (K400) sesudah prestasi bila ada baris babak itu yang terisi.
 * Kolom Lolos (F17-59, K408) di akhir lembar babak yang punya tanda Q/q,
 * diambil dari data PDF (`BukuHasil::tandaLolos()`), jadi ikut aturan lolos.
 *
 * Pilihan **gabungan saja** (F17-18, K343, panel): babak yang dibagi
 * beberapa heat atau kelompok hanya dicetak satu tabel hasil gabungan semua
 * heat, urut prestasi terbaik dengan peringkat gabungan
 * (`PeringkatGabungan::urut()`), tanpa tabel per heat; babak satu heat tetap.
 *
 * Pilihan **tampilan** (F17-35, K361, publik; `TampilanHasil`): gabungan
 * saja, 8 besar, Juara 1–3 (hanya final), tanpa tanda lolos; 8 besar dan
 * Juara 1–3 juga menyaring baris Excel.
 *
 * Pilihan **satu babak** (F17-28, K353, panel dan publik): `?babak=<id>`
 * (`pilihBabak()`); hanya babak itu yang dicetak, nama babaknya masuk judul
 * dan nama berkas. Tanpa pilihan, semua babak.
 *
 *     $unduhan = new UnduhanHasil($nomor, $semuaBabak);   // HasilLomba::nomor(), ::semuaBabak()
 *     $gabungan = new UnduhanHasil($nomor, $semuaBabak, true);   // hanya hasil gabungan
 *     $unduhan->pdf('f4');
 *     $unduhan->excel()->unduh(UnduhanHasil::namaBerkas($nomor, 'xlsx'));
 */
final class UnduhanHasil
{
    /**
     * @param array<string, mixed>       $nomor
     * @param list<array<string, mixed>> $babak
     */
    public function __construct(private readonly array $nomor, private readonly array $babak, private readonly bool $gabunganSaja = false, private readonly bool $satuTabel = false, private readonly ?string $namaBabak = null, private readonly bool $terbaik = false, private readonly ?TampilanHasil $tampilan = null)
    {
    }

    /**
     * Babak pilihan unduhan (F17-28, K353): isian `?babak=` kosong = semua
     * babak; id babak nomor ini = babak itu saja; selain itu `null` (tolak).
     *
     * @param list<array<string, mixed>> $babak
     *
     * @return list<array<string, mixed>>|null
     */
    public static function pilihBabak(array $babak, mixed $pilihan): ?array
    {
        if ($pilihan === null || $pilihan === '') {
            return $babak;
        }

        if (! is_string($pilihan) || ! ctype_digit($pilihan)) {
            return null;
        }

        $satu = array_values(array_filter($babak, static fn (array $b): bool => (int) $b['id'] === (int) $pilihan));

        return $satu === [] ? null : $satu;
    }

    /**
     * Pilihan unduhan satu tabel ada untuk nomor ini (Trilomba utuh, F17-21)?
     *
     * @param array<string, mixed> $nomor
     */
    public static function adaSatuTabel(array $nomor): bool
    {
        return HasilLomba::hanyaFinal($nomor);
    }

    /**
     * Ada babak yang dibagi beberapa heat atau kelompok berperingkat gabungan
     * (pilihan unduhan gabungan saja, F17-18)?
     *
     * @param array<string, mixed>       $nomor
     * @param list<array<string, mixed>> $babak `HasilLomba::semuaBabak()`
     */
    public static function adaGabungan(array $nomor, array $babak): bool
    {
        foreach ($babak as $b) {
            if (PeringkatGabungan::berlaku($nomor['cara_start'] ?? null, CaraStart::jumlahSeri($b['hasil']))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Urutan gabungan terbaik per babak beberapa heat: id babak => daftar
     * baris `PeringkatGabungan::urut()` (berkunci `pg`).
     *
     * @return array<int, list<array<string, mixed>>>
     */
    private function urutGabungan(): array
    {
        $urut = [];

        foreach ($this->gabunganSaja ? $this->babak : [] as $b) {
            if (PeringkatGabungan::berlaku($this->nomor['cara_start'] ?? null, CaraStart::jumlahSeri($b['hasil']))) {
                $urut[(int) $b['id']] = PeringkatGabungan::urut($b['hasil'], (string) $this->nomor['jenis_hasil']);
            }
        }

        return $urut;
    }

    /**
     * @param array<string, mixed> $nomor
     */
    public static function namaBerkas(array $nomor, string $akhiran, bool $gabungan = false, bool $satuTabel = false, ?string $babak = null, bool $terbaik = false, ?TampilanHasil $tampilan = null): string
    {
        // Pilihan tampilan publik (F17-35): `Hasil_juara_…`, `Hasil_8besar_tanpa_lolos_…`.
        $bagian = $tampilan === null ? [] : $tampilan->bagian();

        return 'Hasil_' . ($terbaik ? 'terbaik_' : '') . ($gabungan ? 'gabungan_' : '') . ($satuTabel ? 'satu_tabel_' : '') . implode('', array_map(static fn (string $b): string => $b . '_', $bagian)) . PdfHariLomba::rapat($nomor['kelompok_umur'] . ' ' . $nomor['nama'] . ($babak === null ? '' : ' ' . $babak)) . PdfHariLomba::akhiranBerkas() . '.' . $akhiran;
    }

    /**
     * Data Buku Hasil nomor ini, termasuk babak yang belum terbit.
     *
     * @return array<string, mixed>
     */
    public function data(): array
    {
        $data = (new BukuHasil())->data(null, (int) $this->nomor['id'], true);
        $urut = $this->urutGabungan();

        // Hanya hasil terbaik: tanpa seri percobaan dan tabel ketinggian (F17-31, K357).
        if ($this->terbaik) {
            $data = BukuHasil::hanyaTerbaik($data);
        }

        // Hanya babak unduhan ini (pilihan satu babak, F17-28).
        $ada = array_flip(array_map('intval', array_column($this->babak, 'id')));

        foreach (array_keys($data['event']) as $e) {
            $data['event'][$e]['babak'] = array_values(array_filter($data['event'][$e]['babak'], static fn (array $b): bool => isset($ada[(int) $b['id']])));
        }

        // Unduhan nomor biasa tetap tabel per komponen; satu tabel hanya bila dipilih (F17-21, K346).
        foreach ($this->satuTabel ? [] : array_keys($data['event']) as $e) {
            foreach (array_keys($data['event'][$e]['babak']) as $i) {
                $data['event'][$e]['babak'][$i]['satu_tabel'] = false;
            }
        }

        // Gabungan saja (F17-18): tabel per heat dibuang, baris gabungan urut terbaik.
        foreach ($urut === [] ? [] : $data['event'] as $k => $e) {
            foreach ($e['babak'] as &$b) {
                if ($b['heat'] === [] || ! isset($urut[(int) $b['id']])) {
                    continue;
                }

                $posisi = [];

                foreach ($urut[(int) $b['id']] as $i => $h) {
                    $posisi[(string) $h['kunci']] = [$i, $h['pg']];
                }

                $b['heat']  = [];
                $b['baris'] = array_map(static fn (array $r): array => ['pl' => $posisi[(string) $r['kunci']][1] ?? null] + $r, $b['baris']);
                usort($b['baris'], static fn (array $x, array $y): int => ($posisi[(string) $x['kunci']][0] ?? PHP_INT_MAX) <=> ($posisi[(string) $y['kunci']][0] ?? PHP_INT_MAX));
            }
            unset($b);
            $data['event'][$k] = $e;
        }

        // Pilihan tampilan publik (F17-35, K361): 8 besar, Juara 1–3, tanpa tanda lolos.
        return $this->tampilan === null ? $data : $this->tampilan->terapkan($data);
    }

    /**
     * HTML isi PDF (kop, judul nomor, babak), untuk pemeriksaan.
     */
    public function html(): string
    {
        return BukuHasil::htmlNomor($this->data());
    }

    public function pdf(string $kertas = KertasPdf::A4): string
    {
        $nomor = Istilah::nomor($this->nomor, 'laporan');

        return BukuHasil::pdfNomor($this->data(), $kertas, 'Hasil ' . ($this->gabunganSaja ? 'gabungan ' : '') . $nomor['nama'] . ' ' . $nomor['kelompok_umur'] . ($this->namaBabak === null ? '' : ' ' . Istilah::babak($this->namaBabak, 'laporan')) . ($this->satuTabel ? ' (satu tabel)' : '') . ($this->terbaik ? ' (hasil terbaik)' : '') . ($this->tampilan === null || $this->tampilan->lengkap() ? '' : ' (' . mb_strtolower($this->tampilan->uraian()) . ')'));
    }

    public function excel(): EksporExcel
    {
        $beregu = $this->nomor['jenis'] === 'beregu';
        $kolom  = [
            'peringkat'  => ['judul' => Istilah::laporan('peringkat'), 'jenis' => 'angka'],
            // Hasil lapangan apa adanya (F12-02, K197); judul menurut cara start per babak (F15-11).
            'seri'        => ['judul' => Istilah::laporan('heat'), 'jenis' => 'angka'],
            'lintasan'    => ['judul' => Istilah::laporan('lintasan'), 'jenis' => 'angka'],
            'urutan_tiba' => ['judul' => 'Urutan tiba', 'jenis' => 'angka'],
            'nomor_dada' => Istilah::laporan('bib'),
            'nama'       => $beregu ? 'Regu' : 'Nama',
            'anggota'    => 'Anggota',
            'sekolah'    => Istilah::laporan('sekolah'),
            'prestasi'   => Istilah::laporan('prestasi') . ' (' . JenisHasil::LABEL[$this->nomor['jenis_hasil']] . (! empty($this->nomor['waktu_tangan']) ? ' tangan' : '') . ')',
            'rekor'      => '',
        ];

        // Poin multi-lomba (F9-10): prestasi dan poin tiap komponen.
        foreach ($this->nomor['jenis_hasil'] === JenisHasil::MULTI ? $this->nomor['komponen'] : [] as $i => $k) {
            $kolom['komponen_' . $i]      = $k['nama'];
            $kolom['komponen_poin_' . $i] = ['judul' => 'Poin ' . $k['nama'], 'jenis' => 'angka'];
        }

        // Nomor acara babak (F11-07), hanya bila ada babak yang punya nomor.
        if (array_filter(array_column($this->babak, 'nomor_acara')) !== []) {
            $kolom = ['acara' => ['judul' => 'Kode', 'jenis' => 'angka']] + $kolom;
        }

        // Regu cukup nama sekolah atau regu, tanpa kolom anggota (F17-23, K348).
        unset($kolom['anggota']);

        if ($beregu) {
            unset($kolom['nomor_dada']);
        }

        if ($this->satuTabel) {
            return $this->excelSatuTabel($kolom);
        }

        $pakai = [];
        $utama = null;
        $urut  = $this->urutGabungan();
        // Tanda lolos sama dengan PDF (F17-59, K408); bisa dimatikan di dokumen (F17-60, K409).
        $lolos = DokumenHasil::tandaLolos() ? BukuHasil::tandaLolos($this->data()) : [];

        foreach ($this->babak as $b) {
            // Gabungan saja (F17-18): baris urut terbaik dengan peringkat gabungan.
            if (isset($urut[(int) $b['id']])) {
                $b['hasil'] = array_map(static fn (array $h): array => ['peringkat' => $h['pg']] + $h, $urut[(int) $b['id']]);
            }

            // 8 besar dan Juara 1–3 menurut peringkat yang ditampilkan (F17-35, K361).
            if ($this->tampilan !== null) {
                $b['hasil'] = $this->tampilan->saringBaris($b['hasil']);
            }

            // Tanda CR bisa dimatikan di dokumen (F17-27, K351).
            $rekor  = DokumenHasil::tandaRekor() && in_array(true, array_map(static fn (array $h): bool => ! empty($h['rekor']), $b['hasil']), true);
            $tampil = CaraStart::tampilHasil($this->nomor, $b, 'laporan');
            // Babak beberapa heat: peringkat gabungan semua heat (urutan baris) dan peringkat di heat (F17-07, K336).
            $plHeat  = $tampil['gabungan'] ? PeringkatGabungan::plHeat($b['hasil']) : null;
            $kolomB  = self::kolomBabak($kolom, $tampil['kolom'], $rekor);

            if ($plHeat !== null) {
                $kolomB = self::sisipSetelah($kolomB, 'seri', ['pl_heat' => ['judul' => Istilah::laporan('peringkat') . ' di ' . mb_strtolower((string) CaraStart::label((string) $tampil['kolom']['seri'], 'laporan')), 'jenis' => 'angka']]);
            }

            // Lompat Tinggi (F17-49, K377): satu kolom per ketinggian (judul cm) sebelum prestasi terbaik.
            $tinggi = $this->terbaik || ! LompatTinggi::adalah($this->nomor) ? [] : self::ketinggianBabak($b['hasil']);

            if ($tinggi !== []) {
                $kolomB = self::sisipSebelum($kolomB, 'prestasi', array_combine(array_map(static fn (int $cm): string => 'tinggi_' . $cm, $tinggi), array_map(static fn (int $cm): string => (string) $cm, $tinggi)));
            }

            // Kolom Lolos (Q/q) di akhir, hanya bila babak ini punya tanda lolos (F17-59, K408).
            $tanda = $lolos[(int) $b['id']] ?? [];

            if ($tanda !== []) {
                $kolomB['lolos'] = 'Lolos';
            }

            // Tanding ulang Lompat Tinggi (K400): hanya bila ada yang terisi di babak ini.
            if (array_filter(array_column($b['hasil'], 'tanding_ulang')) !== []) {
                $kolomB = self::sisipSetelah($kolomB, 'prestasi', ['tanding_ulang' => ['judul' => 'Tanding ulang', 'jenis' => 'angka']]);
            }

            $lembar = (new EksporExcel(DaftarPeserta::judulLembar(Istilah::babak($b['nama'], 'laporan'), $pakai), $kolomB))->tambahBaris(array_map(static fn (array $h): array => self::kolomRincian($h) + self::kolomTinggi($h, $tinggi) + [
                'lolos'         => $tanda[(string) $h['kunci']] ?? '',
                'tanding_ulang' => $h['tanding_ulang'] ?? null,
                'acara'      => $b['nomor_acara'] ?? null,
                'peringkat'  => $h['peringkat'],
                'pl_heat'    => $plHeat === null ? null : ($plHeat[$h['id']] ?? null),
                'seri'        => $h['seri'],
                'lintasan'    => $h['lintasan'],
                'urutan_tiba' => $h['urutan_tiba'],
                'nomor_dada' => $h['nomor_dada'],
                'nama'       => $h['nama'],
                'sekolah'    => $h['sekolah'],
                'prestasi'   => Peringkat::prestasiKode($h['prestasi_teks'], $h['keterangan'], $h['pasal'] ?? null, 'laporan'),
                'rekor'      => empty($h['rekor']) ? '' : Istilah::kode(Rekor::TANDA, 'laporan'),
            ], $b['hasil']));

            if ($utama === null) {
                $utama = $lembar;
            } else {
                $utama->tambahLembar($lembar);
            }
        }

        unset($kolom['rekor']);

        return $utama ?? new EksporExcel('Hasil', $kolom);
    }

    /**
     * Excel Trilomba utuh satu tabel (F17-21, K346): satu lembar per babak,
     * sebaris per atlet urut peringkat: Peringkat, BIB, Nama, Sekolah,
     * prestasi dan poin tiap komponen, Total poin, CR; tanpa Heat, Urutan,
     * dan Urutan tiba.
     *
     * @param array<string, array{judul: string, jenis?: string}|string> $kolom kolom `excel()`
     */
    private function excelSatuTabel(array $kolom): EksporExcel
    {
        // Komponen sebelum total: kolom prestasi dan CR dipindah ke akhir.
        unset($kolom['seri'], $kolom['lintasan'], $kolom['urutan_tiba'], $kolom['acara'], $kolom['prestasi'], $kolom['rekor']);
        $kolom['prestasi'] = 'Total ' . mb_strtolower(Istilah::laporan('poin'));
        $utama = null;
        $pakai = [];

        foreach ($this->babak as $b) {
            // Tanda CR bisa dimatikan di dokumen (F17-27, K351).
            $rekor  = DokumenHasil::tandaRekor() && in_array(true, array_map(static fn (array $h): bool => ! empty($h['rekor']), $b['hasil']), true);
            $kolomB = $kolom + ($rekor ? ['rekor' => ''] : []);

            $lembar = (new EksporExcel(DaftarPeserta::judulLembar(Istilah::babak($b['nama'], 'laporan'), $pakai), $kolomB))->tambahBaris(array_map(static fn (array $h): array => self::kolomRincian($h) + [
                'peringkat'  => $h['peringkat'],
                'nomor_dada' => $h['nomor_dada'],
                'nama'       => $h['nama'],
                'sekolah'    => $h['sekolah'],
                'prestasi'   => Peringkat::prestasiKode($h['prestasi_teks'], $h['keterangan'], $h['pasal'] ?? null, 'laporan'),
                'rekor'      => empty($h['rekor']) ? '' : Istilah::kode(Rekor::TANDA, 'laporan'),
            ], $b['hasil']));

            if ($utama === null) {
                $utama = $lembar;
            } else {
                $utama->tambahLembar($lembar);
            }
        }

        return $utama ?? new EksporExcel('Hasil', $kolom);
    }

    /**
     * Kolom Excel satu babak: Heat hanya bila ada heat atau kelompok, judul
     * Lintasan atau Urutan menurut cara start (F15-11), kolom CR hanya bila
     * babak itu punya rekor (F15-25).
     *
     * @param array<string, array{judul: string, jenis?: string}|string> $kolom
     * @param array{seri: string|null, tempat: string}                   $tempat `CaraStart::kolom()`
     *
     * @return array<string, array{judul: string, jenis?: string}|string>
     */
    private static function kolomBabak(array $kolom, array $tempat, bool $rekor): array
    {
        if (! $rekor) {
            unset($kolom['rekor']);
        }

        if ($tempat['seri'] === null) {
            unset($kolom['seri']);
        } else {
            $kolom['seri'] = ['judul' => CaraStart::label($tempat['seri'], 'laporan'), 'jenis' => 'angka'];
        }

        $kolom['lintasan'] = ['judul' => CaraStart::label($tempat['tempat'], 'laporan'), 'jenis' => 'angka'];

        return $kolom;
    }

    /**
     * Ketinggian yang punya tanda O/X di baris babak ini, urut naik (F17-49).
     *
     * @param list<array<string, mixed>> $hasil baris `HasilLomba::hasilBabak()`
     *
     * @return list<int>
     */
    private static function ketinggianBabak(array $hasil): array
    {
        $cm = [];

        foreach ($hasil as $h) {
            foreach (is_array($h['ketinggian'] ?? null) ? $h['ketinggian'] : [] as $t => $tanda) {
                if ((string) $tanda !== '') {
                    $cm[(int) $t] = (int) $t;
                }
            }
        }

        ksort($cm);

        return array_values($cm);
    }

    /**
     * Isian kolom ketinggian satu baris: tanda O/X tiap ketinggian (F17-49).
     *
     * @param array<string, mixed> $h      satu hasil `HasilLomba::hasilBabak()`
     * @param list<int>            $tinggi
     *
     * @return array<string, string>
     */
    private static function kolomTinggi(array $h, array $tinggi): array
    {
        $kolom = [];

        foreach ($tinggi as $cm) {
            $kolom['tinggi_' . $cm] = is_array($h['ketinggian'] ?? null) ? (string) ($h['ketinggian'][$cm] ?? '') : '';
        }

        return $kolom;
    }

    /**
     * Sisipkan kolom sebelum `$kunci` (di akhir bila `$kunci` tidak ada).
     *
     * @param array<string, mixed> $kolom
     * @param array<string, mixed> $baru
     *
     * @return array<string, mixed>
     */
    private static function sisipSebelum(array $kolom, string $kunci, array $baru): array
    {
        $posisi = array_search($kunci, array_keys($kolom), true);

        if ($posisi === false) {
            return $kolom + $baru;
        }

        return array_slice($kolom, 0, $posisi, true) + $baru + array_slice($kolom, $posisi, null, true);
    }

    /**
     * Sisipkan kolom sesudah `$kunci` (di akhir bila `$kunci` tidak ada).
     *
     * @param array<string, mixed> $kolom
     * @param array<string, mixed> $baru
     *
     * @return array<string, mixed>
     */
    private static function sisipSetelah(array $kolom, string $kunci, array $baru): array
    {
        $posisi = array_search($kunci, array_keys($kolom), true);

        if ($posisi === false) {
            return $kolom + $baru;
        }

        return array_slice($kolom, 0, $posisi + 1, true) + $baru + array_slice($kolom, $posisi + 1, null, true);
    }

    /**
     * @param array<string, mixed> $h satu hasil `HasilLomba::hasilBabak()`
     *
     * @return array<string, int|string|null>
     */
    private static function kolomRincian(array $h): array
    {
        $kolom = [];

        foreach ($h['rincian'] ?? [] as $i => $r) {
            // Komponen kosong ditulis "–" dengan 0 poin (K143).
            $kolom['komponen_' . $i]      = $r['prestasi'] === '' ? '–' : $r['prestasi'];
            $kolom['komponen_poin_' . $i] = $r['poin'];
        }

        return $kolom;
    }
}
