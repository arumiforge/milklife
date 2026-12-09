<?php
/**
 * Hasil satu nomor lomba yang sudah terbit, semua babak (F8-04, K124), tata
 * letak baru `publik_tw` (F9-03). Pengendali: `App\Controllers\HasilController::nomor()`.
 *
 * @var CodeIgniter\View\View      $this
 * @var string                     $namaAcara
 * @var array<string, mixed>       $nomor `HasilLomba::nomor()`
 * @var list<array<string, mixed>> $babak `HasilLomba::semuaBabak()`
 *
 * @var array<string, mixed>|null  $resmi nomor bergaya lembar resmi (`LembarResmi::nomor()`), `null` bila belum ada babak berisi hasil
 *
 * Nomor yang tidak dilombakan (F11-03) hanya menampilkan keterangannya, tanpa babak dan unduhan.
 *
 * Lembar resmi (F15-16, K274 butir 6): bawaan halaman ini bergaya Buku Hasil
 * (`[data-tampilan="resmi"]`); tombol Tampilan biasa membuka tampilan tabel
 * lama (`[data-tampilan="biasa"]`). Pilihan disimpan peramban
 * (`localStorage` `milklife-tampilan-hasil`) dan dipasang di `<html
 * data-tampilan-hasil>` oleh `aset/js/tampilan-hasil.js` di `<head>` sebelum
 * halaman tergambar; tanpa JavaScript lembar resmi yang tampil.
 *
 * Cari atlet (F15-33, K303 butir 6): kotak `seri/_cari_atlet` mencari baris
 * tabel di tampilan yang sedang tampil (`aset/js/cari-atlet.js`); tanpa skrip
 * kotak tidak tampil.
 */

use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Istilah;

// Nama nomor, kelompok umur, dan nama babak memakai label web Pengaturan > Istilah (F15-13).
$nomor      = Istilah::nomor($nomor);
$dilombakan = $nomor['dilombakan'] ?? true;
$resmi ??= null;
$tombolGanti = static fn (string $ke): string => komponen('tombol', [
    'label'   => $ke === 'biasa' ? 'Tampilan biasa' : 'Lembar resmi',
    'varian'  => 'kedua',
    'ukuran'  => 'kecil',
    'ikon'    => $ke === 'biasa' ? 'table' : 'file-text',
    'atribut' => ['data-ganti-tampilan' => $ke],
]);
?>
<?= $this->extend('tata_letak/publik_tw') ?>

<?= $this->section('judul') ?>Hasil <?= esc($nomor['nama']) ?> <?= esc($nomor['kelompok_umur']) ?> – <?= esc($namaAcara) ?><?= $this->endSection() ?>

<?= $this->section('kepala') ?>
<?php if ($resmi !== null) : ?><script src="<?= aset('js/tampilan-hasil.js') ?>"></script><?php endif ?>
<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<?= view('tata_letak/_judul_halaman_tw', [
    'inggris'      => 'Results',
    'judul'        => trim($nomor['nama'] . ' ' . $nomor['kelompok_umur']),
    'ikon'         => 'trophy',
    'gambar'       => 'judul/hasil.webp',
    'teks'         => $dilombakan ? 'Hasil semua babak. ' . App\Libraries\Hasil\Peringkat::legenda(App\Libraries\Hasil\Peringkat::jenisKeterangan($nomor)) . (! empty($nomor['waktu_tangan']) ? ' ' . App\Libraries\Hasil\Prestasi::TANDA_TANGAN : '') : $nomor['keterangan'],
    // Jejak lengkap di kiri atas; unduhan ikon saja dengan nama aksesibel lengkap (K175, K177).
    'jejak' => [
        ['Beranda', site_url('/')],
        ['Hasil', site_url('hasil')],
        [$nomor['kelompok_umur'], site_url('hasil/' . App\Libraries\AlamatBersih::kelompokUmur((string) $nomor['kelompok_umur']))],
        [$nomor['nama']],
    ],
    // Pilih babak dulu, lalu unduh (F17-28, K353).
    'aksi' => ! $dilombakan ? null : '<div class="flex flex-wrap items-center justify-center gap-2" id="unduh-hasil-publik">'
        . view('hasil/_pilih_babak_unduh', ['babak' => $babak, 'sasaran' => 'unduh-hasil-publik', 'id' => 'babak-unduh-publik', 'padat' => true], ['saveData' => false])
        // PDF hanya hasil terbaik untuk nomor berpercobaan (F17-31, K357).
        . (App\Libraries\Hasil\BukuHasil::adaPercobaan($nomor) ? view('hasil/_pilih_isi_unduh', ['sasaran' => 'unduh-hasil-publik', 'id' => 'isi-unduh-publik', 'padat' => true], ['saveData' => false]) : '')
        . komponen('tombol_pdf', ['tambat' => 'tengah', 'href' => site_url('hasil/' . $nomor['id'] . '/pdf'), 'label' => 'Unduh PDF hasil ' . trim($nomor['nama'] . ' ' . $nomor['kelompok_umur'])])
        . komponen('tombol_unduh', ['tambat' => 'tengah', 'jenis' => 'excel', 'href' => site_url('hasil/' . $nomor['id'] . '/excel'), 'label' => 'Unduh Excel hasil ' . trim($nomor['nama'] . ' ' . $nomor['kelompok_umur'])])
        // Gabungan saja, 8 besar, Juara 1–3, tanpa tanda lolos untuk PDF dan Excel (F17-33, K359); babak memakai pilihan babak di atas.
        . ($babak === [] ? '' : view('hasil/_pilih_tampilan_unduh', ['sasaran' => 'unduh-hasil-publik', 'id' => 'tampilan-unduh-publik', 'padat' => true, 'final' => false, 'heat' => App\Libraries\Hasil\UnduhanHasil::adaGabungan($nomor, $babak), 'lolos' => count($babak) > 1, 'akhir' => 'pdf|excel'], ['saveData' => false]))
        . '</div>',
], ['saveData' => false]) ?>

