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
 * @var CodeIgniter\View\View                                        $this
 * @var array<int, array{id: int, nama: string, aktif: bool}>        $kelompokUmur
 * @var list<array<string, mixed>>                                   $daftar urut kelompok umur lalu urutan
 * @var int                                                          $jumlahSemua
 * @var array<int, int>                                              $jumlahPerKu
 * @var int                                                          $jumlahBelum
 * @var int                                                          $saringKu
 * @var bool                                                         $saringBelumLengkap
 * @var int                                                          $tanpaCara nomor dilombakan tanpa cara start (F15-09)
 */

use App\Libraries\Hasil\CaraStart;
use App\Models\NomorLombaModel;

$alamat = 'admin/pengaturan/nomor-lomba';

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
            <?= komponen('peringatan', ['jenis' => 'peringatan', 'isi' => '<strong>' . $tanpaCara . ' nomor belum punya cara start.</strong> Nomor itu belum bisa dibagi ke heat. Buka nomornya, lalu pilih Heat dan lintasan, Start bersama, atau Lapangan.', 'atribut' => ['role' => 'status', 'id' => 'ringkasan-tanpa-cara-start']]) ?>
        <?php endif ?>

        <form class="flex flex-wrap items-end gap-x-4 gap-y-2 rounded-2xl border border-gray-200 bg-white p-3 shadow-lembut sm:p-4" method="get" action="<?= site_url($alamat) ?>" id="saringan" role="search" aria-label="Saring nomor lomba">
            <div class="w-full sm:w-80">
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
            <div class="flex flex-wrap gap-2" data-tombol-aksi>
                <?php /* Saringan langsung diterapkan saat diganti (admin-nomor-lomba-saringan.js); tombol hanya bila skrip mati. */ ?>
                <noscript><?= komponen('tombol', ['label' => 'Tampilkan', 'tipe' => 'submit', 'varian' => 'kedua', 'ikon' => 'filter']) ?></noscript>
                <?php if ($saringKu !== 0 || $saringBelumLengkap) : ?>
                    <?= komponen('tombol', ['label' => 'Hapus saringan', 'href' => site_url($alamat), 'varian' => 'hantu']) ?>
                <?php endif ?>
            </div>
        </form>

        <?php if ($daftar === [] && $saringBelumLengkap) : ?>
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
                <table class="w-full text-left text-sm text-gray-700" data-tabel-klien data-panjang="100">
                    <caption class="sr-only">Nomor lomba<?= $saringKu !== 0 ? ' ' . esc($kelompokUmur[$saringKu]['nama']) : '' ?>, urut kelompok umur</caption>
                    <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-700">
                        <tr>
                            <th scope="col" class="px-3 py-2 sm:px-4">KU</th>
                            <th scope="col" class="hidden px-3 py-3 text-end sm:px-4 md:table-cell">Urutan</th>
                            <th scope="col" class="px-3 py-2 sm:px-4">Nomor</th>
                            <th scope="col" class="hidden px-3 py-2 sm:px-4 md:table-cell" data-saring-kolom>Jenis</th>
                            <th scope="col" class="hidden px-3 py-2 sm:px-4 md:table-cell">Kategori</th>
                            <th scope="col" class="hidden px-3 py-2 sm:px-4 lg:table-cell">Tim</th>
                            <th scope="col" class="hidden px-3 py-3 text-end sm:px-4 md:table-cell">Biaya beregu</th>
                            <th scope="col" class="hidden px-3 py-3 sm:table-cell sm:px-4">Status</th>
                            <th scope="col" class="px-3 py-3 text-end sm:px-4"><span class="sr-only">Tindakan</span></th>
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
                                <td class="whitespace-nowrap px-3 py-3 font-semibold text-gray-900 sm:px-4" data-order="<?= array_search($kuId, array_keys($kelompokUmur), true) ?>">
                                    <?= esc($namaKu) ?>
                                    <?php if (! $kuAktif) : ?>
                                        <span class="block text-xs font-medium text-yellow-800" data-ku-tidak-aktif>KU tidak aktif</span>
                                    <?php endif ?>
                                </td>
                                <td class="hidden px-3 py-3 text-end text-gray-500 sm:px-4 md:table-cell"><?= (int) $nomor['urutan'] ?></td>
                                <td class="px-3 py-2 sm:px-4" data-tanpa-ringkas>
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
                                <td class="hidden px-3 py-2 sm:px-4 md:table-cell"><?= esc(NomorLombaModel::JENIS[$nomor['jenis']] ?? $nomor['jenis']) ?></td>
                                <td class="hidden px-3 py-2 sm:px-4 md:table-cell"><?= esc(NomorLombaModel::KATEGORI[$nomor['kategori']] ?? $nomor['kategori']) ?></td>
                                <td class="hidden px-3 py-2 sm:px-4 lg:table-cell"><?= $tim !== '' ? esc($tim) : '<span class="text-gray-500">–</span>' ?></td>
                                <td class="hidden whitespace-nowrap px-3 py-3 text-end sm:px-4 md:table-cell"><?= $biaya !== '' ? $biaya : '<span class="text-gray-500">–</span>' ?></td>
                                <td class="hidden px-3 py-3 sm:table-cell sm:px-4">
                                    <span class="flex flex-wrap gap-1">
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
                                <td class="px-3 py-3 text-end sm:px-4">
                                    <div class="inline-flex gap-1">
                                        <?= komponen('tombol', ['label' => $belum ? 'Lengkapi' : 'Ubah', 'labelKelas' => 'hidden xl:inline', 'href' => site_url($alamat . '/' . $id . '/ubah'), 'ikon' => 'pencil', 'varian' => $belum ? 'utama' : 'kedua', 'ukuran' => 'kecil', 'kelas' => 'min-w-11 whitespace-nowrap', 'atribut' => ['aria-label' => ($belum ? 'Lengkapi ' : 'Ubah ') . $namaLengkap . ' di ' . $namaKu]]) ?>
                                        <?php if (! $nomor['dipakai']) : ?>
                                            <form method="post" action="<?= site_url($alamat . '/' . $id . '/hapus') ?>"
                                                data-konfirmasi="Nomor <?= esc($namaLengkap . ' di ' . $namaKu, 'attr') ?> akan dihapus dan tidak bisa dikembalikan."
                                                data-konfirmasi-tombol="Hapus nomor">
                                                <?= csrf_field() ?>
                                                <?= komponen('tombol', ['label' => '', 'ikon' => 'trash-2', 'tipe' => 'submit', 'varian' => 'bahaya-garis', 'ukuran' => 'kecil', 'kelas' => 'min-w-11', 'atribut' => ['aria-label' => 'Hapus ' . $namaLengkap . ' di ' . $namaKu, 'title' => 'Hapus']]) ?>
                                            </form>
                                        <?php endif ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif ?>
    <?php endif ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/konfirmasi.js') ?>"></script>
<script src="<?= aset('js/admin-nomor-lomba-saringan.js') ?>"></script>
<?= $this->endSection() ?>
