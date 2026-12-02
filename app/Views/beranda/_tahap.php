<?php
/**
 * Kartu "Tahap berikutnya" halaman depan (`#tahap-berikutnya`, F12-04, K199
 * butir 3 dan 4). Hanya tampil setelah pendaftaran ditutup dan selama masih
 * ada tahap yang belum lewat.
 *
 * Isinya jadwal Agenda yang bertanggal sesudah pendaftaran ditutup
 * (`IsiHalamanDepan::tahapBerikutnya()`), misalnya pertemuan teknik,
 * pengambilan nomor atlet (BIB), dan lomba. Tiap tahap diberi lencana
 * keadaannya: sudah lewat, sedang berlangsung, berikutnya, atau akan datang.
 * Di bawahnya pengingat membawa bukti pendaftaran cetak.
 *
 * @var App\Libraries\BukaTutupPendaftaran $bukaTutup
 * @var list<array<string, mixed>>         $tahap lihat `App\Libraries\TahapBerikutnya::susun()`
 */

use App\Libraries\BukaTutupPendaftaran;
use App\Libraries\InfoPeserta;
use App\Libraries\TahapBerikutnya;

if ($bukaTutup->keadaan() !== BukaTutupPendaftaran::DITUTUP || ! TahapBerikutnya::masihBerjalan($tahap)) {
    return;
}

// Warna lencana dan penanda kotak tanggal per keadaan.
$gaya = [
    TahapBerikutnya::SELESAI     => ['bg-gray-100 text-gray-600', 'border-gray-200 bg-white opacity-75', ikon('circle-check', 'size-3.5')],
    TahapBerikutnya::BERLANGSUNG => ['bg-green-100 text-green-800', 'border-green-300 bg-green-50 ring-2 ring-green-200', ikon('radio', 'size-3.5')],
    TahapBerikutnya::BERIKUTNYA  => ['bg-oranye-100 text-oranye-800', 'border-oranye-300 bg-white ring-2 ring-oranye-200', ikon('arrow-right', 'size-3.5')],
    TahapBerikutnya::AKAN_DATANG => ['bg-primary-100 text-primary-800', 'border-gray-200 bg-white', ikon('calendar-days', 'size-3.5')],
];
?>
<section id="tahap-berikutnya" class="scroll-mt-20 bg-white" aria-labelledby="judul-tahap-berikutnya" data-tahap-berikutnya>
    <div class="mx-auto max-w-screen-xl px-4 py-12 sm:py-16">
        <p class="judul-tampilan" lang="en" aria-hidden="true" data-judul-inggris>What's Next</p>
        <h2 id="judul-tahap-berikutnya" class="judul-keterangan mt-2">Tahap berikutnya</h2>
        <p class="mt-3 max-w-3xl text-lg text-gray-600">Pendaftaran sudah ditutup. Ini tahap untuk sekolah yang sudah terdaftar.</p>

        <ol class="mt-8 grid gap-4 md:grid-cols-2 <?= [1 => 'lg:grid-cols-1', 2 => 'lg:grid-cols-2'][count($tahap)] ?? 'lg:grid-cols-3' ?>">
            <?php foreach ($tahap as $t) : ?>
                <?php [$lencana, $kotak, $ikonKeadaan] = $gaya[$t['keadaan']]; ?>
                <li class="flex flex-col gap-3 rounded-2xl border p-5 shadow-lembut <?= $kotak ?>" data-tahap="<?= esc($t['keadaan'], 'attr') ?>"<?= $t['keadaan'] === TahapBerikutnya::BERIKUTNYA || $t['keadaan'] === TahapBerikutnya::BERLANGSUNG ? ' aria-current="step"' : '' ?>>
                    <span class="inline-flex w-fit items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold uppercase tracking-wide <?= $lencana ?>" data-tahap-label><?= $ikonKeadaan ?><?= esc($t['label']) ?></span>
                    <h3 class="text-lg font-bold text-gray-900<?= $t['keadaan'] === TahapBerikutnya::SELESAI ? ' text-gray-600' : '' ?>"><?= esc($t['judul']) ?></h3>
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
                        <a class="mt-auto inline-flex min-h-11 w-fit items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 text-sm font-semibold text-primary-800 hover:bg-gray-50 focus:outline-none focus:ring-4 focus:ring-gray-100" href="<?= esc($t['tautan'], 'attr') ?>" target="_blank" rel="noopener noreferrer">
                            <?= ikon('external-link', 'size-4') ?> Buka tautan<span class="sr-only"> <?= esc($t['judul']) ?> (di tab baru)</span>
                        </a>
                    <?php endif ?>
                </li>
            <?php endforeach ?>
        </ol>

        <div class="mt-6 flex flex-col gap-4 rounded-2xl border-2 border-oranye-300 bg-oranye-50 p-5 sm:flex-row sm:items-center" role="note" data-pengingat-cetak>
            <span class="inline-flex size-12 shrink-0 items-center justify-center rounded-full bg-oranye-500 text-white" aria-hidden="true"><?= ikon('printer', 'size-6') ?></span>
            <div class="min-w-0 flex-1">
                <p class="font-bold text-gray-900"><?= esc(InfoPeserta::CETAK_JUDUL) ?></p>
                <p class="mt-1 text-gray-700"><?= esc(InfoPeserta::CETAK_TEKS) ?></p>
            </div>
            <?= komponen('tombol', ['label' => 'Cetak bukti di Cek Pendaftaran', 'href' => site_url('cek-pendaftaran'), 'varian' => 'kedua', 'ikon' => 'search']) ?>
        </div>
    </div>
</section>
