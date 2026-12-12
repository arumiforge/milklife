<?php
/**
 * Pengaturan > Aturan bagi babak (F17-25, K350), tata letak `admin_tw`:
 * aturan heat dan lintasan babak lanjutan, urut prioritas, satu kartu per
 * aturan dan satu kartu kosong untuk aturan baru. Data dari
 * `AturanBagiController`.
 *
 * @var CodeIgniter\View\View       $this
 * @var list<array<string, string>> $isian  aturan tersimpan atau isian yang dikembalikan
 * @var array<string, string>       $galat  `<baris>.<kotak>` => pesan
 * @var bool                        $bawaan aturan tersimpan sama dengan bawaan
 */

use App\Libraries\Hasil\AturanBagi;
use App\Libraries\Hasil\PembagiSeri;

$kartu = kelas_kartu();
$baris = [...$isian, ['nama' => '', 'kata' => '', 'babak' => 'lanjutan', 'heat_min' => '', 'heat_max' => '', 'heat' => 'bergiliran', 'lintasan' => 'acak', 'urutan' => '']];
// ikon-sprite: save rotate-ccw
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Aturan bagi babak<?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Aturan bagi babak<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <?= $this->include('admin/pengaturan/_navigasi') ?>

    <div class="space-y-2 text-gray-700 lg:max-w-4xl">
        <p>
            Atur cara peserta babak lanjutan (Semi final, Final, dan lainnya) dibagi ke heat dan lintasan, menurut peringkat babak sebelumnya.
            Berlaku untuk nomor Heat dan lintasan saat Bagi otomatis dan Susun babak berikut. Babak pertama tetap diacak.
        </p>
        <p>
            Aturan dibaca dari atas. Yang dipakai adalah aturan pertama yang cocok dengan nama nomor, jenis babak, dan banyak heat.
            Bila tidak ada yang cocok, atlet terbaik mendapat lintasan menurut urutan lintasan nomor itu (Heat dan lintasan &gt; nomor).
            Hilangkan centang Aktif untuk berhenti memakai satu aturan tanpa menghapusnya.
        </p>
    </div>

    <?= view('admin/_galat_isian_tw', ['galat' => $galat], ['saveData' => false]) ?>

    <form action="<?= site_url('admin/pengaturan/aturan-bagi') ?>" method="post" novalidate class="space-y-4" data-aturan-bagi>
        <?= csrf_field() ?>

        <?php foreach ($baris as $i => $a) : ?>
            <?php
            $baru  = $i === count($baris) - 1;
            $awal  = 'aturan-' . $i . '-';
            $g     = static fn (string $k): ?string => $galat[$i . '.' . $k] ?? null;
            $simak = $baru ? null : AturanBagi::periksa([$a])['aturan'][0] ?? null;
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
                    <p class="mb-3 rounded-lg bg-gray-50 px-3 py-2 text-sm text-gray-700" data-ringkasan-aturan><?= esc(AturanBagi::teks($simak)) ?>.</p>
                <?php endif ?>
                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <?= komponen('isian', ['label' => 'Nama aturan', 'nama' => 'aturan[' . $i . '][nama]', 'id' => $awal . 'nama', 'nilai' => $a['nama'], 'galat' => $g('nama'), 'atribut' => ['maxlength' => AturanBagi::NAMA_MAKSIMAL, 'placeholder' => 'Misalnya Final lari satu heat']]) ?>
                    <?= komponen('isian', ['label' => 'Kata di nama nomor', 'nama' => 'aturan[' . $i . '][kata]', 'id' => $awal . 'kata', 'nilai' => $a['kata'], 'bantuan' => 'Dipisah koma, misalnya Lari, Estafet. Kosong = semua nomor Heat dan lintasan.', 'galat' => $g('kata')]) ?>
                    <?= komponen('pilihan', ['label' => 'Babak', 'nama' => 'aturan[' . $i . '][babak]', 'id' => $awal . 'babak', 'opsi' => AturanBagi::BABAK, 'nilai' => $a['babak'], 'bantuan' => 'Semua babak lanjutan = Semi final, Final, dan babak lain sesudah babak pertama.', 'galat' => $g('babak')]) ?>
                    <?= komponen('isian', ['label' => 'Prioritas', 'nama' => 'aturan[' . $i . '][posisi]', 'id' => $awal . 'posisi', 'nilai' => $a['posisi'] ?? (string) ($i + 1), 'bantuan' => 'Angka kecil dibaca lebih dulu.', 'atribut' => ['inputmode' => 'numeric', 'autocomplete' => 'off']]) ?>
                    <?= komponen('isian', ['label' => 'Banyak heat paling sedikit', 'nama' => 'aturan[' . $i . '][heat_min]', 'id' => $awal . 'heat_min', 'nilai' => $a['heat_min'], 'bantuan' => 'Kosong = 1.', 'galat' => $g('heat_min'), 'atribut' => ['inputmode' => 'numeric', 'autocomplete' => 'off']]) ?>
                    <?= komponen('isian', ['label' => 'Banyak heat paling banyak', 'nama' => 'aturan[' . $i . '][heat_max]', 'id' => $awal . 'heat_max', 'nilai' => $a['heat_max'], 'bantuan' => 'Kosong = berapa pun. Final satu heat: isi 1 dan 1.', 'galat' => $g('heat_max'), 'atribut' => ['inputmode' => 'numeric', 'autocomplete' => 'off']]) ?>
                    <?= komponen('pilihan', ['label' => 'Pembagian heat', 'nama' => 'aturan[' . $i . '][heat]', 'id' => $awal . 'heat', 'opsi' => AturanBagi::HEAT, 'nilai' => $a['heat'], 'bantuan' => 'Bergiliran, 2 heat: heat 1 peringkat 1, 3, 5, …; heat 2 peringkat 2, 4, 6, …. Zig-zag: 1, 4, 5, 8, … / 2, 3, 6, 7, ….', 'galat' => $g('heat')]) ?>
                    <?= komponen('pilihan', ['label' => 'Lintasan', 'nama' => 'aturan[' . $i . '][lintasan]', 'id' => $awal . 'lintasan', 'opsi' => AturanBagi::LINTASAN, 'nilai' => $a['lintasan'], 'bantuan' => 'Diacak: lintasan 1 sampai banyak peserta heat. Tetap: peringkat terbaik di heat mendapat lintasan pertama Urutan lintasan, dan seterusnya. Kelompok diundi: seperti urutan World Athletics.', 'galat' => $g('lintasan')]) ?>
                    <div class="md:col-span-2 xl:col-span-4">
                        <?= komponen('isian', ['label' => 'Urutan lintasan', 'nama' => 'aturan[' . $i . '][urutan]', 'id' => $awal . 'urutan', 'nilai' => $a['urutan'], 'bantuan' => 'Untuk Tetap: lintasan peringkat 1, 2, 3, … di heat itu, misalnya 4,5,3,6,2,7,1,8. Untuk Kelompok diundi: kelompok dipisah titik koma, misalnya ' . PembagiSeri::URUTAN_WA . '. Lintasan 1 sampai ' . PembagiSeri::LINTASAN_MAKSIMAL . '; lintasan di atas lintasan per heat nomor dilewati. Tidak dipakai untuk Diacak.', 'galat' => $g('urutan'), 'atribut' => ['inputmode' => 'numeric', 'autocomplete' => 'off', 'spellcheck' => 'false']]) ?>
                    </div>
                </div>
            </section>
        <?php endforeach ?>

        <div class="flex flex-wrap gap-3">
            <?= komponen('tombol', ['label' => 'Simpan aturan', 'tipe' => 'submit', 'ikon' => 'save']) ?>
        </div>
    </form>

    <?php if (! $bawaan) : ?>
        <form action="<?= site_url('admin/pengaturan/aturan-bagi/bawaan') ?>" method="post" class="<?= $kartu ?>" data-aturan-bawaan
              data-konfirmasi="<?= esc('Semua aturan di halaman ini diganti dengan aturan bawaan panitia.', 'attr') ?>">
            <?= csrf_field() ?>
            <h2 class="text-lg font-bold text-gray-900">Aturan bawaan</h2>
            <ul class="mt-2 mb-4 list-disc space-y-1 ps-5 text-sm text-gray-700">
                <?php foreach (AturanBagi::BAWAAN as $a) : ?>
                    <li><strong><?= esc($a['nama']) ?></strong>: <?= esc(AturanBagi::teks($a)) ?>.</li>
                <?php endforeach ?>
            </ul>
            <?= komponen('tombol', ['label' => 'Pakai aturan bawaan', 'tipe' => 'submit', 'varian' => 'kedua', 'ikon' => 'rotate-ccw']) ?>
        </form>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
