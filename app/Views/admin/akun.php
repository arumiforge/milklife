<?php
/**
 * Halaman Akun (`/admin/akun`): dua formulir untuk akun yang sedang masuk,
 * tata letak Tailwind `admin_tw`.
 *
 * 1. Nama dan nama pengguna → `POST admin/akun`. Kotak "Kata sandi saat ini"
 *    hanya wajib bila nama pengguna diganti. Akun juri dan wasit hanya
 *    melihat kotak Nama; nama penggunanya tampil sebagai teks dan diganti
 *    admin di Pengaturan > Akun juri dan wasit (K181, K223).
 * 2. Kata sandi → `POST admin/akun/sandi`.
 *
 * Hanya satu formulir yang dikirim tiap kali, jadi ringkasan isian salah
 * (`admin/_galat_isian_tw`) tampil di atas formulir yang bersangkutan saja.
 * Kotak kata sandi tidak pernah diisi ulang.
 *
 * Kolom kanan (F18-05, K388; halaman contoh pertama): Sub menu Pengaturan
 * (`admin/pengaturan/_submenu`, hanya akun admin), Panduan (teks bantuan
 * yang dulu di atas kartu), Ringkasan akun, dan Tautan terkait. Di bawah
 * 1280 px kolom kanan dibuka tombol di kepala halaman sebagai laci.
 *
 * @var CodeIgniter\View\View  $this
 * @var array<string, mixed>   $admin      baris admin yang sedang masuk
 * @var array<string, string>  $isianAkun  nilai kotak nama dan nama pengguna
 * @var array<string, string>  $galatAkun  pesan per kotak formulir 1
 * @var array<string, string>  $galatSandi pesan per kotak formulir 2
 */

use App\Libraries\SesiAdmin;
use App\Models\AdminModel;

$juri  = AdminModel::terbatas($admin['peran'] ?? AdminModel::PERAN_ADMIN);
$peran = ['juri' => 'Juri', 'wasit' => 'Wasit'][$admin['peran'] ?? ''] ?? 'Admin';

$kotakSandi = [
    'sandi_saat_ini' => ['Kata sandi saat ini', 'current-password', 'Kata sandi yang Anda pakai untuk masuk sekarang.'],
    'sandi_baru'     => ['Kata sandi baru', 'new-password', 'Paling sedikit ' . AdminModel::SANDI_MINIMAL . ' karakter. Gabungkan huruf, angka, dan tanda baca supaya sulit ditebak.'],
    'ulangi_sandi'   => ['Ulangi kata sandi baru', 'new-password', 'Ketik sekali lagi kata sandi baru yang sama.'],
];

/**
 * Atribut `class`, `aria-invalid`, dan `aria-describedby` untuk satu kotak.
 *
 * @param array<string, string> $galat
 */
