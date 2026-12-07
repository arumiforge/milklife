<?php
/**
 * Halaman publik hasil lomba (F8-04, K124), tata letak baru `publik_tw`
 * (F9-03): nomor yang sudah diterbitkan admin per kelompok umur, dengan
 * juara I–III dari babak Final, lalu kartu ajakan pasang aplikasi (F13-09,
 * K227). Tombol Hasil Lengkap membuka semua hasil bergaya lembar resmi (F15-16). Pengendali: `App\Controllers\HasilController::index()`.
 *
 * @var CodeIgniter\View\View $this
 * @var string                $namaAcara
 * @var list<array{id: int, nama: string, nomor: list<array<string, mixed>>}> $kelompokUmur `HasilLomba::daftarNomor(true)`
 * @var array<int, list<array<string, mixed>>> $juara id nomor => juara (`HasilLomba::juara(true)`)
 */
use App\Libraries\Hasil\Klasemen;
use App\Libraries\Istilah;

$romawi = [1 => 'I', 2 => 'II', 3 => 'III'];
?>
<?= $this->extend('tata_letak/publik_tw') ?>

<?= $this->section('judul') ?>Hasil Lomba – <?= esc($namaAcara) ?><?= $this->endSection() ?>

<?= $this->section('keterangan') ?>Hasil resmi lomba per kelompok umur dan nomor lomba yang sudah diterbitkan panitia.<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<?= view('tata_letak/_judul_halaman_tw', [
    'inggris' => 'Results',
    'judul' => 'Hasil lomba',
    'ikon'  => 'trophy',
    'gambar' => 'judul/hasil.webp',
    'teks'  => 'Hasil resmi ' . $namaAcara . ' dari panitia, per kelompok umur dan nomor lomba.',
    'jejak' => [['Beranda', site_url('/')], ['Hasil']],
    // Hasil Lengkap bergaya lembar resmi (F15-16) di samping klasemen.
    'aksi'  => $kelompokUmur === [] ? null : komponen('tombol', ['label' => 'Hasil Lengkap', 'href' => site_url('hasil/lengkap'), 'varian' => 'kedua', 'ikon' => 'file-text', 'atribut' => ['data-tautan-hasil-lengkap' => true]])
        . komponen('tombol', ['label' => 'Lihat klasemen sekolah', 'href' => site_url('hasil/klasemen'), 'varian' => 'kedua', 'ikon' => 'award', 'atribut' => ['data-tautan-klasemen' => true]]),
], ['saveData' => false]) ?>

<div class="mx-auto max-w-screen-xl space-y-10 px-4 py-10">
    <?php if ($kelompokUmur === []) : ?>
        <div id="hasil-kosong">
            <?= komponen('kosong', [
                'gambar' => 'gambar/keadaan/kosong-hasil.webp',
                'ikon'   => 'hourglass',
                'judul'  => 'Hasil belum diterbitkan',
                'teks'   => 'Panitia belum menerbitkan hasil lomba. Hasil tiap nomor tampil di sini setelah diumumkan.',
                'aksi'   => komponen('tombol', ['label' => 'Ke halaman depan', 'href' => site_url('/'), 'varian' => 'kedua', 'ikon' => 'arrow-left']),
            ]) ?>
        </div>
    <?php endif ?>

    <?php foreach ($kelompokUmur as $ku) : ?>
        <section aria-labelledby="hasil-ku-<?= $ku['id'] ?>">
            <h2 class="text-2xl font-extrabold text-primary-900" id="hasil-ku-<?= $ku['id'] ?>"><?= esc(Istilah::kelompokUmur($ku['nama'])) ?></h2>
            <ul class="mt-4 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <?php foreach ($ku['nomor'] as $n) : ?>
                    <?php $n = Istilah::nomor($n); // nama nomor dengan label Putra/Putri/Mix (F15-13) ?>
                    <li class="flex flex-col rounded-2xl border border-gray-200 bg-white p-5 shadow-lembut" data-hasil-nomor="<?= (int) $n['id'] ?>">
                        <h3 class="text-lg font-bold"><a class="inline-flex min-h-11 items-center break-words text-primary-800 hover:underline" href="<?= site_url('hasil/' . $n['id']) ?>"><?= esc($n['nama']) ?></a></h3>
                        <?php if (! $n['dilombakan']) : ?>
                            <?php // Nomor yang tidak dilombakan (F11-03). ?>
                            <p class="mt-2 text-sm text-gray-700" data-tidak-dilombakan><?= esc($n['keterangan']) ?></p>
                        <?php elseif (($juara[$n['id']] ?? []) === []) : ?>
                            <p class="mt-2 text-sm text-gray-600">Juara belum ditetapkan. Lihat hasil semua babak.</p>
                        <?php else : ?>
                            <ol class="mt-3 space-y-2 text-sm">
                                <?php foreach ($juara[$n['id']] as $j) : ?>
                                    <li class="flex items-start gap-2">
                                        <?= komponen('lencana', ['label' => 'Juara ' . ($romawi[$j['peringkat']] ?? $j['peringkat']), 'warna' => Klasemen::NAMA_MEDALI[$j['peringkat']] ?? 'abu', 'kelas' => 'mt-0.5 shrink-0']) ?>
                                        <span class="min-w-0 break-words"><span class="font-semibold text-gray-900"><?= esc($j['nama']) ?></span><?= $n['jenis'] === 'beregu' ? '' : ' <span class="block text-gray-500">' . esc($j['sekolah']) . '</span>' ?></span>
                                    </li>
                                <?php endforeach ?>
                            </ol>
                        <?php endif ?>
                        <?php if ($n['dilombakan']) : ?>
                            <a href="<?= site_url('hasil/' . $n['id']) ?>" class="mt-auto inline-flex min-h-11 items-center gap-1 pt-3 text-sm font-semibold text-primary-700 hover:underline">Lihat semua babak<span class="sr-only"> <?= esc($n['nama']) ?></span><?= ikon('arrow-right', 'size-4') ?></a>
                        <?php endif ?>
                    </li>
                <?php endforeach ?>
            </ul>
        </section>
    <?php endforeach ?>

    <?php if (App\Libraries\Hasil\Rekor::tampil()) : ?>
        <?php // Rekor kejuaraan (F11-06), bila halamannya dinyalakan. ?>
        <p data-tautan-rekor><a href="<?= site_url('rekor') ?>" class="inline-flex min-h-11 items-center gap-1 font-semibold text-primary-700 hover:underline">Lihat rekor kejuaraan<?= ikon('arrow-right', 'size-4') ?></a></p>
    <?php endif ?>

    <?php // Kartu ajakan pasang aplikasi (F13-09, K227), tampil bila peramban bisa memasangnya. ?>
    <?= view('tata_letak/_ajakan_aplikasi', ['teks' => 'Hasil terbaru setiap nomor lomba terbuka langsung dari layar utama HP Anda, tanpa mengetik alamat web.'], ['saveData' => false]) ?>
</div>
<?= $this->endSection() ?>
