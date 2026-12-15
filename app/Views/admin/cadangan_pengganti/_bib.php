<?php
/**
 * Tab BIB cadangan (F14-17, K256).
 *
 * - Kartu per KU `#ku-<id>` (`[data-ku-cadangan]`): dipesan, dipakai, sisa,
 *   nomor berikutnya, formulir pesan (`bib/tambah`) dan lepas (`bib/lepas`,
 *   dengan konfirmasi), unduh PDF dan ZIP JPG cadangan belum dipakai KU itu.
 * - Unduh semua (`#unduh-cadangan-semua`) dan Excel (`#excel-bib-cadangan`).
 * - Contoh gambar BIB cadangan (`bib/contoh`): gambar kecil 800 px yang
 *   disimpan sementara di server (K398 butir 7). Selama gambar dimuat,
 *   penanda "Memuat contoh…" di belakangnya terlihat; gambar yang sudah
 *   dimuat menutupinya (tanpa skrip).
 * - Tabel `#tabel-bib-cadangan`: nomor, KU, keadaan, atlet, sekolah,
 *   menggantikan siapa, waktu dipakai.
 *
 * ikon-sprite: ticket plus undo-2 printer loader-circle
 *
 * @var CodeIgniter\View\View $this
 * @var list<array{id: int, nama: string, awalan: string, dipesan: int, dipakai: int, sisa: int, berikutnya: string|null, bisa_dipesan: int}> $ringkasan
 * @var list<array<string, mixed>> $baris `DaftarCadanganPengganti::bib()`
 */

use App\Libraries\Panel\BibCadangan;
use App\Libraries\Istilah;

$kartu     = 'rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5';
$kepala    = 'bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-700';
$isian     = 'block min-h-11 w-20 rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-base text-gray-900 tabular-nums focus:border-primary-600 focus:ring-4 focus:ring-primary-100 sm:text-sm';
$totalSisa = array_sum(array_column($ringkasan, 'sisa'));
$alamat    = site_url('admin/cadangan-pengganti/bib');
?>
<section class="<?= $kartu ?>" aria-labelledby="judul-bib-cadangan">
    <div class="grid gap-4 lg:grid-cols-5">
        <div class="min-w-0 space-y-2 lg:col-span-3">
            <h2 class="flex items-center gap-2 text-lg font-bold text-gray-900" id="judul-bib-cadangan"><?= ikon('ticket', 'size-5 text-primary-700') ?> BIB cadangan per kelompok umur</h2>
            <p class="text-sm text-gray-700">
                Pesan BIB cadangan untuk atlet yang datang belakangan, misalnya atlet pengganti. Nomornya melanjutkan nomor atlet (BIB) terakhir di KU itu dan tidak dipakai atlet lain.
            </p>
            <p class="text-sm text-gray-700">
                Atlet pengganti dari Ganti atlet dan atlet di pendaftaran yang baru Lunas otomatis memakai BIB cadangan KU-nya lebih dulu, mulai dari nomor terkecil. Bila cadangan habis, atlet mendapat nomor baru seperti biasa.
            </p>
            <p class="text-sm text-gray-700">
                BIB cadangan dicetak seperti BIB biasa, tetapi nama dan sekolah berupa garis kosong. Tulis nama dan sekolah atletnya dengan tangan saat BIB diberikan.
            </p>
            <?php if ($totalSisa > 0 || $baris !== []) : ?>
                <div class="flex flex-wrap items-center gap-2 pt-1" id="unduh-cadangan-semua">
                    <?php
                    // Satu tombol Unduh bermenu (K305 butir 5): PDF dan ZIP JPG semua KU, Excel daftar BIB cadangan.
                    $butirSemua = [];

                    if ($totalSisa > 0) {
                        $butirSemua[] = ['jenis' => 'pdf', 'href' => $alamat . '/pdf?ku=semua', 'teks' => 'PDF semua KU', 'atribut' => ['id' => 'pdf-cadangan-semua']];
                        $butirSemua[] = ['jenis' => 'zip', 'href' => $alamat . '/zip?ku=semua', 'teks' => 'ZIP JPG semua KU', 'atribut' => ['id' => 'zip-cadangan-semua']];
                    }

                    if ($baris !== []) {
                        $butirSemua[] = ['jenis' => 'excel', 'href' => $alamat . '/excel', 'teks' => 'Excel daftar BIB cadangan', 'atribut' => ['id' => 'excel-bib-cadangan']];
                    }
                    ?>
                    <?php if ($totalSisa > 0) : ?>
                        <span class="text-sm font-semibold text-gray-900">Semua KU (<?= angka($totalSisa) ?> belum dipakai):</span>
                    <?php endif ?>
                    <?= komponen('menu_unduh', ['butir' => $butirSemua, 'namaAksesibel' => 'Unduh BIB cadangan']) ?>
                </div>
            <?php endif ?>
        </div>
        <figure class="min-w-0 lg:col-span-2">
            <div class="relative overflow-hidden rounded-lg border border-gray-200 bg-gray-50">
                <span class="absolute inset-0 flex items-center justify-center gap-2 text-sm text-gray-600" id="memuat-contoh-bib-cadangan" aria-hidden="true">
                    <?= ikon('loader-circle', 'size-5 motion-safe:animate-spin') ?> Memuat contoh…
                </span>
                <img src="<?= site_url('admin/cadangan-pengganti/bib/contoh') ?>" class="relative block h-auto w-full" id="contoh-bib-cadangan"
                    alt="Contoh BIB cadangan: nomor atlet dengan garis kosong untuk nama dan sekolah" width="800" height="566" loading="lazy" decoding="async">
            </div>
            <figcaption class="mt-1.5 text-xs text-gray-600">Contoh hasil cetak dengan latar yang berlaku di Cetak BIB.</figcaption>
        </figure>
    </div>
