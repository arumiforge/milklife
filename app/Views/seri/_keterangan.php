<?php
/**
 * Keterangan terlipat (K313): teks penjelasan halaman publik (cara babak
 * berlanjut, arti Q, catatan heat atau lintasan, petunjuk pakai) tidak tampil
 * terbuka, tetapi di `<details>` yang tertutup bawaan. Bekerja tanpa
 * JavaScript; `<summary>` bisa difokus papan ketik dan dibacakan pembaca
 * layar. Label pendek satu baris dan pesan keadaan kosong tetap terbuka.
 * Dipakai halaman Jadwal, halaman babak `/jadwal/<id>`, dan Peserta (F15-33).
 *
 *     <?= view('seri/_keterangan', ['isi' => '<p>Q berarti lolos.</p>', 'kelas' => 'mt-2'], ['saveData' => false]) ?>
 *
 * @var string      $isi   HTML yang sudah di-escape
 * @var string|null $judul judul tombol, bawaan "Keterangan"
 * @var string|null $kelas kelas tambahan pembungkus, misalnya jarak `mt-2`
 */
// ikon-sprite: info chevron-down
?>
<details class="keterangan-lipat group <?= esc($kelas ?? '', 'attr') ?>" data-keterangan>
    <summary class="inline-flex min-h-11 cursor-pointer list-none items-center gap-1.5 rounded-lg text-sm font-semibold text-primary-700 hover:underline focus:outline-none focus-visible:ring-4 focus-visible:ring-primary-300 [&::-webkit-details-marker]:hidden"><?= ikon('info', 'size-4 shrink-0') ?><?= esc($judul ?? 'Keterangan') ?><?= ikon('chevron-down', 'size-4 shrink-0 transition-transform group-open:rotate-180') ?></summary>
    <div class="mt-1 space-y-1 text-sm text-gray-600" data-isi-keterangan><?= $isi ?></div>
</details>
