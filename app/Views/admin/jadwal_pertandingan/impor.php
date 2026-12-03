<?php
/**
 * Pratinjau unggahan Excel jadwal panitia (F12-11, K208), tata letak
 * Tailwind `admin_tw`. Data dari `Admin\JadwalPertandinganController::pratinjau()`
 * (`ImporJadwal::rencana()`).
 *
 * - Ringkasan jumlah baris baru, berubah, sama, dan bermasalah.
 * - Ponsel dan tablet: kartu per baris; layar lebar: tabel. Baris bermasalah di atas,
 *   dengan alasannya, karena dilewati saat disimpan.
 * - Simpan hanya menyimpan baris baru dan berubah; Batal membuang isi berkas.
 *
 * @var CodeIgniter\View\View      $this
 * @var string                     $nama      nama berkas unggahan
 * @var list<array<string, mixed>> $baris     baris rencana
 * @var array<string, int>         $ringkasan baru, ubah, sama, masalah
 * @var int                        $babakBaru jumlah babak yang akan dibuat
 */

use App\Libraries\Hasil\JadwalExcel;
use App\Libraries\Hasil\SesiLomba;
use App\Models\NomorLombaModel;

// ikon-sprite: circle-plus pencil circle-check circle-alert save x upload
$label = ['baru' => 'Baru', 'ubah' => 'Berubah', 'sama' => 'Sama', 'masalah' => 'Bermasalah'];
$warna = ['baru' => 'hijau', 'ubah' => 'kuning', 'sama' => 'abu', 'masalah' => 'merah'];
$ikon  = ['baru' => 'circle-plus', 'ubah' => 'pencil', 'sama' => 'circle-check', 'masalah' => 'circle-alert'];
$urut  = ['masalah' => 0, 'baru' => 1, 'ubah' => 2, 'sama' => 3];
$simpan = $ringkasan['baru'] + $ringkasan['ubah'];

usort($baris, static fn (array $a, array $b): int => [$urut[$a['status']], $a['lembar'], $a['baris']] <=> [$urut[$b['status']], $b['lembar'], $b['baris']]);

