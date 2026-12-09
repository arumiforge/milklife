<?php
/**
 * Seri dan lintasan satu nomor di panel admin (F9-08), tata letak Tailwind
 * `admin_tw`: cara start (F15-09, K272; diubah di Pengaturan > Nomor lomba),
 * aturan lintasan untuk Heat dan lintasan, unduhan daftar seri, dan bagan
 * alur babak. Data dari `Admin\SeriController::nomor()`.
 *
 * @var CodeIgniter\View\View      $this
 * @var array<string, mixed>       $nomor  `HasilLomba::nomor()`
 * @var array<string, mixed>       $aturan `SeriLintasan::aturanNomor()`
 * @var string|null                $peringatan batas peserta (F11-03)
 * @var list<array<string, mixed>> $babak  `SeriLintasan::daftarBabak()`
 * @var list<array<string, mixed>> $bagan  `SeriLintasan::bagan()` (admin)
 * @var array<string, string>      $galat  kotak => pesan
 * @var array<string, mixed>       $isian  isian yang dikembalikan saat ada galat
 */

use App\Libraries\Hasil\AturanBagi;
use App\Libraries\Hasil\CaraStart;
use App\Libraries\Hasil\PembagiSeri;

$lintasan = $aturan['lintasan'];
$cara     = $aturan['cara_start'];
$ubahCara = site_url('admin/pengaturan/nomor-lomba/' . $nomor['id'] . '/ubah') . '#bagian-cara-start';
$nilai    = static fn (string $kotak, string $asal): string => is_string($isian[$kotak] ?? null) ? $isian[$kotak] : $asal;
$adaBagi  = in_array(true, array_map(static fn (array $b): bool => $b['dibagi'] > 0, $babak), true);
// Ikon tombol dari `komponen('tombol')`; tulis juga di sini supaya masuk sprite (berkas ini tanpa `ikon()`).
// ikon-sprite: download list-ordered save trophy settings
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Heat <?= esc($nomor['nama']) ?> <?= esc($nomor['kelompok_umur']) ?><?= $this->endSection() ?>

