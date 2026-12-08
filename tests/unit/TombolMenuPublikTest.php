<?php

use App\Libraries\TombolMenuPublik;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Satu sumber aturan tombol dan menu publik (F16-02, K319), kelas murni:
 * keempat keadaan dengan pilihan Otomatis, pilihan admin yang menimpa,
 * halaman mati, batas menu utama, dan butir Cek menu bawah.
 *
 * @internal
 */
final class TombolMenuPublikTest extends CIUnitTestCase
{
    /**
     * Halaman hidup bawaan uji: Jadwal, Peserta, Galeri, Ringkasan, dan WA tanya mati, belum ada hasil.
     *
     * @return array<string, mixed>
     */
    private static function hidup(array $ganti = []): array
    {
        return $ganti + [
            'daftar'          => false,
            'cek_pendaftaran' => true,
            'cek_jadwal'      => false,
            'jadwal'          => false,
            'hasil'           => false,
            'klasemen'        => false,
            'galeri'          => false,
            'tahap'           => false,
            'peserta'         => false,
            'bantuan'         => true,
            'unduhan'         => true,
            'ringkasan'       => false,
            'tanya'           => false,
            'bagikan'         => true,
            'notifikasi'      => false,
            'aplikasi'        => true,
            'hasil_di_atas'   => false,
            'disiapkan'       => false,
        ];
    }

    public function testKeadaanDari(): void
    {
        $this->assertSame(TombolMenuPublik::BUKA, TombolMenuPublik::keadaanDari(false, false, true));
        $this->assertSame(TombolMenuPublik::MASA_LOMBA, TombolMenuPublik::keadaanDari(false, true, true));
        $this->assertSame(TombolMenuPublik::DITUTUP, TombolMenuPublik::keadaanDari(false, true, false));
        $this->assertSame(TombolMenuPublik::ARSIP, TombolMenuPublik::keadaanDari(true, true, true));
    }

    public function testBukaOtomatis(): void
    {
        $aturan = new TombolMenuPublik(TombolMenuPublik::BUKA, self::hidup(['daftar' => true, 'peserta' => true, 'keterangan_pendaftaran' => null]));

        $this->assertSame(['cek_pendaftaran', 'daftar'], array_column($aturan->tombolKepala(), 'kode'));
        $this->assertSame(['kedua', 'oranye'], array_column($aturan->tombolKepala(), 'varian'));
        $this->assertSame([
            ['kunci' => 'pendaftaran', 'label' => 'Daftar sekarang', 'alamat' => 'pendaftaran', 'utama' => true, 'keterangan' => null],
            ['kunci' => 'cek', 'label' => 'Cek Pendaftaran', 'alamat' => 'cek-pendaftaran', 'utama' => false],
        ], $aturan->tombolHero());
        $this->assertSame(['peserta', 'bantuan'], $aturan->menuUtama());
        $this->assertSame(['unduhan', 'bagikan', 'aplikasi'], $aturan->menuLainnya(), 'Cek Pendaftaran sudah tombol kepala; halaman mati tidak tampil.');
        $this->assertSame(TombolMenuPublik::SEMBUNYI, $aturan->tempat()['cek_pendaftaran']);
        $this->assertSame('cek_pendaftaran', $aturan->cekBawah());
    }

    public function testBukaBelumDibukaDanBelumLengkap(): void
    {
        $aturan = new TombolMenuPublik(TombolMenuPublik::BUKA, self::hidup(['disiapkan' => true, 'keterangan_pendaftaran' => 'Segera']));

        $this->assertSame(['cek_pendaftaran'], array_column($aturan->tombolKepala(), 'kode'), 'Daftar hanya saat buka.');
        $this->assertSame([
            ['kunci' => 'pendaftaran', 'label' => 'Pendaftaran', 'alamat' => null, 'utama' => true, 'keterangan' => 'Segera'],
            ['kunci' => 'cek', 'label' => 'Cek Pendaftaran', 'alamat' => null, 'utama' => false],
        ], $aturan->tombolHero());
    }

