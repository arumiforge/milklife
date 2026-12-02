<?php
/**
 * Jadwal pertandingan di panel admin (F9-07), tata letak Tailwind `admin_tw`.
 * Data dari `Admin\JadwalPertandinganController::index()`.
 *
 * - Satu formulir untuk semua babak: tanggal (pilihan Tanggal, Bulan, Tahun
 *   dari `aset/js/pilih-tanggal.js`, K89, sama dengan halaman admin lain),
 *   jam mulai, dan lokasi. Urutan baris = urutan jadwal; babak yang belum dijadwalkan di akhir.
 * - "Isi berurutan" (`aset/js/admin-jadwal-pertandingan.js`) mengisi jam
 *   baris yang dicentang mulai jam tertentu dengan jeda tetap, tanpa menyimpan.
 * - Sakelar tampil untuk umum memakai pengendali Pengaturan > Halaman depan.
 * - Nomor acara (F11-07): "Beri nomor acara" memberi nomor berurutan menurut
 *   jadwal mulai nomor awal; kotak Nomor acara per babak untuk mengubahnya.
 * - Excel panitia (F12-11, K208): unduh jadwal, unduh contoh kosong, dan
 *   unggah untuk pratinjau (`impor.php`).
 * - Sesi dan UPP (F12-11, K209): isian nama dan jam mulai dua sesi serta jam
 *   UPP; baris babak (`_baris.php`) dikelompokkan per hari dan sesi
 *   (`SesiLomba::kelompokkan()`) dengan blok UPP di antaranya. Babak tanpa
 *   tanggal di kelompok terakhir.
 *
 * @var CodeIgniter\View\View                    $this
 * @var list<array<string, mixed>>               $babak  `JadwalPertandingan::semua()`
 * @var list<string>                             $hari   'Y-m-d' yang punya babak
 * @var bool                                     $tampil sakelar `HalamanDepan.tampil_jadwal`
 * @var DateTimeInterface                        $kini
 * @var array<int|string, array<string, string>> $galat  id babak => kotak => pesan
 * @var array<int|string, mixed>                 $isian  isian yang dikembalikan saat ada galat
 * @var string                                   $acaraAwal nomor awal isian Beri nomor acara
 * @var array<string, mixed>                     $sesi      `SesiLomba::pengaturan()`
 * @var array<string, string>                    $galatSesi
 * @var array<string, mixed>                     $isianSesi
 * @var bool                                     $adaImpor  ada berkas Excel yang menunggu disimpan
 */

use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\SesiLomba;

$kelasIsian = static fn (bool $salah): string => 'block min-h-11 w-full rounded-lg border p-2.5 text-base sm:text-sm focus:ring-4 '
    . ($salah ? 'border-red-500 bg-red-50 text-red-900 focus:border-red-500 focus:ring-red-100' : 'border-gray-300 bg-white text-gray-900 focus:border-primary-600 focus:ring-primary-100');

// ikon-sprite: save check download trophy external-link list-ordered calendar-x upload file-spreadsheet award
$terjadwal   = count(array_filter($babak, static fn (array $b): bool => $b['tanggal'] !== null));
$rentangTanggal = JadwalPertandingan::rentangIsian($kini);

// Baris dikelompokkan per hari, lalu per sesi dengan blok UPP (K209).
$perHari      = [];
$tanpaTanggal = [];

foreach ($babak as $b) {
    if ($b['tanggal'] === null) {
        $tanpaTanggal[] = $b;
    } else {
        $perHari[$b['tanggal']][] = $b;
    }
}

