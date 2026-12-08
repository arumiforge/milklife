<?php

use App\Libraries\Panel\Analitik;
use App\Libraries\Panel\AnalitikSaringan;
use App\Libraries\Panel\RingkasanDasbor;
use App\Libraries\Panel\TahapBerikutnya;
use App\Libraries\Pengunjung;
use CodeIgniter\I18n\Time;
use Tests\Support\KirimFormulir;
use Tests\Support\PanelDataContoh;
use Tests\Support\UjiBasisData;

/**
 * Angka tambahan dasbor (K102, `RingkasanDasbor`); grafiknya kini di Analitik (F13-13).
 *
 * @internal
 */
final class RingkasanDasborTest extends UjiBasisData
{
    use KirimFormulir;
    use PanelDataContoh;

    protected function tearDown(): void
    {
        $this->bersihkanBerkasPanel();

        parent::tearDown();
    }

    public function testBasisDataKosong(): void
    {
        $r = new RingkasanDasbor($this->db, '2026-11-15');

        $angka = $r->angka();
        $this->assertSame(0, $angka['pendaftaran_lunas']);
        $this->assertSame(0, $angka['perlu_diperiksa']);
        $this->assertSame(0.0, $angka['rata_atlet']);
        $this->assertSame(0, $angka['pengunjung_hari_ini']);

    }

    public function testAngkaDasborDanGrafikDiAnalitik(): void
    {
        // Menunggu dengan bukti bayar, hari ini pukul 09: 1 putra + 1 putri, Kudus, SD.
        $a = $this->buatPendaftaranPanel(['dibuat_pada' => '2026-11-15 09:15:00']);
        $this->db->table('bukti_bayar')->insert(['pendaftaran_id' => $a['id'], 'berkas' => 'karangan.jpg', 'ukuran' => 1000, 'waktu_unggah' => '2026-11-15 09:20:00']);

        // Lunas kemarin pukul 20, Jepara, SMP, satu putri bernomor dada.
        $this->buatPendaftaranPanel([
            'sekolah'     => ['nama' => 'SMP KARANGAN JAYA', 'npsn' => '99999913', 'jenjang' => 'B', 'kabupaten' => 'Jepara'],
            'status'      => 'lunas',
            'atlet'       => [$this->atletPanel(['ku' => 'ku15', 'jenis_kelamin' => 'P', 'tanggal_lahir' => '2012-05-01', 'nomor' => ['lari80putri'], 'nomor_dada' => '4001'])],
            'dibuat_pada' => '2026-11-14 20:05:00',
        ]);

        // Menunggu tanpa bukti, di luar rentang tren.
        $this->buatPendaftaranPanel(['sekolah' => ['npsn' => '99999914', 'nama' => 'SD KARANGAN LAMA'], 'dibuat_pada' => '2026-09-01 10:00:00']);

        (new Pengunjung($this->db, 'uji'))->catat('10.0.0.1', 'Mozilla/5.0', '/', Time::parse('2026-11-15 08:00:00', 'Asia/Jakarta'));

        $r     = new RingkasanDasbor($this->db, '2026-11-15');
        $angka = $r->angka();

        $this->assertSame(1, $angka['pendaftaran_lunas']);
        $this->assertSame(2, $angka['pendaftaran_menunggu']);
        $this->assertSame(1, $angka['perlu_diperiksa']);
        $this->assertSame(2, $angka['atlet_putra']);
        $this->assertSame(3, $angka['atlet_putri']);
        $this->assertSame(1, $angka['nomor_dada']);
        $this->assertSame(2, $angka['kabupaten']);
        $this->assertSame(1, $angka['pendaftaran_hari_ini']);
        $this->assertSame(2, $angka['atlet_hari_ini']);
        $this->assertSame(1.7, $angka['rata_atlet']);
        $this->assertSame(1, $angka['pengunjung_hari_ini']);
        $this->assertSame(1, $angka['kunjungan_hari_ini']);

        // Grafik dasbor lama pindah ke Analitik (F13-13): angka yang sama dari data yang sama.
        $g = (new Analitik($this->db, false, '2026-11-15'))->data('pendaftaran', new AnalitikSaringan());

        $perHari = array_column($g['tabel']['per_hari']['baris'], 'pendaftaran', 'tanggal');
        $this->assertSame([1, 1, 1], [$perHari[tanggal_id('2026-09-01')], $perHari[tanggal_id('2026-11-14')], $perHari[tanggal_id('2026-11-15')]]);
        $this->assertSame(3, array_sum($perHari), 'Analitik memuat semua hari, bukan hanya 30 hari terakhir.');
        $this->assertSame(2, end($g['tabel']['per_hari']['baris'])['atlet']);
        $this->assertSame(3, end($g['tabel']['per_hari']['baris'])['pendaftaran_total']);

        $this->assertSame([1, 2], array_column($g['tabel']['status']['baris'], 'pendaftaran'));

        $kab = array_column($g['tabel']['per_kabupaten']['baris'], null, 'kabupaten');
        $this->assertSame([2, 2], [$kab['Kudus']['putra'], $kab['Kudus']['putri']]);
        $this->assertSame([0, 1], [$kab['Jepara']['putra'], $kab['Jepara']['putri']]);

        $this->assertSame([4, 1, 0], array_column($g['tabel']['per_jenjang']['baris'], 'atlet'));
        $this->assertSame([2, 1, 0], array_column($g['tabel']['per_jenjang']['baris'], 'pendaftaran'));

        $jam = $g['grafik']['jam']['seri'][0]['data'];
        $this->assertSame([1, 1, 1], [$jam[9], $jam[20], $jam[10]]);

        // Nomor dengan entri terbanyak: Lari 60 m putra (2 peserta).
        $nomor = $g['tabel']['per_nomor']['baris'];
        usort($nomor, static fn (array $a, array $b): int => $b['entri'] <=> $a['entri']);
        $this->assertStringContainsString('Lari 60 m putra', $nomor[0]['nama']);
        $this->assertSame(2, $nomor[0]['entri']);

        $this->assertSame(1, end($g['tabel']['pengunjung']['baris'])['unik']);
    }

