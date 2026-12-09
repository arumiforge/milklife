<?php
/**
 * Navigasi pengaturan, ditampilkan di bagian atas isi setiap halaman
 * pengaturan (dan halaman Akun), tata letak `admin_tw`: deretan tautan ke
 * semua halaman pengaturan (`komponen('tab')`, F14-11), dengan halaman sekarang ditandai. Jalan kembali
 * ke daftar pengaturan lewat jejak navigasi (F10-08). Di ponsel deretannya bisa digeser mendatar;
 * halaman tidak ikut bergeser.
 *
 *     <div class="space-y-4 p-4 sm:px-6 sm:py-4">
 *         <?= $this->include('admin/pengaturan/_navigasi') ?>
 *         …
 *     </div>
 *
 * Tidak perlu data. Halaman yang ditandai ditentukan dari alamat sekarang:
 * alamat halaman itu sendiri atau di bawahnya (`…/kelompok-umur/3/ubah`
 * menandai "Kelompok Umur"). Daftar halaman dari
 * `BerandaPengaturanController::daftarHalaman()`, hanya yang menjadi anggota
 * butir Pengaturan (F15-37): halaman pengaturan yang di sidebar milik butir
 * lain (Konten halaman publik, Videotron) memakai baris tab butirnya dari
 * tata letak, jadi di sana deretan ini tidak tampil.
 *
 * @var CodeIgniter\View\View $this
 */

use App\Controllers\Admin\Pengaturan\BerandaPengaturanController;
use App\Libraries\Panel\MenuAdmin;

$pengaturan = MenuAdmin::kelompok()[MenuAdmin::KELOMPOK_BAWAH][0] ?? null;

if ($pengaturan === null || (MenuAdmin::butirAktif()['alamat'] ?? null) !== $pengaturan['alamat']) {
    return;
}

$anggota           = array_column(MenuAdmin::anggota($pengaturan), 'alamat');
$halamanPengaturan = array_values(array_filter(BerandaPengaturanController::daftarHalaman(), static fn (array $butir): bool => in_array($butir['alamat'], $anggota, true)));

// Ikon dari `daftarHalaman()`; tulis juga di sini supaya masuk sprite.
// ikon-sprite: calendar-days door-open users trophy landmark app-window clock download phone circle-help images megaphone message-square-text bot table award split monitor clipboard-pen book-open languages database-backup user-cog
?>
<?= komponen('tab', [
    'label'        => 'Navigasi pengaturan',
    'kelas'        => 'navigasi-pengaturan',
    'kelas_tautan' => 'navigasi-pengaturan-tautan',
    'susun'        => 'geser_lipat',
    'ringkas'      => true,
    'butir'        => array_map(static fn (array $butir): array => [
        'label' => $butir['label'],
        'ikon'  => $butir['ikon'],
        'href'  => site_url($butir['alamat']),
        'aktif' => url_is($butir['alamat']) || url_is($butir['alamat'] . '/*'),
    ], $halamanPengaturan),
]) ?>
