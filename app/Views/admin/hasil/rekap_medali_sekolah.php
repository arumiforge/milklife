<?php
/**
 * Rekap perolehan medali per sekolah (F17-56, K385), tab Per sekolah menu
 * Rekap juara, tata letak `admin_tw`. Data dari
 * `Admin\RekapJuaraController::sekolah()`.
 *
 * Pilihan isi (`data-isi-rekap`): Ringkasan dan daftar atlet (bawaan) atau
 * Ringkasan saja (`?isi=ringkasan`). Satu bagian per kelompok
 * (`data-rekap-sekolah`, nama sama dengan tab Per nomor): tabel ringkasan
 * semua sekolah urut klasemen (`data-ringkasan-sekolah`), lalu bila lengkap
 * satu tabel atlet per sekolah bermedali (`data-medali-sekolah`). Atlet dari
 * nomor yang belum terbit diberi tanda. Unduh PDF/Excel per kelompok dan
 * semua kelompok, kedua pilihan isi.
 *
 * @var CodeIgniter\View\View      $this
 * @var list<array<string, mixed>> $kelompok `RekapMedaliSekolah::data()`
 * @var string                     $isi      lengkap | ringkasan
 */

use App\Libraries\Hasil\RekapJuara;
use App\Libraries\Hasil\RekapMedaliSekolah;
use App\Libraries\Hasil\UnduhanRekapMedaliSekolah;

