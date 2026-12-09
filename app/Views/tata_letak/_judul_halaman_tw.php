<?php
/**
 * Pita judul halaman publik bertampilan baru (F9-03): latar gradien merek,
 * ikon, `<h1>`, keterangan, dan tombol tindakan opsional. Dipakai semua
 * halaman publik (K247 butir 3, F14-10): Unduhan, Hasil, Klasemen, Rekor,
 * Galeri, Cek Pendaftaran, Pendaftaran, Jadwal, Daftar heat, Peserta,
 * Bantuan, dan Tampilan videotron.
 *
 * F10-09: judul editorial Inggris (`inggris`) tampil besar di atas `<h1>`
 * Indonesia (`tata_letak/_judul_editorial`, K153), tanpa alis (K164).
 *
 *     view('tata_letak/_judul_halaman_tw', ['inggris' => 'Downloads', 'judul' => 'Unduhan', 'ikon' => 'download'], ['saveData' => false]);
 *
 * @var string      $judul      judul Indonesia (`<h1>`)
 * @var string|null $inggris    judul editorial Inggris (F10-09)
 * @var string      $ikon       nama ikon Lucide
 * @var string|null $id         atribut `id` `<h1>` (untuk `aria-labelledby`, F14-10)
 * @var string|null $teks       data singkat di bawah judul (di-escape), misalnya keadaan pendaftaran
 *                              atau jadwal babak; bukan kalimat penjelasan (penjelasan hanya di
 *                              Bantuan dan FAQ). Kosong: tidak ada `<p>`
 * @var string|null $keadaan    keadaan singkat di kanan judul, misalnya "sementara" (F17-33, K359)
 * @var list<array{0: string, 1?: string|null}>|null $jejak jejak halaman `[label, alamat]` dari
 *                              Beranda sampai halaman ini (butir terakhir tanpa alamat), selalu di
 *                              kiri atas pita walau judulnya di tengah (K175); menggantikan `kembali`
 * @var string|null $kembali    alamat tautan kembali (opsional; subhalaman memakai `jejak`, K247)
 * @var string|null $labelKembali
 * @var string|null $aksi       HTML tombol (sudah di-escape pemanggil)
 * @var string|null $isi        HTML tambahan di bawah keterangan dan tombol, misalnya kotak
 *                              cari Bantuan atau saringan Peserta (sudah di-escape pemanggil, F14-10)
 * @var string|null $gambar     ilustrasi G9-09 relatif `public/aset/gambar/` (misalnya `judul/hasil.webp`),
 *                              di kanan pita mulai `md`; tidak dirender bila berkasnya belum ada (F9-19)
 * @var string|null $kepala     alamat gambar lebar (kepala G10-07 Bantuan) di separuh kanan pita
 *                              mulai `md`, tepi kirinya memudar (F10-10); menggantikan `gambar`
 *
 * F12-04 (K199 butir 1): bila ilustrasi tampil di kanan, judul editorial,
 * keterangan, dan tombol rata kiri mulai `md` (`data-judul-berilustrasi`,
 * gaya di blok F12-04 `masukan.css`). Di ponsel ilustrasi disembunyikan, jadi
 * judul tetap rata tengah seperti pita tanpa ilustrasi (K167).
 *
 * F14-10 (K254): tautan jejak setinggi 44 px untuk jari; isi `isi` selalu
 * rata kiri dan selebar kolom judul.
 */

