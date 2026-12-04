<?php
/**
 * Tab menu Daftar ulang (F12-01), tata letak `admin_tw`: halaman pindai dan
 * rekap kehadiran. Labelnya sama dengan butir menu supaya sejalan dengan
 * jejak navigasi. Gaya tab dari `komponen('tab')` (F14-11).
 *
 * ikon-sprite: scan-qr-code user-check
 *
 * @var string $aktif alamat tab yang sedang dibuka
 */
$tab = [
    'admin/daftar-ulang'       => ['Daftar ulang', 'scan-qr-code'],
    'admin/daftar-ulang/rekap' => ['Rekap kehadiran', 'user-check'],
];
?>
<?= komponen('tab', [
    'label'   => 'Halaman daftar ulang',
    'atribut' => ['data-tab-daftar-ulang' => true],
    'butir'   => array_map(static fn (string $alamat, array $isi): array => [
        'label' => $isi[0],
        'ikon'  => $isi[1],
        'href'  => site_url($alamat),
        'aktif' => $alamat === $aktif,
    ], array_keys($tab), $tab),
]) ?>