</section>

<?php if ($ringkasan === []) : ?>
    <?= komponen('kosong', ['padat' => true, 'ikon' => 'ticket', 'judul' => 'Belum ada kelompok umur', 'teks' => 'Atur kelompok umur dan awalan nomor atlet (BIB) di Pengaturan > Kelompok umur.']) ?>
<?php else : ?>
    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3" id="kartu-ku-cadangan">
        <?php foreach ($ringkasan as $ku) : ?>
            <?php $id = (int) $ku['id']; ?>
            <section class="<?= $kartu ?> scroll-mt-20 space-y-3" id="ku-<?= $id ?>" aria-labelledby="judul-ku-<?= $id ?>" data-ku-cadangan="<?= $id ?>">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <h3 class="text-base font-bold text-gray-900" id="judul-ku-<?= $id ?>"><?= esc($ku['nama']) ?></h3>
                        <p class="text-xs text-gray-600"><?= $ku['awalan'] === '' ? 'Belum punya awalan nomor atlet (BIB)' : 'Awalan ' . esc($ku['awalan']) ?></p>
                    </div>
                    <?php if ($ku['sisa'] > 0) : ?>
                        <?= komponen('menu_unduh', ['ikonSaja' => true, 'namaAksesibel' => 'Unduh BIB cadangan ' . $ku['nama'], 'wadah' => 'shrink-0', 'butir' => [
                            ['jenis' => 'pdf', 'href' => $alamat . '/pdf?ku=' . $id, 'atribut' => ['data-unduh-cadangan' => 'pdf']],
                            ['jenis' => 'zip', 'href' => $alamat . '/zip?ku=' . $id, 'teks' => 'ZIP JPG', 'atribut' => ['data-unduh-cadangan' => 'zip']],
                        ]]) ?>
                    <?php endif ?>
                </div>

                <dl class="grid grid-cols-3 gap-2 text-center">
                    <?php foreach (['dipesan' => 'Dipesan', 'dipakai' => 'Dipakai', 'sisa' => 'Sisa'] as $kunci => $label) : ?>
                        <div class="rounded-xl bg-gray-50 px-2 py-2" data-angka="<?= $kunci ?>">
                            <dt class="text-xs font-medium text-gray-600"><?= $label ?></dt>
                            <dd class="text-xl font-extrabold tabular-nums text-gray-900" data-nilai><?= angka((int) $ku[$kunci]) ?></dd>
                        </div>
                    <?php endforeach ?>
                </dl>

                <p class="text-sm text-gray-600" data-berikutnya>
                    <?php if ($ku['awalan'] === '') : ?>
                        Tambahkan awalan di Pengaturan > Kelompok umur dulu.
                    <?php elseif ($ku['berikutnya'] === null) : ?>
                        Awalan sudah penuh. Tambahkan awalan baru di Pengaturan > Kelompok umur.
                    <?php else : ?>
                        Nomor cadangan berikutnya <span class="font-semibold tabular-nums text-gray-900"><?= esc($ku['berikutnya']) ?></span>.
                    <?php endif ?>
                </p>

                <form action="<?= $alamat ?>/tambah" method="post" class="flex flex-wrap items-end gap-2" data-form-tambah>
                    <?= csrf_field() ?>
                    <input type="hidden" name="ku" value="<?= $id ?>">
                    <div>
                        <label for="tambah-<?= $id ?>" class="mb-1 block text-sm font-semibold text-gray-900">Tambah</label>
                        <input type="number" class="<?= $isian ?>" id="tambah-<?= $id ?>" name="jumlah" min="1" max="<?= BibCadangan::JUMLAH_MAKS ?>" inputmode="numeric" required<?= $ku['berikutnya'] === null ? ' disabled' : '' ?>>
                    </div>
                    <?= komponen('tombol', ['label' => 'Pesan cadangan', 'tipe' => 'submit', 'ikon' => 'plus', 'nonaktif' => $ku['berikutnya'] === null]) ?>
                </form>

                <?php if ($ku['sisa'] > 0) : ?>
                    <form action="<?= $alamat ?>/lepas" method="post" class="flex flex-wrap items-end gap-2" data-form-lepas
                        data-konfirmasi="<?= esc('BIB cadangan ' . $ku['nama'] . ' yang belum dipakai dilepas mulai dari nomor terbesar. BIB cadangan yang sudah dicetak dengan nomor itu jangan dipakai lagi.', 'attr') ?>"
                        data-konfirmasi-judul="Lepas BIB cadangan?" data-konfirmasi-tombol="Lepas">
                        <?= csrf_field() ?>
                        <input type="hidden" name="ku" value="<?= $id ?>">
                        <div>
                            <label for="lepas-<?= $id ?>" class="mb-1 block text-sm font-semibold text-gray-900">Lepas</label>
                            <input type="number" class="<?= $isian ?>" id="lepas-<?= $id ?>" name="jumlah" min="1" max="<?= min((int) $ku['sisa'], BibCadangan::JUMLAH_MAKS) ?>" value="1" inputmode="numeric" required>
                        </div>
                        <?= komponen('tombol', ['label' => 'Lepas yang belum dipakai', 'tipe' => 'submit', 'varian' => 'kedua', 'ikon' => 'undo-2']) ?>
                    </form>
                <?php endif ?>
            </section>
        <?php endforeach ?>
    </div>
