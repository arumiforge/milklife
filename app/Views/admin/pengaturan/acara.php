<?php
/**
 * Formulir Data Acara (`AcaraController`). Nama, seri, tahun, tempat, dan
 * tanggal acara yang disimpan di sini langsung dipakai tata letak dan halaman
 * depan. Tata letak `admin_tw`.
 *
 * Di bawahnya formulir Mode arsip (`#mode-arsip`, F15-03, K260 butir 4):
 * sakelar bawaan mati, ucapan terima kasih Markdown sederhana, tombol
 * Pratinjau (tanpa menyimpan) dan Simpan, serta kotak pratinjau
 * (`data-pratinjau-arsip`) seperti di halaman depan.
 *
 * @var CodeIgniter\View\View  $this
 * @var array<string, string>  $isian      nilai kotak (tersimpan atau yang tadi diketik)
 * @var array<string, string>  $galat      kotak => pesan; kosong bila tidak ada isian salah
 * @var array{aktif: bool, ucapan: string, pratinjau: bool, tersimpan: bool, bawaan: string, judul: string} $arsip
 * @var string                 $pratinjau  ucapan sebagai HTML aman (`ModeArsip::ucapanHtml()`)
 * @var array<string, string>  $galatArsip
 */

/**
 * Satu kotak isian lengkap: label, kotak, keterangan, dan pesan salahnya.
 *
 * @param array<string, string> $atribut atribut tambahan kotak
 */