$atributKotak = static function (string $kotak, array $galat, bool $adaPetunjuk): string {
    $salah  = isset($galat[$kotak]);
    $kelas  = kelas_isian($salah);
    $uraian = [];

    if ($adaPetunjuk) {
        $uraian[] = $kotak . '-petunjuk';
    }
    if ($salah) {
        $uraian[] = $kotak . '-galat';
    }

    return 'class="' . $kelas . '"' . ($salah ? ' aria-invalid="true"' : '') . ($uraian !== [] ? ' aria-describedby="' . implode(' ', $uraian) . '"' : '');
};
$label   = kelas_label();
$petunjuk = kelas_bantuan();
$pesan   = static fn (string $kotak, array $galat): string => isset($galat[$kotak])
    ? '<p id="' . $kotak . '-galat" class="mt-1.5 text-sm font-medium text-red-700">' . esc($galat[$kotak]) . '</p>'
    : '';
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Akun<?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Akun<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <div class="grid gap-4 2xl:grid-cols-2 2xl:items-start">
        <section class="space-y-4 rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-data-akun">
            <h2 id="judul-data-akun" class="text-lg font-bold text-gray-900"><?= $juri ? 'Nama' : 'Nama dan nama pengguna' ?></h2>

            <?= view('admin/_galat_isian_tw', ['galat' => $galatAkun], ['saveData' => false]) ?>

            <form action="<?= site_url('admin/akun') ?>" method="post" class="space-y-5" novalidate>
                <?= csrf_field() ?>

                <div>
                    <label for="nama" class="<?= $label ?>">Nama</label>
                    <input type="text" id="nama" name="nama" maxlength="100" autocomplete="name"
                        value="<?= esc($isianAkun['nama'] ?? '', 'attr') ?>" required
                        <?= $atributKotak('nama', $galatAkun, false) ?>>
                    <?= $pesan('nama', $galatAkun) ?>
                </div>

                <?php if ($juri) : ?>
                    <div>
                        <p class="<?= $label ?>">Nama pengguna</p>
                        <p class="font-mono text-gray-900"><?= esc((string) $admin['nama_pengguna']) ?></p>
                        <p class="<?= $petunjuk ?>">Dipakai untuk masuk. Minta admin panitia bila nama pengguna perlu diganti.</p>
                    </div>
                <?php else : ?>
                    <div>
                        <label for="nama_pengguna" class="<?= $label ?>">Nama pengguna</label>
                        <input type="text" id="nama_pengguna" name="nama_pengguna" maxlength="30"
                            autocomplete="username" autocapitalize="none" spellcheck="false" required
                            value="<?= esc($isianAkun['nama_pengguna'] ?? '', 'attr') ?>"
                            <?= $atributKotak('nama_pengguna', $galatAkun, true) ?>>
                        <p id="nama_pengguna-petunjuk" class="<?= $petunjuk ?>">3–30 karakter: huruf kecil, angka, titik, atau garis bawah, tanpa spasi.</p>
                        <?= $pesan('nama_pengguna', $galatAkun) ?>
                    </div>

                    <div>
                        <label for="sandi_akun" class="<?= $label ?>">Kata sandi saat ini</label>
                        <input type="password" id="sandi_akun" name="sandi_akun" maxlength="255" autocomplete="current-password"
                            <?= $atributKotak('sandi_akun', $galatAkun, true) ?>>
                        <p id="sandi_akun-petunjuk" class="<?= $petunjuk ?>">Hanya perlu diisi bila Anda mengganti nama pengguna.</p>
                        <?= $pesan('sandi_akun', $galatAkun) ?>
                    </div>
                <?php endif ?>

                <?= komponen('tombol', ['label' => 'Simpan nama', 'tipe' => 'submit', 'ikon' => 'check']) ?>
            </form>
        </section>

        <section class="space-y-4 rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-kata-sandi">
            <h2 id="judul-kata-sandi" class="text-lg font-bold text-gray-900">Kata sandi</h2>

            <?= view('admin/_galat_isian_tw', ['galat' => $galatSandi], ['saveData' => false]) ?>

            <form action="<?= site_url('admin/akun/sandi') ?>" method="post" class="space-y-5" novalidate>
                <?= csrf_field() ?>

                <?php // Untuk pengelola kata sandi di peramban: kata sandi ini milik nama pengguna tersebut. Tidak ikut dikirim. ?>
                <input type="text" class="sr-only" autocomplete="username" tabindex="-1" aria-hidden="true" readonly
                    value="<?= esc((string) $admin['nama_pengguna'], 'attr') ?>">

                <?php foreach ($kotakSandi as $kotak => [$teksLabel, $isiOtomatis, $teksPetunjuk]) : ?>
                    <div>
                        <label for="<?= $kotak ?>" class="<?= $label ?>"><?= esc($teksLabel) ?></label>
                        <input type="password" id="<?= $kotak ?>" name="<?= $kotak ?>" required
                            maxlength="<?= $kotak === 'sandi_saat_ini' ? 255 : AdminModel::SANDI_MAKSIMAL ?>"
                            <?= $kotak !== 'sandi_saat_ini' ? 'minlength="' . AdminModel::SANDI_MINIMAL . '"' : '' ?>
                            autocomplete="<?= $isiOtomatis ?>"
                            <?= $atributKotak($kotak, $galatSandi, true) ?>>
                        <p id="<?= $kotak ?>-petunjuk" class="<?= $petunjuk ?>"><?= esc($teksPetunjuk) ?></p>
                        <?= $pesan($kotak, $galatSandi) ?>
                    </div>
                <?php endforeach; ?>

                <?= komponen('tombol', ['label' => 'Ganti kata sandi', 'tipe' => 'submit', 'varian' => 'kedua', 'ikon' => 'key-round']) ?>
            </form>
        </section>
    </div>
