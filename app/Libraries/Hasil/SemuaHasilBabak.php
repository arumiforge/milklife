<?php

namespace App\Libraries\Hasil;

use App\Libraries\HariLomba\PdfHariLomba;
use App\Libraries\Istilah;
use App\Libraries\KertasPdf;
use App\Libraries\Panel\EksporExcel;

/**
 * Semua hasil satu babak dari semua heat atau kelompok, urut prestasi
 * terbaik (F17-07, K336): halaman panel `admin/hasil/babak/<id>/semua` dan
 * unduhan PDF dan Excel yang sudah terurut.
 *
 * Kolom: peringkat gabungan (`PeringkatGabungan`), BIB, nama (anggota regu),
 * sekolah, heat atau kelompok asal, lintasan atau urutan, peringkat di
 * heatnya, dan prestasi dengan kodenya. Kolom Lolos (Q/q) dan kalimat
 * aturan lolos bila babak punya tanda lolos, sama dengan Buku Hasil
 * (`BukuHasil::tandaLolos()`): Excel (F17-59, K408), halaman panel dan PDF
 * (F17-60, K409). PDF dan Excel mengikuti sakelar dokumen
 * `DokumenHasil::tandaLolos()`; halaman panel selalu menampilkannya. Babak berperingkat gabungan
 * (`HasilLomba::peringkatOtomatis()`) menyimpan peringkat ini sebagai
 * peringkat resmi; `beda` menghitung baris yang tersimpannya belum sama
 * (hasil yang diisi sebelum aturan ini), untuk tombol Terapkan.
 *
 *     $semua = SemuaHasilBabak::dari(12);
 *     $semua->data()['baris'];   // urut terbaik
 *     $semua->excel()->unduh(SemuaHasilBabak::namaBerkas($semua->data(), 'xlsx'));
 */
final class SemuaHasilBabak
{
    /**
     * @param array<string, mixed>       $babak `HasilLomba::babak()`
     * @param list<array<string, mixed>> $hasil `HasilLomba::hasilBabak()`
     */
    public function __construct(private readonly array $babak, private readonly array $hasil)
    {
    }

    public static function dari(int $babakId, ?HasilLomba $hasil = null): ?self
    {
        $hasil ??= new HasilLomba();
        $babak = $hasil->babak($babakId);

        return $babak === null ? null : new self($babak, $hasil->hasilBabak($babakId, $babak['nomor']));
    }

    /**
     * @return array{babak: array<string, mixed>, nomor: array<string, mixed>, kolom: array{seri: string|null, tempat: string}, jumlah_seri: int, berlaku: bool, otomatis: bool, beda: int, beregu: bool, baris: list<array<string, mixed>>, lolos: array<string, string>, aturan_lolos: string}
     */
    public function data(): array
    {
        $lolos = $this->lolos();
        $nomor  = $this->babak['nomor'];
        $cara   = $nomor['cara_start'] ?? null;
        $jumlah = CaraStart::jumlahSeri($this->hasil);
        $baris  = PeringkatGabungan::urut($this->hasil, (string) $nomor['jenis_hasil']);
        $auto   = HasilLomba::peringkatOtomatis($this->babak);
        $beda   = 0;

        foreach ($baris as $b) {
            $beda += $auto && $b['pg'] !== $b['peringkat'] ? 1 : 0;
        }

        return [
            'babak'       => $this->babak,
            'nomor'       => $nomor,
            'kolom'       => CaraStart::kolom(CaraStart::dari($cara), $jumlah, (string) $nomor['jenis_hasil']),
            'jumlah_seri' => $jumlah,
            'berlaku'     => PeringkatGabungan::berlaku($cara, $jumlah),
            'otomatis'    => $auto,
            'beda'        => $beda,
            'beregu'      => $nomor['jenis'] === 'beregu',
            'baris'       => $baris,
            // Tanda lolos per kunci peserta dan kalimat aturan lolos (F17-60, K409).
            'lolos'        => $lolos['tanda'],
            'aturan_lolos' => $lolos['aturan'],
        ];
    }

    /**
     * Tanda lolos (Q/q) dan kalimat aturan lolos babak ini dari Buku Hasil,
     * sama dengan PDF hasil nomor.
     *
     * @return array{tanda: array<string, string>, aturan: string}
     */
    private function lolos(): array
    {
        $data   = (new BukuHasil())->data(null, (int) $this->babak['nomor']['id'], true);
        $aturan = '';

        foreach ((array) ($data['event'] ?? []) as $e) {
            foreach ((array) $e['babak'] as $b) {
                if ((int) $b['id'] === (int) $this->babak['id']) {
                    $aturan = (string) ($b['aturan'] ?? '');
                }
            }
        }

        $tanda = BukuHasil::tandaLolos($data)[(int) $this->babak['id']] ?? [];

        return ['tanda' => $tanda, 'aturan' => $tanda === [] ? '' : $aturan];
    }

