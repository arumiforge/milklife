<?php
/**
 * Menu aksi **⋮** (F18-07, K391 butir 2, contoh F18-04 yang disetujui K415):
 * tombol tiga titik dengan menu tindakan untuk satu baris tabel atau satu
 * kartu. Di tabel tampil paling banyak 1–2 tombol utama; sisanya masuk ke
 * menu ini.
 *
 *     komponen('menu_aksi', [
 *         'label' => 'Tindakan untuk "Kapan pendaftaran ditutup?"',
 *         'butir' => [
 *             ['teks' => 'Naikkan', 'ikon' => 'arrow-up', 'aksi' => site_url('…/12/naik'), 'nonaktif' => $pertama],
 *             ['teks' => 'Sembunyikan', 'ikon' => 'eye-off', 'aksi' => site_url('…/12/aktif')],
 *             ['teks' => 'Lihat di halaman Bantuan', 'ikon' => 'external-link', 'href' => site_url('bantuan')],
 *             ['teks' => 'Hapus', 'ikon' => 'trash-2', 'aksi' => site_url('…/12/hapus'), 'bahaya' => true,
 *                 'konfirmasi' => 'Tanya-jawab "…" akan dihapus.', 'konfirmasiJudul' => 'Hapus tanya-jawab?',
 *                 'konfirmasiTombol' => 'Hapus tanya-jawab'],
 *         ],
 *     ]);
 *
 * Butir dengan `href` menjadi tautan; butir dengan `aksi` menjadi formulir
 * POST kecil (token CSRF ikut, `isian` menjadi isian tersembunyi) dengan satu
 * tombol kirim (`'metode' => 'get'` untuk formulir GET tanpa token). Butir `bahaya` (Hapus, Kosongkan) selalu dipindah ke paling
 * bawah, berwarna merah, di bawah garis pemisah. `konfirmasi` (dan
 * `konfirmasiJudul`, `konfirmasiTombol`, `konfirmasiKetik`) menjadi atribut
 * `data-konfirmasi*` formulirnya, jadi `aset/js/konfirmasi.js` menampilkan
 * jendela konfirmasi sebelum terkirim. Butir `nonaktif` tampil redup dan tidak
 * bisa dipilih.
 *
 * Dibangun di atas `<details>`: tanpa skrip menu tetap terbuka-tutup dengan
 * klik atau Enter, butirnya ikut alur di bawah tombol dan dicapai dengan Tab.
 * `aset/js/menu-aksi.js` (dimuat halaman yang memakai komponen ini) mengubahnya
 * menjadi menu: melayang `position: fixed` rata kanan di bawah tombol (di
 * atasnya bila ruang bawah kurang) supaya tidak terpotong wadah bergeser;
 * Enter, Spasi, atau panah bawah membuka dan memfokus butir pertama (panah
 * atas: butir terakhir); panah atas/bawah, Home, End berpindah; Esc menutup
 * dan kembali ke tombol; Tab atau klik di luar menutup.
 *
 * Muat skripnya di bagian `skrip` halaman, bersama `konfirmasi.js` bila ada
 * butir berkonfirmasi:
 *
 *     <script src="<?= aset('js/menu-aksi.js') ?>"></script>
 *
 * @var string $label nama tombol dan menu untuk pembaca layar, sebut barisnya
 *                    (misalnya `Tindakan untuk "Nama Atlet"`)
 * @var list<array{teks: string, ikon?: string|null, href?: string|null, aksi?: string|null, metode?: 'post'|'get', isian?: array<string, scalar>,
 *     bahaya?: bool, nonaktif?: bool, konfirmasi?: string|null, konfirmasiJudul?: string|null,
 *     konfirmasiTombol?: string|null, konfirmasiKetik?: string|null, atribut?: array<string, scalar|null>}> $butir
 * @var string|null                     $kelas   kelas tambahan pembungkus
 * @var array<string, scalar|null>|null $atribut atribut tambahan pembungkus (`id`, `data-*`)
 */

// ikon-sprite: ellipsis-vertical

$biasa  = [];
$bahaya = [];

foreach ($butir ?? [] as $b) {
    if (! empty($b['bahaya'])) {
        $bahaya[] = $b;
    } else {
        $biasa[] = $b;
    }
}

