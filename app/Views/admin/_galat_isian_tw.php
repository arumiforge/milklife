<?php
/**
 * Ringkasan isian yang salah untuk halaman admin bertampilan baru (`admin_tw`,
 * Tahap 9). Diletakkan tepat di atas
 * formulir yang ditampilkan ulang (status 200, tanpa pengalihan). Pesan per
 * kotak ditulis komponen `isian`/`pilihan` (`galat`) atau halaman sendiri
 * dengan `aria-invalid="true"` dan `aria-describedby="<id>-galat"`.
 *
 *     <?= view('admin/_galat_isian_tw', ['galat' => $galat ?? []], ['saveData' => false]) ?>
 *
 * Data yang diterima:
 * - `galat` (array<string, string>): nama kotak => pesan. Kosong = tidak tampil.
 *   Bila kunci sama dengan `id` kotak isian, butir menjadi tautan ke kotak itu.
 * - `judul` (string, pilihan): kalimat pembuka.
 */

$galat = isset($galat) && is_array($galat) ? array_filter($galat, static fn ($pesan): bool => is_string($pesan) && trim($pesan) !== '') : [];

if ($galat === []) {
    return;
}

$judul = isset($judul) && is_string($judul) && trim($judul) !== ''
    ? trim($judul)
    : (count($galat) === 1 ? 'Ada 1 isian yang perlu diperbaiki:' : 'Ada ' . count($galat) . ' isian yang perlu diperbaiki:');
?>
<?php ob_start() ?>
<ul class="list-disc space-y-0.5 ps-5">
    <?php foreach ($galat as $kotak => $pesan) : ?>
        <?php $idKotak = preg_match('/^[A-Za-z][\w\-]*$/', (string) $kotak) === 1 ? (string) $kotak : ''; ?>
        <li>
            <?php if ($idKotak !== '') : ?>
                <a class="underline hover:no-underline" href="#<?= esc($idKotak, 'attr') ?>"><?= esc(trim($pesan)) ?></a>
            <?php else : ?>
                <?= esc(trim($pesan)) ?>
            <?php endif ?>
        </li>
    <?php endforeach; ?>
</ul>
<?= komponen('peringatan', ['jenis' => 'bahaya', 'judul' => $judul, 'isi' => ob_get_clean(), 'atribut' => ['tabindex' => '-1', 'id' => 'galat-isian', 'data-galat-isian' => true]]) ?>
