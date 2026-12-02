<?php
/**
 * Konten > Notifikasi (`GET /admin/notifikasi`, F12-05, K201), tata letak
 * `admin_tw`: jumlah perangkat yang berlangganan, formulir kirim dengan
 * pratinjau (`aset/js/admin-notifikasi.js`) dan konfirmasi
 * (`aset/js/konfirmasi.js`), lalu riwayat kiriman berhalaman. Tanpa kunci
 * VAPID hanya penjelasan cara menyalakannya.
 *
 * @var CodeIgniter\View\View                                                                   $this
 * @var bool                                                                                    $aktif
 * @var int                                                                                     $pelanggan
 * @var array{judul: string, isi: string, tautan: string}                                        $isian
 * @var array<string, string>                                                                   $galat
 * @var array{baris: list<array<string, mixed>>, jumlah: int, halaman: int, jumlahHalaman: int} $riwayat
 */

use App\Libraries\Notifikasi\IsiNotifikasi;

// Id kotak berawalan "notifikasi-", karena tata letak admin sudah memakai id "isi" untuk <main>.
$id = static fn (string $kotak): string => 'notifikasi-' . $kotak;
$galatTautan = [];

foreach ($galat as $kotak => $teks) {
    $galatTautan[$id($kotak)] = $teks;
}

$kelasIsian = static fn (string $kotak): string => 'block w-full rounded-lg border p-2.5 text-base focus:ring-4 sm:text-sm '
    . (isset($galat[$kotak])
        ? 'border-red-500 bg-red-50 text-red-900 focus:border-red-500 focus:ring-red-100'
        : 'border-gray-300 bg-white text-gray-900 focus:border-primary-600 focus:ring-primary-100');
$uraian = static fn (string $kotak): string => ' aria-describedby="' . $id($kotak) . '-bantuan' . (isset($galat[$kotak]) ? ' ' . $id($kotak) . '-galat' : '') . '"'
    . (isset($galat[$kotak]) ? ' aria-invalid="true"' : '');
$pesan = static fn (string $kotak): string => isset($galat[$kotak])
    ? '<p id="' . $id($kotak) . '-galat" class="mt-1.5 text-sm font-medium text-red-700">' . esc($galat[$kotak]) . '</p>'
    : '';