    public function testPersiapanLomba(): void
    {
        $kosong = (new RingkasanDasbor($this->db, '2026-11-15'))->persiapan();
        $this->assertSame(0, $kosong['atlet_lunas']);
        $this->assertSame(0, $kosong['babak']);

        // Menunggu: 1 putra + 1 putri, tiga entri nomor. Lunas: satu putri bernomor dada, satu nomor.
        $this->buatPendaftaranPanel();
        $this->buatPendaftaranPanel([
            'sekolah' => ['nama' => 'SMP KARANGAN JAYA', 'npsn' => '99999913', 'jenjang' => 'B', 'kabupaten' => 'Jepara'],
            'status'  => 'lunas',
            'atlet'   => [$this->atletPanel(['ku' => 'ku15', 'jenis_kelamin' => 'P', 'tanggal_lahir' => '2012-05-01', 'nomor' => ['lari80putri'], 'nomor_dada' => '4001'])],
        ]);

        $p = (new RingkasanDasbor($this->db, '2026-11-15'))->persiapan();
        $this->assertSame([1, 1, 1], [$p['sekolah_lunas'], $p['atlet_lunas'], $p['bib_lunas']]);
        $this->assertSame([4, 1], [$p['entri'], $p['entri_lunas']]);
        $this->assertSame(2, $p['ofisial']);
        $this->assertSame(1, $p['ofisial_lunas']);
        $this->assertGreaterThanOrEqual(2, $p['nomor_berpeserta']);
        $this->assertSame(0, $p['hasil_terbit']);
        $this->assertSame(0, $p['atlet_ditolak']);
    }

    public function testTahapBerikutnyaMembacaAgendaDanTanggalLomba(): void
    {
        setting('Acara.tanggal_mulai', '2026-12-07');
        setting('Acara.tanggal_selesai', '2026-12-08');
        $agenda = [
            ['judul' => 'Technical Meeting', 'waktu' => '2026-12-05 09:00:00', 'tempat' => 'Aula Karangan'],
            ['judul' => 'Pengambilan BIB', 'waktu' => '2026-12-06 00:00:00', 'tempat' => ''],
        ];
        $persiapan = ['atlet_lunas' => 5, 'bib_lunas' => 5, 'babak' => 4, 'babak_dikunci' => 1, 'nomor_dilombakan' => 10, 'hasil_terbit' => 0];

        // Isi awal (F16-07, K323): tanggal dan keterangan dari Agenda dan Data acara.
        $tahap   = new TahapBerikutnya($agenda, '2026-12-04');
        $isi     = $tahap->isiAwal();
        $langkah = array_column($tahap->langkah($isi, $persiapan, 2), null, 'kunci');

        $this->assertSame(['bukti', 'bib', 'teknik', 'daftar_ulang', 'seri', 'juri', 'hasil', 'klasemen'], array_keys($langkah));
        $this->assertSame(['2 bukti bayar baru belum diperiksa.', false], [$langkah['bukti']['keadaan_data'], $langkah['bukti']['selesai']]);
        $this->assertSame(['5 dari 5 atlet Lunas sudah punya BIB.', true], [$langkah['bib']['keadaan_data'], $langkah['bib']['selesai']]);
        $this->assertSame([tanggal_id('2026-12-05'), 'Besok', 'Pukul 09.00, Aula Karangan.'], [$langkah['teknik']['tanggal'], $langkah['teknik']['jarak'], $langkah['teknik']['keterangan']]);
        $this->assertSame([tanggal_id('2026-12-06'), '2 hari lagi', ''], [$langkah['daftar_ulang']['tanggal'], $langkah['daftar_ulang']['jarak'], $langkah['daftar_ulang']['keterangan']]);
        $this->assertSame('1 dari 4 babak sudah dikunci.', $langkah['seri']['keadaan_data']);
        $this->assertSame([tanggal_id('2026-12-08'), '4 hari lagi'], [$langkah['hasil']['tanggal'], $langkah['hasil']['jarak']]);
        $this->assertSame('0 dari 10 nomor lomba sudah terbit.', $langkah['hasil']['keadaan_data']);

        // Tanggal lewat: langkah Otomatis tercoret.
        $nanti = array_column((new TahapBerikutnya($agenda, '2026-12-06'))->langkah($isi, $persiapan, 0), null, 'kunci');
        $this->assertTrue($nanti['teknik']['selesai']);
        $this->assertFalse($nanti['daftar_ulang']['selesai'], 'Hari ini belum lewat.');

        // Tanpa agenda dan data acara: langkah tetap ada tanpa tanggal.
        setting('Acara.tanggal_mulai', '');
        $tanpa = array_column((new TahapBerikutnya([], '2026-12-04'))->isiAwal(), null, 'pemicu');
        $this->assertNull($tanpa['teknik']['tanggal']);
        $this->assertNull($tanpa['hasil']['tanggal']);
        $this->assertSame('', $tanpa['teknik']['keterangan']);
    }
}