    /**
     * Data untuk PDF dan Excel: tanpa tanda lolos bila sakelar dokumennya
     * mati (F17-60, K409).
     *
     * @return array<string, mixed>
     */
    private function dataDokumen(): array
    {
        $data = $this->data();

        if (! DokumenHasil::tandaLolos()) {
            $data['lolos']        = [];
            $data['aturan_lolos'] = '';
        }

        return $data;
    }

    /**
     * "101 · Lari 60 m Putra – KU 10 · Penyisihan" dengan label laporan.
     */
    public function judul(): string
    {
        $nomor = Istilah::nomor($this->babak['nomor'], 'laporan');

        return JadwalPertandingan::awalanAcara($this->babak['nomor_acara']) . $nomor['nama'] . ' – ' . $nomor['kelompok_umur'] . ' · ' . Istilah::babak((string) $this->babak['nama'], 'laporan');
    }

    /**
     * @param array<string, mixed> $data `data()`
     */
    public static function namaBerkas(array $data, string $akhiran): string
    {
        return 'Semua_Hasil_' . PdfHariLomba::rapat($data['nomor']['kelompok_umur'] . ' ' . $data['nomor']['nama'] . ' ' . $data['babak']['nama']) . PdfHariLomba::akhiranBerkas() . '.' . $akhiran;
    }

    public function html(): string
    {
        return view('hasil/semua_pdf', ['data' => $this->dataDokumen(), 'judul' => $this->judul()], ['saveData' => false]);
    }

    public function pdf(string $kertas = KertasPdf::A4): string
    {
        return PdfHariLomba::pdf('Semua hasil ' . $this->judul(), $this->html(...), $kertas);
    }

    public function excel(): EksporExcel
    {
        $data  = $this->dataDokumen();
        // Tanda lolos sama dengan PDF hasil nomor (F17-59, K408).
        $tanda = $data['lolos'];
        $kolom = self::kolomExcel($data) + ($tanda === [] ? [] : ['lolos' => 'Lolos']);
        $isi   = [];

        foreach ($data['baris'] as $b) {
            $isi[] = [
                'pg'         => $b['pg'],
                'nomor_dada' => $b['nomor_dada'],
                'nama'       => $b['nama'],
                'anggota'    => HasilLomba::teksAnggota($b),
                'sekolah'    => $b['sekolah'],
                'seri'       => $b['seri'],
                'lintasan'   => $b['lintasan'],
                'pl_heat'    => $b['pl_heat'],
                'prestasi'   => Peringkat::prestasiKode($b['prestasi_teks'], $b['keterangan'], $b['pasal'] ?? null, 'laporan'),
                'lolos'      => $tanda[(string) $b['kunci']] ?? '',
            ];
        }

        $nomor = Istilah::nomor($data['nomor'], 'laporan');

        return (new EksporExcel(mb_substr($nomor['kelompok_umur'] . ' ' . Istilah::babak((string) $data['babak']['nama'], 'laporan'), 0, 31), $kolom))->tambahBaris($isi);
    }

    /**
     * Kolom Excel: Heat dan peringkat di heat hanya bila babak punya heat
     * atau kelompok; BIB hanya perorangan, Anggota hanya beregu.
     *
     * @param array<string, mixed> $data `data()`
     *
     * @return array<string, array{judul: string, jenis?: string}|string>
     */
    public static function kolomExcel(array $data): array
    {
        $tempat = $data['kolom'];
        $sebut  = $tempat['seri'] === null ? null : CaraStart::label($tempat['seri'], 'laporan');
        $kolom  = [
            'pg'         => ['judul' => $data['berlaku'] ? Istilah::laporan('peringkat') . ' gabungan' : Istilah::laporan('peringkat'), 'jenis' => 'angka'],
            'nomor_dada' => Istilah::laporan('bib'),
            'nama'       => $data['beregu'] ? 'Regu' : 'Nama',
            'anggota'    => 'Anggota',
            'sekolah'    => Istilah::laporan('sekolah'),
            'seri'       => ['judul' => (string) $sebut, 'jenis' => 'angka'],
            'lintasan'   => ['judul' => CaraStart::label($tempat['tempat'], 'laporan'), 'jenis' => 'angka'],
            'pl_heat'    => ['judul' => Istilah::laporan('peringkat') . ' di ' . mb_strtolower((string) $sebut), 'jenis' => 'angka'],
            'prestasi'   => Istilah::laporan('prestasi'),
        ];

        if ($sebut === null) {
            unset($kolom['seri'], $kolom['pl_heat']);
        }

        unset($kolom[$data['beregu'] ? 'nomor_dada' : 'anggota']);

        return $kolom;
    }
}