$label   = 'mb-1.5 block text-sm font-semibold text-gray-900';
$bantuan = 'mt-1.5 text-sm text-gray-600';
$halaman = static fn (int $n): string => site_url('admin/notifikasi') . ($n > 1 ? '?halaman=' . $n : '') . '#riwayat-notifikasi';
$ikonAplikasi = base_url('aset/gambar/ikon-aplikasi/ikon-192.png');
// ikon-sprite: bell send smartphone history chevron-left chevron-right
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Notifikasi<?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Notifikasi<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <?php if (! $aktif) : ?>
        <div class="flex items-start gap-3 rounded-xl border border-yellow-200 bg-yellow-50 p-4 text-sm text-yellow-900" role="note" data-notifikasi-mati>
            <?= ikon('info', 'mt-0.5 shrink-0') ?>
            <div class="space-y-1">
                <p class="font-semibold">Notifikasi belum dinyalakan di server ini.</p>
                <p>Selama belum dinyalakan, pengunjung tidak melihat tombol Aktifkan notifikasi dan panitia belum bisa mengirim notifikasi.
                    Minta pengelola server menjalankan <code class="rounded bg-yellow-100 px-1">php spark notifikasi:kunci</code> sekali, lalu muat ulang halaman ini.</p>
            </div>
        </div>
    <?php else : ?>
        <div class="flex items-start gap-3 rounded-xl border border-primary-200 bg-primary-100 p-4 text-sm text-primary-900" role="note">
            <?= ikon('info', 'mt-0.5 shrink-0') ?>
            <div>
                Notifikasi muncul di ponsel atau komputer pengunjung yang sudah menekan <strong class="font-semibold">Aktifkan notifikasi</strong> di menu halaman publik.
                Di iPhone dan iPad, notifikasi hanya sampai bila web sudah dipasang sebagai aplikasi di layar utama.
                Notifikasi yang sudah terkirim tidak bisa ditarik kembali.
            </div>
        </div>

        <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-kirim-notifikasi">
            <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                <h2 id="judul-kirim-notifikasi" class="flex items-center gap-2 text-lg font-bold text-gray-900">
                    <?= ikon('bell', 'text-primary-700') ?> Kirim notifikasi
                </h2>
                <p class="inline-flex items-center gap-2 rounded-lg bg-gray-100 px-3 py-1.5 text-sm font-semibold text-gray-900" data-jumlah-pelanggan="<?= $pelanggan ?>">
                    <?= ikon('smartphone', 'size-4 text-primary-700') ?>
                    <?= $pelanggan ?> perangkat berlangganan
                </p>
            </div>

            <?= view('admin/_galat_isian_tw', ['galat' => $galatTautan], ['saveData' => false]) ?>

            <div class="mt-4 grid gap-6 lg:grid-cols-5">
                <form action="<?= site_url('admin/notifikasi/kirim') ?>" method="post" novalidate class="space-y-5 lg:col-span-3" data-formulir-notifikasi data-alamat-situs="<?= esc(site_url('/'), 'attr') ?>"
                    data-konfirmasi="<?= esc('Notifikasi dikirim sekarang ke ' . $pelanggan . ' perangkat yang berlangganan. Notifikasi yang sudah terkirim tidak bisa ditarik kembali.', 'attr') ?>"
                    data-konfirmasi-judul="Kirim notifikasi?"
                    data-konfirmasi-tombol="Kirim sekarang">
                    <?= csrf_field() ?>

                    <div>
                        <label for="<?= $id('judul') ?>" class="<?= $label ?>">Judul</label>
                        <input type="text" class="<?= $kelasIsian('judul') ?>" id="<?= $id('judul') ?>" name="judul" value="<?= esc($isian['judul'], 'attr') ?>"
                            maxlength="<?= IsiNotifikasi::PANJANG_JUDUL ?>" required data-isian-notifikasi="judul"<?= $uraian('judul') ?>>
                        <p id="<?= $id('judul') ?>-bantuan" class="<?= $bantuan ?>">Paling banyak <?= IsiNotifikasi::PANJANG_JUDUL ?> huruf, misalnya "Jadwal hari kedua sudah terbit". <span data-hitung="judul"></span></p>
                        <?= $pesan('judul') ?>
                    </div>

                    <div>
                        <label for="<?= $id('isi') ?>" class="<?= $label ?>">Isi</label>
                        <textarea class="<?= $kelasIsian('isi') ?>" id="<?= $id('isi') ?>" name="isi" rows="3"
                            maxlength="<?= IsiNotifikasi::PANJANG_ISI ?>" required data-isian-notifikasi="isi"<?= $uraian('isi') ?>><?= esc($isian['isi']) ?></textarea>
                        <p id="<?= $id('isi') ?>-bantuan" class="<?= $bantuan ?>">Paling banyak <?= IsiNotifikasi::PANJANG_ISI ?> huruf. Satu atau dua kalimat cukup. <span data-hitung="isi"></span></p>
                        <?= $pesan('isi') ?>
                    </div>

                    <div>
                        <label for="<?= $id('tautan') ?>" class="<?= $label ?>">Tautan <span class="font-normal text-gray-500">(boleh kosong)</span></label>
                        <input type="text" class="<?= $kelasIsian('tautan') ?>" id="<?= $id('tautan') ?>" name="tautan" inputmode="url" value="<?= esc($isian['tautan'], 'attr') ?>"
                            maxlength="<?= IsiNotifikasi::PANJANG_TAUTAN ?>" placeholder="<?= esc(site_url('jadwal'), 'attr') ?>" data-isian-notifikasi="tautan"<?= $uraian('tautan') ?>>
                        <p id="<?= $id('tautan') ?>-bantuan" class="<?= $bantuan ?>">Halaman yang terbuka saat notifikasi ditekan. Hanya halaman di situs ini, misalnya /jadwal atau /hasil. Kosong = halaman depan.</p>
                        <?= $pesan('tautan') ?>
                    </div>

                    <?php if (isset($galat['kirim'])) : ?>
                        <p id="<?= $id('kirim') ?>" class="rounded-xl border border-red-200 bg-red-50 p-3 text-sm font-medium text-red-800"><?= esc($galat['kirim']) ?></p>
                    <?php endif ?>

                    <div class="flex flex-wrap gap-2">
                        <?= komponen('tombol', ['label' => 'Kirim ke semua', 'tipe' => 'submit', 'ikon' => 'send', 'nonaktif' => $pelanggan === 0]) ?>
                    </div>
                    <?php if ($pelanggan === 0) : ?>
                        <p class="text-sm text-gray-600">Belum ada perangkat yang mengizinkan notifikasi. Tombol kirim aktif setelah ada pengunjung yang menekan Aktifkan notifikasi.</p>
                    <?php endif ?>
                </form>

                <div class="lg:col-span-2" role="group" aria-labelledby="judul-pratinjau" data-tanpa-ringkas>
                    <p id="judul-pratinjau" class="<?= $label ?>">Pratinjau</p>
                    <div class="flex items-start gap-3 rounded-2xl border border-gray-200 bg-gray-50 p-4 shadow-lembut" data-pratinjau-notifikasi>
                        <img src="<?= esc($ikonAplikasi, 'attr') ?>" alt="" width="40" height="40" class="size-10 shrink-0 rounded-lg">
                        <div class="min-w-0 flex-1">
                            <p class="text-xs text-gray-500"><?= esc(parse_url(site_url('/'), PHP_URL_HOST) ?: '') ?></p>
                            <p class="font-semibold break-words text-gray-900" data-pratinjau="judul"><?= esc($isian['judul'] !== '' ? $isian['judul'] : 'Judul notifikasi') ?></p>
                            <p class="text-sm break-words text-gray-700" data-pratinjau="isi"><?= esc($isian['isi'] !== '' ? $isian['isi'] : 'Isi notifikasi tampil di sini.') ?></p>
                            <p class="mt-1 truncate text-xs text-primary-700" data-pratinjau="tautan"><?= esc($isian['tautan'] !== '' ? $isian['tautan'] : site_url('/')) ?></p>
                        </div>
                    </div>
                    <p class="mt-2 text-sm text-gray-600">Bentuk aslinya mengikuti ponsel atau komputer pengunjung. Teks yang terlalu panjang bisa terpotong.</p>
                </div>
            </div>
        </section>
    <?php endif ?>

    <section id="riwayat-notifikasi" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-riwayat-notifikasi">
        <h2 id="judul-riwayat-notifikasi" class="mb-4 flex flex-wrap items-center gap-2 text-lg font-bold text-gray-900">
            <?= ikon('history', 'text-primary-700') ?> Riwayat kiriman
            <?= komponen('lencana', ['label' => (string) $riwayat['jumlah'], 'warna' => 'abu']) ?>
        </h2>

        <?php if ($riwayat['baris'] === []) : ?>
            <p class="rounded-xl border border-gray-200 px-4 py-3 text-gray-600">Belum ada notifikasi yang dikirim.</p>
        <?php else : ?>
            <div class="relative overflow-x-auto rounded-xl border border-gray-200">
                <table class="w-full text-left text-sm text-gray-700" data-riwayat-notifikasi>
                    <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-700">
                        <tr>
                            <th scope="col" class="px-4 py-3">Waktu</th>
                            <th scope="col" class="px-4 py-3">Notifikasi</th>
                            <th scope="col" class="px-4 py-3 text-end">Terkirim</th>
                            <th scope="col" class="px-4 py-3 text-end">Gagal</th>
                            <th scope="col" class="px-4 py-3">Dikirim oleh</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($riwayat['baris'] as $baris) : ?>
                            <tr class="border-t border-gray-100" data-baris-riwayat="<?= (int) $baris['id'] ?>">
                                <td class="min-w-36 px-4 py-3 align-top"><?= esc(tanggal_id((string) $baris['dikirim_pada'], true)) ?></td>
                                <td class="min-w-64 px-4 py-3 align-top" data-tanpa-ringkas>
                                    <span class="block font-semibold break-words text-gray-900"><?= esc((string) $baris['judul']) ?></span>
                                    <span class="block break-words text-gray-700"><?= esc((string) $baris['isi']) ?></span>
                                    <?php if (! empty($baris['tautan'])) : ?>
                                        <a class="mt-1 block text-xs break-all text-primary-700 hover:underline" href="<?= esc((string) $baris['tautan'], 'attr') ?>" target="_blank" rel="noopener"><?= esc((string) $baris['tautan']) ?></a>
                                    <?php endif ?>
                                    <?php if ((int) $baris['jumlah_dihapus'] > 0 || (int) $baris['jumlah_lewat'] > 0) : ?>
                                        <span class="mt-1 block text-xs text-gray-500">
                                            <?= (int) $baris['jumlah_dihapus'] > 0 ? (int) $baris['jumlah_dihapus'] . ' langganan tidak berlaku dihapus. ' : '' ?>
                                            <?= (int) $baris['jumlah_lewat'] > 0 ? (int) $baris['jumlah_lewat'] . ' perangkat belum sempat dikirimi (waktu habis).' : '' ?>
                                        </span>
                                    <?php endif ?>
                                </td>
                                <td class="px-4 py-3 text-end align-top font-semibold text-green-700"><?= (int) $baris['jumlah_terkirim'] ?></td>
                                <td class="px-4 py-3 text-end align-top<?= (int) $baris['jumlah_gagal'] > 0 ? ' font-semibold text-red-700' : '' ?>"><?= (int) $baris['jumlah_gagal'] ?></td>
                                <td class="px-4 py-3 align-top"><?= esc((string) $baris['nama_admin']) ?></td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>

            <?php if ($riwayat['jumlahHalaman'] > 1) : ?>
                <nav class="mt-4 flex flex-wrap items-center justify-between gap-3" aria-label="Halaman riwayat kiriman" data-halaman-riwayat>
                    <p class="text-sm text-gray-600">Halaman <?= $riwayat['halaman'] ?> dari <?= $riwayat['jumlahHalaman'] ?></p>
                    <div class="flex gap-2">
                        <?php if ($riwayat['halaman'] > 1) : ?>
                            <?= komponen('tombol', ['label' => 'Lebih baru', 'href' => $halaman($riwayat['halaman'] - 1), 'varian' => 'kedua', 'ukuran' => 'kecil', 'ikon' => 'chevron-left', 'kelas' => 'min-h-11']) ?>
                        <?php endif ?>
                        <?php if ($riwayat['halaman'] < $riwayat['jumlahHalaman']) : ?>
                            <?= komponen('tombol', ['label' => 'Lebih lama', 'href' => $halaman($riwayat['halaman'] + 1), 'varian' => 'kedua', 'ukuran' => 'kecil', 'ikon' => 'chevron-right', 'ikonKanan' => true, 'kelas' => 'min-h-11']) ?>
                        <?php endif ?>
                    </div>
                </nav>
            <?php endif ?>
        <?php endif ?>
    </section>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/konfirmasi.js') ?>"></script>
<script src="<?= aset('js/admin-notifikasi.js') ?>"></script>
<?= $this->endSection() ?>
