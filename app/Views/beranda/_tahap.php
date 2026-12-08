<?php
/**
 * Bagian "What's Next" halaman depan setelah pendaftaran ditutup
 * (`#tahap-berikutnya`, F12-04, K199 butir 3 dan 4, K302 butir 2). Dipanggil
 * `beranda.php` hanya selama pendaftaran ditutup dan masih ada tahap yang
 * belum lewat; selain itu bagian yang sama berisi tanggal penting
 * (`beranda/_jadwal.php`). Jangkar lama `#jadwal` ikut menuju bagian ini.
 *
 * Isinya jadwal Agenda yang bertanggal sesudah pendaftaran ditutup
 * (`IsiHalamanDepan::tahapBerikutnya()`), misalnya pertemuan teknik,
 * pengambilan nomor atlet (BIB), dan lomba, sebagai deret tahap: mendatar di
 * layar lg, tegak di layar lebih kecil (tanpa geser samping). Tiap tahap
 * diberi lencana keadaannya: sudah lewat, sedang berlangsung, berikutnya
 * (disorot), atau akan datang. Di bawahnya pengingat membawa bukti
 * pendaftaran cetak.
 *
 * @var list<array<string, mixed>> $tahap lihat `App\Libraries\TahapBerikutnya::susun()`
 */

use App\Libraries\InfoPeserta;
use App\Libraries\TahapBerikutnya;

if (! TahapBerikutnya::masihBerjalan($tahap)) {
    return;
}

