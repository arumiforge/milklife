<?php
/**
 * Rekap juara umum (K405), tab Juara umum menu Rekap juara, tata letak
 * `admin_tw`. Data dari `Admin\RekapJuaraController::juaraUmum()`.
 *
 * Satu bagian per klasemen (`data-juara-umum`, nama sama dengan tab Per
 * nomor) berisi tabel tiga besar (`data-tiga-besar`): Juara umum dengan
 * lencana medali, Sekolah, Juara I–III, Jumlah, dan Poin bila metode Poin.
 * Klasemen sementara diberi lencana dan keterangan; sekolah yang medalinya
 * masih ada dari nomor belum terbit diberi tanda. Unduh PDF/Excel per
 * klasemen dan semua klasemen.
 *
 * @var CodeIgniter\View\View      $this
 * @var list<array<string, mixed>> $kelompok `RekapJuaraUmum::data()`
 */

use App\Libraries\Hasil\Klasemen;
use App\Libraries\Hasil\RekapJuara;
use App\Libraries\Hasil\RekapJuaraUmum;
use App\Libraries\Hasil\UnduhanRekapJuaraUmum;

$adaJuara = RekapJuaraUmum::berisi($kelompok) !== [];
$sel      = 'px-2 py-2.5 sm:px-3';
$kepala   = 'bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-700';
$romawi   = [1 => 'I', 2 => 'II', 3 => 'III'];
$butirUnduh = static function (string $kelompok = ''): array {
    $kueri = $kelompok === '' ? '' : '?' . http_build_query(['kelompok' => $kelompok]);

    return array_map(static fn (string $jenis): array => [
        'jenis'   => $jenis,
        'href'    => site_url('admin/rekap-juara/juara-umum/' . $jenis) . $kueri,
        'atribut' => ['data-unduh-juara-umum' => $jenis],
    ], ['pdf', 'excel']);
};
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Rekap juara umum<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <div class="flex flex-wrap items-start gap-4">
        <p class="min-w-0 flex-1 basis-72 text-gray-700">
            Tiga sekolah teratas tiap klasemen, sama dengan menu Klasemen dan dihitung dari babak Final semua nomor lomba, termasuk yang belum terbit.
            Sekolah dengan peringkat sama tampil semua. Nama tiap rekap diubah di tab Per nomor.
        </p>
        <?php if ($adaJuara) : ?>
            <?= komponen('menu_unduh', ['namaAksesibel' => 'Unduh rekap juara umum semua klasemen', 'label' => 'Unduh semua', 'butir' => $butirUnduh()]) ?>
        <?php endif ?>
    </div>

    <?php if (! $adaJuara) : ?>
        <div id="juara-umum-kosong">
            <?= komponen('kosong', ['padat' => true, 'gambar' => ['gambar/admin/kosong-admin.webp', 'gambar/keadaan/kosong-data.webp'], 'ikon' => 'trophy', 'judul' => 'Belum ada juara umum', 'teks' => 'Rekap terisi setelah peringkat babak Final diisi di menu Hasil lomba.']) ?>
        </div>
    <?php endif ?>

    <?php foreach ($kelompok as $k) : ?>
        <?php $kolom = UnduhanRekapJuaraUmum::kolom($k['poin'], 'web'); $idJudul = 'judul-juara-umum-' . $k['kunci']; $sementara = UnduhanRekapJuaraUmum::teksSementara($k); ?>
        <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-6" id="juara-umum-<?= esc($k['kunci'], 'attr') ?>" aria-labelledby="<?= esc($idJudul, 'attr') ?>" data-juara-umum="<?= esc($k['kunci'], 'attr') ?>">
            <div class="flex flex-wrap items-start gap-3">
                <h2 class="min-w-0 flex-1 basis-60 text-xl font-extrabold text-primary-900" id="<?= esc($idJudul, 'attr') ?>">
                    <?= esc(RekapJuara::judul($k)) ?>
                    <?php if ($k['sementara']) : ?><?= komponen('lencana', ['label' => 'sementara', 'warna' => 'kuning', 'kelas' => 'ml-1 align-middle', 'atribut' => ['data-sementara' => true]]) ?><?php endif ?>
                </h2>
                <?php if ($k['sekolah'] !== []) : ?>
                    <?= komponen('menu_unduh', ['namaAksesibel' => 'Unduh rekap juara umum ' . RekapJuara::judul($k), 'ukuran' => 'kecil', 'butir' => $butirUnduh($k['kunci'])]) ?>
                <?php endif ?>
            </div>
            <?php if ($sementara !== '') : ?><p class="mt-1 text-sm text-gray-600"><?= esc($sementara) ?></p><?php endif ?>

            <?php if ($k['sekolah'] === []) : ?>
                <p class="mt-4 text-sm text-gray-600" data-rekap-kosong>Belum ada juara di klasemen ini.</p>
            <?php else : ?>
                <div class="relative mt-4 overflow-x-auto rounded-xl border border-gray-200">
                    <table class="w-full text-left text-sm text-gray-700" data-tiga-besar>
                        <thead class="<?= $kepala ?>">
                            <tr>
                                <th scope="col" class="w-px whitespace-nowrap <?= $sel ?>"><?= esc($kolom['peringkat']) ?></th>
                                <th scope="col" class="<?= $sel ?>"><?= esc($kolom['sekolah']) ?></th>
                                <?php foreach (['emas', 'perak', 'perunggu', 'jumlah', 'poin'] as $m) : ?>
                                    <?php if (isset($kolom[$m])) : ?><th scope="col" class="<?= $m === 'jumlah' ? 'hidden sm:table-cell ' : '' ?>w-px whitespace-nowrap text-center <?= $sel ?>"<?= $m === 'poin' ? ' data-kolom="poin"' : '' ?>><?= esc($kolom[$m]) ?></th><?php endif ?>
                                <?php endforeach ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($k['sekolah'] as $s) : ?>
                                <tr class="border-t border-gray-100 bg-white align-top" data-peringkat="<?= (int) $s['peringkat'] ?>">
                                    <td class="whitespace-nowrap <?= $sel ?>">
                                        <?= komponen('lencana', ['label' => $romawi[$s['peringkat']], 'atribut' => ['title' => 'Juara umum ' . $romawi[$s['peringkat']]], 'warna' => Klasemen::NAMA_MEDALI[$s['peringkat']]]) ?>
                                    </td>
                                    <td class="font-semibold break-words text-gray-900 <?= $sel ?>" data-sekolah>
                                        <?= esc($s['sekolah']) ?>
                                        <?php if ($s['belum_terbit'] > 0) : ?><?= komponen('lencana', ['label' => $s['belum_terbit'] . ' juara belum terbit', 'warna' => 'abu', 'kelas' => 'ml-1']) ?><?php endif ?>
                                    </td>
                                    <?php foreach (['emas', 'perak', 'perunggu', 'jumlah', 'poin'] as $m) : ?>
                                        <?php if (isset($kolom[$m])) : ?><td class="<?= $m === 'jumlah' ? 'hidden sm:table-cell ' : '' ?>text-center tabular-nums <?= $m === 'jumlah' || $m === 'poin' ? 'font-bold text-gray-900 ' : '' ?><?= $sel ?>" data-<?= $m ?>><?= (int) $s[$m] ?></td><?php endif ?>
                                    <?php endforeach ?>
                                </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            <?php endif ?>
        </section>
    <?php endforeach ?>
</div>
<?= $this->endSection() ?>
