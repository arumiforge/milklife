<?php
/**
 * Sub menu Pengaturan di kolom kanan (F18-05, K388, K389 butir 2):
 * pengganti deretan pil `_navigasi` untuk halaman yang sudah memakai kolom
 * kanan (contoh pertama: Akun). Halaman pengaturan lain menyusul di F18-08
 * (K390 butir 1: kelompok baru dan satu baris penunjuk).
 *
 *     <?= $this->section('kanan_submenu') ?>
 *     <?= $this->include('admin/pengaturan/_submenu') ?>
 *     <?= $this->endSection() ?>
 *
 * Tidak perlu data. Daftar dan kelompok dari
 * `BerandaPengaturanController::daftarHalaman()`, hanya anggota butir
 * Pengaturan di menu samping (seperti `_navigasi`); halaman sekarang (alamat
 * itu atau di bawahnya) ditandai `aria-current="page"`.
 *
 * @var CodeIgniter\View\View $this
 */

use App\Controllers\Admin\Pengaturan\BerandaPengaturanController;
use App\Libraries\Panel\MenuAdmin;

$pengaturan = MenuAdmin::kelompok()[MenuAdmin::KELOMPOK_BAWAH][0] ?? null;

if ($pengaturan === null || (MenuAdmin::butirAktif()['alamat'] ?? null) !== $pengaturan['alamat']) {
    return;
}

$anggota  = array_column(MenuAdmin::anggota($pengaturan), 'alamat');
$kelompok = [];

foreach (BerandaPengaturanController::daftarHalaman() as $butir) {
    if (! in_array($butir['alamat'], $anggota, true)) {
        continue;
    }
    $kelompok[$butir['kelompok']][] = [
        'label' => $butir['label'],
        'ikon'  => $butir['ikon'],
        'href'  => site_url($butir['alamat']),
        'aktif' => url_is($butir['alamat']) || url_is($butir['alamat'] . '/*'),
    ];
}

// Ikon dari `daftarHalaman()`; tulis juga di sini supaya masuk sprite.
// ikon-sprite: calendar-days door-open users trophy landmark app-window clock download phone circle-help images megaphone message-square-text bot table award split monitor clipboard-pen book-open languages database-backup user-cog link list-checks handshake
?>
<?= komponen('submenu', [
    'label'    => 'Navigasi pengaturan',
    'kelompok' => array_map(static fn (string $judul, array $butir): array => ['judul' => $judul, 'butir' => $butir], array_keys($kelompok), $kelompok),
]) ?>
