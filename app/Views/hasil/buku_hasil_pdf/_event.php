<?php
/**
 * Judul satu nomor di Buku Hasil (F15-15): "Event 3  KU 10 Putri Lari 60 m".
 *
 * @var array<string, mixed> $e satu nomor `BukuHasil::data()['event']`
 */
?>
<div class="judul-nomor" data-event="<?= esc($e['kunci'], 'attr') ?>">Event <?= $e['no'] ?>&nbsp; <?= esc($e['judul']) ?></div>
