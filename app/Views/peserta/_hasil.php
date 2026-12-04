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
 *
 * @var array{q: string, ku: int|null, nomor: int|null, jk: string|null, halaman: int} $saring
 * @var array{baris: list<array<string, mixed>>, total: int, halaman: int, jumlah_halaman: int, per_halaman: int}|null $hasil null bila pembatas laju menolak
 */

use App\Controllers\PesertaController;
use App\Libraries\PesertaPublik;

$disaring = PesertaPublik::disaring($saring);
$alamat   = static function (int $halaman) use ($saring): string {
    $kueri = PesertaPublik::kueri($saring, $halaman);

    return site_url('peserta') . ($kueri === [] ? '' : '?' . http_build_query($kueri));
};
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

            <div class="hidden overflow-x-auto rounded-2xl border border-gray-200 bg-white shadow-lembut md:block">
                <table class="w-full text-left text-sm text-gray-700">
                    <caption class="sr-only">Daftar peserta</caption>
                    <thead class="bg-gray-50 text-xs font-semibold tracking-wide text-gray-700 uppercase">
                        <tr>
                            <th scope="col" class="px-4 py-3 whitespace-nowrap">No. atlet</th>
                            <th scope="col" class="px-4 py-3">Nama</th>
                            <th scope="col" class="px-4 py-3">Sekolah</th>
                            <th scope="col" class="px-4 py-3 whitespace-nowrap">Kelompok umur</th>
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

        <?php if ($hasil['jumlah_halaman'] > 1) : ?>
            <nav class="mt-6 flex flex-wrap items-center justify-between gap-3" aria-label="Halaman daftar peserta" data-halaman-peserta>
                <?= komponen('tombol', ['label' => 'Sebelumnya', 'href' => $alamat(max(1, $hasil['halaman'] - 1)), 'varian' => 'kedua', 'ikon' => 'chevron-left', 'nonaktif' => $hasil['halaman'] <= 1, 'atribut' => ['data-ke-halaman' => 'sebelum', 'rel' => 'prev']]) ?>
                <p class="order-first w-full text-center text-sm text-gray-700 sm:order-none sm:w-auto" data-posisi-halaman>Halaman <?= $hasil['halaman'] ?> dari <?= $hasil['jumlah_halaman'] ?></p>
                <?= komponen('tombol', ['label' => 'Berikutnya', 'href' => $alamat(min($hasil['jumlah_halaman'], $hasil['halaman'] + 1)), 'varian' => 'kedua', 'ikon' => 'chevron-right', 'ikonKanan' => true, 'nonaktif' => $hasil['halaman'] >= $hasil['jumlah_halaman'], 'atribut' => ['data-ke-halaman' => 'berikut', 'rel' => 'next']]) ?>
            </nav>
        <?php endif ?>
    <?php endif ?>
</div>
