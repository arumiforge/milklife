<?php
/**
 * Pengaturan > Hasil (F9-11, F11-02): metode klasemen juara umum, poin per
 * peringkat, dan susunan klasemen per kelompok umur (nomor klasemen per
 * kelompok umur; nomor sama = digabung; atau Tidak masuk klasemen, K402),
 * dan isi dokumen hasil (tanda CR
 * dan teks peringkat gabungan, F17-27), tata letak `admin_tw`. Data dari
 * `MetodeKlasemenController`. Saat metode Medali, isian Poin per peringkat
 * `readonly` (tetap terkirim, nilai lama tetap tersimpan) dan hidup lagi saat
 * Poin dipilih lewat `isian-bergantung.js` (F18-03, K342, K394).
 * Bilah simpan menempel dan penanda "Diubah" di judul setiap bagian
 * (`komponen('bilah_simpan')`, F18-06, K391 butir 1), seperti contoh F18-04.
 *
 * @var CodeIgniter\View\View $this
 * @var string                $metode `Klasemen::MEDALI` atau `Klasemen::POIN` (tersimpan atau yang baru dipilih)
 * @var list<string>          $poin   poin peringkat 1–8 (tersimpan atau yang baru diketik)
 * @var array<int, string>    $kelompokUmur id => nama kelompok umur, urut
 * @var array<int, string>    $nomor        id kelompok umur => nomor klasemen atau `MetodeKlasemen::LUAR` (tersimpan atau yang baru dipilih)
 * @var list<array{kunci: string, label: string, kelompok_umur_id: list<int>}> $susunan susunan tersimpan
 * @var list<string>          $namaLuar     kelompok umur yang tersimpan di luar klasemen (K402)
 * @var string                $status `Klasemen::STATUS` (F17-10, K337)
 * @var list<array<string, mixed>> $belum `HasilLomba::nomorBelumSelesai()`
 * @var array<string, string> $galat  `metode`, `poin`, `poin_<n>`, atau `klasemen_<id>` => pesan
 * @var array{tanda_rekor: bool, teks_gabungan: bool, tanda_lolos: bool} $dokumen sakelar isi dokumen hasil (F17-27, K351; Q/q F17-60, K409)
 */

use App\Libraries\Hasil\Klasemen;
use App\Libraries\Hasil\MetodeKlasemen;

