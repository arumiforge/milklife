<?php
/**
 * Bagian "Didukung oleh" (F15-40) tepat di atas kaki halaman publik
 * `tata_letak/publik_tw` (tidak di wizard pendaftaran; videotron dan bukti
 * memakai tata letak lain). Tidak ditulis sama sekali bila tidak ada sponsor
 * yang tampil.
 *
 * Logo tanpa kotak bergaris dan tanpa latar (F16-01, K318 butir 4), setinggi
 * seragam (48 px ponsel, 56 px `lg`, `object-contain`) dan selebar paling
 * banyak 144 px di ponsel (dua logo per baris di layar 360 px) dan 160 px di
 * `lg`. Daftar `flex-wrap justify-center` dengan jarak seragam,
 * sehingga baris yang lebih pendek tetap di tengah berapa pun jumlahnya.
 * Teks alternatif = nama sponsor. Logo bertautan membuka situs sponsor di tab
 * baru; cincin fokus di tautan. Data dari `SponsorModel::untukTataLetak()`;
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
        <ul class="mt-6 flex flex-wrap items-center justify-center gap-x-8 gap-y-6 sm:gap-x-12 lg:gap-y-8" role="list" data-sponsor-daftar>
            <?php foreach ($sponsor as $s) : ?>
                <?php $logo = '<img src="' . esc(base_url($s['logo']), 'attr') . '" alt="' . esc($s['nama'], 'attr') . '" class="block h-12 w-auto max-w-36 object-contain lg:h-14 lg:max-w-40" loading="lazy" decoding="async">'; ?>
                <li class="flex" data-sponsor="<?= $s['id'] ?>">
                    <?php if ($s['tautan'] !== null) : ?>
                        <a class="inline-flex rounded-lg p-1 transition hover:opacity-80 focus:outline-none focus-visible:ring-4 focus-visible:ring-primary-300" href="<?= esc($s['tautan'], 'attr') ?>" target="_blank" rel="noopener" data-sponsor-tautan>
                            <?= $logo ?><span class="sr-only"> (membuka tab baru)</span>
                        </a>
                    <?php else : ?>
                        <span class="inline-flex p-1"><?= $logo ?></span>
                    <?php endif ?>
                </li>
            <?php endforeach ?>
        </ul>
    </div>
</section>
