<?php
/**
 * Menu panel admin (`tata_letak/admin_tw.php`, F10-03, F15-37). Butirnya dari
 * `App\Libraries\Panel\MenuAdmin`.
 *
 * Dipakai dua kali:
 * - `$tempatMenu = 'samping'`: sidebar terang berkelompok (K305 butir 1):
 *   label kelompok kecil abu-abu, butir 34 px berikon polos 16 px, butir
 *   aktif berlatar abu-abu muda dan tebal, angka kecil di kanan butir bila
 *   ada (`MenuAdmin::angka()`). Kelompok Pengaturan (`KELOMPOK_BAWAH`)
 *   tampil terpisah di bagian bawah (`data-menu-bagian="bawah"`). Anggota tab dan anak
 *   setiap butir ditulis sebagai tautan tersembunyi (`data-menu-anak`) supaya
 *   ikut dicari `aset/js/cari-menu.js`; saat mencari, anggota yang cocok
 *   tampil di bawah butirnya. Saat sidebar dilipat (`html[data-sidebar-lipat]`,
 *   `aset/js/menu-admin.js`) label disembunyikan, ikon tetap.
 * - `$tempatMenu = 'bawah'`: menu bawah ponsel, 5 butir Dasbor, Pendaftaran,
 *   Atlet, Rekap, Pengaturan (K174 butir 3); butir aktif ikon dan label
 *   oranye (K133). Akun juri: Lembar juri dan Akun (F11-16); akun wasit:
 *   Isian wasit dan Akun (K223).
 *
 * Penanda untuk uji dan skrip (tidak bergantung pada kelas CSS):
 * `data-menu-kelompok="<nama>"`, `data-menu-butir` pada `<li>` butir,
 * `data-menu-tautan="<alamat>"`, `data-menu-anak` pada tautan anggota,
 * `data-menu-angka` pada angka kecil.
 *
 * @var string|null $tempatMenu `samping` atau `bawah`
 */

use App\Libraries\Panel\MenuAdmin;

$alamatAktif = MenuAdmin::alamatAktif();

$tautanSamping = static function (array $butir, array $angka) use ($alamatAktif): string {
    $kini  = MenuAdmin::memuat($butir, $alamatAktif);
    $angka = $angka[$butir['alamat']] ?? null;
    $html  = '<a data-menu-tautan="' . esc($butir['alamat'], 'attr') . '" href="' . site_url($butir['alamat']) . '"' . ($kini ? ' aria-current="page"' : '')
        . ' title="' . esc($butir['label'], 'attr') . '" class="menu-admin-butir group' . ($kini ? ' menu-admin-butir-kini' : '') . '">'
        . ikon($butir['ikon'], 'menu-admin-ikon')
        . '<span class="menu-admin-label">' . esc($butir['label']) . '</span>'
        . ($angka === null ? '' : '<span class="menu-admin-angka" data-menu-angka title="' . esc($angka['keterangan'], 'attr') . '"><span aria-hidden="true">' . $angka['jumlah'] . '</span><span class="sr-only">, ' . esc($angka['keterangan']) . '</span></span>')
        . '</a>';

    $anggota = array_values(array_filter(MenuAdmin::anggota($butir), static fn (array $satu): bool => $satu['alamat'] !== $butir['alamat']));

    if ($anggota === []) {
        return $html;
    }

    // Anggota hanya untuk pencarian menu: tersembunyi sampai cocok dengan kata cari.
    $html .= '<ul class="menu-admin-anggota" data-menu-anggota hidden>';

    foreach ($anggota as $satu) {
        $html .= '<li><a data-menu-tautan="' . esc($satu['alamat'], 'attr') . '" data-menu-anak href="' . site_url($satu['alamat']) . '" class="menu-admin-anak">'
            . esc($satu['label']) . '</a></li>';
    }

    return $html . '</ul>';
};
?>
<?php if (($tempatMenu ?? 'samping') === 'bawah') : ?>
    <?php $bawah = MenuAdmin::bawah(); ?>
    <ul class="mx-auto grid max-w-xl <?= count($bawah) === 2 ? 'grid-cols-2' : 'grid-cols-5' ?>">
        <?php foreach ($bawah as $butir) : ?>
            <?php $kini = MenuAdmin::aktifDiBawah($butir, $alamatAktif); ?>
            <li class="min-w-0">
                <a data-menu-tautan="<?= esc($butir['alamat'], 'attr') ?>" href="<?= site_url($butir['alamat']) ?>"<?= $kini ? ' aria-current="page"' : '' ?> class="flex min-h-14 flex-col items-center justify-center gap-0.5 px-0.5 text-[11px] min-[380px]:text-xs focus-visible:outline-3 focus-visible:-outline-offset-3 focus-visible:outline-primary-700 <?= $kini ? 'font-bold text-oranye-600' : 'font-semibold text-gray-700' ?>"<?= isset($butir['label_pendek']) ? ' title="' . esc($butir['label'], 'attr') . '"' : '' ?>>
                    <?= ikon($butir['ikon'], $kini ? 'size-6 text-oranye-500' : 'size-6 text-gray-500') ?>
                    <span class="max-w-full truncate"><?= esc($butir['label_pendek'] ?? $butir['label']) ?></span>
                </a>
            </li>
        <?php endforeach ?>
    </ul>
<?php else : ?>
    <?php
    $angka    = MenuAdmin::angka();
    $bagian   = ['atas' => [], 'bawah' => []];
    $idJudul  = static fn (string $nama): string => 'menu-kelompok-' . trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($nama)), '-');

    foreach (MenuAdmin::kelompok(MenuAdmin::hariLombaDulu()) as $nama => $daftar) {
        $bagian[$nama === MenuAdmin::KELOMPOK_BAWAH ? 'bawah' : 'atas'][$nama] = $daftar;
    }
    ?>
    <?php foreach ($bagian as $letak => $kelompok) : ?>
        <div class="<?= $letak === 'atas' ? 'menu-admin-gulir' : 'menu-admin-bawah' ?>" data-menu-bagian="<?= $letak ?>">
            <?php foreach ($kelompok as $nama => $daftar) : ?>
                <?php // Kelompok satu butir yang namanya sama dengan butirnya (Dasbor, Pengaturan) tanpa label. ?>
                <?php $berlabel = ! (count($daftar) === 1 && $daftar[0]['label'] === $nama); ?>
                <div class="menu-admin-kelompok" data-menu-kelompok="<?= esc($nama, 'attr') ?>">
                    <?php if ($berlabel) : ?>
                        <p class="menu-admin-judul" id="<?= esc($idJudul($nama), 'attr') ?>"><?= esc($nama) ?></p>
                    <?php endif ?>
                    <ul class="space-y-px"<?= $berlabel ? ' aria-labelledby="' . esc($idJudul($nama), 'attr') . '"' : '' ?>>
                        <?php foreach ($daftar as $butir) : ?>
                            <li data-menu-butir><?= $tautanSamping($butir, $angka) ?></li>
                        <?php endforeach ?>
                    </ul>
                </div>
            <?php endforeach ?>
        </div>
    <?php endforeach ?>
<?php endif ?>
