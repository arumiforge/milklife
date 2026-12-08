<?php
/**
 * Hasil saringan halaman Peserta (F9-12, F14-05): kartu (ponsel), tabel
 * (layar lebar), keadaan kosong, dan tombol halaman.
 *
 * Ditulis di dalam `peserta/index.php`, dan dikirim sendirian sebagai
 * potongan HTML bila `aset/js/peserta.js` meminta alamat yang sama dengan
 * kepala `X-Requested-With` (`PesertaController::index`, K244). Skrip
 * mengganti `[data-hasil-peserta]` dengan potongan baru dan menyalin
 * `data-keterangan` ke kalimat jumlah hasil (`aria-live`) di luar potongan.
 * Judul kolom BIB, Sekolah, dan Kelompok umur memakai label web Pengaturan >
 * Istilah (F15-13).
 *
 * Paginasi bernomor (F15-33, K303 butir 7): Sebelumnya, nomor halaman dengan
 * elipsis (`PesertaPublik::halamanTombol()`, misalnya 1 2 3 … 83), dan
 * Berikutnya; halaman aktif `aria-current="page"`. Semua tautan memakai
 * alamat bersih dengan saringan yang sama (`PesertaPublik::alamat()`, F15-41,
 * misalnya `/peserta/ku-10/putri/2?cari=budi`, tanpa parameter kosong) dan
 * `data-ke-halaman`, jadi `peserta.js` memuatnya tanpa memuat ulang halaman.
 *
 * @var array{q: string, ku: int|null, nomor: int|null, jk: string|null, halaman: int} $saring
 * @var array{baris: list<array<string, mixed>>, total: int, halaman: int, jumlah_halaman: int, per_halaman: int}|null $hasil null bila pembatas laju menolak
 * @var array{ku: array<int, string>, nomor: array<int, array{ku: int, penggal: string}>} $peta `PesertaPublik::peta()`
 */

use App\Controllers\PesertaController;
use App\Libraries\Istilah;
use App\Libraries\PesertaPublik;

$disaring = PesertaPublik::disaring($saring);
$alamat   = static fn (int $halaman): string => PesertaPublik::alamat($saring, $peta, $halaman);
?>
<div data-hasil-peserta data-keterangan="<?= esc(PesertaPublik::keterangan($hasil, $disaring), 'attr') ?>">
    <?php if ($hasil === null) : ?>
        <?= komponen('peringatan', ['jenis' => 'peringatan', 'isi' => esc(PesertaController::PESAN_BATAS)]) ?>
    <?php elseif ($hasil['total'] === 0) : ?>
        <?php if ($disaring) : ?>
            <div data-kosong-cari>
                <?= komponen('kosong', ['gambar' => 'gambar/keadaan/tidak-ketemu.webp', 'ikon' => 'search-x', 'judul' => 'Atlet tidak ditemukan', 'teks' => 'Coba sebagian nama saja, periksa ejaannya, atau hapus saringan. Atlet tampil setelah panitia mengonfirmasi pembayaran sekolahnya.']) ?>
            </div>
        <?php else : ?>
            <div data-kosong-semua>
                <?= komponen('kosong', ['gambar' => 'gambar/keadaan/kosong-data.webp', 'ikon' => 'users', 'judul' => 'Belum ada peserta', 'teks' => 'Daftar peserta tampil setelah panitia mengonfirmasi pembayaran sekolah.']) ?>
            </div>
        <?php endif ?>
    <?php else : ?>
        <div data-wadah-peserta>
            <ul class="grid gap-3 md:hidden" data-daftar-kartu>
                <?php foreach ($hasil['baris'] as $p) : ?>
                    <?= view('peserta/_kartu', ['p' => $p, 'bentuk' => 'kartu'], ['saveData' => false]) ?>
                <?php endforeach ?>
            </ul>

            <div class="tabel-publik hidden md:block">
                <div class="tabel-publik-gulir">
                <table class="w-full text-left text-sm text-gray-700">
                    <caption class="sr-only">Daftar peserta</caption>
                    <thead class="kepala-tabel-publik">
                        <tr>
                            <th scope="col" class="px-4 py-3 whitespace-nowrap"><?= esc(Istilah::web('bib')) ?></th>
                            <th scope="col" class="px-4 py-3">Nama</th>
                            <th scope="col" class="px-4 py-3"><?= esc(Istilah::web('sekolah')) ?></th>
                            <th scope="col" class="px-4 py-3 whitespace-nowrap"><?= esc(Istilah::web('kelompok_umur')) ?></th>
                            <th scope="col" class="px-4 py-3">Nomor lomba</th>
                        </tr>
                    </thead>
                    <tbody data-daftar-baris>
                        <?php foreach ($hasil['baris'] as $p) : ?>
                            <?= view('peserta/_kartu', ['p' => $p, 'bentuk' => 'baris'], ['saveData' => false]) ?>
                        <?php endforeach ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>

        <?php if ($hasil['jumlah_halaman'] > 1) : ?>
            <nav class="mt-6" aria-label="Halaman daftar peserta" data-halaman-peserta>
                <div class="flex flex-wrap items-center justify-between gap-3 sm:flex-nowrap">
                    <?= komponen('tombol', ['label' => 'Sebelumnya', 'href' => $alamat(max(1, $hasil['halaman'] - 1)), 'varian' => 'kedua', 'ikon' => 'chevron-left', 'nonaktif' => $hasil['halaman'] <= 1, 'atribut' => ['data-ke-halaman' => 'sebelum', 'rel' => 'prev']]) ?>
                    <ol class="order-last flex w-full flex-wrap items-center justify-center gap-1 sm:order-none sm:w-auto" data-nomor-halaman>
                        <?php foreach (PesertaPublik::halamanTombol($hasil['halaman'], $hasil['jumlah_halaman']) as $nomorHalaman) : ?>
                            <?php if ($nomorHalaman === null) : ?>
                                <li class="inline-flex size-11 items-center justify-center text-gray-500" aria-hidden="true" data-elipsis>…</li>
                            <?php else : ?>
                                <?php $aktif = $nomorHalaman === $hasil['halaman']; ?>
                                <li><a href="<?= esc($alamat($nomorHalaman), 'attr') ?>" class="nomor-halaman" aria-label="Halaman <?= $nomorHalaman ?>"<?= $aktif ? ' aria-current="page"' : '' ?> data-ke-halaman="<?= $nomorHalaman ?>"><?= $nomorHalaman ?></a></li>
                            <?php endif ?>
                        <?php endforeach ?>
                    </ol>
                    <?= komponen('tombol', ['label' => 'Berikutnya', 'href' => $alamat(min($hasil['jumlah_halaman'], $hasil['halaman'] + 1)), 'varian' => 'kedua', 'ikon' => 'chevron-right', 'ikonKanan' => true, 'nonaktif' => $hasil['halaman'] >= $hasil['jumlah_halaman'], 'atribut' => ['data-ke-halaman' => 'berikut', 'rel' => 'next']]) ?>
                </div>
                <p class="mt-2 text-center text-sm text-gray-700" data-posisi-halaman>Halaman <?= $hasil['halaman'] ?> dari <?= $hasil['jumlah_halaman'] ?></p>
            </nav>
        <?php endif ?>
    <?php endif ?>
</div>