<?php endif ?>

<section class="<?= $kartu ?> space-y-3" aria-labelledby="judul-daftar-bib-cadangan">
    <div>
        <h2 class="text-lg font-bold text-gray-900" id="judul-daftar-bib-cadangan">Daftar BIB cadangan</h2>
        <p class="mt-1 text-sm text-gray-600">Semua nomor yang dipesan, siapa yang memakainya, dan atlet yang digantikan.</p>
    </div>
    <?php if ($baris === []) : ?>
        <?= komponen('kosong', ['padat' => true,
            'gambar' => ['gambar/admin/kosong-admin.webp', 'gambar/keadaan/kosong-data.webp'],
            'ikon'   => 'ticket',
            'judul'  => 'Belum ada BIB cadangan',
            'teks'   => 'Isi jumlah di kartu kelompok umur di atas, lalu tekan Pesan cadangan.',
        ]) ?>
    <?php else : ?>
        <div class="relative overflow-x-auto rounded-xl border border-gray-200">
            <table class="w-full text-left text-sm text-gray-700" id="tabel-bib-cadangan" data-tabel-klien>
                <caption class="sr-only">Daftar BIB cadangan, urut kelompok umur lalu nomor</caption>
                <thead class="<?= $kepala ?>">
                    <tr>
                        <th scope="col" class="px-3 py-3 text-end sm:px-4" data-bentuk="nomor">No</th>
                        <th scope="col" class="px-3 py-3 sm:px-4"><?= esc(Istilah::web('bib')) ?></th>
                        <th scope="col" class="px-3 py-3 sm:px-4" data-saring-kolom><?= esc(Istilah::web('ku')) ?></th>
                        <th scope="col" class="px-3 py-3 sm:px-4" data-saring-kolom>Keadaan</th>
                        <th scope="col" class="px-3 py-3 sm:px-4">Atlet</th>
                        <th scope="col" class="hidden px-3 py-3 sm:px-4 md:table-cell"><?= esc(Istilah::web('sekolah')) ?></th>
                        <th scope="col" class="hidden px-3 py-3 sm:px-4 lg:table-cell">Menggantikan</th>
                        <th scope="col" class="hidden px-3 py-3 sm:px-4 lg:table-cell">Dipakai</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($baris as $i => $b) : ?>
                        <tr class="border-t border-gray-100 hover:bg-gray-50" data-bib="<?= esc($b['nomor_dada'], 'attr') ?>" data-keadaan="<?= $b['dipakai'] ? 'dipakai' : 'belum' ?>">
                            <td class="px-3 py-3 text-end text-gray-500 sm:px-4"><?= $i + 1 ?></td>
                            <td class="whitespace-nowrap px-3 py-3 font-bold tabular-nums text-gray-900 sm:px-4"><?= esc($b['nomor_dada']) ?></td>
                            <td class="whitespace-nowrap px-3 py-3 sm:px-4"><?= esc($b['ku']) ?></td>
                            <td class="whitespace-nowrap px-3 py-3 sm:px-4" data-saring="<?= esc($b['keadaan'], 'attr') ?>">
                                <?= komponen('lencana', ['label' => $b['keadaan'], 'warna' => $b['dipakai'] ? 'hijau' : 'kuning']) ?>
                            </td>
                            <td class="px-3 py-3 sm:px-4" data-tanpa-ringkas>
                                <?php if ($b['atlet'] !== '') : ?>
                                    <span class="font-semibold text-gray-900"><?= esc($b['atlet']) ?></span>
                                    <?php if ($b['diganti_lagi']) : ?>
                                        <span class="block text-xs text-gray-600">sudah diganti atlet lain</span>
                                    <?php endif ?>
                                    <span class="block text-xs text-gray-600 md:hidden"><?= esc($b['sekolah']) ?></span>
                                <?php else : ?>
                                    <span class="text-gray-500">Belum ada</span>
                                <?php endif ?>
                                <?php if ($b['menggantikan'] !== '') : ?>
                                    <span class="block text-xs text-gray-600 lg:hidden">Menggantikan <?= esc($b['menggantikan']) ?></span>
                                <?php endif ?>
                            </td>
                            <td class="hidden px-3 py-3 sm:px-4 md:table-cell">
                                <?php if ($b['pendaftaran_id'] !== null) : ?>
                                    <a class="text-primary-700 hover:underline" href="<?= site_url('admin/pendaftaran/' . $b['pendaftaran_id']) ?>"><?= esc($b['sekolah']) ?></a>
                                <?php endif ?>
                            </td>
                            <td class="hidden px-3 py-3 sm:px-4 lg:table-cell"><?= esc($b['menggantikan']) ?></td>
                            <td class="hidden whitespace-nowrap px-3 py-3 sm:px-4 lg:table-cell"><?= esc($b['dipakai_pada']) ?></td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
</section>
