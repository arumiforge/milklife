<?php

use App\Libraries\HariLomba\AtletIkut;
use App\Libraries\HariLomba\DaftarUlang;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Aturan murni verifikasi daftar ulang (F12-01, K195): keadaan dari kolom
 * `atlet.ikut`, syarat SQL penyaring bersama, dan perapian isian pilihan.
 *
 * @internal
 */
final class HariLombaAtletIkutTest extends CIUnitTestCase
{
    public function testKeadaanDariKolomIkut(): void
    {
        $this->assertSame(AtletIkut::BELUM, AtletIkut::keadaan(null));
        $this->assertSame(AtletIkut::BELUM, AtletIkut::keadaan(''));
        $this->assertSame(AtletIkut::IKUT, AtletIkut::keadaan('1'));
        $this->assertSame(AtletIkut::IKUT, AtletIkut::keadaan(1));
        $this->assertSame(AtletIkut::TIDAK_IKUT, AtletIkut::keadaan('0'));
        $this->assertSame(AtletIkut::TIDAK_IKUT, AtletIkut::keadaan(0));
        $this->assertSame(['ikut' => 'Ikut', 'tidak' => 'Tidak ikut', 'belum' => 'Belum diverifikasi'], AtletIkut::LABEL);
    }

    public function testSyaratHanyaMengeluarkanTidakIkut(): void
    {
        $this->assertSame('(a.ikut IS NULL OR a.ikut <> 0)', AtletIkut::syarat());
        $this->assertSame('(atlet.ikut IS NULL OR atlet.ikut <> 0)', AtletIkut::syarat('atlet'));
        // Alias hanya huruf, angka, dan garis bawah.
        $this->assertSame('(ab.ikut IS NULL OR ab.ikut <> 0)', AtletIkut::syarat("a'; b"));
    }

    public function testRapikanIsianPilihan(): void
    {
        $this->assertNull(DaftarUlang::rapikan(null, 100));
        $this->assertNull(DaftarUlang::rapikan("  \t ", 100));
        $this->assertSame('Ibu Sari Karangan', DaftarUlang::rapikan("  Ibu   Sari\nKarangan ", 100));
        $this->assertSame('abc', DaftarUlang::rapikan('abcdef', 3));
        $this->assertNull(DaftarUlang::rapikan(['x'], 100));
    }
}
