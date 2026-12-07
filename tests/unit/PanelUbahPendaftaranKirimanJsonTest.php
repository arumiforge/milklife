<?php

use App\Libraries\Panel\KirimanUbah;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\SiteURI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Pembaca kiriman halaman ubah pendaftaran (F15-07, `App\Libraries\Panel\KirimanUbah`):
 * badan JSON diubah menjadi bentuk kiriman formulir, kiriman formulir biasa
 * tetap dibaca dari `$_POST`.
 *
 * @internal
 */
final class PanelUbahPendaftaranKirimanJsonTest extends CIUnitTestCase
{
    public function testNilaiJsonMenjadiBentukKirimanFormulir(): void
    {
        $this->assertSame(
            [
                'pratinjau'       => '1',
                'setuju_menunggu' => '0',
                'versi'           => '',
                'atlet'           => [['id' => '12', 'nomor' => ['3', '4'], 'regu' => ['7' => ['regu' => 'A', 'peran' => 'inti']]]],
                'hapus_atlet'     => [],
                'angka'           => '1.5',
            ],
            KirimanUbah::sebagaiFormulir([
                'pratinjau'       => true,
                'setuju_menunggu' => false,
                'versi'           => null,
                'atlet'           => [['id' => 12, 'nomor' => [3, '4'], 'regu' => ['7' => ['regu' => 'A', 'peran' => 'inti']]]],
                'hapus_atlet'     => [],
                'angka'           => 1.5,
            ]),
        );
    }

    public function testBadanJsonDibacaDanFormulirBiasaTetapDiterima(): void
    {
        $json = $this->permintaan('application/json; charset=utf-8', '{"pratinjau":true,"atlet":[{"nama":"Budi Karangan"}]}');
        $this->assertTrue(KirimanUbah::json($json));
        $this->assertSame(['pratinjau' => '1', 'atlet' => [['nama' => 'Budi Karangan']]], KirimanUbah::baca($json));

        $formulir = $this->permintaan('application/x-www-form-urlencoded', '');
        $formulir->setGlobal('post', ['pratinjau' => '1', 'sekolah' => ['npsn' => '99999911']]);
        $this->assertFalse(KirimanUbah::json($formulir));
        $this->assertSame(['pratinjau' => '1', 'sekolah' => ['npsn' => '99999911']], KirimanUbah::baca($formulir));
    }

    public function testJsonRusakAtauBukanObjekTidakTerbaca(): void
    {
        foreach (['{"atlet":', '["a","b"]', '"teks"', '12', ''] as $badan) {
            $this->assertNull(KirimanUbah::baca($this->permintaan('application/json', $badan)), 'Badan: ' . var_export($badan, true));
        }

        $this->assertSame([], KirimanUbah::baca($this->permintaan('application/json', '{}')));
    }

    private function permintaan(string $jenis, string $badan): IncomingRequest
    {
        $config  = config('App');
        $request = new IncomingRequest($config, new SiteURI($config, 'admin/pendaftaran/1'), $badan, new UserAgent());

        return $request->setHeader('Content-Type', $jenis);
    }
}
