<?php
/**
 * Halaman jadwal satu hari di Buku Acara dan jadwal cetak (F15-18, K283):
 * per sesi kolom Mulai, Acara, Nomor lomba, Babak, dan Hal. (buku saja). UPP
 * baris tebal bergaris (Acara "UPP", Nomor lomba daftar nomornya, Hal.
 * kosong); ISHOMA satu baris pemisah rata tengah. Di bawah tabel ringkasan
 * "UPACARA PENGHORMATAN PEMENANG (UPP)" hari itu; "Waktu dalam WIB." baris
 * terakhir tabel supaya tidak terpisah dari tabelnya. Baris sesi tidak
 * tertinggal sendiri di bawah halaman (`_gaya.php`). Sebutan UPP dan ISHOMA
 * dari Istilah (label laporan, K321).
 *
 * @var array<string, mixed>    $hari     satu hari `BukuAcara::data()['hari']`
 * @var array<string, int>|null $hal      kunci acara => halaman; null = tanpa kolom Hal.
 * @var string                  $upp      singkatan UPP di kolom Acara
 * @var string                  $ishoma   "ISHOMA — Istirahat, Sholat, dan Makan"
 * @var string                  $judulUpp judul ringkasan UPP
 */

$kolomHal = $hal !== null;
$lebar    = $kolomHal ? 5 : 4;
$jam      = static fn (?string $j): string => $j === null ? '–' : jam_id($j);
?>
<table class="data" data-jadwal-buku="<?= esc($hari['tanggal'], 'attr') ?>">
    <thead>
        <tr>
            <th width="15mm">Mulai</th>
            <th width="15mm" class="tengah">Acara</th>
            <th>Nomor lomba</th>
            <th width="<?= $kolomHal ? 34 : 44 ?>mm">Babak</th>
            <?php if ($kolomHal) : ?><th width="12mm" class="kanan">Hal.</th><?php endif ?>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($hari['grup'] as $g) : ?>
            <?php if ($g['judul'] !== '') : ?>
                <tr class="sesi"><td colspan="<?= $lebar ?>"><?= esc($g['judul']) ?></td></tr>
            <?php endif ?>
            <?php foreach ($g['baris'] as $r) : ?>
                <?php if ($r['jenis'] === 'upp') : ?>
                    <tr class="upp" data-baris-upp>
                        <td><?= esc($jam($r['jam'])) ?></td>
                        <td class="tengah"><?= esc($upp) ?></td>
                        <td colspan="2"><?= esc($r['isi']) ?></td>
                        <?php if ($kolomHal) : ?><td></td><?php endif ?>
                    </tr>
                <?php elseif ($r['jenis'] === 'ishoma') : ?>
                    <tr class="ishoma" data-baris-ishoma>
                        <td colspan="<?= $lebar ?>"><?= esc(($r['jam'] === null ? '' : $jam($r['jam']) . '  ') . $ishoma) ?></td>
                    </tr>
                <?php else : ?>
                    <tr data-baris-acara="<?= esc($r['kunci'], 'attr') ?>">
                        <td><?= esc($jam($r['jam'])) ?></td>
                        <td class="tengah"><?= $r['kode'] === null ? '–' : (int) $r['kode'] ?></td>
                        <td><?= esc($r['nomor']) ?></td>
                        <td><?= esc($r['babak']) ?></td>
                        <?php if ($kolomHal) : ?><td class="kanan" data-hal><?= isset($hal[$r['kunci']]) ? (int) $hal[$r['kunci']] : '' ?></td><?php endif ?>
                    </tr>
                <?php endif ?>
            <?php endforeach ?>
        <?php endforeach ?>
        <?php if ($hari['grup'] === []) : ?>
            <tr><td colspan="<?= $lebar ?>">Belum ada acara di hari ini.</td></tr>
        <?php endif ?>
        <?php // Baris catatan ikut baris terakhir, tidak sendirian di halaman berikutnya. ?>
        <tr class="catatan" data-catatan-wib><td colspan="<?= $lebar ?>">Waktu dalam WIB.</td></tr>
    </tbody>
</table>

<?php if ($hari['upp'] !== []) : ?>
    <div class="upp-ringkas" data-ringkasan-upp>
        <h3><?= esc($judulUpp) ?></h3>
        <table width="100%" style="border-collapse: collapse;">
            <?php foreach ($hari['upp'] as $u) : ?>
                <tr>
                    <td width="22mm" class="tebal"><?= esc($u['jam'] === null ? '–' : $jam($u['jam']) . ' WIB') ?></td>
                    <td><?= esc($u['isi'] === '' ? 'Nomor menyusul.' : $u['isi']) ?></td>
                </tr>
            <?php endforeach ?>
        </table>
    </div>
<?php endif ?>
