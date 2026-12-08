<?php
/**
 * Tombol **Unduh** bermenu untuk beberapa format data yang sama (K305 butir 5,
 * F15-38): satu tombol berikon unduh dan teks, menu kecil berisi Excel, PDF,
 * JPG, atau ZIP. Menggantikan deret tombol ikon Excel/PDF di panel admin
 * (K174 butir 8); tombol ikon `komponen('tombol_unduh')` tinggal untuk aksi
 * baris dan unduhan satu format.
 *
 *     komponen('menu_unduh', ['butir' => [
 *         ['jenis' => 'excel', 'href' => site_url('admin/atlet/excel'), 'atribut' => ['id' => 'excel-atlet']],
 *         ['jenis' => 'pdf', 'href' => site_url('admin/atlet/pdf'), 'atribut' => ['id' => 'pdf-atlet']],
 *     ]]);
 *
 * Butir PDF menjadi dua pilihan kertas: kertas bawaan dokumen (`bawaan`,
 * alamat tanpa `kertas`, membawa `atribut` butirnya, jadi saringan tabel yang
 * mengubah `href`-nya lewat `id` tetap ikut) dan kertas lainnya
 * (`data-kertas-dari`), yang alamatnya disusun ulang dari butir bawaan setiap
 * kali menu dibuka (`aset/js/menu-unduh.js`). Tanpa JavaScript menu tetap
 * tertutup dan tombol tidak berbuat apa-apa, jadi halaman yang memakai
 * komponen ini memuat skripnya lewat tata letak admin.
 *
 * Papan ketik: Enter, Spasi, atau panah bawah membuka menu dan memfokus
 * pilihan pertama; panah atas/bawah, Home, End berpindah; Esc menutup dan
 * kembali ke tombol; Tab atau klik di luar menutup. Menu `position: fixed`,
 * jadi tidak terpotong wadah bergeser.
 *
 * @var list<array{jenis: string, href: string, teks?: string, bawaan?: string, atribut?: array<string, scalar|null>}> $butir
 * @var string|null                $label   teks tombol (bawaan "Unduh")
 * @var string|null                $namaAksesibel nama tombol untuk pembaca layar bila teksnya kurang jelas
 *                                          (misalnya "Unduh daftar atlet")
 * @var string|null                $varian  varian `komponen('tombol')` (bawaan kedua)
 * @var string|null                $ukuran  ukuran `komponen('tombol')` (bawaan sedang)
 * @var bool|null                  $ikonSaja tombol hanya ikon unduh (teks untuk pembaca layar), untuk baris tabel
 * @var string|null                $kelas   kelas tambahan tombol
 * @var string|null                $wadah   kelas tambahan pembungkus
 * @var array<string, scalar|null> $atribut atribut tambahan pembungkus (`id`, `data-*`)
 */

use App\Libraries\KertasPdf;

$idMenu = 'menu-unduh-' . bin2hex(random_bytes(4));

$ikonJenis = static function (string $jenis): string {
    if ($jenis === 'pdf') {
        return '<svg class="ikon size-4 shrink-0 text-gray-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/></svg>';
    }

    return ikon(['zip' => 'file-archive', 'jpg' => 'image-down'][$jenis] ?? 'file-spreadsheet', 'size-4 shrink-0 text-gray-600');
};
// ikon-sprite: download chevron-down file-spreadsheet file-archive image-down

$kelasButir = 'flex min-h-11 items-center gap-2 rounded-md px-3 text-sm font-medium text-gray-900 hover:bg-gray-100 focus:bg-gray-100 focus:outline-none lg:min-h-9';
$teksBawaan = ['excel' => 'Excel', 'pdf' => 'PDF', 'zip' => 'ZIP', 'jpg' => 'JPG'];
$akhiran    = ['excel' => '.xlsx', 'pdf' => '.pdf', 'zip' => '.zip', 'jpg' => '.jpg'];

$htmlButir = '';

foreach ($butir ?? [] as $b) {
    $jenis = in_array($b['jenis'] ?? '', ['excel', 'pdf', 'zip', 'jpg'], true) ? $b['jenis'] : 'excel';
    $teks  = $b['teks'] ?? $teksBawaan[$jenis];
    $attr  = ($b['atribut'] ?? []) + ['data-menu-unduh-jenis' => $jenis];

    if ($jenis !== 'pdf') {
        $htmlButir .= '<a href="' . esc($b['href'], 'attr') . '" class="' . $kelasButir . '" role="menuitem" tabindex="-1"' . atribut_html($attr) . '>'
            . $ikonJenis($jenis) . '<span class="flex-1">' . esc($teks) . '</span><span class="text-xs text-gray-500" aria-hidden="true">' . $akhiran[$jenis] . '</span></a>';

        continue;
    }

    $bawaan = KertasPdf::sah($b['bawaan'] ?? null);
    $lain   = $bawaan === KertasPdf::A4 ? KertasPdf::F4 : KertasPdf::A4;

    $htmlButir .= '<a href="' . esc($b['href'], 'attr') . '" class="' . $kelasButir . '" role="menuitem" tabindex="-1" data-kertas-dasar="' . $bawaan . '"' . atribut_html($attr) . '>'
        . $ikonJenis('pdf') . '<span class="flex-1">' . esc($teks) . ' <span class="text-gray-500">' . esc(KertasPdf::LABEL[$bawaan]) . '</span></span><span class="text-xs text-gray-500" aria-hidden="true">.pdf</span></a>';
    $htmlButir .= '<a href="' . esc(KertasPdf::alamat($b['href'], $lain), 'attr') . '" class="' . $kelasButir . '" role="menuitem" tabindex="-1" data-kertas="' . $lain . '" data-kertas-dari>'
        . $ikonJenis('pdf') . '<span class="flex-1">' . esc($teks) . ' <span class="text-gray-500">' . esc(KertasPdf::LABEL[$lain]) . '</span></span><span class="text-xs text-gray-500" aria-hidden="true">.pdf</span></a>';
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
    'labelHtml' => $ikonSaja ? '' : esc($label) . ikon('chevron-down', 'size-4 shrink-0 text-gray-500'),
    'ikon'      => 'download',
    'varian'    => $varian ?? 'kedua',
    'ukuran'    => $ukuran ?? 'sedang',
    'kelas'     => trim(($ikonSaja ? 'px-0! size-11 lg:size-9 ' : '') . ($kelas ?? '')),
    'atribut'   => $atributTombol,
]);
?>
<div class="<?= esc(trim('relative inline-flex ' . ($wadah ?? ''))) ?>" data-menu-unduh<?= atribut_html($atribut ?? []) ?>>
    <?= $tombol ?>
    <div id="<?= $idMenu ?>" class="fixed z-50 w-max min-w-56 rounded-lg border border-gray-200 bg-white p-1 text-start shadow-lg" role="menu" aria-label="<?= esc($namaAksesibel ?? $label, 'attr') ?>" hidden data-menu-unduh-isi>
        <?= $htmlButir ?>
    </div>
</div>
