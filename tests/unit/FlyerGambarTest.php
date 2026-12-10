<?php

use App\Libraries\Flyer\BerkasFlyer;
use App\Libraries\Flyer\FlyerHasil;
use App\Libraries\Flyer\FlyerJadwal;
use App\Libraries\Flyer\FlyerMedali;
use App\Libraries\Flyer\Kanvas;
use CodeIgniter\Test\CIUnitTestCase;
use Tests\Support\PengaturanBersih;

/**
 * Pembuat flyer JPG (F14-07, K242, K251, K252): ukuran 1080 × 1350, tulisan
 * panjang dikecilkan lalu dipotong, pemecahan baris per gambar, baris UPP dan
 * ISHOMA, serta kemasan JPG atau ZIP.
 *
 * @internal
 */
final class FlyerGambarTest extends CIUnitTestCase
{
    // Istilah bawaan sistem: pengaturan di memori, bukan sisa tabel `settings` uji lain.
    use PengaturanBersih;

    private const ACARA = 'MilkLife Athletics Challenge Seri 2 - 2026';

    public function testTulisanPanjangDikecilkanLaluDipotong(): void
    {
        $pendek = Kanvas::pas('LARI 60 M PUTRA', 30, 900);
        $this->assertSame(['teks' => 'LARI 60 M PUTRA', 'ukuran' => 30.0], $pendek);

        // Sedikit kelebihan: hanya dikecilkan.
        $lebar  = Kanvas::lebar('NAMA ATLET KARANGAN', 30);
        $kecil  = Kanvas::pas('NAMA ATLET KARANGAN', 30, $lebar * 0.9);
        $this->assertSame('NAMA ATLET KARANGAN', $kecil['teks']);
        $this->assertLessThan(30, $kecil['ukuran']);
        $this->assertLessThanOrEqual($lebar * 0.9, Kanvas::lebar($kecil['teks'], $kecil['ukuran']));

        // Jauh lebih panjang: dikecilkan sampai batas, lalu dipotong dengan "…".
        $panjang = Kanvas::pas(str_repeat('SEKOLAH DASAR NEGERI KARANGAN ', 6), 30, 300);
        $this->assertStringEndsWith('…', $panjang['teks']);
        $this->assertEqualsWithDelta(18, $panjang['ukuran'], 0.01);
        $this->assertLessThanOrEqual(300, Kanvas::lebar($panjang['teks'], $panjang['ukuran']));
    }

    public function testHasilPalingBanyakDelapanBarisPerGambar(): void
    {
        $this->assertSame([[]], FlyerHasil::halaman([]));
        $this->assertSame([8, 1], array_map('count', FlyerHasil::halaman(range(1, 9))));
        $this->assertSame([8, 8], array_map('count', FlyerHasil::halaman(range(1, 16))));
        $this->assertStringEndsWith('latar-hasil-oranye.jpg', FlyerHasil::latar('putri'));
        $this->assertStringEndsWith('latar-hasil-biru.jpg', FlyerHasil::latar('putra'));
        $this->assertStringEndsWith('latar-hasil-biru.jpg', FlyerHasil::latar('mix'));
    }

    public function testGambarHasilDanDaftarStart1080Kali1350(): void
    {
        $baris = [];

        for ($i = 1; $i <= 9; $i++) {
            $baris[] = ['kiri' => $i . '.', 'bib' => (string) (1000 + $i), 'nama' => 'Atlet Karangan ' . $i, 'sekolah' => 'SD Karangan ' . $i, 'prestasi' => '9,' . (40 + $i)];
        }

        $kepala = ['kecil' => 'HASIL FINAL', 'judul' => 'Lari 60 m putri KU 10', 'keterangan' => [self::ACARA, 'Rabu, 9 Desember 2026 | Stadion Karangan'], 'kategori' => 'putri', 'label_kiri' => null, 'prestasi' => true];
        $jpg    = FlyerHasil::gambar($kepala, $baris);
        $this->assertCount(2, $jpg);

        foreach ($jpg as $isi) {
            $this->assertUkuranFlyer($isi);
        }

        // Daftar start: regu tanpa BIB, kolom lintasan, tanpa prestasi.
        $start = FlyerHasil::gambar(['label_kiri' => 'Lintasan', 'prestasi' => false, 'kategori' => 'mix'] + $kepala, [['kiri' => '4', 'bib' => null, 'nama' => 'SD Karangan', 'sekolah' => 'Atlet A, Atlet B, Atlet C, Atlet D']]);
        $this->assertCount(1, $start);
        $this->assertUkuranFlyer($start[0]);
    }

    public function testGambarJuaraUmum(): void
    {
        $baris = [];

        for ($i = 1; $i <= 10; $i++) {
            $baris[] = ['peringkat' => $i, 'sekolah' => 'SMP Karangan ' . $i, 'emas' => 10 - $i, 'perak' => 2, 'perunggu' => 1, 'jumlah' => 13 - $i, 'poin' => 50 - $i];
        }

        $jpg = FlyerMedali::gambar('KU 15', $baris, false, self::ACARA);
        $this->assertCount(2, $jpg);
        $this->assertUkuranFlyer($jpg[1]);
    }

