<?php
/**
 * Avatar atlet berbentuk lingkaran (F12-09, K204): tanpa foto asli.
 *
 *     komponen('avatar', ['nama' => 'Budi Karangan', 'ku' => 'KU 10', 'jenis_kelamin' => 'L']);
 *     komponen('avatar', ['nama' => $a['nama'], 'ku' => $a['kelompok_umur'], 'jenis_kelamin' => 'Putri', 'ukuran' => 'besar']);
 *
 * Gambar Codex G12-01 `avatar/ku-<n>-<putra|putri>.webp` bila berkasnya ada
 * (`gambar_opsional()`), selain itu lingkaran berwarna khas kelompok umur
 * dengan inisial nama. Cincin tipis menandai putra (biru muda) atau putri
 * (magenta muda). Logika dan kelas warna di `App\Libraries\AvatarAtlet`.
 *
 * Bawaannya hiasan (`aria-hidden`), karena nama, kelompok umur, dan jenis
 * kelamin sudah tertulis di sebelahnya. Beri `alt` bila avatar berdiri sendiri.
 *
 * `data-avatar-kunci` dan `data-avatar-inisial` dipakai `public/aset/js/peserta.js`
 * untuk mengisi kartu dari templat.
 *
 * @var string|null      $nama
 * @var int|string|null  $ku            nama kelompok umur (`KU 10`) atau angkanya
 * @var string|null      $jenis_kelamin `L`/`P` atau label (Putra, Putri, Laki-laki, Perempuan)
 * @var string|null      $ukuran        kecil (32 px) | sedang (40 px, bawaan) | besar (56 px)
 * @var string|null      $alt           teks untuk pembaca layar; kosong = hiasan
 * @var string|null      $kelas         kelas tambahan pada lingkaran
 * @var array<string, scalar|null>|null $atribut atribut tambahan (`data-*`) pada lingkaran
 */

use App\Libraries\AvatarAtlet;

$ku          = $ku ?? null;
$jk          = AvatarAtlet::jenisKelamin($jenis_kelamin ?? null);
$inisial     = AvatarAtlet::inisial((string) ($nama ?? ''));
$alt         = trim((string) ($alt ?? ''));
$jalurGambar = AvatarAtlet::gambar($ku, $jk);
$gambar      = $jalurGambar === null ? '' : gambar_opsional($jalurGambar, ['class' => 'size-full rounded-full object-cover', 'alt' => '']);

$kelasLingkaran = implode(' ', array_filter([
    'relative inline-flex shrink-0 select-none items-center justify-center overflow-hidden rounded-full font-bold leading-none tracking-tight',
    AvatarAtlet::UKURAN[$ukuran ?? 'sedang'] ?? AvatarAtlet::UKURAN['sedang'],
    AvatarAtlet::warna($ku),
    $jk === null ? '' : 'ring-2 ring-offset-1 ring-offset-white ' . AvatarAtlet::CINCIN[$jk],
    $kelas ?? '',
]));

$atributLingkaran = ($atribut ?? []) + [
    'class'              => $kelasLingkaran,
    'data-avatar'        => true,
    'data-avatar-kunci'  => AvatarAtlet::kunci($ku, $jk),
    'data-avatar-jk'     => $jk,
    'data-avatar-gambar' => $gambar === '' ? null : 'ya',
    'role'               => $alt === '' ? null : 'img',
    'aria-label'         => $alt === '' ? null : $alt,
    'aria-hidden'        => $alt === '' ? 'true' : null,
];
?>
<span<?= atribut_html($atributLingkaran) ?>><?php if ($gambar !== '') : ?><?= $gambar ?><?php else : ?><span data-avatar-inisial><?= $inisial === '' ? ikon('user', 'size-[1.4em]') : esc($inisial) ?></span><?php endif ?></span>
