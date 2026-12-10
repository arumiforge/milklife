<?php
/**
 * Juara satu nomor di kartu halaman Hasil dan bagian hasil halaman depan
 * (F17-33, K359): tabel kecil berkolom peringkat (angka 1–3 saja, tanpa
 * lencana berwarna), nama, dan sekolah. Nomor beregu: nama sekolah atau regu
 * saja, selebar dua kolom. Judul kolom hanya untuk pembaca layar. Kolom
 * peringkat selebar angkanya saja (F17-41, K367), nama dan sekolah berbagi sisanya.
 *
 * @var list<array{peringkat: int|string, nama: string, sekolah?: string}> $juara
 * @var bool                                                             $beregu
 */
?>
<table class="mt-3 w-full table-fixed text-sm" data-daftar-juara>
    <?php // Lebar kolom lewat colgroup: tabel table-fixed mengambil lebar dari baris pertama (judul pembaca layar), bukan dari sel isi (F17-41, K367). ?>
    <colgroup>
        <col class="w-8" data-kolom-peringkat>
        <col>
        <?php if (! $beregu) : ?><col><?php endif ?>
    </colgroup>
    <thead class="sr-only">
        <tr>
            <th scope="col">Peringkat</th>
            <th scope="col"><?= $beregu ? 'Sekolah atau regu' : 'Nama' ?></th>
            <?php if (! $beregu) : ?><th scope="col">Sekolah</th><?php endif ?>
        </tr>
    </thead>
    <tbody class="divide-y divide-gray-100">
        <?php foreach ($juara as $j) : ?>
            <tr data-juara="<?= (int) $j['peringkat'] ?>">
                <td class="py-2 pe-2 align-top font-bold tabular-nums text-gray-900"><?= (int) $j['peringkat'] ?></td>
                <?php if ($beregu) : ?>
                    <td class="py-2 align-top font-semibold break-words text-gray-900"><?= esc($j['nama']) ?></td>
                <?php else : ?>
                    <td class="py-2 pe-3 align-top font-semibold break-words text-gray-900"><?= esc($j['nama']) ?></td>
                    <td class="py-2 align-top break-words text-gray-600"><?= esc($j['sekolah'] ?? '') ?></td>
                <?php endif ?>
            </tr>
        <?php endforeach ?>
    </tbody>
</table>