$kepala ??= null;
$ilustrasi = $kepala !== null || empty($gambar) ? '' : gambar_opsional($gambar, ['class' => 'h-36 w-auto lg:h-44']);
$berGambar = $ilustrasi !== '' || $kepala !== null;
?>
<div class="latar-merek relative overflow-hidden border-b border-gray-200/70" data-pita-judul>
    <?php if ($kepala !== null) : ?>
        <?php // Kepala lebar hanya di separuh kanan, tepi kirinya memudar supaya tidak menimpa judul (F10-10). ?>
        <img src="<?= esc($kepala, 'attr') ?>" alt="" class="pointer-events-none absolute inset-y-0 end-0 hidden h-full w-1/2 object-cover object-right [mask-image:linear-gradient(to_right,transparent,black_35%)] md:block" width="1920" height="480" loading="lazy" decoding="async" data-kepala-judul>
    <?php endif ?>
    <?php if (! empty($jejak)) : ?>
        <nav class="relative mx-auto max-w-screen-xl px-4 pt-2 text-left text-sm sm:pt-3" aria-label="Jejak halaman" data-jejak-publik>
            <ol class="flex flex-wrap items-center gap-x-1.5">
                <?php foreach ($jejak as $i => $butirJejak) : ?>
                    <li class="flex min-w-0 items-center gap-1.5">
                        <?php if ($i > 0) : ?><?= ikon('chevron-right', 'size-3.5 shrink-0 text-gray-400') ?><?php endif ?>
                        <?php if (($butirJejak[1] ?? null) !== null && $i < count($jejak) - 1) : ?>
                            <a href="<?= esc($butirJejak[1], 'attr') ?>" class="inline-flex min-h-11 items-center font-semibold text-primary-700 hover:underline"><?= esc($butirJejak[0]) ?></a>
                        <?php else : ?>
                            <span class="inline-flex min-h-11 min-w-0 items-center font-semibold break-words text-gray-700" aria-current="page"><?= esc($butirJejak[0]) ?></span>
                        <?php endif ?>
                    </li>
                <?php endforeach ?>
            </ol>
        </nav>
    <?php endif ?>
    <div class="relative mx-auto max-w-screen-xl px-4 <?= empty($jejak) ? 'py-8 sm:py-12' : 'pb-8 pt-2 sm:pb-12 sm:pt-4' ?><?= $berGambar ? ' md:flex md:items-center md:gap-8' : '' ?><?= ! $berGambar && ! empty($inggris) ? ' text-center' : '' ?>"<?= $berGambar ? ' data-judul-berilustrasi' : '' ?>>
        <?php if ($berGambar) : ?><div class="min-w-0 md:flex-1<?= $kepala !== null ? ' md:max-w-[48%]' : '' ?><?= empty($inggris) ? '' : ' text-center md:text-start' ?>"><?php endif ?>
        <?php if (! empty($kembali)) : ?>
            <a href="<?= esc($kembali, 'attr') ?>" class="mb-3 inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-primary-700 hover:underline" data-tautan-kembali><?= ikon('arrow-left', 'size-4') ?><?= esc($labelKembali ?? 'Kembali') ?></a>
        <?php endif ?>
        <?= view('tata_letak/_judul_editorial', ['judul' => $judul, 'inggris' => $inggris ?? null, 'ikon' => $ikon, 'id' => $id ?? null, 'keadaan' => $keadaan ?? null], ['saveData' => false]) ?>
        <?php if (! empty($teks)) : ?>
            <p class="mt-3 max-w-3xl text-base text-gray-700 sm:text-lg<?= ! $berGambar && ! empty($inggris) ? ' mx-auto' : '' ?>"><?= esc($teks) ?></p>
        <?php endif ?>
        <?php if (! empty($aksi)) : ?>
            <div class="mt-5 flex flex-wrap gap-2<?= empty($inggris) ? '' : ($berGambar ? ' justify-center md:justify-start' : ' justify-center') ?>"><?= $aksi ?></div>
        <?php endif ?>
        <?php if (! empty($isi)) : ?>
            <div class="mt-6 text-start<?= ! $berGambar && ! empty($inggris) ? ' mx-auto max-w-3xl' : '' ?>" data-judul-isi><?= $isi ?></div>
        <?php endif ?>
        <?php if ($berGambar) : ?>
            </div>
            <?php if ($ilustrasi !== '') : ?>
                <div class="hidden shrink-0 md:block" data-judul-ilustrasi><?= $ilustrasi ?></div>
            <?php endif ?>
        <?php endif ?>
    </div>
</div>
