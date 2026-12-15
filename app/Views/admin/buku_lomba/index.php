<?php
/**
 * Buku Lomba (F17-32, K358), hanya akun admin. Pengendali:
 * `App\Controllers\Admin\BukuLombaController::index()`.
 *
 * - `#pilih-buku-lomba`: formulir GET ke `admin/buku-lomba/pdf`: centang hari
 *   (satu hari = satu PDF per hari, beberapa hari = satu PDF), kertas, dan
 *   isi PDF (dengan percobaan atau hanya hasil terbaik, F17-31), dan
 *   pilihan tampilan (Babak, Heat, Baris, Tanpa tanda lolos; F17-35). Tiap hari
 *   juga punya tautan Unduh hari ini saja; kertas, isi, dan tampilan dipasang ke
 *   tautan itu oleh `aset/js/pilih-babak-unduh.js`.
 * - `#peringatan-buku-lomba`: per hari, babak yang belum siap (belum ada
 *   hasil, belum terbit, peserta belum ada prestasi atau belum berperingkat),
 *   bertautan ke isian hasil babaknya. Kartu hari dua kolom mulai `lg`, satu
 *   di ponsel (`[data-kisi-peringatan]`); daftar tiap kartu hanya
 *   `$ringkas` babak pertama dengan tombol Lihat semua (n) dan Ringkas
 *   (`aset/js/daftar-ringkas.js`, F17-50, K378); tanpa skrip semua tampil.
 * - `[data-peringatan-unduh]` sebelum tombol unduh (K390 butir 3): satu baris
 *   per hari tercentang yang punya babak perlu diperiksa ("Jumat: 24 dari 25
 *   babak perlu diperiksa, dicetak dengan catatan"); baris hari yang
 *   centangnya dilepas disembunyikan `aset/js/admin-buku-lomba.js`. Semua hari
 *   tetap dicentang bawaan (K358).
 *
 * ikon-sprite: book-open download circle-check triangle-alert
 *
 * @var CodeIgniter\View\View $this
 * @var list<string>          $hari       hari jadwal
 * @var array<string, int>    $jumlahIsi  tanggal => nomor yang punya babak tercetak
 * @var array<string, int>    $jumlahBabak tanggal => semua babak hari itu, termasuk yang belum ada hasilnya
 * @var array<string, list<array{id: int, nomor: string, babak: string, catatan: list<string>}>> $peringatan `BukuLomba::data()['peringatan']`
 */

use App\Libraries\Hasil\BukuHasil;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\KertasPdf;

$kartu        = kelas_kartu();
$kelasCentang = 'size-5 rounded border-gray-300 text-primary-700 focus:ring-primary-300';
$kelasPilih   = str_replace('w-full', 'w-auto', kelas_isian()) . ' py-2 pe-8';
$jumlahCek    = array_sum(array_map('count', $peringatan));
// Babak yang tetap tampil di tiap kartu Pemeriksaan data sebelum Lihat semua (F17-50).
$ringkas      = 5;
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Buku Lomba<?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Buku Lomba<?= $this->endSection() ?>

