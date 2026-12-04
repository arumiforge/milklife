<?php

/**
 * Pembantu tampilan Tahap 9 (K140, K141): ikon Lucide dan komponen Flowbite Pro.
 * Gambar opsional (F9-19): `gambar_opsional()` dan `ada_gambar()`.
 * Kelas formulir dan kartu panel (F14-11, K247): `kelas_isian()`, `kelas_label()`,
 * `kelas_bantuan()`, `kelas_kartu()`.
 * Dimuat otomatis lewat `app/Config/Autoload.php`.
 *
 *     <?= ikon('search') ?>                         // <svg class="ikon" …><use …#search></svg>
 *     <?= ikon('trophy', 'size-8 text-oranye-500') ?>
 *     <?= ikon('x', '', 'Tutup') ?>                 // berlabel untuk pembaca layar
 *     <?= komponen('tombol', ['label' => 'Daftarkan sekolah', 'href' => site_url('pendaftaran')]) ?>
 *
 * Ikon diambil dari sprite `public/aset/vendor/lucide/lucide.svg` yang dibuat
 * `npm run ikon` dari semua pemanggilan `ikon('…')`. Ikon baru cukup dipakai
 * di view lalu jalankan `npm run ikon` (dan `npm run css`).
 */

if (! function_exists('ikon')) {
    /**
     * @param string      $nama  Nama ikon Lucide, misalnya `circle-check` (lihat lucide.dev/icons).
     * @param string      $kelas Kelas tambahan; ukuran bawaan `size-5` dari kelas `.ikon`.
     * @param string|null $label Teks untuk pembaca layar; tanpa label ikon disembunyikan (`aria-hidden`).
     */
    function ikon(string $nama, string $kelas = '', ?string $label = null): string
    {
        static $sprite = null;

        $sprite ??= alamat_sprite_ikon();

        $kelas = trim('ikon ' . $kelas);
        $aria  = $label === null
            ? ' aria-hidden="true" focusable="false"'
            : ' role="img" aria-label="' . esc($label) . '"';

        return '<svg class="' . esc($kelas) . '"' . $aria . '><use href="' . $sprite . '#' . esc($nama) . '"></use></svg>';
    }
}

if (! function_exists('alamat_sprite_ikon')) {
    /**
     * Alamat sprite Lucide `public/aset/vendor/lucide/lucide.svg` dengan penanda
     * versi `?v=<sidik isi>` (K253). Sprite ini dibuat `npm run ikon`, jadi
     * berbeda dari pustaka `vendor/` lain yang tidak diberi versi oleh `aset()`.
     */
    function alamat_sprite_ikon(): string
    {
        $sidik = sidik_berkas(FCPATH . 'aset/vendor/lucide/lucide.svg');

        return base_url('aset/vendor/lucide/lucide.svg') . ($sidik === null ? '' : '?v=' . $sidik);
    }
}

if (! function_exists('komponen')) {
    /**
     * Potongan komponen dari `app/Views/komponen/<nama>.php` (lihat kepala tiap berkas untuk datanya).
     *
     * Dirender **terpisah**: komponen hanya melihat `$data` yang diberikan, bukan
     * data halaman yang sedang dirender. `view()` CodeIgniter menggabungkan data
     * dengan data penyaji bersama, sehingga parameter opsional (`$ikon`, `$kelas`,
     * `$atribut`, …) bisa terisi variabel halaman lain. Komponen tidak memakai
     * `$this` (bagian/section) dan tidak diberi komentar DEBUG-VIEW.
     *
     * @param array<string, mixed> $data
     */
    function komponen(string $nama, array $data = []): string
    {
        if (preg_match('/^[a-z][a-z0-9_]*$/', $nama) !== 1 || ! is_file($berkas = APPPATH . 'Views/komponen/' . $nama . '.php')) {
            throw new InvalidArgumentException('Komponen tidak dikenal: ' . $nama);
        }

        return (static function (string $__berkas, array $__data): string {
            extract($__data, EXTR_SKIP);
            ob_start();

            try {
                include $__berkas;
            } catch (Throwable $e) {
                ob_end_clean();

                throw $e;
            }

            return (string) ob_get_clean();
        })($berkas, $data);
    }
}

if (! function_exists('atribut_html')) {
    /**
     * Ubah larik atribut menjadi teks atribut HTML yang aman.
     *
     *     atribut_html(['data-modal-target' => 'ubah', 'disabled' => true, 'title' => null]);
     *     // ' data-modal-target="ubah" disabled'
     *
     * Nilai `true` menulis atribut tanpa nilai; `false` dan `null` dilewati.
 * Nilai di-escape HTML (aman karena selalu di dalam tanda kutip ganda).
     * Atribut `style` dan `on…` ditolak karena CSP (K127).
     *
     * @param array<string, scalar|null> $atribut
     */
    function atribut_html(array $atribut): string
    {
        $teks = '';

        foreach ($atribut as $nama => $nilai) {
            $nama = strtolower((string) $nama);

            if ($nilai === null || $nilai === false || $nama === 'style' || str_starts_with($nama, 'on')
                || preg_match('/^[a-z][a-z0-9:_.-]*$/', $nama) !== 1) {
                continue;
            }

            $teks .= $nilai === true ? ' ' . $nama : ' ' . $nama . '="' . esc((string) $nilai) . '"';
        }

        return $teks;
    }
}

