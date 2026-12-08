<?php

namespace App\Libraries\Asisten;

/**
 * Pembersih jawaban AI (F14-16, K255): teks polos menjadi HTML aman dengan
 * paragraf, **tebal**, *miring*, daftar sederhana, dan tautan yang ada di
 * daftar potongan saja. Semua teks di-escape lebih dulu; tautan asing
 * dibuang (label tautan Markdown tetap tampil sebagai teks biasa). NISN,
 * nomor WA, dan tanggal lahir lengkap yang dikarang model disamarkan dulu
 * (`TeksAsisten::samarkan()`, F15-39, K306).
 *
 *     $html = PembersihJawaban::html($teksAi, [site_url('bantuan#faq-3')]);
 */
final class PembersihJawaban
{
    /**
     * @param list<string> $boleh alamat mutlak yang boleh ditautkan
     */
    public static function html(string $teks, array $boleh): string
    {
        // 0. Data terlarang yang dikarang model (K306): NISN (10 angka), nomor
        //    WA (08…/62…), dan tanggal lahir lengkap (diringkas jadi tahunnya).
        $teks   = TeksAsisten::samarkan(str_replace(["\r\n", "\r"], "\n", trim($teks)));
        $tautan = [];

        // 1. Tautan Markdown [label](alamat) dan alamat polos diganti penanda dulu.
        $teks = (string) preg_replace_callback('/\[([^\]\n]{1,200})\]\(\s*<?([^)\s>]{1,500})>?\s*\)/u', static function (array $m) use ($boleh, &$tautan): string {
            $alamat = self::cocokkan($m[2], $boleh);

            if ($alamat === null) {
                return $m[1];
            }

            $tautan[] = [$m[1], $alamat];

            return "\x01" . (count($tautan) - 1) . "\x02";
        }, $teks);

        $teks = (string) preg_replace_callback('#(?<![\w/])(?:https?://|/)[^\s<>()\[\]"\']{1,500}#u', static function (array $m) use ($boleh, &$tautan): string {
            $mentah = rtrim($m[0], '.,;:!?');
            $sisa   = substr($m[0], strlen($mentah));
            $alamat = self::cocokkan($mentah, $boleh);

            if ($alamat === null) {
                // Alamat polos yang bukan tautan "/" biasa (misalnya "KU 10/11") dibiarkan.
                return str_starts_with($mentah, 'http') ? $sisa : $m[0];
            }

            $tautan[] = [$alamat, $alamat];

            return "\x01" . (count($tautan) - 1) . "\x02" . $sisa;
        }, $teks);

        // 2. Escape, lalu tebal/miring dan blok.
        $teks = esc($teks);
        $teks = (string) preg_replace('/\*\*(?=\S)(.+?)(?<=\S)\*\*/u', '<strong>$1</strong>', $teks);
        $teks = (string) preg_replace('/(?<![\*\w])\*(?=\S)([^*\n]+?)(?<=\S)\*(?![\*\w])/u', '<em>$1</em>', $teks);
        $teks = (string) preg_replace('/(?<![\w])_(?=\S)([^_\n]+?)(?<=\S)_(?![\w])/u', '<em>$1</em>', $teks);
        // Judul Markdown jadi teks tebal biasa.
        $teks = (string) preg_replace('/^#{1,6}\s+(.+)$/mu', '<strong>$1</strong>', $teks);

        $html = '';

        foreach (preg_split('/\n{2,}/u', $teks) ?: [] as $blok) {
            $baris = array_values(array_filter(array_map('trim', explode("\n", $blok)), static fn (string $b): bool => $b !== ''));

            if ($baris === []) {
                continue;
            }

            $html .= self::blok($baris);
        }

        // 3. Kembalikan tautan yang lolos.
        return (string) preg_replace_callback('/\x01(\d+)\x02/', static function (array $m) use ($tautan): string {
            [$label, $alamat] = $tautan[(int) $m[1]];

            return '<a href="' . esc($alamat, 'attr') . '">' . esc($label) . '</a>';
        }, $html);
    }

    /**
     * Alamat mutlak dari daftar yang cocok dengan `$alamat` (mutlak, atau
     * relatif situs seperti `/bantuan#faq-3`), selain itu `null`.
     *
     * @param list<string> $boleh
     */
    public static function cocokkan(string $alamat, array $boleh): ?string
    {
        $alamat = html_entity_decode(trim($alamat), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        if ($alamat === '') {
            return null;
        }

        $kunci = self::kunci($alamat);

        foreach ($boleh as $b) {
            if (self::kunci($b) === $kunci) {
                return $b;
            }
        }

        return null;
    }

    /**
     * Bentuk pembanding: jalur relatif situs tanpa garis miring di ujung.
     */
    private static function kunci(string $alamat): string
    {
        $dasar = rtrim(site_url('/'), '/');

        if (str_starts_with($alamat, $dasar)) {
            $alamat = substr($alamat, strlen($dasar));
        } elseif (preg_match('#^[a-z][a-z0-9+.-]*:#i', $alamat) === 1) {
            return "\x00" . $alamat;
        }

        $alamat = ltrim($alamat, '/');
        $alamat = (string) preg_replace('#^index\.php/?#', '', $alamat);

        return rtrim(preg_replace('#/(?=[?\#]|$)#', '', $alamat) ?? $alamat, '/');
    }

    /**
     * @param list<string> $baris
     */
    private static function blok(array $baris): string
    {
        $poin  = '/^(?:[-*•]|\d{1,2}[.)])\s+(.*)$/u';
        $html  = '';
        $paragraf = [];
        $daftar   = [];
        $berurut  = false;

        $tutupParagraf = static function () use (&$paragraf, &$html): void {
            if ($paragraf !== []) {
                $html .= '<p>' . implode('<br>', $paragraf) . '</p>';
                $paragraf = [];
            }
        };
        $tutupDaftar = static function () use (&$daftar, &$html, &$berurut): void {
            if ($daftar !== []) {
                $tag = $berurut ? 'ol' : 'ul';
                $html .= '<' . $tag . '>' . implode('', array_map(static fn (string $b): string => '<li>' . $b . '</li>', $daftar)) . '</' . $tag . '>';
                $daftar = [];
            }
        };

        foreach ($baris as $b) {
            if (preg_match($poin, $b, $m) === 1) {
                $tutupParagraf();
                $urut = preg_match('/^\d/', $b) === 1;

                if ($daftar !== [] && $urut !== $berurut) {
                    $tutupDaftar();
                }

                $berurut  = $urut;
                $daftar[] = $m[1];
            } else {
                $tutupDaftar();
                $paragraf[] = $b;
            }
        }

        $tutupParagraf();
        $tutupDaftar();

        return $html;
    }
}
