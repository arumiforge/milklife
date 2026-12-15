<?php
/**
 * Sub menu berkelompok untuk slot "Menu bagian ini" di kolom kanan (F18-05,
 * K388 butir 2, K389 butir 2): daftar panjang halaman sekelompok (halaman
 * Pengaturan, jenis rekap, pil Halaman depan) yang tidak lagi tampil sebagai
 * pil di atas isi. Gaya butirnya sama dengan sidebar (`menu-admin-butir`).
 *
 *     $this->section('kanan_submenu');
 *     echo komponen('submenu', [
 *         'label'    => 'Navigasi pengaturan',
 *         'kelompok' => [
 *             ['judul' => 'Hasil lomba', 'butir' => [
 *                 ['label' => 'Aturan klasemen', 'href' => site_url('admin/pengaturan/hasil'), 'ikon' => 'award', 'aktif' => true],
 *             ]],
 *         ],
 *         'catatan'  => esc('Videotron ada di menu samping.'),
 *     ]);
 *
 * @var string      $label    nama navigasi untuk pembaca layar (`aria-label` pada `<nav>`)
 * @var list<array{judul?: string|null, butir: list<array{label: string, href: string, ikon?: string|null, aktif?: bool, angka?: string|int|null, atribut?: array<string, scalar|null>}>}> $kelompok
 *                                ikon dinamis: tulis juga di komentar `ikon-sprite` pemanggil
 * @var string|null $catatan  HTML (sudah di-escape) satu catatan kecil di bawah daftar
 */
?>
<nav aria-label="<?= esc($label, 'attr') ?>" data-submenu>
    <?php foreach ($kelompok as $no => $grup) : ?>
        <?php $idJudul = ! empty($grup['judul']) ? 'submenu-' . $no . '-' . substr(md5($label), 0, 6) : null; ?>
        <div>
            <?php if ($idJudul !== null) : ?>
                <p class="menu-admin-judul submenu-judul" id="<?= $idJudul ?>"><?= esc($grup['judul']) ?></p>
            <?php endif ?>
            <ul class="space-y-px"<?= $idJudul === null ? '' : ' aria-labelledby="' . $idJudul . '"' ?>>
                <?php foreach ($grup['butir'] as $butir) : ?>
                    <?php $aktif = (bool) ($butir['aktif'] ?? false); ?>
                    <li>
                        <a href="<?= esc($butir['href'], 'attr') ?>" class="menu-admin-butir submenu-butir<?= $aktif ? ' menu-admin-butir-kini' : '' ?>"<?= atribut_html(($butir['atribut'] ?? []) + ['aria-current' => $aktif ? 'page' : null]) ?>>
                            <?php if (! empty($butir['ikon'])) : ?>
                                <?= ikon($butir['ikon'], 'menu-admin-ikon') ?>
                            <?php endif ?>
                            <span class="menu-admin-label"><?= esc($butir['label']) ?></span>
                            <?php if (isset($butir['angka']) && $butir['angka'] !== '') : ?>
                                <span class="menu-admin-angka"><?= esc((string) $butir['angka']) ?></span>
                            <?php endif ?>
                        </a>
                    </li>
                <?php endforeach ?>
            </ul>
        </div>
    <?php endforeach ?>
    <?php if (! empty($catatan)) : ?>
        <p class="mx-2 mt-3 rounded-lg border border-gray-200 bg-white p-2.5 text-xs text-gray-600"><?= $catatan ?></p>
    <?php endif ?>
</nav>
