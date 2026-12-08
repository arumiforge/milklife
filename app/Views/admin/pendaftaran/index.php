<?php
/**
 * Daftar pendaftaran (F6-02): tabel dari `admin/pendaftaran/data`
 * (`aset/js/tabel-admin.js`), saringan status, jenjang, dan kabupaten, dan
 * tombol Excel dan PDF (F12-08) yang mengikuti saringan aktif. Data dari
 * `PendaftaranController::index()`. Tata letak `admin_tw` (F9-15).
 *
 * Bentuk kolom tambahan (`pilih`, `idPendaftaran`, `rincian`) didaftarkan
 * `aset/js/admin-pendaftaran.js`. Kotak centang tiap baris milik formulir
 * `#form-massal` (atribut `form`): Tandai Lunas, Kembalikan ke Menunggu, atau
 * Hapus untuk yang dicentang di halaman tabel ini (K76). Bilahnya
 * tersembunyi (`hidden`) sampai ada baris dicentang, lalu muncul lengket di
 * bawah layar dengan jumlah terpilih (F15-35, K304 butir 6).
 *
 * F8-02: kolom Status diberi tanda "Bukti baru" (bentuk `statusBukti`) dan
 * saringan "Bukti baru belum diperiksa" (`bukti=baru`, juga bisa dibuka
 * langsung dari kartu dasbor lewat `admin/pendaftaran?bukti=baru`).
 *
 * F14-18 (K258): saringan "Jenis pendaftaran" (Susulan/Biasa, `jenis`) dan
 * lencana "Susulan" di kolom Status untuk pendaftaran susulan buatan admin.
 *
 * @var CodeIgniter\View\View  $this
 * @var array<string, string>  $jenjang   kode => label
 * @var list<string>           $kabupaten
 */

$label   = kelas_label();
$pilihan = kelas_isian();
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Pendaftaran<?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Pendaftaran<?= $this->endSection() ?>