if (! function_exists('lebar_tw')) {
    /**
     * Kelas lebar Tailwind untuk bilah kemajuan, dibulatkan ke kelipatan 5 %
     * (F9-14). Kelasnya ditulis utuh supaya
     * ikut dibangun Tailwind; CSP melarang `style="width: …"` (K127).
     *
     *     <div class="h-2 rounded-full bg-green-600 <?= lebar_tw(45) ?>"></div>
     */
    function lebar_tw(int|float $persen): string
    {
        $kelas = [
            'w-0', 'w-[5%]', 'w-[10%]', 'w-[15%]', 'w-[20%]', 'w-[25%]', 'w-[30%]', 'w-[35%]', 'w-[40%]', 'w-[45%]', 'w-[50%]',
            'w-[55%]', 'w-[60%]', 'w-[65%]', 'w-[70%]', 'w-[75%]', 'w-[80%]', 'w-[85%]', 'w-[90%]', 'w-[95%]', 'w-full',
        ];

        return $kelas[(int) round(max(0, min(100, $persen)) / 5)];
    }
}

if (! function_exists('gambar_opsional')) {
    /**
     * Tag `<img>` gambar di `public/aset/gambar/` bila berkasnya ada, selain itu
     * teks kosong (F9-19, K41). Lihat `App\Libraries\GambarOpsional::img()`.
     *
     *     <?= gambar_opsional('admin/masuk.webp', ['class' => 'h-full w-full object-cover', 'loading' => false]) ?>
     *     <?= gambar_opsional('judul/jadwal.webp', ['class' => 'h-32 w-auto', 'alt' => 'Jam pasir']) ?>
     *
     * @param array<string, scalar|null> $atribut
     */
    function gambar_opsional(string $jalur, array $atribut = []): string
    {
        return App\Libraries\GambarOpsional::img($jalur, $atribut);
    }
}

if (! function_exists('ada_gambar')) {
    /**
     * Apakah berkas `public/aset/gambar/<jalur>` sudah ada (untuk wadah yang hanya dipasang bila gambarnya ada).
     */
    function ada_gambar(string $jalur): bool
    {
        return App\Libraries\GambarOpsional::ada($jalur);
    }
}

if (! function_exists('kelas_isian')) {
    /**
     * Kelas kotak isian dan daftar pilihan panel admin, sama dengan
     * `komponen('isian')` (K247 butir 4): tinggi paling sedikit 44 px, merah bila salah.
     *
     *     <input class="<?= kelas_isian(isset($galat['nama'])) ?>" …>
     *     <select class="<?= kelas_isian(false, 'tabular-nums') ?>" …>
     *
     * @param bool   $salah  isian ditandai merah (pasangkan dengan `aria-invalid="true"`)
     * @param string $tambah kelas tambahan di belakang
     */
    function kelas_isian(bool $salah = false, string $tambah = ''): string
    {
        return trim('block min-h-11 w-full rounded-lg border p-2.5 text-base focus:ring-4 sm:text-sm '
            . ($salah
                ? 'border-red-500 bg-red-50 text-red-900 placeholder-red-400 focus:border-red-500 focus:ring-red-100'
                : 'border-gray-300 bg-white text-gray-900 focus:border-primary-600 focus:ring-primary-100')
            . ' ' . $tambah);
    }
}

if (! function_exists('kelas_label')) {
    /**
     * Kelas label isian panel admin (K247 butir 4): hitam, tebal sedang.
     *
     *     <label class="<?= kelas_label() ?>" for="nama">Nama</label>
     */
    function kelas_label(): string
    {
        return 'mb-1.5 block text-sm font-semibold text-gray-900';
    }
}

if (! function_exists('kelas_bantuan')) {
    /**
     * Kelas teks bantuan di bawah isian panel admin (K247 butir 4).
     *
     *     <p id="nama-bantuan" class="<?= kelas_bantuan() ?>">…</p>
     */
    function kelas_bantuan(): string
    {
        return 'mt-1.5 text-sm text-gray-600';
    }
}

if (! function_exists('kelas_kartu')) {
    /**
     * Kelas kartu bagian panel admin (kepadatan F10-08), untuk bagian yang
     * tidak memakai `komponen('kartu')`.
     *
     *     <section class="<?= kelas_kartu() ?> space-y-4">…</section>
     */
    function kelas_kartu(): string
    {
        return 'rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5';
    }
}
