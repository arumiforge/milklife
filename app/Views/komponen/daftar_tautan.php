<?php
/**
 * Isi slot "Tautan terkait dan unduhan" di kolom kanan (F18-05, K388 butir 2):
 * tautan ke halaman yang berkaitan, unduhan, dan impor. Butir `html` dipakai
 * untuk tombol jadi (misalnya `komponen('menu_unduh', [..., 'blok' => true])`).
 *
 *     $this->section('kanan_tautan');
 *     echo komponen('daftar_tautan', ['butir' => [
 *         ['label' => 'Akun juri dan wasit', 'href' => site_url('admin/pengaturan/akun-juri'), 'ikon' => 'clipboard-pen'],
 *         ['label' => 'Halaman depan', 'href' => site_url('/'), 'ikon' => 'globe', 'luar' => true],
 *         ['html' => komponen('tombol', [...])],
 *     ]]);
 *
 * @var list<array{label?: string, href?: string, ikon?: string|null, luar?: bool, atribut?: array<string, scalar|null>, html?: string}> $butir
 *      `luar`: buka di tab baru dengan ikon tautan luar; `html`: HTML jadi (sudah di-escape)
 */

// ikon-sprite: external-link
?>
<ul class="space-y-px" data-daftar-tautan>
    <?php foreach ($butir as $b) : ?>
        <?php if (isset($b['html'])) : ?>
            <li class="px-2 py-1"><?= $b['html'] ?></li>
        <?php else : ?>
            <?php $luar = (bool) ($b['luar'] ?? false); ?>
            <li>
                <a href="<?= esc($b['href'] ?? '#', 'attr') ?>" class="flex min-h-11 items-center gap-2 rounded-lg px-2 text-sm text-slate-700 hover:bg-[#eef0f3] hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-primary-600 xl:min-h-8"<?= atribut_html(($b['atribut'] ?? []) + ($luar ? ['target' => '_blank', 'rel' => 'noopener'] : [])) ?>>
                    <?php if (! empty($b['ikon'])) : ?>
                        <?= ikon($b['ikon'], 'size-4 shrink-0 text-gray-500') ?>
                    <?php endif ?>
                    <span class="flex-1"><?= esc($b['label'] ?? '') ?></span>
                    <?php if ($luar) : ?>
                        <?= ikon('external-link', 'size-3.5 shrink-0 text-gray-400', '(tab baru)') ?>
                    <?php endif ?>
                </a>
            </li>
        <?php endif ?>
    <?php endforeach ?>
</ul>
