<?php

use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\Klasemen;
use App\Libraries\Hasil\RekapJuara;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Rekap juara per kelompok (F17-47, K375): kelompok mengikuti susunan
 * klasemen (gabungan kelompok umur), nama ubahan berkunci id kelompok umur
 * terurut, hanya peringkat 1–3, nomor urut seperti `HasilLomba::juara()`,
 * nomor beregu tanpa BIB dengan nama regu dari `HasilLomba::namaRegu()`.
 *
 * @internal
 */
final class RekapJuaraTest extends CIUnitTestCase
{
    /**
     * @return list<array{kunci: string, label: string, kelompok_umur_id: list<int>}>
     */
    private static function susunan(): array
    {
        return Klasemen::susunan([['id' => 1, 'nama' => 'KU 8'], ['id' => 2, 'nama' => 'KU 10'], ['id' => 3, 'nama' => 'KU 12']], [[2, 1]]);
    }

    /**
     * @param array<string, mixed> $ubah
     *
     * @return array<string, mixed>
     */
    private static function juara(int $nomor, int $peringkat, int $ku, array $ubah = []): array
    {
        return $ubah + [
            'nomor_id' => $nomor, 'nomor' => 'Nomor ' . $nomor, 'kelompok_umur_id' => $ku, 'kelompok_umur' => [1 => 'KU 8', 2 => 'KU 10', 3 => 'KU 12'][$ku] ?? 'KU lain',
            'terbit' => true, 'peringkat' => $peringkat, 'nama' => 'Atlet ' . $nomor . '-' . $peringkat, 'sekolah' => 'SD KARANGAN', 'npsn' => '99999911',
            'pendaftaran_id' => 1, 'jenjang' => 'A', 'beregu' => false, 'nomor_dada' => (string) (2000 + $nomor * 10 + $peringkat),
            'prestasi_teks' => '9,50', 'prestasi_poin' => false, 'keterangan' => null, 'pasal' => null,
        ];
    }

    public function testKelompokMengikutiSusunanKlasemenDanNamaUbahan(): void
    {
        $rekap = RekapJuara::susun([], self::susunan(), ['1-2' => 'Kelompok Kecil']);

        $this->assertSame(['ku-1-2', 'ku-3'], array_column($rekap, 'kunci'));
        $this->assertSame(['1-2', '3'], array_column($rekap, 'kunci_nama'));
        $this->assertSame(['KU 8 dan KU 10', 'KU 12'], array_column($rekap, 'label'));
        $this->assertSame('Kelompok Kecil', RekapJuara::judul($rekap[0]));
        $this->assertNull($rekap[1]['nama_ubah']);
        $this->assertSame([[], []], array_column($rekap, 'nomor'));
        $this->assertSame([], RekapJuara::berisi($rekap));

        // Nama tetap selama susunannya sama: kunci tidak bergantung urutan id.
        $this->assertSame('1-2', RekapJuara::kunciNama([2, 1]));
        $this->assertSame('1-2-10', RekapJuara::kunciNama([10, 2, 1, 2]));
    }

    public function testIsiPerNomorHanyaPeringkatSatuSampaiTigaUrutJuara(): void
    {
        $juara = [
            self::juara(5, 1, 1),
            self::juara(5, 1, 1, ['nama' => 'Atlet seri']),
            self::juara(5, 3, 1),
            self::juara(5, 4, 1),
            self::juara(7, 1, 2, ['prestasi_teks' => '2345', 'prestasi_poin' => true, 'terbit' => false]),
            self::juara(9, 2, 3),
            self::juara(11, 1, 99),
        ];

        $rekap = RekapJuara::susun($juara, self::susunan());

        // Nomor KU 8 lalu KU 10 dalam satu kelompok, urut seperti juara().
        $this->assertSame([5, 7], array_column($rekap[0]['nomor'], 'id'));
        $this->assertSame([9], array_column($rekap[1]['nomor'], 'id'));

        $baris = $rekap[0]['nomor'][0]['baris'];
        $this->assertSame([1, 2, 3], array_column($baris, 'no'));
        $this->assertSame([1, 1, 3], array_column($baris, 'juara'), 'Peringkat sama tetap tampil; peringkat 4 tidak.');
        $this->assertSame(['2051', '2051', '2053'], array_column($baris, 'bib'));
        $this->assertSame('9,50', RekapJuara::teksPrestasi($baris[0]));

        $multi = $rekap[0]['nomor'][1];
        $this->assertFalse($multi['terbit']);
        $this->assertSame('2345 poin', RekapJuara::teksPrestasi($multi['baris'][0]));
        $this->assertSame('KU 10', $multi['kelompok_umur']);
    }