$kelasButir = 'flex min-h-11 w-full items-center gap-2 rounded-md px-3 text-start text-sm font-medium normal-case tracking-normal whitespace-nowrap focus:outline-none lg:pointer-fine:min-h-9';

$htmlButir = static function (array $b) use ($kelasButir): string {
    $merah    = ! empty($b['bahaya']);
    $nonaktif = ! empty($b['nonaktif']);
    $kelas    = $kelasButir . ($merah ? ' text-red-700 hover:bg-red-50 focus:bg-red-50' : ' text-gray-900 hover:bg-gray-100 focus:bg-gray-100')
        . ($nonaktif ? ' cursor-not-allowed opacity-50 hover:bg-transparent' : '');
    $isi = (! empty($b['ikon']) ? ikon($b['ikon'], 'size-4 shrink-0 ' . ($merah ? 'text-red-600' : 'text-gray-500')) : '')
        . '<span class="flex-1">' . esc($b['teks']) . '</span>';
    $atribut = ($b['atribut'] ?? []) + ['data-menu-aksi-butir' => true];

    if (! empty($b['href']) && ! $nonaktif) {
        return '<a href="' . esc($b['href'], 'attr') . '" class="' . $kelas . '"' . atribut_html($atribut) . '>' . $isi . '</a>';
    }

    if (empty($b['aksi'])) {
        return '<button type="button" class="' . $kelas . '"' . atribut_html($atribut + ['disabled' => $nonaktif]) . '>' . $isi . '</button>';
    }

    $atributFormulir = [
        'data-konfirmasi'        => $b['konfirmasi'] ?? null,
        'data-konfirmasi-judul'  => isset($b['konfirmasi']) ? ($b['konfirmasiJudul'] ?? null) : null,
        'data-konfirmasi-tombol' => isset($b['konfirmasi']) ? ($b['konfirmasiTombol'] ?? null) : null,
        'data-konfirmasi-ketik'  => isset($b['konfirmasi']) ? ($b['konfirmasiKetik'] ?? null) : null,
    ];
    $tersembunyi = '';

    foreach ($b['isian'] ?? [] as $nama => $nilai) {
        $tersembunyi .= '<input type="hidden" name="' . esc((string) $nama, 'attr') . '" value="' . esc((string) $nilai, 'attr') . '">';
    }

    $get = ($b['metode'] ?? 'post') === 'get';

    return '<form action="' . esc($b['aksi'], 'attr') . '" method="' . ($get ? 'get' : 'post') . '" class="contents"' . atribut_html($atributFormulir) . '>'
        . ($get ? '' : csrf_field()) . $tersembunyi
        . '<button type="submit" class="' . $kelas . '"' . atribut_html($atribut + ['disabled' => $nonaktif]) . '>' . $isi . '</button>'
        . '</form>';
};
?>
<details class="<?= esc(trim('menu-aksi relative inline-block text-start ' . ($kelas ?? ''))) ?>" data-menu-aksi<?= atribut_html($atribut ?? []) ?>>
    <summary class="inline-flex size-11 shrink-0 cursor-pointer items-center justify-center rounded-lg text-gray-600 hover:bg-gray-100 hover:text-gray-900 focus:outline-none focus-visible:ring-4 focus-visible:ring-gray-200 lg:pointer-fine:size-9" aria-label="<?= esc($label, 'attr') ?>" title="<?= esc($label, 'attr') ?>" data-menu-aksi-pemicu><?= ikon('ellipsis-vertical', 'size-5') ?></summary>
    <div class="w-max max-w-[calc(100vw-1rem)] min-w-56 rounded-lg border border-gray-200 bg-white p-1 text-start shadow-lg" data-menu-aksi-isi>
        <?php foreach ($biasa as $b) : ?>
            <?= $htmlButir($b) ?>
        <?php endforeach ?>
        <?php if ($bahaya !== []) : ?>
            <?php if ($biasa !== []) : ?>
                <div class="my-1 border-t border-gray-100" role="separator"></div>
            <?php endif ?>
            <?php foreach ($bahaya as $b) : ?>
                <?= $htmlButir($b) ?>
            <?php endforeach ?>
        <?php endif ?>
    </div>
</details>
