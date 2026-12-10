<?php
/**
 * Daftar nomor lomba sebagai satu tabel urut kelompok umur (F13-07, K224),
 * dengan saringan kelompok umur dan "belum lengkap saja" (server) dan satu
 * tombol Tambah nomor lomba; tata letak Tailwind `admin_tw`. Tabel diurus
 * `tabel-admin.js` (`data-tabel-klien`): cari, urut per kolom, saringan Jenis.
 * Data dari `NomorLombaController::index()`.
 *
 * Di ponsel, kolom jenis, kategori, tim, dan biaya diringkas di bawah nama
 * nomor supaya tabel tidak perlu digulir mendatar; di layar ≥ md tampil
 * sebagai kolom sendiri.
 *
 * Cara start banyak nomor sekaligus (F16-11, K326): saringan Cara start
 * (server), kotak centang per baris (`nomor[]`, milik formulir
 * `#ubah-cara-start-massal` lewat atribut `form` karena baris berisi formulir
 * hapus), dan bilah tindakan di bawah tabel. `pilih-massal.js` mengurus
 * "Pilih semua yang tampil" (mengikuti cari dan saringan tabel, semua halaman),
 * jumlah terpilih, bilah yang muncul saat ada yang dicentang, kalimat
 * konfirmasi, dan baris di halaman tabel lain. Tanpa JavaScript bilahnya
 * selalu tampil dan centang di halaman yang tampil tetap terkirim. Ringkasan
 * hasil (`GantiCaraStart::jendela()`) tampil di jendela pesan (F16-06).
 * Isian Lintasan per heat (F17-04, K333) ikut terkirim; kosong = tidak diubah.
 * Begitu juga Banyak percobaan (F17-11): hanya untuk nomor yang diisi per
 * percobaan (lompat, lempar, komponen Trilomba jarak); nomor lain dilewati.
 *
 * @var CodeIgniter\View\View                                        $this
 * @var array<int, array{id: int, nama: string, aktif: bool}>        $kelompokUmur
 * @var list<array<string, mixed>>                                   $daftar urut kelompok umur lalu urutan
 * @var int                                                          $jumlahSemua
 * @var array<int, int>                                              $jumlahPerKu
 * @var int                                                          $jumlahBelum
 * @var int                                                          $saringKu
 * @var bool                                                         $saringBelumLengkap
 * @var int                                                          $tanpaCara nomor dilombakan tanpa cara start (F15-09)
 * @var array<string, int>                                           $jumlahCara kode cara start => banyak nomor (F16-11)
 * @var string                                                       $saringCara '' | belum | kode cara start (F16-11)
 */

use App\Libraries\Hasil\CaraStart;
use App\Libraries\Hasil\PembagiSeri;
use App\Libraries\Hasil\Percobaan;
use App\Models\NomorLombaModel;

$alamat = 'admin/pengaturan/nomor-lomba';

// Pilihan saringan Cara start (F16-11): kode => label dan jumlah.
$pilihanCara = ['belum' => ['Belum diatur', $tanpaCara]];

foreach (CaraStart::LABEL as $kode => $label) {
    $pilihanCara[$kode] = [$label, $jumlahCara[$kode] ?? 0];
}

$adaSaringan = $saringKu !== 0 || $saringBelumLengkap || $saringCara !== '';

/**
 * Ringkasan tim satu nomor beregu, misalnya "4 inti, paling banyak 6 · paling sedikit 4 putra dan 4 putri".
 *
 * @param array<string, mixed> $nomor
 */
$ringkasTim = static function (array $nomor): string {
    if ($nomor['jenis'] !== 'beregu') {
        return '';
    }

    $bagian = [];

    if ($nomor['jumlah_inti'] !== null) {
        $bagian[] = $nomor['jumlah_inti'] . ' inti' . ($nomor['batas_anggota'] !== null ? ', paling banyak ' . $nomor['batas_anggota'] : '')
            . ', ' . (($nomor['regu_maksimal'] ?? null) !== null ? 'paling banyak ' . $nomor['regu_maksimal'] . ' regu per sekolah' : 'regu tidak dibatasi');
    }

    if ($nomor['kategori'] === 'mix' && $nomor['jumlah_putra'] !== null && $nomor['jumlah_putri'] !== null) {
        $bagian[] = 'minimal ' . $nomor['jumlah_putra'] . ' putra dan ' . $nomor['jumlah_putri'] . ' putri';
    }

    return implode(' · ', $bagian);
};
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('tabel') ?>ya<?= $this->endSection() ?>

