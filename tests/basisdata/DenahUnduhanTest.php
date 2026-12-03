<?php

use App\Commands\SesuaikanData;
use App\Libraries\Hasil\DenahVenue;
use App\Libraries\Unggahan;
use Tests\Support\UjiBasisData;
use Tests\Support\UnggahanSementara;

/**
 * Denah venue di Unduhan untuk server lama (F13-04, K222): langkah
 * `data:sesuaikan` mengganti baris contoh "Denah lokasi" yang berkasnya
 * kosong, atau menambahkan denah di akhir, sekali saja.
 *
 * @internal
 */
final class DenahUnduhanTest extends UjiBasisData
{
    use UnggahanSementara;

    public function testContohDenahLokasiKosongDiganti(): void
    {
        $kosong = $this->berkasUnduhan('');
        $this->tambahUnduhan('Flyer Seri 2 – 2026', $this->berkasUnduhan('flyer'), 1);
        $this->tambahUnduhan('Denah lokasi', $kosong, 2);

        $periksa = SesuaikanData::sesuaikan($this->db, false);
        $this->assertContains('Unduhan "Denah lokasi" (berkas contoh kosong) diganti denah venue Seri 2.', $periksa['diubah']);
        $this->assertSame(['Flyer Seri 2 – 2026', 'Denah lokasi'], $this->judulUnduhan(), 'Pemeriksaan tidak mengubah apa pun.');
        $this->assertFalse((bool) setting('Denah.unduhan_dipasang'));

        $hasil = SesuaikanData::sesuaikan($this->db);
        $this->assertContains('Unduhan "Denah lokasi" (berkas contoh kosong) diganti denah venue Seri 2.', $hasil['diubah']);
        $this->assertSame(['Flyer Seri 2 – 2026', DenahVenue::JUDUL_UNDUHAN], $this->judulUnduhan());

        $denah = $this->db->table('unduhan')->where('judul', DenahVenue::JUDUL_UNDUHAN)->get()->getRowArray();
        $this->assertSame([DenahVenue::KETERANGAN_UNDUHAN, 2], [$denah['keterangan'], (int) $denah['urutan']]);
        $this->assertSame(filesize(FCPATH . 'aset/' . DenahVenue::BAWAAN), (new Unggahan())->ukuran($denah['berkas']));
        $this->assertFalse((new Unggahan())->ada($kosong), 'Berkas contoh kosong dihapus.');
        $this->assertTrue((bool) setting('Denah.unduhan_dipasang'));

        // Sekali saja: setelah dihapus admin, denah tidak ditambahkan lagi.
        $this->db->table('unduhan')->where('judul', DenahVenue::JUDUL_UNDUHAN)->delete();
        $lagi = SesuaikanData::sesuaikan($this->db);
        $this->assertContains('Denah venue di Unduhan: sudah pernah ditambahkan.', $lagi['dilewati']);
        $this->assertSame(['Flyer Seri 2 – 2026'], $this->judulUnduhan());
    }

    public function testDenahDitambahkanBilaTidakAdaContohKosong(): void
    {
        $this->tambahUnduhan('Denah lokasi', $this->berkasUnduhan('denah buatan admin'), 4);

        SesuaikanData::sesuaikan($this->db);

        $this->assertSame(['Denah lokasi', DenahVenue::JUDUL_UNDUHAN], $this->judulUnduhan(), 'Berkas admin tidak ditimpa; denah ditambahkan di akhir.');
        $this->assertSame(5, (int) $this->db->table('unduhan')->where('judul', DenahVenue::JUDUL_UNDUHAN)->get()->getRow()->urutan);
    }

    public function testUnduhanKosongDanDenahYangSudahAdaDilewati(): void
    {
        $hasil = SesuaikanData::sesuaikan($this->db);
        $this->assertContains('Denah venue di Unduhan: Unduhan masih kosong.', $hasil['dilewati']);
        $this->assertSame(0, $this->db->table('unduhan')->countAllResults());
        $this->assertFalse((bool) setting('Denah.unduhan_dipasang'), 'Server baru: data:awal yang memasang denah.');

        $this->tambahUnduhan(DenahVenue::JUDUL_UNDUHAN, $this->berkasUnduhan('denah'), 1);
        $hasil = SesuaikanData::sesuaikan($this->db);
        $this->assertContains('Denah venue di Unduhan: sudah ada.', $hasil['dilewati']);
        $this->assertSame(1, $this->db->table('unduhan')->countAllResults());
        $this->assertTrue((bool) setting('Denah.unduhan_dipasang'));
    }

    private function berkasUnduhan(string $isi): string
    {
        $jalur = 'unggahan/unduhan/' . bin2hex(random_bytes(16)) . '.png';
        @mkdir($this->folderUnggahan . 'unduhan', 0777, true);
        file_put_contents($this->jalurUnggahan($jalur), $isi);

        return $jalur;
    }

    private function tambahUnduhan(string $judul, string $berkas, int $urutan): void
    {
        $waktu = date('Y-m-d H:i:s');
        $this->db->table('unduhan')->insert(['judul' => $judul, 'keterangan' => '', 'berkas' => $berkas, 'urutan' => $urutan, 'tampil' => 1, 'dibuat_pada' => $waktu, 'diubah_pada' => $waktu]);
    }

    /**
     * @return list<string>
     */
    private function judulUnduhan(): array
    {
        return array_column($this->db->table('unduhan')->orderBy('urutan')->orderBy('id')->get()->getResultArray(), 'judul');
    }
}