    public function testNomorBereguTanpaBibDenganNamaRegu(): void
    {
        $juara = [
            self::juara(20, 1, 2, ['beregu' => true, 'nomor_dada' => null, 'nama' => HasilLomba::namaRegu('SD KARANGAN MAJU', 'A', false)]),
            self::juara(20, 2, 2, ['beregu' => true, 'nomor_dada' => null, 'nama' => HasilLomba::namaRegu('SD KARANGAN LAIN', 'A', true), 'sekolah' => 'SD KARANGAN LAIN']),
        ];

        $baris = RekapJuara::susun($juara, self::susunan())[0]['nomor'][0]['baris'];

        // K381: Nama kosong, Sekolah berisi sekolah dan regunya (nama sekolah tidak tertulis dua kali).
        $this->assertSame(['', ''], array_column($baris, 'bib'));
        $this->assertSame(['', ''], array_column($baris, 'nama'));
        $this->assertSame(['SD KARANGAN MAJU – Regu A', 'SD KARANGAN LAIN'], array_column($baris, 'sekolah'));
    }

    public function testPrestasiTanpaTandaMundur(): void
    {
        $baris = RekapJuara::susun([
            self::juara(5, 1, 1, ['keterangan' => 'r', 'prestasi_teks' => '3,45']),
            self::juara(5, 2, 1, ['prestasi_teks' => '3,20']),
        ], self::susunan())[0]['nomor'][0]['baris'];

        // K381: tanda r (mundur, tetap dinilai) tidak ditulis di rekap.
        $this->assertSame(['3,45', '3,20'], array_map(static fn (array $b): string => RekapJuara::teksPrestasi($b), $baris));
        $this->assertSame('Prestasi', \App\Libraries\Hasil\UnduhanRekapJuara::kolom()['prestasi']);
    }

    public function testPilihSatuKelompok(): void
    {
        $rekap = RekapJuara::susun([], self::susunan());

        $this->assertSame($rekap, RekapJuara::pilih($rekap, null));
        $this->assertSame($rekap, RekapJuara::pilih($rekap, ''));
        $this->assertSame(['ku-3'], array_column(RekapJuara::pilih($rekap, 'ku-3') ?? [], 'kunci'));
        $this->assertNull(RekapJuara::pilih($rekap, 'ku-9'));
        $this->assertNull(RekapJuara::pilih($rekap, ['ku-3']));
    }

    public function testUraiDanPeriksaNama(): void
    {
        $this->assertSame(['1-2' => 'Kecil'], RekapJuara::uraiNama('{"1-2":" Kecil ","x":"Rusak","3":"","4":5}'));
        $this->assertSame([], RekapJuara::uraiNama('bukan json'));
        $this->assertSame([], RekapJuara::uraiNama('[]'));

        $lama = ['1-2' => 'Kecil', '7-8' => 'Susunan lama'];

        // Ubah satu kelompok; nama susunan lain tetap tersimpan.
        $hasil = RekapJuara::periksaNama(['ku-3' => '  Kelompok   Besar '], self::susunan(), $lama);
        $this->assertSame([], $hasil['galat']);
        $this->assertSame(['1-2' => 'Kecil', '7-8' => 'Susunan lama', '3' => 'Kelompok Besar'], $hasil['nama']);
        $this->assertSame(['KU 12'], $hasil['berubah']);

        // Kosong atau sama dengan nama bawaan: kembali ke nama kelompok umur.
        $this->assertSame(['7-8' => 'Susunan lama'], RekapJuara::periksaNama(['ku-1-2' => ''], self::susunan(), $lama)['nama']);
        $this->assertSame(['7-8' => 'Susunan lama'], RekapJuara::periksaNama(['ku-1-2' => 'KU 8 dan KU 10'], self::susunan(), $lama)['nama']);

        // Tidak berubah.
        $this->assertSame([], RekapJuara::periksaNama(['ku-1-2' => 'Kecil'], self::susunan(), $lama)['berubah']);

        // Terlalu panjang: ditolak, nama lama tetap.
        $galat = RekapJuara::periksaNama(['ku-3' => str_repeat('a', RekapJuara::NAMA_MAKSIMAL + 1)], self::susunan(), $lama);
        $this->assertArrayHasKey('ku-3', $galat['galat']);
        $this->assertSame($lama, $galat['nama']);
    }
}
