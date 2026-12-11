<?php
/**
 * Juara satu nomor di kartu halaman Hasil dan bagian hasil halaman depan
 * (F17-33, K359): tabel kecil berkolom peringkat (angka 1–3 saja, tanpa
 * lencana berwarna), nama, dan sekolah. Nomor beregu: nama sekolah atau regu
 * saja, selebar dua kolom. Judul kolom hanya untuk pembaca layar. Kolom
 * peringkat selebar angkanya saja (F17-41, K367), nama dan sekolah berbagi sisanya.
 *
 * Kolom Prestasi di kanan (K404) bila baris membawa `prestasi_teks`
 * (`HasilLomba::juara()`, halaman Hasil), ditulis seperti Rekap juara
 * (`RekapJuara::teksPrestasi()`: "9,50", "2345 poin", tanpa tanda r). Supaya
 * nama tidak terpotong di tengah kata di ponsel, sekolah lalu ditulis di
 * bawah nama dalam satu kolom. Halaman depan tidak mengirimnya, jadi tetap
 * peringkat | nama | sekolah.
 *
 * @var list<array{peringkat: int|string, nama: string, sekolah?: string, prestasi_teks?: string, prestasi_poin?: bool, keterangan?: string|null, pasal?: string|null}> $juara
 * @var bool                                                             $beregu
 */

use App\Libraries\Hasil\RekapJuara;

$adaPrestasi = $juara !== [] && array_key_exists('prestasi_teks', $juara[0]);
?>
<table class="mt-3 w-full table-fixed text-sm" data-daftar-juara>
    <?php // Lebar kolom lewat colgroup: tabel table-fixed mengambil lebar dari baris pertama (judul pembaca layar), bukan dari sel isi (F17-41, K367). ?>
    <colgroup>
        <col class="w-8" data-kolom-peringkat>
        <col>
        <?php if (! $beregu && ! $adaPrestasi) : ?><col><?php endif ?>
        <?php if ($adaPrestasi) : ?><col class="w-20" data-kolom-prestasi><?php endif ?>
    </colgroup>
    <thead class="sr-only">
        <tr>
            <th scope="col">Peringkat</th>
            <th scope="col"><?= $beregu ? 'Sekolah atau regu' : ($adaPrestasi ? 'Nama dan sekolah' : 'Nama') ?></th>
            <?php if (! $beregu && ! $adaPrestasi) : ?><th scope="col">Sekolah</th><?php endif ?>
            <?php if ($adaPrestasi) : ?><th scope="col">Prestasi</th><?php endif ?>
        </tr>
    </thead>
    <tbody class="divide-y divide-gray-100">
        <?php foreach ($juara as $j) : ?>
            <tr data-juara="<?= (int) $j['peringkat'] ?>">
                <td class="py-2 pe-2 align-top font-bold tabular-nums text-gray-900"><?= (int) $j['peringkat'] ?></td>
                <?php if ($beregu) : ?>
                    <td class="py-2 align-top font-semibold break-words text-gray-900"><?= esc($j['nama']) ?></td>
                <?php elseif ($adaPrestasi) : ?>
                    <td class="py-2 align-top break-words"><span class="block font-semibold text-gray-900"><?= esc($j['nama']) ?></span><span class="block text-gray-600" data-sekolah-juara><?= esc($j['sekolah'] ?? '') ?></span></td>
                <?php else : ?>
                    <td class="py-2 pe-3 align-top font-semibold break-words text-gray-900"><?= esc($j['nama']) ?></td>
                    <td class="py-2 align-top break-words text-gray-600"><?= esc($j['sekolah'] ?? '') ?></td>
                <?php endif ?>
                <?php if ($adaPrestasi) : ?>
                    <?php /** @var array{prestasi_teks: string, prestasi_poin: bool, keterangan?: string|null, pasal?: string|null} $j */ ?>
                    <td class="py-2 ps-2 text-end align-top font-semibold tabular-nums break-words text-gray-900" data-prestasi-juara><?= esc(RekapJuara::teksPrestasi($j)) ?></td>
                <?php endif ?>
            </tr>
        <?php endforeach ?>
    </tbody>
</table>
