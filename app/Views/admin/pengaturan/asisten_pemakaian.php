<?php
/**
 * Pengaturan > Asisten AI > Pemakaian (F14-16, K255): grafik pertanyaan per
 * hari 30 hari terakhir (ApexCharts, `aset/js/admin-asisten.js`, tombol
 * unduh PNG), pembagian mode AI dan arahan, token hari ini dan bulan ini,
 * 20 pertanyaan tersering, dan pertanyaan terbaru dengan jawabannya.
 * Riwayat disimpan 30 hari tanpa identitas; tombol hapus semua riwayat.
 *
 * @var CodeIgniter\View\View $this
 * @var list<array{tanggal: string, pesan: int, pesan_ai: int, token: int}> $perHari
 * @var array{pesan: int, pesan_ai: int} $jumlah
 * @var int $tokenHari
 * @var int $tokenBulan
 * @var array<string, mixed> $atur
 * @var list<array{pertanyaan: string, jumlah: int}> $palingSering
 * @var list<array{pertanyaan: string, jawaban: string, mode: string, tautan: list<string>, token: int, dibuat_pada: string}> $terbaru
 * @var bool $adaRiwayat
 */

use App\Libraries\Asisten\RiwayatAsisten;

// ikon-sprite: image-down

$kartu  = 'rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5';
$ribuan = static fn (int $n): string => number_format($n, 0, ',', '.');
$batas  = static fn (int $n): string => $n === 0 ? 'tanpa batas' : 'batas ' . number_format($n, 0, ',', '.');
$arahan = $jumlah['pesan'] - $jumlah['pesan_ai'];
$data   = [
    'tanggal' => array_map(static fn (array $h): string => tanggal_id($h['tanggal']), $perHari),
    'ai'      => array_column($perHari, 'pesan_ai'),
    'arahan'  => array_map(static fn (array $h): int => $h['pesan'] - $h['pesan_ai'], $perHari),
];
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Pemakaian Sobat MilkLife<?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Pemakaian Sobat MilkLife<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <?= $this->include('admin/pengaturan/_navigasi') ?>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="max-w-3xl text-gray-700">Pertanyaan pengunjung ke Sobat MilkLife, 30 hari terakhir. Pertanyaan disimpan tanpa identitas selama <?= RiwayatAsisten::SIMPAN_HARI ?> hari, lalu terhapus otomatis.</p>
        <?= komponen('tombol', ['label' => 'Kembali ke pengaturan', 'href' => site_url('admin/pengaturan/asisten'), 'varian' => 'kedua', 'ikon' => 'chevron-left']) ?>
    </div>

    <dl class="grid grid-cols-2 gap-3 lg:grid-cols-4" data-angka-asisten>
        <div class="<?= $kartu ?>">
            <dt class="text-sm text-gray-600">Pertanyaan 30 hari</dt>
            <dd class="text-2xl font-bold text-gray-900" data-angka="pesan"><?= $ribuan($jumlah['pesan']) ?></dd>
        </div>
        <div class="<?= $kartu ?>">
            <dt class="text-sm text-gray-600">Dijawab lengkap / arahan</dt>
            <dd class="text-2xl font-bold text-gray-900" data-angka="mode"><?= $ribuan($jumlah['pesan_ai']) ?> / <?= $ribuan($arahan) ?></dd>
        </div>
        <div class="<?= $kartu ?>">
            <dt class="text-sm text-gray-600">Kuota terpakai hari ini</dt>
            <dd class="text-2xl font-bold text-gray-900" data-angka="token-hari"><?= $ribuan($tokenHari) ?></dd>
            <dd class="text-xs text-gray-500"><?= esc($batas($atur['token_hari'])) ?></dd>
        </div>
        <div class="<?= $kartu ?>">
            <dt class="text-sm text-gray-600">Kuota terpakai bulan ini</dt>
            <dd class="text-2xl font-bold text-gray-900" data-angka="token-bulan"><?= $ribuan($tokenBulan) ?></dd>
            <dd class="text-xs text-gray-500"><?= esc($batas($atur['token_bulan'])) ?></dd>
        </div>
    </dl>

    <section class="<?= $kartu ?>" aria-labelledby="judul-grafik-asisten">
        <div class="mb-2 flex items-center justify-between gap-3">
            <h2 id="judul-grafik-asisten" class="text-lg font-bold text-gray-900">Pertanyaan per hari</h2>
            <button type="button" class="inline-flex size-11 shrink-0 items-center justify-center rounded-lg border border-gray-300 bg-white text-primary-700 hover:bg-gray-50 focus:outline-none focus:ring-4 focus:ring-gray-100" hidden data-unduh-grafik-asisten>
                <?= ikon('image-down', 'size-6', 'Unduh grafik sebagai gambar') ?>
            </button>
        </div>
        <div id="grafik-asisten" class="min-h-72" data-grafik-asisten></div>
        <table class="sr-only">
            <caption>Pertanyaan per hari</caption>
            <thead><tr><th scope="col">Tanggal</th><th scope="col">Lengkap</th><th scope="col">Arahan</th></tr></thead>
            <tbody>
                <?php foreach ($perHari as $i => $h) : ?>
                    <tr><td><?= esc($data['tanggal'][$i]) ?></td><td><?= $h['pesan_ai'] ?></td><td><?= $data['arahan'][$i] ?></td></tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </section>

    <div class="grid items-start gap-4 xl:grid-cols-2">
        <section class="<?= $kartu ?>" aria-labelledby="judul-tersering">
            <h2 id="judul-tersering" class="mb-3 text-lg font-bold text-gray-900">20 pertanyaan tersering</h2>
            <?php if ($palingSering === []) : ?>
                <p class="text-sm text-gray-600">Belum ada pertanyaan.</p>
            <?php else : ?>
                <ol class="space-y-1.5 text-sm" data-tersering>
                    <?php foreach ($palingSering as $p) : ?>
                        <li class="flex items-start justify-between gap-3 border-b border-gray-100 pb-1.5 last:border-0">
                            <span class="min-w-0 break-words text-gray-900"><?= esc($p['pertanyaan']) ?></span>
                            <span class="shrink-0 font-semibold text-gray-700"><?= $ribuan($p['jumlah']) ?>×</span>
                        </li>
                    <?php endforeach ?>
                </ol>
            <?php endif ?>
        </section>

        <section class="<?= $kartu ?>" aria-labelledby="judul-terbaru">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h2 id="judul-terbaru" class="text-lg font-bold text-gray-900">Pertanyaan terbaru</h2>
                <?php if ($adaRiwayat) : ?>
                    <form action="<?= site_url('admin/pengaturan/asisten/pemakaian/hapus') ?>" method="post"
                        data-konfirmasi="Semua pertanyaan dan jawaban yang tersimpan dihapus. Angka pemakaian harian tetap ada. Tindakan ini tidak bisa dibatalkan."
                        data-konfirmasi-tombol="Hapus semua riwayat" data-hapus-riwayat-asisten>
                        <?= csrf_field() ?>
                        <?= komponen('tombol', ['label' => 'Hapus semua riwayat', 'tipe' => 'submit', 'varian' => 'bahaya', 'ukuran' => 'kecil', 'ikon' => 'trash-2']) ?>
                    </form>
                <?php endif ?>
            </div>
            <?php if ($terbaru === []) : ?>
                <p class="text-sm text-gray-600">Belum ada pertanyaan.</p>
            <?php else : ?>
                <ul class="space-y-3 text-sm" data-terbaru>
                    <?php foreach ($terbaru as $t) : ?>
                        <li class="rounded-lg border border-gray-200 p-3">
                            <div class="mb-1 flex flex-wrap items-center gap-2 text-xs text-gray-500">
                                <span><?= esc(tanggal_id($t['dibuat_pada'], true)) ?></span>
                                <span class="rounded-full px-2 py-0.5 font-semibold <?= $t['mode'] === RiwayatAsisten::MODE_AI ? 'bg-primary-100 text-primary-800' : 'bg-oranye-100 text-oranye-800' ?>"><?= $t['mode'] === RiwayatAsisten::MODE_AI ? 'Lengkap' : 'Arahan' ?></span>
                                <?php if ($t['token'] > 0) : ?><span><?= $ribuan($t['token']) ?> kuota</span><?php endif ?>
                            </div>
                            <p class="break-words font-semibold text-gray-900"><?= esc($t['pertanyaan']) ?></p>
                            <p class="mt-1 whitespace-pre-line break-words text-gray-700"><?= esc($t['jawaban']) ?></p>
                        </li>
                    <?php endforeach ?>
                </ul>
            <?php endif ?>
        </section>
    </div>
</div>
<script type="application/json" id="data-asisten" data-nonce-gaya="<?= service('csp')->enabled() ? esc(service('csp')->getStyleNonce(), 'attr') : '' ?>"><?= json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/konfirmasi.js') ?>"></script>
<script src="<?= aset('vendor/apexcharts/apexcharts.min.js') ?>"></script>
<script src="<?= aset('js/admin-asisten.js') ?>"></script>
<?= $this->endSection() ?>
