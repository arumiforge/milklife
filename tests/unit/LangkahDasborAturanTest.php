<?php

use App\Libraries\Panel\TahapBerikutnya;
use App\Models\LangkahDasborModel;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Aturan langkah kartu Tahap berikutnya di dasbor (F16-07, K323), murni:
 * coret Otomatis karena pemicu atau tanggal lewat, timpa Selesai/Belum,
 * lencana Sudah lewat, tombol Tandai selesai/Batalkan, kapan kartu tampil,
 * dan pemeriksaan isian (tautan hanya jalur panel). Judul karangan.
 *
 * @internal
 */
final class LangkahDasborAturanTest extends CIUnitTestCase
{
    private const HARI_INI = '2026-12-09';

    public function testOtomatisSelesaiKarenaPemicuAtauTanggalLewat(): void
    {
        $nilai = static fn (bool $pemicu, ?string $tanggal): array => TahapBerikutnya::nilai(TahapBerikutnya::OTOMATIS, $pemicu, $tanggal, self::HARI_INI);

        $this->assertFalse($nilai(false, null)['selesai'], 'Tanpa pemicu selesai dan tanpa tanggal: belum.');
        $this->assertTrue($nilai(true, null)['selesai'], 'Pemicu selesai.');
        $this->assertTrue($nilai(false, '2026-12-08')['selesai'], 'Tanggal kemarin sudah lewat.');
        $this->assertFalse($nilai(false, self::HARI_INI)['selesai'], 'Hari ini belum lewat sampai pukul 23.59.');
        $this->assertFalse($nilai(false, '2026-12-10')['selesai'], 'Besok belum lewat.');
        $this->assertFalse($nilai(false, 'bukan tanggal')['selesai'], 'Tanggal tidak sah diabaikan.');
        $this->assertFalse($nilai(false, '2026-12-08')['terlambat'], 'Otomatis tidak diberi lencana Sudah lewat.');
    }

    public function testSelesaiDanBelumMenimpa(): void
    {
        $selesai = TahapBerikutnya::nilai(TahapBerikutnya::SELESAI, false, '2026-12-20', self::HARI_INI);
        $this->assertTrue($selesai['selesai']);
        $this->assertFalse($selesai['otomatis_selesai']);

        $belum = TahapBerikutnya::nilai(TahapBerikutnya::BELUM, true, '2026-12-01', self::HARI_INI);
        $this->assertFalse($belum['selesai'], 'Belum menimpa pemicu dan tanggal lewat.');
        $this->assertTrue($belum['otomatis_selesai']);
        $this->assertTrue($belum['terlambat'], 'Belum yang lewat tanggal diberi lencana oranye.');

        $this->assertFalse(TahapBerikutnya::nilai(TahapBerikutnya::BELUM, false, self::HARI_INI, self::HARI_INI)['terlambat']);
        $this->assertFalse(TahapBerikutnya::nilai(TahapBerikutnya::BELUM, false, null, self::HARI_INI)['terlambat']);
    }

    public function testKeadaanSetelahTombolDasbor(): void
    {
        $this->assertSame(TahapBerikutnya::SELESAI, TahapBerikutnya::keadaanSetelah('selesai', false));
        $this->assertSame(TahapBerikutnya::SELESAI, TahapBerikutnya::keadaanSetelah('selesai', true));
        // Batalkan: kembali Otomatis bila Otomatis tidak mencoretnya; selain itu Belum.
        $this->assertSame(TahapBerikutnya::OTOMATIS, TahapBerikutnya::keadaanSetelah('batal', false));
        $this->assertSame(TahapBerikutnya::BELUM, TahapBerikutnya::keadaanSetelah('batal', true));
    }

    public function testKartuTampilSetelahTutupAtauBilaDiisiManual(): void
    {
        $bawaan = [['pemicu' => 'bukti', 'keadaan' => 'otomatis'], ['pemicu' => 'bib', 'keadaan' => 'otomatis']];

        $this->assertFalse(TahapBerikutnya::tampil(true, []));
        $this->assertTrue(TahapBerikutnya::tampil(true, $bawaan));
        $this->assertFalse(TahapBerikutnya::tampil(false, $bawaan), 'Isi awal saja: tunggu pendaftaran ditutup.');
        $this->assertTrue(TahapBerikutnya::tampil(false, [...$bawaan, ['pemicu' => null, 'keadaan' => 'otomatis']]), 'Langkah tambahan admin.');
        $this->assertTrue(TahapBerikutnya::tampil(false, [['pemicu' => 'bukti', 'keadaan' => 'selesai']]), 'Keadaan diatur manual.');
    }

