<?php

use App\Models\TeksBerjalanModel;
use Tests\Support\KirimFormulir;
use Tests\Support\UjiBasisData;

/**
 * Teks berjalan satu baris di atas halaman publik (F12-06, K202): sakelar
 * bawaan mati, Pengaturan > Teks berjalan (tambah, ubah, urutkan,
 * sembunyikan, hapus), dan tampilnya di tata letak publik. Teks karangan.
 *
 * @internal
 */
final class TeksBerjalanTest extends UjiBasisData
{
    use KirimFormulir;

    private const ALAMAT = 'admin/pengaturan/teks-berjalan';

    private const BARIS_PUBLIK = '//div[@data-teks-berjalan]';

    // ---------- Halaman publik ----------

    public function testMatiSecaraBawaan(): void
    {
        $this->assertFalse(TeksBerjalanModel::tampil());
        $this->tambahButir(['teks' => 'Pengumuman karangan']);

        $hasil = $this->get('unduhan');
        $hasil->assertOK();
        $xpath = $this->xpathDari($hasil);
        $this->assertSame(0, $xpath->query(self::BARIS_PUBLIK)->length);
        $this->assertSame(0, $xpath->query('//script[contains(@src, "teks-berjalan")]')->length);
    }

    public function testMenyalaTanpaButirTidakMenampilkanBaris(): void
    {
        setting('TeksBerjalan.tampil', true);
        $this->tambahButir(['teks' => 'Disembunyikan', 'aktif' => 0]);

        $this->assertSame(0, $this->xpathDari($this->get('unduhan'))->query(self::BARIS_PUBLIK)->length);
    }

    public function testButirAktifTampilBerurutanDenganTautanAman(): void
    {
        setting('TeksBerjalan.tampil', true);
        $this->tambahButir(['teks' => 'Kedua <b>tebal</b>', 'tautan' => 'https://contoh.example/info', 'urutan' => 2]);
        $this->tambahButir(['teks' => 'Pertama', 'tautan' => '/jadwal', 'urutan' => 1]);
        $this->tambahButir(['teks' => 'Tersembunyi', 'urutan' => 3, 'aktif' => 0]);
        $this->tambahButir(['teks' => 'Tautan lama tidak sah', 'tautan' => 'javascript:alert(1)', 'urutan' => 4]);

        $hasil = $this->get('unduhan');
        $hasil->assertOK();
        $hasil->assertDontSee('Kedua <b>tebal</b>');
        $hasil->assertDontSee('Tersembunyi');
        $hasil->assertDontSee('javascript:alert');
        $xpath = $this->xpathDari($hasil);

        $this->assertSame(1, $xpath->query(self::BARIS_PUBLIK)->length);
        $this->assertSame('Pengumuman singkat', $xpath->query(self::BARIS_PUBLIK)->item(0)?->getAttribute('aria-label'));
        // Tepat setelah kepala halaman, sebelum isi utama.
        $this->assertSame(1, $xpath->query('//header/following-sibling::div[@data-teks-berjalan][1]')->length);
        $this->assertSame(1, $xpath->query('//script[contains(@src, "js/teks-berjalan.js")]')->length);
        // Ketuk untuk menjeda (K238): pola bersama dimuat lebih dulu, tanda "Dijeda" di ujung bilah.
        $this->assertSame(1, $xpath->query('//script[contains(@src, "js/ketuk-jeda.js")][following::script[contains(@src, "js/teks-berjalan.js")]]')->length);
        $this->assertSame(1, $xpath->query(self::BARIS_PUBLIK . '//*[@data-teks-berjalan-baris]')->length);

        $butir = [];

        foreach ($xpath->query(self::BARIS_PUBLIK . '//li[@data-teks-berjalan-butir]') as $li) {
            $butir[] = trim(preg_replace('/\s+/u', ' ', $li->textContent));
        }

        $this->assertSame(['Pertama', 'Kedua <b>tebal</b> (di tab baru)', 'Tautan lama tidak sah'], $butir);

        $this->assertSame(1, $xpath->query(self::BARIS_PUBLIK . '//a[@href="' . site_url('jadwal') . '"][not(@target)]')->length);
        $luar = $xpath->query(self::BARIS_PUBLIK . '//a[@href="https://contoh.example/info"]')->item(0);
        $this->assertNotNull($luar);
        $this->assertSame('_blank', $luar->getAttribute('target'));
        $this->assertSame('noopener noreferrer', $luar->getAttribute('rel'));
        // Tautan tidak sah dilepas, teksnya tetap.
        $this->assertSame(2, $xpath->query(self::BARIS_PUBLIK . '//a')->length);

        // Tanpa tombol Berikutnya dan Jeda (K230): berhenti saat ditunjuk, difokus, atau disentuh.
        $this->assertSame(0, $xpath->query(self::BARIS_PUBLIK . '//button')->length);
    }

    // ---------- Pengaturan > Teks berjalan ----------