<div class="mx-auto max-w-screen-xl space-y-8 px-4 py-8 sm:py-10" data-hasil-nomor>
    <?php if (! $dilombakan) : ?>
        <p class="text-gray-700" data-tidak-dilombakan><?= esc($nomor['keterangan']) ?> Nomor ini tidak masuk klasemen sekolah.</p>
    <?php elseif ($babak === []) : ?>
        <p class="text-gray-600">Belum ada babak.</p>
    <?php endif ?>

    <?php if ($dilombakan && $babak !== []) : ?>
        <?= view('seri/_cari_atlet', ['wadah' => '[data-hasil-nomor]', 'baris' => 'tbody tr', 'kelas' => 'mx-auto max-w-5xl'], ['saveData' => false]) ?>
    <?php endif ?>

    <?php if ($resmi !== null) : ?>
        <?php // Lembar resmi bawaan (F15-16): susunan sama dengan PDF Buku Hasil. ?>
        <section class="space-y-3" data-tampilan="resmi" aria-label="Lembar resmi">
            <div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-3">
                <?= view('seri/_keterangan', ['isi' => '<p>Lembar resmi, sama dengan Buku Hasil panitia. Semua hasil lomba ada di <a class="font-semibold text-primary-700 underline" href="' . site_url('hasil/lengkap') . '">Hasil Lengkap</a>.</p>'], ['saveData' => false]) ?>
                <?= $tombolGanti('biasa') ?>
            </div>
            <?= view('hasil/lembar_resmi/_bingkai', [
                'label' => 'Lembar resmi hasil ' . trim($nomor['nama'] . ' ' . $nomor['kelompok_umur']),
                'isi'   => view('hasil/lembar_resmi/_nomor', ['e' => $resmi], ['saveData' => false]),
            ], ['saveData' => false]) ?>
        </section>
    <?php endif ?>

    <div class="space-y-8"<?= $resmi !== null ? ' data-tampilan="biasa"' : '' ?>>
    <?php if ($resmi !== null) : ?>
        <div class="flex justify-end"><?= $tombolGanti('resmi') ?></div>
    <?php endif ?>
    <?php foreach ($babak as $b) : ?>
        <?php // Satu bingkai saja: judul babak di atas tabel berbingkai bersama (K247 butir 3, F14-10). ?>
        <section aria-labelledby="babak-<?= $b['id'] ?>">
            <h2 class="flex flex-wrap items-center gap-2 text-xl font-extrabold text-primary-900" id="babak-<?= $b['id'] ?>">
                <?php if (($b['nomor_acara'] ?? null) !== null) : ?><span class="text-base font-bold text-oranye-700" data-nomor-acara><?= esc(JadwalPertandingan::labelAcara($b['nomor_acara'])) ?></span><?php endif ?>
                <?= esc(Istilah::babak($b['nama'])) ?>
                <?php if ($b['final'] && mb_strtolower(trim($b['nama'])) !== 'final') : ?><?= komponen('lencana', ['label' => Istilah::web('final'), 'warna' => 'oranye']) ?><?php endif ?>
            </h2>
            <div class="mt-3"><?= view('hasil/_tabel_tw', ['nomor' => $nomor, 'babak' => $b], ['saveData' => false]) ?></div>
        </section>
    <?php endforeach ?>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<?php if ($dilombakan && $babak !== []) : ?>
    <script src="<?= aset('js/cari-atlet.js') ?>"></script>
<?php endif ?>
<?php if ($dilombakan && $babak !== []) : ?>
    <script src="<?= aset('js/pilih-babak-unduh.js') ?>"></script>
<?php endif ?>
<?= $this->endSection() ?>