    /**
     * Hari lomba 9 Desember: pendaftaran ditutup, Jadwal menyala, tanpa isian admin.
     */
    public function testMasaLombaOtomatis(): void
    {
        $hidup  = self::hidup(['cek_jadwal' => true, 'jadwal' => true, 'hasil' => true, 'klasemen' => true]);
        $aturan = new TombolMenuPublik(TombolMenuPublik::MASA_LOMBA, $hidup);

        $this->assertSame([['kode' => 'cek_jadwal', 'label' => 'Cek Jadwal', 'alamat' => 'cek-jadwal', 'ikon' => 'calendar-search', 'varian' => 'kedua']], $aturan->tombolKepala());
        $this->assertSame([
            ['kunci' => 'cek-jadwal', 'label' => 'Cek Jadwal', 'alamat' => 'cek-jadwal', 'utama' => true],
            ['kunci' => 'jadwal', 'label' => 'Lihat jadwal lomba', 'alamat' => 'jadwal', 'utama' => false],
        ], $aturan->tombolHero());
        $this->assertSame(['jadwal', 'hasil'], $aturan->menuUtama(), 'Bantuan pindah ke Lainnya.');
        $this->assertSame(['cek_pendaftaran', 'unduhan', 'bantuan', 'bagikan', 'aplikasi'], $aturan->menuLainnya());
        $this->assertSame(TombolMenuPublik::SEMBUNYI, $aturan->tempat()['cek_jadwal'], 'Cek Jadwal sudah tombol kepala.');
        $this->assertSame('cek_jadwal', $aturan->cekBawah());

        // Sakelar hasil di atas: tombol kedua ke Hasil.
        $aturan = new TombolMenuPublik(TombolMenuPublik::MASA_LOMBA, ['hasil_di_atas' => true] + $hidup);
        $this->assertSame(['cek-jadwal', 'hasil'], array_column($aturan->tombolHero(), 'kunci'));
        $this->assertSame('Lihat hasil lomba', $aturan->tombolHero()[1]['label']);
    }

    public function testDitutupTanpaJadwalOtomatis(): void
    {
        $aturan = new TombolMenuPublik(TombolMenuPublik::DITUTUP, self::hidup(['tahap' => true]));

        $this->assertSame(['cek_pendaftaran'], array_column($aturan->tombolKepala(), 'kode'));
        $this->assertSame([
            ['kunci' => 'cek', 'label' => 'Cek Pendaftaran', 'alamat' => 'cek-pendaftaran', 'utama' => true],
            ['kunci' => 'tahap', 'label' => 'Lihat tahap berikutnya', 'alamat' => '#tahap-berikutnya', 'utama' => false],
        ], $aturan->tombolHero());
        $this->assertSame(['bantuan'], $aturan->menuUtama());
        $this->assertSame('cek_pendaftaran', $aturan->cekBawah());

        $aturan = new TombolMenuPublik(TombolMenuPublik::DITUTUP, self::hidup());
        $this->assertSame(['cek'], array_column($aturan->tombolHero(), 'kunci'), 'Tahap selesai: hanya Cek Pendaftaran.');
    }

    public function testArsipOtomatisDanPilihanHeroTidakBerlaku(): void
    {
        $aturan = new TombolMenuPublik(TombolMenuPublik::ARSIP, self::hidup(['galeri' => true, 'ringkasan' => true, 'hasil' => true]), ['tombol_hero' => 'daftar']);

        $this->assertSame(['hasil', 'klasemen', 'galeri', 'ringkasan'], array_column($aturan->tombolHero(), 'kunci'));
        $this->assertSame([true, false, false, false], array_column($aturan->tombolHero(), 'utama'));
        $this->assertSame(['cek_pendaftaran'], array_column($aturan->tombolKepala(), 'kode'));
        $this->assertSame(['hasil', 'bantuan'], $aturan->menuUtama());
    }

    public function testPilihanAdminMenimpaTombol(): void
    {
        $hidup = self::hidup(['daftar' => true, 'cek_jadwal' => true, 'jadwal' => true, 'galeri' => true]);

        $aturan = new TombolMenuPublik(TombolMenuPublik::BUKA, $hidup, [
            'tombol_kepala'     => 'cek_jadwal',
            'label_kepala'      => '  Cari jadwal atlet  ',
            'tombol_hero'       => 'galeri',
            'label_hero'        => '',
            'tombol_hero_kedua' => 'galeri',
        ]);

        // Daftar tetap di kanan selama pendaftaran dibuka.
        $this->assertSame(['Cari jadwal atlet', 'Daftar'], array_column($aturan->tombolKepala(), 'label'));
        $this->assertSame([['kunci' => 'galeri', 'label' => 'Galeri foto', 'alamat' => 'galeri', 'utama' => true]], $aturan->tombolHero(), 'Tombol kedua yang sama tidak ditulis dua kali.');
        $this->assertSame('cek_jadwal', $aturan->cekBawah(), 'Butir Cek mengikuti tombol kepala.');
        $this->assertSame(TombolMenuPublik::LAINNYA, $aturan->tempat()['cek_pendaftaran'], 'Cek Pendaftaran bukan tombol kepala lagi.');

        // Tanpa tombol: hanya Daftar; label pengganti tidak berlaku untuk Otomatis.
        $aturan = new TombolMenuPublik(TombolMenuPublik::BUKA, $hidup, ['tombol_kepala' => 'tanpa', 'tombol_hero' => 'tanpa', 'label_hero_kedua' => 'Tidak dipakai']);
        $this->assertSame(['daftar'], array_column($aturan->tombolKepala(), 'kode'));
        $this->assertSame([['kunci' => 'jadwal', 'label' => 'Lihat jadwal lomba', 'alamat' => 'jadwal', 'utama' => false]], $aturan->tombolHero());

        // Masa lomba, admin memilih Cek Pendaftaran di kepala dan hero utama.
        $hidup  = self::hidup(['cek_jadwal' => true, 'jadwal' => true]);
        $aturan = new TombolMenuPublik(TombolMenuPublik::MASA_LOMBA, $hidup, ['tombol_kepala' => 'cek_pendaftaran', 'tombol_hero' => 'cek_pendaftaran', 'label_hero' => 'Cek data sekolah']);
        $this->assertSame(['Cek Pendaftaran'], array_column($aturan->tombolKepala(), 'label'));
        $this->assertSame(['Cek data sekolah', 'Lihat jadwal lomba'], array_column($aturan->tombolHero(), 'label'));
        $this->assertSame('cek_pendaftaran', $aturan->cekBawah());
        $this->assertSame(TombolMenuPublik::LAINNYA, $aturan->tempat()['cek_jadwal']);
    }

