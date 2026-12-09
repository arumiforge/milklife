<?php
/**
 * Tombol atau tautan bergaya tombol (Flowbite Pro), target sentuh paling kecil 44 piksel.
 *
 *     komponen('tombol', ['label' => 'Daftarkan sekolah', 'href' => site_url('pendaftaran'), 'ikon' => 'arrow-right', 'ikonKanan' => true]);
 *     komponen('tombol', ['label' => 'Simpan', 'tipe' => 'submit']);
 *     komponen('tombol', ['label' => 'Hapus', 'varian' => 'bahaya-garis', 'ukuran' => 'kecil', 'tipe' => 'submit', 'atribut' => ['data-konfirmasi' => 'Hapus album ini?']]);
 *
 * Bentuk (K300 butir 1): bersudut 10 piksel, `utama` biru tua dan `oranye`
 * oranye-600 berlatar penuh, `kedua` putih bergaris abu-abu, `hantu` tanpa
 * garis. Sapuan kuas hanya dengan `'gaya' => 'kuas'`, khusus tombol pembuka
 * halaman depan.
 *
 * Tombol hapus dua gaya saja (K247 butir 1): `bahaya-garis` (garis merah, teks
 * merah, latar putih) untuk menghapus satu baris, `bahaya` (merah penuh) untuk
 * tindakan final. Semua ukuran paling sedikit 44 piksel tingginya; tambalan
 * `'kelas' => 'min-h-11'` tidak diperlukan lagi.
 *
 * @var string                     $label
 * @var string|null                $labelHtml HTML label yang sudah di-escape (misalnya label dengan `sr-only` atau
 *                                            lencana jumlah); bila diisi, menggantikan `label`
 * @var string|null                $labelKelas kelas pembungkus label, misalnya `hidden xl:inline` untuk label yang
 *                                            hanya tampil di layar lebar (beri `aria-label` lewat `atribut`)
 * @var string|null                $varian    utama (bawaan) | oranye | kedua | bahaya | bahaya-garis | hantu
 * @var string|null                $ukuran    sedang (bawaan) | kecil | besar | ringkas (sel tabel dan baris
 *                                            daftar: 44 px di layar sentuh, 36 px mulai `lg` dengan tetikus, K324)
 * @var string|null                $gaya      `kuas`: latar sapuan kuas G10-11 (hanya varian utama dan oranye;
 *                                            khusus pembuka halaman depan, K300 butir 1)
 * @var string|null                $ikon      nama ikon Lucide; di web publik hanya dipakai bila label
 *                                            kosong atau tersembunyi di layar kecil (`labelKelas`, K359)
 * @var bool|null                  $ikonKanan ikon di kanan label
 * @var string|null                $href      bila diisi, menjadi `<a>`
 * @var string|null                $tipe      button (bawaan) | submit | reset
 * @var bool|null                  $blok      selebar wadah
 * @var bool|null                  $nonaktif
 * @var string|null                $kelas     kelas tambahan
 * @var array<string, scalar|null> $atribut   atribut tambahan (`data-*`, `aria-*`, `id`, …)
 * @var bool|null                  $panel     gaya panel admin (K305 butir 5); bawaan: benar di halaman `admin/…`
 *
 * Gaya panel admin (F15-38): sudut 8 px, tinggi 44 px di ponsel dan 36 px
 * mulai `lg`, ikon 16 px di kiri teks berjarak 8 px; `utama` (dan `oranye`)
 * biru tua padat, `kedua` putih bergaris `gray-200`, `hantu` tanpa garis,
 * `bahaya-garis` putih bergaris merah muda berteks merah, `bahaya` merah padat.
 */

use App\Libraries\KelasTombol;

// Kelas satu sumber dengan tombol wizard (`Libraries/KelasTombol`, K247); varian utama dan oranye
// berlatar penuh dari kelas `tombol-utama-berart`, sapuan kuas hanya dengan `gaya` kuas (K300 butir 1).
$panel ??= KelasTombol::panel();

if ($panel) {
    $varian = KelasTombol::VARIAN_PANEL[$varian ?? 'utama'] ?? '';
    $ukuran = KelasTombol::UKURAN_PANEL[$ukuran ?? 'sedang'] ?? '';
} else {
    $kuas   = ($gaya ?? null) === 'kuas' && in_array($varian ?? 'utama', ['utama', 'oranye'], true);
    $varian = (KelasTombol::VARIAN[$varian ?? 'utama'] ?? '') . ($kuas ? ' ' . KelasTombol::KUAS : '');
    $ukuran = KelasTombol::UKURAN[$ukuran ?? 'sedang'] ?? '';
}

$kelasAkhir = trim(($panel ? KelasTombol::DASAR_PANEL : KelasTombol::DASAR) . ' '
    . $varian . ' ' . $ukuran . (($blok ?? false) ? ' w-full' : '')
    . (($nonaktif ?? false) ? ' pointer-events-none cursor-not-allowed opacity-60' : '') . ' ' . ($kelas ?? ''));

$isi = $labelHtml ?? esc($label ?? '');

if (! empty($labelKelas) && $isi !== '') {
    $isi = '<span class="' . esc($labelKelas) . '">' . $isi . '</span>';
}

// Web publik: tombol berteks tanpa ikon (F17-33, K359). Ikon tetap untuk
// tombol ikon saja (tanpa label) dan tombol yang labelnya tersembunyi di
// layar kecil (`labelKelas`); panel admin tidak berubah.
if (! $panel && $isi !== '' && empty($labelKelas)) {
    $ikon = null;
}

if (! empty($ikon)) {
    $kelasIkon = $panel ? KelasTombol::IKON_PANEL : '';
    $isi       = ($ikonKanan ?? false) ? $isi . ikon($ikon, $kelasIkon) : ikon($ikon, $kelasIkon) . $isi;
}

$atribut ??= [];
?>
<?php if (! empty($href)) : ?>
<a href="<?= esc($href) ?>" class="<?= esc($kelasAkhir) ?>"<?= atribut_html($atribut + (($nonaktif ?? false) ? ['aria-disabled' => 'true', 'tabindex' => '-1'] : [])) ?>><?= $isi ?></a>
<?php else : ?>
<button type="<?= esc($tipe ?? 'button') ?>" class="<?= esc($kelasAkhir) ?>"<?= atribut_html($atribut + ['disabled' => $nonaktif ?? false]) ?>><?= $isi ?></button>
<?php endif ?>
