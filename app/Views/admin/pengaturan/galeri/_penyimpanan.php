<?php
/**
 * Bagian Penyimpanan foto di Pengaturan > Galeri (F15-01, K267): bucket
 * Cloudflare R2 untuk foto album, domain publiknya, dan folder. Kunci akses
 * memakai Pengaturan > Cadangan. Tanpa bucket, foto disimpan di server web.
 *
 * @var array{bucket: string, domain: string, folder: string, diubah_pada: string|null}|null $r2
 * @var bool                  $adaKunciR2
 * @var array<string, string> $isian bucket, domain, folder
 * @var array<string, string> $galat
 */

use App\Libraries\Cadangan\SalinanR2;
use App\Libraries\Galeri\PenyimpananGaleri;

$label    = kelas_label();
$petunjuk = kelas_bantuan();
$pesan    = static fn (string $kotak): string => isset($galat[$kotak])
    ? '<p id="galeri-' . $kotak . '-galat" class="mt-1.5 text-sm font-medium text-red-700">' . esc($galat[$kotak]) . '</p>'
    : '';
$uraian = static fn (string $kotak): string => 'galeri-' . $kotak . '-petunjuk' . (isset($galat[$kotak]) ? ' galeri-' . $kotak . '-galat' : '');
$buka   = $r2 === null || $galat !== [];
?>
<section id="penyimpanan-foto" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-penyimpanan-foto">
    <h2 id="judul-penyimpanan-foto" class="flex flex-wrap items-center gap-2 text-lg font-bold text-gray-900">
        <?= ikon($r2 === null ? 'hard-drive' : 'cloud', 'text-primary-700') ?>
        Penyimpanan foto
    </h2>

    <?php if ($r2 === null) : ?>
        <p class="mt-1 text-sm text-gray-700" data-penyimpanan="lokal">
            Foto album sekarang disimpan di server web ini. Supaya foto cepat dibuka banyak orang sekaligus dan tidak membebani server,
            simpan di bucket Cloudflare R2 yang punya domain publik.
        </p>
    <?php else : ?>
        <p class="mt-1 text-sm text-gray-700" data-penyimpanan="r2">Foto baru dikirim ke Cloudflare R2 dan dibuka pengunjung langsung dari domain foto.</p>
        <dl class="mt-3 grid gap-x-4 gap-y-1 text-sm sm:grid-cols-[max-content_1fr]">
            <dt class="font-semibold text-gray-900">Bucket</dt>
            <dd class="break-all text-gray-700"><?= esc($r2['bucket']) ?></dd>
            <dt class="font-semibold text-gray-900">Domain foto</dt>
            <dd class="break-all text-gray-700">https://<?= esc($r2['domain']) ?></dd>
            <dt class="font-semibold text-gray-900">Folder</dt>
            <dd class="break-all text-gray-700"><?= esc($r2['folder']) ?>/galeri/</dd>
        </dl>
        <?php if (! $adaKunciR2) : ?>
            <?= komponen('peringatan', ['jenis' => 'peringatan', 'kelas' => 'mt-3', 'isi' => 'Kunci akses di Pengaturan > Cadangan sudah dihapus, jadi foto baru disimpan di server web. Atur lagi Salinan ke Cloudflare R2 di Pengaturan > Cadangan.']) ?>
        <?php endif ?>
    <?php endif ?>

    <details class="mt-3"<?= $buka ? ' open' : '' ?> data-formulir-penyimpanan>
        <summary class="lipat min-h-11 cursor-pointer py-2 font-semibold text-primary-700"><?= $r2 === null ? 'Simpan foto di Cloudflare R2' : 'Ubah penyimpanan foto' ?></summary>

        <?php if (! $adaKunciR2) : ?>
            <?= komponen('peringatan', ['jenis' => 'info', 'kelas' => 'mt-2', 'isi' => 'Atur dulu <a class="font-semibold underline" href="' . site_url('admin/pengaturan/cadangan') . '?tab=r2' . '">Salinan ke Cloudflare R2 di Pengaturan &gt; Cadangan</a>. Foto Galeri memakai ID akun dan kunci akses yang sama.']) ?>
        <?php endif ?>

        <div class="mt-2 space-y-2 text-sm text-gray-700">
            <p>Siapkan dulu di dasbor Cloudflare, bagian <strong>R2</strong>:</p>
            <ol class="list-decimal space-y-1 ps-5">
                <li>Bucket baru khusus foto, terpisah dari bucket cadangan.</li>
                <li>Di bucket itu, <strong>Settings &gt; Custom Domains &gt; Connect Domain</strong>, misalnya <strong>foto.<?= esc(parse_url((string) config('App')->baseURL, PHP_URL_HOST) ?: 'mac2026.web.id') ?></strong>, sampai statusnya Active.</li>
                <li>Ubah token di <strong>Manage API tokens</strong> yang dipakai Pengaturan &gt; Cadangan supaya izin <strong>Object Read &amp; Write</strong> juga berlaku untuk bucket foto.</li>
            </ol>
        </div>

        <form action="<?= site_url('admin/pengaturan/galeri/penyimpanan') ?>" method="post" novalidate class="mt-4 space-y-4" autocomplete="off">
            <?= csrf_field() ?>

            <div>
                <label for="galeri-bucket" class="<?= $label ?>">Nama bucket foto</label>
                <input type="text" id="galeri-bucket" name="bucket" value="<?= esc($isian['bucket'] ?? '') ?>" maxlength="63" required spellcheck="false"
                    class="<?= kelas_isian(isset($galat['bucket']), 'sm:max-w-md') ?>"<?= isset($galat['bucket']) ? ' aria-invalid="true"' : '' ?> aria-describedby="<?= $uraian('bucket') ?>">
                <?= $pesan('bucket') ?>
                <p id="galeri-bucket-petunjuk" class="<?= $petunjuk ?>">Persis seperti di daftar bucket.</p>
            </div>

            <div>
                <label for="galeri-domain" class="<?= $label ?>">Domain foto</label>
                <input type="text" id="galeri-domain" name="domain" value="<?= esc($isian['domain'] ?? '') ?>" maxlength="253" required spellcheck="false" inputmode="url"
                    class="<?= kelas_isian(isset($galat['domain']), 'sm:max-w-md') ?>"<?= isset($galat['domain']) ? ' aria-invalid="true"' : '' ?> aria-describedby="<?= $uraian('domain') ?>">
                <?= $pesan('domain') ?>
                <p id="galeri-domain-petunjuk" class="<?= $petunjuk ?>">Domain publik yang dihubungkan ke bucket, tanpa https://.</p>
            </div>

            <div>
                <label for="galeri-folder" class="<?= $label ?>">Folder di bucket</label>
                <input type="text" id="galeri-folder" name="folder" value="<?= esc($isian['folder'] ?? '') ?>" maxlength="63" spellcheck="false"
                    class="<?= kelas_isian(isset($galat['folder']), 'sm:max-w-md') ?>"<?= isset($galat['folder']) ? ' aria-invalid="true"' : '' ?> aria-describedby="<?= $uraian('folder') ?>">
                <?= $pesan('folder') ?>
                <p id="galeri-folder-petunjuk" class="<?= $petunjuk ?>">Bawaannya nama alamat web ini (<?= esc(SalinanR2::folderBawaan()) ?>), jadi staging dan produksi bisa memakai bucket yang sama tanpa tercampur.</p>
            </div>

            <p class="text-sm text-gray-600">Sebelum disimpan, web menulis berkas <?= esc(PenyimpananGaleri::BERKAS_UJI) ?> ke folder itu, lalu membacanya lagi lewat domain foto. Foto yang sudah ada di server web tetap di sana.</p>
            <?= komponen('tombol', ['label' => 'Periksa dan simpan', 'tipe' => 'submit', 'ikon' => 'save', 'nonaktif' => ! $adaKunciR2, 'atribut' => ['id' => 'simpan-penyimpanan']]) ?>
        </form>
    </details>

    <?php if ($r2 !== null) : ?>
        <form action="<?= site_url('admin/pengaturan/galeri/penyimpanan/hapus') ?>" method="post" class="mt-2"
            data-konfirmasi="Foto baru akan disimpan di server web. Foto yang sudah ada di Cloudflare R2 tidak dihapus, tetapi tidak tampil sampai bucket diatur lagi."
            data-konfirmasi-judul="Berhenti memakai R2?"
            data-konfirmasi-tombol="Berhenti memakai R2">
            <?= csrf_field() ?>
            <?= komponen('tombol', ['label' => 'Berhenti memakai R2', 'tipe' => 'submit', 'varian' => 'bahaya-garis', 'ukuran' => 'kecil', 'ikon' => 'cloud-off']) ?>
        </form>
    <?php endif ?>
</section>