$keteranganMetode = [
    Klasemen::MEDALI => 'Sesuai petunjuk teknis bagian 11: sekolah dengan juara I terbanyak menjadi juara umum. Bila sama, yang dibandingkan juara II, lalu juara III.',
    Klasemen::POIN   => 'Setiap atlet atau regu di peringkat 1 sampai ' . Klasemen::PERINGKAT_POIN . ' babak Final menyumbang poin untuk sekolahnya. Sekolah dengan poin terbanyak menjadi juara umum. Bila sama, yang dibandingkan juara I, lalu II, lalu III.',
];
$poinGalat = array_filter($galat, static fn (string $kunci): bool => str_starts_with($kunci, 'poin'), ARRAY_FILTER_USE_KEY);
$kartu = kelas_kartu();
// Poin per peringkat mati (readonly, tetap terkirim) saat metode Medali (K342,
// K394, K395 butir 3); tetap bisa diisi bila ada galat poin supaya bisa dibetulkan.
$poinMati = $metode === Klasemen::MEDALI && $poinGalat === [];
$syaratMedali = 'metode=' . Klasemen::MEDALI;
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Aturan klasemen<?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Aturan klasemen<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <?= $this->include('admin/pengaturan/_navigasi') ?>

    <p class="text-gray-700">
        Pilih cara menentukan juara umum di klasemen sekolah dan kelompok umur mana yang digabung dalam satu klasemen.
        Poin per peringkat hanya dipakai pada metode Poin; pada metode Medali klasemen tidak punya kolom poin. Perubahan langsung berlaku di klasemen panel, halaman Hasil, PDF, Excel, dan videotron.
    </p>

    <?= view('admin/_galat_isian_tw', ['galat' => $galat], ['saveData' => false]) ?>

    <form action="<?= site_url('admin/pengaturan/hasil') ?>" method="post" novalidate class="space-y-4" data-formulir-simpan>
        <?= csrf_field() ?>

        <?php // Status klasemen (F17-10, K337): sementara sampai semua nomor selesai, atau diatur admin. ?>
        <section class="<?= $kartu ?>" aria-labelledby="judul-status-klasemen" data-bagian-formulir data-status-klasemen>
            <div class="mb-1 flex flex-wrap items-center gap-x-2 gap-y-1">
                <h2 id="judul-status-klasemen" class="text-lg font-bold text-gray-900">Status klasemen</h2>
                <?= komponen('bilah_simpan', ['tanda' => true]) ?>
            </div>
            <p class="mb-4 text-sm text-gray-600">Selama klasemen sementara, halaman Hasil, Klasemen, PDF, halaman depan, dan videotron menulis "Klasemen sementara" dan belum menyebut juara umum. Peringkat sekolah tetap tampil.</p>
            <fieldset>
                <legend class="sr-only">Status klasemen</legend>
                <div class="space-y-3">
                    <?php foreach (Klasemen::STATUS as $kode => $label) : ?>
                        <div class="flex items-start gap-3">
                            <input class="mt-0.5 size-4 shrink-0 border-gray-300 text-primary-700 focus:ring-primary-300" type="radio" name="status_klasemen" id="status-klasemen-<?= $kode ?>" value="<?= $kode ?>"<?= $status === $kode ? ' checked' : '' ?>>
                            <label class="text-sm font-semibold text-gray-900" for="status-klasemen-<?= $kode ?>"><?= esc($label) ?><?= $kode === 'otomatis' ? ' (bawaan)' : '' ?></label>
                        </div>
                    <?php endforeach ?>
                </div>
            </fieldset>
            <?php if ($belum === []) : ?>
                <p class="mt-4 text-sm font-semibold text-green-800" data-nomor-belum-selesai="0">Semua nomor yang dilombakan sudah punya hasil Final terbit.</p>
            <?php else : ?>
                <details class="mt-4 text-sm text-gray-700" data-nomor-belum-selesai="<?= count($belum) ?>">
                    <summary class="lipat inline-flex min-h-11 cursor-pointer items-center font-semibold text-primary-700"><?= count($belum) ?> nomor belum selesai (belum ada Final atau belum terbit)</summary>
                    <ul class="mt-1 list-disc space-y-0.5 ps-5">
                        <?php foreach ($belum as $n) : ?>
                            <li><a class="text-primary-700 hover:underline" href="<?= site_url('admin/hasil/nomor/' . $n['id']) ?>"><?= esc($n['nama'] . ' ' . $n['kelompok_umur']) ?></a></li>
                        <?php endforeach ?>
                    </ul>
                </details>
            <?php endif ?>
        </section>

        <div class="grid gap-4 xl:grid-cols-2">
            <section class="<?= $kartu ?> min-w-0" aria-labelledby="judul-metode" data-bagian-formulir>
                <div class="mb-4 flex flex-wrap items-center gap-x-2 gap-y-1">
                    <h2 id="judul-metode" class="text-lg font-bold text-gray-900">Metode klasemen juara umum</h2>
                    <?= komponen('bilah_simpan', ['tanda' => true]) ?>
                </div>
                <fieldset<?= isset($galat['metode']) ? ' aria-describedby="metode-galat"' : '' ?>>
                    <legend class="sr-only">Metode klasemen juara umum</legend>
                    <div class="space-y-3">
                        <?php foreach (Klasemen::METODE as $kode => $label) : ?>
                            <div class="flex items-start gap-3">
                                <input class="mt-0.5 size-4 shrink-0 border-gray-300 text-primary-700 focus:ring-primary-300" type="radio" name="metode" id="metode-<?= $kode ?>" value="<?= $kode ?>"<?= isset($galat['metode']) ? ' aria-invalid="true"' : '' ?>
                                    aria-describedby="metode-<?= $kode ?>-bantuan"<?= $metode === $kode ? ' checked' : '' ?>>
                                <div class="min-w-0">
                                    <label class="text-sm font-semibold text-gray-900" for="metode-<?= $kode ?>">
                                        <?= esc($label) ?><?= $kode === Klasemen::MEDALI ? ' (bawaan)' : '' ?>
                                    </label>
                                    <p id="metode-<?= $kode ?>-bantuan" class="text-sm text-gray-600"><?= esc($keteranganMetode[$kode]) ?></p>
                                </div>
                            </div>
                        <?php endforeach ?>
                    </div>
                    <?php if (isset($galat['metode'])) : ?>
                        <p id="metode-galat" class="mt-1.5 text-sm font-medium text-red-700"><?= esc($galat['metode']) ?></p>
                    <?php endif ?>
                </fieldset>
                <p class="mt-4 text-sm text-gray-600">
                    Bila masih sama, sekolah-sekolah itu berbagi peringkat yang sama. Peringkat 1 sampai 3 di setiap klasemen menjadi juara umum I sampai III.
                </p>
            </section>

            <section class="<?= $kartu ?> min-w-0" aria-labelledby="judul-poin" data-bagian-formulir>
                <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                    <h2 id="judul-poin" class="text-lg font-bold text-gray-900">Poin per peringkat</h2>
                    <?= komponen('bilah_simpan', ['tanda' => true]) ?>
                </div>
                <p class="mb-4 mt-1 text-sm text-gray-600" id="poin-bantuan">
                    Poin yang didapat sekolah untuk setiap atlet atau regu di peringkat babak Final. Bawaan: <?= esc(implode('-', array_slice(Klasemen::POIN_BAWAAN, 0, 6))) ?>, peringkat 7 dan 8 tanpa poin.
                    Angka bulat 0–<?= MetodeKlasemen::POIN_MAKSIMAL ?>, tidak boleh naik untuk peringkat berikutnya. Peringkat sama di Final mendapat poin yang sama.
                </p>
                <?php if (isset($galat['poin'])) : ?>
                    <?= komponen('peringatan', ['jenis' => 'bahaya', 'isi' => esc($galat['poin']), 'kelas' => 'mb-3', 'atribut' => ['id' => 'poin-galat']]) ?>
                <?php endif ?>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <?php foreach ($poin as $i => $nilai) : ?>
                        <?php $id = 'poin_' . ($i + 1); ?>
                        <div class="min-w-0">
                            <label for="<?= $id ?>" class="<?= kelas_label() ?>">Peringkat <?= $i + 1 ?></label>
                            <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="3" autocomplete="off"
                                class="<?= kelas_isian(isset($galat[$id]), 'read-only:cursor-not-allowed read-only:bg-gray-100 read-only:text-gray-500') ?>" id="<?= $id ?>" name="poin[]" value="<?= esc($nilai, 'attr') ?>"<?= isset($galat[$id]) ? ' aria-invalid="true"' : '' ?>
                                aria-describedby="poin-bantuan<?= isset($galat[$id]) ? ' ' . $id . '-galat' : '' ?>" data-baca-saja-bila="<?= esc($syaratMedali, 'attr') ?>"<?= $poinMati ? ' readonly' : '' ?>>
                            <?php if (isset($galat[$id])) : ?>
                                <p id="<?= $id ?>-galat" class="mt-1.5 text-sm font-medium text-red-700"><?= esc($galat[$id]) ?></p>
                            <?php endif ?>
                        </div>
                    <?php endforeach ?>
                </div>
                <p class="mt-4 text-sm text-gray-700" data-poin-medali data-tampil-bila="<?= esc($syaratMedali, 'attr') ?>"<?= $metode === Klasemen::MEDALI ? '' : ' hidden' ?>>
                    Metode Medali tidak memakai poin. Angka di atas tetap tersimpan dan berlaku lagi bila Anda memilih Poin per peringkat.
                </p>
                <?php if ($poinGalat === [] && $metode === Klasemen::POIN) : ?>
                    <p class="mt-4 text-sm text-gray-900" data-ringkasan-poin>Berlaku sekarang: <?= esc(Klasemen::teksPoin(array_map('intval', $poin))) ?>.</p>
                <?php endif ?>
            </section>
        </div>

        <section class="<?= $kartu ?>" aria-labelledby="judul-susunan" data-bagian-formulir>
            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                <h2 id="judul-susunan" class="text-lg font-bold text-gray-900">Susunan klasemen</h2>
                <?= komponen('bilah_simpan', ['tanda' => true]) ?>
            </div>
            <p class="mb-4 mt-1 text-sm text-gray-600" id="susunan-bantuan">
                Setiap kelompok umur punya klasemen sendiri. Untuk menggabung beberapa kelompok umur dalam satu klasemen, pilih nomor klasemen yang sama,
                misalnya KU 8 dan KU 10 sama-sama Klasemen 1. Kontingen tetap dihitung per sekolah (NPSN).
                Pilih <strong class="font-semibold text-gray-900">Tidak masuk klasemen</strong> untuk kelompok umur yang tidak diperebutkan juara umumnya; juara nomornya tetap tampil di hasil dan Rekap juara.
            </p>
            <?php if ($kelompokUmur === []) : ?>
                <p class="text-sm text-gray-700" id="susunan-kosong">
                    Belum ada kelompok umur. Tambahkan dulu di <a href="<?= site_url('admin/pengaturan/kelompok-umur') ?>" class="font-semibold text-primary-700 underline">Pengaturan &gt; Kelompok umur</a>.
                </p>
            <?php else : ?>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <?php foreach ($kelompokUmur as $id => $nama) : ?>
                        <?php $kotak = 'klasemen_' . $id; ?>
                        <div class="min-w-0">
                            <label for="<?= $kotak ?>" class="<?= kelas_label() ?>"><?= esc($nama) ?></label>
                            <select class="<?= kelas_isian(isset($galat[$kotak])) ?>" id="<?= $kotak ?>" name="klasemen[<?= (int) $id ?>]"
                                aria-describedby="susunan-bantuan<?= isset($galat[$kotak]) ? ' ' . $kotak . '-galat' : '' ?>"<?= isset($galat[$kotak]) ? ' aria-invalid="true"' : '' ?>>
                                <?php for ($n = 1; $n <= count($kelompokUmur); $n++) : ?>
                                    <option value="<?= $n ?>"<?= ($nomor[$id] ?? '') === (string) $n ? ' selected' : '' ?>>Klasemen <?= $n ?></option>
                                <?php endfor ?>
                                <option value="<?= MetodeKlasemen::LUAR ?>"<?= ($nomor[$id] ?? '') === MetodeKlasemen::LUAR ? ' selected' : '' ?>>Tidak masuk klasemen</option>
                            </select>
                            <?php if (isset($galat[$kotak])) : ?>
                                <p id="<?= $kotak ?>-galat" class="mt-1.5 text-sm font-medium text-red-700"><?= esc($galat[$kotak]) ?></p>
                            <?php endif ?>
                        </div>
                    <?php endforeach ?>
                </div>
                <p class="mt-4 text-sm text-gray-900" data-ringkasan-susunan>
                    Berlaku sekarang (<?= count($susunan) ?> klasemen): <?= esc(implode('; ', array_column($susunan, 'label'))) ?>.
                    <?php if ($namaLuar !== []) : ?>
                        <span data-ringkasan-luar>Tidak masuk klasemen: <?= esc(Klasemen::gabungNama($namaLuar)) ?>.</span>
                    <?php endif ?>
                </p>
            <?php endif ?>
        </section>

        <?php // Isi dokumen hasil (F17-27, K351): web dan videotron tidak berubah. ?>
        <section class="<?= $kartu ?>" aria-labelledby="judul-dokumen-hasil" data-bagian-formulir data-dokumen-hasil>
            <input type="hidden" name="dokumen" value="1">
            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                <h2 id="judul-dokumen-hasil" class="text-lg font-bold text-gray-900">Isi dokumen hasil</h2>
                <?= komponen('bilah_simpan', ['tanda' => true]) ?>
            </div>
            <p class="mb-4 mt-1 text-sm text-gray-600">Berlaku untuk Buku Hasil, PDF dan Excel hasil nomor, PDF dan Excel Semua hasil babak, daftar heat PDF, dan Rekap UPP PDF. Halaman web dan videotron tetap menampilkannya.</p>
            <div class="space-y-3">
                <?php foreach ([
                    'tanda_rekor'   => ['Tampilkan tanda CR (rekor kejuaraan)', 'Matikan bila rekor belum diperiksa panitia.'],
                    'teks_gabungan' => ['Tampilkan teks "Peringkat gabungan semua heat"', 'Judul di atas tabel gabungan babak beberapa heat dan keterangan di daftar heat. Tabelnya tetap dicetak.'],
                    'tanda_lolos'   => ['Tampilkan tanda lolos Q dan q', 'Kolom Q/q dan kalimat aturan lolos di hasil babak, kolom Lolos di Excel, dan keterangan lolos di daftar heat.'],
                ] as $kunci => [$label, $bantuan]) : ?>
                    <div class="flex items-start gap-3">
                        <input class="mt-0.5 size-4 shrink-0 rounded border-gray-300 text-primary-700 focus:ring-primary-300" type="checkbox" id="<?= $kunci ?>" name="<?= $kunci ?>" value="1" aria-describedby="<?= $kunci ?>-bantuan"<?= $dokumen[$kunci] ? ' checked' : '' ?>>
                        <div class="min-w-0">
                            <label class="text-sm font-semibold text-gray-900" for="<?= $kunci ?>"><?= esc($label) ?></label>
                            <p id="<?= $kunci ?>-bantuan" class="text-sm text-gray-600"><?= esc($bantuan) ?></p>
                        </div>
                    </div>
                <?php endforeach ?>
            </div>
        </section>

        <div class="flex flex-wrap gap-2">
            <?= komponen('tombol', ['label' => 'Simpan pengaturan hasil', 'tipe' => 'submit', 'ikon' => 'check']) ?>
            <?= komponen('tombol', ['label' => 'Lihat klasemen', 'href' => site_url('admin/klasemen'), 'varian' => 'kedua', 'ikon' => 'trophy']) ?>
        </div>
    </form>
</div>
<?= komponen('bilah_simpan') ?>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/isian-bergantung.js') ?>"></script>
<?= $this->endSection() ?>