    public function testHalamanPengaturan(): void
    {
        $this->assertBelumMasukDialihkan(self::ALAMAT);

        $hasil = $this->bukaSebagaiAdmin(self::ALAMAT);
        $hasil->assertOK();
        $hasil->assertSee('Belum ada teks.');
        $xpath = $this->xpathDari($hasil);
        $this->assertSame('Teks berjalan', trim($xpath->query('//header//h1')->item(0)?->textContent ?? ''));
        $this->assertSame(1, $xpath->query('//form[@action="' . site_url(self::ALAMAT . '/tampil') . '"]//input[@type="checkbox"][@name="tampil"][not(@checked)]')->length);
        $this->assertSame(1, $xpath->query('//form[@data-formulir-teks-berjalan]//input[@name="teks"]')->length);
        $this->assertSame(0, $xpath->query('//*[@data-pratinjau-teks-berjalan]')->length);

        // Kartu di Pengaturan dan tab navigasi.
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/pengaturan'));
        $this->assertSame(1, $xpath->query('//a[@data-kunci="teks-berjalan"][@href="' . site_url(self::ALAMAT) . '"]')->length);
    }

    public function testSakelarMenyalakanDanMematikan(): void
    {
        $this->assertBelumMasukDialihkan(self::ALAMAT . '/tampil', 'post');

        $this->assertBerhasilDialihkan(
            $this->kirimSebagaiAdmin(self::ALAMAT . '/tampil', ['tampil' => '1']),
            self::ALAMAT . '#sakelar-teks-berjalan',
            'Teks berjalan sekarang tampil di halaman publik. Belum ada teks yang tampil. Tambahkan teks di bawah supaya baris ini muncul.',
        );
        $this->assertTrue(TeksBerjalanModel::tampil());

        $this->assertBerhasilDialihkan(
            $this->kirimSebagaiAdmin(self::ALAMAT . '/tampil', []),
            self::ALAMAT . '#sakelar-teks-berjalan',
            'Teks berjalan disembunyikan dari halaman publik.',
        );
        $this->assertFalse(TeksBerjalanModel::tampil());
    }

    public function testTambahButirDiUrutanTerakhir(): void
    {
        $a = $this->tambahButir(['teks' => 'Lama', 'urutan' => 4]);

        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, ['teks' => "  Pertemuan   teknik\nSabtu  ", 'tautan' => ' /jadwal ']);
        $baris = $this->db->table('teks_berjalan')->where('id !=', $a)->get()->getRowArray();
        $this->assertIsArray($baris);
        $this->assertBerhasilDialihkan(
            $hasil,
            self::ALAMAT . '#butir-' . $baris['id'],
            'Teks ditambahkan di urutan terakhir. Teks berjalan belum tampil untuk umum sampai sakelarnya dinyalakan.',
        );
        $this->assertSame('Pertemuan teknik Sabtu', $baris['teks']);
        $this->assertSame('/jadwal', $baris['tautan']);
        $this->assertSame(5, (int) $baris['urutan']);
        $this->assertSame(1, (int) $baris['aktif']);

