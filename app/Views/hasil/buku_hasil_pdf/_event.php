<?php
/**
 * Judul satu nomor di Buku Hasil (F15-15): "Event 3  KU 10 Putri Lari 60 m",
 * dengan penanda halaman untuk Hal. daftar isi (`BingkaiBuku::tanda()`),
 * karena judul ditulis satu blok bersama tabel pertamanya.
 *
 * @var array<string, mixed> $e satu nomor `BukuHasil::data()['event']`
 */

use App\Libraries\HariLomba\BingkaiBuku;

?>
<div class="judul-nomor" data-event="<?= esc($e['kunci'], 'attr') ?>"><?= BingkaiBuku::tanda($e['kunci']) ?>Event <?= $e['no'] ?>&nbsp; <?= esc($e['judul']) ?></div>
