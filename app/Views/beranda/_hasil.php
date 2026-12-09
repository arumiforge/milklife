<?php
/**
 * Bagian hasil halaman depan (`#hasil`, F9-03): nomor yang paling akhir
 * diterbitkan beserta juara I–III Final-nya, dan juara umum I–III per
 * jenjang (seperti poster "Juara umum"). Hanya nomor yang hasilnya sudah
 * diterbitkan panitia; bagian tidak tampil sebelum ada yang terbit
 * (`IsiHalamanDepan::hasilTerbaru()` = `null`).
 *
 * Istilah (F15-13): "Juara umum", kelompok umur (KU), dan kata kategori di
 * nama nomor memakai label web Pengaturan > Istilah.
 *
 * Klasemen sementara (F17-10, K337): selama belum final kartu berjudul
 * "Klasemen sementara" berisi tiga teratas, tanpa sebutan juara umum, tanpa
 * piala dan gambar medali (angka 1–3 saja, F17-29, K354), dan tanpa
 * keterangan "Pertandingan masih berlangsung …" (penjelasannya di Bantuan,
 * F17-33, K359). Satu klasemen: kartunya di tengah.
 *
 * Juara tiap nomor "Baru diterbitkan" berkolom peringkat (angka) | nama |
 * sekolah (`hasil/_juara_kartu`), tanpa lencana "Juara I" berwarna; tombol
 * tanpa ikon (F17-33, K359).
 *
 * Mode arsip (F15-03, `$arsip`): judul "Juara umum" dan kartu juara umum per
 * jenjang saja, tanpa daftar "Baru diterbitkan"; bagian ini tepat di bawah pembuka.
 *
 * @var bool|null $arsip
 * @var array{nomor: list<array{id: int, nama: string, kelompok_umur: string, beregu: bool, juara: list<array{peringkat: int, nama: string, sekolah: string}>}>, juara_umum: list<array{kunci: string, label: string, baris: list<array<string, mixed>>}>, metode: string}|null $hasilTerbaru
 */

if ($hasilTerbaru === null) {
    return;
}

$arsip  = (bool) ($arsip ?? false);
$medali = App\Libraries\Hasil\Klasemen::NAMA_MEDALI;

