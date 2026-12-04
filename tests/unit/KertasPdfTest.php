<?php

use App\Libraries\KertasPdf;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Pilihan kertas PDF F4 atau A4 (F14-04, K241): nilai `?kertas=` yang sah,
 * nilai asing jatuh ke bawaan, opsi mPDF, alamat pilihan, dan komponen
 * tombol PDF bermenu kertas.
 *
 * @internal
 */
final class KertasPdfTest extends CIUnitTestCase
{
    public function testNilaiSahDanNilaiAsingJatuhKeBawaan(): void
    {
        $this->assertSame('f4', KertasPdf::sah('f4'));
        $this->assertSame('a4', KertasPdf::sah('a4', KertasPdf::F4));

        foreach ([null, '', 'F4', 'A4', 'letter', 'f4 ', ['f4'], 4] as $asing) {
            $this->assertSame('a4', KertasPdf::sah($asing), var_export($asing, true));
            $this->assertSame('f4', KertasPdf::sah($asing, KertasPdf::F4), var_export($asing, true));
        }

        // Bawaan yang tidak dikenal pun jatuh ke A4.
        $this->assertSame('a4', KertasPdf::sah('x', 'legal'));
    }

    public function testOpsiMpdfUkuranDanArah(): void
    {
        $this->assertSame(['format' => [215, 330], 'orientation' => 'P'], KertasPdf::opsi('f4'));
        $this->assertSame(['format' => [210, 297], 'orientation' => 'L'], KertasPdf::opsi('a4', true));
        $this->assertSame(['format' => [210, 297], 'orientation' => 'P'], KertasPdf::opsi('folio'));
        $this->assertSame('F4 (215 × 330 mm)', KertasPdf::LABEL['f4']);
        $this->assertSame('A4', KertasPdf::LABEL['a4']);
    }

    public function testAlamatPilihanMenggantiKertasLamaDanMenjagaKueri(): void
    {
        $this->assertSame('/hasil/3/pdf?kertas=f4', KertasPdf::alamat('/hasil/3/pdf', 'f4'));
        $this->assertSame('/admin/rekap/sekolah/pdf?status=lunas&cari=a%20b&kertas=a4', KertasPdf::alamat('/admin/rekap/sekolah/pdf?status=lunas&kertas=f4&cari=a%20b', 'a4'));
        $this->assertSame('/bukti/ab/MAC1?pdf=1&kertas=f4#atas', KertasPdf::alamat('/bukti/ab/MAC1?pdf=1#atas', 'f4'));
        $this->assertSame('/x?kertas=a4', KertasPdf::alamat('/x?kertas=zzz', 'zzz'));
    }

    public function testTombolPdfIkonBermenuKertas(): void
    {
        $html  = komponen('tombol_pdf', ['href' => '/admin/klasemen/pdf?ku=2', 'label' => 'Unduh PDF klasemen', 'atribut' => ['id' => 'pdf-klasemen']]);
        $xpath = $this->xpath($html);

        $wadah = $xpath->query('//div[@data-tombol-pdf]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $wadah);
        $this->assertSame('a4', $wadah->getAttribute('data-kertas-bawaan'));

        // Pemicu tetap tautan biasa ke kertas bawaan (tanpa JavaScript tetap jalan).
        $pemicu = $xpath->query('//a[@data-tombol-pdf-pemicu]')->item(0);
        $this->assertSame('/admin/klasemen/pdf?ku=2', $pemicu?->getAttribute('href'));
        $this->assertSame('pdf', $pemicu?->getAttribute('data-tombol-unduh'));
        $this->assertSame('Unduh PDF klasemen', $pemicu?->getAttribute('aria-label'));
        $this->assertSame('pdf-klasemen', $pemicu?->getAttribute('id'));

        // Menu tersembunyi, dua pilihan berlabel dan beralamat kertas; A4 tercentang.
        $menu = $xpath->query('//div[@data-tombol-pdf-menu][@role="menu"][@hidden]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $menu);
        $this->assertSame('Ukuran kertas PDF', $menu->getAttribute('aria-label'));
        $pilihan = $xpath->query('.//a[@role="menuitemradio"]', $menu);
        $this->assertSame(2, $pilihan->length);
        $this->assertSame(['F4 (215 × 330 mm)', 'A4'], [trim($pilihan->item(0)->textContent), trim($pilihan->item(1)->textContent)]);
        $this->assertSame('/admin/klasemen/pdf?ku=2&kertas=f4', $pilihan->item(0)->getAttribute('href'));
        $this->assertSame('/admin/klasemen/pdf?ku=2&kertas=a4', $pilihan->item(1)->getAttribute('href'));
        $this->assertSame(['false', 'true'], [$pilihan->item(0)->getAttribute('aria-checked'), $pilihan->item(1)->getAttribute('aria-checked')]);
        $this->assertSame('-1', $pilihan->item(0)->getAttribute('tabindex'));
    }

    public function testTombolPdfBerteksDanPemicuSendiri(): void
    {
        $berteks = $this->xpath(komponen('tombol_pdf', ['href' => '/jadwal/2026-12-09/pdf', 'tombol' => ['label' => 'Unduh jadwal (PDF)', 'varian' => 'kedua', 'atribut' => ['data-unduh-jadwal' => '']]]));
        $pemicu  = $berteks->query('//a[@data-tombol-pdf-pemicu]')->item(0);
        $this->assertSame('/jadwal/2026-12-09/pdf', $pemicu?->getAttribute('href'));
        $this->assertSame('Unduh jadwal (PDF)', trim((string) $pemicu?->textContent));
        $this->assertTrue((bool) $pemicu?->hasAttribute('data-unduh-jadwal'));

        // Bukti pendaftaran: bawaan F4, tautan buatan sendiri tanpa alamat (diisi skrip wizard).
        $bukti = $this->xpath(komponen('tombol_pdf', ['bawaan' => 'f4', 'pemicu' => '<a class="x" id="cetak-bukti" target="_blank">Cetak bukti</a>']));
        $this->assertSame('f4', $bukti->query('//div[@data-tombol-pdf]')->item(0)?->getAttribute('data-kertas-bawaan'));
        $this->assertSame(1, $bukti->query('//a[@id="cetak-bukti"][@data-tombol-pdf-pemicu][not(@href)]')->length);
        $this->assertSame(0, $bukti->query('//a[@data-kertas][@href]')->length);
        $this->assertSame('true', $bukti->query('//a[@data-kertas="f4"]')->item(0)?->getAttribute('aria-checked'));
    }

    private function xpath(string $html): DOMXPath
    {
        $dokumen = new DOMDocument();
        @$dokumen->loadHTML('<?xml encoding="utf-8"?><div>' . $html . '</div>');

        return new DOMXPath($dokumen);
    }
}