</div>
<?= $this->endSection() ?>

<?php if (! SesiAdmin::terbatas()) : ?>
<?= $this->section('kanan_submenu') ?>
<?= $this->include('admin/pengaturan/_submenu') ?>
<?= $this->endSection() ?>
<?php endif ?>

<?= $this->section('kanan_panduan') ?>
<?= komponen('panduan', ['bagian' => array_values(array_filter([
    ['judul' => 'Halaman ini', 'isi' => '<p>' . esc('Perubahan di halaman ini hanya berlaku untuk akun Anda sendiri.') . '</p>'],
    $juri
        ? ['judul' => 'Nama', 'isi' => '<p>' . esc('Nama tampil di kepala panel dan di riwayat tindakan. Nama pengguna untuk masuk diganti admin panitia.') . '</p>']
        : ['judul' => 'Nama dan nama pengguna', 'isi' => '<p>' . esc('Nama tampil di kepala panel admin dan di riwayat tindakan. Nama pengguna dipakai untuk masuk.') . '</p><p class="mt-1">' . esc('Untuk mengganti nama pengguna, isi juga kata sandi yang Anda pakai sekarang.') . '</p>'],
    ['judul' => 'Kata sandi', 'isi' => '<p>' . esc('Paling sedikit ' . AdminModel::SANDI_MINIMAL . ' karakter. Gabungkan huruf, angka, dan tanda baca supaya sulit ditebak.') . '</p><p class="mt-1">' . esc('Setelah diganti, Anda tetap masuk di perangkat ini. Perangkat lain yang masuk dengan akun ini akan diminta masuk lagi.') . '</p>'],
    $juri ? null : ['judul' => 'Akun juri dan wasit', 'isi' => '<p>' . esc('Nama pengguna dan kata sandi juri dan wasit diatur di Pengaturan › Akun juri dan wasit.') . '</p>'],
]))]) ?>
<?= $this->endSection() ?>

<?= $this->section('kanan_ringkasan') ?>
<dl class="grid grid-cols-2 gap-2 px-2 text-sm" data-ringkasan-akun>
    <div class="rounded-lg border border-gray-200 bg-white p-2.5"><dt class="text-xs text-gray-500">Peran</dt><dd class="font-semibold text-gray-900"><?= esc($peran) ?></dd></div>
    <div class="min-w-0 rounded-lg border border-gray-200 bg-white p-2.5"><dt class="text-xs text-gray-500">Nama pengguna</dt><dd class="truncate font-mono font-semibold text-gray-900"><?= esc((string) $admin['nama_pengguna']) ?></dd></div>
</dl>
<?= $this->endSection() ?>

<?= $this->section('kanan_tautan') ?>
<?php // ikon-sprite: clipboard-pen link globe ?>
<?= komponen('daftar_tautan', ['butir' => array_values(array_filter([
    $juri ? null : ['label' => 'Akun juri dan wasit', 'href' => site_url('admin/pengaturan/akun-juri'), 'ikon' => 'clipboard-pen'],
    $juri ? null : ['label' => 'Tautan masuk', 'href' => site_url('admin/pengaturan/tautan-masuk'), 'ikon' => 'link'],
    ['label' => 'Lihat halaman depan', 'href' => site_url('/'), 'ikon' => 'globe', 'luar' => true],
]))]) ?>
<?= $this->endSection() ?>