// Istilah (F15-13): "KU" di nama kelompok umur ("KU 8 dan KU 10") dan kata
// kategori pertama di nama nomor ("Lari 60 m putra"), hanya di tampilan.
$ku        = static fn (string $nama): string => (string) preg_replace_callback('/(?<![\p{L}\d])KU(?=\s|\d|$)/u', static fn (array $m): string => App\Libraries\Istilah::kelompokUmur($m[0]), $nama);
$namaNomor = static fn (string $nama): string => (string) preg_replace_callback(
    '/(?<=\s)(putra|putri|mixed)(?=\s|$)/iu',
    static fn (array $m): string => App\Libraries\Istilah::atau(['putra' => 'putra', 'putri' => 'putri', 'mixed' => 'mix'][mb_strtolower($m[0])], $m[0]),
    $nama,
    1,
);
?>
<section id="hasil" class="scroll-mt-20 bg-white" aria-labelledby="judul-hasil"<?= $arsip ? ' data-hasil-arsip' : '' ?>>
    <div class="mx-auto max-w-screen-xl px-4 py-12 sm:py-16">
        <div class="flex flex-col items-center gap-4 text-center">
            <div>
                <p class="judul-tampilan" lang="en" aria-hidden="true" data-judul-inggris><?= $arsip ? 'Champions' : 'Results' ?></p>
                <h2 id="judul-hasil" class="judul-keterangan mt-2"><?= $arsip ? esc(App\Libraries\Istilah::web('juara_umum')) . ' tiap jenjang' : (in_array(true, array_column($hasilTerbaru['juara_umum'], 'sementara'), true) ? 'Hasil dan klasemen <span class="keadaan-judul" data-keadaan-judul>sementara</span>' : 'Hasil dan juara umum terbaru') ?></h2>
            </div>
            <?php // Dua tombol berteks tanpa ikon, membungkus di ponsel (F17-33, K359; menggantikan deret ikon K175). ?>
            <div class="flex flex-wrap justify-center gap-2" data-tautan-hasil>
                <?= komponen('tombol', ['label' => 'Lihat semua hasil', 'href' => site_url('hasil'), 'varian' => 'kedua']) ?>
                <?= komponen('tombol', ['label' => 'Lihat klasemen sekolah', 'href' => site_url('hasil/klasemen'), 'varian' => 'kedua']) ?>
            </div>
        </div>

        <?php if ($hasilTerbaru['juara_umum'] !== []) : ?>
            <?php // Satu klasemen: kartu di tengah; dua: dua kolom; tiga atau lebih: tiga kolom (F17-29, K354). ?>
            <div class="mt-8 grid gap-5 <?= match (true) { count($hasilTerbaru['juara_umum']) >= 3 => 'lg:grid-cols-3', count($hasilTerbaru['juara_umum']) === 2 => 'lg:grid-cols-2', default => 'mx-auto max-w-xl' } ?>" data-hasil-juara-umum="<?= count($hasilTerbaru['juara_umum']) ?>">
                <?php
                // Gambar G9-06 bila berkasnya ada (F9-19): piala di judul, medali menggantikan kotak peringkat 1–3.
                $piala  = gambar_opsional('layar/piala.webp', ['class' => 'size-7 shrink-0 object-contain', 'data-piala-juara-umum' => true]);
                ?>
                <?php foreach ($hasilTerbaru['juara_umum'] as $jenjang) : ?>
                    <?php $sementara = ! empty($jenjang['sementara']); ?>
                    <article class="rounded-2xl bg-primary-900 p-5 text-white shadow-angkat" aria-labelledby="hasil-umum-<?= esc($jenjang['kunci'], 'attr') ?>">
                        <h3 id="hasil-umum-<?= esc($jenjang['kunci'], 'attr') ?>" class="flex items-center gap-2 text-lg font-extrabold"><?php // Piala dan medali hanya setelah juara umum ditetapkan (F17-29, K354); selama sementara, keadaannya tipis di kanan (F17-33, K359). ?><?php if ($sementara) : ?>Klasemen <?= esc($ku($jenjang['label'])) ?> <span class="keadaan-judul ms-auto text-langit-200" data-keadaan-judul>sementara</span><?php else : ?><?= $piala !== '' ? $piala : ikon('medal', 'text-oranye-400') ?><?= esc(App\Libraries\Istilah::web('juara_umum')) ?> <?= esc($ku($jenjang['label'])) ?><?php endif ?></h3>
                        <ol class="mt-4 space-y-2">
                            <?php foreach ($jenjang['baris'] as $b) : ?>
                                <li class="flex items-center gap-3 rounded-xl bg-white/10 p-3">
                                    <?php $gambarMedali = ! $sementara && isset($medali[(int) $b['peringkat']]) ? gambar_opsional('layar/medali-' . $medali[(int) $b['peringkat']] . '.webp', ['class' => 'size-9 shrink-0 object-contain', 'data-medali-juara-umum' => (int) $b['peringkat']]) : ''; ?>
                                    <?php if ($gambarMedali !== '') : ?>
                                        <?= $gambarMedali ?><span class="sr-only"><?= (int) $b['peringkat'] ?>.</span>
                                    <?php else : ?>
                                        <span class="w-9 shrink-0 text-center font-tampilan text-3xl font-extrabold text-langit-300"><?= (int) $b['peringkat'] ?><span class="sr-only">.</span></span>
                                    <?php endif ?>
                                    <span class="min-w-0 flex-1 font-bold break-words"><?= esc($b['sekolah']) ?></span>
                                    <?php if (($hasilTerbaru['metode'] ?? '') === 'poin') : ?>
                                        <span class="shrink-0 text-sm text-primary-100" data-poin><span class="font-extrabold text-white"><?= (int) $b['poin'] ?></span> poin</span>
                                    <?php else : ?>
                                        <span class="shrink-0 text-sm text-primary-100"><span class="font-extrabold text-white"><?= (int) $b['emas'] ?></span><span class="sr-only"> juara I,</span> · <?= (int) $b['perak'] ?><span class="sr-only"> juara II,</span> · <?= (int) $b['perunggu'] ?><span class="sr-only"> juara III</span></span>
                                    <?php endif ?>
                                </li>
                            <?php endforeach ?>
                        </ol>
                    </article>
                <?php endforeach ?>
            </div>
        <?php endif ?>

        <?php if (! $arsip && $hasilTerbaru['nomor'] !== []) : ?>
            <h3 class="mt-10 text-xl font-bold text-gray-900">Baru diterbitkan</h3>
            <ul class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4" data-hasil-terbaru>
                <?php foreach ($hasilTerbaru['nomor'] as $n) : ?>
                    <li class="flex flex-col rounded-2xl border border-gray-200 bg-white p-5 shadow-lembut" data-hasil-nomor="<?= (int) $n['id'] ?>">
                        <p class="text-sm font-semibold text-oranye-700"><?= esc($ku($n['kelompok_umur'])) ?></p>
                        <h4 class="text-lg font-bold text-primary-900"><?= esc($namaNomor($n['nama'])) ?></h4>
                        <?php if ($n['juara'] === []) : ?>
                            <p class="mt-2 text-sm text-gray-600">Juara belum ditetapkan. Lihat hasil semua babak.</p>
                        <?php else : ?>
                            <?= view('hasil/_juara_kartu', ['juara' => $n['juara'], 'beregu' => $n['beregu']], ['saveData' => false]) ?>
                        <?php endif ?>
                        <a href="<?= site_url('hasil/' . $n['id']) ?>" class="mt-auto inline-flex min-h-11 items-center gap-1 pt-3 text-sm font-semibold text-primary-700 hover:underline">Lihat hasil<span class="sr-only"> <?= esc($namaNomor($n['nama']) . ' ' . $ku($n['kelompok_umur'])) ?></span><?= ikon('arrow-right', 'size-4') ?></a>
                    </li>
                <?php endforeach ?>
            </ul>
        <?php endif ?>
    </div>
</section>