$kotak = static function (string $nama, string $label, string $jenis, string $keterangan, array $atribut = []) use ($isian, $galat): string {
    $salah     = isset($galat[$nama]);
    $penjelas  = trim(($keterangan !== '' ? $nama . '-keterangan ' : '') . ($salah ? $nama . '-galat' : ''));
    $tambahan  = '';

    foreach ($atribut as $kunci => $nilai) {
        $tambahan .= ' ' . $kunci . '="' . esc($nilai, 'attr') . '"';
    }


    return '<label for="' . $nama . '" class="' . kelas_label() . '">' . esc($label) . '</label>'
        . '<input type="' . $jenis . '" class="' . kelas_isian($salah) . '"'
        . ' id="' . $nama . '" name="' . $nama . '" value="' . esc($isian[$nama] ?? '', 'attr') . '"'
        . ($salah ? ' aria-invalid="true"' : '')
        . ($penjelas !== '' ? ' aria-describedby="' . $penjelas . '"' : '')
        . $tambahan . '>'
        . ($salah ? '<p id="' . $nama . '-galat" class="mt-1.5 text-sm font-medium text-red-700">' . esc($galat[$nama]) . '</p>' : '')
        . ($keterangan !== '' ? '<p id="' . $nama . '-keterangan" class="mt-1.5 text-sm text-gray-600">' . esc($keterangan) . '</p>' : '');
};
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Data acara<?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Data acara<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <?= $this->include('admin/pengaturan/_navigasi') ?>

    <p class="text-gray-700">
        Nama, seri, tahun, tempat, dan tanggal ini tampil di halaman depan, di bagian atas setiap halaman,
        dan di bukti pendaftaran. Semua kotak wajib diisi.
    </p>

    <div class="space-y-4">
        <?= view('admin/_galat_isian_tw', ['galat' => $galat], ['saveData' => false]) ?>

        <form action="<?= site_url('admin/pengaturan/acara') ?>" method="post" novalidate class="space-y-4" data-formulir-simpan>
            <?= csrf_field() ?>

            <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-nama-acara">
                <h2 id="judul-nama-acara" class="mb-4 text-lg font-bold text-gray-900">Nama acara</h2>
                <div class="grid grid-cols-2 gap-4 md:grid-cols-3">
                    <div class="col-span-2 md:col-span-3">
                        <?= $kotak('nama', 'Nama acara', 'text', 'Kata pertama tampil sebagai merek, sisanya di sebelahnya. Contoh: MilkLife Athletics Challenge.', ['maxlength' => '100', 'autocomplete' => 'off']) ?>
                    </div>
                    <div>
                        <?= $kotak('seri', 'Seri', 'text', 'Angkanya saja, misalnya 2.', ['inputmode' => 'numeric', 'maxlength' => '2', 'autocomplete' => 'off']) ?>
                    </div>
                    <div>
                        <?= $kotak('tahun', 'Tahun', 'text', 'Empat angka, misalnya 2026.', ['inputmode' => 'numeric', 'maxlength' => '4', 'autocomplete' => 'off']) ?>
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-tempat-tanggal">
                <h2 id="judul-tempat-tanggal" class="mb-4 text-lg font-bold text-gray-900">Tempat dan tanggal</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <?= $kotak('tempat', 'Tempat', 'text', 'Nama tempat dan kotanya, misalnya Supersoccer Arena, Kudus.', ['maxlength' => '150']) ?>
                    </div>
                    <div>
                        <?= $kotak('tanggal_mulai', 'Tanggal mulai', 'date', 'Hari pertama acara.') ?>
                    </div>
                    <div>
                        <?= $kotak('tanggal_selesai', 'Tanggal selesai', 'date', 'Hari terakhir acara. Untuk acara sehari, pilih tanggal yang sama.') ?>
                    </div>
                </div>
            </section>

            <?= komponen('tombol', ['label' => 'Simpan data acara', 'tipe' => 'submit', 'ikon' => 'check']) ?>
        </form>
    </div>

    <?php $salahUcapan = isset($galatArsip['ucapan']); ?>
    <section id="mode-arsip" class="scroll-mt-20 rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-mode-arsip">
        <div class="flex flex-wrap items-center gap-3">
            <h2 id="judul-mode-arsip" class="text-lg font-bold text-gray-900">Mode arsip</h2>
            <?= komponen('lencana', ['label' => $arsip['tersimpan'] ? 'Menyala' : 'Mati', 'warna' => $arsip['tersimpan'] ? 'hijau' : 'abu', 'atribut' => ['data-keadaan-arsip' => $arsip['tersimpan'] ? 'menyala' : 'mati']]) ?>
        </div>
        <p class="mt-1 text-sm text-gray-600">
            Nyalakan setelah lomba selesai supaya web menjadi arsip seri ini. Pendaftaran dan daftar ulang tertutup,
            sedangkan Cek Pendaftaran dan bukti pendaftaran tetap bisa dibuka. Halaman depan menampilkan ucapan terima kasih,
            juara umum, dan tautan ke Hasil, Klasemen, Galeri, dan Ringkasan, tanpa jadwal, biaya, dan tahap pendaftaran.
            Mode arsip tidak pernah menyala sendiri. Bila dimatikan, web kembali seperti sebelumnya.
        </p>

        <?= view('admin/_galat_isian_tw', ['galat' => $galatArsip], ['saveData' => false]) ?>

        <form action="<?= site_url('admin/pengaturan/acara/arsip') ?>#mode-arsip" method="post" novalidate class="mt-4 space-y-4">
            <?= csrf_field() ?>
            <?= komponen('sakelar', [
                'label'   => 'Mode arsip menyala',
                'nama'    => 'arsip_aktif',
                'centang' => $arsip['aktif'],
                'bantuan' => 'Mati: web berjalan seperti biasa.',
            ]) ?>
            <div>
                <label for="ucapan" class="<?= kelas_label() ?>">Ucapan terima kasih <span class="font-normal text-gray-500">(boleh kosong)</span></label>
                <textarea class="<?= kelas_isian($salahUcapan) ?>" id="ucapan" name="ucapan" rows="5" maxlength="<?= App\Libraries\ModeArsip::PANJANG_UCAPAN ?>" placeholder="<?= esc($arsip['bawaan'], 'attr') ?>" aria-describedby="ucapan-bantuan<?= $salahUcapan ? ' ucapan-galat' : '' ?>"<?= $salahUcapan ? ' aria-invalid="true"' : '' ?>><?= esc($arsip['ucapan']) ?></textarea>
                <?php if ($salahUcapan) : ?>
                    <p id="ucapan-galat" class="mt-1.5 text-sm font-medium text-red-700"><?= esc($galatArsip['ucapan']) ?></p>
                <?php endif ?>
                <p id="ucapan-bantuan" class="mt-1.5 text-sm text-gray-600">
                    Tampil di bagian atas halaman depan selama mode arsip menyala. Kosong = ucapan bawaan.
                    Pisahkan paragraf dengan satu baris kosong. Bisa memakai <code>**tebal**</code>, <code>*miring*</code>,
                    daftar berawalan <code>- </code>, dan tautan <code>[teks](/hasil)</code>.
                </p>
            </div>
            <div class="flex flex-wrap gap-3">
                <?= komponen('tombol', ['label' => 'Pratinjau', 'tipe' => 'submit', 'varian' => 'kedua', 'ikon' => 'eye', 'atribut' => ['name' => 'aksi', 'value' => 'pratinjau']]) ?>
                <?= komponen('tombol', ['label' => 'Simpan mode arsip', 'tipe' => 'submit', 'ikon' => 'check', 'atribut' => ['name' => 'aksi', 'value' => 'simpan']]) ?>
            </div>
        </form>

        <div class="mt-5" aria-labelledby="judul-pratinjau-arsip">
            <h3 id="judul-pratinjau-arsip" class="text-base font-bold text-gray-900">Pratinjau di halaman depan</h3>
            <?php if ($arsip['pratinjau']) : ?>
                <p class="mt-1 text-sm text-gray-600" data-pratinjau-belum-disimpan>Ucapan yang baru diketik, belum disimpan. Tekan Simpan mode arsip untuk memakainya.</p>
            <?php endif ?>
            <div class="mt-2 rounded-2xl bg-primary-900 p-4 text-white sm:p-5" data-pratinjau-arsip>
                <p class="font-tampilan text-2xl font-extrabold uppercase italic leading-none tracking-wide"><?= esc($arsip['judul']) ?></p>
                <div class="mt-3 space-y-2 break-words text-primary-100 [&_a]:font-semibold [&_a]:text-oranye-300 [&_a]:underline [&_li]:ms-5 [&_ol]:list-decimal [&_strong]:text-white [&_ul]:list-disc"><?= $pratinjau ?></div>
            </div>
        </div>
    </section>
</div>
<?= komponen('bilah_simpan') ?>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/pilih-tanggal.js') ?>"></script>
<?= $this->endSection() ?>