$lengkap    = $isi !== 'ringkasan';
$adaSekolah = RekapMedaliSekolah::berisi($kelompok) !== [];
$kolomAtlet = UnduhanRekapMedaliSekolah::kolomAtlet('web');
$sel        = 'px-2 py-2.5 sm:px-3';
$kepala     = 'bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-700';
// Id bagian atlet satu sekolah, ditaut dari nama sekolah di ringkasan.
$jangkar = static fn (array $k, array $s): string => 'medali-' . $k['kunci'] . '-' . substr(md5($s['npsn'] ?? $s['sekolah']), 0, 10);
// Butir menu unduh: PDF dan Excel untuk kedua pilihan isi, dikelompokkan per isi.
$butirUnduh = static function (string $kelompok = ''): array {
    $butir = [];

    foreach (RekapMedaliSekolah::ISI as $kunci => $label) {
        $kueri = http_build_query(array_filter(['kelompok' => $kelompok, 'isi' => $kunci === 'lengkap' ? '' : $kunci]));

        foreach (['pdf', 'excel'] as $jenis) {
            $butir[] = ['jenis' => $jenis, 'grup' => $label, 'href' => site_url('admin/rekap-juara/sekolah/' . $jenis) . ($kueri === '' ? '' : '?' . $kueri), 'atribut' => ['data-unduh-rekap-sekolah' => $jenis . '-' . $kunci]];
        }
    }

    return $butir;
};
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Rekap perolehan medali<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <div class="flex flex-wrap items-start gap-4">
        <p class="min-w-0 flex-1 basis-72 text-gray-700">
            Perolehan medali tiap sekolah dari babak Final semua nomor lomba, sama dengan medali di klasemen dan diurutkan seperti klasemen.
            Semua sekolah yang punya atlet Lunas di kelompok itu ikut, juga yang belum punya medali. Nama tiap rekap diubah di tab Per nomor.
        </p>
        <?= komponen('menu_unduh', ['namaAksesibel' => 'Unduh rekap perolehan medali semua kelompok', 'label' => 'Unduh semua', 'butir' => $butirUnduh()]) ?>
    </div>

    <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
        <span class="text-sm font-semibold text-gray-700" aria-hidden="true">Isi rekap:</span>
        <?= komponen('tab', [
            'label'   => 'Isi rekap',
            'susun'   => 'lipat',
            'butir'   => array_map(static fn (string $kunci, string $label): array => [
                'label'   => $label,
                'href'    => site_url('admin/rekap-juara/sekolah') . ($kunci === 'lengkap' ? '' : '?isi=' . $kunci),
                'aktif'   => $kunci === $isi,
                'atribut' => ['data-isi' => $kunci],
            ], array_keys(RekapMedaliSekolah::ISI), RekapMedaliSekolah::ISI),
            'kini'    => 'true',
            'atribut' => ['data-isi-rekap' => true],
        ]) ?>
    </div>

    <?php if (! $adaSekolah) : ?>
        <div id="rekap-sekolah-kosong">
            <?= komponen('kosong', ['padat' => true, 'gambar' => ['gambar/admin/kosong-admin.webp', 'gambar/keadaan/kosong-data.webp'], 'ikon' => 'medal', 'judul' => 'Belum ada sekolah peserta', 'teks' => 'Rekap terisi dari sekolah yang pendaftarannya Lunas dan medali dari babak Final di menu Hasil lomba.']) ?>
        </div>
    <?php endif ?>

    <?php if (count($kelompok) > 1) : ?>
        <nav aria-label="Lompat ke rekap" class="flex flex-wrap gap-2">
            <?php foreach ($kelompok as $k) : ?>
                <?= komponen('tombol', ['label' => RekapJuara::judul($k), 'href' => '#rekap-sekolah-' . $k['kunci'], 'varian' => 'kedua', 'ukuran' => 'kecil']) ?>
            <?php endforeach ?>
        </nav>
    <?php endif ?>

    <?php foreach ($kelompok as $k) : ?>
        <?php $kolom = UnduhanRekapMedaliSekolah::kolomRingkasan($k['poin'], 'web'); $idJudul = 'judul-rekap-sekolah-' . $k['kunci']; ?>
        <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-6" id="rekap-sekolah-<?= esc($k['kunci'], 'attr') ?>" aria-labelledby="<?= esc($idJudul, 'attr') ?>" data-rekap-sekolah="<?= esc($k['kunci'], 'attr') ?>">
            <div class="flex flex-wrap items-start gap-3">
                <h2 class="min-w-0 flex-1 basis-60 text-xl font-extrabold text-primary-900" id="<?= esc($idJudul, 'attr') ?>"><?= esc(RekapJuara::judul($k)) ?></h2>
                <?php if ($k['sekolah'] !== []) : ?>
                    <?= komponen('menu_unduh', ['namaAksesibel' => 'Unduh rekap perolehan medali ' . RekapJuara::judul($k), 'ukuran' => 'kecil', 'butir' => $butirUnduh($k['kunci'])]) ?>
                <?php endif ?>
            </div>

            <?php if ($k['sekolah'] === []) : ?>
                <p class="mt-4 text-sm text-gray-600" data-rekap-kosong>Belum ada sekolah peserta di kelompok ini.</p>
            <?php else : ?>
                <div class="relative mt-4 overflow-x-auto rounded-xl border border-gray-200">
                    <table class="w-full text-left text-sm text-gray-700" data-ringkasan-sekolah>
                        <thead class="<?= $kepala ?>">
                            <tr>
                                <th scope="col" class="w-px whitespace-nowrap text-center <?= $sel ?>"><?= esc($kolom['peringkat']) ?></th>
                                <th scope="col" class="<?= $sel ?>"><?= esc($kolom['sekolah']) ?></th>
                                <?php foreach (['emas', 'perak', 'perunggu', 'jumlah', 'poin'] as $m) : ?>
                                    <?php if (isset($kolom[$m])) : ?><th scope="col" class="<?= $m === 'jumlah' ? 'hidden sm:table-cell ' : '' ?>w-px whitespace-nowrap text-center <?= $sel ?>"<?= $m === 'poin' ? ' data-kolom="poin"' : '' ?>><?= esc($kolom[$m]) ?></th><?php endif ?>
                                <?php endforeach ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($k['sekolah'] as $s) : ?>
                                <tr class="border-t border-gray-100 bg-white align-top" data-sekolah-peringkat="<?= (int) $s['peringkat'] ?>">
                                    <td class="text-center font-bold tabular-nums text-gray-900 <?= $sel ?>"><?= (int) $s['peringkat'] ?></td>
                                    <td class="font-semibold break-words text-gray-900 <?= $sel ?>" data-sekolah>
                                        <?php if ($lengkap && $s['jumlah'] > 0) : ?>
                                            <a href="#<?= esc($jangkar($k, $s), 'attr') ?>" class="text-primary-700 underline"><?= esc($s['sekolah']) ?></a>
                                        <?php else : ?>
                                            <?= esc($s['sekolah']) ?>
                                        <?php endif ?>
                                    </td>
                                    <?php foreach (['emas', 'perak', 'perunggu', 'jumlah', 'poin'] as $m) : ?>
                                        <?php if (isset($kolom[$m])) : ?><td class="<?= $m === 'jumlah' ? 'hidden sm:table-cell ' : '' ?>text-center tabular-nums <?= $m === 'jumlah' || $m === 'poin' ? 'font-bold text-gray-900 ' : '' ?><?= $sel ?>" data-<?= $m ?>><?= (int) $s[$m] ?></td><?php endif ?>
                                    <?php endforeach ?>
                                </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($lengkap) : ?>
                    <div class="mt-5 space-y-5">
                        <?php foreach (RekapMedaliSekolah::bermedali($k['sekolah']) as $s) : ?>
                            <?php $regu = array_filter($s['atlet'], static fn (array $a): bool => ! $a['beregu']) === []; ?>
                            <div class="scroll-mt-24" id="<?= esc($jangkar($k, $s), 'attr') ?>" data-medali-sekolah>
                                <h3 class="font-bold text-gray-900"><?= (int) $s['peringkat'] ?>. <?= esc($s['sekolah']) ?></h3>
                                <p class="text-sm text-gray-600"><?= esc($kolom['emas'] . ' ' . $s['emas'] . ', ' . $kolom['perak'] . ' ' . $s['perak'] . ', ' . $kolom['perunggu'] . ' ' . $s['perunggu'] . ', jumlah ' . $s['jumlah'] . (isset($kolom['poin']) ? ', ' . mb_strtolower($kolom['poin']) . ' ' . $s['poin'] : '')) ?></p>
                                <div class="relative mt-2 overflow-x-auto rounded-xl border border-gray-200">
                                    <table class="w-full text-left text-sm text-gray-700">
                                        <thead class="<?= $kepala ?>">
                                            <tr>
                                                <th scope="col" class="w-px whitespace-nowrap text-center <?= $sel ?>"><?= esc($kolomAtlet['no']) ?></th>
                                                <th scope="col" class="<?= $sel ?>"><?= esc($kolomAtlet['nomor']) ?></th>
                                                <?php if (! $regu) : ?><th scope="col" class="w-px whitespace-nowrap <?= $sel ?>"><?= esc($kolomAtlet['bib']) ?></th><?php endif ?>
                                                <th scope="col" class="<?= $sel ?>"><?= esc($kolomAtlet['nama']) ?></th>
                                                <th scope="col" class="w-px whitespace-nowrap <?= $sel ?>"><?= esc($kolomAtlet['prestasi']) ?></th>
                                                <th scope="col" class="w-px whitespace-nowrap text-center <?= $sel ?>"><?= esc($kolomAtlet['juara']) ?></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($s['atlet'] as $a) : ?>
                                                <tr class="border-t border-gray-100 bg-white align-top" data-juara="<?= (int) $a['juara'] ?>">
                                                    <td class="text-center tabular-nums <?= $sel ?>"><?= (int) $a['no'] ?></td>
                                                    <td class="break-words <?= $sel ?>" data-nomor>
                                                        <?= esc(UnduhanRekapMedaliSekolah::judulNomor($a)) ?>
                                                        <?php if (! $a['terbit']) : ?><?= komponen('lencana', ['label' => 'belum terbit', 'warna' => 'abu']) ?><?php endif ?>
                                                    </td>
                                                    <?php if (! $regu) : ?><td class="whitespace-nowrap tabular-nums <?= $sel ?>" data-bib><?= esc($a['bib']) ?></td><?php endif ?>
                                                    <td class="font-semibold break-words text-gray-900 <?= $sel ?>" data-nama><?= esc($a['nama']) ?></td>
                                                    <td class="whitespace-nowrap tabular-nums <?= $sel ?>" data-prestasi><?= esc(RekapJuara::teksPrestasi($a)) ?></td>
                                                    <td class="text-center font-bold tabular-nums text-gray-900 <?= $sel ?>"><?= (int) $a['juara'] ?></td>
                                                </tr>
                                            <?php endforeach ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        <?php endforeach ?>
                    </div>
                <?php endif ?>
            <?php endif ?>
        </section>
    <?php endforeach ?>
</div>
<?= $this->endSection() ?>
