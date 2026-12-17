<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Penjaga dokumen agen (K120): status tugas, aturan berlaku, dan petunjuk
 * agen tidak boleh menunjuk ke sesuatu yang tidak ada.
 *
 * @internal
 */
final class DokumenAgenTest extends CIUnitTestCase
{
    private function baca(string $jalur): string
    {
        $isi = file_get_contents(ROOTPATH . $jalur);
        $this->assertIsString($isi, "Berkas {$jalur} tidak bisa dibaca.");

        return $isi;
    }

    public function testSetiapTugasDiProgresDanArsipPunyaBerkasTugas(): void
    {
        // PROGRESS.md boleh tanpa tabel tugas saat tidak ada tahap berjalan (F7-07).
        // Arsip tahap tidak lagi menautkan berkas tugas (dihapus saat penutupan,
        // K384); bila masih ada tautan, tautan itu tetap diperiksa.
        $berkas = ['agent/PROGRESS.md' => 'tasks/'];

        foreach (glob(ROOTPATH . 'agent/archive/*.md') ?: [] as $arsip) {
            $berkas['agent/archive/' . basename($arsip)] = '../tasks/';
        }

        $jumlah = 0;

        foreach ($berkas as $jalur => $awalan) {
            preg_match_all('/^\|\s*\[(F\d+-\d{2})\b[^\]]*\]\(([^)]+)\)/m', $this->baca($jalur), $cocok, PREG_SET_ORDER);

            foreach ($cocok as [, $id, $tautan]) {
                $jumlah++;
                $this->assertMatchesRegularExpression(
                    '#^' . preg_quote($awalan . $id, '#') . '-[a-z0-9-]+\.md$#',
                    $tautan,
                    "Tautan tugas {$id} di {$jalur} harus menunjuk ke {$awalan}{$id}-<slug>.md.",
                );
                $this->assertFileExists(
                    ROOTPATH . dirname($jalur) . '/' . $tautan,
                    "Tugas {$id} di {$jalur} tidak punya berkas tugas {$tautan}.",
                );
            }
        }

        // Nol tautan sah bila tidak ada tahap berjalan.
        $this->addToAssertionCount($jumlah === 0 ? 1 : 0);
    }

    public function testSetiapBerkasTugasTertautDiProgres(): void
    {
        // Berkas tugas hanya untuk tahap yang masih berjalan; penutupan tahap
        // menghapusnya setelah ringkasan masuk agent/archive/ (K384).
        $progres = $this->baca('agent/PROGRESS.md');

        foreach (glob(ROOTPATH . 'agent/tasks/*.md') ?: [] as $tugas) {
            $this->assertStringContainsString(
                '](tasks/' . basename($tugas) . ')',
                $progres,
                'Berkas agent/tasks/' . basename($tugas) . ' tidak ditautkan di agent/PROGRESS.md; tautkan atau hapus bila tahapnya sudah ditutup (K384).',
            );
        }
    }

    public function testSetiapNomorKDiAturanAdaDiKeputusan(): void
    {
        $aturan    = $this->baca('agent/RULES.md');
        $keputusan = $this->baca('agent/DECISIONS.md');

        preg_match_all('/^\|\s*(K\d+)\s*\|/m', $keputusan, $tercatat);
        $tercatat = array_flip($tercatat[1]);

        preg_match_all('/\bK(\d+)\b/', $aturan, $disebut);
        $this->assertNotEmpty($disebut[0], 'agent/RULES.md tidak menyebut nomor K apa pun.');

        foreach (array_unique($disebut[0]) as $nomor) {
            $this->assertArrayHasKey($nomor, $tercatat, "{$nomor} disebut di RULES.md tetapi tidak ada di DECISIONS.md.");
        }
    }

    public function testBerkasDiTabelBacaBilaPerluAda(): void
    {
        $petunjuk = $this->baca('CLAUDE.md');

        preg_match_all('#`((?:agent|docs|design)/[^`*<>]+\.md)`#', $petunjuk, $cocok);
        $this->assertNotEmpty($cocok[1], 'CLAUDE.md tidak menyebut berkas agent/ atau docs/.');

        foreach (array_unique($cocok[1]) as $jalur) {
            $this->assertFileExists(ROOTPATH . $jalur, "CLAUDE.md menyebut {$jalur}, tetapi berkasnya tidak ada.");
        }
    }

    public function testPetunjukAwalTetapRingkas(): void
    {
        $this->assertLessThanOrEqual(3072, strlen($this->baca('CLAUDE.md')), 'CLAUDE.md paling besar 3 KB (K120).');
        $this->assertLessThanOrEqual(4096, strlen($this->baca('agent/WORKFLOW.md')), 'agent/WORKFLOW.md paling besar 4 KB (K120).');
    }
}