<?= $this->section('jejak') ?><?= view('admin/_jejak_tw', ['jejak' => [['label' => 'Buku Lomba']]], ['saveData' => false]) ?><?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="min-w-0 space-y-4 p-4 sm:px-6 sm:py-4">
    <p class="max-w-3xl text-sm text-gray-700">
        Buku Lomba berisi hasil lomba per hari, seperti Buku Hasil, termasuk babak yang belum terbit. Trilomba hanya hasil gabungannya, regu hanya nama regu, dan tanda CR tidak dicetak.
        Pilih satu hari untuk PDF per hari, atau beberapa hari untuk satu PDF.
        Sampul diatur di <a href="<?= site_url('admin/pengaturan/buku') ?>" class="font-semibold text-primary-700 underline">Pengaturan Buku</a>; bila belum diunggah, dipakai sampul Buku Hasil.
    </p>

    <?php if ($hari === []) : ?>
        <?= komponen('kosong', ['padat' => true, 'ikon' => 'book-open', 'judul' => 'Belum ada babak di jadwal', 'teks' => 'Buku Lomba disusun per hari dari Jadwal pertandingan. Isi tanggal babak lebih dulu.', 'aksi' => komponen('tombol', ['label' => 'Buka Jadwal pertandingan', 'href' => site_url('admin/jadwal-pertandingan'), 'varian' => 'kedua'])]) ?>
    <?php else : ?>
        <form method="get" action="<?= site_url('admin/buku-lomba/pdf') ?>" class="<?= $kartu ?> space-y-4" id="pilih-buku-lomba" aria-labelledby="judul-pilih-buku-lomba">
            <h2 id="judul-pilih-buku-lomba" class="text-lg font-bold text-gray-900">Pilih hari</h2>
            <ul class="divide-y divide-gray-100 rounded-xl border border-gray-200" id="hari-buku-lomba">
                <?php foreach ($hari as $h) : ?>
                    <?php $cek = count($peringatan[$h] ?? []); $isi = $jumlahIsi[$h] ?? 0; ?>
                    <li class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3" data-hari-buku="<?= esc($h, 'attr') ?>">
                        <label class="flex min-h-11 min-w-0 flex-1 basis-60 items-center gap-3">
                            <input type="checkbox" name="hari[]" value="<?= esc($h, 'attr') ?>" class="<?= $kelasCentang ?>" checked>
                            <span class="min-w-0">
                                <span class="block font-semibold text-gray-900"><?= esc(JadwalPertandingan::namaHari($h)) ?></span>
                                <span class="block text-sm text-gray-600" data-jumlah-isi><?= $isi ?> nomor sudah ada hasilnya<?= $cek > 0 ? ', ' . $cek . ' babak perlu diperiksa' : '' ?></span>
                            </span>
                        </label>
                        <?php if ($cek > 0) : ?>
                            <a href="#peringatan-hari-<?= esc($h, 'attr') ?>" class="text-sm font-semibold text-yellow-800 underline hover:no-underline"><?= komponen('lencana', ['label' => $cek . ' perlu diperiksa', 'warna' => 'kuning']) ?></a>
                        <?php endif ?>
                        <?php if ($isi > 0) : ?>
                            <?= komponen('tombol', ['label' => 'Unduh hari ini saja', 'href' => site_url('admin/buku-lomba/pdf') . '?' . http_build_query(['hari' => [$h]]), 'varian' => 'kedua', 'ukuran' => 'kecil', 'ikon' => 'download', 'atribut' => ['data-unduh-satu-hari' => $h, 'aria-label' => 'Unduh Buku Lomba ' . JadwalPertandingan::namaHari($h) . ' saja (PDF)']]) ?>
                        <?php endif ?>
                    </li>
                <?php endforeach ?>
            </ul>
            <div class="flex flex-wrap items-end gap-3">
                <div>
                    <label for="kertas-buku-lomba" class="<?= kelas_label() ?>">Kertas</label>
                    <select id="kertas-buku-lomba" name="<?= KertasPdf::PARAMETER ?>" class="<?= $kelasPilih ?>" data-pilih-babak-unduh="hari-buku-lomba" data-pilih-param="<?= KertasPdf::PARAMETER ?>" data-pilih-akhir="pdf">
                        <?php foreach (KertasPdf::LABEL as $kunci => $label) : ?>
                            <option value="<?= esc($kunci, 'attr') ?>"<?= $kunci === KertasPdf::A4 ? ' selected' : '' ?>><?= esc($label) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div>
                    <label for="isi-buku-lomba" class="<?= kelas_label() ?>">Isi PDF</label>
                    <select id="isi-buku-lomba" name="isi" class="<?= $kelasPilih ?>" data-pilih-babak-unduh="hari-buku-lomba" data-pilih-param="isi" data-pilih-akhir="pdf" data-pilih-isi-unduh>
                        <option value="">Dengan percobaan</option>
                        <option value="<?= BukuHasil::ISI_TERBAIK ?>">Hanya hasil terbaik</option>
                    </select>
                </div>
                <?php // Final saja, gabungan saja, 8 besar, Juara 1–3, tanpa tanda lolos (F17-35, K361). ?>
                <div class="basis-full">
                    <?= view('hasil/_pilih_tampilan_unduh', ['sasaran' => 'hari-buku-lomba', 'id' => 'tampilan-buku-lomba', 'nama' => true], ['saveData' => false]) ?>
                </div>
                <?php // Satu baris per hari tercentang yang punya babak perlu diperiksa (K390 butir 3). ?>
                <?php if ($jumlahCek > 0) : ?>
                    <ul class="basis-full space-y-1" data-daftar-peringatan-unduh>
                        <?php foreach ($hari as $h) : ?>
                            <?php if (($peringatan[$h] ?? []) === []) : continue; endif ?>
                            <li class="flex items-start gap-2 text-sm font-semibold text-yellow-900" data-peringatan-unduh="<?= esc($h, 'attr') ?>">
                                <?= ikon('triangle-alert', 'mt-0.5 size-4 shrink-0') ?>
                                <span><?= esc(explode(',', JadwalPertandingan::namaHari($h))[0]) ?>: <?= count($peringatan[$h]) ?> dari <?= max($jumlahBabak[$h] ?? 0, count($peringatan[$h])) ?> babak perlu diperiksa, dicetak dengan catatan</span>
                            </li>
                        <?php endforeach ?>
                    </ul>
                <?php endif ?>
                <?= komponen('tombol', ['label' => 'Unduh Buku Lomba hari terpilih', 'tipe' => 'submit', 'ikon' => 'book-open', 'atribut' => ['data-unduh-buku-lomba' => true]]) ?>
            </div>
            <p class="text-sm text-gray-600">Perolehan medali di akhir buku dihitung sampai hari terakhir yang dipilih. Membuat buku bisa butuh waktu agak lama.</p>
        </form>

        <section class="space-y-3" id="peringatan-buku-lomba" aria-labelledby="judul-peringatan-buku-lomba">
            <h2 id="judul-peringatan-buku-lomba" class="text-lg font-bold text-gray-900">Pemeriksaan data</h2>
            <?php if ($jumlahCek === 0) : ?>
                <?= komponen('peringatan', ['jenis' => 'sukses', 'isi' => esc('Semua babak di jadwal sudah ada hasilnya, sudah terbit, dan prestasi serta peringkatnya lengkap.'), 'atribut' => ['data-buku-lomba-lengkap' => true]]) ?>
            <?php else : ?>
                <div class="grid gap-3 lg:grid-cols-2 lg:items-start" data-kisi-peringatan>
                    <?php foreach ($hari as $h) : ?>
                        <?php if (($peringatan[$h] ?? []) === []) : continue; endif ?>
                        <?php
                        $daftar = '';

                        foreach ($peringatan[$h] as $p) {
                            $daftar .= '<li data-cek-babak="' . $p['id'] . '"><a class="font-semibold underline hover:no-underline" href="' . esc(site_url('admin/hasil/babak/' . $p['id']), 'attr') . '">' . esc($p['nomor'] . ' · ' . $p['babak']) . '</a> '
                                . '<span class="text-yellow-800">' . esc(implode('; ', $p['catatan'])) . '</span></li>';
                        }
                        ?>
                        <?= komponen('peringatan', [
                            'jenis'   => 'peringatan',
                            'judul'   => JadwalPertandingan::namaHari($h) . ': ' . count($peringatan[$h]) . ' babak belum siap',
                            'isi'     => '<p>Buku tetap bisa diunduh. Babak ini diberi catatan di bawah judulnya; babak tanpa hasil ditulis "belum ada hasil" di daftar isi.</p><ul id="daftar-cek-' . esc($h, 'attr') . '" class="mt-2 list-disc space-y-1 ps-5" data-daftar-ringkas="' . $ringkas . '">' . $daftar . '</ul>',
                            'atribut' => ['id' => 'peringatan-hari-' . $h, 'data-peringatan-hari' => $h],
                        ]) ?>
                    <?php endforeach ?>
                </div>
            <?php endif ?>
        </section>
    <?php endif ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<?php if ($hari !== []) : ?>
    <script src="<?= aset('js/pilih-babak-unduh.js') ?>"></script>
    <?php if ($jumlahCek > 0) : ?>
        <script src="<?= aset('js/daftar-ringkas.js') ?>"></script>
        <script src="<?= aset('js/admin-buku-lomba.js') ?>"></script>
    <?php endif ?>
<?php endif ?>
<?= $this->endSection() ?>