<?= $this->section('tabel') ?>ya<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <p class="text-gray-700">
        Semua pendaftaran yang masuk lewat halaman Pendaftaran. Buka rinciannya untuk melihat atlet,
        menandai Lunas setelah transfer diperiksa, atau menghapus pendaftaran yang batal.
        Semua tindakan admin, termasuk pada pendaftaran yang sudah dihapus, ada di menu <a class="font-semibold text-primary-700 underline hover:no-underline" href="<?= site_url('admin/riwayat') ?>">Riwayat</a>.
    </p>

    <section class="space-y-4 rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-tabel-pendaftaran">
        <h2 id="judul-tabel-pendaftaran" class="sr-only">Daftar pendaftaran</h2>

        <?php /* Tombol di sel terakhir kisi saringan, bukan baris sendiri (K324 butir 2). */ ?>
        <form id="saringan-pendaftaran" class="grid grid-cols-2 items-end gap-3 sm:grid-cols-3 xl:grid-cols-[repeat(5,minmax(0,1fr))_auto]" role="search" aria-label="Saring pendaftaran" data-saringan-tabel>
            <div class="min-w-0">
                <label class="<?= $label ?>" for="saring-status">Status</label>
                <select class="<?= $pilihan ?>" id="saring-status" name="status">
                    <option value="">Semua status</option>
                    <option value="lunas">Lunas</option>
                    <option value="menunggu">Menunggu</option>
                </select>
            </div>
            <div class="min-w-0">
                <label class="<?= $label ?>" for="saring-bukti">Bukti bayar</label>
                <select class="<?= $pilihan ?>" id="saring-bukti" name="bukti">
                    <option value="">Semua</option>
                    <option value="baru">Bukti baru belum diperiksa</option>
                    <option value="ada">Sudah ada bukti</option>
                </select>
            </div>
            <div class="min-w-0">
                <label class="<?= $label ?>" for="saring-jenis">Jenis pendaftaran</label>
                <select class="<?= $pilihan ?>" id="saring-jenis" name="jenis">
                    <option value="">Semua</option>
                    <?php foreach (App\Libraries\Panel\DataPanelPendaftaran::JENIS as $kode => $labelJenis) : ?>
                        <option value="<?= esc($kode, 'attr') ?>"><?= esc($labelJenis) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="min-w-0">
                <label class="<?= $label ?>" for="saring-jenjang">Jenjang</label>
                <select class="<?= $pilihan ?>" id="saring-jenjang" name="jenjang">
                    <option value="">Semua jenjang</option>
                    <?php foreach ($jenjang as $kode => $labelJenjang) : ?>
                        <option value="<?= esc($kode, 'attr') ?>"><?= esc($labelJenjang) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="min-w-0">
                <label class="<?= $label ?>" for="saring-kabupaten">Kabupaten/Kota</label>
                <select class="<?= $pilihan ?>" id="saring-kabupaten" name="kabupaten">
                    <option value="">Semua kabupaten</option>
                    <?php foreach ($kabupaten as $nama) : ?>
                        <option value="<?= esc($nama, 'attr') ?>"><?= esc($nama) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex min-w-0 flex-wrap items-center gap-2" data-tombol-aksi>
                <?= komponen('tombol', ['label' => 'Kosongkan saringan', 'tipe' => 'reset', 'varian' => 'kedua', 'ikon' => 'circle-x']) ?>
                <?= komponen('menu_unduh', ['namaAksesibel' => 'Unduh daftar pendaftaran', 'butir' => [
                    ['jenis' => 'excel', 'href' => site_url('admin/pendaftaran/excel'), 'atribut' => ['id' => 'excel-pendaftaran']],
                    ['jenis' => 'pdf', 'href' => site_url('admin/pendaftaran/pdf'), 'atribut' => ['id' => 'pdf-pendaftaran']],
                ]]) ?>
            </div>
        </form>


        <table id="tabel-pendaftaran" class="w-full" data-tabel-admin
            data-alamat="<?= site_url('admin/pendaftaran/data') ?>"
            data-saringan="#saringan-pendaftaran" data-excel="#excel-pendaftaran" data-pdf="#pdf-pendaftaran"
            data-kosong="Belum ada pendaftaran. Pendaftaran yang masuk lewat halaman Pendaftaran akan tampil di sini."
            data-kosong-saring="Tidak ada pendaftaran yang cocok dengan pencarian atau saringan. Ubah atau kosongkan saringan.">
            <thead>
                <tr>
                    <th data-kolom="id" data-bentuk="pilih" data-urut="tidak" class="w-px">
                        <input class="size-5 rounded border-gray-300 text-primary-600 focus:ring-2 focus:ring-primary-500" type="checkbox" id="pilih-semua" aria-label="Centang semua pendaftaran di halaman ini">
                    </th>
                    <th data-bentuk="nomor" class="text-end">No</th>
                    <th data-kolom="id_pendaftaran" data-bentuk="idPendaftaran" class="w-px whitespace-nowrap">ID</th>
                    <th data-kolom="tanggal" data-bentuk="tanggal" class="w-px whitespace-nowrap">Tanggal</th>
                    <th data-kolom="nama_sekolah">Sekolah</th>
                    <th data-kolom="npsn" class="w-px whitespace-nowrap">NPSN</th>
                    <th data-kolom="jenjang" class="w-px whitespace-nowrap">Jenjang</th>
                    <th data-kolom="kabupaten">Kabupaten/Kota</th>
                    <th data-kolom="jumlah_atlet" data-bentuk="angka" class="w-px whitespace-nowrap text-end">Atlet</th>
                    <th data-kolom="total" data-bentuk="rupiah" class="w-px whitespace-nowrap text-end">Total</th>
                    <th data-kolom="status" data-bentuk="statusBukti" class="w-px whitespace-nowrap">Status</th>
                    <th data-kolom="alamat" data-bentuk="rincian" data-urut="tidak" class="w-px whitespace-nowrap text-end"><span class="sr-only">Tindakan</span></th>
                </tr>
            </thead>
        </table>

        <?php // F15-35 (K304 butir 6): bilah aksi massal tersembunyi sampai ada baris dicentang, lalu lengket di bawah layar. ?>
        <form id="form-massal" class="sticky bottom-16 z-20 flex flex-wrap items-center justify-between gap-x-4 gap-y-2 rounded-xl border border-gray-200 bg-white/95 px-3 py-2 text-sm font-semibold text-gray-900 shadow-angkat backdrop-blur lg:bottom-4"
            action="<?= site_url('admin/pendaftaran/massal') ?>" method="post"
            data-konfirmasi="" aria-label="Tindakan untuk pendaftaran yang dicentang" data-bilah-massal hidden>
            <?= csrf_field() ?>
            <p class="flex items-center gap-2" aria-live="polite">
                <?= ikon('square-check', 'size-4') ?>
                <span><span id="jumlah-dipilih">0</span> pendaftaran dicentang</span>
            </p>
            <div class="flex flex-wrap gap-2" data-tombol-aksi>
                <?= komponen('tombol', ['label' => 'Tandai Lunas', 'tipe' => 'submit', 'varian' => 'kedua', 'ukuran' => 'kecil', 'ikon' => 'circle-check', 'kelas' => 'disabled:pointer-events-none disabled:opacity-50', 'atribut' => ['name' => 'tindakan', 'value' => 'lunas', 'disabled' => true]]) ?>
                <?= komponen('tombol', ['label' => 'Kembalikan ke Menunggu', 'tipe' => 'submit', 'varian' => 'kedua', 'ukuran' => 'kecil', 'ikon' => 'hourglass', 'kelas' => 'disabled:pointer-events-none disabled:opacity-50', 'atribut' => ['name' => 'tindakan', 'value' => 'menunggu', 'disabled' => true]]) ?>
                <?= komponen('tombol', ['label' => 'Hapus', 'tipe' => 'submit', 'varian' => 'bahaya-garis', 'ukuran' => 'kecil', 'ikon' => 'trash-2', 'kelas' => 'disabled:pointer-events-none disabled:opacity-50', 'atribut' => ['name' => 'tindakan', 'value' => 'hapus', 'disabled' => true]]) ?>
            </div>
        </form>
    </section>

    <p class="text-sm text-gray-600">
        Pencarian mencocokkan ID pendaftaran, nama sekolah, dan NPSN. Excel dan PDF memuat semua baris yang cocok
        dengan pencarian dan saringan, tanpa batas halaman.
    </p>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/konfirmasi.js') ?>"></script>
<script src="<?= aset('js/admin-pendaftaran.js') ?>"></script>
<?= $this->endSection() ?>
