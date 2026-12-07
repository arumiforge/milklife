<?php
/**
 * Halaman publik Hasil Lengkap (F15-16, K274 butir 6): semua nomor yang
 * terbit berurutan seperti Buku Hasil (F15-15, urut KU lalu urutan nomor,
 * "Event n"), bergaya lembar resmi; daftar isi per hari (babak terbit urut
 * jam lalu kode, menaut ke babaknya di lembar), dan tombol unduh Buku Hasil
 * PDF semua hari atau per hari (A4/F4). Seperti halaman Hasil, hanya nomor
 * terbit yang tampil. Pengendali: `App\Controllers\HasilController::lengkap()`.
 *
 * @var CodeIgniter\View\View $this
 * @var string                $namaAcara
 * @var array<string, mixed>  $data   `LembarResmi::semua()`
 * @var list<array<string, mixed>> $daftar `LembarResmi::daftarPerHari()`
 */

use App\Libraries\Hasil\BukuHasil;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\LembarResmi;

$event = $data['event'];
?>
<?= $this->extend('tata_letak/publik_tw') ?>

<?= $this->section('judul') ?>Hasil Lengkap – <?= esc($namaAcara) ?><?= $this->endSection() ?>

<?= $this->section('keterangan') ?>Semua hasil lomba yang sudah diterbitkan panitia dalam satu halaman, bergaya lembar resmi Buku Hasil.<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<?= view('tata_letak/_judul_halaman_tw', [
    'inggris' => 'Complete Results',
    'judul'   => 'Hasil Lengkap',
    'ikon'    => 'trophy',
    'gambar'  => 'judul/hasil.webp',
    'teks'    => 'Semua hasil lomba yang sudah diterbitkan panitia, sama dengan Buku Hasil.',
    'jejak'   => [['Beranda', site_url('/')], ['Hasil', site_url('hasil')], ['Hasil Lengkap']],
    'aksi'    => $event === [] ? null : komponen('tombol_pdf', [
        'href'   => site_url('hasil/lengkap/pdf'),
        'tombol' => ['label' => 'Unduh Buku Hasil (PDF)', 'varian' => 'kedua', 'ikon' => 'download', 'atribut' => ['data-unduh-buku-hasil' => true]],
    ]),
], ['saveData' => false]) ?>

<div class="mx-auto max-w-screen-xl space-y-8 px-4 py-8 sm:py-10">
    <?php if ($event === []) : ?>
        <div id="hasil-lengkap-kosong">
            <?= komponen('kosong', [
                'gambar' => 'gambar/keadaan/kosong-hasil.webp',
                'ikon'   => 'hourglass',
                'judul'  => 'Hasil belum diterbitkan',
                'teks'   => 'Panitia belum menerbitkan hasil lomba. Hasil tiap nomor tampil di sini setelah diumumkan.',
                'aksi'   => komponen('tombol', ['label' => 'Ke halaman Hasil', 'href' => site_url('hasil'), 'varian' => 'kedua', 'ikon' => 'arrow-left']),
            ]) ?>
        </div>
    <?php else : ?>
        <?php // Daftar isi per hari: babak terbit urut jam lalu kode, menaut ke babaknya di lembar. ?>
        <nav class="rounded-2xl border border-gray-200 bg-white p-5 shadow-lembut" aria-labelledby="judul-daftar-isi" data-daftar-isi>
            <h2 class="text-xl font-extrabold text-primary-900" id="judul-daftar-isi">Daftar isi per hari</h2>
            <div class="mt-4 grid gap-6 lg:grid-cols-2">
                <?php foreach ($daftar as $hari) : ?>
                    <section aria-labelledby="hari-<?= esc($hari['tanggal'] ?? 'tanpa', 'attr') ?>" data-hari="<?= esc($hari['tanggal'] ?? '', 'attr') ?>">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-lg font-bold text-gray-900" id="hari-<?= esc($hari['tanggal'] ?? 'tanpa', 'attr') ?>"><?= esc($hari['tanggal'] === null ? 'Tanpa tanggal' : JadwalPertandingan::namaHari($hari['tanggal'])) ?></h3>
                            <?php if ($hari['tanggal'] !== null) : ?>
                                <?= komponen('tombol_pdf', [
                                    'href'  => site_url('hasil/lengkap/pdf') . '?hari=' . $hari['tanggal'],
                                    'label' => 'Unduh Buku Hasil ' . JadwalPertandingan::namaHari($hari['tanggal']) . ' (PDF)',
                                    'tambat' => 'akhir',
                                ]) ?>
                            <?php endif ?>
                        </div>
                        <ol class="mt-2 divide-y divide-gray-100 text-sm">
                            <?php foreach ($hari['babak'] as $b) : ?>
                                <li>
                                    <a class="flex min-h-11 items-baseline gap-3 py-2 text-gray-800 hover:text-primary-700 hover:underline" href="#resmi-babak-<?= $b['id'] ?>" data-isi-babak="<?= $b['id'] ?>">
                                        <span class="w-20 shrink-0 font-semibold tabular-nums text-oranye-700"><?= esc(JadwalPertandingan::labelAcara($b['kode']) ?: '–') ?></span>
                                        <span class="w-12 shrink-0 tabular-nums text-gray-600"><?= $b['jam'] === null ? '' : esc(jam_id($b['jam'])) ?></span>
                                        <span class="min-w-0 break-words"><span class="font-semibold text-gray-900"><?= esc($b['nomor']) ?></span> – <?= esc($b['nama']) ?></span>
                                    </a>
                                </li>
                            <?php endforeach ?>
                        </ol>
                    </section>
                <?php endforeach ?>
            </div>
        </nav>

        <?php
        $isi = '<div data-kop-hasil-lengkap>';

        foreach (BukuHasil::barisKop($data['hari']) as $baris) {
            $isi .= $baris === '' ? '' : '<p class="kop-baris">' . esc($baris) . '</p>';
        }

        $isi .= '<div class="garis" aria-hidden="true">' . LembarResmi::garis() . '</div></div>';

        foreach ($event as $i => $e) {
            $isi .= view('hasil/lembar_resmi/_nomor', ['e' => $e, 'garisAtas' => $i > 0, 'tautan' => true], ['saveData' => false]);
        }
        ?>
        <?= view('hasil/lembar_resmi/_bingkai', ['label' => 'Lembar resmi Hasil Lengkap', 'isi' => $isi], ['saveData' => false]) ?>

        <p><a href="<?= site_url('hasil/klasemen') ?>" class="inline-flex min-h-11 items-center gap-1 font-semibold text-primary-700 hover:underline">Lihat klasemen sekolah<?= ikon('arrow-right', 'size-4') ?></a></p>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
