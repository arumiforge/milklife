<?php
/**
 * Tombol PDF dengan pilihan kertas (F14-04, K241): satu tombol "PDF" membuka
 * menu kecil "F4 (215 × 330 mm)" dan "A4". Pilihan terakhir diingat peramban
 * (`localStorage` `milklife-kertas-pdf`) dan ditandai centang di menu; tanpa
 * pilihan tersimpan, yang ditandai kertas bawaan dokumennya (`bawaan`).
 * Perilakunya di `aset/js/tombol-pdf.js` (dimuat tata letak admin dan publik):
 * klik, Enter, Spasi, atau panah bawah membuka menu; panah atas/bawah, Home,
 * dan End berpindah pilihan; Esc menutup dan kembali ke tombol. Menu dibuka
 * di atas halaman (`position: fixed`), jadi tidak terpotong tabel bergeser.
 *
 * Tanpa JavaScript, tombolnya tautan biasa ke kertas bawaan server. Alamat
 * pilihan dibaca dari `href` tombol saat menu dibuka, jadi skrip lain yang
 * mengubah alamat tombol (saringan tabel, wizard) tetap ikut.
 *
 * Tombol pemicu, salah satu:
 * - bawaan: tombol unduh ikon saja (`komponen('tombol_unduh')` jenis `pdf`)
 *   dengan `label`, `tambat`, `kelas`, `atribut`;
 * - `tombol`: tombol berteks (`komponen('tombol')`), tanpa `href`;
 * - `pemicu`: HTML tautan sendiri (`<a …>`); `href`-nya boleh diisi skrip lain.
 *
 *     komponen('tombol_pdf', ['href' => site_url('admin/klasemen/pdf')]);
 *     komponen('tombol_pdf', ['href' => site_url('jadwal/2026-12-09/pdf'), 'tombol' => ['label' => 'Unduh jadwal (PDF)', 'varian' => 'kedua', 'ikon' => 'download']]);
 *     komponen('tombol_pdf', ['bawaan' => 'f4', 'pemicu' => '<a class="…" id="cetak-bukti" target="_blank" rel="noopener">Cetak bukti</a>']);
 *
 * @var string|null                $href    alamat PDF tanpa `kertas` (kertas bawaan server)
 * @var string|null                $bawaan  kertas bawaan dokumen: a4 (bawaan) | f4
 * @var array<string, mixed>|null  $tombol  data `komponen('tombol')`
 * @var string|null                $pemicu  HTML tautan pemicu buatan sendiri
 * @var string|null                $label   nama aksesibel tombol ikon (bawaan "Unduh PDF")
 * @var string|null                $tambat  tambatan label kecil tombol ikon: akhir | awal | tengah
 * @var string|null                $kelas   kelas tambahan tombol ikon
 * @var array<string, scalar|null> $atribut atribut tambahan tombol ikon
 * @var string|null                $wadah   kelas tambahan pembungkus
 */

use App\Libraries\KertasPdf;

$bawaan = KertasPdf::sah($bawaan ?? null);
$href ??= null;

if (isset($pemicu)) {
    $htmlPemicu = (string) preg_replace('/^\s*<a\b/', '<a data-tombol-pdf-pemicu', $pemicu, 1);
} elseif (isset($tombol)) {
    $htmlPemicu = komponen('tombol', ['href' => $href] + $tombol + ['atribut' => []]);
    $htmlPemicu = (string) preg_replace('/^\s*<a\b/', '<a data-tombol-pdf-pemicu', $htmlPemicu, 1);
} else {
    $htmlPemicu = komponen('tombol_unduh', [
        'jenis'   => 'pdf',
        'href'    => $href,
        'label'   => $label ?? null,
        'tambat'  => $tambat ?? null,
        'kelas'   => $kelas ?? null,
        'atribut' => ($atribut ?? []) + ['data-tombol-pdf-pemicu' => true],
    ]);
}

$blok = isset($tombol) && ! empty($tombol['blok']);
?>
<div class="<?= esc(trim('relative ' . ($blok ? 'flex w-full' : 'inline-flex') . ' ' . ($wadah ?? ''))) ?>" data-tombol-pdf data-kertas-bawaan="<?= $bawaan ?>">
    <?= $htmlPemicu ?>
    <div class="fixed z-50 w-max min-w-48 rounded-lg border border-gray-200 bg-white p-1 text-start shadow-lg" role="menu" aria-label="Ukuran kertas PDF" hidden data-tombol-pdf-menu>
        <p class="px-3 pb-1 pt-1.5 text-xs font-semibold text-gray-500" aria-hidden="true">Ukuran kertas</p>
        <?php foreach (KertasPdf::LABEL as $kertas => $teks) : ?>
            <a<?= $href !== null && $href !== '' ? ' href="' . esc(KertasPdf::alamat($href, $kertas), 'attr') . '"' : '' ?> class="group/kertas flex min-h-11 items-center gap-2 rounded-md px-3 text-sm font-semibold text-gray-900 hover:bg-gray-100 focus:bg-gray-100 focus:outline-none" role="menuitemradio" aria-checked="<?= $kertas === $bawaan ? 'true' : 'false' ?>" tabindex="-1" data-kertas="<?= $kertas ?>">
                <?= ikon('check', 'size-4 shrink-0 text-primary-700 invisible group-aria-checked/kertas:visible') ?>
                <?= esc($teks) ?>
            </a>
        <?php endforeach ?>
    </div>
</div>