$banyakLembar = count(array_unique(array_column($baris, 'lembar')));
$kosong       = '<span class="text-gray-500">kosong</span>';
// Isian yang terbaca ditulis dalam bentuk baku (07.00, Semi final, Putra), supaya
// panitia melihat cara web membacanya; yang tidak terbaca ditulis apa adanya.
$teks = static fn (array $b, string $kunci): string => $b['asli'][$kunci] === '' ? $kosong : esc($b['asli'][$kunci]);
$waktu = static function (array $b) use ($teks): string {
    $tanggal = $b['tanggal'] !== null ? esc(JadwalExcel::tulisTanggal($b['tanggal'])) . ($b['asli']['tanggal'] === '' ? ' <span class="text-xs text-gray-500" data-tanggal-dari>(' . (($b['tanggal_dari'] ?? 'atas') === 'lembar' ? 'dari nama lembar' : 'ikut baris atas') . ')</span>' : '') : $teks($b, 'tanggal');
    $jam     = $b['jam'] !== null ? esc(SesiLomba::tulisJam($b['jam'])) : $teks($b, 'jam');

    return $tanggal . '<span class="block font-semibold text-gray-900">' . $jam . '</span>';
};
$nomor   = static fn (array $b): string => $teks($b, 'nomor');
$rincian = static fn (array $b): string => implode(' · ', [
    $b['kategori'] !== null ? esc(NomorLombaModel::KATEGORI[$b['kategori']] ?? '') : $teks($b, 'kategori'),
    $teks($b, 'ku'),
    $b['babak'] !== null ? esc($b['babak']) : $teks($b, 'babak'),
    'Heat ' . ($b['seri'] !== null ? $b['seri'] : $teks($b, 'seri')),
]);
$letak   = static fn (array $b): string => 'Baris ' . $b['baris'] . ($banyakLembar > 1 ? ' (lembar ' . $b['lembar'] . ')' : '');
$catatan = static function (array $b): string {
    if ($b['status'] === 'masalah') {
        return '<ul class="list-disc space-y-0.5 ps-4 text-red-800">' . implode('', array_map(static fn (string $a): string => '<li>' . esc($a) . '</li>', $b['alasan'])) . '</ul>';
    }

    return '<span class="block text-gray-900">Cocok dengan ' . esc($b['label']) . '.</span><span class="text-gray-700">' . esc($b['keterangan']) . '</span>';
};
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Pratinjau Excel jadwal<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-ringkasan-impor">
        <h2 id="judul-ringkasan-impor" class="text-lg font-bold text-gray-900">Periksa sebelum disimpan</h2>
        <p class="mt-1 text-sm break-words text-gray-600">Berkas <span class="font-semibold text-gray-900"><?= esc($nama) ?></span> berisi <?= count($baris) ?> baris. Jadwal web belum berubah sampai Anda menekan Simpan.</p>
        <dl class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-4" data-ringkasan-impor>
            <?php foreach ($label as $kunci => $teks) : ?>
                <div class="rounded-xl border border-gray-200 p-3" data-ringkasan="<?= $kunci ?>">
                    <dt class="text-sm text-gray-600"><?= komponen('lencana', ['label' => $teks, 'warna' => $warna[$kunci], 'ikon' => $ikon[$kunci]]) ?></dt>
                    <dd class="mt-1 text-2xl font-bold text-gray-900"><?= $ringkasan[$kunci] ?></dd>
                </div>
            <?php endforeach ?>
        </dl>
        <ul class="mt-3 list-disc space-y-1 ps-5 text-sm text-gray-700">
            <li>Baris baru dan berubah disimpan<?= $babakBaru > 0 ? '. ' . $babakBaru . ' babak yang belum ada akan dibuat' : '' ?>.</li>
            <li>Baris bermasalah dilewati. Perbaiki di Excel lalu unggah lagi, atau simpan dulu yang sudah benar.</li>
            <li>Hasil yang sudah diisi juri dan jadwal yang tidak ada di berkas tidak berubah.</li>
        </ul>
        <div class="mt-4 flex flex-wrap gap-2">
            <?php if ($simpan > 0) : ?>
                <form action="<?= site_url('admin/jadwal-pertandingan/impor/simpan') ?>" method="post"
                    data-konfirmasi="<?= esc($simpan . ' baris jadwal akan disimpan' . ($ringkasan['masalah'] > 0 ? ' dan ' . $ringkasan['masalah'] . ' baris bermasalah dilewati' : '') . '.', 'attr') ?>" data-konfirmasi-judul="Simpan jadwal dari Excel?" data-konfirmasi-tombol="Simpan jadwal" data-konfirmasi-jenis="utama">
                    <?= csrf_field() ?>
                    <?= komponen('tombol', ['label' => 'Simpan ' . $simpan . ' baris', 'tipe' => 'submit', 'ikon' => 'save', 'atribut' => ['data-simpan-impor' => '']]) ?>
                </form>
            <?php else : ?>
                <p class="flex min-h-11 items-center text-sm font-semibold text-gray-700">Tidak ada baris baru atau berubah untuk disimpan.</p>
            <?php endif ?>
            <form action="<?= site_url('admin/jadwal-pertandingan/impor/batal') ?>" method="post">
                <?= csrf_field() ?>
                <?= komponen('tombol', ['label' => 'Batal', 'tipe' => 'submit', 'varian' => 'kedua', 'ikon' => 'x', 'atribut' => ['data-batal-impor' => '']]) ?>
            </form>
        </div>
    </section>

    <section class="rounded-2xl border border-gray-200 bg-white shadow-lembut" aria-labelledby="judul-baris-impor" data-tanpa-ringkas>
        <h2 id="judul-baris-impor" class="border-b border-gray-200 p-4 text-lg font-bold text-gray-900 sm:p-5">Isi berkas</h2>

        <ol class="divide-y divide-gray-100 lg:hidden" data-kartu-impor>
            <?php foreach ($baris as $b) : ?>
                <li class="p-4<?= $b['status'] === 'masalah' ? ' bg-red-50' : '' ?>" data-baris-impor="<?= $b['baris'] ?>" data-status="<?= $b['status'] ?>">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-sm font-semibold text-gray-600"><?= esc($letak($b)) ?></span>
                        <?= komponen('lencana', ['label' => $label[$b['status']], 'warna' => $warna[$b['status']], 'ikon' => $ikon[$b['status']]]) ?>
                    </div>
                    <p class="mt-1 font-bold break-words text-gray-900"><?= $nomor($b) ?></p>
                    <p class="text-sm text-gray-700"><?= $rincian($b) ?></p>
                    <p class="text-sm text-gray-700"><?= $waktu($b) ?></p>
                    <div class="mt-1 text-sm"><?= $catatan($b) ?></div>
                </li>
            <?php endforeach ?>
        </ol>

        <div class="hidden lg:block">
            <table class="w-full text-left text-sm text-gray-800" data-tabel-impor>
                <caption class="sr-only">Isi berkas Excel jadwal dan statusnya</caption>
                <thead class="bg-gray-50 text-xs text-gray-700 uppercase">
                    <tr>
                        <th scope="col" class="px-4 py-3">Baris</th>
                        <th scope="col" class="px-4 py-3">Status</th>
                        <th scope="col" class="px-4 py-3">Tanggal dan waktu</th>
                        <th scope="col" class="px-4 py-3">Nomor lomba</th>
                        <th scope="col" class="px-4 py-3">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($baris as $b) : ?>
                        <tr class="<?= $b['status'] === 'masalah' ? 'bg-red-50' : '' ?> align-top" data-baris-impor="<?= $b['baris'] ?>" data-status="<?= $b['status'] ?>">
                            <td class="px-4 py-3 whitespace-nowrap text-gray-600"><?= $b['baris'] ?><?= $banyakLembar > 1 ? '<span class="block text-xs">' . esc($b['lembar']) . '</span>' : '' ?></td>
                            <td class="px-4 py-3 whitespace-nowrap"><?= komponen('lencana', ['label' => $label[$b['status']], 'warna' => $warna[$b['status']], 'ikon' => $ikon[$b['status']]]) ?></td>
                            <td class="px-4 py-3 whitespace-nowrap"><?= $waktu($b) ?></td>
                            <td class="px-4 py-3"><span class="font-semibold text-gray-900"><?= $nomor($b) ?></span><span class="block text-gray-700"><?= $rincian($b) ?></span></td>
                            <td class="w-2/5 px-4 py-3"><?= $catatan($b) ?></td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/konfirmasi.js') ?>"></script>
<?= $this->endSection() ?>