<?= $this->section('jejak') ?><?= view('admin/_jejak_tw', ['jejak' => [['label' => 'Heat dan lintasan', 'alamat' => 'admin/seri'], ['label' => $nomor['nama'] . ' ' . $nomor['kelompok_umur']]]], ['saveData' => false]) ?><?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <?= view('admin/hasil/_status_nomor', ['nomor' => $nomor, 'peringatan' => $peringatan], ['saveData' => false]) ?>

    <?php // Cara start (F15-09, K272). ?>
    <section id="cara-start" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-cara-start">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <h2 id="judul-cara-start" class="text-lg font-bold text-gray-900">Cara start: <span data-cara-start="<?= esc($cara ?? '', 'attr') ?>"><?= $cara === null ? 'belum diatur' : esc(CaraStart::LABEL[$cara]) ?></span></h2>
                <p class="mt-1 text-sm text-gray-600">
                    <?= $cara === null ? 'Nomor ini belum bisa dibagi. Pilih Heat dan lintasan, Start bersama, atau Lapangan di Pengaturan > Nomor lomba.' : esc(CaraStart::KETERANGAN[$cara]) ?>
                </p>
            </div>
            <?= komponen('tombol', ['label' => $cara === null ? 'Atur cara start' : 'Ganti cara start', 'href' => $ubahCara, 'varian' => $cara === null ? 'utama' : 'hantu', 'ikon' => 'settings', 'ukuran' => 'kecil']) ?>
        </div>
    </section>

    <?php if ($cara === CaraStart::LINTASAN) : ?>
    <section id="aturan-seri" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-aturan-seri">
        <h2 id="judul-aturan-seri" class="text-lg font-bold text-gray-900">Aturan heat nomor ini</h2>
        <p class="mt-1 text-sm text-gray-600">
            <?php $aturanBagi = $lintasan ? AturanBagi::untukNomor($nomor) : []; ?>
            <?php if ($aturanBagi !== []) : ?>
                <?php // Aturan bagi babak dari Pengaturan (F17-25, K350). ?>
                Nomor ini memakai aturan bagi babak di babak lanjutan. Aturan pertama yang cocok dengan jenis babak dan banyak heat dipakai; bila tidak ada yang cocok, atlet terbaik mendapat lintasan menurut urutan di bawah.
            <?php elseif ($lintasan) : ?>
                Nomor lari: peserta dibagi ke heat dengan satu lintasan per orang. Di babak lanjutan, atlet dengan peringkat terbaik di babak sebelumnya mendapat lintasan menurut urutan di bawah. Kelompok lintasan dipisah titik koma, lalu diundi (diacak) di dalam tiap kelompok.
                Bawaan World Athletics untuk 8 lintasan: <strong><?= PembagiSeri::URUTAN_WA ?></strong> (empat terbaik diundi di lintasan 3–6, dua berikutnya 7–8, dua terakhir 1–2).
            <?php else : ?>
                Nomor lompat, lempar, dan poin tanpa lintasan: peserta mendapat urutan tampil yang diacak. Isi peserta per kelompok bila peserta ingin dibagi ke beberapa kelompok. Bila kosong atau 0, semua peserta masuk satu kelompok.
            <?php endif ?>
            Aturan berlaku untuk pembagian berikutnya.
        </p>
        <?php if ($aturanBagi !== []) : ?>
            <ul class="mt-2 list-disc space-y-1 ps-5 text-sm text-gray-700" data-aturan-bagi-nomor>
                <?php foreach ($aturanBagi as $a) : ?>
                    <li><strong><?= esc($a['nama']) ?></strong>: <?= esc(AturanBagi::teks($a)) ?></li>
                <?php endforeach ?>
            </ul>
            <p class="mt-2 text-sm"><a class="font-semibold text-primary-700 underline" href="<?= site_url('admin/pengaturan/aturan-bagi') ?>">Ubah aturan bagi babak</a></p>
        <?php endif ?>
        <form action="<?= site_url('admin/seri/nomor/' . $nomor['id']) ?>" method="post" class="mt-4 grid gap-4 sm:grid-cols-2 lg:max-w-3xl">
            <?= csrf_field() ?>
            <?= komponen('isian', [
                'label'   => $lintasan ? 'Lintasan per heat' : 'Peserta per kelompok',
                'nama'    => 'tempat_per_seri',
                'tipe'    => 'number',
                'nilai'   => $nilai('tempat_per_seri', $aturan['tempat_isian']),
                'galat'   => $galat['tempat_per_seri'] ?? null,
                'bantuan' => $lintasan ? 'Bila kosong, dipakai 8 lintasan.' : 'Bila kosong atau 0, semua peserta masuk satu kelompok.',
                'atribut' => ['min' => $lintasan ? 1 : 0, 'max' => $lintasan ? PembagiSeri::LINTASAN_MAKSIMAL : PembagiSeri::KELOMPOK_MAKSIMAL, 'inputmode' => 'numeric', 'placeholder' => $lintasan ? '8' : 'Satu kelompok'],
            ]) ?>
            <?php if ($lintasan) : ?>
                <?= komponen('isian', [
                    'label'   => 'Urutan lintasan atlet terbaik',
                    'nama'    => 'urutan_lintasan',
                    'nilai'   => $nilai('urutan_lintasan', $aturan['urutan_isian']),
                    'galat'   => $galat['urutan_lintasan'] ?? null,
                    'bantuan' => 'Bila kosong, dipakai ' . PembagiSeri::urutanBawaan($aturan['tempat']) . '. Yang terbaik mendapat lintasan kelompok pertama. Contoh urutan tetap tanpa diacak: 4;5;3;6;2;7;1;8.',
                    'atribut' => ['placeholder' => PembagiSeri::urutanBawaan($aturan['tempat']), 'autocomplete' => 'off', 'maxlength' => 60],
                ]) ?>
            <?php endif ?>
            <div class="sm:col-span-2">
                <?= komponen('tombol', ['label' => 'Simpan aturan heat', 'tipe' => 'submit', 'ikon' => 'save']) ?>
            </div>
        </form>
    </section>
    <?php endif ?>

    <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-unduh-nomor">
        <h2 id="judul-unduh-nomor" class="text-lg font-bold text-gray-900">Unduh daftar heat</h2>
        <?php if ($adaBagi) : ?>
            <p class="mt-1 text-sm text-gray-600">Semua babak nomor ini yang sudah dibagi, atau pilih satu babak. Babak yang belum dikunci ditandai di berkasnya.</p>
            <?php // Pilih babak dulu, lalu unduh (F17-28, K353). ?>
            <div class="mt-3 flex flex-wrap items-center gap-2" id="unduh-heat-nomor">
                <?= view('hasil/_pilih_babak_unduh', ['babak' => array_values(array_filter($babak, static fn (array $b): bool => $b['dibagi'] > 0)), 'sasaran' => 'unduh-heat-nomor', 'id' => 'babak-unduh-heat'], ['saveData' => false]) ?>
                <?= komponen('menu_unduh', ['label' => 'Unduh daftar heat', 'butir' => [
                    ['jenis' => 'pdf', 'href' => site_url('admin/seri/nomor/' . $nomor['id'] . '/pdf')],
                    ['jenis' => 'excel', 'href' => site_url('admin/seri/nomor/' . $nomor['id'] . '/excel')],
                ]]) ?>
            </div>
        <?php else : ?>
            <p class="mt-1 text-sm text-gray-600">Belum ada babak yang dibagi. Buka babak di bawah, lalu tekan Bagi otomatis.</p>
        <?php endif ?>
    </section>

    <section aria-labelledby="judul-alur-babak">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 id="judul-alur-babak" class="text-lg font-bold text-gray-900">Alur babak</h2>
            <?= komponen('tombol', ['label' => 'Atur babak di Hasil lomba', 'href' => site_url('admin/hasil/nomor/' . $nomor['id']), 'varian' => 'hantu', 'ikon' => 'trophy']) ?>
        </div>
        <?php if ($bagan === []) : ?>
            <div class="mt-3"><?= komponen('kosong', ['padat' => true, 'gambar' => ['gambar/admin/kosong-admin.webp', 'gambar/keadaan/kosong-data.webp'], 'ikon' => 'list-ordered', 'judul' => 'Belum ada babak', 'teks' => 'Tambahkan babak (misalnya Penyisihan, lalu Final berisi "Kosong") di Hasil lomba. Final terisi sendiri dari yang lolos setelah hasil Penyisihan lengkap.']) ?></div>
        <?php else : ?>
            <p class="mt-1 text-sm text-gray-600">Tekan nama babak untuk membagi, menggeser, atau mengunci daftar heat-nya.</p>
            <div class="mt-3">
                <?= view('seri/_bagan', ['bagan' => $bagan, 'jenisHasil' => (string) $nomor['jenis_hasil'], 'publik' => false, 'aktif' => null], ['saveData' => false]) ?>
            </div>
        <?php endif ?>
    </section>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/pilih-babak-unduh.js') ?>"></script>
<?= $this->endSection() ?>
