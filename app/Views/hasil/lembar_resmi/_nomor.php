<?php
/**
 * Satu nomor bergaya lembar resmi di web (F15-16, K274 butir 6): judul
 * "Event 3  KU 10 Putra Lari 60 m" lalu tiap babak terbit dengan view babak
 * Buku Hasil yang sama (`hasil/buku_hasil_pdf`, F15-15), jadi susunannya
 * sama dengan PDF. Babak yang belum terbit disebut di bawah judul.
 * Penanda babak `resmi-babak-<id>` dipakai daftar isi Hasil Lengkap.
 *
 * @var array<string, mixed> $e         satu nomor `LembarResmi::terbit()`
 * @var bool|null            $garisAtas garis `====` di atas judul (nomor kedua dan seterusnya)
 * @var bool|null            $tautan    judul menaut ke halaman hasil nomor itu (Hasil Lengkap)
 */

use App\Libraries\Hasil\BukuHasil;
use App\Libraries\Hasil\LembarResmi;

$garisAtas ??= false;
$tautan ??= false;
$judul = 'Event ' . $e['no'] . "\u{00A0} " . $e['judul'];
?>
<article class="nomor-resmi" id="<?= esc($e['kunci'], 'attr') ?>" aria-labelledby="judul-<?= esc($e['kunci'], 'attr') ?>" data-nomor-resmi="<?= (int) $e['id'] ?>">
    <?php if ($garisAtas) : ?><div class="garis" aria-hidden="true"><?= LembarResmi::garis() ?></div><?php endif ?>
    <h2 class="judul-nomor" id="judul-<?= esc($e['kunci'], 'attr') ?>">
        <?php if ($tautan) : ?><a href="<?= site_url('hasil/' . (int) $e['id']) ?>"><?= esc($judul) ?></a><?php else : ?><?= esc($judul) ?><?php endif ?>
    </h2>
    <?php if ($e['belum'] !== []) : ?>
        <p class="belum-terbit" data-belum-terbit>(<?= esc(implode(', ', $e['belum']) . ' ' . BukuHasil::BELUM_TERBIT) ?>)</p>
    <?php endif ?>
    <?php foreach ($e['babak'] as $b) : ?>
        <section class="babak-resmi" id="resmi-babak-<?= (int) $b['id'] ?>" aria-label="<?= esc($b['judul'], 'attr') ?>">
            <?= view('hasil/buku_hasil_pdf', ['b' => $b, 'perBaris' => BukuHasil::TINGGI_PER_BARIS], ['saveData' => false, 'debug' => false]) ?>
        </section>
    <?php endforeach ?>
</article>
