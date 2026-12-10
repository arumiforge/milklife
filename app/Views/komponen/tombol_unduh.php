<?php
/**
 * Tombol unduh ikon saja (F11-10, K174 butir 8, juga K175 butir 7): ikon
 * lembar kerja untuk Excel (satu jenis ikon Excel, K247), ikon PDF untuk PDF,
 * ikon arsip untuk ZIP, dan ikon gambar untuk JPG. Dipakai panel admin dan hasil
 * publik (F11-13). Teksnya muncul sebagai label kecil saat kursor di atas
 * tombol, saat tombol difokus papan ketik, atau selama ditekan (`:active`,
 * cukup CSS); klik kursor dan Enter langsung mengunduh. Di layar sentuh
 * (K177) ketukan pertama pada label tertutup hanya membuka label
 * (`data-tampil-label`) dan ketukan berikutnya mengunduh; diatur
 * `aset/js/tombol-unduh.js`, dimuat tata letak admin dan publik. Nama
 * aksesibel tetap lengkap lewat `aria-label`; label kecil `aria-hidden`.
 *
 *     komponen('tombol_unduh', ['jenis' => 'excel', 'href' => site_url('admin/atlet/excel'), 'atribut' => ['id' => 'excel-atlet']]);
 *     komponen('tombol_unduh', ['jenis' => 'pdf', 'href' => …, 'label' => 'Unduh PDF daftar seri Sabtu']);
 *
 * Label kecil ditambatkan ke tepi kanan tombol (`tambat` `akhir`, untuk
 * tombol di sisi kanan), tepi kiri (`awal`, untuk tombol di sisi kiri), atau
 * tengah tombol (`tengah`, untuk deret rata tengah seperti hasil publik) dan
 * baru ikut tata letak saat tampil, jadi tidak membuat halaman bergulir
 * mendatar dan tidak terpotong tepi layar.
 *
 * Semua tombol unduh Excel/ZIP/JPG di panel admin memakai komponen ini
 * (K247 butir 1), kecuali unduhan besar sekali jalan (Cadangan, BIB semua
 * sekolah) dan deret tombol yang hanya dibedakan teksnya (flyer JPG per
 * kelompok umur di Klasemen).
 *
 * @var string                     $jenis   excel | pdf | zip | jpg
 * @var string                     $href
 * @var string|null                $label   nama aksesibel lengkap; bawaan "Unduh Excel"/"Unduh PDF"/"Unduh ZIP"/"Unduh JPG"
 * @var string|null                $teks    teks label kecil; bawaan sama dengan `label` bawaan jenisnya
 * @var string|null                $kelas   kelas tambahan
 * @var string|null                $tambat  akhir (bawaan) | awal | tengah: tempat label kecil ditambatkan
 * @var array<string, scalar|null> $atribut atribut tambahan (`id`, `data-*`, …)
 * @var bool|null                  $panel   gaya panel admin; bawaan: benar di halaman `admin/…`
 *
 * Web publik (F17-39, K365): ikon berwarna saja, tanpa garis dan latar
 * tombol; latar abu tipis hanya saat disentuh kursor, area sentuh tetap 44 px.
 *
 * Gaya panel admin (K305 butir 5, F15-38): putih bergaris `gray-200`, ikon
 * abu-abu tua (tanpa hijau Excel dan merah PDF), 44 px di ponsel dan 36 px
 * mulai `lg`. Di panel, unduhan beberapa format untuk data yang sama memakai
 * satu tombol Unduh bermenu (`komponen('menu_unduh')`); tombol ikon ini
 * tinggal untuk aksi baris dan unduhan satu format.
 */

use App\Libraries\KelasTombol;

$panel ??= KelasTombol::panel();
$jenis   = in_array($jenis ?? '', ['excel', 'pdf', 'zip', 'jpg'], true) ? $jenis : 'excel';
$bawaan  = ['excel' => 'Unduh Excel', 'pdf' => 'Unduh PDF', 'zip' => 'Unduh ZIP', 'jpg' => 'Unduh JPG'][$jenis];
$label ??= $bawaan;
$teks  ??= $bawaan;
$warna   = $panel ? 'text-gray-700' : ['excel' => 'text-green-700', 'pdf' => 'text-red-700', 'zip' => 'text-primary-700', 'jpg' => 'text-oranye-700'][$jenis];
$atribut = ($atribut ?? []) + ['aria-label' => $label, 'data-tombol-unduh' => $jenis];
$tambat  = ['awal' => 'start-0', 'tengah' => 'left-1/2 -translate-x-1/2'][$tambat ?? ''] ?? 'end-0';

// Web publik: ikon saja tanpa bingkai tombol, latar tipis hanya saat disentuh kursor (F17-39, K365).
$kelasAkhir = trim('group/unduh relative inline-flex shrink-0 items-center justify-center rounded-lg focus:outline-none focus:ring-4 focus:ring-gray-100 '
    . ($panel ? 'size-11 border border-gray-200 bg-white hover:bg-gray-50 lg:size-9 ' : 'size-11 hover:bg-gray-100 ') . $warna . ' ' . ($kelas ?? ''));
$ukuranIkon = $panel ? 'size-5' : 'size-7';
// ikon-sprite: file-spreadsheet file-archive image-down
?>
<a href="<?= esc($href ?? '#') ?>" class="<?= esc($kelasAkhir) ?>"<?= atribut_html($atribut) ?>>
    <?php if ($jenis === 'pdf') : ?>
        <svg class="ikon <?= $ukuranIkon ?>" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" data-ikon-pdf><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><text x="12" y="17.5" text-anchor="middle" font-size="6.5" font-weight="800" font-family="inherit" fill="currentColor" stroke="none">PDF</text></svg>
    <?php else : ?>
        <?= ikon(['zip' => 'file-archive', 'jpg' => 'image-down'][$jenis] ?? 'file-spreadsheet', $ukuranIkon) ?>
    <?php endif ?>
    <span class="pointer-events-none absolute <?= $tambat ?> bottom-full z-30 mb-1.5 hidden whitespace-nowrap rounded-md bg-gray-900 px-2 py-1 text-xs font-semibold text-white shadow-lg group-hover/unduh:block group-focus-visible/unduh:block group-active/unduh:block group-data-tampil-label/unduh:block" aria-hidden="true"><?= esc($teks) ?></span>
</a>
