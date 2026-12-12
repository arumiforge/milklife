<?php
/**
 * Susun babak berikut (F12-02, K196), tata letak Tailwind `admin_tw`.
 * Data dari `Admin\SeriController::susun()`.
 *
 * - Panitia mencentang atlet yang lolos dari babak ini. Daftar diurut menurut
 *   peringkat yang diisi juri; yang belum berperingkat di bawah. Babak yang
 *   dibagi lebih dari satu heat atau kelompok diurut prestasi terbaik semua
 *   heat (`pg`, F17-07, K336), dengan peringkat di heatnya sebagai
 *   keterangan. Sistem tidak menentukan siapa yang lolos (K197).
 * - Babak tujuan: babak sesudahnya yang belum dikunci dan belum berprestasi
 *   (termasuk Final, untuk langsung ke Final), atau babak baru berjenis
 *   tetap (K208): sesudah Penyisihan = Semi final atau Final, sesudah Semi
 *   final = Final (`SeriLintasan::babakBaruSusun()`).
 * - Banyak seri boleh dipilih; kosong = paling sedikit yang muat. Sistem
 *   membagi seri dan lintasan dari urutan centang (pola unggulan), lalu
 *   panitia bisa menggeser di halaman seri babak tujuan.
 * - Cara start babak tujuan (F15-09, K272): Heat dan lintasan dibagi pola
 *   unggulan; Start bersama urut BIB ke banyak kelompok pilihan (bawaan 1);
 *   Lapangan satu daftar urutan tampil diacak tanpa isian banyak heat.
 * - Aturan lolos (F17-57, K406): bila nomor dan banyak heat babak ini punya
 *   aturan Q kedatangan + q waktu (`AturanLolos`) untuk jenis babak tujuan,
 *   kotak Aturan lolos menyebut aturannya, tiap calon bertanda Q atau q
 *   usulan, dan centang awal mengikuti usulan bila babak tujuan belum
 *   berpeserta. Prestasi sama di batas tidak dicentang; panitia memutuskan.
 * - `aset/js/susun-babak.js`: tombol "Centang teratas", "Centang menurut
 *   aturan", tanda usulan menurut babak tujuan yang dipilih, dan hitungan
 *   yang dicentang. Tanpa skrip, kotak tetap bisa dicentang satu per satu.
 *
 * @var CodeIgniter\View\View      $this
 * @var array<string, mixed>       $babak  `SeriLintasan::babak()`
 * @var list<array<string, mixed>> $calon  `SeriLintasan::calonSusun()`
 * @var list<array{id: int, nama: string, final: bool, peserta: int, berikut: bool}> $tujuan `SeriLintasan::tujuanSusun()`
 * @var list<string>               $baru   jenis babak baru yang boleh dibuat (`HasilLomba::JENIS_BABAK`)
 * @var array<string, string>      $tanda  kunci => Q (sudah masuk babak sesudahnya)
 * @var array<string, array<string, mixed>> $usul jenis babak tujuan => `SeriLintasan::usulLolos()`
 * Istilah (F15-22, K273): nama nomor, KU, babak, Per., heat atau kelompok,
 * Lint./Urut, dan Final memakai label web Pengaturan > Istilah.
 *
 * @var array<string, string>      $galat  kotak => pesan
 * @var array<string, mixed>       $isian  isian yang dikembalikan saat ada galat
 */

use App\Libraries\Hasil\AturanLolos;
use App\Libraries\Hasil\CaraStart;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\Peringkat;
use App\Libraries\Hasil\PembagiSeri;
use App\Libraries\Istilah;

