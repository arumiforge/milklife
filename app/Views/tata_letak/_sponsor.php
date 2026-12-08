<?php
/**
 * Bagian "Didukung oleh" (F15-40) tepat di atas kaki halaman publik
 * `tata_letak/publik_tw` (tidak di wizard pendaftaran; videotron dan bukti
 * memakai tata letak lain). Tidak ditulis sama sekali bila tidak ada sponsor
 * yang tampil.
 *
 * Kisi 3 kolom di ponsel dan 6 kolom mulai `lg`; logo setinggi seragam
 * (`object-contain`), teks alternatif = nama sponsor. Logo bertautan membuka
 * situs sponsor di tab baru. Data dari `SponsorModel::untukTataLetak()`;
 * diatur di Pengaturan > Sponsor.
 *
 * @var list<array{id: int, nama: string, logo: string, tautan: string|null}> $sponsor
 */

if ($sponsor === []) {
    return;
}
?>
<section class="sponsor-publik border-t border-gray-100 bg-white" aria-labelledby="judul-sponsor" data-sponsor-publik>
    <div class="mx-auto max-w-screen-xl px-4 py-10 sm:px-6 sm:py-12 lg:px-8">
        <h2 id="judul-sponsor" class="text-center text-sm font-semibold text-gray-600">Didukung oleh</h2>
        <ul class="mt-5 grid grid-cols-3 gap-3 sm:gap-4 lg:grid-cols-6" role="list">
            <?php foreach ($sponsor as $s) : ?>
                <?php $logo = '<img src="' . esc(base_url($s['logo']), 'attr') . '" alt="' . esc($s['nama'], 'attr') . '" class="h-12 w-full object-contain" loading="lazy" decoding="async">'; ?>
                <li data-sponsor="<?= $s['id'] ?>">
                    <?php if ($s['tautan'] !== null) : ?>
                        <a class="sponsor-publik-kotak transition hover:border-gray-300 focus:outline-none focus-visible:ring-4 focus-visible:ring-primary-200" href="<?= esc($s['tautan'], 'attr') ?>" target="_blank" rel="noopener" data-sponsor-tautan>
                            <?= $logo ?><span class="sr-only"> (membuka tab baru)</span>
                        </a>
                    <?php else : ?>
                        <span class="sponsor-publik-kotak"><?= $logo ?></span>
                    <?php endif ?>
                </li>
            <?php endforeach ?>
        </ul>
    </div>
</section>
