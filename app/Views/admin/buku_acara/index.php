<?php
/**
 * Menu Buku Acara (F17-36, K362), hanya akun admin. Pengendali:
 * `App\Controllers\Admin\BukuAcaraController::index()`.
 *
 * `#pilih-buku-acara`: formulir GET ke `admin/buku-acara/unduh`: centang hari
 * (satu hari = PDF hari itu, beberapa hari = satu PDF), kertas, dan lima
 * pilihan ramping yang dicentang bawaan (`PilihanBukuAcara::CENTANG`): lewati
 * acara yang sudah ada hasilnya (F17-37), lewati acara belum dibagi, tanpa paraf, tanpa catatan petugas, tanpa peserta
 * tambahan / susulan. Tiap hari punya tautan Unduh hari ini saja; kertas dan
 * pilihan dipasang ke tautan itu oleh `aset/js/pilih-babak-unduh.js`.
 *
 * Tombol Unduh Buku Acara di Jadwal pertandingan dan Hasil lomba tetap buku
 * lengkap (`admin/buku-acara/pdf`).
 *
 * Hari yang semua acaranya sudah ada hasilnya tidak dicentang bawaan (K398
 * butir 1). Di dekat tombol unduh tampil hitungan "n acara akan dicetak, m
 * dilewati" (`[data-hitung-cetak]`, K390 butir 3) dari `data-cetak` tiap hari
 * (`PilihanBukuAcara::jumlahCetak()`), diperbarui `aset/js/admin-buku-acara.js`
 * saat centang diganti; bila 0 tampil peringatan satu baris, unduhan tetap boleh.
 *
 * ikon-sprite: book-open-check download triangle-alert
 *
 * @var CodeIgniter\View\View                                 $this
 * @var list<string>                                          $hari   hari jadwal
 * @var array<string, array{semua?: int, dibagi?: int, selesai?: int, cetak: array<string, int>, centang: bool}> $jumlah tanggal => jumlah acara, yang sudah dibagi, yang sudah ada hasilnya, yang dicetak per pilihan Lewati, dan centang bawaan
 */

use App\Libraries\HariLomba\PilihanBukuAcara;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\KertasPdf;

$kartu        = kelas_kartu();
$kelasCentang = 'size-5 rounded border-gray-300 text-primary-700 focus:ring-primary-300';
$kelasPilih   = str_replace('w-full', 'w-auto', kelas_isian()) . ' py-2 pe-8';
$bawaan       = PilihanBukuAcara::ramping()->param();
// Hitungan awal menurut centang bawaan (semua pilihan Lewati dicentang); skrip memperbaruinya.
$awalCetak = 0;
$awalSemua = 0;
foreach ($hari as $h) {
    if ($jumlah[$h]['centang'] ?? true) {
        $awalCetak += $jumlah[$h]['cetak']['11'] ?? 0;
        $awalSemua += $jumlah[$h]['semua'] ?? 0;
    }
}
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Buku Acara<?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Buku Acara<?= $this->endSection() ?>