// ikon-sprite: list-ordered shuffle arrow-left check
$nomor     = $babak['nomor'];
$aturan    = $babak['aturan'];
$lintasan  = $aturan['lintasan'];
$cara      = $aturan['cara_start'];
$kolom     = $babak['kolom'];
// Calon urut prestasi terbaik semua heat (F17-07, K336): baris berkunci `pg`.
$gabunganCalon = $calon !== [] && array_key_exists('pg', $calon[0]);
$beregu    = $nomor['jenis'] === 'beregu';
$adaIsian  = $isian !== [];
$pilihan   = $adaIsian
    ? ((string) ($isian['tujuan'] ?? '') === 'baru' ? 'baru:' . ($isian['nama_baru'] ?? '') : (string) ($isian['tujuan'] ?? ''))
    : (isset($tujuan[0]) ? (string) $tujuan[0]['id'] : (isset($baru[0]) ? 'baru:' . $baru[0] : ''));
// Jenis babak tujuan tiap pilihan untuk aturan lolos (K406).
$jenisTujuan = [];

foreach ($tujuan as $t) {
    $jenisTujuan[(string) $t['id']] = $t['final'] ? 'Final' : HasilLomba::jenisBabak($t['nama']);
}

foreach ($baru as $j) {
    $jenisTujuan['baru:' . $j] = $j;
}

$jenisPilihan = $jenisTujuan[$pilihan] ?? '';
$usulPilihan  = $usul[$jenisPilihan] ?? null;
// Centang awal: isian yang dikembalikan, yang sudah masuk babak sesudahnya, atau usulan aturan lolos.
$dicentang = array_flip($adaIsian ? (array) ($isian['kunci'] ?? []) : ($tanda === [] && $usulPilihan !== null ? [...$usulPilihan['Q'], ...$usulPilihan['q']] : array_keys($tanda)));
$tandaUsul = [];

foreach ($usul as $j => $u) {
    foreach (['Q', 'q'] as $kode) {
        foreach ($u[$kode] as $k) {
            $tandaUsul[$k][$j] = $kode;
        }
    }

    foreach ($u['sama'] as $k) {
        $tandaUsul[$k][$j] = 'sama';
    }
}
$pesan = static fn (string $kotak): string => isset($galat[$kotak]) ? '<p id="' . $kotak . '-galat" class="mt-1.5 text-sm font-medium text-red-700">' . esc($galat[$kotak]) . '</p>' : '';
$tempat = $lintasan ? $aturan['tempat'] . ' lintasan per heat' : 'satu kelompok';
// Nama nomor, KU, dan babak dengan label web Istilah (F15-22).
$label     = Istilah::nomor($nomor);
$namaBabak = Istilah::babak($babak['nama']);
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Susun babak berikut <?= esc($namaBabak) ?> <?= esc($label['nama']) ?> <?= esc($label['kelompok_umur']) ?><?= $this->endSection() ?>

<?= $this->section('jejak') ?><?= view('admin/_jejak_tw', ['jejak' => [
    ['label' => 'Heat dan lintasan', 'alamat' => 'admin/seri'],
    ['label' => $label['nama'] . ' ' . $label['kelompok_umur'], 'alamat' => 'admin/seri/nomor/' . $nomor['id']],
    ['label' => $namaBabak, 'alamat' => 'admin/seri/babak/' . $babak['id']],
    ['label' => 'Susun babak berikut'],
]], ['saveData' => false]) ?><?= $this->endSection() ?>

