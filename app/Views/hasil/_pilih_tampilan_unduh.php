<?php
/**
 * Pilihan tampilan unduhan hasil (F17-33, K359; `TampilanHasil`): kotak
 * **Babak** (Semua babak / Final saja), **Heat** (Per heat dan gabungan /
 * Gabungan saja), **Baris** (Semua peserta / 8 besar / Juara 1–3), dan
 * centang **Tanpa tanda lolos**. Dipasang sebagai `?tahap=&heat=&baris=&lolos=`
 * ke tautan unduhan di dalam `#<sasaran>` oleh `aset/js/pilih-babak-unduh.js`;
 * dengan `nama`, kotak juga ikut terkirim sebagai isian formulir GET (Buku
 * Lomba). Tanpa skrip, unduhan lengkap.
 *
 * `padat` (halaman publik): kotak-kotak di dalam tombol buka-tutup
 * "Pilihan isi" supaya baris unduhan tetap ringkas; saat dibuka, panelnya
 * mengisi baris sendiri di bawah tombol.
 *
 *     <?= view('hasil/_pilih_tampilan_unduh', ['sasaran' => 'unduh-buku-hasil', 'id' => 'tampilan-buku']) ?>
 *
 * @var string    $sasaran id pembungkus tautan unduhan (boleh beberapa, dipisah spasi)
 * @var string    $id      awalan id kotak
 * @var bool|null $padat   di dalam tombol buka-tutup
 * @var bool|null $final   tampilkan kotak Babak (bawaan ya; unduhan nomor memakai pilihan babaknya sendiri)
 * @var bool|null $heat    tampilkan kotak Heat (bawaan ya)
 * @var bool|null $lolos   tampilkan centang Tanpa tanda lolos (bawaan ya)
 * @var string|null $akhir akhiran alamat yang diubah (bawaan `pdf`; unduhan nomor `pdf|excel`)
 * @var bool|null $nama    beri atribut `name` (formulir)
 */

use App\Libraries\Hasil\TampilanHasil;

$akhir ??= 'pdf';
$padat   = ! empty($padat);
$kelas   = str_replace('w-full', 'w-full sm:w-auto', kelas_isian()) . ' py-2 pe-8 lg:min-h-9';
$label   = 'block text-sm font-semibold text-gray-700 mb-1';
$atribut = static fn (string $param): string => ' data-pilih-babak-unduh="' . esc($sasaran, 'attr') . '" data-pilih-param="' . $param . '" data-pilih-akhir="' . esc($akhir, 'attr') . '"' . (empty($nama) ? '' : ' name="' . $param . '"');

$kotak = static fn (string $param, string $judul, array $pilihan): string => '<div>'
    . '<label for="' . esc($id . '-' . $param, 'attr') . '" class="' . $label . '">' . esc($judul) . '</label>'
    . '<select id="' . esc($id . '-' . $param, 'attr') . '" class="' . $kelas . '"' . $atribut($param) . ' data-pilih-tampilan="' . $param . '">'
    . implode('', array_map(static fn (string $nilai, string $teks): string => '<option value="' . esc($nilai, 'attr') . '">' . esc($teks) . '</option>', array_keys($pilihan), $pilihan))
    . '</select></div>';

$isi = (($final ?? true) ? $kotak(TampilanHasil::PARAM_TAHAP, 'Babak', ['' => 'Semua babak', TampilanHasil::TAHAP_FINAL => 'Final saja']) : '')
    . (($heat ?? true) ? $kotak(TampilanHasil::PARAM_HEAT, 'Heat', ['' => 'Per heat dan gabungan', TampilanHasil::HEAT_GABUNGAN => 'Gabungan saja']) : '')
    . $kotak(TampilanHasil::PARAM_BARIS, 'Baris', ['' => 'Semua peserta', TampilanHasil::BARIS_DELAPAN => '8 besar', TampilanHasil::BARIS_JUARA => 'Juara 1–3'])
    . (($lolos ?? true) ? '<label class="flex min-h-11 items-center gap-2 text-sm font-semibold text-gray-700 lg:min-h-9 sm:self-end">'
        . '<input type="checkbox" id="' . esc($id . '-lolos', 'attr') . '" value="' . TampilanHasil::LOLOS_TANPA . '" class="size-5 rounded border-gray-300 text-primary-700 focus:ring-primary-300"' . $atribut(TampilanHasil::PARAM_LOLOS) . ' data-pilih-tampilan="lolos">'
        . 'Tanpa tanda lolos (Q/q)</label>' : '');
$bantu = '8 besar dan Juara 1–3 hanya mencetak tabel gabungan; Juara 1–3 hanya dari final.';

// ikon-sprite: sliders-horizontal chevron-down
?>
<?php if ($padat) : ?>
    <?php // Terbuka di baris sendiri (bukan melayang) supaya tidak terpotong bagian judul halaman. ?>
    <details class="group/tampilan open:basis-full" data-pilih-tampilan-wadah>
        <summary class="inline-flex min-h-11 cursor-pointer list-none items-center gap-2 rounded-lg border border-gray-300 bg-white px-3 text-sm font-semibold text-gray-800 hover:bg-gray-50 lg:min-h-9 [&::-webkit-details-marker]:hidden">
            <?= ikon('sliders-horizontal', 'size-4 shrink-0 text-gray-500') ?>Pilihan isi<?= ikon('chevron-down', 'size-4 shrink-0 opacity-60 group-open/tampilan:rotate-180') ?>
        </summary>
        <div class="mx-auto mt-2 flex max-w-3xl flex-wrap items-end justify-center gap-3 rounded-xl border border-gray-200 bg-white p-4 text-start shadow-sm" role="group" aria-label="Pilihan isi unduhan">
            <?= $isi ?>
            <p class="basis-full text-center text-xs text-gray-600"><?= esc($bantu) ?></p>
        </div>
    </details>
<?php else : ?>
    <div class="flex flex-wrap items-end gap-3" role="group" aria-label="Pilihan isi unduhan" data-pilih-tampilan-wadah>
        <?= $isi ?>
        <p class="basis-full text-sm text-gray-600"><?= esc($bantu) ?></p>
    </div>
<?php endif ?>