    public function testLangkahMenyusunButirKartu(): void
    {
        $tahap = new TahapBerikutnya([], self::HARI_INI);
        $baris = [
            ['id' => 1, 'judul' => 'Urutkan BIB', 'keterangan' => '', 'tanggal' => null, 'tautan' => 'admin/atlet/nomor-dada', 'pemicu' => 'bib', 'keadaan' => 'otomatis'],
            ['id' => 2, 'judul' => 'Kirim undangan karangan', 'keterangan' => 'Lewat WA.', 'tanggal' => '2026-12-08', 'tautan' => 'admin/sekolah', 'pemicu' => null, 'keadaan' => 'belum'],
            ['id' => 3, 'judul' => 'Rapat panitia karangan', 'keterangan' => '', 'tanggal' => '2026-12-10', 'tautan' => null, 'pemicu' => '', 'keadaan' => 'otomatis'],
            ['id' => 4, 'judul' => 'Hasil', 'keterangan' => '', 'tanggal' => null, 'tautan' => 'admin/hasil?keadaan=belum', 'pemicu' => 'hasil', 'keadaan' => 'selesai'],
        ];
        $langkah = $tahap->langkah($baris, ['atlet_lunas' => 2, 'bib_lunas' => 2, 'nomor_dilombakan' => 3, 'hasil_terbit' => 1], 0);

        // Pemicu BIB selesai dari data; tautan bawaan utuh dengan tautan keduanya.
        $this->assertSame(['bib', true, 'printer', '2 dari 2 atlet Lunas sudah punya BIB.'], [$langkah[0]['kunci'], $langkah[0]['selesai'], $langkah[0]['ikon'], $langkah[0]['keadaan_data']]);
        $this->assertSame(['admin/atlet/nomor-dada', 'admin/nomor-atlet/cetak'], array_column($langkah[0]['tautan'], 'alamat'));

        // Langkah admin: ikon bawaan, Belum lewat tanggal, tautan berlabel umum.
        $this->assertSame(['', TahapBerikutnya::IKON_BAWAAN, false, true], [$langkah[1]['kunci'], $langkah[1]['ikon'], $langkah[1]['selesai'], $langkah[1]['terlambat']]);
        $this->assertSame([['label' => 'Buka halaman', 'alamat' => 'admin/sekolah']], $langkah[1]['tautan']);
        $this->assertSame([tanggal_id('2026-12-08'), 'Sudah lewat'], [$langkah[1]['tanggal'], $langkah[1]['jarak']]);

        $this->assertSame([false, 'Besok', []], [$langkah[2]['selesai'], $langkah[2]['jarak'], $langkah[2]['tautan']]);

        // Selesai menimpa pemicu hasil yang belum lengkap; tautan diubah admin tanpa tautan pemicu lain.
        $this->assertSame([true, '1 dari 3 nomor lomba sudah terbit.'], [$langkah[3]['selesai'], $langkah[3]['keadaan_data']]);
        $this->assertSame([['label' => 'Buka halaman', 'alamat' => 'admin/hasil?keadaan=belum']], $langkah[3]['tautan']);
    }

    public function testTautanHanyaJalurPanel(): void
    {
        foreach (['admin/hasil' => 'admin/hasil', '/admin/pengaturan/jadwal' => 'admin/pengaturan/jadwal', 'admin/pendaftaran?bukti=baru' => 'admin/pendaftaran?bukti=baru', 'admin/dasbor#hari-ini' => 'admin/dasbor#hari-ini', 'admin' => 'admin'] as $isian => $hasil) {
            $this->assertSame($hasil, LangkahDasborModel::tautanSah($isian), $isian);
        }

        foreach (['https://contoh.example/admin', '//contoh.example', 'javascript:alert(1)', 'jadwal', 'admin/../jadwal', 'administrasi', 'admin/hasil<script>', 'admin//hasil', ''] as $salah) {
            $this->assertNull(LangkahDasborModel::tautanSah($salah), $salah);
        }
    }

    public function testPeriksaIsian(): void
    {
        [$data, $galat] = LangkahDasborModel::periksa(['judul' => '  Kirim   undangan ', 'keterangan' => '', 'tanggal' => '2026-12-12', 'tautan' => '/admin/sekolah', 'pemicu' => '', 'keadaan' => 'belum']);
        $this->assertSame([], $galat);
        $this->assertSame(['judul' => 'Kirim undangan', 'keterangan' => '', 'tanggal' => '2026-12-12', 'tautan' => 'admin/sekolah', 'pemicu' => null, 'keadaan' => 'belum'], $data);

        [, $galat] = LangkahDasborModel::periksa(['judul' => '', 'keterangan' => str_repeat('a', 301), 'tanggal' => '2026-02-30', 'tautan' => 'https://contoh.example', 'pemicu' => 'karangan', 'keadaan' => 'kadang']);
        $this->assertSame(['judul', 'keterangan', 'tanggal', 'tautan', 'pemicu', 'keadaan'], array_keys($galat));
    }
}
