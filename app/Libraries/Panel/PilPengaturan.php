<?php

namespace App\Libraries\Panel;

/**
 * Pil di halaman Pengaturan yang penuh (F16-09, K325): satu pil satu
 * pekerjaan, alamat `?tab=<kunci>`.
 *
 * Pengendali menulis daftar pilnya sebagai konstanta (`kunci => label,
 * isian, jangkar`) lalu memakai kelas ini untuk:
 * - `aktif()`: pil yang dibuka dari `?tab=` (GET) atau isian tersembunyi
 *   `tab` (POST); kunci yang tidak dikenal = pil pertama;
 * - `dikirim()`: pil formulir yang dikirim, atau `null` untuk kiriman lama
 *   tanpa `tab` (semua isian ikut disimpan seperti sebelum ada pil);
 * - `pilGalat()`: pil tempat isian salah pertama, supaya formulir yang
 *   ditampilkan ulang membuka pil itu;
 * - `alamat()`: alamat pengalihan yang membawa `tab` (dan jangkar bila perlu);
 * - `butir()`: butir `komponen('tab')`; setiap tab membawa
 *   `data-jangkar-pil` berisi id bagian di pil itu, dipakai
 *   `aset/js/pil-pengaturan.js` untuk mengarahkan tautan lama
 *   `…#jangkar` ke pil yang benar.
 *
 * Deretan pil dirender `admin/pengaturan/_pil`.
 */
final class PilPengaturan
{
    /**
     * @param string                                                                     $alamat alamat halaman (tanpa `site_url`)
     * @param array<string, array{label: string, isian?: list<string>, jangkar?: list<string>}> $pil    kunci => label, nama isian formulir di pil itu, dan id bagian (jangkar lama)
     */
    public function __construct(private readonly string $alamat, private readonly array $pil)
    {
    }

    /**
     * Kunci pil pertama (bawaan).
     */
    public function pertama(): string
    {
        return (string) array_key_first($this->pil);
    }

    public function dikenal(mixed $kunci): bool
    {
        return is_string($kunci) && isset($this->pil[$kunci]);
    }

    /**
     * Pil yang dibuka: `$kunci` bila dikenal, selain itu pil pertama.
     */
    public function aktif(mixed $kunci = null): string
    {
        if ($kunci === null) {
            $kunci = service('request')->getGet('tab');
        }

        return $this->dikenal($kunci) ? $kunci : $this->pertama();
    }

    /**
     * Pil formulir yang dikirim (isian tersembunyi `tab`), atau `null` bila
     * kiriman tidak membawa `tab` yang dikenal: semua isian ikut diperiksa dan
     * disimpan seperti formulir sebelum ada pil.
     */
    public function dikirim(): ?string
    {
        $kunci = service('request')->getPost('tab');

        return $this->dikenal($kunci) ? $kunci : null;
    }

    /**
     * Apakah isian pil `$kunci` ikut kiriman ini (`$dikirim` dari `dikirim()`).
     */
    public static function ikut(?string $dikirim, string $kunci): bool
    {
        return $dikirim === null || $dikirim === $kunci;
    }

    /**
     * Label pil `$kunci` (pil pertama bila tidak dikenal).
     */
    public function label(string $kunci): string
    {
        return $this->pil[$this->aktif($kunci)]['label'];
    }

    /**
     * Nama isian di pil `$kunci`.
     *
     * @return list<string>
     */
    public function isian(string $kunci): array
    {
        return $this->pil[$kunci]['isian'] ?? [];
    }

    /**
     * Pil tempat isian salah pertama; `$bawaan` (atau pil pertama) bila
     * isiannya tidak tercatat di pil mana pun.
     *
     * @param array<string, string> $galat nama isian => pesan
     */
    public function pilGalat(array $galat, ?string $bawaan = null): string
    {
        foreach (array_keys($galat) as $nama) {
            foreach ($this->pil as $kunci => $pil) {
                if (in_array($nama, $pil['isian'] ?? [], true)) {
                    return $kunci;
                }
            }
        }

        return $this->aktif($bawaan);
    }

    /**
     * Alamat pil untuk tautan dan pengalihan, misalnya
     * `…/halaman-depan?tab=carousel` atau `…?tab=halaman#halaman-jadwal`.
     */
    public function alamat(string $kunci, string $jangkar = ''): string
    {
        return site_url($this->alamat) . '?tab=' . rawurlencode($this->aktif($kunci)) . ($jangkar === '' ? '' : '#' . $jangkar);
    }

    /**
     * Butir `komponen('tab')` dengan pil `$aktif` ditandai.
     *
     * @return list<array{label: string, href: string, aktif: bool, atribut: array<string, string>}>
     */
    public function butir(string $aktif): array
    {
        $butir = [];

        foreach ($this->pil as $kunci => $pil) {
            $butir[] = [
                'label'   => $pil['label'],
                'href'    => $this->alamat($kunci),
                'aktif'   => $kunci === $aktif,
                'atribut' => ['data-pil' => $kunci, 'data-jangkar-pil' => implode(' ', $pil['jangkar'] ?? [])],
            ];
        }

        return $butir;
    }
}
