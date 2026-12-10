<?php

use App\Libraries\Hasil\BukuHasil;
use App\Libraries\Hasil\GabunganNomor;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\RekapUpp;
use App\Libraries\Panel\Analitik;
use App\Libraries\Panel\AnalitikSaringan;
use App\Libraries\Panel\RiwayatAdmin;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\TrilombaContoh;
use Tests\Support\UjiBasisData;

/**
 * Hasil gabungan dari nomor komponen (F17-01, K330): Trilomba yang tiap
 * komponennya dilombakan sebagai nomor sendiri digabung ke satu nomor
 * Trilomba, dan nomor komponen tidak memberi juara di klasemen.
 *
 * @internal
 */
final class GabunganNomorTest extends UjiBasisData
{
    use KirimFormulir;
    use PanelDataContoh;
    use TrilombaContoh;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPanel();
        $this->siapkanTrilomba();
    }

    protected function tearDown(): void
    {
        $this->bersihkanBerkasPanel();
        parent::tearDown();
    }

    public function testHanyaAdmin(): void
    {
        foreach (['komponen', 'gabungkan'] as $aksi) {
            $this->assertBelumMasukDialihkan('admin/hasil/nomor/' . $this->nomor['tri'] . '/' . $aksi, 'post');
        }

        $this->assertTokenCsrfWajib('admin/hasil/nomor/' . $this->nomor['tri'] . '/gabungkan');
    }

    public function testNomorSatuKomponenBukanGabunganDanTrilombaUtuhBukanKomponen(): void
    {
        // Trilomba utuh kedua bertabel sama: bukan calon komponen (F17-20).
        $kedua = $this->nomor['tri'] + 1000;
        $this->db->table('nomor_lomba')->insert(array_diff_key($this->db->table('nomor_lomba')->where('id', $this->nomor['tri'])->get()->getRowArray(), ['id' => true]) + ['id' => $kedua]);
        $this->db->table('nomor_lomba')->where('id', $kedua)->update(['nama' => 'Trilomba Cadangan']);

        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/nomor/' . $this->nomor['tri']));
        $calon = array_map(static fn (DOMElement $e): int => (int) $e->getAttribute('value'), iterator_to_array($xpath->query('//*[@id="gabungan"]//input[@name="komponen[]"]')));
        $this->assertSame([$this->nomor['60'], $this->nomor['lj'], $this->nomor['tp']], $calon);

        // Halaman nomor komponen (satu komponen) tanpa kotak Hasil gabungan, juga sebelum dipilih.
        $this->assertSame(0, $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/nomor/' . $this->nomor['lj']))->query('//*[@id="gabungan"]//input[@name="komponen[]"]')->length);
        $this->assertFalse(GabunganNomor::bisaGabungan((new HasilLomba())->nomor($this->nomor['lj']), null));
        $this->assertTrue(GabunganNomor::bisaGabungan((new HasilLomba())->nomor($this->nomor['tri']), null));
        $this->assertGagalDialihkan($this->kirimSebagaiAdmin('admin/hasil/nomor/' . $this->nomor['lj'] . '/komponen', ['komponen' => [(string) $this->nomor['60']]]), 'admin/hasil/nomor/' . $this->nomor['lj'] . '#gabungan');
    }

    public function testPilihKomponenGabungkanDanUlangi(): void
    {
        $tri = $this->nomor['tri'];

        // Calon: Trilomba putra KU 12 bertabel skor sama; putri dan nomor gabungan sendiri tidak.
        $xpath = $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/nomor/' . $tri));
        $calon = array_map(static fn (DOMElement $e): int => (int) $e->getAttribute('value'), iterator_to_array($xpath->query('//*[@id="gabungan"]//input[@name="komponen[]"]')));
        $this->assertSame([$this->nomor['60'], $this->nomor['lj'], $this->nomor['tp']], $calon);

        $simpan = $this->kirimSebagaiAdmin('admin/hasil/nomor/' . $tri . '/komponen', ['komponen' => [(string) $this->nomor['60'], (string) $this->nomor['lj'], (string) $this->nomor['tp']]]);
        $this->assertJendelaDialihkan($simpan, 'admin/hasil/nomor/' . $tri . '#gabungan', 'Komponen tersimpan');
        $this->assertSame([$tri, $tri, $tri], array_map('intval', array_column($this->db->table('nomor_lomba')->select('gabung_ke')->whereIn('id', [$this->nomor['60'], $this->nomor['lj'], $this->nomor['tp']])->get()->getResultArray(), 'gabung_ke')));
        $this->assertSame(1, $this->db->table('riwayat_admin')->where('tindakan', RiwayatAdmin::GABUNG_HASIL)->countAllResults());

        // Halaman nomor komponen menunjuk nomor gabungannya.
        $this->assertSame(1, $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/nomor/' . $this->nomor['lj']))->query('//*[@data-komponen-dari="' . $tri . '"]')->length);

        // Belum ada Final komponen: ditolak.
        $this->assertGagalDialihkan($this->kirimSebagaiAdmin('admin/hasil/nomor/' . $tri . '/gabungkan'), 'admin/hasil/nomor/' . $tri . '#gabungan', 'Trilomba - 60 m putra belum punya babak Final. Gabungkan setelah semua komponen punya hasil Final.');

        $this->isiKomponen([
            '60' => ['A' => ['9,00', ''], 'B' => ['10,00', ''], 'C' => ['', 'DNS']],
            'lj' => ['A' => ['3,50', ''], 'B' => ['3,00', ''], 'C' => ['', 'DNS']],
            'tp' => ['A' => ['6,00', ''], 'B' => ['', 'DNS'], 'C' => ['', 'DNS']],
        ]);

        $gabung = $this->kirimSebagaiAdmin('admin/hasil/nomor/' . $tri . '/gabungkan');
        $final  = (int) $this->db->table('babak')->where('nomor_lomba_id', $tri)->where('final', 1)->get()->getRow()->id;
        $this->assertJendelaDialihkan($gabung, 'admin/hasil/babak/' . $final, 'Hasil digabung', []);

        // 600 + 500 + 400; B tanpa Tolak Peluru = 0 poin; C tanpa prestasi = DNS. Peringkat belum diisi.
        $hasil = $this->hasilTri();
        $this->assertSame(['prestasi' => 1500, 'keterangan' => null, 'peringkat' => null], $hasil['A']);
        $this->assertSame(['prestasi' => 800, 'keterangan' => null, 'peringkat' => null], $hasil['B']);
        $this->assertSame(['prestasi' => null, 'keterangan' => 'DNS', 'peringkat' => null], $hasil['C']);
        $this->assertSame(0, $this->db->table('atlet_nomor')->where('nomor_lomba_id', $tri)->countAllResults(), 'Atlet tidak didaftarkan ke nomor gabungan.');

        // Peringkat isian admin tetap setelah komponen diubah dan digabung ulang.
        $lomba = new HasilLomba();
        $id    = array_column($this->db->table('hasil')->select('id, atlet_id')->where('babak_id', $final)->get()->getResultArray(), 'id', 'atlet_id');
        $this->assertSame([], $lomba->simpanHasil($final, [$id[$this->atlet['A']] => ['peringkat' => '1'], $id[$this->atlet['B']] => ['peringkat' => '2']]));
        $this->isiKomponen(['tp' => ['A' => ['6,00', ''], 'B' => ['5,00', ''], 'C' => ['', 'DNS']]]);
        $this->assertSame(['babak_id' => $final, 'atlet' => 3, 'belum' => []], (new GabunganNomor())->gabungkan($lomba->nomor($tri)));
        $hasil = $this->hasilTri();
        $this->assertSame(['prestasi' => 1100, 'keterangan' => null, 'peringkat' => 2], $hasil['B']);
        $this->assertSame(1, $hasil['A']['peringkat']);
        $this->assertSame(3, $this->db->table('hasil')->where('babak_id', $final)->countAllResults(), 'Peserta tidak berlipat saat digabung ulang.');
    }

    public function testTrilombaHanyaFinalDanJadwalIkutKomponenTerakhir(): void
    {
        $tri   = $this->nomor['tri'];
        $lomba = new HasilLomba();
        $this->kirimSebagaiAdmin('admin/hasil/nomor/' . $tri . '/komponen', ['komponen' => [(string) $this->nomor['60'], (string) $this->nomor['lj'], (string) $this->nomor['tp']]]);

        // Trilomba utuh hanya Final (F17-21, K346): Penyisihan ditolak, pilihan jenis babak hanya Final.
        $this->assertTrue(HasilLomba::hanyaFinal($lomba->nomor($tri)));
        $this->assertFalse(HasilLomba::hanyaFinal($lomba->nomor($this->nomor['lj'])));
        $this->assertArrayHasKey('final', $lomba->tambahBabak($tri, 'Penyisihan', false, 'kosong')['galat'] ?? []);
        $x = $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/nomor/' . $tri));
        $this->assertSame(['Final'], array_map(static fn (DOMElement $e): string => $e->getAttribute('value'), iterator_to_array($x->query('//form[contains(@action, "/babak")]//select[@name="nama"]/option'))));

        $this->isiKomponen([
            '60' => ['A' => ['9,00', ''], 'B' => ['10,00', '']],
            'lj' => ['A' => ['3,50', ''], 'B' => ['3,00', '']],
            'tp' => ['A' => ['6,00', ''], 'B' => ['5,00', '']],
        ]);
        $final = (new GabunganNomor())->gabungkan($lomba->nomor($tri))['babak_id'];
        $this->assertArrayHasKey('final', $lomba->ubahBabak($final, 'Semi final', false));
        $this->assertSame(1, $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/nomor/' . $tri))->query('//*[@data-hanya-final]')->length);

        // Jadwal: komponen terakhir Kamis 10.00; Trilomba tidak punya jadwal sendiri.
        $this->db->table('babak')->where('nomor_lomba_id', $this->nomor['60'])->update(['tanggal' => '2026-12-10', 'jam_mulai' => '08:00:00']);
        $this->db->table('babak')->where('nomor_lomba_id', $this->nomor['tp'])->update(['tanggal' => '2026-12-10', 'jam_mulai' => '10:00:00']);
        $this->db->table('babak')->where('nomor_lomba_id', $this->nomor['lj'])->update(['tanggal' => '2026-12-10', 'jam_mulai' => '09:00:00']);
        $jadwal = new JadwalPertandingan();
        $this->assertNotContains($final, array_column($jadwal->semua(), 'id'), 'Tidak tampil di Jadwal.');
        $ikut = array_column($jadwal->semua(true), null, 'id')[$final];
        $this->assertSame(['2026-12-10', '10:00', true], [$ikut['tanggal'], $ikut['jam'], $ikut['ikut_komponen']]);
        $urut = array_column($jadwal->semua(true), 'id');
        $tp   = (int) $this->db->table('babak')->where('nomor_lomba_id', $this->nomor['tp'])->get()->getRow()->id;
        $this->assertSame(array_search($tp, $urut, true) + 1, array_search($final, $urut, true), 'Tepat sesudah komponen terakhir.');
        $this->assertContains($final, array_column($jadwal->perHari(true)['2026-12-10'], 'id'));

        $halaman = $this->bukaSebagaiAdmin('admin/hasil/babak/' . $final);
        $this->assertSame(1, $this->xpathDari($halaman)->query('//*[@data-jadwal-komponen]')->length);
        $this->assertSame(0, $this->xpathDari($halaman)->query('//form[contains(@action, "/jadwal")]')->length);
        $this->bukaSebagaiAdmin('admin/jadwal-pertandingan')->assertDontSee('babak belum punya hari');

        // Buku Hasil per hari memuat Trilomba setelah terbit.
        $this->kirimSebagaiAdmin('admin/hasil/nomor/' . $tri . '/terbitkan');
        $this->assertContains('nomor-' . $tri, array_column((new BukuHasil())->data('2026-12-10')['event'], 'kunci'));
    }

    public function testKomponenTidakMasukKlasemen(): void
    {
        $lomba = new HasilLomba();
        $this->assertNull((new GabunganNomor())->simpanKomponen($lomba->nomor($this->nomor['tri']), [$this->nomor['60'], $this->nomor['lj'], $this->nomor['tp']]));
        $this->isiKomponen([
            '60' => ['A' => ['9,00', ''], 'B' => ['10,00', ''], 'C' => ['', 'DNS']],
            'lj' => ['A' => ['3,50', ''], 'B' => ['3,00', ''], 'C' => ['', 'DNS']],
            'tp' => ['A' => ['6,00', ''], 'B' => ['5,00', ''], 'C' => ['', 'DNS']],
        ], true);
        $hasil = (new GabunganNomor())->gabungkan($lomba->nomor($this->nomor['tri']));
        $id    = array_column($this->db->table('hasil')->select('id, atlet_id')->where('babak_id', $hasil['babak_id'])->get()->getResultArray(), 'id', 'atlet_id');
        $lomba->simpanHasil($hasil['babak_id'], [$id[$this->atlet['A']] => ['peringkat' => '1'], $id[$this->atlet['B']] => ['peringkat' => '2']]);

        // Juara hanya dari nomor gabungan, meski komponen punya peringkat 1–2.
        $this->assertSame([$this->nomor['tri']], array_values(array_unique(array_column($lomba->juara(), 'nomor_id'))));

        // Tabel medali Buku Hasil dan analitik juga hanya menghitung nomor gabungan: 1 emas, 1 perak.
        $medali = array_merge(...array_column((new BukuHasil())->data(null, null, true)['medali'], 'baris'));
        $this->assertSame([1, 1, 0], [array_sum(array_column($medali, 'emas')), array_sum(array_column($medali, 'perak')), array_sum(array_column($medali, 'perunggu'))]);
        $analitik = (new Analitik(db_connect(), false))->data('hasil', new AnalitikSaringan())['tabel']['medali_sekolah']['baris'];
        $this->assertSame([1, 1, 0], [array_sum(array_column($analitik, 'emas')), array_sum(array_column($analitik, 'perak')), array_sum(array_column($analitik, 'perunggu'))]);

        // Komponen dilepas: kembali dihitung.
        $this->assertNull((new GabunganNomor())->simpanKomponen($lomba->nomor($this->nomor['tri']), [$this->nomor['60'], $this->nomor['lj']]));
        $this->assertContains($this->nomor['tp'], array_column($lomba->juara(), 'nomor_id'));
    }

    public function testKomponenTidakTampilDiHasilPublik(): void
    {
        $lomba = new HasilLomba();
        $tri   = $this->nomor['tri'];
        $this->assertNull((new GabunganNomor())->simpanKomponen($lomba->nomor($tri), [$this->nomor['60'], $this->nomor['lj'], $this->nomor['tp']]));
        $this->isiKomponen([
            '60' => ['A' => ['9,00', ''], 'B' => ['10,00', '']],
            'lj' => ['A' => ['3,50', ''], 'B' => ['3,00', '']],
            'tp' => ['A' => ['6,00', ''], 'B' => ['5,00', '']],
        ], true);
        $final = (new GabunganNomor())->gabungkan($lomba->nomor($tri))['babak_id'];

        foreach (['A' => 1, 'B' => 2] as $a => $peringkat) {
            $this->db->table('hasil')->where('babak_id', $final)->where('atlet_id', $this->atlet[$a])->update(['peringkat' => $peringkat]);
        }

        $this->db->table('babak')->whereIn('nomor_lomba_id', [$this->nomor['60'], $this->nomor['lj'], $this->nomor['tp']])->update(['tanggal' => '2026-12-10', 'jam_mulai' => '09:00:00']);
        $komponen = [$this->nomor['60'], $this->nomor['lj'], $this->nomor['tp']];

        foreach ($komponen as $k) {
            $lomba->terbitkan($k, true);
        }

        $this->assertSame([$this->nomor['60'] => true, $this->nomor['lj'] => true, $this->nomor['tp'] => true], $lomba->idKomponen());
        $this->assertSame($tri, $lomba->gabunganDari($this->nomor['lj']));
        $this->assertNull($lomba->gabunganDari($tri));

        // Komponen terbit, Trilomba belum: tidak ada kartu, halaman komponen tidak ditemukan, Jadwal menulis Hasil menyusul.
        $hasil = $this->xpathDari($this->get('hasil'));

        foreach ($komponen as $k) {
            $this->assertSame(0, $hasil->query('//*[@data-hasil-nomor="' . $k . '"] | //*[@data-terbaru="' . $k . '"]')->length);
        }

        $this->assertTidakDitemukan('hasil/' . $this->nomor['lj']);
        $this->assertTidakDitemukan('hasil/' . $this->nomor['lj'] . '/pdf');
        setting('HalamanDepan.tampil_jadwal', true);
        $jadwal = $this->xpathDari($this->get('jadwal/kamis-10-des'));
        $this->assertSame(0, $jadwal->query('//a[@data-tautan-hasil]')->length);
        $this->assertGreaterThan(0, $jadwal->query('//*[@data-sel-hasil][contains(., "Hasil menyusul")]')->length);

        // Trilomba terbit: komponen dialihkan ke Trilomba, Jadwal menaut ke sana, kartu hanya Trilomba.
        $lomba->terbitkan($tri, true);
        $this->assertSame(site_url('hasil/' . $tri), $this->get('hasil/' . $this->nomor['lj'])->response()->getHeaderLine('Location'));
        $this->assertSame(site_url('hasil/' . $tri . '/pdf') . '?kertas=f4', $this->get('hasil/' . $this->nomor['60'] . '/pdf?kertas=f4')->response()->getHeaderLine('Location'));
        $hasil = $this->xpathDari($this->get('hasil'));
        $this->assertSame(1, $hasil->query('//section[@data-kelompok-hasil="juara"]//li[@data-hasil-nomor="' . $tri . '"]')->length);
        $this->assertSame(0, $hasil->query('//*[@data-hasil-nomor="' . $this->nomor['lj'] . '"]')->length);
        $tautan = array_unique(array_map(static fn (DOMElement $a): string => $a->getAttribute('href'), iterator_to_array($this->xpathDari($this->get('jadwal/kamis-10-des'))->query('//a[@data-tautan-hasil]'))));
        $this->assertSame([site_url('hasil/' . $tri)], array_values($tautan));

        // Hasil Lengkap dan Buku Hasil publik tanpa komponen, Event bernomor rapat; Buku Hasil panel tetap lengkap.
        $lengkap = $this->xpathDari($this->get('hasil/lengkap/kamis-10-des'));
        $this->assertSame([$tri], array_map(static fn (DOMElement $e): int => (int) $e->getAttribute('data-event-lengkap'), iterator_to_array($lengkap->query('//li[@data-event-lengkap]'))));
        $this->assertSame(1, $lengkap->query('//*[@data-daftar-isi]//li[@data-isi-event]')->length);
        $publik = (new BukuHasil())->data(null, null, false, true)['event'];
        $panel  = (new BukuHasil())->data()['event'];
        $this->assertSame(['nomor-' . $tri], array_column($publik, 'kunci'));
        $this->assertContains('nomor-' . $this->nomor['lj'], array_column($panel, 'kunci'));
        $this->assertLessThan(array_column($panel, 'no', 'kunci')['nomor-' . $tri], $publik[0]['no']);
        $this->assertNotContains('nomor-' . $this->nomor['lj'], array_column(App\Libraries\Hasil\LembarResmi::terbit($publik), 'kunci'));

        // Halaman depan: Baru diterbitkan tanpa komponen.
        $this->assertSame([$tri], array_column((new App\Libraries\IsiHalamanDepan())->hasilTerbaru()['nomor'], 'id'));
    }

    public function testPilihanDitolak(): void
    {
        $tri = $this->nomor['tri'];

        // Nomor putri bukan calon.
        $this->assertGagalDialihkan($this->kirimSebagaiAdmin('admin/hasil/nomor/' . $tri . '/komponen', ['komponen' => [(string) $this->nomor['putri']]]), 'admin/hasil/nomor/' . $tri . '#gabungan', 'Ada nomor yang tidak bisa dipilih sebagai komponen. Muat ulang halaman, lalu pilih lagi.');

        // Komponen yang sama di dua nomor.
        $this->db->table('nomor_lomba')->where('id', $this->nomor['tp'])->update(['komponen_skor' => 'lompat-jauh']);
        $this->assertGagalDialihkan($this->kirimSebagaiAdmin('admin/hasil/nomor/' . $tri . '/komponen', ['komponen' => [(string) $this->nomor['lj'], (string) $this->nomor['tp']]]), 'admin/hasil/nomor/' . $tri . '#gabungan', 'Komponen Lompat Jauh dipakai dua nomor: Trilomba - Lompat Jauh putra dan Trilomba - Tolak Peluru putra. Pilih salah satu.');
        $this->assertSame(0, $this->db->table('nomor_lomba')->where('gabung_ke', $tri)->countAllResults());

        // Nomor komponen tidak bisa menjadi nomor gabungan.
        $this->db->table('nomor_lomba')->where('id', $this->nomor['60'])->update(['gabung_ke' => $tri]);
        $this->assertGagalDialihkan($this->kirimSebagaiAdmin('admin/hasil/nomor/' . $this->nomor['60'] . '/gabungkan'), 'admin/hasil/nomor/' . $this->nomor['60'] . '#gabungan', 'Nomor ini tidak bisa menjadi nomor gabungan.');
    }

    public function testRekapUppMemakaiNomorGabunganDanTidakDilombakan(): void
    {
        $lomba = new HasilLomba();
        $tri   = $this->nomor['tri'];
        $this->assertNull((new GabunganNomor())->simpanKomponen($lomba->nomor($tri), [$this->nomor['60'], $this->nomor['lj'], $this->nomor['tp']]));
        $this->isiKomponen([
            '60' => ['A' => ['9,00', ''], 'B' => ['10,00', ''], 'C' => ['', 'DNS']],
            'lj' => ['A' => ['3,50', ''], 'B' => ['3,00', ''], 'C' => ['', 'DNS']],
            'tp' => ['A' => ['6,00', ''], 'B' => ['5,00', ''], 'C' => ['', 'DNS']],
        ], true);
        $final = (new GabunganNomor())->gabungkan($lomba->nomor($tri))['babak_id'];
        $id    = array_column($this->db->table('hasil')->select('id, atlet_id')->where('babak_id', $final)->get()->getResultArray(), 'id', 'atlet_id');
        $lomba->simpanHasil($final, [$id[$this->atlet['A']] => ['peringkat' => '1'], $id[$this->atlet['B']] => ['peringkat' => '2']]);

        // UPP berisi tiga nomor komponen dan Trilomba putri: komponen diganti satu nomor gabungan.
        $sekarang = date('Y-m-d H:i:s');
        $this->db->table('butir_jadwal')->insert(['jenis' => 'upp', 'tanggal' => '2026-12-12', 'jam' => '15:00:00', 'nomor' => json_encode([$this->nomor['60'], $this->nomor['lj'], $this->nomor['tp'], $this->nomor['putri']]), 'teks' => '', 'dibuat_pada' => $sekarang, 'diubah_pada' => $sekarang]);
        $upp   = (int) $this->db->insertID();
        $rekap = (new RekapUpp())->rekap($upp);
        $this->assertSame([$tri, $this->nomor['putri']], array_column($rekap['nomor'], 'nomor_id'));
        $this->assertSame(['Trilomba - 60 m', 'Trilomba - Lompat Jauh', 'Trilomba - Tolak Peluru'], $rekap['nomor'][0]['dari_komponen']);
        $this->assertSame([], $rekap['nomor'][1]['dari_komponen']);
        $this->assertSame([['Atlet Tri A', 1], ['Atlet Tri B', 2]], array_map(static fn (array $j): array => [$j['nama'], $j['peringkat']], $rekap['nomor'][0]['juara']));
        $halaman = $this->xpathDari($this->bukaSebagaiAdmin('admin/rekap-upp'));
        $this->assertSame(1, $halaman->query('//*[@data-dari-komponen][contains(., "Trilomba - Tolak Peluru")]')->length);

        // Nomor gabungan bertanda Tidak dilombakan: tanpa juara, alasan ditulis, dan admin diperingatkan.
        $this->db->table('nomor_lomba')->where('id', $tri)->update(['tidak_dilombakan' => 1, 'alasan_tidak_dilombakan' => 'Gabungan']);
        $tanpa = (new RekapUpp())->rekap($upp)['nomor'][0];
        $this->assertSame([false, true, []], [$tanpa['dilombakan'], $tanpa['lengkap'], $tanpa['juara']]);
        $this->assertStringContainsString('Gabungan', (string) $tanpa['keterangan']);
        $this->assertSame(1, $this->xpathDari($this->bukaSebagaiAdmin('admin/rekap-upp'))->query('//*[@data-tidak-dilombakan][contains(., "Gabungan")]')->length);
        $this->assertSame(1, $this->xpathDari($this->bukaSebagaiAdmin('admin/hasil/nomor/' . $tri))->query('//*[@data-gabungan-tidak-dilombakan]//a[contains(@href, "admin/pengaturan/nomor-lomba/' . $tri . '/ubah")]')->length);
        $this->assertStringContainsString('Ini nomor gabungan', (string) $this->bukaSebagaiAdmin('admin/pengaturan/nomor-lomba/' . $tri . '/ubah')->getBody());
        $this->assertStringNotContainsString('Ini nomor gabungan', (string) $this->bukaSebagaiAdmin('admin/pengaturan/nomor-lomba/' . $this->nomor['putri'] . '/ubah')->getBody());
    }

    private function assertTidakDitemukan(string $alamat): void
    {
        try {
            $this->get($alamat);
            $this->fail('Seharusnya tidak ditemukan: ' . $alamat);
        } catch (CodeIgniter\Exceptions\PageNotFoundException) {
            $this->addToAssertionCount(1);
        }
    }

    /**
     * @return array<string, array{prestasi: int|null, keterangan: string|null, peringkat: int|null}>
     */
    private function hasilTri(): array
    {
        $final = (int) $this->db->table('babak')->where('nomor_lomba_id', $this->nomor['tri'])->where('final', 1)->get()->getRow()->id;
        $nama  = array_flip($this->atlet);
        $hasil = [];

        foreach ($this->db->table('hasil')->where('babak_id', $final)->get()->getResultArray() as $h) {
            $hasil[$nama[(int) $h['atlet_id']]] = [
                'prestasi'   => $h['prestasi'] === null ? null : (int) $h['prestasi'],
                'keterangan' => $h['keterangan'],
                'peringkat'  => $h['peringkat'] === null ? null : (int) $h['peringkat'],
            ];
        }

        ksort($hasil);

        return $hasil;
    }
}
