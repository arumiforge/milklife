<?php
/**
 * Pengaturan > Aturan lolos (F17-57, K406), tata letak `admin_tw`: siapa
 * yang lolos ke babak berikutnya dari babak beberapa heat (kedatangan
 * teratas tiap heat Q + waktu terbaik q), urut prioritas, satu kartu per
 * aturan dan satu kartu kosong untuk aturan baru. Data dari
 * `AturanLolosController`.
 *
 * @var CodeIgniter\View\View       $this
 * @var list<array<string, string>> $isian  aturan tersimpan atau isian yang dikembalikan
 * @var array<string, string>       $galat  `<baris>.<kotak>` => pesan
 * @var bool                        $bawaan aturan tersimpan sama dengan bawaan
 * @var bool                        $pakai  sakelar utama aturan lolos (F17-60, K409)
 */

use App\Libraries\Hasil\AturanLolos;

$kartu = kelas_kartu();
$baris = [...$isian, ['nama' => '', 'kata' => '', 'jarak_min' => '', 'jarak_max' => '', 'babak' => 'Final', 'heat_min' => '', 'heat_max' => '', 'juara' => '', 'waktu' => '']];
$angka = ['inputmode' => 'numeric', 'autocomplete' => 'off'];
// ikon-sprite: save rotate-ccw
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Aturan lolos<?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Aturan lolos<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <?= $this->include('admin/pengaturan/_navigasi') ?>

    <div class="space-y-2 text-gray-700 lg:max-w-4xl">
        <p>
            Atur siapa yang lolos ke babak berikutnya bila babak sebelumnya dibagi beberapa heat:
            beberapa kedatangan teratas tiap heat (Q), ditambah beberapa waktu terbaik dari gabungan semua heat di luar yang sudah lolos (q).
            Berlaku untuk nomor lari Heat dan lintasan.
        </p>
        <p>
            Aturan dipakai sebagai usulan centang di Susun babak berikut dan untuk tanda Q dan q di hasil. Panitia tetap bisa mengubah centangnya.
            Bila waktu sama di batas, peserta itu tidak dicentang dan panitia yang memutuskan.
        </p>
        <p>
            Aturan dibaca dari atas. Yang dipakai adalah aturan pertama yang cocok dengan nama dan jarak nomor, babak tujuan, dan banyak heat babak asal.
            Bila tidak ada yang cocok, semua yang lolos diambil dari waktu terbaik gabungan semua heat (q).
            Hilangkan centang Aktif untuk berhenti memakai satu aturan tanpa menghapusnya.
        </p>
    </div>

    <?php if (! $pakai) : ?>
        <p class="rounded-lg border border-yellow-300 bg-yellow-50 px-4 py-3 text-sm text-yellow-800 lg:max-w-4xl" role="status" data-aturan-lolos-mati>
            Aturan lolos sedang tidak dipakai. Semua yang lolos diambil dari waktu terbaik gabungan semua heat (q).
        </p>
    <?php endif ?>

    <?= view('admin/_galat_isian_tw', ['galat' => $galat], ['saveData' => false]) ?>

    <form action="<?= site_url('admin/pengaturan/aturan-lolos') ?>" method="post" novalidate class="space-y-4" data-aturan-lolos>
        <?= csrf_field() ?>

        <?php // Sakelar utama (F17-60, K409). ?>
        <section class="<?= $kartu ?>" data-sakelar-aturan-lolos>
            <input type="hidden" name="pakai" value="0">
            <div class="flex items-start gap-3">
                <input class="mt-0.5 size-4 shrink-0 rounded border-gray-300 text-primary-700 focus:ring-primary-300" type="checkbox" id="pakai-aturan" name="pakai" value="1" aria-describedby="pakai-aturan-bantuan"<?= $pakai ? ' checked' : '' ?>>
                <div class="min-w-0">
                    <label class="text-sm font-semibold text-gray-900" for="pakai-aturan">Pakai aturan lolos</label>
                    <p id="pakai-aturan-bantuan" class="text-sm text-gray-600">Bila dimatikan, semua aturan di bawah tidak dipakai di Susun babak berikut, Isi ulang, Tambah babak, dan tanda Q/q. Aturannya tetap tersimpan.</p>
                </div>
            </div>
        </section>

        <?php foreach ($baris as $i => $a) : ?>
            <?php
            $baru  = $i === count($baris) - 1;
            $awal  = 'aturan-' . $i . '-';
            $g     = static fn (string $k): ?string => $galat[$i . '.' . $k] ?? null;
            $simak = $baru ? null : AturanLolos::periksa([$a])['aturan'][0] ?? null;
            $aktif = ($a['aktif'] ?? '1') !== '0';
            ?>
            <section class="<?= $kartu ?>" id="aturan-<?= $i + 1 ?>" aria-labelledby="judul-<?= $awal ?>" data-aturan-baris="<?= $baru ? 'baru' : $i + 1 ?>">
                <div class="mb-3 flex flex-wrap items-center gap-3">
                    <h2 id="judul-<?= $awal ?>" class="me-auto text-lg font-bold text-gray-900"><?= $baru ? 'Aturan baru' : 'Aturan ' . ($i + 1) ?></h2>
                    <?php // Aktif (F17-60, K409): aturan yang dimatikan tetap tersimpan tetapi dilewati. ?>
                    <?php if (! $aktif) : ?>
                        <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-sm font-semibold text-gray-700" data-aturan-mati>Tidak aktif</span>
                    <?php endif ?>
                    <input type="hidden" name="aturan[<?= $i ?>][aktif]" value="0">
                    <label class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-gray-900">
                        <input type="checkbox" class="size-4 rounded border-gray-300 text-primary-700 focus:ring-primary-300" name="aturan[<?= $i ?>][aktif]" value="1"<?= $aktif ? ' checked' : '' ?> data-aturan-aktif>
                        Aktif
                    </label>
                    <?php if (! $baru) : ?>
                        <label class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-red-700">
                            <input type="checkbox" class="size-4 rounded border-gray-300 text-red-700 focus:ring-red-300" name="aturan[<?= $i ?>][hapus]" value="1"<?= ($a['hapus'] ?? '') === '1' ? ' checked' : '' ?>>
                            Hapus aturan ini
                        </label>
                    <?php endif ?>
                </div>
                <?php if ($baru) : ?>
                    <p class="mb-3 text-sm text-gray-600">Isi nama aturan untuk menambahkannya. Biarkan kosong bila tidak perlu.</p>
                <?php elseif ($simak !== null && $galat === []) : ?>
                    <p class="mb-3 rounded-lg bg-gray-50 px-3 py-2 text-sm text-gray-700" data-ringkasan-aturan><?= esc(AturanLolos::teks($simak)) ?>.</p>
                <?php endif ?>
                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <?= komponen('isian', ['label' => 'Nama aturan', 'nama' => 'aturan[' . $i . '][nama]', 'id' => $awal . 'nama', 'nilai' => $a['nama'], 'galat' => $g('nama'), 'atribut' => ['maxlength' => AturanLolos::NAMA_MAKSIMAL, 'placeholder' => 'Misalnya Final lari dari 2 heat']]) ?>
                    <?= komponen('isian', ['label' => 'Kata di nama nomor', 'nama' => 'aturan[' . $i . '][kata]', 'id' => $awal . 'kata', 'nilai' => $a['kata'], 'bantuan' => 'Dipisah koma, misalnya Lari. Kosong = semua nomor lari Heat dan lintasan.', 'galat' => $g('kata')]) ?>
                    <?= komponen('pilihan', ['label' => 'Babak tujuan', 'nama' => 'aturan[' . $i . '][babak]', 'id' => $awal . 'babak', 'opsi' => AturanLolos::BABAK, 'nilai' => $a['babak'], 'bantuan' => 'Babak yang diisi peserta yang lolos.', 'galat' => $g('babak')]) ?>
                    <?= komponen('isian', ['label' => 'Prioritas', 'nama' => 'aturan[' . $i . '][posisi]', 'id' => $awal . 'posisi', 'nilai' => $a['posisi'] ?? (string) ($i + 1), 'bantuan' => 'Angka kecil dibaca lebih dulu.', 'atribut' => $angka]) ?>
                    <?= komponen('isian', ['label' => 'Jarak paling pendek (m)', 'nama' => 'aturan[' . $i . '][jarak_min]', 'id' => $awal . 'jarak_min', 'nilai' => $a['jarak_min'], 'bantuan' => 'Dari nama nomor, misalnya Lari 60 m = 60. Kosong = tanpa batas.', 'galat' => $g('jarak_min'), 'atribut' => $angka]) ?>
                    <?= komponen('isian', ['label' => 'Jarak paling jauh (m)', 'nama' => 'aturan[' . $i . '][jarak_max]', 'id' => $awal . 'jarak_max', 'nilai' => $a['jarak_max'], 'bantuan' => 'Kosong = tanpa batas. Estafet tidak punya jarak.', 'galat' => $g('jarak_max'), 'atribut' => $angka]) ?>
                    <?= komponen('isian', ['label' => 'Banyak heat paling sedikit', 'nama' => 'aturan[' . $i . '][heat_min]', 'id' => $awal . 'heat_min', 'nilai' => $a['heat_min'], 'bantuan' => 'Banyak heat babak asal. Kosong = 2.', 'galat' => $g('heat_min'), 'atribut' => $angka]) ?>
                    <?= komponen('isian', ['label' => 'Banyak heat paling banyak', 'nama' => 'aturan[' . $i . '][heat_max]', 'id' => $awal . 'heat_max', 'nilai' => $a['heat_max'], 'bantuan' => 'Kosong = berapa pun.', 'galat' => $g('heat_max'), 'atribut' => $angka]) ?>
                    <?= komponen('isian', ['label' => 'Kedatangan teratas tiap heat (Q)', 'nama' => 'aturan[' . $i . '][juara]', 'id' => $awal . 'juara', 'nilai' => $a['juara'], 'bantuan' => 'Misalnya 3 = juara 1, 2, dan 3 tiap heat lolos. Kosong atau 0 = tidak ada.', 'galat' => $g('juara'), 'atribut' => $angka]) ?>
                    <?= komponen('isian', ['label' => 'Waktu terbaik berikutnya (q)', 'nama' => 'aturan[' . $i . '][waktu]', 'id' => $awal . 'waktu', 'nilai' => $a['waktu'], 'bantuan' => 'Dari gabungan semua heat, di luar yang sudah lolos lewat kedatangan.', 'galat' => $g('waktu'), 'atribut' => $angka]) ?>
                </div>
            </section>
        <?php endforeach ?>

        <div class="flex flex-wrap gap-3">
            <?= komponen('tombol', ['label' => 'Simpan aturan', 'tipe' => 'submit', 'ikon' => 'save']) ?>
        </div>
    </form>

    <?php if (! $bawaan) : ?>
        <form action="<?= site_url('admin/pengaturan/aturan-lolos/bawaan') ?>" method="post" class="<?= $kartu ?>" data-aturan-bawaan
              data-konfirmasi="<?= esc('Semua aturan di halaman ini diganti dengan aturan bawaan panitia.', 'attr') ?>">
            <?= csrf_field() ?>
            <h2 class="text-lg font-bold text-gray-900">Aturan bawaan</h2>
            <ul class="mt-2 mb-4 list-disc space-y-1 ps-5 text-sm text-gray-700">
                <?php foreach (AturanLolos::BAWAAN as $a) : ?>
                    <li><strong><?= esc($a['nama']) ?></strong>: <?= esc(AturanLolos::teks($a)) ?>.</li>
                <?php endforeach ?>
            </ul>
            <?= komponen('tombol', ['label' => 'Pakai aturan bawaan', 'tipe' => 'submit', 'varian' => 'kedua', 'ikon' => 'rotate-ccw']) ?>
        </form>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