<?= $this->section('judul') ?>Nomor lomba<?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Nomor lomba<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <?= $this->include('admin/pengaturan/_navigasi') ?>

    <?php if ($kelompokUmur === []) : ?>
        <?= komponen('kosong', ['padat' => true,
            'gambar' => ['gambar/admin/kosong-admin.webp', 'gambar/keadaan/kosong-data.webp'],
            'ikon'   => 'users',
            'judul'  => 'Belum ada kelompok umur',
            'teks'   => 'Setiap nomor lomba milik satu kelompok umur. Buat kelompok umur dulu, lalu kembali ke sini untuk menambah nomor lombanya.',
            'aksi'   => komponen('tombol', ['label' => 'Buka kelompok umur', 'href' => site_url('admin/pengaturan/kelompok-umur'), 'ikon' => 'users']),
        ]) ?>
    <?php elseif ($jumlahSemua === 0) : ?>
        <?= komponen('kosong', ['padat' => true,
            'gambar' => ['gambar/admin/kosong-admin.webp', 'gambar/keadaan/kosong-data.webp'],
            'ikon'   => 'trophy',
            'judul'  => 'Belum ada nomor lomba',
            'teks'   => 'Tambahkan nomor individu dan beregu untuk tiap kelompok umur. Sekolah hanya bisa memilih nomor yang ada di sini.',
            'aksi'   => komponen('tombol', ['label' => 'Tambah nomor lomba', 'href' => site_url($alamat . '/tambah'), 'ikon' => 'plus']),
        ]) ?>
    <?php else : ?>
        <div class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
            <p class="text-sm text-gray-700">
                <?= $jumlahSemua ?> nomor lomba di <?= count($kelompokUmur) ?> kelompok umur.
                Nomor yang tidak aktif tidak muncul di pendaftaran. Nomor yang tidak dilombakan tidak masuk jadwal, daftar heat, dan klasemen.
            </p>
            <?= komponen('tombol', ['label' => 'Tambah nomor lomba', 'href' => site_url($alamat . '/tambah' . ($saringKu !== 0 ? '?kelompok-umur=' . $saringKu : '')), 'ikon' => 'plus', 'kelas' => 'shrink-0 self-start']) ?>
        </div>

        <?php if ($jumlahBelum > 0) : ?>
            <?php ob_start() ?>
                    <strong><?= $jumlahBelum ?> nomor beregu belum lengkap.</strong>
                    Isi jumlah inti, batas anggota, dan biaya beregu (untuk nomor mixed juga jumlah putra dan putri minimal) supaya pendaftaran bisa dibuka.
                    <?php if (! $saringBelumLengkap) : ?>
                        <a class="font-semibold underline hover:no-underline" href="<?= site_url($alamat) ?>?belum-lengkap=1">Tampilkan yang belum lengkap saja</a>
                    <?php endif ?>
            <?= komponen('peringatan', ['jenis' => 'peringatan', 'isi' => ob_get_clean(), 'atribut' => ['role' => 'status', 'id' => 'ringkasan-belum-lengkap']]) ?>
        <?php endif ?>

        <?php if ($tanpaCara > 0) : ?>
            <?= komponen('peringatan', ['jenis' => 'peringatan', 'isi' => '<strong>' . $tanpaCara . ' nomor belum punya cara start.</strong> Nomor itu belum bisa dibagi ke heat. Centang nomornya di tabel, pilih cara start, lalu tekan Terapkan.'
                . ($saringCara !== 'belum' ? ' <a class="font-semibold underline hover:no-underline" href="' . site_url($alamat) . '?cara-start=belum">Tampilkan yang belum diatur saja</a>' : ''), 'atribut' => ['role' => 'status', 'id' => 'ringkasan-tanpa-cara-start']]) ?>
        <?php endif ?>

        <form class="flex flex-wrap items-end gap-x-4 gap-y-2 rounded-2xl border border-gray-200 bg-white p-3 shadow-lembut sm:p-4" method="get" action="<?= site_url($alamat) ?>" id="saringan" role="search" aria-label="Saring nomor lomba">
            <div class="w-full sm:w-72">
                <label for="saring-kelompok-umur" class="<?= kelas_label() ?>">Kelompok umur</label>
                <select class="<?= kelas_isian() ?>" id="saring-kelompok-umur" name="kelompok-umur">
                    <option value="">Semua kelompok umur (<?= $jumlahSemua ?> nomor)</option>
                    <?php foreach ($kelompokUmur as $id => $ku) : ?>
                        <option value="<?= $id ?>"<?= $saringKu === $id ? ' selected' : '' ?>>
                            <?= esc($ku['nama']) ?> (<?= $jumlahPerKu[$id] ?? 0 ?> nomor)<?= $ku['aktif'] ? '' : ' – tidak aktif' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <label class="inline-flex min-h-11 items-center gap-2 text-sm text-gray-900" for="saring-belum-lengkap">
                <input class="size-4 rounded border-gray-300 text-primary-700 focus:ring-primary-300" type="checkbox" id="saring-belum-lengkap" name="belum-lengkap" value="1"<?= $saringBelumLengkap ? ' checked' : '' ?>>
                Belum lengkap saja (<?= $jumlahBelum ?>)
            </label>
            <div class="w-full sm:w-52">
                <label for="saring-cara-start" class="<?= kelas_label() ?>">Cara start</label>
                <select class="<?= kelas_isian() ?>" id="saring-cara-start" name="cara-start">
                    <option value="">Semua cara start</option>
                    <?php foreach ($pilihanCara as $kode => [$label, $jumlah]) : ?>
                        <option value="<?= $kode ?>"<?= $saringCara === $kode ? ' selected' : '' ?>><?= esc($label) ?> (<?= $jumlah ?>)</option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="flex flex-wrap gap-2" data-tombol-aksi>
                <?php /* Saringan langsung diterapkan saat diganti (admin-nomor-lomba-saringan.js); tombol hanya bila skrip mati. */ ?>
                <noscript><?= komponen('tombol', ['label' => 'Tampilkan', 'tipe' => 'submit', 'varian' => 'kedua', 'ikon' => 'filter']) ?></noscript>
                <?php if ($adaSaringan) : ?>
                    <?= komponen('tombol', ['label' => 'Hapus saringan', 'href' => site_url($alamat), 'varian' => 'hantu']) ?>
                <?php endif ?>
            </div>
        </form>

        <?php if ($daftar === [] && $saringCara !== '') : ?>
            <?= komponen('kosong', ['padat' => true,
                'gambar' => $saringCara === 'belum' ? 'gambar/keadaan/berhasil.webp' : ['gambar/admin/kosong-admin.webp', 'gambar/keadaan/kosong-data.webp'],
                'ikon'   => $saringCara === 'belum' ? 'circle-check' : 'trophy',
                'judul'  => $saringCara === 'belum' ? 'Semua nomor sudah punya cara start' : 'Tidak ada nomor dengan cara start ' . CaraStart::LABEL[$saringCara],
                'teks'   => 'Tidak ada nomor yang cocok dengan saringan ini' . ($saringKu !== 0 ? ' di ' . $kelompokUmur[$saringKu]['nama'] : '') . '.',
                'aksi'   => komponen('tombol', ['label' => 'Tampilkan semua nomor', 'href' => site_url($alamat), 'varian' => 'kedua']),
            ]) ?>
        <?php elseif ($daftar === [] && $saringBelumLengkap) : ?>
            <?= komponen('kosong', ['padat' => true,
                'gambar' => 'gambar/keadaan/berhasil.webp',
                'ikon'   => 'circle-check',
                'judul'  => 'Semua nomor sudah lengkap',
                'teks'   => 'Tidak ada nomor beregu yang belum lengkap' . ($saringKu !== 0 ? ' di ' . $kelompokUmur[$saringKu]['nama'] : '') . '.',
                'aksi'   => komponen('tombol', ['label' => 'Tampilkan semua nomor', 'href' => site_url($alamat), 'varian' => 'kedua']),
            ]) ?>
        <?php elseif ($daftar === []) : ?>
            <?= komponen('kosong', ['padat' => true,
                'gambar' => ['gambar/admin/kosong-admin.webp', 'gambar/keadaan/kosong-data.webp'],
                'ikon'   => 'trophy',
                'judul'  => 'Belum ada nomor lomba di ' . $kelompokUmur[$saringKu]['nama'],
                'teks'   => 'Tambahkan nomor individu dan beregu untuk kelompok umur ini.',
                'aksi'   => komponen('tombol', ['label' => 'Tambah nomor lomba', 'href' => site_url($alamat . '/tambah?kelompok-umur=' . $saringKu), 'ikon' => 'plus']),
            ]) ?>
        <?php else : ?>
            <div class="relative overflow-x-auto rounded-2xl border border-gray-200 bg-white shadow-lembut" id="daftar-nomor-lomba">
                <table class="w-full text-left text-sm text-gray-700" id="tabel-nomor-lomba" data-tabel-klien>
                    <caption class="sr-only">Nomor lomba<?= $saringKu !== 0 ? ' ' . esc($kelompokUmur[$saringKu]['nama']) : '' ?>, urut kelompok umur</caption>
                    <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-700">
                        <tr>
                            <th scope="col" class="w-10 py-2 ps-3 sm:ps-4" data-tanpa-urut>
                                <?php /* Tanpa JavaScript tidak berguna, jadi dimunculkan pilih-massal.js. */ ?>
                                <input type="checkbox" class="size-5 rounded border-gray-300 text-primary-700 focus:ring-primary-300" data-pilih-semua hidden
                                    aria-label="Pilih semua yang tampil" title="Pilih semua yang tampil">
                                <span class="sr-only">Pilih</span>
                            </th>
                            <?php /* Kolom pendek selebar isinya (K324 butir 1); Nomor mengambil sisa. */ ?>
                            <th scope="col" class="w-px whitespace-nowrap px-3 py-2">KU</th>
                            <th scope="col" class="hidden w-px whitespace-nowrap px-3 py-2 text-end xl:table-cell">Urutan</th>
                            <th scope="col" class="min-w-44 px-3 py-2">Nomor</th>
                            <th scope="col" class="hidden w-px whitespace-nowrap px-3 py-2 md:table-cell" data-saring-kolom>Jenis</th>
                            <th scope="col" class="hidden w-px whitespace-nowrap px-3 py-2 md:table-cell">Kategori</th>
                            <th scope="col" class="hidden px-3 py-2 lg:table-cell">Tim</th>
                            <th scope="col" class="hidden w-px whitespace-nowrap px-3 py-2 text-end md:table-cell">Biaya beregu</th>
                            <th scope="col" class="hidden w-px whitespace-nowrap px-3 py-2 sm:table-cell">Status</th>
                            <th scope="col" class="w-px whitespace-nowrap px-3 py-2 text-end"><span class="sr-only">Tindakan</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daftar as $nomor) : ?>
                            <?php
                            $id          = (int) $nomor['id'];
                            $kuId        = (int) $nomor['kelompok_umur_id'];
                            $namaKu      = $kelompokUmur[$kuId]['nama'] ?? (string) $nomor['nama_kelompok_umur'];
                            $kuAktif     = $kelompokUmur[$kuId]['aktif'] ?? true;
                            $namaLengkap = NomorLombaModel::namaLengkap($nomor);
                            $tim         = $ringkasTim($nomor);
                            $biaya       = $nomor['jenis'] === 'beregu' ? rupiah($nomor['biaya_beregu']) : '';
                            $belum       = $nomor['kekurangan'] !== [];
                            ?>
                            <tr id="nomor-<?= $id ?>" data-id="<?= $id ?>" data-ku="<?= $kuId ?>" class="border-t border-gray-100 hover:bg-gray-50"<?= $belum ? ' data-belum-lengkap="1"' : '' ?>>
                                <td class="w-10 py-2 ps-3 sm:ps-4">
                                    <input type="checkbox" class="size-5 rounded border-gray-300 text-primary-700 focus:ring-primary-300" name="nomor[]" value="<?= $id ?>"
                                        form="ubah-cara-start-massal" id="pilih-nomor-<?= $id ?>" aria-label="Pilih <?= esc($namaLengkap . ' di ' . $namaKu, 'attr') ?>">
                                </td>
                                <td class="w-px whitespace-nowrap px-3 py-2 font-semibold text-gray-900" data-order="<?= array_search($kuId, array_keys($kelompokUmur), true) ?>">
                                    <?= esc($namaKu) ?>
                                    <?php if (! $kuAktif) : ?>
                                        <span class="block text-xs font-medium text-yellow-800" data-ku-tidak-aktif>KU tidak aktif</span>
                                    <?php endif ?>
                                </td>
                                <td class="hidden w-px whitespace-nowrap px-3 py-2 text-end text-gray-500 xl:table-cell"><?= (int) $nomor['urutan'] ?></td>
                                <td class="px-3 py-2" data-tanpa-ringkas>
                                    <span class="font-semibold text-gray-900 md:whitespace-nowrap"><?= esc($nomor['nama']) ?></span>
                                    <span class="text-gray-600 md:hidden"><?= esc(NomorLombaModel::KATEGORI[$nomor['kategori']] ?? $nomor['kategori']) ?></span>
                                    <?php if ($nomor['jenis'] === 'beregu') : ?>
                                        <span class="block text-sm text-gray-600 md:hidden">
                                            <?= esc(NomorLombaModel::JENIS['beregu']) ?><?= $tim !== '' ? ' · ' . esc($tim) : '' ?><?= $biaya !== '' ? ' · ' . $biaya . ' per regu' : '' ?>
                                        </span>
                                    <?php endif ?>
                                    <?php if ((int) $nomor['aktif'] !== 1 || (int) ($nomor['tidak_dilombakan'] ?? 0) === 1) : ?>
                                        <span class="mt-1 flex flex-wrap gap-1 sm:hidden">
                                            <?php if ((int) $nomor['aktif'] !== 1) : ?>
                                                <?= komponen('lencana', ['label' => 'Tidak aktif', 'warna' => 'abu']) ?>
                                            <?php endif ?>
                                            <?php if ((int) ($nomor['tidak_dilombakan'] ?? 0) === 1) : ?>
                                                <?= komponen('lencana', ['label' => 'Tidak dilombakan', 'warna' => 'merah']) ?>
                                            <?php endif ?>
                                        </span>
                                    <?php endif ?>
                                    <?php if ($tim !== '') : ?>
                                        <span class="hidden text-sm text-gray-600 md:block lg:hidden"><?= esc($tim) ?></span>
                                    <?php endif ?>
                                    <?php if ($nomor['tanpa_cara']) : ?>
                                        <span class="mt-1 flex items-start gap-1 text-sm font-medium text-yellow-800" data-tanpa-cara-start>
                                            <?= ikon('circle-alert', 'mt-0.5 size-4 shrink-0') ?>
                                            <span>Cara start belum diatur</span>
                                        </span>
                                    <?php elseif (CaraStart::sah($nomor['cara_start'] ?? null)) : ?>
                                        <span class="block text-sm text-gray-600" data-cara-start="<?= esc($nomor['cara_start'], 'attr') ?>"><?= esc(CaraStart::LABEL[$nomor['cara_start']]) ?></span>
                                    <?php endif ?>
                                    <?php if ($belum) : ?>
                                        <span class="mt-1 flex items-start gap-1 text-sm font-medium text-yellow-800">
                                            <?= ikon('circle-alert', 'mt-0.5 size-4 shrink-0') ?>
                                            <span>Belum lengkap: <?= esc(implode(', ', $nomor['kekurangan'])) ?> belum diisi.</span>
                                        </span>
                                    <?php endif ?>
                                </td>
                                <td class="hidden w-px whitespace-nowrap px-3 py-2 md:table-cell"><?= esc(NomorLombaModel::JENIS[$nomor['jenis']] ?? $nomor['jenis']) ?></td>
                                <td class="hidden w-px whitespace-nowrap px-3 py-2 md:table-cell"><?= esc(NomorLombaModel::KATEGORI[$nomor['kategori']] ?? $nomor['kategori']) ?></td>
                                <td class="hidden px-3 py-2 lg:table-cell"><?= $tim !== '' ? esc($tim) : '<span class="text-gray-500">–</span>' ?></td>
                                <td class="hidden w-px whitespace-nowrap px-3 py-2 text-end md:table-cell"><?= $biaya !== '' ? $biaya : '<span class="text-gray-500">–</span>' ?></td>
                                <td class="hidden w-px whitespace-nowrap px-3 py-2 sm:table-cell">
                                    <span class="flex gap-1">
                                    <?php if ((int) $nomor['aktif'] === 1) : ?>
                                        <?= komponen('lencana', ['label' => 'Aktif', 'warna' => 'hijau']) ?>
                                    <?php else : ?>
                                        <?= komponen('lencana', ['label' => 'Tidak aktif', 'warna' => 'abu']) ?>
                                    <?php endif ?>
                                    <?php if ((int) ($nomor['tidak_dilombakan'] ?? 0) === 1) : ?>
                                        <?= komponen('lencana', ['label' => 'Tidak dilombakan', 'warna' => 'merah']) ?>
                                    <?php endif ?>
                                    </span>
                                </td>
                                <td class="w-px whitespace-nowrap px-3 py-2 text-end">
                                    <div class="inline-flex gap-1">
                                        <?= komponen('tombol', ['label' => $belum ? 'Lengkapi' : 'Ubah', 'labelKelas' => 'hidden xl:inline', 'href' => site_url($alamat . '/' . $id . '/ubah'), 'ikon' => 'pencil', 'varian' => $belum ? 'utama' : 'kedua', 'ukuran' => 'ringkas', 'kelas' => 'min-w-11 lg:pointer-fine:min-w-9', 'atribut' => ['aria-label' => ($belum ? 'Lengkapi ' : 'Ubah ') . $namaLengkap . ' di ' . $namaKu]]) ?>
                                        <?php if (! $nomor['dipakai']) : ?>
                                            <form method="post" action="<?= site_url($alamat . '/' . $id . '/hapus') ?>"
                                                data-konfirmasi="Nomor <?= esc($namaLengkap . ' di ' . $namaKu, 'attr') ?> akan dihapus dan tidak bisa dikembalikan."
                                                data-konfirmasi-tombol="Hapus nomor">
                                                <?= csrf_field() ?>
                                                <?= komponen('tombol', ['label' => '', 'ikon' => 'trash-2', 'tipe' => 'submit', 'varian' => 'bahaya-garis', 'ukuran' => 'ringkas', 'kelas' => 'min-w-11 lg:pointer-fine:min-w-9', 'atribut' => ['aria-label' => 'Hapus ' . $namaLengkap . ' di ' . $namaKu, 'title' => 'Hapus']]) ?>
                                            </form>
                                        <?php endif ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php /* Bilah tindakan (F16-11): menempel di bawah layar; disembunyikan pilih-massal.js selama belum ada yang dicentang. */ ?>
            <form class="sticky bottom-16 z-20 flex flex-wrap items-end gap-x-4 gap-y-2 rounded-xl border border-gray-200 bg-white/95 p-3 shadow-angkat backdrop-blur lg:bottom-4"
                method="post" action="<?= site_url($alamat . '/cara-start') ?>" id="ubah-cara-start-massal" aria-label="Ganti cara start nomor yang dicentang"
                data-pilih-massal="#tabel-nomor-lomba"
                data-pilih-pesan="Cara start {jumlah} nomor akan diganti ke {pilihan}. Nomor yang sudah punya hasil atau daftar heat-nya dikunci dilewati."
                data-konfirmasi="Cara start nomor yang dicentang akan diganti."
                data-konfirmasi-judul="Ganti cara start?" data-konfirmasi-tombol="Terapkan" data-konfirmasi-jenis="utama">
                <?= csrf_field() ?>
                <input type="hidden" name="saring_ku" value="<?= $saringKu ?>">
                <input type="hidden" name="saring_cara" value="<?= esc($saringCara, 'attr') ?>">
                <input type="hidden" name="saring_belum" value="<?= $saringBelumLengkap ? '1' : '0' ?>">
                <div class="w-full xl:w-56 xl:shrink-0">
                    <p class="text-sm font-semibold text-gray-900" data-pilih-jumlah="{jumlah} nomor dipilih" aria-live="polite">Ganti cara start nomor yang dicentang</p>
                    <p class="hidden text-sm text-gray-600 sm:block">Nomor yang sudah punya hasil atau daftar heat-nya dikunci dilewati.</p>
                </div>
                <div class="w-full sm:w-56">
                    <label for="massal-cara-start" class="<?= kelas_label() ?>">Cara start</label>
                    <select class="<?= kelas_isian() ?>" id="massal-cara-start" name="cara_start" required data-pilih-isian>
                        <option value="">Pilih cara start</option>
                        <?php foreach (CaraStart::LABEL as $kode => $label) : ?>
                            <option value="<?= $kode ?>"><?= esc($label) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div class="w-full sm:w-44">
                    <label for="massal-lintasan" class="<?= kelas_label() ?>">Lintasan per heat</label>
                    <input type="number" class="<?= kelas_isian() ?>" id="massal-lintasan" name="lintasan_per_heat" min="1" max="<?= PembagiSeri::LINTASAN_MAKSIMAL ?>" inputmode="numeric" placeholder="Tidak diubah"
                        aria-describedby="massal-lintasan-bantuan">
                    <p id="massal-lintasan-bantuan" class="mt-1 text-xs text-gray-600">Hanya Heat dan lintasan. Isi 4 untuk Kanga's Escape dan Formula 1.</p>
                </div>
                <div class="w-full sm:w-44">
                    <label for="massal-percobaan" class="<?= kelas_label() ?>">Banyak percobaan</label>
                    <input type="number" class="<?= kelas_isian() ?>" id="massal-percobaan" name="jumlah_percobaan" min="1" max="<?= Percobaan::MAKSIMAL ?>" inputmode="numeric" placeholder="Tidak diubah"
                        aria-describedby="massal-percobaan-bantuan">
                    <p id="massal-percobaan-bantuan" class="mt-1 text-xs text-gray-600">Hanya lompat dan lempar, 1–<?= Percobaan::MAKSIMAL ?>. Bila kosong di nomornya, dipakai <?= Percobaan::BAWAAN ?>; komponen Trilomba <?= Percobaan::BAWAAN_TRILOMBA ?>.</p>
                </div>
                <label class="inline-flex min-h-11 items-center gap-2 text-sm text-gray-900 sm:max-w-64" for="massal-hapus-pembagian">
                    <input class="size-4 shrink-0 rounded border-gray-300 text-primary-700 focus:ring-primary-300" type="checkbox" id="massal-hapus-pembagian" name="hapus_pembagian" value="1"
                        data-pilih-kalimat="Pembagian heat lama nomor yang sudah dibagi ikut dihapus.">
                    Hapus pembagian heat lama bila nomor sudah dibagi
                </label>
                <div class="flex flex-wrap gap-2 sm:ms-auto">
                    <?= komponen('tombol', ['labelHtml' => '<span data-pilih-tombol="Terapkan ke {jumlah} nomor">Terapkan ke nomor yang dicentang</span>', 'tipe' => 'submit', 'ikon' => 'circle-check']) ?>
                    <?= komponen('tombol', ['label' => 'Batal pilih', 'tipe' => 'button', 'varian' => 'hantu', 'atribut' => ['data-pilih-batal' => true, 'hidden' => true]]) ?>
                </div>
            </form>
        <?php endif ?>
    <?php endif ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/konfirmasi.js') ?>"></script>
<script src="<?= aset('js/admin-nomor-lomba-saringan.js') ?>"></script>
<script src="<?= aset('js/pilih-massal.js') ?>"></script>
<?= $this->endSection() ?>
