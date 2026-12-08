<?php
/**
 * Tombol **Unduh** bermenu untuk beberapa format atau berkas sejenis (K305
 * butir 5, F15-38): satu tombol berikon unduh dan teks, menu kecil berisi
 * Excel, PDF, JPG, atau ZIP. Menggantikan deret tombol ikon Excel/PDF di
 * panel admin (K174 butir 8); tombol ikon `komponen('tombol_unduh')` tinggal
 * untuk aksi baris dan unduhan satu format.
 *
 *     komponen('menu_unduh', ['butir' => [
 *         ['jenis' => 'excel', 'href' => site_url('admin/atlet/excel'), 'atribut' => ['id' => 'excel-atlet']],
 *         ['jenis' => 'pdf', 'href' => site_url('admin/atlet/pdf'), 'atribut' => ['id' => 'pdf-atlet']],
 *     ]]);
 *
 * Tiap butir tautan biasa dengan `href` dari server, jadi saringan tabel yang
 * mengubah `href` lewat `id` (`data-excel`, `data-pdf`, `data-ikut-saringan`)
 * tetap ikut. Bila ada butir PDF, menu diawali pilihan kertas A4 atau
 * F4 (215 × 330 mm) (K241); pilihan terakhir diingat peramban
 * (`milklife-kertas-pdf`, sama dengan `komponen('tombol_pdf')`) dan
 * `?kertas=` baru ditambahkan ke alamat PDF saat diklik
 * (`aset/js/menu-unduh.js`). Tanpa skrip, PDF memakai kertas bawaan server.
 * Butir boleh diberi `grup` (judul kecil di atas kelompoknya, misalnya nama
 * hari).
 *
 * Papan ketik: Enter, Spasi, atau panah bawah membuka menu dan memfokus
 * pilihan pertama; panah atas/bawah, Home, End berpindah; Esc menutup dan
 * kembali ke tombol; Tab atau klik di luar menutup. Menu `position: fixed`,
 * jadi tidak terpotong wadah bergeser.
 *
 * @var list<array{jenis: string, href: string, teks?: string, grup?: string, atribut?: array<string, scalar|null>}> $butir
 * @var string|null                $label         teks tombol (bawaan "Unduh")
 * @var string|null                $namaAksesibel nama tombol untuk pembaca layar bila teksnya kurang jelas
 *                                                (misalnya "Unduh daftar atlet")
 * @var string|null                $bawaan        kertas PDF bawaan dokumen: a4 (bawaan) | f4
 * @var string|null                $varian        varian `komponen('tombol')` (bawaan kedua)
 * @var string|null                $ukuran        ukuran `komponen('tombol')` (bawaan sedang)
 * @var string|null                $ikon          ikon tombol (bawaan download)
 * @var bool|null                  $ikonSaja      tombol hanya ikon (nama untuk pembaca layar), untuk baris tabel
 * @var string|null                $kelas         kelas tambahan tombol
 * @var string|null                $wadah         kelas tambahan pembungkus
 * @var array<string, scalar|null> $atribut       atribut tambahan pembungkus (`id`, `data-*`)
 */

use App\Libraries\KertasPdf;

$idMenu = 'menu-unduh-' . bin2hex(random_bytes(4));
$bawaan = KertasPdf::sah($bawaan ?? null);

// ikon-sprite: download chevron-down file-spreadsheet file-archive image-down file-text check
$ikonJenis  = ['excel' => 'file-spreadsheet', 'pdf' => 'file-text', 'zip' => 'file-archive', 'jpg' => 'image-down'];
$teksBawaan = ['excel' => 'Excel', 'pdf' => 'PDF', 'zip' => 'ZIP', 'jpg' => 'JPG'];
$akhiran    = ['excel' => '.xlsx', 'pdf' => '.pdf', 'zip' => '.zip', 'jpg' => '.jpg'];
$kelasButir = 'flex min-h-11 items-center gap-2 rounded-md px-3 text-sm font-medium text-gray-900 hover:bg-gray-100 focus:bg-gray-100 focus:outline-none lg:min-h-9';

