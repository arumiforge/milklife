<?php

use App\Libraries\Hasil\JadwalBawaan;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Berkas jadwal bawaan urut jam dan kode ikut jam (F15-20, K284): di setiap
 * hari baris urut jam (ISHOMA tanpa jam tetap di tempatnya), dan kode naik
 * bersama jam; jam sama boleh. Dihitung dari isi berkas, bukan angka tetap.
 *
 * @internal
 */
final class JadwalBawaanUrutJamTest extends CIUnitTestCase
{
    /**
     * @return list<array{tanggal: string, baris: list<array<string, mixed>>}>
     */
    private function hari(): array
    {
        return (new JadwalBawaan(null, ROOTPATH . JadwalBawaan::BERKAS))->data()['hari'];
    }

    public function testBarisTiapHariUrutJam(): void
    {
        foreach ($this->hari() as $hari) {
            $jam = array_values(array_filter(array_column($hari['baris'], 'jam'), static fn ($j): bool => $j !== null));
            $urut = $jam;
            sort($urut);
            $this->assertSame($urut, $jam, 'Baris ' . $hari['tanggal'] . ' urut jam.');
        }
    }

    public function testKodeNaikBersamaJam(): void
    {
        $sebelumnya = 0;

        foreach ($this->hari() as $hari) {
            $berkode = array_values(array_filter($hari['baris'], static fn (array $r): bool => isset($r['acara'])));
            $this->assertNotSame([], $berkode);

            foreach ($berkode as $i => $r) {
                $this->assertGreaterThan($sebelumnya, $r['acara'], 'Kode ' . $r['acara'] . ' naik dari kode sebelumnya (' . $hari['tanggal'] . ').');

                if ($i > 0) {
                    $this->assertGreaterThanOrEqual($berkode[$i - 1]['jam'], $r['jam'], 'Kode ' . $r['acara'] . ' (' . $hari['tanggal'] . ' ' . $r['jam'] . ') tidak lebih awal dari kode ' . $berkode[$i - 1]['acara'] . ' (' . $berkode[$i - 1]['jam'] . ').');
                }

                $sebelumnya = $r['acara'];
            }
        }
    }

    public function testKodeKomponenTrilombaIkutJamnya(): void
    {
        $komponen = [];

        foreach ($this->hari() as $hari) {
            foreach ($hari['baris'] as $r) {
                if (isset($r['komponen'])) {
                    $komponen[$r['kategori'][0]][] = [$hari['tanggal'] . ' ' . $r['jam'], $r['acara']];
                }
            }
        }

        $this->assertNotSame([], $komponen);

        // Kode komponen pertama (dipakai babak Trilomba) juga yang paling awal jamnya.
        foreach ($komponen as $kategori => $daftar) {
            $menurutKode = $daftar;
            usort($menurutKode, static fn (array $a, array $b): int => $a[1] <=> $b[1]);
            $this->assertSame($daftar, $menurutKode, 'Komponen Trilomba ' . $kategori . ' urut jam dan kode.');
        }
    }
}
