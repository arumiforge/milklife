<?php
/**
 * Sekolah per KU (F14-12, K249): jumlah sekolah (tim) di setiap kelompok
 * umur, bukan jumlah atlet. Data dari `SekolahPerKuController::index()`,
 * angkanya dari `Panel\SekolahPerKu::susun()`.
 *
 * - Kartu angka `#angka-sekolah-ku`: sekolah unik, sekolah putra/putri, KU
 *   yang punya sekolah.
 * - Tabel ringkas `#tabel-ringkas-ku`: satu baris per KU (urutan Pengaturan)
 *   dan baris Jumlah (sekolah unik, bukan penjumlahan). Baris membuka
 *   rincian KU itu (`?ku=<id>#rincian-ku`).
 * - Rincian `#rincian-ku`: tab KU, daftar sekolah `#tabel-sekolah-ku` dan
 *   sekolah per nomor lomba `#tabel-nomor-ku`. Semua tabel `data-tabel-klien`
 *   (`tabel-admin.js`: cari, urut, saringan kolom, berhalaman).
 * - Unduh Excel `#excel-sekolah-ku`: lembar Ringkas, satu lembar per KU, Per
 *   nomor lomba.
 *
 * ikon-sprite: building-2 users list-checks chevron-right
 *
 * @var CodeIgniter\View\View $this
 * @var array{
 *     ku: array<int, array{id: int, nama: string, sekolah: int, putra: int, putri: int, atlet: int}>,
 *     jumlah: array{sekolah: int, putra: int, putri: int, atlet: int, ku: int},
 *     sekolah: array<int, list<array{kunci: string, nama: string, npsn: string, kabupaten: string, putra: int, putri: int, atlet: int}>>,
 *     nomor: array<int, list<array{id: int, nama: string, kategori: string, jenis: string, sekolah: int, atlet: int, regu: int|null}>>
 * } $data
 * @var int|null $pilih id KU yang rinciannya tampil
 */

$angka   = static fn (int $n): string => number_format($n, 0, ',', '.');
$kartu   = 'rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5';
$kepala  = 'bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-700';
$jumlah  = $data['jumlah'];
$kuPilih = $pilih !== null ? ($data['ku'][$pilih] ?? null) : null;
$sekolah = $pilih !== null ? ($data['sekolah'][$pilih] ?? []) : [];
$nomor   = $pilih !== null ? ($data['nomor'][$pilih] ?? []) : [];
// Nama yang dipakai lebih dari satu sekolah di KU ini: dibedakan dengan NPSN dan kabupaten.
$kembar  = array_filter(array_count_values(array_map(static fn (array $s): string => mb_strtolower($s['nama']), $sekolah)), static fn (int $n): bool => $n > 1);
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('tabel') ?>ya<?= $this->endSection() ?>

<?= $this->section('judul') ?>Sekolah per KU<?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Sekolah per KU<?= $this->endSection() ?>