        // Tanpa tautan tersimpan NULL; pesan tanpa pengingat bila sakelar menyala.
        setting('TeksBerjalan.tampil', true);
        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, ['teks' => 'Tanpa tautan', 'tautan' => '']);
        $baris = $this->db->table('teks_berjalan')->where('teks', 'Tanpa tautan')->get()->getRowArray();
        $this->assertNull($baris['tautan']);
        $this->assertBerhasilDialihkan($hasil, self::ALAMAT . '#butir-' . $baris['id'], 'Teks ditambahkan di urutan terakhir.');

        // Pratinjau di halaman pengaturan memakai markah publik yang sama.
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin(self::ALAMAT));
        $this->assertSame(1, $xpath->query('//*[@data-pratinjau-teks-berjalan]//div[@data-teks-berjalan]')->length);
        $this->assertSame(3, $xpath->query('//ol/li[@data-butir-teks]')->length);
    }

    public function testIsianSalahDitolak(): void
    {
        $this->assertIsianSalahDitampilkanUlang($this->kirimSebagaiAdmin(self::ALAMAT, ['teks' => '   ', 'tautan' => '']), ['teks']);
        $this->assertIsianSalahDitampilkanUlang($this->kirimSebagaiAdmin(self::ALAMAT, ['teks' => str_repeat('a', 201)]), ['teks']);

        foreach (['javascript:alert(1)', '//situs-lain.example/a', 'www.contoh.example', '/../rahasia', 'https://user:sandi@contoh.example/', '/jadwal"><script>'] as $tautan) {
            $this->assertIsianSalahDitampilkanUlang($this->kirimSebagaiAdmin(self::ALAMAT, ['teks' => 'Teks', 'tautan' => $tautan]), ['tautan']);
        }

        $hasil = $this->kirimSebagaiAdmin(self::ALAMAT, ['teks' => 'Teks', 'tautan' => 'http://contoh.example']);
        $this->assertIsianSalahDitampilkanUlang($hasil, ['tautan']);
        $hasil->assertSee('Tautan harus diawali https:// (dengan huruf s)');

        $this->assertSame(0, $this->db->table('teks_berjalan')->countAllResults());
    }

    public function testBatasJumlahButir(): void
    {
        for ($i = 1; $i <= TeksBerjalanModel::BATAS; $i++) {
            $this->tambahButir(['teks' => 'Butir ' . $i, 'urutan' => $i]);
        }

        $this->assertGagalDialihkan(
            $this->kirimSebagaiAdmin(self::ALAMAT, ['teks' => 'Satu lagi']),
            self::ALAMAT,
            'Sudah ada ' . TeksBerjalanModel::BATAS . ' teks. Hapus teks yang tidak dipakai dulu, lalu tambahkan teks baru.',
        );
        $this->assertSame(TeksBerjalanModel::BATAS, $this->db->table('teks_berjalan')->countAllResults());
    }

    public function testUbahButir(): void
    {
        $id = $this->tambahButir(['teks' => 'Awal', 'tautan' => '/jadwal']);

        $hasil = $this->bukaSebagaiAdmin(self::ALAMAT . '/' . $id . '/ubah');
        $hasil->assertOK();
        $xpath = $this->xpathDari($hasil);
        $this->assertSame('Awal', $xpath->query('//input[@name="teks"]')->item(0)?->getAttribute('value'));
        $this->assertSame(1, $xpath->query('//input[@name="aktif"][@checked]')->length);

        $this->assertIsianSalahDitampilkanUlang($this->kirimSebagaiAdmin(self::ALAMAT . '/' . $id, ['teks' => '', 'aktif' => '1']), ['teks']);

        $this->assertBerhasilDialihkan(
            $this->kirimSebagaiAdmin(self::ALAMAT . '/' . $id, ['teks' => 'Baru', 'tautan' => '', 'aktif' => '']),
            self::ALAMAT . '#butir-' . $id,
        );
        $baris = $this->db->table('teks_berjalan')->where('id', $id)->get()->getRowArray();
        $this->assertSame('Baru', $baris['teks']);
        $this->assertNull($baris['tautan']);
        $this->assertSame(0, (int) $baris['aktif']);

        $this->assertGagalDialihkan($this->bukaSebagaiAdmin(self::ALAMAT . '/9999/ubah'), self::ALAMAT);
        $this->assertGagalDialihkan($this->kirimSebagaiAdmin(self::ALAMAT . '/9999', ['teks' => 'X']), self::ALAMAT);
    }

    public function testUrutkanSembunyikanDanHapus(): void
    {
        $a = $this->tambahButir(['teks' => 'A', 'urutan' => 1]);
        $b = $this->tambahButir(['teks' => 'B', 'urutan' => 2]);
        $c = $this->tambahButir(['teks' => 'C', 'urutan' => 3]);

        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin(self::ALAMAT . '/' . $c . '/naik'), self::ALAMAT . '#butir-' . $c, 'Urutan teks diubah.');
        $this->assertSame(['A', 'C', 'B'], $this->urutanTeks());
        $this->assertGagalDialihkan($this->kirimSebagaiAdmin(self::ALAMAT . '/' . $a . '/naik'), self::ALAMAT . '#butir-' . $a, 'Teks ini sudah paling atas.');
        $this->assertGagalDialihkan($this->kirimSebagaiAdmin(self::ALAMAT . '/' . $b . '/turun'), self::ALAMAT . '#butir-' . $b, 'Teks ini sudah paling bawah.');
        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin(self::ALAMAT . '/' . $a . '/turun'), self::ALAMAT . '#butir-' . $a);
        $this->assertSame(['C', 'A', 'B'], $this->urutanTeks());

        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin(self::ALAMAT . '/' . $b . '/aktif'), self::ALAMAT . '#butir-' . $b, 'Teks "B" disembunyikan.');
        $this->assertSame(['C', 'A'], array_column(model(TeksBerjalanModel::class)->publik(), 'teks'));
        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin(self::ALAMAT . '/' . $b . '/aktif'), self::ALAMAT . '#butir-' . $b, 'Teks "B" tampil lagi.');

        $this->assertBerhasilDialihkan($this->kirimSebagaiAdmin(self::ALAMAT . '/' . $a . '/hapus'), self::ALAMAT, 'Teks "A" sudah dihapus.');
        $this->assertSame(['C', 'B'], $this->urutanTeks());
        $this->assertGagalDialihkan($this->kirimSebagaiAdmin(self::ALAMAT . '/' . $a . '/hapus'), self::ALAMAT);
    }

    public function testTokenCsrfWajib(): void
    {
        $this->assertTokenCsrfWajib(self::ALAMAT, ['teks' => 'Teks']);
        $this->assertTokenCsrfWajib(self::ALAMAT . '/tampil', ['tampil' => '1']);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function tambahButir(array $data): int
    {
        $this->db->table('teks_berjalan')->insert($data + ['urutan' => 1, 'aktif' => 1]);

        return (int) $this->db->insertID();
    }

    /**
     * @return list<string>
     */
    private function urutanTeks(): array
    {
        return array_column(model(TeksBerjalanModel::class)->semua(), 'teks');
    }
}