$baris = static fn (array $b): string => view('admin/jadwal_pertandingan/_baris', [
    'b' => $b, 'g' => $galat[$b['id']] ?? [], 'isianBaris' => (array) ($isian[$b['id']] ?? []), 'kini' => $kini, 'rentangTanggal' => $rentangTanggal,
], ['saveData' => false]);
$nilaiSesi = static fn (string $kunci, string $asal): string => is_string($isianSesi[$kunci] ?? null) ? $isianSesi[$kunci] : $asal;
$tandaSesi = static fn (string $kunci): string => isset($galatSesi[$kunci]) ? ' aria-invalid="true" aria-describedby="sesi-' . $kunci . '-galat"' : '';
$pesanSesi = static fn (string $kunci): string => isset($galatSesi[$kunci]) ? '<p id="sesi-' . $kunci . '-galat" class="mt-1 text-sm text-red-700">' . esc($galatSesi[$kunci]) . '</p>' : '';
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Jadwal pertandingan<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <p class="text-gray-700">
        Satu baris berisi satu babak di <a href="<?= site_url('admin/hasil') ?>" class="font-semibold text-primary-700 underline">Hasil lomba</a>. Karena itu, jadwal selalu sama dengan babak yang diisi juri.
        Babak tanpa tanggal belum tampil di halaman Jadwal. Status Selesai muncul sendiri setelah hasil nomornya diterbitkan.
    </p>

    <section id="sakelar-jadwal" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-sakelar-jadwal">
        <h2 id="judul-sakelar-jadwal" class="text-lg font-bold text-gray-900">Tampil untuk umum</h2>
        <p class="mt-1 text-sm text-gray-600">
            <?php if ($tampil) : ?>
                Halaman <a href="<?= site_url('jadwal') ?>" target="_blank" rel="noopener" class="font-semibold text-primary-700 underline">Jadwal</a> sedang terbuka dan ada di menu halaman depan.
            <?php else : ?>
                Halaman Jadwal masih tersembunyi. Isi dan periksa jadwalnya dulu, lalu nyalakan sakelar ini.
            <?php endif ?>
            Agenda di halaman depan tidak terpengaruh.
        </p>
        <form action="<?= site_url('admin/pengaturan/halaman-depan/jadwal') ?>" method="post" class="mt-3 flex flex-wrap items-center gap-3">
            <?= csrf_field() ?>
            <input type="hidden" name="kembali" value="jadwal-pertandingan">
            <?= komponen('sakelar', ['label' => 'Tampilkan halaman Jadwal pertandingan', 'nama' => 'tampil_jadwal', 'centang' => $tampil]) ?>
            <?= komponen('tombol', ['label' => 'Simpan sakelar', 'tipe' => 'submit', 'varian' => 'kedua', 'ikon' => 'check']) ?>
        </form>
    </section>

    <section id="excel-jadwal" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-excel-jadwal">
        <h2 id="judul-excel-jadwal" class="text-lg font-bold text-gray-900">Excel jadwal panitia</h2>
        <p class="mt-1 text-sm text-gray-600">Satu baris untuk satu seri: tanggal, nomor seri, waktu mulai, nomor lomba, putra/putri, KU, dan babak. Unggah berkas untuk mengisi atau memperbarui jadwal. Anda melihat pratinjaunya dulu sebelum disimpan. Hasil yang sudah diisi juri tidak berubah.</p>
        <div class="mt-3 flex flex-wrap gap-2">
            <?php if ($terjadwal > 0) : ?>
                <?= komponen('tombol', ['label' => 'Unduh jadwal (Excel)', 'href' => site_url('admin/jadwal-pertandingan/excel'), 'varian' => 'kedua', 'ikon' => 'file-spreadsheet', 'atribut' => ['data-unduh-excel-jadwal' => '']]) ?>
            <?php endif ?>
            <?= komponen('tombol', ['label' => 'Unduh contoh kosong', 'href' => site_url('admin/jadwal-pertandingan/contoh'), 'varian' => 'kedua', 'ikon' => 'download', 'atribut' => ['data-unduh-contoh-jadwal' => '']]) ?>
        </div>
        <form action="<?= site_url('admin/jadwal-pertandingan/impor') ?>" method="post" enctype="multipart/form-data" class="mt-4 flex flex-wrap items-end gap-3" data-formulir-impor-jadwal>
            <?= csrf_field() ?>
            <div class="w-full sm:w-auto sm:min-w-80">
                <label for="berkas-jadwal" class="mb-1.5 block text-sm font-semibold text-gray-900">Berkas Excel jadwal</label>
                <input type="file" class="block w-full cursor-pointer rounded-lg border border-gray-300 bg-gray-50 text-sm text-gray-900 file:me-3 file:min-h-11 file:cursor-pointer file:border-0 file:bg-gray-800 file:px-4 file:font-semibold file:text-white hover:file:bg-gray-700 focus:outline-none focus:ring-4 focus:ring-primary-100" id="berkas-jadwal" name="berkas" accept=".xlsx,.xls,.csv" aria-describedby="berkas-jadwal-bantuan" required>
                <p id="berkas-jadwal-bantuan" class="mt-1 text-sm text-gray-600">Excel (.xlsx, .xls) atau .csv, paling besar 2 MB.</p>
            </div>
            <?= komponen('tombol', ['label' => 'Unggah dan periksa', 'tipe' => 'submit', 'ikon' => 'upload']) ?>
        </form>
        <?php if ($adaImpor) : ?>
            <p class="mt-3 text-sm text-gray-700">Ada berkas yang belum disimpan. <a href="<?= site_url('admin/jadwal-pertandingan/impor') ?>" class="inline-flex min-h-11 items-center font-semibold text-primary-700 underline" data-lanjut-impor>Lanjutkan pratinjau</a></p>
        <?php endif ?>
    </section>

    <section id="sesi-lomba" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-sesi-lomba">
        <h2 id="judul-sesi-lomba" class="text-lg font-bold text-gray-900">Sesi lomba</h2>
        <p class="mt-1 text-sm text-gray-600">Tiap hari dibagi dua sesi. Babak masuk sesi menurut jam mulainya. Di antara kedua sesi ada UPP (upacara penyerahan piala) untuk nomor yang finalnya ada di sesi pertama. Pengaturan ini berlaku untuk semua hari.</p>
        <form action="<?= site_url('admin/jadwal-pertandingan/sesi') ?>" method="post" class="mt-3 grid gap-3 sm:grid-cols-2 xl:grid-cols-5 xl:items-start" novalidate>
            <?= csrf_field() ?>
            <div>
                <label for="sesi-nama1" class="mb-1 block text-sm font-semibold text-gray-900">Nama sesi pertama</label>
                <input type="text" id="sesi-nama1" name="nama1" class="<?= $kelasIsian(isset($galatSesi['nama1'])) ?>" value="<?= esc($nilaiSesi('nama1', $sesi['sesi'][0]['nama']), 'attr') ?>" maxlength="<?= SesiLomba::NAMA_MAKSIMAL ?>" required<?= $tandaSesi('nama1') ?>>
                <?= $pesanSesi('nama1') ?>
            </div>
            <div>
                <label for="sesi-jam1" class="mb-1 block text-sm font-semibold text-gray-900">Mulai sesi pertama</label>
                <input type="time" id="sesi-jam1" name="jam1" class="<?= $kelasIsian(isset($galatSesi['jam1'])) ?>" value="<?= esc($nilaiSesi('jam1', $sesi['sesi'][0]['jam']), 'attr') ?>" required<?= $tandaSesi('jam1') ?>>
                <?= $pesanSesi('jam1') ?>
            </div>
            <div>
                <label for="sesi-nama2" class="mb-1 block text-sm font-semibold text-gray-900">Nama sesi kedua</label>
                <input type="text" id="sesi-nama2" name="nama2" class="<?= $kelasIsian(isset($galatSesi['nama2'])) ?>" value="<?= esc($nilaiSesi('nama2', $sesi['sesi'][1]['nama']), 'attr') ?>" maxlength="<?= SesiLomba::NAMA_MAKSIMAL ?>" required<?= $tandaSesi('nama2') ?>>
                <?= $pesanSesi('nama2') ?>
            </div>
            <div>
                <label for="sesi-jam2" class="mb-1 block text-sm font-semibold text-gray-900">Mulai sesi kedua</label>
                <input type="time" id="sesi-jam2" name="jam2" class="<?= $kelasIsian(isset($galatSesi['jam2'])) ?>" value="<?= esc($nilaiSesi('jam2', $sesi['sesi'][1]['jam']), 'attr') ?>" required<?= $tandaSesi('jam2') ?>>
                <?= $pesanSesi('jam2') ?>
            </div>
            <div>
                <label for="sesi-jam_upp" class="mb-1 block text-sm font-semibold text-gray-900">Jam UPP</label>
                <input type="time" id="sesi-jam_upp" name="jam_upp" class="<?= $kelasIsian(isset($galatSesi['jam_upp'])) ?>" value="<?= esc($nilaiSesi('jam_upp', (string) $sesi['jam_upp']), 'attr') ?>" aria-describedby="sesi-jam_upp-bantuan<?= isset($galatSesi['jam_upp']) ? ' sesi-jam_upp-galat' : '' ?>"<?= isset($galatSesi['jam_upp']) ? ' aria-invalid="true"' : '' ?>>
                <p id="sesi-jam_upp-bantuan" class="mt-1 text-sm text-gray-600">Boleh kosong.</p>
                <?= $pesanSesi('jam_upp') ?>
            </div>
            <div class="sm:col-span-2 xl:col-span-5">
                <?= komponen('tombol', ['label' => 'Simpan sesi', 'tipe' => 'submit', 'varian' => 'kedua', 'ikon' => 'check']) ?>
            </div>
        </form>
    </section>

    <?php if ($babak === []) : ?>
        <?= komponen('kosong', ['padat' => true, 'gambar' => ['gambar/admin/kosong-admin.webp', 'gambar/keadaan/kosong-data.webp'], 'ikon' => 'calendar-x', 'judul' => 'Belum ada babak', 'teks' => 'Jadwal disusun dari babak tiap nomor lomba. Tambahkan babak (misalnya Penyisihan dan Final) di Hasil lomba, lalu kembali ke sini untuk mengisi tanggal dan jamnya.', 'aksi' => komponen('tombol', ['label' => 'Buka hasil lomba', 'href' => site_url('admin/hasil'), 'ikon' => 'trophy'])]) ?>
    <?php else : ?>
        <?php if ($hari !== []) : ?>
            <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-unduh-jadwal">
                <h2 id="judul-unduh-jadwal" class="text-lg font-bold text-gray-900">Unduh jadwal per hari</h2>
                <p class="mt-1 text-sm text-gray-600">PDF untuk dicetak atau dibagikan ke grup ofisial. Simpan jadwal dulu supaya perubahan ikut tercetak.</p>
                <div class="mt-3 flex flex-wrap gap-2" data-unduh-hari>
                    <?php foreach ($hari as $h) : ?>
                        <?= komponen('tombol_unduh', ['jenis' => 'pdf', 'href' => site_url('admin/jadwal-pertandingan/' . $h . '/pdf'), 'label' => 'Unduh PDF ' . JadwalPertandingan::namaHari($h), 'teks' => 'Unduh PDF ' . JadwalPertandingan::namaHari($h)]) ?>
                    <?php endforeach ?>
                </div>
            </section>
        <?php endif ?>

        <section id="nomor-acara" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-nomor-acara">
            <h2 id="judul-nomor-acara" class="text-lg font-bold text-gray-900">Nomor acara</h2>
            <p class="mt-1 text-sm text-gray-600">Nomor acara dipakai pembawa acara, juri, dan lembar hasil, misalnya Acara 101. Nomor diberi berurutan menurut tanggal dan jam di bawah. Babak tanpa tanggal tidak diberi nomor. Nomor yang sudah ada akan diganti. Setelah itu, Anda masih bisa mengubah nomor tiap babak.</p>
            <form action="<?= site_url('admin/jadwal-pertandingan/nomor-acara') ?>" method="post" class="mt-3 flex flex-wrap items-end gap-3"
                data-konfirmasi="<?= esc('Semua ' . $terjadwal . ' babak yang punya tanggal akan diberi nomor acara baru berurutan menurut jadwal. Nomor acara yang sudah ada diganti.', 'attr') ?>" data-konfirmasi-judul="Beri nomor acara?" data-konfirmasi-tombol="Beri nomor acara" data-konfirmasi-jenis="utama">
                <?= csrf_field() ?>
                <div class="w-40">
                    <label for="acara-awal" class="mb-1.5 block text-sm font-semibold text-gray-900">Nomor awal</label>
                    <input type="number" id="acara-awal" name="awal" class="<?= $kelasIsian(false) ?>" value="<?= esc($acaraAwal, 'attr') ?>" min="1" max="<?= JadwalPertandingan::NOMOR_ACARA_MAKSIMAL ?>" inputmode="numeric" required>
                </div>
                <?= komponen('tombol', ['label' => 'Beri nomor acara', 'tipe' => 'submit', 'varian' => 'kedua', 'ikon' => 'list-ordered']) ?>
            </form>
        </section>

        <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-isi-berurutan" data-isi-berurutan hidden>
            <h2 id="judul-isi-berurutan" class="text-lg font-bold text-gray-900">Isi berurutan</h2>
            <p class="mt-1 text-sm text-gray-600">Centang babak di tabel, lalu isi jam mulai pertama dan jeda antarbabak. Jam diisi dari atas ke bawah. Tanggal dan lokasi ikut diisi bila Anda menuliskannya. Periksa hasilnya, lalu tekan Simpan jadwal.</p>
            <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-6 xl:items-end">
                <div class="sm:col-span-2">
                    <label for="urut-tanggal" class="mb-1.5 block text-sm font-semibold text-gray-900">Tanggal</label>
                    <input type="date" id="urut-tanggal" class="<?= $kelasIsian(false) ?>"<?= $rentangTanggal ?>>
                </div>
                <div>
                    <label for="urut-jam" class="mb-1.5 block text-sm font-semibold text-gray-900">Jam mulai pertama</label>
                    <input type="time" id="urut-jam" class="<?= $kelasIsian(false) ?>" value="07:00">
                </div>
                <div>
                    <label for="urut-jeda" class="mb-1.5 block text-sm font-semibold text-gray-900">Jeda (menit)</label>
                    <input type="number" id="urut-jeda" class="<?= $kelasIsian(false) ?>" value="15" min="0" max="600" step="5" inputmode="numeric">
                </div>
                <div>
                    <label for="urut-lokasi" class="mb-1.5 block text-sm font-semibold text-gray-900">Lokasi</label>
                    <input type="text" id="urut-lokasi" class="<?= $kelasIsian(false) ?>" maxlength="<?= JadwalPertandingan::LOKASI_MAKSIMAL ?>" placeholder="Boleh kosong">
                </div>
                <div>
                    <?= komponen('tombol', ['label' => 'Isi yang dicentang', 'ikon' => 'list-ordered', 'varian' => 'kedua', 'blok' => true, 'atribut' => ['data-tombol-isi-berurutan' => '']]) ?>
                </div>
            </div>
            <p class="mt-3 min-h-5 text-sm font-semibold text-primary-800" aria-live="polite" data-pesan-isi-berurutan></p>
        </section>

        <form action="<?= site_url('admin/jadwal-pertandingan') ?>" method="post" novalidate data-formulir-jadwal>
            <?= csrf_field() ?>
            <section class="rounded-2xl border border-gray-200 bg-white shadow-lembut" aria-labelledby="judul-semua-babak">
                <header class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 p-4 sm:p-5">
                    <div>
                        <h2 id="judul-semua-babak" class="text-lg font-bold text-gray-900">Semua babak</h2>
                        <p class="text-sm text-gray-600"><?= $terjadwal ?> dari <?= count($babak) ?> babak sudah punya tanggal. Waktu dalam WIB.</p>
                    </div>
                    <label class="hidden min-h-11 items-center gap-2 text-sm font-semibold text-gray-900" data-centang-semua-wadah>
                        <input type="checkbox" class="size-5 rounded border-gray-300 text-primary-700 focus:ring-primary-300" data-centang-semua>
                        Centang semua
                    </label>
                </header>

                <ol class="divide-y divide-gray-100">
                    <?php foreach ($perHari as $tanggal => $sehari) : ?>
                        <li class="bg-primary-50 px-4 py-2 text-base font-bold text-primary-900 sm:px-6" data-kelompok-hari="<?= esc($tanggal, 'attr') ?>"><?= esc(JadwalPertandingan::namaHari($tanggal)) ?></li>
                        <?php foreach (SesiLomba::kelompokkan($sehari, $sesi) as $grup) : ?>
                            <?php if ($grup['jenis'] === 'upp') : ?>
                                <li class="flex gap-3 bg-oranye-50 px-4 py-3 sm:px-6" data-kelompok-upp>
                                    <?= ikon('award', 'mt-0.5 size-5 shrink-0 text-oranye-700') ?>
                                    <div class="min-w-0">
                                        <p class="font-bold text-oranye-900"><?= esc(SesiLomba::judul($grup)) ?></p>
                                        <p class="text-sm text-gray-800"><?= esc(implode(', ', array_column($grup['nomor'], 'label'))) ?></p>
                                    </div>
                                </li>
                            <?php else : ?>
                                <li class="px-4 pt-3 pb-1 text-sm font-bold text-gray-700 sm:px-6" data-kelompok-sesi="<?= esc($grup['kunci'], 'attr') ?>"><?= esc(SesiLomba::judul($grup)) ?></li>
                                <?php foreach ($grup['babak'] as $b) : ?><?= $baris($b) ?><?php endforeach ?>
                            <?php endif ?>
                        <?php endforeach ?>
                    <?php endforeach ?>
                    <?php if ($tanpaTanggal !== []) : ?>
                        <li class="bg-gray-50 px-4 py-2 text-base font-bold text-gray-800 sm:px-6" data-kelompok-hari="kosong">Belum dijadwalkan</li>
                        <?php foreach ($tanpaTanggal as $b) : ?><?= $baris($b) ?><?php endforeach ?>
                    <?php endif ?>
                </ol>

                <footer class="sticky bottom-16 flex flex-wrap gap-2 border-t border-gray-200 bg-white/95 p-4 backdrop-blur sm:px-6 lg:bottom-0">
                    <?= komponen('tombol', ['label' => 'Simpan jadwal', 'tipe' => 'submit', 'ikon' => 'save']) ?>
                    <?php if ($tampil) : ?>
                        <?= komponen('tombol', ['label' => 'Lihat halaman Jadwal', 'href' => site_url('jadwal'), 'varian' => 'kedua', 'ikon' => 'external-link', 'atribut' => ['target' => '_blank', 'rel' => 'noopener']]) ?>
                    <?php endif ?>
                </footer>
            </section>
        </form>
    <?php endif ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/pilih-tanggal.js') ?>"></script>
<script src="<?= aset('js/admin-jadwal-pertandingan.js') ?>"></script>
<script src="<?= aset('js/konfirmasi.js') ?>"></script>
<?= $this->endSection() ?>