$adaPdf    = false;
$htmlButir = '';
$grupKini  = null;

foreach ($butir ?? [] as $b) {
    $jenis = in_array($b['jenis'] ?? '', ['excel', 'pdf', 'zip', 'jpg'], true) ? $b['jenis'] : 'excel';
    $adaPdf = $adaPdf || $jenis === 'pdf';

    if (($b['grup'] ?? null) !== null && $b['grup'] !== $grupKini) {
        $grupKini = $b['grup'];
        $htmlButir .= '<p class="px-3 pb-0.5 pt-2 text-xs font-semibold text-gray-500" role="presentation">' . esc($grupKini) . '</p>';
    }

    $htmlButir .= '<a href="' . esc($b['href'], 'attr') . '" class="' . $kelasButir . '" role="menuitem" tabindex="-1"'
        . atribut_html(($b['atribut'] ?? []) + ['data-menu-unduh-jenis' => $jenis]) . '>'
        . ikon($ikonJenis[$jenis], 'size-4 shrink-0 text-gray-500')
        . '<span class="flex-1">' . esc($b['teks'] ?? $teksBawaan[$jenis]) . '</span>'
        . '<span class="text-xs text-gray-500" aria-hidden="true">' . $akhiran[$jenis] . '</span></a>';
}

$ikonSaja ??= false;
$label ??= 'Unduh';
$atributTombol = [
    'aria-haspopup'          => 'menu',
    'aria-expanded'          => 'false',
    'aria-controls'          => $idMenu,
    'data-menu-unduh-pemicu' => true,
];

if (! empty($namaAksesibel) || $ikonSaja) {
    $atributTombol['aria-label'] = $namaAksesibel ?? $label;
}

$tombol = komponen('tombol', [
    'labelHtml' => $ikonSaja ? '' : esc($label) . ikon('chevron-down', 'size-4 shrink-0 opacity-60'),
    'ikon'      => $ikon ?? 'download',
    'varian'    => $varian ?? 'kedua',
    'ukuran'    => $ukuran ?? 'sedang',
    'kelas'     => trim(($ikonSaja ? 'size-11 px-0! lg:size-9 ' : '') . ($kelas ?? '')),
    'atribut'   => $atributTombol,
]);
?>
<div class="<?= esc(trim('relative inline-flex ' . ($wadah ?? ''))) ?>" data-menu-unduh data-kertas-bawaan="<?= $bawaan ?>"<?= atribut_html($atribut ?? []) ?>>
    <?= $tombol ?>
    <div id="<?= $idMenu ?>" class="fixed z-50 w-max max-w-[calc(100vw-1rem)] min-w-56 rounded-lg border border-gray-200 bg-white p-1 text-start shadow-lg" role="menu" aria-label="<?= esc($namaAksesibel ?? $label, 'attr') ?>" hidden data-menu-unduh-isi>
        <?php if ($adaPdf) : ?>
            <div class="flex items-center gap-1 border-b border-gray-100 px-2 pb-1.5 pt-1" role="group" aria-label="Ukuran kertas PDF" data-menu-unduh-kertas>
                <span class="me-1 text-xs font-semibold text-gray-500" aria-hidden="true">Kertas PDF</span>
                <?php foreach (KertasPdf::LABEL as $kertas => $teks) : ?>
                    <button type="button" class="group/kertas inline-flex min-h-9 items-center gap-1 rounded-md border border-gray-200 px-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 focus:bg-gray-100 focus:outline-none aria-checked:border-gray-900 aria-checked:text-gray-900 lg:min-h-8" role="menuitemradio" aria-checked="<?= $kertas === $bawaan ? 'true' : 'false' ?>" tabindex="-1" data-kertas="<?= $kertas ?>">
                        <?= ikon('check', 'size-3.5 shrink-0 hidden group-aria-checked/kertas:inline-block') ?><?= esc($teks) ?>
                    </button>
                <?php endforeach ?>
            </div>
        <?php endif ?>
        <?= $htmlButir ?>
    </div>
</div>