<?= $this->section('jejak') ?><?= view('admin/_jejak_tw', ['jejak' => [['label' => 'Sekolah per KU']]], ['saveData' => false]) ?><?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="min-w-0 space-y-4 p-4 sm:px-6 sm:py-4" id="sekolah-per-ku">
    <section class="<?= $kartu ?>" aria-labelledby="judul-sekolah-ku">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0 flex-1 basis-64">
                <h2 class="flex items-center gap-2 text-lg font-bold text-gray-900" id="judul-sekolah-ku"><?= ikon('building-2', 'size-5 text-primary-700') ?> Sekolah di setiap kelompok umur</h2>
                <p class="mt-1 text-sm text-gray-600">Satu sekolah dihitung satu kali di tiap KU, berapa pun atletnya. Sekolah yang ikut di beberapa KU terhitung di setiap KU itu, tetapi hanya sekali di Jumlah.</p>
                <p class="mt-1 text-sm text-gray-600" id="keterangan-hitung">Hanya pendaftaran Lunas. Atlet yang ditandai Tidak ikut saat daftar ulang tidak dihitung. Anggota regu beregu ikut menghitung sekolahnya di KU regu itu.</p>
            </div>
            <?php if ($jumlah['sekolah'] > 0) : ?>
                <?= komponen('tombol_unduh', ['jenis' => 'excel', 'href' => site_url('admin/sekolah-per-ku/excel'), 'label' => 'Unduh Excel sekolah per KU', 'atribut' => ['id' => 'excel-sekolah-ku']]) ?>
            <?php endif ?>
        </div>

        <?php if ($jumlah['sekolah'] > 0) : ?>
            <dl class="mt-3 grid grid-cols-2 gap-3 md:grid-cols-4" id="angka-sekolah-ku">
                <?php foreach ([
                    'sekolah' => ['Sekolah', $jumlah['sekolah'], 'berbeda di semua KU'],
                    'ku'      => ['Kelompok umur', $jumlah['ku'], 'punya sekolah, dari ' . $angka(count($data['ku'])) . ' KU'],
                    'putra'   => ['Sekolah putra', $jumlah['putra'], 'punya atlet putra'],
                    'putri'   => ['Sekolah putri', $jumlah['putri'], 'punya atlet putri'],
                ] as $kunci => [$label, $nilai, $keterangan]) : ?>
                    <div class="min-w-0 rounded-2xl border border-gray-200 bg-white p-3 sm:px-4" data-angka="<?= $kunci ?>">
                        <dt class="text-sm font-medium text-gray-600"><?= $label ?></dt>
                        <dd class="mt-1 text-2xl font-extrabold tabular-nums text-gray-900" data-nilai><?= $angka($nilai) ?></dd>
                        <dd class="mt-0.5 text-xs text-gray-600"><?= esc($keterangan) ?></dd>
                    </div>
                <?php endforeach ?>
            </dl>
        <?php endif ?>
    </section>

    <?php if ($jumlah['sekolah'] === 0) : ?>
        <?= komponen('kosong', ['padat' => true,
            'gambar' => ['gambar/admin/kosong-admin.webp', 'gambar/keadaan/kosong-data.webp'],
            'ikon'   => 'building-2',
            'judul'  => 'Belum ada sekolah yang terhitung',
            'teks'   => 'Angka terisi setelah ada pendaftaran Lunas. Atlet yang ditandai Tidak ikut saat daftar ulang tidak dihitung.',
            'aksi'   => komponen('tombol', ['label' => 'Buka pendaftaran', 'href' => site_url('admin/pendaftaran'), 'varian' => 'kedua']),
        ]) ?>
    <?php else : ?>
        <section class="<?= $kartu ?> space-y-3" aria-labelledby="judul-ringkas-ku">
            <div>
                <h2 class="text-lg font-bold text-gray-900" id="judul-ringkas-ku">Jumlah sekolah per KU</h2>
                <p class="mt-1 text-sm text-gray-600">Pilih baris untuk melihat daftar sekolah di KU itu.</p>
            </div>
            <div class="relative overflow-x-auto rounded-xl border border-gray-200">
                <table class="w-full text-left text-sm text-gray-700" id="tabel-ringkas-ku" data-tabel-klien>
                    <caption class="sr-only">Jumlah sekolah per kelompok umur</caption>
                    <thead class="<?= $kepala ?>">
                        <tr>
                            <th scope="col" class="px-2 py-3 sm:px-4"><span class="sm:hidden">KU</span><span class="max-sm:sr-only">Kelompok umur</span></th>
                            <th scope="col" class="whitespace-nowrap px-2 py-3 text-end sm:px-4">Sekolah</th>
                            <th scope="col" class="whitespace-nowrap px-2 py-3 text-end sm:px-4"><span class="max-sm:sr-only">Sekolah </span>putra</th>
                            <th scope="col" class="whitespace-nowrap px-2 py-3 text-end sm:px-4"><span class="max-sm:sr-only">Sekolah </span>putri</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($data['ku'] as $id => $ku) : ?>
                            <?php $kini = $id === $pilih; ?>
                            <tr class="border-t border-gray-100 <?= $kini ? 'bg-primary-50' : 'hover:bg-gray-50' ?>" data-ku="<?= $id ?>">
                                <th scope="row" class="whitespace-nowrap p-0 font-semibold">
                                    <a class="flex min-h-11 items-center gap-1 px-2 py-3 text-primary-700 hover:underline focus:outline-none focus-visible:ring-4 focus-visible:ring-inset focus-visible:ring-primary-200 sm:px-4" href="<?= site_url('admin/sekolah-per-ku') ?>?ku=<?= $id ?>#rincian-ku"<?= $kini ? ' aria-current="true"' : '' ?>><?= esc($ku['nama']) ?><?= ikon('chevron-right', 'size-4 shrink-0 max-sm:hidden') ?></a>
                                </th>
                                <td class="px-2 py-3 text-end font-semibold tabular-nums text-gray-900 sm:px-4" data-kolom="sekolah"><?= $angka($ku['sekolah']) ?></td>
                                <td class="px-2 py-3 text-end tabular-nums sm:px-4" data-kolom="putra"><?= $angka($ku['putra']) ?></td>
                                <td class="px-2 py-3 text-end tabular-nums sm:px-4" data-kolom="putri"><?= $angka($ku['putri']) ?></td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                    <tfoot class="border-t-2 border-gray-200 bg-gray-50 font-semibold text-gray-900">
                        <tr data-jumlah>
                            <th scope="row" class="px-2 py-3 sm:px-4">Jumlah</th>
                            <td class="px-2 py-3 text-end tabular-nums sm:px-4" data-kolom="sekolah"><?= $angka($jumlah['sekolah']) ?></td>
                            <td class="px-2 py-3 text-end tabular-nums sm:px-4" data-kolom="putra"><?= $angka($jumlah['putra']) ?></td>
                            <td class="px-2 py-3 text-end tabular-nums sm:px-4" data-kolom="putri"><?= $angka($jumlah['putri']) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <p class="text-sm text-gray-600" id="keterangan-jumlah">Jumlah menghitung setiap sekolah sekali, jadi bisa lebih kecil daripada penjumlahan baris di atasnya.</p>
        </section>

        <section class="min-w-0 space-y-4 scroll-mt-20" id="rincian-ku" aria-labelledby="judul-rincian-ku">
            <h2 class="sr-only" id="judul-rincian-ku">Rincian <?= esc($kuPilih['nama'] ?? '') ?></h2>
            <nav aria-label="Pilih kelompok umur" class="min-w-0">
                <ul class="-mx-4 flex gap-1 overflow-x-auto border-b border-gray-200 px-4 sm:mx-0 sm:px-0" id="tab-ku">
                    <?php foreach ($data['ku'] as $id => $ku) : ?>
                        <?php $kini = $id === $pilih; ?>
                        <li class="shrink-0">
                            <a class="relative -mb-px inline-flex min-h-11 items-center gap-1.5 whitespace-nowrap border-b-2 px-3 text-sm font-semibold <?= $kini ? 'border-primary-700 text-primary-700' : 'border-transparent text-gray-600 hover:border-gray-300 hover:text-gray-900' ?>" href="<?= site_url('admin/sekolah-per-ku') ?>?ku=<?= $id ?>#rincian-ku"<?= $kini ? ' aria-current="page"' : '' ?> data-tab-ku="<?= $id ?>">
                                <?= esc($ku['nama']) ?> <span class="rounded-full bg-gray-100 px-2 text-xs font-semibold text-gray-700 tabular-nums"><?= $angka($ku['sekolah']) ?><span class="sr-only"> sekolah</span></span>
                            </a>
                        </li>
                    <?php endforeach ?>
                </ul>
            </nav>

            <?php if ($kuPilih !== null) : ?>
                <section class="<?= $kartu ?> space-y-3" aria-labelledby="judul-sekolah-pilih">
                    <div>
                        <h3 class="text-lg font-bold text-gray-900" id="judul-sekolah-pilih">Sekolah di <?= esc($kuPilih['nama']) ?></h3>
                        <p class="mt-1 text-sm text-gray-600" id="ringkas-sekolah-pilih"><?= $angka($kuPilih['sekolah']) ?> sekolah, <?= $angka($kuPilih['atlet']) ?> atlet di KU ini.</p>
                    </div>
                    <?php if ($sekolah === []) : ?>
                        <?= komponen('kosong', ['padat' => true, 'ikon' => 'building-2', 'judul' => 'Belum ada sekolah di ' . $kuPilih['nama'], 'teks' => 'Belum ada atlet dari pendaftaran Lunas di KU ini.']) ?>
                    <?php else : ?>
                        <div class="relative overflow-x-auto rounded-xl border border-gray-200">
                            <table class="w-full text-left text-sm text-gray-700" id="tabel-sekolah-ku" data-tabel-klien>
                                <caption class="sr-only">Sekolah di <?= esc($kuPilih['nama']) ?>, urut nama</caption>
                                <thead class="<?= $kepala ?>">
                                    <tr>
                                        <th scope="col" class="px-3 py-3 text-end sm:px-4" data-bentuk="nomor">No</th>
                                        <th scope="col" class="px-3 py-3 sm:px-4">Sekolah</th>
                                        <th scope="col" class="hidden px-3 py-3 sm:px-4 md:table-cell">NPSN</th>
                                        <th scope="col" class="hidden px-3 py-3 sm:px-4 md:table-cell" data-saring-kolom>Kabupaten</th>
                                        <th scope="col" class="hidden px-3 py-3 text-end sm:table-cell sm:px-4">Putra</th>
                                        <th scope="col" class="hidden px-3 py-3 text-end sm:table-cell sm:px-4">Putri</th>
                                        <th scope="col" class="px-3 py-3 text-end sm:px-4">Atlet</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($sekolah as $i => $s) : ?>
                                        <?php $npsn = $s['npsn'] !== '' ? $s['npsn'] : 'Tanpa NPSN'; ?>
                                        <tr class="border-t border-gray-100 hover:bg-gray-50" data-sekolah="<?= esc($s['kunci'], 'attr') ?>">
                                            <td class="px-3 py-3 text-end text-gray-500 sm:px-4"><?= $i + 1 ?></td>
                                            <td class="px-3 py-3 sm:px-4" data-tanpa-ringkas>
                                                <span class="font-semibold text-gray-900"><?= esc($s['nama']) ?></span>
                                                <?php if (isset($kembar[mb_strtolower($s['nama'])])) : ?>
                                                    <?= komponen('lencana', ['label' => 'Nama sama', 'warna' => 'abu', 'atribut' => ['data-nama-sama' => '', 'title' => 'Ada sekolah lain bernama sama di KU ini; bedakan dengan NPSN dan kabupaten.']]) ?>
                                                <?php endif ?>
                                                <span class="block text-xs text-gray-600 md:hidden"><?= esc($npsn) ?> · <?= esc($s['kabupaten']) ?></span>
                                            </td>
                                            <td class="hidden whitespace-nowrap px-3 py-3 tabular-nums sm:px-4 md:table-cell"><?= esc($npsn) ?></td>
                                            <td class="hidden px-3 py-3 sm:px-4 md:table-cell"><?= esc($s['kabupaten']) ?></td>
                                            <td class="hidden px-3 py-3 text-end tabular-nums sm:table-cell sm:px-4"><?= $angka($s['putra']) ?></td>
                                            <td class="hidden px-3 py-3 text-end tabular-nums sm:table-cell sm:px-4"><?= $angka($s['putri']) ?></td>
                                            <td class="px-3 py-3 text-end tabular-nums sm:px-4" data-order="<?= $s['atlet'] ?>">
                                                <span class="font-semibold text-gray-900"><?= $angka($s['atlet']) ?></span>
                                                <span class="block whitespace-nowrap text-xs text-gray-600 sm:hidden"><?= $angka($s['putra']) ?> putra, <?= $angka($s['putri']) ?> putri</span>
                                            </td>
                                        </tr>
                                    <?php endforeach ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif ?>
                </section>

                <section class="<?= $kartu ?> space-y-3" aria-labelledby="judul-nomor-pilih">
                    <div>
                        <h3 class="text-lg font-bold text-gray-900" id="judul-nomor-pilih">Sekolah per nomor lomba di <?= esc($kuPilih['nama']) ?></h3>
                        <p class="mt-1 text-sm text-gray-600">Banyaknya sekolah yang mengirim atlet atau regu ke setiap nomor.</p>
                    </div>
                    <?php if ($nomor === []) : ?>
                        <?= komponen('kosong', ['padat' => true, 'ikon' => 'list-checks', 'judul' => 'Belum ada nomor lomba di ' . $kuPilih['nama'], 'teks' => 'Nomor lomba diatur di Pengaturan > Nomor lomba.']) ?>
                    <?php else : ?>
                        <div class="relative overflow-x-auto rounded-xl border border-gray-200">
                            <table class="w-full text-left text-sm text-gray-700" id="tabel-nomor-ku" data-tabel-klien>
                                <caption class="sr-only">Sekolah per nomor lomba di <?= esc($kuPilih['nama']) ?></caption>
                                <thead class="<?= $kepala ?>">
                                    <tr>
                                        <th scope="col" class="px-3 py-3 text-end sm:px-4" data-bentuk="nomor">No</th>
                                        <th scope="col" class="px-3 py-3 sm:px-4">Nomor lomba</th>
                                        <th scope="col" class="hidden px-3 py-3 sm:table-cell sm:px-4" data-saring-kolom>Kategori</th>
                                        <th scope="col" class="px-3 py-3 text-end sm:px-4">Sekolah</th>
                                        <th scope="col" class="px-3 py-3 text-end sm:px-4">Peserta</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($nomor as $i => $n) : ?>
                                        <?php $peserta = $n['regu'] === null ? $n['atlet'] : $n['regu']; ?>
                                        <tr class="border-t border-gray-100 hover:bg-gray-50" data-nomor="<?= $n['id'] ?>">
                                            <td class="px-3 py-3 text-end text-gray-500 sm:px-4"><?= $i + 1 ?></td>
                                            <td class="px-3 py-3 sm:px-4" data-tanpa-ringkas>
                                                <span class="font-semibold text-gray-900"><?= esc($n['nama']) ?></span>
                                                <span class="block text-xs text-gray-600"><span class="sm:hidden"><?= esc($n['kategori']) ?> · </span><?= esc($n['jenis']) ?></span>
                                            </td>
                                            <td class="hidden whitespace-nowrap px-3 py-3 sm:table-cell sm:px-4"><?= esc($n['kategori']) ?></td>
                                            <td class="px-3 py-3 text-end font-semibold tabular-nums text-gray-900 sm:px-4" data-kolom="sekolah"><?= $angka($n['sekolah']) ?></td>
                                            <td class="whitespace-nowrap px-3 py-3 text-end tabular-nums sm:px-4" data-order="<?= $peserta ?>"><?= $angka($peserta) ?> <?= $n['regu'] === null ? 'atlet' : 'regu' ?></td>
                                        </tr>
                                    <?php endforeach ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif ?>
                </section>
            <?php endif ?>
        </section>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
