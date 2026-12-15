<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Kode internal keputusan dan tugas ("(K336)", "(F12-04)", "(F9-11, F11-02)")
 * tidak tampil di layar panel maupun publik (K265, K398 butir 3).
 *
 * Yang diperiksa: teks HTML di view dan string PHP di view, pustaka, dan
 * pengendali, karena keduanya bisa sampai ke layar (misalnya keterangan isian
 * otomatis Bantuan di `JawabanFaq`). Komentar PHP, komentar HTML, serta isi
 * `<script>` dan `<style>` tidak tampil, jadi dilewati. Halaman gaya
 * `admin/gaya` sengaja menyebut kode untuk pengembang dan dikecualikan.
 *
 * @internal
 */
final class TanpaKodeInternalTest extends CIUnitTestCase
{
    /**
     * Pola kode dalam kurung: `(K123)`, `(F12-34)`, `(K305 butir 5)`, `(F9-11, F11-02)`.
     */
    private const POLA = '/\((?:K\d{1,4}|F\d{1,2}-\d{2})\b[^)]*\)/';

    /**
     * Berkas (relatif terhadap `app/`) yang boleh menyebut kode.
     */
    private const KECUALI = ['Views/admin/gaya.php'];

    public function testPolaMengenaliKodeInternal(): void
    {
        foreach (['dibaca (K336).', '(K143)', 'misalnya 23.59." (F12-04)', '(F9-11, F11-02)', '(K305 butir 5)'] as $teks) {
            $this->assertNotSame([], $this->temuan($teks, T_CONSTANT_ENCAPSED_STRING), $teks);
        }

        foreach (['(Kode 101)', '(KU 10)', '(F4)', 'Kertas A4 (21 × 29,7 cm)', '(K)'] as $teks) {
            $this->assertSame([], $this->temuan($teks, T_CONSTANT_ENCAPSED_STRING), $teks);
        }

        // Komentar di dalam HTML, skrip, dan gaya tidak tampil.
        $this->assertSame([], $this->temuan("<!-- (K12) --><style>/* (K108) */</style><script>// (F7-32)\n</script><p>Teks</p>", T_INLINE_HTML));
        $this->assertNotSame([], $this->temuan('<p>Kotak hanya dibaca (K336).</p>', T_INLINE_HTML));
    }

    public function testTeksTampilTanpaKodeInternal(): void
    {
        $temuan = [];

        foreach (['Views', 'Libraries', 'Controllers', 'Helpers'] as $folder) {
            $berkas = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(APPPATH . $folder, FilesystemIterator::SKIP_DOTS));

            foreach ($berkas as $b) {
                $jalur = str_replace(DIRECTORY_SEPARATOR, '/', substr((string) $b, strlen(APPPATH)));

                if (! str_ends_with($jalur, '.php') || in_array($jalur, self::KECUALI, true)) {
                    continue;
                }

                // String PHP di semua berkas; teks HTML view digabung dulu
                // supaya `<script>` yang diselingi PHP tetap dikenali.
                $html = '';

                foreach (token_get_all((string) file_get_contents((string) $b)) as $token) {
                    if (! is_array($token)) {
                        continue;
                    }

                    if ($token[0] === T_INLINE_HTML) {
                        $html .= $folder === 'Views' ? $token[1] . ' ' : '';

                        continue;
                    }

                    foreach ($this->temuan($token[1], $token[0]) as $kode) {
                        $temuan[] = $jalur . ':' . $token[2] . ' ' . $kode;
                    }
                }

                foreach ($this->temuan($html, T_INLINE_HTML) as $kode) {
                    $temuan[] = $jalur . ' (HTML) ' . $kode;
                }
            }
        }

        $this->assertSame([], $temuan, 'Kode internal tampil di layar. Hapus kodenya dari teks, atau pindahkan ke komentar.');
    }

    /**
     * Kode internal di satu token teks (HTML atau string PHP).
     *
     * @return list<string>
     */
    private function temuan(string $teks, int $jenis): array
    {
        if ($jenis === T_INLINE_HTML) {
            $teks = (string) preg_replace(['/<!--.*?-->/s', '#<(script|style)\b[^>]*>.*?</\1>#is'], '', $teks);
        } elseif (! in_array($jenis, [T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE], true)) {
            return [];
        }

        preg_match_all(self::POLA, $teks, $cocok);

        return $cocok[0];
    }
}