<?= $this->section('jejak') ?><?= view('admin/_jejak_tw', ['jejak' => [['label' => 'Buku Acara']]], ['saveData' => false]) ?><?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="min-w-0 space-y-4 p-4 sm:px-6 sm:py-4">
    <p class="max-w-3xl text-sm text-gray-700">
        Buku Acara berisi jadwal hari terpilih lalu daftar start tiap acara untuk petugas lapangan, dengan kolom hasil yang masih kosong.
        Pilih satu hari untuk PDF per hari, atau beberapa hari untuk satu PDF.
        Sampul diatur di <a href="<?= site_url('admin/pengaturan/buku') ?>" class="font-semibold text-primary-700 underline">Pengaturan Buku</a>.
    </p>

    <?php if ($hari === []) : ?>
        <?= komponen('kosong', ['padat' => true, 'ikon' => 'book-open-check', 'judul' => 'Belum ada acara di jadwal', 'teks' => 'Buku Acara disusun per hari dari Jadwal pertandingan. Isi tanggal babak lebih dulu.', 'aksi' => komponen('tombol', ['label' => 'Buka Jadwal pertandingan', 'href' => site_url('admin/jadwal-pertandingan'), 'varian' => 'kedua'])]) ?>
    <?php else : ?>
        <form method="get" action="<?= site_url('admin/buku-acara/unduh') ?>" class="<?= $kartu ?> space-y-4" id="pilih-buku-acara" aria-labelledby="judul-pilih-buku-acara">
            <h2 id="judul-pilih-buku-acara" class="text-lg font-bold text-gray-900">Pilih hari</h2>
            <ul class="divide-y divide-gray-100 rounded-xl border border-gray-200" id="hari-buku-acara">
                <?php foreach ($hari as $h) : ?>
                    <?php $semua = $jumlah[$h]['semua'] ?? 0; $dibagi = $jumlah[$h]['dibagi'] ?? 0; $selesai = $jumlah[$h]['selesai'] ?? 0; ?>
                    <li class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3" data-hari-buku="<?= esc($h, 'attr') ?>" data-semua="<?= $semua ?>" data-cetak="<?= esc((string) json_encode($jumlah[$h]['cetak'] ?? []), 'attr') ?>">
                        <label class="flex min-h-11 min-w-0 flex-1 basis-60 items-center gap-3">
                            <input type="checkbox" name="hari[]" value="<?= esc($h, 'attr') ?>" class="<?= $kelasCentang ?>"<?= ($jumlah[$h]['centang'] ?? true) ? ' checked' : '' ?>>
                            <span class="min-w-0">
                                <span class="block font-semibold text-gray-900"><?= esc(JadwalPertandingan::namaHari($h)) ?></span>
                                <span class="block text-sm text-gray-600" data-jumlah-acara><?= $semua ?> acara, <?= $dibagi ?> sudah dibagi, <?= $selesai ?> sudah ada hasilnya</span>
                            </span>
                        </label>
                        <?php if ($semua > 0) : ?>
                            <?= komponen('tombol', ['label' => 'Unduh hari ini saja', 'href' => site_url('admin/buku-acara/unduh') . '?' . http_build_query(['hari' => [$h]] + $bawaan), 'varian' => 'kedua', 'ukuran' => 'kecil', 'ikon' => 'download', 'atribut' => ['data-unduh-satu-hari' => $h, 'aria-label' => 'Unduh Buku Acara ' . JadwalPertandingan::namaHari($h) . ' saja (PDF)']]) ?>
                        <?php endif ?>
                    </li>
                <?php endforeach ?>
            </ul>
            <fieldset data-pilihan-buku-acara>
                <legend class="<?= kelas_label() ?>">Isi buku</legend>
                <?php foreach (PilihanBukuAcara::CENTANG as $param => [$nilai, $label]) : ?>
                    <label class="flex min-h-11 items-center gap-3">
                        <input type="checkbox" name="<?= esc($param, 'attr') ?>" value="<?= esc($nilai, 'attr') ?>" class="<?= $kelasCentang ?>" checked data-pilih-babak-unduh="hari-buku-acara" data-pilih-param="<?= esc($param, 'attr') ?>" data-pilih-akhir="unduh">
                        <span class="text-sm text-gray-900"><?= esc($label) ?></span>
                    </label>
                <?php endforeach ?>
                <p class="mt-1 text-sm text-gray-600">Tanpa susulan, catatan, dan paraf, acara berikutnya langsung menyambung di halaman yang sama.</p>
            </fieldset>
            <div class="flex flex-wrap items-end gap-3">
                <div>
                    <label for="kertas-buku-acara" class="<?= kelas_label() ?>">Kertas</label>
                    <select id="kertas-buku-acara" name="<?= KertasPdf::PARAMETER ?>" class="<?= $kelasPilih ?>" data-pilih-babak-unduh="hari-buku-acara" data-pilih-param="<?= KertasPdf::PARAMETER ?>" data-pilih-akhir="unduh">
                        <?php foreach (KertasPdf::LABEL as $kunci => $label) : ?>
                            <option value="<?= esc($kunci, 'attr') ?>"<?= $kunci === KertasPdf::A4 ? ' selected' : '' ?>><?= esc($label) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
                <?= komponen('tombol', ['label' => 'Unduh Buku Acara hari terpilih', 'tipe' => 'submit', 'ikon' => 'book-open-check', 'atribut' => ['data-unduh-buku-acara' => true]]) ?>
                <?php // Hitungan menurut hari dan pilihan Lewati yang dicentang (K390 butir 3). ?>
                <p class="py-2.5 text-sm font-semibold text-gray-900" role="status" aria-live="polite" data-hitung-cetak><?= $awalCetak ?> acara akan dicetak, <?= $awalSemua - $awalCetak ?> dilewati</p>
            </div>
            <p class="flex items-start gap-2 rounded-lg bg-yellow-50 px-3 py-2 text-sm font-semibold text-yellow-900" data-peringatan-cetak<?= $awalCetak > 0 ? ' hidden' : '' ?>><?= ikon('triangle-alert', 'mt-0.5 size-4 shrink-0') ?><span>Tidak ada acara yang akan dicetak. Centang hari lain atau hapus centang Lewati.</span></p>
            <p class="text-sm text-gray-600">Membuat buku bisa butuh waktu agak lama.</p>
        </form>
    <?php endif ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<?php if ($hari !== []) : ?>
    <script src="<?= aset('js/pilih-babak-unduh.js') ?>"></script>
    <script src="<?= aset('js/admin-buku-acara.js') ?>"></script>
<?php endif ?>
<?= $this->endSection() ?>