    public function testTombolYangHalamannyaMatiTidakTampil(): void
    {
        $aturan = new TombolMenuPublik(TombolMenuPublik::DITUTUP, self::hidup(), [
            'tombol_kepala'     => 'hasil',
            'tombol_hero'       => 'daftar',
            'tombol_hero_kedua' => 'cek_jadwal',
        ]);

        $this->assertSame([], $aturan->tombolKepala());
        $this->assertSame([], $aturan->tombolHero());
        $this->assertSame('cek_pendaftaran', $aturan->cekBawah());

        // Pilihan yang tidak dikenal dibaca sebagai Otomatis.
        $this->assertSame(TombolMenuPublik::OTOMATIS, TombolMenuPublik::rapikanTombol('hapus_semua'));
        $this->assertSame(TombolMenuPublik::OTOMATIS, TombolMenuPublik::rapikanTombol(null));
        $this->assertSame(TombolMenuPublik::TANPA, TombolMenuPublik::rapikanTombol('tanpa'));
    }

    public function testPilihanAdminMenimpaTempatMenu(): void
    {
        $hidup  = self::hidup(['jadwal' => true, 'cek_jadwal' => true, 'galeri' => true, 'tanya' => true]);
        $aturan = new TombolMenuPublik(TombolMenuPublik::BUKA, $hidup, ['menu' => [
            'bantuan'    => 'lainnya',
            'galeri'     => 'utama',
            'unduhan'    => 'sembunyi',
            'peserta'    => 'utama',
            'bagikan'    => 'utama',
            'notifikasi' => 'lainnya',
            'aplikasi'   => 'sembunyi',
        ]]);

        $this->assertSame(['jadwal', 'galeri'], $aturan->menuUtama(), 'Peserta mati tetap tidak tampil.');
        $this->assertSame(['cek_jadwal', 'bantuan', 'tanya', 'bagikan'], $aturan->menuLainnya(), 'Bagikan berupa tombol: Menu utama menjadi Lainnya; notifikasi mati.');
        $this->assertSame(TombolMenuPublik::SEMBUNYI, $aturan->tempat()['unduhan']);
        $this->assertSame(TombolMenuPublik::LAINNYA, TombolMenuPublik::rapikanTempat('notifikasi', 'utama'));
        $this->assertSame(TombolMenuPublik::OTOMATIS, TombolMenuPublik::rapikanTempat('jadwal', 'atas'));
    }

    public function testMenuUtamaPalingBanyakLimaButirTermasukBeranda(): void
    {
        $hidup  = self::hidup(['jadwal' => true, 'hasil' => true, 'peserta' => true, 'galeri' => true, 'ringkasan' => true]);
        $aturan = new TombolMenuPublik(TombolMenuPublik::BUKA, $hidup, ['menu' => ['galeri' => 'utama', 'unduhan' => 'utama', 'ringkasan' => 'utama']]);

        $this->assertCount(TombolMenuPublik::BATAS_UTAMA - 1, $aturan->menuUtama());
        $this->assertSame(['jadwal', 'hasil', 'peserta', 'bantuan'], $aturan->menuUtama());
        $this->assertSame(['unduhan', 'galeri', 'ringkasan', 'bagikan', 'aplikasi'], $aturan->menuLainnya(), 'Selebihnya otomatis ke Lainnya.');
    }
}
