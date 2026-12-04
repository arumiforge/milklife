<?php
/**
 * Tab halaman hari lomba (F8-03), tata letak `admin_tw`: Cetak BIB (Daftar
 * ulang punya menu dan tab sendiri sejak F12-01), Daftar peserta, Jadwal pertandingan (F9-07), Heat dan lintasan (F9-08),
 * Lembar juri (F9-09), dan Isian wasit (F13-02). Di ponsel deretannya bisa digeser mendatar dan
 * label panjang dipendekkan supaya muat. Gaya tab dari `komponen('tab')` (F14-11).
 *
 * @var string $aktif alamat tab yang sedang dibuka
 */
$tab = [
    'admin/nomor-atlet/cetak'   => ['Cetak BIB', 'printer', null],
    'admin/daftar-peserta'      => ['Daftar peserta', 'list-checks', 'Peserta'],
    'admin/jadwal-pertandingan' => ['Jadwal pertandingan', 'calendar-clock', 'Jadwal'],
    'admin/seri'                => ['Heat dan lintasan', 'list-ordered', 'Heat'],
    'admin/juri'                => ['Lembar juri', 'clipboard-pen', 'Juri'],
    'admin/wasit'               => ['Isian wasit', 'notebook-pen', 'Wasit'],
];
// Ikon sama dengan butir menu samping (`MenuAdmin`, F13-12).
// ikon-sprite: printer list-checks calendar-clock list-ordered clipboard-pen notebook-pen
?>
<?= komponen('tab', [
    'label'   => 'Halaman hari lomba',
    'atribut' => ['data-tab-hari-lomba' => true],
    'butir'   => array_map(static fn (string $alamat, array $isi): array => [
        'label'  => $isi[0],
        'ikon'   => $isi[1],
        'pendek' => $isi[2],
        'href'   => site_url($alamat),
        'aktif'  => $alamat === $aktif,
    ], array_keys($tab), $tab),
]) ?>