// Warna lencana, kotak, dan penanda bulat per keadaan.
$gaya = [
    TahapBerikutnya::SELESAI     => ['bg-gray-100 text-gray-600', 'border-gray-200 bg-white opacity-75', 'border-gray-300 bg-gray-100 text-gray-500', ikon('circle-check', 'size-3.5')],
    TahapBerikutnya::BERLANGSUNG => ['bg-green-100 text-green-800', 'border-green-300 bg-green-50 ring-2 ring-green-200', 'border-green-600 bg-green-600 text-white', ikon('radio', 'size-3.5')],
    TahapBerikutnya::BERIKUTNYA  => ['bg-oranye-100 text-oranye-800', 'border-oranye-300 bg-white ring-2 ring-oranye-200', 'border-oranye-500 bg-oranye-500 text-white', ikon('arrow-right', 'size-3.5')],
    TahapBerikutnya::AKAN_DATANG => ['bg-primary-100 text-primary-800', 'border-gray-200 bg-white', 'border-primary-200 bg-white text-primary-800', ikon('calendar-days', 'size-3.5')],
];
?>
<section id="tahap-berikutnya" class="scroll-mt-20 bg-white" aria-labelledby="judul-tahap-berikutnya" data-tahap-berikutnya>
    <?php // Jangkar lama Agenda (`/#jadwal`) tetap sampai ke bagian ini. ?>
    <div id="jadwal" class="mx-auto max-w-screen-xl scroll-mt-20 px-4 py-12 sm:py-16">
        <p class="judul-tampilan" lang="en" aria-hidden="true" data-judul-inggris>What's Next</p>
        <h2 id="judul-tahap-berikutnya" class="judul-keterangan mt-2">Tahap berikutnya</h2>
        <p class="mt-3 max-w-3xl text-lg text-gray-600">Pendaftaran sudah ditutup. Ini tahap untuk sekolah yang sudah terdaftar.</p>

        <ol class="mt-8 grid lg:auto-cols-fr lg:grid-flow-col" data-deret-tahap>
            <?php foreach ($tahap as $nomor => $t) : ?>
                <?php [$lencana, $kotak, $penanda, $ikonKeadaan] = $gaya[$t['keadaan']]; ?>
                <li class="group flex gap-3 lg:flex-col lg:gap-4" data-tahap="<?= esc($t['keadaan'], 'attr') ?>"<?= $t['keadaan'] === TahapBerikutnya::BERIKUTNYA || $t['keadaan'] === TahapBerikutnya::BERLANGSUNG ? ' aria-current="step"' : '' ?>>
                    <?php // Penanda bulat bernomor dan garis ke tahap sesudahnya: tegak di ponsel, mendatar di lg. ?>
                    <span class="flex shrink-0 flex-col items-center lg:flex-row" aria-hidden="true">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full border-2 font-tampilan text-lg font-extrabold tabular-nums <?= $penanda ?>"><?= $nomor + 1 ?></span>
                        <span class="w-0.5 flex-1 bg-gray-200 group-last:hidden lg:h-0.5 lg:w-auto"></span>
                    </span>
                    <div class="mb-4 flex min-w-0 flex-1 flex-col gap-3 rounded-2xl border p-5 shadow-lembut lg:mb-0 lg:me-4 lg:group-last:me-0 <?= $kotak ?>">
                        <span class="inline-flex w-fit items-center gap-1.5 rounded-md px-3 py-1 text-xs font-bold uppercase tracking-wide <?= $lencana ?>" data-tahap-label><?= $ikonKeadaan ?><?= esc($t['label']) ?></span>
                        <h3 class="break-words text-lg font-bold text-gray-900<?= $t['keadaan'] === TahapBerikutnya::SELESAI ? ' text-gray-600' : '' ?>"><?= esc($t['judul']) ?></h3>
                        <ul class="space-y-1 text-sm text-gray-700">
                            <li class="flex items-start gap-1.5" data-tahap-waktu><?= ikon('clock', 'mt-0.5 size-4 shrink-0 text-primary-700') ?><span><?= esc($t['waktu']) ?></span></li>
                            <?php if ($t['tempat'] !== '') : ?>
                                <li class="flex items-start gap-1.5" data-tahap-tempat><?= ikon('map-pin', 'mt-0.5 size-4 shrink-0 text-oranye-600') ?><span class="break-words"><?= esc($t['tempat']) ?></span></li>
                            <?php endif ?>
                        </ul>
                        <?php if ($t['keterangan'] !== '' && $t['keadaan'] !== TahapBerikutnya::SELESAI) : ?>
                            <p class="break-words text-sm text-gray-600"><?= nl2br(esc($t['keterangan']), false) ?></p>
                        <?php endif ?>
                        <?php if ($t['tautan'] !== '' && $t['keadaan'] !== TahapBerikutnya::SELESAI) : ?>
                            <?= komponen('tombol', ['labelHtml' => 'Buka tautan<span class="sr-only"> ' . esc($t['judul']) . ' (di tab baru)</span>', 'href' => $t['tautan'], 'varian' => 'kedua', 'ukuran' => 'kecil', 'ikon' => 'external-link', 'kelas' => 'mt-auto w-fit', 'atribut' => ['target' => '_blank', 'rel' => 'noopener noreferrer']]) ?>
                        <?php endif ?>
                    </div>
                </li>
            <?php endforeach ?>
        </ol>

        <div class="mt-8 flex flex-col gap-4 rounded-2xl border-2 border-oranye-300 bg-oranye-50 p-5 sm:flex-row sm:items-center" role="note" data-pengingat-cetak>
            <span class="inline-flex size-12 shrink-0 items-center justify-center rounded-full bg-oranye-500 text-white" aria-hidden="true"><?= ikon('printer', 'size-6') ?></span>
            <div class="min-w-0 flex-1">
                <p class="font-bold text-gray-900"><?= esc(InfoPeserta::CETAK_JUDUL) ?></p>
                <p class="mt-1 text-gray-700"><?= esc(InfoPeserta::CETAK_TEKS) ?></p>
            </div>
            <?= komponen('tombol', ['label' => 'Cetak bukti di Cek Pendaftaran', 'href' => site_url('cek-pendaftaran'), 'varian' => 'kedua', 'ikon' => 'search']) ?>
        </div>
    </div>
</section>