<?= $this->section('isi') ?>
<form action="<?= site_url('admin/seri/babak/' . $babak['id'] . '/susun') ?>" method="post" class="space-y-4 p-4 sm:px-6 sm:py-4" novalidate data-susun-babak
    data-konfirmasi="Peserta babak tujuan diganti dengan atlet yang dicentang, lalu dibagi ke heat dan lintasan. Atlet yang tidak dicentang dikeluarkan dari babak tujuan." data-konfirmasi-judul="Susun babak berikut?" data-konfirmasi-tombol="Susun dan bagi heat" data-konfirmasi-jenis="utama">
    <?= csrf_field() ?>

    <?php if ($nomor['terbit_pada'] !== null) : ?>
        <?php // Hasil nomor sudah terbit: babak tujuan langsung tampil untuk umum (temuan alur F13-05). ?>
        <div data-peringatan-terbit>
            <?= komponen('peringatan', ['jenis' => 'peringatan', 'judul' => 'Hasil nomor ini sudah terbit', 'isi' => esc('Babak tujuan dan pesertanya langsung tampil untuk umum, juga hasilnya saat diisi. Bila belum ingin tampil, tekan Tarik kembali di halaman nomor di Hasil lomba dulu, lalu terbitkan lagi setelah hasil babak tujuan lengkap.')]) ?>
        </div>
    <?php endif ?>

    <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-susun">
        <h2 id="judul-susun" class="text-lg font-bold break-words text-gray-900">Susun babak berikut dari <?= esc(JadwalPertandingan::awalanAcara($babak['nomor_acara'])) ?><?= esc($namaBabak) ?></h2>
        <p class="mt-1 text-sm text-gray-700">
            <?php if ($gabunganCalon) : ?>
                Centang <?= $beregu ? 'regu' : 'atlet' ?> yang lolos menurut keputusan panitia. Daftar urut <?= $babak['nomor']['jenis_hasil'] === 'waktu' ? 'waktu tercepat' : 'prestasi terbaik' ?> dari semua <?= esc(mb_strtolower(CaraStart::label((string) $kolom['seri']))) ?>, bukan peringkat di <?= esc(mb_strtolower(CaraStart::label((string) $kolom['seri']))) ?> masing-masing; yang belum berprestasi di bawah.
                <a href="<?= site_url('admin/hasil/babak/' . $babak['id'] . '/semua') ?>" class="font-semibold text-primary-700 underline">Lihat dan unduh semua hasil</a>.
            <?php else : ?>
                Centang <?= $beregu ? 'regu' : 'atlet' ?> yang lolos menurut keputusan panitia. Daftar urut peringkat isian juri; yang belum berperingkat di bawah.
            <?php endif ?>
            Yang dicentang dibagi ke heat dan lintasan menurut urutan ini, dan masih bisa digeser sebelum dikunci.
        </p>
    </section>

    <fieldset class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-describedby="<?= isset($galat['tujuan']) ? 'tujuan-galat' : '' ?>">
        <legend class="float-left w-full text-lg font-bold text-gray-900">Babak tujuan</legend>
        <div class="clear-left space-y-2 pt-3">
            <?php foreach ($tujuan as $t) : ?>
                <label class="flex min-h-11 items-center gap-3 rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 has-checked:border-gray-900 has-checked:bg-gray-50">
                    <input type="radio" name="tujuan" value="<?= $t['id'] ?>" data-jenis-tujuan="<?= esc($jenisTujuan[(string) $t['id']], 'attr') ?>" class="size-5 shrink-0 border-gray-300 text-primary-700 focus:ring-primary-300"<?= $pilihan === (string) $t['id'] ? ' checked' : '' ?>>
                    <span class="min-w-0">
                        <span class="font-semibold break-words"><?= esc(Istilah::babak($t['nama'])) ?></span>
                        <?php if ($t['final']) : ?> <?= komponen('lencana', ['label' => $t['berikut'] ? Istilah::web('final') : 'Langsung ' . Istilah::web('final'), 'warna' => 'abu']) ?><?php endif ?>
                        <span class="block text-gray-600"><?= $t['peserta'] > 0 ? 'Sekarang ' . $t['peserta'] . ' peserta; akan diganti dengan yang dicentang.' : 'Belum ada peserta.' ?></span>
                    </span>
                </label>
            <?php endforeach ?>
            <?php // Babak baru hanya berjenis tetap (K208). ?>
            <?php foreach ($baru as $jenis) : ?>
                <label class="flex min-h-11 items-center gap-3 rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 has-checked:border-gray-900 has-checked:bg-gray-50">
                    <input type="radio" name="tujuan" value="baru:<?= esc($jenis, 'attr') ?>" data-jenis-tujuan="<?= esc($jenis, 'attr') ?>" class="size-5 shrink-0 border-gray-300 text-primary-700 focus:ring-primary-300"<?= $pilihan === 'baru:' . $jenis ? ' checked' : '' ?>>
                    <span class="min-w-0">
                        <span class="font-semibold"><?= esc(Istilah::babak($jenis)) ?></span> <?= komponen('lencana', ['label' => 'Babak baru', 'warna' => 'abu']) ?>
                        <span class="block text-gray-600">Dibuat saat disimpan.</span>
                    </span>
                </label>
            <?php endforeach ?>
            <?php if ($tujuan === [] && $baru === []) : ?>
                <p class="text-sm text-gray-700">Tidak ada babak sesudah babak ini yang bisa diisi. Babak yang sudah dikunci atau sudah berisi hasil tidak bisa dipilih.</p>
            <?php endif ?>
            <?= $pesan('nama_baru') ?>
        </div>
        <?= $pesan('tujuan') ?>
    </fieldset>

    <section class="rounded-2xl border border-gray-200 bg-white shadow-lembut" aria-labelledby="judul-calon-lolos">
        <header class="space-y-3 border-b border-gray-200 p-4 sm:p-5">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 id="judul-calon-lolos" class="text-lg font-bold text-gray-900"><?= $beregu ? 'Regu' : 'Atlet' ?> yang lolos</h2>
                <p class="text-sm font-semibold text-gray-700" aria-live="polite" data-jumlah-centang><?= count(array_intersect_key($dicentang, array_flip(array_column($calon, 'kunci')))) ?> dicentang</p>
            </div>
            <div class="hidden flex-wrap items-end gap-2" data-alat-centang>
                <div>
                    <label for="centang-teratas" class="mb-1 block text-xs font-semibold text-gray-700">Centang teratas</label>
                    <input type="number" id="centang-teratas" min="1" max="<?= max(1, count($calon)) ?>" inputmode="numeric" value="<?= min(16, count($calon)) ?>" class="block min-h-11 w-20 rounded-lg border border-gray-300 p-2 text-center text-base sm:text-sm focus:border-primary-600 focus:ring-4 focus:ring-primary-100">
                </div>
                <?= komponen('tombol', ['label' => 'Centang', 'tipe' => 'button', 'varian' => 'kedua', 'ikon' => 'check', 'atribut' => ['data-tombol-teratas' => '1']]) ?>
                <?= komponen('tombol', ['label' => 'Kosongkan centang', 'tipe' => 'button', 'varian' => 'hantu', 'atribut' => ['data-tombol-kosongkan' => '1']]) ?>
            </div>
            <?php foreach ($usul as $j => $u) : ?>
                <?php
                $namaSama = [];

                foreach ($calon as $c) {
                    if (in_array($c['kunci'], $u['sama'], true)) {
                        $namaSama[] = trim((($c['nomor_dada'] ?? '') !== '' ? $c['nomor_dada'] . ' ' : '') . $c['nama']);
                    }
                }
                ?>
                <div class="<?= $j === $jenisPilihan ? '' : 'hidden ' ?>space-y-2 rounded-lg border border-primary-100 bg-primary-50 p-3 text-sm text-gray-800" data-usul-lolos="<?= esc($j, 'attr') ?>" data-kunci-usul="<?= esc(implode(' ', [...$u['Q'], ...$u['q']]), 'attr') ?>">
                    <p>
                        <strong>Aturan lolos ke <?= esc(Istilah::babak($j)) ?>:</strong> <?= esc(AturanLolos::teksLolos($u['aturan'])) ?>.
                        Usulan: <?= count($u['Q']) ?> Q + <?= count($u['q']) ?> q = <?= count($u['Q']) + count($u['q']) ?> <?= $beregu ? 'regu' : 'atlet' ?>.
                        <a href="<?= site_url('admin/pengaturan/aturan-lolos') ?>" class="font-semibold text-primary-700 underline">Ubah aturan lolos</a>
                    </p>
                    <?php if ($namaSama !== []) : ?>
                        <p class="font-semibold text-yellow-800" data-usul-sama>Prestasi sama di batas, belum dicentang: <?= esc(implode(', ', $namaSama)) ?>. Tentukan siapa yang lolos, lalu centang sendiri.</p>
                    <?php endif ?>
                    <?php if ($u['belum'] > 0) : ?>
                        <p class="font-semibold text-yellow-800" data-usul-belum><?= $u['belum'] ?> <?= $beregu ? 'regu' : 'atlet' ?> belum punya hasil. Usulan bisa berubah setelah hasilnya diisi.</p>
                    <?php endif ?>
                    <div class="hidden" data-alat-usul><?= komponen('tombol', ['label' => 'Centang menurut aturan', 'tipe' => 'button', 'varian' => 'kedua', 'ikon' => 'check', 'atribut' => ['data-tombol-usul' => $j]]) ?></div>
                </div>
            <?php endforeach ?>
            <?= $pesan('kunci') ?>
        </header>
        <?php if ($calon === []) : ?>
            <div class="p-4 sm:p-5"><?= komponen('kosong', ['padat' => true, 'gambar' => ['gambar/admin/kosong-admin.webp', 'gambar/keadaan/kosong-data.webp'], 'ikon' => 'list-ordered', 'judul' => 'Belum ada peserta', 'teks' => 'Babak ini belum punya peserta.']) ?></div>
        <?php else : ?>
            <ol class="divide-y divide-gray-100" data-daftar-calon>
                <?php foreach ($calon as $c) : ?>
                    <?php $idKotak = 'lolos-' . substr(md5($c['kunci']), 0, 10); ?>
                    <li>
                        <label for="<?= $idKotak ?>" class="flex min-h-11 cursor-pointer items-center gap-3 px-4 py-2.5 has-checked:bg-gray-50 sm:px-5" data-calon-lolos="<?= esc($c['kunci'], 'attr') ?>">
                            <input type="checkbox" name="lolos[]" id="<?= $idKotak ?>" value="<?= esc($c['kunci'], 'attr') ?>" class="size-5 shrink-0 rounded border-gray-300 text-primary-700 focus:ring-primary-300"<?= isset($dicentang[$c['kunci']]) ? ' checked' : '' ?>>
                            <span class="flex w-10 shrink-0 flex-col items-center text-gray-900">
                                <span class="text-xs font-semibold text-gray-600"><?= esc(Istilah::atau('peringkat', 'Per.')) ?></span>
                                <span class="text-lg font-extrabold tabular-nums"><?= ($gabunganCalon ? $c['pg'] : $c['peringkat']) ?? '–' ?></span>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block font-semibold break-words text-gray-900"><?php if (! $beregu && ($c['nomor_dada'] ?? '') !== '') : ?><span class="text-gray-600"><?= esc((string) $c['nomor_dada']) ?></span> · <?php endif ?><?= esc($c['nama']) ?></span>
                                <span class="block text-sm break-words text-gray-600"><?= esc(implode(' · ', array_filter([
                                    $beregu ? '' : $c['sekolah'],
                                    $c['seri'] === null || $kolom['seri'] === null ? '' : CaraStart::label($kolom['seri']) . ' ' . $c['seri'],
                                    $c['lintasan'] === null ? '' : CaraStart::singkat($lintasan ? 'Lintasan' : 'Urutan') . ' ' . $c['lintasan'],
                                    $c['urutan_tiba'] === null ? '' : 'Tiba ' . $c['urutan_tiba'],
                                    ! $gabunganCalon || $c['pl_heat'] === null ? '' : Istilah::atau('peringkat', 'Per.') . ' ' . mb_strtolower(CaraStart::label((string) $kolom['seri'])) . ' ' . $c['pl_heat'],
                                ]))) ?></span>
                            </span>
                            <?php foreach ($tandaUsul[$c['kunci']] ?? [] as $j => $kode) : ?>
                                <span class="<?= $j === $jenisPilihan ? '' : 'hidden ' ?>shrink-0" data-tanda-usul="<?= esc($j, 'attr') ?>"><?= $kode === 'sama'
                                    ? komponen('lencana', ['label' => 'Prestasi sama', 'warna' => 'kuning'])
                                    : komponen('lencana', ['label' => Istilah::kode($kode), 'warna' => 'hijau']) ?></span>
                            <?php endforeach ?>
                            <span class="shrink-0 text-end text-sm font-semibold text-gray-800">
                                <?= esc($c['prestasi_teks']) ?>
                                <?php if ($c['keterangan'] !== null) : ?><span class="block text-xs font-normal text-gray-600"><?= esc(Peringkat::teks($c['keterangan'], $c['pasal'])) ?></span><?php endif ?>
                            </span>
                        </label>
                    </li>
                <?php endforeach ?>
            </ol>
        <?php endif ?>
    </section>

    <?php if ($cara === null) : ?>
        <?= komponen('peringatan', ['jenis' => 'peringatan', 'judul' => 'Cara start belum diatur', 'isi' => 'Babak berikut belum bisa disusun. Atur cara start nomor ini di <a class="font-semibold underline" href="' . site_url('admin/pengaturan/nomor-lomba/' . $nomor['id'] . '/ubah') . '#bagian-cara-start">Pengaturan &gt; Nomor lomba</a> dulu.']) ?>
    <?php elseif ($cara !== CaraStart::LAPANGAN) : ?>
    <?php $sebutanSeri = mb_strtolower(CaraStart::label($cara === CaraStart::BERSAMA ? 'Kelompok' : 'Heat')); ?>
    <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-banyak-seri">
        <h2 id="judul-banyak-seri" class="text-lg font-bold text-gray-900">Banyak <?= $sebutanSeri ?></h2>
        <div class="mt-3 max-w-xs">
            <?= komponen('isian', ['label' => 'Banyak ' . $sebutanSeri . ' di babak tujuan', 'nama' => 'jumlah_seri', 'tipe' => 'number', 'nilai' => (string) ($isian['jumlah_seri'] ?? ''), 'galat' => $galat['jumlah_seri'] ?? null,
                'bantuan' => $cara === CaraStart::BERSAMA
                    ? 'Bila kosong, semua start bersama dalam satu kelompok, urut BIB.'
                    : 'Bila kosong, dipakai paling sedikit yang muat (' . $tempat . '). Contoh: 16 atlet dengan 8 lintasan menjadi 2 heat. Final biasanya 1 heat.',
                'atribut' => ['min' => 1, 'max' => PembagiSeri::SERI_MAKSIMAL, 'inputmode' => 'numeric']]) ?>
        </div>
    </section>
    <?php endif ?>

    <div class="sticky bottom-16 flex flex-wrap gap-2 rounded-2xl border border-gray-200 bg-white/95 p-4 backdrop-blur lg:bottom-0">
        <?= komponen('tombol', ['label' => 'Susun dan bagi heat', 'tipe' => 'submit', 'ikon' => 'shuffle', 'nonaktif' => $calon === []]) ?>
        <?php // Di ponsel jalan kembali lewat jejak di atas, supaya bilah tombol tetap pendek. ?>
        <div class="hidden sm:block"><?= komponen('tombol', ['label' => 'Kembali ke heat ' . $namaBabak, 'href' => site_url('admin/seri/babak/' . $babak['id']), 'varian' => 'hantu', 'ikon' => 'arrow-left']) ?></div>
    </div>
</form>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/konfirmasi.js') ?>"></script>
<script src="<?= aset('js/susun-babak.js') ?>"></script>
<?= $this->endSection() ?>