    public function testBarisJadwalUppIshomaDanSesi(): void
    {
        $babak = ['id' => 1, 'nomor' => 'Lari 60 m', 'jenis_kelamin' => 'Putra', 'kelompok_umur' => 'KU 10', 'babak' => 'Final'];
        $grup  = [[
            'nama'       => 'Sesi 1',
            'keterangan' => 'Pagi',
            'jam'        => '07:00',
            'baris'      => [
                ['jenis' => 'babak', 'jam' => '07:30', 'nomor_acara' => 101, 'babak' => $babak, 'butir' => null],
                ['jenis' => 'upp', 'jam' => '11:00', 'nomor_acara' => null, 'babak' => null, 'butir' => ['judul' => 'UPP (upacara penyerahan piala)', 'isi' => 'Lari 60 m putra KU 10']],
                ['jenis' => 'ishoma', 'jam' => '12:00', 'nomor_acara' => null, 'babak' => null, 'butir' => ['judul' => 'ISHOMA — Istirahat, Sholat, dan Makan', 'isi' => '']],
            ],
        ]];

        $this->assertSame([
            ['jenis' => 'sesi', 'teks' => 'Sesi 1 (Pagi) · mulai 07.00'],
            ['jenis' => 'babak', 'kode' => '101', 'waktu' => '07.30', 'nomor' => 'Lari 60 m', 'jk' => 'Putra', 'ku' => 'KU 10', 'babak' => 'Final'],
            ['jenis' => 'upp', 'waktu' => '11.00', 'judul' => 'UPP (upacara penyerahan piala)', 'isi' => 'Lari 60 m putra KU 10'],
            ['jenis' => 'ishoma', 'teks' => 'ISHOMA — Istirahat, Sholat, dan Makan · 12.00'],
        ], FlyerJadwal::baris($grup));
    }

    public function testJadwalDipecahMenurutTinggiDanJudulSesiIkutPindah(): void
    {
        $babak = ['jenis' => 'babak', 'kode' => '', 'waktu' => '07.00', 'nomor' => 'Lari 60 m', 'jk' => 'Putra', 'ku' => 'KU 10', 'babak' => 'Final'];
        $muat  = intdiv(FlyerJadwal::TINGGI_BIDANG, FlyerJadwal::TINGGI['babak']);

        $this->assertSame([[]], FlyerJadwal::halaman([]));
        $this->assertSame([$muat], array_map('count', FlyerJadwal::halaman(array_fill(0, $muat, $babak))));
        $this->assertSame([$muat, 1], array_map('count', FlyerJadwal::halaman(array_fill(0, $muat + 1, $babak))));

        // Judul sesi di akhir gambar pindah ke gambar berikutnya bersama barisnya.
        $sesi    = ['jenis' => 'sesi', 'teks' => 'Sesi 2'];
        $halaman = FlyerJadwal::halaman([...array_fill(0, $muat - 1, $babak), $sesi, $babak]);
        $this->assertCount(2, $halaman);
        $this->assertSame('babak', end($halaman[0])['jenis']);
        $this->assertSame(['sesi', 'babak'], array_column($halaman[1], 'jenis'));

        foreach ($halaman as $isi) {
            $this->assertLessThanOrEqual(FlyerJadwal::TINGGI_BIDANG, array_sum(array_map(static fn (array $b): int => FlyerJadwal::TINGGI[$b['jenis']], $isi)));
        }
    }

    public function testGambarJadwal(): void
    {
        $baris = [
            ['jenis' => 'babak', 'kode' => '101', 'waktu' => '07.30', 'nomor' => 'Lari 60 m', 'jk' => 'Putra', 'ku' => 'KU 10', 'babak' => 'Final'],
            ['jenis' => 'upp', 'waktu' => '11.00', 'judul' => 'UPP (upacara penyerahan piala)', 'isi' => ''],
            ['jenis' => 'ishoma', 'teks' => 'ISHOMA — Istirahat, Sholat, dan Makan'],
        ];
        $jpg = FlyerJadwal::gambar($baris, 'Rabu, 9 Desember 2026', self::ACARA, 'Stadion Karangan');

        $this->assertCount(1, $jpg);
        $this->assertUkuranFlyer($jpg[0]);
    }

    public function testSatuGambarJpgBanyakGambarZip(): void
    {
        $satu = BerkasFlyer::dariGambar('Flyer_Jadwal_20261209', ['isi-1']);
        $this->assertSame(['Flyer_Jadwal_20261209.jpg', BerkasFlyer::JPG, 'isi-1'], [$satu->nama, $satu->jenis, $satu->isi]);

        $zip = BerkasFlyer::dariGambar('Flyer_Start', ['isi-1', 'isi-2'], ['Heat1', 'Heat2']);
        $this->assertSame(['Flyer_Start.zip', BerkasFlyer::ZIP], [$zip->nama, $zip->jenis]);

        $berkas = tempnam(sys_get_temp_dir(), 'flyer-uji-');
        file_put_contents($berkas, $zip->isi);
        $arsip = new ZipArchive();
        $this->assertTrue($arsip->open($berkas));
        $this->assertSame(['Flyer_Start_Heat1.jpg', 'Flyer_Start_Heat2.jpg'], [$arsip->getNameIndex(0), $arsip->getNameIndex(1)]);
        $this->assertSame('isi-2', $arsip->getFromName('Flyer_Start_Heat2.jpg'));
        $arsip->close();
        unlink($berkas);

        $angka = BerkasFlyer::dariGambar('Flyer_Hasil', ['a', 'b', 'c']);
        $this->assertSame('Flyer_Hasil.zip', $angka->nama);
    }

    private function assertUkuranFlyer(string $jpg): void
    {
        $info = getimagesizefromstring($jpg);
        $this->assertIsArray($info);
        $this->assertSame([Kanvas::LEBAR, Kanvas::TINGGI, IMAGETYPE_JPEG], [$info[0], $info[1], $info[2]]);
    }
}
