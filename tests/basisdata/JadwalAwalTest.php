<?php

use App\Libraries\Hasil\ButirJadwal;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\ImporJadwal;
use App\Libraries\Hasil\JadwalBawaan;
use App\Libraries\Hasil\SesiLomba;
use CodeIgniter\Test\StreamFilterTrait;
use Tests\Support\UjiBasisData;
use Tests\Support\UnggahanSementara;

/**
 * `php spark jadwal:awal` (F13-04, K218–K221): jadwal Seri 2 dari
 * `data/jadwal/jadwal-seri-2.json` dipasang di basis data hasil
 * `php spark data:awal`, aman diulang, tidak mengubah babak yang dikunci,
 * dan melepas nomor acara yang dipakai babak lain.
 *
 * Jumlah yang diharapkan dihitung dari berkas JSON, bukan ditulis tetap.
 *
 * @internal
 */
final class JadwalAwalTest extends UjiBasisData
{
    use StreamFilterTrait;
    use UnggahanSementara;

    /**
     * @var array{hari: list<array<string, mixed>>}
     */
    private array $json = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->json = json_decode((string) file_get_contents(ROOTPATH . JadwalBawaan::BERKAS), true, 32, JSON_THROW_ON_ERROR);
        $this->assertSame(EXIT_SUCCESS, service('commands')->run('data:awal', []));
        $this->resetStreamFilterBuffer();
    }

    public function testMemasangJadwalBawaanDiDataAwal(): void
    {
        $this->assertTrue(JadwalBawaan::jadwalKosong($this->db));
        $this->assertSame(EXIT_SUCCESS, $this->jalankan());
        $keluaran = $this->getStreamFilterBuffer();

        $baris   = $this->barisJson();
        $jenis   = array_count_values(array_map(static fn (array $r): string => $r['jenis'] ?? (isset($r['komponen']) ? 'komponen' : 'babak'), $baris));
        $babak   = array_filter($baris, static fn (array $r): bool => ! isset($r['jenis']));
        $seri    = array_filter($babak, static fn (array $r): bool => (int) ($r['seri'] ?? 1) > 1);
        $acara   = array_values(array_unique(array_column(array_filter($babak, static fn (array $r): bool => (int) ($r['seri'] ?? 1) === 1), 'acara')));
        $jumlahB = count(array_unique(array_merge(...array_map(static fn (array $r): array => array_map(static fn (string $k): string => $r['ku'] . '|' . $r['nomor'] . '|' . $k . '|' . $r['babak'], $r['kategori']), $babak))));

        $this->assertStringContainsString('Jadwal bawaan: ' . count($babak) . ' baris berkode (' . $jenis['komponen'] . ' di antaranya komponen Trilomba), ' . $jenis['upp'] . ' UPP, ' . $jenis['ishoma'] . ' ISHOMA', $keluaran);
        $this->assertStringContainsString('Selesai. ' . $jumlahB . ' babak dibuat', $keluaran);
        $this->assertStringNotContainsString('Dilewati', $keluaran, 'Semua baris cocok dengan nomor lomba data awal.');

        // Babak: satu per nomor lomba, kategori, dan babak; semua berhari dan berjam.
        $this->assertSame($jumlahB, $this->db->table('babak')->where('tanggal IS NOT NULL', null, false)->where('jam_mulai IS NOT NULL', null, false)->countAllResults());

        // Nomor acara: tiap nomor di berkas dipakai babak atau komponen; nomor baris seri 2 tidak dipakai.
        $dipakai = array_merge(
            array_map('intval', array_column($this->db->table('babak')->select('nomor_acara')->where('nomor_acara IS NOT NULL', null, false)->get()->getResultArray(), 'nomor_acara')),
            array_map('intval', array_column($this->db->table('butir_jadwal')->select('nomor_acara')->where('nomor_acara IS NOT NULL', null, false)->get()->getResultArray(), 'nomor_acara')),
        );
        $this->assertEqualsCanonicalizing($acara, array_values(array_unique($dipakai)));

        foreach ($seri as $r) {
            $this->assertNotContains($r['acara'], $dipakai, 'Acara ' . $r['acara'] . ' dipasang sebagai seri ' . $r['seri'] . '.');
            $jamSeri = $this->db->table('babak')->select('jam_seri')->like('jam_seri', '"' . $r['seri'] . '":"' . $r['jam'] . '"')->get()->getResultArray();
            $this->assertCount(1, $jamSeri, 'Jam seri ' . $r['seri'] . ' tersimpan di babaknya.');
        }

        // Baris Pa/Pi: dua babak bernomor acara dan jam sama.
        foreach (array_filter($babak, static fn (array $r): bool => count($r['kategori']) === 2) as $r) {
            $papi = $this->db->table('babak')->where('nomor_acara', $r['acara'])->get()->getResultArray();
            $this->assertCount(2, $papi, 'Acara ' . $r['acara'] . ' untuk putra dan putri.');
            $this->assertSame([$r['jam'] . ':00', $r['jam'] . ':00'], array_column($papi, 'jam_mulai'));
        }

        // Komponen Trilomba: butir milik babak multi-lomba; babak ikut nomor komponen pertamanya.
        $komponen = array_values(array_filter((new ButirJadwal())->semua(), static fn (array $b): bool => $b['jenis'] === 'komponen'));
        $this->assertCount($jenis['komponen'], $komponen);

        foreach (array_unique(array_column($komponen, 'babak_id')) as $pemilik) {
            $milik = array_filter($komponen, static fn (array $k): bool => $k['babak_id'] === $pemilik);
            $this->assertSame(min(array_column($milik, 'nomor_acara')), (int) $this->db->table('babak')->select('nomor_acara')->where('id', $pemilik)->get()->getRow()->nomor_acara);
            $this->assertSame('multi', $this->db->table('babak b')->select('nl.jenis_hasil')->join('nomor_lomba nl', 'nl.id = b.nomor_lomba_id')->where('b.id', $pemilik)->get()->getRow()->jenis_hasil);
        }

        // UPP berisi nomor lomba atau teks; ISHOMA tanpa jam.
        $butir = (new ButirJadwal())->semua();
        $upp   = array_filter($butir, static fn (array $b): bool => $b['jenis'] === 'upp');
        $this->assertCount($jenis['upp'], $upp);
        $this->assertNotContains('', array_column($upp, 'isi'));
        $this->assertCount($jenis['ishoma'], array_filter($butir, static fn (array $b): bool => $b['jenis'] === 'ishoma' && $b['jam'] === null));

        // Sesi bernomor lintas hari: sesi pertama hari terakhir melanjutkan nomor hari sebelumnya.
        $sesi       = (new SesiLomba())->perHari();
        $hariAkhir  = end($this->json['hari']);
        $sebelumnya = array_sum(array_map(static fn (array $h): int => count($h['sesi']), array_slice($this->json['hari'], 0, -1)));
        $this->assertSame(array_sum(array_map(static fn (array $h): int => count($h['sesi']), $this->json['hari'])), count((new SesiLomba())->semua()));
        $this->assertSame($sebelumnya + 1, $sesi[$hariAkhir['tanggal']][0]['nomor']);
        $this->assertSame($hariAkhir['sesi'][0]['jam'], $sesi[$hariAkhir['tanggal']][0]['jam']);

        $this->assertFalse(JadwalBawaan::jadwalKosong($this->db));
    }

    public function testAmanDiulangDanBisaDibatalkan(): void
    {
        $this->assertSame(EXIT_SUCCESS, $this->jalankan());
        $sebelum = $this->isiJadwal();

        $rencana = (new JadwalBawaan())->rencana();
        $this->assertSame([0, 0, count($rencana['babak'])], [$rencana['babak_baru'], $rencana['babak_diubah'], $rencana['babak_sama']]);
        $this->assertSame([], $rencana['acara_dilepas']);

        $this->resetStreamFilterBuffer();
        $this->assertSame(EXIT_SUCCESS, $this->jalankan());
        $this->assertStringContainsString('Selesai. 0 babak dibuat, 0 babak diubah, 0 baris dilewati.', $this->getStreamFilterBuffer());
        $this->assertSame($sebelum, $this->isiJadwal(), 'Dijalankan lagi: jadwal sama.');
    }

    public function testBabakDikunciTidakDiubahDanNomorAcaraBentrokDilepas(): void
    {
        // Babak Penyisihan buatan admin yang memakai nomor acara pertama di berkas.
        $pertama = $this->barisJson()[0];
        $nomor   = (new ImporJadwal())->cocokkan($pertama['ku'], $pertama['nomor'], $pertama['kategori'][0])['nomor'];
        $this->assertNotNull($nomor);
        $lain = (new HasilLomba())->tambahBabak($nomor['id'], 'Penyisihan', false, 'kosong')['id'];
        $this->db->table('babak')->where('id', $lain)->update(['tanggal' => '2026-12-09', 'jam_mulai' => '06:00:00', 'nomor_acara' => $pertama['acara']]);

        $rencana = (new JadwalBawaan())->rencana();
        $this->assertStringStartsWith('Kode ' . $pertama['acara'] . ' ' . $pertama['nomor'], $rencana['acara_dilepas'][0]);

        $this->assertSame(EXIT_SUCCESS, $this->jalankan());
        $this->assertStringContainsString('Kode yang dilepas dari babak lain:', $this->getStreamFilterBuffer());
        $this->assertNull($this->db->table('babak')->select('nomor_acara')->where('id', $lain)->get()->getRow()->nomor_acara);
        $this->assertSame(count($pertama['kategori']), $this->db->table('babak')->where('nomor_acara', $pertama['acara'])->countAllResults());

        // Babak yang daftar serinya dikunci tidak diubah dan disebut.
        $dikunci = (int) $this->db->table('babak')->select('id')->where('nomor_acara', $pertama['acara'])->get()->getRow()->id;
        $this->db->table('babak')->where('id', $dikunci)->update(['jam_mulai' => '06:30:00', 'seri_dikunci_pada' => date('Y-m-d H:i:s')]);

        $this->resetStreamFilterBuffer();
        $this->assertSame(EXIT_SUCCESS, $this->jalankan());
        $keluaran = $this->getStreamFilterBuffer();
        $this->assertStringContainsString('Dilewati (tidak diubah):', $keluaran);
        $this->assertStringContainsString('daftar heat sudah dikunci, jadwalnya tidak diubah.', $keluaran);
        $this->assertSame('06:30:00', $this->db->table('babak')->select('jam_mulai')->where('id', $dikunci)->get()->getRow()->jam_mulai);
    }

    public function testRencanaTidakMengubahApaPun(): void
    {
        $rencana = (new JadwalBawaan())->rencana();
        $this->assertGreaterThan(0, $rencana['babak_baru']);
        $this->assertTrue(JadwalBawaan::jadwalKosong($this->db), 'Rencana tidak mengubah apa pun.');
    }

    public function testUppSebelumLombanyaTidakDipasang(): void
    {
        // K289: berkas bawaan sah, setiap nomor lomba ada di UPP sesudah lombanya, dan tidak ada nomor di dua UPP (F15-17).
        $this->assertSame([], (new JadwalBawaan())->rencana()['upp_salah']);

        // Salinan berkas dengan Lari 400 m KU 15 di UPP Jumat 16.00, padahal lombanya Sabtu sore.
        $json = $this->json;

        foreach ($json['hari'][2]['baris'] as $i => $r) {
            if (($r['jenis'] ?? '') === 'upp' && $r['jam'] === '16:00') {
                $json['hari'][2]['baris'][$i]['nomor'][] = ['ku' => 'KU 15', 'nomor' => 'Lari 400 m', 'kategori' => ['putra']];
            }
        }

        $berkas = WRITEPATH . 'uploads/jadwal-upp-salah-' . bin2hex(random_bytes(4)) . '.json';
        file_put_contents($berkas, json_encode($json, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));

        try {
            $bawaan = new JadwalBawaan(null, $berkas);
            // Lari 400 m KU 15 juga sudah di UPP Sabtu 16.00: nomor di dua UPP ikut ditolak (F15-17).
            $this->assertSame([
                'UPP Jumat, 11 Desember 2026 pukul 16.00 memuat Lari 400 m putra KU 15, padahal lombanya baru Sabtu, 12 Desember 2026 pukul 14.20. Pindahkan nomor itu ke UPP sesudah lombanya, atau ubah jam UPP.',
                'UPP Sabtu, 12 Desember 2026 pukul 16.00: Lari 400 m putra KU 15 sudah masuk UPP Jumat, 11 Desember 2026 pukul 16.00. Satu nomor hanya di satu UPP: hapus dari salah satunya.',
            ], $bawaan->rencana()['upp_salah']);

            try {
                $bawaan->pasang();
                $this->fail('Jadwal dengan UPP sebelum lombanya tidak boleh dipasang.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('Berkas jadwal memuat UPP yang salah: UPP Jumat', $e->getMessage());
            }

            $this->assertTrue(JadwalBawaan::jadwalKosong($this->db), 'Tidak ada yang berubah.');
        } finally {
            unlink($berkas);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function barisJson(): array
    {
        return array_merge(...array_map(static fn (array $h): array => $h['baris'], $this->json['hari']));
    }

    /**
     * @return array{babak: list<array<string, mixed>>, sesi: list<array<string, mixed>>, butir: list<array<string, mixed>>}
     */
    private function isiJadwal(): array
    {
        return [
            'babak' => $this->db->table('babak')->select('id, nomor_lomba_id, nama, tanggal, jam_mulai, jam_seri, nomor_acara')->orderBy('id')->get()->getResultArray(),
            'sesi'  => array_map(static fn (array $s): array => [$s['tanggal'], $s['keterangan'], $s['jam'], $s['nomor']], (new SesiLomba())->semua()),
            'butir' => array_map(static fn (array $b): array => [$b['jenis'], $b['tanggal'], $b['jam'], $b['nomor_acara'], $b['babak_id'], $b['komponen'], $b['isi']], (new ButirJadwal())->semua()),
        ];
    }

    private function jalankan(): int
    {
        return service('commands')->run('jadwal:awal', ['ya' => null]);
    }
}
